<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerService extends Model
{
    protected $fillable = [
        'host_id',
        'service_name',
        'display_name',
        'service_type',
        'status',
        'is_expected',
        'detail',
        'days_remaining',
        'memory_mb',
        'pid',
        'last_changed_at',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_expected' => 'boolean',
            'days_remaining' => 'integer',
            'memory_mb' => 'float',
            'pid' => 'integer',
            'last_changed_at' => 'datetime',
            'checked_at' => 'datetime',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(ServerHost::class, 'host_id');
    }
}
