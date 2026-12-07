<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiStrategicPlanYear extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'plan_id' => 'integer',
        'budget_year' => 'integer',
        'target_score' => 'float',
        'strategy_weights_json' => 'array',
    ];

    public function plan()
    {
        return $this->belongsTo(KpiStrategicPlan::class, 'plan_id');
    }
}
