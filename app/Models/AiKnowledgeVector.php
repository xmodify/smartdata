<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiKnowledgeVector extends Model
{
    /**
     * เปลี่ยนโมเดล embedding แล้วโมดูลนี้ยังไม่ได้สร้างใหม่หรือไม่ — สร้างใหม่ทั้งชุดใช้โควตามาก จึงต้องให้ผู้ดูแลกดเอง
     */
    public static function awaitingNewModel(string $moduleCode, string $embedModel): bool
    {
        $otherModel = fn () => static::where('embed_model', '!=', $embedModel);

        if ($otherModel()->where('module_code', $moduleCode)->exists()) {
            return true;
        }

        // โมดูลที่ยังไม่เคยสร้าง ก็รอเหมือนกันถ้าโมดูลอื่นยังค้างโมเดลเก่าอยู่
        return !static::where('module_code', $moduleCode)->exists() && $otherModel()->exists();
    }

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
