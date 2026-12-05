// Package sqlguard validates and normalises LLM-generated SQL before it touches a hospital database.
//
// Rules (PDPA + 1 module = 1 Donkey are enforced here, not only in prompts):
//   - a single read-only SELECT / WITH statement
//   - comments are stripped from the text that is executed (no /*! ... */ tricks)
//   - only tables whitelisted for the module (FROM / JOIN / comma lists), no schema-qualified names
//   - sensitive columns (cid, phone, address, e-mail, ...) may be used in JOIN / WHERE but never output
package sqlguard

import (
	"fmt"
	"regexp"
	"strings"
)

// Result is the outcome of Validate.
type Result struct {
	Safe   bool
	Reason string
	// Kind classifies the failure: syntax, forbidden, table, pii. Used to build a repair hint for the LLM.
	Kind string
}

// DefaultSensitivePattern mirrors config/schema_docs.php -> sensitive_columns.
const DefaultSensitivePattern = `(?i)^(cid|.*_cid|cid_.*|person_id_card|passport.*|.*tel|.*phone.*|mobile.*|addrpart|moopart|road|soi|.*addr|.*address.*|informaddr|email)$`

var forbiddenPatterns = []*regexp.Regexp{
	re(`\bINSERT\b`), re(`\bUPDATE\b`), re(`\bDELETE\b`), re(`\bDROP\b`), re(`\bALTER\b`),
	re(`\bTRUNCATE\b`), re(`\bREPLACE\b`), re(`\bGRANT\b`), re(`\bREVOKE\b`), re(`\bLOCK\b`),
	re(`\bCREATE\b`), re(`\bRENAME\b`), re(`\bSHOW\b`), re(`\bDESCRIBE\b`), re(`\bEXPLAIN\b`),
	re(`\bUSE\b`), re(`\bSET\b`), re(`\bINTO\b`), re(`\bLOAD_FILE\b`), re(`\bLOAD\s+DATA\b`),
	re(`\bINFORMATION_SCHEMA\b`), re(`\bPERFORMANCE_SCHEMA\b`), re(`\bMYSQL\.`), re(`\bSYS\.`),
	re(`\bSLEEP\b`), re(`\bBENCHMARK\b`), re(`\bEXEC\b`), re(`\bCALL\b`), re(`\bHANDLER\b`),
	re(`\bGET_LOCK\b`), re(`\bRELEASE_LOCK\b`), re(`\bFOR\s+UPDATE\b`), re(`\bSHARE\s+MODE\b`),
	re(`\bCURRENT_USER\b`), re(`\bSESSION_USER\b`), re(`\bSYSTEM_USER\b`), re(`\bUSER\s*\(`),
	re(`\bDATABASE\s*\(`), re(`\bVERSION\s*\(`), re(`\bCONNECTION_ID\s*\(`), re(`@@`),
	re(`\b(users|password_reset_tokens|sessions|personal_access_tokens|ai_settings|moph_notify|moph_alert|telegram_notify|provider_id|licenses)\b`),
}

func re(p string) *regexp.Regexp { return regexp.MustCompile(`(?i)` + p) }

// Guard holds the compiled sensitive-column matcher.
type Guard struct {
	sensitive *regexp.Regexp
}

// New builds a Guard. An empty pattern falls back to DefaultSensitivePattern.
func New(sensitivePattern string) (*Guard, error) {
	if strings.TrimSpace(sensitivePattern) == "" {
		sensitivePattern = DefaultSensitivePattern
	}
	r, err := regexp.Compile(sensitivePattern)
	if err != nil {
		return nil, fmt.Errorf("sensitive pattern: %w", err)
	}
	return &Guard{sensitive: r}, nil
}

// IsSensitive reports whether a column name is a protected (PDPA) column.
func (g *Guard) IsSensitive(column string) bool {
	return g.sensitive.MatchString(strings.Trim(column, "` "))
}

