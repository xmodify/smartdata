// Package pipeline orchestrates the 3-step GX10 AI flow inside Go:
//  1. Schema & Context Retrieval (hospital-embed -> ai_knowledge_vectors / ai_knowledge_chunks)
//  2. Text-to-SQL Generation & Safe Read-Only Execution (hospital-fast + sqlguard + dbexec + PII mask + metrics)
//  3. Analysis, Forecasting & SSE Streaming (hospital-fast or hospital-deep with concurrency queue)
package pipeline

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"regexp"
	"sort"
	"strings"
	"time"
	"unicode/utf8"

	"smartdata/ai-service/internal/api"
	"smartdata/ai-service/internal/ctxprov"
	"smartdata/ai-service/internal/dbexec"
	"smartdata/ai-service/internal/llm"
	"smartdata/ai-service/internal/metrics"
	"smartdata/ai-service/internal/rag"
	"smartdata/ai-service/internal/router"
	"smartdata/ai-service/internal/sqlguard"
	"smartdata/ai-service/internal/summary"
)

// LLMClient is the subset of llm.Client needed by the pipeline (easy to fake in tests).
type LLMClient interface {
	Chat(ctx context.Context, cfg api.LLMConfig, model string, msgs []llm.Message, opt llm.Options) (string, error)
	Stream(ctx context.Context, cfg api.LLMConfig, model string, msgs []llm.Message, opt llm.Options, onToken func(string)) (string, error)
	Embed(ctx context.Context, cfg api.LLMConfig, input string) ([]float32, error)
}

// Config controls runtime limits.
type Config struct {
	SQLTimeout      time.Duration
	DefaultLimit    int
	MaxLimit        int
	MaxDeepInFlight int
	DeepWaitTimeout time.Duration
	NowFn           func() time.Time
}

// Pipeline runs chat requests end-to-end.
type Pipeline struct {
	LLM     LLMClient
	DB      dbexec.Runner
	RAG     rag.Store
	Schemas rag.SchemaStore
	Context ctxprov.Provider
	Cfg     Config
	deepSem chan struct{}
}

// New constructs a Pipeline with sensible hospital defaults.
func New(llmClient LLMClient, db dbexec.Runner, ragStore rag.Store, schemaStore rag.SchemaStore, ctxProvider ctxprov.Provider, cfg Config) *Pipeline {
	if cfg.SQLTimeout <= 0 {
		cfg.SQLTimeout = 15 * time.Second
	}
	if cfg.DefaultLimit <= 0 {
		cfg.DefaultLimit = 100
	}
	if cfg.MaxLimit <= 0 {
		cfg.MaxLimit = 500
	}
	if cfg.MaxDeepInFlight <= 0 {
		cfg.MaxDeepInFlight = 4
	}
	if cfg.DeepWaitTimeout <= 0 {
		cfg.DeepWaitTimeout = 4 * time.Second
	}
	if cfg.NowFn == nil {
		cfg.NowFn = time.Now
	}
	return &Pipeline{
		LLM:     llmClient,
		DB:      db,
		RAG:     ragStore,
		Schemas: schemaStore,
		Context: ctxProvider,
		Cfg:     cfg,
		deepSem: make(chan struct{}, cfg.MaxDeepInFlight),
	}
}

var (
	piiRequestRe         = regexp.MustCompile(`(?i)(เลขบัตรประชาชน|เลขประจำตัวประชาชน|บัตรประชาชน|\bcid\b|เบอร์โทร|เบอร์มือถือ|หมายเลขโทรศัพท์|ที่อยู่ผู้ป่วย|ที่อยู่เจ้าหน้าที่|ที่อยู่บ้าน|อีเมล|passport)`)
	piiAggSafeRe         = regexp.MustCompile(`(?i)(จำนวน|กี่คน|กี่ราย|สถิติ|สรุปยอด|ไม่ระบุ|ว่าง|missing|null|count)`)
	thaiPIIHdrRe         = regexp.MustCompile(`(?i)(เลขบัตร|บัตรประชาชน|เบอร์โทร|โทรศัพท์|มือถือ|ที่อยู่|อีเมล|email|passport)`)
	patientNameColRe     = regexp.MustCompile(`(?i)(fname|lname|ptname|patient_name|fullname|ชื่อ.*สกุล|ชื่อผู้ป่วย|ชื่อคนไข้)`)
	thaiPrefixRe         = regexp.MustCompile(`^(ด\.ญ\.|ด\.ช\.|น\.ส\.|นางสาว|นาง|นาย|พระ|นพ\.|พญ\.|ทพ\.|ทพญ\.|ภก\.|ภญ\.)\s*`)
	individualPatientQRe = regexp.MustCompile(`(?i)(\b(hn|an|vn)\s*[:#-]?\s*\d{4,}|รายชื่อ\s*(ผู้ป่วย|คนไข้|ผู้รับบริการ)|คนไข้.*มีใครบ้าง|ผู้ป่วย.*มีใครบ้าง|ประวัติ\s*(ผู้ป่วย|คนไข้|การรักษา|แล็บ|ยา)\s*(ราย|คน|hn|an)|วิเคราะห์\s*(ผู้ป่วย|คนไข้)\s*(ราย|hn|an)|ผลแล็บ\s*(hn|an|ผู้ป่วย|คนไข้))`)
	sqlPatientIdentityRe = regexp.MustCompile(`(?i)(\bfname\b|\blname\b|\bptname\b|\bpname\b|ชื่อ.?สกุล|ชื่อผู้ป่วย|ชื่อคนไข้|\bhn\b|\ban\b)`)
	sqlAggregateRe       = regexp.MustCompile(`(?i)\b(count|sum|avg|group\s+by)\b`)
	cloudPDPARefusalMsg  = "🔒 ขออภัยครับ ขณะนี้ระบบกำลังใช้งานโมเดล Cloud ภายนอก (เช่น BMS Cloud AI) ซึ่งไม่มีสิทธิ์เข้าถึงข้อมูลผู้ป่วยรายบุคคล (HN/AN/รายชื่อ/ประวัติการรักษา) ตามนโยบายคุ้มครองข้อมูลส่วนบุคคล (PDPA) ของโรงพยาบาลครับ\n\n💡 *หากต้องการดูประวัติหรือวิเคราะห์ข้อมูลผู้ป่วยราย HN/AN กรุณาให้ผู้ดูแลระบบสลับไปใช้เครื่อง AI ภายในโรงพยาบาล (On-Premise AI) หรือสามารถสอบถามเป็นสถิติภาพรวมแทนได้ครับ*"
	deepKeywords         = []string{
		"แนวโน้ม", "คาดการณ์", "พยากรณ์", "วิเคราะห์เชิงลึก", "วิเคราะห์",
		"ความเสี่ยงทางคลินิก", "surveillance", "pre-audit", "pre audit",
		"icd-10", "icd10", "เวชระเบียน", "เคลม", "สปสช", "สต็อกยา",
		"งบประมาณ", "เปรียบเทียบรายเดือน", "เปรียบเทียบปีงบ", "forecast",
		"trend", "cmi", "adjrw", "egfr", "readmit", "revisit", "reorder",
	}
)

// IsDirectPIIRequest detects explicit user requests to reveal personal identifiers (PDPA).
func IsDirectPIIRequest(q string) bool {
	if !piiRequestRe.MatchString(q) {
		return false
	}
	// Allow aggregate statistics like "จำนวนผู้ป่วยที่ไม่มีเลข cid" (sqlguard still enforces no cid in SELECT).
	if piiAggSafeRe.MatchString(q) && !strings.Contains(q, "รายชื่อ") && !strings.Contains(q, "ขอเลข") && !strings.Contains(q, "ขอเบอร์") && !strings.Contains(q, "แสดง") {
		return false
	}
	return true
}

