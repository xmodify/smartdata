<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\SysModule;
use App\Models\User;
use App\Services\Ai\AiManager;
use App\Services\Ai\IntentRouter;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\Ai\Providers\Gb10Provider;
use App\Services\Ai\TextToSqlService;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DonkeyModuleAgentTest extends TestCase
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

    public function test_registry_resolves_all_12_modules_with_isolated_ui_and_no_global_agent(): void
    {
        $registry = app(ModuleAgentRegistry::class);

        // 1 โมดูลหลัก = 1 ดองกี้ — ไม่มีดองกี้กลาง และไม่ fallback เมื่อโมดูลไม่มีดองกี้
        $this->assertNull($registry->resolve('global'));
        $this->assertNull($registry->resolve(''));
        $this->assertNull($registry->resolve('welfare'));
        $this->assertFalse($registry->has('global'));

        $expectedCodes = [
            'hosxp', 'hr_payroll', 'warehouse', 'asset', 'incident',
            'dashboard', 'skpcard', 'lend', 'complain', 'moph_alert', 'mra', 'admin',
        ];

        foreach ($expectedCodes as $code) {
            $agent = $registry->resolve($code);
            $this->assertSame($code, $agent->code());
            $ui = $agent->uiConfig();
            $this->assertNotEmpty($ui['welcome_desc']);
            $this->assertNotEmpty($ui['quick_prompts']);
        }

        // Verify MOPH Alert quick prompts are module-specific and not hardcoded OPD/IPD
        $mophUi = $registry->resolve('moph_alert')->uiConfig();
        $allLabels = implode(' ', array_column($mophUi['quick_prompts'], 'label'));
        $this->assertStringContainsString('MOPH Alert', $allLabels);
        $this->assertStringNotContainsString('OPD', $allLabels);
    }

    /**
     * 1 โมดูลหลัก = 1 ดองกี้ — เพิ่มโมดูลหลักใหม่แล้วลืมทำ Agent ต้องล้มที่นี่
     * (checklist: docs/standards/donkey_ai_standard.md ข้อ 4)
     */
    public function test_every_main_module_has_its_own_donkey(): void
    {
        // โมดูลที่ยังไม่มีดองกี้ (ชั่วคราว — ต้องอยู่ในแผนข้อ 9 ของมาตรฐาน)
        $modulesWithoutDonkeyYet = ['welfare'];

        $registry = app(ModuleAgentRegistry::class);
        $missing = SysModule::pluck('code')
            ->reject(fn ($code) => $registry->has($code) || in_array($code, $modulesWithoutDonkeyYet, true))
            ->values()->all();
        $this->assertSame([], $missing, 'โมดูลหลักเหล่านี้ยังไม่มีดองกี้: ' . implode(', ', $missing));

        foreach ($modulesWithoutDonkeyYet as $code) {
            $this->assertFalse($registry->has($code), "{$code} มีดองกี้แล้ว — เอาออกจาก \$modulesWithoutDonkeyYet");
        }
    }

    public function test_intent_router_detects_cross_module_questions_and_in_scope_intents(): void
    {
        $registry = app(ModuleAgentRegistry::class);
        $router = app(IntentRouter::class);

        $mophAgent = $registry->resolve('moph_alert');
        $warehouseAgent = $registry->resolve('warehouse');

        // 1. Asking HOSxP OPD question inside MOPH Alert -> redirect to hosxp
        $res1 = $router->route('ขอกราฟสรุป 10 อันดับโรคผู้ป่วยนอก (OPD) เดือนนี้', $mophAgent);
        $this->assertSame('out_of_scope', $res1['intent']);
        $this->assertSame('hosxp', $res1['target_agent']->code());

        // 2. Asking HR salary question inside Warehouse -> redirect to hr_payroll
        $res2 = $router->route('ขอสรุปยอดเงินเดือนและค่าตอบแทนบุคลากรปีงบนี้', $warehouseAgent);
        $this->assertSame('out_of_scope', $res2['intent']);
        $this->assertSame('hr_payroll', $res2['target_agent']->code());

        // 3. Drafting MOPH Alert message inside MOPH Alert -> general
        $res3 = $router->route('ช่วยร่างข้อความแจ้งเตือนประชุมประจำเดือนผ่าน MOPH Alert', $mophAgent);
        $this->assertSame('general', $res3['intent']);

        // 4. Asking MOPH Alert send history stats inside MOPH Alert -> sql
        $res4 = $router->route('สรุปจำนวนครั้งการส่งแจ้งเตือน MOPH Alert เดือนนี้', $mophAgent);
        $this->assertSame('sql', $res4['intent']);

        // 5. Greeting/meta question stays in current module
        $res5 = $router->route('ช่วยอะไรได้บ้าง', $mophAgent);
        $this->assertSame('general', $res5['intent']);
    }

    public function test_sql_safety_enforces_module_table_whitelist_and_allows_ctes(): void
    {
        $sqlService = app(TextToSqlService::class);
        $registry = app(ModuleAgentRegistry::class);

        $mophTables = $registry->resolve('moph_alert')->allowedTables();
        $warehouseTables = $registry->resolve('warehouse')->allowedTables();

        // Allowed in moph_alert
        $ok1 = $sqlService->validateSqlSafety('SELECT status, COUNT(*) AS total FROM moph_alert_detail GROUP BY status', $mophTables);
        $this->assertTrue($ok1['safe']);

        // Blocked credential table moph_alert even inside moph_alert module
        $bad1 = $sqlService->validateSqlSafety('SELECT * FROM moph_alert', $mophTables);
        $this->assertFalse($bad1['safe']);

        // Blocked cross-module table ovst inside moph_alert
        $bad2 = $sqlService->validateSqlSafety('SELECT COUNT(*) FROM ovst', $mophTables);
        $this->assertFalse($bad2['safe']);

        // Warehouse cannot query HR salary_all on same backoffice DB
        $bad3 = $sqlService->validateSqlSafety('SELECT SUM(NET_SALARY) FROM salary_all', $warehouseTables);
        $this->assertFalse($bad3['safe']);

        // CTE referencing only allowed warehouse tables passes
        $okCte = $sqlService->validateSqlSafety(
            'WITH summary AS (SELECT SUP_TYPE_ID, COUNT(*) AS cnt FROM supplies GROUP BY SUP_TYPE_ID) SELECT t.SUP_TYPE_NAME, s.cnt FROM summary s LEFT JOIN supplies_type t ON t.SUP_TYPE_ID = s.SUP_TYPE_ID',
            $warehouseTables
        );
        $this->assertTrue($okCte['safe']);
    }

    public function test_chat_endpoint_returns_module_redirect_with_rbac_check(): void
    {
        AiSetting::set('copilot_enabled', 'Y');

        Http::fake([
            '*/v1/chat' => Http::response([
                'success' => true,
                'mode' => 'redirect',
                'target_module_code' => 'hosxp',
            ], 200),
            '*/health' => Http::response(['ok' => true, 'version' => '1.0.0'], 200),
        ]);

        $mophMod = SysModule::where('code', 'moph_alert')->firstOrFail();
        $hosxpMod = SysModule::where('code', 'hosxp')->firstOrFail();

        // User A: has access to BOTH moph_alert and hosxp
        $userWithAccess = User::factory()->create([
            'username' => 'donkey_user_a',
            'role' => 'user',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        DB::table('sys_user_modules')->insert([
            ['user_id' => $userWithAccess->id, 'module_id' => $mophMod->id],
            ['user_id' => $userWithAccess->id, 'module_id' => $hosxpMod->id],
        ]);

        // Verify full chat page renders module-specific UI cleanly
        $this->actingAs($userWithAccess)
            ->get(route('ai.chat', ['module' => 'moph_alert']))
            ->assertOk()
            ->assertSee('MOPH Alert')
            ->assertSee('ช่วยร่างข้อความแจ้งเตือนประชุมประจำเดือน');

        $resp1 = $this->actingAs($userWithAccess)->postJson(route('ai.chat.message'), [
            'message' => 'ขอกราฟ 10 อันดับโรคผู้ป่วยนอก (OPD) เดือนนี้',
            'session_uuid' => 'test-sess-1',
            'module_code' => 'moph_alert',
            'mode' => 'smart',
        ]);

        $resp1->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'redirect')
            ->assertJsonPath('recommended_module.code', 'hosxp')
            ->assertJsonPath('recommended_module.can_access', true);
        $this->assertNotEmpty($resp1->json('recommended_module.chat_url'));

        // User B: has access ONLY to moph_alert (NO hosxp access)
        $userWithoutAccess = User::factory()->create([
            'username' => 'donkey_user_b',
            'role' => 'user',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        DB::table('sys_user_modules')->insert([
            ['user_id' => $userWithoutAccess->id, 'module_id' => $mophMod->id],
        ]);

        $resp2 = $this->actingAs($userWithoutAccess)->postJson(route('ai.chat.message'), [
            'message' => 'ขอกราฟ 10 อันดับโรคผู้ป่วยนอก (OPD) เดือนนี้',
            'session_uuid' => 'test-sess-2',
            'module_code' => 'moph_alert',
            'mode' => 'smart',
        ]);

        $resp2->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'redirect')
            ->assertJsonPath('recommended_module.code', 'hosxp')
            ->assertJsonPath('recommended_module.can_access', false)
            ->assertJsonPath('recommended_module.chat_url', null);
    }

    public function test_chat_requires_a_module_the_user_can_access(): void
    {
        AiSetting::set('copilot_enabled', 'Y');
        $mophMod = SysModule::where('code', 'moph_alert')->firstOrFail();
        $user = User::factory()->create([
            'username' => 'donkey_user_c',
            'role' => 'user',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        DB::table('sys_user_modules')->insert([['user_id' => $user->id, 'module_id' => $mophMod->id]]);

        // ไม่ระบุโมดูล / โมดูลที่ไม่มีสิทธิ์ / 'global' → ไม่เปิดแชท กลับไปหน้า Hub
        foreach ([[], ['module' => 'global'], ['module' => 'hosxp']] as $query) {
            $this->actingAs($user)->get(route('ai.chat', $query))->assertRedirect(route('hub.index'));
        }

        foreach (['', 'global', 'hosxp'] as $code) {
            $this->actingAs($user)->postJson(route('ai.chat.message'), [
                'message' => 'มีอะไรบ้าง',
                'session_uuid' => 'test-sess-nomod-' . $code,
                'module_code' => $code,
            ])->assertOk()->assertJsonPath('success', false);

            $this->actingAs($user)->postJson(route('ai.chat.session.new'), ['module_code' => $code])
                ->assertForbidden();
        }
    }

    public function test_gb10_provider_is_resolved_by_ai_manager(): void
    {
        AiSetting::set('active_provider', 'gb10');
        AiSetting::set('gb10_base_url', 'http://192.168.1.50:8000/v1');
        AiSetting::set('gb10_model', 'qwen2.5:72b');
        AiSetting::set('gb10_model_fast', 'hospital-fast');
        AiSetting::set('gb10_model_deep', 'hospital-deep');
        AiSetting::set('gb10_embed_model', 'hospital-embed');

        Http::fake([
            '*/health' => Http::response(['ok' => true, 'version' => '1.0.0'], 200),
        ]);

        $provider = AiManager::getActiveProvider();

        $this->assertInstanceOf(Gb10Provider::class, $provider);
        $this->assertStringContainsString('GB10 F1', $provider->getProviderName());
        $this->assertStringContainsString('hospital-fast', $provider->getProviderName());

        // Verify Admin AI Settings page renders Go Engine, 3-model GB10/GX10 & Gemini cleanly
        $admin = User::factory()->create([
            'username' => 'donkey_admin',
            'role' => 'admin',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        $this->actingAs($admin)
            ->get(route('admin.ai.settings'))
            ->assertOk()
            ->assertSee('Acer Altos BrainSphere GB10 F1')
            ->assertSee('Google Gemini')
            ->assertSee('Go AI Microservice Engine')
            ->assertSee('hospital-fast')
            ->assertSee('hospital-deep')
            ->assertSee('hospital-embed');
    }
}
