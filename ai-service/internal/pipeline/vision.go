package pipeline

import (
	"context"
	"encoding/json"
	"fmt"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
	"smartdata/ai-service/internal/llm"
	"smartdata/ai-service/internal/sqlguard"
)

const visionSystemPrompt = `คุณคือ ดองกี้ ผู้ช่วย AI ประจำโรงพยาบาล สามารถอ่านและวิเคราะห์รูปภาพ เอกสาร ตาราง ใบส่งของ ฉลากครุภัณฑ์ และภาพหน้าจอได้
กฎสำคัญ:
1. ตอบเป็นภาษาไทยที่สุภาพ ชัดเจน ถูกต้องครบทุกสระและวรรณยุกต์
2. อ่านข้อมูลเฉพาะที่ปรากฏจริงในภาพ ห้ามเดาหรือแต่งตัวเลขที่อ่านไม่ชัด (ให้ระบุตรง ๆ ว่าอ่านไม่ชัด)
3. PDPA (บังคับ): ห้ามถอดหรือทวนเลขบัตรประชาชน (CID), เบอร์โทรศัพท์, ที่อยู่บ้าน, อีเมล หรือข้อมูลส่วนบุคคลที่ติดมาในรูปภาพ ให้แทนด้วย "[สงวนสิทธิ์ PDPA]" เสมอ
4. หากเป็นภาพผลแล็บ เอกสารทางการแพทย์ หรือเวชระเบียน ให้ระบุว่าเป็นข้อมูลช่วยสรุปเบื้องต้น ต้องให้แพทย์/บุคลากรที่เกี่ยวข้องตรวจสอบก่อนตัดสินใจเสมอ`

const visionTriagePrompt = `คุณคือ ดองกี้ Vision-to-Agent Router ประจำโมดูล %s (%s)
วิเคราะห์รูปภาพและคำถามของผู้ใช้ แล้วตอบกลับเป็น JSON object เดียวเท่านั้น (ห้ามมีข้อความอื่นนอก JSON):
{
  "summary": "สรุปสิ่งที่เห็นจริงในภาพแบบกระชับ ภาษาไทย (ห้ามทวนเลขบัตรประชาชน เบอร์โทร ที่อยู่ อีเมล — แทนด้วย [สงวนสิทธิ์ PDPA])",
  "needs_db_check": true หรือ false,
  "db_question": "คำถามภาษาไทยที่สมบูรณ์สำหรับนำไปสืบค้นฐานข้อมูลของโมดูลนี้โดยใช้ชื่อ/รหัสจริงที่อ่านได้จากภาพ (เว้นว่างถ้า needs_db_check=false)",
  "entities": ["รหัสหรือคำสำคัญที่อ่านได้จริงจากภาพ เช่น ชื่อยา เลขครุภัณฑ์ ชื่อหน่วยงาน รหัสโรค"]
}
หลักตัดสิน needs_db_check:
- ตั้ง true เมื่อผู้ใช้ต้องการเช็กข้อมูลจริงในระบบ เช่น สต็อก/ราคา/ยอดคงเหลือ/ประวัติ/สถานะ/จำนวน/ตรวจสอบรายการจากภาพ (เช่น ภาพฉลากยา, ใบส่งของ, ฉลากครุภัณฑ์, รหัสโรค, ชื่อหน่วยงาน)
- ตั้ง false เมื่อเป็นคำถามอ่านหรืออธิบายภาพอย่างเดียว (เช่น รูปนี้สีอะไร, แปลข้อความในภาพ, หน้าจอนี้กดปุ่มไหน) หรือไม่พบคำค้นที่เชื่อมกับฐานข้อมูล`

const visionCloudRefusalMsg = "🔒 ขออภัยครับ ตามนโยบายคุ้มครองข้อมูลส่วนบุคคล (PDPA) ระบบไม่อนุญาตให้ส่งรูปภาพไปยังผู้ให้บริการ AI บน Cloud ภายนอก (เช่น BMS Cloud AI)\n\n💡 *กรุณาให้ผู้ดูแลระบบสลับไปใช้เครื่อง AI ภายในโรงพยาบาล (On-Premise AI) เพื่อวิเคราะห์รูปภาพอย่างปลอดภัยครับ*"

type visionTriage struct {
	Summary      string   `json:"summary"`
	NeedsDBCheck bool     `json:"needs_db_check"`
	DBQuestion   string   `json:"db_question"`
	Entities     []string `json:"entities"`
}

