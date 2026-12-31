<?php

namespace App\Console\Commands;

use App\Models\AiLineUser;
use App\Models\AiSetting;
use App\Models\BmsSession;
use App\Models\TelegramNotify;
use App\Models\User;
use App\Services\Ai\LineOaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * ตรวจสถานะ AI provider ที่ใช้อยู่ แล้วแจ้งเตือนผู้ดูแลทาง LINE / Telegram (เตือนครั้งเดียวต่อเหตุการณ์)
 *  - BMS (เมื่อเลือกเป็น provider หลัก): session ใกล้หมดอายุ (< 60 นาที) / ไม่เหลือ session ที่ใช้ได้
 *  - แจ้งกลับครั้งเดียวเมื่อได้ BMS Session ใหม่หลังหมดอายุทั้งหมด
 * ช่องทางแจ้ง: LINE (username ใน ai_settings.ai_alert_usernames ที่ผูก LINE ไว้) และ Telegram
 *   (bot token + chat id ใน telegram_notify: telegram_chat_id_ai_alert, ถ้าว่างใช้ telegram_chat_id_register)
 */
class AiCheckAlertsCommand extends Command
{
    private const BMS_DOWN = 'ai_down_bms';

    protected $signature = 'ai:check-alerts {--dry : แสดงข้อความที่จะส่งโดยไม่ส่งจริง}';

    protected $description = 'แจ้งเตือนผู้ดูแลทาง LINE / Telegram เมื่อ BMS Session ใกล้หมดอายุหรือหมดอายุทั้งหมด';

    public function handle(LineOaService $line): int
    {
        $provider = strtolower((string) AiSetting::get('active_provider', 'gb10'));
        $recipients = $this->recipients();
        $telegram = $this->telegramTarget();
        $persist = !$this->option('dry') && ($recipients || $telegram);
        $messages = [];

        if ($provider === 'bms' && Schema::hasTable('bms_sessions')) {
            $messages = array_merge($messages, $this->bmsAlerts($persist));
        }

        if (!$messages) {
            $this->line('ไม่มีเหตุที่ต้องแจ้งเตือน');

            return self::SUCCESS;
        }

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

    protected function bmsAlerts(bool $persist = true): array
    {
        $out = [];
        $active = BmsSession::active()->get();

        if ($active->isNotEmpty() && $this->consumeDownState(self::BMS_DOWN, $persist)) {
            if ($persist) {
                Cache::forget('ai_alert_bms_none');
            }
            $out[] = "✅ ได้ BMS Session ใหม่แล้ว ดองกี้ตอบได้ตามปกติ\n" . $this->bmsTimeLeft($active);
        }

        if ($active->isEmpty()) {
            if ($this->claimAlert('ai_alert_bms_none', now()->addHours(6), $persist)) {
                if ($persist) {
                    $this->downState()->put(self::BMS_DOWN, 1, now()->addWeek());
                }
                $out[] = "ไม่มี BMS Session ที่ใช้งานได้เลย — ดองกี้จะตอบไม่ได้\nกรุณาเปิด SmartData ผ่านโปรแกรม HOSxP เพื่อรับ Session ใหม่";
            }

            return $out;
        }

        foreach ($active as $s) {
            if ($s->expires_at && $s->expires_at->lte(now()->addHour())
                && $this->claimAlert('ai_alert_bms_exp_' . md5($s->session_id . '|' . $s->expires_at->getTimestamp()), now()->addHours(3), $persist)) {
                $mins = max(1, (int) now()->diffInMinutes($s->expires_at, false));
                $left = $active->count() - 1;
                $owner = app(LineOaService::class)->maskPersonName((string) $s->user_name);
                $out[] = "BMS Session ของ {$owner} ({$s->maskedId()}) จะหมดอายุในอีกประมาณ {$mins} นาที"
                    . ($left > 0 ? " (ยังมี Session อื่นพร้อมใช้อีก {$left} ตัว)" : " — ไม่เหลือ Session อื่นแล้ว\nกรุณาเปิด SmartData ผ่าน HOSxP ใหม่");
            }
        }

        return $out;
    }

    /** เวลาที่เหลือของ Session ที่อยู่ได้นานที่สุด */
    protected function bmsTimeLeft(\Illuminate\Support\Collection $active): string
    {
        if ($active->contains(fn ($s) => $s->expires_at === null)) {
            return "BMS Session ไม่ระบุเวลาหมดอายุ ({$active->count()} Session)";
        }

        $expires = $active->max('expires_at');
        $minutes = max(1, (int) now()->diffInMinutes($expires, false));
        $left = ($minutes >= 60 ? intdiv($minutes, 60) . ' ชม. ' : '') . ($minutes % 60) . ' นาที';

        return "ใช้ได้อีกประมาณ {$left} (ถึง " . DateThai($expires->format('Y-m-d H:i:s')) . ") · {$active->count()} Session";
    }

    /** ที่เก็บ "เรื่องที่แจ้งว่ามีปัญหาไว้" — จะได้ไม่หายตอน Update Version */
    protected function downState(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store('quota');
    }

    protected function claimAlert(string $key, \DateTimeInterface $ttl, bool $persist): bool
    {
        return $persist ? Cache::add($key, 1, $ttl) : !Cache::has($key);
    }

    protected function consumeDownState(string $key, bool $persist): bool
    {
        return $persist ? (bool) $this->downState()->pull($key) : $this->downState()->has($key);
    }
}
