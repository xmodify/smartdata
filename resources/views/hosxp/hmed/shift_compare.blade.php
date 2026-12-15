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
    @php
        $wd = $shift_summary['morning_workday'];
        $hd = $shift_summary['morning_holiday'];
        $bd = $shift_summary['bd'];
        $grandVisits = $wd->total_visits + $hd->total_visits + $bd->total_visits;
        $grandRev = $wd->total_rev + $hd->total_rev + $bd->total_rev;
        $afterHourPct = $grandVisits > 0 ? round((($hd->total_visits + $bd->total_visits) / $grandVisits) * 100, 1) : 0;
        $afterHourRevPct = $grandRev > 0 ? round((($hd->total_rev + $bd->total_rev) / $grandRev) * 100, 1) : 0;
    @endphp

    <div class="container-fluid px-2 px-md-3">
        @include('hosxp.partials._clinic_filter_bar', [
            'icon' => 'fas fa-business-time',
            'showShift' => false,
            'subtitle' => 'รวมหัตถการแพทย์แผนไทย (หมวด 15) + ยาสมุนไพรไทย (รหัส 4xxxx) — งานนอกเวลารวม (วันหยุด + BD) คิดเป็น ' . $afterHourPct . '% ของจำนวนครั้ง และ ' . $afterHourRevPct . '% ของมูลค่าบริการ',
        ])

        <div class="row g-3 mb-4">
            @foreach ([$wd, $hd, $bd] as $card)
                @php
                    $visitShare = $grandVisits > 0 ? round(($card->total_visits / $grandVisits) * 100, 1) : 0;
                    $revShare = $grandRev > 0 ? round(($card->total_rev / $grandRev) * 100, 1) : 0;
                @endphp
                <div class="col-md-4">
                    <div class="clinic-kpi-card p-3" style="border-top: 4px solid {{ $card->color }};">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-bold text-dark">{{ $card->label }}</div>
                                <div class="text-muted small">เปิดบริการ {{ number_format($card->service_days) }} วัน (เฉลี่ย {{ number_format($card->avg_visits_per_day, 1) }} Visit/วัน)</div>
                            </div>
                            <span class="badge rounded-pill text-white px-2 py-1" style="background: {{ $card->color }};">{{ $visitShare }}%</span>
                        </div>
                        <div class="row g-2 mt-2 pt-2 border-top">
                            <div class="col-6">
                                <div class="text-muted small">จำนวนครั้ง (Visit)</div>
                                <div class="h5 fw-bold mb-0" style="color: {{ $card->color }};">{{ number_format($card->total_visits) }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ number_format($card->unique_hn) }} คน (HN)</div>
                            </div>
                            <div class="col-6 text-end">
                                <div class="text-muted small">มูลค่าบริการ+สมุนไพร</div>
                                <div class="h5 fw-bold text-dark mb-0">฿{{ number_format($card->total_rev, 0) }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">เฉลี่ย ฿{{ number_format($card->avg_rev_per_visit, 0) }}/Visit ({{ $revShare }}%)</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-chart-column me-2"></i>แนวโน้มจำนวนครั้ง (Visit) รายเดือน แยกตามเวร</h6></div>
                    <div class="card-body"><div id="chart-monthly-visits"></div></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-coins me-2"></i>แนวโน้มมูลค่าบริการ+ยาสมุนไพร (บาท) รายเดือน</h6></div>
                    <div class="card-body"><div id="chart-monthly-rev"></div></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-calendar-week me-2"></i>ปริมาณผู้รับบริการแยกตามวันในสัปดาห์ (จ.–อา.)</h6></div>
                    <div class="card-body"><div id="chart-dow"></div></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-clock me-2"></i>ความหนาแน่นผู้รับบริการรายชั่วโมง (Peak Hour)</h6></div>
                    <div class="card-body"><div id="chart-hourly"></div></div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
            <div class="card-header bg-pastel-clinic py-3 border-0" style="border-radius: 15px 15px 0 0;">
                <h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-scale-balanced me-2"></i>ตารางเปรียบเทียบโครงสร้างรายได้และสิทธิการรักษา แยกตามเวร</h6>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-shift-summary" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>ช่วงเวรบริการ</th>
                                <th class="text-end">วันเปิดบริการ</th>
                                <th class="text-end">HN</th>
                                <th class="text-end">Visit</th>
                                <th class="text-end">เฉลี่ย Visit/วัน</th>
                                <th class="text-end">หัตถการ (15)</th>
                                <th class="text-end">ยาสมุนไพร (4xxx)</th>
                                <th class="text-end">รวมมูลค่า</th>
                                <th class="text-end">เฉลี่ย/Visit</th>
                                <th class="text-end">UCS (%)</th>
                                <th class="text-end">ขรก./อปท. (%)</th>
                                <th class="text-end">ปสก. (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ([$wd, $hd, $bd] as $r)
                                @php
                                    $v = max(1, $r->total_visits);
                                    $ucsPct = $r->total_visits > 0 ? round(($r->visit_ucs / $v) * 100, 1) : 0;
                                    $ofcPct = $r->total_visits > 0 ? round(($r->visit_ofc_lgo / $v) * 100, 1) : 0;
                                    $sssPct = $r->total_visits > 0 ? round(($r->visit_sss / $v) * 100, 1) : 0;
                                @endphp
                                <tr>
                                    <td class="fw-bold"><span class="d-inline-block rounded-circle me-2" style="width:10px;height:10px;background:{{ $r->color }};"></span>{{ $r->label }}</td>
                                    <td class="text-end">{{ number_format($r->service_days) }}</td>
                                    <td class="text-end">{{ number_format($r->unique_hn) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($r->total_visits) }}</td>
                                    <td class="text-end">{{ number_format($r->avg_visits_per_day, 1) }}</td>
                                    <td class="text-end">{{ number_format($r->service_rev, 2) }}</td>
                                    <td class="text-end">{{ number_format($r->herb_rev, 2) }}</td>
                                    <td class="text-end fw-bold text-clinic">{{ number_format($r->total_rev, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($r->avg_rev_per_visit, 2) }}</td>
                                    <td class="text-end">{{ number_format($r->visit_ucs) }} <small class="text-muted">({{ $ucsPct }}%)</small></td>
                                    <td class="text-end">{{ number_format($r->visit_ofc_lgo) }} <small class="text-muted">({{ $ofcPct }}%)</small></td>
                                    <td class="text-end">{{ number_format($r->visit_sss) }} <small class="text-muted">({{ $sssPct }}%)</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
            <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-table me-2"></i>ตารางสรุปรายเดือน (เวรเช้าวันทำการ / เวรเช้าวันหยุด / เวร BD)</h6></div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-monthly-shift" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>เดือน</th>
                                <th class="text-end">เวรเช้า วันทำการ (Visit)</th>
                                <th class="text-end">มูลค่า วันทำการ</th>
                                <th class="text-end">เวรเช้า วันหยุด (Visit)</th>
                                <th class="text-end">มูลค่า วันหยุด</th>
                                <th class="text-end">เวร BD (Visit)</th>
                                <th class="text-end">มูลค่า เวร BD</th>
                                <th class="text-end">รวม Visit</th>
                                <th class="text-end">รวมมูลค่า (บาท)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($monthly_compare as $m)
                                <tr>
                                    <td class="fw-bold" data-order="{{ $m->ym }}">{{ $m->month_name }}</td>
                                    <td class="text-end">{{ number_format($m->workday_visits) }}</td>
                                    <td class="text-end">{{ number_format($m->workday_rev, 2) }}</td>
                                    <td class="text-end text-clinic fw-semibold">{{ number_format($m->holiday_visits) }}</td>
                                    <td class="text-end text-clinic">{{ number_format($m->holiday_rev, 2) }}</td>
                                    <td class="text-end text-warning fw-semibold">{{ number_format($m->bd_visits) }}</td>
                                    <td class="text-end text-warning">{{ number_format($m->bd_rev, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($m->workday_visits + $m->holiday_visits + $m->bd_visits) }}</td>
                                    <td class="text-end fw-bold text-primary">{{ number_format($m->workday_rev + $m->holiday_rev + $m->bd_rev, 2) }}</td>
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
                const monthlyData = @json($monthly_compare);
                const dowData = @json($dow_compare);
                const hourlyData = @json($hourly_dist);

                new ApexCharts(document.querySelector('#chart-monthly-visits'), {
                    chart: { type: 'bar', height: 320, stacked: true, toolbar: { show: false } },
                    series: [
                        { name: 'เวรเช้า วันทำการ', data: monthlyData.map(r => Number(r.workday_visits)) },
                        { name: 'เวรเช้า วันหยุด', data: monthlyData.map(r => Number(r.holiday_visits)) },
                        { name: 'เวร BD (16.00–20.00)', data: monthlyData.map(r => Number(r.bd_visits)) }
                    ],
                    xaxis: { categories: monthlyData.map(r => r.month_name) },
                    colors: ['#3b82f6', '#10b981', '#f59e0b'],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' }
                }).render();

                new ApexCharts(document.querySelector('#chart-monthly-rev'), {
                    chart: { type: 'line', height: 320, toolbar: { show: false } },
                    series: [
                        { name: 'เวรเช้า วันทำการ', data: monthlyData.map(r => Math.round(Number(r.workday_rev))) },
                        { name: 'เวรเช้า วันหยุด', data: monthlyData.map(r => Math.round(Number(r.holiday_rev))) },
                        { name: 'เวร BD (16.00–20.00)', data: monthlyData.map(r => Math.round(Number(r.bd_rev))) }
                    ],
                    xaxis: { categories: monthlyData.map(r => r.month_name) },
                    yaxis: { labels: { formatter: val => '฿' + Math.round(val).toLocaleString() } },
                    colors: ['#3b82f6', '#10b981', '#f59e0b'],
                    stroke: { width: 3, curve: 'smooth' },
                    markers: { size: 4 },
                    legend: { position: 'top' }
                }).render();

                new ApexCharts(document.querySelector('#chart-dow'), {
                    chart: { type: 'bar', height: 300, stacked: true, toolbar: { show: false } },
                    series: [
                        { name: 'เวรเช้า (00.00–16.00)', data: dowData.map(r => Number(r.morning_visits)) },
                        { name: 'เวร BD (16.00–20.00)', data: dowData.map(r => Number(r.bd_visits)) }
                    ],
                    xaxis: { categories: dowData.map(r => r.day_name) },
                    colors: ['#10b981', '#f59e0b'],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' }
                }).render();

                new ApexCharts(document.querySelector('#chart-hourly'), {
                    chart: { type: 'area', height: 300, toolbar: { show: false } },
                    series: [
                        { name: 'วันทำการปกติ', data: hourlyData.map(r => Number(r.workday_visits)) },
                        { name: 'วันหยุด (holiday)', data: hourlyData.map(r => Number(r.holiday_visits)) }
                    ],
                    xaxis: { categories: hourlyData.map(r => r.hour_label) },
                    colors: ['#059669', '#f59e0b'],
                    stroke: { width: 2.5, curve: 'smooth' },
                    fill: { type: 'gradient', gradient: { opacityFrom: 0.45, opacityTo: 0.05 } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' },
                    annotations: { xaxis: [{ x: '16:00', borderColor: '#dc2626', label: { text: 'เริ่มเวร BD', style: { color: '#fff', background: '#dc2626' } } }] }
                }).render();

                const dtConfig = (title) => ({
                    dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                    buttons: [{ extend: 'excelHtml5', text: '<i class="fa-solid fa-file-excel me-1"></i> Excel', className: 'btn btn-success', title: title, messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}' }],
                    language: { search: "ค้นหา:", lengthMenu: "แสดง _MENU_ รายการ", info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ", infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ", zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา", emptyTable: "ไม่มีข้อมูล", paginate: { previous: "ก่อนหน้า", next: "ถัดไป" } },
                    pageLength: 12,
                    responsive: true
                });

                $('#table-shift-summary').DataTable({ ...dtConfig('สรุปเปรียบเทียบเวร แพทย์แผนไทย'), paging: false, searching: false, info: false });
                $('#table-monthly-shift').DataTable(dtConfig('สรุปรายเดือนแยกตามเวร แพทย์แผนไทย'));
            });
        </script>
    @endpush
@endsection
