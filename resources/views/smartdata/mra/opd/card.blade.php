{{-- ใบตรวจรักษาผู้ป่วยนอก (OPD Card) สำหรับพิมพ์ A4 — มีเลขบัตร/ที่อยู่ตามข้อยกเว้น PDPA ใน GEMINI.md ข้อ 5 --}}
@php
    $dash = fn ($v) => trim((string) $v) === '' ? '-' : $v;
    $num = fn ($v, $d = 0) => (float) $v > 0 ? number_format((float) $v, $d, '.', '') : '-';
    $peSystems = ['ga' => 'GA', 'heent' => 'HEENT', 'heart' => 'Heart', 'chest' => 'Chest', 'lung' => 'Lung', 'ab' => 'Abdomen', 'ext' => 'Ext', 'neuro' => 'Neuro'];
    // ข้อความในช่องหัว/ท้ายกระดาษเป็น CSS string: เข้ารหัสอักขระที่ปิด string หรือ <style> ได้
    $css = fn ($s) => preg_replace_callback('/["\\\\<>\r\n]/', fn ($m) => '\\' . dechex(ord($m[0])) . ' ', (string) $s);
    $pageId = $css("HN {$visit->hn}  {$visit->patient_name}  VN {$visit->vn}  รับบริการ " . DateThai($visit->vstdate));
    $pageBy = $css('พิมพ์ ' . DateThai(date('Y-m-d')) . ' ' . date('H:i') . ' โดย ' . auth()->user()->name);
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OPD Card HN {{ $visit->hn }} VN {{ $visit->vn }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/sarabun.css') }}">
    <style>
        /* หัว/ท้ายกระดาษซ้ำทุกหน้าและเลขหน้า (Chrome/Edge 131 ขึ้นไป) */
        @page {
            size: A4; margin: 12mm 9mm 13mm;
            @top-left { content: "{!! $pageId !!}"; font: 9px 'Sarabun', sans-serif; }
            @top-right { content: "{!! $css('ใบตรวจรักษาผู้ป่วยนอก ' . $hospital) !!}"; font: 9px 'Sarabun', sans-serif; }
            @bottom-left { content: "{!! $pageBy !!}"; font: 8px 'Sarabun', sans-serif; }
            @bottom-right { content: "หน้า " counter(page) "/" counter(pages); font: 10px 'Sarabun', sans-serif; }
        }
        @page :first { @top-left { content: none; } @top-right { content: none; } }
        .warn { width: 210mm; max-width: 100%; margin: 10px auto 0; padding: 8px 14px; background: #fff5f5; border: 1px solid #dc3545; border-radius: 8px; color: #b02a37; font-size: 12px; }
        .warn div { margin-top: 2px; }
        * { box-sizing: border-box; }
        body { font-family: 'Sarabun', sans-serif; font-size: 11px; line-height: 1.4; color: #000; margin: 0; background: #e9ecef; }
        .sheet { width: 210mm; max-width: 100%; margin: 12px auto; padding: 9mm; background: #fff; }
        .toolbar { text-align: center; padding-top: 12px; }
        .toolbar button { font-family: inherit; font-size: 14px; padding: 6px 22px; border: 0; border-radius: 8px; background: #0d6efd; color: #fff; cursor: pointer; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .hn { font-size: 20px; font-weight: 700; }
        h1 { font-size: 17px; margin: 0; text-align: center; flex: 1; }
        .barcode { width: 52mm; text-align: center; font-size: 10px; letter-spacing: 2px; }
        .barcode svg { display: block; width: 100%; height: 10mm; }
        .info { display: flex; flex-wrap: wrap; column-gap: 14px; border-bottom: 1px solid #000; padding: 4px 0; }
        .info b, .body b { font-weight: 700; }
        .body { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .body > tbody > tr > td { vertical-align: top; padding: 0 6px; overflow-wrap: anywhere; }
        .body > tbody > tr > td:first-child { width: 45%; border-right: 1px solid #000; padding-left: 0; }
        h2 { font-size: 12px; margin: 7px 0 2px; text-decoration: underline; break-after: avoid; }
        .text { white-space: pre-line; margin: 0; }
        ul { margin: 0; padding-left: 16px; }
        .labs { display: flex; flex-wrap: wrap; }
        .labs span { width: 50%; padding-right: 6px; }
        .sign { display: flex; justify-content: space-between; border-top: 1px solid #000; margin-top: 10px; padding-top: 8px; break-inside: avoid; }
        .sign > div:last-child { text-align: center; min-width: 200px; }
        @media print {
            body { background: #fff; }
            .sheet { width: auto; margin: 0; padding: 0; }
            .toolbar, .warn { display: none; }
        }
        .watermark { position: fixed; left: 0; right: 0; text-align: center; font-size: 22px; font-weight: 700; white-space: nowrap; color: rgba(0, 0, 0, .09); transform: rotate(-30deg); pointer-events: none; z-index: 10; }
        @media screen and (max-width: 600px) { .labs span { width: 100%; } }
    </style>
</head>
<body>
<div class="toolbar"><button type="button" onclick="window.print()">พิมพ์ OPD Card</button></div>
@if ($missing)
    <div class="warn">
        <b>ไม่พบข้อมูลใน HOSxP ตามเกณฑ์ MRA</b> (แสดงเฉพาะหน้าจอ ไม่พิมพ์ · เป็นการตรวจว่ามีข้อมูลหรือไม่ ไม่ใช่การให้คะแนน)
        @foreach ($missing as $section => $lacking)
            <div><b>{{ $section }} :</b> {{ implode(' · ', $lacking) }}</div>
        @endforeach
    </div>
@endif
@foreach (['22%', '50%', '78%'] as $top)
    <div class="watermark" style="top: {{ $top }}">สำเนาเพื่อ Audit เวชระเบียน · {{ auth()->user()->name }} · {{ DateThai(date('Y-m-d')) }} {{ date('H:i') }}</div>
@endforeach
<div class="sheet">
    <div class="head">
        <div class="hn">HN : {{ $visit->hn }}</div>
        <h1>ใบตรวจรักษาผู้ป่วยนอก {{ $hospital }}</h1>
        <div class="barcode">{!! $barcode !!}<div>{{ $visit->vn }}</div></div>
    </div>

    <div class="info">
        <span><b>ชื่อ :</b> {{ $visit->patient_name }}</span>
        <span><b>เพศ :</b> {{ (string) $visit->sex === '1' ? 'ชาย' : ((string) $visit->sex === '2' ? 'หญิง' : '-') }}</span>
        <span><b>เกิดวันที่ :</b> {{ $visit->birthday ? DateThai($visit->birthday) : '-' }}</span>
        <span><b>อายุ :</b> {{ $age }}</span>
        <span><b>วันที่รับบริการ :</b> {{ DateThai($visit->vstdate) }} {{ substr((string) $visit->vsttime, 0, 5) }}</span>
        <span><b>แผนก :</b> {{ $dash($visit->dep_name) }}</span>
        <span><b>กรุ๊ปเลือด :</b> {{ $dash($visit->bloodgrp) }}</span>
        <span><b>สถานะสมรส :</b> {{ $dash($visit->marry_name) }}</span>
        <span><b>อาชีพ :</b> {{ $dash($visit->occupation_name) }}</span>
        <span><b>เชื้อชาติ/สัญชาติ/ศาสนา :</b> {{ $dash($visit->nationality_name) }} / {{ $dash($visit->citizenship_name) }} / {{ $dash($visit->religion_name) }}</span>
        <span><b>สิทธิการรักษา :</b> {{ $dash($visit->pttype_name) }}</span>
        <span><b>สถานพยาบาลหลัก :</b> {{ $dash($visit->hospmain_name) }}</span>
        <span><b>สถานพยาบาลรอง :</b> {{ $dash($visit->hospsub_name) }}</span>
        <span><b>โรคประจำตัว :</b> {{ $dash(implode(', ', $clinics)) }}</span>
        <span><b>ประวัติแพ้ :</b> {{ $allergyText ?: 'ไม่มีบันทึก' }}</span>
        <span><b>เลขประจำตัวประชาชน :</b> {{ $dash($visit->id_number) }}</span>
        <span><b>ที่อยู่ :</b> {{ $dash($visit->address) }}</span>
        <span><b>ผู้ติดต่อ :</b> {{ $dash(trim($visit->informrelation . ' ' . $visit->informname)) }} </span>
        <span><b>ที่อยู่/เบอร์ผู้ติดต่อ :</b> {{ $dash($visit->contact_address) }}</span>
        <span><b>บิดา :</b> {{ $dash($visit->fathername) }} <b>มารดา :</b> {{ $dash($visit->mathername) }} <b>คู่สมรส :</b> {{ $dash($visit->spsname) }}</span>
        <span><b>ผู้บันทึกข้อมูล :</b> {{ $dash($recorder->name ?? '') }}
            @if (!empty($recorder->log_datetime)) ({{ DateThai(substr($recorder->log_datetime, 0, 10)) }} {{ substr($recorder->log_datetime, 11, 5) }}) @endif</span>
    </div>

    <table class="body"><tbody><tr>
        <td>
            <h2>ข้อมูลซักประวัติทั่วไป</h2>
            @if ($screen)
                <div><b>ความเร่งด่วน :</b> {{ ['ปกติ', 'ด่วน', 'ฉุกเฉิน'][(int) $visit->pt_priority] ?? '-' }} <b>สภาพผู้ป่วย :</b> {{ $dash($visit->ovstist_name) }}</div>
                <div><b>T.</b> {{ $num($screen->temperature, 1) }} C <b>P.</b> {{ $num($screen->pulse) }} /min <b>RR.</b> {{ $num($screen->rr) }} /min</div>
                <div><b>BP.</b> {{ $num($screen->bps) }} / {{ $num($screen->bpd) }} mmHg <b>O2Sat</b> {{ $num($screen->o2sat ?: $screen->spo2) }}</div>
                <div><b>นน.</b> {{ $num($screen->bw, 1) }} กก. <b>สูง</b> {{ $num($screen->height, 1) }} ซม. <b>BMI</b> {{ $num($screen->bmi, 1) }}</div>
                <div><b>รอบเอว</b> {{ $num($screen->waist) }} <b>PEFR</b> {{ $num($screen->pefr) }} <b>FBS</b> {{ $num($screen->fbs) }}</div>
                <div><b>การสูบบุหรี่ :</b> {{ $dash($screen->smoking_type_name) }} <b>การดื่มสุรา :</b> {{ $dash($screen->drinking_type_name) }}</div>
                <div><b>ประจำเดือนครั้งสุดท้าย :</b> {{ $screen->lmp_date ? DateThai($screen->lmp_date) : '-' }}</div>
                <div><b>การแพ้ยา :</b> {{ $dash($screen->found_allergy_type_name ?? '') }}</div>
                <div><b>วัคซีน :</b> {{ $dash($screen->vaccine_screen_type_name) }} <b>พัฒนาการ :</b> {{ $dash($screen->development_screen_type_name) }}</div>

                <h2>อาการสำคัญ / ประวัติการเจ็บป่วย</h2>
                <div><b>CC :</b></div><p class="text">{{ $dash($screen->cc) }}</p>
                @if (trim((string) $screen->cc_duration) !== '')
                    <div><b>เป็นมา :</b> {{ $screen->cc_duration }}</div>
                @endif
                <div><b>HPI :</b></div><p class="text">{{ $dash($hpi) }}</p>
            @else
                <div>ไม่มีบันทึกซักประวัติ</div>
            @endif
            @foreach (['pmh' => 'PMH', 'fh' => 'FH', 'sh' => 'SH'] as $field => $label)
                <div><b>{{ $label }} :</b> @if ($histories[$field]['cumulative']) <small>(ประวัติสะสม)</small> @endif</div>
                <p class="text">{{ $dash($histories[$field]['text']) }}</p>
            @endforeach
            @if ($screen)
                <div><b>ROS :</b></div><p class="text">{{ $dash($screen->ros) }}</p>
            @endif

            <h2>การตรวจร่างกาย</h2>
            @if ($screen && $screen->pe !== '')
                <p class="text">{{ $screen->pe }}</p>
            @endif
            @foreach ($peSystems as $key => $label)
                @if ($screen && $screen->{"pe_{$key}_text"} !== '')
                    <div><b>{{ $label }} :</b> {{ $screen->{"pe_{$key}_text"} }}</div>
                @endif
            @endforeach
            @foreach ($doctorPe as $pe)
                <p class="text">{{ $pe }}</p>
            @endforeach
        </td>
        <td>
            <h2>การวินิจฉัย</h2>
            @if ($diagTexts)
                <div><b>Diag Text :</b></div><p class="text">{{ implode("\n", $diagTexts) }}</p>
            @endif
            @forelse ($diags as $d)
                <div><b>{{ $d->icd10 }}</b> : {{ $d->icd_name }} {{ (string) $d->diagtype === '1' ? '(PDx)' : '' }}</div>
            @empty
                <div>-</div>
            @endforelse

            @if ($doctorNotes)
                <h2>บันทึกของแพทย์</h2>
                @foreach ($doctorNotes as $note)
                    <p class="text">{{ $note }}</p>
                @endforeach
            @endif

            <h2>รายการหัตถการ</h2>
            @forelse ($procs as $p)
                <div>{{ $loop->iteration }}. {{ $p->name }}@if ($p->operator_name) # {{ $p->operator_name }} @endif</div>
            @empty
                @if (!$procCodes)
                    <div>-</div>
                @endif
            @endforelse
            @if ($procCodes)
                <div><b>รหัสหัตถการ (ICD-9) :</b> {{ implode(', ', $procCodes) }}</div>
            @endif

            <h2>รายการตรวจทางห้องปฏิบัติการ</h2>
            @forelse ($labs as $lab)
                <div><b>{{ $lab['form'] ?: 'LAB' }}</b> @if ($lab['reporter'] && $lab['reporter'] !== '***') (ผู้รายงานผล : {{ $lab['reporter'] }}) @endif</div>
                <div class="labs">
                    @foreach ($lab['items'] as $item)
                        <span>{{ $item['name'] }} = {{ $item['result'] }}</span>
                    @endforeach
                </div>
                @if (!$lab['items'] && $lab['pending'])
                    <div>ยังไม่มีผล : {{ implode(', ', $lab['pending']) }}</div>
                @endif
            @empty
                <div>-</div>
            @endforelse

            <h2>รายการสั่ง x-ray</h2>
            @forelse ($xrays as $x)
                <div><b>{{ $loop->iteration }}. {{ $x->name }}</b></div>
                <p class="text">การอ่านผล : {{ $dash($x->report_text) }}</p>
            @empty
                <div>-</div>
            @endforelse

            <h2>รายการสั่งยาและค่าบริการ</h2>
            @forelse ($items as $i)
                <div>{{ $loop->iteration }}. {{ trim($i->name . ' ' . $i->strength) }} # {{ (float) $i->qty }} # {{ number_format((float) $i->sum_price, 2) }} บาท
                    @if ($i->usage_text) <br>&nbsp;&nbsp;&nbsp;<em>{{ $i->usage_text }}</em> @endif</div>
            @empty
                <div>-</div>
            @endforelse

            <h2>คำแนะนำ</h2>
            @forelse ($advices as $a)
                <div>{{ $loop->iteration }}. {{ trim($a->name . ' ' . $a->advice_note) }}</div>
            @empty
                <div>-</div>
            @endforelse

            <h2>การนัดครั้งถัดไป</h2>
            @forelse ($appointments as $a)
                <div>{{ $a->nextdate ? DateThai($a->nextdate) : '-' }} {{ substr((string) $a->nexttime, 0, 5) }} {{ $a->clinic_name }} @if ($a->app_cause) — {{ $a->app_cause }} @endif</div>
            @empty
                <div>-</div>
            @endforelse
        </td>
    </tr></tbody></table>

    <div class="sign">
        <div><b>รวมค่าใช้จ่ายทั้งสิ้น</b> {{ number_format($total, 2) }} บาท</div>
        <div><b>ผู้ตรวจรักษา</b><br><br>{{ $dash($visit->doctor_name) }}<br>{{ $visit->licenseno }}</div>
    </div>
</div>
</body>
</html>