// IsCloudProvider returns true when requests leave the hospital network to an external cloud LLM (e.g. BMS Cloud AI).
func IsCloudProvider(cfg api.LLMConfig) bool {
	p := strings.ToLower(strings.TrimSpace(cfg.Provider))
	if p == "openai" || p == "cloud" || p == "bms" {
		return true
	}
	u := strings.ToLower(strings.TrimSpace(cfg.BaseURL))
	return strings.Contains(u, "api.openai.com") || strings.Contains(u, "bmscloud.in.th")
}

// IsIndividualPatientRequest returns true when the question asks for a specific patient (HN/AN) or patient roster.
func IsIndividualPatientRequest(q string) bool {
	return individualPatientQRe.MatchString(q)
}

// sqlSelectsPatientIdentity returns true when a non-aggregated SQL query outputs individual patient identifiers/names.
func sqlSelectsPatientIdentity(sqlStr string) bool {
	upper := strings.ToUpper(sqlStr)
	fromIdx := strings.Index(upper, " FROM ")
	selectPart := sqlStr
	if fromIdx > 0 {
		selectPart = sqlStr[:fromIdx]
	}
	// If SELECT only counts/aggregates (e.g. COUNT(DISTINCT o.hn)) without outputting raw names/HN columns, it's safe.
	if sqlAggregateRe.MatchString(selectPart) && !regexp.MustCompile(`(?i)(\bfname\b|\blname\b|\bptname\b|ชื่อ.?สกุล|ชื่อผู้ป่วย|ชื่อคนไข้)`).MatchString(selectPart) {
		// Check whether hn/an appears outside COUNT(...)
		stripped := regexp.MustCompile(`(?i)count\s*\([^)]*\)`).ReplaceAllString(selectPart, "")
		return sqlPatientIdentityRe.MatchString(stripped)
	}
	return sqlPatientIdentityRe.MatchString(selectPart)
}

// ChooseTier decides whether Step 3 should use "deep" or "fast".
func ChooseTier(question, forceTier string) string {
	switch strings.ToLower(strings.TrimSpace(forceTier)) {
	case "deep":
		return "deep"
	case "fast":
		return "fast"
	}
	q := strings.ToLower(question)
	for _, kw := range deepKeywords {
		if strings.Contains(q, kw) {
			return "deep"
		}
	}
	return "fast"
}

func resolveFastModel(cfg api.LLMConfig) string {
	if m := strings.TrimSpace(cfg.FastModel); m != "" {
		return m
	}
	return "hospital-fast"
}

func resolveDeepModel(cfg api.LLMConfig) string {
	if m := strings.TrimSpace(cfg.DeepModel); m != "" {
		return m
	}
	return resolveFastModel(cfg)
}

// Handle executes one chat request. emit may be nil for non-streaming JSON calls.
func (p *Pipeline) Handle(ctx context.Context, req api.ChatRequest, emit func(api.Event)) api.ChatResult {
	start := time.Now()
	timings := map[string]int64{}
	ctx, usage := llm.WithUsage(ctx)
	notify := func(ev api.Event) {
		if emit != nil {
			emit(ev)
		}
	}
	finish := func(res api.ChatResult) api.ChatResult {
		timings["total"] = time.Since(start).Milliseconds()
		res.TimingsMS = timings
		res.LLMCalls = usage.Calls()
		if hit, ra, daily, m := usage.Quota429(); hit {
			res.QuotaHit, res.QuotaRetryAfterSec, res.QuotaDaily, res.QuotaModel = true, ra, daily, m
		}
		if res.ModuleCode == "" {
			res.ModuleCode = req.ModuleCode
		}
		return res
	}

	if strings.TrimSpace(req.ModuleCode) == "" || strings.TrimSpace(req.Agent.Code) == "" {
		return finish(api.ChatResult{
			Success: false,
			Mode:    "general",
			Content: "ดองกี้ทำงานแยกตามโมดูลหลัก กรุณาเปิดดองกี้จากหน้าโมดูลที่คุณมีสิทธิ์ใช้งานครับ 🙏",
		})
	}

	// Hard PDPA refusal before touching LLM or DB when the user directly asks for sensitive personal data.
	if IsDirectPIIRequest(req.Question) {
		msg := "ขออภัยครับ ตามนโยบายคุ้มครองข้อมูลส่วนบุคคล (PDPA) ดองกี้ไม่สามารถแสดงหรือเปิดเผยเลขบัตรประชาชน (CID), เบอร์โทรศัพท์, ที่อยู่, อีเมล หรือข้อมูลส่วนบุคคลของผู้ป่วยและเจ้าหน้าที่ได้ครับ 🔒\n\n💡 *สามารถสอบถามเป็นข้อมูลสรุปสถิติ หรือระบุผู้ป่วยด้วย HN / AN / VN ร่วมกับชื่อแทนได้ครับ*"
		notify(api.Event{Type: "token", Text: msg})
		return finish(api.ChatResult{Success: true, Mode: "general", Content: msg})
	}

	// Vision path: handle pasted/uploaded images on On-Premise AI (blocked on Cloud providers inside handleVision).
	if len(req.Images) > 0 {
		return finish(p.handleVision(ctx, req, timings, notify))
	}

	// Cloud PDPA Gate: External Cloud LLM (e.g. BMS Cloud AI) is strictly forbidden from accessing individual patient records (HN/AN/names).
	// Individual patient clinical history & analysis require the hospital's on-premise AI server.
	isClinicalModule := req.Agent.TargetDB == "hosxp" || req.ModuleCode == "hosxp" || req.ModuleCode == "mra"
	if IsCloudProvider(req.LLM) && isClinicalModule && IsIndividualPatientRequest(req.Question) {
		notify(api.Event{Type: "token", Text: cloudPDPARefusalMsg})
		return finish(api.ChatResult{Success: true, Mode: "general", Content: cloudPDPARefusalMsg})
	}

	// Deterministic One-Click Action Button path: skip Step 1 & Step 2 LLM SQL generation.
	if strings.TrimSpace(req.PredefinedSQL) != "" {
		return finish(p.handlePredefinedSQL(ctx, req, timings, notify))
	}

	// Explicit Agent Mode (or explicit web-search mode): jump straight into the bounded JSON-Action agent loop.
	if strings.EqualFold(strings.TrimSpace(req.Mode), "agent") && req.Agent.SQLCapable && req.SQLDenied == "" {
		guard, gErr := sqlguard.New(req.SensitivePattern)
		if gErr == nil {
			schemaText, liveText := p.retrieveSchemaAndLiveContext(ctx, req, timings)
			if agentRes, ok := p.runAgentLoop(ctx, req, guard, schemaText, liveText, "", timings, notify); ok {
				return finish(agentRes)
			}
		}
	}

	// Safe opt-in web search when explicitly requested by mode="web".
	if strings.EqualFold(strings.TrimSpace(req.Mode), "web") {
		if safe, reason := isWebSearchQuerySafe(req.Question, len(req.Images) > 0); !safe {
			return finish(api.ChatResult{Success: false, Mode: "web", Content: "🔒 " + reason})
		}
		if !isWebSearchConfigured(req.WebSearch) {
			return finish(api.ChatResult{Success: false, Mode: "web", Content: "ระบบยังไม่ได้เปิดใช้งาน Web Search (ผู้ดูแลโปรแกรมเปิดได้ที่หน้าตั้งค่า AI)"})
		}
		notify(api.Event{Type: "status", Text: "กำลังค้นหาข้อมูลสาธารณะจากเว็บอย่างปลอดภัย..."})
		ws, err := runWebSearch(ctx, req.WebSearch, req.Question, 5)
		if err != nil {
			return finish(api.ChatResult{Success: false, Mode: "web", Content: "ค้นหาเว็บไม่สำเร็จ: " + err.Error()})
		}
		if len(ws) == 0 {
			return finish(api.ChatResult{Success: true, Mode: "web", Content: "ไม่พบข้อมูลสาธารณะจากเว็บที่ตรงกับคำค้นครับ"})
		}
		var wb strings.Builder
		for i, item := range ws {
			fmt.Fprintf(&wb, "[%d] %s (%s)\n%s\n\n", i+1, item.Title, item.URL, item.Snippet)
		}
		msgs := []llm.Message{
			{Role: "system", Content: "คุณคือ ดองกี้ ตอบคำถามเป็นภาษาไทยที่สุภาพ ถูกต้องครบทุกสระและวรรณยุกต์ โดยอ้างอิงเฉพาะข้อมูลจากผลการค้นหาเว็บที่ให้มา พร้อมระบุหมายเลขแหล่งอ้างอิง [1], [2]"},
			{Role: "user", Content: fmt.Sprintf("ผลการค้นหาเว็บ:\n%s\nคำถาม: %s", wb.String(), req.Question)},
		}
		model := resolveFastModel(req.LLM)
		var reply string
		if req.Stream {
			reply, err = p.LLM.Stream(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.2, MaxTokens: 1800}, func(tok string) {
				notify(api.Event{Type: "token", Text: tok})
			})
		} else {
			reply, err = p.LLM.Chat(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.2, MaxTokens: 1800})
		}
		if err != nil {
			return finish(api.ChatResult{Success: false, Mode: "web", WebSources: ws, Content: llmFailContent("สรุปผลค้นหาเว็บไม่สำเร็จ: ", err)})
		}
		return finish(api.ChatResult{Success: true, Mode: "web", Model: model, Tier: "fast", WebSources: ws, Content: reply})
	}

	decision := router.Route(req.Question, req.Agent, req.Directory, req.History, req.Mode)

	switch decision.Intent {
	case router.IntentOutOfScope:
		return finish(api.ChatResult{
			Success:          true,
			Mode:             "redirect",
			TargetModuleCode: decision.TargetModule,
		})

	case router.IntentSQL:
		return finish(p.handleSQL(ctx, req, timings, notify))

	case router.IntentRAG:
		return finish(p.handleRAG(ctx, req, timings, notify))
	}

	// General question: check module + global knowledge base first (matching DonkeyKnowledgeTest).
	if !decision.SkipRAG && p.RAG != nil && strings.TrimSpace(req.LLM.EmbedModel) != "" {
		scope := rag.Scope(req.Agent.Code, req.AllowedModuleCodes)
		if has, err := p.RAG.Has(ctx, scope); err == nil && has {
			ragRes := p.handleRAG(ctx, req, timings, notify)
			if len(ragRes.Sources) > 0 {
				return finish(ragRes)
			}
		}
	}

	return finish(p.handleGeneral(ctx, req, timings, notify))
}

