// Package metrics computes the deterministic numbers (averages, growth, eGFR, LOS, reorder point)
// that are handed to the LLM, so the model explains figures instead of calculating them.
package metrics

import (
	"fmt"
	"math"
	"regexp"
	"strconv"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
)

// Average returns the mean of vs (0 for an empty slice).
func Average(vs []float64) float64 {
	if len(vs) == 0 {
		return 0
	}
	s := 0.0
	for _, v := range vs {
		s += v
	}
	return s / float64(len(vs))
}

// GrowthPct returns the percentage change prev -> cur; ok=false when prev is 0.
func GrowthPct(prev, cur float64) (pct float64, ok bool) {
	if prev == 0 {
		return 0, false
	}
	return (cur - prev) / math.Abs(prev) * 100, true
}

// EGFR returns the CKD-EPI 2021 (race-free) estimated GFR in mL/min/1.73m².
func EGFR(creatinineMgDl float64, ageYears float64, female bool) float64 {
	kappa, alpha := 0.9, -0.302
	if female {
		kappa, alpha = 0.7, -0.241
	}
	r := creatinineMgDl / kappa
	v := 142 * math.Pow(math.Min(r, 1), alpha) * math.Pow(math.Max(r, 1), -1.200) * math.Pow(0.9938, ageYears)
	if female {
		v *= 1.012
	}
	return v
}

// LOS is the length of stay in days (HOSxP convention: a same-day stay counts as 1 day).
func LOS(admit, discharge time.Time) int {
	days := int(discharge.Sub(admit).Hours() / 24)
	if days < 1 {
		return 1
	}
	return days
}

// ReorderPoint = average daily use × lead time (days) + safety stock.
func ReorderPoint(avgDailyUse, leadTimeDays, safetyStock float64) float64 {
	return avgDailyUse*leadTimeDays + safetyStock
}

var (
	codeColRe    = regexp.MustCompile(`(?i)(hn|an|vn|cid|pid|code|icode|tmt|billcode|adp|idcard|phone|tel|year|bed|ward|dept|clinic|เลข|รหัส|ปี|เบอร์|โทร|เตียง|ลำดับ)`)
	creatinineRe = regexp.MustCompile(`(?i)(creatinine|scr|ครีเอตินิน)`)
	ageRe        = regexp.MustCompile(`(?i)(^age|age_y|อายุ)`)
	sexRe        = regexp.MustCompile(`(?i)(^sex|^gender|เพศ)`)
	avgUseRe     = regexp.MustCompile(`(?i)(avg_daily|daily_use|ใช้เฉลี่ยต่อวัน|เฉลี่ยต่อวัน)`)
	leadRe       = regexp.MustCompile(`(?i)(lead_time|leadtime|ระยะเวลารอ|วันรอสินค้า)`)
	safetyRe     = regexp.MustCompile(`(?i)(safety|สำรองขั้นต่ำ)`)
	admitRe      = regexp.MustCompile(`(?i)(regdate|admdate|admit_date|วันที่รับ)`)
	dischargeRe  = regexp.MustCompile(`(?i)(dchdate|discharge_date|วันที่จำหน่าย)`)
)

// ToFloat converts a result value to float64.
func ToFloat(v any) (float64, bool) {
	switch x := v.(type) {
	case int64:
		return float64(x), true
	case int:
		return float64(x), true
	case uint64:
		return float64(x), true
	case float64:
		return x, true
	case float32:
		return float64(x), true
	case string:
		f, err := strconv.ParseFloat(strings.TrimSpace(strings.ReplaceAll(x, ",", "")), 64)
		return f, err == nil
	}
	return 0, false
}

func findCol(cols []string, r *regexp.Regexp) int {
	for i, c := range cols {
		if r.MatchString(c) {
			return i
		}
	}
	return -1
}

func fmtNum(v float64) string {
	if v == math.Trunc(v) && math.Abs(v) < 1e15 {
		return strconv.FormatInt(int64(v), 10)
	}
	return strconv.FormatFloat(v, 'f', 2, 64)
}

