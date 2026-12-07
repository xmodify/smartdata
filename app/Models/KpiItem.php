<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KpiItem extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'budget_year' => 'integer',
        'target_value' => 'float',
        'baseline_year' => 'integer',
        'baseline_value' => 'float',
        'show_org' => 'boolean',
    ];

    public function template()
    {
        return $this->belongsTo(KpiTemplate::class, 'template_code', 'code')->withTrashed();
    }

    public function results()
    {
        return $this->hasMany(KpiResult::class, 'item_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'kpi_item_users', 'item_id', 'user_id')->withTimestamps();
    }

    public function strategyLinks()
    {
        return $this->hasMany(KpiStrategyLink::class, 'item_id');
    }
}
