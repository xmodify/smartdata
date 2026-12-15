@extends('layouts.app')

@section('title', 'SmartData | ' . $title)

@section('topbar_actions')
    <a href="{{ route('hosxp.physic.index') }}" class="btn btn-light btn-sm fw-bold shadow-sm"
        style="border-radius: 10px; padding: 5px 15px; color: #f97316; transition: all 0.3s;">
        <i class="fas fa-chevron-left me-1"></i> ย้อนกลับ
    </a>
@endsection

@include('hosxp.physic.partials._theme_styles')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/datatables/buttons.dataTables.min.css') }}">
    <style>
        .chart-container {
            position: relative;
            height: 500px;
            width: 100%;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid px-2 px-md-3">
        @include('hosxp.physic.partials._filter_bar', [
            'icon' => 'fas fa-walking',
            'showShift' => true,
        ])

        <!-- Main Content -->
        <div class="row g-4 mb-4">
            <div class="col-xl-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0" style="border-radius: 15px 15px 0 0;">
                        <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-chart-bar me-2"></i>กราฟแสดง 20 อันดับโรค</h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartDiag"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0" style="border-radius: 15px 15px 0 0;">
                        <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-table me-2"></i>ตารางข้อมูล 20 อันดับโรค</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="tableDiag" class="table table-hover align-middle mb-0" style="width:100%">
                                <thead>
                                    <tr>
                                        <th class="text-center">อันดับ</th>
                                        <th class="text-center">ICD10</th>
                                        <th>ชื่อโรค</th>
                                        <th class="text-end">จำนวน</th>
                                        <th class="text-end text-primary">ชาย</th>
                                        <th class="text-end text-danger">หญิง</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($diag_top20 as $index => $row)
                                        <tr>
                                            <td class="text-center">
                                                @if ($index === 0)
                                                    <span class="badge rounded-pill bg-warning text-dark py-1 px-2">
                                                        <i class="fas fa-crown"></i> 1
                                                    </span>
                                                @elseif ($index === 1)
                                                    <span class="badge rounded-pill bg-secondary text-white py-1 px-2">
                                                        <i class="fas fa-crown"></i> 2
                                                    </span>
                                                @elseif ($index === 2)
                                                    <span class="badge rounded-pill bg-orange text-white py-1 px-2">
                                                        <i class="fas fa-crown"></i> 3
                                                    </span>
                                                @else
                                                    <span class="text-muted fw-bold">{{ $index + 1 }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1">{{ $row->code }}</span>
                                            </td>
                                            <td class="fw-semibold text-dark">{{ $row->name }}</td>
                                            <td class="text-end fw-bold text-orange">{{ number_format($row->sum) }}</td>
                                            <td class="text-end text-primary">{{ number_format($row->male) }}</td>
                                            <td class="text-end text-danger">{{ number_format($row->female) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('hosxp.physic.partials._date_picker_js')

    @push('scripts')
        <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
        <script src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('vendor/datatables/dataTables.buttons.min.js') }}"></script>
        <script src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
        <script src="{{ asset('vendor/datatables/buttons.html5.min.js') }}"></script>
        <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
        <script src="{{ asset('vendor/chartjs/chartjs-plugin-datalabels.min.js') }}"></script>

        <script>
            $(document).ready(function() {
                Chart.register(ChartDataLabels);
                const diagData = @json($diag_top20);

                if (diagData.length > 0) {
                    new Chart(document.getElementById('chartDiag'), {
                        type: 'bar',
                        data: {
                            labels: diagData.map(d => {
                                let text = d.name || d.code || '-';
                                return text.length > 25 ? text.substring(0, 25) + '...' : text;
                            }),
                            datasets: [{
                                label: 'จำนวน (ครั้ง)',
                                data: diagData.map(d => d.sum),
                                backgroundColor: '#f97316',
                                borderRadius: 4,
                                maxBarThickness: 15
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        title: (ctx) => diagData[ctx[0].dataIndex].name || diagData[ctx[0].dataIndex].code
                                    }
                                },
                                datalabels: {
                                    anchor: 'end',
                                    align: 'right',
                                    color: '#ea580c',
                                    font: { weight: 'bold', size: 10 },
                                    formatter: Math.round
                                }
                            },
                            scales: {
                                x: {
                                    display: false,
                                    beginAtZero: true,
                                    suggestedMax: Math.max(...diagData.map(d => parseInt(d.sum, 10) || 0)) * 1.15
                                },
                                y: {
                                    grid: { display: false },
                                    ticks: { font: { size: 10 } }
                                }
                            },
                            layout: { padding: { right: 40 } }
                        }
                    });
                }

                $('#tableDiag').DataTable({
                    dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success',
                        title: '{{ $title }}',
                        messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }} ({{ $shift_options[$shift] ?? "ทั้งหมด" }})'
                    }],
                    language: {
                        search: "ค้นหา:",
                        lengthMenu: "แสดง _MENU_ รายการ",
                        info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                        infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
                        zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา",
                        emptyTable: "ไม่มีข้อมูล",
                        paginate: {
                            previous: "ก่อนหน้า",
                            next: "ถัดไป"
                        }
                    },
                    pageLength: 10,
                    responsive: true
                });
            });
        </script>
    @endpush
@endsection
