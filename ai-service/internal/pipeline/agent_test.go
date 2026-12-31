package pipeline

import (
	"context"
	"strings"
	"testing"
	"time"

	"smartdata/ai-service/internal/api"
	"smartdata/ai-service/internal/llm"
	"smartdata/ai-service/internal/sqlguard"
)

type multiDBFake struct {
	mu      chan struct{}
	queryFn func(conn, query string) ([]string, []api.Row, error)
	calls   []string
}

func (f *multiDBFake) Query(ctx context.Context, conn, query string, timeout time.Duration, maxRows int) ([]string, []api.Row, error) {
	f.calls = append(f.calls, conn+": "+query)
	return f.queryFn(conn, query)
}

func TestWhereFilterDropped(t *testing.T) {
	// Dropping filter condition -> must be rejected
	if !whereFilterDropped(
		"SELECT * FROM kpi_items i WHERE i.active = 'Y' AND i.name LIKE '%สุขภาพจิต%'",
		"SELECT * FROM kpi_items i WHERE i.active = 'Y'",
	) {
		t.Fatal("expected dropped LIKE filter to be detected")
	}
	// Replacing filter value with equivalent spelling -> allowed
	if whereFilterDropped(
		"SELECT COUNT(*) FROM customer_complains WHERE status = 'closed'",
		"SELECT COUNT(*) FROM customer_complains WHERE status = 'done'",
	) {
		t.Fatal("replacing a status value must be allowed")
	}
}

func TestAgentLoopSolvesCrossDBWarehouseQuestion(t *testing.T) {
	step := 0
	fl := &fakeLLM{chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
		step++
		switch step {
		case 1:
			// Initial single-shot SQL mixes mysql + backoffice (reproduces failure log #1)
			return `{"sql":"SELECT 'ยา' AS k FROM moph_f5_inventory UNION ALL SELECT 'พัสดุ' AS k FROM warehouse_store"}`, nil
		case 2:
			return `{"thought":"query mysql first","action":"query_sql","db":"mysql","sql":"SELECT COUNT(DISTINCT working_code) AS cnt FROM moph_f5_inventory LIMIT 10","purpose":"คลังยา"}`, nil
		case 3:
			return `{"thought":"now query backoffice","action":"query_sql","db":"backoffice","sql":"SELECT COUNT(DISTINCT STORE_ID) AS cnt FROM warehouse_store LIMIT 10","purpose":"คลังพัสดุ"}`, nil
		default:
			return `{"thought":"done","action":"finish","answer":"พบทั้งหมด 2 กลุ่มคลัง: คลังยา (mysql) 120 รายการ และคลังพัสดุ (backoffice) 45 รายการ"}`, nil
		}
	}}
	db := &multiDBFake{queryFn: func(conn, q string) ([]string, []api.Row, error) {
		if conn == "mysql" {
			return []string{"cnt"}, []api.Row{{Keys: []string{"cnt"}, Vals: []any{int64(120)}}}, nil
		}
		return []string{"cnt"}, []api.Row{{Keys: []string{"cnt"}, Vals: []any{int64(45)}}}, nil
	}}

	req := baseReq("warehouse")
	req.Agent.Name = "ระบบคลัง"
	req.Agent.TargetDB = "backoffice"
	req.Agent.AllowedTables = []string{"moph_f5_inventory", "warehouse_store"}
	req.Agent.AllowedTablesByDB = map[string][]string{
		"mysql":      {"moph_f5_inventory"},
		"backoffice": {"warehouse_store"},
	}
	req.Question = "รู้จักกี่คลัง คลังอะไรบ้าง"

	res := New(fl, db, nil, nil, fakeCtx{schema: "warehouse"}, Config{}).Handle(context.Background(), req, nil)
	if !res.Success || res.Tier != "agent" {
		t.Fatalf("expected agent loop success, got %+v", res)
	}
	if !strings.Contains(res.Content, "120") || !strings.Contains(res.Content, "45") {
		t.Fatalf("expected combined cross-DB answer, got %q", res.Content)
	}
	if len(db.calls) != 2 {
		t.Fatalf("expected 2 separate per-DB queries, got %v", db.calls)
	}
}

