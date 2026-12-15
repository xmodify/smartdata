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
        .nav-pills .nav-link {
            border-radius: 10px;
            padding: 8px 20px;
            font-weight: 600;
            color: #64748b;
        }
        .nav-pills .nav-link.active {
            background-color: #f97316;
            color: #fff;
            box-shadow: 0 4px 10px rgba(249, 115, 22, 0.25);
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid px-2 px-md-3">
        @include('hosxp.physic.partials._filter_bar', [
            'icon' => 'fas fa-bed-pulse',
            'showShift' => false,
            'subtitle' => 'ติดตามปริมาณและมูลค่าบริการฟื้นฟูผู้ป่วยใน (IPD จาก opitemrece หมวด 14) แยกตามหอผู้ป่วย/กลุ่มโรค และบริการ IMC (ใน รพ. + เยี่ยมบ้าน)',
        ])

        <!-- KPI Row -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="physic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">ผู้ป่วยในที่รับกายภาพ (IPD)</div>
                            <div class="h4 fw-bold text-orange mb-0">{{ number_format($ipd_kpi->total_an) }} AN</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ number_format($ipd_kpi->total_items) }} หัตถการ</div>
                        </div>
                        <span class="physic-kpi-icon bg-pastel-orange text-orange"><i class="fas fa-bed-pulse"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="physic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">มูลค่าบริการ IPD รวม</div>
                            <div class="h4 fw-bold text-primary mb-0">฿{{ number_format($ipd_kpi->total_rev, 0) }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">กายภาพ ฿{{ number_format($ipd_kpi->service_rev, 0) }} · อุปกรณ์ ฿{{ number_format($ipd_kpi->inst_rev, 0) }}</div>
                        </div>
                        <span class="physic-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-hospital-user"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="physic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">บริการ IMC รวม</div>
                            <div class="h4 fw-bold text-success mb-0">{{ number_format($imc_kpi->total_qty) }} ครั้ง</div>
                            <div class="text-muted" style="font-size: 0.75rem;">ใน รพ. {{ number_format($imc_kpi->hosp_qty) }} · เยี่ยมบ้าน {{ number_format($imc_kpi->home_qty) }}</div>
                        </div>
                        <span class="physic-kpi-icon bg-success bg-opacity-10 text-success"><i class="fas fa-house-medical"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="physic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">มูลค่าบริการ IMC รวม</div>
                            <div class="h4 fw-bold text-dark mb-0">฿{{ number_format($imc_kpi->total_rev, 0) }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Intermediate Care (OPD/IPD)</div>
                        </div>
                        <span class="physic-kpi-icon bg-info bg-opacity-10 text-info"><i class="fas fa-hand-holding-medical"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="physic-tabs-wrap mb-4">
            <ul class="nav nav-pills bg-white p-1 shadow-sm d-inline-flex" style="border-radius: 12px; border: 1px solid #f1f5f9;" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="tab-ipd-btn" data-bs-toggle="tab" data-bs-target="#pane-ipd" type="button" role="tab">
                        <i class="fas fa-bed-pulse me-1"></i> ผู้ป่วยใน (IPD Rehab)
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab-imc-btn" data-bs-toggle="tab" data-bs-target="#pane-imc" type="button" role="tab">
                        <i class="fas fa-house-medical me-1"></i> ฟื้นฟูระยะกลาง (IMC)
                    </button>
                </li>
            </ul>
        </div>

        <div class="tab-content">
            <!-- IPD Pane -->
            <div class="tab-pane fade show active" id="pane-ipd" role="tabpanel">
                <div class="row g-3 mb-4">
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                            <div class="card-header bg-white py-3 border-0">
                                <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-chart-bar me-2"></i>แนวโน้มผู้ป่วยในกายภาพรายเดือน (AN และมูลค่า)</h6>
                            </div>
                            <div class="card-body">
                                <div id="chart-ipd-monthly"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                            <div class="card-header bg-white py-3 border-0">
                                <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-chart-pie me-2"></i>สัดส่วนผู้ป่วยในแยกตามกลุ่มโรคฟื้นฟู (AN)</h6>
                            </div>
                            <div class="card-body">
                                <div id="chart-ipd-diag"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                            <div class="card-header bg-pastel-orange py-3 border-0" style="border-radius: 15px 15px 0 0;">
                                <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-hospital me-2"></i>สรุปผู้ป่วยในแยกตามหอผู้ป่วย (Ward)</h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0" id="table-ipd-ward" style="width: 100%;">
                                        <thead>
                                            <tr>
                                                <th>หอผู้ป่วย</th>
                                                <th class="text-end">AN</th>
                                                <th class="text-end">หัตถการ</th>
                                                <th class="text-end">วันนอนเฉลี่ย</th>
                                                <th class="text-end">ค่ากายภาพ (14)</th>
                                                <th class="text-end">ค่าอุปกรณ์ (02)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($ipd_by_ward as $w)
                                                <tr>
                                                    <td class="fw-bold">{{ $w->ward_name }}</td>
                                                    <td class="text-end fw-bold text-primary">{{ number_format($w->total_an) }}</td>
                                                    <td class="text-end">{{ number_format($w->total_items) }}</td>
                                                    <td class="text-end">{{ number_format($w->avg_los, 1) }} วัน</td>
                                                    <td class="text-end fw-semibold text-orange">{{ number_format($w->service_rev, 2) }}</td>
                                                    <td class="text-end">{{ number_format($w->inst_rev, 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                            <div class="card-header bg-pastel-orange py-3 border-0" style="border-radius: 15px 15px 0 0;">
                                <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-stethoscope me-2"></i>สรุปผู้ป่วยในแยกตามกลุ่มโรคฟื้นฟู</h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0" id="table-ipd-diag" style="width: 100%;">
                                        <thead>
                                            <tr>
                                                <th>กลุ่มโรคฟื้นฟู</th>
                                                <th class="text-end">AN</th>
                                                <th class="text-end">หัตถการ</th>
                                                <th class="text-end">วันนอนเฉลี่ย</th>
                                                <th class="text-end">มูลค่ารวม (บาท)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($ipd_by_diag as $d)
                                                <tr>
                                                    <td class="fw-bold">{{ $d->diag_group }}</td>
                                                    <td class="text-end fw-bold text-primary">{{ number_format($d->total_an) }}</td>
                                                    <td class="text-end">{{ number_format($d->total_items) }}</td>
                                                    <td class="text-end">{{ number_format($d->avg_los, 1) }} วัน</td>
                                                    <td class="text-end fw-semibold text-orange">{{ number_format($d->total_rev, 2) }}</td>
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

            <!-- IMC Pane -->
            <div class="tab-pane fade" id="pane-imc" role="tabpanel">
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-chart-column me-2"></i>แนวโน้มบริการ IMC รายเดือน (ใน รพ. vs เยี่ยมบ้าน)</h6>
                    </div>
                    <div class="card-body">
                        <div id="chart-imc-monthly"></div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
                    <div class="card-header bg-pastel-orange py-3 border-0" style="border-radius: 15px 15px 0 0;">
                        <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-list me-2"></i>รายการบริการ IMC (Intermediate Care)</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="table-imc-items" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>รหัส</th>
                                        <th>รายการบริการ IMC</th>
                                        <th>ประเภท</th>
                                        <th class="text-end">ผู้ป่วย (HN)</th>
                                        <th class="text-end">ครั้ง (Visit/AN)</th>
                                        <th class="text-end">จำนวนหน่วย</th>
                                        <th class="text-end">มูลค่ารวม (บาท)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($imc_items as $im)
                                        <tr>
                                            <td><span class="badge bg-light text-dark border">{{ $im->icode }}</span></td>
                                            <td class="fw-bold">{{ $im->name }}</td>
                                            <td>
                                                <span class="badge {{ str_contains($im->imc_type, 'เยี่ยมบ้าน') ? 'bg-success' : 'bg-primary' }}">
                                                    {{ $im->imc_type }}
                                                </span>
                                            </td>
                                            <td class="text-end">{{ number_format($im->unique_hn) }}</td>
                                            <td class="text-end">{{ number_format($im->total_visits) }}</td>
                                            <td class="text-end fw-bold">{{ number_format($im->total_qty) }}</td>
                                            <td class="text-end fw-bold text-orange">{{ number_format($im->total_rev, 2) }}</td>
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
        <script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>

        <script>
            $(document).ready(function () {
                const ipdMonthly = @json($ipd_monthly);
                const ipdDiag = @json($ipd_by_diag);
                const imcMonthly = @json($imc_monthly);

                new ApexCharts(document.querySelector('#chart-ipd-monthly'), {
                    chart: { type: 'bar', height: 300, toolbar: { show: false } },
                    series: [
                        { name: 'จำนวนผู้ป่วยใน (AN)', data: ipdMonthly.map(r => Number(r.total_an)) },
                        { name: 'จำนวนหัตถการกายภาพ', data: ipdMonthly.map(r => Number(r.total_items)) }
                    ],
                    xaxis: { categories: ipdMonthly.map(r => r.month_name) },
                    colors: ['#f97316', '#3b82f6'],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' }
                }).render();

                if (ipdDiag.length > 0) {
                    new ApexCharts(document.querySelector('#chart-ipd-diag'), {
                        chart: { type: 'donut', height: 300 },
                        labels: ipdDiag.map(d => d.diag_group),
                        series: ipdDiag.map(d => Number(d.total_an)),
                        colors: ['#f97316', '#3b82f6', '#10b981', '#8b5cf6', '#eab308', '#ec4899', '#06b6d4', '#64748b'],
                        legend: { position: 'bottom', fontSize: '12px' }
                    }).render();
                }

                new ApexCharts(document.querySelector('#chart-imc-monthly'), {
                    chart: { type: 'bar', height: 300, stacked: true, toolbar: { show: false } },
                    series: [
                        { name: 'IMC ใน รพ.', data: imcMonthly.map(m => Number(m.hosp_qty)) },
                        { name: 'IMC เยี่ยมบ้าน', data: imcMonthly.map(m => Number(m.home_qty)) }
                    ],
                    xaxis: { categories: imcMonthly.map(m => m.month_name) },
                    colors: ['#3b82f6', '#10b981'],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '50%' } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' }
                }).render();

                const dtOpts = (title, orderCol) => ({
                    dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success',
                        title: title,
                        messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }}'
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
                    order: [[orderCol, 'desc']],
                    pageLength: 10,
                    responsive: true
                });

                $('#table-ipd-ward').DataTable(dtOpts('บริการกายภาพผู้ป่วยในแยกหอผู้ป่วย', 1));
                $('#table-ipd-diag').DataTable(dtOpts('บริการกายภาพผู้ป่วยในแยกกลุ่มโรค', 1));
                $('#table-imc-items').DataTable(dtOpts('รายการบริการ IMC กายภาพบำบัด', 6));

                $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
                    $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                    window.dispatchEvent(new Event('resize'));
                });
            });
        </script>
    @endpush
@endsection
