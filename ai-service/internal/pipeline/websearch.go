package pipeline

import (
	"bytes"
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"net/url"
	"regexp"
	"strings"
	"time"

	"smartdata/ai-service/internal/api"
)

var (
	webCidRe   = regexp.MustCompile(`\b\d{13}\b`)
	webPhoneRe = regexp.MustCompile(`\b0\d{1,2}-?\d{3}-?\d{4}\b`)
	webEmailRe = regexp.MustCompile(`(?i)[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}`)
	webPtIDRe  = regexp.MustCompile(`(?i)\b(hn|an|vn)\s*[:#-]?\s*\d{4,}`)
)

var tavilyEndpoint = "https://api.tavily.com/search"

// IsWebSearchQuerySafe exports the PDPA gate for HTTP handlers (e.g. admin Web Search test).
func IsWebSearchQuerySafe(query string, hasImages bool) (bool, string) {
	return isWebSearchQuerySafe(query, hasImages)
}

// RunWebSearch exports the configured safe web search runner for HTTP handlers.
func RunWebSearch(ctx context.Context, opt api.WebSearchOptions, query string, maxResults int) ([]api.WebSource, error) {
	return runWebSearch(ctx, opt, query, maxResults)
}

// isWebSearchConfigured returns true when an admin explicitly enabled web search with a supported endpoint/key.
func isWebSearchConfigured(opt api.WebSearchOptions) bool {
	if !opt.Enabled {
		return false
	}
	switch strings.ToLower(strings.TrimSpace(opt.Provider)) {
	case "tavily", "brave":
		return strings.TrimSpace(opt.APIKey) != ""
	default: // searxng
		return strings.TrimSpace(opt.BaseURL) != ""
	}
}

// isWebSearchQuerySafe enforces PDPA before ANY query leaves the hospital network.
func isWebSearchQuerySafe(query string, hasImages bool) (bool, string) {
	if hasImages {
		return false, "ไม่อนุญาตให้ค้นเว็บจากคำถามที่มีรูปภาพแนบ (PDPA)"
	}
	q := strings.TrimSpace(query)
	if q == "" {
		return false, "คำค้นว่างเปล่า"
	}
	if webPtIDRe.MatchString(q) || webCidRe.MatchString(q) || webPhoneRe.MatchString(q) || webEmailRe.MatchString(q) {
		return false, "คำค้นมีรหัสผู้ป่วยหรือข้อมูลส่วนบุคคล (HN/AN/VN/CID/เบอร์โทร/อีเมล) ห้ามส่งออกนอกเครือข่าย (PDPA)"
	}
	if IsDirectPIIRequest(q) {
		return false, "ไม่อนุญาตให้ค้นหาข้อมูลส่วนบุคคลบนเว็บ (PDPA)"
	}
	return true, ""
}

func domainAllowed(rawURL string, allow []string) bool {
	if len(allow) == 0 {
		return true
	}
	u, err := url.Parse(rawURL)
	if err != nil {
		return false
	}
	host := strings.ToLower(u.Hostname())
	for _, d := range allow {
		d = strings.ToLower(strings.TrimSpace(strings.TrimPrefix(d, "*.")))
		if d == "" {
			continue
		}
		if host == d || strings.HasSuffix(host, "."+d) {
			return true
		}
	}
	return false
}

// runWebSearch queries the configured search provider (SearXNG JSON API / Tavily / Brave) cleanly with zero scraping.
func runWebSearch(ctx context.Context, opt api.WebSearchOptions, query string, maxResults int) ([]api.WebSource, error) {
	if !isWebSearchConfigured(opt) {
		return nil, errors.New("ระบบยังไม่ได้เปิดใช้งานหรือยังไม่ได้ตั้งค่า Web Search")
	}
	if maxResults <= 0 {
		maxResults = 5
	}
	client := &http.Client{Timeout: 12 * time.Second}
	provider := strings.ToLower(strings.TrimSpace(opt.Provider))

	var out []api.WebSource
	var err error
	switch provider {
	case "tavily":
		out, err = searchTavily(ctx, client, opt, query, maxResults)
	case "brave":
		out, err = searchBrave(ctx, client, opt, query, maxResults)
	default:
		out, err = searchSearXNG(ctx, client, opt, query, maxResults)
	}
	if err != nil {
		return nil, err
	}
	if len(opt.AllowDomains) > 0 {
		filtered := make([]api.WebSource, 0, len(out))
		for _, s := range out {
			if domainAllowed(s.URL, opt.AllowDomains) {
				filtered = append(filtered, s)
			}
		}
		out = filtered
	}
	if len(out) > maxResults {
		out = out[:maxResults]
	}
	return out, nil
}

