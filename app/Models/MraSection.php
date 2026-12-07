<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** เรื่อง (Content) ในแบบตรวจประเมิน MRA พร้อมแนวทางเอกสารที่ใช้ประเมินตามคู่มือ */
class MraSection extends Model
{
    protected $table = 'mra_sections';

    protected $fillable = [
        'audit_type', 'section_code', 'section_order', 'section_name', 'section_desc',
        'is_required_all', 'max_deduct', 'deduct_label', 'max_bonus', 'bonus_label', 'doc_guide', 'active',
    ];

    protected $casts = [
        'is_required_all' => 'boolean',
        'max_deduct'      => 'integer',
        'max_bonus'       => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', 'Y');
    }

    public function scopeType($query, string $type)
    {
        return $query->where('audit_type', $type);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('section_order');
    }
}
