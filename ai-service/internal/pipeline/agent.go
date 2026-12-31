package pipeline

import (
	"context"
	"encoding/json"
	"fmt"
	"regexp"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
	"smartdata/ai-service/internal/llm"
	"smartdata/ai-service/internal/metrics"
	"smartdata/ai-service/internal/rag"
	"smartdata/ai-service/internal/sqlguard"
)

const maxAgentSteps = 6

var safeIdentRe = regexp.MustCompile(`^[a-zA-Z0-9_]+$`)

// agentAction is one JSON step emitted by the LLM (works on any OpenAI-compatible server without requiring
// vLLM's --enable-auto-tool-choice flag).
type agentAction struct {
	Thought string `json:"thought"`
	Action  string `json:"action"` // query_sql | lookup_values | describe_table | search_knowledge | finish
	DB      string `json:"db"`
	SQL     string `json:"sql"`
	Table   string `json:"table"`
	Column  string `json:"column"`
	Keyword string `json:"keyword"`
	Query   string `json:"query"`
	Purpose string `json:"purpose"`
	Answer  string `json:"answer"`
}

type agentQueryRecord struct {
	DB      string
	Purpose string
	SQL     string
	Cols    []string
	Rows    []api.Row
	Metrics string
}

// isTableAllowedInDB checks whether table belongs to db's whitelist (case-insensitive).
func isTableAllowedInDB(agent api.AgentInfo, dbName, table string) (string, bool) {
	tLower := strings.ToLower(strings.TrimSpace(table))
	if tLower == "" || !safeIdentRe.MatchString(tLower) {
		return "", false
	}
	if len(agent.AllowedTablesByDB) > 0 {
		for conn, tbls := range agent.AllowedTablesByDB {
			if dbName != "" && !strings.EqualFold(conn, dbName) {
				continue
			}
			for _, allowed := range tbls {
				if strings.EqualFold(allowed, tLower) {
					return conn, true
				}
			}
		}
		return "", false
	}
	conn := agent.TargetDB
	if conn == "" {
		conn = "mysql"
	}
	if dbName != "" && !strings.EqualFold(conn, dbName) {
		return "", false
	}
	for _, allowed := range agent.AllowedTables {
		if strings.EqualFold(allowed, tLower) {
			return conn, true
		}
	}
	return "", false
}

// parseAgentAction parses a JSON action object (stripping optional markdown fences).
func parseAgentAction(raw string) (agentAction, bool) {
	s := strings.TrimSpace(raw)
	if s == "" {
		return agentAction{}, false
	}
	if strings.HasPrefix(s, "```") {
		if i := strings.Index(s, "\n"); i >= 0 {
			s = s[i+1:]
		}
		s = strings.TrimSuffix(strings.TrimSpace(s), "```")
		s = strings.TrimSpace(s)
	}
	if start := strings.Index(s, "{"); start >= 0 {
		if end := strings.LastIndex(s, "}"); end > start {
			s = s[start : end+1]
		}
	}
	var act agentAction
	if err := json.Unmarshal([]byte(s), &act); err != nil {
		return agentAction{}, false
	}
	act.Action = strings.ToLower(strings.TrimSpace(act.Action))
	if act.Action == "" {
		return agentAction{}, false
	}
	return act, true
}