// Validate checks sql against the guard rules. allowedTables == nil disables the table whitelist;
// an empty (non-nil) list rejects every query ("module may not use SQL").
// The returned clean string is the comment-free SQL that must be executed.
func (g *Guard) Validate(sql string, allowedTables []string) (res Result, clean string) {
	clean, err := Sanitize(sql)
	if err != nil {
		return Result{Reason: err.Error(), Kind: "syntax"}, ""
	}
	masked := MaskLiterals(clean)
	norm := strings.Join(strings.Fields(masked), " ")

	head := strings.ToUpper(norm)
	if !strings.HasPrefix(head, "SELECT") && !strings.HasPrefix(head, "WITH") {
		return Result{Reason: "อนุญาตเฉพาะคำสั่ง SELECT หรือ WITH (CTE) เท่านั้น", Kind: "syntax"}, clean
	}
	if strings.Contains(strings.TrimRight(norm, "; "), ";") {
		return Result{Reason: "ไม่อนุญาตให้ส่งคำสั่ง SQL หลายคำสั่งพร้อมกัน", Kind: "syntax"}, clean
	}
	for _, p := range forbiddenPatterns {
		if p.MatchString(norm) {
			return Result{Reason: "พบคำสั่งหรือฟังก์ชันต้องห้ามในคำสั่ง SQL (" + p.String() + ")", Kind: "forbidden"}, clean
		}
	}

	tokens := Tokenize(masked)

	refs, qualified := referencedTables(tokens)
	if qualified != "" {
		return Result{Reason: "ห้ามอ้างชื่อตารางแบบมี schema/database นำหน้า (" + qualified + ")", Kind: "table"}, clean
	}
	if allowedTables != nil {
		if len(allowedTables) == 0 {
			return Result{Reason: "โมดูลนี้ไม่อนุญาตให้สืบค้นตารางข้อมูลผ่าน SQL", Kind: "table"}, clean
		}
		set := make(map[string]struct{}, len(allowedTables))
		for _, t := range allowedTables {
			set[strings.ToLower(strings.TrimSpace(t))] = struct{}{}
		}
		for _, t := range refs {
			if _, ok := set[t]; !ok {
				return Result{Reason: "ตาราง `" + t + "` อยู่นอกขอบเขตของโมดูลนี้", Kind: "table"}, clean
			}
		}
	}

	if col, why := g.outputViolation(tokens); col != "" {
		return Result{Reason: why, Kind: "pii"}, clean
	}
	return Result{Safe: true}, clean
}

// ResolveConnection picks the matching DB connection and its table whitelist for a multi-DB agent (e.g. MRA: mysql + hosxp).
// Returns mixedDB=true when the SQL references tables from multiple distinct connections in the same query.
func ResolveConnection(sql string, byDB map[string][]string, fallbackConn string) (conn string, whitelist []string, mixedDB bool) {
	if len(byDB) == 0 {
		return fallbackConn, nil, false
	}
	if len(byDB) == 1 {
		for k, v := range byDB {
			return k, v, false
		}
	}

	clean, err := Sanitize(sql)
	if err != nil {
		return fallbackConn, byDB[fallbackConn], false
	}
	refs, _ := referencedTables(Tokenize(MaskLiterals(clean)))
	if len(refs) == 0 {
		return fallbackConn, byDB[fallbackConn], false
	}

	dbSets := make(map[string]map[string]struct{}, len(byDB))
	for dbName, tables := range byDB {
		set := make(map[string]struct{}, len(tables))
		for _, t := range tables {
			set[strings.ToLower(strings.TrimSpace(t))] = struct{}{}
		}
		dbSets[dbName] = set
	}

	// Find connections that contain ALL referenced tables.
	var fullMatches []string
	for dbName, set := range dbSets {
		allIn := true
		for _, r := range refs {
			if _, ok := set[r]; !ok {
				allIn = false
				break
			}
		}
		if allIn {
			fullMatches = append(fullMatches, dbName)
		}
	}
	if len(fullMatches) > 0 {
		for _, m := range fullMatches {
			if m == fallbackConn {
				return m, byDB[m], false
			}
		}
		return fullMatches[0], byDB[fullMatches[0]], false
	}

	// Check whether tables come from 2+ distinct allowed DBs (cross-DB JOIN in one statement).
	hitDBs := map[string]bool{}
	for _, r := range refs {
		for dbName, set := range dbSets {
			if _, ok := set[r]; ok {
				hitDBs[dbName] = true
			}
		}
	}
	if len(hitDBs) > 1 {
		return fallbackConn, byDB[fallbackConn], true
	}

	return fallbackConn, byDB[fallbackConn], false
}

