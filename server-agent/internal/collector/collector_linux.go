//go:build linux

package collector

import (
	"bufio"
	"bytes"
	"context"
	"math"
	"net"
	"os"
	"os/exec"
	"path/filepath"
	"regexp"
	"strconv"
	"strings"
	"syscall"
	"time"

	"smartdata-agent/internal/types"
)

type Collector struct {
	agentVersion    string
	prevCPU         cpuSample
	hasPrevCPU      bool
	prevNet         netSample
	hasPrevNet      bool
	prevDiskIO      diskIOSample
	hasPrevDiskIO   bool
	prevProcIO      map[uint64]uint64
	prevProcIOAt    time.Time
	detectedSvcs    []string
	hasDetectedSvcs bool
}

type cpuSample struct {
	total uint64
	idle  uint64
}

type netSample struct {
	rxBytes uint64
	txBytes uint64
	at      time.Time
}

// ตัวนับ /proc/diskstats ของ physical disk (ไม่นับ partition / loop / dm-*)
type diskIOSample struct {
	ticks        map[string]uint64 // ms ที่ disk ทำงาน (io_ticks)
	readSectors  uint64
	writeSectors uint64
	at           time.Time
}

var wholeDiskRe = regexp.MustCompile(`^(sd[a-z]+|vd[a-z]+|xvd[a-z]+|hd[a-z]+|nvme\d+n\d+|mmcblk\d+)$`)

func New(agentVersion string) *Collector {
	return &Collector{agentVersion: agentVersion}
}

func (c *Collector) Collect(expectedServices []string, includeServices bool) (types.SystemInfo, types.Metrics, []types.DiskInfo, []types.ServiceInfo, []types.ProcessInfo) {
	host, _ := os.Hostname()
	sys := types.SystemInfo{
		OSName:        readOSName(),
		Hostname:      host,
		IPAddress:     primaryIPv4(),
		AgentVersion:  c.agentVersion,
		UptimeSeconds: readUptimeSeconds(),
	}

	metrics := types.Metrics{
		CPUPercent: c.readCPUPercent(),
		DiskMount:  "/",
	}

	if l1, l5, l15, ok := readLoadAvg(); ok {
		metrics.Load1m = &l1
		metrics.Load5m = &l5
		metrics.Load15m = &l15
	}

	memPct, memUsedMB, memTotalMB, swapPct := readMemInfo()
	metrics.MemPercent = memPct
	metrics.MemUsedMB = memUsedMB
	metrics.MemTotalMB = memTotalMB
	metrics.SwapPercent = swapPct

	if rx, tx, ok := c.readNetKbps(); ok {
		metrics.NetRxKbps = &rx
		metrics.NetTxKbps = &tx
	}

	if temp, ok := readTempC(); ok {
		metrics.TempC = &temp
	}

	if busy, rd, wr, ok := c.readDiskIO(); ok {
		metrics.DiskBusyPct = &busy
		metrics.DiskReadMBs = &rd
		metrics.DiskWriteMBs = &wr
	}

	disks := readDisks()
	var maxPct float64
	var worstMount = "/"
	for _, d := range disks {
		if d.UsedPercent >= maxPct {
			maxPct = d.UsedPercent
			worstMount = d.Mount
		}
		if d.Mount == "/" {
			metrics.DiskUsedGB = d.UsedGB
			metrics.DiskTotalGB = d.TotalGB
		}
	}
	metrics.DiskPercent = round2(maxPct)
	metrics.DiskMount = worstMount

	var services []types.ServiceInfo
	if includeServices {
		targetServices := expectedServices
		if len(targetServices) == 0 {
			if !c.hasDetectedSvcs {
				c.detectedSvcs = autoDetectLinuxServices()
				c.hasDetectedSvcs = true
			} else {
				// รวมบริการที่เปิดเพิ่มใหม่เข้ามาด้วย (ไม่ลบตัวเก่าที่เคยรัน เพื่อจับกรณีหยุดทำงานได้)
				known := map[string]bool{}
				for _, s := range c.detectedSvcs {
					known[s] = true
				}
				for _, s := range autoDetectLinuxServices() {
					if !known[s] {
						c.detectedSvcs = append(c.detectedSvcs, s)
					}
				}
			}
			targetServices = c.detectedSvcs
		}
		services = collectSystemdServices(targetServices)
	}

	var procs []types.ProcessInfo
	if !includeServices {
		procs = c.collectTopProcesses(10)
	}

	return sys, metrics, disks, services, procs
}

