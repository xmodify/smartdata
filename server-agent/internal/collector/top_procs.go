package collector

import (
	"sort"

	"smartdata-agent/internal/types"
)

// selectTopProcesses returns the deduplicated union of the top `limit` processes by RAM (MemMB)
// and the top `limit` processes by CPU (CPUPct), sorted by MemMB descending.
// Sorting by MemMB descending ensures even older backends that truncate to 10 still show true Top RAM.
func selectTopProcesses(all []types.ProcessInfo, limit int) []types.ProcessInfo {
	if limit <= 0 || len(all) == 0 {
		return nil
	}

	byMem := make([]types.ProcessInfo, len(all))
	copy(byMem, all)
	sort.Slice(byMem, func(i, j int) bool {
		if byMem[i].MemMB != byMem[j].MemMB {
			return byMem[i].MemMB > byMem[j].MemMB
		}
		if byMem[i].CPUPct != byMem[j].CPUPct {
			return byMem[i].CPUPct > byMem[j].CPUPct
		}
		return byMem[i].PID < byMem[j].PID
	})

	byCPU := make([]types.ProcessInfo, len(all))
	copy(byCPU, all)
	sort.Slice(byCPU, func(i, j int) bool {
		if byCPU[i].CPUPct != byCPU[j].CPUPct {
			return byCPU[i].CPUPct > byCPU[j].CPUPct
		}
		if byCPU[i].MemMB != byCPU[j].MemMB {
			return byCPU[i].MemMB > byCPU[j].MemMB
		}
		return byCPU[i].PID < byCPU[j].PID
	})

	seen := make(map[uint64]bool, limit*2)
	out := make([]types.ProcessInfo, 0, limit*2)

	for i := 0; i < len(byMem) && i < limit; i++ {
		p := byMem[i]
		if !seen[p.PID] {
			seen[p.PID] = true
			out = append(out, p)
		}
	}
	addedCPU := 0
	for i := 0; i < len(byCPU) && addedCPU < limit; i++ {
		p := byCPU[i]
		addedCPU++
		if !seen[p.PID] {
			seen[p.PID] = true
			out = append(out, p)
		}
	}

	sort.Slice(out, func(i, j int) bool {
		if out[i].MemMB != out[j].MemMB {
			return out[i].MemMB > out[j].MemMB
		}
		if out[i].CPUPct != out[j].CPUPct {
			return out[i].CPUPct > out[j].CPUPct
		}
		return out[i].PID < out[j].PID
	})

	return out
}
