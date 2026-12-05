package sqlguard

import (
	"encoding/json"
	"fmt"
	"regexp"
	"strconv"
	"strings"
)

var (
	fencedRe   = regexp.MustCompile("(?is)```(?:sql|json)?\\s*(.*?)\\s*```")
	selectRe   = regexp.MustCompile(`(?is)\b((?:WITH|SELECT)\s+.+)`)
	semiRe     = regexp.MustCompile(`(?is)\b((?:WITH|SELECT)\s+.+?);`)
	startRe    = regexp.MustCompile(`(?is)^\s*((?:WITH|SELECT)\b.+)`)
	looseRe    = regexp.MustCompile("(?is)\\b((?:WITH|SELECT)\\s+[A-Za-z0-9_\\s\\.,\\(\\)\\*\\=<>'`\\-\\+/%:&]+)")
	thinkRe    = regexp.MustCompile(`(?is)<think>.*?</think>`)
	limitRe    = regexp.MustCompile(`(?i)^LIMIT$`)
	numberOnly = regexp.MustCompile(`^\d+$`)
)

// ExtractSQL pulls the SQL out of an LLM reply: JSON ({"sql": "..."}), fenced block, or loose text.
func ExtractSQL(text string) string {
	text = thinkRe.ReplaceAllString(text, "")
	text = strings.TrimSpace(text)
	if text == "" {
		return ""
	}

	candidates := []string{text}
	if m := fencedRe.FindStringSubmatch(text); m != nil {
		candidates = append([]string{m[1]}, candidates...)
	}
	for _, c := range candidates {
		if s := sqlFromJSON(c); s != "" {
			return s
		}
	}

	if m := fencedRe.FindStringSubmatch(text); m != nil {
		extracted := strings.TrimSpace(m[1])
		if mm := selectRe.FindStringSubmatch(extracted); mm != nil {
			return strings.TrimSpace(mm[1])
		}
		return extracted
	}
	if m := semiRe.FindStringSubmatch(text); m != nil {
		return strings.TrimSpace(m[1])
	}
	if m := startRe.FindStringSubmatch(text); m != nil {
		return strings.TrimSpace(m[1])
	}
	if m := looseRe.FindStringSubmatch(text); m != nil {
		return strings.TrimSpace(m[1])
	}
	return ""
}

func sqlFromJSON(s string) string {
	start := strings.Index(s, "{")
	end := strings.LastIndex(s, "}")
	if start < 0 || end <= start {
		return ""
	}
	var obj map[string]any
	if err := json.Unmarshal([]byte(s[start:end+1]), &obj); err != nil {
		return ""
	}
	for _, k := range []string{"sql", "SQL", "query"} {
		if v, ok := obj[k].(string); ok && strings.TrimSpace(v) != "" {
			return strings.TrimSpace(v)
		}
	}
	return ""
}

// --- date optimisation (RE2 has no back-references, so same-column checks are done in code) ---

const col = `([a-zA-Z0-9_\.]+)`

var (
	curMonthA = regexp.MustCompile(`(?i)YEAR\(\s*` + col + `\s*\)\s*=\s*YEAR\s*\(\s*(?:CURDATE|NOW)\(\)\s*\)\s+AND\s+MONTH\(\s*` + col + `\s*\)\s*=\s*MONTH\s*\(\s*(?:CURDATE|NOW)\(\)\s*\)`)
	curMonthB = regexp.MustCompile(`(?i)MONTH\(\s*` + col + `\s*\)\s*=\s*MONTH\s*\(\s*(?:CURDATE|NOW)\(\)\s*\)\s+AND\s+YEAR\(\s*` + col + `\s*\)\s*=\s*YEAR\s*\(\s*(?:CURDATE|NOW)\(\)\s*\)`)
	spMonthA  = regexp.MustCompile(`(?i)YEAR\(\s*` + col + `\s*\)\s*=\s*['"]?(\d{4})['"]?\s+AND\s+MONTH\(\s*` + col + `\s*\)\s*=\s*['"]?(\d{1,2})['"]?`)
	spMonthB  = regexp.MustCompile(`(?i)MONTH\(\s*` + col + `\s*\)\s*=\s*['"]?(\d{1,2})['"]?\s+AND\s+YEAR\(\s*` + col + `\s*\)\s*=\s*['"]?(\d{4})['"]?`)
	curYear   = regexp.MustCompile(`(?i)YEAR\(\s*` + col + `\s*\)\s*=\s*YEAR\s*\(\s*(?:CURDATE|NOW)\(\)\s*\)`)
	spYear    = regexp.MustCompile(`(?i)YEAR\(\s*` + col + `\s*\)\s*=\s*['"]?(\d{4})['"]?`)
	dateOnly  = regexp.MustCompile(`(?i)DATE\(\s*` + col + `\s*\)\s*=\s*(CURDATE\(\)|'[^']+'|"[^"]+")`)
)

