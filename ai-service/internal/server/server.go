// Package server exposes the HTTP/SSE API of smartdata-ai (bound to 127.0.0.1 by default).
package server

import (
	"crypto/subtle"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"runtime"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
	"smartdata/ai-service/internal/dbexec"
	"smartdata/ai-service/internal/llm"
	"smartdata/ai-service/internal/pipeline"
)

// Server wires HTTP routes to the Go AI pipeline.
type Server struct {
	Version       string
	InternalToken string
	StartedAt     time.Time
	Pipeline      *pipeline.Pipeline
	LLMClient     pipeline.LLMClient
	ModelLister   *llm.Client
	Pools         *dbexec.Pools
	MockMode      bool
}

// Handler returns the root http.Handler.
func (s *Server) Handler() http.Handler {
	mux := http.NewServeMux()
	mux.HandleFunc("GET /health", s.handleHealth)
	mux.HandleFunc("GET /version", s.handleVersion)

	mux.HandleFunc("POST /v1/chat", s.requireAuth(s.handleChat))
	mux.HandleFunc("POST /v1/complete", s.requireAuth(s.handleComplete))
	mux.HandleFunc("POST /v1/embed", s.requireAuth(s.handleEmbed))
	mux.HandleFunc("POST /v1/models", s.requireAuth(s.handleModels))
	mux.HandleFunc("POST /v1/test-connection", s.requireAuth(s.handleTestConnection))
	mux.HandleFunc("POST /v1/web-search", s.requireAuth(s.handleWebSearch))
	return mux
}

func (s *Server) requireAuth(next http.HandlerFunc) http.HandlerFunc {
	return func(w http.ResponseWriter, r *http.Request) {
		tok := strings.TrimSpace(s.InternalToken)
		if tok == "" {
			writeJSON(w, http.StatusUnauthorized, map[string]any{"success": false, "message": "Internal token not configured"})
			return
		}
		got := strings.TrimSpace(strings.TrimPrefix(r.Header.Get("Authorization"), "Bearer "))
		if subtle.ConstantTimeCompare([]byte(got), []byte(tok)) != 1 {
			writeJSON(w, http.StatusUnauthorized, map[string]any{"success": false, "message": "Unauthorized"})
			return
		}
		next(w, r)
	}
}

func (s *Server) handleVersion(w http.ResponseWriter, r *http.Request) {
	writeJSON(w, http.StatusOK, map[string]any{
		"service":    "smartdata-ai",
		"version":    s.Version,
		"go_version": runtime.Version(),
		"os":         runtime.GOOS,
		"arch":       runtime.GOARCH,
		"mock_mode":  s.MockMode,
	})
}

func (s *Server) handleHealth(w http.ResponseWriter, r *http.Request) {
	dbStatus := map[string]string{}
	if s.Pools != nil {
		for name, err := range s.Pools.Ping(r.Context()) {
			if err != nil {
				dbStatus[name] = "error"
			} else {
				dbStatus[name] = "ok"
			}
		}
	}
	writeJSON(w, http.StatusOK, map[string]any{
		"ok":         true,
		"service":    "smartdata-ai",
		"version":    s.Version,
		"mock_mode":  s.MockMode,
		"uptime_sec": int64(time.Since(s.StartedAt).Seconds()),
		"databases":  dbStatus,
	})
}

func (s *Server) handleChat(w http.ResponseWriter, r *http.Request) {
	var req api.ChatRequest
	if err := json.NewDecoder(io.LimitReader(r.Body, 4<<20)).Decode(&req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "content": "คำขอ JSON ไม่ถูกต้อง: " + err.Error()})
		return
	}

	wantsSSE := req.Stream || strings.Contains(r.Header.Get("Accept"), "text/event-stream")
	if !wantsSSE {
		res := s.Pipeline.Handle(r.Context(), req, nil)
		writeJSON(w, http.StatusOK, res)
		return
	}

	req.Stream = true
	flusher, ok := w.(http.Flusher)
	if !ok {
		res := s.Pipeline.Handle(r.Context(), req, nil)
		writeJSON(w, http.StatusOK, res)
		return
	}

	w.Header().Set("Content-Type", "text/event-stream; charset=utf-8")
	w.Header().Set("Cache-Control", "no-cache, no-transform")
	w.Header().Set("Connection", "keep-alive")
	w.Header().Set("X-Accel-Buffering", "no")

	sendEvent := func(ev api.Event) {
		b, err := json.Marshal(ev)
		if err != nil {
			return
		}
		_, _ = fmt.Fprintf(w, "event: %s\ndata: %s\n\n", ev.Type, b)
		flusher.Flush()
	}

	res := s.Pipeline.Handle(r.Context(), req, sendEvent)
	sendEvent(api.Event{Type: "result", Data: res})
}

