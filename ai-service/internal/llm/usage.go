package llm

import (
	"context"
	"net/http"
	"regexp"
	"strconv"
	"strings"
	"sync"
)

// Usage counts the HTTP calls one chat request makes to the LLM endpoint (per model) and remembers
// the last quota (429) detail, so Laravel can track provider quotas (e.g. Gemini free tier) and tell users how long to wait.
type Usage struct {
	mu            sync.Mutex
	calls         map[string]int
	Hit429        bool
	RetryAfterSec int
	Daily         bool
	Model429      string
}

type usageKey struct{}

// WithUsage returns a context that records LLM calls into the returned Usage.
func WithUsage(ctx context.Context) (context.Context, *Usage) {
	u := &Usage{calls: map[string]int{}}
	return context.WithValue(ctx, usageKey{}, u), u
}

func usageFrom(ctx context.Context) *Usage {
	u, _ := ctx.Value(usageKey{}).(*Usage)
	return u
}

func (u *Usage) add(model string) {
	if u == nil {
		return
	}
	u.mu.Lock()
	u.calls[model]++
	u.mu.Unlock()
}

func (u *Usage) record429(model string, retryAfter int, daily bool) {
	if u == nil {
		return
	}
	u.mu.Lock()
	u.Hit429 = true
	u.Model429 = model
	if retryAfter > u.RetryAfterSec {
		u.RetryAfterSec = retryAfter
	}
	u.Daily = u.Daily || daily
	u.mu.Unlock()
}

// Calls returns a copy of the per-model call counts.
func (u *Usage) Calls() map[string]int {
	if u == nil {
		return nil
	}
	u.mu.Lock()
	defer u.mu.Unlock()
	out := make(map[string]int, len(u.calls))
	for k, v := range u.calls {
		out[k] = v
	}
	return out
}

// Quota429 returns the last quota failure detail.
func (u *Usage) Quota429() (hit bool, retryAfterSec int, daily bool, model string) {
	if u == nil {
		return false, 0, false, ""
	}
	u.mu.Lock()
	defer u.mu.Unlock()
	return u.Hit429, u.RetryAfterSec, u.Daily, u.Model429
}

var retryDelayRe = regexp.MustCompile(`"retryDelay"\s*:\s*"(\d+)(?:\.\d+)?s"`)

// parse429 extracts the wait time (seconds) and whether a per-day quota was exhausted from a 429 answer
// (Gemini: RetryInfo.retryDelay + QuotaFailure quotaId containing "PerDay").
func parse429(raw []byte, h http.Header) (retryAfter int, daily bool) {
	s := string(raw)
	if m := retryDelayRe.FindStringSubmatch(s); m != nil {
		retryAfter, _ = strconv.Atoi(m[1])
	}
	if retryAfter == 0 && h != nil {
		if v := strings.TrimSpace(h.Get("Retry-After")); v != "" {
			retryAfter, _ = strconv.Atoi(v)
		}
	}
	low := strings.ToLower(s)
	daily = strings.Contains(low, "perday") || strings.Contains(low, "per day") || strings.Contains(low, "per_day")
	return retryAfter, daily
}