func agentSystemPrompt(agent api.AgentInfo, schemaText, liveText string, now time.Time, cloudPDPA bool) string {
	f := fiscalOf(now)
	var dbLines []string
	if len(agent.AllowedTablesByDB) > 0 {
		for dbName, tbls := range agent.AllowedTablesByDB {
			if len(tbls) > 0 {
				dbLines = append(dbLines, fmt.Sprintf("- [db: %s]: %s", dbName, strings.Join(tbls, ", ")))
			}
		}
	} else {
		conn := agent.TargetDB
		if conn == "" {
			conn = "mysql"
		}
		dbLines = append(dbLines, fmt.Sprintf("- [db: %s]: %s", conn, strings.Join(agent.AllowedTables, ", ")))
	}
	cloudRule := ""
	if cloudPDPA {
		cloudRule = "\n- โหมด Cloud AI (PDPA เข้มวด): ห้าม SELECT คอลัมน์ระบุตัวตนผู้ป่วย (hn, an, vn, fname, lname, pname, ชื่อ-สกุล) ต้องสรุปสถิติภาพรวมเท่านั้น"
	}
	liveBlock := ""
	if strings.TrimSpace(liveText) != "" {
		liveBlock = "\n\nบริบทสดจากระบบ:\n" + liveText
	}

	return fmt.Sprintf(`คุณคือ ดองกี้ (Agent Mode) ประจำโมดูล %[1]s (%[2]s)
วันที่ปัจจุบัน: %[3]s (พ.ศ. %[4]d) | ปีงบประมาณปัจจุบัน: %[5]d (%[6]s)

ฐานข้อมูลและตารางที่อนุญาตให้ใช้ (1 คำสั่ง query_sql ใช้ได้เฉพาะ 1 db เท่านั้น — ถ้าคำถามครอบคลุมหลาย db ให้เรียก query_sql แยกทีละ db!):
%[7]s

ตอบกลับเป็น JSON object เดียวเท่านั้น (ห้ามมีข้อความอื่นนอก JSON) โดยเลือก 1 action ต่อรอบ:
1. {"thought":"...", "action":"describe_table", "db":"hosxp|backoffice|mysql", "table":"ชื่อตาราง"}
   → ดูชื่อคอลัมน์จริงในฐานข้อมูลก่อนเขียน SQL เมื่อไม่แน่ใจชื่อคอลัมน์
2. {"thought":"...", "action":"lookup_values", "db":"hosxp|backoffice|mysql", "table":"ชื่อตาราง", "column":"ชื่อคอลัมน์", "keyword":"คำค้น"}
   → ค้นค่าจริงในคอลัมน์ (เช่น ชื่อหน่วยงาน ICU/หอผู้ป่วยหนัก, ชื่อยา, สถานะ) ก่อนใส่ WHERE LIKE เมื่อไม่พบข้อมูล
3. {"thought":"...", "action":"query_sql", "db":"hosxp|backoffice|mysql", "sql":"SELECT ...", "purpose":"จุดประสงค์สั้นๆ"}
   → สืบค้นข้อมูลแบบ Read-Only (1 db ต่อคำสั่ง, LIMIT <= 100, ห้าม SELECT *, ห้ามคอลัมน์ข้อมูลส่วนบุคคล cid/เบอร์/ที่อยู่/อีเมล, ห้ามครอบคอลัมน์วันที่ด้วย YEAR()/MONTH()/DATE() ใน WHERE)
4. {"thought":"...", "action":"search_knowledge", "query":"คำค้นเอกสาร/คู่มือ"}
   → ค้นคู่มือ/SOP/เกณฑ์ของโมดูลนี้ในคลังความรู้โรงพยาบาล
5. {"thought":"...", "action":"finish", "answer":"คำตอบภาษาไทยที่ครบถ้วน กระชับ อ้างอิงตัวเลขจากผลลัพธ์จริงเท่านั้น"}

กฎเหล็ก:
- ห้ามแต่งตัวเลขหรือชื่อหน่วยงาน/ชื่อยาที่ไม่ได้มาจากผลลัพธ์ tool จริง และ**ห้ามเขียน SQL แบบ hardcode รายชื่อเอง** (เช่น SELECT 'คลังยา' UNION ALL ...) ต้องดึงจากตารางจริงเท่านั้น
- **ห้ามลบเงื่อนไขที่ผู้ใช้ระบุ** (เช่น ชื่อหน่วยงาน, โรค, ประเภทรถ, ช่วงเวลา) เพื่อให้ได้แถวข้อมูล ถ้าค้นค่าจริงด้วย lookup_values แล้วไม่พบจริง ๆ ให้ finish แล้วแจ้งตรง ๆ พร้อมบอกว่าตรวจค่าอะไรไปแล้วบ้าง
- ใช้วันที่ไทย พ.ศ. ในคำตอบสุดท้าย และบอกช่วงเวลาที่ใช้สืบค้นทุกครั้ง โดยเขียนภาษาไทยให้ถูกต้องครบทุกสระและวรรณยุกต์ (เช่น ปีงบประมาณ, ชาร์ต, ผู้ป่วย, วันที่)
- 1 คำถามข้ามหลาย db (เช่น คลังยาใน mysql + คลังพัสดุใน backoffice) ให้เรียก query_sql แยกทีละ db แล้วรวมผลตอน finish
- เมื่อมีข้อมูลครบแล้ว ให้เรียก finish ทันที%[8]s

Schema & ตัวอย่าง SQL ของโมดูล:
%[9]s%[10]s`, agent.Name, agent.Code, f.Today, f.ThaiYear, f.FiscalYear, f.RangeString, strings.Join(dbLines, "\n"), cloudRule, schemaText, liveBlock)
}