// OptimizeDates rewrites non-SARGable date expressions into index-friendly ranges.
func OptimizeDates(sql string) string {
	sql = replaceSameCol(curMonthA, sql, 1, 2, func(m []string) string {
		return fmt.Sprintf("%s BETWEEN DATE_FORMAT(CURDATE(), '%%Y-%%m-01') AND LAST_DAY(CURDATE())", m[1])
	})
	sql = replaceSameCol(curMonthB, sql, 1, 2, func(m []string) string {
		return fmt.Sprintf("%s BETWEEN DATE_FORMAT(CURDATE(), '%%Y-%%m-01') AND LAST_DAY(CURDATE())", m[1])
	})
	sql = replaceSameCol(spMonthA, sql, 1, 3, func(m []string) string {
		return specificMonth(m[1], m[2], m[4])
	})
	sql = replaceSameCol(spMonthB, sql, 1, 3, func(m []string) string {
		return specificMonth(m[1], m[4], m[2])
	})
	sql = curYear.ReplaceAllString(sql, "$1 BETWEEN DATE_FORMAT(CURDATE(), '%Y-01-01') AND DATE_FORMAT(CURDATE(), '%Y-12-31')")
	sql = spYear.ReplaceAllString(sql, "$1 BETWEEN '$2-01-01' AND '$2-12-31'")
	sql = dateOnly.ReplaceAllString(sql, "$1 = $2")
	return sql
}

func specificMonth(column, year, month string) string {
	if len(month) == 1 {
		month = "0" + month
	}
	return fmt.Sprintf("%s BETWEEN '%s-%s-01' AND LAST_DAY('%s-%s-01')", column, year, month, year, month)
}

// replaceSameCol applies rep only when the two captured column groups are the same column.
func replaceSameCol(r *regexp.Regexp, sql string, g1, g2 int, rep func([]string) string) string {
	return r.ReplaceAllStringFunc(sql, func(s string) string {
		m := r.FindStringSubmatch(s)
		if m == nil || !strings.EqualFold(m[g1], m[g2]) {
			return s
		}
		return rep(m)
	})
}

// EnsureLimit appends LIMIT def when the statement has no top-level LIMIT and clamps a LIMIT above max.
func EnsureLimit(sql string, def, max int) string {
	sql = strings.TrimSpace(strings.TrimRight(strings.TrimSpace(sql), ";"))
	tokens := Tokenize(MaskLiterals(sql))
	for i, t := range tokens {
		if t.Depth != 0 || !t.isWord("LIMIT") || !limitRe.MatchString(t.Text) {
			continue
		}
		// last number after LIMIT is the row count (LIMIT n or LIMIT offset, n)
		k := i + 1
		last := -1
		for k < len(tokens) && (tokens[k].Kind == KindNumber || tokens[k].Text == ",") {
			if tokens[k].Kind == KindNumber {
				last = k
			}
			k++
		}
		if last >= 0 && numberOnly.MatchString(tokens[last].Text) {
			if n, err := strconv.Atoi(tokens[last].Text); err == nil && n > max {
				return clampLimit(sql, tokens[last].Text, max)
			}
		}
		return sql
	}
	return sql + " LIMIT " + strconv.Itoa(def)
}

// clampLimit replaces the last occurrence of the limit number text.
func clampLimit(sql, num string, max int) string {
	idx := strings.LastIndex(sql, num)
	if idx < 0 {
		return sql
	}
	return sql[:idx] + strconv.Itoa(max) + sql[idx+len(num):]
}
