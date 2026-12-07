{{-- แถบข้อมูลอ้างอิง Pre-Audit เมื่ออยู่ในโหมดตรวจซ้ำ (Post-Audit) --}}
@if (!empty($postParent))
    <div class="alert alert-info border-info-subtle rounded-4 shadow-sm mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <div class="fw-bold text-info-emphasis">
                <i class="fa-solid fa-arrows-rotate me-1"></i>
                @if (!empty($isPostCreate))
                    โหมดตรวจซ้ำ (Post-Audit) — ดึงคำตอบจาก Pre-Audit มาเติมให้แล้ว แก้เฉพาะข้อที่หน้างานปรับปรุง
                @else
                    ใบตรวจ Post-Audit (อ้างอิงผล Pre-Audit เดิม)
                @endif
            </div>
            <span class="badge bg-info text-dark">Pre-Audit: {{ DateThai($postParent->audit_date->format('Y-m-d')) }}</span>
        </div>
        <div class="small d-flex flex-wrap gap-3">
            <span>MRA (Pre): <strong>{{ $postParent->percent_score }}%</strong> ({{ $postParent->sum_score }}/{{ $postParent->full_score }})</span>
            <span>Coding (Pre): <strong>{{ $postParent->code_percent !== null ? $postParent->code_percent . '%' : '-' }}</strong> ({{ $postParent->code_correct }}/{{ $postParent->code_total }})</span>
            @if ($postParent->audit_type === 'ipd' && $postParent->adjrw !== null)
                <span>AdjRW (Pre): <strong>{{ number_format((float) $postParent->adjrw, 4) }}</strong>
                    @if (isset($case->adjrw) && $case->adjrw !== null)
                        → ปัจจุบัน: <strong>{{ number_format((float) $case->adjrw, 4) }}</strong>
                        @php $dRw = round((float) $case->adjrw - (float) $postParent->adjrw, 4); @endphp
                        @if (abs($dRw) >= 0.0001)
                            <span class="{{ $dRw > 0 ? 'text-success fw-semibold' : 'text-danger fw-semibold' }}">({{ $dRw > 0 ? '+' : '' }}{{ number_format($dRw, 4) }})</span>
                        @endif
                    @endif
                </span>
            @endif
        </div>
        @if (!empty($postParent->returned_note))
            <div class="small mt-2 bg-white bg-opacity-75 rounded-3 px-2 py-1 border">
                <strong class="text-danger">ข้อความที่ส่งคืนแก้ไขตอน Pre-Audit:</strong>
                <div style="white-space:pre-line">{{ $postParent->returned_note }}</div>
            </div>
        @endif
    </div>
@endif
