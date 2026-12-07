<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiStrategyLink extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'tactic_id' => 'integer',
        'item_id' => 'integer',
        'annual_focus_id' => 'integer',
        'weight' => 'float',
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function tactic()
    {
        return $this->belongsTo(KpiStrategicNode::class, 'tactic_id');
    }

    public function item()
    {
        return $this->belongsTo(KpiItem::class, 'item_id');
    }

    public function annualFocus()
    {
        return $this->belongsTo(KpiAnnualFocus::class, 'annual_focus_id');
    }
}
