<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareNotification extends Model
{
    protected $table = 'welfare_notifications';

    protected $fillable = [
        'recipient_user_id',
        'recipient_cid',
        'recipient_name',
        'recipient_role',
        'loan_id',
        'claim_id',
        'event_type',
        'title',
        'message',
        'is_read',
        'read_at',
        'moph_alert_status',
        'moph_alert_sent_at',
        'moph_alert_error',
        'created_by',
    ];

    protected $casts = [
        'is_read'            => 'boolean',
        'read_at'            => 'datetime',
        'moph_alert_sent_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(WelfareLoan::class, 'loan_id');
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(WelfareClaim::class, 'claim_id');
    }

    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        $cid = trim((string) $user->username);

        return $query->where(function (Builder $q) use ($user, $cid) {
            $q->where('recipient_user_id', $user->id);
            if ($cid !== '') {
                $q->orWhere('recipient_cid', $cid);
            }
        });
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }
}
