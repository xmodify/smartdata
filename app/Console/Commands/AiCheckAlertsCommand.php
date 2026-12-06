<?php

namespace App\Console\Commands;

use App\Models\AiLineUser;
use App\Models\AiSetting;
use App\Models\BmsSession;
use App\Models\TelegramNotify;
use App\Models\User;
use App\Services\Ai\GeminiQuota;
use App\Services\Ai\GoAiClient;
use App\Services\Ai\LineOaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * ตรวจสถานะ AI provider ที่ใช้อยู่ แล้วแจ้งเตือนผู้ดูแลทาง LINE (เตือนครั้งเดียวต่อเหตุการณ์)
 *  - BMS: session ใกล้หมดอายุ (< 60 นาที) / ไม่เหลือ session ที่ใช้ได้
 *  - Gemini: ใช้โควตารายวันถึง 80% / โควตาเต็ม
 * ช่องทางแจ้ง: LINE (username ใน ai_settings.ai_alert_usernames ที่ผูก LINE ไว้) และ Telegram
 *   (bot token + chat id ใน telegram_notify: telegram_chat_id_ai_alert, ถ้าว่างใช้ telegram_chat_id_register)
 */
class AiCheckAlertsCommand extends Command
{
    protected $signature = 'ai:check-alerts {--dry : แสดงข้อความที่จะส่งโดยไม่ส่งจริง}';

    protected $description = 'แจ้งเตือนผู้ดูแลทาง LINE เมื่อ BMS Session ใกล้หมดอายุ หรือโควตา Gemini ใกล้เต็ม';

    public function handle(GoAiClient $go, GeminiQuota $gemini, LineOaService $line): int
    {
        $provider = strtolower((string) AiSetting::get('active_provider', 'gb10'));
        $messages = [];

        if ($provider === 'bms' && Schema::hasTable('bms_sessions')) {
            $messages = array_merge($messages, $this->bmsAlerts());
        } elseif ($provider === 'gemini') {
            $messages = array_merge($messages, $this->geminiAlerts($go, $gemini));
        }

        if (!$messages) {
            $this->line('ไม่มีเหตุที่ต้องแจ้งเตือน');

            return self::SUCCESS;
        }

        $recipients = $this->recipients();
        $telegram = $this->telegramTarget();
        foreach ($messages as $m) {
            $this->info($m);
            if ($this->option('dry')) {
                continue;
            }
            if (!$recipients && !$telegram) {
                $this->warn('ไม่มีผู้รับ — ตั้ง "ผู้รับแจ้งเตือน" (LINE) ในหน้าตั้งค่า AI หรือ Telegram Chat ID ในหน้าระบบ');
                continue;
            }
            foreach ($recipients as $lineUserId) {
                $line->pushText($lineUserId, "🔔 SmartData ดองกี้\n" . $m);
            }
            if ($telegram) {
                $this->sendTelegram($telegram['token'], $telegram['chat_ids'], "🔔 <b>SmartData ดองกี้</b>\n" . e($m));
            }
        }

        return self::SUCCESS;
    }

    /** @return array{token:string,chat_ids:string[]}|null */
    protected function telegramTarget(): ?array
    {
        if (!Schema::hasTable('telegram_notify')) {
            return null;
        }
        $valid = fn ($v) => is_string($v) && trim($v) !== '' && !preg_match('/^x+$/i', trim($v));
        $token = TelegramNotify::where('name', 'telegram_bot_token')->value('value');
        $ids = TelegramNotify::where('name', 'telegram_chat_id_ai_alert')->value('value');
        if (!$valid($ids)) {
            $ids = TelegramNotify::where('name', 'telegram_chat_id_register')->value('value');
        }
        if (!$valid($token) || !$valid($ids)) {
            return null;
        }
        $chatIds = array_values(array_filter(array_map('trim', explode(',', $ids))));

        return $chatIds ? ['token' => trim($token), 'chat_ids' => $chatIds] : null;
    }

    protected function sendTelegram(string $token, array $chatIds, string $text): void
    {
        foreach ($chatIds as $chatId) {
            try {
                Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML',
                ]);
            } catch (\Throwable $e) {
                Log::warning('ai:check-alerts Telegram error: ' . $e->getMessage());
            }
        }
    }

    /** @return string[] LINE user id ของผู้รับ */
    protected function recipients(): array
    {
        $names = array_filter(array_map('trim', explode(',', (string) AiSetting::get('ai_alert_usernames', ''))));
        if (!$names || !Schema::hasTable('ai_line_users')) {
            return [];
        }
        $ids = User::whereIn('username', $names)->where('active', 'Y')->pluck('id');

        return AiLineUser::whereIn('user_id', $ids)->where('is_active', 1)->whereNotNull('line_user_id')
            ->pluck('line_user_id')->unique()->values()->all();
    }

    protected function bmsAlerts(): array
    {
        $out = [];
        $active = BmsSession::active()->get();

        if ($active->isEmpty()) {
            if (Cache::add('ai_alert_bms_none', 1, now()->addHours(6))) {
                $out[] = "ไม่มี BMS Session ที่ใช้งานได้เลย — ดองกี้จะตอบไม่ได้\nกรุณาเปิด SmartData ผ่านโปรแกรม HOSxP เพื่อรับ Session ใหม่";
            }

            return $out;
        }

        foreach ($active as $s) {
            if ($s->expires_at && $s->expires_at->lte(now()->addHour())
                && Cache::add('ai_alert_bms_exp_' . md5($s->session_id), 1, now()->addHours(3))) {
                $mins = max(1, (int) now()->diffInMinutes($s->expires_at, false));
                $left = $active->count() - 1;
                $out[] = "BMS Session ของ {$s->user_name} ({$s->maskedId()}) จะหมดอายุในอีกประมาณ {$mins} นาที"
                    . ($left > 0 ? " (ยังมี Session อื่นพร้อมใช้อีก {$left} ตัว)" : " — ไม่เหลือ Session อื่นแล้ว\nกรุณาเปิด SmartData ผ่าน HOSxP ใหม่");
            }
        }

        return $out;
    }

    protected function geminiAlerts(GoAiClient $go, GeminiQuota $gemini): array
    {
        $out = [];
        $cfg = $go->buildLlmConfig(['provider' => 'gemini']);
        $day = now('America/Los_Angeles')->format('Y-m-d');

        foreach ($gemini->status([$cfg['fast_model'], $cfg['deep_model'], $cfg['embed_model']]) as $q) {
            $m = $q['model'];
            if ($q['blocked_until'] && Cache::add('ai_alert_gem_blocked_' . md5($m . $q['blocked_until']->getTimestamp()), 1, now()->addDay())) {
                $out[] = "โควตา Gemini ({$m}) เต็ม — ดองกี้ใช้ไม่ได้จนถึงประมาณ {$q['blocked_until']->format('H:i')} น.";
            } elseif ($q['pct'] !== null && $q['pct'] >= 80 && Cache::add("ai_alert_gem_80_{$day}_" . md5($m), 1, now()->addDay())) {
                $out[] = "โควตา Gemini ({$m}) วันนี้ใช้ไปแล้ว {$q['pct']}% ({$q['used_day']}/{$q['rpd']}) — รีเซ็ตประมาณ 15:00 น.";
            }
        }

        return $out;
    }
}
