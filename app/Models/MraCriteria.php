<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MraCriteria extends Model
{
    protected $table = 'mra_criteria';

    protected $fillable = [
        'audit_type', 'section_code', 'section_name', 'section_order',
        'is_required_all', 'item_no', 'item_label', 'item_note', 'allow_na', 'na_requires_item',
        'max_score', 'active',
    ];

    protected $casts = [
        'is_required_all'  => 'boolean',
        'allow_na'         => 'boolean',
        'na_requires_item' => 'integer',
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
        return $query->orderBy('section_order')->orderBy('item_no');
    }
}
