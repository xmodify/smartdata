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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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
        Cache::flush();
        Cache::put(\App\Services\Mra\MraAiAssistService::GB10_HEALTH_CACHE_PREFIX . md5('http://192.168.1.100:4000/v1'), false, 60);
        PermissionService::clearAllCaches();

        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('wards')->andReturn([]);
        $hosxp->shouldReceive('getIpdLiveStatus')->andReturn([
            '690000001' => (object) [
                'an' => '690000001', 'pdx' => 'J181', 'drg' => '04530', 'adjrw' => 1.25,
                'hosxp_audited' => true, 'hosxp_audit_datetime' => '2026-12-07 10:00:00',
                'hosxp_audit_doctor' => 'นพ.ออดิท', 'hosxp_audit_items' => 1,
            ],
        ]);
        $hosxp->shouldReceive('getIpdCase')->andReturn([
            'case' => (object) [
                'an' => '690000001', 'hn' => '000123', 'patient_name' => 'ทดสอบ ระบบ',
                'regdate' => '2026-11-01', 'dchdate' => '2026-11-05', 'ward' => '01', 'ward_name' => 'อายุรกรรม',
                'los' => 4, 'pdx' => 'J189', 'drg' => '04530', 'adjrw' => 0.9, 'pttype' => '89',
                'doctor_code' => 'D01', 'doctor_name' => 'นพ.ทดสอบ',
            ],
            'diags' => [(object) ['icd10' => 'J189', 'diagtype' => '1', 'icd_name' => 'Pneumonia']],
            'procs' => [],
            'doctorDiags' => [
                (object) [
                    'diagtype' => '1', 'diag_text' => 'pneumonia', 'diag_datetime' => '2026-11-05 10:00:00',
                    'audit_ok' => 'Y', 'audit_diag_text' => 'lobar pneumonia', 'audit_diagtype' => '1',
                    'audit_datetime' => '2026-11-06 09:00:00', 'doctor_name' => 'นพ.ทดสอบ', 'audit_doctor_name' => 'นพ.ออดิท',
                ],
            ],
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

        // เปิดผลเดิมกลับมาแก้ไขได้ และหน้ารายการแสดง Top 5 + แจ้งเตือน HOSxP อัปเดตแล้ว
        $this->actingAs($admin)->get('/mra/ipd/form/690000001')
            ->assertStatus(200)
            ->assertSee('Overall finding')
            ->assertSee('lobar pneumonia');
        $this->actingAs($admin)->get('/mra/ipd')
            ->assertStatus(200)
            ->assertSee('Discharge summary: Diagnosis, Operation')
            ->assertSee('HOSxP อัปเดตแล้ว')
            ->assertSee('J181');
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

    public function test_search_and_random_forward_chart_status_filter(): void
    {
        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('wards')->andReturn([]);
        $hosxp->shouldReceive('getIpdLiveStatus')->andReturn([]);
        $hosxp->shouldReceive('searchIpd')->once()->with(Mockery::on(fn ($f) => ($f['chart_status'] ?? null) === 'coded'))->andReturn([]);
        $hosxp->shouldReceive('randomIpd')->once()->with(Mockery::on(fn ($f) => ($f['chart_status'] ?? null) === 'wait_hosxp_audit'), 10)->andReturn([]);
        $this->app->instance(MraHosxpService::class, $hosxp);

        $admin = $this->admin();
        $this->actingAs($admin)->getJson('/mra/ipd/search')->assertOk()->assertJson(['data' => []]);
        $this->actingAs($admin)->getJson('/mra/ipd/random?chart_status=wait_hosxp_audit&n=10')->assertOk()->assertJson(['data' => []]);
        $this->actingAs($admin)->getJson('/mra/ipd/search?chart_status=invalid')->assertStatus(422);
    }

    public function test_random_by_percent_samples_from_all_cases_of_the_month(): void
    {
        $october = fn ($f) => ($f['start_date'] ?? null) === '2026-10-01' && ($f['end_date'] ?? null) === '2026-10-31';

        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('countIpd')->once()->with(Mockery::on($october))->andReturn(245);
        // 10% ของ 245 = 24.5 → ปัดขึ้นเป็น 25
        $hosxp->shouldReceive('randomIpd')->once()->with(Mockery::on($october), 25)->andReturn([]);
        $this->app->instance(MraHosxpService::class, $hosxp);

        $admin = $this->admin();
        $this->actingAs($admin)->getJson('/mra/ipd/random?month=2026-10&unit=percent&n=10')
            ->assertOk()
            ->assertJsonPath('sample.total', 245)
            ->assertJsonPath('sample.target', 25)
            ->assertJsonPath('sample.capped', false);

        $this->actingAs($admin)->getJson('/mra/ipd/random?month=2026-10&unit=percent&n=101')->assertStatus(422);
        $this->actingAs($admin)->getJson('/mra/ipd/random?month=2026-13')->assertStatus(422);
    }

    public function test_index_filters_by_audit_month_or_whole_budget_year(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/mra/ipd?budget_year=2570&month=11')
            ->assertOk()
            ->assertViewHas('start_date', '2026-11-01')
            ->assertViewHas('end_date', '2026-11-30');

        $this->actingAs($admin)->get('/mra/ipd?budget_year=2570&month=2')
            ->assertViewHas('start_date', '2027-02-01')
            ->assertViewHas('end_date', '2027-02-28');

        $this->actingAs($admin)->get('/mra/opd?budget_year=2570')
            ->assertOk()
            ->assertViewHas('start_date', '2026-10-01')
            ->assertViewHas('end_date', '2027-09-30');
    }
    public function test_search_month_defaults_to_current_month_of_current_budget_year(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-14 09:30:00');
        $admin = $this->admin();

        foreach (['/mra/ipd', '/mra/opd'] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('<option value="2026-12" data-month="12" selected', false);
        }
    }

    public function test_index_defaults_to_current_month_until_whole_year_is_chosen(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-14 09:30:00');
        $admin = $this->admin();
        $month = (int) date('n');
        $start = date('Y-m-01');

        $this->actingAs($admin)->get('/mra/ipd')
            ->assertViewHas('month', $month)
            ->assertViewHas('start_date', $start);
        $this->actingAs($admin)->get('/mra/opd?month=&budget_year=2570')
            ->assertViewHas('month', null)
            ->assertViewHas('start_date', '2026-10-01');
    }

    public function test_audit_date_can_be_backdated_within_allowed_range(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-14 09:30:00');
        $admin = $this->admin();
        $payload = [
            'an' => '690000001', 'results' => $this->results(), 'sections' => $this->sectionInputs(),
            'overall_finding' => 'no_issue',
        ];

        // จำหน่าย 5 พ.ย.: ก่อนวันจำหน่ายและวันอนาคตไม่ได้
        foreach (['2026-11-04', '2026-12-15'] as $invalid) {
            $this->actingAs($admin)->postJson('/mra/ipd', $payload + ['audit_date' => $invalid])
                ->assertStatus(422)->assertJsonValidationErrors('audit_date');
        }
        $this->assertSame(0, MraAudit::count());

        $this->actingAs($admin)->postJson('/mra/ipd', $payload + ['audit_date' => '2026-11-25'])->assertOk();
        $audit = MraAudit::ipd()->firstOrFail();
        $this->assertSame('2026-11-25 09:30', $audit->audit_date->format('Y-m-d H:i'));
        $this->actingAs($admin)->get('/mra/ipd?budget_year=2570&month=11')
            ->assertViewHas('audits', fn ($a) => $a->count() === 1);

        // แก้ใบเดิมโดยไม่ส่งวันที่ → วันเดิมคงอยู่
        $this->actingAs($admin)->putJson("/mra/ipd/{$audit->id}", $payload)->assertOk();
        $this->assertSame('2026-11-25', $audit->refresh()->audit_date->toDateString());

        // Post-Audit ห้ามก่อนวันที่ตรวจของใบ Pre
        $this->actingAs($admin)->postJson("/mra/ipd/{$audit->id}/post", $payload + ['audit_date' => '2026-11-24'])
            ->assertStatus(422)->assertJsonValidationErrors('audit_date');
        $this->actingAs($admin)->postJson("/mra/ipd/{$audit->id}/post", $payload + ['audit_date' => '2026-12-01'])->assertOk();
        $this->assertSame('2026-12-01', MraAudit::ipd()->post()->firstOrFail()->audit_date->toDateString());

        \Illuminate\Support\Carbon::setTestNow();
    }
    public function test_modal_form_and_json_store_work_for_ipd(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/mra/ipd/form/690000001?modal=1')
            ->assertOk()
            ->assertJsonStructure(['title', 'full_url', 'html'])
            ->assertJsonPath('title', 'แบบประเมินเวชระเบียนผู้ป่วยใน AN 690000001');

        $this->actingAs($admin)->postJson('/mra/ipd', [
            'an' => '690000001',
            'results' => $this->results(),
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'no_issue',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J189', 'result' => 'correct']],
        ])->assertOk()->assertJson(['ok' => true, 'key' => '690000001']);
    }

    public function test_view_only_user_reads_audited_case_but_not_new_one(): void
    {
        $viewer = User::create([
            'name' => 'MRA viewer', 'username' => 'mra_viewer', 'email' => 'mra_viewer@example.com',
            'password' => Hash::make('password123'), 'role' => 'user', 'active' => 'Y',
        ]);
        \Illuminate\Support\Facades\DB::table('sys_user_modules')->insert([
            'user_id' => $viewer->id, 'module_id' => \App\Models\SysModule::where('code', 'mra')->value('id'),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        PermissionService::clearAllCaches();

        // ยังไม่ตรวจ: เปิดแบบประเมินไม่ได้
        $this->actingAs($viewer)->getJson('/mra/ipd/form/690000001?modal=1')->assertStatus(403)
            ->assertJsonPath('message', 'คุณไม่ได้รับสิทธิ์ประเมินผู้ป่วยใน (IPD) กรุณาติดต่อผู้ดูแลระบบ');

        $admin = $this->admin();
        $this->actingAs($admin)->postJson('/mra/ipd', [
            'an' => '690000001', 'results' => $this->results(), 'sections' => $this->sectionInputs(),
            'overall_finding' => 'no_issue',
        ])->assertOk();
        $html = $this->actingAs($admin)->getJson('/mra/ipd/form/690000001?modal=1')->assertOk()->json('html');
        $this->assertStringNotContainsString('data-readonly', $html);
        $this->assertStringContainsString('บันทึกผล Audit', $html);

        // ตรวจแล้ว: ดูได้แบบอ่านอย่างเดียว
        $html = $this->actingAs($viewer)->getJson('/mra/ipd/form/690000001?modal=1')->assertOk()->json('html');
        $this->assertStringContainsString('data-readonly="1"', $html);
        $this->assertStringContainsString('ดูได้อย่างเดียว', $html);
        $this->assertStringNotContainsString('บันทึกผล Audit', $html);
        $this->actingAs($viewer)->get('/mra/ipd')->assertOk()->assertSee('data-mra-deny="ลบผลประเมิน"', false)->assertSee('ดูผลตรวจ');
    }

    public function test_ai_assist_blocks_when_gb10_unreachable_and_no_bms_session_for_ipd(): void
    {
        $admin = $this->admin();

        $go = Mockery::mock(\App\Services\Ai\GoAiClient::class);
        $go->shouldReceive('buildLlmConfig')->with(['provider' => 'gb10'])->andReturn([
            'provider' => 'gb10',
            'base_url' => 'http://192.168.1.100:4000/v1',
            'api_key' => '',
            'fast_model' => 'hospital-fast',
        ]);
        $go->shouldReceive('buildLlmConfig')->with(['provider' => 'bms'])->andReturn([
            'provider' => 'bms',
            'base_url' => 'https://ai-api.kube.bmscloud.in.th/v1',
            'api_key' => '',
            'fast_model' => 'gemma4',
        ]);
        $go->shouldNotReceive('complete');
        $this->app->instance(\App\Services\Ai\GoAiClient::class, $go);

        $this->actingAs($admin)->postJson('/mra/ipd/ai-assist/690000001', ['section' => 'all'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_ai_assist_sanitizes_on_premise_ipd_response(): void
    {
        $admin = $this->admin();
        Cache::flush();
        Http::fake(['http://192.168.1.100:4000/v1/models' => Http::response(['data' => []], 200)]);

        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('getIpdAiContext')->once()->with('690000001')->andReturn([
            'demographics' => ['sex' => 'หญิง', 'age_y' => 45, 'los_days' => 2, 'is_dead' => false],
            'doctor_diags' => [['diagtype' => '1', 'diag_text' => 'HT urgency', 'audit_diag_text' => 'HT', 'audit_ok' => 'Y']],
            'coded_diags' => [['code_type' => 'pdx', 'diagtype' => '1', 'code' => 'I10', 'name' => 'Essential hypertension']],
            'coded_procs' => [],
            'nurse_note_summary' => ['total_rows' => 2, 'days_covered' => 1, 'shifts_by_date' => ['2026-11-20: บ่าย'], 'sample_notes' => []],
            'drugs' => [],
            'labs' => [],
        ]);
        $this->app->instance(MraHosxpService::class, $hosxp);

        $goLocal = Mockery::mock(\App\Services\Ai\GoAiClient::class);
        $goLocal->shouldReceive('buildLlmConfig')->with(['provider' => 'gb10'])->andReturn([
            'provider' => 'gb10',
            'base_url' => 'http://192.168.1.100:4000/v1',
            'api_key' => '',
            'fast_model' => 'hospital-fast',
        ]);
        $goLocal->shouldReceive('complete')->once()->with(Mockery::on(function ($msgs) {
            $prompt = $msgs[1]['content'] ?? '';
            return !str_contains($prompt, 'ทดสอบ ระบบ') && !str_contains($prompt, '690000001') && str_contains($prompt, 'HT urgency');
        }), Mockery::type('array'), ['provider' => 'gb10'])->andReturn(
            "```json\n" . json_encode([
                'summary' => 'แพทย์ลง clinical term ครบ แต่บันทึกการพยาบาลไม่ครบทุกเวร',
                'sections' => [
                    'DS_DX' => [
                        'note' => 'ตรวจสอบจาก ipt_doctor_diag',
                        'items' => [
                            '1' => ['result' => 'pass', 'reason' => 'เป็น clinical term'],
                            '9' => ['result' => 'na', 'reason' => 'ลองส่ง NA ข้อที่ห้าม NA'],
                        ],
                    ],
                    'NURSE' => [
                        'deduct' => true,
                        'note' => 'ขาดเวรเช้า/ดึก',
                        'items' => ['1' => ['result' => 'unknown', 'reason' => 'ต้องดูแฟ้มจริง']],
                    ],
                ],
                'coding' => [
                    ['original_code' => 'I10', 'code_type' => 'pdx', 'result' => 'correct', 'expected_code' => '', 'reason' => 'ตรงกับ HT'],
                ],
                'missing_codes' => [
                    ['code_type' => 'sdx', 'expected_code' => 'F101', 'reason' => 'มีประวัติ alcohol drinking'],
                ],
            ], JSON_UNESCAPED_UNICODE) . "\n```"
        );
        $this->app->instance(\App\Services\Ai\GoAiClient::class, $goLocal);

        $res = $this->actingAs($admin)->postJson('/mra/ipd/ai-assist/690000001', ['section' => 'all'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('provider', 'gb10')
            ->assertJsonPath('fallback', false)
            ->assertJsonPath('sections.NURSE.deduct', true)
            ->assertJsonPath('coding.0.result', 'correct')
            ->assertJsonPath('missing_codes.0.expected_code', 'F101');

        // DS_DX ข้อ 9 ห้าม NA ตามคู่มือ -> service ต้องแปลงเป็น unknown อัตโนมัติ
        $dsItem9Id = $this->resultFor('DS_DX', 9);
        $this->assertSame('unknown', $res->json("sections.DS_DX.items.{$dsItem9Id}.result"));
    }

    public function test_ai_assist_fails_over_from_gb10_to_bms_on_runtime_error_for_ipd(): void
    {
        $admin = $this->admin();
        Cache::flush();
        Http::fake(['http://192.168.1.100:4000/v1/models' => Http::response(['data' => []], 200)]);

        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('getIpdAiContext')->once()->with('690000001')->andReturn([
            'demographics' => ['sex' => 'หญิง', 'age_y' => 45, 'los_days' => 2, 'is_dead' => false],
            'doctor_diags' => [],
            'coded_diags' => [['code_type' => 'pdx', 'diagtype' => '1', 'code' => 'I10', 'name' => 'Essential hypertension']],
            'coded_procs' => [],
            'nurse_note_summary' => ['total_rows' => 1, 'days_covered' => 1, 'shifts_by_date' => [], 'sample_notes' => []],
            'drugs' => [],
            'labs' => [],
        ]);
        $this->app->instance(MraHosxpService::class, $hosxp);

        $go = Mockery::mock(\App\Services\Ai\GoAiClient::class);
        $go->shouldReceive('buildLlmConfig')->with(['provider' => 'gb10'])->andReturn([
            'provider' => 'gb10',
            'base_url' => 'http://192.168.1.100:4000/v1',
            'api_key' => '',
            'fast_model' => 'hospital-fast',
        ]);
        $go->shouldReceive('buildLlmConfig')->with(['provider' => 'bms'])->andReturn([
            'provider' => 'bms',
            'base_url' => 'https://ai-api.kube.bmscloud.in.th/v1',
            'api_key' => 'bms-session-live-123',
            'fast_model' => 'gemma4',
        ]);
        $go->shouldReceive('complete')->once()->with(Mockery::type('array'), Mockery::type('array'), ['provider' => 'gb10'])
            ->andThrow(new \RuntimeException('GB10 connection refused'));
        $go->shouldReceive('complete')->once()->with(Mockery::type('array'), Mockery::type('array'), ['provider' => 'bms', '_rotate' => true])
            ->andReturn(json_encode([
                'summary' => 'วิเคราะห์ด้วย BMS สำรองเรียบร้อย',
                'sections' => [],
                'coding' => [['original_code' => 'I10', 'code_type' => 'pdx', 'result' => 'correct', 'expected_code' => '', 'reason' => 'ตรง']],
                'missing_codes' => [],
            ], JSON_UNESCAPED_UNICODE));
        $this->app->instance(\App\Services\Ai\GoAiClient::class, $go);

        $this->actingAs($admin)->postJson('/mra/ipd/ai-assist/690000001', ['section' => 'CODING'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('provider', 'bms')
            ->assertJsonPath('fallback', true)
            ->assertJsonPath('model', 'gemma4')
            ->assertJsonPath('coding.0.result', 'correct');
    }

    public function test_ai_assist_ipd_mra_runs_two_batches_covering_six_core_sections(): void
    {
        $admin = $this->admin();

        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('getIpdAiContext')->once()->with('690000001')->andReturn([
            'demographics' => ['sex' => 'หญิง', 'age_y' => 45, 'los_days' => 3, 'is_dead' => false],
            'profile_checks' => ['has_name_sex_dob' => true, 'has_cid' => true, 'has_address' => true, 'has_admit_datetime' => true, 'has_discharge_datetime' => true, 'has_los' => true, 'has_dx_coder' => true],
            'doctor_diags' => [['diagtype' => '1', 'diag_text' => 'Acute pyelonephritis', 'audit_ok' => 'Y']],
            'discharge_summary' => ['audit_summary_text' => 'Complete summary', 'confirm_final_summary' => true],
            'or_procedures' => [],
            'admission_screen' => ['cc' => 'ไข้หนาวสั่น 2 วัน', 'pmh' => 'HT', 'pe_summary' => 'CVA tenderness', 'vitals' => ['bps' => 120, 'bpd' => 80, 'pulse' => 92, 'rr' => 20, 'temperature' => 38.5]],
            'progress_note_summary' => ['total_order_rows' => 6, 'days_with_soap' => 3, 'all_have_datetime' => true, 'all_have_doctor' => true, 'sample_soap_notes' => []],
            'nurse_note_summary' => ['total_rows' => 9, 'days_covered' => 3, 'all_have_datetime' => true, 'all_have_staff' => true, 'shifts_by_date' => ['2026-10-01: ดึก/เช้า/บ่าย']],
            'nurse_diagnoses' => ['total_rows' => 4, 'has_target' => true, 'has_plan' => true, 'has_evaluation' => true, 'samples' => []],
            'nursing_forms' => ['has_nursing_assessment_form' => true, 'has_nursing_discharge_summary' => true, 'nurse_plan_rows' => 10],
            'coded_diags' => [],
            'coded_procs' => [],
            'drugs' => [],
            'labs' => [],
        ]);
        $this->app->instance(MraHosxpService::class, $hosxp);

        $go = Mockery::mock(\App\Services\Ai\GoAiClient::class);
        $go->shouldReceive('buildLlmConfig')->with(['provider' => 'gb10'])->andReturn([
            'provider' => 'gb10',
            'base_url' => 'http://192.168.1.100:4000/v1',
            'api_key' => '',
            'fast_model' => 'hospital-fast',
        ]);
        $go->shouldReceive('buildLlmConfig')->with(['provider' => 'bms'])->andReturn([
            'provider' => 'bms',
            'base_url' => 'https://ai-api.kube.bmscloud.in.th/v1',
            'api_key' => 'bms-session-live-123',
            'fast_model' => 'gemma4',
        ]);
        // Batch 1: DS_DX, DS_OTHER, HISTORY, PE
        $go->shouldReceive('complete')->once()->with(Mockery::on(function ($msgs) {
            $p = $msgs[1]['content'] ?? '';
            return str_contains($p, '[DS_DX]') && str_contains($p, '[DS_OTHER]') && str_contains($p, '[HISTORY]') && str_contains($p, '[PE]') && !str_contains($p, '[PROGRESS]');
        }), Mockery::type('array'), ['provider' => 'bms', '_rotate' => true])->andReturn(json_encode([
            'summary' => 'ส่วนสรุปจำหน่ายและแรกรับครบถ้วน',
            'sections' => [
                'DS_DX' => ['note' => 'PDX ถูกต้อง', 'items' => ['1' => ['result' => 'pass', 'reason' => 'ครบ']]],
                'DS_OTHER' => ['note' => 'ข้อมูลครบ', 'items' => ['1' => ['result' => 'pass', 'reason' => 'มีข้อมูลผู้ป่วยครบ']]],
                'HISTORY' => ['note' => 'มี CC/PMH', 'items' => ['1' => ['result' => 'pass', 'reason' => 'มี CC พร้อมระยะเวลา']]],
                'PE' => ['note' => 'มี Vitals/PE', 'items' => ['1' => ['result' => 'pass', 'reason' => 'สัญญาณชีพครบ']]],
            ],
        ], JSON_UNESCAPED_UNICODE));
        // Batch 2: PROGRESS, NURSE
        $go->shouldReceive('complete')->once()->with(Mockery::on(function ($msgs) {
            $p = $msgs[1]['content'] ?? '';
            return str_contains($p, '[PROGRESS]') && str_contains($p, '[NURSE]') && !str_contains($p, '[DS_DX]');
        }), Mockery::type('array'), ['provider' => 'bms', '_rotate' => true])->andReturn(json_encode([
            'summary' => 'Progress note และบันทึกพยาบาลครบทุกวัน',
            'sections' => [
                'PROGRESS' => ['note' => 'SOAP ครบ 3 วัน', 'items' => ['1' => ['result' => 'pass', 'reason' => 'ลงวันเวลาครบ']]],
                'NURSE' => ['note' => 'บันทึกครบทุกเวร', 'items' => ['2' => ['result' => 'pass', 'reason' => 'มีข้อวินิจฉัยการพยาบาล']]],
            ],
        ], JSON_UNESCAPED_UNICODE));
        $this->app->instance(\App\Services\Ai\GoAiClient::class, $go);

        $res = $this->actingAs($admin)->postJson('/mra/ipd/ai-assist/690000001', ['section' => 'MRA'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('target', 'MRA')
            ->assertJsonPath('provider', 'bms')
            ->assertJsonPath('coding', []);

        foreach (['DS_DX', 'DS_OTHER', 'HISTORY', 'PE', 'PROGRESS', 'NURSE'] as $sec) {
            $this->assertArrayHasKey($sec, $res->json('sections'));
        }
    }

    public function test_post_audit_workflow_preserves_pre_and_compares_scores_for_ipd(): void
    {
        $admin = $this->admin();

        // 1) สร้าง Pre-Audit ที่ส่งคืนแก้ไข (ได้ 55/56 = 98.21%, DS_DX ข้อ 1 ไม่ผ่าน)
        $this->actingAs($admin)->post('/mra/ipd', [
            'an' => '690000001',
            'results' => $this->results(),
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'issue',
            'overall_note' => 'DS_DX ข้อ 1 ไม่ผ่าน',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J189', 'result' => 'wrong', 'expected_code' => 'J181']],
            'return' => 1,
            'returned_to' => 'นพ.ทดสอบ',
            'returned_note' => 'แก้คำวินิจฉัยโรคหลัก',
        ])->assertRedirect(route('mra.ipd'));

        $pre = MraAudit::ipd()->pre()->firstOrFail();
        $this->assertSame('returned', $pre->correction_status);

        // 2) เปิดฟอร์ม Post-Audit (ทั้งหน้าเต็มและ modal) ต้องเห็นข้อมูล Pre + ไฮไลต์ข้อที่เคยไม่ผ่าน
        $this->actingAs($admin)->get("/mra/ipd/post-form/{$pre->id}")
            ->assertOk()
            ->assertSee('โหมดตรวจซ้ำ (Post-Audit)')
            ->assertSee('Pre: ไม่ผ่าน')
            ->assertSee('แก้คำวินิจฉัยโรคหลัก');

        $this->actingAs($admin)->getJson("/mra/ipd/post-form/{$pre->id}?modal=1")
            ->assertOk()
            ->assertJsonPath('badges.0.text', 'Post-Audit (ตรวจซ้ำ)');

        // 3) บันทึก Post-Audit โดยแก้ DS_DX ข้อ 1 เป็น pass (ได้ 56/56 = 100%)
        $fixedResults = $this->results();
        $fixedResults[$this->resultFor('DS_DX', 1)] = ['result' => 'pass'];

        $this->actingAs($admin)->postJson("/mra/ipd/{$pre->id}/post", [
            'results' => $fixedResults,
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'no_issue',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J189', 'result' => 'correct']],
        ])->assertOk()->assertJson(['ok' => true, 'audit_stage' => 'post']);

        // 4) ต้องมีทั้ง Pre (ไม่โดนแก้ทับ) และ Post (ผูก parent_audit_id) + Pre ปิดสถานะเป็น corrected อัตโนมัติ
        $this->assertSame(2, MraAudit::ipd()->count());
        $pre->refresh();
        $this->assertSame('corrected', $pre->correction_status);
        $this->assertEqualsWithDelta(98.21, $pre->percent_score, 0.01);

        $post = MraAudit::ipd()->post()->firstOrFail();
        $this->assertSame($pre->id, (int) $post->parent_audit_id);
        $this->assertEquals(100.0, $post->percent_score);
        $this->assertSame('none', $post->correction_status);

        // 5) หน้ารายการแสดงเทียบ Pre vs Post และเปิดแก้ใบ Post เฉพาะเจาะจงด้วย ?audit_id= ได้
        $this->actingAs($admin)->get('/mra/ipd')
            ->assertOk()
            ->assertSee('Post')
            ->assertSee('หลังแก้ (Post):')
            ->assertSee('100%');

        $this->actingAs($admin)->get("/mra/ipd/form/690000001?audit_id={$post->id}")
            ->assertOk()
            ->assertSee('แก้ไข Post-Audit');
    }

    public function test_ipd_queue_workflow_store_sync_on_audit_and_revert_on_delete(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/mra/ipd/queue', [
            'batch_name' => 'ต.ค. 2569',
            'cases' => [
                ['an' => '690000001', 'hn' => '123456789', 'patient_name' => 'ทดสอบ ระบบ', 'regdate' => '2026-11-20', 'dchdate' => '2026-11-22', 'los' => 2, 'ward_name' => 'อายุรกรรม', 'pdx' => 'I10', 'adjrw' => 1.25],
            ],
        ])->assertOk()->assertJson(['ok' => true, 'added' => 1, 'pending_count' => 1]);

        $this->actingAs($admin)->post('/mra/ipd', [
            'an' => '690000001',
            'results' => $this->results(),
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'no_issue',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'I10', 'result' => 'correct']],
        ])->assertRedirect(route('mra.ipd'));

        $q = \App\Models\MraQueue::ipd()->where('an', '690000001')->firstOrFail();
        $this->assertSame('audited', $q->status);
        $this->assertNotNull($q->audit_id);

        // ลบผลตรวจ -> คิวต้องกลับเป็น pending
        $this->actingAs($admin)->delete("/mra/ipd/{$q->audit_id}")->assertRedirect();
        $q->refresh();
        $this->assertSame('pending', $q->status);
        $this->assertNull($q->audit_id);
    }
}
