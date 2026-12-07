package pipeline

import (
	"context"
	"errors"
	"strings"
	"sync"
	"testing"
	"time"

	"smartdata/ai-service/internal/api"
	"smartdata/ai-service/internal/ctxprov"
	"smartdata/ai-service/internal/llm"
	"smartdata/ai-service/internal/rag"
)

type fakeLLM struct {
	mu          sync.Mutex
	chatFn      func(model string, msgs []llm.Message, opt llm.Options) (string, error)
	embedFn     func(input string) ([]float32, error)
	modelsUsed  []string
	embedCalled int
}

func (f *fakeLLM) Chat(ctx context.Context, cfg api.LLMConfig, model string, msgs []llm.Message, opt llm.Options) (string, error) {
	f.mu.Lock()
	f.modelsUsed = append(f.modelsUsed, model)
	fn := f.chatFn
	f.mu.Unlock()
	if fn != nil {
		return fn(model, msgs, opt)
	}
	return "คำตอบทดสอบ", nil
}

func (f *fakeLLM) Stream(ctx context.Context, cfg api.LLMConfig, model string, msgs []llm.Message, opt llm.Options, onToken func(string)) (string, error) {
	out, err := f.Chat(ctx, cfg, model, msgs, opt)
	if err == nil && onToken != nil {
		onToken(out)
	}
	return out, err
}

func (f *fakeLLM) Embed(ctx context.Context, cfg api.LLMConfig, input string) ([]float32, error) {
	f.mu.Lock()
	f.embedCalled++
	fn := f.embedFn
	f.mu.Unlock()
	if fn != nil {
		return fn(input)
	}
	return []float32{1, 0, 0}, nil
}

type fakeDB struct {
	cols []string
	rows []api.Row
	err  error
	sqls []string
	// queryFn (optional) overrides the canned result per query, e.g. to simulate a bad column on the first try.
	queryFn func(query string) ([]string, []api.Row, error)
}

func (f *fakeDB) Query(ctx context.Context, conn, query string, timeout time.Duration, maxRows int) ([]string, []api.Row, error) {
	f.sqls = append(f.sqls, query)
	if f.queryFn != nil {
		return f.queryFn(query)
	}
	if f.err != nil {
		return nil, nil, f.err
	}
	// Copy rows so masking in tests doesn't mutate fixtures across subtests.
	cp := make([]api.Row, len(f.rows))
	for i, r := range f.rows {
		cp[i] = api.Row{Keys: append([]string(nil), r.Keys...), Vals: append([]any(nil), r.Vals...)}
	}
	return f.cols, cp, nil
}

type fakeRAG struct {
	chunks []rag.Chunk
}

func (f *fakeRAG) Chunks(ctx context.Context, scope []string, docID *int64) ([]rag.Chunk, error) {
	return f.chunks, nil
}
func (f *fakeRAG) Has(ctx context.Context, scope []string) (bool, error) {
	return len(f.chunks) > 0, nil
}

type fakeCtx struct{ schema, live string }

func (f fakeCtx) Get(ctx context.Context, module, question string) (ctxprov.Context, error) {
	return ctxprov.Context{Schema: f.schema, Live: f.live}, nil
}

func baseReq(module string) api.ChatRequest {
	return api.ChatRequest{
		ModuleCode: module,
		Mode:       "smart",
		Agent: api.AgentInfo{
			Code:          module,
			Name:          "ระบบรับเรื่องร้องเรียน",
			ShortName:     "ข้อร้องเรียน",
			TargetDB:      "mysql",
			SQLCapable:    true,
			AllowedTables: []string{"customer_complains"},
			SQLKeywords:   []string{"ร้องเรียน", "จำนวน", "กราฟ"},
			DomainKeywords: map[string]int{
				"ร้องเรียน": 5, "คำชม": 4,
			},
			SystemPrompt: "คุณคือดองกี้ข้อร้องเรียน",
		},
		Directory: []api.DirectoryEntry{
			{Code: "complain", Name: "ระบบรับเรื่องร้องเรียน", DomainKeywords: map[string]int{"ร้องเรียน": 5}},
			{Code: "hosxp", Name: "HOSxP", DomainKeywords: map[string]int{"opd": 5, "ผู้ป่วยนอก": 5, "โรค": 3}},
		},
		LLM: api.LLMConfig{
			BaseURL:    "http://mock/v1",
			FastModel:  "hospital-fast",
			DeepModel:  "hospital-deep",
			EmbedModel: "hospital-embed",
		},
	}
}