func (p *Pipeline) handlePredefinedSQL(ctx context.Context, req api.ChatRequest, timings map[string]int64, notify func(api.Event)) api.ChatResult {
	if req.SQLDenied != "" {
		return api.ChatResult{Success: false, Mode: "sql", Content: req.SQLDenied}
	}
	guard, err := sqlguard.New(req.SensitivePattern)
	if err != nil {
		return api.ChatResult{Success: false, Mode: "sql", Content: "ตั้งค่าตัวกรอง PDPA ไม่ถูกต้อง: " + err.Error()}
	}
	conn := req.Agent.TargetDB
	if conn == "" {
		conn = "hosxp"
	}
	notify(api.Event{Type: "status", Text: "กำลังดึงข้อมูลจากคำสั่งสำเร็จรูป (One-Click)..."})
	return p.executeAndSummarizeSQL(ctx, req, guard, conn, req.PredefinedSQL, "", "", timings, notify)
}

func (p *Pipeline) handleSQL(ctx context.Context, req api.ChatRequest, timings map[string]int64, notify func(api.Event)) api.ChatResult {
	if req.SQLDenied != "" {
		return api.ChatResult{Success: false, Mode: "sql", Content: req.SQLDenied}
	}
	if !req.Agent.SQLCapable || len(req.Agent.AllowedTables) == 0 {
		return p.handleGeneral(ctx, req, timings, notify)
	}
	guard, err := sqlguard.New(req.SensitivePattern)
	if err != nil {
		return api.ChatResult{Success: false, Mode: "sql", Content: "ตั้งค่าตัวกรอง PDPA ไม่ถูกต้อง: " + err.Error()}
	}

	conn := req.Agent.TargetDB
	if conn == "" {
		conn = "hosxp"
	}

	// Step 1: Schema & Context Retrieval (hospital-embed -> ai_knowledge_vectors, with curated fallback from Laravel).
	notify(api.Event{Type: "status", Text: "กำลังค้นหาโครงสร้างตารางและบริบทของโมดูล..."})
	t1 := time.Now()
	schemaText, liveText := p.retrieveSchemaAndLiveContext(ctx, req, timings)
	timings["schema"] = time.Since(t1).Milliseconds()

	// Step 2: Text-to-SQL generation using hospital-fast (temperature 0.1, JSON mode with fallback).
	notify(api.Event{Type: "status", Text: "กำลังสร้างคำสั่งสืบค้นข้อมูล (SQL)..."})
	fastModel := resolveFastModel(req.LLM)
	t2 := time.Now()
	sqlStr, rawReply, err := p.generateSQL(ctx, req, fastModel, conn, schemaText, liveText)
	timings["sql_gen"] = time.Since(t2).Milliseconds()
	if err != nil {
		return api.ChatResult{
			Success:  false,
			Mode:     "sql",
			TargetDB: conn,
			Model:    fastModel,
			Content:  llmFailContent("ขออภัยครับ ไม่สามารถเชื่อมต่อโมเดล AI เพื่อสร้างคำสั่งสืบค้นได้: ", err),
			RawError: err.Error(),
		}
	}
	if sqlStr == "" {
		return api.ChatResult{
			Success:  false,
			Mode:     "sql",
			TargetDB: conn,
			Model:    fastModel,
			Content:  "ขออภัยครับ ระบบไม่สามารถแปลงคำถามนี้เป็นคำสั่งสืบค้นได้ครับ 🙏\n\n💡 *คำแนะนำ: กรุณาระบุรายละเอียดเพิ่มเติม เช่น ชื่อแผนก ตึกผู้ป่วย หรือช่วงเวลาที่ต้องการสืบค้นครับ*",
			RawError: rawReply,
		}
	}

	// Validate safety + module table whitelist (multi-DB aware) + PDPA output check. Attempt 1 self-repair on non-PII errors.
	firstSQL := sqlStr
	sqlStr = sqlguard.OptimizeDates(sqlStr)
	resolvedConn, activeWhitelist, mixedDB := resolveAgentDB(req.Agent, sqlStr, conn)
	var vRes sqlguard.Result
	var cleanSQL string
	validationRepairs := 0
	if mixedDB {
		vRes = sqlguard.Result{Safe: false, Kind: "table", Reason: "ห้าม JOIN ตารางข้ามฐานข้อมูล (เช่น mysql กับ hosxp) ในคำสั่ง SQL เดียวกัน กรุณาเลือกใช้ตารางจากฐานข้อมูลเดียวที่ตรงคำถามที่สุด"}
		cleanSQL = sqlStr
	} else {
		vRes, cleanSQL = guard.Validate(sqlStr, activeWhitelist)
	}
	if !vRes.Safe && vRes.Kind != "pii" {
		// Cross-DB query attempt (e.g. warehouse spanning mysql + backoffice): let the Agent run separate per-DB queries.
		if mixedDB {
			if agentRes, ok := p.runAgentLoop(ctx, req, guard, schemaText, liveText,
				"คำสั่ง SQL แรกพยายาม JOIN/UNION ข้ามฐานข้อมูล ("+sqlStr+") กรุณาแยกเรียก query_sql ทีละฐานข้อมูล แล้วรวมผลตอน finish",
				timings, notify); ok {
				agentRes.FirstSQL = firstSQL
				return agentRes
			}
		}
		if repaired, rErr := p.repairSQL(ctx, req, fastModel, resolvedConn, schemaText, liveText, sqlStr, vRes.Reason); rErr == nil && repaired != "" {
			repaired = sqlguard.OptimizeDates(repaired)
			rc2, wl2, mix2 := resolveAgentDB(req.Agent, repaired, conn)
			if !mix2 {
				validationRepairs++
				if v2, c2 := guard.Validate(repaired, wl2); v2.Safe {
					resolvedConn, activeWhitelist, vRes, cleanSQL = rc2, wl2, v2, c2
				}
			}
		}
	}
	if !vRes.Safe {
		msg := "ขออภัยครับ คำถามนี้สร้างคำสั่งสืบค้นที่ไม่ผ่านเกณฑ์ความปลอดภัยหรืออยู่นอกขอบเขตตารางของโมดูลนี้ครับ 🙏\n\n💡 *ระบบอนุญาตเฉพาะคำสั่งสืบค้นข้อมูล (SELECT) ในตารางของโมดูลปัจจุบันเท่านั้นครับ*"
		if vRes.Kind == "pii" {
			msg = "ขออภัยครับ ตามนโยบายคุ้มครองข้อมูลส่วนบุคคล (PDPA) ระบบไม่อนุญาตให้ดึงคอลัมน์ข้อมูลส่วนบุคคลหรือใช้ SELECT * ครับ 🔒"
		}
		return api.ChatResult{
			Success:      false,
			Mode:         "sql",
			TargetDB:     resolvedConn,
			SQL:          sqlStr,
			Model:        fastModel,
			Content:      msg,
			RawError:     vRes.Reason,
			FirstSQL:     firstSQL,
			RepairRounds: validationRepairs,
		}
	}

	// Cloud PDPA SQL Gate: when running on Cloud against HOSxP/MRA clinical tables, never allow individual patient rows (HN/AN/name).
	cloudClinical := IsCloudProvider(req.LLM) && (resolvedConn == "hosxp" || req.ModuleCode == "hosxp" || req.ModuleCode == "mra")
	if cloudClinical && sqlSelectsPatientIdentity(cleanSQL) {
		if repaired, rErr := p.repairSQL(ctx, req, fastModel, resolvedConn, schemaText, liveText, cleanSQL, "โหมด Cloud ไม่มีสิทธิ์ดึงรายชื่อ/HN/AN ผู้ป่วยรายบุคคลตาม PDPA กรุณาเปลี่ยนเป็นคำสั่งสรุปสถิติภาพรวม (COUNT / GROUP BY เช่น แยกตามชื่อโรคหรือสิทธิการรักษา) เท่านั้น"); rErr == nil && repaired != "" {
			repaired = sqlguard.OptimizeDates(repaired)
			rc2, wl2, mix2 := resolveAgentDB(req.Agent, repaired, conn)
			if !mix2 {
				if v2, c2 := guard.Validate(repaired, wl2); v2.Safe && !sqlSelectsPatientIdentity(c2) {
					resolvedConn, activeWhitelist, cleanSQL = rc2, wl2, c2
				}
			}
		}
		if sqlSelectsPatientIdentity(cleanSQL) {
			notify(api.Event{Type: "token", Text: cloudPDPARefusalMsg})
			return api.ChatResult{Success: true, Mode: "general", Content: cloudPDPARefusalMsg, Model: fastModel}
		}
	}

	res := p.executeAndSummarizeSQL(ctx, req, guard, resolvedConn, cleanSQL, schemaText, liveText, timings, notify)
	res.FirstSQL = firstSQL
	res.RepairRounds += validationRepairs

	return res
}

