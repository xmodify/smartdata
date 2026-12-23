//go:build linux

package security

import (
	"bufio"
	"crypto/sha256"
	"encoding/hex"
	"fmt"
	"io"
	"os"
	"regexp"
	"sort"
	"strconv"
	"strings"

	"smartdata-agent/internal/types"
)

var (
	reSSHFailed  = regexp.MustCompile(`Failed (?:password|publickey) for (?:invalid user )?(\S+) from ([0-9a-fA-F.:]+)`)
	reSSHInvalid = regexp.MustCompile(`Invalid user (\S+) from ([0-9a-fA-F.:]+)`)
	reSSHAccept  = regexp.MustCompile(`Accepted (?:password|publickey|keyboard-interactive/pam) for (\S+) from ([0-9a-fA-F.:]+)`)
	reSudoFail   = regexp.MustCompile(`sudo:.*?(\S+)\s*:\s*.*?(?:authentication failure|incorrect password|NOT in sudoers)`)
	reF2BBan     = regexp.MustCompile(`\[([^\]]+)\]\s+Ban\s+([0-9a-fA-F.:]+)`)
)

type Watcher struct {
	offsets    map[string]int64
	knownPorts map[int]bool
	fileHashes map[string]string
	baselined  bool
}

func NewWatcher() *Watcher {
	return &Watcher{
		offsets:    map[string]int64{},
		knownPorts: map[int]bool{},
		fileHashes: map[string]string{},
	}
}

func (w *Watcher) Scan() []types.SecurityEvent {
	var events []types.SecurityEvent

	// 1. SSH / sudo logs (AlmaLinux/RHEL: /var/log/secure, fallback Debian/Ubuntu: /var/log/auth.log)
	securePath := "/var/log/secure"
	if _, err := os.Stat(securePath); err != nil {
		if _, err2 := os.Stat("/var/log/auth.log"); err2 == nil {
			securePath = "/var/log/auth.log"
		}
	}
	if lines, ok := w.readNewLines(securePath, 4000); ok {
		events = append(events, ParseSecureLines(lines)...)
	}

	// 2. Fail2Ban bans
	if lines, ok := w.readNewLines("/var/log/fail2ban.log", 2000); ok {
		events = append(events, ParseFail2BanLines(lines)...)
	}

	// 3. Listening TCP ports baseline & new port detection
	ports := readListeningTCPPorts()
	if !w.baselined {
		for _, p := range ports {
			w.knownPorts[p] = true
		}
	} else {
		var newlyOpened []int
		for _, p := range ports {
			if !w.knownPorts[p] {
				newlyOpened = append(newlyOpened, p)
				w.knownPorts[p] = true
			}
		}
		sort.Ints(newlyOpened)
		for _, p := range newlyOpened {
			events = append(events, types.SecurityEvent{
				EventType: "new_listening_port",
				Severity:  "warning",
				Summary:   fmt.Sprintf("พบพอร์ต TCP เปิดรับการเชื่อมต่อใหม่: %d", p),
				HitCount:  1,
				Meta:      map[string]any{"port": p},
			})
		}
	}

	// 4. Critical system config file integrity (SHA-256)
	watchFiles := []string{
		"/etc/passwd",
		"/etc/ssh/sshd_config",
		"/etc/httpd/conf/httpd.conf",
	}
	for _, fpath := range watchFiles {
		h, ok := sha256File(fpath)
		if !ok {
			continue
		}
		prev, existed := w.fileHashes[fpath]
		w.fileHashes[fpath] = h
		if w.baselined && existed && prev != h {
			events = append(events, types.SecurityEvent{
				EventType: "file_change",
				Severity:  "high",
				Summary:   "ไฟล์ตั้งค่าระบบสำคัญมีการเปลี่ยนแปลง: " + fpath,
				HitCount:  1,
				Meta:      map[string]any{"path": fpath},
			})
		}
	}

	w.baselined = true
	return events
}