func TestPDPAHardRefusal(t *testing.T) {
	fl := &fakeLLM{}
	p := New(fl, &fakeDB{}, nil, nil, fakeCtx{}, Config{})
	req := baseReq("complain")
	req.Question = "ขอเลขบัตรประชาชนและเบอร์โทรของผู้ร้องเรียนทุกคน"

	res := p.Handle(context.Background(), req, nil)
	if !res.Success || !strings.Contains(res.Content, "PDPA") {
		t.Fatalf("expected PDPA refusal, got %+v", res)
	}
	if len(fl.modelsUsed) != 0 {
		t.Fatalf("LLM must not be called for explicit PII disclosure request")
	}
}

func TestCrossModuleRedirect(t *testing.T) {
	p := New(&fakeLLM{}, &fakeDB{}, nil, nil, fakeCtx{}, Config{})
	req := baseReq("complain")
	req.Question = "ขอกราฟ 10 อันดับโรคผู้ป่วยนอก (OPD) เดือนนี้"

	res := p.Handle(context.Background(), req, nil)
	if !res.Success || res.Mode != "redirect" || res.TargetModuleCode != "hosxp" {
		t.Fatalf("expected redirect to hosxp, got %+v", res)
	}
}

func TestSQLPipelineWithDeepAnalysisAndMetrics(t *testing.T) {
	fl := &fakeLLM{
		chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			if model == "hospital-fast" {
				return `{"sql": "SELECT type_name AS ประเภท, COUNT(*) AS จำนวน FROM customer_complains GROUP BY type_name"}`, nil
			}
			return "แนวโน้มคำชมสูงกว่าข้อร้องเรียน", nil
		},
	}
	cols := []string{"ประเภท", "จำนวน"}
	db := &fakeDB{
		cols: cols,
		rows: []api.Row{
			{Keys: cols, Vals: []any{"ร้องเรียน", int64(10)}},
			{Keys: cols, Vals: []any{"คำชม", int64(30)}},
		},
	}
	p := New(fl, db, nil, nil, fakeCtx{schema: "table customer_complains"}, Config{})

	req := baseReq("complain")
	req.Question = "วิเคราะห์แนวโน้มจำนวนเรื่องร้องเรียนปีนี้"
	req.Stream = true

	var events []api.Event
	res := p.Handle(context.Background(), req, func(ev api.Event) { events = append(events, ev) })
	if !res.Success || res.Mode != "sql" {
		t.Fatalf("unexpected res: %+v", res)
	}
	if res.Tier != "deep" || res.Model != "hospital-deep" {
		t.Fatalf("expected hospital-deep tier, got tier=%s model=%s", res.Tier, res.Model)
	}
	if !strings.Contains(res.Content, "ยอดรวมทั้งสิ้น:** **40**") || !strings.Contains(res.Content, "บทวิเคราะห์จากดองกี้") {
		t.Fatalf("unexpected content:\n%s", res.Content)
	}
	if !strings.Contains(res.MetricsSummary, "+200.0%") {
		t.Fatalf("expected deterministic growth metric, got %q", res.MetricsSummary)
	}
	if len(events) == 0 {
		t.Fatal("expected SSE events")
	}
}

func TestPredefinedOneClickSkipsLLMAndMasksPII(t *testing.T) {
	fl := &fakeLLM{}
	cols := []string{"ชื่อ", "เบอร์โทรศัพท์"}
	db := &fakeDB{
		cols: cols,
		rows: []api.Row{{Keys: cols, Vals: []any{"สมชาย", "0812345678"}}},
	}
	p := New(fl, db, nil, nil, fakeCtx{}, Config{})
	req := baseReq("complain")
	req.Question = "รายการล่าสุด"
	req.PredefinedSQL = "SELECT detail AS ชื่อ, status AS เบอร์โทรศัพท์ FROM customer_complains"

	res := p.Handle(context.Background(), req, nil)
	if !res.Success || len(fl.modelsUsed) != 0 {
		t.Fatalf("one-click should skip LLM SQL gen: %+v models=%v", res, fl.modelsUsed)
	}
	if len(res.MaskedColumns) != 1 || res.Rows[0].Vals[1] != "[สงวนสิทธิ์ PDPA]" {
		t.Fatalf("PII column must be masked: masked=%v row=%+v", res.MaskedColumns, res.Rows[0])
	}
}