func (c *Collector) readCPUPercent() float64 {
	s1, ok := sampleCPU()
	if !ok {
		return 0
	}
	if !c.hasPrevCPU {
		// เก็บตัวอย่างรอบแรกแบบเร็ว ๆ เพื่อให้ -once ได้ค่าจริง
		time.Sleep(250 * time.Millisecond)
		s2, ok2 := sampleCPU()
		if ok2 {
			c.prevCPU = s2
			c.hasPrevCPU = true
			return calcCPUPercent(s1, s2)
		}
		c.prevCPU = s1
		c.hasPrevCPU = true
		return 0
	}
	pct := calcCPUPercent(c.prevCPU, s1)
	c.prevCPU = s1
	return pct
}

func sampleCPU() (cpuSample, bool) {
	f, err := os.Open("/proc/stat")
	if err != nil {
		return cpuSample{}, false
	}
	defer f.Close()

	sc := bufio.NewScanner(f)
	if !sc.Scan() {
		return cpuSample{}, false
	}
	fields := strings.Fields(sc.Text())
	if len(fields) < 5 || fields[0] != "cpu" {
		return cpuSample{}, false
	}
	var total, idle uint64
	for i := 1; i < len(fields); i++ {
		v, err := strconv.ParseUint(fields[i], 10, 64)
		if err != nil {
			continue
		}
		total += v
		if i == 4 || i == 5 { // idle + iowait
			idle += v
		}
	}
	return cpuSample{total: total, idle: idle}, true
}

func calcCPUPercent(prev, cur cpuSample) float64 {
	if cur.total <= prev.total {
		return 0
	}
	totalDelta := float64(cur.total - prev.total)
	idleDelta := float64(cur.idle - prev.idle)
	pct := (1.0 - idleDelta/totalDelta) * 100.0
	if pct < 0 {
		pct = 0
	}
	if pct > 100 {
		pct = 100
	}
	return round2(pct)
}

func readLoadAvg() (float64, float64, float64, bool) {
	b, err := os.ReadFile("/proc/loadavg")
	if err != nil {
		return 0, 0, 0, false
	}
	fields := strings.Fields(string(b))
	if len(fields) < 3 {
		return 0, 0, 0, false
	}
	l1, e1 := strconv.ParseFloat(fields[0], 64)
	l5, e2 := strconv.ParseFloat(fields[1], 64)
	l15, e3 := strconv.ParseFloat(fields[2], 64)
	if e1 != nil || e2 != nil || e3 != nil {
		return 0, 0, 0, false
	}
	return round2(l1), round2(l5), round2(l15), true
}

func readMemInfo() (memPct float64, usedMB, totalMB uint64, swapPct *float64) {
	f, err := os.Open("/proc/meminfo")
	if err != nil {
		return 0, 0, 0, nil
	}
	defer f.Close()

	vals := map[string]uint64{}
	sc := bufio.NewScanner(f)
	for sc.Scan() {
		parts := strings.SplitN(sc.Text(), ":", 2)
		if len(parts) != 2 {
			continue
		}
		k := strings.TrimSpace(parts[0])
		vFields := strings.Fields(parts[1])
		if len(vFields) == 0 {
			continue
		}
		v, err := strconv.ParseUint(vFields[0], 10, 64)
		if err == nil {
			vals[k] = v
		}
	}

	totalKB := vals["MemTotal"]
	availKB := vals["MemAvailable"]
	if availKB == 0 {
		availKB = vals["MemFree"] + vals["Buffers"] + vals["Cached"]
	}
	if totalKB > 0 {
		usedKB := totalKB - minU64(availKB, totalKB)
		totalMB = totalKB / 1024
		usedMB = usedKB / 1024
		memPct = round2(float64(usedKB) / float64(totalKB) * 100.0)
	}
	if st := vals["SwapTotal"]; st > 0 {
		sf := vals["SwapFree"]
		sp := round2(float64(st-minU64(sf, st)) / float64(st) * 100.0)
		swapPct = &sp
	}
	return memPct, usedMB, totalMB, swapPct
}

