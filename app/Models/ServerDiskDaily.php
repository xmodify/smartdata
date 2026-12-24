<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Disk แยก mount วันละ 1 แถว (อัปเดตชั่วโมงละครั้ง) — day เก็บเป็นข้อความ 'Y-m-d'
 */
class ServerDiskDaily extends Model
{
    protected $table = 'server_disk_daily';

    protected $fillable = [
        'host_id', 'day', 'mount', 'total_gb', 'used_gb_last', 'used_gb_max', 'used_percent_last',
    ];

    protected function casts(): array
    {
        return [
            'total_gb' => 'float',
            'used_gb_last' => 'float',
            'used_gb_max' => 'float',
            'used_percent_last' => 'float',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(ServerHost::class, 'host_id');
    }
}
