//go:build !linux && !windows

package collector

import (
	"os"
	"runtime"

	"smartdata-agent/internal/types"
)

type Collector struct {
	agentVersion string
}

func New(agentVersion string) *Collector {
	return &Collector{agentVersion: agentVersion}
}

func (c *Collector) Collect(expectedServices []string, includeServices bool) (types.SystemInfo, types.Metrics, []types.DiskInfo, []types.ServiceInfo, []types.ProcessInfo) {
	host, _ := os.Hostname()
	sys := types.SystemInfo{
		OSName:       runtime.GOOS + " (" + runtime.GOARCH + ")",
		Hostname:     host,
		AgentVersion: c.agentVersion,
	}
	return sys, types.Metrics{DiskMount: "/"}, nil, nil, nil
}
