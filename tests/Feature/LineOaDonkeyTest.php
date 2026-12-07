<?php

namespace Tests\Feature;

use App\Models\AiLineGroup;
use App\Models\AiLineUser;
use App\Models\AiSetting;
use App\Models\SysModule;
use App\Models\User;
use App\Services\Ai\GoAiClient;
use Database\Seeders\ModuleRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LineOaDonkeyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost', 'app.key' => 'base64:' . base64_encode(str_repeat('k', 32))]);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        $this->seed(ModuleRegistrySeeder::class);
        \App\Services\PermissionService::clearAllCaches();

        AiSetting::set('copilot_enabled', 'Y');
        AiSetting::set('line_oa_enabled', 'Y');
        AiSetting::set('line_channel_secret', 'line-secret-xyz');
        AiSetting::set('line_channel_access_token', 'line-token-abc');
        AiSetting::set('line_trigger_keywords', 'ดองกี้,@ดองกี้,/ai');
    }

    private function sign(string $body, string $secret = 'line-secret-xyz'): string
    {
        return base64_encode(hash_hmac('sha256', $body, $secret, true));
    }

    public function test_auto_token_derives_deterministically_from_app_key(): void
    {
        config(['ai.go_token' => '']);
        $expected = hash('sha256', 'smartdata-go-ai:' . config('app.key'));

        $this->assertSame($expected, app(GoAiClient::class)->token());
    }

    public function test_webhook_rejects_invalid_signature_and_accepts_verify_ping(): void
    {
        $body = json_encode(['events' => []]);

        // Bad signature -> 401
        $this->call('POST', '/api/line/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => 'bad-sig',
        ], $body)->assertUnauthorized();

        // Valid signature with empty events -> 200 OK (LINE Console Verify button)
        $this->call('POST', '/api/line/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => $this->sign($body),
        ], $body)->assertOk()->assertJsonPath('ok', true);
    }

    public function test_normal_group_chatter_is_ignored_without_calling_go_or_line(): void
    {
        Http::fake();

        $body = json_encode([
            'events' => [[
                'type' => 'message',
                'replyToken' => 'rt-ignore',
                'source' => ['type' => 'group', 'groupId' => 'C1111111111'],
                'message' => ['type' => 'text', 'text' => 'วันนี้กินข้าวที่ไหนกันดีครับ'],
            ]],
        ]);

        $this->call('POST', '/api/line/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => $this->sign($body),
        ], $body)->assertOk();

        Http::assertNothingSent();
        $this->assertDatabaseCount('ai_line_groups', 0);
    }

    public function test_unapproved_group_is_auto_registered_and_blocked_from_querying_go(): void
    {
        $repliedText = null;
        Http::fake([
            'https://api.line.me/v2/bot/group/*/summary' => Http::response(['groupName' => 'กลุ่มงานทดสอบ'], 200),
            'https://api.line.me/v2/bot/message/reply' => function ($req) use (&$repliedText) {
                $repliedText = $req['messages'][0]['text'] ?? '';

                return Http::response([], 200);
            },
        ]);

        $body = json_encode([
            'events' => [[
                'type' => 'message',
                'replyToken' => 'rt-unapproved',
                'source' => ['type' => 'group', 'groupId' => 'C2222222222'],
                'message' => ['type' => 'text', 'text' => 'ดองกี้ สรุปข้อร้องเรียนเดือนนี้'],
            ]],
        ]);

        $this->call('POST', '/api/line/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => $this->sign($body),
        ], $body)->assertOk();

        $group = AiLineGroup::where('group_id', 'C2222222222')->first();
        $this->assertNotNull($group);
        $this->assertFalse($group->is_active);
        $this->assertSame('กลุ่มงานทดสอบ', $group->group_name);
        $this->assertStringContainsString('ยังไม่ได้รับอนุมัติ', (string) $repliedText);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/v1/chat'));
    }

    public function test_approved_group_queries_go_with_module_whitelist_and_replies_to_line(): void
    {
        $group = AiLineGroup::create([
            'group_id' => 'C3333333333',
            'source_type' => 'group',
            'group_name' => 'กลุ่มงานรับเรื่องร้องเรียน',
            'module_code' => 'complain',
            'is_active' => true,
        ]);

        $goPayload = null;
        $lineReply = null;
        Http::fake([
            '*/v1/chat' => function ($req) use (&$goPayload) {
                $goPayload = $req->data();

                return Http::response([
                    'success' => true,
                    'mode' => 'sql',
                    'target_db' => 'mysql',
                    'content' => 'ผลลัพธ์จากฐานข้อมูล MYSQL: จำนวนข้อร้องเรียน **5** รายการ',
                    'sql' => 'SELECT COUNT(*) AS จำนวน FROM customer_complains LIMIT 100',
                    'rows' => [['จำนวน' => 5]],
                    'count' => 1,
                ], 200);
            },
            'https://api.line.me/v2/bot/message/reply' => function ($req) use (&$lineReply) {
                $lineReply = $req['messages'][0]['text'] ?? '';

                return Http::response([], 200);
            },
        ]);

        $body = json_encode([
            'events' => [[
                'type' => 'message',
                'replyToken' => 'rt-approved',
                'source' => ['type' => 'group', 'groupId' => 'C3333333333'],
                'message' => ['type' => 'text', 'text' => '@ดองกี้ สรุปข้อร้องเรียนเดือนนี้'],
            ]],
        ]);

        $this->call('POST', '/api/line/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => $this->sign($body),
        ], $body)->assertOk();

        $this->assertSame('complain', $goPayload['module_code']);
        $this->assertSame(['customer_complains'], $goPayload['agent']['allowed_tables']);
        $this->assertSame('สรุปข้อร้องเรียนเดือนนี้', $goPayload['question']);
        $this->assertStringContainsString('5 รายการ', (string) $lineReply);
        $this->assertStringNotContainsString('**', (string) $lineReply);
        $this->assertSame(1, $group->fresh()->message_count);
    }

    public function test_admin_can_manage_line_groups_and_test_token(): void
    {
        $admin = User::factory()->create([
            'username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME,
            'role' => 'admin',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);

        Http::fake([
            '*/health' => Http::response(['ok' => true, 'version' => '1.0.0'], 200),
            'https://api.line.me/v2/bot/info' => Http::response(['displayName' => 'Donkey Hospital Bot', 'basicId' => '@donkey'], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.ai.line_groups.store'), [
                'group_id' => 'C9999999999',
                'group_name' => 'กลุ่มงานบริหาร',
                'module_code' => 'hosxp',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.ai.settings'));

        $grp = AiLineGroup::where('group_id', 'C9999999999')->firstOrFail();
        $this->assertSame('hosxp', $grp->module_code);
        $this->assertTrue($grp->is_active);

        $this->actingAs($admin)
            ->postJson(route('admin.ai.line_groups.test'), ['line_channel_access_token' => 'tok'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($admin)
            ->delete(route('admin.ai.line_groups.destroy', $grp->id))
            ->assertRedirect(route('admin.ai.settings'));
        $this->assertDatabaseMissing('ai_line_groups', ['id' => $grp->id]);
    }

    public function test_unlinked_direct_user_is_blocked_from_ai(): void
    {
        $replyText = null;
        Http::fake([
            'https://api.line.me/v2/bot/message/reply' => function ($req) use (&$replyText) {
                $replyText = $req['messages'][0]['text'] ?? '';

                return Http::response([], 200);
            },
        ]);

        $body = json_encode([
            'events' => [[
                'type' => 'message',
                'replyToken' => 'rt-stranger',
                'source' => ['type' => 'user', 'userId' => 'U_OUTSIDER_999'],
                'message' => ['type' => 'text', 'text' => 'สรุปจำนวนคนไข้วันนี้'],
            ]],
        ]);

        $this->call('POST', '/api/line/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => $this->sign($body),
        ], $body)->assertOk();

        $this->assertStringContainsString('ผูก LINE', (string) $replyText);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/v1/chat'));
    }

    public function test_staff_self_service_link_direct_chat_module_switch_and_live_rbac_revocation(): void
    {
        $complainMod = SysModule::where('code', 'complain')->firstOrFail();
        $lendMod = SysModule::where('code', 'lend')->firstOrFail();

        $staff = User::factory()->create([
            'username' => 'nurse_01',
            'name' => 'พยาบาล สมหญิง',
            'role' => 'user',
            'active' => 'Y',
            'allow_copilot' => 'Y',
        ]);
        DB::table('sys_user_modules')->insert([
            ['user_id' => $staff->id, 'module_id' => $complainMod->id],
            ['user_id' => $staff->id, 'module_id' => $lendMod->id],
        ]);
        \App\Services\PermissionService::clearAllCaches();

        // 1. Staff generates 6-digit OTP on web
        $gen = $this->actingAs($staff)->postJson(route('ai.line_link.generate'))->assertOk();
        $code = $gen->json('link_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $code);

        // 2. Staff sends "link <code >" in 1:1 LINE chat -> links & returns Flex Menu + Emoji Quick Replies (hospital_info, complain, lend)
        $replies = [];
        Http::fake([
            'https://api.line.me/v2/bot/profile/*' => Http::response(['displayName' => 'Somying LINE'], 200),
            'https://api.line.me/v2/bot/message/reply' => function ($req) use (&$replies) {
                $replies[] = $req['messages'];

                return Http::response([], 200);
            },
            '*/v1/chat' => Http::response([
                'success' => true,
                'mode' => 'sql',
                'target_db' => 'mysql',
                'content' => 'พบข้อร้องเรียน **4** รายการ',
                'sql' => 'SELECT COUNT(*) AS จำนวน FROM customer_complains LIMIT 100',
                'rows' => [['จำนวน' => 4]],
                'count' => 1,
            ], 200),
        ]);

        $send1to1 = function (string $text) {
            $body = json_encode([
                'events' => [[
                    'type' => 'message',
                    'replyToken' => 'rt-' . uniqid(),
                    'source' => ['type' => 'user', 'userId' => 'U_NURSE_01'],
                    'message' => ['type' => 'text', 'text' => $text],
                ]],
            ]);
            $this->call('POST', '/api/line/webhook', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_LINE_SIGNATURE' => $this->sign($body),
            ], $body)->assertOk();
        };

        $send1to1('link ' . $code);

        $linked = AiLineUser::where('user_id', $staff->id)->firstOrFail();
        $this->assertSame('U_NURSE_01', $linked->line_user_id);
        $this->assertSame('Somying LINE', $linked->line_display_name);
        $this->assertSame('lend', $linked->active_module_code);
        // Reply 0: [0] = welcome text, [1] = Flex Message card with Emoji Quick Replies attached
        $this->assertCount(2, $replies[0]);
        $this->assertSame('flex', $replies[0][1]['type']);
        $qrItems = $replies[0][1]['quickReply']['items'];
        // hospital_info + lend + welfare, kpi (both auto-accessible to all staff) + complain = 5
        $this->assertCount(5, $qrItems);
        $this->assertSame('🏥 ข้อมูล รพ.', $qrItems[0]['action']['label']);
        $this->assertSame('/use hospital_info', $qrItems[0]['action']['text']);

        // 3. Staff asks directly in 1:1 chat WITHOUT typing "ดองกี้" prefix (in active module lend)
        $send1to1('สรุปรายการยืมอุปกรณ์เดือนนี้');
        $this->assertStringContainsString('4 รายการ', $replies[1][0]['text']);
        $this->assertSame(1, $linked->fresh()->message_count);

        // 4. /mode returns Flex Menu card containing ONLY authorized modules + hospital_info (never unauthorized hosxp)
        $send1to1('/mode');
        $this->assertSame('flex', $replies[2][0]['type']);
        $flexJson = json_encode($replies[2][0], JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('ข้อมูล รพ.', $flexJson);
        $this->assertStringContainsString('ข้อร้องเรียน', $flexJson);
        $this->assertStringContainsString('ศูนย์ยืม-คืน', $flexJson);
        $this->assertStringNotContainsString('/use hosxp', $flexJson);

        // 5. Staff tries to switch to unauthorized module (hosxp) -> denied; allowed module (complain) -> allowed with Quick Prompts & no "**"
        $send1to1('/use hosxp');
        $this->assertStringContainsString('ไม่มีสิทธิ์', $replies[3][0]['text']);

        $send1to1('/use complain');
        $this->assertSame('complain', $linked->fresh()->active_module_code);
        $this->assertStringNotContainsString('**', $replies[4][0]['text']);
        $useQr = $replies[4][0]['quickReply']['items'] ?? [];
        $this->assertNotEmpty($useQr);
        foreach ($useQr as $item) {
            $utf16Units = (int) (strlen(mb_convert_encoding($item['action']['label'], 'UTF-16BE', 'UTF-8')) / 2);
            $this->assertLessThanOrEqual(20, $utf16Units);
        }

        // 6. Staff switches to hospital_info (ข้อมูล รพ.) on LINE and can open it on Web + Hub picker
        $send1to1('/use hospital_info');
        $this->assertSame('hospital_info', $linked->fresh()->active_module_code);
        $this->assertStringContainsString('ข้อมูล รพ.', $replies[5][0]['text']);

        $this->actingAs($staff)->get(route('hub.index'))->assertOk()->assertSee('ข้อมูล รพ.');
        $this->actingAs($staff)->get(route('ai.chat', ['module' => 'hospital_info']))->assertOk()->assertSee('ข้อมูล รพ.');

        // 7. Revoke allow_copilot on SmartData -> LINE access is blocked immediately!
        $staff->update(['allow_copilot' => 'N']);
        $send1to1('มีอุปกรณ์อะไรให้ยืมบ้าง');
        $this->assertStringContainsString('ถูกปิดใช้งาน', $replies[6][0]['text']);
    }
}
