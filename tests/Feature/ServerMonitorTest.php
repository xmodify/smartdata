<?php

namespace Tests\Feature;

use App\Models\ServerAlert;
use App\Models\ServerHost;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\ServerMonitor\ServerMonitorService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ServerMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        (new ModuleRegistrySeeder())->run();
        PermissionService::clearAllCaches();

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'username' => PermissionService::superAdminUsername(),
            'email' => 'super@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'active' => 'Y',
        ]);

        $this->admin = User::create([
            'name' => 'Hospital Admin',
            'username' => '1111111111111',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'active' => 'Y',
        ]);

        $this->regularUser = User::create([
            'name' => 'Regular Staff',
            'username' => '2222222222222',
            'email' => 'staff@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'active' => 'Y',
        ]);
    }

    public function test_permissions_follow_option_a(): void
    {
        // Regular user blocked
        $this->actingAs($this->regularUser)->get('/admin/servers')->assertStatus(403);

        // Admin can view index but does NOT see super_admin buttons or modals
        $this->actingAs($this->admin)->get('/admin/servers')
            ->assertStatus(200)
            ->assertSee('Server Monitor')
            ->assertDontSee('จัดการ / อัปเดต Agent')
            ->assertDontSee('ทดสอบ MOPH Alert')
            ->assertDontSee('id="agentDownloadModal"', false)
            ->assertDontSee('id="testAlertModal"', false)
            ->assertDontSee('id="hostModal"', false)
            ->assertDontSee('id="tab-settings"', false);

        // Super Admin sees all 3 buttons, separate modals, and settings tab
        $this->actingAs($this->superAdmin)->get('/admin/servers')
            ->assertStatus(200)
            ->assertSee('id="agentDownloadModal"', false)
            ->assertSee('id="testAlertModal"', false)
            ->assertSee('id="hostModal"', false)
            ->assertSee('id="tab-settings"', false)
            ->assertSee('ตั้งค่าแจ้งเตือน');

        // Admin CANNOT add host / change settings / rotate token
        $this->actingAs($this->admin)->postJson('/admin/servers', [
            'name' => 'Blocked Host',
            'host_kind' => 'vm',
            'role_tag' => 'web',
            'os_type' => 'linux',
        ])->assertStatus(403);

        $this->actingAs($this->admin)->putJson('/admin/servers/settings', [
            'offline_minutes' => 5,
        ])->assertStatus(403);

        // Super Admin CAN create host with multiple roles and gets one-time token (only hash stored in DB)
        $res = $this->actingAs($this->superAdmin)->postJson('/admin/servers', [
            'name' => 'VM SmartData Prod',
            'code' => 'vm-smartdata-prod',
            'host_kind' => 'vm',
            'role_tags' => ['web', 'proxy', 'app'],
            'os_type' => 'linux',
            'expected_services' => 'httpd,mariadb,php-fpm,smartdata-ai,firewalld,fail2ban',
            'ssl_domains' => 'smartdata.example.org',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $token = $res->json('token');
        $this->assertStringStartsWith('sdm_', $token);

        $host = ServerHost::where('code', 'vm-smartdata-prod')->firstOrFail();
        $this->assertEquals('web,proxy,app', $host->role_tag);
        $this->assertEquals(['web', 'proxy', 'app'], $host->roleTags());
        $this->assertEquals(hash('sha256', $token), $host->token_hash);
        $this->assertNotEquals($token, $host->token_hash);

        // Admin can view host detail but does NOT see edit button/modal
        $this->actingAs($this->admin)->get("/admin/servers/{$host->id}")
            ->assertStatus(200)
            ->assertSee('VM SmartData Prod')
            ->assertDontSee('id="editHostModal"', false);

        // Super Admin can edit host details
        $this->actingAs($this->superAdmin)->get("/admin/servers/{$host->id}")
            ->assertStatus(200)
            ->assertSee('id="editHostModal"', false);

        $this->actingAs($this->superAdmin)->putJson("/admin/servers/{$host->id}", [
            'name' => 'VM Web-App Edited',
            'host_kind' => 'vmware',
            'os_type' => 'linux',
            'role_tags' => ['web', 'proxy'],
            'ip_address' => '10.10.1.99',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertEquals('VM Web-App Edited', $host->fresh()->name);
        $this->assertEquals('web,proxy', $host->fresh()->role_tag);
    }

    public function test_ingest_validates_hmac_and_triggers_moph_alert_on_service_down(): void
    {
        Http::fake([
            'https://morpromt2c.moph.go.th/alert/v3.1/messages' => Http::response(['message_code' => 200, 'message' => 'ok'], 200),
        ]);

        if (!Schema::hasTable('moph_alert')) {
            Schema::create('moph_alert', function ($table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('client_id')->nullable();
                $table->string('secret')->nullable();
                $table->string('active', 1)->default('Y');
            });
        }

        \DB::table('moph_alert')->insert([
            'name' => 'SmartData',
            'client_id' => 'test-client',
            'secret' => 'test-secret',
            'active' => 'Y',
        ]);

        $host = ServerHost::create([
            'code' => 'vm-prod',
            'name' => 'VM SmartData Prod',
            'host_kind' => 'vm',
            'role_tag' => 'web',
            'os_type' => 'linux',
            'expected_services' => ['httpd', 'mariadb', 'php-fpm', 'smartdata-ai', 'firewalld', 'fail2ban'],
            'status' => 'pending',
            'is_active' => true,
        ]);

        $token = app(ServerMonitorService::class)->generateTokenForHost($host);

        $payload = json_encode([
            'collected_at' => now()->toIso8601String(),
            'system' => [
                'os_name' => 'AlmaLinux 9.4',
                'hostname' => 'smartdata-vm',
                'ip_address' => '10.10.1.11',
                'agent_version' => '1.0.0',
                'uptime_seconds' => 86400,
            ],
            'metrics' => [
                'cpu_percent' => 32.5,
                'load_1m' => 0.8,
                'mem_percent' => 54.0,
                'mem_used_mb' => 4096,
                'mem_total_mb' => 8192,
                'disk_percent' => 61.2,
                'disk_used_gb' => 48.0,
                'disk_total_gb' => 80.0,
                'disk_mount' => '/',
            ],
            'disks' => [
                ['mount' => '/', 'device' => '/dev/sda1', 'fs_type' => 'xfs', 'used_gb' => 48.0, 'total_gb' => 80.0, 'used_percent' => 61.2],
            ],
            'services' => [
                ['name' => 'httpd', 'type' => 'systemd', 'status' => 'running', 'detail' => 'active (running)'],
                ['name' => 'mariadb', 'type' => 'systemd', 'status' => 'stopped', 'detail' => 'inactive (dead)'],
            ],
            'ssl_checks' => [
                ['domain' => 'smartdata.example.org', 'ok' => true, 'days_remaining' => 5, 'expires_at' => now()->addDays(5)->toDateString()],
            ],
            'security_events' => [
                ['event_type' => 'ssh_failed_login', 'severity' => 'high', 'source_ip' => '203.0.113.10', 'target_account' => 'root', 'summary' => 'SSH failed 12 times', 'hit_count' => 12],
            ],
        ]);

        // Bad signature -> 401
        $ts = (string) time();
        $this->call('POST', '/api/server-monitor/ingest', [], [], [], [
            'HTTP_AUTHORIZATION' => "Bearer {$token}",
            'HTTP_X_TIMESTAMP' => $ts,
            'HTTP_X_SIGNATURE' => str_repeat('a', 64),
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(401);

        // Valid signature -> 200
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", $token);
        $this->call('POST', '/api/server-monitor/ingest', [], [], [], [
            'HTTP_AUTHORIZATION' => "Bearer {$token}",
            'HTTP_X_TIMESTAMP' => $ts,
            'HTTP_X_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(200)->assertJson(['ok' => true]);

        $host->refresh();
        $this->assertEquals('critical', $host->status);
        $this->assertEquals('AlmaLinux 9.4', $host->os_name);

        // Alerts created for mariadb down, ssl expiring <= 7d, and ssh high security event
        $this->assertDatabaseHas('server_alerts', ['host_id' => $host->id, 'rule_code' => 'service_down', 'status' => 'open']);
        $this->assertDatabaseHas('server_alerts', ['host_id' => $host->id, 'rule_code' => 'ssl_expiry', 'severity' => 'critical']);
        $this->assertDatabaseHas('server_alerts', ['host_id' => $host->id, 'rule_code' => 'security_ssh_failed_login', 'status' => 'open']);

        // Admin CAN acknowledge alert
        $alert = ServerAlert::where('rule_code', 'service_down')->firstOrFail();
        $this->actingAs($this->admin)->postJson("/admin/servers/alerts/{$alert->id}/ack", [
            'ack_note' => 'กำลังตรวจสอบ mariadb',
        ])->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertEquals('acknowledged', $alert->fresh()->status);

        // MOPH Alert default: send to Super Admin ONLY (notify_admins defaults to 'N')
        Http::assertSent(function ($request) {
            $cids = $request['cid'] ?? [];
            return in_array(PermissionService::superAdminUsername(), $cids, true)
                && !in_array('1111111111111', $cids, true);
        });
    }

    public function test_parent_offline_suppresses_child_vm_offline_alert(): void
    {
        $esxi = ServerHost::create([
            'code' => 'esxi-host-01',
            'name' => 'VMware ESXi 01',
            'host_kind' => 'hypervisor',
            'role_tag' => 'app',
            'os_type' => 'esxi',
            'last_seen_at' => now()->subMinutes(10),
            'status' => 'online',
            'is_active' => true,
        ]);

        $vm = ServerHost::create([
            'code' => 'vm-child-01',
            'name' => 'VM SmartData Child',
            'host_kind' => 'vm',
            'parent_host_id' => $esxi->id,
            'role_tag' => 'web',
            'os_type' => 'linux',
            'last_seen_at' => now()->subMinutes(10),
            'status' => 'online',
            'is_active' => true,
        ]);

        app(ServerMonitorService::class)->checkOfflineHostsAndPrune();

        $this->assertDatabaseHas('server_alerts', ['host_id' => $esxi->id, 'rule_code' => 'host_offline', 'status' => 'open']);
        $this->assertDatabaseMissing('server_alerts', ['host_id' => $vm->id, 'rule_code' => 'host_offline']);
    }

    public function test_agent_download_requires_super_admin_or_valid_host_token(): void
    {
        // Admin (not super_admin) cannot download from web route
        $this->actingAs($this->admin)->get('/admin/servers/agent/download/linux')->assertStatus(403);
        $this->actingAs($this->admin)->get('/admin/servers/agent/download/windows')->assertStatus(403);

        // Super admin can download both Linux and Windows artifacts (including one-click zips)
        $this->actingAs($this->superAdmin)->get('/admin/servers/agent/download/linux')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/admin/servers/agent/download/windows')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/admin/servers/agent/download/linux-zip')->assertStatus(200)->assertHeader('content-type', 'application/zip');
        $this->actingAs($this->superAdmin)->get('/admin/servers/agent/download/windows-zip')->assertStatus(200)->assertHeader('content-type', 'application/zip');

        // API token-guarded download rejects missing/bad token
        $this->getJson('/api/server-monitor/agent/linux')->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer bad_token_123456789012345')
            ->getJson('/api/server-monitor/agent/windows')->assertStatus(401);

        // Valid host token can download Linux/Windows binary & scripts
        $host = ServerHost::create([
            'code' => 'vm-dl-test',
            'name' => 'VM DL Test',
            'host_kind' => 'vm',
            'role_tag' => 'app',
            'os_type' => 'windows',
            'status' => 'pending',
            'is_active' => true,
        ]);
        $token = app(ServerMonitorService::class)->generateTokenForHost($host);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->get('/api/server-monitor/agent/windows')->assertStatus(200);
        $this->withHeader('Authorization', "Bearer {$token}")
            ->get('/api/server-monitor/agent/install-ps1')->assertStatus(200);

        $service = app(ServerMonitorService::class);
        $cmd = $service->buildInstallCommand($host, $token);
        $this->assertStringContainsString('install-ps1', $cmd);
        $this->assertStringContainsString("Remove-Item 'install-sd-agent.ps1'", $cmd);

        $winRotate = $service->buildRotateTokenCommand($host, $token);
        $this->assertStringContainsString('config.json', $winRotate);
        $this->assertStringContainsString($token, $winRotate);
        $this->assertStringContainsString('Start-ScheduledTask SmartDataServerAgent', $winRotate);

        $linuxHost = ServerHost::create([
            'code' => 'vm-dl-linux',
            'name' => 'VM DL Linux',
            'host_kind' => 'vm',
            'role_tag' => 'app',
            'os_type' => 'linux',
            'status' => 'pending',
            'is_active' => true,
        ]);
        $linuxToken = $service->generateTokenForHost($linuxHost);
        $linuxCmd = $service->buildInstallCommand($linuxHost, $linuxToken);
        $this->assertStringContainsString('install-sh', $linuxCmd);
        $this->assertStringEndsWith('; rm -f /tmp/install-sd-agent.sh', $linuxCmd);

        $linuxRotate = $service->buildRotateTokenCommand($linuxHost, $linuxToken);
        $this->assertStringContainsString('sed -i', $linuxRotate);
        $this->assertStringContainsString($linuxToken, $linuxRotate);
        $this->assertStringContainsString('systemctl restart smartdata-agent', $linuxRotate);
    }

    public function test_mode_b_skips_normal_db_snapshots_and_live_uses_cache_only(): void
    {
        $host = ServerHost::create([
            'code' => 'vm-mode-b',
            'name' => 'VM Mode B Test',
            'host_kind' => 'vmware',
            'role_tag' => 'web',
            'os_type' => 'linux',
            'status' => 'pending',
            'is_active' => true,
        ]);

        $svc = app(ServerMonitorService::class);

        // 1. First normal healthy report -> inserts 1 hourly baseline snapshot
        $basePayload = [
            'collected_at' => now()->toIso8601String(),
            'system' => ['os_name' => 'AlmaLinux 9.4', 'hostname' => 'vm-b', 'agent_version' => '1.2.0'],
            'metrics' => ['cpu_percent' => 15.0, 'mem_percent' => 40.0, 'mem_used_mb' => 2048, 'mem_total_mb' => 8192, 'disk_percent' => 30.0, 'disk_mount' => '/'],
            'services' => [['name' => 'httpd', 'type' => 'systemd', 'status' => 'running']],
        ];
        $svc->ingest($host, $basePayload);
        $this->assertEquals(1, $host->snapshots()->count());

        // 2. Second normal healthy report within same hour -> does NOT insert another row
        $svc->ingest($host->fresh(), $basePayload);
        $this->assertEquals(1, $host->snapshots()->count());

        // 3. Live frame with top_processes -> updates Cache only, ZERO new DB rows
        $svc->touchLiveWatch($host);
        $liveRes = $svc->ingest($host->fresh(), [
            'live' => true,
            'collected_at' => now()->toIso8601String(),
            'system' => ['os_name' => 'AlmaLinux 9.4', 'hostname' => 'vm-b', 'agent_version' => '1.2.0'],
            'metrics' => ['cpu_percent' => 22.0, 'mem_percent' => 41.0, 'mem_used_mb' => 2100, 'mem_total_mb' => 8192, 'disk_percent' => 30.0, 'disk_mount' => '/'],
            'top_processes' => [
                ['pid' => 1234, 'name' => 'mariadbd', 'cpu_percent' => 12.5, 'mem_percent' => 18.0, 'mem_mb' => 1440.0],
            ],
        ]);
        $this->assertTrue($liveRes['config']['live_mode']);
        $this->assertEquals(5, $liveRes['config']['interval_sec']);
        $this->assertEquals(1, $host->snapshots()->count());

        $state = $svc->getLiveState($host);
        $this->assertCount(1, $state['top_processes']);
        $this->assertEquals('mariadbd', $state['top_processes'][0]['name']);

        // 3b. Supports union of Top 10 RAM + Top 10 CPU from Agent v1.3.1+ (capped at 20)
        $manyProcs = [];
        for ($i = 1; $i <= 25; $i++) {
            $manyProcs[] = ['pid' => 2000 + $i, 'name' => "proc-{$i}", 'cpu_percent' => 1.0, 'mem_percent' => 1.0, 'mem_mb' => 100.0];
        }
        $svc->ingest($host->fresh(), [
            'live' => true,
            'collected_at' => now()->toIso8601String(),
            'system' => ['os_name' => 'AlmaLinux 9.7', 'hostname' => 'vm-b', 'agent_version' => '1.3.1'],
            'metrics' => ['cpu_percent' => 22.0, 'mem_percent' => 41.0, 'mem_used_mb' => 2100, 'mem_total_mb' => 8192, 'disk_percent' => 30.0, 'disk_mount' => '/'],
            'top_processes' => $manyProcs,
        ]);
        $this->assertCount(20, $svc->getLiveState($host)['top_processes']);

        // 4. Abnormal spike (disk >= 85%) -> inserts snapshot immediately
        $abnormal = $basePayload;
        $abnormal['metrics']['disk_percent'] = 90.0;
        $svc->ingest($host->fresh(), $abnormal);
        $this->assertEquals(2, $host->snapshots()->count());

        // 5. ผิดปกติค้าง: นาทีถัดไปไม่บันทึกซ้ำ จนครบ 5 นาทีจึงบันทึกอีกจุด
        \Carbon\Carbon::setTestNow(now()->addMinute());
        $svc->ingest($host->fresh(), $abnormal);
        $this->assertEquals(2, $host->snapshots()->count());
        \Carbon\Carbon::setTestNow(now()->addMinutes(4));
        $svc->ingest($host->fresh(), $abnormal);
        $this->assertEquals(3, $host->snapshots()->count());
        \Carbon\Carbon::setTestNow();
    }
}