// outputViolation finds sensitive columns / wildcards in any SELECT list.
func (g *Guard) outputViolation(tokens []Token) (col, reason string) {
	for i, t := range tokens {
		if !t.isWord("SELECT") {
			continue
		}
		d := t.Depth
		var funcs []string
		for j := i + 1; j < len(tokens); j++ {
			x := tokens[j]
			if x.Depth < d {
				break
			}
			if x.Depth == d && (x.isWord("FROM") || x.isWord("UNION") || x.isWord("INTERSECT") || x.isWord("EXCEPT") || x.Text == ";") {
				break
			}
			switch {
			case x.Text == "(" && x.Kind == KindSym:
				prev := ""
				if j > 0 {
					prev = strings.ToUpper(tokens[j-1].Text)
				}
				funcs = append(funcs, prev)
			case x.Text == ")" && x.Kind == KindSym:
				if len(funcs) > 0 {
					funcs = funcs[:len(funcs)-1]
				}
			case x.Kind == KindSym && x.Text == "*" && x.Depth == d:
				prev := tokens[j-1]
				if prev.isWord("SELECT") || prev.isWord("DISTINCT") || prev.isWord("ALL") || prev.Text == "," || prev.Text == "." {
					return "*", "ห้ามใช้ SELECT * หรือ ตาราง.* ให้ระบุเฉพาะคอลัมน์ที่ต้องการ เพราะอาจเผยข้อมูลส่วนบุคคล (PDPA)"
				}
			case x.Kind == KindIdent && g.sensitive.MatchString(x.Text):
				if len(funcs) > 0 && funcs[len(funcs)-1] == "COUNT" {
					continue // COUNT(DISTINCT cid) reveals no personal data
				}
				return x.Text, "ห้ามแสดงคอลัมน์ข้อมูลส่วนบุคคล `" + x.Text + "` (ใช้ใน JOIN/WHERE ได้เท่านั้น)"
			}
		}
	}
	return "", ""
}

var skipTables = map[string]bool{"select": true, "lateral": true, "dual": true, "unnest": true}

var aliasStop = map[string]bool{
	"where": true, "group": true, "order": true, "having": true, "limit": true, "join": true, "inner": true,
	"left": true, "right": true, "cross": true, "outer": true, "natural": true, "straight_join": true, "on": true,
	"using": true, "union": true, "window": true, "for": true, "lock": true, "into": true, "procedure": true,
	"partition": true, "force": true, "use": true, "ignore": true, "intersect": true, "except": true,
}

var inlineFromFuncs = map[string]bool{"EXTRACT": true, "TRIM": true, "SUBSTRING": true, "SUBSTR": true}

// referencedTables lists lower-cased real tables in FROM / JOIN (also comma lists), ignoring CTE names.
func referencedTables(tokens []Token) (tables []string, qualified string) {
	cte := map[string]bool{}
	for i := 0; i+2 < len(tokens); i++ {
		if tokens[i].Kind == KindIdent && tokens[i+1].isWord("AS") && tokens[i+2].Text == "(" && tokens[i+2].Kind == KindSym {
			cte[strings.ToLower(tokens[i].Text)] = true
		}
	}
	seen := map[string]bool{}
	add := func(name string) {
		l := strings.ToLower(name)
		if skipTables[l] || cte[l] || seen[l] {
			return
		}
		seen[l] = true
		tables = append(tables, l)
	}
	for i := 0; i < len(tokens); i++ {
		t := tokens[i]
		isFrom := t.isWord("FROM")
		if !isFrom && !t.isWord("JOIN") {
			continue
		}
		if isFrom && inlineFromFuncs[t.Func] {
			continue
		}
		j := i + 1
		for j < len(tokens) {
			if tokens[j].Text == "(" && tokens[j].Kind == KindSym {
				break // derived table: its own SELECT is checked on its own
			}
			if tokens[j].Kind != KindIdent {
				break
			}
			name := tokens[j].Text
			if j+1 < len(tokens) && tokens[j+1].Text == "." && tokens[j+1].Kind == KindSym {
				if j+2 < len(tokens) {
					return nil, name + "." + tokens[j+2].Text
				}
				return nil, name + "."
			}
			add(name)
			j++
			// optional alias
			if j < len(tokens) && tokens[j].isWord("AS") {
				j += 2
			} else if j < len(tokens) && tokens[j].Kind == KindIdent && !aliasStop[strings.ToLower(tokens[j].Text)] {
				j++
			}
			if isFrom && j < len(tokens) && tokens[j].Text == "," && tokens[j].Kind == KindSym {
				j++
				continue
			}
			break
		}
	}
	return tables, ""
}
