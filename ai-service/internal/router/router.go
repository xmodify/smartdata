// Package router decides what Donkey should do with a message: redirect, answer from the
// knowledge base (rag), query data (sql) or just talk (general). Port of the former PHP IntentRouter
// and ModuleAgentRegistry::detectCrossModuleTarget — keywords stay owned by each module agent.
package router

import (
	"regexp"
	"strings"
	"unicode/utf8"

	"smartdata/ai-service/internal/api"
)

// Intent values.
const (
	IntentGeneral    = "general"
	IntentSQL        = "sql"
	IntentRAG        = "rag"
	IntentOutOfScope = "out_of_scope"
)

// Decision is the routing result.
type Decision struct {
	Intent       string
	SkipRAG      bool
	TargetModule string // set when Intent == out_of_scope
}

var metaKeywords = []string{
	"เข้าถึงตารางไหน", "มีตารางอะไร", "ตารางไหนได้บ้าง", "ดึงตารางไหน", "ดูตารางไหน",
	"สืบค้นตารางไหน", "รายชื่อตาราง", "ตารางทั้งหมด", "ช่วยอะไรได้บ้าง", "ทำอะไรได้บ้าง",
	"คุณคือใคร", "คุณทำอะไรได้", "สอบถามเรื่องอะไรได้บ้าง", "ถามอะไรได้บ้าง",
}

var greetingRe = regexp.MustCompile(`(?i)^(สวัสดี|หวัดดี|ดีครับ|ดีค่ะ|hello|hi|hey|ดองกี้)`)
var patientIDRe = regexp.MustCompile(`(?i)\b(hn|an|vn)\s*[:#-]?\s*\d{4,}`)

var draftPatterns = []string{
	"ช่วยร่าง", "ร่างข้อความ", "ร่างประกาศ", "ร่างหนังสือ", "ช่วยเขียนข้อความ",
	"ช่วยแต่งข้อความ", "ช่วยตอบกลับ", "ร่างคำตอบ", "ช่วยอธิบายขั้นตอน",
	"แนะนำการเลือกโมเดล", "เกณฑ์ประเมินคุณภาพ", "องค์ประกอบสำคัญ",
}

var ragKeywords = []string{
	"คู่มือ", "ระเบียบ", "แนวทาง", "ขั้นตอน", "cpg", "เอกสาร", "นโยบาย",
	"มาตรฐาน", "วิธีปฏิบัติ", "คำสั่ง", "ข้อกำหนด", "นิยาม", "หนังสือสั่งการ",
	"วิสัยทัศน์", "พันธกิจ", "ค่านิยม", "ยุทธศาสตร์", "เป้าประสงค์", "ปรัชญา", "คำขวัญ", "อัตลักษณ์",
	"วัฒนธรรมองค์กร", "โครงสร้างองค์กร", "ประวัติโรงพยาบาล", "ประวัติ รพ", "vision", "mission",
	"วิธีกรอก", "กรอกยังไง", "กรอกอย่างไร", "บันทึกยังไง", "บันทึกอย่างไร", "ใช้งานยังไง", "ใช้งานอย่างไร",
	"ทำยังไง", "ทำอย่างไร", "ต้องทำยังไง", "กดตรงไหน", "กรอกตรงไหน", "เข้าเมนูไหน",
}

// strictRagKeywords exclude "ขั้นตอน" so analytical SQL queries like "แยกตามขั้นตอน" stay in IntentSQL.
var strictRagKeywords = func() []string {
	out := make([]string, 0, len(ragKeywords))
	for _, k := range ragKeywords {
		if k != "ขั้นตอน" {
			out = append(out, k)
		}
	}
	return out
}()

// howToRe matches UI/usage questions (even when an entity name sits between the verb and ยังไง/อย่างไร, e.g. "กรอก KPI ยังไง").
var howToRe = regexp.MustCompile(`(?i)(กรอก|บันทึก|ใช้งาน|ทำ|แก้|แก้ไข|ลบ|ส่ง|เปิด|ตั้งค่า|คีย์|รายงาน).{0,24}(ยังไง|อย่างไร)|วิธี(กรอก|ใช้งาน|บันทึก|ส่ง|ทำ|ตั้งค่า)|กดตรงไหน|กรอกตรงไหน|เข้าเมนูไหน|\bhow\s+to\b`)

// planKeywords mark questions about the hospital's own documents, asked to the knowledge-only Donkey.
var planKeywords = []string{
	"เข็มมุ่ง", "สมรรถนะหลัก", "ตัวชี้วัด", "kpi", "แผน", "ทิศทาง", "กลยุทธ์", "roadmap", "องค์กร",
}

var analyticalKeywords = []string{
	"กราฟ", "chart", "แผนภูมิ", "พล็อต", "plot", "สัดส่วน", "เปรียบเทียบ", "แนวโน้ม",
	"กี่", "จำนวน", "สถิติ", "ยอด", "เท่าไหร่", "เท่าใด", "เท่าไร", "มีเท่า", "มีกี่",
	"รายชื่อ", "อันดับ", "สูงสุด", "ต่ำสุด", "มากที่สุด", "น้อยที่สุด", "เฉลี่ย", "รวมทั้งสิ้น",
	"แยกตาม", "แยกประเภท", "แบ่งตาม", "ตามแผนก", "ตามตำแหน่ง", "ตามกลุ่มงาน", "ตามวอร์ด", "ตามสถานะ",
	"วันนี้", "เดือนนี้", "ปีนี้", "ปีงบ", "ย้อนหลัง", "ล่าสุด",
	"มีใครบ้าง", "มีอะไรบ้าง", "ใครบ้าง", "อะไรบ้าง", "ไหนบ้าง",
	"ประวัติผู้ป่วย", "ประวัติคนไข้", "ประวัติการรักษา", "ผลแล็บ", "รายการยา",
}