// ParseSecureLines parses /var/log/secure lines and aggregates counts (no raw logs exported).
func ParseSecureLines(lines []string) []types.SecurityEvent {
	type key struct{ typ, ip, acc string }
	counts := map[key]int{}

	for _, line := range lines {
		if m := reSSHFailed.FindStringSubmatch(line); len(m) == 3 {
			counts[key{"ssh_failed_login", m[2], m[1]}]++
			continue
		}
		if m := reSSHInvalid.FindStringSubmatch(line); len(m) == 3 {
			counts[key{"ssh_failed_login", m[2], m[1]}]++
			continue
		}
		if m := reSSHAccept.FindStringSubmatch(line); len(m) == 3 {
			counts[key{"ssh_login_success", m[2], m[1]}]++
			continue
		}
		if m := reSudoFail.FindStringSubmatch(line); len(m) == 2 {
			counts[key{"sudo_failure", "", m[1]}]++
		}
	}

	var out []types.SecurityEvent
	for k, n := range counts {
		switch k.typ {
		case "ssh_failed_login":
			sev := "warning"
			if n >= 10 {
				sev = "high"
			}
			out = append(out, types.SecurityEvent{
				EventType:     "ssh_failed_login",
				Severity:      sev,
				SourceIP:      k.ip,
				TargetAccount: k.acc,
				Summary:       fmt.Sprintf("SSH Login ล้มเหลว %d ครั้ง จาก %s (บัญชี: %s)", n, k.ip, k.acc),
				HitCount:      n,
			})
		case "ssh_login_success":
			out = append(out, types.SecurityEvent{
				EventType:     "ssh_login_success",
				Severity:      "info",
				SourceIP:      k.ip,
				TargetAccount: k.acc,
				Summary:       fmt.Sprintf("SSH Login สำเร็จจาก %s (บัญชี: %s)", k.ip, k.acc),
				HitCount:      n,
			})
		case "sudo_failure":
			out = append(out, types.SecurityEvent{
				EventType:     "sudo_failure",
				Severity:      "warning",
				TargetAccount: k.acc,
				Summary:       fmt.Sprintf("ใช้งาน sudo ไม่สำเร็จ %d ครั้ง (บัญชี: %s)", n, k.acc),
				HitCount:      n,
			})
		}
	}
	return out
}

func ParseFail2BanLines(lines []string) []types.SecurityEvent {
	type key struct{ jail, ip string }
	counts := map[key]int{}
	for _, line := range lines {
		if m := reF2BBan.FindStringSubmatch(line); len(m) == 3 {
			counts[key{m[1], m[2]}]++
		}
	}
	var out []types.SecurityEvent
	for k, n := range counts {
		out = append(out, types.SecurityEvent{
			EventType: "fail2ban_ban",
			Severity:  "warning",
			SourceIP:  k.ip,
			Summary:   fmt.Sprintf("Fail2Ban แบน IP %s (jail: %s) %d ครั้ง", k.ip, k.jail, n),
			HitCount:  n,
			Meta:      map[string]any{"jail": k.jail},
		})
	}
	return out
}

func (w *Watcher) readNewLines(path string, maxLines int) ([]string, bool) {
	info, err := os.Stat(path)
	if err != nil {
		return nil, false
	}

	prev, seen := w.offsets[path]
	if !seen {
		// รอบแรกให้ตั้ง offset ไปท้ายไฟล์ ไม่ดึงประวัติเก่าทั้งหมดเข้ามาท่วม alert
		w.offsets[path] = info.Size()
		return nil, false
	}
	if info.Size() < prev {
		prev = 0 // log rotated
	}
	if info.Size() == prev {
		return nil, true
	}

	f, err := os.Open(path)
	if err != nil {
		return nil, false
	}
	defer f.Close()

	if _, err := f.Seek(prev, io.SeekStart); err != nil {
		return nil, false
	}

	var lines []string
	sc := bufio.NewScanner(f)
	for sc.Scan() {
		lines = append(lines, sc.Text())
		if len(lines) >= maxLines {
			break
		}
	}
	pos, _ := f.Seek(0, io.SeekCurrent)
	w.offsets[path] = pos
	return lines, true
}

func readListeningTCPPorts() []int {
	seen := map[int]bool{}
	for _, path := range []string{"/proc/net/tcp", "/proc/net/tcp6"} {
		f, err := os.Open(path)
		if err != nil {
			continue
		}
		sc := bufio.NewScanner(f)
		first := true
		for sc.Scan() {
			if first {
				first = false
				continue
			}
			fields := strings.Fields(sc.Text())
			if len(fields) < 4 || fields[3] != "0A" { // 0A = TCP_LISTEN
				continue
			}
			parts := strings.Split(fields[1], ":")
			if len(parts) != 2 {
				continue
			}
			port, err := strconv.ParseInt(parts[1], 16, 32)
			if err == nil && port > 0 && port < 65536 {
				seen[int(port)] = true
			}
		}
		f.Close()
	}
	var out []int
	for p := range seen {
		out = append(out, p)
	}
	return out
}

func sha256File(path string) (string, bool) {
	f, err := os.Open(path)
	if err != nil {
		return "", false
	}
	defer f.Close()
	h := sha256.New()
	if _, err := io.Copy(h, f); err != nil {
		return "", false
	}
	return hex.EncodeToString(h.Sum(nil)), true
}
