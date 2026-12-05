package metrics

import (
	"math"
	"strings"
	"testing"
	"time"

	"smartdata/ai-service/internal/api"
)

func near(t *testing.T, got, want, tol float64, what string) {
	t.Helper()
	if math.Abs(got-want) > tol {
		t.Fatalf("%s = %v, want %v ± %v", what, got, want, tol)
	}
}

func TestAverageAndGrowth(t *testing.T) {
	near(t, Average([]float64{2, 4, 6}), 4, 1e-9, "avg")
	near(t, Average(nil), 0, 1e-9, "avg empty")
	pct, ok := GrowthPct(80, 100)
	if !ok {
		t.Fatal("ok")
	}
	near(t, pct, 25, 1e-9, "growth")
	if _, ok := GrowthPct(0, 5); ok {
		t.Fatal("growth from zero must be undefined")
	}
	pct, _ = GrowthPct(100, 50)
	near(t, pct, -50, 1e-9, "decline")
}

func TestEGFR(t *testing.T) {
	near(t, EGFR(1.0, 50, false), 91.7, 0.2, "male 50y Scr 1.0")
	// high creatinine lowers eGFR, female factor applied
	if EGFR(2.0, 60, true) >= EGFR(1.0, 60, true) {
		t.Fatal("eGFR must fall as creatinine rises")
	}
	near(t, EGFR(0.9, 40, false), 142*math.Pow(0.9938, 40), 0.1, "male at kappa")
}

func TestLOSAndReorderPoint(t *testing.T) {
	d := func(s string) time.Time { x, _ := time.Parse("2006-01-02", s); return x }
	if LOS(d("2026-01-01"), d("2026-01-01")) != 1 {
		t.Fatal("same-day LOS is 1")
	}
	if LOS(d("2026-01-01"), d("2026-01-06")) != 5 {
		t.Fatal("LOS 5")
	}
	near(t, ReorderPoint(12, 7, 20), 104, 1e-9, "reorder point")
}

func rowOf(keys []string, vals ...any) api.Row { return api.Row{Keys: keys, Vals: vals} }

func TestDescribe(t *testing.T) {
	cols := []string{"เดือน", "จำนวน", "hn"}
	rows := []api.Row{
		rowOf(cols, "ม.ค.", int64(100), "1"),
		rowOf(cols, "ก.พ.", int64(150), "2"),
	}
	out := Describe(cols, rows)
	if !strings.Contains(out, "จำนวน: รวม 250 | เฉลี่ย 125") || !strings.Contains(out, "+50.0%") {
		t.Fatalf("describe: %s", out)
	}
	if strings.Contains(out, "hn") || strings.Contains(out, "เดือน") {
		t.Fatalf("code/label columns must be skipped: %s", out)
	}
	if Describe(cols, nil) != "" {
		t.Fatal("empty rows")
	}
}

func TestDerived(t *testing.T) {
	cols := []string{"ครีเอตินิน", "อายุ", "เพศ"}
	out := Derived(cols, []api.Row{rowOf(cols, "1.0", int64(50), "1")})
	if !strings.Contains(out, "eGFR") || !strings.Contains(out, "91.7") {
		t.Fatalf("egfr line: %s", out)
	}
	stock := []string{"avg_daily", "lead_time", "safety_stock"}
	if out := Derived(stock, []api.Row{rowOf(stock, "12", "7", "20")}); !strings.Contains(out, "104") {
		t.Fatalf("rop line: %s", out)
	}
	ipd := []string{"regdate", "dchdate"}
	if out := Derived(ipd, []api.Row{rowOf(ipd, "2026-01-01", "2026-01-06")}); !strings.Contains(out, "5 วัน") {
		t.Fatalf("los line: %s", out)
	}
	if Derived([]string{"x"}, []api.Row{rowOf([]string{"x"}, "1")}) != "" {
		t.Fatal("no derived metrics expected")
	}
}
