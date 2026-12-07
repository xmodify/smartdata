<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KpiStrategicNode extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'mission' => 'พันธกิจ',
        'strategy' => 'ยุทธศาสตร์',
        'goal' => 'เป้าประสงค์',
        'tactic' => 'กลยุทธ์',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'plan_id' => 'integer',
        'parent_id' => 'integer',
        'weight' => 'float',
        'sort_order' => 'integer',
    ];

    public function plan()
    {
        return $this->belongsTo(KpiStrategicPlan::class, 'plan_id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function links()
    {
        return $this->hasMany(KpiStrategyLink::class, 'tactic_id')->orderBy('sort_order')->orderBy('id');
    }
}