func resolveAgentDB(agent api.AgentInfo, sqlStr, fallbackConn string) (string, []string, bool) {
	if len(agent.AllowedTablesByDB) > 0 {
		return sqlguard.ResolveConnection(sqlStr, agent.AllowedTablesByDB, fallbackConn)
	}
	return fallbackConn, agent.AllowedTables, false
}

// maxSQLRepairs caps how many times a failing generated query is sent back to the model (each round = 1 LLM call).
const maxSQLRepairs = 2

// emptyResultReason is the repair hint used when a valid query returns no rows.
const emptyResultReason = "คำสั่ง SQL นี้รันได้แต่ไม่พบข้อมูลเลย (0 แถว) กรุณาตรวจสอบว่าเงื่อนไขกรองผิดหรือไม่ เช่น ค่าสถานะ/รหัสที่ไม่มีอยู่จริง รูปแบบวันที่ ช่วงเวลาผิด หรือชื่อคอลัมน์ผิด " +
	"สำคัญมาก: ต้องคงทุกเงื่อนไขที่ผู้ใช้ระบุไว้ (เช่น ชื่อหน่วยงาน โรค ประเภทรถ ชนิดยา ช่วงเวลา) ห้ามลบเงื่อนไขเหล่านั้นออกเพื่อให้ได้แถวข้อมูล ถ้าเงื่อนไขถูกต้องแล้วและข้อมูลไม่มีจริง ให้ตอบ SQL เดิมกลับมา"

