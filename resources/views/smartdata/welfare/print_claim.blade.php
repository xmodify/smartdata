<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบขอเบิกเงินสวัสดิการ {{ $claim->claim_no }}</title>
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
            padding: 18mm 18mm 14mm 18mm;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.1);
        }
        .hospital-header { text-align: center; padding-bottom: 10px; margin-bottom: 16px; border-bottom: 2px solid #0f766e; }
        .hospital-name { font-size: 1.3rem; font-weight: 700; color: #0f766e; }
        .doc-title { font-size: 1.12rem; font-weight: 700; margin-top: 3px; color: #0f172a; }
        .doc-meta { font-size: 0.86rem; color: #475569; margin-top: 5px; display: flex; justify-content: space-between; }

        .section-heading { font-size: 0.94rem; font-weight: 700; color: #0f766e; margin: 14px 0 6px; border-bottom: 1.5px solid #cbd5e1; padding-bottom: 3px; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .info-table td { padding: 6px 6px; font-size: 0.92rem; vertical-align: top; }
        .info-table .label { font-weight: 700; white-space: nowrap; width: 130px; color: #334155; }
        .info-table .value { border-bottom: 1px dotted #94a3b8; }

        .amount-box { border: 1.5px solid #0f766e; border-radius: 8px; padding: 12px 16px; background: #f0fdfa; margin: 12px 0; }
        .amount-main { font-size: 1.08rem; font-weight: 700; color: #0f172a; }

        .sign-grid { display: flex; justify-content: space-between; gap: 18px; margin-top: 24px; }
        .sign-col { flex: 1; text-align: center; font-size: 0.9rem; }
        .sign-space { height: 40px; border-bottom: 1px dotted #334155; margin: 8px 18px 4px; }

        .director-box { border: 1.5px solid #334155; border-radius: 8px; padding: 14px 16px; margin-top: 20px; }
        .director-title { font-weight: 700; font-size: 0.94rem; margin-bottom: 10px; }
        .checkbox-line { font-size: 0.92rem; line-height: 1.9; }
        .check-sq { display: inline-block; width: 14px; height: 14px; border: 1.5px solid #000; vertical-align: middle; margin-right: 5px; text-align: center; line-height: 11px; font-size: 11px; font-weight: 700; }

        .print-footer { margin-top: 28px; padding-top: 6px; border-top: 1px solid #cbd5e1; font-size: 0.72rem; color: #64748b; display: flex; justify-content: space-between; }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            html, body { background: #fff; padding: 0; margin: 0; color: #000 !important; }
            .no-print { display: none !important; }
            .print-page {
                box-shadow: none;
                margin: 0;
                width: 100%;
                min-height: auto !important;
                padding: 10mm 14mm 8mm 14mm;
            }
            .hospital-header { border-bottom-color: #000 !important; padding-bottom: 6px; margin-bottom: 10px; }
            .hospital-name { font-size: 1.15rem; color: #000 !important; }
            .doc-title { font-size: 1rem; color: #000 !important; margin-top: 2px; }
            .section-heading { color: #000 !important; border-bottom-color: #000 !important; font-size: 0.88rem; margin: 10px 0 5px; }
            .info-table td { padding: 4px 5px; font-size: 0.85rem; }
            .info-table .label { color: #000 !important; }
            .info-table .value { border-bottom-color: #000 !important; }
            .amount-box { background: none !important; border-color: #000 !important; padding: 8px 12px; margin: 8px 0; }
            .sign-grid { margin-top: 16px !important; }
            .sign-space { height: 32px; margin: 6px 16px 3px; }
            .director-box { border-color: #000 !important; padding: 10px 14px; margin-top: 14px; page-break-inside: avoid; }
            .checkbox-line { font-size: 0.85rem; line-height: 1.65; }
            .print-footer { border-top-color: #000 !important; color: #000 !important; margin-top: 14px; padding-top: 5px; font-size: 0.68rem; }
        }
    </style>
</head>
<body>

<div class="no-print text-center mb-3 d-flex justify-content-center gap-2">
    <button class="btn btn-outline-secondary btn-sm" onclick="window.close()"><i class="fas fa-arrow-left me-1"></i> ปิดหน้าต่าง</button>
    <button class="btn btn-sm text-white px-3" style="background:#0f766e;" onclick="window.print()"><i class="fas fa-print me-1"></i> พิมพ์ใบขอเบิก (A4)</button>
</div>

<div class="print-page">
    <div class="hospital-header">
        <div class="hospital-name">{{ $settings['hospital_name'] ?: 'โรงพยาบาล' }}</div>
        <div class="doc-title">{{ $settings['claim_document_title'] ?: 'ใบขอเบิกเงินสวัสดิการโรงพยาบาล' }}</div>
        <div class="doc-meta">
            <span>เลขที่ใบเบิก: <strong>{{ $claim->claim_no }}</strong></span>
            <span>วันที่ยื่นขอเบิก: <strong>{{ DateThai($claim->claim_date->format('Y-m-d')) }}</strong></span>
        </div>
    </div>

    <div class="section-heading">1. ข้อมูลผู้ขอเบิกเงินสวัสดิการ</div>
    <table class="info-table">
        <tr>
            <td class="label">ชื่อ-สกุล ผู้ขอเบิก</td>
            <td class="value">{{ $claim->requester_name }}</td>
            <td class="label" style="padding-left:14px;">ตำแหน่ง</td>
            <td class="value">{{ $claim->requester_position ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">กลุ่มงาน / แผนก</td>
            <td class="value">{{ $claim->requester_department ?: '-' }}</td>
            <td class="label" style="padding-left:14px;">เบอร์โทรศัพท์</td>
            <td class="value">{{ $claim->requester_phone ?: '-' }}</td>
        </tr>
    </table>

    <div class="section-heading">2. รายละเอียดการขอเบิกเงินสวัสดิการ</div>
    <div class="amount-box">
        <div class="amount-main">
            จำนวนเงินที่ขอเบิก: {{ number_format((float)$claim->requested_amount, 2) }} บาท
            <span style="font-weight:600; font-size:0.96rem;">({{ $requestedBahtText }})</span>
        </div>
        <div class="small text-muted mt-1">
            ประเภทสวัสดิการ: <strong>{{ $claim->category?->name ?? 'สวัสดิการทั่วไป' }}</strong>
            @if($claim->account)
                · เบิกจ่ายจากบัญชี: <strong>{{ $claim->account->account_name }}</strong>
            @endif
        </div>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">เหตุผล / รายละเอียด</td>
            <td class="value" colspan="3">{{ $claim->purpose }}</td>
        </tr>
    </table>

    <div class="sign-grid">
        <div class="sign-col">
            <div>ลงชื่อผู้ขอเบิก</div>
            <div class="sign-space"></div>
            <div>({{ $claim->requester_name }})</div>
            <div class="text-muted small">{{ $claim->requester_position ?: 'ผู้ขอเบิกสวัสดิการ' }}</div>
            <div class="small mt-1">วันที่ ......... / ................ / ............</div>
        </div>
        <div class="sign-col">
            <div>ผู้ตรวจสอบ / ผู้รับผิดชอบเงินสวัสดิการ</div>
            <div class="sign-space"></div>
            <div>({{ $primaryOfficer?->full_name ?: '................................................' }})</div>
            <div class="text-muted small">{{ $primaryOfficer?->position ?: 'ผู้รับผิดชอบเงินสวัสดิการ' }}</div>
            <div class="small mt-1">วันที่ ......... / ................ / ............</div>
        </div>
    </div>

    <div class="director-box">
        <div class="director-title">ความเห็นและคำสั่งผู้อำนวยการโรงพยาบาล</div>
        <div class="checkbox-line">
            @php
                $isApproved = in_array($claim->status, ['approved', 'paid'], true);
                $isRejected = $claim->status === 'rejected';
            @endphp
            <div>
                <span class="check-sq">{{ $isApproved ? '✓' : '' }}</span>
                <strong>อนุมัติ</strong>
                @if($isApproved && $claim->approved_amount !== null)
                    จำนวน <strong>{{ number_format((float)$claim->approved_amount, 2) }}</strong> บาท ({{ $approvedBahtText }})
                @else
                    จำนวน .................................... บาท (...............................................................)
                @endif
            </div>
            <div>
                <span class="check-sq">{{ $isRejected ? '✓' : '' }}</span>
                <strong>ไม่อนุมัติ</strong>
                เนื่องจาก {{ $isRejected && $claim->approval_note ? $claim->approval_note : '..........................................................................................................' }}
            </div>
        </div>
        <div class="sign-grid" style="margin-top:18px;">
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

    <div class="print-footer">
        <span>พิมพ์จากระบบ SmartData — ระบบสวัสดิการโรงพยาบาล</span>
        <span>เลขที่ {{ $claim->claim_no }} | พิมพ์เมื่อ {{ DateThai(date('Y-m-d')) }} {{ date('H:i') }} น.</span>
    </div>
</div>
</body>
</html>
