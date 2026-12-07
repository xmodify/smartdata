<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiResult extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'period' => 'date:Y-m-d',
        'data_as_of' => 'date:Y-m-d',
        'confirmed_at' => 'datetime',
        'a_value' => 'float',
        'b_value' => 'float',
        'value' => 'float',
        'target_value' => 'float',
        'no_case' => 'boolean',
    ];

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