// runAgentLoop runs a bounded JSON-Action agent loop using the fast model (works on vLLM without --enable-auto-tool-choice).
// initialNote passes context from an earlier single-shot attempt (e.g. mixedDB error or 0-row result).
func (p *Pipeline) runAgentLoop(
	ctx context.Context,
	req api.ChatRequest,
	guard *sqlguard.Guard,
	schemaText, liveText, initialNote string,
	timings map[string]int64,
	notify func(api.Event),
) (api.ChatResult, bool) {
	if p.LLM == nil || req.SQLDenied != "" {
		return api.ChatResult{}, false
	}
	fastModel := resolveFastModel(req.LLM)
	cloudPDPA := IsCloudProvider(req.LLM) && (req.Agent.TargetDB == "hosxp" || req.ModuleCode == "hosxp" || req.ModuleCode == "mra")
	webEnabled := isWebSearchConfigured(req.WebSearch)
	webPrompt := ""
	if webEnabled {
		webPrompt = "\n6. {\"thought\":\"...\", \"action\":\"web_search\", \"query\":\"คำค้นทั่วไปไร้ข้อมูลผู้ป่วย\"}\n   → ค้นข้อมูลสาธารณะจากเว็บ (เช่น ประกาศ สปสช./สธ., CPG, ICD-10) เฉพาะเมื่อไม่มีในฐานข้อมูลและคลังความรู้ — ห้ามใส่ HN/AN/VN/CID/เบอร์โทร/ชื่อคนไข้เด็ดขาด!"
	}
	sysPrompt := agentSystemPrompt(req.Agent, schemaText, liveText, p.Cfg.NowFn(), cloudPDPA) + webPrompt

	var userStart strings.Builder
	fmt.Fprintf(&userStart, "คำถามผู้ใช้: %s\n", req.Question)
	if len(req.History) > 0 {
		userStart.WriteString("\nบริบทการสนทนาก่อนหน้า:\n")
		for _, h := range req.History {
			role := "ผู้ใช้"
			if h.Role == "assistant" {
				role = "ดองกี้"
			}
			fmt.Fprintf(&userStart, "- %s: %s\n", role, truncateRunes(h.Content, 300))
			if h.SQL != "" {
				fmt.Fprintf(&userStart, "  [SQL ก่อนหน้า]: %s\n", h.SQL)
			}
		}
	}
	if strings.TrimSpace(initialNote) != "" {
		fmt.Fprintf(&userStart, "\nหมายเหตุจากการสืบค้นรอบแรก: %s\n", initialNote)
	}

	msgs := []llm.Message{
		{Role: "system", Content: sysPrompt},
		{Role: "user", Content: userStart.String()},
	}

	var queries []agentQueryRecord
	var sources []api.Source
	var webSources []api.WebSource
	var stepsLog []string
	var observations []string
	var lastAnswer string
	finishRequested := false
	tAgent := time.Now()
	defer func() {
		timings["agent"] = time.Since(tAgent).Milliseconds()
	}()

	for step := 1; step <= maxAgentSteps; step++ {
		notify(api.Event{Type: "status", Text: fmt.Sprintf("ดองกี้กำลังวางแผนและตรวจสอบข้อมูล (ขั้นที่ %d/%d)...", step, maxAgentSteps)})
		raw, err := p.LLM.Chat(ctx, req.LLM, fastModel, msgs, llm.Options{Temperature: 0.1, MaxTokens: 2500, JSON: true})
		if err != nil {
			break
		}
		act, ok := parseAgentAction(raw)
		if !ok {
			break
		}
		msgs = append(msgs, llm.Message{Role: "assistant", Content: raw})

		switch act.Action {
		case "finish":
			lastAnswer = strings.TrimSpace(act.Answer)
			finishRequested = true
			step = maxAgentSteps + 1

		case "describe_table":
			obs := p.execDescribeTable(ctx, req.Agent, guard, act.DB, act.Table)
			stepsLog = append(stepsLog, fmt.Sprintf("describe_table(%s.%s)", act.DB, act.Table))
			observations = append(observations, obs)
			msgs = append(msgs, llm.Message{Role: "user", Content: "ผลลัพธ์ describe_table:\n" + obs})

		case "lookup_values":
			obs := p.execLookupValues(ctx, req.Agent, guard, act.DB, act.Table, act.Column, act.Keyword)
			stepsLog = append(stepsLog, fmt.Sprintf("lookup_values(%s.%s.%s ~ %q)", act.DB, act.Table, act.Column, act.Keyword))
			observations = append(observations, obs)
			msgs = append(msgs, llm.Message{Role: "user", Content: "ผลลัพธ์ lookup_values:\n" + obs})

		case "search_knowledge":
			obs, found := p.execSearchKnowledge(ctx, req, act.Query)
			if len(found) > 0 {
				sources = append(sources, found...)
			}
			stepsLog = append(stepsLog, fmt.Sprintf("search_knowledge(%q)", act.Query))
			observations = append(observations, obs)
			msgs = append(msgs, llm.Message{Role: "user", Content: "ผลลัพธ์ search_knowledge:\n" + obs})

		case "web_search":
			if !webEnabled {
				msgs = append(msgs, llm.Message{Role: "user", Content: "ระบบไม่ได้เปิดใช้งาน Web Search"})
				continue
			}
			if safe, reason := isWebSearchQuerySafe(act.Query, len(req.Images) > 0); !safe {
				msgs = append(msgs, llm.Message{Role: "user", Content: "ปฏิเสธ web_search: " + reason})
				continue
			}
			found, wErr := runWebSearch(ctx, req.WebSearch, act.Query, 5)
			if wErr != nil {
				msgs = append(msgs, llm.Message{Role: "user", Content: "web_search ไม่สำเร็จ: " + wErr.Error()})
				continue
			}
			webSources = append(webSources, found...)
			var wb strings.Builder
			for i, ws := range found {
				fmt.Fprintf(&wb, "[%d] %s (%s): %s\n", i+1, ws.Title, ws.URL, ws.Snippet)
			}
			obs := wb.String()
			if obs == "" {
				obs = "ไม่พบผลลัพธ์บนเว็บที่ตรงเกณฑ์"
			}
			stepsLog = append(stepsLog, fmt.Sprintf("web_search(%q)", act.Query))
			observations = append(observations, obs)
			msgs = append(msgs, llm.Message{Role: "user", Content: "ผลลัพธ์ web_search:\n" + obs})

		case "query_sql":
			rec, obs := p.execAgentSQL(ctx, req, guard, act.DB, act.SQL, act.Purpose)
			stepsLog = append(stepsLog, fmt.Sprintf("query_sql(%s: %s)", act.DB, act.Purpose))
			observations = append(observations, obs)
			if rec != nil {
				queries = append(queries, *rec)
			}
			msgs = append(msgs, llm.Message{Role: "user", Content: "ผลลัพธ์ query_sql:\n" + obs})

		default:
			msgs = append(msgs, llm.Message{Role: "user", Content: "ไม่รู้จัก action นี้ กรุณาใช้เฉพาะ describe_table, lookup_values, query_sql, search_knowledge, หรือ finish"})
		}
	}

	// Plain-text final synthesis OUTSIDE JSON so Qwen3.6-35B-A3B never drops Thai combining marks/tones
	// inside JSON string escaping. (If a unit-test fake returns JSON instead of plain text, keep lastAnswer.)
	if (finishRequested || len(observations) > 0) && len(observations) > 0 {
		notify(api.Event{Type: "status", Text: "กำลังเรียบเรียงคำตอบภาษาไทย..."})
		sf := fiscalOf(p.Cfg.NowFn())
		synthSys := fmt.Sprintf("คุณคือ ดองกี้ ผู้ช่วย AI ประจำโรงพยาบาล วันที่ปัจจุบันคือ %s (พ.ศ. %d) ปีงบประมาณปัจจุบันคือ %d (%s) สรุปคำตอบเป็นภาษาไทยที่สุภาพ ชัดเจน ถูกต้องครบทุกสระและวรรณยุกต์ ห้ามใช้ภาษาจีน ห้ามตอบเป็น JSON ใช้เฉพาะข้อมูลและตัวเลขจริงจากผลตรวจสอบที่ให้มาเท่านั้น ห้ามแต่งเติมตัวเลข และใช้วันที่ไทย พ.ศ. ตามที่ระบุข้างต้นเท่านั้น", sf.Today, sf.ThaiYear, sf.FiscalYear, sf.RangeString)
		synthMsgs := []llm.Message{
			{Role: "system", Content: synthSys},
			{Role: "user", Content: fmt.Sprintf("คำถามผู้ใช้: %s\n\nข้อมูลจริงที่ดองกี้ตรวจสอบมา:\n%s\n\nกรุณาสรุปคำตอบสุดท้ายเป็นข้อความ Markdown ภาษาไทยที่อ่านง่าย", req.Question, strings.Join(observations, "\n\n---\n"))},
		}
		var plain string
		var sErr error
		if req.Stream {
			plain, sErr = p.LLM.Stream(ctx, req.LLM, fastModel, synthMsgs, llm.Options{Temperature: 0.2, MaxTokens: 2000}, func(tok string) {
				notify(api.Event{Type: "token", Text: tok})
			})
		} else {
			plain, sErr = p.LLM.Chat(ctx, req.LLM, fastModel, synthMsgs, llm.Options{Temperature: 0.2, MaxTokens: 2000})
		}
		plain = strings.TrimSpace(plain)
		if sErr == nil && plain != "" {
			if _, looksLikeJSON := parseAgentAction(plain); !looksLikeJSON {
				lastAnswer = plain
			}
		}
	}
	if lastAnswer == "" {
		return api.ChatResult{}, false
	}

	// Surface the primary non-empty query (or last query) for UI table/chart display.
	var primary *agentQueryRecord
	var allSQLs []string
	var allMetrics []string
	for i := range queries {
		q := &queries[i]
		allSQLs = append(allSQLs, fmt.Sprintf("-- [%s] %s\n%s", q.DB, q.Purpose, q.SQL))
		if q.Metrics != "" {
			allMetrics = append(allMetrics, fmt.Sprintf("[%s] %s", q.DB, q.Metrics))
		}
		if len(q.Rows) > 0 {
			primary = q
		}
	}
	if primary == nil && len(queries) > 0 {
		primary = &queries[len(queries)-1]
	}

	res := api.ChatResult{
		Success:        true,
		Mode:           "sql",
		TargetDB:       req.Agent.TargetDB,
		Content:        lastAnswer,
		Sources:        sources,
		WebSources:     webSources,
		Model:          fastModel,
		Tier:           "agent",
		MetricsSummary: strings.Join(allMetrics, "\n"),
	}
	if primary != nil {
		res.TargetDB = primary.DB
		res.Columns = primary.Cols
		res.Rows = primary.Rows
		res.Count = len(primary.Rows)
		res.SQL = primary.SQL
	}
	if len(queries) > 1 {
		res.SQL = strings.Join(allSQLs, "\n\n")
	}
	if len(sources) > 0 && len(queries) == 0 {
		res.Mode = "rag"
	}
	if len(webSources) > 0 && len(queries) == 0 && len(sources) == 0 {
		res.Mode = "web"
	}
	if req.Stream && len(observations) == 0 {
		notify(api.Event{Type: "token", Text: lastAnswer})
	}
	return res, true
}