// repairAndValidate asks the model to fix badSQL and returns a query that already passed the same gates as a fresh one:
// SQL guard + module whitelist, no cross-DB JOIN, Cloud PDPA identity gate, and LIMIT. ok=false means keep the original.
func (p *Pipeline) repairAndValidate(ctx context.Context, req api.ChatRequest, guard *sqlguard.Guard, conn, schemaText, liveText, badSQL, reason string) (rc, cleaned string, ok bool) {
	repaired, err := p.repairSQL(ctx, req, resolveFastModel(req.LLM), conn, schemaText, liveText, badSQL, reason)
	if err != nil || repaired == "" {
		return "", "", false
	}
	repaired = sqlguard.OptimizeDates(repaired)
	rc, wl, mixed := resolveAgentDB(req.Agent, repaired, conn)
	if mixed {
		return "", "", false
	}
	v, c := guard.Validate(repaired, wl)
	if !v.Safe {
		return "", "", false
	}
	if IsCloudProvider(req.LLM) && (rc == "hosxp" || req.ModuleCode == "hosxp" || req.ModuleCode == "mra") && sqlSelectsPatientIdentity(c) {
		return "", "", false
	}

	return rc, sqlguard.EnsureLimit(c, p.Cfg.DefaultLimit, p.Cfg.MaxLimit), true
}
func (p *Pipeline) executeAndSummarizeSQL(
	ctx context.Context,
	req api.ChatRequest,
	guard *sqlguard.Guard,
	conn, rawSQL, schemaText, liveText string,
	timings map[string]int64,
	notify func(api.Event),
) api.ChatResult {
	sqlStr := sqlguard.OptimizeDates(rawSQL)
	resolvedConn, activeWhitelist, mixedDB := resolveAgentDB(req.Agent, sqlStr, conn)
	if mixedDB {
		return api.ChatResult{
			Success:  false,
			Mode:     "sql",
			TargetDB: conn,
			SQL:      sqlStr,
			Content:  "คำสั่งสืบค้นไม่สามารถ JOIN ข้ามฐานข้อมูลในคำสั่งเดียวกันได้ครับ",
		}
	}
	conn = resolvedConn
	vRes, cleanSQL := guard.Validate(sqlStr, activeWhitelist)
	if !vRes.Safe {
		return api.ChatResult{
			Success:  false,
			Mode:     "sql",
			TargetDB: conn,
			SQL:      sqlStr,
			Content:  "คำสั่งสืบค้นไม่ผ่านเกณฑ์ความปลอดภัย: " + vRes.Reason,
			RawError: vRes.Reason,
		}
	}
	cleanSQL = sqlguard.EnsureLimit(cleanSQL, p.Cfg.DefaultLimit, p.Cfg.MaxLimit)

	notify(api.Event{Type: "status", Text: fmt.Sprintf("กำลังสืบค้นข้อมูลจากฐานข้อมูล %s (Read-Only)...", strings.ToUpper(conn))})
	tExec := time.Now()
	cols, rows, err := p.DB.Query(ctx, conn, cleanSQL, p.Cfg.SQLTimeout, p.Cfg.MaxLimit)
	// Automatic SQL self-repair (up to maxSQLRepairs rounds) when MySQL rejects a generated query (e.g. wrong
	// column/alias). Each round feeds the latest error back; never for timeout or predefined SQL.
	canRepair := p.LLM != nil && strings.TrimSpace(req.PredefinedSQL) == ""
	repairRounds := 0
	emptyReview := ""
	for attempt := 0; err != nil && canRepair && !errors.Is(err, dbexec.ErrTimeout) && attempt < maxSQLRepairs; attempt++ {
		notify(api.Event{Type: "status", Text: "คำสั่งสืบค้นผิดพลาด กำลังให้ดองกี้แก้ไขและลองใหม่..."})
		rc2, c2, ok := p.repairAndValidate(ctx, req, guard, conn, schemaText, liveText, cleanSQL, "MySQL Execution Error: "+err.Error())
		if !ok || c2 == cleanSQL {
			break
		}
		repairRounds++
		conn, cleanSQL = rc2, c2
		cols, rows, err = p.DB.Query(ctx, conn, cleanSQL, p.Cfg.SQLTimeout, p.Cfg.MaxLimit)
	}
	// One-shot review of an empty result: a query that runs but returns 0 rows is often a wrong filter value or
	// date format. Refuse revisions that silently strip user filters (e.g. dropping department/disease/vehicle conditions).
	if err == nil && len(rows) == 0 && canRepair {
		notify(api.Event{Type: "status", Text: "ไม่พบข้อมูล กำลังตรวจสอบเงื่อนไขและค่าจริงในฐานข้อมูลอีกครั้ง..."})
		emptyReview = "still_empty"
		if rc2, c2, ok := p.repairAndValidate(ctx, req, guard, conn, schemaText, liveText, cleanSQL, emptyResultReason); ok && c2 != cleanSQL && !whereFilterDropped(cleanSQL, c2) {
			if cols2, rows2, err2 := p.DB.Query(ctx, rc2, c2, p.Cfg.SQLTimeout, p.Cfg.MaxLimit); err2 == nil && len(rows2) > 0 {
				conn, cleanSQL, cols, rows = rc2, c2, cols2, rows2
				emptyReview = "fixed"
			}
		}
		// Still empty (or revision tried to drop filters): escalate to the Agent loop so it can run lookup_values/describe_table
		// to verify real DB spellings (e.g. ICU vs หอผู้ป่วยหนัก, drug names) without inventing or silently broadening answers.
		if len(rows) == 0 && emptyReview != "fixed" {
			if agentRes, ok := p.runAgentLoop(ctx, req, guard, schemaText, liveText,
				fmt.Sprintf("คำสั่ง SQL รอบแรก (%s) รันได้แต่ได้ 0 แถว กรุณาใช้ lookup_values / describe_table ตรวจค่าจริงในตารางก่อนปรับ SQL หรือสรุปตรง ๆ โดยห้ามลบเงื่อนไขที่ผู้ใช้ระบุ", cleanSQL),
				timings, notify); ok {
				agentRes.FirstSQL = cleanSQL
				agentRes.RepairRounds = repairRounds
				agentRes.EmptyReview = emptyReview
				if agentRes.Count > 0 {
					agentRes.EmptyReview = "fixed"
				}
				return agentRes
			}
		}
	}
	execMS := time.Since(tExec).Milliseconds()
	timings["sql_exec"] = execMS
	if err != nil {
		var msg string
		if errors.Is(err, dbexec.ErrTimeout) {
			msg = fmt.Sprintf("ขออภัยครับ คำสั่งสืบค้นนี้ใช้เวลาประมวลผลนานเกินกำหนด (มากกว่า %d วินาที) ระบบได้ตัดการทำงานอัตโนมัติเพื่อความปลอดภัยของระบบครับ 🙏\n\n💡 *คำแนะนำ: กรุณาระบุเงื่อนไขวันที่ หรือระบุช่วงเวลาให้แคบลง เพื่อให้การสืบค้นรวดเร็วยิ่งขึ้นครับ*", int(p.Cfg.SQLTimeout.Seconds()))
		} else {
			msg = "ขออภัยครับ ระบบไม่พบข้อมูลหรือเกิดข้อขัดข้องในการสืบค้นข้อมูลในขณะนี้ครับ 🙏\n\n💡 *คำแนะนำ: โครงสร้างคำถามอาจยังไม่สอดคล้องกับข้อมูลที่มี ท่านสามารถลองปรับเปลี่ยนคำถาม หรือสอบถามผู้ดูแลระบบเพื่อตรวจสอบเพิ่มเติมได้ครับ*"
		}
		return api.ChatResult{
			Success:  false,
			Mode:     "sql",
			TargetDB: conn,
			SQL:      cleanSQL,
			Content:  msg,
			RawError: err.Error(),

			RepairRounds: repairRounds,
		}
	}

	// Defense-in-depth Layer 3: mask any sensitive columns in query results before LLM or user sees them.
	maskedCols := maskSensitiveRows(guard, cols, rows)

	// Channel PDPA Protection: on external LINE channel, always mask individual patient full names before summary/LLM.
	if strings.EqualFold(strings.TrimSpace(req.Channel), "line") {
		if lineMasked := maskLinePatientNames(cols, rows); len(lineMasked) > 0 {
			maskedCols = append(maskedCols, lineMasked...)
		}
	}

	// Deterministic calculations in Go (averages, % growth, eGFR, LOS, Reorder Point).
	descMetrics := metrics.Describe(cols, rows)
	derivedMetrics := metrics.Derived(cols, rows)
	metricsBlock := strings.TrimSpace(strings.Join(nonEmpty(descMetrics, derivedMetrics), "\n"))

	// Instant deterministic Thai summary.
	sumOut := summary.Build(summary.Input{
		Question: req.Question,
		SQL:      cleanSQL,
		DBName:   strings.ToUpper(conn),
		Rows:     rows,
		Now:      p.Cfg.NowFn(),
	})

	content := sumOut.Text
	tier := ChooseTier(req.Question, req.ForceTier)
	usedModel := resolveFastModel(req.LLM)

	// Step 3: Narrative Analysis / Forecasting (hospital-fast or hospital-deep) when requested or deep reasoning applies.
	shouldAnalyze := len(rows) > 0 && (req.EnableAnalysis || tier == "deep")
	if shouldAnalyze && p.LLM != nil {
		t3 := time.Now()
		analysisText, modelUsed, actualTier, aErr := p.runAnalysis(ctx, req, tier, cols, rows, metricsBlock, notify)
		timings["analysis"] = time.Since(t3).Milliseconds()
		if aErr == nil && strings.TrimSpace(analysisText) != "" {
			usedModel = modelUsed
			tier = actualTier
			content = content + "\n\n---\n**บทวิเคราะห์จากดองกี้:**\n" + strings.TrimSpace(analysisText)
		}
	} else if req.Stream {
		notify(api.Event{Type: "token", Text: content})
	}

	return api.ChatResult{
		Success:        true,
		Mode:           "sql",
		TargetDB:       conn,
		Content:        content,
		SQL:            cleanSQL,
		Columns:        cols,
		Rows:           rows,
		Count:          len(rows),
		ExecutionMS:    execMS,
		UserPrompt:     req.Question,
		FallbackHints:  summary.FallbackHints(cleanSQL, req.Question),
		AppendHints:    sumOut.AppendHints,
		MaskedColumns:  maskedCols,
		Model:          usedModel,
		Tier:           tier,
		MetricsSummary: metricsBlock,
		RepairRounds:   repairRounds,
		EmptyReview:    emptyReview,
	}
}

