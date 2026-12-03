<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareOfficer extends Model
{
    protected $table = 'welfare_officers';

    protected $fillable = [
        'user_id',
        'cid',
        'full_name',
        'position',
        'phone',
        'is_primary',
        'notify_in_app',
        'notify_moph_alert',
        'active',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'notify_in_app' => 'boolean',
        'notify_moph_alert' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', 'Y');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function getPrimaryOfficer(): ?self
    {
        return static::active()->orderByDesc('is_primary')->orderBy('id')->first();
    }
}
