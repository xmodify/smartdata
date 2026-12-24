{{--
    แท็บ "ย้อนหลัง" ของหน้า Server Monitor (เจาะลึก ปีงบ → เดือน → วัน)
    - เลือกปีงบ → แสดงรายเดือน (ต.ค.–ก.ย.) · เลือกเดือน → แสดงรายวัน · เลือกวัน → แสดงรายชั่วโมง
    - ข้อมูลจาก route admin.servers.history-summary (ServerMonitorHistoryService::summary)
    - รายละเอียด: docs/server_monitor/design.md
--}}
<div class="srv-detail-card mb-3">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
        <div class="row g-2 srv-his-filters flex-grow-1" style="max-width: 720px;">
            <div class="col-12 col-sm-4">
                <label class="form-label small fw-semibold mb-1">ปีงบประมาณ</label>
                <select class="form-select form-select-sm" id="hisFy">
                    @foreach($fiscalYears as $fy)
                        <option value="{{ $fy }}" @selected($fy === $currentFiscalYear)>ปีงบ {{ $fy }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-sm-4">
                <label class="form-label small fw-semibold mb-1">เดือน</label>
                <select class="form-select form-select-sm" id="hisMonth"></select>
            </div>
            <div class="col-6 col-sm-4">
                <label class="form-label small fw-semibold mb-1">วัน</label>
                <select class="form-select form-select-sm" id="hisDay" disabled></select>
            </div>
        </div>
        <nav aria-label="breadcrumb" class="srv-his-bc">
            <ol class="breadcrumb mb-0 small" id="hisBreadcrumb"></ol>
        </nav>
    </div>
</div>

<div class="row g-2 g-md-3 mb-3" id="hisCards">
    <div class="col-6 col-md-4 col-xl">
        <div class="srv-detail-card h-100">
            <div class="small text-muted">Online (Uptime)</div>
            <div class="fs-4 fw-bold" id="hisUptime">-</div>
            <div class="small text-muted" id="hisAlertCount">Alert: -</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="srv-detail-card h-100">
            <div class="small text-muted">CPU เฉลี่ย / สูงสุด</div>
            <div class="fs-4 fw-bold" id="hisCpu">-</div>
            <div class="small text-muted" id="hisCpuAt">&nbsp;</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="srv-detail-card h-100">
            <div class="small text-muted">RAM เฉลี่ย / สูงสุด</div>
            <div class="fs-4 fw-bold" id="hisMem">-</div>
            <div class="small text-muted" id="hisMemAt">&nbsp;</div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="srv-detail-card h-100">
            <div class="small text-muted">Disk โตในช่วงนี้</div>
            <div class="fs-4 fw-bold" id="hisDiskGrowth">-</div>
            <div class="small text-muted">รวมทุก mount</div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl">
        <div class="srv-detail-card h-100">
            <div class="small text-muted">คาดว่า Disk เต็มใน</div>
            <div class="fs-4 fw-bold" id="hisDiskDays">-</div>
            <div class="small text-muted">จากแนวโน้ม 30 วันล่าสุด</div>
        </div>
    </div>
</div>

<div class="srv-detail-card mb-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <div>
            <h6 class="fw-bold mb-0" id="hisTitle"><i class="fas fa-chart-column text-primary me-1"></i>กำลังโหลด...</h6>
            <div class="small text-muted" id="hisHint">คลิกจุดบนกราฟหรือแถวในตารางเพื่อดูละเอียดลงไปอีกชั้น</div>
        </div>
    </div>
    @include('admin.servers._chart_series_toggle', ['id' => 'hisSeriesToggle'])
    <div style="position:relative;height:280px;">
        <canvas id="hisChart"></canvas>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3" style="border-radius: 15px;">
    <div class="card-header bg-light py-3 border-0" style="border-radius: 16px 16px 0 0;">
        <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-table me-2"></i><span id="hisTableTitle">ตารางสรุป</span></h6>
    </div>
    <div class="card-body p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="hisTable" style="width: 100%">
                <thead>
                    <tr>
                        <th id="hisUnitHead">ช่วงเวลา</th>
                        <th class="text-end">CPU เฉลี่ย</th>
                        <th class="text-end">CPU สูงสุด</th>
                        <th class="text-end">RAM เฉลี่ย</th>
                        <th class="text-end">RAM สูงสุด</th>
                        <th class="text-end">Disk ทำงาน เฉลี่ย / สูงสุด</th>
                        <th class="text-end">พื้นที่ Disk สูงสุด</th>
                        <th class="text-end">RX / TX เฉลี่ย (kbps)</th>
                        <th class="text-end">Online</th>
                        <th class="text-end">Alert</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12" id="hisDiskCol">
        <div class="srv-detail-card h-100">
            <h6 class="fw-bold mb-3"><i class="fas fa-hard-drive text-warning me-1"></i>Disk แยก Mount ในช่วงที่เลือก</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Mount</th>
                            <th class="text-end">ขนาด</th>
                            <th class="text-end">ใช้ ต้นช่วง</th>
                            <th class="text-end">ใช้ ปลายช่วง</th>
                            <th class="text-end">โตขึ้น</th>
                            <th class="text-end">% ล่าสุด</th>
                            <th class="text-end">โต / วัน</th>
                            <th class="text-end">คาดว่าเต็มใน</th>
                        </tr>
                    </thead>
                    <tbody id="hisDiskBody"></tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 d-none" id="hisAlertCol">
        <div class="srv-detail-card h-100">
            <h6 class="fw-bold mb-3"><i class="fas fa-bell text-danger me-1"></i>Alert ที่เกิด/ค้างอยู่ในวันนี้</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>เริ่ม</th><th>ปิด</th><th>ระดับ</th><th>เรื่อง</th><th>สถานะ</th></tr></thead>
                    <tbody id="hisAlertBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const url = @json(route('admin.servers.history-summary', $host));
    const hostName = @json($host->name);
    const thMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    const todayStr = @json(now()->toDateString());
    const selFy = document.getElementById('hisFy');
    const selMonth = document.getElementById('hisMonth');
    const selDay = document.getElementById('hisDay');
    let loaded = false;
    let chart = null;
    let dt = null;
    let currentRows = [];

    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const pct = v => (v === null || v === undefined) ? '-' : Number(v).toFixed(1) + '%';
    const num = (v, d = 0) => (v === null || v === undefined) ? '-' : Number(v).toLocaleString('th-TH', { minimumFractionDigits: d, maximumFractionDigits: d });
    const gb = v => (v === null || v === undefined) ? '-' : num(v, 1) + ' GB';

    // เดือนในปีงบ (ต.ค. ปีก่อน → ก.ย.) ไม่เกินเดือนปัจจุบัน
    function fillMonths(by) {
        const ceEnd = by - 543;
        const opts = ['<option value="">ทั้งปีงบ</option>'];
        for (let i = 0; i < 12; i++) {
            const m = ((9 + i) % 12) + 1;
            const y = m >= 10 ? ceEnd - 1 : ceEnd;
            const ym = `${y}-${String(m).padStart(2, '0')}`;
            if (ym > todayStr.slice(0, 7)) break;
            opts.push(`<option value="${ym}">${thMonths[m]} ${y + 543}</option>`);
        }
        selMonth.innerHTML = opts.join('');
    }

    function fillDays(ym) {
        if (!ym) {
            selDay.innerHTML = '<option value="">ทั้งเดือน</option>';
            selDay.disabled = true;
            return;
        }
        const [y, m] = ym.split('-').map(Number);
        const last = new Date(y, m, 0).getDate();
        const opts = ['<option value="">ทั้งเดือน</option>'];
        for (let d = 1; d <= last; d++) {
            const date = `${ym}-${String(d).padStart(2, '0')}`;
            if (date > todayStr) break;
            opts.push(`<option value="${date}">${sdDateThai(date)}</option>`);
        }
        selDay.innerHTML = opts.join('');
        selDay.disabled = false;
    }

    async function load(params) {
        const qs = new URLSearchParams(Object.entries(params).filter(([, v]) => v !== null && v !== undefined && v !== ''));
        document.getElementById('hisTitle').innerHTML = '<i class="fas fa-spinner fa-spin text-primary me-1"></i>กำลังโหลด...';
        try {
            const r = await fetch(url + '?' + qs.toString(), { headers: { 'Accept': 'application/json' } });
            const data = await r.json();
            if (!r.ok || !data.ok) throw new Error(data.message || 'โหลดข้อมูลไม่สำเร็จ');
            syncFilters(data.selected);
            render(data);
        } catch (e) {
            document.getElementById('hisTitle').innerHTML = '<i class="fas fa-triangle-exclamation text-danger me-1"></i>' + esc(e.message);
        }
    }

    function syncFilters(sel) {
        if (String(selFy.value) !== String(sel.by)) {
            if (![...selFy.options].some(o => o.value === String(sel.by))) {
                selFy.insertAdjacentHTML('beforeend', `<option value="${sel.by}">ปีงบ ${sel.by}</option>`);
            }
            selFy.value = String(sel.by);
        }
        fillMonths(Number(sel.by));
        selMonth.value = sel.ym || '';
        fillDays(sel.ym);
        selDay.value = sel.date || '';
    }

    function drill(d) {
        if (!d) return;
        if (d.level === 'year') load({ level: 'year', by: d.by });
        else if (d.level === 'month') load({ level: 'month', ym: d.ym });
        else if (d.level === 'day') load({ level: 'day', date: d.date });
    }

    function render(data) {
        currentRows = data.rows || [];
        document.getElementById('hisTitle').innerHTML = '<i class="fas fa-chart-column text-primary me-1"></i>' + esc(data.title);
        document.getElementById('hisHint').textContent = data.level === 'day'
            ? 'ค่าเฉลี่ยและค่าสูงสุดของแต่ละชั่วโมง'
            : 'คลิกจุดบนกราฟหรือแถวในตารางเพื่อดูละเอียดลงไปอีกชั้น';
        document.getElementById('hisTableTitle').textContent = data.title;
        document.getElementById('hisUnitHead').textContent = data.unit_label;

        // breadcrumb
        const bc = document.getElementById('hisBreadcrumb');
        bc.innerHTML = (data.breadcrumb || []).map((b, i, arr) => i === arr.length - 1
            ? `<li class="breadcrumb-item active fw-semibold">${esc(b.label)}</li>`
            : `<li class="breadcrumb-item"><a data-idx="${i}">${esc(b.label)}</a></li>`).join('');
        bc.querySelectorAll('a[data-idx]').forEach(a => a.addEventListener('click', () => drill(data.breadcrumb[a.dataset.idx])));

        // cards
        const c = data.cards || {};
        const set = (id, html) => { document.getElementById(id).innerHTML = html; };
        set('hisUptime', c.uptime_percent !== null && c.uptime_percent !== undefined ? Number(c.uptime_percent).toFixed(2) + '%' : '-');
        set('hisAlertCount', 'Alert: ' + num(c.alert_count) + ' ครั้ง');
        set('hisCpu', c.cpu_avg !== null && c.cpu_avg !== undefined ? `${pct(c.cpu_avg)} / ${pct(c.cpu_max)}` : '-');
        set('hisCpuAt', c.cpu_max_at ? 'สูงสุด: ' + esc(sdDateThai(c.cpu_max_at)) : '&nbsp;');
        set('hisMem', c.mem_avg !== null && c.mem_avg !== undefined ? `${pct(c.mem_avg)} / ${pct(c.mem_max)}` : '-');
        set('hisMemAt', c.mem_max_at ? 'สูงสุด: ' + esc(sdDateThai(c.mem_max_at)) : '&nbsp;');
        set('hisDiskGrowth', c.disk_growth_gb !== null && c.disk_growth_gb !== undefined ? (c.disk_growth_gb >= 0 ? '+' : '') + num(c.disk_growth_gb, 1) + ' GB' : '-');
        set('hisDiskDays', c.disk_days_left !== null && c.disk_days_left !== undefined
            ? `<span class="${c.disk_days_left < 14 ? 'text-danger' : ''}">${num(c.disk_days_left)} วัน</span>`
            : '<span class="text-muted fs-6 fw-normal">ไม่โต / ข้อมูลยังไม่พอ</span>');

        renderChart(data);
        renderTable(data);
        renderDisks(data.disks || []);
        renderAlerts(data);
    }

    function renderChart(data) {
        const rows = currentRows;
        const val = (r, k) => r.has_data ? r[k] : null;
        // แบบ Task Manager: CPU / Memory / Disk (เวลาที่ทำงาน) / Network (RX+TX, แกนขวา) — ค่าเฉลี่ยของแต่ละช่วง (ค่าสูงสุดดูในตาราง)
        const net = r => r.has_data && (r.rx_avg !== null || r.tx_avg !== null) ? Number(r.rx_avg || 0) + Number(r.tx_avg || 0) : null;
        const datasets = [
            { label: 'CPU %', data: rows.map(r => val(r, 'cpu_avg')), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.08)', fill: true, tension: 0.25 },
            { label: 'Memory %', data: rows.map(r => val(r, 'mem_avg')), borderColor: '#16a34a', fill: false, tension: 0.25 },
            { label: 'Disk %', data: rows.map(r => val(r, 'io_busy_avg')), borderColor: '#9333ea', fill: false, tension: 0.25 },
            { label: 'Network (kbps)', data: rows.map(net), yAxisID: 'yNet', borderColor: '#ea580c', fill: false, tension: 0.25 },
        ];
        const labels = rows.map(r => data.level === 'day' ? r.label.slice(0, 5) : r.label);
        if (!chart) {
            chart = new Chart(document.getElementById('hisChart').getContext('2d'), {
                type: 'line',
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    elements: { point: { radius: 3, hoverRadius: 5 } },
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => `${c.dataset.label} (เฉลี่ย): ${c.parsed.y === null ? '-' : Number(c.parsed.y).toFixed(1)}${c.dataset.yAxisID === 'yNet' ? ' kbps' : '%'}` } } },
                    scales: {
                        y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } },
                        yNet: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, ticks: { callback: v => v + ' kbps' } }
                    },
                    onClick: (evt, els) => {
                        const pts = chart.getElementsAtEventForMode(evt, 'index', { intersect: false }, true);
                        if (pts.length) drill(currentRows[pts[0].index]?.drill);
                    },
                    onHover: (evt, els) => {
                        const pts = chart.getElementsAtEventForMode(evt, 'index', { intersect: false }, true);
                        evt.native.target.style.cursor = pts.length && currentRows[pts[0].index]?.drill ? 'pointer' : 'default';
                    },
                }
            });
            window.srvBindSeriesToggle?.(chart, 'hisSeriesToggle', 'srvMon.series.history');
        } else {
            chart.data.labels = labels;
            chart.data.datasets.forEach((ds, i) => { ds.data = datasets[i].data; });
            chart.update();
        }
    }

    function renderTable(data) {
        if (dt) { dt.destroy(); dt = null; }
        const tbody = document.querySelector('#hisTable tbody');
        tbody.innerHTML = currentRows.map((r, i) => {
            const rxtx = r.has_data && (r.rx_avg !== null || r.tx_avg !== null) ? `${num(r.rx_avg)} / ${num(r.tx_avg)}` : '-';
            return `<tr data-idx="${i}" class="${r.drill ? 'srv-his-row-drill' : ''}">
                <td data-order="${esc(r.sort)}" class="fw-semibold text-nowrap">${esc(r.label)}${r.drill ? ' <i class="fas fa-chevron-right text-muted small ms-1"></i>' : ''}</td>
                <td class="text-end" data-order="${r.has_data ? r.cpu_avg : -1}">${r.has_data ? pct(r.cpu_avg) : '-'}</td>
                <td class="text-end ${r.has_data && r.cpu_max >= 90 ? 'text-danger fw-bold' : ''}" data-order="${r.has_data ? r.cpu_max : -1}">${r.has_data ? pct(r.cpu_max) : '-'}</td>
                <td class="text-end" data-order="${r.has_data ? r.mem_avg : -1}">${r.has_data ? pct(r.mem_avg) : '-'}</td>
                <td class="text-end ${r.has_data && r.mem_max >= 90 ? 'text-danger fw-bold' : ''}" data-order="${r.has_data ? r.mem_max : -1}">${r.has_data ? pct(r.mem_max) : '-'}</td>
                <td class="text-end ${r.has_data && r.io_busy_max >= 90 ? 'text-danger fw-bold' : ''}" data-order="${r.has_data && r.io_busy_avg !== null ? r.io_busy_avg : -1}">${r.has_data && r.io_busy_avg !== null ? `${pct(r.io_busy_avg)} / ${pct(r.io_busy_max)}` : '-'}</td>
                <td class="text-end ${r.has_data && r.disk_max >= 85 ? 'text-danger fw-bold' : ''}" data-order="${r.has_data ? r.disk_max : -1}">${r.has_data ? pct(r.disk_max) : '-'}</td>
                <td class="text-end">${rxtx}</td>
                <td class="text-end ${r.has_data && r.uptime_percent !== null && r.uptime_percent < 99 ? 'text-warning-emphasis fw-bold' : ''}" data-order="${r.has_data && r.uptime_percent !== null ? r.uptime_percent : -1}">${r.has_data && r.uptime_percent !== null ? Number(r.uptime_percent).toFixed(2) + '%' : '-'}</td>
                <td class="text-end" data-order="${r.has_data ? r.alert_count : -1}">${r.has_data ? num(r.alert_count) : '-'}</td>
            </tr>`;
        }).join('');

        if (window.jQuery && jQuery.fn.DataTable) {
            dt = jQuery('#hisTable').DataTable({
                dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                    className: 'btn btn-success',
                    title: `Server Monitor ${hostName} - ${data.period_label}`,
                    messageTop: data.title
                }],
                language: {
                    search: "ค้นหา:",
                    lengthMenu: "แสดง _MENU_ รายการ",
                    info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                    infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
                    zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา",
                    emptyTable: "ไม่มีข้อมูล",
                    paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
                },
                order: [[0, 'asc']],
                pageLength: data.level === 'year' ? 12 : (data.level === 'day' ? 25 : 31),
                lengthMenu: [[12, 25, 31, 50, -1], [12, 25, 31, 50, 'ทั้งหมด']],
                responsive: true
            });
        }
    }

    document.querySelector('#hisTable tbody').addEventListener('click', (e) => {
        const tr = e.target.closest('tr[data-idx]');
        if (tr) drill(currentRows[Number(tr.dataset.idx)]?.drill);
    });

    function renderDisks(disks) {
        const body = document.getElementById('hisDiskBody');
        if (!disks.length) {
            body.innerHTML = '<tr><td colspan="8" class="text-center text-muted small py-3">ยังไม่มีข้อมูล Disk ในช่วงนี้</td></tr>';
            return;
        }
        body.innerHTML = disks.map(d => `<tr>
            <td class="font-monospace small fw-semibold">${esc(d.mount)}</td>
            <td class="text-end small">${gb(d.total_gb)}</td>
            <td class="text-end small">${gb(d.used_start_gb)}</td>
            <td class="text-end small">${gb(d.used_end_gb)}</td>
            <td class="text-end small fw-semibold ${d.growth_gb > 0 ? 'text-danger' : ''}">${d.growth_gb === null ? '-' : (d.growth_gb >= 0 ? '+' : '') + num(d.growth_gb, 1) + ' GB'}</td>
            <td class="text-end fw-bold ${d.used_percent >= 85 ? 'text-danger' : 'text-success'}">${pct(d.used_percent)}</td>
            <td class="text-end small">${d.growth_gb_per_day === null ? '-' : num(d.growth_gb_per_day, 2) + ' GB'}</td>
            <td class="text-end small">${d.days_left === null ? '<span class="text-muted">-</span>' : `<span class="${d.days_left < 14 ? 'text-danger fw-bold' : ''}">${num(d.days_left)} วัน</span>`}</td>
        </tr>`).join('');
    }

    function renderAlerts(data) {
        const isDay = data.level === 'day';
        document.getElementById('hisAlertCol').classList.toggle('d-none', !isDay);
        document.getElementById('hisDiskCol').classList.toggle('col-xl-6', isDay);
        document.getElementById('hisAlertCol').classList.toggle('col-xl-6', isDay);
        if (!isDay) return;
        const sevCls = { critical: 'bg-danger-subtle text-danger', high: 'bg-danger-subtle text-danger', warning: 'bg-warning-subtle text-warning-emphasis' };
        const stLbl = { open: 'เปิดอยู่', acknowledged: 'รับทราบแล้ว', resolved: 'ปิดแล้ว' };
        const body = document.getElementById('hisAlertBody');
        body.innerHTML = data.alerts.length ? data.alerts.map(a => `<tr>
            <td class="small text-nowrap">${esc(sdDateThai(a.first_triggered_at))}</td>
            <td class="small text-nowrap">${esc(sdDateThai(a.resolved_at))}</td>
            <td><span class="badge ${sevCls[a.severity] || 'bg-secondary-subtle text-secondary'}">${esc(String(a.severity).toUpperCase())}</span></td>
            <td class="small">${esc(a.title)}</td>
            <td class="small">${esc(stLbl[a.status] || a.status)}</td>
        </tr>`).join('') : '<tr><td colspan="5" class="text-center text-muted small py-3">ไม่มี Alert ในวันนี้</td></tr>';
    }

    selFy.addEventListener('change', () => load({ level: 'year', by: selFy.value }));
    selMonth.addEventListener('change', () => selMonth.value
        ? load({ level: 'month', ym: selMonth.value })
        : load({ level: 'year', by: selFy.value }));
    selDay.addEventListener('change', () => selDay.value
        ? load({ level: 'day', date: selDay.value })
        : load({ level: 'month', ym: selMonth.value }));

    // โหลดครั้งแรกเมื่อเปิดแท็บ "ย้อนหลัง" (ไม่โหลดตอนเปิดหน้า)
    document.getElementById('tabHistoryBtn')?.addEventListener('shown.bs.tab', () => {
        if (!loaded) {
            loaded = true;
            load({ level: 'year', by: selFy.value });
        } else if (dt) {
            dt.columns.adjust();
        }
    });
});
</script>
@endpush
