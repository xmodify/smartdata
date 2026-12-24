package main

import (
	"bytes"
	"encoding/json"
	"flag"
	"fmt"
	"log"
	"os"
	"os/signal"
	"runtime"
	"strings"
	"syscall"
	"time"

	"smartdata-agent/internal/collector"
	"smartdata-agent/internal/security"
	"smartdata-agent/internal/sender"
	"smartdata-agent/internal/sslcheck"
	"smartdata-agent/internal/types"
)

var Version = "1.3.0"

func main() {
	defaultCfg := "/etc/smartdata-agent/config.json"
	if runtime.GOOS == "windows" {
		defaultCfg = `C:\ProgramData\SmartDataAgent\config.json`
	}
	showVersion := flag.Bool("version", false, "print version and exit")
	configPath := flag.String("config", defaultCfg, "path to JSON config file")
	once := flag.Bool("once", false, "collect and send once then exit")
	flag.Parse()

	if *showVersion {
		fmt.Println(Version)
		return
	}

	cfg := loadConfig(*configPath)
	if cfg.ServerURL == "" || cfg.Token == "" {
		log.Fatal("missing server_url or token (set in config JSON or SD_AGENT_URL / SD_AGENT_TOKEN)")
	}
	if cfg.IntervalSec < 15 {
		cfg.IntervalSec = 60
	}

	col := collector.New(Version)
	secWatcher := security.NewWatcher()
	client := sender.New(cfg.ServerURL, cfg.Token, cfg.SkipTLSVerify)

	liveMode := false
	nextInterval := cfg.IntervalSec
	lastFullScan := time.Time{}

	runCycle := func() {
		doFull := !liveMode || lastFullScan.IsZero() || time.Since(lastFullScan) >= time.Duration(cfg.IntervalSec)*time.Second
		sys, metrics, disks, services, procs := col.Collect(cfg.ExpectedServices, doFull)

		var sslResults []types.SSLCheck
		var secEvents []types.SecurityEvent
		if doFull {
			sslResults = sslcheck.CheckAll(cfg.SSLDomains)
			secEvents = secWatcher.Scan()
			lastFullScan = time.Now()
		}

		payload := types.Payload{
			CollectedAt:    time.Now().Format(time.RFC3339),
			Live:           liveMode && !doFull,
			System:         sys,
			Metrics:        metrics,
			Disks:          disks,
			Services:       services,
			SSLChecks:      sslResults,
			SecurityEvents: secEvents,
			TopProcesses:   procs,
		}

		resp, err := client.Send(payload)
		if err != nil {
			log.Printf("ingest error: %v", err)
			return
		}
		if resp != nil && resp.Config != nil {
			liveMode = resp.Config.LiveMode
			if liveMode {
				nextInterval = 3
				if resp.Config.IntervalSec >= 2 && resp.Config.IntervalSec <= 10 {
					nextInterval = resp.Config.IntervalSec
				}
			} else {
				if resp.Config.IntervalSec >= 15 {
					cfg.IntervalSec = resp.Config.IntervalSec
				}
				nextInterval = cfg.IntervalSec
			}
			// อัปเดต expected_services จากเซิร์ฟเวอร์ (ว่าง = โหมด Auto-Detect)
			cfg.ExpectedServices = resp.Config.ExpectedServices
			cfg.SSLDomains = resp.Config.SSLDomains
		}
		if payload.Live {
			log.Printf("live ok (cpu=%.1f%% mem=%.1f%% disk=%.1f%% procs=%d)",
				metrics.CPUPercent, metrics.MemPercent, metrics.DiskPercent, len(procs))
		} else {
			log.Printf("reported ok (cpu=%.1f%% mem=%.1f%% disk=%.1f%% services=%d sec=%d live=%v)",
				metrics.CPUPercent, metrics.MemPercent, metrics.DiskPercent, len(services), len(secEvents), liveMode)
		}
	}

	log.Printf("smartdata-agent %s starting (target=%s interval=%ds)", Version, cfg.ServerURL, cfg.IntervalSec)
	runCycle()
	if *once {
		return
	}

	stop := make(chan os.Signal, 1)
	signal.Notify(stop, os.Interrupt, syscall.SIGTERM)

	for {
		timer := time.NewTimer(time.Duration(nextInterval) * time.Second)
		select {
		case <-stop:
			timer.Stop()
			log.Println("smartdata-agent stopped")
			return
		case <-timer.C:
			runCycle()
		}
	}
}

func loadConfig(path string) types.Config {
	var cfg types.Config
	if b, err := os.ReadFile(path); err == nil {
		// ตัด UTF-8 BOM (PowerShell 5.1 ชอบเติม BOM หน้าไฟล์ JSON)
		b = bytes.TrimPrefix(b, []byte{0xef, 0xbb, 0xbf})
		if err := json.Unmarshal(b, &cfg); err != nil {
			log.Printf("config parse warning (%s): %v", path, err)
		}
	}
	if v := strings.TrimSpace(os.Getenv("SD_AGENT_URL")); v != "" {
		cfg.ServerURL = v
	}
	if v := strings.TrimSpace(os.Getenv("SD_AGENT_TOKEN")); v != "" {
		cfg.Token = v
	}
	if v := strings.TrimSpace(os.Getenv("SD_AGENT_SERVICES")); v != "" {
		cfg.ExpectedServices = splitCSV(v)
	}
	if v := strings.TrimSpace(os.Getenv("SD_AGENT_SSL_DOMAINS")); v != "" {
		cfg.SSLDomains = splitCSV(v)
	}
	if strings.EqualFold(os.Getenv("SD_AGENT_SKIP_TLS_VERIFY"), "true") {
		cfg.SkipTLSVerify = true
	}
	return cfg
}

func splitCSV(raw string) []string {
	var out []string
	for _, s := range strings.Split(raw, ",") {
		s = strings.TrimSpace(s)
		if s != "" {
			out = append(out, s)
		}
	}
	return out
}
