package llm

import (
	"context"
	"hash/fnv"
	"math"
	"strings"

	"smartdata/ai-service/internal/api"
)

// MockClient is an offline deterministic OpenAI-compatible mock for development/testing before GX10 arrives.
type MockClient struct{}

func (m *MockClient) Chat(ctx context.Context, cfg api.LLMConfig, model string, msgs []Message, opt Options) (string, error) {
	if opt.JSON {
		return `{"sql": "SELECT 'ตัวอย่าง (Mock Mode)' AS รายการ, 1 AS จำนวน"}`, nil
	}
	last := ""
	if len(msgs) > 0 {
		last = msgs[len(msgs)-1].Content
	}
	return "[Mock " + model + "] ดองกี้ได้รับข้อความแล้วครับ (ระบบกำลังทำงานในโหมดจำลองระหว่างรอเครื่อง GX10): " + strings.TrimSpace(last), nil
}

func (m *MockClient) Stream(ctx context.Context, cfg api.LLMConfig, model string, msgs []Message, opt Options, onToken func(string)) (string, error) {
	text, err := m.Chat(ctx, cfg, model, msgs, opt)
	if err != nil {
		return "", err
	}
	if onToken != nil {
		for _, part := range strings.Fields(text) {
			onToken(part + " ")
		}
	}
	return text, nil
}

// Embed produces a deterministic normalized 16-d vector based on token hashes (suitable for local smoke tests).
func (m *MockClient) Embed(ctx context.Context, cfg api.LLMConfig, input string) ([]float32, error) {
	const dim = 16
	vec := make([]float32, dim)
	words := strings.Fields(strings.ToLower(input))
	if len(words) == 0 {
		vec[0] = 1
		return vec, nil
	}
	for _, w := range words {
		h := fnv.New32a()
		_, _ = h.Write([]byte(w))
		idx := int(h.Sum32() % dim)
		vec[idx] += 1
	}
	var sum float64
	for _, v := range vec {
		sum += float64(v * v)
	}
	n := float32(math.Sqrt(sum))
	if n > 0 {
		for i := range vec {
			vec[i] /= n
		}
	}
	return vec, nil
}
