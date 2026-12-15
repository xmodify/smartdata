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
    <style>
        .text-green { color: #10b981; }
        .bg-green { background-color: #10b981 !important; }
        .bg-pastel-green { background-color: #f0fdf4; }
        .table-stats thead th {
            vertical-align: middle;
            text-align: center;
            background-color: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
            padding: 10px 8px !important;
            font-size: 0.8rem !important;
            color: #333 !important;
        }
        .table-stats tbody td {
            padding: 10px 8px !important;
            font-size: 0.8rem !important;
            vertical-align: middle;
        }
        .sticky-col {
            position: sticky;
            left: 0;
            background-color: #f8fafc !important;
            z-index: 1;
        }
        .table-responsive {
            border-radius: 12px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #e2e8f0;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid px-2 px-md-3">
        @include('hosxp.partials._clinic_filter_bar', [
            'icon' => 'fas fa-leaf',
            'showShift' => true,
            'subtitle' => 'รองรับการกรองเวรเช้า (วันทำการ/วันหยุด) และเวร BD (16.00–20.00 น.) อ้างอิงตารางวันหยุด HOSxP',
        ])


        <div class="tab-content" id="reportTabsContent">
            <!-- OPD Tab -->
            <div class="tab-pane fade show active" id="opd" role="tabpanel">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm" style="border-radius: 15px;">
                            <div class="card-header bg-pastel-green py-3 border-0" style="border-radius: 15px 15px 0 0;">
                                <h6 class="fw-bold mb-0 text-green"><i class="fas fa-chart-bar me-2"></i>กราฟสรุปจำนวนผู้รับบริการแยกตามสิทธิ (OPD)</h6>
                            </div>
                            <div class="card-body">
                                <div id="chart-opd"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm" style="border-radius: 15px;">
                            <div class="card-header bg-pastel-green py-3 border-0 d-flex justify-content-between align-items-center" style="border-radius: 15px 15px 0 0;">
                                <h6 class="fw-bold mb-0 text-green"><i class="fas fa-table me-2"></i>ตารางข้อมูลรายเดือนแยกตามสิทธิ (OPD)</h6>
                                <button type="button" class="btn btn-sm btn-success px-2 shadow-sm btn-export-excel" data-target="#table-opd" style="font-size: 0.75rem; padding: 2px 8px;">
                                    <i class="fas fa-file-excel me-1"></i> Excel
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover table-stats mb-0" id="table-opd">
                                        <thead>
                                            <tr>
                                                <th rowspan="2" class="sticky-col">เดือน</th>
                                                <th colspan="3" class="bg-light">รวมทั้งหมด</th>
                                                <th colspan="3" style="background-color: #e0f2fe;">ประกันสุขภาพ (UCS)</th>
                                                <th colspan="3" style="background-color: #fef9c3;">ข้าราชการ (OFC)</th>
                                                <th colspan="3" style="background-color: #dcfce7;">ประกันสังคม (SSS)</th>
                                                <th colspan="3" style="background-color: #f3e8ff;">อปท. (LGO)</th>
                                                <th colspan="3" style="background-color: #fee2e2;">ชำระเงิน/พรบ.</th>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">HN</th><th class="bg-light">Visit</th><th class="bg-light">แพทย์แผนไทย</th>
                                                <th>HN</th><th>Visit</th><th>แพทย์แผนไทย</th>
                                                <th>HN</th><th>Visit</th><th>แพทย์แผนไทย</th>
                                                <th>HN</th><th>Visit</th><th>แพทย์แผนไทย</th>
                                                <th>HN</th><th>Visit</th><th>แพทย์แผนไทย</th>
                                                <th>HN</th><th>Visit</th><th>แพทย์แผนไทย</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $totals = [
                                                    'hn' => 0, 'visit' => 0, 'service' => 0,
                                                    'hn_ucs' => 0, 'visit_ucs' => 0, 'service_ucs' => 0,
                                                    'hn_ofc' => 0, 'visit_ofc' => 0, 'service_ofc' => 0,
                                                    'hn_sss' => 0, 'visit_sss' => 0, 'service_sss' => 0,
                                                    'hn_lgo' => 0, 'visit_lgo' => 0, 'service_lgo' => 0,
                                                    'hn_pay' => 0, 'visit_pay' => 0, 'service_pay' => 0,
                                                ];
                                            @endphp
                                            @foreach($stats_opd as $row)
                                            <tr>
                                                <td class="sticky-col text-center fw-bold">{{ $row->month_name }}</td>
                                                <td class="text-center">{{ number_format($row->total_hn) }}</td>
                                                <td class="text-center text-primary fw-bold">{{ number_format($row->total_visit) }}</td>
                                                <td class="text-end">{{ number_format($row->total_sum_service, 2) }}</td>
                                                
                                                <td class="text-center">{{ number_format($row->hn_ucs) }}</td>
                                                <td class="text-center fw-bold">{{ number_format($row->visit_ucs) }}</td>
                                                <td class="text-end">{{ number_format($row->sum_price_service_ucs, 2) }}</td>

                                                <td class="text-center">{{ number_format($row->hn_ofc) }}</td>
                                                <td class="text-center fw-bold">{{ number_format($row->visit_ofc) }}</td>
                                                <td class="text-end">{{ number_format($row->sum_price_service_ofc, 2) }}</td>

                                                <td class="text-center">{{ number_format($row->hn_sss) }}</td>
                                                <td class="text-center fw-bold">{{ number_format($row->visit_sss) }}</td>
                                                <td class="text-end">{{ number_format($row->sum_price_service_sss, 2) }}</td>

                                                <td class="text-center">{{ number_format($row->hn_lgo) }}</td>
                                                <td class="text-center fw-bold">{{ number_format($row->visit_lgo) }}</td>
                                                <td class="text-end">{{ number_format($row->sum_price_service_lgo, 2) }}</td>

                                                <td class="text-center">{{ number_format($row->hn_pay) }}</td>
                                                <td class="text-center fw-bold">{{ number_format($row->visit_pay) }}</td>
                                                <td class="text-end">{{ number_format($row->sum_price_service_pay, 2) }}</td>
                                            </tr>
                                            @php
                                                $totals['hn'] += $row->total_hn; $totals['visit'] += $row->total_visit; $totals['service'] += $row->total_sum_service;
                                                $totals['hn_ucs'] += $row->hn_ucs; $totals['visit_ucs'] += $row->visit_ucs; $totals['service_ucs'] += $row->sum_price_service_ucs;
                                                $totals['hn_ofc'] += $row->hn_ofc; $totals['visit_ofc'] += $row->visit_ofc; $totals['service_ofc'] += $row->sum_price_service_ofc;
                                                $totals['hn_sss'] += $row->hn_sss; $totals['visit_sss'] += $row->visit_sss; $totals['service_sss'] += $row->sum_price_service_sss;
                                                $totals['hn_lgo'] += $row->hn_lgo; $totals['visit_lgo'] += $row->visit_lgo; $totals['service_lgo'] += $row->sum_price_service_lgo;
                                                $totals['hn_pay'] += $row->hn_pay; $totals['visit_pay'] += $row->visit_pay; $totals['service_pay'] += $row->sum_price_service_pay;
                                            @endphp
                                            @endforeach
                                        </tbody>
                                        <tfoot class="bg-light fw-bold">
                                            <tr>
                                                <td class="sticky-col text-center">รวม</td>
                                                <td class="text-center">{{ number_format($totals['hn']) }}</td>
                                                <td class="text-center text-primary">{{ number_format($totals['visit']) }}</td>
                                                <td class="text-end">{{ number_format($totals['service'], 2) }}</td>

                                                <td class="text-center">{{ number_format($totals['hn_ucs']) }}</td>
                                                <td class="text-center">{{ number_format($totals['visit_ucs']) }}</td>
                                                <td class="text-end">{{ number_format($totals['service_ucs'], 2) }}</td>

                                                <td class="text-center">{{ number_format($totals['hn_ofc']) }}</td>
                                                <td class="text-center">{{ number_format($totals['visit_ofc']) }}</td>
                                                <td class="text-end">{{ number_format($totals['service_ofc'], 2) }}</td>

                                                <td class="text-center">{{ number_format($totals['hn_sss']) }}</td>
                                                <td class="text-center">{{ number_format($totals['visit_sss']) }}</td>
                                                <td class="text-end">{{ number_format($totals['service_sss'], 2) }}</td>

                                                <td class="text-center">{{ number_format($totals['hn_lgo']) }}</td>
                                                <td class="text-center">{{ number_format($totals['visit_lgo']) }}</td>
                                                <td class="text-end">{{ number_format($totals['service_lgo'], 2) }}</td>

                                                <td class="text-center">{{ number_format($totals['hn_pay']) }}</td>
                                                <td class="text-center">{{ number_format($totals['visit_pay']) }}</td>
                                                <td class="text-end">{{ number_format($totals['service_pay'], 2) }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
            $(document).ready(function() {

                // Shared chart options
                const chartOptions = {
                    chart: { 
                        type: 'bar', 
                        height: 450, 
                        toolbar: { show: true },
                        animations: { enabled: true, easing: 'easeinout', speed: 800 }
                    },
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '85%',
                            borderRadius: 4,
                            dataLabels: { position: 'top' }
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        offsetY: -22,
                        style: { 
                            fontSize: '11px', 
                            fontWeight: 'bold',
                            colors: ["#444"] 
                        },
                        formatter: function(val) {
                            return val > 0 ? val : '';
                        }
                    },
                    stroke: { show: true, width: 1, colors: ['transparent'] },
                    fill: { opacity: 1 },
                    legend: {
                        show: true,
                        position: 'top',
                        horizontalAlign: 'center',
                    },
                    colors: ['#0ea5e9', '#eab308', '#22c55e', '#a855f7', '#ef4444'],
                    grid: { borderColor: '#f1f1f1', padding: { top: 10 } }
                };

                // OPD Chart
                const statsOpd = @json($stats_opd);
                const opdOptions = {
                    ...chartOptions,
                    series: [
                        { name: 'UCS', data: statsOpd.map(d => d.visit_ucs) },
                        { name: 'OFC', data: statsOpd.map(d => d.visit_ofc) },
                        { name: 'SSS', data: statsOpd.map(d => d.visit_sss) },
                        { name: 'LGO', data: statsOpd.map(d => d.visit_lgo) },
                        { name: 'Pay', data: statsOpd.map(d => d.visit_pay) }
                    ],
                    xaxis: { 
                        categories: statsOpd.map(d => d.month_name),
                        labels: { style: { fontSize: '11px', fontWeight: 600 } }
                    },
                    yaxis: { 
                        title: { text: 'จำนวนครั้ง (Visit)', style: { fontWeight: 600 } },
                        labels: { formatter: (val) => val.toLocaleString() }
                    },
                };
                new ApexCharts(document.querySelector("#chart-opd"), opdOptions).render();

                // Handle tab switch chart resize
                window.dispatchEvent(new Event('resize'));

                // Excel Export
                $('.btn-export-excel').on('click', function() {
                    const target = $(this).data('target');
                    const title = $(this).prev('h6').text().trim();
                    
                    // Create a temporary DataTable to handle export
                    const dt = $(target).DataTable({
                        destroy: true,
                        paging: false,
                        searching: false,
                        info: false,
                        ordering: false,
                        autoWidth: false,
                        dom: 'tB', // Only table and buttons
                        buttons: [{
                            extend: 'excelHtml5',
                            title: title,
                            messageTop: 'ข้อมูลระหว่างวันที่ {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}',
                            filename: title + '_{{ date("Ymd") }}'
                        }]
                    });
                    dt.button(0).trigger();
                    dt.destroy();
                });
            });
        </script>
    @endpush
@endsection
