// Package summary builds the instant, deterministic Thai summary of a query result
// (port of TextToSqlService::generateSummary). The LLM analysis is added on top of it, never instead of it.
package summary

import (
	"fmt"
	"math"
	"regexp"
	"strconv"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
)

// Input is everything the summary needs.
type Input struct {
	Question string
	SQL      string
	DBName   string // upper-case label of the connection, e.g. HOSXP
	Rows     []api.Row
	Now      time.Time
}

// Output is the summary text and whether the follow-up hint block should be appended after it.
type Output struct {
	Text        string
	AppendHints bool
}

var (
	codeColRe    = regexp.MustCompile(`(?i)(hn|an|vn|cid|pid|code|icode|tmt|billcode|adp|idcard|phone|tel|year|bed|ward|dept|clinic|เลข|รหัส|ปี|เบอร์|โทร|เตียง|ลำดับ)`)
	measureColRe = regexp.MustCompile(`(?i)(จำนวน|ราคา|ยอด|บาท|มูลค่า|ผลรวม|จ่าย|ค้าง|ต้นทุน|count|qty|amount|price|cost|total|sum|adjrw|cmi)`)
	chartRe      = regexp.MustCompile(`(?i)(กราฟ|chart|แผนภูมิ|พล็อต|plot|สัดส่วน)`)
)

// Build returns the deterministic summary.
func Build(in Input) Output {
	count := len(in.Rows)
	scope := DetectDateRange(in.SQL, in.Question, in.Now)
	scopePrefix := ""
	if scope != "" {
		scopePrefix = " [" + scope + "]"
	}

	if count == 0 {
		hint := ""
		sqlUpper := strings.ToUpper(in.SQL)
		isTodayQuery := strings.Contains(in.Question, "วันนี้") ||
			(strings.Contains(sqlUpper, "CURDATE()") &&
				!strings.Contains(sqlUpper, "INTERVAL ") &&
				!strings.Contains(sqlUpper, "DATE_FORMAT(CURDATE()") &&
				!strings.Contains(sqlUpper, "LAST_DAY(CURDATE()"))
		if isTodayQuery {
			hint = "\n\n💡 *คำแนะนำ: เนื่องจากเงื่อนไขสืบค้นระบุเป็น 'วันนี้' หากอยู่นอกเวลาทำการหรือยังไม่มีการบันทึกข้อมูล สามารถลองสอบถามโดยระบุเป็น 'เดือนนี้' หรือ 'ย้อนหลัง 30 วัน' ได้ครับ*"
		}
		return Output{Text: fmt.Sprintf("ขออภัยครับ ไม่พบข้อมูล%s ตามเงื่อนไขหรือช่วงเวลาที่ระบุครับ 🙏%s", scopePrefix, hint)}
	}

	keys := in.Rows[0].Keys
	secondCol := ""
	if len(keys) > 1 {
		secondCol = keys[1]
	}
	secondIsMeasure := secondCol != "" && measureColRe.MatchString(secondCol) && !codeColRe.MatchString(secondCol)

	chart := ""
	if chartRe.MatchString(in.Question) {
		chart = "\n\n📊 *ดองกี้ได้จัดเตรียมกราฟสรุป AI และตารางข้อมูลไว้ให้เรียบร้อยแล้วครับ ท่านสามารถคลิกดูแท็บ 'กราฟสรุป AI' เพื่อดูแผนภูมิแท่งแนวนอน แนวตั้ง โดนัท เส้น พร้อมเซฟรูปภาพได้ทันทีครับ*"
	}

	// single row, 1-3 columns
	if count == 1 && len(in.Rows[0].Keys) <= 3 {
		var parts []string
		for i, k := range in.Rows[0].Keys {
			label := strings.ReplaceAll(strings.TrimSpace(k), "_", " ")
			v := in.Rows[0].Vals[i]
			if isNumeric(v) && !codeColRe.MatchString(k) && measureColRe.MatchString(k) {
				parts = append(parts, fmt.Sprintf("%s: **%s**", label, formatNumber(v)))
			} else {
				val := strings.TrimSpace(str(v))
				if val == "" {
					val = "-"
				}
				parts = append(parts, fmt.Sprintf("%s: **%s**", label, val))
			}
		}
		return Output{Text: fmt.Sprintf("📊 สรุปข้อมูล%s: %s%s", scopePrefix, strings.Join(parts, " | "), chart), AppendHints: true}
	}

	// total across the measure column
	totalLine := ""
	if secondIsMeasure {
		total, allNumeric := 0.0, true
		for _, r := range in.Rows {
			if len(r.Vals) < 2 {
				allNumeric = false
				break
			}
			f, ok := toFloat(r.Vals[1])
			if !ok {
				allNumeric = false
				break
			}
			total += f
		}
		if allNumeric && total > 0 {
			totalLine = fmt.Sprintf("\n- **ยอดรวมทั้งสิ้น:** **%s** (จัดกลุ่มได้ **%d** รายการ)%s", formatFloatLike(total, anyFloat(in.Rows, 1)), count, statusSummary(in.Rows))
		}
	}

	if count > 1 && count <= 10 && secondIsMeasure {
		var lines []string
		for _, r := range in.Rows {
			lines = append(lines, fmt.Sprintf("- %s: **%s**", str(r.Vals[0]), measureCell(r, secondCol)))
		}
		return Output{Text: fmt.Sprintf("📊 สรุปข้อมูล%s (พบ **%d** รายการ):%s\n%s%s", scopePrefix, count, totalLine, strings.Join(lines, "\n"), chart), AppendHints: true}
	}

	if count > 10 && secondIsMeasure {
		var lines []string
		for _, r := range in.Rows[:5] {
			lines = append(lines, fmt.Sprintf("- %s: **%s**", str(r.Vals[0]), measureCell(r, secondCol)))
		}
		sample := fmt.Sprintf(":%s\n%s\n- *(และรายการอื่น ๆ รวมทั้งหมด %d รายการ ดังตารางด้านล่าง)*", totalLine, strings.Join(lines, "\n"), count)
		return Output{Text: fmt.Sprintf("📊 สรุปข้อมูล%s พบทั้งหมด **%d** รายการ%s%s", scopePrefix, count, sample, chart), AppendHints: true}
	}

	return Output{Text: fmt.Sprintf("📊 สรุปข้อมูล%s (พบทั้งหมด **%d** รายการ) ดังแสดงในตารางด้านล่าง%s", scopePrefix, count, chart), AppendHints: true}
}

