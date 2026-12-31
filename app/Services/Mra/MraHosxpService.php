<?php

namespace App\Services\Mra;

use App\Models\MraAudit;
use App\Models\MraQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * อ่านข้อมูลเคสจาก HOSxP (Read-Only) สำหรับระบบ Audit เวชระเบียน
 * ห้าม SELECT cid / เบอร์โทร / ที่อยู่
 */
class MraHosxpService
{
    /** จำนวนเคสสูงสุดต่อการสุ่ม/เก็บเข้าคิว 1 ครั้ง */
    public const RANDOM_MAX = 2000;

    private function db()
    {
        return DB::connection('hosxp');
    }

    private function ipdBaseSql(): string
    {
        return "
            SELECT i.an, i.hn,
                   CONCAT(p.pname, p.fname, SPACE(1), p.lname) AS patient_name,
                   i.regdate, i.dchdate, i.ward, w.name AS ward_name,
                   a.admdate AS los, a.pdx, i.drg, ROUND(i.adjrw, 4) AS adjrw,
                   i.pttype, i.dch_doctor AS doctor_code, d.name AS doctor_name,
                   CASE
                       WHEN a.pdx IS NOT NULL AND a.pdx <> '' THEN 'coded'
                       WHEN EXISTS (
                           SELECT 1 FROM ipt_doctor_diag idd
                           WHERE idd.an = i.an
                             AND (idd.audit_ok = 'Y'
                                  OR (idd.audit_diag_text <> '' AND idd.audit_diag_text IS NOT NULL))
                       ) THEN 'wait_coding'
                       WHEN EXISTS (
                           SELECT 1 FROM ipt_doctor_diag idd
                           WHERE idd.an = i.an
                             AND (idd.diag_text <> '' AND idd.diag_text IS NOT NULL)
                       ) THEN 'wait_hosxp_audit'
                       ELSE 'wait_summary'
                   END AS chart_stage
            FROM ipt i
            LEFT JOIN an_stat a ON a.an = i.an
            LEFT JOIN patient p ON p.hn = i.hn
            LEFT JOIN ward w ON w.ward = i.ward
            LEFT JOIN doctor d ON d.code = i.dch_doctor
        ";
    }

    /**
     * สร้างเงื่อนไขค้นหา (เฉพาะเคสที่จำหน่ายแล้ว)
     */
    private function ipdWhere(array $f): array
    {
        $where = ['i.dchdate IS NOT NULL'];
        $params = [];

        if (!empty($f['keyword'])) {
            $where[] = '(i.an = ? OR i.hn = ?)';
            $params[] = trim($f['keyword']);
            $params[] = trim($f['keyword']);
        } else {
            $where[] = 'i.dchdate BETWEEN ? AND ?';
            $params[] = $f['start_date'];
            $params[] = $f['end_date'];

            $hasPdx = "(a.pdx IS NOT NULL AND a.pdx <> '')";
            $noPdx = "(a.pdx IS NULL OR a.pdx = '')";
            $hasAudit = "EXISTS (
                SELECT 1 FROM ipt_doctor_diag idd
                WHERE idd.an = i.an
                  AND (idd.audit_ok = 'Y'
                       OR (idd.audit_diag_text <> '' AND idd.audit_diag_text IS NOT NULL))
            )";
            $hasSummary = "EXISTS (
                SELECT 1 FROM ipt_doctor_diag idd
                WHERE idd.an = i.an
                  AND (idd.diag_text <> '' AND idd.diag_text IS NOT NULL)
            )";

