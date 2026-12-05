// Package ctxprov fetches the per-question schema / live-lookup context of a module from Laravel.
// The hand-curated Module Brain Pack (schema text, lookups) stays in PHP as the single source of truth.
package ctxprov

import (
	"bytes"
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"strings"
	"time"
)

// Context is the SQL-generation context for one question.
type Context struct {
	Schema string `json:"schema"`
	Live   string `json:"live"`
}

// Provider returns the context of a module for a question.
type Provider interface {
	Get(ctx context.Context, module, question string) (Context, error)
}

// HTTP calls Laravel's internal endpoint (POST {BaseURL}/ai-internal/context).
type HTTP struct {
	BaseURL string
	Token   string
	Client  *http.Client
}

// NewHTTP builds the provider.
func NewHTTP(baseURL, token string) *HTTP {
	return &HTTP{BaseURL: strings.TrimRight(baseURL, "/"), Token: token, Client: &http.Client{Timeout: 20 * time.Second}}
}

// Get implements Provider.
func (h *HTTP) Get(ctx context.Context, module, question string) (Context, error) {
	if h.BaseURL == "" {
		return Context{}, errors.New("ยังไม่ได้ตั้งค่า AI_LARAVEL_URL")
	}
	body, _ := json.Marshal(map[string]string{"module_code": module, "question": question})
	req, err := http.NewRequestWithContext(ctx, http.MethodPost, h.BaseURL+"/ai-internal/context", bytes.NewReader(body))
	if err != nil {
		return Context{}, err
	}
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Accept", "application/json")
	req.Header.Set("Authorization", "Bearer "+h.Token)
	resp, err := h.Client.Do(req)
	if err != nil {
		return Context{}, err
	}
	defer resp.Body.Close()
	if resp.StatusCode != http.StatusOK {
		b, _ := io.ReadAll(io.LimitReader(resp.Body, 512))
		return Context{}, fmt.Errorf("context endpoint %d: %s", resp.StatusCode, strings.TrimSpace(string(b)))
	}
	var c Context
	if err := json.NewDecoder(io.LimitReader(resp.Body, 4<<20)).Decode(&c); err != nil {
		return Context{}, err
	}
	return c, nil
}
