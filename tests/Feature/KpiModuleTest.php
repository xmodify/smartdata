<?php

namespace Tests\Feature;

use App\Models\KpiItem;
use App\Models\KpiUnit;
use App\Models\KpiResult;
use App\Models\KpiTemplate;
use App\Models\SysModule;
use App\Models\User;
use App\Services\Kpi\KpiService;
use App\Services\PermissionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KpiModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        Carbon::setTestNow('2026-12-07 09:00:00');
        // เส้นทางเดียวกับปุ่มอัปเกรดบน production
        (new DatabaseSeeder())->syncJsonSeeds();
        // ตัวอย่างตัวชี้วัด PCT 71 ตัว ใช้ทดสอบเท่านั้น (production นำเข้าจาก Excel)
        foreach (json_decode(file_get_contents(base_path('tests/fixtures/kpi_pct_2570.json')), true) as $table => $rows) {
            foreach ($rows as $row) {
                DB::table($table)->insert($row + ['created_at' => now(), 'updated_at' => now()]);
            }
        }
        PermissionService::clearAllCaches();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $username, string $role = 'user'): User
    {
        $user = User::create([
            'name' => 'KPI ' . $username, 'username' => $username, 'email' => $username . '@example.com',
            'password' => Hash::make('password123'), 'role' => $role, 'active' => 'Y',
        ]);
        if ($role !== 'admin') {
            DB::table('sys_user_modules')->insert([
                'user_id' => $user->id, 'module_id' => SysModule::where('code', 'kpi')->value('id'),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $user;
    }

    private function item(string $code): KpiItem
    {
        return KpiItem::where('template_code', $code)->firstOrFail();
    }

    public function test_production_upgrade_seeds_starting_lists_only_once(): void
    {
        $this->assertSame(4, DB::table('kpi_teams')->count());
        $this->assertSame(7, DB::table('kpi_categories')->count());
        $this->assertSame([], array_intersect(['kpi_templates', 'kpi_items'], array_keys(json_decode(file_get_contents(database_path('seeders/kpi_seeds.json')), true))));

        // ผู้ใช้ลบจริงแล้ว อัปเกรดอีกครั้งต้องไม่เติมกลับ
        DB::table('kpi_teams')->where('code', 'IC')->delete();
        (new DatabaseSeeder())->syncJsonSeeds();

        $this->assertSame(3, DB::table('kpi_teams')->count());
    }

    public function test_excel_form_round_trip_and_import(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');
        $viewer = $this->makeUser('kpi_viewer');

        $file = $this->actingAs($admin)->get('/kpi/settings/import/template?owner=team:PCT&year=2570')->assertOk()->streamedContent();
        $this->assertStringStartsWith('PK', $file);

        $good = [
            'ชื่อตัวชี้วัด*' => 'อัตรานำเข้าทดสอบ', 'หมวด' => 'หมวดใหม่ทดสอบ', 'ความถี่*' => 'รายเดือน', 'หน่วยนับ*' => 'ร้อยละ',
            'เงื่อนไขเป้า' => 'ไม่น้อยกว่า (≥)', 'ค่าเป้า' => '80%',
        ];
        $rows = [
            $good,
            $good, // ซ้ำในไฟล์เดียวกัน
            ['ชื่อตัวชี้วัด*' => 'แถวผิด', 'ความถี่*' => 'ทุกวัน', 'หน่วยนับ*' => 'ร้อยละ', 'ค่าเป้า' => 'มาก'],
            ['ชื่อตัวชี้วัด*' => ''], // แถวว่างข้าม
        ];
        $payload = ['owner' => 'team:IC', 'budget_year' => 2570, 'rows' => $rows];

        $this->actingAs($viewer)->postJson('/kpi/settings/import', $payload)->assertStatus(403);

        // ตรวจอย่างเดียวยังไม่บันทึก
        $preview = $this->actingAs($admin)->postJson('/kpi/settings/import', $payload)->assertOk()->json('results');
        $this->assertSame(['ready', 'duplicate', 'error'], array_column($preview, 'status'));
        $this->assertSame(0, KpiItem::where('owner_code', 'IC')->count());

        $this->actingAs($admin)->postJson('/kpi/settings/import', ['confirm' => true] + $payload)->assertOk()->assertJsonStructure(['redirect']);
        $item = KpiItem::where('owner_code', 'IC')->sole();
        $this->assertSame(['>=', 80.0, 'IC'], [$item->target_op, $item->target_value, $item->owner_name]);
        $this->assertSame([100, 1], [$item->template->multiplier, $item->template->frequency]);
        $this->assertSame('หมวดใหม่ทดสอบ', DB::table('kpi_categories')->where('code', $item->category_code)->value('name'));

        // นำเข้าไฟล์เดิมอีกรอบไม่เพิ่มซ้ำ
        $this->actingAs($admin)->postJson('/kpi/settings/import', ['confirm' => true] + $payload)->assertOk();
        $this->assertSame(1, KpiItem::where('owner_code', 'IC')->count());
    }

    public function test_periods_and_calculation_rules(): void
    {
        $this->assertSame(2570, KpiService::currentYear());
        $this->assertCount(2, KpiService::duePeriods(2570, 1)); // ต.ค. และ พ.ย.
        $this->assertCount(0, KpiService::duePeriods(2570, 3));
        $this->assertSame('พ.ย. 2569', KpiService::periodLabel(Carbon::parse('2026-11-01'), 1));
        $this->assertSame(25.0, KpiService::compute(1, 4, 100));
        $this->assertNull(KpiService::compute(1, 0, 100));
        $this->assertSame('no', KpiService::judge('<', 2, 2));
        $this->assertSame('ok', KpiService::judge('=', 0, 0));
        $this->assertSame('na', KpiService::judge(null, null, 5));
    }

    public function test_all_pages_open_for_admin(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');
        $item = $this->item('PCT-KPI10');

        foreach (['/kpi', '/kpi/org', '/kpi/teams', '/kpi/teams/PCT', '/kpi/units', "/kpi/items/{$item->id}",
            '/kpi/settings', '/kpi/settings?tab=teams', '/kpi/settings?tab=units', '/kpi/settings?tab=categories',
            '/kpi/settings?tab=tracking', '/kpi/settings/items/create', "/kpi/settings/items/{$item->id}/edit"] as $url) {
            $this->actingAs($admin)->get($url)->assertStatus(200);
        }
    }

    public function test_only_assigned_user_can_confirm_and_confirmed_result_is_locked(): void
    {
        $owner = $this->makeUser('kpi_owner');
        $other = $this->makeUser('kpi_other');
        $item = $this->item('PCT-KPI10');
        $item->users()->attach($owner->id);
        $payload = ['period' => '2026-11-01', 'a_value' => 1, 'b_value' => 20];

        $this->actingAs($other)->post("/kpi/items/{$item->id}/results", $payload)->assertStatus(403);
        $this->actingAs($owner)->get('/kpi')->assertOk()->assertSee($item->template->name);
        $this->actingAs($owner)->post("/kpi/items/{$item->id}/results", $payload)->assertRedirect();

        $result = KpiResult::firstOrFail();
        $this->assertSame(5.0, $result->value);
        $this->assertSame('<', $result->target_op);
        $this->actingAs($owner)->get("/kpi/items/{$item->id}")->assertOk()->assertSee('5%');

        // ยืนยันแล้ว: ผู้รับผิดชอบแก้เองไม่ได้
        $this->actingAs($owner)->post("/kpi/items/{$item->id}/results", $payload)->assertStatus(403);
        // รอบที่ยังไม่เริ่ม
        $this->actingAs($owner)->post("/kpi/items/{$item->id}/results", ['period' => '2027-05-01'] + $payload)
            ->assertSessionHasErrors('period');

        // ผู้ดูแลแก้ได้เมื่อมีเหตุผล และเก็บประวัติ
        $admin = $this->makeUser('1341800003078', 'admin');
        $this->actingAs($admin)->get("/kpi/items/{$item->id}?modal=1")->assertOk()
            ->assertSee('แนวโน้มรายรอบ')->assertSee('นิยามตัวชี้วัด')->assertSee('kpi-bar-', false)->assertDontSee('<html', false);
        $this->actingAs($admin)->post("/kpi/items/{$item->id}/results", $payload)->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post("/kpi/items/{$item->id}/results", ['a_value' => 0, 'reason' => 'นับผิด'] + $payload)->assertRedirect();
        $this->assertSame(0.0, $result->fresh()->value);
        $this->assertSame(1, DB::table('kpi_result_logs')->count());
    }

    public function test_settings_can_add_edit_and_remove_kpi(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');
        $viewer = $this->makeUser('kpi_viewer');

        $payload = [
            'budget_year' => 2570, 'owner' => 'team:IC', 'name' => 'อัตราการติดเชื้อทดสอบ',
            'multiplier' => 100, 'frequency' => 1, 'target_op' => '<', 'target_value' => 2, 'show_org' => 1,
        ];
        $this->actingAs($viewer)->post('/kpi/settings/items', $payload)->assertStatus(403);
        $this->actingAs($admin)->post('/kpi/settings/items', $payload)->assertRedirect();

        $item = KpiItem::where('owner_code', 'IC')->firstOrFail();
        $this->actingAs($admin)->get('/kpi/teams/IC')->assertSee('อัตราการติดเชื้อทดสอบ');
        $this->actingAs($admin)->put("/kpi/settings/items/{$item->id}", ['target_value' => 5] + $payload)->assertRedirect();
        $this->assertSame(5.0, $item->fresh()->target_value);

        // มีผลแล้ว: เปลี่ยนวิธีคิดไม่ได้ และปุ่มลบกลายเป็นยกเลิกใช้
        $this->actingAs($admin)->post("/kpi/items/{$item->id}/results", ['period' => '2026-11-01', 'a_value' => 1, 'b_value' => 10]);
        $this->actingAs($admin)->put("/kpi/settings/items/{$item->id}", ['multiplier' => 1000] + $payload)->assertSessionHasErrors('multiplier');
        $this->actingAs($admin)->delete("/kpi/settings/items/{$item->id}");
        $this->assertSame('N', $item->fresh()->active);

        $this->actingAs($admin)->post('/kpi/settings/copy-year', ['budget_year' => 2571]);
        $this->assertSame(71, KpiItem::where('budget_year', 2571)->count());

        $this->actingAs($admin)->post('/kpi/settings/teams', ['name' => 'HRD'])->assertRedirect();
        $this->actingAs($admin)->post('/kpi/settings/categories', ['name' => 'หมวดทดสอบ'])->assertRedirect();
    }

    public function test_owner_can_be_changed_and_results_follow(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');
        $item = $this->item('PCT-KPI10');
        $this->actingAs($admin)->post("/kpi/items/{$item->id}/results", ['period' => '2026-10-01', 'a_value' => 1, 'b_value' => 100]);
        $this->actingAs($admin)->get("/kpi/settings/items/{$item->id}/edit")->assertOk()->assertSee('data-has-results="1"', false);

        $data = ['name' => $item->template->name, 'multiplier' => 100, 'frequency' => 1];
        $this->actingAs($admin)->put("/kpi/settings/items/{$item->id}", ['owner' => 'team:IC'] + $data)->assertSessionHasNoErrors();
        $this->assertSame(['IC', 'IC'], [$item->fresh()->owner_code, $item->fresh()->owner_name]);
        $this->assertSame(1, $item->results()->count());

        // ย้ายไปเป็นระดับองค์กรได้ และต้องอยู่ในหน้าองค์กร
        $this->actingAs($admin)->put("/kpi/settings/items/{$item->id}", ['owner' => 'org:ORG'] + $data)->assertSessionHasNoErrors();
        $this->assertTrue($item->fresh()->show_org);
    }

    public function test_every_active_user_sees_kpi_but_settings_needs_write_permission(): void
    {
        $make = fn (string $name) => User::create([
            'name' => 'KPI ' . $name, 'username' => $name, 'email' => $name . '@example.com',
            'password' => Hash::make('password123'), 'role' => 'user', 'active' => 'Y',
        ]);
        $grantSettings = fn (User $u, bool $write) => DB::table('sys_user_sub_modules')->insert([
            'user_id' => $u->id, 'sub_module_id' => DB::table('sys_sub_modules')->where('code', 'kpi.settings')->value('id'),
            'can_create' => false, 'can_edit' => $write, 'can_delete' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $plain = $make('kpi_nogrant');
        $viewOnly = $make('kpi_viewsetting');
        $manager = $make('kpi_manager');
        $grantSettings($viewOnly, false);
        $grantSettings($manager, true);
        PermissionService::clearAllCaches();

        foreach ([$plain, $viewOnly, $manager] as $user) {
            foreach (['/kpi', '/kpi/org', '/kpi/teams', '/kpi/units'] as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
        $this->actingAs($plain)->get('/kpi')->assertDontSee('href="' . route('kpi.settings') . '"', false);
        $this->actingAs($plain)->get('/kpi/settings')->assertStatus(403);
        $this->actingAs($viewOnly)->get('/kpi/settings')->assertStatus(403);
        $this->actingAs($manager)->get('/kpi')->assertSee('href="' . route('kpi.settings') . '"', false);
        $this->actingAs($manager)->get('/kpi/settings')->assertOk();

        // หน้ากำหนดสิทธิ์เหลือให้เลือกเฉพาะตั้งค่า
        $admin = $this->makeUser('1341800003078', 'admin');
        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertSee('Smart KPI (1)')->assertDontSee('kpi.mine')->assertSee('kpi.settings');

        $plain->forceFill(['active' => 'N'])->save();
        PermissionService::clearAllCaches();
        $this->assertFalse($plain->fresh()->canModule('kpi.mine'));
    }

    public function test_tracking_pages_have_row_actions(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');
        $this->actingAs($admin)->get('/kpi/teams/PCT?year=2570')->assertOk()
            ->assertSee('ทำรายการ')->assertSee('modal=entry', false)->assertSee('id="kpiResultModal"', false)->assertSee('id="kpiItemModal"', false);

        // ผู้ดูอย่างเดียวไม่มีเมนูกรอกผล/แก้ไข
        $viewer = $this->makeUser('kpi_viewer');
        $this->actingAs($viewer)->get('/kpi/teams/PCT?year=2570')->assertOk()
            ->assertSee('ดูผลการดำเนินงาน')->assertDontSee('modal=entry', false)->assertDontSee('/edit"', false);
    }

    public function test_year_grid_saves_many_periods_at_once(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');
        $item = $this->item('PCT-KPI10');
        $url = "/kpi/items/{$item->id}/results/batch";

        $this->actingAs($admin)->get("/kpi/items/{$item->id}?modal=entry")->assertOk()->assertSee('rows[2026-10-01][a_value]', false);

        // รอบหนึ่งผิด = ไม่บันทึกเลย
        $this->actingAs($admin)->postJson($url, ['rows' => ['2026-10-01' => ['a_value' => 1, 'b_value' => 100], '2026-11-01' => ['a_value' => 1]]])->assertStatus(422);
        $this->assertSame(0, $item->results()->count());

        // ช่องว่างข้ามไป
        $rows = ['2026-10-01' => ['a_value' => 1, 'b_value' => 100], '2026-11-01' => ['no_case' => 1]];
        $this->actingAs($admin)->postJson($url, ['rows' => $rows])->assertOk()->assertJson(['saved' => 2]);

        // แก้ผลที่ยืนยันแล้วต้องมีเหตุผล และเก็บค่าเดิมเฉพาะรอบที่เปลี่ยน
        $rows['2026-10-01']['a_value'] = 3;
        $this->actingAs($admin)->postJson($url, ['rows' => $rows])->assertStatus(422);
        $this->actingAs($admin)->postJson($url, ['rows' => $rows, 'reason' => 'นับผิด'])->assertOk()->assertJson(['saved' => 1]);
        $this->assertSame(1, DB::table('kpi_result_logs')->count());

        // รอบที่ยังไม่จบ (ธ.ค. วันนี้ 7 ธ.ค.) และรอบอนาคตกรอกไม่ได้
        $this->actingAs($admin)->postJson($url, ['rows' => ['2026-12-01' => ['a_value' => 1, 'b_value' => 2]]])->assertStatus(422);
        $this->actingAs($admin)->postJson($url, ['rows' => ['2027-05-01' => ['a_value' => 1, 'b_value' => 2]]])->assertStatus(422);
    }

    public function test_manager_can_cancel_a_result_and_history_is_kept(): void
    {
        $owner = $this->makeUser('kpi_owner');
        $admin = $this->makeUser('1341800003078', 'admin');
        $item = $this->item('PCT-KPI10');
        $item->users()->attach($owner->id);
        $this->actingAs($owner)->post("/kpi/items/{$item->id}/results", ['period' => '2026-10-01', 'a_value' => 7, 'b_value' => 100]);
        $url = "/kpi/items/{$item->id}/results/" . KpiResult::sole()->id;

        // ผู้รับผิดชอบยกเลิกเองไม่ได้ / ผู้ดูแลต้องใส่เหตุผล / ผลของตัวชี้วัดอื่นยกเลิกข้ามไม่ได้
        $this->actingAs($owner)->deleteJson($url, ['reason' => 'x'])->assertStatus(403);
        $this->actingAs($admin)->deleteJson($url)->assertStatus(422);
        $this->actingAs($admin)->deleteJson(str_replace("items/{$item->id}/", 'items/' . $this->item('PCT-KPI01')->id . '/', $url), ['reason' => 'x'])->assertStatus(404);
        $this->actingAs($admin)->get("/kpi/items/{$item->id}?modal=entry")->assertSee('kpi-cancel-result', false);

        $this->actingAs($admin)->deleteJson($url, ['reason' => 'กรอกผิดเดือน'])->assertOk();
        $this->assertSame(0, KpiResult::count());
        $this->actingAs($admin)->get("/kpi/items/{$item->id}")->assertOk()
            ->assertSee('ยกเลิกผลรอบ ต.ค. 2569')->assertSee('กรอกผิดเดือน')->assertSee('7%');

        // กรอกใหม่ได้
        $this->actingAs($owner)->post("/kpi/items/{$item->id}/results", ['period' => '2026-10-01', 'a_value' => 1, 'b_value' => 100]);
        $this->assertSame(1, KpiResult::count());
    }

    public function test_monthly_table_on_tracking_pages(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');
        $item = $this->item('PCT-KPI10');
        $this->actingAs($admin)->post("/kpi/items/{$item->id}/results", ['period' => '2026-10-01', 'a_value' => 1, 'b_value' => 100]);

        $this->actingAs($admin)->get('/kpi/teams/PCT?year=2570')->assertSee('ตารางรายเดือน')->assertDontSee('<table class="table table-hover table-bordered align-middle mb-0 kpi-matrix"', false);
        $this->actingAs($admin)->get('/kpi/teams/PCT?year=2570&view=table')->assertOk()
            ->assertSee('kpi-matrix', false)->assertSee('ต.ค.<div class="fw-normal">69</div>', false)->assertSee('ก.ย.<div class="fw-normal">70</div>', false)->assertSee('1% ✓')->assertSee('kpi-cell-wait', false);

        $item->update(['show_org' => true]);
        $this->actingAs($admin)->get('/kpi/org?year=2570&view=table')->assertOk()->assertSee('1% ✓')->assertSee('เจ้าของ');
    }

    public function test_units_are_managed_in_smartdata(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');

        // หัวหน้าตั้งค่าต้องไม่มีช่องเลือกหน่วยงาน (มีเฉพาะหน้า KPI หน่วยงาน)
        $this->actingAs($admin)->get('/kpi/settings')->assertDontSee('name="unit"', false);

        $this->actingAs($admin)->post('/kpi/settings/units', ['name' => 'จุดบริการรวมทดสอบ'])->assertSessionHasNoErrors();
        $unit = KpiUnit::firstOrFail();
        $this->actingAs($admin)->post('/kpi/settings/items', [
            'budget_year' => 2570, 'owner' => "unit:{$unit->code}", 'name' => 'ตัวชี้วัดหน่วยทดสอบ', 'multiplier' => 0, 'frequency' => 1,
        ])->assertSessionHasNoErrors();

        // เปลี่ยนชื่อหน่วย ตัวชี้วัดเปลี่ยนตาม / มีตัวชี้วัดอยู่ลบไม่ได้
        $this->actingAs($admin)->put("/kpi/settings/units/{$unit->id}", ['name' => 'ชื่อใหม่'])->assertSessionHasNoErrors();
        $this->assertSame('ชื่อใหม่', KpiItem::where('owner_type', 'unit')->firstOrFail()->owner_name);
        $this->actingAs($admin)->delete("/kpi/settings/units/{$unit->id}")->assertSessionHas('error');
        $this->actingAs($admin)->get("/kpi/units?year=2570&unit={$unit->code}")->assertOk()->assertSee('ตัวชี้วัดหน่วยทดสอบ');
    }

    public function test_organization_kpi_without_team_or_unit(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');

        $this->actingAs($admin)->post('/kpi/settings/items', [
            'budget_year' => 2570, 'owner' => 'org:ORG', 'name' => 'อัตราความพึงพอใจทดสอบ',
            'multiplier' => 100, 'frequency' => 12, 'target_op' => '>=', 'target_value' => 80,
        ])->assertSessionHasNoErrors();

        $item = KpiItem::where('owner_type', 'org')->firstOrFail();
        $this->assertTrue($item->show_org);
        $this->actingAs($admin)->get('/kpi/org?year=2570')->assertOk()->assertSee('อัตราความพึงพอใจทดสอบ');
        $this->actingAs($admin)->get('/kpi/settings?year=2570&level=org')->assertOk()->assertSee('อัตราความพึงพอใจทดสอบ');
        $this->actingAs($admin)->get('/kpi/settings?year=2570&level=team')->assertOk()->assertDontSee('อัตราความพึงพอใจทดสอบ');

        // แก้ไขโดยไม่ได้ติ๊ก show_org ต้องยังอยู่ในหน้าองค์กร
        $this->actingAs($admin)->put("/kpi/settings/items/{$item->id}", [
            'name' => 'อัตราความพึงพอใจทดสอบ', 'multiplier' => 100, 'frequency' => 12, 'target_op' => '>=', 'target_value' => 85,
        ])->assertSessionHasNoErrors();
        $this->assertTrue($item->fresh()->show_org);

        // คัดลอก: ฟอร์มเติมชื่อเดิมให้ และชื่อซ้ำในเจ้าของเดียวกันบันทึกไม่ได้
        $this->actingAs($admin)->get("/kpi/settings/items/create?copy={$item->id}")->assertOk()->assertSee('อัตราความพึงพอใจทดสอบ');
        $copy = ['budget_year' => 2570, 'owner' => 'org:ORG', 'name' => 'อัตราความพึงพอใจทดสอบ', 'multiplier' => 100, 'frequency' => 12];
        $this->actingAs($admin)->postJson('/kpi/settings/items', $copy)->assertStatus(422);
        $this->actingAs($admin)->post('/kpi/settings/items', ['owner' => 'team:IC'] + $copy)->assertSessionHasNoErrors();
        $this->assertNotSame($item->template_code, KpiItem::where('owner_code', 'IC')->firstOrFail()->template_code);

        // ฟอร์มใน modal: ผิดตอบ 422 / ถูกตอบ URL
        $this->actingAs($admin)->putJson("/kpi/settings/items/{$item->id}", [])->assertStatus(422);
        $this->actingAs($admin)->putJson("/kpi/settings/items/{$item->id}", [
            'name' => 'อัตราความพึงพอใจทดสอบ', 'multiplier' => 100, 'frequency' => 12,
        ])->assertOk()->assertJsonStructure(['redirect']);

        $this->actingAs($admin)->delete("/kpi/settings/items/{$item->id}");
        $this->assertSoftDeleted($item);
        $this->assertSoftDeleted($item->template);
    }

    public function test_polish_and_edge_case_fixes(): void
    {
        $admin = $this->makeUser('1341800003078', 'admin');
        $item = $this->item('PCT-KPI10');
        $other = $this->item('PCT-KPI01');

        // บันทึก "ไม่มีเคส" ต้องแสดงป้าย "ไม่มีเคส" (ไม่แสดงเป็น "ดูแนวโน้ม") และฟอร์มแก้ไขล็อกช่องวิธีคิด/รอบ
        $this->actingAs($admin)->post("/kpi/items/{$item->id}/results", [
            'period' => '2026-11-01',
            'no_case' => 1,
        ])->assertRedirect();

        $this->actingAs($admin)->get('/kpi/teams/PCT?year=2570')->assertOk()
            ->assertSee('– ไม่มีเคส');
        $this->actingAs($admin)->get("/kpi/items/{$item->id}")->assertOk()
            ->assertSee('สถานะ: – ไม่มีเคส');
        $this->actingAs($admin)->get("/kpi/items/{$item->id}?modal=1")->assertOk()
            ->assertSee('– ไม่มีเคส')
            ->assertDontSee('หน้ารายละเอียด');
        // เมื่อยังไม่มีผลต้องแสดงข้อความแทนกล่องกราฟว่าง
        $this->actingAs($admin)->get("/kpi/items/{$other->id}?modal=1")->assertOk()
            ->assertSee('ยังไม่มีผลที่ยืนยันในปีงบนี้')
            ->assertDontSee('kpi-chart-scroll', false);
        // หลังยกเลิกผลต้องเห็นประวัติการแก้ไขใน modal ดูผลด้วย
        $result = KpiResult::where('item_id', $item->id)->firstOrFail();
        $this->actingAs($admin)->deleteJson("/kpi/items/{$item->id}/results/{$result->id}", ['reason' => 'ทดสอบยกเลิก'])->assertOk();
        $this->actingAs($admin)->get("/kpi/items/{$item->id}?modal=1")->assertOk()
            ->assertSee('ประวัติการแก้ไข')
            ->assertSee('ทดสอบยกเลิก');
        // บันทึกกลับเพื่อเช็กการล็อกวิธีคิด/รอบ
        $this->actingAs($admin)->post("/kpi/items/{$item->id}/results", [
            'period' => '2026-11-01',
            'no_case' => 1,
        ])->assertRedirect();
        $this->actingAs($admin)->get("/kpi/settings/items/{$item->id}/edit")->assertOk()
            ->assertSee('disabled', false)
            ->assertSee('<input type="hidden" name="multiplier"', false)
            ->assertSee('<input type="hidden" name="frequency"', false);

        // แก้ชื่อให้ซ้ำกับอีกตัวในเจ้าของ+ปีงบเดียวกันไม่ได้
        $this->actingAs($admin)->putJson("/kpi/settings/items/{$other->id}", [
            'name' => $item->template->name,
            'multiplier' => $other->template->multiplier,
            'frequency' => $other->template->frequency,
        ])->assertStatus(422)->assertJsonValidationErrors('name');

        // เปลี่ยนชื่อทีมต้องอัปเดต owner_name ใน kpi_items ตาม
        $team = \App\Models\KpiTeam::where('code', 'PCT')->firstOrFail();
        $this->actingAs($admin)->put("/kpi/settings/teams/{$team->id}", [
            'name' => 'PCT-NEW',
            'full_name' => $team->full_name,
        ])->assertSessionHasNoErrors();
        $this->assertSame('PCT-NEW', $item->fresh()->owner_name);

        // แท็บติดตามการส่งมีเมนู "ทำรายการ"
        $this->actingAs($admin)->get('/kpi/settings?tab=tracking&year=2570')->assertOk()
            ->assertSee('ทำรายการ')
            ->assertSee('แก้ไข / กำหนดผู้รับผิดชอบ');
    }

    public function test_moph_alert_reminders_manual_and_scheduled(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('moph_alert')) {
            \Illuminate\Support\Facades\Schema::create('moph_alert', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('client_id')->nullable();
                $table->string('secret')->nullable();
                $table->char('active', 1)->default('Y');
            });
        }
        DB::table('moph_alert')->insert(['name' => 'SmartData', 'client_id' => 'test-client', 'secret' => 'test-secret', 'active' => 'Y']);

        $admin = $this->makeUser('1341800003078', 'admin');
        $viewer = $this->makeUser('kpi_viewer');
        $staff1 = $this->makeUser('1100100100101');
        $staffNoCid = $this->makeUser('no_cid_user');

        // มอบหมายตัวชี้วัดรายเดือน 2 ตัวให้ staff1 (รวม 1 ข้อความ) และ 1 ตัวให้ staffNoCid (ข้ามเพราะไม่มี CID 13 หลัก)
        $item1 = $this->item('PCT-KPI02'); // รายเดือน
        $item2 = $this->item('PCT-KPI10'); // รายเดือน
        $item1->users()->sync([$staff1->id, $staffNoCid->id]);
        $item2->users()->sync([$staff1->id]);

        \Illuminate\Support\Facades\Http::fake([
            'https://morpromt2c.moph.go.th/alert/v3.1/messages' => \Illuminate\Support\Facades\Http::response(['message_code' => 200, 'message' => 'ok'], 200),
        ]);

        // ผู้ดูไม่มีสิทธิ์ส่งแจ้งเตือน
        $this->actingAs($viewer)->post('/kpi/settings/notify', ['budget_year' => 2570])->assertStatus(403);
        $this->actingAs($viewer)->post("/kpi/settings/items/{$item1->id}/notify")->assertStatus(403);

        // หน้าติดตามการส่งแสดงปุ่มแจ้งเตือนพร้อมจำนวนผู้รับผิดชอบ
        $this->actingAs($admin)->get('/kpi/settings?tab=tracking&year=2570')->assertOk()
            ->assertSee('แจ้งเตือนค้างส่งทั้งหมด')
            ->assertSee('แจ้งเตือนผู้รับผิดชอบ (MOPH Alert)');

        // กดแจ้งเตือนค้างส่งทั้งหมด: ยิง MOPH Alert แค่ 1 ครั้งให้ staff1 โดยรวมทั้ง 2 ตัวชี้วัด
        $this->actingAs($admin)->post('/kpi/settings/notify', ['budget_year' => 2570])
            ->assertRedirect()
            ->assertSessionHas('success');

        \Illuminate\Support\Facades\Http::assertSentCount(1);
        \Illuminate\Support\Facades\Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($item1, $item2) {
            return $request['cid'] === ['1100100100101']
                && str_contains($request['message_text'], $item1->template->name)
                && str_contains($request['message_text'], $item2->template->name);
        });

        // กดแจ้งเตือนรายตัวชี้วัด
        $this->actingAs($admin)->post("/kpi/settings/items/{$item1->id}/notify")
            ->assertRedirect()
            ->assertSessionHas('success');
        \Illuminate\Support\Facades\Http::assertSentCount(2);

        // ทดสอบคำสั่งอัตโนมัติ: วันที่ 7 ไม่ใช่วันแจ้งเตือน (1, 8, 11) -> ข้าม
        $this->artisan('kpi:send-reminders')->assertSuccessful();
        \Illuminate\Support\Facades\Http::assertSentCount(2);

        // วันที่ 8 (ใกล้ครบกำหนด): ส่ง 1 ครั้ง และรันซ้ำวันเดียวกันต้องไม่ส่งซ้ำ
        Carbon::setTestNow('2026-12-08 08:30:00');
        $this->artisan('kpi:send-reminders')->assertSuccessful();
        \Illuminate\Support\Facades\Http::assertSentCount(3);

        $this->artisan('kpi:send-reminders')->assertSuccessful();
        \Illuminate\Support\Facades\Http::assertSentCount(3);
    }

    public function test_reimport_applies_the_revised_digital_hospital_kpis(): void
    {
        $import = fn () => \App\Services\Kpi\KpiStrategySeedService::importHuataphan2570(2570);
        $link = fn (string $sp) => \App\Models\KpiStrategyLink::with('item.template')->where('sp_code', $sp)->sole();
        $import();

        // จำลองข้อมูลที่นำเข้าจากแผนฉบับก่อนแก้: นวัตกรรมใช้รหัส SP4.4.03 และยังไม่มีตัว PDPA
        $pdpa = $link('SP4.4.03');
        $pdpa->item->forceDelete();
        $pdpa->item->template->forceDelete();
        $pdpa->delete();
        $innovation = $link('SP4.4.04');
        $innovation->update(['sp_code' => 'SP4.4.03', 'sort_order' => 3]);
        $link('SP4.4.02')->item->template->update(['name' => 'อุบัติการณ์ข้อมูลรั่วไหล/ระบบหยุดชะงักจากภัยไซเบอร์ = 0 และผ่าน PDPA 100%']);

        $import();
        $import();

        $this->assertSame($innovation->item_id, $link('SP4.4.04')->item_id);
        $this->assertSame('SP4_4_03_PDPA', $link('SP4.4.03')->item->template_code);
        $this->assertSame('อุบัติการณ์ข้อมูลรั่วไหล/ระบบหยุดชะงักจากภัยไซเบอร์', $link('SP4.4.02')->item->template->name);
        $this->assertNotNull($link('SP1.2.05')->item);
        $this->assertSame(48, \App\Models\KpiStrategyLink::count());
    }

    public function test_strategic_plan_import_views_scoring_and_multi_year_rollover(): void
    {
        Carbon::setTestNow('2027-04-15'); // ปีงบ 2570 จบ Q1–Q2 แล้ว
        $admin = $this->makeUser('1341800003078', 'admin');
        $staff = $this->makeUser('staff_strategy_reader');

        // 1. นำเข้าโครงแผน รพ.หัวตะพาน 2570–2574 (Idempotent)
        $this->actingAs($admin)->post('/kpi/settings/strategy/import-huataphan', ['budget_year' => 2570])
            ->assertRedirect()
            ->assertSessionHas('success');

        $plan = \App\Models\KpiStrategicPlan::where('code', 'PLAN2570')->firstOrFail();
        $firstLinks = \App\Models\KpiStrategyLink::count();
        $this->assertGreaterThanOrEqual(40, $firstLinks);
        // ตรวจว่าจับคู่กับ KPI เดิมของ PCT (PCT-KPI13, PCT-KPI51) ไม่สร้างซ้ำ
        $pct51 = KpiItem::where('budget_year', 2570)->where('template_code', 'PCT-KPI51')->firstOrFail();
        $this->assertTrue(\App\Models\KpiStrategyLink::where('item_id', $pct51->id)->where('sp_code', 'SP1.2.01')->exists());
        $this->assertDatabaseMissing('kpi_items', ['budget_year' => 2570, 'template_code' => 'SP1_2_01']);

        // หน้าทีมนำ + จัดกลุ่มตามยุทธศาสตร์ + คู่มือการใช้งาน เปิดได้ปกติ
        $this->actingAs($staff)->get('/kpi/teams?year=2570')->assertOk()->assertSee('เชื่อมยุทธศาสตร์');
        $this->actingAs($staff)->get('/kpi/teams/PCT?year=2570&group=strategy')->assertOk()->assertSee('SP1.2.01');
        $this->actingAs($staff)->get('/kpi/manual')->assertOk()->assertSee('คู่มือการใช้งานระบบ Smart KPI');

        // นำเข้าซ้ำต้องไม่สร้างซ้ำ
        $this->actingAs($admin)->post('/kpi/settings/strategy/import-huataphan', ['budget_year' => 2570])
            ->assertRedirect();
        $this->assertSame($firstLinks, \App\Models\KpiStrategyLink::count());

        // 2. เจ้าหน้าที่ทุกคนเข้าศึกษาหน้าแผนยุทธศาสตร์ รพ. + Mind Map + KPI องค์กร (ภาพรวม/ตาราง/เทียบหลายปี) ได้อัตโนมัติ
        $this->actingAs($staff)->get('/kpi/strategy?year=2570')->assertOk()
            ->assertSee($plan->vision)
            ->assertSee('VALUE')
            ->assertSee('Core Competency');
        $this->actingAs($staff)->get('/kpi/strategy?year=2570&tab=mindmap&mode=live')->assertOk()
            ->assertSee('kpiMindmapShell');
        $this->actingAs($staff)->get('/kpi/org?year=2570')->assertOk()
            ->assertSee('SP0.0.01')
            ->assertSee('S1');
        $this->actingAs($staff)->get('/kpi/org?year=2570&view=trend')->assertOk()
            ->assertSee('2570')
            ->assertSee('2574');
        $this->actingAs($admin)->get('/kpi/settings?tab=strategy&year=2570')->assertOk()
            ->assertSee('แผนยุทธศาสตร์');

        // 3. ทดสอบชนิดค่าใหม่: ค่าติดลบ (EBITDA), ค่าสะสมล่าสุด (Risk Score), และเกรด/ระดับ (TPS)
        $ebitdaItem = KpiItem::where('budget_year', 2570)->where('template_code', 'SP2_2_01')->firstOrFail();
        $riskItem = KpiItem::where('budget_year', 2570)->where('template_code', 'SP2_2_02')->firstOrFail();
        $tpsItem = KpiItem::where('budget_year', 2570)->where('template_code', 'SP2_2_04')->firstOrFail();

        // กรอก EBITDA ติดลบใน Q1 และบวกใน Q2 (aggregation=latest -> ใช้ค่าล่าสุด +500000 = ผ่าน)
        $this->actingAs($admin)->post("/kpi/items/{$ebitdaItem->id}/results", [
            'period' => '2026-10-01',
            'a_value' => -250000,
            'analysis' => 'ต้นทุนยาสูงใน Q1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($admin)->post("/kpi/items/{$ebitdaItem->id}/results", [
            'period' => '2027-01-01',
            'a_value' => 500000,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(500000.0, KpiService::cumulative($ebitdaItem->results()->get(), $ebitdaItem->template->multiplier, $ebitdaItem->template->aggregation));

        // Risk Score: Q1 = 6, Q2 = 4 (aggregation=latest -> 4 <= 4 ผ่าน)
        $this->actingAs($admin)->post("/kpi/items/{$riskItem->id}/results", ['period' => '2026-10-01', 'a_value' => 6])->assertRedirect();
        $this->actingAs($admin)->post("/kpi/items/{$riskItem->id}/results", ['period' => '2027-01-01', 'a_value' => 4])->assertRedirect();
        $this->assertSame(4.0, KpiService::cumulative($riskItem->results()->get(), $riskItem->template->multiplier, $riskItem->template->aggregation));

        // TPS เกรด: เลือกค่า 2 (เกรด C < 3 = ไม่ผ่าน)
        $this->actingAs($admin)->post("/kpi/items/{$tpsItem->id}/results", ['period' => '2026-10-01', 'a_value' => 2, 'analysis' => 'รอปิดงบ'])->assertRedirect();
        $this->assertSame('C', KpiService::formatValue(2.0, 1, false, null, $tpsItem->template->scale_labels));

        // 4. ตรวจสูตรคะแนนยุทธศาสตร์ S2 (EBITDA ผ่าน, Risk ผ่าน, TPS ไม่ผ่าน -> 2/3 = 66.7%)
        $dash2570 = \App\Services\Kpi\KpiStrategyService::buildDashboard(2570, $plan);
        $s2 = collect($dash2570['strategies'])->firstWhere('code', 'S2');
        $this->assertSame(66.7, $s2['score']);
        $this->assertSame(66.7, $dash2570['overall']['score']); // มีเฉพาะ S2 ที่ประเมินแล้ว

        // โหมด proportional: TPS 2/3 = 66.67% -> เฉลี่ย (100 + 100 + 66.67) / 3 = 88.9%
        $plan->update(['scoring_mode' => 'proportional']);
        $dashProp = \App\Services\Kpi\KpiStrategyService::buildDashboard(2570, $plan->fresh());
        $s2Prop = collect($dashProp['strategies'])->firstWhere('code', 'S2');
        $this->assertSame(88.9, $s2Prop['score']);
        $plan->update(['scoring_mode' => 'pass_fail']);

        // 5. คัดลอกขึ้นปีงบถัดไป 2571: สายเชื่อมกลยุทธ์และรหัส SP ตามไปด้วย + ประวัติ 2570 ไม่เปลี่ยน
        $this->actingAs($admin)->post('/kpi/settings/copy-year', [
            'budget_year' => 2571,
            'use_prev_as_baseline' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $ebitda2571 = KpiItem::where('budget_year', 2571)->where('template_code', 'SP2_2_01')->firstOrFail();
        $this->assertSame(2570, $ebitda2571->baseline_year);
        $this->assertSame(500000.0, $ebitda2571->baseline_value);
        $this->assertSame('SP2.2.01', $ebitda2571->strategyLinks()->value('sp_code'));

        // แก้เป้าของปี 2571 แล้วตรวจว่าย้อนดูปี 2570 คะแนนและเป้าไม่เปลี่ยน
        $ebitda2571->update(['target_value' => 1000000]);
        $dash2570After = \App\Services\Kpi\KpiStrategyService::buildDashboard(2570, $plan);
        $this->assertSame(66.7, $dash2570After['overall']['score']);
        $this->assertSame(0.0, $ebitdaItem->fresh()->target_value);

        // 6. ทดสอบรันรหัส SP อัตโนมัติเมื่อผูก KPI ใหม่เข้ากลยุทธ์
        $tactic = \App\Models\KpiStrategicNode::where('plan_id', $plan->id)->where('node_type', 'tactic')->where('code', '1.4')->firstOrFail();
        $nextSp = \App\Services\Kpi\KpiStrategyService::nextSpCode($tactic, 2570);
        $this->assertSame('SP1.4.02', $nextSp);
    }
}
