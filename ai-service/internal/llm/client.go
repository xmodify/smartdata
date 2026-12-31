// Package llm is a small OpenAI-compatible client (LiteLLM -> GX10, Gemini OpenAI-compat, ...).
package llm

import (
	"bufio"
	"bytes"
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"regexp"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
)

// Message is one chat message. When ImageURLs is non-empty it serializes as an OpenAI multimodal content array.
type Message struct {
	Role      string
	Content   string
	ImageURLs []string // data:image/...;base64,... or HTTPS URL
}

// MarshalJSON writes plain string content for text-only messages and multimodal array content when images exist.
func (m Message) MarshalJSON() ([]byte, error) {
	if len(m.ImageURLs) == 0 {
		return json.Marshal(struct {
			Role    string `json:"role"`
			Content string `json:"content"`
		}{Role: m.Role, Content: m.Content})
	}
	parts := make([]map[string]any, 0, 1+len(m.ImageURLs))
	parts = append(parts, map[string]any{"type": "text", "text": m.Content})
	for _, u := range m.ImageURLs {
		if strings.TrimSpace(u) == "" {
			continue
		}
		parts = append(parts, map[string]any{
			"type":      "image_url",
			"image_url": map[string]string{"url": u},
		})
	}
	return json.Marshal(struct {
		Role    string           `json:"role"`
		Content []map[string]any `json:"content"`
	}{Role: m.Role, Content: parts})
}

// Options tune a completion call.
type Options struct {
	Temperature float64
	MaxTokens   int
	JSON        bool // ask for response_format=json_object
}

// APIError is a non-2xx answer from the endpoint.
type APIError struct {
	Status  int
	Message string
}

func (e *APIError) Error() string {
	return fmt.Sprintf("LLM endpoint error (%d): %s", e.Status, e.Message)
}

// Client calls an OpenAI-compatible endpoint described per request by api.LLMConfig.
type Client struct {
	HTTP    *http.Client
	Retries int
	Backoff time.Duration
}

// New returns a client whose requests time out after timeout.
func New(timeout time.Duration) *Client {
	return &Client{HTTP: &http.Client{Timeout: timeout}, Retries: 1, Backoff: 400 * time.Millisecond}
}

var thinkBlock = regexp.MustCompile(`(?is)<think>.*?</think>`)

// StripThinking removes <think>...</think> reasoning blocks.
func StripThinking(s string) string {
	out := thinkBlock.ReplaceAllString(s, "")
	if i := strings.Index(strings.ToLower(out), "<think>"); i >= 0 { // unterminated block
		out = out[:i]
	}
	return strings.TrimSpace(out)
}

func endpoint(cfg api.LLMConfig, path string) (string, error) {
	base := strings.TrimRight(strings.TrimSpace(cfg.BaseURL), "/")
	if base == "" {
		return "", errors.New("ยังไม่ได้ตั้งค่า URL ของ LLM (AI_API_URL)")
	}
	return base + path, nil
}

func (c *Client) do(ctx context.Context, cfg api.LLMConfig, model string, path string, body any, stream bool) (*http.Response, error) {
	usage := usageFrom(ctx)
	url, err := endpoint(cfg, path)
	if err != nil {
		return nil, err
	}
	payload, err := json.Marshal(body)
	if err != nil {
		return nil, err
	}
	var lastErr error
	wait := c.Backoff
	for attempt := 0; attempt <= c.Retries; attempt++ {
		if attempt > 0 {
			select {
			case <-ctx.Done():
				return nil, ctx.Err()
			case <-time.After(wait):
			}
		}
		req, err := http.NewRequestWithContext(ctx, http.MethodPost, url, bytes.NewReader(payload))
		if err != nil {
			return nil, err
		}
		req.Header.Set("Content-Type", "application/json")
		if stream {
			req.Header.Set("Accept", "text/event-stream")
		}
		if k := strings.TrimSpace(cfg.APIKey); k != "" {
			req.Header.Set("Authorization", "Bearer "+k)
		}
		usage.add(model) // ทุก attempt นับเป็นคำขอที่หักโควตาของผู้ให้บริการ
		resp, err := c.HTTP.Do(req)
		if err != nil {
			lastErr = err
			if ctx.Err() != nil {
				return nil, ctx.Err()
			}
			continue
		}
		if resp.StatusCode >= 200 && resp.StatusCode < 300 {
			return resp, nil
		}
		raw, _ := io.ReadAll(io.LimitReader(resp.Body, 8192))
		resp.Body.Close()
		apiErr := &APIError{Status: resp.StatusCode, Message: errorMessage(raw)}
		lastErr = apiErr
		if resp.StatusCode == http.StatusTooManyRequests {
			ra, daily := parse429(raw, resp.Header)
			usage.record429(model, ra, daily)
			if daily {
				return nil, apiErr // โควตารายวันเต็ม ลองซ้ำก็ไม่ได้ผล
			}
		}
		if resp.StatusCode == http.StatusTooManyRequests {
			wait = c.Backoff * 5 // quota/rate limit: wait longer before retrying
		}
		if resp.StatusCode < 500 && resp.StatusCode != http.StatusTooManyRequests {
			return nil, apiErr // client errors are not retried
		}
	}
	return nil, lastErr
}

