<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IpdWaitDchSummaryPublicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
    }

    public function test_public_summary_route_needs_no_login_but_detail_pages_still_do(): void
    {
        $this->assertNotSame(200, $this->get('/dashboard/ipd_wait_dchsummary')->getStatusCode());
        $this->assertNotSame(200, $this->get('/dashboard/ipd_wait_dchsummary/diags/690000001')->getStatusCode());

        $route = app('router')->getRoutes()->getByName('ipd.wait_dchsummary.summary');
        $this->assertNotNull($route);
        $this->assertNotContains('auth', $route->gatherMiddleware());
        $this->assertContains('throttle:60,1', $route->gatherMiddleware());
    }

    public function test_public_summary_view_renders_totals_without_patient_identifiers(): void
    {
        $html = view('dashboard.ipd_wait_dchsummary_public', [
            'chart_data' => ['doctors' => ['นพ.ทดสอบ'], 'non_diagtext' => [2], 'wait_audit' => [1], 'non_icd10' => [3]],
            'totals' => ['non_diagtext' => 2, 'wait_audit' => 1, 'non_icd10' => 3],
            'budget_year_select' => collect([(object) ['LEAVE_YEAR_ID' => 2570, 'LEAVE_YEAR_NAME' => 'ปีงบประมาณ 2570']]),
            'budget_year' => 2570,
            'start_date' => null,
            'end_date' => null,
        ])->render();

        $this->assertStringContainsString('noindex', $html);
        $this->assertStringContainsString(json_encode('นพ.ทดสอบ'), $html);
        $this->assertStringNotContainsString('tableDiagText', $html);
        $this->assertStringNotContainsString('ดูวินิจฉัย', $html);
        $this->assertStringNotContainsString('dataTable', $html);
    }
    public function test_logged_in_user_with_permission_is_redirected_to_detail_page(): void
    {
        (new ModuleRegistrySeeder())->run();
        PermissionService::clearAllCaches();
        $admin = User::create([
            'name' => 'Admin Test',
            'username' => '1341800003078',
            'email' => 'admin_summary@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'active' => 'Y',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard/ipd_wait_dchsummary/summary?budget_year=2570')
            ->assertRedirect(route('ipd.wait_dchsummary', ['budget_year' => 2570]));
    }
}
