package summary

import (
	"strings"
	"testing"
	"time"

	"smartdata/ai-service/internal/api"
)

var now = time.Date(2026, 12, 5, 8, 0, 0, 0, time.UTC)

func rows(keys []string, data ...[]any) []api.Row {
	var out []api.Row
	for _, d := range data {
		out = append(out, api.Row{Keys: keys, Vals: d})
	}
	return out
}

func TestNoRows(t *testing.T) {
	o := Build(Input{Question: "ผู้ป่วยวันนี้", SQL: "SELECT 1 WHERE d = CURDATE()", DBName: "HOSXP", Now: now})
	if o.AppendHints {
		t.Fatal("no hints block for an empty result")
	}
	if !strings.Contains(o.Text, "ไม่พบข้อมูล") || !strings.Contains(o.Text, "ประจำวันที่ 5 ธ.ค. 2569 (วันนี้)") || !strings.Contains(o.Text, "เดือนนี้") {
		t.Fatalf("text: %s", o.Text)
	}
}

func TestSingleRowMeasureFormatting(t *testing.T) {
	cols := []string{"จำนวนผู้ป่วย", "hn"}
	o := Build(Input{DBName: "HOSXP", Now: now, Rows: rows(cols, []any{int64(12345), "000123"})})
	if !o.AppendHints || !strings.Contains(o.Text, "จำนวนผู้ป่วย: **12,345**") || !strings.Contains(o.Text, "hn: **000123**") {
		t.Fatalf("text: %s", o.Text)
	}
	for _, tech := range []string{"HOSXP", "MYSQL", "BACKOFFICE"} {
		if strings.Contains(o.Text, tech) {
			t.Fatalf("must not leak DB name %s in user summary: %s", tech, o.Text)
		}
	}
}

func TestBreakdownWithTotalAndChartNotice(t *testing.T) {
	cols := []string{"ประเภท", "จำนวน"}
	o := Build(Input{
		Question: "ขอกราฟสรุป", DBName: "MYSQL", Now: now,
		Rows: rows(cols, []any{"ร้องเรียน", int64(30)}, []any{"คำชม", int64(1200)}),
	})
	for _, want := range []string{"พบ **2** รายการ", "ยอดรวมทั้งสิ้น:** **1,230**", "- ร้องเรียน: **30**", "- คำชม: **1,200**", "กราฟสรุป AI"} {
		if !strings.Contains(o.Text, want) {
			t.Fatalf("missing %q in:\n%s", want, o.Text)
		}
	}
}

func TestDecimalMeasureUsesTwoDecimals(t *testing.T) {
	cols := []string{"หน่วยงาน", "ยอดเงิน"}
	o := Build(Input{DBName: "BACKOFFICE", Now: now, Rows: rows(cols, []any{"ก", "1234.5"}, []any{"ข", "10.25"})})
	if !strings.Contains(o.Text, "- ก: **1,234.50**") || !strings.Contains(o.Text, "**1,244.75**") {
		t.Fatalf("text: %s", o.Text)
	}
}

func TestManyRowsShowsFiveAndTotal(t *testing.T) {
	cols := []string{"โรค", "จำนวน"}
	var data [][]any
	for i := 0; i < 12; i++ {
		data = append(data, []any{"โรค" + string(rune('A'+i)), int64(i + 1)})
	}
	o := Build(Input{DBName: "HOSXP", Now: now, Rows: rows(cols, data...)})
	if !strings.Contains(o.Text, "พบทั้งหมด **12** รายการ") || !strings.Contains(o.Text, "โรคE") || strings.Contains(o.Text, "โรคF") {
		t.Fatalf("text: %s", o.Text)
	}
}

func TestStatusSummary(t *testing.T) {
	cols := []string{"หมวด", "ใช้งานปกติ", "จำหน่ายแล้ว"}
	o := Build(Input{DBName: "BACKOFFICE", Now: now, Rows: rows(cols, []any{"ก", int64(75), int64(25)}, []any{"ข", int64(0), int64(0)}, []any{"ค", int64(0), int64(0)})})
	// second column is a measure-looking status column? "ใช้งานปกติ" is not a measure -> generic summary
	if !strings.Contains(o.Text, "พบทั้งหมด **3** รายการ") {
		t.Fatalf("text: %s", o.Text)
	}
	if got := statusSummary(rows(cols, []any{"ก", int64(75), int64(25)})); !strings.Contains(got, "75.0%") && !strings.Contains(got, "75%") {
		t.Fatalf("status: %s", got)
	}
}

func TestDetectDateRange(t *testing.T) {
	cases := []struct{ sql, q, want string }{
		{"WHERE d BETWEEN '2026-10-01' AND '2027-09-30'", "", "ช่วงวันที่ 1 ต.ค. 2569 ถึง 30 ก.ย. 2570"},
		{"WHERE d >= '2026-01-01' AND d < '2026-02-01'", "", "ช่วงวันที่ 1 ม.ค. 2569 ถึง 31 ม.ค. 2569"},
		{"", "เดือนที่แล้ว", "ช่วงวันที่ 1 พ.ย. 2569 ถึง 30 พ.ย. 2569 (เดือนที่แล้ว)"},
		{"", "เดือนนี้", "ช่วงวันที่ 1 ธ.ค. 2569 ถึง 5 ธ.ค. 2569 (เดือนนี้)"},
		{"", "เมื่อวาน", "ประจำวันที่ 4 ธ.ค. 2569 (เมื่อวานนี้)"},
		{"WHERE d = '2026-03-09'", "", "ประจำวันที่ 9 มี.ค. 2569"},
		{"WHERE budget_year = YEAR(DATE_ADD(CURDATE(), INTERVAL 3 MONTH)) + 543", "KPI องค์กรมีกี่ตัว", "ประจำปีงบประมาณ 2570"},
		{"WHERE budget_year = 2571", "", "ประจำปีงบประมาณ 2571"},
		{"", "ปีงบ 2570", "ประจำปีงบประมาณ 2570"},
		{"", "ปีงบ 2568", "ประจำปีงบประมาณ 2568"},
		{"SELECT 1", "ทั้งหมด", ""},
	}
	for _, c := range cases {
		if got := DetectDateRange(c.sql, c.q, now); got != c.want {
			t.Errorf("DetectDateRange(%q,%q)=%q want %q", c.sql, c.q, got, c.want)
		}
	}
	jan := time.Date(2027, 1, 15, 0, 0, 0, 0, time.UTC)
	if got := DetectDateRange("", "เดือนที่แล้ว", jan); !strings.Contains(got, "1 ธ.ค. 2569 ถึง 31 ธ.ค. 2569") {
		t.Errorf("year boundary: %s", got)
	}
}

func TestNumberFormatting(t *testing.T) {
	if commas(1234567) != "1,234,567" || commas(-1234) != "-1,234" || commas(12) != "12" || commas(0) != "0" {
		t.Fatal("commas")
	}
	if commasFloat(1234.5, 2) != "1,234.50" || commasFloat(-0.5, 2) != "-0.50" {
		t.Fatal("commasFloat")
	}
}

func TestFallbackHints(t *testing.T) {
	if h := FallbackHints("select * from ovst", ""); len(h) != 3 || !strings.Contains(h[0], "ผู้ป่วยนอก") {
		t.Fatalf("hints: %v", h)
	}
	if h := FallbackHints("select 1", "อะไรก็ได้"); h != nil {
		t.Fatalf("expected none: %v", h)
	}
}
