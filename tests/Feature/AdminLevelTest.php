<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** ผู้ดูแลโปรแกรม vs ผู้ดูแลระบบ */
class AdminLevelTest extends TestCase
{
    use RefreshDatabase;

    private const PROGRAMMER_ONLY_ROUTES = [
        'admin.system.index', 'admin.monitor.index', 'admin.ai.settings',
        'admin.ai.bms_sessions', 'admin.ai.failures', 'license.index',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        $this->seed(ModuleRegistrySeeder::class);
        PermissionService::clearAllCaches();
    }

    private function programmer(): User
    {
        return User::factory()->create(['username' => PermissionService::SUPER_ADMIN_USERNAME, 'role' => 'admin', 'active' => 'Y']);
    }

    private function systemAdmin(): User
    {
        return User::factory()->create(['username' => 'system_admin', 'role' => 'admin', 'active' => 'Y']);
    }

    public function test_system_admin_only_gets_users_knowledge_and_all_work_modules(): void
    {
        $admin = $this->systemAdmin();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.ai.knowledge'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.users.index'));

        foreach (self::PROGRAMMER_ONLY_ROUTES as $route) {
            $this->actingAs($admin)->get(route($route))->assertForbidden();
        }
        $this->actingAs($admin)->postJson(route('admin.upgrade_structure'), ['action' => 'get_steps'])->assertForbidden();
        $this->actingAs($admin)->postJson(route('admin.git_pull'))->assertForbidden();
        $this->actingAs($admin)->postJson(route('admin.monitor.backup.run'))->assertForbidden();
        $this->actingAs($admin)->get('/debug-log')->assertForbidden();

        $adminMenu = $admin->accessibleModules()->firstWhere('code', 'admin')->activeSubModules->pluck('code')->sort()->values()->all();
        $this->assertSame(['admin.ai_knowledge', 'admin.users'], $adminMenu);
        $this->assertTrue($admin->canAccessMainModule('welfare'));
        $this->assertTrue($admin->canAccessMainModule('hosxp'));
    }

    public function test_programmer_keeps_every_admin_menu(): void
    {
        $programmer = $this->programmer();

        $this->actingAs($programmer)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($programmer)->get(route('admin.ai.failures'))->assertOk();
        $this->assertCount(8, $programmer->accessibleModules()->firstWhere('code', 'admin')->activeSubModules);
    }

    public function test_system_admin_cannot_take_over_programmer_account(): void
    {
        $programmer = $this->programmer();
        $admin = $this->systemAdmin();
        $password = $programmer->password;
        $payload = ['name' => 'x', 'email' => 'x@example.com', 'username' => 'changed', 'role' => 'user'];

        $this->actingAs($admin)->put(route('admin.users.reset_password', $programmer))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.users.update', $programmer), $payload)->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $programmer))->assertForbidden();

        $this->assertSame($password, $programmer->fresh()->password);
        $this->assertSame('admin', $programmer->fresh()->role);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('ป้องกันไว้');
    }

    public function test_system_admin_cannot_create_programmer_account(): void
    {
        $this->actingAs($this->systemAdmin())->post(route('admin.users.store'), [
            'name' => 'x', 'email' => 'x@example.com', 'username' => PermissionService::SUPER_ADMIN_USERNAME,
            'password' => 'password123', 'role' => 'admin',
        ])->assertForbidden();

        $this->assertFalse(User::where('username', PermissionService::SUPER_ADMIN_USERNAME)->exists());
    }

    public function test_programmer_cannot_lock_themselves_out(): void
    {
        $programmer = $this->programmer();

        $this->actingAs($programmer)->put(route('admin.users.update', $programmer), [
            'name' => 'ชื่อใหม่', 'email' => $programmer->email, 'username' => 'changed', 'role' => 'user',
            'password' => 'newpassword1',
        ])->assertRedirect();

        $fresh = $programmer->fresh();
        $this->assertSame('ชื่อใหม่', $fresh->name);
        $this->assertSame(PermissionService::SUPER_ADMIN_USERNAME, $fresh->username);
        $this->assertSame('admin', $fresh->role);
        $this->assertSame('Y', $fresh->active);
        $this->assertTrue(Hash::check('newpassword1', $fresh->password));
    }
}
