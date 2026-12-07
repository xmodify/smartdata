<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MraAudit extends Model
{
    protected $fillable = [
        'audit_type', 'case_type', 'an', 'vn', 'hn', 'patient_name', 'regdate', 'dchdate',
        'ward', 'ward_name', 'los', 'doctor_code', 'doctor_name', 'pttype',
        'pdx', 'drg', 'adjrw', 'adjrw_after',
        'audit_stage', 'parent_audit_id',
        'audit_date', 'auditor_id', 'auditor_name',
        'full_score', 'sum_score', 'percent_score',
        'code_total', 'code_correct', 'code_percent',
        'remark',
        'filing_nonstandard', 'sheet_unidentified', 'overall_finding', 'overall_note',
        'correction_status', 'returned_to', 'returned_note', 'returned_at', 'corrected_at',
    ];

    protected $casts = [
        'regdate'       => 'date',
        'dchdate'       => 'date',
        'audit_date'    => 'datetime',
        'returned_at'   => 'datetime',
        'corrected_at'  => 'datetime',
        'percent_score' => 'float',
        'code_percent'  => 'float',
        'adjrw'         => 'float',
        'adjrw_after'   => 'float',
        'filing_nonstandard' => 'boolean',
        'sheet_unidentified' => 'boolean',
    ];

    /** Overall finding ตามแบบฟอร์ม MRA (เลือกเพียง 1 ข้อ) */
    public const OVERALL_LABELS = [
        'inadequate' => 'Documentation inadequate for meaningful review (ข้อมูลไม่เพียงพอสำหรับการทบทวน)',
        'no_issue'   => 'No significant medical record issue identified (ไม่มีปัญหาสำคัญจากการทบทวน)',
        'issue'      => 'Certain issues in question specify (มีปัญหาจากการทบทวนที่ต้องค้นต่อ)',
    ];

    /** ประเภทผู้ป่วยนอกตามคู่มือ MRA สปสช. 2563 */
    public const CASE_TYPE_LABELS = [
        'general' => 'ผู้ป่วยนอกทั่วไป/ฉุกเฉิน (General case)',
        'chronic' => 'ผู้ป่วยนอกโรคเรื้อรัง (Chronic case)',
    ];

    public const STAGE_LABELS = [
        'pre'  => 'Pre-Audit',
        'post' => 'Post-Audit',
    ];

    public const CORRECTION_LABELS = [
        'none'      => 'ไม่ต้องแก้ไข',
        'returned'  => 'รอแก้ไข',
        'corrected' => 'แก้ไขแล้ว',
    ];

    public function details()
    {
        return $this->hasMany(MraAuditDetail::class, 'audit_id');
    }

    public function sections()
    {
        return $this->hasMany(MraAuditSection::class, 'audit_id');
    }

    public function codes()
    {
        return $this->hasMany(MraAuditCode::class, 'audit_id');
    }

    public function auditor()
    {
        return $this->belongsTo(User::class, 'auditor_id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_audit_id');
    }

    public function postAudits()
    {
        return $this->hasMany(self::class, 'parent_audit_id')->orderByDesc('id');
    }

    public function latestPost()
    {
        return $this->hasOne(self::class, 'parent_audit_id')->latestOfMany('id');
    }

    public function scopeIpd($query)
    {
        return $query->where('audit_type', 'ipd');
    }

    public function scopeOpd($query)
    {
        return $query->where('audit_type', 'opd');
    }

    public function scopePre($query)
    {
        return $query->where('audit_stage', 'pre');
    }

    public function scopePost($query)
    {
        return $query->where('audit_stage', 'post');
    }
}
