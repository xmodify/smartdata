<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MraAuditDetail extends Model
{
    protected $fillable = ['audit_id', 'criteria_id', 'section_code', 'result', 'score', 'remark'];

    public function audit()
    {
        return $this->belongsTo(MraAudit::class, 'audit_id');
    }

    public function criteria()
    {
        return $this->belongsTo(MraCriteria::class, 'criteria_id');
    }
}
