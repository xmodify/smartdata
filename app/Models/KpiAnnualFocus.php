<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KpiAnnualFocus extends Model
{
    use SoftDeletes;

    protected $table = 'kpi_annual_focuses';

    protected $guarded = ['id'];

    protected $casts = [
        'plan_id' => 'integer',
        'budget_year' => 'integer',
        'sort_order' => 'integer',
    ];

    public function plan()
    {
        return $this->belongsTo(KpiStrategicPlan::class, 'plan_id');
    }

    public function links()
    {
        return $this->hasMany(KpiStrategyLink::class, 'annual_focus_id')->orderBy('sort_order')->orderBy('id');
    }
}