func (c *Collector) readNetKbps() (float64, float64, bool) {
	f, err := os.Open("/proc/net/dev")
	if err != nil {
		return 0, 0, false
	}
	defer f.Close()

	var rx, tx uint64
	sc := bufio.NewScanner(f)
	lineNo := 0
	for sc.Scan() {
		lineNo++
		if lineNo <= 2 {
			continue
		}
		parts := strings.SplitN(sc.Text(), ":", 2)
		if len(parts) != 2 {
			continue
		}
		iface := strings.TrimSpace(parts[0])
		if iface == "lo" || strings.HasPrefix(iface, "veth") || strings.HasPrefix(iface, "docker") {
			continue
		}
		fields := strings.Fields(parts[1])
		if len(fields) < 9 {
			continue
		}
		r, _ := strconv.ParseUint(fields[0], 10, 64)
		t, _ := strconv.ParseUint(fields[8], 10, 64)
		rx += r
		tx += t
	}

	now := time.Now()
	cur := netSample{rxBytes: rx, txBytes: tx, at: now}
	if !c.hasPrevNet {
		c.prevNet = cur
		c.hasPrevNet = true
		return 0, 0, false
	}
	dt := now.Sub(c.prevNet.at).Seconds()
	prev := c.prevNet
	c.prevNet = cur
	if dt <= 0 || rx < prev.rxBytes || tx < prev.txBytes {
		return 0, 0, false
	}
	rxKbps := round2(float64(rx-prev.rxBytes) * 8.0 / 1000.0 / dt)
	txKbps := round2(float64(tx-prev.txBytes) * 8.0 / 1000.0 / dt)
	return rxKbps, txKbps, true
}

func readDisks() []types.DiskInfo {
	f, err := os.Open("/proc/mounts")
	if err != nil {
		return nil
	}
	defer f.Close()

	ignoreFS := map[string]bool{
		"proc": true, "sysfs": true, "tmpfs": true, "devtmpfs": true, "devpts": true,
		"cgroup": true, "cgroup2": true, "overlay": true, "squashfs": true,
		"debugfs": true, "tracefs": true, "pstore": true, "securityfs": true,
		"fusectl": true, "mqueue": true, "hugetlbfs": true, "configfs": true,
		"binfmt_misc": true, "autofs": true, "rpc_pipefs": true, "nsfs": true,
		"selinuxfs": true, "bpf": true, "ramfs": true,
	}

	seen := map[string]bool{}
	var out []types.DiskInfo
	sc := bufio.NewScanner(f)
	for sc.Scan() {
		fields := strings.Fields(sc.Text())
		if len(fields) < 3 {
			continue
		}
		dev, mount, fstype := fields[0], fields[1], fields[2]
		if ignoreFS[fstype] || seen[mount] {
			continue
		}
		if strings.HasPrefix(mount, "/proc") || strings.HasPrefix(mount, "/sys") || strings.HasPrefix(mount, "/dev") || strings.HasPrefix(mount, "/run") || strings.HasPrefix(mount, "/var/lib/docker") {
			continue
		}
		if !strings.HasPrefix(dev, "/dev/") && !strings.Contains(fstype, "nfs") && !strings.Contains(fstype, "cifs") {
			continue
		}
		seen[mount] = true

		var st syscall.Statfs_t
		if err := syscall.Statfs(mount, &st); err != nil {
			continue
		}
		if st.Blocks == 0 {
			continue
		}
		totalBytes := float64(st.Blocks) * float64(st.Bsize)
		freeBytes := float64(st.Bavail) * float64(st.Bsize)
		usedBytes := totalBytes - (float64(st.Bfree) * float64(st.Bsize))
		if usedBytes < 0 {
			usedBytes = 0
		}
		availTotal := usedBytes + freeBytes
		var pct float64
		if availTotal > 0 {
			pct = usedBytes / availTotal * 100.0
		}
		out = append(out, types.DiskInfo{
			Mount:       mount,
			Device:      dev,
			FSType:      fstype,
			TotalGB:     round2(totalBytes / 1073741824.0),
			UsedGB:      round2(usedBytes / 1073741824.0),
			FreeGB:      round2(freeBytes / 1073741824.0),
			UsedPercent: round2(pct),
		})
	}
	return out
}