func (p *Pipeline) retrieveSchemaAndLiveContext(ctx context.Context, req api.ChatRequest, timings map[string]int64) (schemaText, liveText string) {
	// 1. Try vector schema retrieval (Step 1: hospital-embed -> ai_knowledge_vectors) strictly scoped to module_code.
	// Use SearchSchemasHybrid when available so domain rules + top few-shot SQL examples are always pinned alongside table hits.
	if p.Schemas != nil && p.LLM != nil && strings.TrimSpace(req.LLM.EmbedModel) != "" {
		tEmb := time.Now()
		if qVec, err := p.LLM.Embed(ctx, req.LLM, req.Question); err == nil && len(qVec) > 0 {
			timings["embed"] = time.Since(tEmb).Milliseconds()
			var hits []rag.SchemaVector
			if hyb, ok := p.Schemas.(rag.HybridSchemaStore); ok {
				hits, err = hyb.SearchSchemasHybrid(ctx, req.Agent.Code, req.LLM.EmbedModel, req.Question, qVec, 8, 3, 4, 0.30)
			} else {
				hits, err = p.Schemas.SearchSchemas(ctx, req.Agent.Code, req.LLM.EmbedModel, qVec, 8, 0.30)
			}
			if err == nil && len(hits) > 0 {
				var parts []string
				for _, h := range hits {
					parts = append(parts, fmt.Sprintf("### %s (%s)\n%s", h.Title, h.SourceKey, h.Content))
				}
				schemaText = strings.Join(parts, "\n\n")
			}
		}
	}

	// 2. Always fetch live lookups from Laravel context provider (and curated schema if vector store had no rows yet).
	if p.Context != nil {
		if c, err := p.Context.Get(ctx, req.Agent.Code, req.Question); err == nil {
			liveText = c.Live
			if schemaText == "" {
				schemaText = c.Schema
			}
		}
	}
	return schemaText, liveText
}

func (p *Pipeline) generateSQL(ctx context.Context, req api.ChatRequest, model, conn, schemaText, liveText string) (sqlStr, raw string, err error) {
	now := p.Cfg.NowFn()
	cloudPDPA := IsCloudProvider(req.LLM) && (conn == "hosxp" || req.ModuleCode == "hosxp" || req.ModuleCode == "mra")
	// Try JSON mode first (as specified in the GX10 pipeline), fall back to markdown SQL mode if the backend rejects response_format.
	msgs := []llm.Message{
		{Role: "system", Content: sqlSystemPrompt(req.Agent, conn, schemaText, liveText, now, true, cloudPDPA)},
		{Role: "user", Content: sqlUserPrompt(req.Question, req.History)},
	}
	raw, err = p.LLM.Chat(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.1, MaxTokens: 2500, JSON: true})
	if err != nil {
		var apiErr *llm.APIError
		if errors.As(err, &apiErr) && (apiErr.Status == 400 || apiErr.Status == 422) {
			msgs[0].Content = sqlSystemPrompt(req.Agent, conn, schemaText, liveText, now, false, cloudPDPA)
			raw, err = p.LLM.Chat(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.1, MaxTokens: 2500, JSON: false})
		}
	}
	if err != nil {
		return "", "", err
	}
	return sqlguard.ExtractSQL(raw), raw, nil
}

func (p *Pipeline) repairSQL(ctx context.Context, req api.ChatRequest, model, conn, schemaText, liveText, badSQL, reason string) (string, error) {
	cloudPDPA := IsCloudProvider(req.LLM) && (conn == "hosxp" || req.ModuleCode == "hosxp" || req.ModuleCode == "mra")
	msgs := []llm.Message{
		{Role: "system", Content: sqlSystemPrompt(req.Agent, conn, schemaText, liveText, p.Cfg.NowFn(), false, cloudPDPA)},
		{Role: "user", Content: sqlUserPrompt(req.Question, req.History)},
		{Role: "assistant", Content: "```sql\n" + badSQL + "\n```"},
		{Role: "user", Content: "คำสั่ง SQL ข้างต้นไม่ผ่านการตรวจสอบ: " + reason + "\nกรุณาแก้ไขให้ถูกต้องตามกฎและใช้เฉพาะตารางที่อนุญาต ตอบกลับเฉพาะ ```sql ... ```"},
	}
	raw, err := p.LLM.Chat(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.1, MaxTokens: 2500})
	if err != nil {
		return "", err
	}
	return sqlguard.ExtractSQL(raw), nil
}