func (p *Pipeline) execDescribeTable(ctx context.Context, agent api.AgentInfo, guard *sqlguard.Guard, dbName, table string) string {
	conn, ok := isTableAllowedInDB(agent, dbName, table)
	if !ok {
		return fmt.Sprintf("ปฏิเสธ: ตาราง %q ไม่อยู่ในรายการที่อนุญาตของ db %q", table, dbName)
	}
	t := strings.ToLower(strings.TrimSpace(table))
	cols, rows, err := p.DB.Query(ctx, conn, "SHOW COLUMNS FROM `"+t+"`", 5*time.Second, 200)
	if err != nil {
		return "อ่านคอลัมน์ไม่สำเร็จ: " + err.Error()
	}
	fieldIdx, typeIdx, keyIdx := -1, -1, -1
	for i, c := range cols {
		switch strings.ToLower(c) {
		case "field":
			fieldIdx = i
		case "type":
			typeIdx = i
		case "key":
			keyIdx = i
		}
	}
	var out []string
	for _, r := range rows {
		if fieldIdx < 0 || fieldIdx >= len(r.Vals) {
			continue
		}
		name := fmt.Sprint(r.Vals[fieldIdx])
		// Strict PDPA: never expose sensitive columns to the LLM.
		if guard.IsSensitive(name) {
			continue
		}
		typ := ""
		if typeIdx >= 0 && typeIdx < len(r.Vals) {
			typ = fmt.Sprint(r.Vals[typeIdx])
		}
		key := ""
		if keyIdx >= 0 && keyIdx < len(r.Vals) && fmt.Sprint(r.Vals[keyIdx]) != "" {
			key = " [" + fmt.Sprint(r.Vals[keyIdx]) + "]"
		}
		out = append(out, fmt.Sprintf("%s (%s)%s", name, typ, key))
	}
	if len(out) == 0 {
		return "ไม่พบคอลัมน์ที่อนุญาตให้แสดง"
	}
	return fmt.Sprintf("ตาราง %s.%s: %s", conn, t, strings.Join(out, ", "))
}

