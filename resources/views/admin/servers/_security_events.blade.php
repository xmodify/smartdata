{{-- Security Events ของเครื่อง — ใช้ทั้งตอนเปิดหน้า (show) และอัปเดตอัตโนมัติทุก 30 วิ (ServerMonitorController::metrics ?panels=1) --}}
<div class="srv-detail-card">
    <h6 class="fw-bold mb-3"><i class="fas fa-shield-halved text-danger me-1"></i>Security Events ของเครื่องนี้</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead><tr><th>ล่าสุด</th><th>ระดับ</th><th>ประเภท</th><th>IP</th><th>รายละเอียด</th><th class="text-end">ครั้ง</th></tr></thead>
            <tbody>
                @forelse($securityEvents as $evt)
                    <tr>
                        <td class="small text-nowrap">{{ DateThai($evt->last_seen_at->format('Y-m-d H:i:s')) }}</td>
                        <td><span class="badge bg-secondary-subtle text-dark">{{ strtoupper($evt->severity) }}</span></td>
                        <td class="small">{{ \App\Models\ServerSecurityEvent::eventTypeLabel($evt->event_type) }}</td>
                        <td class="small font-monospace">{{ $evt->source_ip ?: '-' }}</td>
                        <td class="small">{{ $evt->summary }}</td>
                        <td class="text-end fw-bold">{{ number_format($evt->hit_count) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted small py-3">ยังไม่พบเหตุการณ์ความปลอดภัย</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
