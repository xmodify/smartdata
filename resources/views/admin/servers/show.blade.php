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
    .srv-tabs .nav-link { color: #475569; font-weight: 600; border-radius: 10px; }
    .srv-tabs .nav-link.active { background: #0f172a; color: #fff; }
    .srv-his-row-drill { cursor: pointer; }
    .srv-his-bc .breadcrumb-item a { text-decoration: none; cursor: pointer; }
    .srv-mini-stat .lbl { font-size: .78rem; color: #64748b; }
    .srv-mini-stat .val { font-size: 1.25rem; font-weight: 700; }
    @media (max-width: 575.98px) {
        .srv-his-filters select { font-size: 16px; }
    }
    .srv-series-toggle .form-check-input:checked { background-color: var(--c); border-color: var(--c); }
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
            <div class="d-flex align-items-center gap-2 flex-shrink-0 flex-wrap">
                <span class="small text-muted" id="lastUpdated" title="กราฟ/การ์ดค่าล่าสุดอัปเดตทุก 5 วินาที · การ์ดวันนี้/Services/Mount/Security Events ทุก 30 วินาที">อัปเดตอัตโนมัติ</span>
                <button type="button" class="btn btn-sm btn-outline-success active" id="btnToggleLive" title="ขอให้ Agent ส่งค่าสดทุก 5 วินาทีเข้า Cache (ไม่เขียนลง DB)">
                    <i class="fas fa-circle fa-2xs me-1" id="liveDot"></i><span id="liveLabel">Live (5s)</span>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshNow" title="รีเฟรชตอนนี้">
                    <i class="fas fa-rotate"></i>
                </button>
            </div>
        </div>
    </div>

    <ul class="nav nav-pills srv-tabs gap-2 mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tabCurrentBtn" data-bs-toggle="tab" data-bs-target="#tabCurrent" type="button" role="tab">
                <i class="fas fa-gauge-high me-1"></i>ปัจจุบัน (วันนี้)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tabHistoryBtn" data-bs-toggle="tab" data-bs-target="#tabHistory" type="button" role="tab">
                <i class="fas fa-clock-rotate-left me-1"></i>ย้อนหลัง
            </button>
        </li>
    </ul>

    <div class="tab-content">
    <div class="tab-pane fade show active" id="tabCurrent" role="tabpanel">
    {{-- Current Metrics --}}
    @php
        $fmtMbs = fn ($v) => $v === null ? '-' : number_format((float) $v, ((float) $v) < 10 ? 1 : 0);
    @endphp
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="srv-detail-card h-100">
                <div class="small text-muted">CPU ล่าสุด</div>
                <div class="fs-3 fw-bold" id="kpiCpu">{{ number_format((float)($m['cpu_percent'] ?? 0), 1) }}%</div>
                <div class="small text-muted" id="kpiLoad">Load: {{ $m['load_1m'] ?? '-' }} / {{ $m['load_5m'] ?? '-' }} / {{ $m['load_15m'] ?? '-' }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card h-100">
                <div class="small text-muted">RAM ล่าสุด</div>
                <div class="fs-3 fw-bold" id="kpiMem">{{ number_format((float)($m['mem_percent'] ?? 0), 1) }}%</div>
                <div class="small text-muted" id="kpiMemSub">{{ number_format(($m['mem_used_mb'] ?? 0)/1024, 1) }} / {{ number_format(($m['mem_total_mb'] ?? 0)/1024, 1) }} GB · Swap: {{ isset($m['swap_percent']) ? number_format((float)$m['swap_percent'], 1).'%' : '-' }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card h-100" title="เวลาที่ Disk ทำงาน (เหมือนคอลัมน์ Disk ใน Task Manager) — ต้องใช้ Agent v1.3.0 ขึ้นไป">
                <div class="small text-muted">Disk ล่าสุด (ทำงาน)</div>
                <div class="fs-3 fw-bold" id="kpiIo">{{ isset($m['disk_busy_percent']) ? number_format((float)$m['disk_busy_percent'], 1).'%' : '-' }}</div>
                <div class="small text-muted" id="kpiIoSub">
                    @if(isset($m['disk_busy_percent']))
                        อ่าน {{ $fmtMbs($m['disk_read_mbs'] ?? null) }} · เขียน {{ $fmtMbs($m['disk_write_mbs'] ?? null) }} MB/s
                    @else
                        ต้องอัปเดต Agent เป็น v1.3.0
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="srv-detail-card h-100">
                <div class="small text-muted">Network RX / TX</div>
                <div class="fs-5 fw-bold mt-1" id="kpiNet">{{ isset($m['net_rx_kbps']) ? number_format((float)$m['net_rx_kbps'], 0) : '-' }} / {{ isset($m['net_tx_kbps']) ? number_format((float)$m['net_tx_kbps'], 0) : '-' }} kbps</div>
                <div class="small text-muted" id="kpiLastSeen">ล่าสุด: {{ $host->last_seen_at ? DateThai($host->last_seen_at->format('Y-m-d H:i:s')) : '-' }}</div>
            </div>
        </div>
    </div>

    {{-- สรุปวันนี้ (จาก server_metric_hourly) --}}
    <div id="todayCardWrap">
        @include('admin.servers._today_card')
    </div>

    {{-- Chart --}}
    <div class="srv-detail-card mb-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0"><i class="fas fa-chart-line text-primary me-1"></i>กราฟประสิทธิภาพ</h6>
                <div class="small text-muted" id="chartHint"><strong>Live</strong> ทุก 5 วินาที · 15/30 นาที/1 ชม. ทุก 1 นาที (อ่านจาก Cache ไม่เขียน DB) · ดูย้อนหลังที่แท็บ "ย้อนหลัง"</div>
            </div>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-success btn-range active" data-range="live"><i class="fas fa-bolt me-1"></i>Live</button>
                @foreach(['15m' => '15 นาที', '30m' => '30 นาที', '1h' => '1 ชม.'] as $rk => $rl)
                    <button type="button" class="btn btn-outline-dark btn-range" data-range="{{ $rk }}">{{ $rl }}</button>
                @endforeach
            </div>
        </div>
        @include('admin.servers._chart_series_toggle', ['id' => 'curSeriesToggle'])
        <div style="position:relative;height:280px;">
            <canvas id="hostMetricsChart"></canvas>
        </div>
    </div>

    {{-- Top 10 Processes (Task Manager / htop Read-only) --}}
    <div class="srv-detail-card mb-3" id="topProcessesCard">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h6 class="fw-bold mb-0"><i class="fas fa-microchip text-info me-1"></i>Top 10 Processes (Task Manager / htop · Read-only)</h6>
            <span class="small text-muted">กดหัวตารางเพื่อเรียง Top 10 (RAM/CPU จริงต้อง Agent v1.3.1+) · พักใน Cache ไม่ลง DB</span>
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
                        <th class="text-end user-select-none proc-sort" style="width:120px;cursor:pointer;" data-sort="disk_mbs" title="อ่าน+เขียน (MB/s) — Agent v1.3.0+">Disk (MB/s) <span class="sort-ind text-muted"></span></th>
                    </tr>
                </thead>
                <tbody id="topProcessesBody">
                    <tr><td colspan="6" class="text-center text-muted small py-3">รอข้อมูลจาก Agent ในโหมด Live (ส่งทุก 5 วินาทีเมื่อเปิดหน้านี้)</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div id="svcDiskWrap">
        @include('admin.servers._services_disks')
    </div>

    {{-- Security Events --}}
    <div id="secEventsWrap">
        @include('admin.servers._security_events')
    </div>
    </div>{{-- /tabCurrent --}}

    <div class="tab-pane fade" id="tabHistory" role="tabpanel">
        @include('admin.servers._tab_history')
    </div>
    </div>{{-- /tab-content --}}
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
// Checkbox เลือกเส้นกราฟ (ใช้ทั้งแท็บปัจจุบันและย้อนหลัง) — จำค่าที่เลือกไว้ใน localStorage
window.srvBindSeriesToggle = function (chart, boxId, storeKey) {
    const box = document.getElementById(boxId);
    if (!box || !chart) return;
    const inputs = [...box.querySelectorAll('input[data-series]')];
    let saved = null;
    try { saved = JSON.parse(localStorage.getItem(storeKey) || 'null'); } catch (e) { saved = null; }
    const apply = () => {
        const vis = [];
        inputs.forEach(cb => {
            const i = Number(cb.dataset.series);
            vis[i] = cb.checked;
            if (chart.data.datasets[i]) chart.setDatasetVisibility(i, cb.checked);
        });
        if (chart.options.scales?.yNet) chart.options.scales.yNet.display = !!vis[3]; // ซ่อนแกน kbps เมื่อไม่แสดง Network
        chart.update('none');
        try { localStorage.setItem(storeKey, JSON.stringify(vis)); } catch (e) { /* ignore */ }
    };
    inputs.forEach(cb => {
        const i = Number(cb.dataset.series);
        if (Array.isArray(saved) && typeof saved[i] === 'boolean') cb.checked = saved[i];
        cb.addEventListener('change', apply);
    });
    apply();
};

(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const initialPoints = @json($snapshots);
    const ctx = document.getElementById('hostMetricsChart').getContext('2d');

    // กราฟแบบ Task Manager: CPU / Memory / Disk (เวลาที่ทำงาน) / Network (RX+TX, แกนขวา)
    const netKbps = p => (p.rx === null || p.rx === undefined) && (p.tx === null || p.tx === undefined) ? null : (Number(p.rx || 0) + Number(p.tx || 0));
    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: initialPoints.map(p => p.label),
            datasets: [
                { label: 'CPU %', data: initialPoints.map(p => p.cpu), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.08)', tension: 0.25, fill: true, pointRadius: 0 },
                { label: 'Memory %', data: initialPoints.map(p => p.mem), borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.06)', tension: 0.25, fill: false, pointRadius: 0 },
                { label: 'Disk %', data: initialPoints.map(p => p.io ?? null), borderColor: '#9333ea', backgroundColor: 'rgba(147,51,234,0.06)', tension: 0.25, fill: false, pointRadius: 0 },
                { label: 'Network (kbps)', data: initialPoints.map(netKbps), yAxisID: 'yNet', borderColor: '#ea580c', backgroundColor: 'rgba(234,88,12,0.06)', tension: 0.25, fill: false, pointRadius: 0 },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => `${c.dataset.label}: ${c.parsed.y === null ? '-' : Number(c.parsed.y).toFixed(1)}${c.dataset.yAxisID === 'yNet' ? ' kbps' : '%'}` } } },
            scales: {
                y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } },
                yNet: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, ticks: { callback: v => v + ' kbps' } }
            }
        }
    });

    window.srvBindSeriesToggle(chart, 'curSeriesToggle', 'srvMon.series.current');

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
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted small py-3">รอข้อมูลจาก Agent ในโหมด Live (ส่งทุก 5 วินาทีเมื่อเปิดหน้านี้)</td></tr>';
            return;
        }
        const sorted = lastProcs.slice().sort((a, b) => {
            const va = a[procSortKey] ?? (procSortKey === 'name' ? '' : -1);
            const vb = b[procSortKey] ?? (procSortKey === 'name' ? '' : -1);
            const cmp = procSortKey === 'name'
                ? String(va).localeCompare(String(vb))
                : Number(va) - Number(vb);
            return procSortDir === 'asc' ? cmp : -cmp;
        });
        tbody.innerHTML = sorted.slice(0, 10).map(p => `
            <tr>
                <td class="font-monospace small text-muted">${escHtml(p.pid)}</td>
                <td class="small fw-semibold">${escHtml(p.name)}</td>
                <td class="text-end small ${p.cpu_percent >= 50 ? 'text-danger fw-bold' : ''}">${Number(p.cpu_percent || 0).toFixed(1)}%</td>
                <td class="text-end small">${Number(p.mem_mb || 0).toFixed(1)}</td>
                <td class="text-end small ${p.mem_percent >= 25 ? 'text-warning fw-bold' : ''}">${Number(p.mem_percent || 0).toFixed(1)}%</td>
                <td class="text-end small ${p.disk_mbs >= 10 ? 'text-danger fw-bold' : ''}">${p.disk_mbs === null || p.disk_mbs === undefined ? '-' : Number(p.disk_mbs).toFixed(1)}</td>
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

    let lastFetchAt = 0;
    let lastPanelsAt = Date.now(); // ตอนเปิดหน้า panels มาจาก Blade แล้ว
    async function fetchMetrics(forcePanels = false) {
        lastFetchAt = Date.now();
        // การ์ด "วันนี้" / Services / Mount เปลี่ยนช้า → ขอ HTML ใหม่ทุก 30 วิ
        const wantPanels = forcePanels === true || Date.now() - lastPanelsAt >= 30000;
        if (wantPanels) lastPanelsAt = Date.now();
        try {
            const liveParam = liveEnabled ? '&live=1' : '';
            const r = await fetch("{{ route('admin.servers.metrics', $host) }}?range=" + currentRange + liveParam + (wantPanels ? '&panels=1' : ''), { headers: { 'Accept': 'application/json' } });
            if (!r.ok) return;
            const data = await r.json();
            if (!data.ok) return;
            chart.data.labels = data.points.map(p => p.label);
            chart.data.datasets[0].data = data.points.map(p => p.cpu);
            chart.data.datasets[1].data = data.points.map(p => p.mem);
            chart.data.datasets[2].data = data.points.map(p => p.io ?? null);
            chart.data.datasets[3].data = data.points.map(netKbps);
            chart.update('none');

            renderProcesses(data.top_processes);

            if (data.panels) {
                const tw = document.getElementById('todayCardWrap');
                const sw = document.getElementById('svcDiskWrap');
                if (tw) tw.innerHTML = data.panels.today;
                if (sw) sw.innerHTML = data.panels.services_disks;
                const ew = document.getElementById('secEventsWrap');
                if (ew) ew.innerHTML = data.panels.security_events;
            }
            const upd = document.getElementById('lastUpdated');
            if (upd && data.server_time) upd.textContent = 'อัปเดตอัตโนมัติ · ล่าสุด ' + data.server_time + ' น.';

            if (data.host) {
                const h = data.host;
                const set = (id, txt) => { const el = document.getElementById(id); if (el) el.textContent = txt; };
                set('kpiCpu', h.cpu.toFixed(1) + '%');
                set('kpiLoad', `Load: ${h.load_1m} / ${h.load_5m} / ${h.load_15m}`);
                set('kpiMem', h.mem.toFixed(1) + '%');
                set('kpiMemSub', `${h.mem_used_gb.toFixed(1)} / ${h.mem_total_gb.toFixed(1)} GB · Swap: ${h.swap_percent}`);
                const mbs = v => v === null || v === undefined ? '-' : Number(v).toFixed(Number(v) < 10 ? 1 : 0);
                if (h.disk_busy_percent !== null && h.disk_busy_percent !== undefined) {
                    set('kpiIo', Number(h.disk_busy_percent).toFixed(1) + '%');
                    set('kpiIoSub', `อ่าน ${mbs(h.disk_read_mbs)} · เขียน ${mbs(h.disk_write_mbs)} MB/s`);
                }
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
        if (liveLabel) liveLabel.textContent = liveEnabled ? 'Live (5s)' : 'Live ปิด';
        if (liveEnabled) fetchMetrics();
    });
    document.getElementById('btnRefreshNow')?.addEventListener('click', () => fetchMetrics(true));
    fetchMetrics(); // แจ้ง server ทันทีว่ามีคนเปิดดูอยู่ (เปิด Live Watch)
    // Live polling ทำงานเฉพาะตอนอยู่แท็บ "ปัจจุบัน" — สลับไปแท็บย้อนหลัง Live Watch หมดอายุเอง (30 วิ) Agent กลับไปส่งทุก 60 วิ
    let currentTabActive = true;
    document.getElementById('tabCurrentBtn')?.addEventListener('shown.bs.tab', () => { currentTabActive = true; fetchMetrics(); });
    document.getElementById('tabCurrentBtn')?.addEventListener('hidden.bs.tab', () => { currentTabActive = false; });
    setInterval(() => {
        if (!currentTabActive || document.hidden) return;
        // Live เปิด + ดูช่วง Live → ทุก 5 วิ (ตรงกับ ServerMonitorService::LIVE_INTERVAL_SEC) · กรณีอื่น (15/30/60 นาที หรือปิด Live) → ทุก 30 วิ
        if ((currentRange === 'live' && liveEnabled) || Date.now() - lastFetchAt >= 30000) fetchMetrics();
    }, {{ \App\Services\ServerMonitor\ServerMonitorService::LIVE_INTERVAL_SEC * 1000 }});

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
