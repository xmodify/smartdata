package sender

import "testing"

func TestSignDeterministic(t *testing.T) {
	sig1 := Sign("1700000000", []byte(`{"hello":"world"}`), "sdm_secret")
	sig2 := Sign("1700000000", []byte(`{"hello":"world"}`), "sdm_secret")
	sig3 := Sign("1700000001", []byte(`{"hello":"world"}`), "sdm_secret")
	if len(sig1) != 64 {
		t.Fatalf("expected 64 hex chars, got %d", len(sig1))
	}
	if sig1 != sig2 {
		t.Fatalf("expected deterministic signature")
	}
	if sig1 == sig3 {
		t.Fatalf("expected different signature for different timestamp")
	}
}
