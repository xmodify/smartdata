<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\BmsSession;
use App\Services\Ai\GoAiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GeminiFallbackTest extends TestCase
{
    use RefreshDatabase;

    private function geminiPayload(): array
    {
        AiSetting::set('active_provider', 'gemini');
        AiSetting::set('gemini_api_key', 'g-key');

        return ['llm' => app(GoAiClient::class)->buildLlmConfig()];
    }

    public function test_switches_gemini_payload_to_bms_without_embedding(): void
    {
        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'expires_at' => now()->addHours(5), 'is_active' => 'Y']);
        $payload = $this->geminiPayload();

        $this->assertTrue(app(GoAiClient::class)->fallbackToBms($payload));
        $this->assertSame('bms', $payload['llm']['provider']);
        $this->assertSame('AAAAAAAA-1', $payload['llm']['api_key']);
        $this->assertSame('', $payload['llm']['embed_model']); // ไม่ค้นฐานความรู้
    }

    public function test_no_switch_without_session_when_disabled_or_for_other_providers(): void
    {
        $client = app(GoAiClient::class);

        $payload = $this->geminiPayload(); // ไม่มี session
        $this->assertFalse($client->fallbackToBms($payload));
        $this->assertSame('gemini', $payload['llm']['provider']);

        BmsSession::create(['session_id' => 'AAAAAAAA-1', 'expires_at' => now()->addHours(5), 'is_active' => 'Y']);
        AiSetting::set('ai_fallback_bms', 'N');
        $this->assertFalse($client->fallbackToBms($payload));

        AiSetting::set('ai_fallback_bms', 'Y');
        $bms = ['llm' => ['provider' => 'bms']];
        $this->assertFalse($client->fallbackToBms($bms));
    }

    public function test_only_gemini_quota_failures_trigger_fallback(): void
    {
        $client = app(GoAiClient::class);
        $payload = $this->geminiPayload();

        $this->assertTrue($client->geminiQuotaFailed($payload, ['success' => false, 'quota_hit' => true]));
        $this->assertFalse($client->geminiQuotaFailed($payload, ['success' => false]));
        $this->assertFalse($client->geminiQuotaFailed($payload, ['success' => true, 'quota_hit' => true]));
        $this->assertFalse($client->geminiQuotaFailed(['llm' => ['provider' => 'bms']], ['success' => false, 'quota_hit' => true]));
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
