<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MraAuditCode extends Model
{
    protected $fillable = ['audit_id', 'code_type', 'original_code', 'expected_code', 'result', 'remark'];

    public const RESULT_LABELS = [
        'correct' => 'ถูกต้อง',
        'wrong'   => 'ผิดรหัส',
        'under'   => 'ขาด (Under)',
        'over'    => 'เกิน (Over)',
    ];

    public function audit()
    {
        return $this->belongsTo(MraAudit::class, 'audit_id');
    }
}
