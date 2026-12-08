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

    public function test_settings_page_offers_copyable_background_service_values_on_windows(): void
    {
        $admin = User::factory()->create([
            'username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME,
            'role' => 'admin',
            'active' => 'Y',
        ]);
        Http::fake(['*/health' => Http::response(['ok' => false], 500)]);

        $page = $this->actingAs($admin)->get(route('admin.ai.settings'))->assertOk();

        if (PHP_OS_FAMILY === 'Windows') {
            $page->assertSee('ค่าตั้งบริการเบื้องหลัง')
                ->assertSee('value="bin/smartdata-ai-windows-amd64.exe"', false)
                ->assertSee('value="' . str_replace('\\', '/', base_path()) . '"', false);
        } else {
            $page->assertDontSee('ค่าตั้งบริการเบื้องหลัง');
        }
    }

    public function test_admin_can_save_three_models_and_upgrade_checks_go_status(): void
    {
        $admin = User::factory()->create([
            'username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME,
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

    public function test_upgrade_reindexes_donkey_schemas_per_module_and_never_fails_the_upgrade(): void
    {
        $admin = User::factory()->create([
            'username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME,
            'role' => 'admin',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);

        $stepIds = array_column(
            $this->actingAs($admin)
                ->postJson(route('admin.upgrade_structure'), ['action' => 'get_steps'])
                ->assertOk()
                ->json('steps'),
            'id'
        );

        // ทุกโมดูลที่มีดองกี้ได้ขั้นตอนของตัวเอง (dashboard ไม่มีดองกี้แล้ว) และอยู่ก่อน finalize
        $this->assertContains('index_ai_schemas_hosxp', $stepIds);
        $this->assertContains('index_ai_schemas_complain', $stepIds);
        $this->assertNotContains('index_ai_schemas_dashboard', $stepIds);
        $this->assertLessThan(
            array_search('finalize', $stepIds, true),
            array_search('index_ai_schemas_hosxp', $stepIds, true)
        );

        // Go AI ใช้ไม่ได้ → ต้องตอบ success=true พร้อมข้อความแจ้งเตือน (การอัปเกรดต้องไม่ล้ม)
        Http::fake(['*' => Http::response('down', 500)]);
        $this->actingAs($admin)
            ->postJson(route('admin.upgrade_structure'), ['step' => 'index_ai_schemas_hosxp'])
            ->assertOk()
            ->assertJsonPath('success', true);
    }
    public function test_knowledge_page_lists_schema_vectors_per_module_and_reindex_endpoint_is_admin_only(): void
    {
        $admin = User::factory()->create(['username' => 'kb_admin', 'role' => 'admin', 'active' => 'Y', 'allow_copilot' => 'Y']);
        $user = User::factory()->create(['username' => 'kb_user', 'role' => 'user', 'active' => 'Y']);

        $this->actingAs($admin)
            ->get(route('admin.ai.knowledge'))
            ->assertOk()
            ->assertSee('ความรู้ด้านข้อมูล')
            ->assertSee('ยังไม่ได้สร้าง');

        // โมดูลที่ไม่มีดองกี้ → 404, ผู้ใช้ทั่วไป → 403
        $this->actingAs($admin)->postJson(route('admin.ai.knowledge.schema_reindex', ['module' => 'nope']))->assertStatus(404);
        $this->actingAs($user)->postJson(route('admin.ai.knowledge.schema_reindex', ['module' => 'hosxp']))->assertStatus(403);

        // Go AI ใช้ไม่ได้ → success=false พร้อมข้อความ ไม่ throw
        Http::fake(['*' => Http::response('down', 500)]);
        $this->actingAs($admin)
            ->postJson(route('admin.ai.knowledge.schema_reindex', ['module' => 'hosxp']))
            ->assertOk()
            ->assertJsonPath('success', false);
    }

    public function test_reindex_failure_keeps_existing_vectors_and_incomplete_set_is_flagged(): void
    {
        $embedModel = app(GoAiClient::class)->buildLlmConfig()['embed_model'];
        foreach (['table_mysql_customer_complains', 'example_1'] as $key) {
            \App\Models\AiKnowledgeVector::create([
                'module_code' => 'complain', 'domain' => 'mysql', 'source_key' => $key, 'title' => $key,
                'content' => 'x', 'embedding' => [0.1, 0.2], 'embedding_dim' => 2, 'embed_model' => $embedModel,
            ]);
        }

        // embed ล้ม (เช่น โควตา) → ต้องไม่ลบ/แก้ชุดเดิมเลย
        Http::fake(['*' => Http::response('quota', 429)]);
        $this->artisan('ai:index-schemas', ['--module' => 'complain'])->assertExitCode(1);
        $this->assertSame(2, \App\Models\AiKnowledgeVector::where('module_code', 'complain')->count());

        // ชุดที่มีน้อยกว่าที่โค้ดคาดหวัง ต้องถูกป้ายว่า "สร้างไม่ครบ"
        $admin = User::factory()->create(['username' => 'inc_admin', 'role' => 'admin', 'active' => 'Y', 'allow_copilot' => 'Y']);
        $this->actingAs($admin)->get(route('admin.ai.knowledge'))->assertOk()->assertSee('สร้างไม่ครบ (0/'); // แถวจำลองไม่ตรงกับเนื้อหาปัจจุบัน
    }

    public function test_schema_doc_path_prefers_storage_override_over_committed_file(): void
    {
        $catalog = app(\App\Services\Ai\SchemaCatalogService::class);
        $override = storage_path('app/schema_docs/hosxp_schemas.md');
        @unlink($override);

        $this->assertSame(database_path('docs/hosxp_schemas.md'), $catalog->schemaDocPath('hosxp'));

        @mkdir(dirname($override), 0775, true);
        file_put_contents($override, "# test
");
        try {
            $this->assertSame($override, $catalog->schemaDocPath('hosxp'));
        } finally {
            @unlink($override);
        }
    }
}
