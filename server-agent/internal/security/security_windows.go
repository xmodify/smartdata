//go:build windows

package security

import (
	"bytes"
	"context"
	"encoding/json"
	"fmt"
	"os/exec"
	"time"

	"smartdata-agent/internal/types"
)

type Watcher struct {
	lastCheck time.Time
}

func NewWatcher() *Watcher {
	return &Watcher{lastCheck: time.Now()}
}

type winSecRow struct {
	Id      int    `json:"id"`
	Count   int    `json:"count"`
	Account string `json:"account"`
	IP      string `json:"ip"`
}

func (w *Watcher) Scan() []types.SecurityEvent {
	since := w.lastCheck
	w.lastCheck = time.Now()
	mins := int(time.Since(since).Minutes()) + 1
	if mins < 1 {
		mins = 1
	}
	if mins > 10 {
		mins = 10
	}

	// อ่านเฉพาะสรุป Event ID 4625 (Login Fail), 4720 (สร้างบัญชีใหม่), 4740 (Account Lockout)
	psScript := fmt.Sprintf(`$ErrorActionPreference='SilentlyContinue';
$start = (Get-Date).AddMinutes(-%d);
$evts = Get-WinEvent -FilterHashtable @{ LogName='Security'; Id=4625,4720,4740; StartTime=$start } -MaxEvents 200 -ErrorAction SilentlyContinue;
if (-not $evts) { '[]'; exit 0 };
$rows = @();
foreach ($e in $evts) {
  $xml = [xml]$e.ToXml();
  $acc = ($xml.Event.EventData.Data | Where-Object { $_.Name -eq 'TargetUserName' }).'#text';
  $ip = ($xml.Event.EventData.Data | Where-Object { $_.Name -eq 'IpAddress' }).'#text';
  if ($ip -eq '-') { $ip = '' };
  $rows += [PSCustomObject]@{ id = $e.Id; account = "$acc"; ip = "$ip" };
}
$rows | Group-Object id,ip,account | ForEach-Object {
  $p = $_.Group[0];
  [PSCustomObject]@{ id = $p.id; count = $_.Count; account = $p.account; ip = $p.ip }
} | ConvertTo-Json -Compress`, mins)

	ctx, cancel := context.WithTimeout(context.Background(), 8*time.Second)
	defer cancel()
	cmd := exec.CommandContext(ctx, "powershell.exe", "-NoProfile", "-NonInteractive", "-Command", psScript)
	out, err := cmd.Output()
	if err != nil {
		return nil
	}
	raw := bytes.TrimSpace(out)
	if len(raw) == 0 || string(raw) == "[]" {
		return nil
	}
	// PowerShell ConvertTo-Json ส่ง object เดี่ยวถ้ามี 1 แถว
	if raw[0] == '{' {
		raw = append([]byte{'['}, append(raw, ']')...)
	}

	var rows []winSecRow
	if err := json.Unmarshal(raw, &rows); err != nil {
		return nil
	}

	var events []types.SecurityEvent
	for _, r := range rows {
		switch r.Id {
		case 4625:
			sev := "warning"
			if r.Count >= 10 {
				sev = "high"
			}
			events = append(events, types.SecurityEvent{
				EventType:     "ssh_failed_login",
				Severity:      sev,
				SourceIP:      r.IP,
				TargetAccount: r.Account,
				Summary:       fmt.Sprintf("Windows Login ล้มเหลว (4625) %d ครั้ง (บัญชี: %s)", r.Count, r.Account),
				HitCount:      r.Count,
			})
		case 4720:
			events = append(events, types.SecurityEvent{
				EventType:     "user_change",
				Severity:      "high",
				TargetAccount: r.Account,
				Summary:       fmt.Sprintf("มีการสร้างบัญชีผู้ใช้ Windows ใหม่ (4720): %s", r.Account),
				HitCount:      r.Count,
			})
		case 4740:
			events = append(events, types.SecurityEvent{
				EventType:     "ssh_brute_force",
				Severity:      "warning",
				TargetAccount: r.Account,
				Summary:       fmt.Sprintf("บัญชี Windows ถูกล็อก (4740): %s", r.Account),
				HitCount:      r.Count,
			})
		}
	}
	return events
}
