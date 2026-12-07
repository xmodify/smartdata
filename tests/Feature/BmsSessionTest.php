<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\BmsSession;
use App\Models\User;
use App\Services\Ai\GoAiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BmsSessionTest extends TestCase
{
    use RefreshDatabase;

    private const SID = 'A85FE26A-303A-4AE8-B766-C804AA407B9B';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
    }

    public function test_launch_stores_session_in_pool(): void
    {
        Http::fake(['hosxp.net/*' => Http::response([
            'MessageCode' => 200,
            'result' => [
                'expired_second' => 36000,
                'user_info' => ['bms_url' => 'https://x.example', 'bms_session_code' => 'code1', 'hospital_code' => '10989', 'name' => 'ทดสอบ'],
            ],
        ])]);

        $this->get('/bms/launch?bms-session-id=' . self::SID)->assertRedirect(route('login'));

        $s = BmsSession::where('session_id', self::SID)->first();
        $this->assertNotNull($s);
        $this->assertSame('10989', $s->hospital_code);
        $this->assertTrue($s->expires_at->isFuture());
    }

    public function test_invalid_session_is_not_stored(): void
    {
        Http::fake(['hosxp.net/*' => Http::response(['MessageCode' => 401, 'Message' => 'expired'])]);

        $this->get('/bms/launch?bms-session-id=' . self::SID)->assertRedirect(route('login'));
        $this->assertSame(0, BmsSession::count());
    }

    public function test_bms_provider_uses_session_pool_as_api_key(): void
    {
        BmsSession::create(['session_id' => self::SID, 'expires_at' => now()->addHour(), 'is_active' => 'Y']);
        AiSetting::set('active_provider', 'bms');

        $cfg = app(GoAiClient::class)->buildLlmConfig();

        $this->assertSame('bms', $cfg['provider']);
        $this->assertSame('', $cfg['embed_model']);
        $this->assertSame(self::SID, $cfg['api_key']);
        $this->assertStringContainsString('bmscloud.in.th', $cfg['base_url']);
    }

    public function test_sessions_rotate_round_robin_and_count_usage(): void
    {
        foreach (['AAAAAAAA-1', 'BBBBBBBB-2', 'CCCCCCCC-3'] as $i => $sid) {
            BmsSession::create(['session_id' => $sid, 'expires_at' => now()->addHours(5 + $i), 'is_active' => 'Y']);
        }
        BmsSession::create(['session_id' => 'EXPIRED-99', 'expires_at' => now()->subHour(), 'is_active' => 'Y']);

        $picked = collect(range(1, 6))->map(fn () => BmsSession::pickSession()->session_id);

        $this->assertSame(2, $picked->filter(fn ($s) => $s === 'AAAAAAAA-1')->count());
        $this->assertSame(2, $picked->filter(fn ($s) => $s === 'BBBBBBBB-2')->count());
        $this->assertSame(2, $picked->filter(fn ($s) => $s === 'CCCCCCCC-3')->count());
        $this->assertNotContains('EXPIRED-99', $picked->all());
        $this->assertSame(2, BmsSession::where('session_id', 'AAAAAAAA-1')->value('use_count'));
        // การดูเฉยๆ (peek) ไม่นับเป็นการใช้
        BmsSession::pickSession(false);
        $this->assertSame(6, (int) BmsSession::sum('use_count'));
    }

    public function test_queue_capacity_scales_with_bms_sessions(): void
    {
        $c = app(\App\Services\Ai\CopilotConcurrency::class);

        AiSetting::set('active_provider', 'gb10');
        AiSetting::set('copilot_max_concurrent', '5');
        $this->assertSame(5, $c->capacity());
        $this->assertSame(25.0, $c->maxWaitSeconds());

        AiSetting::set('active_provider', 'bms');
        foreach (['AAAAAAAA-1', 'BBBBBBBB-2', 'CCCCCCCC-3'] as $sid) {
            BmsSession::create(['session_id' => $sid, 'expires_at' => now()->addHours(5), 'is_active' => 'Y']);
        }
        $this->assertSame(6, $c->capacity());
        $this->assertSame(25.0, $c->maxWaitSeconds());
    }

    public function test_quota_failure_fails_over_to_next_session(): void
    {
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'expires_at' => now()->addHours(5), 'is_active' => 'Y', 'use_count' => 0]);
        BmsSession::create(['session_id' => 'BBBBBBBB-2', 'expires_at' => now()->addHours(6), 'is_active' => 'Y', 'use_count' => 5]);

        $go = app(GoAiClient::class);
        $payload = ['llm' => ['provider' => 'bms', 'api_key' => 'AAAAAAAA-1']];
        $quota = ['success' => false, 'content' => "ขออภัยครับ โควตาการใช้งาน AI ของระบบเต็มชั่วคราว"];

        $this->assertTrue($go->failoverBmsPayload($payload, $quota));
        $this->assertSame('BBBBBBBB-2', $payload['llm']['api_key']);
        $this->assertTrue(BmsSession::isCoolingDown('AAAAAAAA-1'));

        // คำตอบปกติ/ล้มเหลวด้วยเหตุอื่น ไม่สลับ
        $p2 = ['llm' => ['provider' => 'bms', 'api_key' => 'BBBBBBBB-2']];
        $this->assertFalse($go->failoverBmsPayload($p2, ['success' => true, 'content' => 'ok']));
        $this->assertFalse($go->failoverBmsPayload($p2, ['success' => false, 'content' => 'SQL ผิดพลาด']));
        // provider อื่นไม่สลับ
        $p3 = ['llm' => ['provider' => 'gb10', 'api_key' => 'x']];
        $this->assertFalse($go->failoverBmsPayload($p3, $quota));
    }

    public function test_cooling_down_session_is_skipped_by_rotation(): void
    {
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'expires_at' => now()->addHours(5), 'is_active' => 'Y']);
        BmsSession::create(['session_id' => 'BBBBBBBB-2', 'expires_at' => now()->addHours(6), 'is_active' => 'Y', 'use_count' => 9]);
        BmsSession::markCooldown('AAAAAAAA-1');

        $this->assertSame('BBBBBBBB-2', BmsSession::pickSession(false)->session_id);
    }

    public function test_launch_rejects_other_hospital_when_restricted(): void
    {
        AiSetting::set('bms_hospital_code', '10989');
        Http::fake(['hosxp.net/*' => Http::response([
            'MessageCode' => 200,
            'result' => ['user_info' => ['bms_session_code' => 'c', 'hospital_code' => '99999']],
        ])]);

        $this->get('/bms/launch?bms-session-id=' . self::SID)->assertRedirect(route('login'));
        $this->assertSame(0, BmsSession::count());
    }

    public function test_admin_page_is_admin_only_and_hides_session_code(): void
    {
        BmsSession::create(['session_id' => self::SID, 'bms_session_code' => 'SECRET-CODE', 'expires_at' => now()->addHour(), 'is_active' => 'Y']);

        $this->actingAs(User::factory()->create(['role' => 'user', 'username' => 'u1']))->get(route('admin.ai.bms_sessions'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'username' => \App\Services\PermissionService::SUPER_ADMIN_USERNAME]))
            ->get(route('admin.ai.bms_sessions'))
            ->assertOk()
            ->assertDontSee('SECRET-CODE')
            ->assertDontSee(self::SID);
    }
}