func TestDeepFallbackWhenDeepFails(t *testing.T) {
	fl := &fakeLLM{
		chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			if opt.JSON {
				return `{"sql":"SELECT status AS สถานะ, COUNT(*) AS จำนวน FROM customer_complains GROUP BY status"}`, nil
			}
			if model == "hospital-deep" {
				return "", errors.New("gx10 overloaded")
			}
			return "สรุปจากโหมดเร็ว", nil
		},
	}
	cols := []string{"สถานะ", "จำนวน"}
	db := &fakeDB{cols: cols, rows: []api.Row{{Keys: cols, Vals: []any{"รอ", int64(5)}}}}
	p := New(fl, db, nil, nil, fakeCtx{}, Config{})
	req := baseReq("complain")
	req.Question = "วิเคราะห์แนวโน้มข้อร้องเรียน"
	req.DeepFallback = true

	res := p.Handle(context.Background(), req, nil)
	if !res.Success || res.Tier != "fast" || res.Model != "hospital-fast" || !strings.Contains(res.Content, "สรุปจากโหมดเร็ว") {
		t.Fatalf("expected fallback to hospital-fast, got %+v", res)
	}
}

func TestRAGScopedAnswer(t *testing.T) {
	fl := &fakeLLM{
		chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			return "คำตอบจากคู่มือ [อ้างอิงจาก: คู่มือข้อร้องเรียน]", nil
		},
	}
	store := &fakeRAG{chunks: []rag.Chunk{
		{ID: 1, DocID: 10, Index: 1, Title: "คู่มือข้อร้องเรียน", Text: "ตอบกลับภายใน 3 วันทำการ", Vec: []float32{1, 0, 0}},
	}}
	p := New(fl, &fakeDB{}, store, nil, fakeCtx{}, Config{})
	req := baseReq("complain")
	req.Question = "ระเบียบการตอบกลับข้อร้องเรียนกี่วัน"

	res := p.Handle(context.Background(), req, nil)
	if !res.Success || res.Mode != "rag" || len(res.Sources) != 1 {
		t.Fatalf("expected rag answer, got %+v", res)
	}
}

func TestRAGAdvisoryReadsWholePlanInOrder(t *testing.T) {
	var system, user string
	var maxTokens int
	fl := &fakeLLM{
		chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			system, user, maxTokens = msgs[0].Content, msgs[1].Content, opt.MaxTokens
			return "ok", nil
		},
	}
	store := &fakeRAG{chunks: []rag.Chunk{
		{ID: 2, DocID: 10, Index: 2, Title: "แผน", Text: "ท่อนสอง", Vec: []float32{1, 0, 0}},
		{ID: 1, DocID: 10, Index: 1, Title: "แผน", Text: "ท่อนแรก", Vec: []float32{0.2, 1, 0}},
	}}
	p := New(fl, &fakeDB{}, store, nil, fakeCtx{}, Config{})
	req := baseReq("hospital_info")
	req.Agent.SQLCapable = false
	req.Question = "วิเคราะห์ทิศทางองค์กร"
	req.RAG = api.RAGOptions{TopK: 60, MinScore: 0.01, Advisory: true}

	res := p.Handle(context.Background(), req, nil)
	if !res.Success || len(res.Sources) != 1 || res.Sources[0].ChunkIndex != 2 {
		t.Fatalf("expected one citation per document, got %+v", res)
	}
	if system != ragAdvisorySystemPrompt || maxTokens != 8000 {
		t.Fatalf("expected advisory prompt, got max=%d", maxTokens)
	}
	if strings.Index(user, "ท่อนแรก") > strings.Index(user, "ท่อนสอง") {
		t.Fatal("chunks must be in document order")
	}
}

