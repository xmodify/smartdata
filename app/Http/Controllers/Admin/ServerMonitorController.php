<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServerAlert;
use App\Models\ServerHost;
use App\Models\ServerMetricSnapshot;
use App\Models\ServerSecurityEvent;
use App\Services\ServerMonitor\ServerMonitorHistoryService;
use App\Services\ServerMonitor\ServerMonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ServerMonitorController extends Controller
{
    public function index(Request $request, ServerMonitorService $service)
    {
        $hosts = ServerHost::with(['children.services', 'services', 'parent'])
            ->withCount([
                'alerts as open_alerts_count' => fn ($q) => $q->where('status', 'open'),
                'securityEvents as sec_24h_count' => fn ($q) => $q->where('last_seen_at', '>=', now()->subDay()),
            ])
            ->orderByRaw('CASE WHEN parent_host_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->get();

        // จัดกลุ่ม Parent -> Children (ถ้ายังไม่มี parent เช่นเฟส 1 VMware ยังไม่เพิ่ม ก็โชว์เป็น standalone)
        $parentHosts = $hosts->filter(fn ($h) => $h->parent_host_id === null && $h->children->isNotEmpty())->values();
        $standaloneHosts = $hosts->filter(fn ($h) => $h->parent_host_id === null && $h->children->isEmpty())->values();
        $parentCandidates = $hosts->whereIn('host_kind', ['hypervisor', 'physical', 'vmware', 'proxmox'])->values();

        $summary = [
            'total' => $hosts->count(),
            'online' => $hosts->where('status', 'online')->count(),
            'warning' => $hosts->where('status', 'warning')->count(),
            'critical' => $hosts->where('status', 'critical')->count(),
            'offline' => $hosts->where('status', 'offline')->count(),
            'pending' => $hosts->where('status', 'pending')->count(),
            'open_alerts' => ServerAlert::where('status', 'open')->count(),
            'sec_today' => ServerSecurityEvent::where('last_seen_at', '>=', now()->startOfDay())->sum('hit_count'),
        ];

        $secQuery = ServerSecurityEvent::with('host:id,name,code')
            ->orderByDesc('last_seen_at')
            ->limit(250);
        if ($request->filled('sec_host_id')) {
            $secQuery->where('host_id', (int) $request->input('sec_host_id'));
        }
        if ($request->filled('sec_severity')) {
            $secQuery->where('severity', $request->input('sec_severity'));
        }
        $securityEvents = $secQuery->get();

        $topIps = ServerSecurityEvent::whereNotNull('source_ip')
            ->where('source_ip', '!=', '')
            ->where('last_seen_at', '>=', now()->subDays(7))
            ->whereIn('event_type', ['ssh_failed_login', 'ssh_brute_force', 'fail2ban_ban', 'apache_anomaly'])
            ->select('source_ip', DB::raw('SUM(hit_count) as hits'), DB::raw('MAX(last_seen_at) as last_seen'))
            ->groupBy('source_ip')
            ->orderByDesc('hits')
            ->limit(10)
            ->get();

        $alerts = ServerAlert::with(['host:id,name,code', 'acknowledger:id,name'])
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'acknowledged' THEN 1 ELSE 2 END")
            ->orderByDesc('last_triggered_at')
            ->limit(200)
            ->get();

        $settings = $service->getSettings();
        $recipientSummary = $service->recipientSummary();

        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
        $agentBinaryExists = is_file(base_path('bin/smartdata-agent-linux-amd64'));
        $agentWindowsExists = is_file(base_path('bin/smartdata-agent-windows-amd64.exe'));

        return view('admin.servers.index', compact(
            'hosts',
            'parentHosts',
            'standaloneHosts',
            'parentCandidates',
            'summary',
            'securityEvents',
            'topIps',
            'alerts',
            'settings',
            'recipientSummary',
            'isSuperAdmin',
            'agentBinaryExists',
            'agentWindowsExists'
        ));
    }

    public function show(ServerHost $host, ServerMonitorService $service, ServerMonitorHistoryService $history)
    {
        $host->load(['parent', 'children', 'services']);
        $sysServices = $host->services->where('service_type', '!=', 'ssl')->values();
        $sslServices = $host->services->where('service_type', 'ssl')->values();

        $securityEvents = $host->securityEvents()->orderByDesc('last_seen_at')->limit(150)->get();
        $alerts = $host->alerts()->with('acknowledger:id,name')->orderByDesc('last_triggered_at')->limit(100)->get();
        $snapshots = $service->getLiveState($host)['live_points'];
        $today = $history->todaySummary($host);
        $fiscalYears = $history->availableFiscalYears($host);
        $currentFiscalYear = $history->currentFiscalYear();
        $diskForecast = collect($history->diskForecast($host))->keyBy('mount');
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
        $parentCandidates = ServerHost::where('id', '!=', $host->id)
            ->whereIn('host_kind', ['hypervisor', 'physical', 'vmware', 'proxmox'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.servers.show', compact(
            'host',
            'sysServices',
            'sslServices',
            'securityEvents',
            'alerts',
            'snapshots',
            'isSuperAdmin',
            'parentCandidates',
            'today',
            'fiscalYears',
            'currentFiscalYear',
            'diskForecast'
        ));
    }

    public function metrics(Request $request, ServerHost $host, ServerMonitorService $service, ServerMonitorHistoryService $history): JsonResponse
    {
        $range = (string) $request->query('range', 'live');
        if (!in_array($range, ['live', '15m', '30m', '1h'], true)) {
            $range = 'live';
        }
        $liveReq = $request->boolean('live', false);
        if ($liveReq) {
            $service->touchLiveWatch($host);
        }
        $liveState = $service->getLiveState($host);
        $data = $range === 'live' ? $liveState['live_points'] : $this->loadRecentPoints($host, $range, $history);
        $m = $host->latest_metrics ?? [];

        $services = $host->services()->get(['service_name', 'service_type', 'status', 'detail', 'memory_mb', 'days_remaining']);

        // การ์ด "วันนี้" + Services + Mount: ส่ง HTML เฉพาะเมื่อขอ (หน้าเว็บขอทุก 30 วิ ไม่ใช่ทุก 5 วิ)
        $panels = null;
        if ($request->boolean('panels')) {
            $host->load('services');
            $vars = [
                'host' => $host,
                'today' => $history->todaySummary($host),
                'sysServices' => $host->services->where('service_type', '!=', 'ssl')->values(),
                'sslServices' => $host->services->where('service_type', 'ssl')->values(),
                'diskForecast' => collect($history->diskForecast($host))->keyBy('mount'),
                'securityEvents' => $host->securityEvents()->orderByDesc('last_seen_at')->limit(150)->get(),
            ];
            $panels = [
                'today' => view('admin.servers._today_card', $vars)->render(),
                'services_disks' => view('admin.servers._services_disks', $vars)->render(),
                'security_events' => view('admin.servers._security_events', $vars)->render(),
            ];
        }

        return response()->json([
            'ok' => true,
            'range' => $range,
            'panels' => $panels,
            'server_time' => now()->format('H:i:s'),
            'live_mode' => $liveState['live_mode'],
            'points' => $data,
            'top_processes' => $liveState['top_processes'],
            'host' => [
                'status' => $host->status,
                'uptime' => $host->uptimeLabel(),
                'last_seen_thai' => $host->last_seen_at
                    ? (function_exists('DateThai') ? DateThai($host->last_seen_at->format('Y-m-d H:i:s')) : $host->last_seen_at->format('Y-m-d H:i:s'))
                    : '-',
                'cpu' => (float) ($m['cpu_percent'] ?? 0),
                'mem' => (float) ($m['mem_percent'] ?? 0),
                'mem_used_gb' => round(((int) ($m['mem_used_mb'] ?? 0)) / 1024, 1),
                'mem_total_gb' => round(((int) ($m['mem_total_mb'] ?? 0)) / 1024, 1),
                'disk' => (float) ($m['disk_percent'] ?? 0),
                'disk_mount' => (string) ($m['disk_mount'] ?? '/'),
                'load_1m' => $m['load_1m'] ?? '-',
                'load_5m' => $m['load_5m'] ?? '-',
                'load_15m' => $m['load_15m'] ?? '-',
                'swap_percent' => isset($m['swap_percent']) ? number_format((float) $m['swap_percent'], 1) . '%' : '-',
                'net_rx_kbps' => $m['net_rx_kbps'] ?? null,
                'net_tx_kbps' => $m['net_tx_kbps'] ?? null,
                'disk_busy_percent' => $m['disk_busy_percent'] ?? null,
                'disk_read_mbs' => $m['disk_read_mbs'] ?? null,
                'disk_write_mbs' => $m['disk_write_mbs'] ?? null,
            ],
            'services' => $services,
        ]);
    }

    /**
     * แท็บ "ย้อนหลัง": level=year (by=ปีงบ พ.ศ.) → รายเดือน · level=month (ym=Y-m) → รายวัน · level=day (date=Y-m-d) → รายชั่วโมง
     */
    public function historySummary(Request $request, ServerHost $host, ServerMonitorHistoryService $history): JsonResponse
    {
        $data = $request->validate([
            'level' => ['nullable', Rule::in(['year', 'month', 'day'])],
            'by' => ['nullable', 'integer', 'min:2500', 'max:2700'],
            'ym' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return response()->json(['ok' => true] + $history->summary($host, $data['level'] ?? 'year', $data));
    }

    public function acknowledgeAlert(Request $request, ServerAlert $alert): JsonResponse
    {
        $data = $request->validate([
            'ack_note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($alert->status === 'resolved') {
            return response()->json(['ok' => false, 'message' => 'รายการนี้ปิดแล้ว (Resolved)'], 422);
        }

        $alert->forceFill([
            'status' => 'acknowledged',
            'acknowledged_by' => auth()->id(),
            'acknowledged_at' => now(),
            'ack_note' => $data['ack_note'] ?? null,
        ])->save();

        app(ServerMonitorService::class)->refreshHostStatus($alert->host);

        return response()->json([
            'ok' => true,
            'message' => 'รับทราบการแจ้งเตือนแล้ว',
        ]);
    }

    public function store(Request $request, ServerMonitorService $service): JsonResponse
    {
        $allowedRoles = array_keys(ServerHost::roleTagLabels());
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:60', 'alpha_dash', Rule::unique('server_hosts', 'code')],
            'description' => ['nullable', 'string', 'max:255'],
            'host_kind' => ['required', Rule::in(ServerHost::allowedHostKinds())],
            'parent_host_id' => ['nullable', 'integer', 'exists:server_hosts,id'],
            'role_tag' => ['nullable', 'string', 'max:200'],
            'role_tags' => ['nullable', 'array'],
            'role_tags.*' => [Rule::in($allowedRoles)],
            'os_type' => ['required', Rule::in(['linux', 'windows', 'esxi', 'other'])],
            'ip_address' => ['nullable', 'string', 'max:64'],
            'allowed_ips' => ['nullable', 'string', 'max:500'],
            'expected_services' => ['nullable', 'string', 'max:1000'],
            'ssl_domains' => ['nullable', 'string', 'max:1000'],
        ]);

        $roleTagCsv = $this->normalizeRoleTags($request, $allowedRoles);

        $code = !empty($validated['code'])
            ? Str::lower($validated['code'])
            : Str::slug($validated['name'], '-');
        if ($code === '' || ServerHost::where('code', $code)->exists()) {
            $code = 'srv-' . Str::lower(Str::random(6));
        }

        $services = $this->parseCsv($validated['expected_services'] ?? '');
        $sslDomains = $this->parseCsv($validated['ssl_domains'] ?? '');

        $host = ServerHost::create([
            'code' => $code,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'host_kind' => $validated['host_kind'],
            'parent_host_id' => $validated['parent_host_id'] ?? null,
            'role_tag' => $roleTagCsv,
            'os_type' => $validated['os_type'],
            'ip_address' => $validated['ip_address'] ?? null,
            'allowed_ips' => $validated['allowed_ips'] ?? null,
            'expected_services' => $services,
            'ssl_domains' => $sslDomains,
            'status' => 'pending',
            'is_active' => true,
        ]);

        $plainToken = $service->generateTokenForHost($host);
        $installCmd = $service->buildInstallCommand($host, $plainToken);

        return response()->json([
            'ok' => true,
            'message' => "เพิ่มเครื่อง {$host->name} สำเร็จ",
            'host' => $host,
            'token' => $plainToken,
            'install_command' => $installCmd,
        ]);
    }

    public function update(Request $request, ServerHost $host): JsonResponse
    {
        $allowedRoles = array_keys(ServerHost::roleTagLabels());
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'host_kind' => ['required', Rule::in(ServerHost::allowedHostKinds())],
            'parent_host_id' => ['nullable', 'integer', 'exists:server_hosts,id', Rule::notIn([$host->id])],
            'role_tag' => ['nullable', 'string', 'max:200'],
            'role_tags' => ['nullable', 'array'],
            'role_tags.*' => [Rule::in($allowedRoles)],
            'os_type' => ['required', Rule::in(['linux', 'windows', 'esxi', 'other'])],
            'ip_address' => ['nullable', 'string', 'max:64'],
            'allowed_ips' => ['nullable', 'string', 'max:500'],
            'expected_services' => ['nullable', 'string', 'max:1000'],
            'ssl_domains' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $host->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'host_kind' => $validated['host_kind'],
            'parent_host_id' => $request->has('parent_host_id') ? ($validated['parent_host_id'] ?? null) : $host->parent_host_id,
            'role_tag' => $this->normalizeRoleTags($request, $allowedRoles),
            'os_type' => $validated['os_type'],
            'ip_address' => $validated['ip_address'] ?? null,
            'allowed_ips' => $request->has('allowed_ips') ? ($validated['allowed_ips'] ?? null) : $host->allowed_ips,
            'expected_services' => $request->has('expected_services') ? $this->parseCsv($validated['expected_services'] ?? '') : $host->expected_services,
            'ssl_domains' => $request->has('ssl_domains') ? $this->parseCsv($validated['ssl_domains'] ?? '') : $host->ssl_domains,
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : $host->is_active,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "อัปเดตข้อมูล {$host->name} แล้ว",
        ]);
    }

    public function rotateToken(ServerHost $host, ServerMonitorService $service): JsonResponse
    {
        $plainToken = $service->generateTokenForHost($host);
        $installCmd = $service->buildInstallCommand($host, $plainToken);
        $rotateCmd = $service->buildRotateTokenCommand($host, $plainToken);

        return response()->json([
            'ok' => true,
            'message' => 'ออก Agent Token ใหม่แล้ว (Token เดิมถูกยกเลิกทันที)',
            'token' => $plainToken,
            'rotate_command' => $rotateCmd,
            'install_command' => $installCmd,
        ]);
    }

    public function setMaintenance(Request $request, ServerHost $host): JsonResponse
    {
        $hours = (int) $request->input('hours', 0);
        if ($hours <= 0) {
            $host->forceFill(['maintenance_until' => null])->save();
            return response()->json(['ok' => true, 'message' => 'เปิดแจ้งเตือน MOPH Alert ตามปกติแล้ว']);
        }
        $hours = min(168, $hours);
        $until = now()->addHours($hours);
        $host->forceFill(['maintenance_until' => $until])->save();

        $thai = function_exists('DateThai') ? DateThai($until->format('Y-m-d H:i:s')) : $until->format('Y-m-d H:i:s');
        return response()->json([
            'ok' => true,
            'message' => "ปิดเสียงแจ้งเตือน MOPH Alert ชั่วคราวถึง {$thai}",
        ]);
    }

    public function destroy(ServerHost $host): JsonResponse
    {
        $name = $host->name;
        $host->delete();

        return response()->json([
            'ok' => true,
            'message' => "ลบเครื่อง {$name} เรียบร้อยแล้ว",
        ]);
    }

    public function updateSettings(Request $request, ServerMonitorService $service): JsonResponse
    {
        $data = $request->validate([
            'offline_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'cpu_warn' => ['required', 'numeric', 'min:10', 'max:100'],
            'cpu_crit' => ['required', 'numeric', 'min:10', 'max:100'],
            'mem_warn' => ['required', 'numeric', 'min:10', 'max:100'],
            'mem_crit' => ['required', 'numeric', 'min:10', 'max:100'],
            'disk_warn' => ['required', 'numeric', 'min:10', 'max:100'],
            'disk_crit' => ['required', 'numeric', 'min:10', 'max:100'],
            'ssl_warn_days' => ['required', 'integer', 'min:1', 'max:180'],
            'ssl_crit_days' => ['required', 'integer', 'min:1', 'max:90'],
            'ssh_fail_warn' => ['required', 'integer', 'min:1', 'max:500'],
            'ssh_fail_crit' => ['required', 'integer', 'min:1', 'max:1000'],
            'sustained_checks' => ['required', 'integer', 'min:1', 'max:15'],
            'cooldown_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'retention_days' => ['required', 'integer', 'min:3', 'max:365'],
            'hourly_retention_days' => ['nullable', 'integer', 'min:30', 'max:1095'],
            'daily_retention_days' => ['nullable', 'integer', 'min:90', 'max:3650'],
            'disk_forecast_warn_days' => ['nullable', 'integer', 'min:1', 'max:180'],
            'disk_forecast_crit_days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        foreach (['notify_warning', 'notify_critical', 'notify_security_high', 'notify_recovery', 'notify_admins', 'notify_super_admin'] as $toggle) {
            $data[$toggle] = $request->boolean($toggle) ? 'Y' : 'N';
        }

        $data = array_filter($data, fn ($v) => $v !== null);
        $service->updateSettings($data);

        return response()->json([
            'ok' => true,
            'message' => 'บันทึกเกณฑ์และการแจ้งเตือน Server Monitor เรียบร้อยแล้ว',
        ]);
    }

    public function testAlert(ServerMonitorService $service): JsonResponse
    {
        $res = $service->sendTestAlert();

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function downloadAgent(string $target)
    {
        if (in_array($target, ['linux-zip', 'windows-zip'], true)) {
            return $this->downloadAgentZip($target === 'linux-zip' ? 'linux' : 'windows');
        }

        $map = [
            'linux' => ['path' => base_path('bin/smartdata-agent-linux-amd64'), 'name' => 'smartdata-agent-linux-amd64', 'type' => 'application/octet-stream'],
            'windows' => ['path' => base_path('bin/smartdata-agent-windows-amd64.exe'), 'name' => 'smartdata-agent-windows-amd64.exe', 'type' => 'application/octet-stream'],
            'install-sh' => ['path' => base_path('deploy/install-server-agent.sh'), 'name' => 'install-server-agent.sh', 'type' => 'text/x-shellscript; charset=UTF-8'],
            'install-ps1' => ['path' => base_path('deploy/install-server-agent.ps1'), 'name' => 'install-server-agent.ps1', 'type' => 'text/plain; charset=UTF-8'],
            'service' => ['path' => base_path('deploy/smartdata-agent.service'), 'name' => 'smartdata-agent.service', 'type' => 'text/plain; charset=UTF-8'],
        ];

        if (!isset($map[$target]) || !is_file($map[$target]['path'])) {
            abort(404, 'ไม่พบไฟล์ Agent ที่ต้องการดาวน์โหลด');
        }

        return response()->download($map[$target]['path'], $map[$target]['name'], [
            'Content-Type' => $map[$target]['type'],
        ]);
    }

    protected function downloadAgentZip(string $os)
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $zipName = $os === 'linux' ? 'smartdata-agent-linux.zip' : 'smartdata-agent-windows.zip';
        $tmpPath = tempnam(sys_get_temp_dir(), 'sd_agent_');
        if ($tmpPath === false) {
            abort(500, 'ไม่สามารถสร้างไฟล์ zip ชั่วคราวได้');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            abort(500, 'ไม่สามารถเปิดไฟล์ zip ได้');
        }

        if ($os === 'linux') {
            $files = [
                'bin/smartdata-agent-linux-amd64' => base_path('bin/smartdata-agent-linux-amd64'),
                'deploy/install-server-agent.sh' => base_path('deploy/install-server-agent.sh'),
                'deploy/smartdata-agent.service' => base_path('deploy/smartdata-agent.service'),
            ];
            $readme = "SmartData Server Agent (Linux / AlmaLinux / Debian / Proxmox)\n"
                . "============================================================\n"
                . "1. แตกไฟล์แล้วเข้าโฟลเดอร์นี้\n"
                . "2. รันคำสั่งติดตั้ง (แทนที่ <TOKEN> ด้วย Token จากหน้า Server Monitor):\n\n"
                . "   sudo bash deploy/install-server-agent.sh --url '{$baseUrl}' --token '<TOKEN>'\n\n"
                . "   * ถ้าใช้ SSL แบบ self-signed ให้เติม --skip-tls-verify ต่อท้าย\n"
                . "3. ตรวจสถานะ:\n"
                . "   sudo systemctl status smartdata-agent\n"
                . "   sudo journalctl -u smartdata-agent -f\n";
        } else {
            $files = [
                'bin/smartdata-agent-windows-amd64.exe' => base_path('bin/smartdata-agent-windows-amd64.exe'),
                'deploy/install-server-agent.ps1' => base_path('deploy/install-server-agent.ps1'),
            ];
            $readme = "SmartData Server Agent (Windows Server)\n"
                . "=======================================\n"
                . "1. แตกไฟล์ลงโฟลเดอร์ เช่น C:\\Temp\\smartdata-agent\n"
                . "2. เปิด PowerShell (Run as Administrator) แล้วเข้าโฟลเดอร์นั้น\n"
                . "3. รันคำสั่งติดตั้ง (แทนที่ <TOKEN> ด้วย Token จากหน้า Server Monitor):\n\n"
                . "   powershell -ExecutionPolicy Bypass -File deploy\\install-server-agent.ps1 -Url '{$baseUrl}' -Token '<TOKEN>'\n\n"
                . "   * ถ้าใช้ SSL แบบ self-signed ให้เติม -SkipTlsVerify ต่อท้าย\n"
                . "4. ตรวจงาน:\n"
                . "   Get-ScheduledTask SmartDataServerAgent\n";
        }

        foreach ($files as $entry => $src) {
            if (!is_file($src)) {
                $zip->close();
                @unlink($tmpPath);
                abort(404, "ไม่พบไฟล์ {$entry}");
            }
            $zip->addFile($src, $entry);
        }
        $zip->addFromString('README.txt', $readme);
        $zip->close();

        return response()->download($tmpPath, $zipName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * กราฟแท็บ "ปัจจุบัน" 15/30/60 นาที: ring buffer รายนาทีใน Cache — ถ้า Cache ว่าง (หลัง optimize:clear) อ่าน snapshots แทน
     */
    protected function loadRecentPoints(ServerHost $host, string $range, ServerMonitorHistoryService $history): array
    {
        $minutes = match ($range) {
            '15m' => 15,
            '30m' => 30,
            default => 60,
        };

        $points = $history->minutePoints($host, $minutes);
        if ($points !== null) {
            return $points;
        }

        return ServerMetricSnapshot::where('host_id', $host->id)
            ->where('collected_at', '>=', now()->subMinutes($minutes))
            ->orderBy('collected_at')
            ->get(['collected_at', 'cpu_percent', 'mem_percent', 'disk_percent', 'load_1m', 'net_rx_kbps', 'net_tx_kbps'])
            ->map(fn ($r) => [
                't' => $r->collected_at?->toIso8601String(),
                'label' => $r->collected_at?->format('H:i'),
                'cpu' => (float) $r->cpu_percent,
                'mem' => (float) $r->mem_percent,
                'disk' => (float) $r->disk_percent,
                'load' => $r->load_1m !== null ? (float) $r->load_1m : null,
                'rx' => $r->net_rx_kbps !== null ? (float) $r->net_rx_kbps : null,
                'tx' => $r->net_tx_kbps !== null ? (float) $r->net_tx_kbps : null,
            ])->all();
    }

    protected function parseCsv(string $raw): array
    {
        return array_values(array_unique(array_filter(array_map(
            'trim',
            preg_split('/[\r\n,]+/', $raw) ?: []
        ))));
    }

    protected function normalizeRoleTags(Request $request, array $allowed): string
    {
        $tags = $request->input('role_tags');
        if (!is_array($tags) || empty($tags)) {
            $raw = (string) $request->input('role_tag', '');
            $tags = $this->parseCsv($raw);
        }
        $clean = array_values(array_unique(array_filter($tags, fn ($t) => in_array($t, $allowed, true))));

        return !empty($clean) ? implode(',', $clean) : 'app';
    }
}
