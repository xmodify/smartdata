@extends('layouts.app')

@section('title', 'SmartData | ' . $title)

@section('topbar_actions')
    <a href="{{ route('hosxp.hmed.index') }}" class="btn btn-light btn-sm fw-bold shadow-sm"
        style="border-radius: 10px; padding: 5px 15px; color: #10b981; transition: all 0.3s;">
        <i class="fas fa-chevron-left me-1"></i> ย้อนกลับ
    </a>
@endsection

@include('hosxp.partials._clinic_theme', [
    'accent' => '#10b981',
    'accentDark' => '#059669',
    'accentLight' => '#ecfdf5',
    'accentBorder' => '#a7f3d0',
])

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
@endpush

@section('content')
    <div class="container-fluid px-2 px-md-3">
        @include('hosxp.partials._clinic_filter_bar', [
            'icon' => 'fas fa-people-arrows',
            'showShift' => true,
            'subtitle' => 'วิเคราะห์โครงสร้างฐานผู้ป่วย (ใหม่/เก่า, ช่วงอายุ), แผนกที่ส่งต่อผู้ป่วยภายใน รพ. และอัตราการมาตามนัด (oapp)',
        ])

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="clinic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">ผู้รับบริการทั้งหมด (HN)</div>
                            <div class="h4 fw-bold text-clinic mb-0">{{ number_format($retention_kpi->total_hn) }} คน</div>
                            <div class="text-muted" style="font-size: 0.75rem;">ใหม่ {{ number_format($retention_kpi->new_hn) }} ({{ $retention_kpi->new_pct }}%) · เก่า {{ number_format($retention_kpi->repeat_hn) }}</div>
                        </div>
                        <span class="clinic-kpi-icon bg-pastel-clinic text-clinic"><i class="fas fa-user-check"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="clinic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">ความถี่เฉลี่ย (Visit / HN)</div>
                            <div class="h4 fw-bold text-primary mb-0">{{ number_format($retention_kpi->visits_per_hn, 2) }} ครั้ง</div>
                            <div class="text-muted" style="font-size: 0.75rem;">รวม {{ number_format($retention_kpi->total_visits) }} Visit</div>
                        </div>
                        <span class="clinic-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-repeat"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="clinic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">มารักษาต่อเนื่อง (≥ 2 ครั้ง)</div>
                            <div class="h4 fw-bold text-success mb-0">{{ $retention_kpi->multi_visit_pct }}%</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ number_format($retention_kpi->multi_visit_hn) }} คน</div>
                        </div>
                        <span class="clinic-kpi-icon bg-success bg-opacity-10 text-success"><i class="fas fa-heart-pulse"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="clinic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">อัตราการมาตามนัด (oapp)</div>
                            <div class="h4 fw-bold {{ $oapp_kpi->show_rate >= 80 ? 'text-success' : 'text-danger' }} mb-0">{{ $oapp_kpi->show_rate }}%</div>
                            <div class="text-muted" style="font-size: 0.75rem;">มา {{ number_format($oapp_kpi->came_app) }} / ขาดนัด {{ number_format($oapp_kpi->noshow_app) }} ({{ $oapp_kpi->noshow_rate }}%)</div>
                        </div>
                        <span class="clinic-kpi-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-calendar-check"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-chart-bar me-2"></i>ความถี่การมารักษาต่อคน</h6></div>
                    <div class="card-body"><div id="chart-freq"></div></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-users me-2"></i>กลุ่มอายุและเพศผู้รับบริการ (HN)</h6></div>
                    <div class="card-body"><div id="chart-age"></div></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-calendar-check me-2"></i>อัตราการมาตามนัดรายเดือน</h6></div>
                    <div class="card-body"><div id="chart-oapp"></div></div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
            <div class="card-header bg-pastel-clinic py-3 border-0" style="border-radius: 15px 15px 0 0;">
                <h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-share-nodes me-2"></i>แหล่งส่งต่อ / จุดเปิด Visit ของผู้รับบริการแพทย์แผนไทย</h6>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-referral" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>รหัสแผนก</th>
                                <th>แผนก / จุดเปิด Visit</th>
                                <th class="text-end">HN</th>
                                <th class="text-end">Visit รวม</th>
                                <th class="text-end">สัดส่วน %</th>
                                <th class="text-end">วันทำการ</th>
                                <th class="text-end">วันหยุด</th>
                                <th class="text-end">เวร BD</th>
                                <th class="text-end">มูลค่าบริการ+สมุนไพร</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $sumRef = max(1, collect($referral_sources)->sum('total_visits')); @endphp
                            @foreach ($referral_sources as $r)
                                <tr>
                                    <td><span class="badge bg-light text-dark border">{{ $r->main_dep ?: '-' }}</span></td>
                                    <td class="fw-bold text-dark">{{ $r->department_name }}</td>
                                    <td class="text-end">{{ number_format($r->unique_hn) }}</td>
                                    <td class="text-end fw-bold text-primary">{{ number_format($r->total_visits) }}</td>
                                    <td class="text-end"><span class="badge bg-pastel-clinic text-clinic">{{ round(($r->total_visits / $sumRef) * 100, 1) }}%</span></td>
                                    <td class="text-end">{{ number_format($r->workday_visits) }}</td>
                                    <td class="text-end text-clinic">{{ number_format($r->holiday_visits) }}</td>
                                    <td class="text-end text-warning">{{ number_format($r->bd_visits) }}</td>
                                    <td class="text-end fw-bold text-clinic">{{ number_format($r->total_rev, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
            <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-calendar-days me-2"></i>สรุปการนัดหมายและการมาตามนัดรายเดือน (คลินิกแพทย์แผนไทย)</h6></div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-oapp" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>เดือน</th>
                                <th class="text-end">จำนวนนัดทั้งหมด</th>
                                <th class="text-end">มาตามนัด</th>
                                <th class="text-end">ขาดนัด</th>
                                <th class="text-end">อัตราการมาตามนัด (%)</th>
                                <th class="text-end">อัตราขาดนัด (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($oapp_monthly as $o)
                                @php
                                    $noshow = $o->total_app - $o->came_app;
                                    $showPct = $o->total_app > 0 ? round(($o->came_app / $o->total_app) * 100, 1) : 0;
                                    $noPct = $o->total_app > 0 ? round(($noshow / $o->total_app) * 100, 1) : 0;
                                @endphp
                                <tr>
                                    <td class="fw-bold" data-order="{{ $o->ym }}">{{ $o->month_name }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($o->total_app) }}</td>
                                    <td class="text-end text-success fw-bold">{{ number_format($o->came_app) }}</td>
                                    <td class="text-end text-danger fw-bold">{{ number_format($noshow) }}</td>
                                    <td class="text-end"><span class="badge {{ $showPct >= 80 ? 'bg-success' : 'bg-warning text-dark' }}">{{ $showPct }}%</span></td>
                                    <td class="text-end text-danger">{{ $noPct }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @include('hosxp.partials._clinic_date_picker_js')

    @push('scripts')
        <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
        <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
        <script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
        <script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
        <script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>
        <script>
            $(document).ready(function () {
                const freqObj = @json($freqBuckets);
                const ageData = @json($age_gender);
                const oappData = @json($oapp_monthly);

                new ApexCharts(document.querySelector('#chart-freq'), {
                    chart: { type: 'bar', height: 280, toolbar: { show: false } },
                    series: [{ name: 'จำนวนผู้ป่วย (HN)', data: Object.values(freqObj) }],
                    xaxis: { categories: Object.keys(freqObj) },
                    colors: ['#10b981'],
                    plotOptions: { bar: { borderRadius: 6, columnWidth: '55%' } },
                    dataLabels: { enabled: true }
                }).render();

                new ApexCharts(document.querySelector('#chart-age'), {
                    chart: { type: 'bar', height: 280, stacked: true, toolbar: { show: false } },
                    series: [
                        { name: 'ชาย', data: ageData.map(a => Number(a.male_hn)) },
                        { name: 'หญิง', data: ageData.map(a => Number(a.female_hn)) }
                    ],
                    xaxis: { categories: ageData.map(a => a.age_group.replace(/^\d+\.\s*/, '')) },
                    colors: ['#3b82f6', '#ec4899'],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' }
                }).render();

                new ApexCharts(document.querySelector('#chart-oapp'), {
                    chart: { type: 'bar', height: 280, stacked: true, toolbar: { show: false } },
                    series: [
                        { name: 'มาตามนัด', data: oappData.map(o => Number(o.came_app)) },
                        { name: 'ขาดนัด', data: oappData.map(o => Number(o.total_app) - Number(o.came_app)) }
                    ],
                    xaxis: { categories: oappData.map(o => o.month_name) },
                    colors: ['#10b981', '#ef4444'],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' }
                }).render();

                const dtOpts = (title, orderCol, dir = 'desc') => ({
                    dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                    buttons: [{ extend: 'excelHtml5', text: '<i class="fa-solid fa-file-excel me-1"></i> Excel', className: 'btn btn-success', title: title, messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}' }],
                    language: { search: "ค้นหา:", lengthMenu: "แสดง _MENU_ รายการ", info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ", infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ", zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา", emptyTable: "ไม่มีข้อมูล", paginate: { previous: "ก่อนหน้า", next: "ถัดไป" } },
                    order: [[orderCol, dir]],
                    pageLength: 10,
                    responsive: true
                });

                $('#table-referral').DataTable(dtOpts('แหล่งส่งต่อผู้ป่วย แพทย์แผนไทย', 3, 'desc'));
                $('#table-oapp').DataTable(dtOpts('สรุปอัตราการมาตามนัด แพทย์แผนไทย', 0, 'asc'));
            });
        </script>
    @endpush
@endsection
