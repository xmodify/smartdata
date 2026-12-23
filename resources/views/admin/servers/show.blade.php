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
                            <i class="fas fa-bell-slash me-1"></i>ปิดเสียงแจ้งเตือนถึง {{ DateThai($host->maintenance_until->format('Y-m-d H:i:s')) }}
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
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <button type="button" class="btn btn-sm btn-outline-success active" id="btnToggleLive" title="ขอให้ Agent ส่งค่าสดทุก 3 วินาทีเข้า Cache (ไม่เขียนลง DB)">
                    <i class="fas fa-circle fa-2xs me-1" id="liveDot"></i><span id="liveLabel">Live (3s)</span>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshNow" title="รีเฟรชตอนนี้">
                    <i class="fas fa-rotate"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Current Metrics --}}
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="srv-detail-card">
                <div class="small text-muted">CPU ล่าสุด</div>
                <div class="fs-3 fw-bold" id="kpiCpu">{{ number_format((float)($m['cpu_percent'] ?? 0), 1) }}%</div>
                <div class="small text-muted" id="kpiLoad">Load: {{ $m['load_1m'] ?? '-' }} / {{ $m['load_5m'] ?? '-' }} / {{ $m['load_15m'] ?? '-' }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card">
                <div class="small text-muted">RAM ล่าสุด</div>
                <div class="fs-3 fw-bold" id="kpiMem">{{ number_format((float)($m['mem_percent'] ?? 0), 1) }}%</div>
                <div class="small text-muted" id="kpiMemSub">{{ number_format(($m['mem_used_mb'] ?? 0)/1024, 1) }} / {{ number_format(($m['mem_total_mb'] ?? 0)/1024, 1) }} GB</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card">
                <div class="small text-muted" id="kpiDiskTitle">Disk สูงสุด ({{ $m['disk_mount'] ?? '/' }})</div>
                <div class="fs-3 fw-bold" id="kpiDisk">{{ number_format((float)($m['disk_percent'] ?? 0), 1) }}%</div>
                <div class="small text-muted" id="kpiSwap">Swap: {{ isset($m['swap_percent']) ? number_format((float)$m['swap_percent'], 1).'%' : '-' }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card">
                <div class="small text-muted">Network RX / TX</div>
                <div class="fs-5 fw-bold mt-1" id="kpiNet">{{ isset($m['net_rx_kbps']) ? number_format((float)$m['net_rx_kbps'], 0) : '-' }} / {{ isset($m['net_tx_kbps']) ? number_format((float)$m['net_tx_kbps'], 0) : '-' }} kbps</div>
                <div class="small text-muted" id="kpiLastSeen">ล่าสุด: {{ $host->last_seen_at ? DateThai($host->last_seen_at->format('Y-m-d H:i:s')) : '-' }}</div>
            </div>
        </div>
    </div>

    {{-- Chart --}}
    <div class="srv-detail-card mb-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0"><i class="fas fa-chart-line text-primary me-1"></i>กราฟประสิทธิภาพ</h6>
                <div class="small text-muted" id="chartHint">โหมด <strong>Live</strong> อ่านจาก Cache (ไม่เขียน DB) · โหมดชั่วโมง/วัน อ่านจาก DB (เก็บเฉพาะผิดปกติ + สรุป ชม.ละ 1 จุด)</div>
            </div>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-success btn-range active" data-range="live"><i class="fas fa-bolt me-1"></i>Live</button>
                @foreach(['1h' => '1 ชม.', '6h' => '6 ชม.', '24h' => '24 ชม.', '7d' => '7 วัน', '14d' => '14 วัน'] as $rk => $rl)
                    <button type="button" class="btn btn-outline-dark btn-range" data-range="{{ $rk }}">{{ $rl }}</button>
                @endforeach
            </div>
        </div>
        <div style="position:relative;height:280px;">
            <canvas id="hostMetricsChart"></canvas>
        </div>
    </div>

    {{-- Top 10 Processes (Task Manager / htop Read-only) --}}
    <div class="srv-detail-card mb-3" id="topProcessesCard">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h6 class="fw-bold mb-0"><i class="fas fa-microchip text-info me-1"></i>Top 10 Processes (Task Manager / htop · Read-only)</h6>
            <span class="small text-muted">อัปเดตเฉพาะตอนเปิดโหมด Live (พักใน Cache ไม่ลง DB)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:90px;cursor:pointer;" class="user-select-none proc-sort" data-sort="pid">PID <span class="sort-ind text-muted"></span></th>
                        <th style="cursor:pointer;" class="user-select-none proc-sort" data-sort="name">Process <span class="sort-ind text-muted"></span></th>
                        <th class="text-end user-select-none proc-sort" style="width:110px;cursor:pointer;" data-sort="cpu_percent">CPU <span class="sort-ind text-muted"></span></th>
                        <th class="text-end user-select-none proc-sort" style="width:130px;cursor:pointer;" data-sort="mem_mb">RAM (MB) <span class="sort-ind text-primary">▼</span></th>
                        <th class="text-end user-select-none proc-sort" style="width:100px;cursor:pointer;" data-sort="mem_percent">RAM % <span class="sort-ind text-muted"></span></th>
                    </tr>
                </thead>
                <tbody id="topProcessesBody">
                    <tr><td colspan="5" class="text-center text-muted small py-3">รอข้อมูลจาก Agent ในโหมด Live (ส่งทุก 3 วินาทีเมื่อเปิดหน้านี้)</td></tr>
                </tbody>
            </table>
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

@if($isSuperAdmin)
<div class="modal fade" id="editHostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-pen me-2"></i>แก้ไขเครื่อง {{ $host->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="frmEditHost">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Server Name (กำหนดเอง) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="{{ $host->name }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Server IP</label>
                            <input type="text" class="form-control" name="ip_address" value="{{ $host->ip_address }}">
                        </div>
                        <div class="col-6 col-md-6">
                            <label class="form-label small fw-semibold">ประเภทเครื่อง</label>
                            <select name="host_kind" class="form-select">
                                @foreach(\App\Models\ServerHost::hostKindLabels() as $k => $lbl)
                                    <option value="{{ $k }}" @selected($host->host_kind === $k)>{{ $lbl }}</option>
                                @endforeach
                                @if(!array_key_exists($host->host_kind, \App\Models\ServerHost::hostKindLabels()))
                                    <option value="{{ $host->host_kind }}" selected>{{ $host->host_kind }}</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-6 col-md-6">
                            <label class="form-label small fw-semibold">ระบบปฏิบัติการ</label>
                            <select name="os_type" class="form-select">
                                <option value="linux" @selected($host->os_type === 'linux')>Linux (AlmaLinux / RHEL / Ubuntu / Debian)</option>
                                <option value="windows" @selected($host->os_type === 'windows')>Windows Server</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">บทบาทของเครื่อง (เลือกได้หลายบทบาท)</label>
                            @php $curRoles = $host->roleTags(); @endphp
                            <div class="d-flex flex-wrap gap-2">
                                @foreach(\App\Models\ServerHost::roleTagLabels() as $k => $lbl)
                                    <input type="checkbox" class="btn-check" name="role_tags[]" value="{{ $k }}" id="editRole_{{ $k }}" autocomplete="off" @checked(in_array($k, $curRoles, true))>
                                    <label class="btn btn-outline-dark btn-sm rounded-pill" for="editRole_{{ $k }}">{{ $lbl }}</label>
                                @endforeach
                            </div>
                        </div>
                        @if($parentCandidates->isNotEmpty())
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">เครื่องแม่ (Parent Host)</label>
                                <select name="parent_host_id" class="form-select">
                                    <option value="">- ไม่มี / ยังไม่ผูก -</option>
                                    @foreach($parentCandidates as $pc)
                                        <option value="{{ $pc->id }}" @selected((int)$host->parent_host_id === (int)$pc->id)>{{ $pc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-12 {{ $parentCandidates->isNotEmpty() ? 'col-md-6' : '' }}">
                            <label class="form-label small fw-semibold">โดเมนตรวจ SSL Expiry (คั่นด้วยจุลภาค)</label>
                            <input type="text" class="form-control" name="ssl_domains" value="{{ implode(',', $host->ssl_domains ?? []) }}" placeholder="เช่น smartdata.hospital.go.th">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Services ที่ระบุเอง (ว่างไว้ = ให้ Agent Auto-Detect)</label>
                            <input type="text" class="form-control" name="expected_services" value="{{ implode(',', $host->expected_services ?? []) }}" placeholder="ว่างไว้เพื่อให้ Detect เอง">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">หมายเหตุ</label>
                            <input type="text" class="form-control" name="description" value="{{ $host->description }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-dark"><i class="fas fa-save me-1"></i>บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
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

    let currentRange = 'live';
    let liveEnabled = true;

    function escHtml(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    let lastProcs = [];
    let procSortKey = 'mem_mb';
    let procSortDir = 'desc';

    function renderProcesses(procs) {
        const tbody = document.getElementById('topProcessesBody');
        if (!tbody) return;
        lastProcs = Array.isArray(procs) ? procs.slice() : [];
        if (lastProcs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted small py-3">รอข้อมูลจาก Agent ในโหมด Live (ส่งทุก 3 วินาทีเมื่อเปิดหน้านี้)</td></tr>';
            return;
        }
        const sorted = lastProcs.slice().sort((a, b) => {
            const va = a[procSortKey] ?? (procSortKey === 'name' ? '' : 0);
            const vb = b[procSortKey] ?? (procSortKey === 'name' ? '' : 0);
            const cmp = procSortKey === 'name'
                ? String(va).localeCompare(String(vb))
                : Number(va) - Number(vb);
            return procSortDir === 'asc' ? cmp : -cmp;
        });
        tbody.innerHTML = sorted.map(p => `
            <tr>
                <td class="font-monospace small text-muted">${escHtml(p.pid)}</td>
                <td class="small fw-semibold">${escHtml(p.name)}</td>
                <td class="text-end small ${p.cpu_percent >= 50 ? 'text-danger fw-bold' : ''}">${Number(p.cpu_percent || 0).toFixed(1)}%</td>
                <td class="text-end small">${Number(p.mem_mb || 0).toFixed(1)}</td>
                <td class="text-end small ${p.mem_percent >= 25 ? 'text-warning fw-bold' : ''}">${Number(p.mem_percent || 0).toFixed(1)}%</td>
            </tr>
        `).join('');
    }

    document.querySelectorAll('.proc-sort').forEach(th => {
        th.addEventListener('click', () => {
            const key = th.dataset.sort;
            if (procSortKey === key) {
                procSortDir = procSortDir === 'desc' ? 'asc' : 'desc';
            } else {
                procSortKey = key;
                procSortDir = key === 'name' ? 'asc' : 'desc';
            }
            document.querySelectorAll('.proc-sort .sort-ind').forEach(el => {
                el.textContent = '';
                el.className = 'sort-ind text-muted';
            });
            const ind = th.querySelector('.sort-ind');
            if (ind) {
                ind.textContent = procSortDir === 'asc' ? '▲' : '▼';
                ind.className = 'sort-ind text-primary';
            }
            renderProcesses(lastProcs);
        });
    });

    async function fetchMetrics() {
        try {
            const liveParam = liveEnabled ? '&live=1' : '';
            const r = await fetch("{{ route('admin.servers.metrics', $host) }}?range=" + currentRange + liveParam, { headers: { 'Accept': 'application/json' } });
            if (!r.ok) return;
            const data = await r.json();
            if (!data.ok) return;
            chart.data.labels = data.points.map(p => p.label);
            chart.data.datasets[0].data = data.points.map(p => p.cpu);
            chart.data.datasets[1].data = data.points.map(p => p.mem);
            chart.data.datasets[2].data = data.points.map(p => p.disk);
            chart.update('none');

            renderProcesses(data.top_processes);

            if (data.host) {
                const h = data.host;
                const set = (id, txt) => { const el = document.getElementById(id); if (el) el.textContent = txt; };
                set('kpiCpu', h.cpu.toFixed(1) + '%');
                set('kpiLoad', `Load: ${h.load_1m} / ${h.load_5m} / ${h.load_15m}`);
                set('kpiMem', h.mem.toFixed(1) + '%');
                set('kpiMemSub', `${h.mem_used_gb.toFixed(1)} / ${h.mem_total_gb.toFixed(1)} GB`);
                set('kpiDiskTitle', `Disk สูงสุด (${h.disk_mount})`);
                set('kpiDisk', h.disk.toFixed(1) + '%');
                set('kpiSwap', `Swap: ${h.swap_percent}`);
                const rx = h.net_rx_kbps !== null ? Math.round(h.net_rx_kbps) : '-';
                const tx = h.net_tx_kbps !== null ? Math.round(h.net_tx_kbps) : '-';
                set('kpiNet', `${rx} / ${tx} kbps`);
                set('kpiLastSeen', `ล่าสุด: ${h.last_seen_thai}`);
            }
        } catch (e) { /* ignore transient polling error */ }
    }

    document.querySelectorAll('.btn-range').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.btn-range').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentRange = btn.dataset.range;
            fetchMetrics();
        });
    });

    const btnLive = document.getElementById('btnToggleLive');
    const liveLabel = document.getElementById('liveLabel');
    btnLive?.addEventListener('click', () => {
        liveEnabled = !liveEnabled;
        btnLive.classList.toggle('active', liveEnabled);
        btnLive.classList.toggle('btn-outline-success', liveEnabled);
        btnLive.classList.toggle('btn-outline-secondary', !liveEnabled);
        if (liveLabel) liveLabel.textContent = liveEnabled ? 'Live (3s)' : 'Live ปิด';
        if (liveEnabled) fetchMetrics();
    });
    document.getElementById('btnRefreshNow')?.addEventListener('click', fetchMetrics);
    fetchMetrics(); // แจ้ง server ทันทีว่ามีคนเปิดดูอยู่ (เปิด Live Watch)
    setInterval(() => { if (liveEnabled && !document.hidden) fetchMetrics(); }, 3000);

    // Auto-open Edit modal when navigating from card quick menu (#edit)
    if (window.location.hash === '#edit' && document.getElementById('editHostModal')) {
        new bootstrap.Modal(document.getElementById('editHostModal')).show();
    }

    // Edit Host (Super Admin)
    const frmEditHost = document.getElementById('frmEditHost');
    if (frmEditHost) {
        frmEditHost.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(frmEditHost);
            fd.append('_method', 'PUT');
            const r = await fetch("{{ route('admin.servers.update', $host) }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd
            });
            const data = await r.json();
            if (r.ok && data.ok) {
                await Swal.fire({ icon: 'success', title: data.message, timer: 1200, showConfirmButton: false });
                window.location.reload();
            } else {
                const msg = data.message || Object.values(data.errors || {})[0]?.[0] || 'บันทึกไม่สำเร็จ';
                Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: msg });
            }
        });
    }
})();
</script>
@endpush
