//go:build windows

package collector

import (
	"bytes"
	"context"
	"encoding/json"
	"math"
	"net"
	"os"
	"os/exec"
	"runtime"
	"strings"
	"time"

	"smartdata-agent/internal/types"
)

type Collector struct {
	agentVersion    string
	detectedSvcs    []string
	hasDetectedSvcs bool
}

func New(agentVersion string) *Collector {
	return &Collector{agentVersion: agentVersion}
}

type winProbeResult struct {
	OSName        string            `json:"os_name"`
	UptimeSeconds uint64            `json:"uptime_seconds"`
	CPUPercent    float64           `json:"cpu_percent"`
	MemTotalMB    uint64            `json:"mem_total_mb"`
	MemUsedMB     uint64            `json:"mem_used_mb"`
	Disks         []types.DiskInfo  `json:"disks"`
	Services      []winServiceProbe `json:"services"`
}

type winServiceProbe struct {
	Name   string `json:"name"`
	Status string `json:"status"`
}

func (c *Collector) Collect(expectedServices []string) (types.SystemInfo, types.Metrics, []types.DiskInfo, []types.ServiceInfo) {
	host, _ := os.Hostname()
	sys := types.SystemInfo{
		OSName:       "Windows (" + runtime.GOARCH + ")",
		Hostname:     host,
		IPAddress:    primaryIPv4(),
		AgentVersion: c.agentVersion,
	}
	metrics := types.Metrics{DiskMount: "C:\\"}

	// ถ้าไม่ได้ระบุ Services ให้ PowerShell Auto-Detect บริการสำคัญที่ลงไว้จริงบนเครื่องนี้
	autoDetect := len(expectedServices) == 0
	var cleanSvcs []string
	for _, s := range expectedServices {
		s = strings.TrimSpace(s)
		if s == "" || strings.ContainsAny(s, `'";$()&|`) {
			continue
		}
		cleanSvcs = append(cleanSvcs, "'"+s+"'")
	}
	svcBlock := `$svcs = @();`
	if autoDetect {
		svcBlock = `$patterns = '^(W3SVC|WAS|MariaDB|MySQL|MSSQL|postgresql|Redis|Apache|nginx|php|WinDefend|MpsSvc|TermService|Docker|smartdata)';
$svcs = @(Get-Service -ErrorAction SilentlyContinue | Where-Object { $_.Name -match $patterns -and ($_.StartType -eq 'Automatic' -or $_.Status -eq 'Running') } | Select-Object -First 25 | ForEach-Object {
  @{ name = $_.Name; status = if ($_.Status -eq 'Running') { 'running' } else { 'stopped' } }
});`
	} else if len(cleanSvcs) > 0 {
		svcListExpr := "@(" + strings.Join(cleanSvcs, ",") + ")"
		svcBlock = `$svcs = @(` + svcListExpr + ` | ForEach-Object {
  $s = Get-Service -Name $_ -ErrorAction SilentlyContinue;
  if ($null -eq $s) { @{ name = $_; status = 'unknown' } }
  elseif ($s.Status -eq 'Running') { @{ name = $_; status = 'running' } }
  else { @{ name = $_; status = 'stopped' } }
});`
	}

	psScript := `$ErrorActionPreference='SilentlyContinue';
$os = Get-CimInstance Win32_OperatingSystem;
$cpu = (Get-CimInstance Win32_Processor | Measure-Object -Property LoadPercentage -Average).Average;
if ($null -eq $cpu) { $cpu = 0 };
$memTotalMB = [math]::Round($os.TotalVisibleMemorySize / 1024);
$memFreeMB = [math]::Round($os.FreePhysicalMemory / 1024);
$memUsedMB = [math]::Max(0, $memTotalMB - $memFreeMB);
$uptime = [uint64]((Get-Date) - $os.LastBootUpTime).TotalSeconds;
$disks = @(Get-CimInstance Win32_LogicalDisk -Filter "DriveType=3" | ForEach-Object {
  $tot = [math]::Round($_.Size / 1GB, 2);
  $free = [math]::Round($_.FreeSpace / 1GB, 2);
  $used = [math]::Round([math]::Max(0, $tot - $free), 2);
  $pct = if ($tot -gt 0) { [math]::Round(($used / $tot) * 100, 2) } else { 0 };
  @{ mount = $_.DeviceID + '\'; device = $_.DeviceID; fs_type = 'NTFS'; total_gb = $tot; used_gb = $used; free_gb = $free; used_percent = $pct }
});
` + svcBlock + `
@{ os_name = $os.Caption; uptime_seconds = $uptime; cpu_percent = [double]$cpu; mem_total_mb = [uint64]$memTotalMB; mem_used_mb = [uint64]$memUsedMB; disks = $disks; services = $svcs } | ConvertTo-Json -Depth 4 -Compress`

	ctx, cancel := context.WithTimeout(context.Background(), 12*time.Second)
	defer cancel()
	cmd := exec.CommandContext(ctx, "powershell.exe", "-NoProfile", "-NonInteractive", "-Command", psScript)
	out, err := cmd.Output()
	if err != nil || len(bytes.TrimSpace(out)) == 0 {
		return sys, metrics, nil, nil
	}

	var res winProbeResult
	if err := json.Unmarshal(bytes.TrimSpace(out), &res); err != nil {
		return sys, metrics, nil, nil
	}

	if res.OSName != "" {
		sys.OSName = res.OSName
	}
	sys.UptimeSeconds = res.UptimeSeconds
	metrics.CPUPercent = round2(res.CPUPercent)
	metrics.MemTotalMB = res.MemTotalMB
	metrics.MemUsedMB = res.MemUsedMB
	if res.MemTotalMB > 0 {
		metrics.MemPercent = round2(float64(res.MemUsedMB) / float64(res.MemTotalMB) * 100.0)
	}

	var maxPct float64
	worstMount := "C:\\"
	for _, d := range res.Disks {
		if d.UsedPercent >= maxPct {
			maxPct = d.UsedPercent
			worstMount = d.Mount
		}
		if strings.HasPrefix(strings.ToUpper(d.Mount), "C:") {
			metrics.DiskUsedGB = d.UsedGB
			metrics.DiskTotalGB = d.TotalGB
		}
	}
	metrics.DiskPercent = round2(maxPct)
	metrics.DiskMount = worstMount

	var services []types.ServiceInfo
	for _, s := range res.Services {
		detail := "Windows service (" + s.Status + ")"
		if s.Status == "unknown" {
			detail = "ไม่พบ service ในเครื่องนี้"
		}
		services = append(services, types.ServiceInfo{
			Name:        s.Name,
			DisplayName: s.Name,
			Type:        "windows",
			Status:      s.Status,
			Expected:    true,
			Detail:      detail,
		})
	}

	return sys, metrics, res.Disks, services
}

func primaryIPv4() string {
	conn, err := net.DialTimeout("udp", "8.8.8.8:80", 200*time.Millisecond)
	if err == nil {
		defer conn.Close()
		if addr, ok := conn.LocalAddr().(*net.UDPAddr); ok && addr.IP != nil {
			return addr.IP.String()
		}
	}
	return ""
}

func round2(v float64) float64 {
	return math.Round(v*100) / 100
}