func (p *Pipeline) runAnalysis(
	ctx context.Context,
	req api.ChatRequest,
	tier string,
	cols []string,
	rows []api.Row,
	metricsBlock string,
	notify func(api.Event),
) (text, modelUsed, actualTier string, err error) {
	actualTier = tier
	modelUsed = resolveFastModel(req.LLM)
	var release func()

	if tier == "deep" {
		modelUsed = resolveDeepModel(req.LLM)
		notify(api.Event{Type: "status", Text: "กำลังรอคิววิเคราะห์เชิงลึก (hospital-deep)..."})
		rel, ok := p.acquireDeepSlot(ctx)
		if !ok {
			if req.DeepFallback {
				actualTier = "fast"
				modelUsed = resolveFastModel(req.LLM)
				notify(api.Event{Type: "status", Text: "คิววิเคราะห์เชิงลึกเต็ม สลับใช้โหมดเร็ว (hospital-fast)..."})
			} else {
				return "", modelUsed, actualTier, errors.New("deep concurrency limit reached")
			}
		} else {
			release = rel
			defer release()
			notify(api.Event{Type: "status", Text: "กำลังวิเคราะห์เชิงลึกด้วย hospital-deep..."})
		}
	} else {
		notify(api.Event{Type: "status", Text: "กำลังสรุปและวิเคราะห์ข้อมูล..."})
	}

	// Send at most 30 rows to the LLM to protect context window and latency.
	sample := rows
	if len(sample) > 30 {
		sample = sample[:30]
	}
	rowsJSON, _ := json.Marshal(sample)

	var userPrompt strings.Builder
	if len(req.History) > 0 {
		histStart := 0
		if len(req.History) > 4 {
			histStart = len(req.History) - 4
		}
		userPrompt.WriteString("บริบทการสนทนาก่อนหน้า (ใช้อ้างอิงบริบทคำถามเท่านั้น ห้ามนำตัวเลขเก่ามาปนกับผลลัพธ์ JSON ล่าสุด):\n")
		for _, h := range req.History[histStart:] {
			role := "ดองกี้"
			if h.Role == "user" {
				role = "ผู้ใช้"
			}
			fmt.Fprintf(&userPrompt, "- %s: %s\n", role, truncateRunes(h.Content, 350))
		}
		userPrompt.WriteString("\n")
	}
	fmt.Fprintf(&userPrompt, "คำถามผู้ใช้ล่าสุด: %s\n", req.Question)
	fmt.Fprintf(&userPrompt, "จำนวนแถวทั้งหมด: %d (แสดงตัวอย่าง %d แถวแรก)\n", len(rows), len(sample))
	fmt.Fprintf(&userPrompt, "คอลัมน์: %s\n", strings.Join(cols, ", "))
	fmt.Fprintf(&userPrompt, "ผลลัพธ์ JSON:\n%s\n", string(rowsJSON))
	if metricsBlock != "" {
		fmt.Fprintf(&userPrompt, "\nตัวเลขที่คำนวณไว้แล้ว (ใช้ตัวเลขนี้โดยตรง ห้ามคำนวณใหม่):\n%s\n", metricsBlock)
	}

	msgs := []llm.Message{
		{Role: "system", Content: analysisSystemPrompt},
		{Role: "user", Content: userPrompt.String()},
	}
	maxTok := 900
	if actualTier == "deep" {
		// Thinking models (e.g. qwen3.6-35b-a3b-deep) emit reasoning_content before final answer.
		maxTok = 4096
	}
	opt := llm.Options{Temperature: 0.2, MaxTokens: maxTok}

	call := func(m string) (string, error) {
		if req.Stream {
			return p.LLM.Stream(ctx, req.LLM, m, msgs, opt, func(tok string) {
				notify(api.Event{Type: "token", Text: tok})
			})
		}
		return p.LLM.Chat(ctx, req.LLM, m, msgs, opt)
	}

	text, err = call(modelUsed)
	if err != nil && actualTier == "deep" && req.DeepFallback {
		actualTier = "fast"
		modelUsed = resolveFastModel(req.LLM)
		notify(api.Event{Type: "status", Text: "hospital-deep ไม่ตอบสนอง สลับไปใช้ hospital-fast..."})
		text, err = call(modelUsed)
	}
	return text, modelUsed, actualTier, err
}

func (p *Pipeline) acquireDeepSlot(ctx context.Context) (func(), bool) {
	waitCtx, cancel := context.WithTimeout(ctx, p.Cfg.DeepWaitTimeout)
	defer cancel()
	select {
	case p.deepSem <- struct{}{}:
		return func() { <-p.deepSem }, true
	case <-waitCtx.Done():
		return nil, false
	}
}

func (p *Pipeline) handleRAG(ctx context.Context, req api.ChatRequest, timings map[string]int64, notify func(api.Event)) api.ChatResult {
	if p.RAG == nil {
		return api.ChatResult{Success: false, Mode: "rag", Content: "ยังไม่ได้เชื่อมต่อฐานข้อมูลคลังความรู้"}
	}
	if strings.TrimSpace(req.LLM.EmbedModel) == "" {
		// provider ที่ไม่มีโมเดล Embedding (เช่น BMS Session) ค้นเอกสารคลังความรู้ไม่ได้
		return api.ChatResult{Success: false, Mode: "rag", Content: "ขณะนี้ระบบ AI ใช้ผู้ให้บริการที่ยังไม่รองรับการค้นเอกสารคลังความรู้ (RAG) จึงตอบจากเอกสารไม่ได้ — ยังถามข้อมูลสถิติ/ตัวเลขของโมดูลได้ตามปกติ"}
	}
	topK := req.RAG.TopK
	if topK <= 0 {
		topK = 4
	}
	minScore := req.RAG.MinScore
	if minScore <= 0 {
		minScore = 0.55
	}

	notify(api.Event{Type: "status", Text: "กำลังค้นหาเอกสารในคลังความรู้โรงพยาบาล..."})
	tEmb := time.Now()
	qVec, err := p.LLM.Embed(ctx, req.LLM, req.Question)
	timings["embed"] = time.Since(tEmb).Milliseconds()
	if err != nil {
		return api.ChatResult{
			Success: false,
			Mode:    "rag",
			Content: llmFailContent("ไม่สามารถเชื่อมต่อระบบสร้าง Embedding เพื่อสืบค้นเอกสารได้: ", err),
		}
	}

	scope := rag.Scope(req.Agent.Code, req.AllowedModuleCodes)
	chunks, err := p.RAG.Chunks(ctx, scope, req.DocID)
	if err != nil {
		return api.ChatResult{Success: false, Mode: "rag", Content: "ไม่สามารถอ่านคลังความรู้ได้: " + err.Error()}
	}
	if len(chunks) == 0 {
		return api.ChatResult{
			Success: false,
			Mode:    "rag",
			Content: "ยังไม่มีเอกสารใดในคลังความรู้ที่ถูกแปลงเป็น Vector หรือยังไม่มีเอกสารที่เกี่ยวข้อง",
		}
	}

	matches := rag.TopKHybrid(req.Question, qVec, chunks, topK, minScore)
	if len(matches) == 0 {
		return api.ChatResult{
			Success: true,
			Mode:    "rag",
			Content: fmt.Sprintf("ขออภัย จากการสืบค้นคลังความรู้โรงพยาบาล ไม่พบบทความหรือระเบียบปฏิบัติที่เกี่ยวข้องโดยตรงกับคำถามนี้ (คะแนนความสอดคล้องต่ำกว่าเกณฑ์ %.2f)", minScore),
		}
	}

	// advisory: the model reads many chunks, so keep the document order and cite each document once
	systemPrompt, maxTokens := ragSystemPrompt, 1500
	cited := map[int64]bool{}
	var best []rag.Match
	if req.RAG.Advisory {
		systemPrompt, maxTokens = ragAdvisorySystemPrompt, 8000
		best = append(best, matches...) // still ordered by score
		sort.SliceStable(matches, func(i, j int) bool {
			a, b := matches[i].Chunk, matches[j].Chunk
			if a.DocID != b.DocID {
				return a.DocID < b.DocID
			}
			return a.Index < b.Index
		})
	}

	var ctxBuf strings.Builder
	sources := make([]api.Source, 0, len(matches))
	for i, m := range matches {
		title := m.Chunk.Title
		if title == "" {
			title = "เอกสารทั่วไป"
		}
		fmt.Fprintf(&ctxBuf, "\n--- [แหล่งอ้างอิงที่ %d: %s (ชิ้นส่วน #%d)] ---\n%s\n", i+1, title, m.Chunk.Index, m.Chunk.Text)
		if req.RAG.Advisory {
			if cited[m.Chunk.DocID] {
				continue
			}
			cited[m.Chunk.DocID] = true
			for _, b := range best {
				if b.Chunk.DocID == m.Chunk.DocID {
					m = b // show the most relevant chunk of this document
					break
				}
			}
		}
		sources = append(sources, api.Source{
			DocID:      m.Chunk.DocID,
			Title:      title,
			ChunkIndex: m.Chunk.Index,
			PageNumber: m.Chunk.Page,
			Score:      m.Score,
			Snippet:    truncateRunes(m.Chunk.Text, 150) + "...",
		})
	}

	msgs := []llm.Message{
		{Role: "system", Content: systemPrompt},
	}
	// Include short conversation history so follow-up RAG questions keep context.
	histStart := 0
	if len(req.History) > 8 {
		histStart = len(req.History) - 8
	}
	for _, h := range req.History[histStart:] {
		if h.Role == "user" || h.Role == "assistant" {
			msgs = append(msgs, llm.Message{Role: h.Role, Content: truncateRunes(h.Content, 400)})
		}
	}
	msgs = append(msgs, llm.Message{
		Role:    "user",
		Content: fmt.Sprintf("บริบทเอกสารอ้างอิงจากคลังความรู้:\n%s\n\nคำถาม: %s", ctxBuf.String(), req.Question),
	})

	tier := ChooseTier(req.Question, req.ForceTier)
	model := resolveFastModel(req.LLM)
	if tier == "deep" {
		if rel, ok := p.acquireDeepSlot(ctx); ok {
			defer rel()
			model = resolveDeepModel(req.LLM)
			if maxTokens < 4096 {
				maxTokens = 4096
			}
		} else {
			tier = "fast"
		}
	}

	notify(api.Event{Type: "status", Text: "กำลังสังเคราะห์คำตอบจากเอกสาร..."})
	tGen := time.Now()
	var answer string
	if req.Stream {
		answer, err = p.LLM.Stream(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.2, MaxTokens: maxTokens}, func(tok string) {
			notify(api.Event{Type: "token", Text: tok})
		})
	} else {
		answer, err = p.LLM.Chat(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.2, MaxTokens: maxTokens})
	}
	timings["analysis"] = time.Since(tGen).Milliseconds()
	if err != nil {
		return api.ChatResult{
			Success: false,
			Mode:    "rag",
			Model:   model,
			Tier:    tier,
			Sources: sources,
			Content: llmFailContent("สืบค้นเอกสารพบ แต่เกิดข้อผิดพลาดในการสร้างคำตอบจากโมเดล: ", err),
		}
	}

	return api.ChatResult{
		Success: true,
		Mode:    "rag",
		Model:   model,
		Tier:    tier,
		Content: answer,
		Sources: sources,
	}
}