func (p *Pipeline) execLookupValues(ctx context.Context, agent api.AgentInfo, guard *sqlguard.Guard, dbName, table, column, keyword string) string {
	conn, ok := isTableAllowedInDB(agent, dbName, table)
	if !ok {
		return fmt.Sprintf("ปฏิเสธ: ตาราง %q ไม่อยู่ในรายการที่อนุญาตของ db %q", table, dbName)
	}
	col := strings.TrimSpace(column)
	if !safeIdentRe.MatchString(col) {
		return "ปฏิเสธ: ชื่อคอลัมน์ไม่ถูกต้อง"
	}
	if guard.IsSensitive(col) || thaiPIIHdrRe.MatchString(col) {
		return "ปฏิเสธ: คอลัมน์นี้สงวนสิทธิ์ตามนโยบาย PDPA"
	}
	t := strings.ToLower(strings.TrimSpace(table))
	kw := strings.ReplaceAll(strings.TrimSpace(keyword), "'", "''")
	var q string
	if kw == "" {
		q = fmt.Sprintf("SELECT DISTINCT `%s` AS val FROM `%s` WHERE `%s` IS NOT NULL LIMIT 30", col, t, col)
	} else {
		q = fmt.Sprintf("SELECT DISTINCT `%s` AS val FROM `%s` WHERE `%s` LIKE '%%%s%%' LIMIT 30", col, t, col, kw)
	}
	vRes, cleanSQL := guard.Validate(q, []string{t})
	if !vRes.Safe {
		return "ปฏิเสธตามเกณฑ์ความปลอดภัย: " + vRes.Reason
	}
	_, rows, err := p.DB.Query(ctx, conn, cleanSQL, 8*time.Second, 30)
	if err != nil {
		return "ค้นค่าไม่สำเร็จ: " + err.Error()
	}
	if len(rows) == 0 {
		return fmt.Sprintf("ไม่พบค่าที่ตรงกับ %q ใน %s.%s.%s", keyword, conn, t, col)
	}
	var vals []string
	for _, r := range rows {
		if len(r.Vals) > 0 && r.Vals[0] != nil {
			vals = append(vals, fmt.Sprint(r.Vals[0]))
		}
	}
	return fmt.Sprintf("ค่าจริงใน %s.%s.%s (%d ค่า): %s", conn, t, col, len(vals), strings.Join(vals, " | "))
}