func parseVisionTriage(raw string) (visionTriage, bool) {
	s := strings.TrimSpace(raw)
	if s == "" {
		return visionTriage{}, false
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
	var vt visionTriage
	if err := json.Unmarshal([]byte(s), &vt); err != nil {
		return visionTriage{}, false
	}
	return vt, true
}

func (p *Pipeline) handleVision(ctx context.Context, req api.ChatRequest, timings map[string]int64, notify func(api.Event)) api.ChatResult {
	if IsCloudProvider(req.LLM) {
		notify(api.Event{Type: "token", Text: visionCloudRefusalMsg})
		return api.ChatResult{Success: false, Mode: "vision", Content: visionCloudRefusalMsg}
	}

	imageURLs := make([]string, 0, len(req.Images))
	for _, img := range req.Images {
		b64 := strings.TrimSpace(img.DataBase64)
		if b64 == "" {
			continue
		}
		if strings.HasPrefix(b64, "data:") {
			imageURLs = append(imageURLs, b64)
			continue
		}
		mime := strings.TrimSpace(img.MimeType)
		if mime == "" {
			mime = "image/jpeg"
		}
		imageURLs = append(imageURLs, fmt.Sprintf("data:%s;base64,%s", mime, b64))
	}
	if len(imageURLs) == 0 {
		return api.ChatResult{Success: false, Mode: "vision", Content: "ไม่พบข้อมูลรูปภาพที่ถูกต้องครับ"}
	}

	q := strings.TrimSpace(req.Question)
	if q == "" {
		q = "ช่วยอ่านและสรุปรายละเอียดสำคัญจากภาพนี้ให้ชัดเจน"
	}

	fastModel := resolveFastModel(req.LLM)

	// Vision -> Agent Loop bridge: on SQL-capable modules (with DB access), inspect the image once in JSON mode
	// to decide whether we should chain into the guarded Agent Loop (lookup_values / query_sql) automatically.
	if req.Agent.SQLCapable && len(req.Agent.AllowedTables) > 0 && req.SQLDenied == "" && p.DB != nil {
		if guard, gErr := sqlguard.New(req.SensitivePattern); gErr == nil {
			notify(api.Event{Type: "status", Text: fmt.Sprintf("กำลังอ่านรายละเอียดจากรูปภาพ (%d ภาพ)...", len(imageURLs))})
			tTri := time.Now()
			triMsgs := []llm.Message{
				{Role: "system", Content: fmt.Sprintf(visionTriagePrompt, req.Agent.Name, req.Agent.Code)},
				{Role: "user", Content: "คำถามผู้ใช้: " + q, ImageURLs: imageURLs},
			}
			rawTri, triErr := p.LLM.Chat(ctx, req.LLM, fastModel, triMsgs, llm.Options{Temperature: 0.1, MaxTokens: 1200, JSON: true})
			timings["vision_extract"] = time.Since(tTri).Milliseconds()

			if triErr == nil {
				if vt, ok := parseVisionTriage(rawTri); ok {
					// If Vision says we don't need DB lookup, return its clean summary immediately (zero extra LLM call!).
					if !vt.NeedsDBCheck && strings.TrimSpace(vt.Summary) != "" {
						sum := strings.TrimSpace(vt.Summary)
						if req.Stream {
							notify(api.Event{Type: "token", Text: sum})
						}
						return api.ChatResult{
							Success: true,
							Mode:    "vision",
							Model:   fastModel,
							Tier:    "fast",
							Content: sum,
						}
					}
					// Chain Vision findings into the guarded Agent Loop (sqlguard + whitelist + PDPA + Read-Only).
					if vt.NeedsDBCheck && strings.TrimSpace(vt.DBQuestion) != "" {
						notify(api.Event{Type: "status", Text: "อ่านข้อมูลจากภาพแล้ว กำลังตรวจสอบในฐานข้อมูลจริงของโมดูล..."})
						dbReq := req
						dbReq.Question = strings.TrimSpace(vt.DBQuestion)
						dbReq.Images = nil // never pass raw images into text-only SQL/Agent steps or web search
						schemaText, liveText := p.retrieveSchemaAndLiveContext(ctx, dbReq, timings)
						note := fmt.Sprintf("ข้อมูลที่ดองกี้อ่านได้จากรูปภาพของผู้ใช้: %s", strings.TrimSpace(vt.Summary))
						if len(vt.Entities) > 0 {
							note += fmt.Sprintf("\nรหัส/คำสำคัญจากรูปภาพ: %s", strings.Join(vt.Entities, ", "))
						}
						if agentRes, ok := p.runAgentLoop(ctx, dbReq, guard, schemaText, liveText, note, timings, notify); ok {
							agentRes.Tier = "vision+agent"
							if vt.Summary != "" && !strings.Contains(agentRes.Content, "จากรูปภาพ") {
								agentRes.Content = fmt.Sprintf("**สิ่งที่อ่านได้จากรูปภาพ:** %s\n\n---\n%s", strings.TrimSpace(vt.Summary), agentRes.Content)
							}
							return agentRes
						}
						// Graceful fallback if Agent Loop couldn't complete: return the extracted image summary.
						if strings.TrimSpace(vt.Summary) != "" {
							sum := strings.TrimSpace(vt.Summary) + "\n\n*(หมายเหตุ: อ่านข้อมูลจากภาพสำเร็จ แต่ไม่สามารถค้นข้อมูลเพิ่มเติมจากฐานข้อมูลได้ในขณะนี้)*"
							if req.Stream {
								notify(api.Event{Type: "token", Text: sum})
							}
							return api.ChatResult{
								Success: true,
								Mode:    "vision",
								Model:   fastModel,
								Tier:    "fast",
								Content: sum,
							}
						}
					}
				}
			}
		}
	}

	// Standard direct Vision response (knowledge-only modules or fallback when JSON triage wasn't applicable).
	sysPrompt := visionSystemPrompt
	if strings.TrimSpace(req.Agent.Name) != "" {
		sysPrompt += fmt.Sprintf("\n\nบริบทโมดูลปัจจุบัน: %s (%s)", req.Agent.Name, req.Agent.Code)
	}

	msgs := []llm.Message{{Role: "system", Content: sysPrompt}}
	histStart := 0
	if len(req.History) > 4 {
		histStart = len(req.History) - 4
	}
	for _, h := range req.History[histStart:] {
		if h.Role == "user" || h.Role == "assistant" {
			msgs = append(msgs, llm.Message{Role: h.Role, Content: truncateRunes(h.Content, 300)})
		}
	}
	msgs = append(msgs, llm.Message{Role: "user", Content: q, ImageURLs: imageURLs})

	tier := ChooseTier(q, req.ForceTier)
	model := fastModel
	maxTokens := 2000
	if tier == "deep" {
		if rel, ok := p.acquireDeepSlot(ctx); ok {
			defer rel()
			model = resolveDeepModel(req.LLM)
			maxTokens = 4096
		} else {
			tier = "fast"
		}
	}

	notify(api.Event{Type: "status", Text: fmt.Sprintf("กำลังวิเคราะห์รูปภาพ (%d ภาพ)...", len(imageURLs))})
	t0 := time.Now()
	var reply string
	var err error
	opt := llm.Options{Temperature: 0.2, MaxTokens: maxTokens}
	if req.Stream {
		reply, err = p.LLM.Stream(ctx, req.LLM, model, msgs, opt, func(tok string) {
			notify(api.Event{Type: "token", Text: tok})
		})
	} else {
		reply, err = p.LLM.Chat(ctx, req.LLM, model, msgs, opt)
	}
	if err != nil && tier == "deep" && req.DeepFallback {
		tier = "fast"
		model = fastModel
		opt.MaxTokens = 2000
		if req.Stream {
			reply, err = p.LLM.Stream(ctx, req.LLM, model, msgs, opt, func(tok string) {
				notify(api.Event{Type: "token", Text: tok})
			})
		} else {
			reply, err = p.LLM.Chat(ctx, req.LLM, model, msgs, opt)
		}
	}
	timings["vision"] = time.Since(t0).Milliseconds()
	if err != nil {
		return api.ChatResult{
			Success:  false,
			Mode:     "vision",
			Model:    model,
			Tier:     tier,
			Content:  llmFailContent("ขออภัยครับ ไม่สามารถวิเคราะห์รูปภาพได้ในขณะนี้: ", err),
			RawError: err.Error(),
		}
	}
	return api.ChatResult{
		Success: true,
		Mode:    "vision",
		Model:   model,
		Tier:    tier,
		Content: reply,
	}
}
