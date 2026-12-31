package router

import (
	"testing"

	"smartdata/ai-service/internal/api"
)

func sampleAgents() (moph api.AgentInfo, wh api.AgentInfo, dir []api.DirectoryEntry) {
	moph = api.AgentInfo{
		Code:           "moph_alert",
		Name:           "ระบบแจ้งเตือน MOPH Alert",
		SQLCapable:     true,
		SQLKeywords:    []string{"moph alert", "แจ้งเตือน", "ส่งข้อความ"},
		DomainKeywords: map[string]int{"moph alert": 5, "moph_alert": 5, "แจ้งเตือน": 3},
	}
	wh = api.AgentInfo{
		Code:           "warehouse",
		Name:           "ระบบคลังพัสดุ",
		SQLCapable:     true,
		SQLKeywords:    []string{"พัสดุ", "สต็อก", "เบิก"},
		DomainKeywords: map[string]int{"พัสดุ": 5, "สต็อก": 4, "คลัง": 4},
	}
	dir = []api.DirectoryEntry{
		{Code: "moph_alert", DomainKeywords: moph.DomainKeywords},
		{Code: "warehouse", DomainKeywords: wh.DomainKeywords},
		{Code: "hosxp", DomainKeywords: map[string]int{"opd": 5, "ผู้ป่วยนอก": 5, "โรค": 3, "ipd": 5}},
		{Code: "hr_payroll", DomainKeywords: map[string]int{"เงินเดือน": 5, "ค่าตอบแทน": 5, "บุคลากร": 4}},
	}
	return moph, wh, dir
}

func TestRouteCrossModuleAndInScope(t *testing.T) {
	moph, wh, dir := sampleAgents()

	if d := Route("ขอกราฟสรุป 10 อันดับโรคผู้ป่วยนอก (OPD) เดือนนี้", moph, dir, nil, "smart"); d.Intent != IntentOutOfScope || d.TargetModule != "hosxp" {
		t.Fatalf("expected redirect to hosxp, got %+v", d)
	}
	if d := Route("ขอสรุปยอดเงินเดือนและค่าตอบแทนบุคลากรปีงบนี้", wh, dir, nil, "smart"); d.Intent != IntentOutOfScope || d.TargetModule != "hr_payroll" {
		t.Fatalf("expected redirect to hr_payroll, got %+v", d)
	}
	if d := Route("ช่วยร่างข้อความแจ้งเตือนประชุมประจำเดือนผ่าน MOPH Alert", moph, dir, nil, "smart"); d.Intent != IntentGeneral || !d.SkipRAG {
		t.Fatalf("draft should be general+skipRAG, got %+v", d)
	}
	if d := Route("สรุปจำนวนครั้งการส่งแจ้งเตือน MOPH Alert เดือนนี้", moph, dir, nil, "smart"); d.Intent != IntentSQL {
		t.Fatalf("stats should be sql, got %+v", d)
	}
	if d := Route("ช่วยอะไรได้บ้าง", moph, dir, nil, "smart"); d.Intent != IntentGeneral || !d.SkipRAG {
		t.Fatalf("meta should be general+skipRAG, got %+v", d)
	}
	if d := Route("วิสัยทัศน์ของโรงพยาบาลคืออะไร", moph, dir, nil, "smart"); d.Intent != IntentRAG {
		t.Fatalf("org question should be rag, got %+v", d)
	}
	if d := Route("สวัสดีครับ", moph, dir, nil, "smart"); d.Intent != IntentGeneral || !d.SkipRAG {
		t.Fatalf("greeting should be general+skipRAG, got %+v", d)
	}
}

func TestKnowledgeOnlyAgentKeepsPlanQuestions(t *testing.T) {
	info := api.AgentInfo{Code: "hospital_info"}
	dir := []api.DirectoryEntry{{Code: "hr_payroll", DomainKeywords: map[string]int{"บุคลากร": 5, "การเงิน": 5}}}
	for _, q := range []string{"ตัวชี้วัดด้านบุคลากรมีอะไรบ้าง", "วิเคราะห์ทิศทางการเงินขององค์กร", "เข็มมุ่งปีนี้คืออะไร"} {
		if d := Route(q, info, dir, nil, "smart"); d.Intent != IntentRAG {
			t.Fatalf("%s: expected rag, got %+v", q, d)
		}
	}
	if d := Route("บุคลากรมีกี่คน", info, dir, nil, "smart"); d.Intent != IntentOutOfScope {
		t.Fatalf("data question should still redirect, got %+v", d)
	}
}

func TestRouteSQLFollowUp(t *testing.T) {
	moph, _, dir := sampleAgents()
	hist := []api.HistoryMsg{
		{Role: "user", Content: "สรุปการส่ง MOPH Alert เดือนนี้"},
		{Role: "assistant", Content: "พบ 10 รายการ", MessageType: "sql_query", SQL: "SELECT 1"},
	}
	if d := Route("แยกตามสถานะ", moph, dir, hist, "smart"); d.Intent != IntentSQL {
		t.Fatalf("follow-up should inherit sql, got %+v", d)
	}
	if d := Route("ฉันจะกรอกยังไง", moph, dir, hist, "smart"); d.Intent != IntentRAG {
		t.Fatalf("how-to question after SQL turn must route to rag, not sql, got %+v", d)
	}
	if d := Route("เธอฉันจะกรอก KPI ยังไง ของสุขภาพจิต", moph, dir, nil, "smart"); d.Intent != IntentRAG {
		t.Fatalf("how-to question must route to rag, got %+v", d)
	}
}

func TestASCIIBoundaryAndStepBreakdownSQL(t *testing.T) {
	kpi := api.AgentInfo{
		Code:           "kpi",
		SQLCapable:     true,
		SQLKeywords:    []string{"kpi", "จำนวน"},
		DomainKeywords: map[string]int{"smart kpi": 5},
	}
	hosxp := api.AgentInfo{
		Code:           "hosxp",
		SQLCapable:     true,
		SQLKeywords:    []string{"รอคอย", "opd"},
		DomainKeywords: map[string]int{"er": 3, "opd": 3, "ผู้ป่วยนอก": 4},
	}
	dir := []api.DirectoryEntry{
		{Code: "kpi", DomainKeywords: kpi.DomainKeywords},
		{Code: "hosxp", DomainKeywords: hosxp.DomainKeywords},
	}
	// "er" inside "kpi_item_users" must NOT redirect kpi -> hosxp
	if d := Route("มีข้อมูลผู้รับผิดชอบ KPI ในตาราง kpi_item_users กี่รายการ", kpi, dir, nil, "smart"); d.Intent != IntentSQL {
		t.Fatalf("kpi_item_users must not trigger er redirect, got %+v", d)
	}
	// "ER" as standalone token still redirects to hosxp
	if d := Route("ผู้ป่วย ER วันนี้กี่คน", kpi, dir, nil, "smart"); d.Intent != IntentOutOfScope || d.TargetModule != "hosxp" {
		t.Fatalf("standalone ER should still redirect to hosxp, got %+v", d)
	}
	// Analytical query with "แยกตามขั้นตอน" must route to SQL, not RAG
	if d := Route("ระยะเวลารอคอยผู้ป่วยนอก (OPD ทั่วไป) เฉลี่ยเดือนนี้ แยกตามขั้นตอน", hosxp, dir, nil, "smart"); d.Intent != IntentSQL {
		t.Fatalf("analytical breakdown by step must route to sql, got %+v", d)
	}
}
