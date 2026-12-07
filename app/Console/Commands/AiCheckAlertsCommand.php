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
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\Ai\SchemaCatalogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * ตรวจสถานะ AI provider ที่ใช้อยู่ แล้วแจ้งเตือนผู้ดูแลทาง LINE (เตือนครั้งเดียวต่อเหตุการณ์)
 *  - BMS (หลัก หรือโหมดสำรองของ Gemini): session ใกล้หมดอายุ (< 60 นาที) / ไม่เหลือ session ที่ใช้ได้
 *  - Gemini: ใช้โควตารายวันถึง 80% / โควตารายวันเต็ม (ติดขัดสั้น ๆ ต่อนาทีไม่แจ้ง)
 *  - แจ้งกลับครั้งเดียวเมื่อเรื่องที่เคยแจ้งว่ามีปัญหากลับมาใช้ได้
 * ช่องทางแจ้ง: LINE (username ใน ai_settings.ai_alert_usernames ที่ผูก LINE ไว้) และ Telegram
 *   (bot token + chat id ใน telegram_notify: telegram_chat_id_ai_alert, ถ้าว่างใช้ telegram_chat_id_register)
 */
class AiCheckAlertsCommand extends Command
{
    private const BMS_DOWN = 'ai_down_bms';

    protected $signature = 'ai:check-alerts {--dry : แสดงข้อความที่จะส่งโดยไม่ส่งจริง}';

    protected $description = 'แจ้งเตือนผู้ดูแลทาง LINE เมื่อ BMS Session ใกล้หมดอายุ หรือโควตา Gemini ใกล้เต็ม';