func (p *Pipeline) execSearchKnowledge(ctx context.Context, req api.ChatRequest, query string) (string, []api.Source) {
	if p.RAG == nil || strings.TrimSpace(req.LLM.EmbedModel) == "" {
		return "ยังไม่ได้เชื่อมต่อคลังความรู้หรือไม่มีโมเดล Embedding", nil
	}
	q := strings.TrimSpace(query)
	if q == "" {
		q = req.Question
	}
	scope := rag.Scope(req.Agent.Code, req.AllowedModuleCodes)
	if has, err := p.RAG.Has(ctx, scope); err != nil || !has {
		return "ยังไม่มีเอกสารคู่มือในคลังความรู้ของโมดูลนี้", nil
	}
	qVec, err := p.LLM.Embed(ctx, req.LLM, q)
	if err != nil {
		return "ค้นคลังความรู้ไม่สำเร็จ: " + err.Error(), nil
	}
	chunks, err := p.RAG.Chunks(ctx, scope, req.DocID)
	if err != nil || len(chunks) == 0 {
		return "ไม่พบเอกสารในคลังความรู้ของโมดูลนี้", nil
	}
	matches := rag.TopKHybrid(q, qVec, chunks, 4, 0.45)
	if len(matches) == 0 {
		return "ไม่พบบทความที่เกี่ยวข้องในคลังความรู้", nil
	}
	var b strings.Builder
	var srcs []api.Source
	for i, m := range matches {
		fmt.Fprintf(&b, "[%d] %s: %s\n", i+1, m.Chunk.Title, truncateRunes(m.Chunk.Text, 500))
		srcs = append(srcs, api.Source{
			DocID:      m.Chunk.DocID,
			Title:      m.Chunk.Title,
			ChunkIndex: m.Chunk.Index,
			PageNumber: m.Chunk.Page,
			Score:      m.Score,
			Snippet:    truncateRunes(m.Chunk.Text, 150) + "...",
		})
	}
	return b.String(), srcs
}

