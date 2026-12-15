@extends('layouts.app')

@section('title', 'SmartData | ' . $title)

@section('topbar_actions')
    <a href="{{ route('hosxp.dent.index') }}" class="btn btn-light btn-sm fw-bold shadow-sm"
        style="border-radius: 10px; padding: 5px 15px; color: #a855f7; transition: all 0.3s;">
        <i class="fas fa-chevron-left me-1"></i> ย้อนกลับ
    </a>
@endsection

@include('hosxp.partials._clinic_theme', [
    'accent' => '#a855f7',
    'accentDark' => '#9333ea',
    'accentLight' => '#f3e8ff',
    'accentBorder' => '#e9d5ff',
])

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
@endpush

@section('content')
    @php
        $totVisits = (int) ($dept_totals->total_visits ?? 0);
        $totDays = (int) ($dept_totals->active_days ?? 0);
        $provCnt = (int) ($dept_totals->provider_count ?? 0);
        $totRev = collect($providers)->sum('total_rev');
        $avgPerDay = $totDays > 0 ? round($totVisits / $totDays, 1) : 0;
    @endphp

    <div class="container-fluid px-2 px-md-3">
        @include('hosxp.partials._clinic_filter_bar', [
            'icon' => 'fas fa-user-md',
            'showShift' => true,
            'subtitle' => 'ดึงข้อมูลผู้ให้บริการจาก dtmain.doctor ผูกมูลค่าจริงจาก opitemrece เพื่อวางแผนอัตรากำลัง ตารางเวร และผลิตภาพทันตบุคลากร',
        ])

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="clinic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">ทันตบุคลากรที่ให้บริการ</div>
                            <div class="h4 fw-bold text-clinic mb-0">{{ number_format($provCnt) }} คน</div>
                            <div class="text-muted" style="font-size: 0.75rem;">เปิดให้บริการ {{ number_format($totDays) }} วัน</div>
                        </div>
                        <span class="clinic-kpi-icon bg-pastel-clinic text-clinic"><i class="fas fa-users"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="clinic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">ปริมาณบริการรวม</div>
                            <div class="h4 fw-bold text-primary mb-0">{{ number_format($totVisits) }} Visit</div>
                            <div class="text-muted" style="font-size: 0.75rem;">เฉลี่ย {{ number_format($avgPerDay, 1) }} Visit/วัน</div>
                        </div>
                        <span class="clinic-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-tooth"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="clinic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">จำนวนหัตถการรวม</div>
                            <div class="h4 fw-bold text-success mb-0">{{ number_format(collect($providers)->sum('total_items')) }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">เฉลี่ย {{ $totVisits > 0 ? number_format(collect($providers)->sum('total_items') / $totVisits, 1) : 0 }} หัตถการ/Visit</div>
                        </div>
                        <span class="clinic-kpi-icon bg-success bg-opacity-10 text-success"><i class="fas fa-notes-medical"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="clinic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">มูลค่าหัตถการรวม</div>
                            <div class="h4 fw-bold text-dark mb-0">฿{{ number_format($totRev, 0) }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">อ้างอิงจาก dtmain + opitemrece</div>
                        </div>
                        <span class="clinic-kpi-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-baht-sign"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-chart-bar me-2"></i>ภาระงานรายบุคคล แยกตามเวร (Visit)</h6></div>
                    <div class="card-body"><div id="chart-provider-bar"></div></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-chart-line me-2"></i>แนวโน้มภาระงานรายเดือน (Top 6 ทันตบุคลากร)</h6></div>
                    <div class="card-body"><div id="chart-provider-monthly"></div></div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
            <div class="card-header bg-pastel-clinic py-3 border-0" style="border-radius: 15px 15px 0 0;">
                <h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-table me-2"></i>ตารางภาระงานและผลิตภาพรายทันตบุคลากร</h6>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-provider" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>ผู้ให้บริการ</th>
                                <th class="text-end">วันทำงาน</th>
                                <th class="text-end">HN</th>
                                <th class="text-end">Visit รวม</th>
                                <th class="text-end">เฉลี่ย Visit/วัน</th>
                                <th class="text-end">วันทำการ</th>
                                <th class="text-end">วันหยุด</th>
                                <th class="text-end">เวร BD</th>
                                <th class="text-end">หัตถการ</th>
                                <th class="text-end">มูลค่าหัตถการ (บาท)</th>
                                <th class="text-end">มูลค่าเวร BD</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($providers as $t)
                                @php $vPerDay = $t->working_days > 0 ? round($t->total_visits / $t->working_days, 1) : 0; @endphp
                                <tr>
                                    <td class="fw-bold text-dark">{{ $t->doctor_name }} @if ($t->doctor_code !== 'UNSPECIFIED') <small class="text-muted">[{{ $t->doctor_code }}]</small> @endif</td>
                                    <td class="text-end">{{ number_format($t->working_days) }}</td>
                                    <td class="text-end">{{ number_format($t->unique_hn) }}</td>
                                    <td class="text-end fw-bold text-primary">{{ number_format($t->total_visits) }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($vPerDay, 1) }}</td>
                                    <td class="text-end">{{ number_format($t->workday_visits) }}</td>
                                    <td class="text-end text-success">{{ number_format($t->holiday_visits) }}</td>
                                    <td class="text-end text-clinic fw-semibold">{{ number_format($t->bd_visits) }}</td>
                                    <td class="text-end">{{ number_format($t->total_items) }}</td>
                                    <td class="text-end fw-bold text-clinic">{{ number_format($t->total_rev, 2) }}</td>
                                    <td class="text-end">{{ number_format($t->bd_rev, 2) }}</td>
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
                const providers = @json($providers).slice(0, 10);
                new ApexCharts(document.querySelector('#chart-provider-bar'), {
                    chart: { type: 'bar', height: 340, stacked: true, toolbar: { show: false } },
                    plotOptions: { bar: { horizontal: true, borderRadius: 4 } },
                    series: [
                        { name: 'เวรเช้า วันทำการ', data: providers.map(t => Number(t.workday_visits)) },
                        { name: 'เวรเช้า วันหยุด', data: providers.map(t => Number(t.holiday_visits)) },
                        { name: 'เวร BD', data: providers.map(t => Number(t.bd_visits)) }
                    ],
                    xaxis: { categories: providers.map(t => t.doctor_name) },
                    colors: ['#3b82f6', '#10b981', '#a855f7'],
                    dataLabels: { enabled: false },
                    legend: { position: 'top' }
                }).render();

                new ApexCharts(document.querySelector('#chart-provider-monthly'), {
                    chart: { type: 'line', height: 340, toolbar: { show: false } },
                    series: @json($monthly_series),
                    xaxis: { categories: @json($month_labels) },
                    colors: ['#a855f7', '#3b82f6', '#10b981', '#f97316', '#eab308', '#ec4899'],
                    stroke: { width: 2.5, curve: 'smooth' },
                    markers: { size: 3 },
                    legend: { position: 'top' }
                }).render();

                $('#table-provider').DataTable({
                    dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                    buttons: [{ extend: 'excelHtml5', text: '<i class="fa-solid fa-file-excel me-1"></i> Excel', className: 'btn btn-success', title: '{{ $title }}', messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}' }],
                    language: { search: "ค้นหา:", lengthMenu: "แสดง _MENU_ รายการ", info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ", infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ", zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา", emptyTable: "ไม่มีข้อมูล", paginate: { previous: "ก่อนหน้า", next: "ถัดไป" } },
                    order: [[3, 'desc']],
                    pageLength: 10,
                    responsive: true
                });
            });
        </script>
    @endpush
@endsection