func (s *Server) handleEmbed(w http.ResponseWriter, r *http.Request) {
	var req struct {
		Input  string        `json:"input"`
		Inputs []string      `json:"inputs"`
		LLM    api.LLMConfig `json:"llm"`
	}
	if err := json.NewDecoder(io.LimitReader(r.Body, 8<<20)).Decode(&req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "message": "คำขอ JSON ไม่ถูกต้อง"})
		return
	}
	if len(req.Inputs) > 0 {
		out := make([][]float32, 0, len(req.Inputs))
		dim := 0
		for _, text := range req.Inputs {
			vec, err := s.LLMClient.Embed(r.Context(), req.LLM, text)
			if err != nil {
				writeJSON(w, http.StatusBadGateway, map[string]any{"success": false, "message": err.Error()})
				return
			}
			if dim == 0 {
				dim = len(vec)
			}
			out = append(out, vec)
		}
		writeJSON(w, http.StatusOK, map[string]any{
			"success":    true,
			"model":      req.LLM.EmbedModel,
			"embeddings": out,
			"dimensions": dim,
		})
		return
	}

	vec, err := s.LLMClient.Embed(r.Context(), req.LLM, req.Input)
	if err != nil {
		writeJSON(w, http.StatusBadGateway, map[string]any{"success": false, "message": err.Error()})
		return
	}
	writeJSON(w, http.StatusOK, map[string]any{
		"success":    true,
		"model":      req.LLM.EmbedModel,
		"embedding":  vec,
		"dimensions": len(vec),
	})
}

func (s *Server) handleModels(w http.ResponseWriter, r *http.Request) {
	var req struct {
		LLM api.LLMConfig `json:"llm"`
	}
	if err := json.NewDecoder(io.LimitReader(r.Body, 1<<20)).Decode(&req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "message": "คำขอ JSON ไม่ถูกต้อง"})
		return
	}
	if s.MockMode || s.ModelLister == nil {
		all := []llm.ModelInfo{
			{ID: "hospital-fast", Name: "hospital-fast (Mock)", OwnedBy: "Mock GX10", IsEmbed: false},
			{ID: "hospital-deep", Name: "hospital-deep (Mock)", OwnedBy: "Mock GX10", IsEmbed: false},
			{ID: "hospital-embed", Name: "hospital-embed (Mock)", OwnedBy: "Mock GX10", IsEmbed: true},
		}
		writeJSON(w, http.StatusOK, &llm.ModelListResult{
			Success:     true,
			Protocol:    "openai",
			ChatModels:  all[:2],
			EmbedModels: all[2:],
			AllModels:   all,
			Total:       len(all),
		})
		return
	}
	res, err := s.ModelLister.ListModels(r.Context(), req.LLM.BaseURL, req.LLM.APIKey)
	if err != nil {
		writeJSON(w, http.StatusBadGateway, map[string]any{"success": false, "message": err.Error()})
		return
	}
	writeJSON(w, http.StatusOK, res)
}

func (s *Server) handleTestConnection(w http.ResponseWriter, r *http.Request) {
	var req struct {
		LLM       api.LLMConfig `json:"llm"`
		TestDeep  bool          `json:"test_deep"`
		TestEmbed bool          `json:"test_embed"`
	}
	if err := json.NewDecoder(io.LimitReader(r.Body, 1<<20)).Decode(&req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "message": "คำขอ JSON ไม่ถูกต้อง"})
		return
	}

	probeMsg := []llm.Message{{Role: "user", Content: `ตอบคำว่า "การเชื่อมต่อระบบ AI สำเร็จ" เพียงข้อความเดียวสั้นๆ`}}
	fastModel := strings.TrimSpace(req.LLM.FastModel)
	if fastModel == "" {
		fastModel = "hospital-fast"
	}

	start := time.Now()
	reply, err := s.LLMClient.Chat(r.Context(), req.LLM, fastModel, probeMsg, llm.Options{Temperature: 0.1, MaxTokens: 64})
	fastMS := time.Since(start).Milliseconds()
	if err != nil {
		writeJSON(w, http.StatusOK, map[string]any{
			"success":    false,
			"message":    fmt.Sprintf("เชื่อมต่อ Fast Model (%s) ล้มเหลว: %v", fastModel, err),
			"latency_ms": fastMS,
		})
		return
	}

	details := map[string]any{
		"fast": map[string]any{"ok": true, "model": fastModel, "latency_ms": fastMS, "reply": reply},
	}

	if req.TestDeep && strings.TrimSpace(req.LLM.DeepModel) != "" {
		tDeep := time.Now()
		deepReply, dErr := s.LLMClient.Chat(r.Context(), req.LLM, req.LLM.DeepModel, probeMsg, llm.Options{Temperature: 0.1, MaxTokens: 64})
		details["deep"] = map[string]any{
			"ok":         dErr == nil,
			"model":      req.LLM.DeepModel,
			"latency_ms": time.Since(tDeep).Milliseconds(),
			"reply":      deepReply,
			"error":      errStr(dErr),
		}
	}

	if req.TestEmbed && strings.TrimSpace(req.LLM.EmbedModel) != "" {
		tEmb := time.Now()
		vec, eErr := s.LLMClient.Embed(r.Context(), req.LLM, "ทดสอบระบบ SmartData")
		details["embed"] = map[string]any{
			"ok":         eErr == nil,
			"model":      req.LLM.EmbedModel,
			"latency_ms": time.Since(tEmb).Milliseconds(),
			"dimensions": len(vec),
			"error":      errStr(eErr),
		}
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success":    true,
		"message":    fmt.Sprintf("เชื่อมต่อ Go AI Service → LLM สำเร็จ! (Fast: %s • %d ms)", fastModel, fastMS),
		"model":      fastModel,
		"latency_ms": fastMS,
		"response":   reply,
		"details":    details,
	})
}

