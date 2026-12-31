<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\SysModule;
use App\Models\User;
use App\Services\Ai\ClinicalAccessService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ClinicalEmrAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        $this->seed(ModuleRegistrySeeder::class);
        AiSetting::set('active_provider', 'gb10');
        AiSetting::set('gb10_base_url', 'http://127.0.0.1:4000/v1');
        AiSetting::set('gb10_model_fast', 'hospital-fast');
        AiSetting::set('copilot_enabled', 'Y');
    }

    private function makeHosxpUser(string $username, string $profession, string $role = 'user'): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'role' => $role,
            'active' => 'Y',
            'profession_code' => $profession,
        ]);
        $hosxp = SysModule::where('code', 'hosxp')->firstOrFail();
        DB::table('sys_user_modules')->insert(['user_id' => $user->id, 'module_id' => $hosxp->id]);

        return $user;
    }

    public function test_clinical_profession_policy_and_query_detector(): void
    {
        $svc = app(ClinicalAccessService::class);

        $this->assertTrue($svc->isIndividualEmrQuery('ดูผลแล็บของ HN 590080575'));
        $this->assertTrue($svc->isIndividualEmrQuery('ประวัติการรักษาของผู้ป่วย AN 69001234'));
        $this->assertTrue($svc->isIndividualEmrQuery('เปิดดู EMR คนไข้หน่อย'));
        $this->assertFalse($svc->isIndividualEmrQuery('สรุปจำนวนผู้ป่วยนอกแยกตามสิทธิเดือนนี้'));
        $this->assertFalse($svc->isIndividualEmrQuery('ระยะเวลารอคอย OPD เฉลี่ยเดือนนี้'));

        foreach (['doctor', 'nurse', 'public_health', 'physio', 'nutritionist', 'pharmacist'] as $prof) {
            $u = new User(['role' => 'user', 'profession_code' => $prof]);
            $res = $svc->evaluate($u, 'web', 'gb10');
            $this->assertTrue($res['allowed'], "Expected {$prof} allowed EMR on web + gb10");
            $this->assertFalse($svc->evaluate($u, 'line', 'gb10')['allowed'], "Expected {$prof} blocked on LINE");
            $this->assertFalse($svc->evaluate($u, 'web', 'bms')['allowed'], "Expected {$prof} blocked on Cloud BMS");
        }

        foreach (['support', 'other', null] as $prof) {
            $u = new User(['role' => 'user', 'profession_code' => $prof]);
            $res = $svc->evaluate($u, 'web', 'gb10');
            $this->assertFalse($res['allowed']);
            $this->assertSame('profession', $res['reason']);
        }
    }

    public function test_non_clinical_user_is_blocked_on_emr_but_allowed_on_stats(): void
    {
        $captured = null;
        Http::fake([
            '*/v1/chat' => function ($req) use (&$captured) {
                $captured = $req->data();

                return Http::response([
                    'success' => true,
                    'mode' => 'sql',
                    'content' => 'จำนวนผู้ป่วยนอก 120 ครั้ง',
                ], 200);
            },
            '*/health' => Http::response(['ok' => true, 'version' => config('ai.go_version')], 200),
        ]);

        $support = $this->makeHosxpUser('support_user', 'support');

        // 1. Individual EMR lookup -> blocked BEFORE hitting Go AI
        $resp = $this->actingAs($support)->postJson(route('ai.chat.message'), [
            'message' => 'ดูผลแล็บของ HN 590080575',
            'session_uuid' => 'emr-sess-1',
            'module_code' => 'hosxp',
        ]);
        $resp->assertOk()->assertJsonPath('success', false);
        $this->assertStringContainsString('สายวิชาชีพ', (string) $resp->json('content'));
        $this->assertNull($captured, 'Go AI must not be called for blocked EMR lookup');

        // 2. Aggregate stats -> allowed
        $this->actingAs($support)->postJson(route('ai.chat.message'), [
            'message' => 'สรุปจำนวนผู้ป่วยนอกเดือนนี้',
            'session_uuid' => 'emr-sess-2',
            'module_code' => 'hosxp',
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertNotNull($captured);
        $this->assertStringContainsString('ไม่มีสิทธิ์สืบค้นข้อมูล EMR', $captured['agent']['system_prompt'] ?? '');
    }

    public function test_nurse_on_web_local_ai_is_allowed_emr_and_blocked_on_cloud(): void
    {
        $captured = null;
        Http::fake([
            '*/v1/chat' => function ($req) use (&$captured) {
                $captured = $req->data();

                return Http::response([
                    'success' => true,
                    'mode' => 'sql',
                    'content' => 'พบข้อมูล EMR ของผู้ป่วยครับ',
                ], 200);
            },
            '*/health' => Http::response(['ok' => true, 'version' => config('ai.go_version')], 200),
        ]);

        $nurse = $this->makeHosxpUser('nurse_user', 'nurse');

        $this->actingAs($nurse)->postJson(route('ai.chat.message'), [
            'message' => 'ดูผลแล็บของ HN 590080575',
            'session_uuid' => 'emr-sess-nurse',
            'module_code' => 'hosxp',
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertStringContainsString('ผู้ถามมีสิทธิ์เข้าถึงข้อมูล EMR ผู้ป่วยรายบุคคล', $captured['agent']['system_prompt'] ?? '');

        // Switch provider to Cloud BMS -> must block individual EMR even for nurse!
        AiSetting::set('active_provider', 'bms');
        $captured = null;
        $resp = $this->actingAs($nurse)->postJson(route('ai.chat.message'), [
            'message' => 'ดูผลแล็บของ HN 590080575',
            'session_uuid' => 'emr-sess-nurse-bms',
            'module_code' => 'hosxp',
        ])->assertOk()->assertJsonPath('success', false);
        $this->assertStringContainsString('Cloud AI', (string) $resp->json('content'));
        $this->assertNull($captured);
    }
}
