package server

import (
	"bytes"
	"encoding/json"
	"net/http"
	"net/http/httptest"
	"strings"
	"testing"
	"time"

	"smartdata/ai-service/internal/api"
	"smartdata/ai-service/internal/llm"
	"smartdata/ai-service/internal/pipeline"
)

func testServer() *Server {
	mock := &llm.MockClient{}
	p := pipeline.New(mock, nil, nil, nil, nil, pipeline.Config{})
	return &Server{
		Version:       "1.0.0-test",
		InternalToken: "secret-token",
		StartedAt:     time.Now(),
		Pipeline:      p,
		LLMClient:     mock,
		MockMode:      true,
	}
}

func TestHealthAndVersionPublic(t *testing.T) {
	h := testServer().Handler()

	rec := httptest.NewRecorder()
	h.ServeHTTP(rec, httptest.NewRequest(http.MethodGet, "/health", nil))
	if rec.Code != 200 || !strings.Contains(rec.Body.String(), `"ok":true`) {
		t.Fatalf("health: %d %s", rec.Code, rec.Body.String())
	}

	rec2 := httptest.NewRecorder()
	h.ServeHTTP(rec2, httptest.NewRequest(http.MethodGet, "/version", nil))
	if rec2.Code != 200 || !strings.Contains(rec2.Body.String(), "1.0.0-test") {
		t.Fatalf("version: %d %s", rec2.Code, rec2.Body.String())
	}
}

func TestAuthRejectsMissingOrWrongToken(t *testing.T) {
	h := testServer().Handler()
	req := httptest.NewRequest(http.MethodPost, "/v1/embed", strings.NewReader(`{"input":"hi"}`))
	rec := httptest.NewRecorder()
	h.ServeHTTP(rec, req)
	if rec.Code != http.StatusUnauthorized {
		t.Fatalf("expected 401, got %d", rec.Code)
	}

	// Fail-closed when InternalToken is empty
	s := testServer()
	s.InternalToken = ""
	rec2 := httptest.NewRecorder()
	s.Handler().ServeHTTP(rec2, httptest.NewRequest(http.MethodPost, "/v1/embed", strings.NewReader(`{"input":"hi"}`)))
	if rec2.Code != http.StatusUnauthorized {
		t.Fatalf("expected 401 on empty InternalToken, got %d", rec2.Code)
	}
}

func TestChatSSEAndEmbed(t *testing.T) {
	h := testServer().Handler()

	chatBody, _ := json.Marshal(api.ChatRequest{
		ModuleCode: "complain",
		Question:   "สวัสดีครับ",
		Mode:       "smart",
		Stream:     true,
		Agent:      api.AgentInfo{Code: "complain", Name: "ร้องเรียน"},
		LLM:        api.LLMConfig{FastModel: "hospital-fast", EmbedModel: "hospital-embed"},
	})
	req := httptest.NewRequest(http.MethodPost, "/v1/chat", bytes.NewReader(chatBody))
	req.Header.Set("Authorization", "Bearer secret-token")
	req.Header.Set("Accept", "text/event-stream")
	rec := httptest.NewRecorder()
	h.ServeHTTP(rec, req)

	if rec.Code != 200 || !strings.Contains(rec.Header().Get("Content-Type"), "text/event-stream") {
		t.Fatalf("sse headers: %d %s", rec.Code, rec.Header().Get("Content-Type"))
	}
	body := rec.Body.String()
	if !strings.Contains(body, "event: token") || !strings.Contains(body, "event: result") {
		t.Fatalf("expected token + result events, got:\n%s", body)
	}

	// Test /v1/embed
	embReq := httptest.NewRequest(http.MethodPost, "/v1/embed", strings.NewReader(`{"input":"ทดสอบ","llm":{"embed_model":"hospital-embed"}}`))
	embReq.Header.Set("Authorization", "Bearer secret-token")
	embRec := httptest.NewRecorder()
	h.ServeHTTP(embRec, embReq)
	if embRec.Code != 200 || !strings.Contains(embRec.Body.String(), `"dimensions":16`) {
		t.Fatalf("embed: %d %s", embRec.Code, embRec.Body.String())
	}
}
