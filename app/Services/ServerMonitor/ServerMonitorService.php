<?php

namespace App\Services\ServerMonitor;

use App\Models\ServerAlert;
use App\Models\ServerHost;
use App\Models\ServerMetricSnapshot;
use App\Models\ServerMonitorSetting;
use App\Models\ServerSecurityEvent;
use App\Models\ServerService;
use App\Models\User;
use App\Services\MophAlertService;
use App\Services\PermissionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ServerMonitorService
{
    /** ช่วงส่งข้อมูลโหมด Live (วินาที) — Agent รับค่า 2–10 จาก config ที่ตอบกลับ ไม่ต้อง build Agent ใหม่ */
    public const LIVE_INTERVAL_SEC = 5;

    /** ตอนผิดปกติค้าง: บันทึก server_metric_snapshots จุดแรกทันที แล้วทุกกี่นาที (กันตารางโตเร็ว) */
    public const ABNORMAL_SNAPSHOT_MINUTES = 5;

    public function getSettings(): array
    {
        return ServerMonitorSetting::getAll();
    }

    public function updateSettings(array $data): void
    {
        foreach (ServerMonitorSetting::DEFAULTS as $key => $default) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if (is_bool($value)) {
                $value = $value ? 'Y' : 'N';
            }
            ServerMonitorSetting::updateOrCreate(
                ['setting_key' => $key],
                ['setting_value' => trim((string) ($value ?? ''))]
            );
        }
    }

    /**
     * ออก Agent Token ใหม่ (บันทึกเฉพาะ SHA-256 hash — คืน plaintext ครั้งเดียวเท่านั้น)
     */
    public function generateTokenForHost(ServerHost $host): string
    {
        $plain = 'sdm_' . Str::random(48);
        $host->forceFill([
            'token_hash' => hash('sha256', $plain),
            'token_prefix' => substr($plain, 0, 12),
        ])->save();

        return $plain;
    }

    public function buildInstallCommand(ServerHost $host, string $plainToken): string
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $services = implode(',', $host->expected_services ?: []);
        $ssl = implode(',', $host->ssl_domains ?: []);

        if ($host->os_type === 'windows') {
            $svcPart = $services !== '' ? " -Services '{$services}'" : '';
            $sslPart = $ssl !== '' ? " -SslDomains '{$ssl}'" : '';
            return "powershell -NoProfile -ExecutionPolicy Bypass -Command \"Set-Location ([IO.Path]::GetTempPath()); "
                . "Invoke-WebRequest -Uri '{$baseUrl}/api/server-monitor/agent/install-ps1' -Headers @{Authorization='Bearer {$plainToken}'} -OutFile 'install-sd-agent.ps1'; "
                . ".\\install-sd-agent.ps1 -Url '{$baseUrl}' -Token '{$plainToken}'{$svcPart}{$sslPart}; "
                . "Remove-Item 'install-sd-agent.ps1' -ErrorAction SilentlyContinue\"";
        }

        $svcPart = $services !== '' ? " \\\n  --services " . escapeshellarg($services) : '';
        $sslPart = $ssl !== '' ? " \\\n  --ssl " . escapeshellarg($ssl) : '';
        return "curl -fsSL -H 'Authorization: Bearer {$plainToken}' '{$baseUrl}/api/server-monitor/agent/install-sh' -o /tmp/install-sd-agent.sh && \\\n"
            . "  sudo bash /tmp/install-sd-agent.sh \\\n"
            . "  --url " . escapeshellarg($baseUrl) . " \\\n"
            . "  --token " . escapeshellarg($plainToken) . $svcPart . $sslPart
            . "; rm -f /tmp/install-sd-agent.sh";
    }

    public function buildRotateTokenCommand(ServerHost $host, string $plainToken): string
    {
        if ($host->os_type === 'windows') {
            $psToken = str_replace("'", "''", $plainToken);
            return "\$p='C:\\ProgramData\\SmartDataAgent\\config.json'; "
                . "\$c=Get-Content \$p -Raw | ConvertFrom-Json; "
                . "\$c.token='{$psToken}'; "
                . "[IO.File]::WriteAllText(\$p, (\$c | ConvertTo-Json -Depth 5), [Text.UTF8Encoding]::new(\$false)); "
                . "Stop-ScheduledTask SmartDataServerAgent -ErrorAction SilentlyContinue; "
                . "Stop-Process -Name smartdata-agent -Force -ErrorAction SilentlyContinue; "
                . "Start-Sleep 1; Start-ScheduledTask SmartDataServerAgent";
        }

        $sedToken = str_replace("'", "'\\''", addcslashes($plainToken, '\\&/'));
        return "sudo sed -i 's/\"token\":[[:space:]]*\"[^\"]*\"/\"token\": \"{$sedToken}\"/' /etc/smartdata-agent/config.json && "
            . "sudo systemctl restart smartdata-agent";
    }

    public function touchLiveWatch(ServerHost $host): void
    {
        Cache::put("srv_mon_live_watch_{$host->id}", 1, now()->addSeconds(30));
    }

    public function isLiveWatched(ServerHost $host): bool
    {
        return Cache::has("srv_mon_live_watch_{$host->id}");
    }

    public function getLiveState(ServerHost $host): array
    {
        return [
            'live_mode' => $this->isLiveWatched($host),
            'live_points' => Cache::get("srv_mon_live_buf_{$host->id}", []),
            'top_processes' => Cache::get("srv_mon_live_procs_{$host->id}", []),
        ];
    }

    protected function pushLiveCache(ServerHost $host, array $point, array $topProcesses): void
    {
        $bufKey = "srv_mon_live_buf_{$host->id}";
        $buf = Cache::get($bufKey, []);
        if (!is_array($buf)) {
            $buf = [];
        }
        $buf[] = $point;
        if (count($buf) > 60) {
            $buf = array_slice($buf, -60);
        }
        Cache::put($bufKey, $buf, now()->addMinutes(5));

        if (!empty($topProcesses)) {
            $cleanProcs = [];
            // รองรับชุดรวม Top 10 RAM + Top 10 CPU จาก Agent v1.3.1+ (ไม่ซ้ำ สูงสุด 20 แถว)
            foreach (array_slice($topProcesses, 0, 20) as $p) {
                if (!is_array($p)) {
                    continue;
                }
                $cleanProcs[] = [
                    'pid' => (int) ($p['pid'] ?? 0),
                    'name' => Str::limit(trim((string) ($p['name'] ?? '')), 80, ''),
                    'cpu_percent' => round(max(0, (float) ($p['cpu_percent'] ?? 0)), 2),
                    'mem_percent' => round(max(0, min(100, (float) ($p['mem_percent'] ?? 0))), 2),
                    'mem_mb' => round(max(0, (float) ($p['mem_mb'] ?? 0)), 1),
                    'disk_mbs' => isset($p['disk_mbs']) ? round(max(0, (float) $p['disk_mbs']), 2) : null,
                ];
            }
            Cache::put("srv_mon_live_procs_{$host->id}", $cleanProcs, now()->addMinutes(5));
        }
    }

    /**
     * รับ payload จาก Go Agent แล้วบันทึกข้อมูล + ตรวจเงื่อนไข Alert
     * - โหมด Live (Task Manager / htop): เก็บลง Cache เท่านั้น ไม่เพิ่มแถวใน DB
     * - โหมดปกติ (แบบ B): อัปเดต latest_metrics เสมอ และ insert snapshot ลง DB เฉพาะตอนผิดปกติ / เปลี่ยนสถานะ / สรุปชั่วโมงละ 1 จุด
     */
    public function ingest(ServerHost $host, array $payload): array
    {
        $now = now();
        $collectedAt = $now;
        if (!empty($payload['collected_at'])) {
            try {
                $parsed = Carbon::parse($payload['collected_at']);
                if (abs($parsed->diffInMinutes($now)) <= 60) {
                    $collectedAt = $parsed;
                }
            } catch (\Throwable $e) {
                $collectedAt = $now;
            }
        }

        $isLiveFrame = (bool) ($payload['live'] ?? false);
        $sys = is_array($payload['system'] ?? null) ? $payload['system'] : [];
        $metrics = is_array($payload['metrics'] ?? null) ? $payload['metrics'] : [];
        $disks = is_array($payload['disks'] ?? null) ? array_slice($payload['disks'], 0, 30) : [];
        $services = is_array($payload['services'] ?? null) ? array_slice($payload['services'], 0, 60) : [];
        $sslChecks = is_array($payload['ssl_checks'] ?? null) ? array_slice($payload['ssl_checks'], 0, 30) : [];
        $securityEvents = is_array($payload['security_events'] ?? null) ? array_slice($payload['security_events'], 0, 100) : [];
        $topProcesses = is_array($payload['top_processes'] ?? null) ? $payload['top_processes'] : [];

        // หา % disk สูงสุดของแต่ละ mount สำคัญ เพื่อให้เห็นทันทีเมื่อ /var หรือ / เต็ม
        $maxDiskPercent = (float) ($metrics['disk_percent'] ?? 0);
        $primaryDiskUsedGb = (float) ($metrics['disk_used_gb'] ?? 0);
        $primaryDiskTotalGb = (float) ($metrics['disk_total_gb'] ?? 0);
        $worstMount = $metrics['disk_mount'] ?? '/';
        foreach ($disks as $d) {
            if (!is_array($d)) {
                continue;
            }
            $pct = (float) ($d['used_percent'] ?? 0);
            if ($pct > $maxDiskPercent) {
                $maxDiskPercent = $pct;
                $worstMount = (string) ($d['mount'] ?? '/');
            }
            if (($d['mount'] ?? '') === '/' && $primaryDiskTotalGb <= 0) {
                $primaryDiskUsedGb = (float) ($d['used_gb'] ?? 0);
                $primaryDiskTotalGb = (float) ($d['total_gb'] ?? 0);
            }
        }

        $cpuPercent = $this->clampPercent($metrics['cpu_percent'] ?? 0);
        $memPercent = $this->clampPercent($metrics['mem_percent'] ?? 0);
        $diskPercent = $this->clampPercent($maxDiskPercent);
        $memUsedMb = max(0, (int) ($metrics['mem_used_mb'] ?? 0));
        $memTotalMb = max(0, (int) ($metrics['mem_total_mb'] ?? 0));
        $swapPercent = isset($metrics['swap_percent']) ? $this->clampPercent($metrics['swap_percent']) : null;
        $load1m = $this->nullableFloat($metrics['load_1m'] ?? null);
        $load5m = $this->nullableFloat($metrics['load_5m'] ?? null);
        $load15m = $this->nullableFloat($metrics['load_15m'] ?? null);
        $netRx = $this->nullableFloat($metrics['net_rx_kbps'] ?? null);
        $netTx = $this->nullableFloat($metrics['net_tx_kbps'] ?? null);
        $tempC = $this->nullableFloat($metrics['temp_c'] ?? null);
        // Disk Activity (Agent v1.3.0+): % เวลาที่ Disk ทำงาน + อ่าน/เขียน MB/s
        $ioBusy = isset($metrics['disk_busy_percent']) ? $this->clampPercent($metrics['disk_busy_percent']) : null;
        $ioRead = isset($metrics['disk_read_mbs']) ? max(0, (float) $this->nullableFloat($metrics['disk_read_mbs'])) : null;
        $ioWrite = isset($metrics['disk_write_mbs']) ? max(0, (float) $this->nullableFloat($metrics['disk_write_mbs'])) : null;

        // เก็บ Live ring buffer + Top Processes ลง Cache เสมอ (ไม่ลง DB!)
        $this->pushLiveCache($host, [
            't' => $collectedAt->toIso8601String(),
            'label' => $collectedAt->format('H:i:s'),
            'cpu' => $cpuPercent,
            'mem' => $memPercent,
            'disk' => $diskPercent,
            'load' => $load1m,
            'rx' => $netRx,
            'tx' => $netTx,
            'io' => $ioBusy,
            'io_read' => $ioRead,
            'io_write' => $ioWrite,
        ], $topProcesses);

        // อัปเดต latest_metrics แถวเดิมบน server_hosts (UPDATE ทับ ไม่เพิ่มแถว)
        $prevStatus = (string) $host->status;
        $host->fill([
            'os_name' => !empty($sys['os_name']) ? Str::limit((string) $sys['os_name'], 120, '') : $host->os_name,
            'hostname' => !empty($sys['hostname']) ? Str::limit((string) $sys['hostname'], 150, '') : $host->hostname,
            'ip_address' => !empty($sys['ip_address']) ? Str::limit((string) $sys['ip_address'], 64, '') : $host->ip_address,
            'agent_version' => !empty($sys['agent_version']) ? Str::limit((string) $sys['agent_version'], 40, '') : $host->agent_version,
            'uptime_seconds' => isset($sys['uptime_seconds']) ? max(0, (int) $sys['uptime_seconds']) : $host->uptime_seconds,
            'last_seen_at' => $now,
            'latest_metrics' => [
                'cpu_percent' => $cpuPercent,
                'mem_percent' => $memPercent,
                'mem_used_mb' => $memUsedMb,
                'mem_total_mb' => $memTotalMb,
                'swap_percent' => $swapPercent,
                'disk_percent' => $diskPercent,
                'disk_mount' => $worstMount,
                'disk_used_gb' => max(0, $primaryDiskUsedGb),
                'disk_total_gb' => max(0, $primaryDiskTotalGb),
                'load_1m' => $load1m,
                'load_5m' => $load5m,
                'load_15m' => $load15m,
                'net_rx_kbps' => $netRx,
                'net_tx_kbps' => $netTx,
                'temp_c' => $tempC,
                'disk_busy_percent' => $ioBusy,
                'disk_read_mbs' => $ioRead,
                'disk_write_mbs' => $ioWrite,
                'disks' => $disks,
            ],
        ])->save();

        // ถ้าเป็น Live frame (ส่งทุก 5 วินาทีตอนแอดมินเปิดดูแท็บปัจจุบัน) → จบแค่นี้ ไม่เขียน snapshot ลง DB!
        if ($isLiveFrame) {
            $liveWatched = $this->isLiveWatched($host);
            return [
                'ok' => true,
                'server_time' => $now->toIso8601String(),
                'config' => [
                    'live_mode' => $liveWatched,
                    'interval_sec' => $liveWatched ? self::LIVE_INTERVAL_SEC : 60,
                    'expected_services' => $host->expected_services ?: [],
                    'ssl_domains' => $host->ssl_domains ?: [],
                ],
            ];
        }

        // สถิติรายนาที (Cache) / รายชั่วโมง / Disk รายวัน — ไม่ให้ความผิดพลาดตรงนี้ทำให้การรับข้อมูลหลักล้ม
        try {
            $history = app(ServerMonitorHistoryService::class);
            $point = [
                'cpu' => $cpuPercent,
                'mem' => $memPercent,
                'disk' => $diskPercent,
                'load' => $load1m,
                'rx' => $netRx,
                'tx' => $netTx,
                'temp' => $tempC,
                'io_busy' => $ioBusy,
                'io_read' => $ioRead,
                'io_write' => $ioWrite,
            ];
            $history->pushMinutePoint($host, $now, $point);
            $history->recordHourly($host, $now, $point);
            $history->recordDisks($host, $now, $disks, [
                'mount' => $metrics['disk_mount'] ?? '/',
                'used_gb' => $primaryDiskUsedGb,
                'total_gb' => $primaryDiskTotalGb,
                'used_percent' => $metrics['disk_percent'] ?? 0,
            ]);
        } catch (\Throwable $e) {
            Log::warning('ServerMonitor: บันทึกสถิติรายชั่วโมง/Disk ไม่สำเร็จ - ' . $e->getMessage());
        }

        // สร้าง snapshot object ชั่วคราวไว้ประเมิน Alert (จะ insert ลง DB เฉพาะเมื่อผิดปกติ / เปลี่ยนสถานะ / ครบ 1 ชม.)
        $snapshotAttrs = [
            'host_id' => $host->id,
            'collected_at' => $collectedAt,
            'cpu_percent' => $cpuPercent,
            'load_1m' => $load1m,
            'load_5m' => $load5m,
            'load_15m' => $load15m,
            'mem_percent' => $memPercent,
            'mem_used_mb' => $memUsedMb,
            'mem_total_mb' => $memTotalMb,
            'swap_percent' => $swapPercent,
            'disk_percent' => $diskPercent,
            'disk_used_gb' => max(0, $primaryDiskUsedGb),
            'disk_total_gb' => max(0, $primaryDiskTotalGb),
            'net_rx_kbps' => $netRx,
            'net_tx_kbps' => $netTx,
            'temp_c' => $tempC,
            'disks_json' => $disks ?: null,
            'raw_extra' => is_array($payload['extra'] ?? null) ? $payload['extra'] : null,
        ];
        $snapshot = new ServerMetricSnapshot($snapshotAttrs);

        // อัปเดต Services (systemd / windows / process / port)
        $hasAbnormalService = false;
        $expectedSet = array_map('strtolower', $host->expected_services ?: []);
        foreach ($services as $svc) {
            if (!is_array($svc) || empty($svc['name'])) {
                continue;
            }
            $name = Str::limit(trim((string) $svc['name']), 120, '');
            $type = in_array($svc['type'] ?? 'systemd', ['systemd', 'windows', 'process', 'port', 'ssl'], true)
                ? $svc['type']
                : 'systemd';
            $status = in_array($svc['status'] ?? 'unknown', ['running', 'stopped', 'degraded', 'unknown'], true)
                ? $svc['status']
                : 'unknown';

            if (in_array($status, ['stopped', 'degraded'], true)) {
                $hasAbnormalService = true;
            }

            $existing = ServerService::where('host_id', $host->id)
                ->where('service_name', $name)
                ->where('service_type', $type)
                ->first();

            $changedAt = ($existing && $existing->status === $status)
                ? $existing->last_changed_at
                : $now;

            ServerService::updateOrCreate(
                [
                    'host_id' => $host->id,
                    'service_name' => $name,
                    'service_type' => $type,
                ],
                [
                    'display_name' => !empty($svc['display_name']) ? Str::limit((string) $svc['display_name'], 150, '') : $name,
                    'status' => $status,
                    'is_expected' => array_key_exists('expected', $svc)
                        ? (bool) $svc['expected']
                        : (empty($expectedSet) || in_array(strtolower($name), $expectedSet, true)),
                    'detail' => isset($svc['detail']) ? Str::limit((string) $svc['detail'], 255, '') : null,
                    'memory_mb' => $this->nullableFloat($svc['memory_mb'] ?? null),
                    'pid' => isset($svc['pid']) && (int) $svc['pid'] > 0 ? (int) $svc['pid'] : null,
                    'last_changed_at' => $changedAt,
                    'checked_at' => $now,
                ]
            );
        }

        // อัปเดต SSL Certificate Expiry checks
        $settings = $this->getSettings();
        $sslWarn = max(1, (int) ($settings['ssl_warn_days'] ?? 30));
        $sslCrit = max(1, (int) ($settings['ssl_crit_days'] ?? 7));

        foreach ($sslChecks as $ssl) {
            if (!is_array($ssl) || empty($ssl['domain'])) {
                continue;
            }
            $domain = Str::limit(trim((string) $ssl['domain']), 120, '');
            $days = isset($ssl['days_remaining']) ? (int) $ssl['days_remaining'] : null;
            $ok = (bool) ($ssl['ok'] ?? ($days !== null && $days > 0));
            $status = 'running';
            if (!$ok || ($days !== null && $days <= 0)) {
                $status = 'expired';
                $hasAbnormalService = true;
            } elseif ($days !== null && $days <= $sslWarn) {
                $status = 'expiring';
                $hasAbnormalService = true;
            }
            $detail = isset($ssl['error']) && $ssl['error'] !== ''
                ? Str::limit((string) $ssl['error'], 255, '')
                : ($days !== null
                    ? "เหลือ {$days} วัน" . (!empty($ssl['expires_at']) ? ' (' . $this->safeThaiDate($ssl['expires_at']) . ')' : '')
                    : 'ตรวจสอบแล้ว');

            ServerService::updateOrCreate(
                [
                    'host_id' => $host->id,
                    'service_name' => $domain,
                    'service_type' => 'ssl',
                ],
                [
                    'display_name' => "SSL: {$domain}",
                    'status' => $status,
                    'is_expected' => true,
                    'detail' => $detail,
                    'days_remaining' => $days,
                    'last_changed_at' => $now,
                    'checked_at' => $now,
                ]
            );
        }

        // อัปเดต Security Events (dedupe ราย 1 ชั่วโมง เพื่อกันตารางบวมเวลาโดนสแกน)
        $newAlertableSecurity = [];
        foreach ($securityEvents as $evt) {
            if (!is_array($evt) || empty($evt['event_type'])) {
                continue;
            }
            $type = Str::limit(preg_replace('/[^a-zA-Z0-9_.\-]/', '', (string) $evt['event_type']), 60, '');
            if ($type === '') {
                continue;
            }
            $severity = in_array($evt['severity'] ?? 'warning', ['info', 'warning', 'high', 'critical'], true)
                ? $evt['severity']
                : 'warning';
            $sourceIp = !empty($evt['source_ip']) ? Str::limit(trim((string) $evt['source_ip']), 64, '') : null;
            $account = !empty($evt['target_account']) ? Str::limit(trim((string) $evt['target_account']), 100, '') : null;
            $hitCount = max(1, (int) ($evt['hit_count'] ?? 1));
            $summary = Str::limit(trim((string) ($evt['summary'] ?? ServerSecurityEvent::eventTypeLabel($type))), 255, '');
            $dedupeKey = hash('sha256', "{$host->id}|{$type}|" . ($sourceIp ?? '') . '|' . ($account ?? '') . '|' . $now->format('YmdH'));

            $existingEvt = ServerSecurityEvent::where('host_id', $host->id)
                ->where('dedupe_key', $dedupeKey)
                ->first();

            if ($existingEvt) {
                $existingEvt->hit_count += $hitCount;
                $existingEvt->last_seen_at = $now;
                $existingEvt->summary = $summary;
                $existingEvt->severity = $this->maxSeverity($existingEvt->severity, $severity);
                if (!empty($evt['meta']) && is_array($evt['meta'])) {
                    $existingEvt->meta_json = $evt['meta'];
                }
                $existingEvt->save();
                $savedEvt = $existingEvt;
            } else {
                $savedEvt = ServerSecurityEvent::create([
                    'host_id' => $host->id,
                    'event_type' => $type,
                    'severity' => $severity,
                    'source_ip' => $sourceIp,
                    'target_account' => $account,
                    'summary' => $summary,
                    'hit_count' => $hitCount,
                    'dedupe_key' => $dedupeKey,
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                    'meta_json' => is_array($evt['meta'] ?? null) ? $evt['meta'] : null,
                ]);
            }

            // ยกระดับ SSH fail เป็น brute force เมื่อเกินเกณฑ์ในชั่วโมงนั้น
            $sshCrit = max(1, (int) ($settings['ssh_fail_crit'] ?? 15));
            $sshWarn = max(1, (int) ($settings['ssh_fail_warn'] ?? 5));
            if ($type === 'ssh_failed_login') {
                if ($savedEvt->hit_count >= $sshCrit) {
                    $savedEvt->event_type = 'ssh_brute_force';
                    $savedEvt->severity = 'high';
                    $savedEvt->summary = "พบความพยายาม Login SSH ล้มเหลว {$savedEvt->hit_count} ครั้ง" . ($sourceIp ? " จาก {$sourceIp}" : '');
                    $savedEvt->save();
                } elseif ($savedEvt->hit_count >= $sshWarn && $savedEvt->severity === 'info') {
                    $savedEvt->severity = 'warning';
                    $savedEvt->save();
                }
            }

            if (in_array($savedEvt->severity, ['high', 'critical'], true)) {
                $newAlertableSecurity[] = $savedEvt;
            }
        }

        // ปิด Alert offline ถ้าเครื่องกลับมาส่งข้อมูลได้แล้ว
        $this->resolveAlert($host, "host_offline:{$host->id}");

        // ตรวจกฎ Alert ทั้งหมด
        $this->evaluateHost($host, $snapshot, $newAlertableSecurity, $settings, $sslCrit, $sslWarn);

        // แบบ B: บันทึก server_metric_snapshots เฉพาะเมื่อ (1) ผิดปกติ — จุดแรกทันที แล้วทุก 5 นาที
        // (2) เปลี่ยนสถานะ — ทันทีเสมอ (3) ครบ 1 ชม. หรือ (4) จุดแรกสุดของเครื่อง
        $isAbnormalMetric = $cpuPercent >= (float) ($settings['cpu_warn'] ?? 80)
            || $memPercent >= (float) ($settings['mem_warn'] ?? 85)
            || $diskPercent >= (float) ($settings['disk_warn'] ?? 85);
        $isAbnormal = $isAbnormalMetric || $hasAbnormalService || !empty($newAlertableSecurity);
        $statusChanged = $prevStatus !== $host->status;
        $hourlyKey = "srv_mon_hourly_{$host->id}";
        $isHourlyDue = Cache::add($hourlyKey, $now->timestamp, now()->addHour());
        // TTL ลด 10 วิ ให้ตรงรอบ Agent (ส่งทุก 60 วิ) → ได้จุดทุก 5 นาทีพอดี ไม่เลื่อนเป็น 6 นาที
        $isAbnormalDue = $isAbnormal && Cache::add(
            "srv_mon_abn_snap_{$host->id}",
            $now->timestamp,
            now()->addSeconds(self::ABNORMAL_SNAPSHOT_MINUTES * 60 - 10)
        );

        if ($isAbnormalDue || $statusChanged || $isHourlyDue) {
            ServerMetricSnapshot::create($snapshotAttrs);
            if ($isAbnormalDue || $statusChanged) {
                Cache::put($hourlyKey, $now->timestamp, now()->addHour());
            }
        }

        $liveWatched = $this->isLiveWatched($host);
        return [
            'ok' => true,
            'server_time' => $now->toIso8601String(),
            'config' => [
                'live_mode' => $liveWatched,
                'interval_sec' => $liveWatched ? self::LIVE_INTERVAL_SEC : 60,
                'expected_services' => $host->expected_services ?: [],
                'ssl_domains' => $host->ssl_domains ?: [],
            ],
        ];
    }

    /**
     * ประเมินกฎ Alert จาก snapshot, services, SSL, security events
     */
    protected function evaluateHost(
        ServerHost $host,
        ServerMetricSnapshot $snapshot,
        array $highSecurityEvents,
        array $settings,
        int $sslCrit,
        int $sslWarn
    ): void {
        $sustainedNeeded = max(1, (int) ($settings['sustained_checks'] ?? 3));

        // 1. CPU / RAM / Disk (ใช้ sustained counter กัน spike ชั่วคราว)
        $this->evaluateThreshold(
            $host,
            'cpu_high',
            'CPU ใช้งานสูง',
            $snapshot->cpu_percent,
            (float) ($settings['cpu_warn'] ?? 80),
            (float) ($settings['cpu_crit'] ?? 95),
            '%',
            $sustainedNeeded
        );
        $this->evaluateThreshold(
            $host,
            'mem_high',
            'RAM ใช้งานสูง',
            $snapshot->mem_percent,
            (float) ($settings['mem_warn'] ?? 85),
            (float) ($settings['mem_crit'] ?? 95),
            '%',
            $sustainedNeeded
        );
        $mount = (string) ($host->latest_metrics['disk_mount'] ?? '/');
        $this->evaluateThreshold(
            $host,
            'disk_high',
            "พื้นที่ Disk ({$mount}) ใกล้เต็ม",
            $snapshot->disk_percent,
            (float) ($settings['disk_warn'] ?? 85),
            (float) ($settings['disk_crit'] ?? 95),
            '%',
            1 // Disk เต็มแจ้งได้ทันทีไม่ต้องรอนาน
        );

        // 2. Services ที่ต้องรันอยู่ตลอด
        $services = ServerService::where('host_id', $host->id)->get();
        foreach ($services as $svc) {
            if ($svc->service_type === 'ssl') {
                $key = "ssl_expiry:{$host->id}:{$svc->service_name}";
                if ($svc->status === 'expired' || ($svc->days_remaining !== null && $svc->days_remaining <= $sslCrit)) {
                    $label = $svc->days_remaining !== null && $svc->days_remaining > 0
                        ? "เหลือ {$svc->days_remaining} วัน"
                        : 'หมดอายุแล้ว/ตรวจสอบไม่ผ่าน';
                    $this->triggerAlert(
                        $host,
                        'ssl_expiry',
                        $key,
                        'critical',
                        "SSL Certificate {$svc->service_name} ใกล้หมดอายุ",
                        "โดเมน {$svc->service_name} บนเครื่อง {$host->name}: {$label}",
                        $label
                    );
                } elseif ($svc->status === 'expiring' || ($svc->days_remaining !== null && $svc->days_remaining <= $sslWarn)) {
                    $label = "เหลือ {$svc->days_remaining} วัน";
                    $this->triggerAlert(
                        $host,
                        'ssl_expiry',
                        $key,
                        'warning',
                        "SSL Certificate {$svc->service_name} ใกล้หมดอายุ",
                        "โดเมน {$svc->service_name} บนเครื่อง {$host->name}: {$label}",
                        $label
                    );
                } else {
                    $this->resolveAlert($host, $key);
                }
                continue;
            }

            if (!$svc->is_expected) {
                continue;
            }

            $key = "service_down:{$host->id}:{$svc->service_type}:{$svc->service_name}";
            if (in_array($svc->status, ['stopped', 'degraded'], true)) {
                $this->triggerAlert(
                    $host,
                    'service_down',
                    $key,
                    'critical',
                    "Service {$svc->service_name} หยุดทำงาน",
                    "บริการ {$svc->service_name} ({$svc->service_type}) บนเครื่อง {$host->name} มีสถานะ {$svc->status}"
                        . ($svc->detail ? " — {$svc->detail}" : ''),
                    $svc->status
                );
            } elseif ($svc->status === 'running') {
                $this->resolveAlert($host, $key);
            }
        }

        // 3. Security Events ระดับ High / Critical
        foreach ($highSecurityEvents as $evt) {
            $key = "security:{$host->id}:{$evt->event_type}:" . ($evt->source_ip ?: 'local');
            $this->triggerAlert(
                $host,
                'security_' . $evt->event_type,
                $key,
                $evt->severity === 'critical' ? 'critical' : 'high',
                "แจ้งเตือนความปลอดภัย: " . ServerSecurityEvent::eventTypeLabel($evt->event_type),
                "เครื่อง {$host->name}: {$evt->summary}" . ($evt->hit_count > 1 ? " (รวม {$evt->hit_count} ครั้ง)" : ''),
                "{$evt->hit_count} ครั้ง"
            );
        }

        $this->refreshHostStatus($host);
    }

    protected function evaluateThreshold(
        ServerHost $host,
        string $ruleCode,
        string $label,
        float $value,
        float $warnAt,
        float $critAt,
        string $unit,
        int $sustainedNeeded
    ): void {
        $key = "{$ruleCode}:{$host->id}";
        $counterKey = "srv_mon_cnt_{$key}";

        if ($value >= $critAt) {
            $cnt = (int) Cache::get($counterKey, 0) + 1;
            Cache::put($counterKey, $cnt, now()->addMinutes(30));
            if ($cnt >= $sustainedNeeded) {
                $this->triggerAlert(
                    $host,
                    $ruleCode,
                    $key,
                    'critical',
                    "{$label} ({$value}{$unit})",
                    "เครื่อง {$host->name} มีค่า {$label} อยู่ที่ {$value}{$unit} (เกณฑ์ Critical ≥ {$critAt}{$unit})",
                    "{$value}{$unit}"
                );
            }
        } elseif ($value >= $warnAt) {
            $cnt = (int) Cache::get($counterKey, 0) + 1;
            Cache::put($counterKey, $cnt, now()->addMinutes(30));
            if ($cnt >= $sustainedNeeded) {
                $this->triggerAlert(
                    $host,
                    $ruleCode,
                    $key,
                    'warning',
                    "{$label} ({$value}{$unit})",
                    "เครื่อง {$host->name} มีค่า {$label} อยู่ที่ {$value}{$unit} (เกณฑ์ Warning ≥ {$warnAt}{$unit})",
                    "{$value}{$unit}"
                );
            }
        } else {
            Cache::forget($counterKey);
            $this->resolveAlert($host, $key);
        }
    }

    public function triggerAlert(
        ServerHost $host,
        string $ruleCode,
        string $alertKey,
        string $severity,
        string $title,
        string $message,
        ?string $metricValue = null
    ): ServerAlert {
        $now = now();
        $alert = ServerAlert::where('alert_key', $alertKey)
            ->whereIn('status', ['open', 'acknowledged'])
            ->latest('id')
            ->first();

        $isNew = false;
        $escalated = false;

        if (!$alert) {
            $isNew = true;
            $alert = ServerAlert::create([
                'host_id' => $host->id,
                'rule_code' => $ruleCode,
                'alert_key' => $alertKey,
                'severity' => $severity,
                'status' => 'open',
                'title' => Str::limit($title, 191, ''),
                'message' => $message,
                'metric_value' => $metricValue,
                'first_triggered_at' => $now,
                'last_triggered_at' => $now,
            ]);
        } else {
            $escalated = $this->severityRank($severity) > $this->severityRank($alert->severity);
            $alert->fill([
                'severity' => $escalated ? $severity : $alert->severity,
                'title' => Str::limit($title, 191, ''),
                'message' => $message,
                'metric_value' => $metricValue,
                'last_triggered_at' => $now,
            ])->save();
        }

        // ส่ง MOPH Alert ถ้าเป็นเคสใหม่, ยกระดับความรุนแรง, หรือเลย cooldown แล้ว (และไม่ได้ Acknowledge / Maintenance)
        $cooldown = max(5, (int) ServerMonitorSetting::getValue('cooldown_minutes', '30'));
        $shouldNotify = !$host->isInMaintenance()
            && $alert->status !== 'acknowledged'
            && (
                $isNew
                || $escalated
                || (
                    in_array($alert->severity, ['critical', 'high'], true)
                    && ($alert->last_notified_at === null || $alert->last_notified_at->lte($now->copy()->subMinutes($cooldown)))
                )
            );

        if ($shouldNotify) {
            $sent = $this->sendAlertNotification($alert, 'open');
            if ($sent) {
                $alert->forceFill([
                    'last_notified_at' => $now,
                    'notify_count' => $alert->notify_count + 1,
                    'moph_sent_ok' => true,
                ])->save();
            }
        }

        return $alert;
    }

    public function resolveAlert(ServerHost $host, string $alertKey): void
    {
        $openAlerts = ServerAlert::where('alert_key', $alertKey)
            ->whereIn('status', ['open', 'acknowledged'])
            ->get();

        foreach ($openAlerts as $alert) {
            $wasNotified = (bool) $alert->moph_sent_ok;
            $alert->forceFill([
                'status' => 'resolved',
                'resolved_at' => now(),
            ])->save();

            if ($wasNotified && !$host->isInMaintenance() && ServerMonitorSetting::getValue('notify_recovery', 'Y') === 'Y') {
                $this->sendAlertNotification($alert, 'resolved');
            }
        }
    }

    public function refreshHostStatus(ServerHost $host): void
    {
        $offlineMin = max(1, (int) ServerMonitorSetting::getValue('offline_minutes', '3'));
        if ($host->last_seen_at === null) {
            $status = 'pending';
        } elseif ($host->last_seen_at->lt(now()->subMinutes($offlineMin))) {
            $status = 'offline';
        } else {
            $openSeverities = ServerAlert::where('host_id', $host->id)
                ->where('status', 'open')
                ->pluck('severity');

            if ($openSeverities->contains('critical') || $openSeverities->contains('high')) {
                $status = 'critical';
            } elseif ($openSeverities->contains('warning')) {
                $status = 'warning';
            } else {
                $status = 'online';
            }
        }

        if ($host->status !== $status) {
            $host->forceFill(['status' => $status])->save();
        }
    }

    /**
     * Scheduler ทุก 1 นาที: ตรวจเครื่อง Offline + Parent-child alert suppression + ลบข้อมูลเก่า
     */
    public function checkOfflineHostsAndPrune(): array
    {
        if (!Schema::hasTable('server_hosts')) {
            return ['checked' => 0, 'offline' => 0, 'pruned' => 0];
        }

        $settings = $this->getSettings();
        $offlineMin = max(1, (int) ($settings['offline_minutes'] ?? 3));
        $cutoff = now()->subMinutes($offlineMin);

        $hosts = ServerHost::where('is_active', true)->get()->keyBy('id');
        $offlineParentIds = [];
        $offlineCount = 0;

        // Pass 1: หาเครื่องแม่ (hypervisor/physical) ที่ offline เพื่อกัน Alert ท่วมจาก VM ลูก
        foreach ($hosts as $host) {
            if ($host->parent_host_id === null && $host->last_seen_at !== null && $host->last_seen_at->lt($cutoff)) {
                $offlineParentIds[$host->id] = true;
            }
        }

        // Pass 2: ประเมิน Offline ทุกเครื่อง
        foreach ($hosts as $host) {
            if ($host->last_seen_at === null) {
                continue;
            }

            if ($host->last_seen_at->lt($cutoff)) {
                $offlineCount++;
                $host->forceFill(['status' => 'offline'])->save();

                // หากเครื่องแม่ offline อยู่แล้ว ไม่ต้องยิงแจ้งซ้ำจาก VM ลูก
                if ($host->parent_host_id !== null && isset($offlineParentIds[$host->parent_host_id])) {
                    continue;
                }

                $childNote = '';
                if ($host->parent_host_id === null) {
                    $childNames = $hosts->where('parent_host_id', $host->id)->pluck('name')->all();
                    if (!empty($childNames)) {
                        $childNote = ' (กระทบ VM/ลูก: ' . implode(', ', $childNames) . ')';
                    }
                }

                $lastSeenThai = function_exists('DateThai')
                    ? DateThai($host->last_seen_at->format('Y-m-d H:i:s'))
                    : $host->last_seen_at->format('Y-m-d H:i:s');

                $this->triggerAlert(
                    $host,
                    'host_offline',
                    "host_offline:{$host->id}",
                    'critical',
                    "เครื่อง {$host->name} ไม่ตอบสนอง (Offline)",
                    "ไม่พบข้อมูลจาก {$host->name} เกิน {$offlineMin} นาที (ล่าสุด: {$lastSeenThai}){$childNote}",
                    "Offline > {$offlineMin}m"
                );
            } else {
                $this->refreshHostStatus($host);
            }
        }

        // สรุปรายวัน + คาดการณ์ Disk เต็ม วันละครั้ง (หลัง 00:05 ให้ชั่วโมงสุดท้ายของเมื่อวานครบ)
        $rolled = 0;
        if (now()->format('H:i') >= '00:05' && Cache::add('server_monitor_rollup_' . now()->format('Ymd'), 1, now()->addDay())) {
            try {
                $rolled = app(ServerMonitorHistoryService::class)->rollupDaily();
                foreach ($hosts as $host) {
                    $this->evaluateDiskForecast($host);
                }
            } catch (\Throwable $e) {
                Log::warning('ServerMonitor: สรุปรายวัน/คาดการณ์ Disk ไม่สำเร็จ - ' . $e->getMessage());
            }
        }

        // Pruning วันละครั้งเพื่อกัน DB บวม
        $pruned = 0;
        if (Cache::add('server_monitor_daily_prune', 1, now()->addHours(20))) {
            $days = max(3, (int) ($settings['retention_days'] ?? 14));
            $pruneBefore = now()->subDays($days);
            $pruned += ServerMetricSnapshot::where('collected_at', '<', $pruneBefore)->delete();
            $pruned += ServerSecurityEvent::where('last_seen_at', '<', now()->subDays(max(30, $days * 2)))->delete();
            $pruned += ServerAlert::where('status', 'resolved')->where('resolved_at', '<', now()->subDays(90))->delete();
            $pruned += app(ServerMonitorHistoryService::class)->prune($settings);
        }

        return [
            'checked' => $hosts->count(),
            'offline' => $offlineCount,
            'pruned' => $pruned,
            'rolled' => $rolled,
        ];
    }

    /**
     * Alert คาดการณ์ Disk เต็ม (จากแนวโน้ม 30 วัน) — warning < disk_forecast_warn_days, critical < disk_forecast_crit_days
     */
    public function evaluateDiskForecast(ServerHost $host): void
    {
        $warnDays = max(1, (int) ServerMonitorSetting::getValue('disk_forecast_warn_days', '14'));
        $critDays = max(1, (int) ServerMonitorSetting::getValue('disk_forecast_crit_days', '3'));

        foreach (app(ServerMonitorHistoryService::class)->diskForecast($host) as $f) {
            $key = "disk_forecast:{$host->id}:{$f['mount']}";
            $daysLeft = $f['days_left'];
            if ($daysLeft === null || $daysLeft >= $warnDays) {
                $this->resolveAlert($host, $key);
                continue;
            }
            $severity = $daysLeft < $critDays ? 'critical' : 'warning';
            $this->triggerAlert(
                $host,
                'disk_forecast',
                $key,
                $severity,
                "Disk ({$f['mount']}) คาดว่าจะเต็มใน {$daysLeft} วัน",
                "เครื่อง {$host->name} พื้นที่ {$f['mount']} ใช้ไป {$f['used_gb']}/{$f['total_gb']} GB ({$f['used_percent']}%) "
                    . "โตเฉลี่ย {$f['growth_gb_per_day']} GB/วัน (30 วันล่าสุด) คาดว่าจะเต็มในอีก {$daysLeft} วัน",
                "{$daysLeft} วัน"
            );
        }

        $this->refreshHostStatus($host);
    }

    /**
     * รายชื่อผู้รับแบบไม่เปิดเผย CID (สำหรับแสดงบนหน้าเว็บ)
     */
    public function recipientSummary(): array
    {
        $users = $this->recipientUsers();
        $superUsername = PermissionService::superAdminUsername();

        $superCount = 0;
        $adminCount = 0;
        $names = [];
        foreach ($users as $u) {
            $isSuper = $u->username === $superUsername;
            if ($isSuper) {
                $superCount++;
            } else {
                $adminCount++;
            }
            $names[] = [
                'name' => $u->name,
                'level' => $isSuper ? 'ผู้ดูแลโปรแกรม' : 'ผู้ดูแลระบบ',
            ];
        }

        return [
            'total_count' => count($users),
            'super_admin_count' => $superCount,
            'admin_count' => $adminCount,
            'names' => $names,
        ];
    }

    /**
     * ดึง CID ผู้รับฝั่ง Backend เท่านั้น (ห้ามแสดงหน้าเว็บหรือเขียนลง Log)
     *
     * @return string[]
     */
    protected function recipientCids(): array
    {
        return $this->recipientUsers()
            ->pluck('username')
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => (bool) preg_match('/^\d{13}$/', $v))
            ->unique()
            ->values()
            ->all();
    }

    protected function recipientUsers()
    {
        $notifyAdmins = ServerMonitorSetting::getValue('notify_admins') === 'Y';
        $notifySuper = ServerMonitorSetting::getValue('notify_super_admin') === 'Y';
        $superUsername = PermissionService::superAdminUsername();

        if (!$notifyAdmins && !$notifySuper) {
            return collect();
        }

        $query = User::query()
            ->where('role', 'admin')
            ->where('active', 'Y')
            ->select(['id', 'name', 'username']);

        if (!$notifyAdmins && $notifySuper) {
            $query->where('username', $superUsername);
        } elseif ($notifyAdmins && !$notifySuper) {
            $query->where('username', '!=', $superUsername);
        }

        return $query->orderByRaw('CASE WHEN username = ? THEN 0 ELSE 1 END', [$superUsername])->get();
    }

    public function sendAlertNotification(ServerAlert $alert, string $kind = 'open'): bool
    {
        $settings = $this->getSettings();
        $isHighOrCrit = in_array($alert->severity, ['critical', 'high'], true);
        $isSecurity = str_starts_with($alert->rule_code, 'security_');

        if ($kind === 'open') {
            if ($alert->severity === 'warning' && ($settings['notify_warning'] ?? 'N') !== 'Y') {
                return false;
            }
            if ($isSecurity && ($settings['notify_security_high'] ?? 'Y') !== 'Y') {
                return false;
            }
            if ($isHighOrCrit && !$isSecurity && ($settings['notify_critical'] ?? 'Y') !== 'Y') {
                return false;
            }
        }

        $cids = $this->recipientCids();
        if (empty($cids)) {
            Log::warning('ServerMonitor: ไม่พบ CID ผู้ดูแลระบบ/ผู้ดูแลโปรแกรมที่เปิดรับแจ้งเตือน MOPH Alert');
            return false;
        }

        $host = $alert->relationLoaded('host') ? $alert->host : ServerHost::find($alert->host_id);
        $hostName = $host?->name ?? "Host #{$alert->host_id}";
        $timeStr = function_exists('DateThai') ? DateThai(now()->format('Y-m-d H:i:s')) : now()->format('Y-m-d H:i:s');

        $sevLabel = match ($alert->severity) {
            'critical' => 'วิกฤต (Critical)',
            'high' => 'ความปลอดภัยสูง (High)',
            default => 'เฝ้าระวัง (Warning)',
        };

        if ($kind === 'resolved') {
            $title = "SmartData Server Monitor: กลับมาปกติ";
            $text = "[ปกติ] {$hostName} — {$alert->title} กลับมาปกติแล้ว ({$timeStr})";
            $html = "<p><strong>สถานะ: กลับมาปกติแล้ว</strong></p>"
                . "<p>เครื่อง: " . e($hostName) . "</p>"
                . "<p>รายการ: " . e($alert->title) . "</p>"
                . "<p>เวลา: " . e($timeStr) . "</p>";
            $line = "✅ SmartData Server Monitor [กลับมาปกติ]\nเครื่อง: {$hostName}\nรายการ: {$alert->title}\nเวลา: {$timeStr}";
        } else {
            $title = "SmartData Server Monitor: {$sevLabel}";
            $text = "[{$sevLabel}] {$hostName} — {$alert->title}\n{$alert->message}\nเวลา: {$timeStr}";
            $html = "<p><strong>ระดับ: " . e($sevLabel) . "</strong></p>"
                . "<p>เครื่อง: " . e($hostName) . "</p>"
                . "<p>เรื่อง: " . e($alert->title) . "</p>"
                . "<p>รายละเอียด: " . e($alert->message) . "</p>"
                . "<p>เวลา: " . e($timeStr) . "</p>"
                . "<p>ตรวจสอบได้ที่เมนู System Admin → Server Monitor</p>";
            $icon = $isSecurity ? '🛡️' : ($alert->severity === 'critical' ? '🚨' : '⚠️');
            $line = "{$icon} SmartData Server Monitor [{$sevLabel}]\nเครื่อง: {$hostName}\nเรื่อง: {$alert->title}\nรายละเอียด: {$alert->message}\nเวลา: {$timeStr}";
        }

        $res = MophAlertService::sendFreeForm($cids, $title, $text, $html, null, $line);

        return $res !== false;
    }

    public function sendTestAlert(): array
    {
        $cids = $this->recipientCids();
        if (empty($cids)) {
            return [
                'ok' => false,
                'sent_count' => 0,
                'message' => 'ไม่พบผู้รับแจ้งเตือน (CID 13 หลัก) ในกลุ่มผู้ดูแลระบบหรือผู้ดูแลโปรแกรมที่เปิดใช้งาน',
            ];
        }

        $timeStr = function_exists('DateThai') ? DateThai(now()->format('Y-m-d H:i:s')) : now()->format('Y-m-d H:i:s');
        $title = 'SmartData Server Monitor: ทดสอบการแจ้งเตือน';
        $text = "ทดสอบการเชื่อมต่อระบบแจ้งเตือน Server Monitor → MOPH Alert สำเร็จ ({$timeStr})";
        $html = "<p><strong>ทดสอบระบบแจ้งเตือน Server Monitor</strong></p>"
            . "<p>หากได้รับข้อความนี้ แปลว่าระบบแจ้งเตือน MOPH Alert พร้อมใช้งานแล้ว</p>"
            . "<p>เวลา: " . e($timeStr) . "</p>";
        $line = "🔔 SmartData Server Monitor\n{$text}";

        $res = MophAlertService::sendFreeForm($cids, $title, $text, $html, null, $line);

        if ($res !== false) {
            return [
                'ok' => true,
                'sent_count' => count($cids),
                'message' => 'ส่งข้อความทดสอบเข้า MOPH Alert สำเร็จแล้ว (' . count($cids) . ' คน)',
            ];
        }

        return [
            'ok' => false,
            'sent_count' => 0,
            'message' => 'ส่ง MOPH Alert ไม่สำเร็จ กรุณาตรวจสอบการตั้งค่า MOPH Alert และบันทึก Log',
        ];
    }

    private function clampPercent($value): float
    {
        return round(max(0, min(100, (float) $value)), 2);
    }

    private function nullableFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        return round((float) $value, 2);
    }

    private function severityRank(string $sev): int
    {
        return match ($sev) {
            'critical' => 4,
            'high' => 3,
            'warning' => 2,
            default => 1,
        };
    }

    private function maxSeverity(string $a, string $b): string
    {
        return $this->severityRank($b) > $this->severityRank($a) ? $b : $a;
    }

    private function safeThaiDate(string $date): string
    {
        try {
            $carbon = Carbon::parse($date);
            return function_exists('DateThai') ? DateThai($carbon->format('Y-m-d')) : $carbon->format('Y-m-d');
        } catch (\Throwable $e) {
            return $date;
        }
    }
}
