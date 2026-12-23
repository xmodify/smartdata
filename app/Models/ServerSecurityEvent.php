<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerSecurityEvent extends Model
{
    protected $fillable = [
        'host_id',
        'event_type',
        'severity',
        'source_ip',
        'target_account',
        'summary',
        'hit_count',
        'dedupe_key',
        'first_seen_at',
        'last_seen_at',
        'meta_json',
    ];

    protected function casts(): array
    {
        return [
            'hit_count' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'meta_json' => 'array',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(ServerHost::class, 'host_id');
    }

    public static function eventTypeLabel(string $type): string
    {
        return match ($type) {
            'ssh_brute_force' => 'พยายามสุ่มรหัส SSH',
            'ssh_failed_login' => 'SSH Login ล้มเหลว',
            'ssh_login_success' => 'SSH Login สำเร็จ',
            'fail2ban_ban' => 'Fail2Ban แบน IP',
            'sudo_failure' => 'ใช้งาน sudo ไม่สำเร็จ',
            'new_listening_port' => 'พบพอร์ตเปิดใหม่',
            'file_change' => 'ไฟล์ระบบสำคัญถูกแก้ไข',
            'user_change' => 'บัญชีผู้ใช้ระบบเปลี่ยน',
            'firewall_event' => 'Firewall Event',
            'apache_anomaly' => 'Apache/Proxy ผิดปกติ',
            default => $type,
        };
    }
}
