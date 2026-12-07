{{-- เทมเพลตมาตรฐาน 3 ชั้นสำหรับรายงานตัวชี้วัดยุทธศาสตร์ HOSxP: การ์ดสรุป (A/B/ผล/กลุ่มเสี่ยง) → กราฟแนวโน้ม+แยกกลุ่ม → ตารางรายชื่อ DataTables + Excel --}}
@extends('layouts.app')

@section('title', 'SmartData | ' . $title)

@section('topbar_actions')
    <a href="{{ route($backRoute) }}" class="btn btn-light btn-sm fw-bold shadow-sm"
       style="border-radius: 10px; padding: 5px 15px; color: {{ $accent }};">
        <i class="fas fa-chevron-left me-1"></i> ย้อนกลับ
    </a>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
    <style>
        .hkpi-header { background:#fff; border-radius:16px; padding:1rem 1.25rem; box-shadow:0 4px 16px rgba(15,23,42,.04); border:1px solid #edf2f7; margin-bottom:1rem; }
        .hkpi-icon { width:48px; height:48px; flex:0 0 48px; border-radius:14px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.3rem; background:{{ $accent }}; }
        .hkpi-controls { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; }
        .hkpi-date { width:155px; border-radius:8px; overflow:hidden; }
        .hkpi-budget { width:220px; border-radius:8px; overflow:hidden; }
        .hkpi-card { background:#fff; border:1px solid #edf2f7; border-radius:16px; padding:1rem 1.15rem; box-shadow:0 2px 10px rgba(15,23,42,.04); height:100%; }
        .hkpi-stat-val { font-size:1.75rem; font-weight:800; line-height:1.2; }
        .hkpi-chart-box { position:relative; height:270px; width:100%; }
        .flatpickr-today-button { padding:8px; text-align:center; border-top:1px solid #e6e6e6; cursor:pointer; font-weight:700; color:{{ $accent }}; background:#f8f9fa; }
        @media (max-width: 767.98px) {
            .hkpi-date, .hkpi-budget { width:100%; }
            .hkpi-controls { width:100%; }
        }
    </style>
@endpush

@section('content')
<div class="container-fluid py-3">
    {{-- Header + Filter --}}
    <div class="hkpi-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-start gap-3" style="min-width:0;">
            <div class="hkpi-icon"><i class="{{ $icon }}"></i></div>
            <div style="min-width:0;">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge rounded-pill text-white" style="background:{{ $spColor ?? $accent }}">{{ $spCode }}</span>
                    @if(!empty($isFocus))
                        <span class="badge rounded-pill text-bg-warning text-dark">★ เข็มมุ่ง 2570</span>
                    @endif
                    <h5 class="mb-0 fw-bold text-dark">{{ $title }}</h5>
                </div>
                <div class="small text-muted">{{ $subtitle }}</div>
                <div class="small fw-semibold mt-1" style="color:{{ $accent }};">
                    <i class="fas fa-calendar-alt me-1"></i>ข้อมูลระหว่างวันที่ {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }} (ปีงบประมาณ {{ $budget_year }})
                    @if(!empty($targetText))
                        <span class="badge text-bg-light border text-dark ms-1">เกณฑ์เป้า {{ $targetText }}</span>
                    @endif
                </div>
            </div>
        </div>

        <form method="GET" action="" id="hkpiFilterForm" class="m-0 hkpi-controls">
            <div class="input-group input-group-sm shadow-sm hkpi-budget">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-calendar"></i></span>
                <select name="budget_year" id="hkpiBudgetYear" class="form-select border-start-0 ps-0" aria-label="ปีงบประมาณ">
                    @foreach($budget_year_select as $by)
                        <option value="{{ $by->LEAVE_YEAR_ID }}" @selected((int)$budget_year === (int)$by->LEAVE_YEAR_ID)>ปีงบประมาณ {{ $by->LEAVE_YEAR_ID }}</option>
                    @endforeach
                </select>
            </div>
            <div class="input-group input-group-sm shadow-sm hkpi-date">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-calendar-day"></i></span>
                <input type="text" name="start_date" id="hkpiStartDate" class="form-control border-start-0 ps-0" value="{{ $start_date }}" placeholder="วันเริ่มต้น">
            </div>
            <div class="input-group input-group-sm shadow-sm hkpi-date">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-calendar-day"></i></span>
                <input type="text" name="end_date" id="hkpiEndDate" class="form-control border-start-0 ps-0" value="{{ $end_date }}" placeholder="วันสิ้นสุด">
            </div>
            <button type="submit" class="btn btn-sm btn-primary px-3"><i class="fas fa-search me-1"></i>ค้นหา</button>
            @if(!empty($smartKpiUrl))
                <a href="{{ $smartKpiUrl }}" class="btn btn-sm btn-outline-success bg-white fw-semibold" title="เปิดหน้า Smart KPI เพื่อบันทึกผล">
                    <i class="fas fa-bullseye me-1"></i>บันทึกใน Smart KPI
                </a>
            @endif
        </form>
    </div>

    {{-- ชั้นที่ 1: การ์ดสรุป 4 ใบ (ตัวหาร B / ตัวตั้ง A / ผลเทียบเป้า / กลุ่มต้องติดตาม) --}}
    <div class="row g-3 mb-3">
        @foreach($cards as $card)
            <div class="col-6 col-xl-3">
                <div class="hkpi-card" style="border-top: 4px solid {{ $card['color'] }};">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <small class="text-muted fw-semibold">{{ $card['label'] }}</small>
                        <i class="{{ $card['icon'] }} opacity-50" style="color:{{ $card['color'] }};"></i>
                    </div>
                    <div class="hkpi-stat-val mt-1" style="color:{{ $card['color'] }};">{{ $card['value'] }}</div>
                    @if(!empty($card['sub']))
                        <div class="small text-muted mt-1">{{ $card['sub'] }}</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- ชั้นที่ 2: กราฟแนวโน้มรายเดือน + กราฟเปรียบเทียบแยกกลุ่ม --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="hkpi-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-line me-1" style="color:{{ $accent }};"></i>{{ $trendTitle }}</h6>
                    @if(!empty($targetLineValue))
                        <span class="small text-muted"><span style="display:inline-block;width:16px;border-top:2px dashed #dc2626;vertical-align:middle;" class="me-1"></span>เกณฑ์เป้า {{ $targetText }}</span>
                    @endif
                </div>
                <div class="hkpi-chart-box"><canvas id="hkpiTrendChart"></canvas></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="hkpi-card">
                <h6 class="fw-bold mb-2 text-dark"><i class="fas fa-chart-bar me-1" style="color:{{ $accent }};"></i>{{ $breakdownTitle }}</h6>
                <div class="hkpi-chart-box"><canvas id="hkpiBreakdownChart"></canvas></div>
            </div>
        </div>
    </div>

    {{-- หมายเหตุนิยาม (ถ้ามี) --}}
    @if(!empty($note))
        <div class="alert alert-light border small py-2 px-3 mb-3 text-muted">
            <i class="fas fa-circle-info me-1 text-primary"></i>{{ $note }}
        </div>
    @endif

    {{-- ชั้นที่ 3: ตารางรายชื่อเคส (DataTables มาตรฐาน + กรองเฉพาะกลุ่มเสี่ยง/ไม่ผ่านเกณฑ์ + ส่งออก Excel) --}}
    <div class="hkpi-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-table me-1" style="color:{{ $accent }};"></i>{{ $tableTitle }}</h6>
                <small class="text-muted">แสดงผลทั้งหมด {{ number_format(count($rows)) }} รายการ (จำกัดแสดงสูงสุด 2,000 รายการล่าสุดเพื่อความรวดเร็ว)</small>
            </div>
            @if(!empty($riskFilterLabel))
                <div class="btn-group btn-group-sm" role="group" aria-label="กรองกลุ่มเป้าหมาย">
                    <button type="button" class="btn btn-primary" data-hkpi-risk="all">ทั้งหมด ({{ number_format(count($rows)) }})</button>
                    <button type="button" class="btn btn-outline-danger bg-white" data-hkpi-risk="risk">
                        <i class="fas fa-triangle-exclamation me-1"></i>{{ $riskFilterLabel }} ({{ number_format($riskRowCount ?? 0) }})
                    </button>
                </div>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="hkpiCaseTable" style="width:100%" data-export-title="{{ $spCode }}_{{ $title }}_{{ $budget_year }}">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 56px;">ลำดับ</th>
                        @foreach($columns as $col)
                            <th class="{{ $col['class'] ?? '' }}">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $idx => $row)
                        <tr data-risk="{{ !empty($row['is_risk']) ? '1' : '0' }}">
                            <td class="text-center text-muted small">{{ $idx + 1 }}</td>
                            @foreach($columns as $col)
                                @php
                                    $key = $col['key'];
                                    $val = $row[$key] ?? null;
                                    $type = $col['type'] ?? 'text';
                                    $isIdCol = in_array($key, ['hn', 'an'], true);
                                @endphp
                                @if($type === 'date')
                                    <td class="text-nowrap {{ $col['td_class'] ?? '' }}" data-order="{{ $val ?: '' }}">{{ $val ? DateThai($val) : '-' }}</td>
                                @elseif($type === 'datetime')
                                    <td class="text-nowrap {{ $col['td_class'] ?? '' }}" data-order="{{ $val ?: '' }}">{{ $val ? DateThai($val) : '-' }}</td>
                                @elseif($type === 'badge')
                                    <td class="text-center text-nowrap"><span class="badge rounded-pill {{ $row[$key . '_class'] ?? 'text-bg-secondary' }}">{{ $val ?? '-' }}</span></td>
                                @elseif($type === 'number')
                                    <td class="text-end text-nowrap {{ $col['td_class'] ?? '' }}">{{ $val !== null && $val !== '' ? number_format((float)$val, $col['decimals'] ?? 0) : '-' }}</td>
                                @elseif($isIdCol)
                                    <td class="text-nowrap fw-bold text-primary {{ $col['td_class'] ?? '' }}">{{ $val !== null && $val !== '' ? $val : '-' }}</td>
                                @else
                                    <td class="{{ $col['td_class'] ?? '' }}">{{ $val !== null && $val !== '' ? $val : '-' }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
    <script src="{{ asset('vendor/flatpickr/th.js') }}"></script>
    <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
    <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
    <script>
        (function () {
            // Flatpickr Thai BE standard
            const toThai = d => d ? `${d.getDate()} ${['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'][d.getMonth()]} ${d.getFullYear() + 543}` : '';
            const fpOpts = {
                locale: 'th',
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'j M Y',
                formatDate: (d, f) => f === 'Y-m-d' ? `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}` : toThai(d),
                onReady: (_, __, inst) => {
                    const y = inst.currentYearElement;
                    if (y) y.value = inst.currentYear + 543;
                },
                onYearChange: (_, __, inst) => {
                    const y = inst.currentYearElement;
                    if (y) y.value = inst.currentYear + 543;
                },
                onMonthChange: (_, __, inst) => {
                    const y = inst.currentYearElement;
                    if (y) y.value = inst.currentYear + 543;
                },
            };
            const fpStart = flatpickr('#hkpiStartDate', fpOpts);
            const fpEnd = flatpickr('#hkpiEndDate', fpOpts);

            document.getElementById('hkpiBudgetYear')?.addEventListener('change', e => {
                const yr = Number(e.target.value);
                if (!yr) return;
                fpStart.setDate(`${yr - 544}-10-01`, true);
                fpEnd.setDate(`${yr - 543}-09-30`, true);
                document.getElementById('hkpiFilterForm')?.submit();
            });

            @php
                $jsAccent = $accent;
                $jsTrendDatasetLabel = $trendDatasetLabel ?? 'ผลลัพธ์';
                $jsTargetLine = $targetLineValue ?? null;
                $jsBColors = $breakdownColors ?? ['#0e7490','#23845e','#d9801f','#3478b5','#7559a8','#dc2626','#059669','#ea580c','#4f46e5','#64748b'];
                $jsBType = $breakdownType ?? 'bar';
                $jsBDatasetLabel = $breakdownDatasetLabel ?? 'จำนวน';
                $jsBIndexAxis = $jsBType === 'bar' ? 'y' : 'x';
                $jsBLegend = $jsBType !== 'bar';
            @endphp
            // Trend Chart
            const trendLabels = @json($trendLabels);
            const trendValues = @json($trendValues);
            const targetLine = @json($jsTargetLine);
            const accentCol = @json($jsAccent);
            const trendDatasets = [{
                label: @json($jsTrendDatasetLabel),
                data: trendValues,
                backgroundColor: accentCol + 'cc',
                borderColor: accentCol,
                borderWidth: 1.5,
                borderRadius: 6,
                type: 'bar',
            }];
            if (targetLine !== null && trendLabels.length) {
                trendDatasets.push({
                    label: 'เกณฑ์เป้าหมาย',
                    data: trendLabels.map(() => Number(targetLine)),
                    type: 'line',
                    borderColor: '#dc2626',
                    borderDash: [6, 4],
                    borderWidth: 2,
                    pointRadius: 0,
                    fill: false,
                });
            }
            new Chart(document.getElementById('hkpiTrendChart'), {
                data: { labels: trendLabels, datasets: trendDatasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: targetLine !== null } },
                    scales: { y: { beginAtZero: true } }
                }
            });

            // Breakdown Chart
            const bLabels = @json($breakdownLabels);
            const bValues = @json($breakdownValues);
            const bColors = @json($jsBColors);
            new Chart(document.getElementById('hkpiBreakdownChart'), {
                type: @json($jsBType),
                data: {
                    labels: bLabels,
                    datasets: [{
                        label: @json($jsBDatasetLabel),
                        data: bValues,
                        backgroundColor: bLabels.map((_, i) => bColors[i % bColors.length] + 'cc'),
                        borderColor: bLabels.map((_, i) => bColors[i % bColors.length]),
                        borderWidth: 1,
                        borderRadius: 5,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: @json($jsBIndexAxis),
                    plugins: { legend: { display: @json($jsBLegend) } },
                }
            });

            // DataTables (standard SmartData config)
            let riskOnly = false;
            $.fn.dataTable.ext.search.push((settings, data, dataIndex) => {
                if (settings.nTable.id !== 'hkpiCaseTable' || !riskOnly) return true;
                const tr = settings.aoData[dataIndex]?.nTr;
                return tr && tr.dataset.risk === '1';
            });

            const dt = $('#hkpiCaseTable').DataTable({
                dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                    className: 'btn btn-success',
                    title: $('#hkpiCaseTable').data('export-title'),
                }],
                language: {
                    search: "ค้นหา:",
                    lengthMenu: "แสดง _MENU_ รายการ",
                    info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                    infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
                    zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา",
                    emptyTable: "ไม่มีข้อมูลในช่วงวันที่ที่เลือก",
                    paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
                },
                order: [],
                pageLength: 10,
                responsive: true,
                lengthMenu: [10, 25, 50, 100]
            });

            document.querySelectorAll('[data-hkpi-risk]').forEach(btn => btn.addEventListener('click', () => {
                riskOnly = btn.dataset.hkpiRisk === 'risk';
                document.querySelectorAll('[data-hkpi-risk]').forEach(b => {
                    const on = b === btn;
                    b.classList.toggle('btn-primary', on && !riskOnly);
                    b.classList.toggle('btn-danger', on && riskOnly);
                    b.classList.toggle('btn-outline-danger', !on && b.dataset.hkpiRisk === 'risk');
                    b.classList.toggle('btn-outline-secondary', !on && b.dataset.hkpiRisk !== 'risk');
                    b.classList.toggle('bg-white', !on);
                });
                dt.draw();
            }));
        })();
    </script>
@endpush
