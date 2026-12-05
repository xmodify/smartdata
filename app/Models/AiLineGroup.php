<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiLineGroup extends Model
{
    protected $table = 'ai_line_groups';

    protected $fillable = [
        'group_id',
        'source_type',
        'group_name',
        'module_code',
        'is_active',
        'last_message_at',
        'message_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_message_at' => 'datetime',
        'message_count' => 'integer',
    ];
}
