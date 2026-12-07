<?php

namespace Tests\Feature;

use App\Models\AiLineUser;
use App\Models\AiSetting;
use App\Models\BmsSession;
use App\Models\TelegramNotify;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAlertsTest extends TestCase
{
    use RefreshDatabase;

    private function setupAdminWithLine(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'admin-main', 'active' => 'Y']);
        AiLineUser::create(['user_id' => $admin->id, 'line_user_id' => 'Uabc123', 'is_active' => 1]);
        AiSetting::set('ai_alert_usernames', 'admin-main');
        AiSetting::set('line_channel_access_token', 'tok');
    }

    public function test_bms_session_near_expiry_pushes_line_once(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'bms');
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'user_name' => 'ทดสอบ', 'expires_at' => now()->addMinutes(30), 'is_active' => 'Y']);

        $this->artisan('ai:check-alerts')->assertSuccessful();
        $this->artisan('ai:check-alerts')->assertSuccessful(); // รอบสอง ไม่เตือนซ้ำ

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/message/push')
            && $r['to'] === 'Uabc123' && str_contains($r['messages'][0]['text'], 'จะหมดอายุ'));
        $this->assertStringNotContainsString('AAAAAAAA-1', json_encode(Http::recorded()[0][0]->data()));
    }

    public function test_no_alert_when_session_has_plenty_of_time_or_other_provider(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'expires_at' => now()->addHours(5), 'is_active' => 'Y']);

        AiSetting::set('active_provider', 'bms');
        $this->artisan('ai:check-alerts')->assertSuccessful();
        AiSetting::set('active_provider', 'gb10');
        BmsSession::query()->update(['expires_at' => now()->addMinutes(5)]);
        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_alert_when_no_active_bms_session(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'bms');

        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertSent(fn ($r) => str_contains($r['messages'][0]['text'], 'ไม่มี BMS Session'));
    }

    private function blockGemini(string $model): void
    {
        app(\App\Services\Ai\GeminiQuota::class)->afterChat(
            ['llm' => ['provider' => 'gemini']],
            ['success' => false, 'quota_hit' => true, 'quota_daily' => true, 'quota_model' => $model]
        );
    }

    private function sentText(): string
    {
        return collect(Http::recorded())->map(fn ($pair) => $pair[0]['messages'][0]['text'])->implode("\n---\n");
    }

    public function test_quota_full_tells_whether_bms_backup_is_ready(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('gemini_model', 'chat-model');
        AiSetting::set('gemini_deep_model', 'chat-model');
        $this->blockGemini('chat-model');

        $this->artisan('ai:check-alerts')->assertSuccessful();
        $this->assertStringContainsString('ไม่มี BMS Session สำรอง', $this->sentText());
        $this->assertStringContainsString('HOSxP แล้วเปิด SmartData', $this->sentText());

        Cache::flush();
        $this->blockGemini('chat-model');
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'user_name' => 'นายสมชาย ใจดี', 'expires_at' => now()->addDays(2), 'is_active' => 'Y']);
        $this->artisan('ai:check-alerts')->assertSuccessful();

        $this->assertStringContainsString('ระบบสำรอง BMS พร้อมใช้แล้ว', $this->sentText()); // แจ้งกลับ
        $this->assertStringContainsString('ใช้ได้อีกประมาณ 4', $this->sentText()); // ~47-48 ชม.
        $this->assertStringNotContainsString('สมชาย', $this->sentText());
    }

    public function test_embedding_quota_full_does_not_claim_donkey_is_down(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('gemini_embed_model', 'embed-model');
        $this->blockGemini('embed-model');

        $this->artisan('ai:check-alerts')->assertSuccessful();

        $this->assertStringContainsString('ยังตอบคำถามข้อมูลได้', $this->sentText());
        $this->assertStringNotContainsString('BMS', $this->sentText());
    }

    public function test_recovery_is_announced_once_after_quota_resets(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('gemini_model', 'chat-model');
        AiSetting::set('gemini_deep_model', 'chat-model');
        AiSetting::set('gemini_embed_model', 'embed-model');
        AiSetting::set('ai_fallback_bms', 'N');
        $this->blockGemini('chat-model');
        $this->blockGemini('embed-model');
        $this->artisan('ai:check-alerts')->assertSuccessful();
        $this->assertStringNotContainsString('กลับมา', $this->sentText());

        $this->travel(2)->days();
        // บล็อกเก็บเป็นเวลาจริง (time()) จึงจำลองการหมดเวลาด้วยการล้างรายการพัก
        foreach (['chat-model', 'embed-model'] as $model) {
            Cache::store('quota')->forget('gq_block_' . md5($model));
        }
        $this->travelBack();
        $this->artisan('ai:check-alerts')->assertSuccessful();
        $count = count(Http::recorded());
        $this->artisan('ai:check-alerts')->assertSuccessful();

        $this->assertStringContainsString('ดองกี้ตอบได้ตามปกติ', $this->sentText());
        $this->assertStringContainsString('ค้นเอกสารคลังความรู้ได้ตามปกติ', $this->sentText());
        $this->assertStringContainsString('สร้างความรู้ไม่ครบ', $this->sentText());
        $this->assertSame($count, count(Http::recorded()));
    }

    public function test_short_per_minute_limit_is_not_announced(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('gemini_model', 'chat-model');
        app(\App\Services\Ai\GeminiQuota::class)->afterChat(
            ['llm' => ['provider' => 'gemini']],
            ['success' => false, 'quota_hit' => true, 'quota_daily' => false, 'quota_retry_after_sec' => 30, 'quota_model' => 'chat-model']
        );

        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_new_bms_session_after_none_is_announced(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'bms');
        $this->artisan('ai:check-alerts')->assertSuccessful();

        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'expires_at' => now()->addHours(5), 'is_active' => 'Y']);
        $this->artisan('ai:check-alerts')->assertSuccessful();
        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertStringContainsString('ได้ BMS Session ใหม่แล้ว', $this->sentText());
    }

    public function test_long_line_reply_is_split_instead_of_cut(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        $text = implode("\n", array_map(fn ($i) => "ตัวชี้วัดที่ {$i} " . str_repeat('ก', 200), range(1, 46)));

        app(\App\Services\Ai\LineOaService::class)->replyText('reply-token', $text, [['label' => 'หน้าหลัก', 'text' => '/home']]);

        $messages = collect(Http::recorded())->last()[0]['messages'];
        $this->assertGreaterThan(1, count($messages));
        $this->assertSame($text, implode("\n", array_column($messages, 'text')));
        $this->assertArrayHasKey('quickReply', end($messages));
    }

    public function test_gemini_quota_80_percent_alert(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('gemini_model', 'gemini-3.1-flash-lite');
        AiSetting::set('gemini_deep_model', 'gemini-3.1-flash-lite');
        $q = app(\App\Services\Ai\GeminiQuota::class);
        $q->afterChat(['llm' => ['provider' => 'gemini']], ['success' => true, 'llm_calls' => ['gemini-3.1-flash-lite' => 410]]);

        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertSent(fn ($r) => str_contains($r['messages'][0]['text'], '82%'));
    }

    public function test_without_recipients_nothing_is_sent(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        AiSetting::set('active_provider', 'bms');

        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertNothingSent();
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
    public function test_alert_also_goes_to_telegram_and_falls_back_to_register_chat(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200), 'api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'bms');
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'user_name' => 'ทดสอบ', 'expires_at' => now()->addMinutes(30), 'is_active' => 'Y']);
        TelegramNotify::create(['name' => 'telegram_bot_token', 'value' => '123:abc']);
        TelegramNotify::create(['name' => 'telegram_chat_id_ai_alert', 'value' => 'xxxxx']); // placeholder = ยังไม่ตั้ง
        TelegramNotify::create(['name' => 'telegram_chat_id_register', 'value' => '-100111,-100222']);

        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertSent(fn ($r) => str_contains($r->url(), 'bot123:abc/sendMessage')
            && $r['chat_id'] === '-100111' && str_contains($r['text'], 'จะหมดอายุ'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && $r['chat_id'] === '-100222');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/message/push'));
    }

    public function test_telegram_only_works_without_line_recipient(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        AiSetting::set('active_provider', 'bms');
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'expires_at' => now()->addMinutes(30), 'is_active' => 'Y']);
        TelegramNotify::create(['name' => 'telegram_bot_token', 'value' => '123:abc']);
        TelegramNotify::create(['name' => 'telegram_chat_id_ai_alert', 'value' => '-100999']);

        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['chat_id'] === '-100999');
    }

    public function test_gemini_with_bms_fallback_alerts_when_backup_session_near_expiry(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('ai_fallback_bms', 'Y');
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'user_name' => 'ศิริฤกษ์ คณาดี', 'expires_at' => now()->addHours(9), 'is_active' => 'Y']);
        BmsSession::create(['session_id' => 'BBBBBBBB-2', 'user_name' => 'ศิริฤกษ์ คณาดี', 'expires_at' => now()->addMinutes(30), 'is_active' => 'Y']);

        $this->artisan('ai:check-alerts')->assertSuccessful();
        $this->artisan('ai:check-alerts')->assertSuccessful(); // ไม่แจ้งซ้ำ

        Http::assertSentCount(1);
        $text = $this->sentText();
        $this->assertStringContainsString('BMS Session สำรอง', $text);
        $this->assertStringContainsString('จะหมดอายุ', $text);
        $this->assertStringContainsString('ยังมี Session สำรองอื่นพร้อมใช้อีก 1 ตัว', $text);
        $this->assertStringNotContainsString('ศิริฤกษ์', $text); // PDPA mask ชื่อบน LINE
        $this->assertStringNotContainsString('BBBBBBBB-2', $text);
    }

    public function test_gemini_with_bms_fallback_alerts_when_all_backup_sessions_expired_and_on_recovery(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('ai_fallback_bms', 'Y');
        BmsSession::create(['session_id' => 'EXPIRED-1', 'user_name' => 'ทดสอบ', 'expires_at' => now()->subMinutes(10), 'is_active' => 'Y']);

        $this->artisan('ai:check-alerts')->assertSuccessful();
        $this->assertStringContainsString('BMS Session สำรองหมดอายุทั้งหมดแล้ว', $this->sentText());

        BmsSession::create(['session_id' => 'NEW-ACTIVE-1', 'user_name' => 'ทดสอบ', 'expires_at' => now()->addHours(8), 'is_active' => 'Y']);
        $this->artisan('ai:check-alerts')->assertSuccessful();
        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertStringContainsString('ระบบสำรอง BMS พร้อมใช้แล้ว', $this->sentText());
    }

    public function test_gemini_with_bms_fallback_disabled_does_not_alert_bms_expiry(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('ai_fallback_bms', 'N');
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'user_name' => 'ทดสอบ', 'expires_at' => now()->addMinutes(20), 'is_active' => 'Y']);

        $this->artisan('ai:check-alerts')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_dry_run_does_not_consume_alert_dedup_cache(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
        $this->setupAdminWithLine();
        AiSetting::set('active_provider', 'bms');
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'user_name' => 'ทดสอบ', 'expires_at' => now()->addMinutes(25), 'is_active' => 'Y']);

        $this->artisan('ai:check-alerts', ['--dry' => true])->assertSuccessful();
        Http::assertNothingSent();

        $this->artisan('ai:check-alerts')->assertSuccessful();
        Http::assertSentCount(1);
    }
}
