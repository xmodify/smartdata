<?php

namespace Tests\Feature;

use App\Models\SysModule;
use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ModulePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        (new ModuleRegistrySeeder())->run();
        PermissionService::clearAllCaches();
    }

    public function test_all_twelve_modules_and_sub_module_routes_are_valid(): void
    {
        $modules = SysModule::where('is_active', true)->with('activeSubModules')->get();
        $this->assertCount(13, $modules);

        foreach ($modules as $mod) {
            $this->assertGreaterThan(0, $mod->activeSubModules->count(), "Module {$mod->code} has no sub-modules");
            foreach ($mod->activeSubModules as $sub) {
                $url = $sub->getUrl();
                $this->assertNotEquals('#', $url, "Sub-module {$sub->code} has invalid route {$sub->route_name}");
            }
        }
    }

    public function test_admin_can_access_hub_and_admin_module_pages(): void
    {
        $admin = User::create([
            'name' => 'Admin Tester',
            'username' => '1341800003078',
            'email' => 'admin_test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'active' => 'Y',
        ]);

        $this->actingAs($admin)->get('/dashboard')->assertStatus(200)->assertSee('SmartData');
        $this->actingAs($admin)->get('/hosxp')->assertStatus(200);
        $this->actingAs($admin)->get('/hosxp/opd')->assertStatus(200);
        $this->actingAs($admin)->get('/hosxp/ipd')->assertStatus(200);
        $this->actingAs($admin)->get('/hosxp/er')->assertStatus(200);
        $this->actingAs($admin)->get('/hosxp/lab')->assertStatus(200);
        $this->actingAs($admin)->get('/hosxp/stats')->assertStatus(200);
        $this->actingAs($admin)->get('/hosxp/refer')->assertStatus(200);
        $this->actingAs($admin)->get('/hosxp/death')->assertStatus(200);
        $this->actingAs($admin)->get('/dashboards')->assertRedirect('/hosxp');
        $this->actingAs($admin)->get('/mra/opd')->assertStatus(200);
        $this->actingAs($admin)->get('/mra/ipd')->assertStatus(200);
        $this->actingAs($admin)->get('/admin')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
    }

    public function test_module_middleware_enforces_main_module_access_from_sys_user_modules(): void
    {
        $user = User::create([
            'name' => 'Regular HOSxP User',
            'username' => 'test_hosxp_01',
            'email' => 'test_hosxp_01@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'active' => 'Y',
        ]);

        $hosxpMod = SysModule::where('code', 'hosxp')->firstOrFail();
        $user->sysModules()->sync([$hosxpMod->id]);
        PermissionService::clearUserCache($user->id);

        // Hub shows assigned modules and hides unassigned modules
        $this->actingAs($user)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('HOSxP')
            ->assertDontSee('Dashboards')
            ->assertDontSee('ศูนย์ยืม-คืน');

        // Allowed main modules & their routes (including merged HOSxP monitors)
        $this->actingAs($user)->get('/hosxp')->assertStatus(200);
        $this->actingAs($user)->get('/hosxp/opd')->assertStatus(200);
        $this->actingAs($user)->get('/dashboards')->assertRedirect('/hosxp');
        $this->assertTrue($user->fresh()->canModule('dashboard.ipd_wait_dch'));
        $this->assertTrue($user->fresh()->canModule('dashboard.oapp'));
        $this->assertFalse($user->fresh()->canModule('dashboard.backup_hosxp'));

        // Unauthorized main modules must return 403
        $this->actingAs($user)->get('/backoffice/hrd')->assertStatus(403);
        $this->actingAs($user)->get('/backoffice/hrd/checkin')->assertStatus(403);
        $this->actingAs($user)->get('/backoffice/salary')->assertStatus(403);
        $this->actingAs($user)->get('/backoffice/asset')->assertStatus(403);
        $this->actingAs($user)->get('/lend')->assertStatus(403);
        $this->actingAs($user)->get('/admin')->assertStatus(403);
    }

    public function test_admin_can_assign_main_modules_to_user_via_user_update(): void
    {
        $admin = User::create([
            'name' => 'Admin Manager',
            'username' => '1341800003078',
            'email' => 'admin_mgr@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'active' => 'Y',
        ]);

        $user = User::create([
            'name' => 'HR Staff',
            'username' => 'hr_user_01',
            'email' => 'hr_user_01@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'active' => 'Y',
        ]);

        $hrMod = SysModule::where('code', 'hr_payroll')->firstOrFail();

        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'HR Staff',
            'email' => 'hr_user_01@example.com',
            'username' => 'hr_user_01',
            'role' => 'user',
            'active' => '1',
            'module_ids' => [$hrMod->id],
        ])->assertRedirect('/admin/users');

        $this->assertTrue($user->fresh()->canAccessMainModule('hr_payroll'));
        $this->assertTrue($user->fresh()->canModule('backoffice.hrd.checkin'));
        $this->assertFalse($user->fresh()->canAccessMainModule('hosxp'));
        $this->assertFalse($user->fresh()->canAccessMainModule('lend'));
    }

    public function test_admin_can_restrict_user_to_specific_sub_modules(): void
    {
        $admin = User::create([
            'name' => 'Admin SubMgr',
            'username' => '1341800003078',
            'email' => 'admin_sub@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'active' => 'Y',
        ]);

        $user = User::create([
            'name' => 'Restricted Phar Staff',
            'username' => 'phar_only_01',
            'email' => 'phar_only_01@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'active' => 'Y',
        ]);

        $hosxpMod = SysModule::where('code', 'hosxp')->firstOrFail();
        $pharSub = \App\Models\SysSubModule::where('code', 'hosxp.phar')->firstOrFail();
        $waitDchSub = \App\Models\SysSubModule::where('code', 'dashboard.ipd_wait_dch')->firstOrFail();

        // Assign hosxp restricted to hosxp.phar + dashboard.ipd_wait_dch only
        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'Restricted Phar Staff',
            'email' => 'phar_only_01@example.com',
            'username' => 'phar_only_01',
            'role' => 'user',
            'active' => '1',
            'module_ids' => [$hosxpMod->id],
            'sub_module_ids' => [$pharSub->id, $waitDchSub->id],
        ])->assertRedirect('/admin/users');

        $fresh = $user->fresh();
        // Allowed: hosxp.phar & dashboard.ipd_wait_dch
        $this->assertTrue($fresh->canModule('hosxp.phar'));
        $this->assertTrue($fresh->canModule('dashboard.ipd_wait_dch'));

        // Restricted out within hosxp: hosxp.opd, hosxp.overview, dashboard.oapp must be denied
        $this->assertFalse($fresh->canModule('hosxp.opd'));
        $this->assertFalse($fresh->canModule('hosxp.overview'));
        $this->assertFalse($fresh->canModule('dashboard.oapp'));
        $this->actingAs($fresh)->get('/hosxp/opd')->assertStatus(403);
        $this->actingAs($fresh)->get('/hosxp')->assertStatus(403);
        $this->actingAs($fresh)->get('/dashboards')->assertRedirect('/hosxp/phar');

        // Hub entry URL for hosxp should smartly point directly to /hosxp/phar
        $accessibleHosxp = $fresh->accessibleModules()->firstWhere('code', 'hosxp');
        $this->assertNotNull($accessibleHosxp);
        $this->assertCount(2, $accessibleHosxp->activeSubModules);
        $this->assertStringContainsString('/hosxp/phar', $accessibleHosxp->resolved_entry_url);
    }

    public function test_crud_action_permissions_for_skpcard_create_edit_delete(): void
    {
        $admin = User::create([
            'name' => 'Admin CRUD',
            'username' => '1341800003078',
            'email' => 'admin_crud@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'active' => 'Y',
        ]);

        $user = User::create([
            'name' => 'SKP Staff',
            'username' => 'skp_staff_01',
            'email' => 'skp_staff_01@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'active' => 'Y',
        ]);

        $skpMod = SysModule::where('code', 'skpcard')->firstOrFail();
        $skpSub = \App\Models\SysSubModule::where('code', 'skpcard.index')->firstOrFail();

        // 1. Main module only (no CRUD sub_perms) => can VIEW, CANNOT create/edit/delete
        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'SKP Staff',
            'email' => 'skp_staff_01@example.com',
            'username' => 'skp_staff_01',
            'role' => 'user',
            'active' => '1',
            'module_ids' => [$skpMod->id],
        ])->assertRedirect('/admin/users');

        $fresh = $user->fresh();
        $this->assertTrue($fresh->canModule('skpcard.index', 'view'));
        $this->assertFalse($fresh->canModule('skpcard.index', 'create'));
        $this->assertFalse($fresh->canModule('skpcard.index', 'edit'));
        $this->assertFalse($fresh->canModule('skpcard.index', 'delete'));
        $this->actingAs($fresh)->post('/skpcard', [])->assertStatus(403);

        // 2. Grant create + edit ONLY (no delete) via sub_perms
        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'SKP Staff',
            'email' => 'skp_staff_01@example.com',
            'username' => 'skp_staff_01',
            'role' => 'user',
            'active' => '1',
            'module_ids' => [$skpMod->id],
            'sub_perms' => [
                [
                    'sub_module_id' => $skpSub->id,
                    'can_create' => 1,
                    'can_edit' => 1,
                    'can_delete' => 0,
                ],
            ],
        ])->assertRedirect('/admin/users');

        $card = \App\Models\Skpcard::create([
            'cid' => '1234567890123',
            'name' => 'Test Card Holder',
            'buy_date' => '2026-12-01',
            'ex_date' => '2027-12-01',
            'price' => '1500',
        ]);

        $fresh2 = $user->fresh();
        $this->assertTrue($fresh2->canModule('skpcard.index', 'view'));
        $this->assertTrue($fresh2->canModule('skpcard.index', 'create'));
        $this->assertTrue($fresh2->canModule('skpcard.index', 'edit'));
        $this->assertFalse($fresh2->canModule('skpcard.index', 'delete'));
        $this->actingAs($fresh2)->delete("/skpcard/{$card->id}")->assertStatus(403);
        $this->assertDatabaseHas('skpcards', ['id' => $card->id]);
    }
}