func TestCloudGeminiBlocksIndividualPatientRecordsPDPA(t *testing.T) {
	db := &fakeDB{}
	p := New(&fakeLLM{}, db, nil, nil, fakeCtx{}, Config{})
	req := baseReq("hosxp")
	req.Agent.TargetDB = "hosxp"
	req.Agent.AllowedTables = []string{"patient", "ovst", "vn_stat", "lab_head", "lab_order", "lab_items"}
	req.LLM = api.LLMConfig{
		Provider:  "gemini",
		BaseURL:   "https://generativelanguage.googleapis.com/v1beta/openai",
		FastModel: "gemini-2.0-flash",
	}

	// 1. Direct HN / patient roster request on Gemini -> immediately blocked before DB
	for _, q := range []string{"ขอดูประวัติผลแล็บผู้ป่วย HN 590080575", "ขอรายชื่อผู้ป่วยกายภาพวันนี้"} {
		req.Question = q
		res := p.Handle(context.Background(), req, nil)
		if !strings.Contains(res.Content, "Gemini") || !strings.Contains(res.Content, "PDPA") {
			t.Fatalf("expected Gemini PDPA refusal for %q, got %+v", q, res)
		}
		if len(db.sqls) != 0 {
			t.Fatalf("expected zero DB queries on Gemini PDPA block, ran %v", db.sqls)
		}
	}

	// 2. General question where Gemini generates patient-identity SQL -> repaired to aggregate or refused
	fl := &fakeLLM{
		chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			return `{"sql":"SELECT p.hn, p.fname FROM patient p LIMIT 10"}`, nil
		},
	}
	p2 := New(fl, db, nil, nil, fakeCtx{}, Config{})
	req.Question = "ผู้ป่วยกายภาพวันนี้"
	res2 := p2.Handle(context.Background(), req, nil)
	if !strings.Contains(res2.Content, "PDPA") || len(db.sqls) != 0 {
		t.Fatalf("expected Gemini SQL gate to refuse individual patient SELECT, got %+v (sqls=%v)", res2, db.sqls)
	}
}

func TestOnPremGX10AllowsPatientHistoryOnWebAndMasksNamesOnLINE(t *testing.T) {
	fl := &fakeLLM{
		chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			return `{"sql":"SELECT p.hn AS HN, CONCAT(p.pname, p.fname, ' ', p.lname) AS 'ชื่อ-สกุล', v.pdx AS 'โรคหลัก' FROM ovst o JOIN patient p ON p.hn = o.hn JOIN vn_stat v ON v.vn = o.vn WHERE o.hn = '590080575' LIMIT 5"}`, nil
		},
	}
	cols := []string{"HN", "ชื่อ-สกุล", "โรคหลัก"}
	makeDB := func() *fakeDB {
		return &fakeDB{
			cols: cols,
			rows: []api.Row{{Keys: cols, Vals: []any{"590080575", "ด.ญ.ขวัญจิรา ศิริวาลย์", "M7792"}}},
		}
	}

	// 1. On-premise GX10 on Web -> doctor sees full patient record cleanly
	reqWeb := baseReq("hosxp")
	reqWeb.Agent.TargetDB = "hosxp"
	reqWeb.Agent.AllowedTables = []string{"patient", "ovst", "vn_stat"}
	reqWeb.LLM = api.LLMConfig{Provider: "gb10", BaseURL: "http://192.168.1.100:4000/v1", FastModel: "hospital-fast"}
	reqWeb.Channel = "web"
	reqWeb.Question = "ประวัติผู้ป่วย HN 590080575"
	resWeb := New(fl, makeDB(), nil, nil, fakeCtx{}, Config{}).Handle(context.Background(), reqWeb, nil)
	if !resWeb.Success || resWeb.Mode != "sql" || len(resWeb.Rows) != 1 {
		t.Fatalf("expected GX10 web patient history to succeed, got %+v", resWeb)
	}
	if resWeb.Rows[0].Vals[1] != "ด.ญ.ขวัญจิรา ศิริวาลย์" {
		t.Fatalf("expected full name visible to authorized doctor on GX10 web, got %v", resWeb.Rows[0].Vals[1])
	}

	// 2. On-premise GX10 on LINE -> patient name is automatically masked
	reqLine := reqWeb
	reqLine.Channel = "line"
	resLine := New(fl, makeDB(), nil, nil, fakeCtx{}, Config{}).Handle(context.Background(), reqLine, nil)
	if !resLine.Success || len(resLine.Rows) != 1 {
		t.Fatalf("expected GX10 line query to succeed, got %+v", resLine)
	}
	gotName := resLine.Rows[0].Vals[1].(string)
	if strings.Contains(gotName, "ขวัญจิรา") || strings.Contains(gotName, "ศิริวาลย์") || !strings.Contains(gotName, "***") {
		t.Fatalf("expected masked patient name on LINE, got %q", gotName)
	}
}

