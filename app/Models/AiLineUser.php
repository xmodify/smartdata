<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiLineUser extends Model
{
    protected $table = 'ai_line_users';

    protected $fillable = [
        'user_id',
        'line_user_id',
        'line_display_name',
        'active_module_code',
        'link_code',
        'link_expires_at',
        'linked_at',
        'is_active',
        'last_message_at',
        'message_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'link_expires_at' => 'datetime',
        'linked_at' => 'datetime',
        'last_message_at' => 'datetime',
        'message_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isLinked(): bool
    {
        return !empty($this->line_user_id) && $this->linked_at !== null;
    }
}
