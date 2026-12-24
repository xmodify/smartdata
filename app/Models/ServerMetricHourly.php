<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * สรุป Metric รายชั่วโมง (สะสมทุกครั้งที่ Agent ส่งรอบปกติ) — ค่าเฉลี่ย = *_sum / samples
 * hour_at เก็บเป็นข้อความ 'Y-m-d H:00:00' (ไม่ cast) เพื่อให้ where/unique ตรงกันทั้ง MySQL และ sqlite
 */
class ServerMetricHourly extends Model
{
    protected $table = 'server_metric_hourly';

    protected $fillable = [
        'host_id', 'hour_at', 'samples',
        'cpu_sum', 'cpu_max', 'mem_sum', 'mem_max', 'disk_max',
        'load_sum', 'load_max', 'rx_sum', 'rx_max', 'tx_sum', 'tx_max', 'temp_max',
        'io_busy_sum', 'io_busy_max', 'io_read_sum', 'io_read_max', 'io_write_sum', 'io_write_max',
    ];

    protected function casts(): array
    {
        return [
            'samples' => 'integer',
            'cpu_sum' => 'float', 'cpu_max' => 'float',
            'mem_sum' => 'float', 'mem_max' => 'float',
            'disk_max' => 'float',
            'load_sum' => 'float', 'load_max' => 'float',
            'rx_sum' => 'float', 'rx_max' => 'float',
            'tx_sum' => 'float', 'tx_max' => 'float',
            'temp_max' => 'float',
            'io_busy_sum' => 'float',
            'io_busy_max' => 'float',
            'io_read_sum' => 'float',
            'io_read_max' => 'float',
            'io_write_sum' => 'float',
            'io_write_max' => 'float',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(ServerHost::class, 'host_id');
    }
}
