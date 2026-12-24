{{-- การ์ดสรุปวันนี้ — ใช้ทั้งตอนเปิดหน้า (show) และอัปเดตอัตโนมัติทุก 30 วิ (ServerMonitorController::metrics ?panels=1) --}}
<div class="srv-detail-card mb-3">
    <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4">
        <div class="fw-bold"><i class="fas fa-calendar-day text-primary me-1"></i>วันนี้ {{ DateThai(now()->toDateString()) }}</div>
        @if($today)
            <div class="srv-mini-stat"><span class="lbl">CPU เฉลี่ย / สูงสุด</span>
                <div class="val">{{ number_format($today['cpu_avg'], 1) }}% / {{ number_format($today['cpu_max'], 1) }}%
                    @if($today['cpu_max_at'])<small class="text-muted fw-normal fs-6">({{ $today['cpu_max_at'] }} น.)</small>@endif
                </div>
            </div>
            <div class="srv-mini-stat"><span class="lbl">RAM เฉลี่ย / สูงสุด</span>
                <div class="val">{{ number_format($today['mem_avg'], 1) }}% / {{ number_format($today['mem_max'], 1) }}%
                    @if($today['mem_max_at'])<small class="text-muted fw-normal fs-6">({{ $today['mem_max_at'] }} น.)</small>@endif
                </div>
            </div>
            <div class="srv-mini-stat"><span class="lbl">Disk ทำงาน เฉลี่ย / สูงสุด</span>
                <div class="val">{{ $today['io_busy_avg'] !== null ? number_format($today['io_busy_avg'], 1).'% / '.number_format($today['io_busy_max'], 1).'%' : '-' }}</div>
            </div>
            <div class="srv-mini-stat"><span class="lbl">Online วันนี้</span>
                <div class="val">{{ $today['uptime_percent'] !== null ? number_format($today['uptime_percent'], 2).'%' : '-' }}</div>
            </div>
        @else
            <div class="small text-muted">ยังไม่มีสถิติของวันนี้ (สรุปจากข้อมูลที่ Agent ส่งทุก 1 นาที)</div>
        @endif
    </div>
</div>
