package llm

import (
	"net/http"
	"testing"
)

func TestParse429Gemini(t *testing.T) {
	raw := []byte(`[{"error":{"code":429,"message":"quota","details":[{"@type":"type.googleapis.com/google.rpc.QuotaFailure","violations":[{"quotaId":"GenerateRequestsPerDayPerProjectPerModel-FreeTier"}]},{"@type":"type.googleapis.com/google.rpc.RetryInfo","retryDelay":"34s"}]}}]`)
	sec, daily := parse429(raw, nil)
	if sec != 34 || !daily {
		t.Fatalf("got %d %v", sec, daily)
	}
}

func TestParse429PerMinuteAndHeader(t *testing.T) {
	raw := []byte(`{"error":{"message":"Rate limit","details":[{"quotaId":"GenerateRequestsPerMinutePerProjectPerModel-FreeTier"}]}}`)
	h := http.Header{}
	h.Set("Retry-After", "12")
	sec, daily := parse429(raw, h)
	if sec != 12 || daily {
		t.Fatalf("got %d %v", sec, daily)
	}
}

func TestUsageCounts(t *testing.T) {
	ctx, u := WithUsage(t.Context())
	usageFrom(ctx).add("m1")
	usageFrom(ctx).add("m1")
	usageFrom(ctx).add("e1")
	c := u.Calls()
	if c["m1"] != 2 || c["e1"] != 1 {
		t.Fatalf("%v", c)
	}
}