func (p *Pipeline) execAgentSQL(ctx context.Context, req api.ChatRequest, guard *sqlguard.Guard, dbName, rawSQL, purpose string) (*agentQueryRecord, string) {
	if strings.TrimSpace(rawSQL) == "" {
		return nil, "ไม่พบคำสั่ง SQL"
	}
	fallbackConn := req.Agent.TargetDB
	if strings.TrimSpace(dbName) != "" {
		fallbackConn = strings.TrimSpace(dbName)
	}
	sqlStr := sqlguard.OptimizeDates(rawSQL)
	resolvedConn, wl, mixedDB := resolveAgentDB(req.Agent, sqlStr, fallbackConn)
	if mixedDB {
		return nil, "ปฏิเสธ: ห้าม JOIN หรือ UNION ข้ามฐานข้อมูลในคำสั่ง SQL เดียวกัน กรุณาแยกเรียก query_sql ทีละ db (เช่น mysql 1 ครั้ง, backoffice 1 ครั้ง)"
	}
	vRes, cleanSQL := guard.Validate(sqlStr, wl)
	if !vRes.Safe {
		return nil, "ปฏิเสธตามเกณฑ์ความปลอดภัย: " + vRes.Reason
	}
	if IsCloudProvider(req.LLM) && (resolvedConn == "hosxp" || req.ModuleCode == "hosxp" || req.ModuleCode == "mra") && sqlSelectsPatientIdentity(cleanSQL) {
		return nil, "ปฏิเสธ (Cloud PDPA): ห้ามดึงรายชื่อ/HN/AN ผู้ป่วยรายบุคคล กรุณาสรุปสถิติภาพรวมเท่านั้น"
	}
	cleanSQL = sqlguard.EnsureLimit(cleanSQL, p.Cfg.DefaultLimit, p.Cfg.MaxLimit)
	cols, rows, err := p.DB.Query(ctx, resolvedConn, cleanSQL, p.Cfg.SQLTimeout, p.Cfg.MaxLimit)
	if err != nil {
		return nil, "MySQL Error: " + err.Error() + " (ลองใช้ describe_table เพื่อดูชื่อคอลัมน์จริงก่อนแก้)"
	}
	maskSensitiveRows(guard, cols, rows)
	if strings.EqualFold(strings.TrimSpace(req.Channel), "line") {
		maskLinePatientNames(cols, rows)
	}
	desc := metrics.Describe(cols, rows)
	derived := metrics.Derived(cols, rows)
	mBlock := strings.TrimSpace(strings.Join(nonEmpty(desc, derived), "\n"))

	sample := rows
	if len(sample) > 25 {
		sample = sample[:25]
	}
	rowsJSON, _ := json.Marshal(sample)
	obs := fmt.Sprintf("db=%s | rows=%d | cols=%s\nข้อมูล: %s", resolvedConn, len(rows), strings.Join(cols, ", "), string(rowsJSON))
	if mBlock != "" {
		obs += "\nตัวเลขคำนวณอัตโนมัติ:\n" + mBlock
	}
	if len(rows) == 0 {
		obs += "\n(0 แถว — ลองใช้ lookup_values เพื่อตรวจค่าจริงในคอลัมน์ก่อนสรุปว่าไม่มีข้อมูล)"
	}
	return &agentQueryRecord{
		DB:      resolvedConn,
		Purpose: purpose,
		SQL:     cleanSQL,
		Cols:    cols,
		Rows:    rows,
		Metrics: mBlock,
	}, obs
}

// whereFilterDropped checks whether revisedSQL simply deleted meaningful filter conditions (LIKE, =, IN, BETWEEN)
// that existed in origSQL — preventing silent "answer everything instead of what the user asked" regressions.
var filterTokenRe = regexp.MustCompile(`(?i)(\blike\s+'[^']+'|\bin\s*\([^)]+\)|=\s*'[^']+')`)

func whereFilterDropped(origSQL, revisedSQL string) bool {
	origTokens := filterTokenRe.FindAllString(strings.ToLower(origSQL), -1)
	if len(origTokens) == 0 {
		return false
	}
	revLower := strings.ToLower(revisedSQL)
	revTokens := filterTokenRe.FindAllString(revLower, -1)
	if len(revTokens) < len(origTokens) {
		return true
	}
	return false
}
