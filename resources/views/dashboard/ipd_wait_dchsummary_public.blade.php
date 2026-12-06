<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>สรุปผู้ป่วยในรอสรุป Chart</title>
    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        body { font-family: 'Sarabun', 'Nunito', sans-serif; background: #f3f4f6; color: #374151; padding: 2rem 1rem; }
        .main-card { background: #fff; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,.05); border: 1px solid #e5e7eb; padding: 1.5rem; margin-bottom: 2rem; }
        .stat-card { border-radius: 12px; padding: 1rem 1.25rem; border: 2px solid; background: #fff; }
        .stat-card .num { font-size: 2rem; font-weight: 700; line-height: 1.1; }
        .stat-red { border-color: #f5c2c7; color: #dc3545; }
        .stat-blue { border-color: #b6d0fb; color: #2563eb; }
        .stat-yellow { border-color: #fde7a8; color: #b7791f; }
        @media (max-width: 575.98px) { body { padding: 1rem .5rem; } .main-card { padding: 1rem; } }
    </style>
</head>
<body>
<div class="container-lg">
    <div class="main-card">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h4 class="mb-1"><i class="fas fa-file-invoice text-primary me-2"></i>ผู้ป่วยในรอสรุป Chart (ยอดรวม)</h4>
                <div class="text-muted small">
                    ปีงบประมาณ {{ $budget_year }}
                    @if($start_date && $end_date)
                        (ระหว่างวันที่ {{ DateThai($start_date) }} ถึง {{ DateThai($end_date) }})
                    @endif
                </div>
            </div>
            <form method="GET" class="d-flex align-items-center gap-2 m-0">
                <label class="fw-bold text-muted small mb-0 text-nowrap">ปีงบประมาณ:</label>
                <select class="form-select form-select-sm" name="budget_year" onchange="this.form.submit()" style="width:180px;max-width:100%;border-radius:8px;">
                    @foreach ($budget_year_select as $row)
                        <option value="{{ $row->LEAVE_YEAR_ID }}" {{ (int) $budget_year === (int) $row->LEAVE_YEAR_ID ? 'selected' : '' }}>{{ $row->LEAVE_YEAR_NAME }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4"><div class="stat-card stat-red"><div class="small fw-bold">รอแพทย์สรุป Chart</div><div class="num">{{ number_format($totals['non_diagtext']) }}</div></div></div>
            <div class="col-12 col-md-4"><div class="stat-card stat-blue"><div class="small fw-bold">รอ Audit</div><div class="num">{{ number_format($totals['wait_audit']) }}</div></div></div>
            <div class="col-12 col-md-4"><div class="stat-card stat-yellow"><div class="small fw-bold">รอบันทึกรหัสโรค</div><div class="num">{{ number_format($totals['non_icd10']) }}</div></div></div>
        </div>

        <div id="stackedBarChart"></div>

        <div class="text-center mt-4">
            <a href="{{ route('ipd.wait_dchsummary') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-lock me-1"></i>ดูรายชื่อผู้ป่วย (ต้องเข้าสู่ระบบ)
            </a>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>
<script>
    const chartData = @json($chart_data);
    const h = Math.max(380, chartData.doctors.length * 42);
    const el = document.getElementById('stackedBarChart');
    el.style.minHeight = h + 'px';
    if (chartData.doctors.length === 0) {
        el.innerHTML = '<div class="text-center text-muted py-5">ไม่มีรายการค้างในปีงบประมาณนี้</div>';
    } else {
        new ApexCharts(el, {
            series: [
                { name: 'รอสรุป Chart', data: chartData.non_diagtext },
                { name: 'รอ Audit', data: chartData.wait_audit },
                { name: 'รอบันทึกรหัสโรค', data: chartData.non_icd10 }
            ],
            chart: { type: 'bar', height: h, stacked: true, toolbar: { show: false } },
            plotOptions: { bar: { horizontal: true, barHeight: '75%' } },
            colors: ['#dc3545', '#2563eb', '#f6c23e'],
            xaxis: { categories: chartData.doctors.map(d => d || 'ไม่ระบุแพทย์') },
            yaxis: { labels: { style: { fontSize: '12px', fontWeight: 'bold' } } },
            legend: { position: 'top', horizontalAlign: 'left' },
            dataLabels: { enabled: true, style: { fontSize: '11px', fontWeight: 'bold', colors: ['#fff'] }, formatter: v => v > 0 ? v : '' }
        }).render();
    }
</script>
</body>
</html>
