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

class MraOpdTest extends TestCase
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
        $hosxp->shouldReceive('departments')->andReturn([
            (object) ['depcode' => '001', 'name' => 'ห้องตรวจโรคทั่วไป'],
        ]);
        $hosxp->shouldReceive('getOpdLiveStatus')->andReturn([
            '691129000001' => (object) [
                'vn' => '691129000001', 'pdx' => 'J060', 'hosxp_audited' => true, 'hosxp_audit_doctor' => 'นพ.ตรวจนอก',
            ],
        ]);
        $hosxp->shouldReceive('searchOpd')->andReturn([]);
        $hosxp->shouldReceive('randomOpd')->andReturn([]);
        $hosxp->shouldReceive('getOpdCase')->andReturn([
            'case' => (object) [
                'vn' => '691129000001', 'hn' => '000456', 'patient_name' => 'ทดสอบ ผู้ป่วยนอก',
                'regdate' => '2026-11-29', 'vsttime' => '09:30:00',
                'ward' => '001', 'ward_name' => 'ห้องตรวจโรคทั่วไป',
                'doctor_code' => 'D02', 'doctor_name' => 'พญ.ทดสอบ',
                'pdx' => 'J069', 'pttype' => '89', 'pttype_name' => 'UC',
                'an' => null, 'age_y' => 35, 'is_er' => 0,
            ],
            'diags' => [(object) ['icd10' => 'J069', 'diagtype' => '1', 'icd_name' => 'Acute URI']],
            'procs' => [],
            'screen' => (object) [
                'cc' => 'ไข้ ไอ 2 วัน', 'bps' => 120, 'bpd' => 80, 'pulse' => 76,
                'rr' => 20, 'temperature' => 37.5, 'bw' => 60, 'height' => 165,
            ],
            'clinics' => [],
            'oapps' => [],
            'hosxpAudits' => [
                (object) ['opdscreen_audit_id' => 1, 'doctor_code' => '028', 'doctor_name' => 'นพ.ตรวจนอก'],
            ],
            'precheck' => [
                ['label' => 'มีบันทึกอาการสำคัญ CC (opdscreen)', 'ok' => true],
            ],
        ]);
        $this->app->instance(MraHosxpService::class, $hosxp);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Tester', 'username' => '1341800003078', 'email' => 'admin_mra_opd@example.com',
            'password' => Hash::make('password123'), 'role' => 'admin', 'active' => 'Y',
        ]);
    }

    /**
     * เคส General มาตรฐานตามคู่มือ สปสช. 2563:
     * 4 เรื่องบังคับ (28 ข้อ) ใช้ NA ในข้อที่คู่มืออนุญาตครบทั้ง 14 ข้อ -> คะแนนเต็มต่ำสุด 14
     * ผ่านทั้งหมด ยกเว้น PROFILE ข้อ 1 ไม่ผ่าน -> ได้ 13/14
     */
    private function results(bool $includeFollowup1 = false): array
    {
        $results = [];
        foreach (MraCriteria::type('opd')->active()->ordered()->get() as $c) {
            if (!$c->is_required_all && !($includeFollowup1 && $c->section_code === 'FOLLOWUP_1')) {
                continue;
            }
            $r = $c->allow_na ? 'na' : 'pass';
            if ($c->section_code === 'PROFILE' && $c->item_no === 1) {
                $r = 'fail';
            }
            $results[$c->id] = ['result' => $r];
        }
        return $results;
    }

    private function sectionInputs(array $override = []): array
    {
        $inputs = [];
        foreach (MraSection::type('opd')->get() as $s) {
            $inputs[$s->section_code] = ['status' => $s->is_required_all ? 'assessed' : 'na'];
        }
        return array_replace_recursive($inputs, $override);
    }

    private function score(array $results, array $sections, string $caseType = 'general'): array
    {
        return app(MraScoringService::class)->scoreCompleteness(
            MraCriteria::type('opd')->active()->ordered()->get(),
            $results,
            $sections,
            MraSection::type('opd')->active()->get()->keyBy('section_code'),
            $caseType,
        );
    }

    private function criteriaId(string $section, int $itemNo): int
    {
        return MraCriteria::type('opd')->where('section_code', $section)->where('item_no', $itemNo)->value('id');
    }

    public function test_module_access_shows_every_menu_and_sub_rows_only_add_write_rights(): void
    {
        $user = User::create([
            'name' => 'MRA auditor', 'username' => 'mra_auditor', 'email' => 'mra_auditor@example.com',
            'password' => bcrypt('password123'), 'role' => 'user', 'active' => 'Y',
        ]);
        \Illuminate\Support\Facades\DB::table('sys_user_sub_modules')->insert([
            'user_id' => $user->id,
            'sub_module_id' => \Illuminate\Support\Facades\DB::table('sys_sub_modules')->where('code', 'mra.opd')->value('id'),
            'can_create' => true, 'can_edit' => true, 'can_delete' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        \App\Services\PermissionService::clearAllCaches();

        foreach (['mra.opd', 'mra.ipd', 'mra.manual'] as $code) {
            $this->assertTrue($user->canModule($code, 'view'), $code);
        }
        $this->assertTrue($user->canModule('mra.opd', 'create'));
        $this->assertFalse($user->canModule('mra.ipd', 'create'));
        $this->assertFalse($user->canModule('mra.opd', 'delete'));
        $this->assertSame(
            ['mra.opd', 'mra.ipd'],
            \App\Models\SysModule::where('code', 'mra')->first()->activeSubModules
                ->filter(fn ($s) => \App\Services\PermissionService::isAssignableSubModule($s))->pluck('code')->values()->all()
        );
    }

    public function test_view_only_user_sees_lists_but_cannot_audit(): void
    {
        $user = User::create([
            'name' => 'MRA viewer', 'username' => 'mra_viewer', 'email' => 'mra_viewer@example.com',
            'password' => bcrypt('password123'), 'role' => 'user', 'active' => 'Y',
        ]);
        \Illuminate\Support\Facades\DB::table('sys_user_modules')->insert([
            'user_id' => $user->id,
            'module_id' => \App\Models\SysModule::where('code', 'mra')->value('id'),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        \App\Services\PermissionService::clearAllCaches();

        foreach (['opd' => 'ผู้ป่วยนอก (OPD)', 'ipd' => 'ผู้ป่วยใน (IPD)'] as $type => $label) {
            $this->actingAs($user)->get("/mra/{$type}")->assertOk()
                ->assertSee('data-mra-deny="สุ่มเคสเพื่อประเมิน"', false)
                ->assertSee($label . ' กรุณาติดต่อผู้ดูแลระบบ', false);
            $this->actingAs($user)->getJson("/mra/{$type}/random")->assertStatus(403);
            $this->actingAs($user)->postJson("/mra/{$type}/ai-assist/1")->assertStatus(403);
        }
    }

    public function test_seeder_matches_nhso_2563_opd_structure(): void
    {
        $this->assertSame(9, MraSection::type('opd')->count());
        $this->assertSame(63, MraCriteria::type('opd')->active()->count()); // 9 sections × 7 items
        $this->assertSame(4, MraSection::type('opd')->where('is_required_all', true)->count());
        $this->assertSame(14, MraCriteria::type('opd')->active()->where('is_required_all', true)->where('allow_na', true)->count());
        $this->assertSame(3, MraCriteria::type('opd')->active()->where('section_code', 'FOLLOWUP_1')->where('allow_na', true)->count());
        $this->assertSame(1, (int) MraSection::type('opd')->where('section_code', 'HISTORY')->value('max_bonus'));
        $this->assertSame(1, (int) MraSection::type('opd')->where('section_code', 'TX_INV')->value('max_bonus'));
        $this->assertSame(1, (int) MraSection::type('opd')->where('section_code', 'FOLLOWUP_1')->value('max_bonus'));
    }

    public function test_production_json_seed_sync_creates_opd_and_ipd_criteria(): void
    {
        MraCriteria::query()->delete();
        MraSection::query()->delete();

        (new \Database\Seeders\DatabaseSeeder())->syncJsonSeeds();

        $this->assertSame(9, MraSection::type('opd')->count());
        $this->assertSame(63, MraCriteria::type('opd')->active()->count());
        $this->assertSame(12, MraSection::type('ipd')->count());
        $this->assertSame(106, MraCriteria::type('ipd')->active()->count());
    }

    public function test_general_case_minimum_full_score_is_14(): void
    {
        $score = $this->score($this->results(), $this->sectionInputs(), 'general');

        $this->assertSame(14, $score['full_score']);
        $this->assertSame(13, $score['sum_score']);
        $this->assertEqualsWithDelta(92.86, $score['percent_score'], 0.01);
        $this->assertCount(9, $score['sections']);
    }

    public function test_chronic_case_minimum_full_score_is_18_with_followup(): void
    {
        $score = $this->score(
            $this->results(true),
            $this->sectionInputs(['FOLLOWUP_1' => ['status' => 'assessed']]),
            'chronic',
        );

        $this->assertSame(18, $score['full_score']);
        $this->assertSame(17, $score['sum_score']);
        $this->assertEqualsWithDelta(94.44, $score['percent_score'], 0.01);
    }

    public function test_chronic_case_requires_at_least_one_followup(): void
    {
        $this->expectException(ValidationException::class);
        $this->score($this->results(), $this->sectionInputs(), 'chronic');
    }

    public function test_bonus_score_is_added_to_sum_score(): void
    {
        $score = $this->score(
            $this->results(),
            $this->sectionInputs([
                'HISTORY' => ['bonus' => 1],
                'TX_INV'  => ['bonus' => 1],
            ]),
            'general',
        );

        $this->assertSame(14, $score['full_score']);
        $this->assertSame(15, $score['sum_score']); // 13 + 2 bonus
        $history = collect($score['sections'])->firstWhere('section_code', 'HISTORY');
        $this->assertSame([2, 1, 3], [$history['raw_score'], $history['bonus'], $history['score']]);
    }

    public function test_missing_scores_zero_but_counts_full(): void
    {
        $score = $this->score(
            $this->results(),
            $this->sectionInputs([
                'PROFILE' => ['status' => 'missing'],
                'OPNOTE'  => ['status' => 'missing'],
            ]),
            'general',
        );

        // PROFILE (7 full, 0 score vs 6 score before) + OPNOTE (7 full, 0 score)
        $this->assertSame(14 + 7, $score['full_score']);
        $this->assertSame(13 - 6, $score['sum_score']);
    }

    public function test_opd_disallows_no_status(): void
    {
        $this->expectException(ValidationException::class);
        $this->score($this->results(), $this->sectionInputs(['PROFILE' => ['status' => 'no']]), 'general');
    }

    public function test_required_section_cannot_be_na(): void
    {
        $this->expectException(ValidationException::class);
        $this->score($this->results(), $this->sectionInputs(['PE_DX' => ['status' => 'na']]), 'general');
    }

    public function test_na_only_allowed_where_manual_permits(): void
    {
        $results = $this->results();
        $results[$this->criteriaId('PROFILE', 1)] = ['result' => 'na'];

        $this->expectException(ValidationException::class);
        $this->score($results, $this->sectionInputs(), 'general');
    }

    public function test_store_update_return_mark_corrected_and_destroy_opd_audit(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/mra/opd')->assertStatus(200)->assertSee('ผู้ป่วยนอก');
        $this->actingAs($admin)->get('/mra/opd/form/691129000001')
            ->assertStatus(200)
            ->assertSee('691129000001')
            ->assertSee("Patient's Profile");

        $this->actingAs($admin)->post('/mra/opd', [
            'vn' => '691129000001',
            'case_type' => 'general',
            'results' => $this->results(),
            'sections' => $this->sectionInputs(['HISTORY' => ['bonus' => 1]]),
            'overall_finding' => 'issue',
            'overall_note' => 'ประวัติแพ้ยาไม่ครบ',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J069', 'result' => 'correct']],
            'return' => 1,
            'returned_to' => 'พญ.ทดสอบ',
            'returned_note' => 'เพิ่มเติมข้อมูลผู้ป่วย',
        ])->assertRedirect(route('mra.opd'));

        $audit = MraAudit::opd()->first();
        $this->assertNotNull($audit);
        $this->assertSame('general', $audit->case_type);
        $this->assertSame('returned', $audit->correction_status);
        $this->assertSame(14, (int) $audit->full_score);
        $this->assertSame(14, (int) $audit->sum_score); // 13 + 1 bonus
        $this->assertSame(28, $audit->details()->count()); // 4 sections × 7 items
        $this->assertSame(9, $audit->sections()->count());
        $this->assertSame(1, $audit->codes()->count());
        $this->assertEquals(100.0, $audit->code_percent);

        // แก้ไขผลเดิมเป็น chronic + follow up 1
        $this->actingAs($admin)->put("/mra/opd/{$audit->id}", [
            'case_type' => 'chronic',
            'results' => $this->results(true),
            'sections' => $this->sectionInputs(['FOLLOWUP_1' => ['status' => 'assessed']]),
            'overall_finding' => 'no_issue',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J069', 'result' => 'correct']],
        ])->assertRedirect(route('mra.opd'));

        $audit->refresh();
        $this->assertSame('chronic', $audit->case_type);
        $this->assertSame('none', $audit->correction_status);
        $this->assertSame(18, (int) $audit->full_score);
        $this->assertSame(17, (int) $audit->sum_score);

        // หน้ารายการแสดงผล Top 5 และแจ้งเตือน HOSxP อัปเดตแล้ว
        $this->actingAs($admin)->get('/mra/opd')
            ->assertStatus(200)
            ->assertSee('691129000001')
            ->assertSee('HOSxP อัปเดตแล้ว')
            ->assertSee('J060');
        $this->actingAs($admin)->get('/mra/opd/form/691129000001')
            ->assertStatus(200)
            ->assertSee('แก้ไข Pre-Audit')
            ->assertSee('นพ.ตรวจนอก');

        // mark corrected + delete
        $this->actingAs($admin)->put("/mra/opd/{$audit->id}/corrected")->assertRedirect();
        $this->assertSame('corrected', $audit->fresh()->correction_status);

        $this->actingAs($admin)->delete("/mra/opd/{$audit->id}")->assertRedirect();
        $this->assertSame(0, MraAudit::opd()->count());
    }

    public function test_guest_is_redirected(): void
    {
        $this->get('/mra/opd')->assertRedirect();
        $this->get('/mra/opd/form/691129000001')->assertRedirect();
    }

    public function test_modal_form_and_json_store_work_for_opd(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/mra/opd/form/691129000001?modal=1')
            ->assertOk()
            ->assertJsonStructure(['title', 'badges', 'full_url', 'html'])
            ->assertJsonPath('title', 'แบบประเมินเวชระเบียนผู้ป่วยนอก VN 691129000001');

        $this->actingAs($admin)->postJson('/mra/opd', [
            'vn' => '691129000001',
            'case_type' => 'general',
            'results' => $this->results(),
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'no_issue',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J069', 'result' => 'correct']],
        ])->assertOk()->assertJson(['ok' => true, 'key' => '691129000001']);
    }

    public function test_ai_assist_blocks_when_gb10_and_bms_unavailable_for_opd(): void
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

        $this->actingAs($admin)->postJson('/mra/opd/ai-assist/691129000001', ['section' => 'all'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_ai_assist_falls_back_to_bms_when_gb10_unreachable_for_opd(): void
    {
        $admin = $this->admin();

        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('getOpdAiContext')->once()->with('691129000001')->andReturn([
            'demographics' => ['sex' => 'ชาย', 'age_y' => 35, 'is_er' => false, 'is_admitted' => false],
            'profile_checks' => ['has_name_sex_hn_dob' => true, 'has_address_and_cid' => true, 'has_emergency_contact' => true, 'has_allergy_record' => true, 'has_bloodgrp' => true],
            'opdscreen' => ['cc' => 'ไข้ ไอ 2 วัน', 'hpi' => 'มีไข้ ไอแห้ง 2 วัน', 'pe_summary' => 'throat injected', 'vitals' => ['bps' => 120, 'bpd' => 80, 'pulse' => 76, 'rr' => 20, 'temperature' => 37.5, 'bw' => 60, 'height' => 165]],
            'coded_diags' => [['code_type' => 'pdx', 'diagtype' => '1', 'code' => 'J069', 'name' => 'Acute URI']],
            'coded_procs' => [],
            'treatment' => ['drug_count' => 1, 'drugs' => ['Paracetamol 500mg'], 'lab_orders' => 0, 'lab_results' => 0, 'xray_reports' => 0, 'followup_appointments' => 0],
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
        $go->shouldReceive('complete')->once()
            ->with(Mockery::type('array'), Mockery::type('array'), ['provider' => 'bms', '_rotate' => true])
            ->andReturn(json_encode([
                'summary' => 'ใช้ BMS สำรองวิเคราะห์ครบถ้วน',
                'sections' => [
                    'HISTORY' => ['bonus' => false, 'note' => 'มี CC และ HPI', 'items' => ['1' => ['result' => 'pass', 'reason' => 'ครบ']]],
                ],
                'coding' => [['original_code' => 'J069', 'code_type' => 'pdx', 'result' => 'correct', 'expected_code' => '', 'reason' => 'ตรง']],
                'missing_codes' => [],
            ], JSON_UNESCAPED_UNICODE));
        $this->app->instance(\App\Services\Ai\GoAiClient::class, $go);

        $this->actingAs($admin)->postJson('/mra/opd/ai-assist/691129000001', ['section' => 'MRA'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('target', 'MRA')
            ->assertJsonPath('provider', 'bms')
            ->assertJsonPath('fallback', true)
            ->assertJsonPath('model', 'gemma4')
            ->assertJsonPath('coding', []);
    }

    public function test_ai_assist_works_on_gb10_for_opd(): void
    {
        $admin = $this->admin();
        Cache::flush();
        Http::fake(['http://192.168.1.100:4000/v1/models' => Http::response(['data' => []], 200)]);

        $hosxp = Mockery::mock(MraHosxpService::class);
        $hosxp->shouldReceive('getOpdAiContext')->once()->with('691129000001')->andReturn([
            'demographics' => ['sex' => 'ชาย', 'age_y' => 35, 'is_er' => false, 'is_admitted' => false],
            'profile_checks' => ['has_name_sex_hn_dob' => true, 'has_address_and_cid' => true, 'has_emergency_contact' => true, 'has_allergy_record' => true, 'has_bloodgrp' => true],
            'opdscreen' => ['cc' => 'ไข้ ไอ 2 วัน', 'hpi' => 'มีไข้ ไอแห้ง 2 วัน ยังไม่เคยรักษา', 'pe_summary' => 'throat injected', 'vitals' => ['bps' => 120, 'bpd' => 80, 'pulse' => 76, 'rr' => 20, 'temperature' => 37.5, 'bw' => 60, 'height' => 165]],
            'coded_diags' => [['code_type' => 'pdx', 'diagtype' => '1', 'code' => 'J069', 'name' => 'Acute URI']],
            'coded_procs' => [],
            'treatment' => ['drug_count' => 1, 'drugs' => ['Paracetamol 500mg'], 'lab_orders' => 0, 'lab_results' => 0, 'xray_reports' => 0, 'followup_appointments' => 0],
        ]);
        $this->app->instance(MraHosxpService::class, $hosxp);

        $goLocal = Mockery::mock(\App\Services\Ai\GoAiClient::class);
        $goLocal->shouldReceive('buildLlmConfig')->with(['provider' => 'gb10'])->andReturn([
            'provider' => 'gb10',
            'base_url' => 'http://192.168.1.100:4000/v1',
            'api_key' => '',
            'fast_model' => 'hospital-fast',
        ]);
        $goLocal->shouldReceive('complete')->once()
            ->with(Mockery::type('array'), Mockery::type('array'), ['provider' => 'gb10'])
            ->andReturn(json_encode([
                'summary' => 'บันทึก CC และสัญญาณชีพครบถ้วน',
                'sections' => [
                    'HISTORY' => [
                        'bonus' => true,
                        'note' => 'มี CC และ HPI',
                        'items' => ['1' => ['result' => 'pass', 'reason' => 'มีอาการและระยะเวลา 2 วัน']],
                    ],
                ],
                'coding' => [
                    ['original_code' => 'J069', 'code_type' => 'pdx', 'result' => 'correct', 'expected_code' => '', 'reason' => 'สอดคล้องกับ URI'],
                ],
                'missing_codes' => [],
            ], JSON_UNESCAPED_UNICODE));
        $this->app->instance(\App\Services\Ai\GoAiClient::class, $goLocal);

        $this->actingAs($admin)->postJson('/mra/opd/ai-assist/691129000001', ['section' => 'all'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('provider', 'gb10')
            ->assertJsonPath('fallback', false)
            ->assertJsonPath('sections.HISTORY.bonus', true)
            ->assertJsonPath('coding.0.result', 'correct');
    }

    public function test_post_audit_workflow_preserves_pre_and_compares_scores_for_opd(): void
    {
        $admin = $this->admin();

        // 1) Pre-Audit ส่งคืนแก้ไข (13/14 = 92.86%, PROFILE ข้อ 1 ไม่ผ่าน)
        $this->actingAs($admin)->post('/mra/opd', [
            'vn' => '691129000001',
            'case_type' => 'general',
            'results' => $this->results(),
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'issue',
            'overall_note' => 'ข้อมูลผู้ป่วยไม่ครบ',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J069', 'result' => 'correct']],
            'return' => 1,
            'returned_to' => 'พญ.ทดสอบ',
            'returned_note' => 'เพิ่มเติมข้อมูลผู้ป่วยข้อ 1',
        ])->assertRedirect(route('mra.opd'));

        $pre = MraAudit::opd()->pre()->firstOrFail();
        $this->assertSame('returned', $pre->correction_status);

        // 2) เปิดฟอร์ม Post-Audit (modal)
        $this->actingAs($admin)->getJson("/mra/opd/post-form/{$pre->id}?modal=1")
            ->assertOk()
            ->assertJsonPath('badges.0.text', 'Post-Audit (ตรวจซ้ำ)');

        // 3) บันทึก Post-Audit โดยแก้ PROFILE ข้อ 1 เป็น pass (14/14 = 100%)
        $fixed = $this->results();
        $fixed[$this->criteriaId('PROFILE', 1)] = ['result' => 'pass'];

        $this->actingAs($admin)->postJson("/mra/opd/{$pre->id}/post", [
            'case_type' => 'general',
            'results' => $fixed,
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'no_issue',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J069', 'result' => 'correct']],
        ])->assertOk()->assertJson(['ok' => true, 'audit_stage' => 'post']);

        // 4) ตรวจความถูกต้องของ Pre (ไม่โดนแก้ทับ + เปลี่ยนเป็น corrected) และ Post
        $this->assertSame(2, MraAudit::opd()->count());
        $pre->refresh();
        $this->assertSame('corrected', $pre->correction_status);
        $this->assertEqualsWithDelta(92.86, $pre->percent_score, 0.01);

        $post = MraAudit::opd()->post()->firstOrFail();
        $this->assertSame($pre->id, (int) $post->parent_audit_id);
        $this->assertEquals(100.0, $post->percent_score);

        // 5) หน้ารายการแสดงเทียบ Pre vs Post
        $this->actingAs($admin)->get('/mra/opd')
            ->assertOk()
            ->assertSee('หลังแก้ (Post):')
            ->assertSee('100%');
    }

    public function test_opd_queue_workflow_store_sync_on_audit_and_cleanup(): void
    {
        $admin = $this->admin();

        // 1) เก็บเคสเข้าคิวรอตรวจ (พร้อมชื่อชุด/รอบ)
        $this->actingAs($admin)->postJson('/mra/opd/queue', [
            'batch_name' => 'ต.ค. 2569',
            'cases' => [
                ['vn' => '691129000001', 'hn' => '123456789', 'patient_name' => 'นายทดสอบ ระบบ', 'regdate' => '2026-11-29', 'ward_name' => 'OPD อายุรกรรม', 'pdx' => 'J069'],
                ['vn' => '691129000002', 'hn' => '123456790', 'patient_name' => 'นางทดสอบ สอง', 'regdate' => '2026-11-29', 'ward_name' => 'OPD ทั่วไป', 'pdx' => 'I10'],
            ],
        ])->assertOk()->assertJson(['ok' => true, 'added' => 2, 'skipped' => 0, 'pending_count' => 2]);

        // เก็บซ้ำต้องข้าม
        $this->actingAs($admin)->postJson('/mra/opd/queue', [
            'batch_name' => 'ต.ค. 2569',
            'cases' => [['vn' => '691129000001', 'hn' => '123456789']],
        ])->assertOk()->assertJson(['ok' => true, 'added' => 0, 'skipped' => 1]);

        $this->actingAs($admin)->get('/mra/opd')
            ->assertOk()
            ->assertSee('ต.ค. 2569')
            ->assertSee('691129000001');

        // 2) บันทึกผลประเมิน VN 691129000001 -> คิวเปลี่ยนเป็น audited อัตโนมัติ
        $this->actingAs($admin)->post('/mra/opd', [
            'vn' => '691129000001',
            'case_type' => 'general',
            'results' => $this->results(),
            'sections' => $this->sectionInputs(),
            'overall_finding' => 'no_issue',
            'codes' => [['code_type' => 'pdx', 'original_code' => 'J069', 'result' => 'correct']],
        ])->assertRedirect(route('mra.opd'));

        $q1 = \App\Models\MraQueue::opd()->where('vn', '691129000001')->firstOrFail();
        $this->assertSame('audited', $q1->status);
        $this->assertNotNull($q1->audit_id);

        // 3) ล้างเคสที่ตรวจแล้วออกจากคิว -> เหลือเฉพาะเคส pending
        $this->actingAs($admin)->postJson('/mra/opd/queue/clear-audited')
            ->assertOk()
            ->assertJson(['ok' => true, 'deleted' => 1]);
        $this->assertSame(1, \App\Models\MraQueue::opd()->count());

        // 4) นำเคสที่เหลือออกจากคิว
        $q2 = \App\Models\MraQueue::opd()->where('vn', '691129000002')->firstOrFail();
        $this->actingAs($admin)->deleteJson("/mra/opd/queue/{$q2->id}")
            ->assertOk()
            ->assertJson(['ok' => true]);
        $this->assertSame(0, \App\Models\MraQueue::opd()->count());
    }
}