func readUptimeSeconds() uint64 {
	b, err := os.ReadFile("/proc/uptime")
	if err != nil {
		return 0
	}
	fields := strings.Fields(string(b))
	if len(fields) == 0 {
		return 0
	}
	sec, err := strconv.ParseFloat(fields[0], 64)
	if err != nil {
		return 0
	}
	return uint64(sec)
}

func readOSName() string {
	b, err := os.ReadFile("/etc/os-release")
	if err != nil {
		return "Linux"
	}
	for _, line := range strings.Split(string(b), "\n") {
		if strings.HasPrefix(line, "PRETTY_NAME=") {
			return strings.Trim(strings.TrimPrefix(line, "PRETTY_NAME="), "\"'")
		}
	}
	return "Linux"
}

func readTempC() (float64, bool) {
	matches, _ := filepath.Glob("/sys/class/thermal/thermal_zone*/temp")
	var maxT float64
	found := false
	for _, m := range matches {
		b, err := os.ReadFile(m)
		if err != nil {
			continue
		}
		v, err := strconv.ParseFloat(strings.TrimSpace(string(b)), 64)
		if err != nil {
			continue
		}
		if v > 200 {
			v = v / 1000.0
		}
		if v > 0 && v < 130 && v > maxT {
			maxT = v
			found = true
		}
	}
	return round2(maxT), found
}

func primaryIPv4() string {
	conn, err := net.DialTimeout("udp", "8.8.8.8:80", 200*time.Millisecond)
	if err == nil {
		defer conn.Close()
		if addr, ok := conn.LocalAddr().(*net.UDPAddr); ok && addr.IP != nil {
			return addr.IP.String()
		}
	}
	addrs, err := net.InterfaceAddrs()
	if err != nil {
		return ""
	}
	for _, a := range addrs {
		if ipn, ok := a.(*net.IPNet); ok && !ipn.IP.IsLoopback() {
			if v4 := ipn.IP.To4(); v4 != nil {
				return v4.String()
			}
		}
	}
	return ""
}

func (c *Collector) collectTopProcesses(limit int) []types.ProcessInfo {
	ctx, cancel := context.WithTimeout(context.Background(), 3*time.Second)
	defer cancel()
	cmd := exec.CommandContext(ctx, "ps", "-eo", "pid,comm,pcpu,pmem,rss", "--no-headers")
	rawOut, err := cmd.Output()
	if err != nil {
		return nil
	}
	var all []types.ProcessInfo
	for _, line := range strings.Split(string(rawOut), "\n") {
		fields := strings.Fields(strings.TrimSpace(line))
		if len(fields) < 5 {
			continue
		}
		n := len(fields)
		pid, err1 := strconv.ParseUint(fields[0], 10, 64)
		cpu, err2 := strconv.ParseFloat(fields[n-3], 64)
		memPct, err3 := strconv.ParseFloat(fields[n-2], 64)
		rssKB, err4 := strconv.ParseFloat(fields[n-1], 64)
		if err1 != nil || err2 != nil || err3 != nil || err4 != nil {
			continue
		}
		name := strings.Join(fields[1:n-3], " ")
		all = append(all, types.ProcessInfo{
			PID:    pid,
			Name:   name,
			CPUPct: round2(cpu),
			MemPct: round2(memPct),
			MemMB:  round2(rssKB / 1024.0),
		})
	}
	out := selectTopProcesses(all, limit)
	c.fillProcDiskIO(out)
	return out
}

