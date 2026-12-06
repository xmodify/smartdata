<?php

namespace App\Services\Ai;

use App\Models\AiSetting;
use App\Models\BmsSession;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * จัดคิวคำถามดองกี้: 1 ผู้ใช้ถามได้ทีละ 1 คำถาม + จำกัดจำนวนคำถามพร้อมกันทั้งระบบ
 * เมื่อใช้ provider BMS ความจุ = จำนวน session ที่พร้อมใช้ × จำนวนงานพร้อมกันต่อ session ที่ BMS อนุญาต (2)
 */
class CopilotConcurrency
{
    public const BMS_PER_SESSION = 2;
    public const BMS_MAX_SLOTS = 20;

    public function isBms(): bool
    {
        return strtolower((string) AiSetting::get('active_provider', 'gb10')) === 'bms';
    }

    public function capacity(): int
    {
        if ($this->isBms()) {
            $n = Schema::hasTable('bms_sessions') ? BmsSession::active()->count() : 0;

            return max(1, min(self::BMS_MAX_SLOTS, $n * self::BMS_PER_SESSION));
        }

        $max = (int) AiSetting::get('copilot_max_concurrent', 5);

        return $max >= 1 ? $max : 5;
    }

    /** เวลารอคิวสูงสุด (วินาที) ใช้เท่ากันทุก provider — เครื่อง Local (GX10) ตอบแต่ละคำถามนาน การรอสั้นเกินไปจะปฏิเสธคนที่รออีกนิดก็ได้คิว */
    public const MAX_WAIT_SECONDS = 25.0;

    public function maxWaitSeconds(): float
    {
        return self::MAX_WAIT_SECONDS;
    }

    /** @return Lock|null ล็อกของผู้ใช้ (null = ผู้ใช้นี้มีคำถามค้างอยู่) */
    public function acquireUser(int $userId): ?Lock
    {
        $lock = Cache::lock("copilot_user_active_{$userId}", 45);

        return $lock->get() ? $lock : null;
    }

    /**
     * รอช่องว่างของระบบ
     *
     * @param callable|null $onWait เรียกครั้งแรกที่ต้องรอ (ไว้แจ้งสถานะ "กำลังรอคิว")
     */
    public function acquireSlot(?callable $onWait = null): ?Lock
    {
        $capacity = $this->capacity();
        $start = microtime(true);
        $notified = false;
        $maxWait = $this->maxWaitSeconds();

        do {
            for ($i = 1; $i <= $capacity; $i++) {
                $candidate = Cache::lock("copilot_concurrency_slot_{$i}", 45);
                if ($candidate->get()) {
                    return $candidate;
                }
            }
            if (!$notified && $onWait) {
                $onWait();
                $notified = true;
            }
            usleep(200000);
        } while ((microtime(true) - $start) < $maxWait);

        return null;
    }

    public function busyMessage(): string
    {
        return 'ขณะนี้มีผู้ใช้งาน SmartData Copilot พร้อมกันจำนวนมาก ระบบรอคิวให้สักพักแล้วแต่ยังไม่ว่าง กรุณาลองส่งใหม่อีกครั้งใน 10-20 วินาทีครับ 🙏 ⏳';
    }
}
