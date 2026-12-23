<?php

namespace App\Services\Mra;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ข้อมูลใบตรวจรักษาผู้ป่วยนอก (OPD Card) จาก HOSxP แบบอ่านอย่างเดียว สำหรับพิมพ์ให้หน้างาน Audit
 * PDPA (ข้อยกเว้นเฉพาะใบนี้ — GEMINI.md ข้อ 5): แสดงเลขบัตร/หนังสือเดินทาง ที่อยู่ผู้ป่วย และที่อยู่/เบอร์ผู้ติดต่อ
 * เพราะเกณฑ์ MRA ข้อ 2–3 ต้องตรวจ · ใช้กับหน้าพิมพ์นี้เท่านั้น ห้ามนำไปใช้กับ AI, LINE หรือไฟล์ส่งออก
 * ยังคงไม่ SELECT เบอร์ของผู้ป่วย อีเมล และเลขที่สิทธิ
 */
class MraOpdCardService
{
    private function db()
    {
        return DB::connection('hosxp');
    }

    public function get(string $vn): ?array
    {
        $db = $this->db();

        $visit = $db->selectOne("
            SELECT o.vn, o.hn, o.an, o.vstdate, o.vsttime, o.pt_priority,
                   CONCAT(p.pname, p.fname, SPACE(1), p.lname) AS patient_name,
                   p.sex, p.birthday, p.bloodgrp, p.informname, p.informrelation,
                   p.fathername, p.mathername, p.spsname, p.drugallergy,
                   p.cid, p.passport_no, p.addrpart, p.moopart, p.road, p.informaddr, p.informtel,
                   (SELECT ta.full_name FROM thaiaddress ta WHERE ta.chwpart = p.chwpart AND ta.amppart = p.amppart
                       AND ta.tmbpart = p.tmbpart LIMIT 1) AS area_name,
                   mr.name AS marry_name, oc.name AS occupation_name,
                   n1.name AS nationality_name, n2.name AS citizenship_name, rl.name AS religion_name,
                   pt.name AS pttype_name, hm.name AS hospmain_name, hs.name AS hospsub_name,
                   k.department AS dep_name, st.name AS ovstist_name, o.diag_text,
                   d.name AS doctor_name, d.licenseno
            FROM ovst o
            LEFT JOIN patient p ON p.hn = o.hn
            LEFT JOIN vn_stat vs ON vs.vn = o.vn
            LEFT JOIN marrystatus mr ON mr.code = p.marrystatus
            LEFT JOIN occupation oc ON oc.occupation = p.occupation
            LEFT JOIN nationality n1 ON n1.nationality = p.nationality
            LEFT JOIN nationality n2 ON n2.nationality = p.citizenship
            LEFT JOIN religion rl ON rl.religion = p.religion
            LEFT JOIN pttype pt ON pt.pttype = o.pttype
            LEFT JOIN hospcode hm ON hm.hospcode = o.hospmain
            LEFT JOIN hospcode hs ON hs.hospcode = o.hospsub
            LEFT JOIN kskdepartment k ON k.depcode = o.main_dep
            LEFT JOIN ovstist st ON st.ovstist = o.ovstist
            LEFT JOIN doctor d ON d.code = COALESCE(NULLIF(vs.dx_doctor, ''), o.doctor)
            WHERE o.vn = ?
        ", [$vn]);
        if (!$visit) {
            return null;
        }

        foreach (['fathername', 'mathername', 'spsname', 'drugallergy', 'diag_text', 'doctor_name'] as $field) {
            $visit->{$field} = $this->scrub($visit->{$field});
        }

        // ที่อยู่/เบอร์ผู้ติดต่อ: ทะเบียนผู้ป่วยก่อน ไม่มีจึงดูที่อยู่ของบิดา มารดา คู่สมรส ผู้แจ้ง
        $relations = [];
        if (trim((string) $visit->informaddr) === '' && trim((string) $visit->informtel) === '') {
            $relations = $db->select("
                SELECT rt.patient_relation_type_name AS relation, ra.addrpart, ra.moopart, ra.road, ra.phone,
                       (SELECT ta.full_name FROM thaiaddress ta WHERE ta.chwpart = ra.chwpart AND ta.amppart = ra.amppart
                           AND ta.tmbpart = ra.tmbpart LIMIT 1) AS area_name
                FROM patient_relation_address ra
                LEFT JOIN patient_relation_type rt ON rt.patient_relation_type_id = ra.patient_relation_type_id
                WHERE ra.hn = ?
                ORDER BY ra.patient_relation_type_id
            ", [$visit->hn]);
        }

        $visit->id_number = $this->idNumber($visit->cid, $visit->passport_no);
        $visit->address = $this->address($visit->addrpart, $visit->moopart, $visit->road, $visit->area_name);
        $visit->contact_address = $this->contactAddress($visit->informaddr, $visit->informtel, $relations);
        $visit->has_cid = $visit->id_number !== '';
        $visit->has_address = $visit->address !== '';
        $visit->has_contact_address = $visit->contact_address !== '';

        $screen = $db->selectOne("
            SELECT s.temperature, s.pulse, s.rr, s.bps, s.bpd, s.spo2, s.o2sat, s.bw, s.height, s.bmi, s.waist,
                   s.pefr, s.fbs, s.lmp_date, s.found_allergy, fa.found_allergy_type_name,
                   vc.vaccine_screen_type_name, dv.development_screen_type_name, s.cc, s.cc_duration, s.hpi, s.pmh, s.fh, s.sh, s.ros, s.pe,
                   s.pe_ga_text, s.pe_heent_text, s.pe_heart_text, s.pe_chest_text, s.pe_lung_text,
                   s.pe_ab_text, s.pe_ext_text, s.pe_neuro_text,
                   sm.smoking_type_name, dr.drinking_type_name
            FROM opdscreen s
            LEFT JOIN found_allergy_type fa ON fa.found_allergy = s.found_allergy
            LEFT JOIN smoking_type sm ON sm.smoking_type_id = s.smoking_type_id
            LEFT JOIN drinking_type dr ON dr.drinking_type_id = s.drinking_type_id
            LEFT JOIN vaccine_screen_type vc ON vc.vaccine_screen_type_id = s.vaccine_screen_type_id
            LEFT JOIN development_screen_type dv ON dv.development_screen_type_id = s.development_screen_type_id
            WHERE s.vn = ?
        ", [$vn]);
        if ($screen) {
            foreach (['cc', 'hpi', 'pmh', 'fh', 'sh', 'ros', 'pe', 'pe_ga_text', 'pe_heent_text', 'pe_heart_text',
                'pe_chest_text', 'pe_lung_text', 'pe_ab_text', 'pe_ext_text', 'pe_neuro_text'] as $field) {
                $screen->{$field} = $this->scrub($screen->{$field});
            }
        }

        // PMH/FH/SH ที่ไม่ได้บันทึกใน visit ใช้ประวัติสะสมของผู้ป่วย (patient_history)
        $history = $db->selectOne('SELECT pmh, fh, sh FROM patient_history WHERE hn = ?', [$visit->hn]);
        $histories = [];
        foreach (['pmh', 'fh', 'sh'] as $field) {
            $histories[$field] = $this->history($screen->{$field} ?? null, $history->{$field} ?? null);
        }

        $doctorNotes = array_map(fn ($r) => $this->scrub($r->doctor_note_text), $db->select(
            "SELECT doctor_note_text FROM patient_visit_doctor_note WHERE vn = ? AND COALESCE(doctor_note_text, '') <> '' ORDER BY note_datetime",
            [$vn]
        ));

        $doctorPe = array_map(fn ($r) => $this->scrub($r->pe), $db->select(
            "SELECT pe FROM opdscreen_doctor_pe WHERE vn = ? AND pe IS NOT NULL AND pe <> ''", [$vn]
        ));

        $diagTexts = array_map(fn ($r) => $this->scrub($r->diag_text), $db->select(
            "SELECT diag_text FROM ovst_doctor_diag WHERE vn = ? AND diag_text IS NOT NULL AND diag_text <> '' ORDER BY diag_datetime",
            [$vn]
        ));

        // HPI ที่แพทย์/พยาบาลบันทึกต่อ visit อยู่ใน patient_history_hpi (opdscreen.hpi มักว่าง)
        $hpiTexts = array_map(fn ($r) => $this->scrub($r->hpi_text), $db->select(
            "SELECT hpi_text FROM patient_history_hpi WHERE vn = ? AND hpi_text IS NOT NULL AND hpi_text <> '' ORDER BY entry_date, entry_time",
            [$vn]
        ));

        // ovstdiag มีรหัสหัตถการ ICD-9 (ขึ้นต้นด้วยตัวเลข) ปนอยู่ จึงแยกไปแสดงใต้รายการหัตถการ
        $diags = [];
        $procCodes = [];
        foreach ($db->select("
            SELECT d.icd10, d.diagtype, COALESCE(c.name, p.name) AS icd_name
            FROM ovstdiag d
            LEFT JOIN icd101 c ON c.code = d.icd10
            LEFT JOIN icd9cm1 p ON p.code = d.icd10
            WHERE d.vn = ?
            ORDER BY d.diagtype, d.icd10
        ", [$vn]) as $row) {
            if (preg_match('/^[0-9]/', (string) $row->icd10)) {
                $procCodes[] = trim($row->icd10 . ' ' . $row->icd_name);
            } else {
                $diags[] = $row;
            }
        }

        $procs = $db->select("
            SELECT COALESCE(e.name, c.name, o.icd9) AS name, d.name AS operator_name
            FROM doctor_operation o
            LEFT JOIN er_oper_code e ON e.er_oper_code = o.er_oper_code
            LEFT JOIN icd9cm1 c ON c.code = o.icd9
            LEFT JOIN doctor d ON d.code = o.doctor
            WHERE o.vn = ?
            UNION ALL
            SELECT e.name, d.name
            FROM er_regist_oper r
            JOIN er_oper_code e ON e.er_oper_code = r.er_oper_code
            LEFT JOIN doctor d ON d.code = r.doctor
            WHERE r.vn = ?
        ", [$vn, $vn]);

        $labRows = $db->select("
            SELECT lh.lab_order_number, lh.form_name,
                   COALESCE(
                       (SELECT u.name FROM opduser u WHERE u.loginname = lh.reporter_name LIMIT 1),
                       (SELECT u.name FROM opduser u WHERE u.cid = lh.reporter_name AND lh.reporter_name <> '' LIMIT 1),
                       (SELECT dc.name FROM doctor dc WHERE dc.cid = lh.reporter_name AND lh.reporter_name <> '' LIMIT 1),
                       lh.reporter_name
                   ) AS reporter_name,
                   li.lab_items_name, li.lab_items_unit, lo.lab_order_result,
                   li.protect_result_by_user, li.protect_result_by_group
            FROM lab_head lh
            JOIN lab_order lo ON lo.lab_order_number = lh.lab_order_number
            JOIN lab_items li ON li.lab_items_code = lo.lab_items_code
            WHERE lh.vn = ?
            ORDER BY lh.lab_order_number, li.display_order, li.lab_items_name
        ", [$vn]);

        $labs = [];
        foreach ($labRows as $r) {
            $labs[$r->lab_order_number] ??= ['form' => $r->form_name, 'reporter' => $this->scrub($r->reporter_name), 'items' => [], 'pending' => []];
            if (trim((string) $r->lab_order_result) === '') {
                $labs[$r->lab_order_number]['pending'][] = $r->lab_items_name;
                continue;
            }
            $protected = $r->protect_result_by_user === 'Y' || $r->protect_result_by_group === 'Y';
            $labs[$r->lab_order_number]['items'][] = [
                'name'   => $r->lab_items_name,
                'result' => $protected ? '(ปกปิด)' : trim($this->scrub($r->lab_order_result) . ' ' . $r->lab_items_unit),
            ];
        }

        $xrays = $db->select("
            SELECT xi.xray_items_name AS name, x.report_text
            FROM xray_report x
            LEFT JOIN xray_items xi ON xi.xray_items_code = x.xray_items_code
            WHERE x.vn = ?
        ", [$vn]);
        foreach ($xrays as $x) {
            $x->report_text = $this->scrub($x->report_text);
        }

        $items = $db->select("
            SELECT s.name, s.strength, o.qty, o.sum_price, du.shortlist AS usage_text,
                   (dg.icode IS NOT NULL) AS is_drug
            FROM opitemrece o
            LEFT JOIN drugitems dg ON dg.icode = o.icode
            LEFT JOIN s_drugitems s ON s.icode = o.icode
            LEFT JOIN drugusage du ON du.drugusage = o.drugusage
            WHERE o.vn = ?
            ORDER BY o.item_no
        ", [$vn]);

        $advices = $db->select("
            SELECT i.opdscreen_advice_item_name AS name, a.advice_note
            FROM opdscreen_advice a
            LEFT JOIN opdscreen_advice_item i ON i.opdscreen_advice_item_id = a.opdscreen_advice_item_id
            WHERE a.vn = ?
            ORDER BY a.advice_datetime
        ", [$vn]);
        foreach ($advices as $a) {
            $a->advice_note = $this->scrub($a->advice_note);
        }

        $appointments = $db->select("
            SELECT o.nextdate, o.nexttime, o.app_cause, c.name AS clinic_name
            FROM oapp o
            LEFT JOIN clinic c ON c.clinic = o.clinic
            WHERE o.vn = ?
            ORDER BY o.nextdate
        ", [$vn]);
        foreach ($appointments as $a) {
            $a->app_cause = $this->scrub($a->app_cause);
        }

        // ผู้บันทึกข้อมูลผู้ป่วยครั้งแรก
        $recorder = $db->selectOne("
            SELECT l.log_datetime, u.name
            FROM patient_log l
            LEFT JOIN opduser u ON u.loginname = l.staff
            WHERE l.hn = ?
            ORDER BY l.log_datetime
            LIMIT 1
        ", [$visit->hn]);

        $data = [
            'advices'      => $advices,
            'appointments' => $appointments,
            'recorder'     => $recorder,
            'visit'     => $visit,
            'age'       => $this->age($visit->birthday, $visit->vstdate),
            'screen'    => $screen,
            'histories'   => $histories,
            'doctorNotes' => $this->uniqueTexts($doctorNotes),
            'hpi'       => $hpiTexts ? implode("\n", $hpiTexts) : ($screen->hpi ?? ''),
            // PE ของแพทย์มักถูกคัดลอกลง opdscreen ด้วย จึงไม่แสดงซ้ำ
            'doctorPe'  => array_values(array_diff(array_unique($doctorPe), [$screen->pe ?? ''])),
            // แพทย์บันทึกข้อความเดิมได้หลายครั้งต่อ visit จึงแสดงข้อความละครั้ง
            'diagTexts' => $this->uniqueTexts($diagTexts ?: [$visit->diag_text]),
            'diags'     => $diags,
            'procs'     => $procs,
            'procCodes' => $procCodes,
            'labs'      => array_values($labs),
            'xrays'     => $xrays,
            'items'     => $items,
            'total'     => array_sum(array_map(fn ($i) => (float) $i->sum_price, $items)),
            'allergies' => $db->select('SELECT agent, symptom FROM opd_allergy WHERE hn = ? ORDER BY display_order', [$visit->hn]),
            'clinics'   => array_column($db->select(
                'SELECT DISTINCT c.name FROM clinicmember cm JOIN clinic c ON c.clinic = cm.clinic WHERE cm.hn = ?', [$visit->hn]
            ), 'name'),
            'hospital'  => $db->selectOne('SELECT hospitalname FROM opdconfig LIMIT 1')->hospitalname ?? '',
        ];
        $data['allergyText'] = $this->allergyText($data);
        $data['barcode'] = $this->barcodeSvg((string) $visit->vn);
        $data['missing'] = $this->missing($data);

        return $data;
    }

    /** ประวัติแพ้: รายการแพ้ → ช่องแพ้ยาของผู้ป่วย → การซักประวัติ (found_allergy = N) · ว่าง = ไม่มีบันทึก */
    public function allergyText(array $d): string
    {
        $list = implode(', ', array_map(fn ($a) => $a->agent . ($a->symptom ? " ({$a->symptom})" : ''), $d['allergies']));
        if ($list !== '') {
            return $list;
        }
        $field = trim((string) ($d['visit']->drugallergy ?? ''), " \t\"'-");
        if ($field !== '') {
            return $field;
        }

        return ($d['screen']->found_allergy ?? null) === 'N' ? 'ปฏิเสธการแพ้' : '';
    }

    /**
     * รายการที่ไม่พบใน HOSxP เทียบกับเกณฑ์ MRA OPD (แสดงเฉพาะตอนพรีวิว ไม่พิมพ์)
     * ตรวจว่า "มีข้อมูลหรือไม่" เท่านั้น ไม่ใช่การให้คะแนน
     *
     * @return array<string, array<int, string>> ชื่อเรื่อง => รายการที่ขาด
     */
    public function missing(array $d): array
    {
        $v = $d['visit'];
        $s = $d['screen'];
        $blank = fn ($x) => trim((string) $x) === '';
        $zero = fn ($x) => (float) $x <= 0;
        $years = $v->birthday ? Carbon::parse($v->birthday)->diff(Carbon::parse($v->vstdate))->y : null;

        $profile = [
            'ข้อ 1 เพศ หรือวันเกิด' => $blank($v->sex) || !$v->birthday,
            'ข้อ 2 เลขบัตรประชาชน/หนังสือเดินทาง' => !$v->has_cid,
            'ข้อ 2 ที่อยู่ปัจจุบัน' => !$v->has_address,
            'ข้อ 3 ชื่อญาติ/ผู้ติดต่อ และความสัมพันธ์' => $blank($v->informname) || $blank($v->informrelation),
            'ข้อ 3 ที่อยู่หรือเบอร์โทรของผู้ติดต่อ' => !$v->has_contact_address,
            'ข้อ 4 ประวัติการแพ้ หรือการปฏิเสธแพ้' => $d['allergyText'] === '',
            'ข้อ 5 หมู่เลือด' => $blank($v->bloodgrp),
            'ข้อ 6 ผู้บันทึกข้อมูลผู้ป่วย' => $blank($d['recorder']->name ?? ''),
        ];

        [$pmh, $fh] = [$d['histories']['pmh']['text'], $d['histories']['fh']['text']];

        $history = [
            'ข้อ 1 อาการสำคัญ (CC)' => $blank($s->cc ?? ''),
            'ข้อ 2 ประวัติปัจจุบัน (HPI)' => $blank($d['hpi']),
            'ข้อ 3 โรคประจำตัว' => !$d['clinics'] && $blank($pmh),
            'ข้อ 4 ประวัติเจ็บป่วยในอดีต/ครอบครัว (PMH, FH)' => $blank($pmh) && $blank($fh),
            'ข้อ 5 ประวัติการแพ้' => $d['allergyText'] === '',
            'ข้อ 6 ประวัติประจำเดือน (หญิง 11–60 ปี)' => (string) $v->sex === '2' && $years !== null && $years >= 11 && $years <= 60 && empty($s->lmp_date),
            'ข้อ 6 วัคซีนและพัฒนาการ (เด็ก 0–14 ปี)' => $years !== null && $years <= 14
                && ($blank($s->vaccine_screen_type_name ?? '') || $blank($s->development_screen_type_name ?? '')),
            'ข้อ 7 ประวัติสูบบุหรี่/ดื่มสุรา' => $blank($s->smoking_type_name ?? '') && $blank($s->drinking_type_name ?? ''),
        ];

        $peTexts = '';
        foreach (['pe', 'pe_ga_text', 'pe_heent_text', 'pe_heart_text', 'pe_chest_text', 'pe_lung_text', 'pe_ab_text', 'pe_ext_text', 'pe_neuro_text'] as $field) {
            $peTexts .= trim((string) ($s->{$field} ?? ''));
        }
        $pe = [
            'ข้อ 1 เวลาที่ประเมินครั้งแรก' => $blank($v->vsttime),
            'ข้อ 2–3 บันทึกการตรวจร่างกาย' => $peTexts === '' && !$d['doctorPe'],
            'ข้อ 4 Pulse / RR / Temp' => $zero($s->pulse ?? 0) || $zero($s->rr ?? 0) || $zero($s->temperature ?? 0),
            'ข้อ 5 ความดันโลหิต' => ($years === null || $years >= 5) && ($zero($s->bps ?? 0) || $zero($s->bpd ?? 0)),
            'ข้อ 6 น้ำหนัก' => $zero($s->bw ?? 0),
            'ข้อ 6 ส่วนสูง (เด็ก)' => $years !== null && $years <= 14 && $zero($s->height ?? 0),
            'ข้อ 7 คำวินิจฉัยโรค (Diag Text)' => !$d['diagTexts'],
        ];

        $drugs = array_filter($d['items'], fn ($i) => $i->is_drug);
        $treatment = [
            'ข้อ 1 ผลแล็บบางรายการที่สั่ง' => (bool) array_filter($d['labs'], fn ($lab) => !$lab['items'] && $lab['pending']),
            'ข้อ 1 ผลอ่าน x-ray' => (bool) array_filter($d['xrays'], fn ($x) => $blank($x->report_text)),
            'ข้อ 2 การรักษา ยา หรือหัตถการ' => !$drugs && !$d['procs'] && !$d['procCodes'],
            'ข้อ 3 วิธีใช้ยา' => (bool) array_filter($drugs, fn ($i) => $blank($i->usage_text)),
            'ข้อ 4 คำแนะนำ' => !$d['advices'],
            'ข้อ 6 แผนดูแลต่อเนื่อง/การนัด' => !$d['appointments'] && $blank($v->an),
            'ข้อ 7 ชื่อแพทย์ผู้ตรวจและเลขใบอนุญาต' => $blank($v->doctor_name) || $blank($v->licenseno),
        ];

        return array_filter(array_map(fn ($checks) => array_keys(array_filter($checks)), [
            "Patient's profile"         => $profile,
            'History'                   => $history,
            'Physical exam / Diagnosis' => $pe,
            'Treatment / Investigation' => $treatment,
        ]));
    }

    public function idNumber(?string $cid, ?string $passport): string
    {
        $cid = trim((string) $cid);
        if (preg_match('/^(\d)(\d{4})(\d{5})(\d{2})(\d)$/', $cid, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}-{$m[4]}-{$m[5]}";
        }

        return $cid !== '' ? $cid : trim((string) $passport);
    }

    public function address(?string $house, ?string $moo, ?string $road, ?string $area): string
    {
        $house = trim((string) $house);
        $moo = trim((string) $moo);
        $road = trim((string) $road);

        return implode(' ', array_filter([
            $house, $moo !== '' ? "ม.{$moo}" : '', $road !== '' ? "ถ.{$road}" : '', trim((string) $area),
        ], fn ($part) => $part !== ''));
    }

    private function contactAddress(?string $address, ?string $tel, array $relations): string
    {
        $text = function (?string $address, ?string $tel) {
            $tel = trim((string) $tel);

            return trim(trim((string) $address) . ($tel !== '' ? " โทร. {$tel}" : ''));
        };
        if (($own = $text($address, $tel)) !== '') {
            return $own;
        }

        $lines = [];
        foreach ($relations as $r) {
            $line = $text($this->address($r->addrpart, $r->moopart, $r->road, $r->area_name), $r->phone);
            if ($line !== '') {
                $lines[] = trim($r->relation . ' : ' . $line, ' :');
            }
        }

        return implode(' | ', array_unique($lines));
    }

    /** บาร์โค้ด Code 39 เป็น SVG (เฉพาะตัวเลข ใช้กับ VN) */
    public function barcodeSvg(string $digits): string
    {
        // 9 ช่องต่อตัวอักษร สลับแท่งดำ/ช่องว่าง: w = กว้าง 3 หน่วย, n = แคบ 1 หน่วย
        $patterns = [
            '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn', '4' => 'nnnwwnnnw',
            '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw', '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn',
            '*' => 'nwnnwnwnn',
        ];
        if (!ctype_digit($digits)) {
            return '';
        }

        $x = 10; // เว้นขอบว่างให้เครื่องสแกน
        $bars = '';
        foreach (str_split("*{$digits}*") as $char) {
            foreach (str_split($patterns[$char]) as $i => $width) {
                $w = $width === 'w' ? 3 : 1;
                if ($i % 2 === 0) {
                    $bars .= "<rect x=\"{$x}\" width=\"{$w}\" height=\"40\"/>";
                }
                $x += $w;
            }
            $x += 1; // ช่องว่างระหว่างตัวอักษร
        }
        $total = $x + 9;

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$total} 40\" preserveAspectRatio=\"none\" shape-rendering=\"crispEdges\">{$bars}</svg>";
    }

    /** ค่าของ visit มาก่อน · ไม่มีจึงใช้ประวัติสะสมและระบุที่มา */
    public function history(?string $visitText, ?string $cumulativeText): array
    {
        $visit = $this->scrub($visitText);
        if ($visit !== '') {
            return ['text' => $visit, 'cumulative' => false];
        }
        $text = $this->scrub($cumulativeText);

        return ['text' => $text, 'cumulative' => $text !== ''];
    }

    /** ตัดข้อความว่างและข้อความซ้ำ (ไม่สนตัวพิมพ์เล็กใหญ่และช่องว่างเกิน) โดยคงลำดับเดิม */
    public function uniqueTexts(array $texts): array
    {
        $seen = [];
        foreach ($texts as $text) {
            $key = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $text)));
            if ($key !== '') {
                $seen[$key] ??= trim((string) $text);
            }
        }

        return array_values($seen);
    }

    private function age(?string $birthday, ?string $onDate): string
    {
        if (!$birthday || !$onDate) {
            return '-';
        }
        $diff = Carbon::parse($birthday)->diff(Carbon::parse($onDate));

        return "{$diff->y} ปี {$diff->m} เดือน";
    }

    /** ปิดเลขบัตรประชาชน/เบอร์โทรที่ถูกพิมพ์ปนในช่องข้อความอิสระ */
    public function scrub(?string $text): string
    {
        return (string) preg_replace(
            ['/(?<!\d)\d(?:[- ]?\d){12}(?!\d)/', '/(?<!\d)0[689](?:[- ]?\d){8}(?!\d)/', '/(?<!\d)0[2-7](?:[- ]?\d){7}(?!\d)/'],
            '***',
            trim((string) $text)
        );
    }
}
