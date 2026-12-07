<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KpiStrategicPlan extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'start_year' => 'integer',
        'end_year' => 'integer',
        'target_score' => 'float',
        'values_json' => 'array',
        'core_competencies_json' => 'array',
        'investment_gates_json' => 'array',
    ];

    public function planYears()
    {
        return $this->hasMany(KpiStrategicPlanYear::class, 'plan_id')->orderBy('budget_year');
    }

    public function nodes()
    {
        return $this->hasMany(KpiStrategicNode::class, 'plan_id')->orderBy('sort_order')->orderBy('id');
    }

    public function focuses()
    {
        return $this->hasMany(KpiAnnualFocus::class, 'plan_id')->orderBy('sort_order')->orderBy('id');
    }

    /** แผนยุทธศาสตร์ที่ครอบคลุมปีงบประมาณนี้ */
    public static function forYear(int $budgetYear): ?self
    {
        return self::where('active', 'Y')
            ->where('start_year', '<=', $budgetYear)
            ->where('end_year', '>=', $budgetYear)
            ->orderByDesc('start_year')
            ->first();
    }
}