func (s *Server) handleComplete(w http.ResponseWriter, r *http.Request) {
	var req struct {
		LLM         api.LLMConfig `json:"llm"`
		Model       string        `json:"model"`
		Messages    []llm.Message `json:"messages"`
		Temperature float64       `json:"temperature"`
		MaxTokens   int           `json:"max_tokens"`
	}
	if err := json.NewDecoder(io.LimitReader(r.Body, 2<<20)).Decode(&req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "message": "คำขอ JSON ไม่ถูกต้อง"})
		return
	}
	if len(req.Messages) == 0 {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "message": "ต้องระบุ messages อย่างน้อย 1 รายการ"})
		return
	}
	model := strings.TrimSpace(req.Model)
	if model == "" {
		model = strings.TrimSpace(req.LLM.FastModel)
	}
	if model == "" {
		model = "hospital-fast"
	}
	content, err := s.LLMClient.Chat(r.Context(), req.LLM, model, req.Messages, llm.Options{
		Temperature: req.Temperature,
		MaxTokens:   req.MaxTokens,
	})
	if err != nil {
		writeJSON(w, http.StatusBadGateway, map[string]any{"success": false, "message": err.Error()})
		return
	}
	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"model":   model,
		"content": content,
	})
}

func (s *Server) handleWebSearch(w http.ResponseWriter, r *http.Request) {
	var req struct {
		Query      string               `json:"query"`
		WebSearch  api.WebSearchOptions `json:"web_search"`
		MaxResults int                  `json:"max_results"`
	}
	if err := json.NewDecoder(io.LimitReader(r.Body, 1<<20)).Decode(&req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "message": "คำขอ JSON ไม่ถูกต้อง"})
		return
	}
	if safe, reason := pipeline.IsWebSearchQuerySafe(req.Query, false); !safe {
		writeJSON(w, http.StatusOK, map[string]any{"success": false, "message": "🔒 " + reason})
		return
	}
	if req.MaxResults <= 0 || req.MaxResults > 10 {
		req.MaxResults = 5
	}
	start := time.Now()
	results, err := pipeline.RunWebSearch(r.Context(), req.WebSearch, req.Query, req.MaxResults)
	latencyMS := time.Since(start).Milliseconds()
	if err != nil {
		writeJSON(w, http.StatusOK, map[string]any{
			"success":    false,
			"message":    "ค้นหาเว็บไม่สำเร็จ: " + err.Error(),
			"latency_ms": latencyMS,
		})
		return
	}
	writeJSON(w, http.StatusOK, map[string]any{
		"success":    true,
		"message":    fmt.Sprintf("เชื่อมต่อ Web Search (%s) สำเร็จ พบ %d รายการ", strings.ToLower(strings.TrimSpace(req.WebSearch.Provider)), len(results)),
		"latency_ms": latencyMS,
		"results":    results,
	})
}

func errStr(err error) string {
	if err == nil {
		return ""
	}
	return err.Error()
}

func writeJSON(w http.ResponseWriter, status int, v any) {
	w.Header().Set("Content-Type", "application/json; charset=utf-8")
	w.WriteHeader(status)
	_ = json.NewEncoder(w).Encode(v)
}