func TestAgentDescribeTableEnforcesWhitelistAndPDPA(t *testing.T) {
	db := &multiDBFake{queryFn: func(conn, q string) ([]string, []api.Row, error) {
		cols := []string{"Field", "Type", "Key"}
		return cols, []api.Row{
			{Keys: cols, Vals: []any{"hn", "varchar(9)", "PRI"}},
			{Keys: cols, Vals: []any{"cid", "varchar(13)", "MUL"}},
			{Keys: cols, Vals: []any{"fname", "varchar(50)", ""}},
			{Keys: cols, Vals: []any{"mobile_tel", "varchar(20)", ""}},
		}, nil
	}}
	p := New(&fakeLLM{}, db, nil, nil, fakeCtx{}, Config{})
	guard, _ := sqlguard.New(`^(cid|.*tel.*)$`)
	agent := api.AgentInfo{
		Code:              "hosxp",
		TargetDB:          "hosxp",
		AllowedTablesByDB: map[string][]string{"hosxp": {"patient"}},
	}

	// Non-whitelisted table must be blocked
	blocked := p.execDescribeTable(context.Background(), agent, guard, "hosxp", "opduser")
	if !strings.Contains(blocked, "ปฏิเสธ") {
		t.Fatalf("expected whitelist refusal, got %q", blocked)
	}
	// Whitelisted table must strip sensitive columns
	out := p.execDescribeTable(context.Background(), agent, guard, "hosxp", "patient")
	if strings.Contains(out, "cid") || strings.Contains(out, "mobile_tel") {
		t.Fatalf("sensitive columns must be stripped from describe_table: %q", out)
	}
	if !strings.Contains(out, "hn") || !strings.Contains(out, "fname") {
		t.Fatalf("expected safe columns to remain: %q", out)
	}
}

func TestWebSearchPrivacyGateAndDomainAllowlist(t *testing.T) {
	if ok, _ := isWebSearchQuerySafe("เกณฑ์ MRA สปสช. ล่าสุด", false); !ok {
		t.Fatal("expected clean reference query to be allowed")
	}
	for _, blocked := range []string{
		"ประวัติผู้ป่วย HN 590080575",
		"ค้นหา 1341800003078",
		"โทร 081-234-5678",
		"ติดต่อ test@example.com",
	} {
		if ok, _ := isWebSearchQuerySafe(blocked, false); ok {
			t.Fatalf("expected PII query %q to be blocked from web search", blocked)
		}
	}
	if ok, _ := isWebSearchQuerySafe("เกณฑ์ สปสช.", true); ok {
		t.Fatal("expected query with attached image to be blocked from web search")
	}
	if !domainAllowed("https://www.nhso.go.th/page/1", []string{"go.th", "who.int"}) {
		t.Fatal("expected subdomain of go.th to be allowed")
	}
	if domainAllowed("https://evil.example.com/nhso.go.th", []string{"go.th"}) {
		t.Fatal("expected non-matching host to be rejected")
	}
}

func TestVisionBlocksCloudAndRunsOnPrem(t *testing.T) {
	var sawImage bool
	fl := &fakeLLM{chatFn: func(model string, msgs []llm.Message, opt llm.Options) (string, error) {
		for _, m := range msgs {
			if len(m.ImageURLs) > 0 && strings.HasPrefix(m.ImageURLs[0], "data:image/png;base64,") {
				sawImage = true
			}
		}
		return "ภาพนี้เป็นสีแดงครับ", nil
	}}
	p := New(fl, &fakeDB{}, nil, nil, fakeCtx{}, Config{})

	// 1. Cloud provider must refuse images (PDPA)
	reqCloud := baseReq("warehouse")
	reqCloud.LLM.Provider = "bms"
	reqCloud.Images = []api.ImageAttachment{{MimeType: "image/png", DataBase64: "iVBORw0KGgo="}}
	resCloud := p.Handle(context.Background(), reqCloud, nil)
	if resCloud.Success || !strings.Contains(resCloud.Content, "PDPA") {
		t.Fatalf("expected cloud vision refusal, got %+v", resCloud)
	}

	// 2. On-Premise provider receives multimodal message
	reqLocal := baseReq("warehouse")
	reqLocal.LLM.Provider = "gb10"
	reqLocal.Question = "รูปนี้สีอะไร"
	reqLocal.Images = []api.ImageAttachment{{MimeType: "image/png", DataBase64: "iVBORw0KGgo="}}
	resLocal := p.Handle(context.Background(), reqLocal, nil)
	if !resLocal.Success || resLocal.Mode != "vision" || !sawImage {
		t.Fatalf("expected on-prem vision success with image payload, got %+v sawImage=%v", resLocal, sawImage)
	}
}