func searchSearXNG(ctx context.Context, client *http.Client, opt api.WebSearchOptions, query string, maxResults int) ([]api.WebSource, error) {
	base := strings.TrimRight(strings.TrimSpace(opt.BaseURL), "/")
	endpoint := fmt.Sprintf("%s/search?q=%s&format=json&language=th-TH", base, url.QueryEscape(query))
	req, err := http.NewRequestWithContext(ctx, http.MethodGet, endpoint, nil)
	if err != nil {
		return nil, err
	}
	req.Header.Set("Accept", "application/json")
	if k := strings.TrimSpace(opt.APIKey); k != "" {
		req.Header.Set("Authorization", "Bearer "+k)
	}
	resp, err := client.Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()
	if resp.StatusCode < 200 || resp.StatusCode >= 300 {
		return nil, fmt.Errorf("SearXNG HTTP %d", resp.StatusCode)
	}
	var payload struct {
		Results []struct {
			Title   string `json:"title"`
			URL     string `json:"url"`
			Content string `json:"content"`
		} `json:"results"`
	}
	if err := json.NewDecoder(io.LimitReader(resp.Body, 2<<20)).Decode(&payload); err != nil {
		return nil, err
	}
	var out []api.WebSource
	for _, r := range payload.Results {
		if strings.TrimSpace(r.URL) == "" {
			continue
		}
		out = append(out, api.WebSource{
			Title:   strings.TrimSpace(r.Title),
			URL:     strings.TrimSpace(r.URL),
			Snippet: truncateRunes(strings.TrimSpace(r.Content), 240),
		})
		if len(out) >= maxResults*2 {
			break
		}
	}
	return out, nil
}

func searchTavily(ctx context.Context, client *http.Client, opt api.WebSearchOptions, query string, maxResults int) ([]api.WebSource, error) {
	body := map[string]any{
		"query":        query,
		"search_depth": "basic",
		"max_results":  maxResults,
	}
	if len(opt.AllowDomains) > 0 {
		body["include_domains"] = opt.AllowDomains
	}
	raw, _ := json.Marshal(body)
	req, err := http.NewRequestWithContext(ctx, http.MethodPost, tavilyEndpoint, bytes.NewReader(raw))
	if err != nil {
		return nil, err
	}
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Accept", "application/json")
	req.Header.Set("Authorization", "Bearer "+strings.TrimSpace(opt.APIKey))
	resp, err := client.Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()
	if resp.StatusCode < 200 || resp.StatusCode >= 300 {
		return nil, fmt.Errorf("Tavily HTTP %d", resp.StatusCode)
	}
	var payload struct {
		Results []struct {
			Title   string `json:"title"`
			URL     string `json:"url"`
			Content string `json:"content"`
		} `json:"results"`
	}
	if err := json.NewDecoder(io.LimitReader(resp.Body, 2<<20)).Decode(&payload); err != nil {
		return nil, err
	}
	var out []api.WebSource
	for _, r := range payload.Results {
		if strings.TrimSpace(r.URL) == "" {
			continue
		}
		out = append(out, api.WebSource{
			Title:   strings.TrimSpace(r.Title),
			URL:     strings.TrimSpace(r.URL),
			Snippet: truncateRunes(strings.TrimSpace(r.Content), 240),
		})
	}
	return out, nil
}

func searchBrave(ctx context.Context, client *http.Client, opt api.WebSearchOptions, query string, maxResults int) ([]api.WebSource, error) {
	fetchCount := maxResults
	if len(opt.AllowDomains) > 0 && fetchCount < 15 {
		fetchCount = maxResults * 3
		if fetchCount > 20 {
			fetchCount = 20
		}
	}
	endpoint := fmt.Sprintf("https://api.search.brave.com/res/v1/web/search?q=%s&count=%d", url.QueryEscape(query), fetchCount)
	req, err := http.NewRequestWithContext(ctx, http.MethodGet, endpoint, nil)
	if err != nil {
		return nil, err
	}
	req.Header.Set("Accept", "application/json")
	req.Header.Set("X-Subscription-Token", strings.TrimSpace(opt.APIKey))
	resp, err := client.Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()
	if resp.StatusCode < 200 || resp.StatusCode >= 300 {
		return nil, fmt.Errorf("Brave Search HTTP %d", resp.StatusCode)
	}
	var payload struct {
		Web struct {
			Results []struct {
				Title       string `json:"title"`
				URL         string `json:"url"`
				Description string `json:"description"`
			} `json:"results"`
		} `json:"web"`
	}
	if err := json.NewDecoder(io.LimitReader(resp.Body, 2<<20)).Decode(&payload); err != nil {
		return nil, err
	}
	var out []api.WebSource
	for _, r := range payload.Web.Results {
		if strings.TrimSpace(r.URL) == "" {
			continue
		}
		out = append(out, api.WebSource{
			Title:   strings.TrimSpace(r.Title),
			URL:     strings.TrimSpace(r.URL),
			Snippet: truncateRunes(strings.TrimSpace(r.Description), 240),
		})
	}
	return out, nil
}
