package types

type Payload struct {
	CollectedAt    string          `json:"collected_at"`
	Live           bool            `json:"live,omitempty"`
	System         SystemInfo      `json:"system"`
	Metrics        Metrics         `json:"metrics"`
	Disks          []DiskInfo      `json:"disks"`
	Services       []ServiceInfo   `json:"services"`
	SSLChecks      []SSLCheck      `json:"ssl_checks"`
	SecurityEvents []SecurityEvent `json:"security_events"`
	TopProcesses   []ProcessInfo   `json:"top_processes,omitempty"`
}

type ProcessInfo struct {
	PID    uint64  `json:"pid"`
	Name   string  `json:"name"`
	CPUPct float64 `json:"cpu_percent"`
	MemPct float64 `json:"mem_percent"`
	MemMB  float64 `json:"mem_mb"`
	// อ่าน+เขียน Disk ของ process (MB/s) — Linux: /proc/<pid>/io, Windows: IO Read/Write Bytes/sec
	DiskMBs *float64 `json:"disk_mbs,omitempty"`
}

type SystemInfo struct {
	OSName        string `json:"os_name"`
	Hostname      string `json:"hostname"`
	IPAddress     string `json:"ip_address"`
	AgentVersion  string `json:"agent_version"`
	UptimeSeconds uint64 `json:"uptime_seconds"`
}

type Metrics struct {
	CPUPercent  float64  `json:"cpu_percent"`
	Load1m      *float64 `json:"load_1m,omitempty"`
	Load5m      *float64 `json:"load_5m,omitempty"`
	Load15m     *float64 `json:"load_15m,omitempty"`
	MemPercent  float64  `json:"mem_percent"`
	MemUsedMB   uint64   `json:"mem_used_mb"`
	MemTotalMB  uint64   `json:"mem_total_mb"`
	SwapPercent *float64 `json:"swap_percent,omitempty"`
	DiskPercent float64  `json:"disk_percent"`
	DiskUsedGB  float64  `json:"disk_used_gb"`
	DiskTotalGB float64  `json:"disk_total_gb"`
	DiskMount   string   `json:"disk_mount"`
	// Disk Activity แบบ Task Manager: % เวลาที่ Disk ทำงาน (ค่าสูงสุดของ physical disk) + อ่าน/เขียน MB/s รวมทุก disk
	DiskBusyPct  *float64 `json:"disk_busy_percent,omitempty"`
	DiskReadMBs  *float64 `json:"disk_read_mbs,omitempty"`
	DiskWriteMBs *float64 `json:"disk_write_mbs,omitempty"`
	NetRxKbps    *float64 `json:"net_rx_kbps,omitempty"`
	NetTxKbps    *float64 `json:"net_tx_kbps,omitempty"`
	TempC        *float64 `json:"temp_c,omitempty"`
}

type DiskInfo struct {
	Mount       string  `json:"mount"`
	Device      string  `json:"device"`
	FSType      string  `json:"fs_type"`
	TotalGB     float64 `json:"total_gb"`
	UsedGB      float64 `json:"used_gb"`
	FreeGB      float64 `json:"free_gb"`
	UsedPercent float64 `json:"used_percent"`
}

type ServiceInfo struct {
	Name        string   `json:"name"`
	DisplayName string   `json:"display_name,omitempty"`
	Type        string   `json:"type"`
	Status      string   `json:"status"`
	Expected    bool     `json:"expected"`
	Detail      string   `json:"detail,omitempty"`
	MemoryMB    *float64 `json:"memory_mb,omitempty"`
	PID         uint64   `json:"pid,omitempty"`
}

type SSLCheck struct {
	Domain        string `json:"domain"`
	OK            bool   `json:"ok"`
	DaysRemaining *int   `json:"days_remaining,omitempty"`
	ExpiresAt     string `json:"expires_at,omitempty"`
	Issuer        string `json:"issuer,omitempty"`
	Error         string `json:"error,omitempty"`
}

type SecurityEvent struct {
	EventType     string         `json:"event_type"`
	Severity      string         `json:"severity"`
	SourceIP      string         `json:"source_ip,omitempty"`
	TargetAccount string         `json:"target_account,omitempty"`
	Summary       string         `json:"summary"`
	HitCount      int            `json:"hit_count"`
	Meta          map[string]any `json:"meta,omitempty"`
}

type Config struct {
	ServerURL        string   `json:"server_url"`
	Token            string   `json:"token"`
	IntervalSec      int      `json:"interval_sec"`
	ExpectedServices []string `json:"expected_services"`
	SSLDomains       []string `json:"ssl_domains"`
	SkipTLSVerify    bool     `json:"skip_tls_verify"`
}

type IngestResponse struct {
	OK         bool   `json:"ok"`
	ServerTime string `json:"server_time"`
	Config     *struct {
		LiveMode         bool     `json:"live_mode"`
		IntervalSec      int      `json:"interval_sec"`
		ExpectedServices []string `json:"expected_services"`
		SSLDomains       []string `json:"ssl_domains"`
	} `json:"config,omitempty"`
}
