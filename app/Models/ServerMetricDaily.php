<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * สรุป Metric รายวัน (รวมจาก server_metric_hourly วันละครั้ง) — day เก็บเป็นข้อความ 'Y-m-d'
 */
class ServerMetricDaily extends Model
{
    protected $table = 'server_metric_daily';

    protected $fillable = [
        'host_id', 'day', 'samples', 'online_minutes', 'expected_minutes',
        'cpu_avg', 'cpu_max', 'cpu_max_at', 'mem_avg', 'mem_max', 'mem_max_at', 'disk_max',
        'load_avg', 'load_max', 'rx_avg', 'rx_max', 'tx_avg', 'tx_max', 'temp_max', 'alert_count',
        'io_busy_avg', 'io_busy_max', 'io_read_avg', 'io_read_max', 'io_write_avg', 'io_write_max',
    ];

    protected function casts(): array
    {
        return [
            'samples' => 'integer',
            'online_minutes' => 'integer',
            'expected_minutes' => 'integer',
            'cpu_avg' => 'float', 'cpu_max' => 'float',
            'mem_avg' => 'float', 'mem_max' => 'float',
            'disk_max' => 'float',
            'load_avg' => 'float', 'load_max' => 'float',
            'rx_avg' => 'float', 'rx_max' => 'float',
            'tx_avg' => 'float', 'tx_max' => 'float',
            'temp_max' => 'float',
            'io_busy_avg' => 'float',
            'io_busy_max' => 'float',
            'io_read_avg' => 'float',
            'io_read_max' => 'float',
            'io_write_avg' => 'float',
            'io_write_max' => 'float',
            'alert_count' => 'integer',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(ServerHost::class, 'host_id');
    }
}
