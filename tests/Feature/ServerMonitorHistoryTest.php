<?php

namespace Tests\Feature;

use App\Models\ServerAlert;
use App\Models\ServerDiskDaily;
use App\Models\ServerHost;
use App\Models\ServerMetricDaily;
use App\Models\ServerMetricHourly;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\ServerMonitor\ServerMonitorHistoryService;
use App\Services\ServerMonitor\ServerMonitorService;
use Carbon\Carbon;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * สถิติรายชั่วโมง/รายวัน/Disk และแท็บ "ย้อนหลัง" ของ Server Monitor (docs/server_monitor/design.md)
 */
class ServerMonitorHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected ServerHost $host;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:20:00'));
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        (new ModuleRegistrySeeder())->run();
        PermissionService::clearAllCaches();

        $this->host = ServerHost::create([
            'code' => 'vm-history',
            'name' => 'VM History',
            'host_kind' => 'vm',
            'role_tag' => 'web',
            'os_type' => 'linux',
            'status' => 'pending',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function payload(float $cpu, float $mem, float $diskUsedGb = 40.0): array
    {
        return [
            'collected_at' => now()->toIso8601String(),
            'system' => ['os_name' => 'AlmaLinux 9.4', 'hostname' => 'vm-h', 'agent_version' => '1.2.3'],
            'metrics' => [
                'cpu_percent' => $cpu, 'mem_percent' => $mem, 'mem_used_mb' => 2048, 'mem_total_mb' => 8192,
                'disk_percent' => round($diskUsedGb, 1), 'disk_mount' => '/', 'load_1m' => 0.5,
                'net_rx_kbps' => 100, 'net_tx_kbps' => 50,
                'disk_busy_percent' => $cpu / 2, 'disk_read_mbs' => 1.5, 'disk_write_mbs' => 3.0,
            ],
            'disks' => [
                ['mount' => '/', 'fs_type' => 'xfs', 'device' => '/dev/sda1', 'used_gb' => $diskUsedGb, 'total_gb' => 100.0, 'used_percent' => $diskUsedGb],
                ['mount' => '/run', 'fs_type' => 'tmpfs', 'device' => 'tmpfs', 'used_gb' => 0.1, 'total_gb' => 4.0, 'used_percent' => 2.5],
            ],
        ];
    }

    public function test_ingest_accumulates_hourly_avg_max_and_one_disk_row_per_mount(): void
    {
        $svc = app(ServerMonitorService::class);
        foreach ([[10, 40], [30, 50], [20, 60]] as $i => [$cpu, $mem]) {
            Carbon::setTestNow(Carbon::parse('2026-12-23 10:2' . $i . ':00'));
            $svc->ingest($this->host->fresh(), $this->payload($cpu, $mem));
        }

        $rows = ServerMetricHourly::where('host_id', $this->host->id)->get();
        $this->assertCount(1, $rows);
        $h = $rows->first();
        $this->assertEquals('2026-12-23 10:00:00', substr((string) $h->hour_at, 0, 19));
        $this->assertEquals(3, $h->samples);
        $this->assertEqualsWithDelta(20.0, $h->cpu_sum / $h->samples, 0.01);
        $this->assertEqualsWithDelta(30.0, $h->cpu_max, 0.01);
        $this->assertEqualsWithDelta(60.0, $h->mem_max, 0.01);
        // Disk Activity (Agent v1.3.0+): เฉลี่ย 10% สูงสุด 15%
        $this->assertEqualsWithDelta(10.0, $h->io_busy_sum / $h->samples, 0.01);
        $this->assertEqualsWithDelta(15.0, $h->io_busy_max, 0.01);
        $this->assertEqualsWithDelta(3.0, $h->io_write_max, 0.01);
        $this->assertEqualsWithDelta(10.0, $this->host->fresh()->latest_metrics['disk_busy_percent'], 0.01); // ค่าล่าสุด (รอบที่ 3)

        // Disk: 1 แถว/mount/วัน และข้าม tmpfs
        $disks = ServerDiskDaily::where('host_id', $this->host->id)->get();
        $this->assertCount(1, $disks);
        $this->assertEquals('/', $disks->first()->mount);

        // live frame ไม่นับเข้าสถิติรายชั่วโมง
        $svc->touchLiveWatch($this->host);
        $svc->ingest($this->host->fresh(), ['live' => true, 'top_processes' => [
            ['pid' => 10, 'name' => 'mysqld', 'cpu_percent' => 1, 'mem_percent' => 2, 'mem_mb' => 250, 'disk_mbs' => 4.25],
        ]] + $this->payload(99, 99));
        $this->assertEquals(3, ServerMetricHourly::where('host_id', $this->host->id)->value('samples'));
        $live = $svc->getLiveState($this->host);
        $this->assertEqualsWithDelta(4.25, $live['top_processes'][0]['disk_mbs'], 0.001);
        $this->assertEqualsWithDelta(49.5, end($live['live_points'])['io'], 0.01);

        // ring buffer รายนาทีสำหรับกราฟ 15/30/60 นาที
        $points = app(ServerMonitorHistoryService::class)->minutePoints($this->host, 15);
        $this->assertCount(3, $points);
    }

    public function test_rollup_daily_is_idempotent_and_prune_follows_retention(): void
    {
        foreach (['2026-12-21 08:00:00' => [10, 30], '2026-12-21 09:00:00' => [50, 70], '2026-12-22 14:00:00' => [20, 40]] as $hour => [$cpu, $mem]) {
            ServerMetricHourly::create([
                'host_id' => $this->host->id, 'hour_at' => $hour, 'samples' => 60,
                'cpu_sum' => $cpu * 60, 'cpu_max' => $cpu + 5, 'mem_sum' => $mem * 60, 'mem_max' => $mem + 5, 'disk_max' => 40,
            ]);
        }
        ServerAlert::create([
            'host_id' => $this->host->id, 'rule_code' => 'cpu_high', 'alert_key' => 'cpu_high:x', 'severity' => 'warning',
            'status' => 'resolved', 'title' => 'CPU', 'message' => 'CPU', 'first_triggered_at' => '2026-12-21 09:10:00',
            'last_triggered_at' => '2026-12-21 09:10:00', 'resolved_at' => '2026-12-21 09:30:00',
        ]);

        $history = app(ServerMonitorHistoryService::class);
        $this->assertEquals(2, $history->rollupDaily());
        $this->assertEquals(1, $history->rollupDaily()); // รันซ้ำ = ทำวันล่าสุดซ้ำ (อัปเดตแถวเดิม ไม่เพิ่มแถว)
        $this->assertEquals(2, ServerMetricDaily::count());

        $d = ServerMetricDaily::where('day', '2026-12-21')->first();
        $this->assertEqualsWithDelta(30.0, $d->cpu_avg, 0.01);
        $this->assertEqualsWithDelta(55.0, $d->cpu_max, 0.01);
        $this->assertEquals('2026-12-21 09:00:00', substr((string) $d->cpu_max_at, 0, 19));
        $this->assertEquals(120, $d->online_minutes);
        $this->assertEquals(1, $d->alert_count);

        // prune: รายชั่วโมงเก่ากว่า retention ถูกลบ, รายวันยังอยู่
        ServerMetricHourly::create(['host_id' => $this->host->id, 'hour_at' => '2025-01-01 00:00:00', 'samples' => 1]);
        $history->prune(['hourly_retention_days' => 400, 'daily_retention_days' => 1095]);
        $this->assertEquals(0, ServerMetricHourly::where('hour_at', '<', '2025-06-01')->count());
        $this->assertEquals(2, ServerMetricDaily::count());

        // scheduler รันวันละครั้งผ่าน checkOfflineHostsAndPrune
        ServerMetricDaily::query()->delete();
        Cache::flush();
        $res = app(ServerMonitorService::class)->checkOfflineHostsAndPrune();
        $this->assertEquals(2, $res['rolled']);
    }

    public function test_disk_forecast_triggers_alert_and_resets_after_resize(): void
    {
        // โตวันละ 4 GB จาก 40 → 76 GB บน Disk 100 GB → เหลือ 24 GB ≈ 6 วัน (warning)
        for ($i = 9; $i >= 0; $i--) {
            ServerDiskDaily::create([
                'host_id' => $this->host->id, 'day' => now()->subDays($i)->toDateString(), 'mount' => '/',
                'total_gb' => 100, 'used_gb_last' => 40 + (9 - $i) * 4, 'used_gb_max' => 40 + (9 - $i) * 4, 'used_percent_last' => 40 + (9 - $i) * 4,
            ]);
        }
        $f = app(ServerMonitorHistoryService::class)->diskForecast($this->host)[0];
        $this->assertEqualsWithDelta(4.0, $f['growth_gb_per_day'], 0.01);
        $this->assertEquals(6, $f['days_left']);

        app(ServerMonitorService::class)->evaluateDiskForecast($this->host);
        $this->assertDatabaseHas('server_alerts', ['host_id' => $this->host->id, 'rule_code' => 'disk_forecast', 'severity' => 'warning', 'status' => 'open']);

        // ขยาย Disk เป็น 500 GB วันนี้ → เริ่มนับแนวโน้มใหม่ (ข้อมูลยังไม่พอ) → ปิด Alert
        ServerDiskDaily::where('day', now()->toDateString())->update(['total_gb' => 500, 'used_percent_last' => 15]);
        $f = app(ServerMonitorHistoryService::class)->diskForecast($this->host)[0];
        $this->assertNull($f['days_left']);
        app(ServerMonitorService::class)->evaluateDiskForecast($this->host);
        $this->assertDatabaseHas('server_alerts', ['host_id' => $this->host->id, 'rule_code' => 'disk_forecast', 'status' => 'resolved']);
    }

    public function test_history_summary_levels_fiscal_year_month_day_and_permissions(): void
    {
        ServerMetricDaily::create([
            'host_id' => $this->host->id, 'day' => '2026-10-05', 'samples' => 1440, 'online_minutes' => 1440, 'expected_minutes' => 1440,
            'cpu_avg' => 20, 'cpu_max' => 80, 'cpu_max_at' => '2026-10-05 13:00:00', 'mem_avg' => 50, 'mem_max' => 70, 'disk_max' => 40,
        ]);
        ServerMetricHourly::create([
            'host_id' => $this->host->id, 'hour_at' => '2026-12-23 09:00:00', 'samples' => 60,
            'cpu_sum' => 600, 'cpu_max' => 30, 'mem_sum' => 3000, 'mem_max' => 55, 'disk_max' => 41,
        ]);

        $admin = User::create([
            'name' => 'Hospital Admin', 'username' => '1111111111111', 'email' => 'admin@example.com',
            'password' => Hash::make('secret123'), 'role' => 'admin', 'active' => 'Y',
        ]);
        $user = User::create([
            'name' => 'Staff', 'username' => '2222222222222', 'email' => 'staff@example.com',
            'password' => Hash::make('secret123'), 'role' => 'user', 'active' => 'Y',
        ]);
        $url = "/admin/servers/{$this->host->id}/history-summary";

        $this->actingAs($user)->getJson($url)->assertStatus(403);

        // ปีงบ 2570 = ต.ค. 2569 – ก.ย. 2570 (fallback เมื่อไม่มีตาราง budget_year) → 12 เดือน
        $year = $this->actingAs($admin)->getJson("{$url}?level=year&by=2570")->assertOk()->json();
        $this->assertCount(12, $year['rows']);
        $this->assertEquals('2026-10', $year['rows'][0]['key']);
        $this->assertEquals('ต.ค. 2569', $year['rows'][0]['label']);
        $this->assertTrue($year['rows'][0]['has_data']);
        $this->assertEqualsWithDelta(80.0, $year['rows'][0]['cpu_max'], 0.01);
        $this->assertTrue($year['rows'][2]['has_data']); // ธ.ค. วันนี้คำนวณสดจากรายชั่วโมง
        $this->assertNull($year['rows'][3]['drill']); // ม.ค. 2570 ยังไม่ถึง

        // เลือกเดือน → รายวันถึงวันนี้
        $month = $this->actingAs($admin)->getJson("{$url}?level=month&ym=2026-12")->assertOk()->json();
        $this->assertCount(23, $month['rows']);
        $this->assertEquals('23 ธ.ค. 2569', $month['rows'][22]['label']);
        $this->assertEquals(['level' => 'day', 'date' => '2026-12-23'], $month['rows'][22]['drill']);

        // เลือกวัน → รายชั่วโมงถึงชั่วโมงปัจจุบัน
        $day = $this->actingAs($admin)->getJson("{$url}?level=day&date=2026-12-23")->assertOk()->json();
        $this->assertCount(11, $day['rows']);
        $this->assertTrue($day['rows'][9]['has_data']);
        $this->assertEqualsWithDelta(10.0, $day['rows'][9]['cpu_avg'], 0.01);
        $this->assertCount(3, $day['breadcrumb']);

        // หน้า detail มีทั้ง 2 แท็บ
        $this->actingAs($admin)->get("/admin/servers/{$this->host->id}")
            ->assertOk()
            ->assertSee('id="tabHistory"', false)
            ->assertSee('ปีงบ 2570');
    }

    public function test_metrics_endpoint_returns_panels_html_only_when_requested(): void
    {
        $admin = User::create([
            'name' => 'Hospital Admin', 'username' => '1111111111111', 'email' => 'admin@example.com',
            'password' => Hash::make('secret123'), 'role' => 'admin', 'active' => 'Y',
        ]);
        app(ServerMonitorService::class)->ingest($this->host->fresh(), $this->payload(12, 45));
        $url = "/admin/servers/{$this->host->id}/metrics";

        $plain = $this->actingAs($admin)->getJson("{$url}?range=live")->assertOk()->json();
        $this->assertNull($plain['panels']);

        $withPanels = $this->actingAs($admin)->getJson("{$url}?range=15m&panels=1")->assertOk()->json();
        $this->assertStringContainsString('วันนี้', $withPanels['panels']['today']);
        $this->assertStringContainsString('Services ที่เฝ้าระวัง', $withPanels['panels']['services_disks']);
        $this->assertStringContainsString('พื้นที่จัดเก็บแยก Mount', $withPanels['panels']['services_disks']);
        $this->assertStringContainsString('Security Events ของเครื่องนี้', $withPanels['panels']['security_events']);
        $this->assertCount(1, $withPanels['points']); // จุดรายนาทีจาก Cache
    }
}
