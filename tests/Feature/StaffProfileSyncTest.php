<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StaffProfileSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffProfileSyncTest extends TestCase
{
    use RefreshDatabase;

    private const CID = '1234567890123';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');

        // Backoffice จำลอง — ห้ามให้เทสต์แตะฐานจริง
        config(['database.connections.backoffice' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('backoffice');
        $bo = DB::connection('backoffice');
        $bo->statement('CREATE TABLE hrd_person (ID INTEGER, HR_CID TEXT, HR_POSITION_ID INTEGER, HR_DEPARTMENT_SUB_SUB_ID INTEGER, HR_PERSON_TYPE_ID INTEGER, HR_STATUS_ID INTEGER)');
        $bo->statement('CREATE TABLE hrd_position (HR_POSITION_ID INTEGER, HR_POSITION_NAME TEXT)');
        $bo->statement('CREATE TABLE hrd_department_sub_sub (HR_DEPARTMENT_SUB_SUB_ID INTEGER, HR_DEPARTMENT_SUB_SUB_NAME TEXT)');
        $bo->statement('CREATE TABLE hrd_person_type (HR_PERSON_TYPE_ID INTEGER, HR_PERSON_TYPE_NAME TEXT)');
        $bo->statement('CREATE TABLE hrd_status (HR_STATUS_ID INTEGER, HR_STATUS_NAME TEXT)');
        $bo->table('hrd_position')->insert(['HR_POSITION_ID' => 1, 'HR_POSITION_NAME' => 'พยาบาลวิชาชีพ']);
        $bo->table('hrd_department_sub_sub')->insert(['HR_DEPARTMENT_SUB_SUB_ID' => 56, 'HR_DEPARTMENT_SUB_SUB_NAME' => 'งานการพยาบาลผู้ป่วยหนัก']);
        $bo->table('hrd_person_type')->insert(['HR_PERSON_TYPE_ID' => 1, 'HR_PERSON_TYPE_NAME' => 'ข้าราชการ']);
        $bo->table('hrd_status')->insert([['HR_STATUS_ID' => 1, 'HR_STATUS_NAME' => 'ทำงานปกติ'], ['HR_STATUS_ID' => 5, 'HR_STATUS_NAME' => 'ลาออก']]);
        // คนเดียวมี 2 แถว: แถวที่ทำงานปกติต้องชนะ แม้ ID น้อยกว่า
        $bo->table('hrd_person')->insert([
            ['ID' => 10, 'HR_CID' => self::CID, 'HR_POSITION_ID' => 1, 'HR_DEPARTMENT_SUB_SUB_ID' => 56, 'HR_PERSON_TYPE_ID' => 1, 'HR_STATUS_ID' => 1],
            ['ID' => 20, 'HR_CID' => self::CID, 'HR_POSITION_ID' => 1, 'HR_DEPARTMENT_SUB_SUB_ID' => 56, 'HR_PERSON_TYPE_ID' => 1, 'HR_STATUS_ID' => 5],
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['username' => 'sync_admin', 'role' => 'admin', 'active' => 'Y']);
    }

    private function staff(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['username' => self::CID, 'role' => 'user', 'active' => 'Y']);
    }

    public function test_profession_is_derived_from_position_name(): void
    {
        foreach ([
            'พยาบาลวิชาชีพ' => 'nurse',
            'พนักงานช่วยการพยาบาล' => 'support',
            'พนักงานช่วยเหลือคนไข้' => 'support',
            'นายแพทย์' => 'doctor',
            'ทันตแพทย์' => 'dentist',
            'แพทย์แผนไทย' => 'thai_med',
            'นักเทคนิคการแพทย์' => 'medtech',
            'เจ้าพนักงานเวชกิจฉุกเฉิน' => 'emergency',
            'เภสัชกร' => 'pharmacist',
            'เจ้าพนักงานเภสัชกรรม' => 'other',
            'นักวิชาการคอมพิวเตอร์' => 'other',
        ] as $position => $code) {
            $this->assertSame($code, StaffProfileSyncService::professionFromPosition($position), $position);
        }
        $this->assertNull(StaffProfileSyncService::professionFromPosition(''));
    }

    public function test_sync_one_user_copies_profile_without_touching_permissions(): void
    {
        $staff = $this->staff(['allow_copilot' => 'N']);

        $response = $this->actingAs($this->admin())->postJson(route('admin.users.hr_sync', $staff));

        $response->assertOk()->assertJsonPath('profile.position_name', 'พยาบาลวิชาชีพ');
        $this->assertStringNotContainsString(self::CID, $response->getContent());

        $staff->refresh();
        $this->assertSame(10, (int) $staff->hr_person_id);
        $this->assertSame('งานการพยาบาลผู้ป่วยหนัก', $staff->department_name);
        $this->assertSame('ทำงานปกติ', $staff->hr_status_name);
        $this->assertSame('nurse', $staff->profession_code);
        $this->assertNotNull($staff->hr_synced_at);
        $this->assertSame('user', $staff->role);
        $this->assertSame('N', $staff->allow_copilot);
        $this->assertSame(0, $staff->sysModules()->count());
    }

    public function test_sync_all_preview_saves_nothing_and_reports_unmatched(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();

        $response = $this->actingAs($admin)->postJson(route('admin.users.hr_sync_all'), ['preview' => true]);

        $response->assertOk()
            ->assertJsonPath('changes.0.user_id', $staff->id)
            ->assertJsonPath('unmatched.0.user_id', $admin->id);
        $this->assertStringNotContainsString(self::CID, $response->getContent());
        $this->assertNull($staff->fresh()->position_name);

        $this->actingAs($admin)->postJson(route('admin.users.hr_sync_all'))->assertOk();
        $this->assertSame('พยาบาลวิชาชีพ', $staff->fresh()->position_name);
    }

    public function test_manual_profession_is_kept(): void
    {
        $staff = $this->staff(['profession_code' => 'doctor', 'profession_is_manual' => true]);

        $this->actingAs($this->admin())->postJson(route('admin.users.hr_sync', $staff))->assertOk();

        $this->assertSame('doctor', $staff->fresh()->profession_code);
    }

    public function test_backoffice_failure_keeps_existing_data(): void
    {
        $staff = $this->staff(['position_name' => 'ตำแหน่งเดิม']);
        DB::connection('backoffice')->statement('DROP TABLE hrd_person');

        $this->actingAs($this->admin())->postJson(route('admin.users.hr_sync', $staff))->assertStatus(503);

        $this->assertSame('ตำแหน่งเดิม', $staff->fresh()->position_name);
    }

    public function test_non_admin_cannot_sync_and_users_page_renders(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff)->postJson(route('admin.users.hr_sync_all'))->assertForbidden();

        $this->actingAs($this->admin())->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('ดึงข้อมูลบุคลากรทุกคน')
            ->assertSee('edit_profession_code', false);
    }
}
