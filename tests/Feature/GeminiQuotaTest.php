<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Services\Ai\GeminiQuota;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GeminiQuotaTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $fast = 'gemini-3.1-flash-lite'): array
    {
        return ['llm' => ['provider' => 'gemini', 'fast_model' => $fast, 'deep_model' => $fast, 'embed_model' => 'gemini-embedding-001']];
    }

    public function test_limits_are_guessed_from_model_name_and_overridable(): void
    {
        $q = app(GeminiQuota::class);

        $this->assertSame(['rpm' => 15, 'rpd' => 500], $q->limitsFor('gemini-3.1-flash-lite'));
        $this->assertSame(['rpm' => 5, 'rpd' => 20], $q->limitsFor('gemini-3.8-flash'));
        $this->assertSame(['rpm' => 100, 'rpd' => 1000], $q->limitsFor('gemini-embedding-001'));
        $this->assertNull($q->limitsFor('something-else'));

        AiSetting::set('gemini_limits', json_encode(['gemini-3.8-flash' => ['rpm' => 10, 'rpd' => 250]]));
        $this->assertSame(['rpm' => 10, 'rpd' => 250], $q->limitsFor('gemini-3.8-flash'));
    }

    public function test_counts_calls_per_model_from_go_result(): void
    {
        $q = app(GeminiQuota::class);
        $q->afterChat($this->payload(), ['success' => true, 'llm_calls' => ['gemini-3.1-flash-lite' => 2, 'gemini-embedding-001' => 1]]);
        $q->afterChat($this->payload(), ['success' => true, 'llm_calls' => ['gemini-3.1-flash-lite' => 1]]);

        $this->assertSame(3, $q->usedToday('gemini-3.1-flash-lite'));
        $this->assertSame(1, $q->usedToday('gemini-embedding-001'));
        $this->assertSame(3, $q->usedThisMinute('gemini-3.1-flash-lite'));
    }

    public function test_other_providers_are_not_counted(): void
    {
        $q = app(GeminiQuota::class);
        $q->afterChat(['llm' => ['provider' => 'bms']], ['success' => true, 'llm_calls' => ['gemma4' => 5]]);

        $this->assertSame(0, $q->usedToday('gemma4'));
    }

    public function test_daily_429_blocks_model_until_pacific_midnight_and_explains(): void
    {
        $q = app(GeminiQuota::class);
        $res = $q->afterChat($this->payload(), [
            'success' => false, 'content' => 'โควตาการใช้งาน AI ของระบบเต็มชั่วคราว',
            'quota_hit' => true, 'quota_daily' => true, 'quota_retry_after_sec' => 30, 'quota_model' => 'gemini-3.1-flash-lite',
        ]);

        $until = $q->blockedUntil('gemini-3.1-flash-lite');
        $this->assertNotNull($until);
        $this->assertTrue($until->isFuture());
        $this->assertStringContainsString('โควตา AI ของวันนี้เต็มแล้ว', $res['content']);
        $this->assertStringContainsString($until->format('H:i'), $res['content']);
        // ครั้งต่อไปตอบทันทีโดยไม่ต้องเรียก Gemini
        $this->assertStringContainsString('โควตา AI ของวันนี้เต็มแล้ว', (string) $q->blockedMessage($this->payload()));
        $this->assertNull($q->blockedMessage($this->payload('gemini-other-flash')));
    }

    public function test_per_minute_429_tells_seconds_to_wait(): void
    {
        $q = app(GeminiQuota::class);
        $res = $q->afterChat($this->payload(), [
            'success' => false, 'content' => 'โควตา', 'quota_hit' => true, 'quota_daily' => false,
            'quota_retry_after_sec' => 40, 'quota_model' => 'gemini-3.1-flash-lite',
        ]);

        $this->assertMatchesRegularExpression('/รอประมาณ \d+ วินาที/', $res['content']);
    }

    public function test_daily_reset_is_midnight_pacific(): void
    {
        $q = app(GeminiQuota::class);
        // ธ.ค. = PST (UTC-8) → 00:00 PT = 15:00 เวลาไทย
        $reset = $q->nextDailyReset(Carbon::parse('2026-12-06 20:00:00', 'Asia/Bangkok'));
        $this->assertSame('2026-12-07 15:00', $reset->format('Y-m-d H:i'));
        // ก.ค. = PDT (UTC-7) → 14:00 เวลาไทย
        $reset = $q->nextDailyReset(Carbon::parse('2026-07-06 20:00:00', 'Asia/Bangkok'));
        $this->assertSame('2026-07-07 14:00', $reset->format('Y-m-d H:i'));
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
