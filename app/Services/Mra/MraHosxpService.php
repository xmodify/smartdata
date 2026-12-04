<?php

namespace App\Services\Mra;

use App\Models\MraAudit;
use Illuminate\Support\Facades\DB;

/**
 * อ่านข้อมูลเคสจาก HOSxP (Read-Only) สำหรับระบบ Audit เวชระเบียน
 * ห้าม SELECT cid / เบอร์โทร / ที่อยู่
 */
class MraHosxpService
{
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
                   a.admdate AS los, a.pdx, i.drg, i.adjrw,
                   i.pttype, i.dch_doctor AS doctor_code, d.name AS doctor_name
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

    /**
     * สุ่มเคสที่ยังไม่เคยตรวจ
     */
    public function randomIpd(array $filters, int $n): array
    {
        [$where, $params] = $this->ipdWhere($filters);

        $audited = MraAudit::ipd()->pluck('an')->filter()->unique()->values()->all();
        if ($audited) {
            // แบ่งเป็นก้อนเพื่อไม่ให้ placeholder เยอะเกินไป
            foreach (array_chunk($audited, 1000) as $chunk) {
                $where .= ' AND i.an NOT IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')';
                array_push($params, ...$chunk);
            }
        }

        $rows = $this->db()->select(
            $this->ipdBaseSql() . " WHERE {$where} ORDER BY RAND() LIMIT " . max(1, min($n, 200)),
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

        $summary = $this->db()->selectOne("
            SELECT
                SUM(CASE WHEN diag_text <> '' AND diag_text IS NOT NULL THEN 1 ELSE 0 END) AS summarized,
                SUM(CASE WHEN audit_ok = 'Y' THEN 1 ELSE 0 END) AS audit_ok
            FROM ipt_doctor_diag WHERE an = ?
        ", [$an]);

        $nurseNotes = (int) ($this->db()->selectOne(
            'SELECT COUNT(*) AS c FROM ipd_nurse_note WHERE an = ?', [$an]
        )->c ?? 0);

        $hasPdx = collect($diags)->contains(fn ($d) => (string) $d->diagtype === '1') || !empty($case->pdx);

        $precheck = [
            ['label' => 'แพทย์สรุปชาร์ตแล้ว (ipt_doctor_diag)', 'ok' => (int) ($summary->summarized ?? 0) > 0],
            ['label' => 'มีรหัส Principal diagnosis', 'ok' => $hasPdx],
            ['label' => 'มีบันทึกทางการพยาบาล (' . $nurseNotes . ' รายการ)', 'ok' => $nurseNotes > 0],
            ['label' => 'มีรหัสหัตถการ ICD-9 (' . count($procs) . ' รายการ) — ถ้ามี ควรประเมิน Operative note/Anesthetic', 'ok' => null],
            ['label' => 'HOSxP Audit ผ่านแล้ว (audit_ok)', 'ok' => (int) ($summary->audit_ok ?? 0) > 0],
        ];

        return [
            'case'     => $case,
            'diags'    => $diags,
            'procs'    => $procs,
            'precheck' => $precheck,
        ];
    }

    public function wards(): array
    {
        return $this->db()->select('SELECT ward, name FROM ward ORDER BY name');
    }

    private function markAudited(array $rows): array
    {
        $ans = array_column($rows, 'an');
        $audited = $ans
            ? MraAudit::ipd()->whereIn('an', $ans)->pluck('id', 'an')->all()
            : [];

        foreach ($rows as $r) {
            $r->audit_id = $audited[$r->an] ?? null;
        }

        return $rows;
    }
}
