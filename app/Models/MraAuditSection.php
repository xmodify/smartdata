<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ผลรายเรื่อง: สถานะ (ประเมิน/NA/Missing/No) คะแนนเต็ม คะแนนที่ได้ คะแนนที่เพิ่ม และคะแนนที่หัก */
class MraAuditSection extends Model
{
    protected $fillable = ['audit_id', 'section_code', 'status', 'full_score', 'raw_score', 'bonus', 'deduct', 'score', 'remark'];

    public const STATUS_LABELS = [
        'assessed' => 'ประเมิน',
        'na'       => 'NA',
        'missing'  => 'Missing',
        'no'       => 'No',
    ];

    public function audit()
    {
        return $this->belongsTo(MraAudit::class, 'audit_id');
    }
}