func measureCell(r api.Row, secondCol string) string {
	v := r.Vals[1]
	if isNumeric(v) && !codeColRe.MatchString(secondCol) {
		return formatNumber(v)
	}
	return str(v)
}

func statusSummary(rows []api.Row) string {
	keys := rows[0].Keys
	active, disposed := -1, -1
	for i, k := range keys {
		if strings.Contains(k, "ปกติ") || strings.Contains(k, "ใช้งาน") {
			active = i
		}
		if strings.Contains(k, "จำหน่าย") {
			disposed = i
		}
	}
	if active < 0 || disposed < 0 {
		return ""
	}
	var a, d float64
	for _, r := range rows {
		if f, ok := toFloat(r.Vals[active]); ok {
			a += f
		}
		if f, ok := toFloat(r.Vals[disposed]); ok {
			d += f
		}
	}
	all := a + d
	if all <= 0 {
		return ""
	}
	return fmt.Sprintf("\n- สภาพความพร้อมใช้งาน: ใช้งานปกติ **%s** (%s%%) | จำหน่ายแล้ว **%s** (%s%%)",
		commas(int64(math.Round(a))), strconv.FormatFloat(math.Round(a/all*1000)/10, 'f', -1, 64),
		commas(int64(math.Round(d))), strconv.FormatFloat(math.Round(d/all*1000)/10, 'f', -1, 64))
}

