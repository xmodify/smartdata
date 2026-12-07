@extends('layouts.app')

@section('title', 'KPI องค์กร - Smart KPI')

@push('styles')
    @include('smartdata.kpi.partials._styles')
@endpush

@section('content')
@php
    use App\Services\Kpi\KpiService as K;
    $viewMode = request('view', 'overview');
    $hasPlan = !empty($strategyDash);
@endphp
<div class="container-fluid py-3">
    @include('smartdata.kpi.partials._header', [
        'title' => 'KPI องค์กร',
        'icon' => 'fa-hospital',
        'subtitle' => $hasPlan
            ? ($strategyDash['plan']->name . ' · ทั้งหมด ' . $items->count() . ' ตัว · ติดตามคะแนนยุทธศาสตร์และจุดเร่งแก้ไข')
            : ('ทั้งหมด ' . $items->count() . ' ตัว · กดกล่องสถานะเพื่อกรอง'),
    ])

    @if($items->isEmpty() && !$hasPlan)
        <div class="kpi-card">
            ยังไม่มีตัวชี้วัดองค์กรในปีงบนี้
            @if(auth()->user()->canModule('kpi.settings', 'create'))
                <div class="mt-2 d-flex flex-wrap gap-2">
                    <a href="{{ route('kpi.settings', ['year' => $year, 'level' => 'org', 'add' => 1]) }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1"></i>เพิ่มตัวชี้วัดองค์กร</a>
                    <a href="{{ route('kpi.settings', ['tab' => 'strategy', 'year' => $year]) }}" class="btn btn-sm btn-outline-success"><i class="fas fa-compass me-1"></i>ตั้งค่า/นำเข้าแผนยุทธศาสตร์</a>
                </div>
            @endif
        </div>
    @else
        {{-- แถบสลับมุมมอง --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('kpi.org', ['year' => $year]) }}"
                   class="btn btn-sm rounded-pill px-3 {{ $viewMode === 'overview' ? 'kpi-pill-active' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="fas {{ $hasPlan ? 'fa-gauge-high' : 'fa-list' }} me-1"></i>{{ $hasPlan ? 'ภาพรวมยุทธศาสตร์' : 'รายการ' }}
                </a>
                <a href="{{ route('kpi.org', ['year' => $year, 'view' => 'table']) }}"
                   class="btn btn-sm rounded-pill px-3 {{ $viewMode === 'table' ? 'kpi-pill-active' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="fas fa-table me-1"></i>ตารางรายเดือน
                </a>
                @if($hasPlan)
                    <a href="{{ route('kpi.org', ['year' => $year, 'view' => 'trend']) }}"
                       class="btn btn-sm rounded-pill px-3 {{ $viewMode === 'trend' ? 'kpi-pill-active' : 'btn-outline-secondary bg-white text-dark' }}">
                        <i class="fas fa-chart-line me-1"></i>เทียบหลายปี ({{ $strategyDash['plan']->start_year }}–{{ $strategyDash['plan']->end_year }})
                    </a>
                @endif
            </div>
            @if($hasPlan)
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('kpi.strategy', ['year' => $year, 'tab' => 'mindmap', 'mode' => 'live']) }}"
                       class="btn btn-sm btn-outline-primary rounded-pill px-3 bg-white fw-semibold">
                        <i class="fas fa-diagram-project me-1"></i>เปิด Live Mind Map (ประชุมบริหาร)
                    </a>
                </div>
            @endif
        </div>

        @if($viewMode === 'table')
            @include('smartdata.kpi.partials._matrix', ['showOwner' => true, 'exportTitle' => 'KPI องค์กร'])
        @elseif($viewMode === 'trend' && !empty($multiYearTrend))
            {{-- มุมมองเปรียบเทียบข้ามปีงบตลอดแผน 5 ปี --}}
            @php $tYears = $multiYearTrend['years']; @endphp
            <div class="kpi-card">
                <div class="fw-bold text-dark mb-2"><i class="fas fa-trophy text-warning me-1"></i>แนวโน้มคะแนนความสำเร็จแผน ({{ $strategyDash['overall']['sp_code'] }}) และยุทธศาสตร์ S1–S4</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ระดับยุทธศาสตร์</th>
                                <th class="text-center" style="width:90px;">น้ำหนัก</th>
                                @foreach($tYears as $ty)
                                    <th class="text-center {{ $ty === $year ? 'table-primary' : '' }}">ปีงบ {{ $ty }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="fw-bold" style="background:#f0fdfa;">
                                <td><i class="fas fa-star text-warning me-1"></i>{{ $strategyDash['overall']['sp_code'] }} คะแนนรวมถ่วงน้ำหนัก (เป้า ≥ {{ K::number($strategyDash['overall']['target_score']) }}%)</td>
                                <td class="text-center">100%</td>
                                @foreach($tYears as $ty)
                                    @php $ys = $multiYearTrend['yearly_scores'][$ty] ?? null; @endphp
                                    <td class="text-center">
                                        @if($ys && $ys['overall'] !== null)
                                            <span class="kpi-badge kpi-{{ $ys['status'] }}">{{ K::number($ys['overall']) }}%</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            @foreach($multiYearTrend['strategies'] as $stMeta)
                                <tr>
                                    <td><span class="kpi-sp-chip me-1" style="background:{{ $stMeta['color'] }}">{{ $stMeta['code'] }}</span>{{ $stMeta['name'] }}</td>
                                    <td class="text-center">{{ K::number($stMeta['weight']) }}%</td>
                                    @foreach($tYears as $ty)
                                        @php $sc = $multiYearTrend['yearly_scores'][$ty]['strategies'][$stMeta['code']] ?? null; @endphp
                                        <td class="text-center fw-semibold">{{ $sc !== null ? K::number($sc) . '%' : '-' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="kpi-card">
                <div class="fw-bold text-dark mb-2"><i class="fas fa-list-ol me-1 text-primary"></i>เปรียบเทียบผลรายตัวชี้วัดข้ามปีงบ</div>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered table-sm align-middle mb-0 kpi-trend-datatable" style="width: 100%"
                           data-export-title="เปรียบเทียบ KPI ยุทธศาสตร์ {{ $strategyDash['plan']->start_year }}-{{ $strategyDash['plan']->end_year }}">
                        <thead class="table-light">
                            <tr>
                                <th style="width:95px;">รหัส</th>
                                <th>ตัวชี้วัด</th>
                                <th class="text-center" style="width:110px;">Baseline</th>
                                @foreach($tYears as $ty)
                                    <th class="text-center {{ $ty === $year ? 'table-primary' : '' }}">ปีงบ {{ $ty }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($multiYearTrend['kpi_matrix'] as $row)
                                <tr>
                                    <td class="text-nowrap">
                                        @if($row['sp_code'])<span class="kpi-sp-chip" style="background:{{ $row['strategy_color'] }}">{{ $row['sp_code'] }}</span>@endif
                                    </td>
                                    <td class="small fw-semibold">{{ $row['name'] }}</td>
                                    <td class="text-center small text-muted">
                                        @if($row['baseline_value'] !== null)
                                            {{ $row['baseline_value'] }}@if($row['baseline_year'])<div style="font-size:10px;">ปี {{ $row['baseline_year'] }}</div>@endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    @foreach($tYears as $ty)
                                        @php $cell = $row['years'][$ty] ?? null; @endphp
                                        <td class="text-center text-nowrap small {{ $cell ? 'kpi-cell-' . $cell['status'] : '' }}">
                                            @if($cell)
                                                <a href="{{ route('kpi.show', $cell['item_id']) }}" class="text-decoration-none text-dark kpi-open-result fw-semibold">{{ $cell['actual'] }}</a>
                                                <div class="text-muted" style="font-size:10px;">เป้า {{ $cell['target'] }}</div>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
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
                    $(document).ready(function () {
                        const t = $('.kpi-trend-datatable');
                        t.DataTable({
                            dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                            buttons: [{
                                extend: 'excelHtml5',
                                text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                                className: 'btn btn-success',
                                title: t.data('export-title'),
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
                            order: [],
                            pageLength: 25,
                            lengthMenu: [10, 25, 50, 100]
                        });
                    });
                </script>
            @endpush
        @elseif($hasPlan)
            {{-- มุมมองหลักผู้บริหาร: ภาพรวมยุทธศาสตร์ --}}
            @php
                $ov = $strategyDash['overall'];
                $pct = $ov['score'] !== null ? max(0, min(100, $ov['score'])) : 0;
                $gaugeCol = $ov['status'] === 'ok' ? '#22c55e' : ($ov['status'] === 'no' ? '#ef4444' : '#94a3b8');
            @endphp

            {{-- 1. แถบวิสัยทัศน์ + เกจ SP0.0.01 --}}
            <div class="kpi-vision-hero mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3" style="min-width:0; flex:1;">
                        <div class="kpi-gauge" style="background: conic-gradient({{ $gaugeCol }} {{ $pct * 3.6 }}deg, rgba(255,255,255,.18) 0deg);">
                            <div class="kpi-gauge-inner">
                                <span class="fw-bold fs-5 text-white">{{ $ov['score'] !== null ? K::number($ov['score']) . '%' : '-' }}</span>
                                <span style="font-size:10px; opacity:.8;">{{ $ov['sp_code'] }}</span>
                            </div>
                        </div>
                        <div style="min-width:0;">
                            <div class="small opacity-75">
                                วิสัยทัศน์ พ.ศ. {{ $strategyDash['plan']->start_year }}–{{ $strategyDash['plan']->end_year }} · เป้าคะแนนแผน ≥ {{ K::number($ov['target_score']) }}%
                            </div>
                            <div class="fw-bold fs-5 text-white" style="line-height:1.35;">“{{ $strategyDash['plan']->vision }}”</div>
                            <div class="d-flex flex-wrap gap-2 mt-2 small">
                                <span class="badge bg-success-subtle text-success-emphasis">✓ ผ่าน {{ $ov['pass'] }}</span>
                                <span class="badge bg-danger-subtle text-danger-emphasis">✕ ไม่ผ่าน {{ $ov['fail'] }}</span>
                                <span class="badge bg-warning-subtle text-warning-emphasis">… ค้างส่ง {{ $ov['wait'] }}</span>
                                <span class="badge bg-white bg-opacity-25 text-white">ประเมินแล้ว {{ $ov['primary_evaluated'] }}/{{ $ov['primary_total'] }} ตัว</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('kpi.strategy', ['year' => $year]) }}" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold">
                            <i class="fas fa-book-open me-1 text-primary"></i>ศึกษาแผน/ค่านิยม VALUE
                        </a>
                    </div>
                </div>
            </div>

            {{-- 2. แถวเข็มมุ่งประจำปี (★) --}}
            @if($strategyDash['focuses']->isNotEmpty())
                <div class="row g-3 mb-3">
                    @foreach($strategyDash['focuses'] as $idx => $fc)
                        <div class="col-lg-6">
                            <div class="kpi-card h-100 mb-0" style="background: linear-gradient(135deg, #fffaf0 0%, #ffffff 100%); border: 1px solid #f6c48f;">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div class="fw-bold small" style="color:#b5651a;">
                                        <span class="badge text-bg-warning text-dark me-1">★ เข็มมุ่ง {{ $year }} #{{ $idx + 1 }}</span>
                                        {{ $fc['focus']->title }}
                                    </div>
                                    <span class="badge rounded-pill text-bg-light border small text-nowrap">ผ่าน {{ $fc['pass'] }}/{{ $fc['total'] }}</span>
                                </div>
                                @forelse($fc['kpis'] as $fk)
                                    <a href="{{ route('kpi.show', $fk['item']) }}" class="d-flex flex-wrap justify-content-between align-items-center gap-2 text-decoration-none text-dark small py-1 px-2 rounded-2 mb-1 bg-white border kpi-open-result">
                                        <span class="fw-semibold">
                                            @if($fk['sp_code'])<span class="text-primary me-1">{{ $fk['sp_code'] }}</span>@endif
                                            {{ $fk['item']->template->name }}
                                        </span>
                                        <span class="text-nowrap">
                                            <span class="text-muted me-1">เป้า {{ $fk['target'] }}</span>
                                            <span class="kpi-badge kpi-{{ $fk['status'] }}">{{ $fk['actual'] }}</span>
                                        </span>
                                    </a>
                                @empty
                                    <div class="small text-muted">ยังไม่ได้ผูกตัวชี้วัดเข้าเข็มมุ่งข้อนี้</div>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- 3. 4 การ์ดยุทธศาสตร์ S1–S4 (คลิกเพื่อ Drill-down) --}}
            <div class="row g-3 mb-3">
                @foreach($strategyDash['strategies'] as $st)
                    @php $stPct = $st['score'] !== null ? max(0, min(100, $st['score'])) : 0; @endphp
                    <div class="col-6 col-xl-3">
                        <button type="button" class="kpi-strat-card" data-strat-filter="{{ $st['code'] }}" style="--st-col: {{ $st['color'] }}; border-top: 4px solid {{ $st['color'] }};">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge text-white fw-bold" style="background:{{ $st['color'] }}">{{ $st['code'] }} · {{ K::number($st['weight']) }}%</span>
                                <span class="fw-bold fs-5" style="color:{{ $st['color'] }}">{{ $st['score'] !== null ? K::number($st['score']) . '%' : '-' }}</span>
                            </div>
                            <div class="small fw-semibold text-dark mb-2" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.6em;">{{ $st['name'] }}</div>
                            <div class="progress mb-2" style="height:6px; background:#edf2f7;">
                                <div class="progress-bar" style="width:{{ $stPct }}%; background:{{ $st['color'] }};"></div>
                            </div>
                            <div class="d-flex flex-wrap gap-1" style="font-size:11px;">
                                <span class="badge bg-success-subtle text-success-emphasis">✓ {{ $st['pass'] }}</span>
                                @if($st['fail'])<span class="badge bg-danger-subtle text-danger-emphasis">✕ {{ $st['fail'] }}</span>@endif
                                @if($st['wait'])<span class="badge bg-warning-subtle text-warning-emphasis">ค้าง {{ $st['wait'] }}</span>@endif
                                <span class="text-muted ms-auto">รวม {{ $st['primary_total'] }} ตัว</span>
                            </div>
                        </button>
                    </div>
                @endforeach
            </div>

            {{-- 4. กล่อง Early Warning ("ต้องเร่งติดตาม") พร้อมสาเหตุ/แนวทาง --}}
            @php $warnings = $strategyDash['early_warnings']; @endphp
            <div class="kpi-card mb-3" style="border-left: 4px solid {{ $warnings->isEmpty() ? '#16a34a' : '#dc2626' }};">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="fw-bold text-dark">
                        <i class="fas {{ $warnings->isEmpty() ? 'fa-circle-check text-success' : 'fa-triangle-exclamation text-danger' }} me-1"></i>
                        ต้องเร่งติดตาม (Early Warning · {{ $warnings->count() }} ตัว)
                    </div>
                    <span class="small text-muted">แสดงเฉพาะตัวชี้วัดเข็มมุ่งและยุทธศาสตร์ที่ไม่ผ่านเกณฑ์หรือค้างส่ง พร้อมแนวทางแก้ไข</span>
                </div>
                @if($warnings->isEmpty())
                    <div class="small text-success"><i class="fas fa-check me-1"></i>ยังไม่มีตัวชี้วัดยุทธศาสตร์ที่ไม่ผ่านเกณฑ์หรือค้างส่งในปีงบ {{ $year }}</div>
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach($warnings->take(10) as $w)
                            <div class="border rounded-3 p-2 px-3 bg-light">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <span class="kpi-sp-chip me-1" style="background:{{ $w['strategy_color'] }}">{{ $w['sp_code'] ?: $w['strategy_code'] }}</span>
                                        @if($w['is_focus'])<span class="kpi-focus-chip me-1">★ เข็มมุ่ง</span>@endif
                                        <a href="{{ route('kpi.show', $w['item']) }}" class="text-decoration-none text-dark fw-semibold kpi-open-result">{{ $w['item']->template->name }}</a>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 text-nowrap small">
                                        <span class="text-muted">เป้า {{ $w['formatted_target'] }}</span>
                                        <b>{{ $w['formatted_actual'] }}</b>
                                        <span class="kpi-badge kpi-{{ $w['annual_status'] }}">{{ K::statusLabel($w['annual_status']) }}</span>
                                    </div>
                                </div>
                                @if($w['analysis'])
                                    <div class="small text-muted mt-1 pt-1 border-top"><b class="text-dark">สาเหตุ/แนวทาง:</b> {{ \Illuminate\Support\Str::limit($w['analysis'], 200) }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- 5. รายละเอียดตามยุทธศาสตร์ → เป้าประสงค์ → กลยุทธ์ → KPI (Drill-down) --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <b class="text-dark"><i class="fas fa-sitemap me-1 text-primary"></i>รายละเอียดตัวชี้วัดแยกตามยุทธศาสตร์</b>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 260px; max-width: 100%;">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                        <input type="search" class="form-control border-start-0 ps-0" id="kpiOrgSearch" placeholder="ค้นหาชื่อตัวชี้วัด / รหัส SP..." aria-label="ค้นหาตัวชี้วัดองค์กร">
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 bg-white d-none" id="kpiClearStratFilter">
                        <i class="fas fa-times me-1"></i>แสดงครบทั้ง {{ count($strategyDash['strategies']) }} ยุทธศาสตร์
                    </button>
                </div>
            </div>
            <div class="kpi-card text-center text-muted small d-none" id="kpiOrgSearchEmpty">ไม่พบตัวชี้วัดที่ตรงกับคำค้นหา</div>

            @foreach($strategyDash['strategies'] as $st)
                <details class="kpi-card kpi-strat-panel p-0 overflow-hidden mb-3" data-strat-panel="{{ $st['code'] }}" @if($loop->first) open @endif>
                    <summary class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:{{ $st['color'] }}12; border-left: 5px solid {{ $st['color'] }};">
                        <div>
                            <span class="badge text-white me-1" style="background:{{ $st['color'] }}">{{ $st['code'] }}</span>
                            <b class="text-dark">{{ $st['name'] }}</b>
                            <span class="small text-muted ms-1">(น้ำหนัก {{ K::number($st['weight']) }}%)</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 small">
                            <span class="fw-bold" style="color:{{ $st['color'] }}">{{ $st['score'] !== null ? 'คะแนน ' . K::number($st['score']) . '%' : 'รอผล' }}</span>
                            <span class="badge bg-success-subtle text-success-emphasis">✓ {{ $st['pass'] }}</span>
                            @if($st['fail'])<span class="badge bg-danger-subtle text-danger-emphasis">✕ {{ $st['fail'] }}</span>@endif
                        </div>
                    </summary>
                    <div class="p-3">
                        @foreach($st['goals'] as $g)
                            <div class="small text-muted mb-2"><b class="text-dark">เป้าประสงค์:</b> {{ $g['node']->name }}</div>
                            @foreach($g['tactics'] as $tc)
                                <div class="border rounded-3 p-2 px-3 mb-2 kpi-tactic-box">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <div class="small fw-bold text-dark">
                                            @if($tc['node']->tag)<span class="badge me-1" style="background:{{ $st['color'] }}20; color:{{ $st['color'] }};">{{ $tc['node']->tag }}</span>@endif
                                            {{ $tc['node']->code }} {{ $tc['node']->name }}
                                        </div>
                                        @if($tc['score'] !== null)
                                            <span class="badge text-bg-light border small">คะแนน {{ K::number($tc['score']) }}%</span>
                                        @endif
                                    </div>
                                    @if(!empty($tc['kpis']))
                                        @include('smartdata.kpi.partials._list', ['list' => collect($tc['kpis'])->pluck('item')])
                                    @else
                                        <div class="small text-muted">ยังไม่มีตัวชี้วัดผูกกับกลยุทธ์นี้</div>
                                    @endif
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </details>
            @endforeach

            {{-- 6. KPI องค์กรอื่นที่ไม่ได้อยู่ในแผนยุทธศาสตร์ --}}
            @if($otherOrgItems->isNotEmpty())
                <details class="kpi-card kpi-group">
                    <summary>ตัวชี้วัดองค์กรอื่น / เฝ้าระวังเพิ่มเติม ({{ $otherOrgItems->count() }} ตัว · ไม่รวมในสูตรคะแนนยุทธศาสตร์)</summary>
                    @include('smartdata.kpi.partials._list', ['list' => $otherOrgItems])
                </details>
            @endif
        @else
            {{-- กรณีปีงบที่ไม่มีแผนยุทธศาสตร์ (เช่น ปีเก่า 2569) แสดงแบบมาตรฐานเดิม --}}
            @include('smartdata.kpi.partials._summary')

            @php $watch = $items->filter(fn ($i) => $i->kpi_status === 'no' || $i->kpi_streak >= 3)->sortByDesc('kpi_streak'); @endphp
            <div class="kpi-card kpi-watch-card">
                <b>ต้องติดตาม</b>
                @if($watch->isEmpty())
                    <div class="text-muted mt-1">ไม่มีตัวชี้วัดที่ไม่ผ่านเกณฑ์</div>
                @else
                    @include('smartdata.kpi.partials._list', ['list' => $watch])
                @endif
            </div>

            <details class="kpi-card kpi-group">
                <summary>ดูตัวชี้วัดองค์กรทั้งหมด</summary>
                @include('smartdata.kpi.partials._list', ['list' => $items])
            </details>
        @endif
    @endif

    @include('smartdata.kpi.partials._modal_host')
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const cards = [...document.querySelectorAll('[data-strat-filter]')];
        const panels = [...document.querySelectorAll('[data-strat-panel]')];
        const otherGroup = document.querySelector('details.kpi-group');
        const clearBtn = document.getElementById('kpiClearStratFilter');
        const searchEl = document.getElementById('kpiOrgSearch');
        const emptyBox = document.getElementById('kpiOrgSearchEmpty');

        let active = '';
        function applyAll() {
            const q = (searchEl?.value || '').trim().toLowerCase();
            let visibleRows = 0;

            panels.forEach(p => {
                const matchCard = !active || p.dataset.stratPanel === active;
                if (!matchCard) {
                    p.style.display = 'none';
                    return;
                }
                let panelMatches = 0;
                p.querySelectorAll('.kpi-tactic-box').forEach(box => {
                    let boxMatches = 0;
                    box.querySelectorAll('.kpi-row[data-status]').forEach(row => {
                        const show = !q || row.textContent.toLowerCase().includes(q);
                        row.classList.toggle('hidden', !show);
                        if (show) { boxMatches++; panelMatches++; visibleRows++; }
                    });
                    box.style.display = (q && boxMatches === 0) ? 'none' : '';
                });
                p.style.display = (q && panelMatches === 0) ? 'none' : '';
                if ((active || q) && panelMatches > 0) p.open = true;
            });

            if (otherGroup) {
                let otherMatches = 0;
                otherGroup.querySelectorAll('.kpi-row[data-status]').forEach(row => {
                    const show = !q || row.textContent.toLowerCase().includes(q);
                    row.classList.toggle('hidden', !show);
                    if (show) { otherMatches++; visibleRows++; }
                });
                otherGroup.style.display = (active || (q && otherMatches === 0)) ? 'none' : '';
                if (q && otherMatches > 0) otherGroup.open = true;
            }

            clearBtn?.classList.toggle('d-none', !active);
            emptyBox?.classList.toggle('d-none', !q || visibleRows > 0);
        }

        cards.forEach(c => c.addEventListener('click', () => {
            active = active === c.dataset.stratFilter ? '' : c.dataset.stratFilter;
            cards.forEach(x => x.classList.toggle('active', x.dataset.stratFilter === active));
            applyAll();
            if (active) {
                panels.find(p => p.dataset.stratPanel === active)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }));
        clearBtn?.addEventListener('click', () => {
            active = '';
            cards.forEach(x => x.classList.remove('active'));
            applyAll();
        });
        searchEl?.addEventListener('input', applyAll);
    })();
</script>
@endpush