func errorMessage(raw []byte) string {
	var e struct {
		Error struct {
			Message string `json:"message"`
		} `json:"error"`
	}
	if json.Unmarshal(raw, &e) == nil && e.Error.Message != "" {
		return e.Error.Message
	}
	return strings.TrimSpace(string(raw))
}

type chatBody struct {
	Model          string            `json:"model"`
	Messages       []Message         `json:"messages"`
	Temperature    float64           `json:"temperature"`
	MaxTokens      int               `json:"max_tokens,omitempty"`
	Stream         bool              `json:"stream"`
	ResponseFormat map[string]string `json:"response_format,omitempty"`
}

func newChatBody(model string, msgs []Message, opt Options, stream bool) chatBody {
	b := chatBody{Model: model, Messages: msgs, Temperature: opt.Temperature, MaxTokens: opt.MaxTokens, Stream: stream}
	if b.MaxTokens == 0 {
		b.MaxTokens = 2048
	}
	if opt.JSON {
		b.ResponseFormat = map[string]string{"type": "json_object"}
	}
	return b
}

// Chat runs a non-streaming completion and returns the visible answer (reasoning stripped).
func (c *Client) Chat(ctx context.Context, cfg api.LLMConfig, model string, msgs []Message, opt Options) (string, error) {
	resp, err := c.do(ctx, cfg, model, "/chat/completions", newChatBody(model, msgs, opt, false), false)
	if err != nil {
		return "", err
	}
	defer resp.Body.Close()
	var out struct {
		Choices []struct {
			FinishReason string `json:"finish_reason"`
			Message      struct {
				Content          string `json:"content"`
				ReasoningContent string `json:"reasoning_content"`
			} `json:"message"`
		} `json:"choices"`
	}
	if err := json.NewDecoder(io.LimitReader(resp.Body, 8<<20)).Decode(&out); err != nil {
		return "", fmt.Errorf("อ่านคำตอบจาก LLM ไม่ได้: %w", err)
	}
	if len(out.Choices) == 0 {
		return "", errors.New("LLM ไม่ส่งคำตอบกลับมา")
	}
	content := StripThinking(out.Choices[0].Message.Content)
	if content == "" && out.Choices[0].FinishReason == "length" && strings.TrimSpace(out.Choices[0].Message.ReasoningContent) != "" {
		return "", errors.New("LLM ใช้ token หมดระหว่างการคิด (reasoning_content ถูกตัดก่อนตอบ) กรุณาเพิ่ม max_tokens หรือใช้โหมดเร็ว")
	}
	return content, nil
}

