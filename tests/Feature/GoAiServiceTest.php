<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\SysModule;
use App\Models\User;
use App\Services\Ai\ChatOrchestrator;
use App\Services\Ai\GoAiClient;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoAiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        $this->seed(ModuleRegistrySeeder::class);
        \App\Services\PermissionService::clearAllCaches();
    }

    public function test_go_client_builds_three_model_aliases_from_settings(): void
    {
        AiSetting::set('active_provider', 'gb10');
        AiSetting::set('gb10_base_url', 'http://192.168.1.100:4000/v1');
        AiSetting::set('gb10_api_key', 'sk-gx10-test');
        AiSetting::set('gb10_model_fast', 'hospital-fast');
        AiSetting::set('gb10_model_deep', 'hospital-deep');
        AiSetting::set('gb10_embed_model', 'hospital-embed');

        $cfg = app(GoAiClient::class)->buildLlmConfig();

        $this->assertSame('http://192.168.1.100:4000/v1', $cfg['base_url']);
        $this->assertSame('sk-gx10-test', $cfg['api_key']);
        $this->assertSame('hospital-fast', $cfg['fast_model']);
        $this->assertSame('hospital-deep', $cfg['deep_model']);
        $this->assertSame('hospital-embed', $cfg['embed_model']);
    }

    public function test_internal_context_endpoint_enforces_token_and_returns_module_brain_pack(): void
    {
        AiSetting::set('go_ai_token', 'internal-secret-123');

        // Missing token -> 401
        $this->postJson(route('ai.internal.context'), [
            'module_code' => 'complain',
            'question' => 'สรุปข้อร้องเรียน',
        ])->assertUnauthorized();

        // Valid token -> 200 with complain schema & whitelist
        $resp = $this->withToken('internal-secret-123')
            ->postJson(route('ai.internal.context'), [
                'module_code' => 'complain',
                'question' => 'สรุปข้อร้องเรียน',
            ]);

        $resp->assertOk()
            ->assertJsonPath('module_code', 'complain')
            ->assertJsonPath('target_db', 'mysql')
            ->assertJsonPath('allowed_tables', ['customer_complains']);
        $this->assertNotEmpty($resp->json('schema'));

        // Unknown module -> 404 (no global fallback)
        $this->withToken('internal-secret-123')
            ->postJson(route('ai.internal.context'), [
                'module_code' => 'global',
                'question' => 'test',
            ])->assertNotFound();
    }

    public function test_orchestrator_forwards_three_models_whitelist_and_pdpa_regex_to_go(): void
    {
        AiSetting::set('active_provider', 'gb10');
        AiSetting::set('gb10_model_fast', 'hospital-fast');
        AiSetting::set('gb10_model_deep', 'hospital-deep');
        AiSetting::set('gb10_embed_model', 'hospital-embed');

        $captured = null;
        $rawBody = '';
        Http::fake([
            '*/v1/chat' => function ($request) use (&$captured, &$rawBody) {
                $captured = $request->data();
                $rawBody = $request->body();

                return Http::response([
                    'success' => true,
                    'mode' => 'sql',
                    'target_db' => 'mysql',
                    'content' => 'พบ 3 รายการ',
                    'sql' => 'SELECT status, COUNT(*) AS จำนวน FROM customer_complains GROUP BY status LIMIT 100',
                    'columns' => ['status', 'จำนวน'],
                    'rows' => [['status' => 'รอตรวจสอบ', 'จำนวน' => 3]],
                    'count' => 1,
                    'execution_ms' => 12,
                    'append_hints' => true,
                    'model' => 'hospital-fast',
                    'tier' => 'fast',
                ], 200);
            },
        ]);

        $complainMod = SysModule::where('code', 'complain')->firstOrFail();
        $user = User::factory()->create([
            'username' => 'go_user',
            'role' => 'user',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        DB::table('sys_user_modules')->insert(['user_id' => $user->id, 'module_id' => $complainMod->id]);
        \App\Services\PermissionService::clearAllCaches();

        $res = app(ChatOrchestrator::class)->handleMessage($user, 'sess-go-1', 'สรุปจำนวนข้อร้องเรียน', 'complain');

        $this->assertTrue($res['success']);
        $this->assertSame('sql', $res['mode']);
        $this->assertSame('hospital-fast', $captured['llm']['fast_model']);
        $this->assertSame('hospital-deep', $captured['llm']['deep_model']);
        $this->assertSame('hospital-embed', $captured['llm']['embed_model']);
        $this->assertSame(['customer_complains'], $captured['agent']['allowed_tables']);
        // Go decodes domain_keywords as map[string]int — an empty PHP array must be sent as `{}`, never `[]`
        // (HospitalInfoAgent has no keywords; `[]` made every chat fail with "cannot unmarshal array").
        $this->assertStringNotContainsString('"domain_keywords":[]', $rawBody);
        $this->assertStringStartsWith('(?i)', $captured['sensitive_pattern']);
        $this->assertStringContainsString('คำถามแนะนำ', $res['content']);
    }

    public function test_admin_can_save_three_models_and_upgrade_checks_go_status(): void
    {
        $admin = User::factory()->create([
            'username' => 'go_admin',
            'role' => 'admin',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);

        Http::fake([
            '*/health' => Http::response(['ok' => true, 'version' => config('ai.go_version', '1.0.0')], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.ai.settings.update'), [
                'copilot_enabled' => 'Y',
                'active_provider' => 'gb10',
                'gb10_base_url' => 'http://192.168.1.100:4000/v1',
                'gb10_model_fast' => 'hospital-fast',
                'gb10_model_deep' => 'hospital-deep',
                'gb10_embed_model' => 'hospital-embed',
                'gb10_embed_dim' => '1024',
                'go_ai_url' => 'http://127.0.0.1:8090',
                'go_ai_deep_concurrent' => '4',
                'go_ai_deep_fallback' => 'Y',
            ])
            ->assertRedirect(route('admin.ai.settings'));

        $this->assertSame('hospital-fast', AiSetting::get('gb10_model_fast'));
        $this->assertSame('hospital-deep', AiSetting::get('gb10_model_deep'));
        $this->assertSame('hospital-embed', AiSetting::get('gb10_embed_model'));

        // Upgrade structure includes Go AI check step and succeeds
        $stepsResp = $this->actingAs($admin)
            ->postJson(route('admin.upgrade_structure'), ['action' => 'get_steps'])
            ->assertOk();
        $stepIds = array_column($stepsResp->json('steps'), 'id');
        $this->assertContains('check_go_ai_service', $stepIds);

        $checkResp = $this->actingAs($admin)
            ->postJson(route('admin.upgrade_structure'), ['step' => 'check_go_ai_service'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('go_status.running', true);
        $this->assertStringContainsString('smartdata-ai', $checkResp->json('message'));

        // Manage endpoint: logs & start (already running) + non-admin forbidden
        $this->actingAs($admin)
            ->postJson(route('admin.ai.settings.go_manage'), ['action' => 'start'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('action', 'already_running');

        $this->actingAs($admin)
            ->postJson(route('admin.ai.settings.go_manage'), ['action' => 'logs'])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Artisan watchdog command succeeds when service is healthy
        $this->artisan('ai:ensure-running')->assertExitCode(0);
    }
}
