<?php

namespace App\Services\Ai;

use App\Models\AiSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * ติดตามโควตา Gemini (แบบฟรี) ในระบบเอง — Gemini ไม่มี endpoint บอกยอดคงเหลือ
 *  - นับคำขอที่ Go ส่งไป Gemini ต่อโมเดล (ต่อวันตามเวลาแปซิฟิก = เวลาที่ Google รีเซ็ต RPD)
 *  - เมื่อโดน 429: อ่านเวลารอจาก Google แล้วพักโมเดลนั้น พร้อมตอบผู้ใช้ด้วยเวลาที่ถูกต้อง
 * ตัวนับใช้แสดง/เตือนเท่านั้น (ถ้ามีระบบอื่นใช้ key เดียวกัน ตัวเลขอาจต่ำกว่าจริง) — การพักจริงอิงจาก 429 ของ Google
 */
class GeminiQuota
{
    /** เพดานแบบฟรีที่ทราบจากหน้า Rate limits ของโปรเจกต์ (ปรับทับได้ที่ ai_settings.gemini_limits เป็น JSON) */
    protected array $defaults = [
        '/embed/' => ['rpm' => 100, 'rpd' => 1000],
        '/flash-lite/' => ['rpm' => 15, 'rpd' => 500],
        '/flash|pro/' => ['rpm' => 5, 'rpd' => 20],
    ];

    protected function store(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store('quota');
    }

    /** นับคำขอที่ Laravel ส่งเอง (สร้างความรู้ / ฝังเอกสาร) — การนับต้องไม่ทำให้งานหลักล้ม */
    public function recordCalls(string $model, int $n = 1): void
    {
        rescue(fn () => $this->bump($model, $n));
    }

    public function isGemini(array $payload): bool
    {
        return ($payload['llm']['provider'] ?? '') === 'gemini';
    }

    /** เพดานของโมเดล: ค่าที่ admin กำหนดก่อน แล้วจึงเดาจากชื่อรุ่น (null = ไม่ทราบ) */
    public function limitsFor(string $model): ?array
    {
        $custom = json_decode((string) AiSetting::get('gemini_limits', ''), true);
        if (is_array($custom) && isset($custom[$model]) && is_array($custom[$model])) {
            return ['rpm' => (int) ($custom[$model]['rpm'] ?? 0), 'rpd' => (int) ($custom[$model]['rpd'] ?? 0)];
        }
        foreach ($this->defaults as $pattern => $lim) {
            if (preg_match($pattern . 'i', $model)) {
                return $lim;
            }
        }

        return null;
    }

    /** วันที่ตามเวลาแปซิฟิก — ใช้เป็นกุญแจนับ RPD */
    protected function ptDay(?Carbon $now = null): string
    {
        return ($now ?? Carbon::now())->copy()->setTimezone('America/Los_Angeles')->format('Y-m-d');
    }

    /** เวลาที่โควตารายวันรีเซ็ตครั้งถัดไป (เที่ยงคืนแปซิฟิก) แปลงเป็นเวลาไทย */
    public function nextDailyReset(?Carbon $now = null): Carbon
    {
        return ($now ?? Carbon::now())->copy()->setTimezone('America/Los_Angeles')->addDay()->startOfDay()->setTimezone('Asia/Bangkok');
    }

    public function usedToday(string $model): int
    {
        return (int) $this->store()->get("gq_day_{$model}_" . $this->ptDay(), 0);
    }

    public function usedThisMinute(string $model): int
    {
        return (int) $this->store()->get("gq_min_{$model}_" . now()->format('YmdHi'), 0);
    }

    public function blockedUntil(string $model): ?Carbon
    {
        $b = $this->store()->get('gq_block_' . md5($model));

        return (is_array($b) && $b['until'] > time()) ? Carbon::createFromTimestamp($b['until'], 'Asia/Bangkok') : null;
    }

