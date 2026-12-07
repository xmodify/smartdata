<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KpiTemplate extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'multiplier' => 'integer',
        'frequency' => 'integer',
        'allow_negative' => 'boolean',
        'scale_labels' => 'array',
    ];

    public function items()
    {
        return $this->hasMany(KpiItem::class, 'template_code', 'code');
    }

    /** มีผลบันทึกแล้วหรือยัง (ถ้ามี ห้ามเปลี่ยนสูตร/รอบ) */
    public function hasResults(): bool
    {
        return KpiResult::whereIn('item_id', KpiItem::withTrashed()->where('template_code', $this->code)->select('id'))->exists();
    }
}