    public function handle(GoAiClient $go, GeminiQuota $gemini, LineOaService $line): int
    {
        $provider = strtolower((string) AiSetting::get('active_provider', 'gb10'));
        $recipients = $this->recipients();
        $telegram = $this->telegramTarget();
        $persist = !$this->option('dry') && ($recipients || $telegram);
        $messages = [];

        if ($provider === 'bms' && Schema::hasTable('bms_sessions')) {
            $messages = array_merge($messages, $this->bmsAlerts(false, $persist));
        } elseif ($provider === 'gemini') {
            $messages = array_merge($messages, $this->geminiAlerts($go, $gemini, $persist));
            if (AiSetting::get('ai_fallback_bms', 'Y') !== 'N' && Schema::hasTable('bms_sessions')) {
                $messages = array_merge($messages, $this->bmsAlerts(true, $persist));
            }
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

    protected function bmsAlerts(bool $backupMode = false, bool $persist = true): array
    {
        $out = [];
        $active = BmsSession::active()->get();

        if ($active->isNotEmpty() && $this->consumeDownState(self::BMS_DOWN, $persist)) {
            if ($persist) {
                Cache::forget('ai_alert_bms_none');
            }
            $head = $backupMode
                ? '✅ ระบบสำรอง BMS พร้อมใช้แล้ว'
                : '✅ ได้ BMS Session ใหม่แล้ว ดองกี้ตอบได้ตามปกติ';
            $out[] = $head . "\n" . $this->bmsTimeLeft($active);
        }

        if ($active->isEmpty()) {
            // โหมดสำรอง (Gemini + BMS fallback): ถ้ายังไม่เคยมี BMS Session ในระบบเลย ไม่ต้องเตือนซ้ำทุก 6 ชม.
            // (จะแจ้งวิธีเปิดระบบสำรองเมื่อโควตา Gemini ถึง 80%/เต็ม อยู่แล้ว)
            if ($backupMode && !BmsSession::exists()) {
                return $out;
            }
            if ($this->claimAlert('ai_alert_bms_none', now()->addHours(6), $persist)) {
                if ($persist) {
                    $this->downState()->put(self::BMS_DOWN, 1, now()->addWeek());
                }
                $out[] = $backupMode
                    ? "BMS Session สำรองหมดอายุทั้งหมดแล้ว — หากโควตา Gemini เต็ม ดองกี้จะสลับไปใช้ระบบสำรองไม่ได้\nกรุณาเปิด SmartData ผ่านโปรแกรม HOSxP เพื่อรับ Session ใหม่"
                    : "ไม่มี BMS Session ที่ใช้งานได้เลย — ดองกี้จะตอบไม่ได้\nกรุณาเปิด SmartData ผ่านโปรแกรม HOSxP เพื่อรับ Session ใหม่";
            }

            return $out;
        }

        foreach ($active as $s) {
            if ($s->expires_at && $s->expires_at->lte(now()->addHour())
                && $this->claimAlert('ai_alert_bms_exp_' . md5($s->session_id . '|' . $s->expires_at->getTimestamp()), now()->addHours(3), $persist)) {
                $mins = max(1, (int) now()->diffInMinutes($s->expires_at, false));
                $left = $active->count() - 1;
                $owner = app(LineOaService::class)->maskPersonName((string) $s->user_name);
                if ($backupMode) {
                    $out[] = "BMS Session สำรองของ {$owner} ({$s->maskedId()}) จะหมดอายุในอีกประมาณ {$mins} นาที"
                        . ($left > 0 ? " (ยังมี Session สำรองอื่นพร้อมใช้อีก {$left} ตัว)" : " — ไม่เหลือ Session สำรองแล้ว\nกรุณาเปิด SmartData ผ่าน HOSxP ใหม่ เพื่อสำรองไว้เมื่อโควตา Gemini เต็ม");
                } else {
                    $out[] = "BMS Session ของ {$owner} ({$s->maskedId()}) จะหมดอายุในอีกประมาณ {$mins} นาที"
                        . ($left > 0 ? " (ยังมี Session อื่นพร้อมใช้อีก {$left} ตัว)" : " — ไม่เหลือ Session อื่นแล้ว\nกรุณาเปิด SmartData ผ่าน HOSxP ใหม่");
                }
            }
        }

        return $out;
    }

    /** สถานะระบบสำรอง BMS: ใช้ได้อีกนานเท่าไร หรือต้องทำอะไรเพื่อให้มี Session */
    protected function bmsBackupStatus(\Carbon\Carbon $neededUntil, bool $persist = true): string
    {
        $howTo = 'เข้าโปรแกรม HOSxP แล้วเปิด SmartData จากใน HOSxP เพื่อรับ BMS Session';

        if (AiSetting::get('ai_fallback_bms', 'Y') === 'N' || !Schema::hasTable('bms_sessions')) {
            return '❌ ระบบสำรอง BMS ปิดอยู่ (เปิดได้ที่ตั้งค่า AI Engine) ดองกี้จะตอบไม่ได้เมื่อโควตาเต็ม';
        }

        $active = BmsSession::active()->get();
        if ($active->isEmpty()) {
            if ($persist) {
                $this->downState()->put(self::BMS_DOWN, 1, now()->addWeek());
            }

            return "❌ ไม่มี BMS Session สำรอง ดองกี้จะตอบไม่ได้เมื่อโควตาเต็ม\nวิธีเปิดระบบสำรอง: {$howTo}";
        }

        $head = "✅ ระบบสำรอง BMS พร้อมใช้ ดองกี้สลับไปใช้เองเมื่อโควตาเต็ม (ไม่ค้นฐานความรู้)\n";
        $text = $head . $this->bmsTimeLeft($active);
        $endsEarly = !$active->contains(fn ($s) => $s->expires_at === null) && $active->max('expires_at')->lt($neededUntil);

        return $endsEarly ? $text . "\n⚠ หมดอายุก่อนโควตาคืน — {$howTo} อีกครั้ง" : $text;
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

    /** ที่เก็บ "เรื่องที่แจ้งว่ามีปัญหาไว้" — ใช้ที่เดียวกับตัวนับโควตา จะได้ไม่หายตอน Update Version */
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

    /** ความรู้ดองกี้ที่ยังสร้างไม่ครบ (เช่น ค้างเพราะโควตาเต็ม) */
    protected function incompleteKnowledgeNote(string $embedModel): string
    {
        if (!Schema::hasTable('ai_knowledge_vectors')) {
            return '';
        }
        $catalog = app(SchemaCatalogService::class);
        $incomplete = 0;
        foreach (app(ModuleAgentRegistry::class)->allModuleAgents() as $code => $agent) {
            if (empty($agent->allowedTables())) {
                continue;
            }
            $coverage = $catalog->vectorCoverage($agent, $code, $embedModel);
            $incomplete += $coverage['ready'] < $coverage['expected'] ? 1 : 0;
        }

        return $incomplete ? "\nยังมี {$incomplete} โมดูลสร้างความรู้ไม่ครบ — กด \"อัปเดตทั้งหมด\" ที่หน้าฐานความรู้ AI" : '';
    }

    protected function geminiAlerts(GoAiClient $go, GeminiQuota $gemini, bool $persist = true): array
    {
        $out = [];
        $cfg = $go->buildLlmConfig(['provider' => 'gemini']);
        $day = now('America/Los_Angeles')->format('Y-m-d');

        foreach ($gemini->status([$cfg['fast_model'], $cfg['deep_model'], $cfg['embed_model']]) as $q) {
            $m = $q['model'];
            // โมเดล Embedding เต็มไม่ทำให้ดองกี้หยุดตอบ (และ BMS ก็ไม่มี embedding มาแทน)
            $embedOnly = $m === $cfg['embed_model'];
            $until = $q['blocked_until'];
            $downKey = 'ai_down_gem_' . md5($m);

            if (!$until && $this->consumeDownState($downKey, $persist)) {
                $out[] = $embedOnly
                    ? "✅ โควตา Gemini ({$m}) กลับมาแล้ว ค้นเอกสารคลังความรู้ได้ตามปกติ" . $this->incompleteKnowledgeNote($m)
                    : "✅ โควตา Gemini ({$m}) กลับมาใช้ได้แล้ว ดองกี้ตอบได้ตามปกติ";
            }

            if ($until && $gemini->blockedIsDaily($m) && $this->claimAlert('ai_alert_gem_blocked_' . md5($m . $until->getTimestamp()), now()->addDay(), $persist)) {
                if ($persist) {
                    $this->downState()->put($downKey, 1, now()->addWeek());
                }
                $out[] = $embedOnly
                    ? "โควตา Gemini ({$m}) เต็มจนถึงประมาณ {$until->format('H:i')} น.\nดองกี้ยังตอบคำถามข้อมูลได้ แต่ค้นเอกสารคลังความรู้ไม่ได้ และอาจแม่นน้อยลง"
                    : "โควตา Gemini ({$m}) เต็มจนถึงประมาณ {$until->format('H:i')} น.\n" . $this->bmsBackupStatus($until, $persist);
            } elseif ($q['pct'] !== null && $q['pct'] >= 80 && $this->claimAlert("ai_alert_gem_80_{$day}_" . md5($m), now()->addDay(), $persist)) {
                $out[] = "โควตา Gemini ({$m}) วันนี้ใช้ไปแล้ว {$q['pct']}% ({$q['used_day']}/{$q['rpd']}) — รีเซ็ตประมาณ 15:00 น."
                    . ($embedOnly ? '' : "\n" . $this->bmsBackupStatus($gemini->nextDailyReset(), $persist));
            }
        }

        return $out;
    }
}
