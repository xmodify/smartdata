<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerAlert extends Model
{
    protected $fillable = [
        'host_id',
        'rule_code',
        'alert_key',
        'severity',
        'status',
        'title',
        'message',
        'metric_value',
        'first_triggered_at',
        'last_triggered_at',
        'last_notified_at',
        'notify_count',
        'moph_sent_ok',
        'acknowledged_by',
        'acknowledged_at',
        'ack_note',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'first_triggered_at' => 'datetime',
            'last_triggered_at' => 'datetime',
            'last_notified_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'notify_count' => 'integer',
            'moph_sent_ok' => 'boolean',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(ServerHost::class, 'host_id');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
