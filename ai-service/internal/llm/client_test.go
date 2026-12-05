package llm

import (
	"context"
	"encoding/json"
	"fmt"
	"net/http"
	"net/http/httptest"
	"strings"
	"sync/atomic"
	"testing"
	"time"

	"smartdata/ai-service/internal/api"
)

func cfgFor(url string) api.LLMConfig {
	return api.LLMConfig{BaseURL: url, APIKey: "sk-test", FastModel: "hospital-fast", EmbedModel: "hospital-embed"}
}

func TestChatSendsAliasAndAuth(t *testing.T) {
	var gotAuth, gotModel string
	var gotJSON bool
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		gotAuth = r.Header.Get("Authorization")
		var body map[string]any
		_ = json.NewDecoder(r.Body).Decode(&body)
		gotModel, _ = body["model"].(string)
		_, gotJSON = body["response_format"]
		fmt.Fprint(w, `{"choices":[{"message":{"content":"<think>ซ่อน</think>สวัสดี"}}]}`)
	}))
	defer srv.Close()

	c := New(5 * time.Second)
	out, err := c.Chat(context.Background(), cfgFor(srv.URL+"/v1"), "hospital-fast", []Message{{Role: "user", Content: "hi"}}, Options{Temperature: 0.1, JSON: true})
	if err != nil {
		t.Fatal(err)
	}
	if out != "สวัสดี" {
		t.Fatalf("reasoning must be stripped, got %q", out)
	}
	if gotAuth != "Bearer sk-test" || gotModel != "hospital-fast" || !gotJSON {
		t.Fatalf("auth=%q model=%q json=%v", gotAuth, gotModel, gotJSON)
	}
}

func TestChatRetriesServerErrorsButNotClientErrors(t *testing.T) {
	var calls int32
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		if atomic.AddInt32(&calls, 1) == 1 {
			http.Error(w, `{"error":{"message":"busy"}}`, http.StatusServiceUnavailable)
			return
		}
		fmt.Fprint(w, `{"choices":[{"message":{"content":"ok"}}]}`)
	}))
	defer srv.Close()
	c := New(5 * time.Second)
	c.Backoff = time.Millisecond
	if out, err := c.Chat(context.Background(), cfgFor(srv.URL), "m", nil, Options{}); err != nil || out != "ok" {
		t.Fatalf("out=%q err=%v", out, err)
	}
	if calls != 2 {
		t.Fatalf("calls=%d want 2", calls)
	}

	var bad int32
	srv2 := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		atomic.AddInt32(&bad, 1)
		http.Error(w, `{"error":{"message":"model not found"}}`, http.StatusNotFound)
	}))
	defer srv2.Close()
	_, err := c.Chat(context.Background(), cfgFor(srv2.URL), "m", nil, Options{})
	apiErr, ok := err.(*APIError)
	if !ok || apiErr.Status != 404 || !strings.Contains(apiErr.Message, "model not found") {
		t.Fatalf("err=%v", err)
	}
	if bad != 1 {
		t.Fatalf("client errors must not be retried, calls=%d", bad)
	}
}

func TestChatWithoutBaseURL(t *testing.T) {
	if _, err := New(time.Second).Chat(context.Background(), api.LLMConfig{}, "m", nil, Options{}); err == nil {
		t.Fatal("expected error")
	}
}

func TestStreamHidesThinkingSplitAcrossChunks(t *testing.T) {
	chunks := []string{"สวัส", "ดี <thi", "nk>ลับ", "มาก</th", "ink>ครับ", " ผม"}
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "text/event-stream")
		for _, ch := range chunks {
			b, _ := json.Marshal(map[string]any{"choices": []map[string]any{{"delta": map[string]string{"content": ch}}}})
			fmt.Fprintf(w, "data: %s\n\n", b)
			w.(http.Flusher).Flush()
		}
		fmt.Fprint(w, "data: [DONE]\n\n")
	}))
	defer srv.Close()

	var tokens []string
	full, err := New(5*time.Second).Stream(context.Background(), cfgFor(srv.URL), "m", nil, Options{}, func(s string) { tokens = append(tokens, s) })
	if err != nil {
		t.Fatal(err)
	}
	if full != "สวัสดี ครับ ผม" {
		t.Fatalf("full=%q", full)
	}
	if strings.Contains(strings.Join(tokens, ""), "ลับ") || strings.Contains(strings.Join(tokens, ""), "<") {
		t.Fatalf("reasoning leaked into tokens: %q", tokens)
	}
}

func TestEmbed(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		if !strings.HasSuffix(r.URL.Path, "/embeddings") {
			t.Errorf("path=%s", r.URL.Path)
		}
		var body map[string]any
		_ = json.NewDecoder(r.Body).Decode(&body)
		if body["model"] != "hospital-embed" {
			t.Errorf("model=%v", body["model"])
		}
		fmt.Fprint(w, `{"data":[{"embedding":[0.5,0.25,-1]}]}`)
	}))
	defer srv.Close()
	v, err := New(5*time.Second).Embed(context.Background(), cfgFor(srv.URL), "คำถาม")
	if err != nil || len(v) != 3 || v[0] != 0.5 {
		t.Fatalf("v=%v err=%v", v, err)
	}
	if _, err := New(time.Second).Embed(context.Background(), api.LLMConfig{BaseURL: srv.URL}, "x"); err == nil {
		t.Fatal("missing embed model must fail")
	}
}

func TestStripThinking(t *testing.T) {
	for in, want := range map[string]string{
		"<think>a</think>\nตอบ":  "ตอบ",
		"ตอบ <think>ไม่ปิด":      "ตอบ",
		"ไม่มี think":            "ไม่มี think",
		"<THINK>x</THINK> เสร็จ": "เสร็จ",
	} {
		if got := StripThinking(in); got != want {
			t.Errorf("StripThinking(%q)=%q want %q", in, got, want)
		}
	}
}