            // 4 ขั้นตอนเรียงลำดับไม่ซ้อนทับกัน: wait_summary → wait_hosxp_audit → wait_coding → coded
            $chartStatus = $f['chart_status'] ?? 'all';
            if ($chartStatus === 'coded') {
                $where[] = $hasPdx;
            } elseif ($chartStatus === 'wait_coding') {
                $where[] = "{$noPdx} AND {$hasAudit}";
            } elseif ($chartStatus === 'wait_hosxp_audit') {
                $where[] = "{$noPdx} AND NOT {$hasAudit} AND {$hasSummary}";
            } elseif ($chartStatus === 'wait_summary') {
                $where[] = "{$noPdx} AND NOT {$hasAudit} AND NOT {$hasSummary}";
            }
        }
        if (!empty($f['ward'])) {
            $where[] = 'i.ward = ?';
            $params[] = $f['ward'];
        }
        if (!empty($f['doctor'])) {
            $where[] = 'i.dch_doctor = ?';
            $params[] = $f['doctor'];
        }
        if (!empty($f['pttype'])) {
            $where[] = 'i.pttype = ?';
            $params[] = $f['pttype'];
        }

        return [implode(' AND ', $where), $params];
    }

    public function searchIpd(array $filters, int $limit = 500): array
    {
        [$where, $params] = $this->ipdWhere($filters);

        $rows = $this->db()->select(
            $this->ipdBaseSql() . " WHERE {$where} ORDER BY i.dchdate DESC, i.an DESC LIMIT " . (int) $limit,
            $params
        );

        return $this->markAudited($rows);
    }

    /** จำนวนเคสจำหน่ายทั้งหมดตามเงื่อนไข (ฐานคิด % การสุ่ม) */
    public function countIpd(array $filters): int
    {
        [$where, $params] = $this->ipdWhere($filters);

        return (int) $this->db()->selectOne("SELECT COUNT(*) AS c FROM ipt i LEFT JOIN an_stat a ON a.an = i.an WHERE {$where}", $params)->c;
    }

    /**
     * สุ่มเคสที่ยังไม่เคยตรวจ
     */
    public function randomIpd(array $filters, int $n): array
    {
        [$where, $params] = $this->ipdWhere($filters);

        $audited = MraAudit::ipd()->pluck('an')->filter()->unique()->values()->all();
        $queued = Schema::hasTable('mra_queue')
            ? MraQueue::ipd()->pending()->pluck('an')->filter()->unique()->values()->all()
            : [];
        $excluded = array_values(array_unique(array_merge($audited, $queued)));
        if ($excluded) {
            // แบ่งเป็นก้อนเพื่อไม่ให้ placeholder เยอะเกินไป
            foreach (array_chunk($excluded, 1000) as $chunk) {
                $where .= ' AND i.an NOT IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')';
                array_push($params, ...$chunk);
            }
        }

        $rows = $this->db()->select(
            $this->ipdBaseSql() . " WHERE {$where} ORDER BY RAND() LIMIT " . max(1, min($n, self::RANDOM_MAX)),
            $params
        );

        return $this->markAudited($rows);
    }

    /**
     * ข้อมูลเคสเต็มสำหรับหน้าแบบประเมิน + Pre-check
     */
    public function getIpdCase(string $an): ?array
    {
        $case = $this->db()->selectOne($this->ipdBaseSql() . ' WHERE i.an = ?', [$an]);
        if (!$case) {
            return null;
        }

        $diags = $this->db()->select("
            SELECT d.icd10, d.diagtype, c.name AS icd_name
            FROM iptdiag d
            LEFT JOIN icd101 c ON c.code = d.icd10
            WHERE d.an = ?
            ORDER BY d.diagtype, d.icd10
        ", [$an]);

        $procs = $this->db()->select("
            SELECT o.icd9, c.name AS icd_name
            FROM iptoprt o
            LEFT JOIN icd9cm1 c ON c.code = o.icd9
            WHERE o.an = ?
        ", [$an]);

        $doctorDiags = $this->db()->select("
            SELECT idd.diagtype, idd.diag_text, idd.diag_datetime,
                   idd.audit_ok, idd.audit_diag_text, idd.audit_diagtype,
                   idd.audit_datetime,
                   d1.name AS doctor_name, d2.name AS audit_doctor_name
            FROM ipt_doctor_diag idd
            LEFT JOIN doctor d1 ON d1.code = idd.doctor_code
            LEFT JOIN doctor d2 ON d2.code = idd.audit_doctor_code
            WHERE idd.an = ?
            ORDER BY COALESCE(NULLIF(idd.audit_diagtype, ''), idd.diagtype), idd.ipt_doctor_diag_id
        ", [$an]);

        $summary = $this->db()->selectOne("
            SELECT
                SUM(CASE WHEN (diag_text <> '' AND diag_text IS NOT NULL) OR (audit_diag_text <> '' AND audit_diag_text IS NOT NULL) THEN 1 ELSE 0 END) AS summarized,
                SUM(CASE WHEN audit_ok = 'Y' OR (audit_diag_text <> '' AND audit_diag_text IS NOT NULL) THEN 1 ELSE 0 END) AS audit_ok
            FROM ipt_doctor_diag WHERE an = ?
        ", [$an]);

        $nurseNotes = (int) ($this->db()->selectOne(
            'SELECT COUNT(*) AS c FROM ipd_nurse_note WHERE an = ?', [$an]
        )->c ?? 0);

        $progressRows = $this->safeCount('SELECT COUNT(*) AS c FROM ipd_doctor_order WHERE an = ?', [$an]);
        $orRows = $this->safeCount('SELECT COUNT(*) AS c FROM operation_room_procedure WHERE an = ?', [$an]);
        $labourRows = $this->safeCount('SELECT COUNT(*) AS c FROM ipt_labour WHERE an = ?', [$an]);
        $rehabRows = $this->safeCount('SELECT COUNT(*) AS c FROM physic_register WHERE an = ?', [$an]);

        $hasPdx = collect($diags)->contains(fn ($d) => (string) $d->diagtype === '1') || !empty($case->pdx);

        $precheck = [
            ['label' => 'แพทย์สรุปชาร์ตแล้ว (ipt_doctor_diag)', 'ok' => (int) ($summary->summarized ?? 0) > 0],
            ['label' => 'มีรหัส Principal diagnosis', 'ok' => $hasPdx],
            ['label' => 'มี Progress note / Order (' . $progressRows . ' รายการ)', 'ok' => $progressRows > 0],
            ['label' => 'มีบันทึกทางการพยาบาล (' . $nurseNotes . ' รายการ)', 'ok' => $nurseNotes > 0],
            ['label' => $orRows > 0
                ? 'มีการผ่าตัดห้อง OR (' . $orRows . ' รายการ) — ควรประเมิน Anesthetic / Operative note'
                : 'ไม่พบประวัติห้องผ่าตัด OR (รหัสหัตถการ ' . count($procs) . ' รายการ) — เรื่อง 8–9 ระบุ NA ได้หากไม่มีผ่าตัด', 'ok' => null],
            ['label' => $labourRows > 0
                ? 'มีบันทึกคลอด (ipt_labour) — ควรประเมิน Labour record'
                : 'ไม่ใช่เคสคลอด — เรื่อง 10 (Labour) ระบุ NA ได้', 'ok' => null],
            ['label' => $rehabRows > 0
                ? 'มีบันทึกกายภาพบำบัด (' . $rehabRows . ' รายการ) — ควรประเมิน Rehabilitation'
                : 'ไม่พบประวัติกายภาพบำบัด — เรื่อง 11 (Rehab) ระบุ NA ได้', 'ok' => null],
            ['label' => 'HOSxP Audit แล้ว (ipt_doctor_diag)', 'ok' => (int) ($summary->audit_ok ?? 0) > 0],
        ];

        return [
            'case'        => $case,
            'diags'       => $diags,
            'procs'       => $procs,
            'doctorDiags' => $doctorDiags,
            'precheck'    => $precheck,
        ];
    }

    /**
     * ดึงสถานะล่าสุดจาก HOSxP แบบ batch (สำหรับแจ้งเตือน/เทียบค่าในหน้ารายการ IPD)
     *
     * @param array<string> $ans
     * @return array<string, object> keyBy an
     */
    public function getIpdLiveStatus(array $ans): array
    {
        $ans = array_values(array_unique(array_filter($ans)));
        if (!$ans) {
            return [];
        }

        $result = [];
        foreach (array_chunk($ans, 500) as $chunk) {
            $ph = implode(',', array_fill(0, count($chunk), '?'));

            $baseRows = $this->db()->select("
                SELECT i.an, a.pdx, i.drg, ROUND(i.adjrw, 4) AS adjrw
                FROM ipt i
                LEFT JOIN an_stat a ON a.an = i.an
                WHERE i.an IN ({$ph})
            ", $chunk);
            foreach ($baseRows as $r) {
                $result[$r->an] = (object) [
                    'an'                   => $r->an,
                    'pdx'                  => $r->pdx ?: null,
                    'drg'                  => $r->drg ?: null,
                    'adjrw'                => $r->adjrw !== null ? (float) $r->adjrw : null,
                    'hosxp_audited'        => false,
                    'hosxp_audit_datetime' => null,
                    'hosxp_audit_doctor'   => null,
                    'hosxp_audit_items'    => 0,
                ];
            }

            $auditRows = $this->db()->select("
                SELECT idd.an, idd.audit_ok, idd.audit_diag_text, idd.audit_datetime,
                       d.name AS audit_doctor_name
                FROM ipt_doctor_diag idd
                LEFT JOIN doctor d ON d.code = idd.audit_doctor_code
                WHERE idd.an IN ({$ph})
                  AND (idd.audit_ok = 'Y' OR (idd.audit_diag_text IS NOT NULL AND idd.audit_diag_text <> ''))
                ORDER BY idd.audit_datetime DESC, idd.ipt_doctor_diag_id DESC
            ", $chunk);

            foreach ($auditRows as $ar) {
                if (!isset($result[$ar->an])) {
                    continue;
                }
                $entry = $result[$ar->an];
                $entry->hosxp_audited = true;
                $entry->hosxp_audit_items++;
                if ($entry->hosxp_audit_datetime === null && !empty($ar->audit_datetime)) {
                    $entry->hosxp_audit_datetime = $ar->audit_datetime;
                }
                if ($entry->hosxp_audit_doctor === null && !empty($ar->audit_doctor_name)) {
                    $entry->hosxp_audit_doctor = $ar->audit_doctor_name;
                }
            }
        }

        return $result;
    }

    /**
     * ข้อมูลคลินิกแบบไม่ระบุตัวตน (De-identified) สำหรับ AI ช่วยประเมิน IPD
     * ครอบคลุม 6 เรื่องหลักที่มีข้อมูลจริงใน HOSxP: DS_DX, DS_OTHER, HISTORY, PE, PROGRESS, NURSE และ CODING
     * ห้ามใส่ชื่อผู้ป่วย / HN / AN / CID / เบอร์โทร / ที่อยู่ / ชื่อแพทย์
     */
    public function getIpdAiContext(string $an): ?array
    {
        $base = $this->db()->selectOne("
            SELECT i.hn, i.vn, i.regdate, i.regtime, i.dchdate, i.dchtime,
                   i.dchtype, dt.name AS dchtype_name,
                   i.dchstts, ds.name AS dchstts_name,
                   i.prediag,
                   a.admdate AS los, a.age_y, p.sex, a.pdx, i.drg, ROUND(i.adjrw, 4) AS adjrw,
                   (i.dch_doctor IS NOT NULL AND i.dch_doctor <> '') AS has_dch_doctor,
                   (i.admdoctor IS NOT NULL AND i.admdoctor <> '') AS has_admdoctor,
                   (p.fname IS NOT NULL AND p.fname <> '' AND p.lname IS NOT NULL AND p.lname <> ''
                    AND p.sex IS NOT NULL AND p.sex <> '' AND p.birthday IS NOT NULL) AS prof_has_basic,
                   (p.cid IS NOT NULL AND p.cid <> '') AS prof_has_cid,
                   (p.addrpart IS NOT NULL AND p.addrpart <> '') AS prof_has_addr,
                   (p.drugallergy IS NOT NULL AND p.drugallergy <> '') AS prof_has_allergy_field
            FROM ipt i
            LEFT JOIN an_stat a ON a.an = i.an
            LEFT JOIN patient p ON p.hn = i.hn
            LEFT JOIN dchtype dt ON dt.dchtype = i.dchtype
            LEFT JOIN dchstts ds ON ds.dchstts = i.dchstts
            WHERE i.an = ?
        ", [$an]);
        if (!$base) {
            return null;
        }

        $doctorDiags = $this->db()->select("
            SELECT diagtype, diag_text, audit_diagtype, audit_diag_text, audit_ok,
                   (doctor_code IS NOT NULL AND doctor_code <> '') AS has_doctor_sign
            FROM ipt_doctor_diag
            WHERE an = ?
            ORDER BY COALESCE(NULLIF(audit_diagtype, ''), diagtype), ipt_doctor_diag_id
        ", [$an]);

        $diags = $this->db()->select("
            SELECT d.icd10, d.diagtype, c.name AS icd_name,
                   (d.staff IS NOT NULL AND d.staff <> '') AS has_coder
            FROM iptdiag d
            LEFT JOIN icd101 c ON c.code = d.icd10
            WHERE d.an = ?
            ORDER BY d.diagtype, d.icd10
        ", [$an]);

        $procs = $this->db()->select("
            SELECT o.icd9, c.name AS icd_name,
                   (o.doctor IS NOT NULL AND o.doctor <> '') AS has_coder
            FROM iptoprt o
            LEFT JOIN icd9cm1 c ON c.code = o.icd9
            WHERE o.an = ?
        ", [$an]);

        // ใบสรุปจำหน่ายเพิ่มเติม (ipt_discharge) + หัตถการห้องผ่าตัด (operation_room_procedure)
        $dischargeInfo = $this->safeSelectOne("
            SELECT discharge_order_status, discharge_note, audit_summary_text,
                   confirm_final_summary, confirm_audit_summary, confirm_coding_summary
            FROM ipt_discharge
            WHERE an = ?
        ", [$an]);

        $orProcs = $this->safeSelect("
            SELECT operation_name, begin_date, begin_time, end_date, end_time, type_procedure
            FROM operation_room_procedure
            WHERE an = ?
            ORDER BY begin_date, begin_time
            LIMIT 10
        ", [$an]);

        // ประวัติและตรวจร่างกายแรกรับจาก opdscreen (ผูกผ่าน ipt.vn) + opd_allergy
        $allergyCount = !empty($base->hn)
            ? $this->safeCount('SELECT COUNT(*) AS c FROM opd_allergy WHERE hn = ?', [$base->hn])
            : 0;
        $screen = !empty($base->vn)
            ? $this->safeSelectOne("
                SELECT cc, hpi, pmh, fh, sh, pe,
                       bps, bpd, pulse, rr, temperature, bw, height,
                       pe_ga, pe_heent, pe_heart, pe_lung, pe_ab, pe_ext, pe_neuro,
                       pe_ga_text, pe_heent_text, pe_heart_text, pe_lung_text, pe_ab_text, pe_ext_text, pe_neuro_text
                FROM opdscreen
                WHERE vn = ?
            ", [$base->vn])
            : null;

        $peParts = [];
        if ($screen) {
            if (!empty(trim((string) ($screen->pe ?? '')))) {
                $peParts[] = mb_substr(trim((string) $screen->pe), 0, 350);
            }
            foreach (['ga', 'heent', 'heart', 'lung', 'ab', 'ext', 'neuro'] as $sys) {
                $flag = $screen->{"pe_{$sys}"} ?? null;
                $txt = trim((string) ($screen->{"pe_{$sys}_text"} ?? ''));
                if ($flag || $txt !== '') {
                    $peParts[] = strtoupper($sys) . ':' . ($txt !== '' ? $txt : $flag);
                }
            }
        }

        // Progress note & Doctor's order (ipd_doctor_order + ipd_doctor_order_summary)
        $progressOrders = $this->safeSelect("
            SELECT order_date, order_time,
                   (doctor_code IS NOT NULL AND doctor_code <> '') AS has_doctor,
                   pn_s, pn_o, pn_a, pn_p, pn_risk, order_type_list_text
            FROM ipd_doctor_order
            WHERE an = ?
            ORDER BY order_date, order_time, ipd_doctor_order_id
            LIMIT 40
        ", [$an]);

        $orderSummaries = $this->safeSelect("
            SELECT order_date,
                   (order_oneday_text IS NOT NULL AND order_oneday_text <> '') AS has_oneday,
                   (order_continue_text IS NOT NULL AND order_continue_text <> '') AS has_continue,
                   total_order_count
            FROM ipd_doctor_order_summary
            WHERE an = ?
            ORDER BY order_date
            LIMIT 20
        ", [$an]);

        $pnDates = [];
        $pnSoapByDate = [];
        $pnAllHaveDatetime = count($progressOrders) > 0;
        $pnAllHaveDoctor = count($progressOrders) > 0;
        $pnSamples = [];
        foreach ($progressOrders as $po) {
            $d = (string) ($po->order_date ?? '');
            $t = (string) ($po->order_time ?? '');
            if ($d === '' || $t === '') {
                $pnAllHaveDatetime = false;
            }
            if (empty($po->has_doctor)) {
                $pnAllHaveDoctor = false;
            }
            $s = trim((string) ($po->pn_s ?? ''));
            $o = trim((string) ($po->pn_o ?? ''));
            $a = trim((string) ($po->pn_a ?? ''));
            $p = trim((string) ($po->pn_p ?? ''));
            $hasAnySoap = ($s !== '' || $o !== '' || $a !== '' || $p !== '');
            if ($d !== '') {
                $pnDates[$d] = true;
                if ($hasAnySoap) {
                    $pnSoapByDate[$d] = [
                        's' => ($pnSoapByDate[$d]['s'] ?? false) || $s !== '',
                        'o' => ($pnSoapByDate[$d]['o'] ?? false) || $o !== '',
                        'a' => ($pnSoapByDate[$d]['a'] ?? false) || $a !== '',
                        'p' => ($pnSoapByDate[$d]['p'] ?? false) || $p !== '',
                    ];
                }
            }
            if ($hasAnySoap && count($pnSamples) < 10) {
                $pnSamples[] = [
                    'date' => $d,
                    'time' => substr($t, 0, 5),
                    'has_doctor' => (bool) $po->has_doctor,
                    's' => mb_substr($s, 0, 140),
                    'o' => mb_substr($o, 0, 140),
                    'a' => mb_substr($a, 0, 140),
                    'p' => mb_substr($p, 0, 140),
                ];
            }
        }

        // ตรวจ 3 วันแรกของการ admit (เกณฑ์ PROGRESS ข้อ 2-3)
        $first3Days = [];
        if (!empty($base->regdate)) {
            $regTs = strtotime((string) $base->regdate);
            $dchTs = !empty($base->dchdate) ? strtotime((string) $base->dchdate) : $regTs;
            for ($i = 0; $i < 3; $i++) {
                $dayTs = $regTs + ($i * 86400);
                if ($dchTs && $dayTs > $dchTs) {
                    break;
                }
                $dayStr = date('Y-m-d', $dayTs);
                $soap = $pnSoapByDate[$dayStr] ?? null;
                $first3Days[$dayStr] = [
                    'has_order' => isset($pnDates[$dayStr]),
                    'soap_fields' => $soap ? implode('', array_keys(array_filter($soap))) : '',
                ];
            }
        }

        // Nurses' note + Nursing diagnosis + Nursing assessment/discharge forms
        $nurseNotes = $this->db()->select("
            SELECT note_date, note_time, note,
                   (staff IS NOT NULL AND staff <> '') AS has_staff
            FROM ipd_nurse_note
            WHERE an = ?
            ORDER BY note_date, note_time
            LIMIT 60
        ", [$an]);

        $nurseDiags = $this->safeSelect("
            SELECT diagnosis_text, target_text, plan_text, evaluation_text, problem_solved
            FROM ipd_nurse_diagnosis
            WHERE an = ?
            ORDER BY diag_start_datetime, ipd_nurse_diagnosis_id
            LIMIT 20
        ", [$an]);

        $nurseForms = $this->safeSelect("
            SELECT assessment_form_id, COUNT(*) AS c
            FROM assessment_head
            WHERE an = ? AND assessment_form_id IN (2, 3)
            GROUP BY assessment_form_id
        ", [$an]);
        $nurseFormMap = [];
        foreach ($nurseForms as $nf) {
            $nurseFormMap[(int) $nf->assessment_form_id] = (int) $nf->c;
        }
        $nursePlanRows = $this->safeCount('SELECT COUNT(*) AS c FROM ipd_do_nurse_plan WHERE an = ?', [$an]);

        $drugs = $this->db()->select("
            SELECT DISTINCT d.name
            FROM opitemrece o
            JOIN drugitems d ON d.icode = o.icode
            WHERE o.an = ?
            LIMIT 20
        ", [$an]);

        $labs = $this->db()->select("
            SELECT li.lab_items_name AS item, lo.lab_order_result AS result, lo.abnormal_result
            FROM lab_head lh
            JOIN lab_order lo ON lo.lab_order_number = lh.lab_order_number
            JOIN lab_items li ON li.lab_items_code = lo.lab_items_code
            WHERE lh.vn = ? AND lo.lab_order_result IS NOT NULL AND lo.lab_order_result <> ''
            ORDER BY (lo.abnormal_result = 'Y') DESC
            LIMIT 20
        ", [$an]);

        // สรุปความต่อเนื่องเวรของ Nurses' note (ดึก 00-07, เช้า 08-15, บ่าย 16-23)
        $shiftsByDate = [];
        $nonEmptyNotes = [];
        $nurseAllHaveDatetime = count($nurseNotes) > 0;
        $nurseAllHaveStaff = count($nurseNotes) > 0;
        foreach ($nurseNotes as $n) {
            $d = (string) ($n->note_date ?? '');
            $t = (string) ($n->note_time ?? '');
            if ($d === '' || $t === '') {
                $nurseAllHaveDatetime = false;
            }
            if (empty($n->has_staff)) {
                $nurseAllHaveStaff = false;
            }
            $h = (int) substr($t ?: '00', 0, 2);
            $shift = $h < 8 ? 'ดึก' : ($h < 16 ? 'เช้า' : 'บ่าย');
            if ($d !== '') {
                $shiftsByDate[$d][$shift] = true;
            }
            $txt = trim((string) ($n->note ?? ''));
            if ($txt !== '' && count($nonEmptyNotes) < 12) {
                $nonEmptyNotes[] = [
                    'date' => $d,
                    'shift' => $shift,
                    'text' => mb_substr($txt, 0, 180),
                ];
            }
        }

        $shiftSummary = [];
        foreach ($shiftsByDate as $d => $shifts) {
            $shiftSummary[] = $d . ': ' . implode('/', array_keys($shifts));
        }

        $nurseDiagSamples = [];
        foreach (array_slice($nurseDiags, 0, 6) as $nd) {
            $nurseDiagSamples[] = [
                'diagnosis' => mb_substr(trim((string) ($nd->diagnosis_text ?? '')), 0, 120),
                'target' => mb_substr(trim((string) ($nd->target_text ?? '')), 0, 100),
                'plan' => mb_substr(trim((string) ($nd->plan_text ?? '')), 0, 120),
                'evaluation' => mb_substr(trim((string) ($nd->evaluation_text ?? '')), 0, 120),
            ];
        }

        return [
            'demographics' => [
                'sex' => (string) $base->sex === '1' ? 'ชาย' : ((string) $base->sex === '2' ? 'หญิง' : 'ไม่ระบุ'),
                'age_y' => $base->age_y !== null ? (int) $base->age_y : null,
                'los_days' => $base->los !== null ? (int) $base->los : null,
                'regdate' => $base->regdate,
                'regtime' => $base->regtime,
                'dchdate' => $base->dchdate,
                'dchtime' => $base->dchtime,
                'dchtype' => $base->dchtype_name ?: $base->dchtype,
                'dchstts' => $base->dchstts_name ?: $base->dchstts,
                'is_dead' => in_array((string) $base->dchtype, ['08', '09', '8', '9'], true),
                'has_dch_doctor' => (bool) $base->has_dch_doctor,
                'has_admit_doctor' => (bool) $base->has_admdoctor,
                'drg' => $base->drg,
                'adjrw' => $base->adjrw !== null ? (float) $base->adjrw : null,
            ],
            'profile_checks' => [
                'has_name_sex_dob' => (bool) $base->prof_has_basic,
                'has_cid' => (bool) $base->prof_has_cid,
                'has_address' => (bool) $base->prof_has_addr,
                'has_admit_datetime' => !empty($base->regdate) && !empty($base->regtime),
                'has_discharge_datetime' => !empty($base->dchdate) && !empty($base->dchtime),
                'has_los' => $base->los !== null,
                'has_dx_coder' => collect($diags)->contains(fn ($d) => !empty($d->has_coder)),
                'has_proc_coder' => count($procs) === 0 || collect($procs)->contains(fn ($p) => !empty($p->has_coder)),
                'proc_count' => count($procs),
            ],
            'discharge_summary' => $dischargeInfo ? [
                'order_status' => $dischargeInfo->discharge_order_status,
                'discharge_note' => mb_substr(trim((string) ($dischargeInfo->discharge_note ?? '')), 0, 300),
                'audit_summary_text' => mb_substr(trim((string) ($dischargeInfo->audit_summary_text ?? '')), 0, 300),
                'confirm_final_summary' => $dischargeInfo->confirm_final_summary === 'Y',
                'confirm_audit_summary' => $dischargeInfo->confirm_audit_summary === 'Y',
            ] : null,
            'or_procedures' => array_map(fn ($o) => [
                'name' => mb_substr(trim((string) ($o->operation_name ?? '')), 0, 120),
                'begin' => trim(($o->begin_date ?? '') . ' ' . ($o->begin_time ?? '')),
                'end' => trim(($o->end_date ?? '') . ' ' . ($o->end_time ?? '')),
                'type' => $o->type_procedure,
            ], $orProcs),
            'doctor_diags' => array_map(fn ($r) => [
                'diagtype' => $r->diagtype,
                'diag_text' => $r->diag_text,
                'audit_diagtype' => $r->audit_diagtype,
                'audit_diag_text' => $r->audit_diag_text,
                'audit_ok' => $r->audit_ok,
                'has_doctor_sign' => (bool) $r->has_doctor_sign,
            ], $doctorDiags),
            'admission_screen' => [
                'prediag' => mb_substr(trim((string) ($base->prediag ?? '')), 0, 220),
                'has_allergy_record' => (bool) $base->prof_has_allergy_field || $allergyCount > 0,
                'cc' => $screen ? mb_substr(trim((string) ($screen->cc ?? '')), 0, 300) : '',
                'hpi' => $screen ? mb_substr(trim((string) ($screen->hpi ?? '')), 0, 350) : '',
                'pmh' => $screen ? mb_substr(trim((string) ($screen->pmh ?? '')), 0, 220) : '',
                'fh' => $screen ? mb_substr(trim((string) ($screen->fh ?? '')), 0, 160) : '',
                'sh' => $screen ? mb_substr(trim((string) ($screen->sh ?? '')), 0, 160) : '',
                'pe_summary' => implode(' | ', $peParts),
                'vitals' => $screen ? [
                    'bps' => $screen->bps,
                    'bpd' => $screen->bpd,
                    'pulse' => $screen->pulse,
                    'rr' => $screen->rr,
                    'temperature' => $screen->temperature,
                    'bw' => $screen->bw,
                    'height' => $screen->height,
                ] : null,
            ],
            'progress_note_summary' => [
                'total_order_rows' => count($progressOrders),
                'days_with_orders' => count($pnDates),
                'days_with_soap' => count($pnSoapByDate),
                'all_have_datetime' => $pnAllHaveDatetime,
                'all_have_doctor' => $pnAllHaveDoctor,
                'first_3_days' => $first3Days,
                'order_summary_days' => count($orderSummaries),
                'days_with_oneday_order' => count(array_filter($orderSummaries, fn ($x) => !empty($x->has_oneday))),
                'days_with_continue_order' => count(array_filter($orderSummaries, fn ($x) => !empty($x->has_continue))),
                'sample_soap_notes' => $pnSamples,
            ],
            'coded_diags' => array_map(fn ($d) => [
                'code_type' => (string) $d->diagtype === '1' ? 'pdx' : 'sdx',
                'diagtype' => $d->diagtype,
                'code' => $d->icd10,
                'name' => $d->icd_name,
            ], $diags),
            'coded_procs' => array_map(fn ($p) => [
                'code_type' => 'proc',
                'code' => $p->icd9,
                'name' => $p->icd_name,
            ], $procs),
            'nurse_note_summary' => [
                'total_rows' => count($nurseNotes),
                'non_empty_rows' => count($nonEmptyNotes),
                'days_covered' => count($shiftsByDate),
                'all_have_datetime' => $nurseAllHaveDatetime,
                'all_have_staff' => $nurseAllHaveStaff,
                'shifts_by_date' => array_slice($shiftSummary, 0, 15),
                'sample_notes' => $nonEmptyNotes,
            ],
            'nurse_diagnoses' => [
                'total_rows' => count($nurseDiags),
                'has_target' => collect($nurseDiags)->contains(fn ($x) => trim((string) ($x->target_text ?? '')) !== ''),
                'has_plan' => collect($nurseDiags)->contains(fn ($x) => trim((string) ($x->plan_text ?? '')) !== ''),
                'has_evaluation' => collect($nurseDiags)->contains(fn ($x) => trim((string) ($x->evaluation_text ?? '')) !== ''),
                'samples' => $nurseDiagSamples,
            ],
            'nursing_forms' => [
                'has_nursing_assessment_form' => ($nurseFormMap[3] ?? 0) > 0,
                'has_nursing_discharge_summary' => ($nurseFormMap[2] ?? 0) > 0,
                'nurse_plan_rows' => $nursePlanRows,
            ],
            'drugs' => array_column($drugs, 'name'),
            'labs' => array_map(fn ($l) => [
                'item' => $l->item,
                'result' => $l->result,
                'abnormal' => $l->abnormal_result === 'Y',
            ], $labs),
        ];
    }

    private function safeCount(string $sql, array $params = []): int
    {
        try {
            return (int) ($this->db()->selectOne($sql, $params)->c ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function safeSelectOne(string $sql, array $params = []): ?object
    {
        try {
            return $this->db()->selectOne($sql, $params);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function safeSelect(string $sql, array $params = []): array
    {
        try {
            return $this->db()->select($sql, $params);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * ข้อมูลคลินิกแบบไม่ระบุตัวตน (De-identified) สำหรับ AI ช่วยประเมิน OPD (PROFILE, HISTORY, PE_DX, TX_INV, CODING)
     * ส่งเฉพาะ boolean ความครบถ้วนของ Profile และข้อความคลินิก — ห้ามส่งชื่อ/HN/VN/CID/เบอร์/ที่อยู่
     */
    public function getOpdAiContext(string $vn): ?array
    {
        $base = $this->db()->selectOne("
            SELECT o.hn, o.vstdate, o.vsttime, o.an,
                   k.department AS dep_name,
                   vs.age_y, vs.pdx, p.sex,
                   (COALESCE(NULLIF(vs.dx_doctor, ''), o.doctor) IS NOT NULL
                    AND COALESCE(NULLIF(vs.dx_doctor, ''), o.doctor) <> '') AS has_doctor,
                   (er.vn IS NOT NULL) AS is_er,
                   -- ตรวจความครบถ้วนของ Patient's Profile เป็น boolean เท่านั้น (ไม่ส่ง PII)
                   (p.fname IS NOT NULL AND p.fname <> '' AND p.lname IS NOT NULL AND p.lname <> ''
                    AND p.sex IS NOT NULL AND p.sex <> '' AND p.birthday IS NOT NULL) AS prof_has_basic,
                   ((p.cid IS NOT NULL AND p.cid <> '') AND (p.addrpart IS NOT NULL AND p.addrpart <> '')) AS prof_has_addr_cid,
                   (p.informname IS NOT NULL AND p.informname <> ''
                    AND p.informrelation IS NOT NULL AND p.informrelation <> '') AS prof_has_contact,
                   (p.drugallergy IS NOT NULL AND p.drugallergy <> '') AS prof_has_allergy_field,
                   (p.bloodgrp IS NOT NULL AND p.bloodgrp <> '') AS prof_has_bloodgrp,
                   (p.fname IS NOT NULL AND p.fname <> '' AND p.lname IS NOT NULL AND p.lname <> ''
                    AND o.hn IS NOT NULL AND o.hn <> '') AS prof_has_name_hn
            FROM ovst o
            LEFT JOIN vn_stat vs ON vs.vn = o.vn
            LEFT JOIN patient p ON p.hn = o.hn
            LEFT JOIN kskdepartment k ON k.depcode = o.main_dep
            LEFT JOIN er_regist er ON er.vn = o.vn
            WHERE o.vn = ?
        ", [$vn]);
        if (!$base) {
            return null;
        }

        $allergyCount = (int) ($this->db()->selectOne(
            'SELECT COUNT(*) AS c FROM opd_allergy WHERE hn = ?', [$base->hn]
        )->c ?? 0);

        $screen = $this->db()->selectOne("
            SELECT vstdate, vsttime, cc, hpi, pmh, fh, sh, pe,
                   bps, bpd, pulse, rr, temperature, bw, height,
                   pe_ga, pe_heent, pe_heart, pe_lung, pe_ab, pe_ext, pe_neuro,
                   pe_ga_text, pe_heent_text, pe_heart_text, pe_lung_text, pe_ab_text, pe_ext_text, pe_neuro_text,
                   smoking_type_id, drinking_type_id, menstrual_cycle_type_id,
                   vaccine_screen_type_id, development_screen_type_id
            FROM opdscreen
            WHERE vn = ?
        ", [$vn]);

        $caseData = $this->getOpdCase($vn);

        $drugs = $this->db()->select("
            SELECT d.name, d.strength, o.qty, CONCAT_WS(' ', du.name1, du.name2, du.name3) AS usage_text
            FROM opitemrece o
            JOIN drugitems d ON d.icode = o.icode
            LEFT JOIN drugusage du ON du.drugusage = o.drugusage
            WHERE o.vn = ?
            LIMIT 15
        ", [$vn]);

        $labSummary = $this->db()->selectOne("
            SELECT COUNT(DISTINCT lh.lab_order_number) AS order_count,
                   SUM(CASE WHEN lo.lab_order_result IS NOT NULL AND lo.lab_order_result <> '' THEN 1 ELSE 0 END) AS result_count
            FROM lab_head lh
            LEFT JOIN lab_order lo ON lo.lab_order_number = lh.lab_order_number
            WHERE lh.vn = ?
        ", [$vn]);

        $xrayCount = (int) ($this->db()->selectOne(
            'SELECT COUNT(*) AS c FROM xray_report WHERE vn = ?', [$vn]
        )->c ?? 0);

        $peParts = [];
        if ($screen) {
            if (!empty(trim((string) $screen->pe))) {
                $peParts[] = mb_substr(trim((string) $screen->pe), 0, 300);
            }
            foreach (['ga', 'heent', 'heart', 'lung', 'ab', 'ext', 'neuro'] as $sys) {
                $flag = $screen->{"pe_{$sys}"} ?? null;
                $txt = trim((string) ($screen->{"pe_{$sys}_text"} ?? ''));
                if ($flag || $txt !== '') {
                    $peParts[] = strtoupper($sys) . ':' . ($txt !== '' ? $txt : $flag);
                }
            }
        }

        return [
            'demographics' => [
                'sex' => (string) $base->sex === '1' ? 'ชาย' : ((string) $base->sex === '2' ? 'หญิง' : 'ไม่ระบุ'),
                'age_y' => $base->age_y !== null ? (int) $base->age_y : null,
                'dep_name' => $base->dep_name,
                'is_er' => (bool) $base->is_er,
                'is_admitted' => !empty($base->an),
                'has_doctor' => (bool) $base->has_doctor,
                'has_visit_datetime' => !empty($base->vstdate) && !empty($base->vsttime),
                'chronic_clinics' => array_column($caseData['clinics'] ?? [], 'name'),
            ],
            'profile_checks' => [
                'has_name_sex_hn_dob' => (bool) $base->prof_has_basic,
                'has_address_and_cid' => (bool) $base->prof_has_addr_cid,
                'has_emergency_contact' => (bool) $base->prof_has_contact,
                'has_allergy_record' => (bool) $base->prof_has_allergy_field || $allergyCount > 0,
                'has_bloodgrp' => (bool) $base->prof_has_bloodgrp,
                'has_date_and_recorder' => !empty($base->vstdate) && (bool) $base->has_doctor,
                'opd_card_has_name_hn_every_page' => (bool) $base->prof_has_name_hn,
            ],
            'opdscreen' => $screen ? [
                'cc' => mb_substr((string) ($screen->cc ?? ''), 0, 300),
                'hpi' => mb_substr((string) ($screen->hpi ?? ''), 0, 400),
                'pmh' => mb_substr((string) ($screen->pmh ?? ''), 0, 200),
                'fh' => mb_substr((string) ($screen->fh ?? ''), 0, 200),
                'sh' => mb_substr((string) ($screen->sh ?? ''), 0, 200),
                'pe_summary' => implode(' | ', $peParts),
                'vitals' => [
                    'bps' => $screen->bps,
                    'bpd' => $screen->bpd,
                    'pulse' => $screen->pulse,
                    'rr' => $screen->rr,
                    'temperature' => $screen->temperature,
                    'bw' => $screen->bw,
                    'height' => $screen->height,
                ],
                'has_smoking_or_drinking_screen' => !empty($screen->smoking_type_id) || !empty($screen->drinking_type_id),
                'has_menstrual_screen' => !empty($screen->menstrual_cycle_type_id),
                'has_vaccine_or_dev_screen' => !empty($screen->vaccine_screen_type_id) || !empty($screen->development_screen_type_id),
            ] : null,
            'coded_diags' => array_map(fn ($d) => [
                'code_type' => (string) $d->diagtype === '1' ? 'pdx' : 'sdx',
                'diagtype' => $d->diagtype,
                'code' => $d->icd10,
                'name' => $d->icd_name,
            ], $caseData['diags'] ?? []),
            'coded_procs' => array_map(fn ($p) => [
                'code_type' => 'proc',
                'code' => $p->icd9,
                'name' => $p->icd_name,
            ], $caseData['procs'] ?? []),
            'treatment' => [
                'drug_count' => count($drugs),
                'drugs' => array_map(fn ($d) => trim("{$d->name} {$d->strength} qty={$d->qty} ({$d->usage_text})"), $drugs),
                'lab_orders' => (int) ($labSummary->order_count ?? 0),
                'lab_results' => (int) ($labSummary->result_count ?? 0),
                'xray_reports' => $xrayCount,
                'followup_appointments' => count($caseData['oapps'] ?? []),
            ],
        ];
    }

    public function wards(): array
    {
        return $this->db()->select('SELECT ward, name FROM ward ORDER BY name');
    }

    public function departments(): array
    {
        return $this->db()->select("
            SELECT depcode, department AS name
            FROM kskdepartment
            WHERE department_active = 'Y' OR department_active IS NULL
            ORDER BY department
        ");
    }

    // ─── OPD / ER (ผู้ป่วยนอก / ฉุกเฉิน) ─────────────────────────────

    private function opdBaseSql(): string
    {
        return "
            SELECT o.vn, o.hn,
                   CONCAT(p.pname, p.fname, SPACE(1), p.lname) AS patient_name,
                   o.vstdate AS regdate, o.vsttime,
                   o.main_dep AS ward, k.department AS ward_name,
                   COALESCE(NULLIF(vs.dx_doctor, ''), o.doctor) AS doctor_code,
                   d.name AS doctor_name,
                   vs.pdx, o.pttype, pt.name AS pttype_name,
                   o.an, vs.age_y,
                   CASE WHEN er.vn IS NOT NULL THEN 1 ELSE 0 END AS is_er,
                   EXISTS (SELECT 1 FROM opdscreen_audit osa WHERE osa.vn = o.vn) AS is_hosxp_audited
            FROM ovst o
            LEFT JOIN vn_stat vs ON vs.vn = o.vn
            LEFT JOIN patient p ON p.hn = o.hn
            LEFT JOIN kskdepartment k ON k.depcode = o.main_dep
            LEFT JOIN doctor d ON d.code = COALESCE(NULLIF(vs.dx_doctor, ''), o.doctor)
            LEFT JOIN pttype pt ON pt.pttype = o.pttype
            LEFT JOIN er_regist er ON er.vn = o.vn
        ";
    }

    private function opdWhere(array $f): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($f['keyword'])) {
            $where[] = '(o.vn = ? OR o.hn = ?)';
            $params[] = trim($f['keyword']);
            $params[] = trim($f['keyword']);
        } else {
            $where[] = 'o.vstdate BETWEEN ? AND ?';
            $params[] = $f['start_date'];
            $params[] = $f['end_date'];
        }
        if (!empty($f['depcode'])) {
            $where[] = 'o.main_dep = ?';
            $params[] = $f['depcode'];
        }
        if (!empty($f['er_only'])) {
            $where[] = 'EXISTS (SELECT 1 FROM er_regist er2 WHERE er2.vn = o.vn)';
        }
        if (!empty($f['chronic_only'])) {
            $where[] = 'EXISTS (SELECT 1 FROM clinicmember cm WHERE cm.hn = o.hn)';
        }
        if (!empty($f['hosxp_audited_only'])) {
            $where[] = 'EXISTS (SELECT 1 FROM opdscreen_audit osa WHERE osa.vn = o.vn)';
        }
        if (!empty($f['doctor'])) {
            $where[] = 'o.doctor = ?';
            $params[] = $f['doctor'];
        }
        if (!empty($f['pttype'])) {
            $where[] = 'o.pttype = ?';
            $params[] = $f['pttype'];
        }

        return [implode(' AND ', $where), $params];
    }

    public function searchOpd(array $filters, int $limit = 500): array
    {
        [$where, $params] = $this->opdWhere($filters);

        $rows = $this->db()->select(
            $this->opdBaseSql() . " WHERE {$where} ORDER BY o.vstdate DESC, o.vn DESC LIMIT " . (int) $limit,
            $params
        );

        return $this->markAuditedOpd($rows);
    }

    /** จำนวน visit ทั้งหมดตามเงื่อนไข (ฐานคิด % การสุ่ม) */
    public function countOpd(array $filters): int
    {
        [$where, $params] = $this->opdWhere($filters);

        return (int) $this->db()->selectOne("SELECT COUNT(*) AS c FROM ovst o WHERE {$where}", $params)->c;
    }

    /**
     * สุ่มเคสผู้ป่วยนอกที่ยังไม่เคยตรวจ (สุ่ม VN จาก ovst ก่อนแล้วค่อยดึงรายละเอียดเพื่อความเร็ว)
     */
    public function randomOpd(array $filters, int $n): array
    {
        [$where, $params] = $this->opdWhere($filters);

        $audited = MraAudit::opd()->pluck('vn')->filter()->unique()->values()->all();
        $queued = Schema::hasTable('mra_queue')
            ? MraQueue::opd()->pending()->pluck('vn')->filter()->unique()->values()->all()
            : [];
        $excluded = array_values(array_unique(array_merge($audited, $queued)));
        if ($excluded) {
            foreach (array_chunk($excluded, 1000) as $chunk) {
                $where .= ' AND o.vn NOT IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')';
                array_push($params, ...$chunk);
            }
        }

        $limit = max(1, min($n, self::RANDOM_MAX));
        $vns = array_column(
            $this->db()->select("SELECT o.vn FROM ovst o WHERE {$where} ORDER BY RAND() LIMIT {$limit}", $params),
            'vn'
        );

        if (!$vns) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($vns), '?'));
        $rows = $this->db()->select($this->opdBaseSql() . " WHERE o.vn IN ({$placeholders})", $vns);

        // คงลำดับตามที่สุ่มได้
        $byVn = [];
        foreach ($rows as $r) {
            $byVn[$r->vn] = $r;
        }
        $ordered = [];
        foreach ($vns as $vn) {
            if (isset($byVn[$vn])) {
                $ordered[] = $byVn[$vn];
            }
        }

        return $this->markAuditedOpd($ordered);
    }

    /**
     * ข้อมูลเคส OPD เต็มสำหรับหน้าแบบประเมิน + Pre-check อัตโนมัติ
     */
    public function getOpdCase(string $vn): ?array
    {
        $case = $this->db()->selectOne($this->opdBaseSql() . ' WHERE o.vn = ?', [$vn]);
        if (!$case) {
            return null;
        }

        $rawDiags = $this->db()->select("
            SELECT d.icd10, d.diagtype, c.name AS icd_name
            FROM ovstdiag d
            LEFT JOIN icd101 c ON c.code = d.icd10
            WHERE d.vn = ?
            ORDER BY d.diagtype, d.icd10
        ", [$vn]);

        // แยก ICD-10 (ขึ้นต้นตัวอักษร) ออกจากรหัสหัตถการ ICD-9 ที่บางครั้งถูกบันทึกใน ovstdiag
        $diags = [];
        $procMap = [];
        foreach ($rawDiags as $d) {
            $code = trim((string) $d->icd10);
            if ($code !== '' && preg_match('/^[0-9]/', $code)) {
                $procMap[$code] = (object) ['icd9' => $code, 'icd_name' => $d->icd_name];
            } else {
                $diags[] = $d;
            }
        }

        $docOps = $this->db()->select("
            SELECT o.icd9, c.name AS icd_name
            FROM doctor_operation o
            LEFT JOIN icd9cm1 c ON c.code = o.icd9
            WHERE o.vn = ? AND o.icd9 IS NOT NULL AND o.icd9 <> ''
        ", [$vn]);

        $erOps = $this->db()->select("
            SELECT e.icd9cm AS icd9, c.name AS icd_name
            FROM er_regist_oper r
            JOIN er_oper_code e ON e.er_oper_code = r.er_oper_code
            LEFT JOIN icd9cm1 c ON c.code = e.icd9cm
            WHERE r.vn = ? AND e.icd9cm IS NOT NULL AND e.icd9cm <> ''
        ", [$vn]);

        foreach (array_merge($docOps, $erOps) as $p) {
            $code = trim((string) $p->icd9);
            if ($code !== '') {
                $procMap[$code] = (object) ['icd9' => $code, 'icd_name' => $p->icd_name];
            }
        }

        // เติมชื่อ ICD-9 สำหรับรหัสที่มาจาก ovstdiag และยังไม่มีชื่อ
        $missingNames = array_keys(array_filter($procMap, fn ($p) => empty($p->icd_name)));
        if ($missingNames) {
            $ph = implode(',', array_fill(0, count($missingNames), '?'));
            foreach ($this->db()->select("SELECT code, name FROM icd9cm1 WHERE code IN ({$ph})", $missingNames) as $row) {
                if (isset($procMap[$row->code])) {
                    $procMap[$row->code]->icd_name = $row->name;
                }
            }
        }
        $procs = array_values($procMap);

        $screen = $this->db()->selectOne("
            SELECT cc, hpi, pe, bps, bpd, pulse, rr, temperature, bw, height,
                   pe_ga, pe_heent, pe_heart, pe_lung, pe_ab, pe_ext, pe_neuro
            FROM opdscreen
            WHERE vn = ?
        ", [$vn]);

        $clinics = $this->db()->select("
            SELECT c.clinic, c.name
            FROM clinicmember cm
            JOIN clinic c ON c.clinic = cm.clinic
            WHERE cm.hn = ?
            ORDER BY c.name
        ", [$case->hn]);

        $oapps = $this->db()->select("
            SELECT nextdate, app_cause
            FROM oapp
            WHERE vn = ?
            ORDER BY nextdate
            LIMIT 3
        ", [$vn]);

        $hosxpAudits = $this->db()->select("
            SELECT osa.opdscreen_audit_id, osa.doctor_code, d.name AS doctor_name
            FROM opdscreen_audit osa
            LEFT JOIN doctor d ON d.code = osa.doctor_code
            WHERE osa.vn = ?
            ORDER BY osa.opdscreen_audit_id DESC
        ", [$vn]);

        $hasCc = !empty(trim((string) ($screen->cc ?? '')));
        $hasVitals = $screen
            && (float) ($screen->bps ?? 0) > 0
            && (float) ($screen->bpd ?? 0) > 0
            && (float) ($screen->pulse ?? 0) > 0
            && (float) ($screen->rr ?? 0) > 0
            && (float) ($screen->temperature ?? 0) > 0
            && (float) ($screen->bw ?? 0) > 0;
        $hasPe = $screen && (
            !empty(trim((string) ($screen->pe ?? '')))
            || collect(['pe_ga', 'pe_heent', 'pe_heart', 'pe_lung', 'pe_ab', 'pe_ext', 'pe_neuro'])
                ->contains(fn ($col) => !empty($screen->{$col}))
        );
        $hasPdx = collect($diags)->contains(fn ($d) => (string) $d->diagtype === '1') || !empty($case->pdx);

        $precheck = [
            ['label' => 'มีบันทึกอาการสำคัญ CC (opdscreen)', 'ok' => $hasCc],
            ['label' => 'มีสัญญาณชีพครบ BP / Pulse / RR / Temp / น้ำหนัก', 'ok' => $hasVitals],
            ['label' => 'มีบันทึกตรวจร่างกาย PE (opdscreen)', 'ok' => $hasPe],
            ['label' => 'มีรหัส Principal diagnosis', 'ok' => $hasPdx],
            ['label' => 'มีรหัสหัตถการ ICD-9 (' . count($procs) . ' รายการ) — ถ้ามีหัตถการ OR ควรประเมิน Operative note / Informed consent', 'ok' => null],
            [
                'label' => $clinics
                    ? 'สมาชิกคลินิกเรื้อรัง: ' . implode(', ', array_column($clinics, 'name')) . ' (พิจารณาประเมินแบบ Chronic case)'
                    : 'ไม่ได้ขึ้นทะเบียนคลินิกเรื้อรัง',
                'ok' => null,
            ],
            [
                'label' => $oapps
                    ? 'มีการนัดติดตามครั้งถัดไป (' . count($oapps) . ' รายการ)'
                    : 'ไม่มีการนัดตรวจในระบบ (oapp)',
                'ok' => null,
            ],
            [
                'label' => $hosxpAudits
                    ? 'HOSxP Audit แล้ว (opdscreen_audit โดย ' . ($hosxpAudits[0]->doctor_name ?: $hosxpAudits[0]->doctor_code) . ')'
                    : 'ยังไม่มีบันทึก Audit ใน HOSxP (opdscreen_audit)',
                'ok' => !empty($hosxpAudits),
            ],
        ];

        return [
            'case'        => $case,
            'diags'       => $diags,
            'procs'       => $procs,
            'screen'      => $screen,
            'clinics'     => $clinics,
            'oapps'       => $oapps,
            'hosxpAudits' => $hosxpAudits,
            'precheck'    => $precheck,
        ];
    }

    /**
     * ดึงสถานะล่าสุดจาก HOSxP แบบ batch (สำหรับแจ้งเตือน/เทียบค่าในหน้ารายการ OPD)
     *
     * @param array<string> $vns
     * @return array<string, object> keyBy vn
     */
    public function getOpdLiveStatus(array $vns): array
    {
        $vns = array_values(array_unique(array_filter($vns)));
        if (!$vns) {
            return [];
        }

        $result = [];
        foreach (array_chunk($vns, 500) as $chunk) {
            $ph = implode(',', array_fill(0, count($chunk), '?'));

            $baseRows = $this->db()->select("
                SELECT o.vn, vs.pdx
                FROM ovst o
                LEFT JOIN vn_stat vs ON vs.vn = o.vn
                WHERE o.vn IN ({$ph})
            ", $chunk);
            foreach ($baseRows as $r) {
                $result[$r->vn] = (object) [
                    'vn'                 => $r->vn,
                    'pdx'                => $r->pdx ?: null,
                    'hosxp_audited'      => false,
                    'hosxp_audit_doctor' => null,
                ];
            }

            $auditRows = $this->db()->select("
                SELECT osa.vn, osa.doctor_code, d.name AS doctor_name
                FROM opdscreen_audit osa
                LEFT JOIN doctor d ON d.code = osa.doctor_code
                WHERE osa.vn IN ({$ph})
                ORDER BY osa.opdscreen_audit_id DESC
            ", $chunk);
            foreach ($auditRows as $ar) {
                if (!isset($result[$ar->vn])) {
                    continue;
                }
                $entry = $result[$ar->vn];
                $entry->hosxp_audited = true;
                if ($entry->hosxp_audit_doctor === null) {
                    $entry->hosxp_audit_doctor = $ar->doctor_name ?: $ar->doctor_code;
                }
            }
        }

        return $result;
    }

    private function markAudited(array $rows): array
    {
        $ans = array_column($rows, 'an');
        $audited = $ans
            ? MraAudit::ipd()->whereIn('an', $ans)->pluck('id', 'an')->all()
            : [];
        $queued = ($ans && Schema::hasTable('mra_queue'))
            ? MraQueue::ipd()->whereIn('an', $ans)->pluck('id', 'an')->all()
            : [];

        foreach ($rows as $r) {
            $r->audit_id = $audited[$r->an] ?? null;
            $r->queue_id = $queued[$r->an] ?? null;
        }

        return $rows;
    }

    private function markAuditedOpd(array $rows): array
    {
        $vns = array_column($rows, 'vn');
        $audited = $vns
            ? MraAudit::opd()->whereIn('vn', $vns)->pluck('id', 'vn')->all()
            : [];
        $queued = ($vns && Schema::hasTable('mra_queue'))
            ? MraQueue::opd()->whereIn('vn', $vns)->pluck('id', 'vn')->all()
            : [];

        foreach ($rows as $r) {
            $r->audit_id = $audited[$r->vn] ?? null;
            $r->queue_id = $queued[$r->vn] ?? null;
        }

        return $rows;
    }
}
