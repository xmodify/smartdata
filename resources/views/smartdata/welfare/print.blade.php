<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบยืมเงินสวัสดิการ {{ $loan->loan_no }}</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap');

        * { font-family: 'Sarabun', sans-serif; box-sizing: border-box; }
        body { background: #eef2f7; margin: 0; padding: 18px; color: #1e293b; }

        .print-page {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #fff;
            padding: 16mm 18mm 14mm 18mm;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.1);
            position: relative;
        }

        .hospital-header {
            text-align: center;
            padding-bottom: 10px;
            margin-bottom: 14px;
            border-bottom: 2px solid #0f766e;
        }
        .hospital-name { font-size: 1.3rem; font-weight: 700; color: #0f766e; }
        .doc-title { font-size: 1.12rem; font-weight: 700; margin-top: 3px; color: #0f172a; }
        .doc-meta { font-size: 0.86rem; color: #475569; margin-top: 4px; display: flex; justify-content: space-between; }

        .section-heading {
            font-size: 0.92rem;
            font-weight: 700;
            color: #0f766e;
            margin: 12px 0 6px;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 3px;
        }

        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .info-table td { padding: 5px 6px; font-size: 0.9rem; vertical-align: top; }
        .info-table .label { font-weight: 700; white-space: nowrap; width: 125px; color: #334155; }
        .info-table .value { border-bottom: 1px dotted #94a3b8; }

        .amount-box {
            border: 1.5px solid #0f766e;
            border-radius: 8px;
            padding: 10px 14px;
            background: #f0fdfa;
            margin: 10px 0;
        }
        .amount-main { font-size: 1.05rem; font-weight: 700; color: #0f172a; }
        .amount-sub { font-size: 0.86rem; color: #334155; margin-top: 4px; }

        .terms-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 14px;
            background: #f8fafc;
            font-size: 0.84rem;
            line-height: 1.55;
            white-space: pre-line;
            margin: 10px 0;
        }

        .sign-grid {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin-top: 20px;
        }
        .sign-col {
            flex: 1;
            text-align: center;
            font-size: 0.88rem;
        }
        .sign-space {
            height: 36px;
            border-bottom: 1px dotted #334155;
            margin: 8px 18px 4px;
        }

        .director-box {
            border: 1.5px solid #334155;
            border-radius: 8px;
            padding: 12px 16px;
            margin-top: 16px;
        }
        .director-title { font-weight: 700; font-size: 0.92rem; margin-bottom: 8px; }
        .checkbox-line { font-size: 0.9rem; line-height: 1.85; }
        .check-sq {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 1.5px solid #000;
            vertical-align: middle;
            margin-right: 5px;
            text-align: center;
            line-height: 11px;
            font-size: 11px;
            font-weight: 700;
        }

        .repay-table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 0.82rem; }
        .repay-table th, .repay-table td { border: 1px solid #cbd5e1; padding: 5px 8px; }
        .repay-table th { background: #f1f5f9; font-weight: 700; }

        .print-footer {
            margin-top: 18px;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            font-size: 0.72rem;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            html, body { background: #fff; padding: 0; margin: 0; color: #000 !important; }
            .no-print { display: none !important; }
            .print-page {
                box-shadow: none;
                margin: 0;
                width: 100%;
                min-height: auto !important;
                padding: 9mm 14mm 7mm 14mm;
            }
            .hospital-header { border-bottom-color: #000 !important; padding-bottom: 6px; margin-bottom: 8px; }
            .hospital-name { font-size: 1.15rem; color: #000 !important; }
            .doc-title { font-size: 1rem; color: #000 !important; margin-top: 2px; }
            .doc-meta { font-size: 0.8rem; margin-top: 3px; }
            .section-heading { color: #000 !important; border-bottom-color: #000 !important; font-size: 0.86rem; margin: 8px 0 4px; padding-bottom: 2px; }
            .info-table { margin-bottom: 4px; }
            .info-table td { padding: 3px 5px; font-size: 0.83rem; }
            .info-table .label { color: #000 !important; }
            .info-table .value { border-bottom-color: #000 !important; }
            .amount-box { background: none !important; border-color: #000 !important; padding: 7px 12px; margin: 6px 0; }
            .amount-main { font-size: 0.96rem; }
            .amount-sub { font-size: 0.8rem; margin-top: 2px; }
            .terms-box { background: none !important; border-color: #000 !important; padding: 7px 12px; margin: 6px 0; font-size: 0.78rem; line-height: 1.42; }
            .sign-grid { margin-top: 12px !important; }
            .sign-col { font-size: 0.82rem; }
            .sign-space { height: 28px; margin: 5px 16px 3px; }
            .director-box { border-color: #000 !important; padding: 9px 13px; margin-top: 10px; page-break-inside: avoid; }
            .director-title { font-size: 0.86rem; margin-bottom: 5px; }
            .checkbox-line { font-size: 0.83rem; line-height: 1.6; }
            .repay-table { font-size: 0.76rem; margin-top: 5px; }
            .repay-table th, .repay-table td { border-color: #000 !important; padding: 3px 6px; }
            .repay-table th { background: #f0f0f0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .print-footer { border-top-color: #000 !important; color: #000 !important; margin-top: 10px; padding-top: 4px; font-size: 0.68rem; }
        }
    </style>
</head>
<body>

<div class="no-print text-center mb-3 d-flex justify-content-center gap-2">
    <button class="btn btn-outline-secondary btn-sm" onclick="window.close()">
        <i class="fas fa-arrow-left me-1"></i> ปิดหน้าต่าง
    </button>
    <button class="btn btn-sm text-white px-3" style="background:#0f766e;" onclick="window.print()">
        <i class="fas fa-print me-1"></i> พิมพ์แบบฟอร์มใบยืม (A4)
    </button>
</div>

<div class="print-page">
    {{-- หัวกระดาษ --}}
    <div class="hospital-header">
        <div class="hospital-name">{{ $settings['hospital_name'] ?: 'โรงพยาบาล' }}</div>
        <div class="doc-title">{{ $settings['document_title'] ?: 'ใบคำขอและสัญญายืมเงินสวัสดิการ' }}</div>
        <div class="doc-meta">
            <span>เลขที่ใบยืม: <strong>{{ $loan->loan_no }}</strong></span>
            <span>วันที่ยื่นคำขอ: <strong>{{ DateThai($loan->loan_date->format('Y-m-d')) }}</strong></span>
        </div>
    </div>

    {{-- ข้อมูลผู้ยืม --}}
    <div class="section-heading">1. ข้อมูลผู้ยืมเงินสวัสดิการ</div>
    <table class="info-table">
        <tr>
            <td class="label">ชื่อ-สกุล ผู้ยืม</td>
            <td class="value">{{ $loan->borrower_name }}</td>
            <td class="label" style="padding-left:14px;">ตำแหน่ง</td>
            <td class="value">{{ $loan->borrower_position ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">กลุ่มงาน / แผนก</td>
            <td class="value">{{ $loan->borrower_department ?: '-' }}</td>
            <td class="label" style="padding-left:14px;">เบอร์โทรศัพท์</td>
            <td class="value">{{ $loan->borrower_phone ?: '-' }}</td>
        </tr>
        @if($loan->guarantor_name)
        <tr>
            <td class="label">ผู้ค้ำประกัน</td>
            <td class="value">{{ $loan->guarantor_name }}</td>
            <td class="label" style="padding-left:14px;">ตำแหน่งผู้ค้ำ</td>
            <td class="value">{{ $loan->guarantor_position ?: '-' }}</td>
        </tr>
        @endif
    </table>

    {{-- รายละเอียดการยืม --}}
    <div class="section-heading">2. รายละเอียดการขอยืมเงินสวัสดิการ</div>
    <div class="amount-box">
        <div class="amount-main">
            จำนวนเงินที่ขอยืม: {{ number_format((float)$loan->requested_amount, 2) }} บาท
            <span style="font-weight:600; font-size:0.95rem;">({{ $requestedBahtText }})</span>
        </div>
        <div class="amount-sub">
            @if($loan->has_interest)
                <strong>เงื่อนไขดอกเบี้ย:</strong> {{ \App\Models\WelfareLoan::interestTypeLabel($loan->interest_type) }}
                @unless($loan->isFixedLastInterest()) อัตรา {{ number_format((float)$loan->interest_rate, 2) }}% @endunless
                · ผ่อนชำระ <strong>{{ $loan->installments }}</strong> งวด
                · ดอกเบี้ยรวม {{ number_format((float)$loan->interest_amount, 2) }} บาท
                · รวมต้องคืน <strong>{{ number_format($loan->effectiveTotalPayable(), 2) }}</strong> บาท
                (ประมาณงวดละ {{ number_format((float)$loan->installment_amount, 2) }} บาท)
            @else
                <strong>เงื่อนไขดอกเบี้ย:</strong> ปลอดดอกเบี้ย (0%) · ส่งคืนจำนวน <strong>{{ $loan->installments }}</strong> งวด
                @if($loan->installments > 1)
                    (ประมาณงวดละ {{ number_format((float)$loan->installment_amount, 2) }} บาท)
                @endif
            @endif
        </div>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">วัตถุประสงค์ / เหตุผล</td>
            <td class="value" colspan="3">{{ $loan->purpose }}</td>
        </tr>
        <tr>
            <td class="label">กำหนดส่งคืน</td>
            <td class="value">{{ $loan->due_date ? DateThai($loan->due_date->format('Y-m-d')) : 'ตามตกลง' }}</td>
            <td class="label" style="padding-left:14px;">วิธีส่งคืน</td>
            <td class="value">{{ $loan->repayment_note ?: ($loan->installments > 1 ? "ผ่อนส่ง {$loan->installments} งวด" : 'ส่งคืนเต็มจำนวน') }}</td>
        </tr>
        @if($loan->account)
        <tr>
            <td class="label">บัญชีเงินสวัสดิการ</td>
            <td class="value" colspan="3">
                {{ $loan->account->account_name }} ({{ $loan->account->bank_name }}{{ $loan->account->account_no ? ' เลขที่ ' . $loan->account->account_no : '' }})
            </td>
        </tr>
        @endif
    </table>

    {{-- คำรับรอง/เงื่อนไข --}}
    @if(!empty($settings['loan_terms']))
        <div class="section-heading">3. คำรับรองและเงื่อนไขการส่งคืน</div>
        <div class="terms-box">{{ $settings['loan_terms'] }}</div>
    @endif

    {{-- ช่องลงนาม ผู้ยืม & ผู้รับผิดชอบเงินสวัสดิการ --}}
    <div class="sign-grid">
        <div class="sign-col">
            <div>ลงชื่อผู้ยืมเงิน</div>
            <div class="sign-space"></div>
            <div>({{ $loan->borrower_name }})</div>
            <div class="text-muted small">{{ $loan->borrower_position ?: 'ผู้ยืมเงินสวัสดิการ' }}</div>
            <div class="small mt-1">วันที่ ......... / ................ / ............</div>
        </div>

        @if($loan->guarantor_name)
        <div class="sign-col">
            <div>ลงชื่อผู้ค้ำประกัน</div>
            <div class="sign-space"></div>
            <div>({{ $loan->guarantor_name }})</div>
            <div class="text-muted small">{{ $loan->guarantor_position ?: 'ผู้ค้ำประกัน' }}</div>
            <div class="small mt-1">วันที่ ......... / ................ / ............</div>
        </div>
        @endif

        <div class="sign-col">
            <div>ผู้ตรวจสอบ / ผู้รับผิดชอบเงินสวัสดิการ</div>
            <div class="sign-space"></div>
            <div>({{ $primaryOfficer?->full_name ?: '................................................' }})</div>
            <div class="text-muted small">{{ $primaryOfficer?->position ?: 'ผู้รับผิดชอบเงินสวัสดิการ' }}</div>
            <div class="small mt-1">วันที่ ......... / ................ / ............</div>
        </div>
    </div>

    {{-- ช่องพิจารณาของผู้อำนวยการ --}}
    <div class="director-box">
        <div class="director-title">ความเห็นและคำสั่งผู้อำนวยการโรงพยาบาล</div>
        <div class="checkbox-line">
            @php
                $isApproved = in_array($loan->status, ['approved', 'borrowed', 'partial', 'returned'], true);
                $isRejected = $loan->status === 'rejected';
            @endphp
            <div>
                <span class="check-sq">{{ $isApproved ? '✓' : '' }}</span>
                <strong>อนุมัติ</strong>
                @if($isApproved && $loan->approved_amount !== null)
                    จำนวน <strong>{{ number_format((float)$loan->approved_amount, 2) }}</strong> บาท
                    ({{ $approvedBahtText }})
                @else
                    จำนวน .................................... บาท (...............................................................)
                @endif
            </div>
            <div>
                <span class="check-sq">{{ $isRejected ? '✓' : '' }}</span>
                <strong>ไม่อนุมัติ</strong>
                เนื่องจาก {{ $isRejected && $loan->approval_note ? $loan->approval_note : '..........................................................................................................' }}
            </div>
        </div>

        <div class="sign-grid" style="margin-top:16px;">
            <div class="sign-col"></div>
            <div class="sign-col" style="flex:1.2;">
                <div>ลงชื่อผู้อนุมัติ</div>
                <div class="sign-space"></div>
                <div>({{ $settings['director_name'] ?: '......................................................' }})</div>
                <div class="small">{{ $settings['director_position'] ?: 'ผู้อำนวยการโรงพยาบาล' }}</div>
                <div class="small mt-1">วันที่ ......... / ................ / ............</div>
            </div>
        </div>
    </div>

    {{-- ตารางงวดผ่อนชำระ (แสดงเมื่อผู้รับผิดชอบกำหนดงวดแล้ว) --}}
    @if($loan->installmentRows->isNotEmpty() && $loan->installmentRows->count() > 1)
        <div class="section-heading">ตารางกำหนดผ่อนชำระรายงวด ({{ $loan->installmentRows->count() }} งวด)</div>
        <table class="repay-table">
            <thead>
                <tr>
                    <th style="width:10%;" class="text-center">งวด</th>
                    <th style="width:22%;">วันครบกำหนด</th>
                    <th style="width:17%;" class="text-end">เงินต้น</th>
                    <th style="width:15%;" class="text-end">ดอกเบี้ย</th>
                    <th style="width:18%;" class="text-end">ยอดงวด (บาท)</th>
                    <th style="width:18%;" class="text-center">สถานะ</th>
                </tr>
            </thead>
            <tbody>
                @foreach($loan->installmentRows as $inst)
                    <tr>
                        <td class="text-center">{{ $inst->installment_no }}</td>
                        <td>{{ DateThai($inst->due_date->format('Y-m-d')) }}</td>
                        <td class="text-end">{{ number_format((float)$inst->principal_due, 2) }}</td>
                        <td class="text-end">{{ number_format((float)$inst->interest_due, 2) }}</td>
                        <td class="text-end fw-bold">{{ number_format((float)$inst->total_due, 2) }}</td>
                        <td class="text-center">{{ $inst->statusLabel() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ประวัติการรับคืนเงิน (แสดงเมื่อมีการรับคืนแล้ว) --}}
    @php
        $repayments = $loan->transactions->where('tx_type', 'income');
    @endphp
    @if($repayments->isNotEmpty())
        <div class="section-heading">บันทึกการรับคืนเงิน (สถานะปัจจุบัน: {{ $loan->statusLabel() }})</div>
        <table class="repay-table">
            <thead>
                <tr>
                    <th style="width:15%;">วันที่รับคืน</th>
                    <th>รายการ</th>
                    <th style="width:16%;" class="text-end">จำนวนเงิน (บาท)</th>
                    <th style="width:18%;">อ้างอิง</th>
                </tr>
            </thead>
            <tbody>
                @foreach($repayments as $rep)
                    <tr>
                        <td>{{ DateThai($rep->tx_date->format('Y-m-d')) }}</td>
                        <td>{{ $rep->title }}</td>
                        <td class="text-end fw-bold">{{ number_format((float)$rep->amount, 2) }}</td>
                        <td>{{ $rep->ref_no ?: '-' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2" class="text-end fw-bold">รวมคืนแล้ว / คงเหลือค้างชำระ</td>
                    <td class="text-end fw-bold">{{ number_format((float)$loan->returned_amount, 2) }}</td>
                    <td class="fw-bold">ค้าง {{ number_format($loan->remainingBalance(), 2) }} บ.</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="print-footer">
        <span>พิมพ์จากระบบ SmartData — โมดูลสวัสดิการโรงพยาบาล</span>
        <span>เลขที่ {{ $loan->loan_no }} | พิมพ์เมื่อ {{ DateThai(date('Y-m-d')) }} {{ date('H:i') }} น.</span>
    </div>
</div>
</body>
</html>
