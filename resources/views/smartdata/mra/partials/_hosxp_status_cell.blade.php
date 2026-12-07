{{-- แสดงสถานะและแจ้งเตือนการเปลี่ยนแปลงจาก HOSxP เทียบกับค่าที่บันทึกไว้ใน SmartData --}}
@php
    $info = $hosxpAlerts[$audit->id] ?? null;
@endphp
@if (!$info || !$info['available'])
    <span class="text-muted small">-</span>
@else
    @if ($info['has_alert'])
        <span class="badge bg-warning text-dark">
            <i class="fa-solid fa-bell me-1"></i>HOSxP อัปเดตแล้ว
        </span>
    @elseif ($info['hosxp_audited'])
        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
            <i class="fa-solid fa-circle-check me-1"></i>HOSxP Audit แล้ว
        </span>
    @else
        <span class="badge bg-light text-muted border">ยังไม่ Audit HOSxP</span>
    @endif

    @if (!empty($info['pdx_changed']))
        <div class="small text-primary mt-1">
            PDX: <span class="text-muted">{{ $audit->pdx ?: '-' }}</span> → <strong>{{ $info['live_pdx'] ?: '-' }}</strong>
        </div>
    @endif
    @if (!empty($info['adjrw_changed']))
        @php $d = $info['adjrw_diff']; @endphp
        <div class="small {{ $d !== null && $d > 0 ? 'text-success' : ($d !== null && $d < 0 ? 'text-danger' : 'text-primary') }}">
            AdjRW: {{ $audit->adjrw !== null ? number_format((float) $audit->adjrw, 4) : '-' }} → <strong>{{ number_format((float) $info['live_adjrw'], 4) }}</strong>
            @if ($d !== null)
                ({{ $d > 0 ? '+' : '' }}{{ number_format($d, 4) }})
            @endif
        </div>
    @endif
    @if (!empty($info['hosxp_audit_doctor']) || !empty($info['hosxp_audit_datetime']))
        <div class="small text-muted">
            @if (!empty($info['hosxp_audit_datetime']))
                {{ DateThai(substr($info['hosxp_audit_datetime'], 0, 10)) }}
            @endif
            @if (!empty($info['hosxp_audit_doctor']))
                · {{ $info['hosxp_audit_doctor'] }}
            @endif
        </div>
    @endif
@endif