    public function blockedIsDaily(string $model): bool
    {
        $b = $this->store()->get('gq_block_' . md5($model));

        return is_array($b) && !empty($b['daily']);
    }

    /** บันทึกจำนวนคำขอจริงจาก Go + พักโมเดลเมื่อโดน 429 แล้วแก้ข้อความตอบให้บอกเวลารอที่แท้จริง */
    public function afterChat(array $payload, ?array $go): ?array
    {
        if (!$this->isGemini($payload) || !is_array($go)) {
            return $go;
        }

        foreach ((array) ($go['llm_calls'] ?? []) as $model => $n) {
            $n = (int) $n;
            if ($n > 0) {
                $this->bump((string) $model, $n);
            }
        }

        if (!empty($go['quota_hit'])) {
            $model = (string) ($go['quota_model'] ?? ($payload['llm']['fast_model'] ?? ''));
            $daily = !empty($go['quota_daily']);
            $wait = (int) ($go['quota_retry_after_sec'] ?? 0);
            $until = $daily ? $this->nextDailyReset() : now('Asia/Bangkok')->addSeconds(max($wait, 15));
            $this->store()->put('gq_block_' . md5($model), ['until' => $until->getTimestamp(), 'daily' => $daily], $until->copy()->addMinute());

            if (($go['success'] ?? true) === false) {
                $go['content'] = $this->message($model, $daily, $until);
            }
        }

        return $go;
    }

    /** ถ้าโมเดล Fast ถูกพักอยู่ → ข้อความตอบทันทีโดยไม่ยิงคำขอที่จะโดนปฏิเสธอยู่แล้ว (null = ไปต่อได้) */
    public function blockedMessage(array $payload): ?string
    {
        if (!$this->isGemini($payload)) {
            return null;
        }
        $model = (string) ($payload['llm']['fast_model'] ?? '');
        $until = $this->blockedUntil($model);
        if (!$until) {
            return null;
        }

        return $this->message($model, $this->blockedIsDaily($model), $until);
    }

    protected function message(string $model, bool $daily, Carbon $until): string
    {
        if ($daily) {
            return "ขออภัยครับ โควตา AI ของวันนี้เต็มแล้ว 🙏\n\nจะกลับมาใช้ได้ประมาณ {$until->format('H:i')} น. (เวลาไทย) หากต้องการใช้ด่วน โปรดแจ้งผู้ดูแลระบบ";
        }
        $sec = max(1, (int) ceil(now()->diffInSeconds($until, false)));

        return "ขออภัยครับ ขณะนี้มีการใช้งาน AI หนาแน่น กรุณารอประมาณ {$sec} วินาทีแล้วลองถามใหม่อีกครั้งครับ 🙏";
    }

    protected function bump(string $model, int $n): void
    {
        $dayKey = "gq_day_{$model}_" . $this->ptDay();
        $minKey = "gq_min_{$model}_" . now()->format('YmdHi');
        foreach ([[$dayKey, 172800], [$minKey, 180]] as [$k, $ttl]) {
            if (!$this->store()->has($k)) {
                $this->store()->put($k, 0, $ttl);
            }
            $this->store()->increment($k, $n);
        }
    }

    /** สรุปสำหรับหน้าตั้งค่า */
    public function status(array $models): array
    {
        $rows = [];
        foreach (array_unique(array_filter($models)) as $m) {
            $lim = $this->limitsFor($m);
            $used = $this->usedToday($m);
            $rows[] = [
                'model' => $m,
                'used_day' => $used,
                'rpd' => $lim['rpd'] ?? null,
                'pct' => ($lim && $lim['rpd'] > 0) ? round($used * 100 / $lim['rpd'], 1) : null,
                'rpm' => $lim['rpm'] ?? null,
                'used_min' => $this->usedThisMinute($m),
                'blocked_until' => $this->blockedUntil($m),
            ];
        }

        return $rows;
    }
}
