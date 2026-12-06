<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แบบฟอร์ม RCA #{{ $incidentId }}{{ !empty($rca->rca_subject) ? ' - ' . $rca->rca_subject : '' }}</title>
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
            padding: 15mm 16mm 14mm 16mm;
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
        .doc-title { font-size: 1.1rem; font-weight: 700; margin-top: 2px; color: #0f172a; }
        .doc-subtitle { font-size: 0.88rem; color: #475569; margin-top: 2px; }
        .doc-meta {
            font-size: 0.85rem;
            color: #475569;
            margin-top: 6px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        .section-heading {
            font-size: 0.92rem;
            font-weight: 700;
            color: #0f766e;
            margin: 13px 0 6px;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 3px;
            page-break-after: avoid;
            break-after: avoid;
        }

        .summary-box {
            border: 1.5px solid #0f766e;
            border-radius: 8px;
            padding: 10px 14px;
            background: #f0fdfa;
            margin: 8px 0 10px;
        }
        .summary-main { font-size: 1rem; font-weight: 700; color: #0f172a; line-height: 1.45; }
        .summary-sub { font-size: 0.86rem; color: #334155; margin-top: 5px; display: flex; flex-wrap: wrap; gap: 14px; align-items: center; }

        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .info-table td { padding: 5px 6px; font-size: 0.88rem; vertical-align: top; }
        .info-table .label { font-weight: 700; white-space: nowrap; width: 130px; color: #334155; }
        .info-table .value { border-bottom: 1px dotted #94a3b8; }

        .check-sq {
            display: inline-block;
            width: 13px;
            height: 13px;
            border: 1.5px solid #0f172a;
            vertical-align: -2px;
            margin-right: 4px;
            text-align: center;
            line-height: 10px;
            font-size: 10px;
            font-weight: 700;
        }
        .check-item {
            display: inline-block;
            margin-right: 12px;
            white-space: nowrap;
        }

        .check-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px 10px;
            font-size: 0.86rem;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
        }
        .check-grid-5 {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 6px 10px;
            font-size: 0.86rem;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 8px;
            font-size: 0.83rem;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            vertical-align: top;
            word-break: break-word;
        }
        .data-table th {
            background: #f1f5f9;
            font-weight: 700;
            color: #1e293b;
        }
        .data-table thead { display: table-header-group; }
        .data-table tr { break-inside: avoid; page-break-inside: avoid; }

        .callout-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 12px;
            background: #f8fafc;
            font-size: 0.86rem;
            line-height: 1.5;
            margin: 6px 0 8px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .callout-label {
            font-weight: 700;
            color: #0f766e;
            margin-bottom: 3px;
        }
        .multiline-text {
            white-space: pre-line;
            line-height: 1.5;
        }

        .qa-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 0.85rem;
        }
        .qa-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 9px;
            vertical-align: top;
        }
        .qa-table .qa-q {
            font-weight: 700;
            color: #334155;
            background: #f8fafc;
            width: 38%;
        }
        .qa-table tr { break-inside: avoid; page-break-inside: avoid; }

        .sign-grid {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-top: 22px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sign-col {
            flex: 1;
            text-align: center;
            font-size: 0.88rem;
        }
        .sign-space {
            height: 36px;
            border-bottom: 1px dotted #334155;
            margin: 8px 22px 4px;
        }

        .print-footer {
            margin-top: 18px;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            font-size: 0.72rem;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 6px;
        }

        .section-keep {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        @media print {
            @page { size: A4 portrait; margin: 10mm 13mm; }
            html, body { background: #fff; padding: 0; margin: 0; color: #000 !important; }
            .no-print { display: none !important; }
            .print-page {
                box-shadow: none;
                margin: 0;
                width: 100%;
                min-height: auto !important;
                padding: 0;
            }
            .hospital-header { border-bottom-color: #000 !important; padding-bottom: 6px; margin-bottom: 8px; }
            .hospital-name { font-size: 1.15rem; color: #000 !important; }
            .doc-title { font-size: 1rem; color: #000 !important; margin-top: 2px; }
            .doc-subtitle { font-size: 0.82rem; color: #000 !important; }
            .doc-meta { font-size: 0.79rem; color: #000 !important; margin-top: 4px; }
            .section-heading {
                color: #000 !important;
                border-bottom-color: #000 !important;
                font-size: 0.85rem;
                margin: 9px 0 4px;
                padding-bottom: 2px;
            }
            .summary-box {
                background: none !important;
                border-color: #000 !important;
                padding: 7px 11px;
                margin: 6px 0 7px;
            }
            .summary-main { font-size: 0.93rem; color: #000 !important; }
            .summary-sub { font-size: 0.8rem; color: #000 !important; margin-top: 3px; }
            .info-table { margin-bottom: 4px; }
            .info-table td { padding: 3px 5px; font-size: 0.82rem; color: #000 !important; }
            .info-table .label { color: #000 !important; width: 118px; }
            .info-table .value { border-bottom-color: #000 !important; }
            .check-sq { border-color: #000 !important; width: 12px; height: 12px; line-height: 9px; font-size: 9px; }
            .check-grid, .check-grid-5 {
                background: none !important;
                border-color: #000 !important;
                font-size: 0.8rem;
                padding: 6px 8px;
                gap: 4px 8px;
            }
            .data-table { font-size: 0.77rem; margin-top: 4px; margin-bottom: 6px; }
            .data-table th, .data-table td { border-color: #000 !important; padding: 3.5px 6px; color: #000 !important; }
            .data-table th { background: #f0f0f0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .callout-box {
                background: none !important;
                border-color: #000 !important;
                padding: 6px 10px;
                font-size: 0.8rem;
                margin: 5px 0 6px;
            }
            .callout-label { color: #000 !important; }
            .qa-table { font-size: 0.79rem; margin-top: 4px; }
            .qa-table td { border-color: #000 !important; padding: 4px 7px; color: #000 !important; }
            .qa-table .qa-q { background: #f5f5f5 !important; color: #000 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .sign-grid { margin-top: 14px !important; }
            .sign-col { font-size: 0.82rem; color: #000 !important; }
            .sign-space { height: 28px; border-bottom-color: #000 !important; margin: 5px 18px 3px; }
            .text-muted { color: #000 !important; }
            .print-footer {
                border-top-color: #000 !important;
                color: #000 !important;
                margin-top: 12px;
                padding-top: 4px;
                font-size: 0.68rem;
            }
        }
    </style>
</head>
<body>

@php
    $rcaType = $rca->rca_type ?? '';
    $rcaSubject = $rca->rca_subject ?? ($incident->RISKREP_DETAILRISK ?? '-');
    $severity = $rca->severity ?? ($incident->severity ?? '');
    $errorStatus = $rca->error_status ?? '';
    $department = $rca->department ?? ($incident->department ?? '-');
    $incidentDate = $rca->incident_date ?? ($incident->RISKREP_STARTDATE ?? null);
    $anValue = $rca->an ?? '-';
    $mainRiskTopic = $rca->main_risk_topic ?? '-';
    $rcaStatus = ($rca->rca_status ?? 'pending') === 'completed' ? 'วิเคราะห์เสร็จสิ้น' : 'กำลังดำเนินการ';
    $recordDate = $rca->record_date ?? ($rca->created_at ?? null);

    $formatDateSafe = static function ($d) {
        if (!$d) {
            return '-';
        }
        $str = trim((string) $d);
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $str)) {
            return DateThai($str);
        }
        return $str;
    };

    $potentialOpts = [
        'Access', 'Entry', 'Assessment', 'Investigate', 'Diagnosis',
        'Plan of care', 'Discharge Plan', 'Reassess', 'Care of patient',
        'Communication', 'Info & Empowerment', 'Discharge',
    ];

    $cheeseQs = [
        1 => 'ผู้ป่วย เกี่ยวข้องหรือไม่ (อาการ, ความรุนแรง, แนวโน้ม, case ซ้ำซ้อน, ขาดความรู้, ญาติ)',
        2 => 'บุคลากร เกี่ยวข้องหรือไม่ (ความรู้, ความสามารถ, ทักษะ, อ่อนล้า, แรงจูงใจ, ทัศนคติ, สุขภาพ, ไม่ปฏิบัติตามแนวทาง)',
        3 => 'งานที่มอบหมาย เกี่ยวข้องหรือไม่ (ฝึกอบรมเพิ่มเติม, อยากเปลี่ยนงาน, มีข้อจำกัด, แนวทางที่รัดกุม, อัตราส่วน...)',
        4 => 'ลักษณะผู้นำ, การสนับสนุน (การดูแลควบคุมงาน, โครงสร้างองค์กร, นโยบายระดับสูง)',
        5 => 'เครื่องมือ เกี่ยวข้องหรือไม่ (ชำรุด, ใช้ไม่เป็น, บำรุงรักษา, ไม่ได้รับการตรวจสอบ, Error บ่อย)',
        6 => 'วัฒนธรรมองค์กร เกี่ยวข้องหรือไม่ (องค์กรเอื้อต่อการแก้ปัญหา, แรงกดดัน, การเงิน, ทิศทาง-นโยบาย)',
        7 => 'สิ่งแวดล้อม เกี่ยวข้องหรือไม่ (แสง, เสียง, โต๊ะ-เก้าอี้ไม่เหมาะสม, ความปลอดภัย)',
        8 => 'การสื่อสาร เกี่ยวข้องหรือไม่ (คู่มือ, การสื่อสารไม่ทั่วถึง, แนวทางไม่ชัดเจน, ไม่สื่อสาร, การสื่อสารระหว่างหน่วยงาน)',
        9 => 'ปัจจัยที่ควบคุมไม่ได้ (เช่น พายุ, ภัยธรรมชาติ)',
    ];

    $systemOpts = ['IC', 'ENV', 'HRD', 'RM', 'IM', 'NSO', 'PTC', 'PCT', 'MSO', 'อื่นๆ'];
@endphp

<div class="no-print text-center mb-3 d-flex justify-content-center gap-2">
    <button class="btn btn-outline-secondary btn-sm" onclick="window.close()">
        <i class="fas fa-arrow-left me-1"></i> ปิดหน้าต่าง
    </button>
    <button class="btn btn-sm text-white px-3" style="background:#0f766e;" onclick="window.print()">
        <i class="fas fa-print me-1"></i> พิมพ์แบบฟอร์ม RCA (A4)
    </button>
</div>

<div class="print-page">
    {{-- หัวกระดาษ --}}
    <div class="hospital-header">
        <div class="hospital-name">{{ $hospitalName }}</div>
        <div class="doc-title">แบบฟอร์มวิเคราะห์สาเหตุรากเหง้า (RCA) ความเสี่ยงทางคลินิก</div>
        <div class="doc-subtitle">งาน PCT {{ $hospitalName }}</div>
        <div class="doc-meta">
            <span>รหัสอุบัติการณ์: <strong>#{{ $incidentId }}</strong> · สถานะ: <strong>{{ $rcaStatus }}</strong></span>
            <span>วันที่บันทึก RCA: <strong>{{ $formatDateSafe($recordDate) }}</strong></span>
        </div>
    </div>

    {{-- 1. ข้อมูลทั่วไป --}}
    <div class="section-heading">1. ข้อมูลทั่วไป (General Information)</div>

    <div class="summary-box">
        <div class="summary-main">
            เรื่องที่ทำ RCA: {{ $rcaSubject ?: '-' }}
        </div>
        <div class="summary-sub">
            <strong>ประเภท RCA:</strong>
            @foreach (['RCA ในหน่วยงาน', 'RCA ระหว่างหน่วยงาน', 'RCA โดยคณะกรรมการ'] as $typeOpt)
                <span class="check-item">
                    <span class="check-sq">{{ $rcaType === $typeOpt ? '✓' : '' }}</span>{{ $typeOpt }}
                </span>
            @endforeach
        </div>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">ระดับความเสี่ยง</td>
            <td class="value">
                @foreach (['E', 'F', 'G', 'H', 'I'] as $lvl)
                    <span class="check-item" style="margin-right:9px;">
                        <span class="check-sq">{{ strtoupper((string)$severity) === $lvl ? '✓' : '' }}</span><strong>{{ $lvl }}</strong>
                    </span>
                @endforeach
            </td>
            <td class="label" style="padding-left:14px;">สถานะ Error</td>
            <td class="value">
                <span class="check-item">
                    <span class="check-sq">{{ $errorStatus === 'With error' ? '✓' : '' }}</span>With error
                </span>
                <span class="check-item" style="margin-right:0;">
                    <span class="check-sq">{{ $errorStatus === 'Without error' ? '✓' : '' }}</span>Without error
                </span>
            </td>
        </tr>
        <tr>
            <td class="label">หน่วยงานที่เกิดเหตุ</td>
            <td class="value">{{ $department ?: '-' }}</td>
            <td class="label" style="padding-left:14px;">วันที่เกิดเหตุ</td>
            <td class="value">{{ $formatDateSafe($incidentDate) }}</td>
        </tr>
        <tr>
            <td class="label">ช่วงเวลาเวร</td>
            <td class="value">{{ $shiftLabel }}</td>
            <td class="label" style="padding-left:14px;">เกิดขึ้นกับผู้ป่วย (AN)</td>
            <td class="value">{{ $anValue ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">ประเด็นความเสี่ยงหลัก</td>
            <td class="value" colspan="3">{{ $mainRiskTopic ?: '-' }}</td>
        </tr>
    </table>

    {{-- 2. ลำดับเหตุการณ์ (Story & Timeline) --}}
    <div class="section-heading">2. ลำดับเหตุการณ์ (Story &amp; Timeline)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:15%;" class="text-center">วันที่</th>
                <th style="width:16%;" class="text-center">เวร/เวลา</th>
                <th style="width:69%;">รายละเอียดเหตุการณ์ (Story Timeline)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($timeline as $row)
                <tr>
                    <td class="text-center">{{ $formatDateSafe($row['date'] ?? null) }}</td>
                    <td class="text-center">{{ !empty($row['time']) ? $row['time'] : '-' }}</td>
                    <td class="multiline-text">{{ !empty($row['story']) ? $row['story'] : '-' }}@if(!empty($row['file_path']))
<div style="font-size:0.75rem; color:#475569; margin-top:2px;">[เอกสารแนบ: {{ basename($row['file_path']) }}]</div>@endif</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center text-muted">- ไม่ได้ระบุลำดับเหตุการณ์ -</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="callout-box">
        <div class="callout-label">จุดเปลี่ยนสำคัญ (Critical Point)</div>
        <div class="multiline-text">{{ !empty($rca->critical_point) ? $rca->critical_point : '-' }}</div>
    </div>

    {{-- 3. สมาชิกผู้ร่วมวิเคราะห์ --}}
    <div class="section-heading">3. สมาชิกผู้ร่วมวิเคราะห์ (Team Members)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:7%;" class="text-center">ลำดับ</th>
                <th style="width:31%;">ชื่อ-สกุล</th>
                <th style="width:24%;">ตำแหน่ง</th>
                <th style="width:24%;">หน่วยงาน</th>
                <th style="width:14%;" class="text-center">ระบบงาน</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($teamMembers as $idx => $member)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $member['name'] ?? '-' }}</td>
                    <td>{{ !empty($member['position']) ? $member['position'] : '-' }}</td>
                    <td>{{ !empty($member['department']) ? $member['department'] : '-' }}</td>
                    <td class="text-center">{{ !empty($member['work_system']) ? $member['work_system'] : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-muted">- ไม่ได้ระบุรายชื่อสมาชิกผู้ร่วมวิเคราะห์ -</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- 4. ขั้นตอนการวิเคราะห์ --}}
    <div class="section-heading">4. ขั้นตอนการวิเคราะห์ (Analysis Steps)</div>
    <table class="qa-table">
        <tr>
            <td class="qa-q">ผลกระทบต่อการบริการหรือหน่วยงานใดบ้าง</td>
            <td class="multiline-text">{{ !empty($rca->impact_details) ? $rca->impact_details : '-' }}</td>
        </tr>
        <tr>
            <td class="qa-q">ขั้นตอนการปฏิบัติงานที่ออกแบบไว้เป็นอย่างไร (Flow chart)</td>
            <td class="multiline-text">{{ !empty($rca->flowchart_details) ? $rca->flowchart_details : '-' }}</td>
        </tr>
    </table>

    {{-- 5. จุดที่มีโอกาสเปลี่ยนแปลงการตัดสินใจ (Potential Change) --}}
    <div class="section-keep">
        <div class="section-heading">5. จุดที่มีโอกาสเปลี่ยนแปลงการตัดสินใจ (Potential Change)</div>
        <div style="font-size:0.82rem; color:#475569; margin-bottom:5px;">
            ขั้นตอนของกระบวนการดูแลผู้ป่วยที่เกี่ยวข้องกับเหตุการณ์:
        </div>
        <div class="check-grid">
            @foreach ($potentialOpts as $opt)
                <div>
                    <span class="check-sq">{{ in_array($opt, $potentialChanges, true) ? '✓' : '' }}</span>{{ $opt }}
                </div>
            @endforeach
        </div>
    </div>

    {{-- 6. เสียงจากผู้ปฏิบัติงาน (Listen to Voice of Staff) --}}
    <div class="section-heading">6. เสียงจากผู้ปฏิบัติงาน (Listen to Voice of Staff)</div>
    <table class="qa-table">
        <tr>
            <td class="qa-q">1. ข้อมูลจากผู้ที่เกี่ยวข้องด้วยบรรยากาศที่ผู้บอกเล่า</td>
            <td class="multiline-text">{{ !empty($rca->staff_voice_1) ? $rca->staff_voice_1 : '-' }}</td>
        </tr>
        <tr>
            <td class="qa-q">2. จุดที่มีโอกาสตัดสินใจหรือกระทำนั้น ผู้เกี่ยวข้องเห็นสถานการณ์อย่างไร ได้รับข้อมูลอะไร ประเมินอย่างไร</td>
            <td class="multiline-text">{{ !empty($rca->staff_voice_2) ? $rca->staff_voice_2 : '-' }}</td>
        </tr>
        <tr>
            <td class="qa-q">3. ต้องการความช่วยเหลือและสิ่งอำนวยความสะดวกอะไรบ้าง</td>
            <td class="multiline-text">{{ !empty($rca->staff_voice_3) ? $rca->staff_voice_3 : '-' }}</td>
        </tr>
        <tr>
            <td class="qa-q">4. มีความไม่แน่ใจหรือมีสมมติฐานอะไรบ้าง</td>
            <td class="multiline-text">{{ !empty($rca->staff_voice_4) ? $rca->staff_voice_4 : '-' }}</td>
        </tr>
    </table>

    {{-- 7. การเปลี่ยนแปลงเชื่อมโยงกับระบบงานสำคัญ (Swiss Cheese Model) --}}
    <div class="section-heading">7. การเปลี่ยนแปลงเชื่อมโยงกับระบบงานสำคัญ (Swiss Cheese Model)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:52%;">คำถามกระตุ้นทีมวิเคราะห์</th>
                <th style="width:7%;" class="text-center">ใช่</th>
                <th style="width:8%;" class="text-center">ไม่ใช่</th>
                <th style="width:33%;">ถ้าใช่ ประเด็น / รายละเอียด</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($cheeseQs as $qi => $qtxt)
                @php
                    $scItem = $swissCheese['q' . $qi] ?? [];
                    $yn = is_array($scItem) ? ($scItem['yes_no'] ?? 'no') : 'no';
                    $detail = is_array($scItem) ? trim((string)($scItem['detail'] ?? '')) : '';
                @endphp
                <tr>
                    <td><strong>{{ $qi }}.</strong> {{ $qtxt }}</td>
                    <td class="text-center"><span class="check-sq" style="margin-right:0;">{{ $yn === 'yes' ? '✓' : '' }}</span></td>
                    <td class="text-center"><span class="check-sq" style="margin-right:0;">{{ $yn !== 'yes' ? '✓' : '' }}</span></td>
                    <td class="multiline-text">{{ $detail !== '' ? $detail : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-keep" style="margin-top:6px;">
        <div style="font-size:0.84rem; font-weight:700; color:#334155; margin-bottom:4px;">
            ระบบงานสำคัญที่เชื่อมโยงกับเหตุการณ์:
        </div>
        <div class="check-grid-5">
            @foreach ($systemOpts as $sys)
                <div>
                    <span class="check-sq">{{ in_array($sys, $relatedSystems, true) ? '✓' : '' }}</span>{{ $sys }}
                </div>
            @endforeach
        </div>
    </div>

    {{-- 8. ออกแบบระบบงานใหม่ (Creative Solution) --}}
    <div class="section-heading">8. ออกแบบระบบงานใหม่ (Creative Solution) — ผลที่ได้จากการทำ RCA</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:18%;">รากของปัญหา (Root Cause)</th>
                <th style="width:15%;">กระบวนการ</th>
                <th style="width:18%;">หน่วยงานรับผิดชอบ</th>
                <th style="width:10%;" class="text-center">ระบบ</th>
                <th style="width:25%;">การปรับปรุง / ออกแบบงานใหม่</th>
                <th style="width:14%;">ตัวชี้วัด / ความถี่</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($creativeSolutions as $sol)
                <tr>
                    <td class="multiline-text">{{ !empty($sol['root_cause']) ? $sol['root_cause'] : '-' }}</td>
                    <td class="multiline-text">{{ !empty($sol['process']) ? $sol['process'] : '-' }}</td>
                    <td>{{ !empty($sol['department']) ? $sol['department'] : '-' }}</td>
                    <td class="text-center">{{ !empty($sol['system']) ? $sol['system'] : '-' }}</td>
                    <td class="multiline-text">{{ !empty($sol['improvement']) ? $sol['improvement'] : '-' }}@if(!empty($sol['file_path']))
<div style="font-size:0.75rem; color:#475569; margin-top:2px;">[เอกสารแนบ: {{ basename($sol['file_path']) }}]</div>@endif</td>
                    <td>{{ !empty($sol['frequency']) ? $sol['frequency'] : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted">- ไม่ได้ระบุแนวทางออกแบบระบบงานใหม่ -</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ช่องลงนาม --}}
    <div class="sign-grid">
        <div class="sign-col">
            <div>ลงชื่อผู้บันทึกแบบฟอร์ม RCA</div>
            <div class="sign-space"></div>
            <div>({{ !empty($rca->recorder_name) ? $rca->recorder_name : '................................................' }})</div>
            <div class="text-muted small">{{ !empty($rca->recorder_position) ? $rca->recorder_position : 'ผู้บันทึกแบบฟอร์ม' }}</div>
            <div class="small mt-1">วันที่ {{ !empty($rca->record_date) ? DateThai($rca->record_date) : '......... / ................ / ............' }}</div>
        </div>

        <div class="sign-col">
            <div>ผู้ตรวจสอบ / ประธานคณะกรรมการความเสี่ยง</div>
            <div class="sign-space"></div>
            <div>(................................................)</div>
            <div class="text-muted small">งาน PCT / ทีมบริหารความเสี่ยง</div>
            <div class="small mt-1">วันที่ ......... / ................ / ............</div>
        </div>
    </div>

    <div class="print-footer">
        <span>พิมพ์จากระบบ SmartData — ระบบบริหารความเสี่ยงและอุบัติการณ์ (RCA)</span>
        <span>รหัสอุบัติการณ์ #{{ $incidentId }} | พิมพ์เมื่อ {{ DateThai(date('Y-m-d')) }} {{ date('H:i') }} น.</span>
    </div>
</div>

</body>
</html>