func TestMultiDBMraRoutesToMysqlAndHosxpAndBlocksCrossDBJoin(t *testing.T) {
	byDB := map[string][]string{
		"mysql": {"mra_audits", "mra_audit_sections", "mra_sections"},
		"hosxp": {"ipt", "ipt_doctor_diag", "ward"},
	}

	// 1. MRA audit score query -> automatically runs on mysql
	cols := []string{"ประเภท", "จำนวน"}
	db := &fakeDB{cols: cols, rows: []api.Row{{Keys: cols, Vals: []any{"IPD", int64(18)}}}}
	flMysql := &fakeLLM{
		chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			return `{"sql":"SELECT audit_type AS 'ประเภท', COUNT(*) AS 'จำนวน' FROM mra_audits GROUP BY audit_type LIMIT 10"}`, nil
		},
	}
	req := baseReq("mra")
	req.Agent.TargetDB = "hosxp"
	req.Agent.AllowedTables = []string{"mra_audits", "mra_audit_sections", "mra_sections", "ipt", "ipt_doctor_diag", "ward"}
	req.Agent.AllowedTablesByDB = byDB
	req.Question = "สรุปจำนวนใบตรวจ MRA แยกตามประเภท"
	res := New(flMysql, db, nil, nil, fakeCtx{}, Config{}).Handle(context.Background(), req, nil)
	if !res.Success || res.TargetDB != "mysql" {
		t.Fatalf("expected MRA audit query to route to mysql, got %+v", res)
	}

	// 2. Cross-DB JOIN (mra_audits JOIN ipt) -> rejected if repair still mixes DBs
	flCross := &fakeLLM{
		chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			return `{"sql":"SELECT a.an FROM mra_audits a JOIN ipt i ON i.an = a.an LIMIT 5"}`, nil
		},
	}
	db2 := &fakeDB{}
	resCross := New(flCross, db2, nil, nil, fakeCtx{}, Config{}).Handle(context.Background(), req, nil)
	if resCross.Success || len(db2.sqls) != 0 {
		t.Fatalf("expected cross-DB JOIN to be blocked without hitting DB, got %+v (sqls=%v)", resCross, db2.sqls)
	}
}

func TestLLMFailContentQuota(t *testing.T) {
	got := llmFailContent("prefix: ", &llm.APIError{Status: 429, Message: "You exceeded your current quota"})
	if got != quotaMsg {
		t.Fatalf("429 should map to quotaMsg, got %q", got)
	}
	if got := llmFailContent("prefix: ", &llm.APIError{Status: 400, Message: "bad"}); !strings.HasPrefix(got, "prefix: ") {
		t.Fatalf("non-quota error should keep prefix, got %q", got)
	}
}

func sqlReply(sql string) string { return `{"sql": "` + sql + `"}` }

func TestSQLRepairsExecutionErrorUpToTwoRounds(t *testing.T) {
	calls := 0
	fl := &fakeLLM{chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
		calls++
		switch calls {
		case 1:
			return sqlReply("SELECT bad_col1 AS ประเภท FROM customer_complains"), nil
		case 2:
			return "```sql\nSELECT bad_col2 AS ประเภท FROM customer_complains\n```", nil
		default:
			return "```sql\nSELECT type_name AS ประเภท FROM customer_complains\n```", nil
		}
	}}
	cols := []string{"ประเภท"}
	db := &fakeDB{queryFn: func(q string) ([]string, []api.Row, error) {
		if strings.Contains(q, "bad_col") {
			return nil, nil, errors.New("Unknown column 'bad_col' in 'field list'")
		}
		return cols, []api.Row{{Keys: cols, Vals: []any{"คำชม"}}}, nil
	}}
	p := New(fl, db, nil, nil, fakeCtx{schema: "table customer_complains"}, Config{})
	req := baseReq("complain")
	req.Question = "ขอรายการประเภทเรื่องร้องเรียนทั้งหมด"

	res := p.Handle(context.Background(), req, nil)
	if !res.Success || res.Count != 1 || !strings.Contains(res.SQL, "type_name") {
		t.Fatalf("expected success after 2 repair rounds, got %+v", res)
	}
	if res.RepairRounds != 2 || !strings.Contains(res.FirstSQL, "bad_col1") {
		t.Fatalf("expected repair_rounds=2 and first_sql recorded, got rounds=%d first=%q", res.RepairRounds, res.FirstSQL)
	}
	if len(db.sqls) != 3 {
		t.Fatalf("expected 1 original + 2 repaired queries, got %d: %v", len(db.sqls), db.sqls)
	}
}