// อ่าน/เขียน Disk ต่อ process (MB/s) จาก delta ของ /proc/<pid>/io (read_bytes + write_bytes) เทียบรอบก่อน
func (c *Collector) fillProcDiskIO(procs []types.ProcessInfo) {
	now := time.Now()
	cur := map[uint64]uint64{}
	for _, p := range procs {
		if b, ok := readProcIOBytes(p.PID); ok {
			cur[p.PID] = b
		}
	}
	dt := now.Sub(c.prevProcIOAt).Seconds()
	if c.prevProcIO != nil && dt > 0 && dt < 600 {
		for i := range procs {
			b, ok := cur[procs[i].PID]
			prev, okPrev := c.prevProcIO[procs[i].PID]
			if ok && okPrev && b >= prev {
				v := round2(float64(b-prev) / 1048576.0 / dt)
				procs[i].DiskMBs = &v
			}
		}
	}
	c.prevProcIO = cur
	c.prevProcIOAt = now
}

func readProcIOBytes(pid uint64) (uint64, bool) {
	b, err := os.ReadFile("/proc/" + strconv.FormatUint(pid, 10) + "/io")
	if err != nil {
		return 0, false
	}
	var total uint64
	found := false
	for _, line := range strings.Split(string(b), "\n") {
		if strings.HasPrefix(line, "read_bytes:") || strings.HasPrefix(line, "write_bytes:") {
			v, err := strconv.ParseUint(strings.TrimSpace(line[strings.Index(line, ":")+1:]), 10, 64)
			if err == nil {
				total += v
				found = true
			}
		}
	}
	return total, found
}

// Disk Activity แบบ Task Manager: busy % = ค่าสูงสุดของ (io_ticks ที่เพิ่ม / เวลาที่ผ่านไป) ของ physical disk, อ่าน/เขียน MB/s รวม
func (c *Collector) readDiskIO() (float64, float64, float64, bool) {
	f, err := os.Open("/proc/diskstats")
	if err != nil {
		return 0, 0, 0, false
	}
	defer f.Close()

	cur := diskIOSample{ticks: map[string]uint64{}, at: time.Now()}
	sc := bufio.NewScanner(f)
	for sc.Scan() {
		fields := strings.Fields(sc.Text())
		if len(fields) < 13 || !wholeDiskRe.MatchString(fields[2]) {
			continue
		}
		rs, _ := strconv.ParseUint(fields[5], 10, 64)
		ws, _ := strconv.ParseUint(fields[9], 10, 64)
		ticks, _ := strconv.ParseUint(fields[12], 10, 64)
		cur.readSectors += rs
		cur.writeSectors += ws
		cur.ticks[fields[2]] = ticks
	}
	if len(cur.ticks) == 0 {
		return 0, 0, 0, false
	}

	prev := c.prevDiskIO
	hadPrev := c.hasPrevDiskIO
	c.prevDiskIO = cur
	c.hasPrevDiskIO = true
	if !hadPrev {
		return 0, 0, 0, false
	}
	dt := cur.at.Sub(prev.at).Seconds()
	if dt <= 0 || cur.readSectors < prev.readSectors || cur.writeSectors < prev.writeSectors {
		return 0, 0, 0, false
	}

	var busy float64
	for name, t := range cur.ticks {
		pt, ok := prev.ticks[name]
		if !ok || t < pt {
			continue
		}
		pct := float64(t-pt) / (dt * 1000.0) * 100.0
		if pct > busy {
			busy = pct
		}
	}
	busy = round2(math.Min(100, busy))
	rd := round2(float64(cur.readSectors-prev.readSectors) * 512.0 / 1048576.0 / dt)
	wr := round2(float64(cur.writeSectors-prev.writeSectors) * 512.0 / 1048576.0 / dt)
	return busy, rd, wr, true
}

