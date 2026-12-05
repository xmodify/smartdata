package rag

import (
	"math"
	"testing"
)

func TestCosine(t *testing.T) {
	if got := Cosine([]float32{1, 0, 0}, []float32{1, 0, 0}); math.Abs(got-1) > 1e-9 {
		t.Fatalf("identical = %v", got)
	}
	if got := Cosine([]float32{1, 0}, []float32{0, 1}); math.Abs(got) > 1e-9 {
		t.Fatalf("orthogonal = %v", got)
	}
	if got := Cosine([]float32{1, 1}, []float32{-1, -1}); math.Abs(got+1) > 1e-9 {
		t.Fatalf("opposite = %v", got)
	}
	if Cosine([]float32{1, 2}, []float32{1}) != 0 || Cosine(nil, nil) != 0 || Cosine([]float32{0, 0}, []float32{1, 1}) != 0 {
		t.Fatal("undefined cases must be 0")
	}
}

func TestTopKRanksFiltersAndSkipsOtherDimensions(t *testing.T) {
	chunks := []Chunk{
		{ID: 1, Title: "ตรง", Vec: []float32{1, 0, 0}},
		{ID: 2, Title: "ใกล้", Vec: []float32{0.9, 0.3, 0}},
		{ID: 3, Title: "ไกล", Vec: []float32{0, 1, 0}},
		{ID: 4, Title: "คนละมิติ", Vec: []float32{1, 0}},
	}
	got := TopK([]float32{1, 0, 0}, chunks, 2, 0.55)
	if len(got) != 2 || got[0].Chunk.ID != 1 || got[1].Chunk.ID != 2 {
		t.Fatalf("got %+v", got)
	}
	if got[0].Score != 1 {
		t.Fatalf("score = %v", got[0].Score)
	}
	if n := len(TopK([]float32{1, 0, 0}, chunks, 10, 0.99)); n != 1 {
		t.Fatalf("minScore filter, got %d", n)
	}
	if n := len(TopK([]float32{0, 0, 0}, chunks, 10, 0)); n != 0 {
		t.Fatalf("zero query vector, got %d", n)
	}
}

func TestScope(t *testing.T) {
	eq := func(a, b []string) bool {
		if len(a) != len(b) {
			return false
		}
		for i := range a {
			if a[i] != b[i] {
				return false
			}
		}
		return true
	}
	if s := Scope("mra", []string{"mra", "hosxp"}); !eq(s, []string{"global", "mra"}) {
		t.Fatalf("own module: %v", s)
	}
	if s := Scope("hosxp", []string{"mra"}); !eq(s, []string{"global"}) {
		t.Fatalf("module not allowed must not widen scope: %v", s)
	}
	if s := Scope("global", nil); !eq(s, []string{"global"}) {
		t.Fatalf("global: %v", s)
	}
	if s := Scope("lend", nil); !eq(s, []string{"global", "lend"}) {
		t.Fatalf("no rbac list: %v", s)
	}
}