// Stream runs a streaming completion, calling onToken for every visible text piece, and returns the full text.
func (c *Client) Stream(ctx context.Context, cfg api.LLMConfig, model string, msgs []Message, opt Options, onToken func(string)) (string, error) {
	resp, err := c.do(ctx, cfg, model, "/chat/completions", newChatBody(model, msgs, opt, true), true)
	if err != nil {
		return "", err
	}
	defer resp.Body.Close()

	var full strings.Builder
	filter := &thinkFilter{}
	emit := func(s string) {
		if s == "" {
			return
		}
		full.WriteString(s)
		if onToken != nil {
			onToken(s)
		}
	}
	sc := bufio.NewScanner(resp.Body)
	sc.Buffer(make([]byte, 0, 64*1024), 1<<20)
	for sc.Scan() {
		line := strings.TrimSpace(sc.Text())
		if !strings.HasPrefix(line, "data:") {
			continue
		}
		data := strings.TrimSpace(strings.TrimPrefix(line, "data:"))
		if data == "[DONE]" {
			break
		}
		var ev struct {
			Choices []struct {
				FinishReason string `json:"finish_reason"`
				Delta        struct {
					Content          string `json:"content"`
					ReasoningContent string `json:"reasoning_content"`
				} `json:"delta"`
			} `json:"choices"`
		}
		if json.Unmarshal([]byte(data), &ev) != nil || len(ev.Choices) == 0 {
			continue
		}
		// Never leak internal reasoning_content into visible answer stream.
		emit(filter.Feed(ev.Choices[0].Delta.Content))
	}
	if err := sc.Err(); err != nil && ctx.Err() == nil {
		return strings.TrimSpace(full.String()), err
	}
	emit(filter.Flush())
	return strings.TrimSpace(full.String()), ctx.Err()
}

// Embed returns the embedding vector of one text.
func (c *Client) Embed(ctx context.Context, cfg api.LLMConfig, input string) ([]float32, error) {
	model := strings.TrimSpace(cfg.EmbedModel)
	if model == "" {
		return nil, errors.New("ยังไม่ได้ตั้งค่าโมเดล embedding")
	}
	resp, err := c.do(ctx, cfg, model, "/embeddings", map[string]any{"model": model, "input": input}, false)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()
	var out struct {
		Data []struct {
			Embedding []float32 `json:"embedding"`
		} `json:"data"`
	}
	if err := json.NewDecoder(io.LimitReader(resp.Body, 16<<20)).Decode(&out); err != nil {
		return nil, fmt.Errorf("อ่าน embedding ไม่ได้: %w", err)
	}
	if len(out.Data) == 0 || len(out.Data[0].Embedding) == 0 {
		return nil, errors.New("ไม่พบข้อมูล Vector จากโมเดล embedding")
	}
	return out.Data[0].Embedding, nil
}

// thinkFilter hides <think>...</think> blocks from a token stream, even when a tag is split across chunks.
type thinkFilter struct {
	buf     string
	inThink bool
}

const (
	openTag  = "<think>"
	closeTag = "</think>"
)

// Feed consumes a chunk and returns the text that is safe to show.
func (f *thinkFilter) Feed(chunk string) string {
	f.buf += chunk
	var out strings.Builder
	for {
		if !f.inThink {
			if i := strings.Index(f.buf, openTag); i >= 0 {
				out.WriteString(f.buf[:i])
				f.buf = f.buf[i+len(openTag):]
				f.inThink = true
				continue
			}
			keep := partialSuffix(f.buf, openTag)
			out.WriteString(f.buf[:len(f.buf)-keep])
			f.buf = f.buf[len(f.buf)-keep:]
			return out.String()
		}
		if i := strings.Index(f.buf, closeTag); i >= 0 {
			f.buf = strings.TrimLeft(f.buf[i+len(closeTag):], "\r\n")
			f.inThink = false
			continue
		}
		keep := partialSuffix(f.buf, closeTag)
		f.buf = f.buf[len(f.buf)-keep:]
		return out.String()
	}
}

// Flush returns what is left when the stream ends.
func (f *thinkFilter) Flush() string {
	if f.inThink {
		f.buf = ""
		return ""
	}
	s := f.buf
	f.buf = ""
	return s
}

// partialSuffix returns the length of the longest suffix of s that is a proper prefix of tag.
func partialSuffix(s, tag string) int {
	max := len(tag) - 1
	if len(s) < max {
		max = len(s)
	}
	for n := max; n > 0; n-- {
		if strings.HasSuffix(s, tag[:n]) {
			return n
		}
	}
	return 0
}