// Describe summarises every numeric measure column (sum / average / min / max / change first→last).
func Describe(cols []string, rows []api.Row) string {
	if len(rows) == 0 {
		return ""
	}
	var lines []string
	for ci, c := range cols {
		if codeColRe.MatchString(c) {
			continue
		}
		var vals []float64
		for _, r := range rows {
			if ci >= len(r.Vals) {
				continue
			}
			if f, ok := ToFloat(r.Vals[ci]); ok {
				vals = append(vals, f)
			}
		}
		if len(vals) != len(rows) || len(vals) == 0 { // not a fully numeric column
			continue
		}
		sum, min, max := 0.0, vals[0], vals[0]
		for _, v := range vals {
			sum += v
			min, max = math.Min(min, v), math.Max(max, v)
		}
		line := fmt.Sprintf("- %s: รวม %s | เฉลี่ย %s | ต่ำสุด %s | สูงสุด %s", c, fmtNum(sum), fmtNum(Average(vals)), fmtNum(min), fmtNum(max))
		if len(vals) >= 2 {
			if pct, ok := GrowthPct(vals[0], vals[len(vals)-1]); ok {
				line += fmt.Sprintf(" | เปลี่ยนแปลงแถวแรก→แถวสุดท้าย %+.1f%%", pct)
			}
		}
		lines = append(lines, line)
	}
	return strings.Join(lines, "\n")
}

// Derived computes clinical / stock figures when the result carries the needed columns.
func Derived(cols []string, rows []api.Row) string {
	const maxLines = 20
	var lines []string
	add := func(s string) {
		if len(lines) < maxLines {
			lines = append(lines, s)
		}
	}
	cr, age, sex := findCol(cols, creatinineRe), findCol(cols, ageRe), findCol(cols, sexRe)
	avg, lead, safety := findCol(cols, avgUseRe), findCol(cols, leadRe), findCol(cols, safetyRe)
	adm, dch := findCol(cols, admitRe), findCol(cols, dischargeRe)

	for i, r := range rows {
		if cr >= 0 && age >= 0 && sex >= 0 {
			scr, ok1 := ToFloat(r.Vals[cr])
			a, ok2 := ToFloat(r.Vals[age])
			if ok1 && ok2 && scr > 0 {
				s := strings.ToLower(fmt.Sprint(r.Vals[sex]))
				female := s == "2" || s == "f" || s == "female" || strings.Contains(s, "หญิง")
				add(fmt.Sprintf("- แถว %d: eGFR (CKD-EPI 2021) = %.1f mL/min/1.73m²", i+1, EGFR(scr, a, female)))
			}
		}
		if avg >= 0 && lead >= 0 {
			u, ok1 := ToFloat(r.Vals[avg])
			l, ok2 := ToFloat(r.Vals[lead])
			if ok1 && ok2 {
				ss := 0.0
				if safety >= 0 {
					ss, _ = ToFloat(r.Vals[safety])
				}
				add(fmt.Sprintf("- แถว %d: จุดสั่งซื้อซ้ำ (Reorder Point) = %s", i+1, fmtNum(ReorderPoint(u, l, ss))))
			}
		}
		if adm >= 0 && dch >= 0 {
			a, ok1 := parseDate(r.Vals[adm])
			d, ok2 := parseDate(r.Vals[dch])
			if ok1 && ok2 && !d.Before(a) {
				add(fmt.Sprintf("- แถว %d: วันนอน (LOS) = %d วัน", i+1, LOS(a, d)))
			}
		}
	}
	return strings.Join(lines, "\n")
}

func parseDate(v any) (time.Time, bool) {
	s := strings.TrimSpace(fmt.Sprint(v))
	for _, layout := range []string{"2006-01-02 15:04:05", "2006-01-02"} {
		if len(s) >= len(layout) {
			if t, err := time.Parse(layout, s[:len(layout)]); err == nil {
				return t, true
			}
		}
	}
	return time.Time{}, false
}
