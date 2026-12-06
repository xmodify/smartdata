<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiKnowledgeVector extends Model
{
    protected $table = 'ai_knowledge_vectors';

    protected $fillable = [
        'module_code',
        'domain',
        'source_key',
        'title',
        'content',
        'embedding',
        'embedding_dim',
        'embed_model',
        'content_hash',
    ];

    protected $casts = [
        'embedding' => 'array',
        'embedding_dim' => 'integer',
    ];
}