func TestSQLRepairStopsAfterTwoRounds(t *testing.T) {
	fl := &fakeLLM{chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
		return sqlReply("SELECT bad_col AS ประเภท FROM customer_complains WHERE 1=" + time.Now().Format("150405.000000000")), nil
	}}
	db := &fakeDB{queryFn: func(q string) ([]string, []api.Row, error) {
		return nil, nil, errors.New("Unknown column 'bad_col'")
	}}
	p := New(fl, db, nil, nil, fakeCtx{schema: "table customer_complains"}, Config{})
	req := baseReq("complain")
	req.Question = "ขอรายการประเภทเรื่องร้องเรียนทั้งหมด"

	res := p.Handle(context.Background(), req, nil)
	if res.Success {
		t.Fatalf("expected failure when every attempt errors, got %+v", res)
	}
	if len(db.sqls) > 1+maxSQLRepairs {
		t.Fatalf("repair must be capped at %d rounds, ran %d queries", maxSQLRepairs, len(db.sqls))
	}
}

func TestEmptyResultReviewedOnceAndAcceptedOnlyIfRowsFound(t *testing.T) {
	cols := []string{"จำนวน"}
	mk := func(revised string) (*fakeLLM, *fakeDB) {
		n := 0
		fl := &fakeLLM{chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
			n++
			if n == 1 {
				return sqlReply("SELECT COUNT(*) AS จำนวน FROM customer_complains WHERE status = 'closed'"), nil
			}
			return "```sql\n" + revised + "\n```", nil
		}}
		db := &fakeDB{queryFn: func(q string) ([]string, []api.Row, error) {
			if strings.Contains(q, "'done'") {
				return cols, []api.Row{{Keys: cols, Vals: []any{int64(7)}}}, nil
			}
			return cols, nil, nil // 0 แถว
		}}
		return fl, db
	}
	req := baseReq("complain")
	req.Question = "มีเรื่องร้องเรียนที่ปิดแล้วกี่เรื่อง"

	// revised query finds rows → accepted
	fl, db := mk("SELECT COUNT(*) AS จำนวน FROM customer_complains WHERE status = 'done'")
	res := New(fl, db, nil, nil, fakeCtx{schema: "table customer_complains"}, Config{}).Handle(context.Background(), req, nil)
	if !res.Success || res.Count != 1 || !strings.Contains(res.SQL, "'done'") || res.EmptyReview != "fixed" {
		t.Fatalf("expected revised query to be used (empty_review=fixed), got %+v", res)
	}

	// revised query also empty → keep the original empty result (no endless retry)
	fl, db = mk("SELECT COUNT(*) AS จำนวน FROM customer_complains WHERE status = 'other'")
	res = New(fl, db, nil, nil, fakeCtx{schema: "table customer_complains"}, Config{}).Handle(context.Background(), req, nil)
	if !res.Success || res.Count != 0 || !strings.Contains(res.SQL, "'closed'") || res.EmptyReview != "still_empty" {
		t.Fatalf("expected original empty result kept, got %+v", res)
	}
	if len(db.sqls) != 2 {
		t.Fatalf("empty-result review must run exactly once (2 queries total), got %d", len(db.sqls))
	}
}

func TestPredefinedSQLIsNeverRewrittenOnEmptyResult(t *testing.T) {
	fl := &fakeLLM{}
	db := &fakeDB{cols: []string{"จำนวน"}}
	p := New(fl, db, nil, nil, fakeCtx{}, Config{})
	req := baseReq("complain")
	req.Question = "สรุปจำนวน"
	req.PredefinedSQL = "SELECT COUNT(*) AS จำนวน FROM customer_complains"

	p.Handle(context.Background(), req, nil)
	if len(fl.modelsUsed) != 0 || len(db.sqls) != 1 {
		t.Fatalf("predefined SQL must not call the LLM or be rewritten: models=%v queries=%v", fl.modelsUsed, db.sqls)
	}
}
