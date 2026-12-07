<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\SysModule;
use App\Models\User;
use App\Services\Ai\GoAiClient;
use App\Services\Ai\Modules\ModuleAgentRegistry;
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

    public function test_registry_resolves_all_donkey_modules_with_isolated_ui_and_no_global_agent(): void
    {
        $registry = app(ModuleAgentRegistry::class);

        // 1 โมดูลหลัก = 1 ดองกี้ — ไม่มีดองกี้กลาง และไม่ fallback เมื่อโมดูลไม่มีดองกี้
        $this->assertNull($registry->resolve('global'));
        $this->assertNull($registry->resolve(''));
        $this->assertNull($registry->resolve('nonexistent_module'));
        $this->assertFalse($registry->has('global'));

        $expectedCodes = [
            'hosxp', 'hr_payroll', 'warehouse', 'asset', 'incident',
            'skpcard', 'lend', 'welfare', 'complain', 'mra', 'kpi',
        ];

        foreach ($expectedCodes as $code) {
            $agent = $registry->resolve($code);
            $this->assertSame($code, $agent->code());
            $ui = $agent->uiConfig();
            $this->assertNotEmpty($ui['welcome_desc']);
            $this->assertNotEmpty($ui['quick_prompts']);
        }

    }

    /**
     * 1 โมดูลหลัก = 1 ดองกี้ — เพิ่มโมดูลหลักใหม่แล้วลืมทำ Agent ต้องล้มที่นี่
     * (checklist: docs/standards/donkey_ai_standard.md ข้อ 4)
     */
    public function test_every_main_module_has_its_own_donkey(): void
    {
        // dashboard: ตั้งใจไม่มีดองกี้ — ข้อมูลซ้ำกับ HOSxP (ถามที่ดองกี้ HOSxP แทน)
        // moph_alert, admin: ตั้งใจไม่มีดองกี้ — ข้อมูลน้อยและมีหน้าจอของตัวเองอยู่แล้ว ไม่คุ้มกับการดูแล
        $modulesWithoutDonkeyYet = ['dashboard', 'moph_alert', 'admin'];

        $registry = app(ModuleAgentRegistry::class);
        $missing = SysModule::pluck('code')
            ->reject(fn ($code) => $registry->has($code) || in_array($code, $modulesWithoutDonkeyYet, true))
            ->values()->all();
        $this->assertSame([], $missing, 'โมดูลหลักเหล่านี้ยังไม่มีดองกี้: ' . implode(', ', $missing));

        foreach ($modulesWithoutDonkeyYet as $code) {
            $this->assertFalse($registry->has($code), "{$code} มีดองกี้แล้ว — เอาออกจาก \$modulesWithoutDonkeyYet");
        }
    }

    public function test_module_agents_enforce_isolated_table_whitelists_and_hospital_info_has_zero_sql(): void
    {
        $registry = app(ModuleAgentRegistry::class);

        $warehouseTables = $registry->resolve('warehouse')->allowedTables();
        $hospitalInfo = $registry->resolve('hospital_info');

        // MOPH Alert ไม่มีดองกี้ — ตารางที่เก็บ API credentials ต้องไม่หลุดเข้าขอบเขตของโมดูลอื่น
        $this->assertNull($registry->resolve('moph_alert'));
        $this->assertNotContains('moph_alert', $warehouseTables);

        // Warehouse cannot touch HR salary tables even though both live on backoffice DB
        $this->assertContains('supplies', $warehouseTables);
        $this->assertNotContains('salary_all', $warehouseTables);

        // Hospital Info ("ข้อมูล รพ.") is knowledge-only: zero SQL tables and zero cross-module hijacking keywords
        $this->assertNotNull($hospitalInfo);
        $this->assertSame([], $hospitalInfo->allowedTables());
        $this->assertSame([], $hospitalInfo->domainKeywords());
        $this->assertNull($hospitalInfo->targetDb());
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

        $lendMod = SysModule::where('code', 'lend')->firstOrFail();
        $hosxpMod = SysModule::where('code', 'hosxp')->firstOrFail();

        // User A: has access to BOTH lend and hosxp
        $userWithAccess = User::factory()->create([
            'username' => 'donkey_user_a',
            'role' => 'user',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        DB::table('sys_user_modules')->insert([
            ['user_id' => $userWithAccess->id, 'module_id' => $lendMod->id],
            ['user_id' => $userWithAccess->id, 'module_id' => $hosxpMod->id],
        ]);

        // Verify full chat page renders module-specific UI cleanly
        $this->actingAs($userWithAccess)
            ->get(route('ai.chat', ['module' => 'lend']))
            ->assertOk()
            ->assertSee('ศูนย์ยืม-คืน')
            ->assertSee('สรุปยอดอุปกรณ์ที่กำลังถูกยืมแยกตามรายการ');

        $resp1 = $this->actingAs($userWithAccess)->postJson(route('ai.chat.message'), [
            'message' => 'ขอกราฟ 10 อันดับโรคผู้ป่วยนอก (OPD) เดือนนี้',
            'session_uuid' => 'test-sess-1',
            'module_code' => 'lend',
            'mode' => 'smart',
        ]);

        $resp1->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'redirect')
            ->assertJsonPath('recommended_module.code', 'hosxp')
            ->assertJsonPath('recommended_module.can_access', true);
        $this->assertNotEmpty($resp1->json('recommended_module.chat_url'));

        // User B: has access ONLY to lend (NO hosxp access)
        $userWithoutAccess = User::factory()->create([
            'username' => 'donkey_user_b',
            'role' => 'user',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        DB::table('sys_user_modules')->insert([
            ['user_id' => $userWithoutAccess->id, 'module_id' => $lendMod->id],
        ]);

        $resp2 = $this->actingAs($userWithoutAccess)->postJson(route('ai.chat.message'), [
            'message' => 'ขอกราฟ 10 อันดับโรคผู้ป่วยนอก (OPD) เดือนนี้',
            'session_uuid' => 'test-sess-2',
            'module_code' => 'lend',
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
        $lendMod = SysModule::where('code', 'lend')->firstOrFail();
        $user = User::factory()->create([
            'username' => 'donkey_user_c',
            'role' => 'user',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        DB::table('sys_user_modules')->insert([['user_id' => $user->id, 'module_id' => $lendMod->id]]);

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

    public function test_go_client_resolves_gb10_three_model_config_and_renders_settings(): void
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

        $goClient = app(GoAiClient::class);
        $cfg = $goClient->buildLlmConfig();

        $this->assertSame('http://192.168.1.50:8000/v1', $cfg['base_url']);
        $this->assertSame('hospital-fast', $cfg['fast_model']);
        $this->assertSame('hospital-deep', $cfg['deep_model']);
        $this->assertSame('hospital-embed', $cfg['embed_model']);
        $this->assertStringContainsString('On-Premise AI', $goClient->activeProviderLabel());
        $this->assertStringContainsString('hospital-fast', $goClient->activeProviderLabel());

        // Verify Admin AI Settings page renders Go Engine, 3-model GB10/GX10 & Gemini cleanly
        $admin = User::factory()->create([
            'username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME,
            'role' => 'admin',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        $this->actingAs($admin)
            ->get(route('admin.ai.settings'))
            ->assertOk()
            ->assertSee('On-Premise AI Server (Local LLM / Offline 100%)')
            ->assertSee('Google Gemini')
            ->assertSee('Go AI Microservice Engine')
            ->assertSee('hospital-fast')
            ->assertSee('hospital-deep')
            ->assertSee('hospital-embed');
    }

    public function test_schema_catalog_builds_safe_packs_for_all_13_modules_and_dual_db_mra(): void
    {
        $registry = app(ModuleAgentRegistry::class);
        $catalog = app(\App\Services\Ai\SchemaCatalogService::class);

        // MRA declares both SmartData (mysql) and HOSxP tables
        $mra = $registry->resolve('mra');
        $mraByDb = $mra->allowedTablesByDb();
        $this->assertArrayHasKey('mysql', $mraByDb);
        $this->assertArrayHasKey('hosxp', $mraByDb);
        $this->assertContains('mra_audits', $mraByDb['mysql']);
        $this->assertContains('ipt_doctor_diag', $mraByDb['hosxp']);

        // SchemaCatalogService strips PDPA sensitive columns across all 3 DBs
        $patientDef = $catalog->tableDefinition('hosxp', 'patient');
        $this->assertNotNull($patientDef);
        $patientCols = array_column($patientDef['columns'], 'name');
        $this->assertContains('hn', $patientCols);
        $this->assertNotContains('cid', $patientCols);
        $this->assertNotContains('hometel', $patientCols);

        $hrDef = $catalog->tableDefinition('backoffice', 'hrd_person');
        $this->assertNotNull($hrDef);
        $hrCols = array_column($hrDef['columns'], 'name');
        $this->assertNotContains('HR_CID', $hrCols);

        $welfareDef = $catalog->tableDefinition('mysql', 'welfare_loans');
        $this->assertNotNull($welfareDef);
        $welfareCols = array_column($welfareDef['columns'], 'name');
        $this->assertContains('loan_no', $welfareCols);
        $this->assertNotContains('borrower_cid', $welfareCols);
        $this->assertNotContains('borrower_phone', $welfareCols);

        // Every SQL-capable main module has verified few-shot examples & vector sections
        foreach ($registry->allModuleAgents() as $code => $agent) {
            if (empty($agent->allowedTables())) {
                continue;
            }
            $this->assertNotEmpty($agent->sqlExamples(), "Module {$code} missing few-shot sqlExamples()");
            $this->assertNotEmpty($catalog->buildVectorSections($agent), "Module {$code} missing vector sections");
        }
    }

    public function test_sensitive_column_pattern_blocks_hr_personal_columns_but_not_business_columns(): void
    {
        $re = config('schema_docs.sensitive_columns');

        foreach ([
            'HR_CID', 'HR_PHONE', 'HR_EMAIL', 'HR_PASSWORD', 'BOOK_BANK_NUMBER', 'BOOK_BANK_OT_NUMBER',
            'HR_FINGLE1', 'LINE_TOKEN', 'line_notify_token', 'HR_SALARY', 'MONEY_POSITION', 'SALARY',
            'HR_HOME_NUMBER', 'HR_ROAD_NAME', 'HR_SOI_NAME', 'HR_ZIPCODE_1', 'SALARYALL_PERSON_NAME',
            'SALARYALL_PERSON_ID', 'MARRY_NAME', 'HR_IMAGE', 'HR_USERNAME', 'cid', 'LEAVE_CONTACT_PHONE',
        ] as $col) {
            $this->assertSame(1, preg_match($re, $col), "{$col} ต้องถูกบล็อก (PDPA)");
        }

        foreach ([
            'HR_FNAME', 'HR_LNAME', 'HR_DEPARTMENT_ID', 'HR_POSITION_ID', 'HR_STATUS_ID', 'HR_STARTWORK_DATE',
            'SALARYALL_TOTAL', 'SALARYALL_RECEIVE_AMOUNT', 'LEAVE_DATE_SUM', 'village_name', 'hn', 'vn',
            'person_id', 'SHIFT_DATE', 'OPERATE_JOB_NAME', 'time_attendance',
        ] as $col) {
            $this->assertSame(0, preg_match($re, $col), "{$col} ต้องไม่ถูกบล็อกโดยไม่จำเป็น");
        }
    }

    public function test_hr_payroll_agent_covers_shift_tables_and_excludes_personal_or_binary_tables(): void
    {
        $tables = app(ModuleAgentRegistry::class)->resolve('hr_payroll')->allowedTables();

        foreach (['shift_schedule_summary', 'operate_job', 'checkin_shift_summary', 'shift_schedule_exchange', 'salary_all_receive', 'hrd_tr_train_spacial'] as $t) {
            $this->assertContains($t, $tables);
        }
        // ตารางที่มีลายนิ้วมือ/รหัสผ่าน/รูป/เงินเดือนรายบุคคล ต้องไม่เข้าขอบเขตดองกี้
        foreach (['map_user_hr_scan', 'hrd_tr_work', 'hrd_tr_family', 'hrd_tr_cid_card', 'users'] as $t) {
            $this->assertNotContains($t, $tables);
        }
    }

    public function test_hr_payroll_examples_use_only_allowed_tables(): void
    {
        $agent = app(ModuleAgentRegistry::class)->resolve('hr_payroll');
        $allowed = array_merge($agent->allowedTables(), ['roster']); // roster = ชื่อ CTE

        foreach ($agent->sqlExamples() as $ex) {
            preg_match_all('/\b(?:FROM|JOIN)\s+([a-z_][a-z0-9_]*)/i', $ex['sql'], $m);
            foreach ($m[1] as $t) {
                $this->assertContains(strtolower($t), $allowed, "{$ex['question']} → ตาราง {$t} อยู่นอกขอบเขต");
            }
        }
    }

    public function test_chat_history_sends_latest_messages_in_chronological_order(): void
    {
        $user = User::factory()->create(['username' => 'history_order', 'role' => 'admin']);
        $session = \App\Models\AiChatSession::create(['session_uuid' => 'history-order', 'user_id' => $user->id, 'title' => 't']);
        foreach (range(1, 10) as $i) {
            $session->messages()->create(['role' => 'user', 'content' => "ข้อความ {$i}", 'message_type' => 'text']);
        }

        $prepare = new \ReflectionMethod(\App\Services\Ai\ChatOrchestrator::class, 'prepareSessionAndPayload');
        $prep = $prepare->invoke(app(\App\Services\Ai\ChatOrchestrator::class), $user, 'history-order', 'ต่อ', 'hr_payroll', 'smart', null, null, null, false);

        $history = array_column($prep['payload']['history'], 'content');
        $this->assertSame(array_map(fn ($i) => "ข้อความ {$i}", range(5, 10)), $history);
    }

    public function test_agent_without_tables_sends_json_objects_the_go_service_accepts(): void
    {
        $user = User::factory()->create(['username' => 'kb_only', 'role' => 'admin']);
        $prepare = new \ReflectionMethod(\App\Services\Ai\ChatOrchestrator::class, 'prepareSessionAndPayload');
        $prep = $prepare->invoke(app(\App\Services\Ai\ChatOrchestrator::class), $user, 'kb-only', 'วิสัยทัศน์', 'hospital_info', 'smart', null, null, null, false);

        $json = json_encode($prep['payload']);
        $this->assertStringContainsString('"allowed_tables_by_db":{}', $json);
        $this->assertStringContainsString('"domain_keywords":{}', $json);
        $this->assertSame(['top_k' => 60, 'min_score' => 0.01, 'advisory' => true], $prep['payload']['rag']);

        // ดองกี้โมดูลอื่นยังใช้ค่ากลาง
        $other = $prepare->invoke(app(\App\Services\Ai\ChatOrchestrator::class), $user, 'kb-other', 'ระเบียบ', 'hr_payroll', 'smart', null, null, null, false);
        $this->assertArrayNotHasKey('advisory', $other['payload']['rag']);
    }

    public function test_chat_stream_endpoint_runs_without_server_error(): void
    {
        AiSetting::set('copilot_enabled', 'Y');
        $user = User::factory()->create(['username' => 'stream_admin', 'role' => 'admin', 'active' => 'Y', 'allow_copilot' => 'Y']);

        // คลังที่ยังไม่เลือกจะตอบกลับก่อนเรียก Go — ใช้ทดสอบเส้นทาง SSE ของ controller ได้โดยไม่ต้องมีบริการ AI
        $response = $this->actingAs($user)->post(route('ai.chat.stream'), [
            'message' => 'ทดสอบ',
            'session_uuid' => 'stream-test',
            'module_code' => 'warehouse',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('select_warehouse', $response->streamedContent());
    }

    public function test_warehouse_agent_is_multi_db_and_examples_use_only_allowed_tables(): void
    {
        $agent = app(ModuleAgentRegistry::class)->resolve('warehouse');
        $byDb = $agent->allowedTablesByDb();

        $this->assertContains('moph_f5_inventory', $byDb['mysql']);
        $this->assertContains('medicine_distributor', $byDb['backoffice']);
        $this->assertContains('warehouse_store_receive_sub', $byDb['backoffice']);

        foreach ($agent->sqlExamples() as $ex) {
            $this->assertArrayHasKey($ex['db'], $byDb, $ex['question']);
            preg_match_all('/\b(?:FROM|JOIN)\s+([a-z_][a-z0-9_]*)/i', $ex['sql'], $m);
            foreach ($m[1] as $t) {
                $this->assertContains(strtolower($t), $byDb[$ex['db']], "{$ex['question']} → ตาราง {$t} อยู่นอกขอบเขตของ db {$ex['db']}");
            }
        }
    }

    public function test_sensitive_pattern_blocks_vendor_bank_contact_and_blob_columns(): void
    {
        $re = config('schema_docs.sensitive_columns');
        foreach (['VENDOR_BANK_NUM', 'VENDOR_BANK_NAME', 'bank_account_number', 'VENDOR_PHONE', 'VENDOR_EMAIL', 'VENDOR_ADDRESS', 'VENDOR_POSTCODE', 'IMG', 'IMAGES', 'REPAIR_IMG', 'QRCODE', 'USER_REQUEST_TEL', 'RISKREP_USEREFFECT_FULLNAME', 'RISKREP_DOCFILE2'] as $c) {
            $this->assertSame(1, preg_match($re, $c), "{$c} ต้องถูกบล็อก");
        }
        foreach (['VENDOR_NAME', 'vendor_name', 'vendor_tax_id', 'RECEIVE_ACCEPT_FROM', 'value_onhand'] as $c) {
            $this->assertSame(0, preg_match($re, $c), "{$c} ต้องไม่ถูกบล็อก");
        }
    }
    public function test_asset_agent_examples_use_only_allowed_tables(): void
    {
        $agent = app(ModuleAgentRegistry::class)->resolve('asset');
        $allowed = $agent->allowedTables();

        $this->assertContains('asset_depreciate', $allowed);
        $this->assertContains('informrepair_index', $allowed);
        $this->assertGreaterThanOrEqual(15, count($agent->sqlExamples()));

        foreach ($agent->sqlExamples() as $ex) {
            preg_match_all('/\b(?:FROM|JOIN)\s+([a-z_][a-z0-9_]*)/i', $ex['sql'], $m);
            foreach ($m[1] as $t) {
                $this->assertContains(strtolower($t), $allowed, "{$ex['question']} → ตาราง {$t} อยู่นอกขอบเขต");
            }
        }
    }
    public function test_incident_agent_is_three_db_and_examples_use_only_allowed_tables(): void
    {
        $agent = app(ModuleAgentRegistry::class)->resolve('incident');
        $byDb = $agent->allowedTablesByDb();

        $this->assertContains('risk_rep', $byDb['backoffice']);
        $this->assertContains('root_cause_analyses', $byDb['mysql']);
        $this->assertContains('med_error', $byDb['hosxp']);
        $this->assertGreaterThanOrEqual(18, count($agent->sqlExamples()));

        foreach ($agent->sqlExamples() as $ex) {
            $this->assertArrayHasKey($ex['db'], $byDb, $ex['question']);
            preg_match_all('/\b(?:FROM|JOIN)\s+([a-z_][a-z0-9_]*)/i', $ex['sql'], $m);
            foreach ($m[1] as $t) {
                $this->assertContains(strtolower($t), $byDb[$ex['db']], "{$ex['question']} → ตาราง {$t} อยู่นอกขอบเขตของ db {$ex['db']}");
            }
        }
    }
    public function test_mra_skpcard_lend_welfare_complain_examples_use_only_allowed_tables_and_no_sensitive_columns(): void
    {
        $min = ['mra' => 13, 'skpcard' => 10, 'lend' => 10, 'welfare' => 15, 'complain' => 10];
        $sensitive = config('schema_docs.sensitive_columns');

        foreach ($min as $code => $count) {
            $agent = app(ModuleAgentRegistry::class)->resolve($code);
            $this->assertNotNull($agent, $code);
            $byDb = method_exists($agent, 'allowedTablesByDb')
                ? $agent->allowedTablesByDb()
                : ['mysql' => $agent->allowedTables()];
            $this->assertGreaterThanOrEqual($count, count($agent->sqlExamples()), "{$code} ต้องมีตัวอย่าง SQL อย่างน้อย {$count} ข้อ");

            foreach ($agent->sqlExamples() as $ex) {
                $this->assertArrayHasKey($ex['db'], $byDb, $ex['question']);
                preg_match_all('/\b(?:FROM|JOIN)\s+([a-z_][a-z0-9_]*)/i', $ex['sql'], $m);
                foreach ($m[1] as $t) {
                    $this->assertContains(strtolower($t), $byDb[$ex['db']], "{$code}: {$ex['question']} → ตาราง {$t} อยู่นอกขอบเขต");
                }
                // ห้ามมี alias.คอลัมน์ หรือคอลัมน์เดี่ยวที่เป็นข้อมูลส่วนบุคคลในส่วน SELECT
                preg_match('/^\s*SELECT\s+(.*?)\s+FROM\s/is', $ex['sql'], $sel);
                // นับจำนวนคนด้วย COUNT(DISTINCT cid) ได้ (ไม่แสดงค่า) — ตัดออกก่อนตรวจ
                $sel[1] = preg_replace('/COUNT\(\s*DISTINCT\s+cid\s*\)/i', 'COUNT(*)', $sel[1] ?? '');
                foreach (['cid', 'phone', 'address', 'account_no', 'email'] as $bad) {
                    $this->assertDoesNotMatchRegularExpression('/(^|[\s.,(])' . $bad . '($|[\s,)])/i', $sel[1] ?? '', "{$code}: {$ex['question']} เลือกคอลัมน์ {$bad}");
                }
            }
        }

        $this->assertSame(1, preg_match($sensitive, 'account_no'));
        $this->assertSame(1, preg_match($sensitive, 'borrower_phone'));
    }
}
