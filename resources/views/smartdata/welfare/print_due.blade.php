<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายชื่อหักเงินยืมสวัสดิการ {{ $monthLabel }}</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @import url('{{ asset('vendor/fonts/sarabun.css') }}');

        * { font-family: 'Sarabun', sans-serif; box-sizing: border-box; }
        body { background: #eef2f7; margin: 0; padding: 18px; color: #1e293b; }

        .print-page {
            width: 210mm;
            max-width: 100%;
            min-height: 297mm;
            margin: 0 auto;
            background: #fff;
            padding: 14mm 12mm;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.1);
        }
        .doc-header { text-align: center; border-bottom: 2px solid #0f766e; padding-bottom: 8px; margin-bottom: 10px; }
        .hospital-name { font-size: 1.2rem; font-weight: 700; color: #0f766e; }
        .doc-title { font-size: 1.05rem; font-weight: 700; margin-top: 2px; }

        .due-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        .due-table th, .due-table td { border: 1px solid #94a3b8; padding: 5px 6px; vertical-align: top; }
        .due-table th { background: #f1f5f9; font-weight: 700; text-align: center; }
        .due-table thead { display: table-header-group; }
        .due-table tr, .due-table tbody.person { page-break-inside: avoid; }
        .dept-row td { background: #e6f4f1; font-weight: 700; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .due-table .total { font-weight: 700; font-size: 0.9rem; }
        .num { text-align: right; white-space: nowrap; }

        .sign-grid { display: flex; justify-content: space-between; gap: 40px; margin-top: 28px; page-break-inside: avoid; }
        .sign-col { flex: 1; text-align: center; font-size: 0.88rem; }
        .sign-space { height: 36px; border-bottom: 1px dotted #334155; margin: 8px 30px 4px; }

        .print-footer { margin-top: 16px; font-size: 0.72rem; color: #64748b; text-align: right; }

        @media print {
            @page { size: A4 portrait; margin: 12mm 10mm; }
            body { background: #fff; padding: 0; color: #000; }
            .no-print { display: none !important; }
            .print-page { width: 100%; min-height: auto; padding: 0; box-shadow: none; }
            .doc-header { border-bottom-color: #000; }
            .hospital-name { color: #000; }
            .due-table th, .due-table td { border-color: #000; }
            .due-table th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .print-footer { color: #000; }
        }
    </style>
</head>
<body>

<div class="no-print d-flex flex-wrap justify-content-center align-items-center gap-2 mb-3">
    <form method="GET" action="{{ route('welfare.loans.due_print') }}" class="d-flex align-items-center gap-2 m-0">
        <label for="month" class="fw-semibold small">ประจำเดือน</label>
        <select name="month" id="month" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            @foreach($monthOptions as $value => $label)
                <option value="{{ $value }}" @selected($value === $month)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
    <button type="button" class="btn btn-sm text-white px-3" style="background:#0f766e;" onclick="window.print()">
        <i class="fas fa-print me-1"></i> พิมพ์ (A4)
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.close()">ปิดหน้าต่าง</button>
</div>

<div class="print-page">
    <div class="doc-header">
        <div class="hospital-name">{{ $settings['hospital_name'] ?: 'โรงพยาบาล' }}</div>
        <div class="doc-title">รายชื่อหักเงินยืมสวัสดิการ ประจำเดือน {{ $monthLabel }}</div>
    </div>

    @php
        // คอลัมน์ค้างเก่าแสดงเฉพาะเดือนที่มียอดค้างจริง
        $hasArrears = $totalArrears > 0;
        $columns = $hasArrears ? 7 : 6;
        $number = 0;
    @endphp
    <table class="due-table">
        <thead>
            <tr>
                <th style="width:7%;">ลำดับ</th>
                <th>ชื่อ-สกุล</th>
                <th style="width:17%;">เลขที่สัญญา</th>
                <th style="width:9%;">งวดที่</th>
                <th style="width:14%;">ยอดงวด</th>
                @if($hasArrears)
                    <th style="width:13%;">ค้างเก่า</th>
                @endif
                <th style="width:15%;">รวมหัก (บาท)</th>
            </tr>
        </thead>
        @forelse($departments as $department => $members)
            <tbody>
                <tr class="dept-row">
                    <td colspan="{{ $columns - 1 }}">{{ $department }} ({{ $members->count() }} คน)</td>
                    <td class="num">{{ number_format($members->sum('current') + $members->sum('arrears'), 2) }}</td>
                </tr>
            </tbody>
            @foreach($members as $person)
                @php $rows = count($person['contracts']); $number++; @endphp
                <tbody class="person">
                    @foreach($person['contracts'] as $contract)
                        <tr>
                            @if($loop->first)
                                <td class="text-center" rowspan="{{ $rows }}">{{ $number }}</td>
                                <td class="fw-bold" rowspan="{{ $rows }}">{{ $person['name'] }}</td>
                            @endif
                            <td>{{ $contract['loan_no'] }}</td>
                            <td class="text-center">{{ $contract['installment'] }}</td>
                            <td class="num">{{ number_format($contract['current'], 2) }}</td>
                            @if($hasArrears)
                                <td class="num">{{ $contract['arrears'] > 0 ? number_format($contract['arrears'], 2) : '-' }}</td>
                            @endif
                            @if($loop->first)
                                <td class="num total" rowspan="{{ $rows }}">{{ number_format($person['current'] + $person['arrears'], 2) }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        @empty
            <tbody><tr><td colspan="{{ $columns }}" class="text-center py-3">ไม่มีรายการที่ต้องหักในเดือนนี้</td></tr></tbody>
        @endforelse
        @if($people->isNotEmpty())
            <tbody>
                <tr class="fw-bold">
                    <td colspan="4" class="text-end">รวมทั้งหมด {{ number_format($people->count()) }} คน</td>
                    <td class="num">{{ number_format($totalCurrent, 2) }}</td>
                    @if($hasArrears)
                        <td class="num">{{ number_format($totalArrears, 2) }}</td>
                    @endif
                    <td class="num total">{{ number_format($totalCurrent + $totalArrears, 2) }}</td>
                </tr>
            </tbody>
        @endif
    </table>

    @if($people->isNotEmpty())
        <div class="mt-2 small">ยอดรวมหัก: <strong>{{ \App\Models\WelfareLoan::bahtText($totalCurrent + $totalArrears) }}</strong></div>
    @endif

    <div class="sign-grid">
        <div class="sign-col">
            <div>ผู้จัดทำ / ผู้รับผิดชอบเงินสวัสดิการ</div>
            <div class="sign-space"></div>
            <div>({{ $primaryOfficer?->full_name ?: '................................................' }})</div>
            <div class="small mt-1">วันที่ ......... / ................ / ............</div>
        </div>
        <div class="sign-col">
            <div>เจ้าหน้าที่การเงินผู้หักเงิน</div>
            <div class="sign-space"></div>
            <div>(................................................)</div>
            <div class="small mt-1">วันที่ ......... / ................ / ............</div>
        </div>
    </div>

    <div class="print-footer">
        ข้อมูล ณ {{ DateThai(date('Y-m-d')) }} {{ date('H:i') }} น. จากระบบ SmartData
    </div>
</div>
</body>
</html>