// FallbackHints are generic follow-up questions used when the module agent supplies none.
func FallbackHints(sql, question string) []string {
	s, q := strings.ToLower(sql), strings.ToLower(question)
	has := func(h string, subs ...string) bool {
		for _, x := range subs {
			if strings.Contains(h, x) {
				return true
			}
		}
		return false
	}
	switch {
	case has(s, "asset_article") || has(q, "คอม", "ครุภัณฑ์"):
		return []string{"ขอดูรายการแยกตามแผนก/ตึกที่ตั้งใช้งาน", "ขอดูรายละเอียดเลขครุภัณฑ์และวันที่ตรวจรับ", "มีประวัติการแจ้งซ่อมคอมพิวเตอร์ในปีนี้กี่ครั้ง"}
	case has(s, "supplies", "warehouse") || has(q, "วัสดุ", "เบิก"):
		return []string{"ขอยอดการเบิกจ่ายพัสดุย้อนหลัง 30 วัน แยกตามหน่วยงาน", "10 อันดับวัสดุที่มีการเบิกใช้สูงสุดในเดือนนี้", "ขอดูรายการวัสดุสิ้นเปลืองแยกตามหมวดหมู่"}
	case has(s, "risk_rep") || has(q, "เสี่ยง"):
		return []string{"ขอดูอุบัติการณ์ความเสี่ยงระดับรุนแรง (ระดับ E ถึง I)", "สรุปอุบัติการณ์แยกตามโปรแกรมความเสี่ยงหลัก 5 ด้าน", "สรุปความเสี่ยงแยกตามสถานที่เกิดเหตุ"}
	case has(s, "ovst", "vn_stat") || has(q, "opd", "คนไข้"):
		return []string{"ขอยอดผู้ป่วยนอกแยกตามสิทธิการรักษา", "5 อันดับโรคหลักที่มีผู้มารับบริการมากที่สุด", "ขอยอดผู้ป่วยแยกตามช่วงเวลาเข้าตรวจ"}
	case has(s, "ipt", "an_stat") || has(q, "ipd"):
		return []string{"จำนวนผู้ป่วยในกำลังครองเตียงแยกตามหอผู้ป่วย", "ยอดผู้ป่วยใน Refer ส่งต่อไป รพ. อื่น", "ค่าเฉลี่ยวันนอน (LOS) และค่ารักษาเฉลี่ย"}
	}
	return nil
}

// --- date range -------------------------------------------------------------------------------

var thaiMonths = []string{"", "ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."}

var (
	ymd        = regexp.MustCompile(`^(\d{4})-(\d{2})-(\d{2})$`)
	betweenRe  = regexp.MustCompile(`(?i)BETWEEN\s+'(\d{4}-\d{2}-\d{2})'\s+AND\s+'(\d{4}-\d{2}-\d{2})'`)
	geLeRe     = regexp.MustCompile(`(?i)>=\s*'(\d{4}-\d{2}-\d{2})'\s+AND\s+(?:[\w\.]+\s*)?<=\s*'(\d{4}-\d{2}-\d{2})'`)
	geLtRe     = regexp.MustCompile(`(?i)>=\s*'(\d{4}-\d{2}-\d{2})'\s+AND\s+(?:[\w\.]+\s*)?<\s*'(\d{4}-\d{2}-\d{2})'`)
	eqDateRe        = regexp.MustCompile(`(?i)=\s*'(\d{4}-\d{2}-\d{2})'`)
	budgetYearSqlRe = regexp.MustCompile(`(?i)budget_year\s*=\s*(\d{4})`)
	fiscalYear      = regexp.MustCompile(`(25[6-9]\d)`)
)

func thaiFiscalYear(t time.Time) int {
	if t.Month() >= time.October {
		return t.Year() + 544
	}
	return t.Year() + 543
}

func thaiDate(s string) string {
	m := ymd.FindStringSubmatch(s)
	if m == nil {
		return s
	}
	y, _ := strconv.Atoi(m[1])
	mo, _ := strconv.Atoi(m[2])
	d, _ := strconv.Atoi(m[3])
	return fmt.Sprintf("%d %s %d", d, thaiMonths[mo], y+543)
}

func isoDate(t time.Time) string { return t.Format("2006-01-02") }

