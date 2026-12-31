package pipeline

import (
	"context"
	"fmt"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
	"smartdata/ai-service/internal/llm"
)

const visionSystemPrompt = `คุณคือ ดองกี้ ผู้ช่วย AI ประจำโรงพยาบาล สามารถอ่านและวิเคราะห์รูปภาพ เอกสาร ตาราง ใบส่งของ ฉลากครุภัณฑ์ และภาพหน้าจอได้
กฎสำคัญ:
1. ตอบเป็นภาษาไทยที่สุภาพ ชัดเจน ถูกต้องครบทุกสระและวรรณยุกต์
2. อ่านข้อมูลเฉพาะที่ปรากฏจริงในภาพ ห้ามเดาหรือแต่งตัวเลขที่อ่านไม่ชัด (ให้ระบุตรง ๆ ว่าอ่านไม่ชัด)
3. PDPA (บังคับ): ห้ามถอดหรือทวนเลขบัตรประชาชน (CID), เบอร์โทรศัพท์, ที่อยู่บ้าน, อีเมล หรือข้อมูลส่วนบุคคลที่ติดมาในรูปภาพ ให้แทนด้วย "[สงวนสิทธิ์ PDPA]" เสมอ
4. หากเป็นภาพผลแล็บ เอกสารทางการแพทย์ หรือเวชระเบียน ให้ระบุว่าเป็นข้อมูลช่วยสรุปเบื้องต้น ต้องให้แพทย์/บุคลากรที่เกี่ยวข้องตรวจสอบก่อนตัดสินใจเสมอ`

const visionCloudRefusalMsg = "🔒 ขออภัยครับ ตามนโยบายคุ้มครองข้อมูลส่วนบุคคล (PDPA) ระบบไม่อนุญาตให้ส่งรูปภาพไปยังผู้ให้บริการ AI บน Cloud ภายนอก (เช่น BMS Cloud AI)\n\n💡 *กรุณาให้ผู้ดูแลระบบสลับไปใช้เครื่อง AI ภายในโรงพยาบาล (On-Premise AI) เพื่อวิเคราะห์รูปภาพอย่างปลอดภัยครับ*"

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
	model := resolveFastModel(req.LLM)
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
		model = resolveFastModel(req.LLM)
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