func autoDetectLinuxServices() []string {
	// ค้นหา service ที่รันอยู่หรือ failed ที่เป็นระบบ/เว็บ/ฐานข้อมูล/ความปลอดภัย/Hypervisor
	ctx, cancel := context.WithTimeout(context.Background(), 4*time.Second)
	cmd := exec.CommandContext(ctx, "systemctl", "list-units", "--type=service", "--state=running,failed", "--no-pager", "--no-legend", "--plain")
	rawOut, err := cmd.Output()
	cancel()
	if err != nil {
		return nil
	}

	prefixes := []string{
		"httpd", "apache2", "nginx", "caddy", "haproxy",
		"mariadb", "mysqld", "mysql", "postgresql", "redis", "valkey", "memcached",
		"php-fpm", "php", "docker", "podman", "containerd",
		"smartdata-ai", "firewalld", "fail2ban", "ufw", "sshd", "ssh",
		"pve-cluster", "pvedaemon", "pveproxy", "pvestatd", "corosync",
		"tomcat", "minio", "postfix", "dovecot", "smb", "nmb", "smbd", "vsftpd",
		"zabbix-agent", "node_exporter", "grafana", "prometheus", "pm2", "litellm", "ollama", "vllm",
	}

	seen := map[string]bool{}
	var out []string
	for _, line := range strings.Split(string(rawOut), "\n") {
		fields := strings.Fields(strings.TrimSpace(line))
		if len(fields) == 0 {
			continue
		}
		unit := strings.TrimSuffix(fields[0], ".service")
		low := strings.ToLower(unit)
		if unit == "" || unit == "smartdata-agent" || seen[unit] {
			continue
		}
		for _, p := range prefixes {
			if low == p || strings.HasPrefix(low, p+"-") || strings.HasPrefix(low, p+"@") || strings.HasPrefix(low, p+".") || (len(p) >= 3 && strings.HasPrefix(low, p)) {
				seen[unit] = true
				out = append(out, unit)
				break
			}
		}
	}
	return out
}

func collectSystemdServices(names []string) []types.ServiceInfo {
	var out []types.ServiceInfo
	for _, raw := range names {
		name := strings.TrimSpace(raw)
		if name == "" {
			continue
		}
		ctx, cancel := context.WithTimeout(context.Background(), 3*time.Second)
		cmd := exec.CommandContext(ctx, "systemctl", "show", name, "--no-pager",
			"-p", "LoadState", "-p", "ActiveState", "-p", "SubState", "-p", "MainPID", "-p", "MemoryCurrent")
		rawOut, err := cmd.Output()
		cancel()

		svc := types.ServiceInfo{
			Name:        name,
			DisplayName: name,
			Type:        "systemd",
			Status:      "unknown",
			Expected:    true,
		}
		if err != nil && len(rawOut) == 0 {
			svc.Detail = "ตรวจสอบผ่าน systemctl ไม่สำเร็จ"
			out = append(out, svc)
			continue
		}

		props := map[string]string{}
		for _, line := range bytes.Split(rawOut, []byte("\n")) {
			parts := strings.SplitN(strings.TrimSpace(string(line)), "=", 2)
			if len(parts) == 2 {
				props[parts[0]] = parts[1]
			}
		}

		loadState := props["LoadState"]
		activeState := props["ActiveState"]
		subState := props["SubState"]

		if loadState == "not-found" {
			svc.Status = "unknown"
			svc.Detail = "ไม่พบ unit ในเครื่องนี้"
		} else {
			switch activeState {
			case "active":
				svc.Status = "running"
				svc.Detail = "active (" + subState + ")"
			case "activating", "reloading", "deactivating":
				svc.Status = "degraded"
				svc.Detail = activeState + " (" + subState + ")"
			default:
				svc.Status = "stopped"
				svc.Detail = activeState + " (" + subState + ")"
			}
		}

		if pid, err := strconv.ParseUint(props["MainPID"], 10, 64); err == nil && pid > 0 {
			svc.PID = pid
		}
		if memB, err := strconv.ParseUint(props["MemoryCurrent"], 10, 64); err == nil && memB > 0 && memB < (1<<60) {
			mb := round2(float64(memB) / 1048576.0)
			svc.MemoryMB = &mb
		}
		out = append(out, svc)
	}
	return out
}

func round2(v float64) float64 {
	return math.Round(v*100) / 100
}

func minU64(a, b uint64) uint64 {
	if a < b {
		return a
	}
	return b
}
