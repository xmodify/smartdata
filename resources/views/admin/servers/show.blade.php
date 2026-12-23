@extends('layouts.admin')

@section('title', $host->name . ' - Server Monitor')

@push('styles')
<style>
    .srv-detail-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.1rem;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    }
    .srv-code {
        background: #0f172a;
        color: #38bdf8;
        border-radius: 10px;
        padding: 0.85rem 1rem;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.8rem;
        white-space: pre-wrap;
        word-break: break-all;
    }
</style>
@endpush

@section('content')
@php
    $m = $host->latest_metrics ?? [];
    $disks = is_array($m['disks'] ?? null) ? $m['disks'] : [];
    $badgeMap = [
        'online' => ['bg-success-subtle text-success border-success-subtle', 'Online'],
        'warning' => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'Warning'],
        'critical' => ['bg-danger-subtle text-danger border-danger-subtle', 'Critical'],
        'offline' => ['bg-dark text-white border-dark', 'Offline'],
    ];
    [$bCls, $bLabel] = $badgeMap[$host->status] ?? ['bg-secondary-subtle text-secondary border-secondary-subtle', 'รอส่งข้อมูล'];
@endphp

<div class="container-fluid px-3 px-md-4 py-3" style="overflow-x:clip;">
    <div class="srv-detail-card mb-3">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <a href="{{ route('admin.servers.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i></a>
                    <h4 class="fw-bold mb-0">{{ $host->name }}</h4>
                    <span class="badge border {{ $bCls }}">{{ $bLabel }}</span>
                    @foreach($host->roleTagBadgeLabels() as $roleLbl)
                        <span class="badge bg-light text-dark border fw-normal">{{ $roleLbl }}</span>
                    @endforeach
                    @if($host->isInMaintenance())
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                            <i class="fas fa-wrench me-1"></i>Maintenance ถึง {{ DateThai($host->maintenance_until->format('Y-m-d H:i:s')) }}
                        </span>
                    @endif
                </div>
                <div class="small text-muted">
                    {{ $host->os_name ?: strtoupper($host->os_type) }}
                    @if($host->hostname) · Hostname: <code>{{ $host->hostname }}</code>@endif
                    @if($host->ip_address) · IP: <code>{{ $host->ip_address }}</code>@endif
                    · Uptime: {{ $host->uptimeLabel() }}
                    @if($host->agent_version) · Agent v{{ $host->agent_version }}@endif
                    @if($host->parent) · เครื่องแม่: <a href="{{ route('admin.servers.show', $host->parent) }}">{{ $host->parent->name }}</a>@endif
                </div>
            </div>
            @if($isSuperAdmin)
                <div class="d-flex flex-wrap gap-2">
                    <div class="dropdown">
                        <button class="btn btn-outline-info btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fas fa-wrench me-1"></i>Maintenance
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><button class="dropdown-item btn-maint" data-hours="1">เปิด 1 ชั่วโมง</button></li>
                            <li><button class="dropdown-item btn-maint" data-hours="4">เปิด 4 ชั่วโมง</button></li>
                            <li><button class="dropdown-item btn-maint" data-hours="24">เปิด 24 ชั่วโมง</button></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><button class="dropdown-item text-danger btn-maint" data-hours="0">ปิด Maintenance</button></li>
                        </ul>
                    </div>
                    <button type="button" class="btn btn-outline-warning btn-sm" id="btnRotateToken">
                        <i class="fas fa-key me-1"></i>หมุน Token
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm" id="btnDeleteHost">
                        <i class="fas fa-trash me-1"></i>ลบเครื่อง
                    </button>
                </div>
            @endif
        </div>
    </div>

    {{-- Current Metrics --}}
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="srv-detail-card">
                <div class="small text-muted">CPU ล่าสุด</div>
                <div class="fs-3 fw-bold">{{ number_format((float)($m['cpu_percent'] ?? 0), 1) }}%</div>
                <div class="small text-muted">Load: {{ $m['load_1m'] ?? '-' }} / {{ $m['load_5m'] ?? '-' }} / {{ $m['load_15m'] ?? '-' }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card">
                <div class="small text-muted">RAM ล่าสุด</div>
                <div class="fs-3 fw-bold">{{ number_format((float)($m['mem_percent'] ?? 0), 1) }}%</div>
                <div class="small text-muted">{{ number_format(($m['mem_used_mb'] ?? 0)/1024, 1) }} / {{ number_format(($m['mem_total_mb'] ?? 0)/1024, 1) }} GB</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card">
                <div class="small text-muted">Disk สูงสุด ({{ $m['disk_mount'] ?? '/' }})</div>
                <div class="fs-3 fw-bold">{{ number_format((float)($m['disk_percent'] ?? 0), 1) }}%</div>
                <div class="small text-muted">Swap: {{ isset($m['swap_percent']) ? number_format((float)$m['swap_percent'], 1).'%' : '-' }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card">
                <div class="small text-muted">Network RX / TX</div>
                <div class="fs-5 fw-bold mt-1">{{ isset($m['net_rx_kbps']) ? number_format((float)$m['net_rx_kbps'], 0) : '-' }} / {{ isset($m['net_tx_kbps']) ? number_format((float)$m['net_tx_kbps'], 0) : '-' }} kbps</div>
                <div class="small text-muted">ล่าสุด: {{ $host->last_seen_at ? DateThai($host->last_seen_at->format('Y-m-d H:i:s')) : '-' }}</div>
            </div>
        </div>
    </div>

    {{-- Chart --}}
    <div class="srv-detail-card mb-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h6 class="fw-bold mb-0"><i class="fas fa-chart-line text-primary me-1"></i>กราฟประสิทธิภาพย้อนหลัง</h6>
            <div class="btn-group btn-group-sm" role="group">
                @foreach(['1h' => '1 ชม.', '6h' => '6 ชม.', '24h' => '24 ชม.', '7d' => '7 วัน', '14d' => '14 วัน'] as $rk => $rl)
                    <button type="button" class="btn btn-outline-dark btn-range {{ $rk === '24h' ? 'active' : '' }}" data-range="{{ $rk }}">{{ $rl }}</button>
                @endforeach
            </div>
        </div>
        <div style="position:relative;height:280px;">
            <canvas id="hostMetricsChart"></canvas>
        </div>
    </div>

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
                        <thead><tr><th>Mount</th><th>Filesystem</th><th class="text-end">ใช้ไป / ทั้งหมด</th><th class="text-end">%</th></tr></thead>
                        <tbody>
                            @forelse($disks as $d)
                                <tr>
                                    <td class="font-monospace small fw-semibold">{{ $d['mount'] ?? '-' }}</td>
                                    <td class="small text-muted">{{ $d['fs_type'] ?? '-' }}</td>
                                    <td class="text-end small">{{ number_format((float)($d['used_gb'] ?? 0), 1) }} / {{ number_format((float)($d['total_gb'] ?? 0), 1) }} GB</td>
                                    <td class="text-end fw-bold {{ ($d['used_percent'] ?? 0) >= 85 ? 'text-danger' : 'text-success' }}">
                                        {{ number_format((float)($d['used_percent'] ?? 0), 1) }}%
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted small py-3">ยังไม่มีข้อมูล Disk</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Security Events --}}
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
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const initialPoints = @json($snapshots);
    const ctx = document.getElementById('hostMetricsChart').getContext('2d');

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: initialPoints.map(p => p.label),
            datasets: [
                { label: 'CPU %', data: initialPoints.map(p => p.cpu), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.08)', tension: 0.25, fill: true, pointRadius: 0 },
                { label: 'RAM %', data: initialPoints.map(p => p.mem), borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.06)', tension: 0.25, fill: false, pointRadius: 0 },
                { label: 'Disk %', data: initialPoints.map(p => p.disk), borderColor: '#ea580c', backgroundColor: 'rgba(234,88,12,0.06)', tension: 0.25, fill: false, pointRadius: 0 },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } }
            }
        }
    });

    document.querySelectorAll('.btn-range').forEach(btn => {
        btn.addEventListener('click', async () => {
            document.querySelectorAll('.btn-range').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const r = await fetch("{{ route('admin.servers.metrics', $host) }}?range=" + btn.dataset.range);
            const data = await r.json();
            if (!data.ok) return;
            chart.data.labels = data.points.map(p => p.label);
            chart.data.datasets[0].data = data.points.map(p => p.cpu);
            chart.data.datasets[1].data = data.points.map(p => p.mem);
            chart.data.datasets[2].data = data.points.map(p => p.disk);
            chart.update();
        });
    });

    document.querySelectorAll('.btn-maint').forEach(btn => {
        btn.addEventListener('click', async () => {
            const r = await fetch("{{ route('admin.servers.maintenance', $host) }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ hours: parseInt(btn.dataset.hours, 10) })
            });
            const data = await r.json();
            if (r.ok && data.ok) {
                await Swal.fire({ icon: 'success', title: data.message, timer: 1400, showConfirmButton: false });
                window.location.reload();
            }
        });
    });

    document.getElementById('btnRotateToken')?.addEventListener('click', async () => {
        const confirm = await Swal.fire({
            icon: 'warning',
            title: 'หมุน Agent Token ใหม่?',
            text: 'Token เดิมจะใช้งานไม่ได้ทันที ต้องนำ Token ใหม่ไปอัปเดตบน VM',
            showCancelButton: true,
            confirmButtonText: 'ออก Token ใหม่',
            cancelButtonText: 'ยกเลิก'
        });
        if (!confirm.isConfirmed) return;
        const r = await fetch("{{ route('admin.servers.rotate_token', $host) }}", {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        });
        const data = await r.json();
        if (r.ok && data.ok) {
            const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            await Swal.fire({
                title: 'Token ใหม่ (แสดงครั้งเดียว)',
                html: `<div class="text-start small mb-1 fw-semibold">Token:</div><input class="form-control font-monospace mb-2" value="${esc(data.token)}" readonly><div class="text-start small mb-1 fw-semibold">คำสั่งติดตั้ง:</div><pre class="srv-code text-start">${esc(data.install_command)}</pre>`,
                width: 680,
                confirmButtonText: 'คัดลอกเรียบร้อย'
            });
        }
    });

    document.getElementById('btnDeleteHost')?.addEventListener('click', async () => {
        const confirm = await Swal.fire({
            icon: 'warning',
            title: 'ลบเครื่อง {{ $host->name }}?',
            text: 'ข้อมูลกราฟ Services และประวัติ Alert ของเครื่องนี้จะถูกลบทั้งหมด',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'ลบเลย',
            cancelButtonText: 'ยกเลิก'
        });
        if (!confirm.isConfirmed) return;
        const r = await fetch("{{ route('admin.servers.destroy', $host) }}", {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        });
        if (r.ok) {
            window.location.href = "{{ route('admin.servers.index') }}";
        }
    });
})();
</script>
@endpush
