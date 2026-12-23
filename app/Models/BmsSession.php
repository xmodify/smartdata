<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Session Pool ของ BMS (HOSxP) — เก็บ bms-session-id เพื่อให้ AI provider "bms" เรียก BMS Cloud AI ได้
 */
class BmsSession extends Model
{
    protected $table = 'bms_sessions';

    protected $fillable = [
        'session_id', 'user_id', 'hospital_code', 'doctor_code', 'user_name', 'department',
        'bms_url', 'bms_session_code', 'expires_at', 'is_active', 'last_used_at', 'use_count',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    /** ไม่ส่งรหัส session ออกใน JSON / array */
    protected $hidden = ['bms_session_code', 'session_id'];

    public function scopeActive($query)
    {
        return $query->where('is_active', 'Y')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public static function storeOrUpdateSession(array $data, ?int $userId = null): self
    {
        $sessionId = trim((string) ($data['session_id'] ?? ''));
        $existing = self::where('session_id', $sessionId)->first();

        return self::updateOrCreate(
            ['session_id' => $sessionId],
            [
                'user_id' => $userId ?? $existing?->user_id,
                'hospital_code' => $data['hospital_code'] ?? null,
                'doctor_code' => $data['doctor_code'] ?? null,
                'user_name' => $data['name'] ?? null,
                'department' => $data['department'] ?? null,
                'bms_url' => $data['bms_url'] ?? null,
                'bms_session_code' => $data['bms_session_code'] ?? null,
                'expires_at' => now()->addSeconds((int) ($data['expired_second'] ?? 36000)),
                'is_active' => 'Y',
            ]
        );
    }

    /**
     * เลือก session แบบกระจายภาระ: ตัวที่ถูกใช้น้อยครั้งที่สุดก่อน (เท่ากัน → ตัวที่ไม่ได้ใช้นานกว่า → ตัวที่ใกล้หมดอายุกว่า)
     * เพื่อกระจายเครดิต/โควตาระหว่างผู้ใช้
     *
     * @param bool $touch true = นับเป็นการใช้งานจริง (อัปเดต last_used_at / use_count)
     */
    public static function pickSession(bool $touch = true): ?self
    {
        $candidates = self::active()
            ->orderBy('use_count')
            ->orderByRaw('last_used_at IS NOT NULL')
            ->orderBy('last_used_at')
            ->orderBy('expires_at')
            ->get();

        // ข้าม session ที่เพิ่งโดนโควตา/ rate limit (พักไว้ชั่วคราว) — ถ้าพักหมดทุกตัวก็ใช้ตัวแรกต่อ
        $s = $candidates->first(fn ($c) => !self::isCoolingDown($c->session_id)) ?? $candidates->first();

        if ($s && $touch) {
            $s->forceFill(['last_used_at' => now(), 'use_count' => $s->use_count + 1])->save();
        }

        return $s;
    }

    /** พัก session นี้ชั่วคราวหลังโดนโควตา/ rate limit จาก BMS */
    public static function markCooldown(string $sessionId, int $minutes = 5): void
    {
        \Illuminate\Support\Facades\Cache::put('bms_cooldown_' . md5($sessionId), 1, now()->addMinutes($minutes));
    }

    public static function isCoolingDown(string $sessionId): bool
    {
        return \Illuminate\Support\Facades\Cache::has('bms_cooldown_' . md5($sessionId));
    }

    /** ดู session ที่พร้อมใช้งานโดยไม่นับเป็นการใช้ (สำหรับหน้าตั้งค่า) */
    public static function getValidSession(): ?self
    {
        return self::pickSession(false);
    }

    /** รหัส รพ. ที่ยอมรับ session (ว่าง = รับทุก รพ.) */
    public static function allowedHospitalCode(): string
    {
        return trim((string) \App\Models\AiSetting::get('bms_hospital_code', ''));
    }

    public static function markExpired(string $sessionId): void
    {
        self::where('session_id', trim($sessionId))->update(['is_active' => 'N']);
    }

    public function maskedId(): string
    {
        return substr($this->session_id, 0, 8) . '…' . substr($this->session_id, -4);
    }
}
