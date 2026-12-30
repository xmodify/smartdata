package collector

import (
	"testing"

	"smartdata-agent/internal/types"
)

func TestSelectTopProcessesUnionAndOrder(t *testing.T) {
	all := []types.ProcessInfo{
		{PID: 1, Name: "cpu-hot-1", CPUPct: 90, MemMB: 10},
		{PID: 2, Name: "cpu-hot-2", CPUPct: 80, MemMB: 20},
		{PID: 3, Name: "mem-heavy-1", CPUPct: 0.5, MemMB: 8000},
		{PID: 4, Name: "mem-heavy-2", CPUPct: 0.2, MemMB: 4000},
		{PID: 5, Name: "both-top", CPUPct: 70, MemMB: 3000},
		{PID: 6, Name: "idle-small", CPUPct: 0.0, MemMB: 5},
	}

	got := selectTopProcesses(all, 2)
	// Top 2 RAM: PID 3 (8000), PID 4 (4000)
	// Top 2 CPU: PID 1 (90%), PID 2 (80%)
	// Union size = 4, sorted by MemMB desc: 3, 4, 2, 1
	wantPIDs := []uint64{3, 4, 2, 1}
	if len(got) != len(wantPIDs) {
		t.Fatalf("expected %d processes, got %d: %+v", len(wantPIDs), len(got), got)
	}
	for i, want := range wantPIDs {
		if got[i].PID != want {
			t.Fatalf("index %d: expected PID %d, got PID %d (%+v)", i, want, got[i].PID, got)
		}
	}
}

func TestSelectTopProcessesDeduplicatesOverlap(t *testing.T) {
	all := []types.ProcessInfo{
		{PID: 10, Name: "both", CPUPct: 95, MemMB: 5000},
		{PID: 11, Name: "mem-only", CPUPct: 1, MemMB: 4000},
		{PID: 12, Name: "cpu-only", CPUPct: 50, MemMB: 100},
		{PID: 13, Name: "noise", CPUPct: 0.1, MemMB: 50},
	}

	got := selectTopProcesses(all, 2)
	wantPIDs := []uint64{10, 11, 12}
	if len(got) != len(wantPIDs) {
		t.Fatalf("expected %d processes, got %d: %+v", len(wantPIDs), len(got), got)
	}
	for i, want := range wantPIDs {
		if got[i].PID != want {
			t.Fatalf("index %d: expected PID %d, got PID %d", i, want, got[i].PID)
		}
	}
}
