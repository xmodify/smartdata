<?php

namespace Tests\Feature;

use App\Models\MraAudit;
use App\Models\MraCriteria;
use App\Models\MraSection;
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

    /**
     * เคสมาตรฐานตามคู่มือ: 7 เรื่องบังคับประเมินรายข้อ (ผ่านทั้งหมด ยกเว้น DS_DX ข้อ 1 ไม่ผ่าน)
     * ใช้ NA ในข้อที่คู่มืออนุญาต (DS_DX ข้อ 2,3,4,7 และ PE ข้อ 4) · 5 เรื่องที่ไม่บังคับ = NA ทั้งเรื่อง
     * → คะแนนเต็มต่ำสุด 56 ตามคู่มือ, ได้ 55
     */
    private function results(): array
    {
        $results = [];
        foreach (MraCriteria::type('ipd')->active()->ordered()->get() as $c) {
            if (!$c->is_required_all) {
                continue;
            }
            $r = $c->allow_na ? 'na' : 'pass';
            if ($c->section_code === 'DS_DX' && $c->item_no === 1) {
                $r = 'fail';
            }
            $results[$c->id] = ['result' => $r];
        }
        return $results;
    }

    private function sectionInputs(array $override = []): array
    {
        $inputs = [];
        foreach (MraSection::type('ipd')->get() as $s) {
            $inputs[$s->section_code] = ['status' => $s->is_required_all ? 'assessed' : 'na'];
        }
        return array_replace_recursive($inputs, $override);
    }

    private function score(array $results, array $sections): array
    {
        return app(MraScoringService::class)->scoreCompleteness(
            MraCriteria::type('ipd')->active()->ordered()->get(),
            $results,
            $sections,
            MraSection::type('ipd')->active()->get()->keyBy('section_code'),
        );
    }

    private function resultFor(string $section, int $itemNo): int
    {
        return MraCriteria::type('ipd')->where('section_code', $section)->where('item_no', $itemNo)->value('id');
    }

    public function test_seeder_matches_manual_structure(): void
    {
        $this->assertSame(12, MraSection::type('ipd')->count());
        $this->assertSame(106, MraCriteria::type('ipd')->active()->count());          // 11 เรื่อง × 9 + DS_OTHER 7
        $this->assertSame(7, MraCriteria::type('ipd')->active()->where('section_code', 'DS_OTHER')->count());
        $this->assertSame(7, MraSection::type('ipd')->where('is_required_all', true)->count());
        $this->assertSame(12, (int) MraSection::type('ipd')->where('section_code', 'NURSE')->value('section_order'));
        $this->assertSame(1, (int) MraSection::type('ipd')->where('section_code', 'NURSE')->value('max_deduct'));
        $this->assertSame(3, (int) MraCriteria::type('ipd')->where('section_code', 'PE')->where('item_no', 4)->value('na_requires_item'));
    }

    /** ปุ่มอัปเกรดบน production ใช้ syncJsonSeeds — ต้องได้เกณฑ์ครบ และอัปเดตถ้อยคำเดิมได้ */
    public function test_production_json_seed_sync_creates_and_updates_criteria(): void
    {
        MraCriteria::query()->delete();
        MraSection::query()->delete();

        (new \Database\Seeders\DatabaseSeeder())->syncJsonSeeds();
        $this->assertSame(106, MraCriteria::type('ipd')->active()->count());
        $this->assertSame(12, MraSection::type('ipd')->count());

        // ถ้อยคำเก่าบน production ต้องถูกอัปเดต และรันซ้ำต้องไม่เพิ่มแถวซ้ำ
        MraCriteria::type('ipd')->where('section_code', 'DS_DX')->where('item_no', 1)->update(['item_label' => 'old']);
        (new \Database\Seeders\DatabaseSeeder())->syncJsonSeeds();
        $this->assertStringContainsString('clinical term',
            MraCriteria::type('ipd')->where('section_code', 'DS_DX')->where('item_no', 1)->value('item_label'));
        $this->assertSame(108, MraCriteria::type('ipd')->count());
    }

    public function test_minimum_full_score_is_56(): void
    {
        $score = $this->score($this->results(), $this->sectionInputs());

        $this->assertSame(56, $score['full_score']);
        $this->assertSame(55, $score['sum_score']);
        $this->assertEqualsWithDelta(98.21, $score['percent_score'], 0.01);
        $this->assertCount(12, $score['sections']);
    }

    public function test_missing_and_no_score_zero_but_count_full(): void
    {
        $score = $this->score($this->results(), $this->sectionInputs([
            'CONSENT' => ['status' => 'missing'],
            'OPNOTE'  => ['status' => 'no'],
        ]));

        $this->assertSame(56 + 9, $score['full_score']);   // Operative note (No) นับคะแนนเต็ม 9
        $this->assertSame(55 - 9, $score['sum_score']);    // Informed consent (Missing) ได้ 0
    }

    public function test_nurses_note_deduction(): void
    {
        $score = $this->score($this->results(), $this->sectionInputs(['NURSE' => ['deduct' => 1]]));

        $this->assertSame(54, $score['sum_score']);
        $nurse = collect($score['sections'])->firstWhere('section_code', 'NURSE');
        $this->assertSame([9, 1, 8], [$nurse['raw_score'], $nurse['deduct'], $nurse['score']]);
    }

    public function test_required_section_cannot_be_na(): void
    {
        $this->expectException(ValidationException::class);
        $this->score($this->results(), $this->sectionInputs(['NURSE' => ['status' => 'na']]));
    }

    public function test_na_only_allowed_where_manual_permits(): void
    {
        $results = $this->results();
        $results[$this->resultFor('DS_DX', 9)] = ['result' => 'na'];   // ลายมือชื่อแพทย์ — ห้าม NA

        $this->expectException(ValidationException::class);
        $this->score($results, $this->sectionInputs());
    }

    public function test_physical_exam_item4_na_requires_item3_pass(): void
    {
        $results = $this->results();
        $results[$this->resultFor('PE', 3)] = ['result' => 'fail'];

        $this->expectException(ValidationException::class);
        $this->score($results, $this->sectionInputs());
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
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'issue',
            'overall_note' => 'Discharge summary ไม่สมบูรณ์',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J189', 'result' => 'correct']],
            'return' => 1,
            'returned_to' => 'นพ.ทดสอบ',
            'returned_note' => 'แก้ไข Discharge summary',
        ])->assertRedirect(route('mra.ipd'));

        $audit = MraAudit::first();
        $this->assertSame('returned', $audit->correction_status);
        $this->assertSame(56, (int) $audit->full_score);
        $this->assertSame(55, (int) $audit->sum_score);
        $this->assertSame(61, $audit->details()->count());   // รายข้อของ 7 เรื่องที่ประเมิน
        $this->assertSame(12, $audit->sections()->count());
        $this->assertSame('issue', $audit->overall_finding);
        $this->assertSame(1, $audit->codes()->count());
        $this->assertEquals(100.0, $audit->code_percent);

        $this->actingAs($admin)->put("/mra/ipd/{$audit->id}/corrected")->assertRedirect();
        $this->assertSame('corrected', $audit->fresh()->correction_status);

        // เปิดผลเดิมกลับมาแก้ไขได้ และหน้ารายการแสดง Top 5 จากผลรายเรื่อง
        $this->actingAs($admin)->get('/mra/ipd/form/690000001')->assertStatus(200)->assertSee('Overall finding');
        $this->actingAs($admin)->get('/mra/ipd')->assertStatus(200)->assertSee('Discharge summary: Diagnosis, Operation');
    }

    public function test_overall_finding_is_required(): void
    {
        $this->actingAs($this->admin())->post('/mra/ipd', [
            'an' => '690000001',
            'results' => $this->results(),
            'sections' => $this->sectionInputs(),
        ])->assertSessionHasErrors('overall_finding');
        $this->assertSame(0, MraAudit::count());
    }

    public function test_manual_page_is_accessible(): void
    {
        $this->actingAs($this->admin())->get('/mra/manual')
            ->assertStatus(200)
            ->assertSee('คู่มือการใช้งานระบบ Audit เวชระเบียน');
    }

    public function test_guest_is_redirected(): void
    {
        $this->get('/mra/ipd')->assertRedirect();
        $this->get('/mra/manual')->assertRedirect();
    }
}
