package llm

import (
	"context"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"regexp"
	"strings"
)

// ModelInfo describes one model exposed by an OpenAI-compatible /models endpoint.
type ModelInfo struct {
	ID      string `json:"id"`
	Name    string `json:"name"`
	OwnedBy string `json:"owned_by"`
	IsEmbed bool   `json:"is_embed"`
}

// ModelListResult matches the format expected by the SmartData Admin Settings UI.
type ModelListResult struct {
	Success     bool        `json:"success"`
	Protocol    string      `json:"protocol"`
	ChatModels  []ModelInfo `json:"chat_models"`
	EmbedModels []ModelInfo `json:"embed_models"`
	AllModels   []ModelInfo `json:"all_models"`
	Total       int         `json:"total"`
}

var embedNameRe = regexp.MustCompile(`(?i)(embed|bge|nomic|e5|gte)`)

// ListModels queries GET {BaseURL}/models on LiteLLM / vLLM.
func (c *Client) ListModels(ctx context.Context, cfgBaseURL, apiKey string) (*ModelListResult, error) {
	base := strings.TrimRight(strings.TrimSpace(cfgBaseURL), "/")
	if base == "" {
		return nil, fmt.Errorf("ยังไม่ได้ตั้งค่า Endpoint URL")
	}
	req, err := http.NewRequestWithContext(ctx, http.MethodGet, base+"/models", nil)
	if err != nil {
		return nil, err
	}
	if k := strings.TrimSpace(apiKey); k != "" {
		req.Header.Set("Authorization", "Bearer "+k)
	}
	resp, err := c.HTTP.Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()
	if resp.StatusCode < 200 || resp.StatusCode >= 300 {
		raw, _ := io.ReadAll(io.LimitReader(resp.Body, 2048))
		return nil, &APIError{Status: resp.StatusCode, Message: errorMessage(raw)}
	}
	var payload struct {
		Data []struct {
			ID      string `json:"id"`
			OwnedBy string `json:"owned_by"`
		} `json:"data"`
	}
	if err := json.NewDecoder(io.LimitReader(resp.Body, 4<<20)).Decode(&payload); err != nil {
		return nil, err
	}
	res := &ModelListResult{
		Success:     true,
		Protocol:    "openai",
		ChatModels:  []ModelInfo{},
		EmbedModels: []ModelInfo{},
		AllModels:   []ModelInfo{},
	}
	for _, it := range payload.Data {
		id := strings.TrimPrefix(strings.TrimSpace(it.ID), "models/")
		if id == "" {
			continue
		}
		owned := it.OwnedBy
		if owned == "" {
			owned = "GX10 / LiteLLM"
		}
		info := ModelInfo{
			ID:      id,
			Name:    id,
			OwnedBy: owned,
			IsEmbed: embedNameRe.MatchString(id),
		}
		res.AllModels = append(res.AllModels, info)
		if info.IsEmbed {
			res.EmbedModels = append(res.EmbedModels, info)
		} else {
			res.ChatModels = append(res.ChatModels, info)
		}
	}
	res.Total = len(res.AllModels)
	return res, nil
}
