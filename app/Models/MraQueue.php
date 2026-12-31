<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MraQueue extends Model
{
    protected $table = 'mra_queue';

    protected $fillable = [
        'audit_type', 'batch_name', 'an', 'vn', 'hn', 'patient_name',
        'regdate', 'dchdate', 'los', 'ward', 'ward_name', 'doctor_code', 'doctor_name',
        'pttype', 'pttype_name', 'pdx', 'adjrw', 'status', 'audit_id',
        'queued_by', 'queued_by_name', 'queued_at',
        'ai_risk', 'ai_est_percent', 'ai_summary', 'ai_result', 'ai_scanned_at',
    ];

    protected $casts = [
        'regdate'        => 'date',
        'dchdate'        => 'date',
        'queued_at'      => 'datetime',
        'ai_scanned_at'  => 'datetime',
        'adjrw'          => 'float',
        'ai_est_percent' => 'float',
        'ai_result'      => 'array',
    ];

    public function scopeIpd($query)
    {
        return $query->where('audit_type', 'ipd');
    }

    public function scopeOpd($query)
    {
        return $query->where('audit_type', 'opd');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(MraAudit::class, 'audit_id');
    }

    public static function markAudited(MraAudit $audit): void
    {
        $query = self::where('audit_type', $audit->audit_type);
        if ($audit->audit_type === 'ipd' && $audit->an) {
            $query->where('an', $audit->an);
        } elseif ($audit->audit_type === 'opd' && $audit->vn) {
            $query->where('vn', $audit->vn);
        } else {
            return;
        }

        $query->update([
            'status'   => 'audited',
            'audit_id' => $audit->id,
        ]);
    }

    public static function syncAfterAuditDeleted(MraAudit $audit): void
    {
        $isIpd = $audit->audit_type === 'ipd';
        $keyCol = $isIpd ? 'an' : 'vn';
        $keyVal = $isIpd ? $audit->an : $audit->vn;
        if (!$keyVal) {
            return;
        }

        $fallbackId = MraAudit::where('audit_type', $audit->audit_type)
            ->where($keyCol, $keyVal)
            ->where('id', '!=', $audit->id)
            ->orderByDesc('id')
            ->value('id');

        self::where('audit_type', $audit->audit_type)
            ->where($keyCol, $keyVal)
            ->update([
                'status'   => $fallbackId ? 'audited' : 'pending',
                'audit_id' => $fallbackId,
            ]);
    }
}
