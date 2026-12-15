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
@endpush

@section('content')
    @php
        $totalRev = collect($group_summary)->sum('total_rev');
        $totalQty = collect($group_summary)->sum('total_qty');
        $topGroup = $group_summary[0] ?? null;
        $ofcLgoRev = collect($group_summary)->sum('ofc_lgo_rev');
        $ofcLgoPct = $totalRev > 0 ? round(($ofcLgoRev / $totalRev) * 100, 1) : 0;
        $avgMonthlyRev = $months_span > 0 ? ($totalRev / $months_span) : 0;
    @endphp

    <div class="container-fluid px-2 px-md-3">
        @include('hosxp.physic.partials._filter_bar', [
            'icon' => 'fas fa-sack-dollar',
            'showShift' => true,
            'subtitle' => 'วิเคราะห์สัดส่วนบริการทำเงิน (หมวด 14 กายภาพบำบัด + หมวด 02 กายอุปกรณ์) และประมาณการจุดคุ้มทุนสำหรับวางแผนลงทุนเครื่องมือ',
        ])

        <!-- KPI Row -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="physic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">มูลค่าบริการรวม (OPD)</div>
                            <div class="h4 fw-bold text-orange mb-0">฿{{ number_format($totalRev, 0) }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">เฉลี่ย ฿{{ number_format($avgMonthlyRev, 0) }}/เดือน</div>
                        </div>
                        <span class="physic-kpi-icon bg-pastel-orange text-orange"><i class="fas fa-coins"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="physic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">จำนวนหัตถการ/ชิ้นรวม</div>
                            <div class="h4 fw-bold text-primary mb-0">{{ number_format($totalQty) }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ count($item_detail) }} รายการรหัสบริการ</div>
                        </div>
                        <span class="physic-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-layer-group"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="physic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">บริการทำเงินอันดับ 1</div>
                            <div class="fw-bold text-dark text-truncate" style="max-width: 190px;">{{ $topGroup->category_name ?? '-' }}</div>
                            <div class="text-success fw-semibold small">
                                ฿{{ number_format($topGroup->total_rev ?? 0, 0) }}
                                ({{ $totalRev > 0 && $topGroup ? round(($topGroup->total_rev / $totalRev) * 100, 1) : 0 }}%)
                            </div>
                        </div>
                        <span class="physic-kpi-icon bg-success bg-opacity-10 text-success"><i class="fas fa-trophy"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="physic-kpi-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">สัดส่วนสิทธิเบิกได้ (ขรก.+อปท.)</div>
                            <div class="h4 fw-bold text-info mb-0">{{ $ofcLgoPct }}%</div>
                            <div class="text-muted" style="font-size: 0.75rem;">฿{{ number_format($ofcLgoRev, 0) }}</div>
                        </div>
                        <span class="physic-kpi-icon bg-info bg-opacity-10 text-info"><i class="fas fa-file-invoice-dollar"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts: Service Mix Share & Monthly Trend -->
        <div class="row g-3 mb-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-chart-pie me-2"></i>สัดส่วนมูลค่าแยกตามกลุ่มเครื่องมือ/บริการ</h6>
                    </div>
                    <div class="card-body">
                        <div id="chart-mix-donut"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
                    <div class="card-header bg-white py-3 border-0">
                        <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-chart-area me-2"></i>แนวโน้มรายได้รายเดือนของกลุ่มบริการทำเงินหลัก</h6>
                    </div>
                    <div class="card-body">
                        <div id="chart-mix-monthly"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interactive Equipment ROI / Break-even Calculator -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px; border-left: 4px solid #f97316 !important;">
            <div class="card-header bg-pastel-orange py-3 border-0" style="border-radius: 15px 15px 0 0;">
                <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-calculator me-2"></i>เครื่องมือประมาณการจุดคุ้มทุน (Break-even / ROI) สำหรับแผนธุรกิจ</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted">เลือกกลุ่มบริการเพื่อดึงรายได้เฉลี่ย/เดือนจริง</label>
                        <select id="roi-category-select" class="form-select">
                            @foreach ($group_summary as $idx => $g)
                                @php $mRev = $months_span > 0 ? round($g->total_rev / $months_span, 0) : 0; @endphp
                                <option value="{{ $mRev }}" {{ $idx === 0 ? 'selected' : '' }}>
                                    {{ $g->category_name }} (เฉลี่ย ฿{{ number_format($mRev) }}/เดือน)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted">งบลงทุนเครื่องมือ (บาท)</label>
                        <input type="number" id="roi-invest" class="form-control" value="1500000" min="0" step="50000">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted">ต้นทุนดำเนินการ/เดือน</label>
                        <input type="number" id="roi-opex" class="form-control" value="35000" min="0" step="5000">
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-muted">ระยะเวลาคืนทุนโดยประมาณ</div>
                                <div class="h5 fw-bold text-orange mb-0" id="roi-result-months">-</div>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted">กำไรสุทธิ/เดือน</div>
                                <div class="fw-bold text-success" id="roi-net-monthly">-</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Group Summary Table -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
            <div class="card-header bg-white py-3 border-0">
                <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-table me-2"></i>สรุปมูลค่าตามกลุ่มเครื่องมือและบริการ (แยกเวรและแยกสิทธิ)</h6>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-roi-group" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>กลุ่มบริการ / เครื่องมือ</th>
                                <th class="text-end">Visit</th>
                                <th class="text-end">จำนวน (ครั้ง/ชิ้น)</th>
                                <th class="text-end">มูลค่ารวม (บาท)</th>
                                <th class="text-end">สัดส่วน %</th>
                                <th class="text-end">เวรเช้า วันทำการ</th>
                                <th class="text-end">เวรเช้า วันหยุด</th>
                                <th class="text-end">เวร BD</th>
                                <th class="text-end">บัตรทอง (UCS)</th>
                                <th class="text-end">ขรก./อปท.</th>
                                <th class="text-end">ปสก.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group_summary as $g)
                                @php $pct = $totalRev > 0 ? round(($g->total_rev / $totalRev) * 100, 1) : 0; @endphp
                                <tr>
                                    <td class="fw-bold text-dark">{{ $g->category_name }}</td>
                                    <td class="text-end">{{ number_format($g->total_visits) }}</td>
                                    <td class="text-end">{{ number_format($g->total_qty) }}</td>
                                    <td class="text-end fw-bold text-orange">{{ number_format($g->total_rev, 2) }}</td>
                                    <td class="text-end"><span class="badge bg-pastel-orange text-orange">{{ $pct }}%</span></td>
                                    <td class="text-end">{{ number_format($g->workday_rev, 2) }}</td>
                                    <td class="text-end text-success">{{ number_format($g->holiday_rev, 2) }}</td>
                                    <td class="text-end text-primary">{{ number_format($g->bd_rev, 2) }}</td>
                                    <td class="text-end">{{ number_format($g->ucs_rev, 2) }}</td>
                                    <td class="text-end">{{ number_format($g->ofc_lgo_rev, 2) }}</td>
                                    <td class="text-end">{{ number_format($g->sss_rev, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Detailed Item Table -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
            <div class="card-header bg-white py-3 border-0">
                <h6 class="fw-bold mb-0 text-orange"><i class="fas fa-list-ol me-2"></i>รายละเอียดรายรหัสหัตถการและกายอุปกรณ์</h6>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-roi-items" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>รหัส</th>
                                <th>รายการบริการ</th>
                                <th>กลุ่มเครื่องมือ</th>
                                <th class="text-end">ราคา/หน่วย</th>
                                <th class="text-end">วันทำการ</th>
                                <th class="text-end">วันหยุด</th>
                                <th class="text-end">เวร BD</th>
                                <th class="text-end">รวมจำนวน</th>
                                <th class="text-end">มูลค่ารวม (บาท)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($item_detail as $it)
                                <tr>
                                    <td><span class="badge bg-light text-dark border">{{ $it->icode }}</span></td>
                                    <td class="fw-semibold">{{ $it->name }}</td>
                                    <td><span class="badge bg-pastel-orange text-orange">{{ $it->category_name }}</span></td>
                                    <td class="text-end">{{ number_format($it->unitprice, 2) }}</td>
                                    <td class="text-end">{{ number_format($it->workday_qty) }}</td>
                                    <td class="text-end text-success">{{ number_format($it->holiday_qty) }}</td>
                                    <td class="text-end text-primary">{{ number_format($it->bd_qty) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($it->total_qty) }}</td>
                                    <td class="text-end fw-bold text-orange">{{ number_format($it->total_rev, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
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
                const groupData = @json($group_summary);
                const monthlyMix = @json($monthly_mix);

                if (groupData.length > 0) {
                    new ApexCharts(document.querySelector('#chart-mix-donut'), {
                        chart: { type: 'donut', height: 330 },
                        labels: groupData.map(g => g.category_name),
                        series: groupData.map(g => Math.round(Number(g.total_rev))),
                        colors: ['#f97316', '#3b82f6', '#10b981', '#8b5cf6', '#eab308', '#ec4899', '#06b6d4', '#64748b', '#ef4444', '#84cc16'],
                        legend: { position: 'bottom', fontSize: '12px' },
                        tooltip: { y: { formatter: val => '฿' + val.toLocaleString() } }
                    }).render();
                }

                new ApexCharts(document.querySelector('#chart-mix-monthly'), {
                    chart: { type: 'bar', height: 330, stacked: true, toolbar: { show: false } },
                    series: [
                        { name: 'PMS คลื่นแม่เหล็กไฟฟ้า', data: monthlyMix.map(m => Math.round(Number(m.rev_pms))) },
                        { name: 'กายอุปกรณ์ (หมวด 02)', data: monthlyMix.map(m => Math.round(Number(m.rev_inst))) },
                        { name: 'Exercise / Home Program', data: monthlyMix.map(m => Math.round(Number(m.rev_exercise))) },
                        { name: 'Short Wave / Traction', data: monthlyMix.map(m => Math.round(Number(m.rev_modality))) },
                        { name: 'หัตถการอื่น ๆ', data: monthlyMix.map(m => Math.round(Number(m.rev_other))) }
                    ],
                    xaxis: { categories: monthlyMix.map(m => m.month_name) },
                    yaxis: { labels: { formatter: val => '฿' + Math.round(val).toLocaleString() } },
                    colors: ['#f97316', '#3b82f6', '#10b981', '#8b5cf6', '#94a3b8'],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                    dataLabels: { enabled: false },
                    legend: { position: 'top' },
                    tooltip: { y: { formatter: val => '฿' + val.toLocaleString() } }
                }).render();

                // Interactive ROI Calculator
                function calcRoi() {
                    const monthlyRev = parseFloat($('#roi-category-select').val()) || 0;
                    const invest = parseFloat($('#roi-invest').val()) || 0;
                    const opex = parseFloat($('#roi-opex').val()) || 0;
                    const net = monthlyRev - opex;
                    $('#roi-net-monthly').text((net >= 0 ? '฿' : '-฿') + Math.abs(Math.round(net)).toLocaleString())
                        .toggleClass('text-success', net > 0).toggleClass('text-danger', net <= 0);
                    if (invest <= 0) {
                        $('#roi-result-months').text('0 เดือน');
                    } else if (net <= 0) {
                        $('#roi-result-months').text('ยังไม่คุ้มทุน (รายได้ต่ำกว่าต้นทุน)');
                    } else {
                        const months = invest / net;
                        const years = (months / 12).toFixed(1);
                        $('#roi-result-months').text(months.toFixed(1) + ' เดือน (' + years + ' ปี)');
                    }
                }
                $('#roi-category-select, #roi-invest, #roi-opex').on('input change', calcRoi);
                calcRoi();

                const dtOpts = (title, orderCol) => ({
                    dom: '<"d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"<"d-flex align-items-center"l><"d-flex flex-wrap align-items-center gap-3"fB>>rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success',
                        title: title,
                        messageTop: 'ช่วงวันที่: {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }} ({{ $shift_options[$shift] ?? "ทั้งหมด" }})'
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

                $('#table-roi-group').DataTable(dtOpts('สรุปกลุ่มบริการทำเงิน กายภาพบำบัด', 3));
                $('#table-roi-items').DataTable(dtOpts('รายละเอียดรายการหัตถการและกายอุปกรณ์', 8));
            });
        </script>
    @endpush
@endsection
