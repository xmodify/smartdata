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
    <style>
        .nav-tabs-custom { background: #fff; border-radius: 12px; padding: 0.5rem 0.5rem 0 0.5rem; border: 1px solid #f0f0f0; margin-bottom: 1.5rem; }
        .nav-tabs-custom .nav-link { border: none; color: #6e707e; padding: 0.75rem 1.25rem; border-radius: 8px 8px 0 0; }
        .nav-tabs-custom .nav-link.active { color: #9333ea; background: #f3e8ff; border-bottom: 3px solid #a855f7; font-weight: 700; }
        .chart-container { position: relative; height: 380px; width: 100%; }
    </style>
@endpush

@section('content')
    <div class="container-fluid px-2 px-md-3">
        @include('hosxp.partials._clinic_filter_bar', [
            'icon' => 'fas fa-hand-holding-usd',
            'showShift' => true,
        ])

        <div class="nav-tabs-custom clinic-tabs-wrap">
            <ul class="nav nav-tabs border-0" id="valueTabs" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#dent" type="button" role="tab"><i class="fas fa-tooth me-1"></i> รายการทันตกรรม (หมวด 13)</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#inst" type="button" role="tab"><i class="fas fa-tools me-1"></i> ฟันเทียม / อุปกรณ์ (หมวด 02)</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#other" type="button" role="tab"><i class="fas fa-box-open me-1"></i> รายการอื่น ๆ</button></li>
            </ul>
        </div>

        @php
            $tabs = [
                ['id' => 'dent', 'data' => $data_dent, 'color' => '#a855f7', 'title' => 'บริการทันตกรรม'],
                ['id' => 'inst', 'data' => $data_inst, 'color' => '#7c3aed', 'title' => 'ฟันเทียม / อุปกรณ์ (หมวด 02)'],
                ['id' => 'other', 'data' => $data_other, 'color' => '#6366f1', 'title' => 'รายการอื่น ๆ'],
            ];
        @endphp

        <div class="tab-content">
            @foreach ($tabs as $index => $tab)
                <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="{{ $tab['id'] }}" role="tabpanel">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm text-white" style="border-radius: 14px; background: linear-gradient(135deg, {{ $tab['color'] }} 0%, #1e1b4b 160%);">
                                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small opacity-75">มูลค่ารวม ({{ $tab['title'] }})</div>
                                        <div class="h3 mb-0 fw-bold">฿{{ number_format(collect($tab['data'])->sum('sum_price'), 2) }}</div>
                                    </div>
                                    <i class="fas fa-coins fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm text-white" style="border-radius: 14px; background: linear-gradient(135deg, #64748b 0%, #334155 100%);">
                                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small opacity-75">จำนวนหน่วยบริการทั้งหมด</div>
                                        <div class="h3 mb-0 fw-bold">{{ number_format(collect($tab['data'])->sum('qty')) }}</div>
                                    </div>
                                    <i class="fas fa-layer-group fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-xl-5">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                                <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-chart-bar me-2"></i>10 อันดับมูลค่าสูงสุด</h6></div>
                                <div class="card-body"><div class="chart-container"><canvas id="chart-{{ $tab['id'] }}"></canvas></div></div>
                            </div>
                        </div>
                        <div class="col-xl-7">
                            <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                                <div class="card-header bg-white py-3 border-0"><h6 class="fw-bold mb-0 text-clinic"><i class="fas fa-table me-2"></i>รายการบริการ ({{ $tab['title'] }})</h6></div>
                                <div class="card-body p-4">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle datatable-value mb-0" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th class="text-center">อันดับ</th>
                                                    <th>รหัส</th>
                                                    <th>ชื่อรายการ</th>
                                                    <th class="text-end">จำนวน</th>
                                                    <th class="text-end">ชาย</th>
                                                    <th class="text-end">หญิง</th>
                                                    <th class="text-end">ราคา/หน่วย</th>
                                                    <th class="text-end">มูลค่ารวม</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($tab['data'] as $idx => $item)
                                                    <tr>
                                                        <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                                        <td><span class="badge bg-light text-dark border">{{ $item->icode }}</span></td>
                                                        <td class="fw-semibold">{{ $item->name }}</td>
                                                        <td class="text-end fw-bold">{{ number_format($item->qty) }}</td>
                                                        <td class="text-end text-primary">{{ number_format($item->male) }}</td>
                                                        <td class="text-end text-danger">{{ number_format($item->female) }}</td>
                                                        <td class="text-end">{{ number_format($item->unitprice, 2) }}</td>
                                                        <td class="text-end fw-bold text-clinic">{{ number_format($item->sum_price, 2) }}</td>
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
            @endforeach
        </div>
    </div>

    @include('hosxp.partials._clinic_date_picker_js')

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
                const tabsData = { dent: @json($data_dent), inst: @json($data_inst), other: @json($data_other) };
                const colors = { dent: '#a855f7', inst: '#7c3aed', other: '#6366f1' };

                Object.keys(tabsData).forEach(key => {
                    const data = tabsData[key].slice(0, 10);
                    if (data.length > 0) {
                        new Chart(document.getElementById('chart-' + key), {
                            type: 'bar',
                            data: {
                                labels: data.map(d => d.name.length > 22 ? d.name.substring(0, 22) + '...' : d.name),
                                datasets: [{ data: data.map(d => d.sum_price), backgroundColor: colors[key], borderRadius: 5 }]
                            },
                            options: {
                                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false },
                                    datalabels: { anchor: 'end', align: 'right', formatter: val => '฿' + Math.round(val).toLocaleString(), font: { size: 10, weight: 'bold' } }
                                },
                                scales: { x: { display: false }, y: { ticks: { font: { size: 11 } } } },
                                layout: { padding: { right: 70 } }
                            }
                        });
                    }
                });

                $('.datatable-value').DataTable({
                    dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success',
                        title: '{{ $title }}',
                        messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }} ({{ $shift_options[$shift] ?? "ทั้งหมด" }})'
                    }],
                    pageLength: 10,
                    order: [[7, 'desc']],
                    language: {
                        search: "ค้นหา:",
                        lengthMenu: "แสดง _MENU_ รายการ",
                        info: "แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                        infoEmpty: "แสดง 0 ถึง 0 จากทั้งหมด 0 รายการ",
                        zeroRecords: "ไม่พบข้อมูลที่ตรงกับการค้นหา",
                        emptyTable: "ไม่มีข้อมูล",
                        paginate: { previous: "ก่อนหน้า", next: "ถัดไป" }
                    }
                });

                $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
                    $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                });
            });
        </script>
    @endpush
@endsection
