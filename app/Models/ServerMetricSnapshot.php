<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerMetricSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'host_id',
        'collected_at',
        'cpu_percent',
        'load_1m',
        'load_5m',
        'load_15m',
        'mem_percent',
        'mem_used_mb',
        'mem_total_mb',
        'swap_percent',
        'disk_percent',
        'disk_used_gb',
        'disk_total_gb',
        'net_rx_kbps',
        'net_tx_kbps',
        'temp_c',
        'disks_json',
        'raw_extra',
    ];

    protected function casts(): array
    {
        return [
            'collected_at' => 'datetime',
            'cpu_percent' => 'float',
            'load_1m' => 'float',
            'load_5m' => 'float',
            'load_15m' => 'float',
            'mem_percent' => 'float',
            'mem_used_mb' => 'integer',
            'mem_total_mb' => 'integer',
            'swap_percent' => 'float',
            'disk_percent' => 'float',
            'disk_used_gb' => 'float',
            'disk_total_gb' => 'float',
            'net_rx_kbps' => 'float',
            'net_tx_kbps' => 'float',
            'temp_c' => 'float',
            'disks_json' => 'array',
            'raw_extra' => 'array',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(ServerHost::class, 'host_id');
    }
}
