// Package api defines the wire types shared between Laravel (gateway) and the Go AI service.
package api

import (
	"bytes"
	"encoding/json"
)

// LLMConfig points the service at an OpenAI-compatible endpoint (LiteLLM -> GX10, Gemini OpenAI-compat, ...).
// Model fields are aliases (hospital-fast / hospital-deep / hospital-embed): the real model lives behind LiteLLM.
type LLMConfig struct {
	Provider   string `json:"provider,omitempty"`
	BaseURL    string `json:"base_url"`
	APIKey     string `json:"api_key"`
	FastModel  string `json:"fast_model"`
	DeepModel  string `json:"deep_model"`
	EmbedModel string `json:"embed_model"`
}

// AgentInfo is the module "brain pack" exported by Laravel for the module the user is in.
type AgentInfo struct {
	Code              string              `json:"code"`
	Name              string              `json:"name"`
	ShortName         string              `json:"short_name"`
	Subtitle          string              `json:"subtitle"`
	TargetDB          string              `json:"target_db"`
	SQLCapable        bool                `json:"sql_capable"`
	AllowedTables     []string            `json:"allowed_tables"`
	AllowedTablesByDB map[string][]string `json:"allowed_tables_by_db,omitempty"`
	SQLKeywords       []string            `json:"sql_keywords"`
	DomainKeywords    map[string]int      `json:"domain_keywords"`
	SystemPrompt      string              `json:"system_prompt"`
}

// DirectoryEntry describes another module (used for cross-module redirect and the general prompt).
type DirectoryEntry struct {
	Code           string         `json:"code"`
	Name           string         `json:"name"`
	ShortName      string         `json:"short_name"`
	Subtitle       string         `json:"subtitle"`
	DomainKeywords map[string]int `json:"domain_keywords"`
}

// HistoryMsg is one earlier chat message of the session.
type HistoryMsg struct {
	Role        string `json:"role"`
	Content     string `json:"content"`
	SQL         string `json:"sql"`
	TargetDB    string `json:"target_db"`
	MessageType string `json:"message_type"`
}

// RAGOptions are the knowledge-base search knobs.
type RAGOptions struct {
	TopK     int     `json:"top_k"`
	MinScore float64 `json:"min_score"`
	// Advisory reads the documents broadly and lets Donkey add its own, clearly labelled, observations.
	Advisory bool `json:"advisory,omitempty"`
}

// ImageAttachment carries one resized image sent from the browser (On-Premise AI only).
type ImageAttachment struct {
	MimeType   string `json:"mime_type"`
	DataBase64 string `json:"data_base64"`
	Filename   string `json:"filename,omitempty"`
}

// WebSearchOptions enables strictly opt-in, privacy-gated web search inside the agent loop.
type WebSearchOptions struct {
	Enabled      bool     `json:"enabled,omitempty"`
	Provider     string   `json:"provider,omitempty"` // searxng | tavily | brave
	BaseURL      string   `json:"base_url,omitempty"`
	APIKey       string   `json:"api_key,omitempty"`
	AllowDomains []string `json:"allow_domains,omitempty"`
}

// WebSource is a cited public web link returned by safe web search.
type WebSource struct {
	Title   string `json:"title"`
	URL     string `json:"url"`
	Snippet string `json:"snippet,omitempty"`
}

// ChatRequest is what Laravel posts to /v1/chat.
type ChatRequest struct {
	ModuleCode         string           `json:"module_code"`
	Question           string           `json:"question"`
	Mode               string           `json:"mode"`
	Agent              AgentInfo        `json:"agent"`
	Directory          []DirectoryEntry `json:"directory"`
	AllowedModuleCodes []string         `json:"allowed_module_codes"`
	History            []HistoryMsg     `json:"history"`
	DocID              *int64           `json:"doc_id"`
	LLM                LLMConfig        `json:"llm"`
	RAG                RAGOptions       `json:"rag"`
	Images             []ImageAttachment `json:"images,omitempty"`
	WebSearch          WebSearchOptions  `json:"web_search,omitempty"`
	SensitivePattern   string           `json:"sensitive_pattern"`
	// SQLDenied is a non-empty Thai message when the user's RBAC forbids SQL on the module's database.
	SQLDenied string `json:"sql_denied"`
	// PredefinedSQL is set for deterministic One-Click action buttons to skip Step 1 & Step 2 LLM SQL generation.
	PredefinedSQL string `json:"predefined_sql,omitempty"`
	// EnableAnalysis asks Step 3 to add an LLM narrative analysis on top of the deterministic summary.
	EnableAnalysis bool `json:"enable_analysis,omitempty"`
	// DeepFallback falls back from deep_model to fast_model when deep slots are busy or deep model errors.
	DeepFallback bool `json:"deep_fallback,omitempty"`
	// ForceTier optionally pins Step 3 to "fast" or "deep" (empty = auto route).
	ForceTier string `json:"force_tier,omitempty"`
	// Channel identifies where the message originated ("web" or "line") for channel-specific PDPA masking.
	Channel string `json:"channel,omitempty"`
	Stream  bool   `json:"stream"`
	UserID  int64  `json:"user_id"`
}