var followUpPatterns = []string{
	"กี่", "ประเภท", "กลุ่ม", "แผนก", "ฝ่าย", "ตำแหน่ง", "ใคร", "อะไร", "ไหน", "แยก",
	"ขอ", "ดู", "มี", "แล้ว", "สรุป", "และ", "อันดับ", "top", "ล่ะ", "บ้าง", "เท่าไร",
}

func containsAny(q string, words []string) bool {
	for _, w := range words {
		if w != "" && strings.Contains(q, w) {
			return true
		}
	}
	return false
}

func isPureASCIIWord(s string) bool {
	if s == "" {
		return false
	}
	for i := 0; i < len(s); i++ {
		c := s[i]
		isAlphaNum := (c >= 'a' && c <= 'z') || (c >= '0' && c <= '9') || c == '_'
		if !isAlphaNum {
			return false
		}
	}
	return true
}

func isASCIIWordChar(b byte) bool {
	return (b >= 'a' && b <= 'z') || (b >= '0' && b <= '9') || b == '_'
}

func containsKeyword(q, k string) bool {
	if k == "" {
		return false
	}
	if !isPureASCIIWord(k) {
		return strings.Contains(q, k)
	}
	// Match ASCII word tokens with ASCII boundaries so "er" does NOT match inside "kpi_item_users" or "transfer".
	offset := 0
	for {
		idx := strings.Index(q[offset:], k)
		if idx < 0 {
			return false
		}
		start := offset + idx
		end := start + len(k)
		leftOK := start == 0 || !isASCIIWordChar(q[start-1])
		rightOK := end == len(q) || !isASCIIWordChar(q[end])
		if leftOK && rightOK {
			return true
		}
		offset = start + 1
	}
}

// MatchScore scores how well a question belongs to a module (weighted keyword hits).
func MatchScore(question string, keywords map[string]int) int {
	q := strings.ToLower(strings.TrimSpace(question))
	if q == "" {
		return 0
	}
	score := 0
	for kw, w := range keywords {
		k := strings.ToLower(kw)
		if containsKeyword(q, k) {
			score += w
		}
	}
	return score
}

// DetectCrossModule returns the module code the question clearly belongs to instead of the current one.
func DetectCrossModule(question string, current api.AgentInfo, dir []api.DirectoryEntry) (string, bool) {
	currentScore := MatchScore(question, current.DomainKeywords)
	bestCode, bestScore := "", 0
	for _, d := range dir {
		if d.Code == current.Code {
			continue
		}
		if s := MatchScore(question, d.DomainKeywords); s > bestScore {
			bestScore, bestCode = s, d.Code
		}
	}
	if bestCode == "" || bestScore < 3 {
		return "", false
	}
	if currentScore == 0 && bestScore >= 3 {
		return bestCode, true
	}
	if bestScore >= currentScore+4 && bestScore >= 5 {
		return bestCode, true
	}
	return "", false
}

func isMetaOrGreeting(q string) bool {
	if containsAny(q, metaKeywords) {
		return true
	}
	return utf8.RuneCountInString(q) <= 25 && greetingRe.MatchString(q)
}

func isSQLFollowUp(q string, history []api.HistoryMsg) bool {
	var last *api.HistoryMsg
	for i := len(history) - 1; i >= 0; i-- {
		if history[i].Role == "assistant" {
			last = &history[i]
			break
		}
	}
	if last == nil || last.MessageType != "sql_query" {
		return false
	}
	if howToRe.MatchString(q) {
		return false
	}
	if containsAny(q, followUpPatterns) {
		return true
	}
	return utf8.RuneCountInString(q) <= 20
}

// Route classifies the message for the active module agent.
func Route(text string, agent api.AgentInfo, dir []api.DirectoryEntry, history []api.HistoryMsg, mode string) Decision {
	q := strings.ToLower(strings.TrimSpace(text))

	if isMetaOrGreeting(q) {
		return Decision{Intent: IntentGeneral, SkipRAG: true}
	}

	// a knowledge-only agent has no keywords of its own: plan questions mentioning finance or staff must not be redirected
	if !agent.SQLCapable && (containsAny(q, ragKeywords) || containsAny(q, planKeywords)) && !containsAny(q, draftPatterns) {
		return Decision{Intent: IntentRAG}
	}

	followUp := isSQLFollowUp(q, history)
	if target, ok := DetectCrossModule(text, agent, dir); ok && !followUp {
		return Decision{Intent: IntentOutOfScope, TargetModule: target}
	}

	switch mode {
	case "sql", "rag", "general":
		if mode == "sql" && !agent.SQLCapable {
			return Decision{Intent: IntentGeneral}
		}
		return Decision{Intent: mode, SkipRAG: mode == "general"}
	}

	if containsAny(q, draftPatterns) {
		return Decision{Intent: IntentGeneral, SkipRAG: true}
	}
	isAnalytical := agent.SQLCapable && (patientIDRe.MatchString(q) || containsAny(q, lower(agent.SQLKeywords)) || containsAny(q, analyticalKeywords) || followUp)
	if containsAny(q, strictRagKeywords) || howToRe.MatchString(q) || (strings.Contains(q, "ขั้นตอน") && !isAnalytical) {
		return Decision{Intent: IntentRAG}
	}
	if isAnalytical {
		return Decision{Intent: IntentSQL}
	}
	return Decision{Intent: IntentGeneral}
}

func lower(in []string) []string {
	out := make([]string, len(in))
	for i, s := range in {
		out[i] = strings.ToLower(s)
	}
	return out
}
