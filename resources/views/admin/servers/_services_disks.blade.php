{{-- Services + พื้นที่ Disk แยก Mount — ใช้ทั้งตอนเปิดหน้า (show) และอัปเดตอัตโนมัติทุก 30 วิ (ServerMonitorController::metrics ?panels=1) --}}
@php $disks = is_array(($host->latest_metrics ?? [])['disks'] ?? null) ? $host->latest_metrics['disks'] : []; @endphp
<div class="row g-3 mb-3">
    {{-- Services --}}
    <div class="col-12 col-xl-6">
        <div class="srv-detail-card h-100">
            <h6 class="fw-bold mb-3"><i class="fas fa-cubes text-success me-1"></i>Services ที่เฝ้าระวัง</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Service</th><th>สถานะ</th><th>รายละเอียด</th><th class="text-end">RAM</th></tr>
                    </thead>
                    <tbody>
                        @forelse($sysServices as $svc)
                            @php
                                $sc = match($svc->status) {
                                    'running' => 'bg-success-subtle text-success',
                                    'stopped', 'degraded' => 'bg-danger-subtle text-danger',
                                    default => 'bg-secondary-subtle text-secondary',
                                };
                            @endphp
                            <tr>
                                <td class="fw-semibold small">{{ $svc->service_name }}</td>
                                <td><span class="badge {{ $sc }}">{{ $svc->status }}</span></td>
                                <td class="small text-muted">{{ $svc->detail ?: '-' }}</td>
                                <td class="text-end small">{{ $svc->memory_mb ? number_format($svc->memory_mb, 1).' MB' : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted small py-3">ยังไม่มีข้อมูล Service</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sslServices->isNotEmpty())
                <h6 class="fw-bold mt-4 mb-2"><i class="fas fa-lock text-primary me-1"></i>SSL Certificates</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>โดเมน</th><th>สถานะ</th><th>รายละเอียด</th></tr></thead>
                        <tbody>
                            @foreach($sslServices as $ssl)
                                <tr>
                                    <td class="small fw-semibold">{{ $ssl->service_name }}</td>
                                    <td><span class="badge {{ $ssl->status === 'running' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $ssl->status }}</span></td>
                                    <td class="small">{{ $ssl->detail }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Disks --}}
    <div class="col-12 col-xl-6">
        <div class="srv-detail-card h-100">
            <h6 class="fw-bold mb-3"><i class="fas fa-hard-drive text-warning me-1"></i>พื้นที่จัดเก็บแยก Mount</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Mount</th><th>Filesystem</th><th class="text-end">ใช้ไป / ทั้งหมด</th><th class="text-end">%</th><th class="text-end">คาดว่าเต็มใน</th></tr></thead>
                    <tbody>
                        @forelse($disks as $d)
                            <tr>
                                <td class="font-monospace small fw-semibold">{{ $d['mount'] ?? '-' }}</td>
                                <td class="small text-muted">{{ $d['fs_type'] ?? '-' }}</td>
                                <td class="text-end small">{{ number_format((float)($d['used_gb'] ?? 0), 1) }} / {{ number_format((float)($d['total_gb'] ?? 0), 1) }} GB</td>
                                <td class="text-end fw-bold {{ ($d['used_percent'] ?? 0) >= 85 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format((float)($d['used_percent'] ?? 0), 1) }}%
                                </td>
                                @php $fc = $diskForecast->get($d['mount'] ?? ''); @endphp
                                <td class="text-end small">
                                    @if($fc && $fc['days_left'] !== null)
                                        <span class="{{ $fc['days_left'] < 14 ? 'text-danger fw-bold' : 'text-muted' }}">{{ number_format($fc['days_left']) }} วัน</span>
                                        <div class="text-muted" style="font-size:.72rem;">+{{ $fc['growth_gb_per_day'] }} GB/วัน</div>
                                    @elseif($fc && $fc['points'] >= 7)
                                        <span class="text-success">ไม่โต</span>
                                    @else
                                        <span class="text-muted" title="ต้องมีข้อมูลอย่างน้อย 7 วัน">รอข้อมูล</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted small py-3">ยังไม่มีข้อมูล Disk</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