// Source is a knowledge-base citation.
type Source struct {
	DocID      int64   `json:"doc_id"`
	Title      string  `json:"title"`
	ChunkIndex int     `json:"chunk_index"`
	PageNumber *int    `json:"page_number"`
	Score      float64 `json:"score"`
	Snippet    string  `json:"snippet"`
}

// ChatResult is the final answer returned to Laravel (same shape the chat UI already consumes).
type ChatResult struct {
	Success          bool             `json:"success"`
	Mode             string           `json:"mode"`
	ModuleCode       string           `json:"module_code,omitempty"`
	Content          string           `json:"content"`
	TargetDB         string           `json:"target_db,omitempty"`
	SQL              string           `json:"sql,omitempty"`
	Columns          []string         `json:"columns,omitempty"`
	Rows             []Row            `json:"rows,omitempty"`
	Count            int              `json:"count,omitempty"`
	ExecutionMS      int64            `json:"execution_ms,omitempty"`
	UserPrompt       string           `json:"user_prompt,omitempty"`
	Sources          []Source         `json:"sources,omitempty"`
	WebSources       []WebSource      `json:"web_sources,omitempty"`
	TargetModuleCode string           `json:"target_module_code,omitempty"`
	RawError         string           `json:"raw_error,omitempty"`
	FallbackHints    []string         `json:"fallback_hints,omitempty"`
	AppendHints      bool             `json:"append_hints,omitempty"`
	MaskedColumns    []string         `json:"masked_columns,omitempty"`
	Model            string           `json:"model,omitempty"`
	Tier             string           `json:"tier,omitempty"`
	MetricsSummary   string           `json:"metrics_summary,omitempty"`
	TimingsMS        map[string]int64 `json:"timings_ms,omitempty"`

	// ข้อมูลสำหรับบันทึกคำถามที่ตอบพลาด/ต้องแก้ (Laravel เก็บลงตาราง ai_failure_logs)
	// FirstSQL = SQL แรกที่โมเดลสร้าง, RepairRounds = จำนวนรอบที่ให้โมเดลแก้ SQL,
	// EmptyReview = "" | "fixed" (ผลว่างแล้วตรวจเงื่อนไขใหม่เจอข้อมูล) | "still_empty"
	FirstSQL     string `json:"first_sql,omitempty"`
	RepairRounds int    `json:"repair_rounds,omitempty"`
	EmptyReview  string `json:"empty_review,omitempty"`

	// LLMCalls = จำนวนคำขอ HTTP ไปยัง LLM ต่อโมเดล (ใช้ติดตามโควตาของผู้ให้บริการ)
	LLMCalls map[string]int `json:"llm_calls,omitempty"`
	// เมื่อผู้ให้บริการตอบ 429: เวลาที่ต้องรอ (วินาที), เต็มแบบรายวันหรือไม่, และโมเดลที่เต็ม
	QuotaHit           bool   `json:"quota_hit,omitempty"`
	QuotaRetryAfterSec int    `json:"quota_retry_after_sec,omitempty"`
	QuotaDaily         bool   `json:"quota_daily,omitempty"`
	QuotaModel         string `json:"quota_model,omitempty"`
}

// Row is a result row that keeps the column order when serialised (Go maps would sort the keys).
type Row struct {
	Keys []string
	Vals []any
}

// Get returns the value of a column.
func (r Row) Get(key string) (any, bool) {
	for i, k := range r.Keys {
		if k == key {
			return r.Vals[i], true
		}
	}
	return nil, false
}

// MarshalJSON writes {"col":value,...} in column order.
func (r Row) MarshalJSON() ([]byte, error) {
	var b bytes.Buffer
	b.WriteByte('{')
	for i, k := range r.Keys {
		if i > 0 {
			b.WriteByte(',')
		}
		kb, err := json.Marshal(k)
		if err != nil {
			return nil, err
		}
		b.Write(kb)
		b.WriteByte(':')
		vb, err := json.Marshal(r.Vals[i])
		if err != nil {
			return nil, err
		}
		b.Write(vb)
	}
	b.WriteByte('}')
	return b.Bytes(), nil
}

// Event is one server-sent event of a streamed chat.
type Event struct {
	Type string `json:"type"` // status | token | result | error
	Text string `json:"text,omitempty"`
	Data any    `json:"data,omitempty"`
}