// DetectDateRange extracts a human-readable Thai period from the SQL or the question.
func DetectDateRange(sql, question string, now time.Time) string {
	upper := strings.ToUpper(sql)
	if m := betweenRe.FindStringSubmatch(sql); m != nil {
		return "ช่วงวันที่ " + thaiDate(m[1]) + " ถึง " + thaiDate(m[2])
	}
	if m := geLeRe.FindStringSubmatch(sql); m != nil {
		return "ช่วงวันที่ " + thaiDate(m[1]) + " ถึง " + thaiDate(m[2])
	}
	if m := geLtRe.FindStringSubmatch(sql); m != nil {
		if end, err := time.Parse("2006-01-02", m[2]); err == nil {
			return "ช่วงวันที่ " + thaiDate(m[1]) + " ถึง " + thaiDate(isoDate(end.AddDate(0, 0, -1)))
		}
		return "ช่วงวันที่ " + thaiDate(m[1])
	}
	if strings.Contains(upper, "INTERVAL 1 MONTH") || strings.Contains(question, "เดือนที่แล้ว") {
		first := time.Date(now.Year(), now.Month()-1, 1, 0, 0, 0, 0, now.Location())
		last := time.Date(now.Year(), now.Month(), 0, 0, 0, 0, 0, now.Location())
		return "ช่วงวันที่ " + thaiDate(isoDate(first)) + " ถึง " + thaiDate(isoDate(last)) + " (เดือนที่แล้ว)"
	}
	if strings.Contains(question, "เดือนนี้") || (strings.Contains(upper, "MONTH(") && strings.Contains(upper, "CURDATE()")) {
		first := time.Date(now.Year(), now.Month(), 1, 0, 0, 0, 0, now.Location())
		return "ช่วงวันที่ " + thaiDate(isoDate(first)) + " ถึง " + thaiDate(isoDate(now)) + " (เดือนนี้)"
	}
	if strings.Contains(question, "เมื่อวาน") || strings.Contains(upper, "INTERVAL 1 DAY") {
		return "ประจำวันที่ " + thaiDate(isoDate(now.AddDate(0, 0, -1))) + " (เมื่อวานนี้)"
	}
	if m := eqDateRe.FindStringSubmatch(sql); m != nil {
		return "ประจำวันที่ " + thaiDate(m[1])
	}
	if m := budgetYearSqlRe.FindStringSubmatch(sql); m != nil {
		return "ประจำปีงบประมาณ " + m[1]
	}
	if strings.Contains(upper, "INTERVAL 3 MONTH") {
		return "ประจำปีงบประมาณ " + strconv.Itoa(thaiFiscalYear(now))
	}
	if strings.Contains(question, "วันนี้") || strings.Contains(upper, "CURDATE()") || strings.Contains(upper, "CURRENT_DATE") {
		return "ประจำวันที่ " + thaiDate(isoDate(now)) + " (วันนี้)"
	}
	if m := fiscalYear.FindStringSubmatch(question); m != nil {
		return "ประจำปีงบประมาณ " + m[1]
	}
	return ""
}

// --- number helpers (PHP number_format semantics) -----------------------------------------------

func str(v any) string {
	if v == nil {
		return ""
	}
	return fmt.Sprint(v)
}

func toFloat(v any) (float64, bool) {
	switch x := v.(type) {
	case int64:
		return float64(x), true
	case int:
		return float64(x), true
	case uint64:
		return float64(x), true
	case float64:
		return x, true
	case string:
		f, err := strconv.ParseFloat(strings.TrimSpace(x), 64)
		return f, err == nil
	}
	return 0, false
}

func isNumeric(v any) bool {
	_, ok := toFloat(v)
	return ok && v != nil
}

func isFloatLike(v any) bool {
	switch x := v.(type) {
	case float64:
		return true
	case string:
		return strings.ContainsAny(x, ".eE")
	}
	return false
}

func anyFloat(rows []api.Row, col int) bool {
	for _, r := range rows {
		if col < len(r.Vals) && isFloatLike(r.Vals[col]) {
			return true
		}
	}
	return false
}

func formatNumber(v any) string {
	f, _ := toFloat(v)
	return formatFloatLike(f, isFloatLike(v))
}

func formatFloatLike(f float64, asFloat bool) string {
	if asFloat {
		return commasFloat(f, 2)
	}
	return commas(int64(math.Round(f)))
}

func commas(n int64) string {
	neg := n < 0
	if neg {
		n = -n
	}
	s := strconv.FormatInt(n, 10)
	var out []byte
	for i, c := range []byte(s) {
		if i > 0 && (len(s)-i)%3 == 0 {
			out = append(out, ',')
		}
		out = append(out, c)
	}
	if neg {
		return "-" + string(out)
	}
	return string(out)
}

func commasFloat(f float64, dec int) string {
	s := strconv.FormatFloat(math.Abs(f), 'f', dec, 64)
	intPart, frac := s, ""
	if i := strings.Index(s, "."); i >= 0 {
		intPart, frac = s[:i], s[i:]
	}
	n, _ := strconv.ParseInt(intPart, 10, 64)
	out := commas(n) + frac
	if f < 0 {
		return "-" + out
	}
	return out
}