// quotaMsg is shown to users when the LLM provider rejects a call for quota/overload reasons.
const quotaMsg = "ขออภัยครับ โควตาการใช้งาน AI ของระบบเต็มชั่วคราว (หรือบริการ AI กำลังหนาแน่น) 🙏\n\nกรุณารอสักครู่แล้วลองถามใหม่อีกครั้ง หากยังเป็นอยู่โปรดแจ้งผู้ดูแลระบบ"

// llmFailContent turns an LLM error into user-facing Thai text. Quota/overload
// errors (HTTP 429/503) get a clear message; provider raw text is never shown for them.
func llmFailContent(prefix string, err error) string {
	var apiErr *llm.APIError
	if errors.As(err, &apiErr) && (apiErr.Status == 429 || apiErr.Status == 503) {
		return quotaMsg
	}
	return prefix + err.Error()
}

func (p *Pipeline) handleGeneral(ctx context.Context, req api.ChatRequest, timings map[string]int64, notify func(api.Event)) api.ChatResult {
	var dirLines []string
	for _, d := range req.Directory {
		dirLines = append(dirLines, fmt.Sprintf("- %s (%s): %s", d.Name, d.ShortName, d.Subtitle))
	}
	sysPrompt := req.Agent.SystemPrompt
	if len(dirLines) > 0 {
		sysPrompt += "\n\nรายชื่อโมดูลทั้งหมดในระบบ SmartData (ใช้อ้างอิงเมื่อต้องแนะนำให้ผู้ใช้สลับไปโมดูลอื่นที่เกี่ยวข้องเท่านั้น):\n" + strings.Join(dirLines, "\n")
	}

	msgs := []llm.Message{{Role: "system", Content: sysPrompt}}
	for _, h := range req.History {
		role := h.Role
		if role != "user" && role != "assistant" {
			continue
		}
		msgs = append(msgs, llm.Message{Role: role, Content: h.Content})
	}
	msgs = append(msgs, llm.Message{Role: "user", Content: req.Question})

	model := resolveFastModel(req.LLM)
	notify(api.Event{Type: "status", Text: "ดองกี้กำลังคิดคำตอบ..."})
	tGen := time.Now()
	var reply string
	var err error
	if req.Stream {
		reply, err = p.LLM.Stream(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.3, MaxTokens: 1500}, func(tok string) {
			notify(api.Event{Type: "token", Text: tok})
		})
	} else {
		reply, err = p.LLM.Chat(ctx, req.LLM, model, msgs, llm.Options{Temperature: 0.3, MaxTokens: 1500})
	}
	timings["analysis"] = time.Since(tGen).Milliseconds()
	if err != nil {
		return api.ChatResult{
			Success: false,
			Mode:    "general",
			Model:   model,
			Content: llmFailContent("ขออภัยครับ ไม่สามารถเชื่อมต่อโมเดล AI ได้ในขณะนี้: ", err),
		}
	}

	return api.ChatResult{
		Success: true,
		Mode:    "general",
		Model:   model,
		Tier:    "fast",
		Content: reply,
	}
}

// maskSensitiveRows replaces values of any column matching the PDPA guard or Thai PII headers with "[สงวนสิทธิ์ PDPA]".
func maskSensitiveRows(guard *sqlguard.Guard, cols []string, rows []api.Row) []string {
	var masked []string
	maskIdx := map[int]bool{}
	for i, c := range cols {
		if guard.IsSensitive(c) || thaiPIIHdrRe.MatchString(c) {
			maskIdx[i] = true
			masked = append(masked, c)
		}
	}
	if len(maskIdx) == 0 {
		return nil
	}
	for ri := range rows {
		for ci := range rows[ri].Vals {
			if maskIdx[ci] {
				rows[ri].Vals[ci] = "[สงวนสิทธิ์ PDPA]"
			}
		}
	}
	return masked
}

// maskLinePatientNames masks patient full names (e.g. "ด.ญ.ขวัญจิรา ศิริวาลย์" -> "ด.ญ. ข*** ศ***")
// before sending results to external LINE servers.
func maskLinePatientNames(cols []string, rows []api.Row) []string {
	var masked []string
	maskIdx := map[int]bool{}
	for i, c := range cols {
		if patientNameColRe.MatchString(c) {
			maskIdx[i] = true
			masked = append(masked, c)
		}
	}
	if len(maskIdx) == 0 {
		return nil
	}
	for ri := range rows {
		for ci := range rows[ri].Vals {
			if !maskIdx[ci] {
				continue
			}
			raw := strings.TrimSpace(fmt.Sprintf("%v", rows[ri].Vals[ci]))
			if raw == "" || raw == "<nil>" || strings.Contains(raw, "***") {
				continue
			}
			rows[ri].Vals[ci] = maskThaiName(raw)
		}
	}
	return masked
}

func maskThaiName(name string) string {
	prefix := ""
	rest := strings.TrimSpace(name)
	if loc := thaiPrefixRe.FindStringIndex(rest); loc != nil {
		prefix = strings.TrimSpace(rest[loc[0]:loc[1]]) + " "
		rest = strings.TrimSpace(rest[loc[1]:])
	}
	parts := strings.Fields(rest)
	for i, part := range parts {
		r := []rune(part)
		if len(r) > 0 {
			parts[i] = string(r[:1]) + "***"
		}
	}
	return strings.TrimSpace(prefix + strings.Join(parts, " "))
}

func truncateRunes(s string, max int) string {
	if utf8.RuneCountInString(s) <= max {
		return s
	}
	r := []rune(s)
	return string(r[:max])
}

func nonEmpty(items ...string) []string {
	var out []string
	for _, s := range items {
		if strings.TrimSpace(s) != "" {
			out = append(out, s)
		}
	}
	return out
}
