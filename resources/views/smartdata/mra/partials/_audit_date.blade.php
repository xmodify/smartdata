{{-- วันที่ตรวจ (ลงย้อนหลังได้) — ปฏิทิน พ.ศ. ถูก init ใน initMraAuditForm --}}
@php
    $auditDate = old('audit_date', (empty($isPostCreate) && $audit) ? $audit->audit_date->format('Y-m-d') : date('Y-m-d'));
@endphp
<div class="mb-2">
    <label class="form-label small">วันที่ตรวจ <span class="text-muted">(เลือกย้อนหลังได้)</span></label>
    <div class="d-flex align-items-center gap-2">
        <i class="fas fa-calendar-alt text-primary"></i>
        <div class="flex-grow-1">
            <input type="text" name="audit_date" class="form-control form-control-sm mra-audit-date" value="{{ $auditDate }}"
                data-min="{{ $auditDateMin }}" data-max="{{ date('Y-m-d') }}">
        </div>
    </div>
</div>
