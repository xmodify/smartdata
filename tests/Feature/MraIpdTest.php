<?php

namespace Tests\Feature;

use App\Models\MraAudit;
use App\Models\MraCriteria;
use App\Models\User;
use App\Services\Mra\MraHosxpService;
use App\Services\Mra\MraScoringService;
use App\Services\PermissionService;
use Database\Seeders\ModuleRegistrySeeder;
use Database\Seeders\MraCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class MraIpdTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        (new ModuleRegistrySeeder())->run();
        (new MraCriteriaSeeder())->run();
        PermissionService::clearAllCaches();

        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('wards')->andReturn([]);
        $hosxp->shouldReceive('getIpdCase')->andReturn([
            'case' => (object) [
                'an' => '690000001', 'hn' => '000123', 'patient_name' => 'ทดสอบ ระบบ',
                'regdate' => '2026-11-01', 'dchdate' => '2026-11-05', 'ward' => '01', 'ward_name' => 'อายุรกรรม',
                'los' => 4, 'pdx' => 'J189', 'drg' => '04530', 'adjrw' => 0.9, 'pttype' => '89',
                'doctor_code' => 'D01', 'doctor_name' => 'นพ.ทดสอบ',
            ],
            'diags' => [(object) ['icd10' => 'J189', 'diagtype' => '1', 'icd_name' => 'Pneumonia']],
            'procs' => [],
            'precheck' => [],
        ]);
        $this->app->instance(MraHosxpService::class, $hosxp);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Tester', 'username' => '1341800003078', 'email' => 'admin_mra@example.com',
            'password' => Hash::make('password123'), 'role' => 'admin', 'active' => 'Y',
        ]);
    }

    /** ประเมินทุกข้อ: กลุ่ม 1 ผ่านทั้งหมด ยกเว้น 1 ข้อไม่ผ่าน, กลุ่ม 2 NA */
    private function results(): array
    {
        $results = [];
        $failed = false;
        foreach (MraCriteria::type('ipd')->ordered()->get() as $c) {
            $r = $c->is_required_all ? 'pass' : 'na';
            if ($c->is_required_all && !$failed) {
                $r = 'fail';
                $failed = true;
            }
            $results[$c->id] = ['result' => $r];
        }
        return $results;
    }

    public function test_seeder_creates_12_sections_of_9_items(): void
    {
        $this->assertSame(108, MraCriteria::type('ipd')->count());
        $this->assertSame(7, MraCriteria::type('ipd')->where('is_required_all', true)->distinct()->count('section_code'));
    }

    /** ปุ่มอัปเกรดบน production ใช้ syncJsonSeeds — ต้องได้เกณฑ์ครบโดยไม่ต้องรัน MraCriteriaSeeder */
    public function test_production_json_seed_sync_creates_criteria(): void
    {
        MraCriteria::query()->delete();

        (new \Database\Seeders\DatabaseSeeder())->syncJsonSeeds();
        $this->assertSame(108, MraCriteria::type('ipd')->count());

        // รันซ้ำต้องไม่เพิ่มแถวซ้ำ
        (new \Database\Seeders\DatabaseSeeder())->syncJsonSeeds();
        $this->assertSame(108, MraCriteria::type('ipd')->count());
    }

    public function test_completeness_score_excludes_na_sections(): void
    {
        $score = app(MraScoringService::class)->scoreCompleteness(
            MraCriteria::type('ipd')->active()->ordered()->get(), $this->results()
        );

        $this->assertSame(63, $score['full_score']);   // 7 เรื่อง × 9
        $this->assertSame(62, $score['sum_score']);
        $this->assertEqualsWithDelta(98.41, $score['percent_score'], 0.01);
    }

    public function test_required_section_cannot_be_all_na(): void
    {
        $results = $this->results();
        foreach (MraCriteria::type('ipd')->where('section_code', 'NURSE')->get() as $c) {
            $results[$c->id] = ['result' => 'na'];
        }

        $this->expectException(ValidationException::class);
        app(MraScoringService::class)->scoreCompleteness(MraCriteria::type('ipd')->active()->get(), $results);
    }

    public function test_coding_score(): void
    {
        $r = app(MraScoringService::class)->scoreCoding([
            ['code_type' => 'pdx', 'original_code' => 'j189', 'result' => 'correct'],
            ['code_type' => 'sdx', 'original_code' => 'E119', 'expected_code' => 'E118', 'result' => 'wrong'],
            ['code_type' => 'sdx', 'expected_code' => 'N179', 'result' => 'under'],
            ['code_type' => 'proc', 'original_code' => '9671', 'result' => 'correct'],
        ]);

        $this->assertSame(4, $r['code_total']);
        $this->assertSame(2, $r['code_correct']);
        $this->assertEquals(50.0, $r['code_percent']);
        $this->assertSame('J189', $r['codes'][0]['original_code']);
    }

    public function test_store_audit_and_return_then_mark_corrected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/mra/ipd')->assertStatus(200);
        $this->actingAs($admin)->get('/mra/ipd/form/690000001')->assertStatus(200)->assertSee('Nurses');

        $this->actingAs($admin)->post('/mra/ipd', [
            'an' => '690000001',
            'results' => $this->results(),
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J189', 'result' => 'correct']],
            'return' => 1,
            'returned_to' => 'นพ.ทดสอบ',
            'returned_note' => 'แก้ไข Discharge summary',
        ])->assertRedirect(route('mra.ipd'));

        $audit = MraAudit::first();
        $this->assertSame('returned', $audit->correction_status);
        $this->assertSame(63, (int) $audit->full_score);
        $this->assertSame(108, $audit->details()->count());
        $this->assertSame(1, $audit->codes()->count());
        $this->assertEquals(100.0, $audit->code_percent);

        $this->actingAs($admin)->put("/mra/ipd/{$audit->id}/corrected")->assertRedirect();
        $this->assertSame('corrected', $audit->fresh()->correction_status);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get('/mra/ipd')->assertRedirect();
    }
}
