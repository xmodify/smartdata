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
            return "\$url='{$baseUrl}'; \$tok='{$plainToken}'; "
                . "Invoke-WebRequest -Uri \"\$url/api/server-monitor/agent/install-ps1\" -Headers @{Authorization=\"Bearer \$tok\"} -OutFile \"\$env:TEMP\\install-sd-agent.ps1\"; "
                . "powershell -ExecutionPolicy Bypass -File \"\$env:TEMP\\install-sd-agent.ps1\" -Url \$url -Token \$tok{$svcPart}{$sslPart}";
        }

        $svcPart = $services !== '' ? " \\\n  --services " . escapeshellarg($services) : '';
        $sslPart = $ssl !== '' ? " \\\n  --ssl " . escapeshellarg($ssl) : '';
        return "curl -fsSL -H 'Authorization: Bearer {$plainToken}' '{$baseUrl}/api/server-monitor/agent/install-sh' -o /tmp/install-sd-agent.sh && \\\n"
            . "  sudo bash /tmp/install-sd-agent.sh \\\n"
            . "  --url " . escapeshellarg($baseUrl) . " \\\n"
            . "  --token " . escapeshellarg($plainToken) . $svcPart . $sslPart;
    }

    /**
     * รับ payload จาก Go Agent แล้วบันทึกข้อมูล + ตรวจเงื่อนไข Alert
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

        $sys = is_array($payload['system'] ?? null) ? $payload['system'] : [];
        $metrics = is_array($payload['metrics'] ?? null) ? $payload['metrics'] : [];
        $disks = is_array($payload['disks'] ?? null) ? array_slice($payload['disks'], 0, 30) : [];
        $services = is_array($payload['services'] ?? null) ? array_slice($payload['services'], 0, 60) : [];
        $sslChecks = is_array($payload['ssl_checks'] ?? null) ? array_slice($payload['ssl_checks'], 0, 30) : [];
        $securityEvents = is_array($payload['security_events'] ?? null) ? array_slice($payload['security_events'], 0, 100) : [];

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

        $snapshot = ServerMetricSnapshot::create([
            'host_id' => $host->id,
            'collected_at' => $collectedAt,
            'cpu_percent' => $cpuPercent,
            'load_1m' => $this->nullableFloat($metrics['load_1m'] ?? null),
            'load_5m' => $this->nullableFloat($metrics['load_5m'] ?? null),
            'load_15m' => $this->nullableFloat($metrics['load_15m'] ?? null),
            'mem_percent' => $memPercent,
            'mem_used_mb' => max(0, (int) ($metrics['mem_used_mb'] ?? 0)),
            'mem_total_mb' => max(0, (int) ($metrics['mem_total_mb'] ?? 0)),
            'swap_percent' => isset($metrics['swap_percent']) ? $this->clampPercent($metrics['swap_percent']) : null,
            'disk_percent' => $diskPercent,
            'disk_used_gb' => max(0, $primaryDiskUsedGb),
            'disk_total_gb' => max(0, $primaryDiskTotalGb),
            'net_rx_kbps' => $this->nullableFloat($metrics['net_rx_kbps'] ?? null),
            'net_tx_kbps' => $this->nullableFloat($metrics['net_tx_kbps'] ?? null),
            'temp_c' => $this->nullableFloat($metrics['temp_c'] ?? null),
            'disks_json' => $disks ?: null,
            'raw_extra' => is_array($payload['extra'] ?? null) ? $payload['extra'] : null,
        ]);

        // อัปเดต Services (systemd / windows / process / port)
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
            } elseif ($days !== null && $days <= $sslWarn) {
                $status = 'expiring';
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

        // อัปเดตสถานะล่าสุดบน server_hosts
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
                'mem_used_mb' => $snapshot->mem_used_mb,
                'mem_total_mb' => $snapshot->mem_total_mb,
                'swap_percent' => $snapshot->swap_percent,
                'disk_percent' => $diskPercent,
                'disk_mount' => $worstMount,
                'disk_used_gb' => $snapshot->disk_used_gb,
                'disk_total_gb' => $snapshot->disk_total_gb,
                'load_1m' => $snapshot->load_1m,
                'load_5m' => $snapshot->load_5m,
                'load_15m' => $snapshot->load_15m,
                'net_rx_kbps' => $snapshot->net_rx_kbps,
                'net_tx_kbps' => $snapshot->net_tx_kbps,
                'temp_c' => $snapshot->temp_c,
                'disks' => $disks,
            ],
        ])->save();

        // ปิด Alert offline ถ้าเครื่องกลับมาส่งข้อมูลได้แล้ว
        $this->resolveAlert($host, "host_offline:{$host->id}");

        // ตรวจกฎ Alert ทั้งหมด
        $this->evaluateHost($host, $snapshot, $newAlertableSecurity, $settings, $sslCrit, $sslWarn);

        return [
            'ok' => true,
            'server_time' => $now->toIso8601String(),
            'config' => [
                'interval_sec' => 60,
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

        // Pruning วันละครั้งเพื่อกัน DB บวม
        $pruned = 0;
        if (Cache::add('server_monitor_daily_prune', 1, now()->addHours(20))) {
            $days = max(3, (int) ($settings['retention_days'] ?? 14));
            $pruneBefore = now()->subDays($days);
            $pruned += ServerMetricSnapshot::where('collected_at', '<', $pruneBefore)->delete();
            $pruned += ServerSecurityEvent::where('last_seen_at', '<', now()->subDays(max(30, $days * 2)))->delete();
            $pruned += ServerAlert::where('status', 'resolved')->where('resolved_at', '<', now()->subDays(90))->delete();
        }

        return [
            'checked' => $hosts->count(),
            'offline' => $offlineCount,
            'pruned' => $pruned,
        ];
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
