<?php

namespace App\Http\Controllers\Hosxp;

use App\Http\Controllers\Controller;
use App\Models\KpiStrategyLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * รายงานตัวชี้วัดยุทธศาสตร์ รพ. 2570–2574 ดึงข้อมูลสดจาก HOSxP (Read-Only)
 * แสดงผล 3 ชั้นมาตรฐาน: การ์ดสรุป (A/B/ผล/กลุ่มเสี่ยง) → กราฟแนวโน้ม+แยกกลุ่ม → ตารางรายชื่อ DataTables + Excel
 */
class StrategicKpiReportController extends Controller
{
    private const THAI_MONTHS = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

    // =========================================================================
    // 1. งานคลินิกโรคเรื้อรัง (NCD)
    // =========================================================================

    /** SP1.2.01 ★ เข็มมุ่ง 2570: เบาหวานคุมน้ำตาลได้ดี HbA1c < 7% (> 45%) */
    public function ncdDmHba1c(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                t.hn,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, t.order_date) AS age_y,
                COALESCE(NULLIF(v.village_name, ''), 'ไม่ระบุหมู่บ้าน') AS area_name,
                t.order_date,
                t.hba1c_val
            FROM (
                SELECT
                    h.hn,
                    h.order_date,
                    CAST(o.lab_order_result AS DECIMAL(8,2)) AS hba1c_val,
                    ROW_NUMBER() OVER (PARTITION BY h.hn ORDER BY h.order_date DESC, h.lab_order_number DESC) AS rn
                FROM lab_head h
                INNER JOIN lab_order o ON o.lab_order_number = h.lab_order_number
                INNER JOIN clinicmember cm ON cm.hn = h.hn AND cm.clinic = '001'
                WHERE h.order_date BETWEEN ? AND ?
                  AND o.lab_items_code IN (39, 954)
                  AND o.lab_order_result REGEXP '^[0-9]+(\\.[0-9]+)?$'
                  AND CAST(o.lab_order_result AS DECIMAL(8,2)) BETWEEN 3 AND 25
            ) t
            INNER JOIN patient p ON p.hn = t.hn
            LEFT JOIN person ps ON ps.patient_hn = t.hn
            LEFT JOIN village v ON v.village_id = ps.village_id
            WHERE t.rn = 1
            ORDER BY t.hba1c_val DESC, t.order_date DESC
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $pass = 0;
        $risk = 0;
        $byMonth = [];
        $byArea = [];
        $rows = [];

        foreach ($raw as $r) {
            $val = (float) $r->hba1c_val;
            $ok = $val < 7.0;
            $ok ? $pass++ : $risk++;

            $ym = substr((string) $r->order_date, 0, 7);
            $byMonth[$ym] ??= ['a' => 0, 'b' => 0];
            $byMonth[$ym]['b']++;
            if ($ok) $byMonth[$ym]['a']++;

            if (!$ok) {
                $byArea[$r->area_name] = ($byArea[$r->area_name] ?? 0) + 1;
            }

            if (count($rows) < 2000) {
                $rows[] = [
                    'hn' => $r->hn,
                    'ptname' => trim($r->ptname),
                    'age_y' => $r->age_y,
                    'area_name' => $r->area_name,
                    'order_date' => $r->order_date,
                    'hba1c_val' => $val,
                    'status' => $ok ? 'คุมได้ (< 7%)' : 'คุมไม่ได้ (≥ 7%)',
                    'status_class' => $ok ? 'text-bg-success' : 'text-bg-danger',
                    'is_risk' => !$ok,
                ];
            }
        }

        $pct = $total > 0 ? round($pass / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyRateSeries($byMonth);
        arsort($byArea);
        $topArea = array_slice($byArea, 0, 10, true);

        return $this->renderReport($d, [
            'spCode' => 'SP1.2.01',
            'spColor' => '#23845e',
            'isFocus' => true,
            'accent' => '#e11d48',
            'icon' => 'fas fa-droplet',
            'backRoute' => 'hosxp.ncd.index',
            'title' => 'เบาหวานควบคุมระดับน้ำตาลได้ดี (HbA1c < 7%)',
            'subtitle' => 'คลินิกเบาหวาน (001) · ใช้ผล HbA1c ล่าสุดรายคน (รวม Lab ใน รพ. รหัส 39 และ Lab Anywhere รหัส 954)',
            'targetText' => '> 45%',
            'targetLineValue' => 45,
            'cards' => [
                ['label' => 'ผู้ป่วยเบาหวานตรวจ HbA1c (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'นับรายบุคคล (1 คน 1 ผลล่าสุด)', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'คุมได้ดี HbA1c < 7% (A)', 'value' => number_format($pass) . ' ราย', 'sub' => 'ผ่านเกณฑ์เป้าหมาย', 'color' => '#16a34a', 'icon' => 'fas fa-circle-check'],
                ['label' => 'ร้อยละที่คุมได้ (A/B)', 'value' => number_format($pct, 2) . '%', 'sub' => $pct > 45 ? '✓ ผ่านเข็มมุ่ง (> 45%)' : '✕ ต่ำกว่าเข็มมุ่ง (> 45%)', 'color' => $pct > 45 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'กลุ่มเสี่ยง HbA1c ≥ 7%', 'value' => number_format($risk) . ' ราย', 'sub' => 'เป้าหมายทำ Care Plan (SP3.1.01)', 'color' => '#d97706', 'icon' => 'fas fa-triangle-exclamation'],
            ],
            'trendTitle' => 'แนวโน้มร้อยละผู้ป่วยเบาหวานคุม HbA1c < 7% รายเดือน',
            'trendDatasetLabel' => 'ร้อยละคุมได้ (%)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => '10 อันดับหมู่บ้านที่มีผู้ป่วยคุมไม่ได้ (HbA1c ≥ 7%) สูงสุด',
            'breakdownDatasetLabel' => 'จำนวนผู้ป่วย (ราย)',
            'breakdownLabels' => array_keys($topArea),
            'breakdownValues' => array_values($topArea),
            'tableTitle' => 'รายชื่อผู้ป่วยเบาหวานและผล HbA1c ล่าสุด',
            'riskFilterLabel' => 'เฉพาะ HbA1c ≥ 7%',
            'riskRowCount' => $risk,
            'columns' => [
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ (ปี)', 'type' => 'number'],
                ['key' => 'area_name', 'label' => 'หมู่บ้าน/เขต'],
                ['key' => 'order_date', 'label' => 'วันที่ตรวจล่าสุด', 'type' => 'date'],
                ['key' => 'hba1c_val', 'label' => 'HbA1c (%)', 'type' => 'number', 'decimals' => 2],
                ['key' => 'status', 'label' => 'ผลการควบคุม', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'note' => 'กดปุ่ม “เฉพาะ HbA1c ≥ 7%” แล้วส่งออก Excel เพื่อส่งต่อทีม NCD / รพ.สต. จัดทำ One Patient One Care Plan (SP3.1.01) ได้ทันที',
        ]);
    }

    /** SP1.2.02: ความดันโลหิตสูงควบคุม BP < 140/90 mmHg (≥ 60%) */
    public function ncdHtBp(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                s.hn,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, s.vstdate) AS age_y,
                COALESCE(NULLIF(v.village_name, ''), 'ไม่ระบุหมู่บ้าน') AS area_name,
                s.vstdate,
                s.bps,
                s.bpd
            FROM (
                SELECT s.hn, MAX(s.vn) AS last_vn
                FROM clinicmember cm
                INNER JOIN opdscreen s ON s.hn = cm.hn
                WHERE cm.clinic = '002'
                  AND s.vstdate BETWEEN ? AND ?
                  AND s.bps BETWEEN 60 AND 280
                  AND s.bpd BETWEEN 30 AND 180
                GROUP BY s.hn
            ) latest
            INNER JOIN opdscreen s ON s.vn = latest.last_vn
            INNER JOIN patient p ON p.hn = s.hn
            LEFT JOIN person ps ON ps.patient_hn = s.hn
            LEFT JOIN village v ON v.village_id = ps.village_id
            ORDER BY s.bps DESC, s.vstdate DESC
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $pass = 0;
        $risk = 0;
        $byMonth = [];
        $byArea = [];
        $rows = [];

        foreach ($raw as $r) {
            $bps = (float) $r->bps;
            $bpd = (float) $r->bpd;
            $ok = $bps < 140 && $bpd < 90;
            $ok ? $pass++ : $risk++;

            $ym = substr((string) $r->vstdate, 0, 7);
            $byMonth[$ym] ??= ['a' => 0, 'b' => 0];
            $byMonth[$ym]['b']++;
            if ($ok) $byMonth[$ym]['a']++;
            if (!$ok) $byArea[$r->area_name] = ($byArea[$r->area_name] ?? 0) + 1;

            if (count($rows) < 2000) {
                $rows[] = [
                    'hn' => $r->hn,
                    'ptname' => trim($r->ptname),
                    'age_y' => $r->age_y,
                    'area_name' => $r->area_name,
                    'vstdate' => $r->vstdate,
                    'bp_text' => (int) $bps . '/' . (int) $bpd,
                    'status' => $ok ? 'คุมได้ (< 140/90)' : 'คุมไม่ได้ (≥ 140/90)',
                    'status_class' => $ok ? 'text-bg-success' : 'text-bg-danger',
                    'is_risk' => !$ok,
                ];
            }
        }

        $pct = $total > 0 ? round($pass / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyRateSeries($byMonth);
        arsort($byArea);
        $topArea = array_slice($byArea, 0, 10, true);

        return $this->renderReport($d, [
            'spCode' => 'SP1.2.02',
            'spColor' => '#23845e',
            'accent' => '#ea580c',
            'icon' => 'fas fa-heart-pulse',
            'backRoute' => 'hosxp.ncd.index',
            'title' => 'ความดันโลหิตสูงควบคุม BP < 140/90 mmHg',
            'subtitle' => 'คลินิกความดันโลหิตสูง (002) · วัดจากค่าความดันครั้งล่าสุดของแต่ละคนในช่วงวันที่',
            'targetText' => '≥ 60%',
            'targetLineValue' => 60,
            'cards' => [
                ['label' => 'ผู้ป่วยความดันที่วัด BP (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'นับรายบุคคล (ผลล่าสุด)', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'คุมได้ < 140/90 (A)', 'value' => number_format($pass) . ' ราย', 'sub' => 'ผ่านเกณฑ์ควบคุมความดัน', 'color' => '#16a34a', 'icon' => 'fas fa-circle-check'],
                ['label' => 'ร้อยละที่คุมได้ (A/B)', 'value' => number_format($pct, 2) . '%', 'sub' => $pct >= 60 ? '✓ ผ่านเกณฑ์ (≥ 60%)' : '✕ ต่ำกว่าเกณฑ์ (≥ 60%)', 'color' => $pct >= 60 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'BP ≥ 140/90 (ต้องติดตาม)', 'value' => number_format($risk) . ' ราย', 'sub' => 'กลุ่มเสี่ยงควรปรับยา/ติดตามใกล้ชิด', 'color' => '#dc2626', 'icon' => 'fas fa-triangle-exclamation'],
            ],
            'trendTitle' => 'แนวโน้มร้อยละผู้ป่วยความดันคุม BP < 140/90 รายเดือน',
            'trendDatasetLabel' => 'ร้อยละคุมได้ (%)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => '10 อันดับหมู่บ้านที่มีผู้ป่วย BP คุมไม่ได้สูงสุด',
            'breakdownDatasetLabel' => 'จำนวนผู้ป่วย (ราย)',
            'breakdownLabels' => array_keys($topArea),
            'breakdownValues' => array_values($topArea),
            'tableTitle' => 'รายชื่อผู้ป่วยความดันโลหิตสูงและค่า BP ล่าสุด',
            'riskFilterLabel' => 'เฉพาะ BP ≥ 140/90',
            'riskRowCount' => $risk,
            'columns' => [
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ (ปี)', 'type' => 'number'],
                ['key' => 'area_name', 'label' => 'หมู่บ้าน/เขต'],
                ['key' => 'vstdate', 'label' => 'วันที่ตรวจล่าสุด', 'type' => 'date'],
                ['key' => 'bp_text', 'label' => 'BP (mmHg)'],
                ['key' => 'status', 'label' => 'สถานะ', 'type' => 'badge'],
            ],
            'rows' => $rows,
        ]);
    }

    /** SP1.2.03: ผู้ป่วย CKD ที่อัตราการลดลงของ eGFR < 5/ปี (≥ 66%) */
    public function ncdCkdEgfr(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                x.hn,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, x.last_date) AS age_y,
                x.first_date,
                x.first_egfr,
                x.last_date,
                x.last_egfr,
                ROUND(x.first_egfr - x.last_egfr, 2) AS egfr_drop
            FROM (
                SELECT
                    hn,
                    MIN(CASE WHEN rn_asc = 1 THEN order_date END) AS first_date,
                    MAX(CASE WHEN rn_asc = 1 THEN egfr_val END) AS first_egfr,
                    MAX(CASE WHEN rn_desc = 1 THEN order_date END) AS last_date,
                    MAX(CASE WHEN rn_desc = 1 THEN egfr_val END) AS last_egfr,
                    COUNT(*) AS cnt
                FROM (
                    SELECT
                        h.hn,
                        h.order_date,
                        CAST(o.lab_order_result AS DECIMAL(8,2)) AS egfr_val,
                        ROW_NUMBER() OVER (PARTITION BY h.hn ORDER BY h.order_date ASC, h.lab_order_number ASC) AS rn_asc,
                        ROW_NUMBER() OVER (PARTITION BY h.hn ORDER BY h.order_date DESC, h.lab_order_number DESC) AS rn_desc
                    FROM lab_head h
                    INNER JOIN lab_order o ON o.lab_order_number = h.lab_order_number
                    INNER JOIN clinicmember cm ON cm.hn = h.hn AND cm.clinic IN ('007', '032')
                    WHERE h.order_date BETWEEN ? AND ?
                      AND o.lab_items_code = 693
                      AND o.lab_order_result REGEXP '^[0-9]+(\\.[0-9]+)?$'
                      AND CAST(o.lab_order_result AS DECIMAL(8,2)) BETWEEN 1 AND 200
                ) s
                GROUP BY hn
                HAVING COUNT(*) >= 2 AND MIN(order_date) < MAX(order_date)
            ) x
            INNER JOIN patient p ON p.hn = x.hn
            ORDER BY egfr_drop DESC
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $pass = 0;
        $risk = 0;
        $byMonth = [];
        $stages = ['Stage 1–2 (≥60)' => 0, 'Stage 3a (45–59)' => 0, 'Stage 3b (30–44)' => 0, 'Stage 4 (15–29)' => 0, 'Stage 5 (<15)' => 0];
        $rows = [];

        foreach ($raw as $r) {
            $drop = (float) $r->egfr_drop;
            $last = (float) $r->last_egfr;
            $ok = $drop < 5.0;
            $ok ? $pass++ : $risk++;

            $ym = substr((string) $r->last_date, 0, 7);
            $byMonth[$ym] ??= ['a' => 0, 'b' => 0];
            $byMonth[$ym]['b']++;
            if ($ok) $byMonth[$ym]['a']++;

            $stKey = match (true) {
                $last >= 60 => 'Stage 1–2 (≥60)',
                $last >= 45 => 'Stage 3a (45–59)',
                $last >= 30 => 'Stage 3b (30–44)',
                $last >= 15 => 'Stage 4 (15–29)',
                default => 'Stage 5 (<15)',
            };
            $stages[$stKey]++;

            if (count($rows) < 2000) {
                $rows[] = [
                    'hn' => $r->hn,
                    'ptname' => trim($r->ptname),
                    'age_y' => $r->age_y,
                    'first_date' => $r->first_date,
                    'first_egfr' => (float) $r->first_egfr,
                    'last_date' => $r->last_date,
                    'last_egfr' => $last,
                    'egfr_drop' => $drop,
                    'status' => $ok ? 'ชะลอไตได้ (< 5)' : 'ลดลงเร็ว (≥ 5)',
                    'status_class' => $ok ? 'text-bg-success' : 'text-bg-danger',
                    'is_risk' => !$ok,
                ];
            }
        }

        $pct = $total > 0 ? round($pass / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyRateSeries($byMonth);

        return $this->renderReport($d, [
            'spCode' => 'SP1.2.03',
            'spColor' => '#23845e',
            'accent' => '#0d9488',
            'icon' => 'fas fa-vial',
            'backRoute' => 'hosxp.ncd.index',
            'title' => 'ผู้ป่วย CKD ที่อัตราการลดลงของ eGFR < 5/ปี',
            'subtitle' => 'คลินิก CKD (007, 032) ที่มีผล eGFR (รหัส 693) อย่างน้อย 2 ครั้งในช่วงเวลา (เทียบผลครั้งแรกกับล่าสุด)',
            'targetText' => '≥ 66%',
            'targetLineValue' => 66,
            'cards' => [
                ['label' => 'ผู้ป่วย CKD ตรวจ ≥ 2 ครั้ง (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'เทียบค่าแรกกับค่าล่าสุด', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'eGFR ลดลง < 5 (A)', 'value' => number_format($pass) . ' ราย', 'sub' => 'ชะลอความเสื่อมไตได้ดี', 'color' => '#16a34a', 'icon' => 'fas fa-circle-check'],
                ['label' => 'ร้อยละชะลอไตได้ (A/B)', 'value' => number_format($pct, 2) . '%', 'sub' => $pct >= 66 ? '✓ ผ่านเกณฑ์ (≥ 66%)' : '✕ ต่ำกว่าเกณฑ์ (≥ 66%)', 'color' => $pct >= 66 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'eGFR ลดลง ≥ 5 (เสี่ยง)', 'value' => number_format($risk) . ' ราย', 'sub' => 'ควรทบทวนยา/โภชนาการ', 'color' => '#dc2626', 'icon' => 'fas fa-triangle-exclamation'],
            ],
            'trendTitle' => 'แนวโน้มร้อยละผู้ป่วย CKD ชะลอไตได้ (eGFR ลด < 5) รายเดือน',
            'trendDatasetLabel' => 'ร้อยละชะลอไตได้ (%)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'จำนวนผู้ป่วยแยกตามระยะไต (eGFR ล่าสุด)',
            'breakdownType' => 'doughnut',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($stages),
            'breakdownValues' => array_values($stages),
            'tableTitle' => 'รายชื่อผู้ป่วย CKD เปรียบเทียบค่า eGFR แรกและล่าสุด',
            'riskFilterLabel' => 'เฉพาะ eGFR ลดลง ≥ 5',
            'riskRowCount' => $risk,
            'columns' => [
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'first_date', 'label' => 'วันที่ตรวจแรก', 'type' => 'date'],
                ['key' => 'first_egfr', 'label' => 'eGFR แรก', 'type' => 'number', 'decimals' => 1],
                ['key' => 'last_date', 'label' => 'วันที่ล่าสุด', 'type' => 'date'],
                ['key' => 'last_egfr', 'label' => 'eGFR ล่าสุด', 'type' => 'number', 'decimals' => 1],
                ['key' => 'egfr_drop', 'label' => 'ลดลง', 'type' => 'number', 'decimals' => 2],
                ['key' => 'status', 'label' => 'สถานะ', 'type' => 'badge'],
            ],
            'rows' => $rows,
        ]);
    }

    /** SP3.1.04: อัตราผู้ป่วยเบาหวานรายใหม่จากกลุ่มเสี่ยง Pre-DM (≤ 2.40%) */
    public function ncdPredm(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                pre.hn,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, pre.first_pre_date) AS age_y,
                COALESCE(NULLIF(v.village_name, ''), 'ไม่ระบุหมู่บ้าน') AS area_name,
                pre.first_pre_date,
                dm.dm_date
            FROM (
                SELECT o.hn, MIN(o.vstdate) AS first_pre_date
                FROM ovstdiag od
                INNER JOIN ovst o ON o.vn = od.vn
                WHERE o.vstdate BETWEEN DATE_SUB(?, INTERVAL 1 YEAR) AND ?
                  AND od.icd10 LIKE 'R73%'
                GROUP BY o.hn
            ) pre
            INNER JOIN patient p ON p.hn = pre.hn
            LEFT JOIN person ps ON ps.patient_hn = pre.hn
            LEFT JOIN village v ON v.village_id = ps.village_id
            LEFT JOIN (
                SELECT o.hn, MIN(o.vstdate) AS dm_date
                FROM ovstdiag od
                INNER JOIN ovst o ON o.vn = od.vn
                WHERE o.vstdate BETWEEN ? AND ?
                  AND od.icd10 REGEXP '^E1[0-4]'
                GROUP BY o.hn
            ) dm ON dm.hn = pre.hn
            WHERE NOT EXISTS (
                SELECT 1 FROM clinicmember cm
                WHERE cm.hn = pre.hn AND cm.clinic = '001' AND cm.regdate < ?
            )
            ORDER BY (dm.dm_date IS NOT NULL) DESC, pre.first_pre_date DESC
        ", [$d['start_date'], $d['end_date'], $d['start_date'], $d['end_date'], $d['start_date']]);

        $total = count($raw);
        $newDm = 0;
        $byMonth = [];
        $byArea = [];
        $rows = [];

        foreach ($raw as $r) {
            $isNew = !empty($r->dm_date);
            if ($isNew) {
                $newDm++;
                $ym = substr((string) $r->dm_date, 0, 7);
                $byMonth[$ym] = ($byMonth[$ym] ?? 0) + 1;
                $byArea[$r->area_name] = ($byArea[$r->area_name] ?? 0) + 1;
            }
            if (count($rows) < 2000) {
                $rows[] = [
                    'hn' => $r->hn,
                    'ptname' => trim($r->ptname),
                    'age_y' => $r->age_y,
                    'area_name' => $r->area_name,
                    'first_pre_date' => $r->first_pre_date,
                    'dm_date' => $r->dm_date,
                    'status' => $isNew ? 'ป่วย DM รายใหม่' : 'กลุ่มเสี่ยง Pre-DM',
                    'status_class' => $isNew ? 'text-bg-danger' : 'text-bg-info',
                    'is_risk' => $isNew,
                ];
            }
        }

        $pct = $total > 0 ? round($newDm / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyCountSeries($byMonth);
        arsort($byArea);
        $topArea = array_slice($byArea, 0, 10, true);

        return $this->renderReport($d, [
            'spCode' => 'SP3.1.04',
            'spColor' => '#3478b5',
            'accent' => '#0284c7',
            'icon' => 'fas fa-user-shield',
            'backRoute' => 'hosxp.ncd.index',
            'title' => 'อัตราผู้ป่วยเบาหวานรายใหม่จากกลุ่มเสี่ยง Pre-DM',
            'subtitle' => 'ติดตามกลุ่มเสี่ยง Pre-DM (ICD-10 R73) ที่ตรวจพบป่วยเบาหวาน (E10–E14) ในช่วงวันที่',
            'targetText' => '≤ 2.40%',
            'cards' => [
                ['label' => 'กลุ่มเสี่ยง Pre-DM (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'วินิจฉัย R73 ย้อนหลัง 1 ปีถึงสิ้นงวด', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'ป่วย DM รายใหม่ (A)', 'value' => number_format($newDm) . ' ราย', 'sub' => 'วินิจฉัย E10–E14 ในช่วงวันที่', 'color' => '#dc2626', 'icon' => 'fas fa-user-plus'],
                ['label' => 'อัตราการเกิด DM ใหม่', 'value' => number_format($pct, 2) . '%', 'sub' => $pct <= 2.40 ? '✓ ผ่านเกณฑ์ (≤ 2.40%)' : '✕ เกินเกณฑ์ (≤ 2.40%)', 'color' => $pct <= 2.40 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'ยังไม่ป่วย (ป้องกันได้)', 'value' => number_format(max(0, $total - $newDm)) . ' ราย', 'sub' => 'กลุ่มเป้าหมายปรับเปลี่ยนพฤติกรรม', 'color' => '#16a34a', 'icon' => 'fas fa-shield-heart'],
            ],
            'trendTitle' => 'จำนวนผู้ป่วยเบาหวานรายใหม่จากกลุ่ม Pre-DM รายเดือน',
            'trendDatasetLabel' => 'รายใหม่ (ราย)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'หมู่บ้านที่พบผู้ป่วยเบาหวานรายใหม่',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($topArea),
            'breakdownValues' => array_values($topArea),
            'tableTitle' => 'รายชื่อกลุ่มเสี่ยง Pre-DM และสถานะการป่วย DM รายใหม่',
            'riskFilterLabel' => 'เฉพาะป่วย DM รายใหม่',
            'riskRowCount' => $newDm,
            'columns' => [
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'area_name', 'label' => 'หมู่บ้าน/เขต'],
                ['key' => 'first_pre_date', 'label' => 'วันที่พบ Pre-DM', 'type' => 'date'],
                ['key' => 'dm_date', 'label' => 'วันที่วินิจฉัย DM', 'type' => 'date'],
                ['key' => 'status', 'label' => 'สถานะ', 'type' => 'badge'],
            ],
            'rows' => $rows,
        ]);
    }

    // =========================================================================
    // 2. งานผู้ป่วยใน (IPD)
    // =========================================================================

    /** SP2.1.02: ค่า CMI ผู้ป่วยใน (ดึงจาก ipt.adjrw) */
    public function ipdCmi(Request $request)
    {
        $d = $this->resolveDates($request);
        $summary = DB::connection('hosxp')->selectOne("
            SELECT
                COUNT(*) AS total_cases,
                ROUND(SUM(COALESCE(adjrw, 0)), 4) AS sum_adjrw,
                ROUND(AVG(adjrw), 4) AS cmi,
                SUM(CASE WHEN adjrw IS NULL OR adjrw = 0 THEN 1 ELSE 0 END) AS missing_rw
            FROM ipt
            WHERE dchdate BETWEEN ? AND ?
        ", [$d['start_date'], $d['end_date']]);

        $monthly = DB::connection('hosxp')->select("
            SELECT LEFT(dchdate, 7) AS ym, ROUND(AVG(adjrw), 4) AS cmi
            FROM ipt
            WHERE dchdate BETWEEN ? AND ? AND adjrw IS NOT NULL
            GROUP BY LEFT(dchdate, 7)
            ORDER BY ym
        ", [$d['start_date'], $d['end_date']]);

        $byWard = DB::connection('hosxp')->select("
            SELECT COALESCE(w.name, i.ward) AS ward_name, ROUND(AVG(i.adjrw), 4) AS cmi, COUNT(*) AS cnt
            FROM ipt i
            LEFT JOIN ward w ON w.ward = i.ward
            WHERE i.dchdate BETWEEN ? AND ? AND i.adjrw IS NOT NULL
            GROUP BY i.ward, w.name
            ORDER BY cmi DESC
            LIMIT 10
        ", [$d['start_date'], $d['end_date']]);

        $cases = DB::connection('hosxp')->select("
            SELECT
                i.an, i.hn,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                i.regdate, i.dchdate, a.admdate AS los,
                COALESCE(w.name, i.ward) AS ward_name,
                a.pdx, i.drg, i.adjrw
            FROM ipt i
            INNER JOIN patient p ON p.hn = i.hn
            LEFT JOIN an_stat a ON a.an = i.an
            LEFT JOIN ward w ON w.ward = i.ward
            WHERE i.dchdate BETWEEN ? AND ?
            ORDER BY (i.adjrw IS NULL OR i.adjrw = 0) DESC, i.adjrw DESC
            LIMIT 2000
        ", [$d['start_date'], $d['end_date']]);

        $rows = [];
        $missingCount = 0;
        foreach ($cases as $c) {
            $missing = $c->adjrw === null || (float) $c->adjrw <= 0;
            if ($missing) $missingCount++;
            $rows[] = [
                'an' => $c->an,
                'hn' => $c->hn,
                'ptname' => trim($c->ptname),
                'ward_name' => $c->ward_name,
                'dchdate' => $c->dchdate,
                'los' => $c->los,
                'pdx' => $c->pdx,
                'drg' => $c->drg,
                'adjrw' => $c->adjrw,
                'status' => $missing ? 'รอคำนวณ RW' : ((float) $c->adjrw >= 2 ? 'RW สูง (≥ 2)' : 'ปกติ'),
                'status_class' => $missing ? 'text-bg-warning' : ((float) $c->adjrw >= 2 ? 'text-bg-primary' : 'text-bg-success'),
                'is_risk' => $missing,
            ];
        }

        return $this->renderReport($d, [
            'spCode' => 'SP2.1.02',
            'spColor' => '#d9801f',
            'accent' => '#10b981',
            'icon' => 'fas fa-chart-line',
            'backRoute' => 'hosxp.ipd.index',
            'title' => 'ค่า CMI ผู้ป่วยใน (Case Mix Index)',
            'subtitle' => 'คำนวณจากค่าเฉลี่ย AdjRW ของผู้ป่วยในที่จำหน่าย (`ipt.adjrw`) พร้อมตรวจสอบชาร์ตที่ยังไม่มีค่า RW',
            'targetText' => 'เพิ่มขึ้นจาก Baseline 2569',
            'cards' => [
                ['label' => 'ผู้ป่วยในจำหน่ายทั้งหมด (B)', 'value' => number_format((int) $summary->total_cases) . ' ราย', 'sub' => 'ตามวันที่จำหน่าย (dchdate)', 'color' => '#0e7490', 'icon' => 'fas fa-bed'],
                ['label' => 'ผลรวม AdjRW (A)', 'value' => number_format((float) $summary->sum_adjrw, 2), 'sub' => 'น้ำหนักสัมพัทธ์รวม', 'color' => '#2563eb', 'icon' => 'fas fa-scale-balanced'],
                ['label' => 'ค่า CMI เฉลี่ย (A/B)', 'value' => number_format((float) $summary->cmi, 4), 'sub' => 'Case Mix Index', 'color' => '#10b981', 'icon' => 'fas fa-bullseye'],
                ['label' => 'ชาร์ตยังไม่คำนวณ RW', 'value' => number_format((int) $summary->missing_rw) . ' ชาร์ต', 'sub' => 'ควรเร่งสรุปและจัดกลุ่ม DRG', 'color' => (int) $summary->missing_rw > 0 ? '#d97706' : '#16a34a', 'icon' => 'fas fa-triangle-exclamation'],
            ],
            'trendTitle' => 'แนวโน้มค่า CMI ผู้ป่วยในรายเดือน',
            'trendDatasetLabel' => 'CMI',
            'trendLabels' => array_map(fn ($m) => $this->ymThai($m->ym), $monthly),
            'trendValues' => array_map(fn ($m) => (float) $m->cmi, $monthly),
            'breakdownTitle' => 'ค่า CMI เฉลี่ยแยกตามหอผู้ป่วย',
            'breakdownDatasetLabel' => 'CMI เฉลี่ย',
            'breakdownLabels' => array_map(fn ($w) => $w->ward_name, $byWard),
            'breakdownValues' => array_map(fn ($w) => (float) $w->cmi, $byWard),
            'tableTitle' => 'รายชื่อผู้ป่วยในพร้อม DRG และ AdjRW',
            'riskFilterLabel' => 'เฉพาะชาร์ตยังไม่คำนวณ RW',
            'riskRowCount' => $missingCount,
            'columns' => [
                ['key' => 'an', 'label' => 'AN'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'ward_name', 'label' => 'หอผู้ป่วย'],
                ['key' => 'dchdate', 'label' => 'วันจำหน่าย', 'type' => 'date'],
                ['key' => 'los', 'label' => 'วันนอน', 'type' => 'number'],
                ['key' => 'pdx', 'label' => 'PDX'],
                ['key' => 'drg', 'label' => 'DRG'],
                ['key' => 'adjrw', 'label' => 'AdjRW', 'type' => 'number', 'decimals' => 4],
                ['key' => 'status', 'label' => 'สถานะ', 'type' => 'badge'],
            ],
            'rows' => $rows,
        ]);
    }

    /** SP3.3.03: อัตราการนอน รพ. ด้วยภาวะที่ป้องกันได้ (ACSC: DM, HT, COPD, Asthma, Epilepsy) */
    public function ipdAcsc(Request $request)
    {
        $d = $this->resolveDates($request);
        $totalIpd = (int) DB::connection('hosxp')->table('ipt')->whereBetween('dchdate', [$d['start_date'], $d['end_date']])->count();

        $raw = DB::connection('hosxp')->select("
            SELECT
                i.an, i.hn,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, i.regdate) AS age_y,
                i.regdate, i.dchdate, a.admdate AS los,
                COALESCE(w.name, i.ward) AS ward_name,
                d.icd10 AS pdx,
                CASE
                    WHEN d.icd10 REGEXP '^E1[0-4]' THEN 'เบาหวาน (DM)'
                    WHEN d.icd10 REGEXP '^I1[0-5]' THEN 'ความดัน (HT)'
                    WHEN d.icd10 LIKE 'J44%' THEN 'ปอดอุดกั้นเรื้อรัง (COPD)'
                    WHEN d.icd10 REGEXP '^J4[56]' THEN 'หอบหืด (Asthma)'
                    ELSE 'โรคลมชัก (Epilepsy)'
                END AS acsc_group
            FROM ipt i
            INNER JOIN iptdiag d ON d.an = i.an AND d.diagtype = '1'
            INNER JOIN patient p ON p.hn = i.hn
            LEFT JOIN an_stat a ON a.an = i.an
            LEFT JOIN ward w ON w.ward = i.ward
            WHERE i.dchdate BETWEEN ? AND ?
              AND d.icd10 REGEXP '^(E1[0-4]|I1[0-5]|J44|J4[56]|G4[01])'
            ORDER BY i.dchdate DESC
            LIMIT 2000
        ", [$d['start_date'], $d['end_date']]);

        $acscCount = count($raw);
        $byMonth = [];
        $byGroup = [];
        $totalLos = 0;
        $rows = [];

        foreach ($raw as $r) {
            $ym = substr((string) $r->dchdate, 0, 7);
            $byMonth[$ym] = ($byMonth[$ym] ?? 0) + 1;
            $byGroup[$r->acsc_group] = ($byGroup[$r->acsc_group] ?? 0) + 1;
            $totalLos += (int) ($r->los ?? 0);
            $rows[] = [
                'an' => $r->an,
                'hn' => $r->hn,
                'ptname' => trim($r->ptname),
                'age_y' => $r->age_y,
                'ward_name' => $r->ward_name,
                'dchdate' => $r->dchdate,
                'los' => $r->los,
                'pdx' => $r->pdx,
                'acsc_group' => $r->acsc_group,
                'acsc_group_class' => 'text-bg-warning',
                'is_risk' => (int) ($r->los ?? 0) >= 5,
            ];
        }

        $pct = $totalIpd > 0 ? round($acscCount / $totalIpd * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyCountSeries($byMonth);
        arsort($byGroup);

        return $this->renderReport($d, [
            'spCode' => 'SP3.3.03',
            'spColor' => '#3478b5',
            'accent' => '#0284c7',
            'icon' => 'fas fa-lungs',
            'backRoute' => 'hosxp.ipd.index',
            'title' => 'การนอน รพ. ด้วยภาวะที่ป้องกันได้ (ACSC 5 กลุ่มโรค)',
            'subtitle' => 'คัดกรองจาก PDX กลุ่ม DM (E10–E14), HT (I10–I15), COPD (J44), Asthma (J45–J46), Epilepsy (G40–G41)',
            'targetText' => 'ลดลง ≥ 5% จากปี 2569',
            'cards' => [
                ['label' => 'ผู้ป่วยในจำหน่ายทั้งหมด (B)', 'value' => number_format($totalIpd) . ' ราย', 'sub' => 'ผู้ป่วยในทุกราย', 'color' => '#0e7490', 'icon' => 'fas fa-bed'],
                ['label' => 'นอน รพ. ด้วย ACSC (A)', 'value' => number_format($acscCount) . ' ครั้ง', 'sub' => '5 กลุ่มโรคที่ป้องกันได้', 'color' => '#dc2626', 'icon' => 'fas fa-procedures'],
                ['label' => 'สัดส่วน ACSC (A/B)', 'value' => number_format($pct, 2) . '%', 'sub' => 'เทียบกับผู้ป่วยในทั้งหมด', 'color' => '#d97706', 'icon' => 'fas fa-percent'],
                ['label' => 'วันนอนรวมกลุ่ม ACSC', 'value' => number_format($totalLos) . ' วัน', 'sub' => 'เฉลี่ย ' . ($acscCount > 0 ? number_format($totalLos / $acscCount, 1) : '0') . ' วัน/ครั้ง', 'color' => '#7c3aed', 'icon' => 'fas fa-calendar-week'],
            ],
            'trendTitle' => 'จำนวนการนอน รพ. ด้วยภาวะ ACSC รายเดือน',
            'trendDatasetLabel' => 'จำนวน (ครั้ง)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'แยกตามกลุ่มโรค ACSC 5 กลุ่ม',
            'breakdownType' => 'doughnut',
            'breakdownDatasetLabel' => 'จำนวน (ครั้ง)',
            'breakdownLabels' => array_keys($byGroup),
            'breakdownValues' => array_values($byGroup),
            'tableTitle' => 'รายชื่อผู้ป่วยในกลุ่มภาวะที่ป้องกันได้ (ACSC)',
            'riskFilterLabel' => 'เฉพาะวันนอน ≥ 5 วัน',
            'riskRowCount' => count(array_filter($rows, fn ($r) => $r['is_risk'])),
            'columns' => [
                ['key' => 'an', 'label' => 'AN'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'ward_name', 'label' => 'หอผู้ป่วย'],
                ['key' => 'dchdate', 'label' => 'วันจำหน่าย', 'type' => 'date'],
                ['key' => 'los', 'label' => 'วันนอน', 'type' => 'number'],
                ['key' => 'pdx', 'label' => 'PDX'],
                ['key' => 'acsc_group', 'label' => 'กลุ่มโรค ACSC', 'type' => 'badge'],
            ],
            'rows' => $rows,
        ]);
    }

    /** SP1.1.01: คัดกรองผู้ป่วย Sepsis เกิด Septic shock ขณะ Admit (< 2%) */
    public function ipdSepsis(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                i.an, i.hn,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, i.regdate) AS age_y,
                i.regdate, i.dchdate, a.admdate AS los,
                COALESCE(w.name, i.ward) AS ward_name,
                a.pdx,
                MAX(CASE WHEN d2.icd10 LIKE 'R572%' THEN 1 ELSE 0 END) AS has_shock,
                COALESCE(ds.name, i.dchstts) AS dchstts_name
            FROM ipt i
            INNER JOIN iptdiag d1 ON d1.an = i.an AND (d1.icd10 LIKE 'A41%' OR d1.icd10 LIKE 'R651%')
            LEFT JOIN iptdiag d2 ON d2.an = i.an AND d2.icd10 LIKE 'R572%'
            INNER JOIN patient p ON p.hn = i.hn
            LEFT JOIN an_stat a ON a.an = i.an
            LEFT JOIN ward w ON w.ward = i.ward
            LEFT JOIN dchstts ds ON ds.dchstts = i.dchstts
            WHERE i.dchdate BETWEEN ? AND ?
            GROUP BY i.an, i.hn, p.pname, p.fname, p.lname, p.birthday, i.regdate, i.dchdate, a.admdate, w.name, i.ward, a.pdx, ds.name, i.dchstts
            ORDER BY has_shock DESC, i.dchdate DESC
            LIMIT 2000
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $shock = 0;
        $byMonth = [];
        $byWard = [];
        $rows = [];

        foreach ($raw as $r) {
            $isShock = (int) $r->has_shock === 1;
            if ($isShock) $shock++;
            $ym = substr((string) $r->dchdate, 0, 7);
            $byMonth[$ym] ??= ['a' => 0, 'b' => 0];
            $byMonth[$ym]['b']++;
            if ($isShock) $byMonth[$ym]['a']++;
            $byWard[$r->ward_name] = ($byWard[$r->ward_name] ?? 0) + 1;

            $rows[] = [
                'an' => $r->an,
                'hn' => $r->hn,
                'ptname' => trim($r->ptname),
                'age_y' => $r->age_y,
                'ward_name' => $r->ward_name,
                'dchdate' => $r->dchdate,
                'los' => $r->los,
                'pdx' => $r->pdx,
                'dchstts_name' => $r->dchstts_name,
                'status' => $isShock ? 'พบ Septic Shock (R572)' : 'Sepsis ไม่ Shock',
                'status_class' => $isShock ? 'text-bg-danger' : 'text-bg-success',
                'is_risk' => $isShock,
            ];
        }

        $pct = $total > 0 ? round($shock / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyRateSeries($byMonth);
        arsort($byWard);

        return $this->renderReport($d, [
            'spCode' => 'SP1.1.01',
            'spColor' => '#23845e',
            'accent' => '#dc2626',
            'icon' => 'fas fa-bacteria',
            'backRoute' => 'hosxp.ipd.index',
            'title' => 'คัดกรองผู้ป่วย Sepsis / Septic Shock ในผู้ป่วยใน',
            'subtitle' => 'ผู้ป่วยในที่วินิจฉัย Sepsis (`A41%`/`R651`) เทียบเคสที่มีรหัส Septic Shock (`R572`) เพื่อทบทวนกับทีม PCT',
            'targetText' => '< 2% (เกิดขณะ Admit)',
            'targetLineValue' => 2,
            'cards' => [
                ['label' => 'ผู้ป่วย Sepsis ทั้งหมด (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'รหัส A41% หรือ R651', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'พบรหัส Septic Shock (A)', 'value' => number_format($shock) . ' ราย', 'sub' => 'รหัส R572 (รวมตั้งแต่แรกรับและขณะ Admit)', 'color' => '#dc2626', 'icon' => 'fas fa-triangle-exclamation'],
                ['label' => 'ร้อยละพบ R572 (เบื้องต้น)', 'value' => number_format($pct, 2) . '%', 'sub' => 'ให้ PCT แยกเคสที่เกิดขณะ Admit', 'color' => $pct < 2 ? '#16a34a' : '#d97706', 'icon' => 'fas fa-bullseye'],
                ['label' => 'ไม่เกิด Shock', 'value' => number_format(max(0, $total - $shock)) . ' ราย', 'sub' => 'ดูแลได้ตาม Clinical Pathway', 'color' => '#16a34a', 'icon' => 'fas fa-circle-check'],
            ],
            'trendTitle' => 'แนวโน้มร้อยละเคส Septic Shock (R572) ในกลุ่ม Sepsis รายเดือน',
            'trendDatasetLabel' => 'ร้อยละ (%)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'จำนวนผู้ป่วย Sepsis แยกตามหอผู้ป่วย',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys(array_slice($byWard, 0, 10, true)),
            'breakdownValues' => array_values(array_slice($byWard, 0, 10, true)),
            'tableTitle' => 'รายชื่อผู้ป่วย Sepsis เพื่อทบทวน Septic Shock ขณะ Admit',
            'riskFilterLabel' => 'เฉพาะพบรหัส R572',
            'riskRowCount' => $shock,
            'columns' => [
                ['key' => 'an', 'label' => 'AN'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'ward_name', 'label' => 'หอผู้ป่วย'],
                ['key' => 'dchdate', 'label' => 'วันจำหน่าย', 'type' => 'date'],
                ['key' => 'los', 'label' => 'วันนอน', 'type' => 'number'],
                ['key' => 'pdx', 'label' => 'PDX'],
                ['key' => 'dchstts_name', 'label' => 'สถานะจำหน่าย'],
                ['key' => 'status', 'label' => 'ผลคัดกรอง', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'note' => 'รหัส R572 ใน HOSxP รวมทั้งเคสที่มาด้วย Shock ตั้งแต่ ER และเคสที่เกิด Shock ขณะ Admit ให้ทีม PCT กดกรองเฉพาะ R572 เพื่อคัดแยกเคสที่เกิดขณะ Admit ก่อนกรอกตัวตั้งใน Smart KPI',
        ]);
    }

    // =========================================================================
    // 3. งานอุบัติเหตุ-ฉุกเฉิน (ER)
    // =========================================================================

    /** SP3.2.02: ร้อยละผู้ป่วยวิกฤตเข้าถึงบริการการแพทย์ฉุกเฉิน (มา ER โดย EMS ≥ 36%) */
    public function erEmsCritical(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                e.vn, o.hn, e.vstdate, o.vsttime,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, e.vstdate) AS age_y,
                COALESCE(et.name, CONCAT('Level ', e.er_emergency_type)) AS triage_name,
                v.pdx,
                o.ovstist,
                CASE
                    WHEN o.ovstist = '08' THEN 'EMS (ALS)'
                    WHEN o.ovstist = '09' THEN 'EMS (ILS)'
                    WHEN o.ovstist = '10' THEN 'EMS (FR)'
                    WHEN o.ovstist = '13' THEN 'EMS (BLS)'
                    ELSE 'มาเอง / ไม่ใช่ EMS'
                END AS ems_label,
                CASE WHEN o.ovstist IN ('08','09','10','13') THEN 1 ELSE 0 END AS is_ems
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN vn_stat v ON v.vn = e.vn
            LEFT JOIN er_emergency_type et ON et.er_emergency_type = e.er_emergency_type
            WHERE e.vstdate BETWEEN ? AND ?
              AND e.er_emergency_type IN (1, 2)
            ORDER BY e.vstdate DESC, o.vsttime DESC
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $ems = 0;
        $byMonth = [];
        $byType = [];
        $rows = [];

        foreach ($raw as $r) {
            $isEms = (int) $r->is_ems === 1;
            if ($isEms) $ems++;
            $ym = substr((string) $r->vstdate, 0, 7);
            $byMonth[$ym] ??= ['a' => 0, 'b' => 0];
            $byMonth[$ym]['b']++;
            if ($isEms) $byMonth[$ym]['a']++;
            $byType[$r->ems_label] = ($byType[$r->ems_label] ?? 0) + 1;

            if (count($rows) < 2000) {
                $rows[] = [
                    'vn' => $r->vn,
                    'hn' => $r->hn,
                    'ptname' => trim($r->ptname),
                    'age_y' => $r->age_y,
                    'vstdate' => $r->vstdate,
                    'triage_name' => $r->triage_name,
                    'pdx' => $r->pdx,
                    'ems_label' => $r->ems_label,
                    'ems_label_class' => $isEms ? 'text-bg-success' : 'text-bg-secondary',
                    'is_risk' => !$isEms,
                ];
            }
        }

        $pct = $total > 0 ? round($ems / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyRateSeries($byMonth);
        arsort($byType);

        return $this->renderReport($d, [
            'spCode' => 'SP3.2.02',
            'spColor' => '#3478b5',
            'accent' => '#ea580c',
            'icon' => 'fas fa-ambulance',
            'backRoute' => 'hosxp.er.index',
            'title' => 'ผู้ป่วยวิกฤตเข้าถึงบริการการแพทย์ฉุกเฉิน (มา ER โดย EMS)',
            'subtitle' => 'ผู้ป่วยวิกฤต Triage ระดับ 1–2 (Resuscitate / Emergency) ที่มารับบริการผ่านระบบ EMS (ovstist 08, 09, 10, 13)',
            'targetText' => '≥ 36%',
            'targetLineValue' => 36,
            'cards' => [
                ['label' => 'ผู้ป่วยวิกฤต ER ระดับ 1–2 (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'Resuscitate + Emergency', 'color' => '#0e7490', 'icon' => 'fas fa-truck-medical'],
                ['label' => 'มาโดยระบบ EMS (A)', 'value' => number_format($ems) . ' ราย', 'sub' => 'ALS / ILS / BLS / FR', 'color' => '#16a34a', 'icon' => 'fas fa-ambulance'],
                ['label' => 'ร้อยละเข้าถึง EMS (A/B)', 'value' => number_format($pct, 2) . '%', 'sub' => $pct >= 36 ? '✓ ผ่านเกณฑ์ (≥ 36%)' : '✕ ต่ำกว่าเกณฑ์ (≥ 36%)', 'color' => $pct >= 36 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'ผู้ป่วยวิกฤตมาเอง', 'value' => number_format(max(0, $total - $ems)) . ' ราย', 'sub' => 'ไม่ได้ใช้บริการ EMS 1669', 'color' => '#d97706', 'icon' => 'fas fa-person-walking'],
            ],
            'trendTitle' => 'แนวโน้มร้อยละผู้ป่วยวิกฤตมา ER โดย EMS รายเดือน',
            'trendDatasetLabel' => 'ร้อยละ EMS (%)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'แยกตามช่องทางการมาถึง ER (ผู้ป่วยวิกฤต)',
            'breakdownType' => 'doughnut',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($byType),
            'breakdownValues' => array_values($byType),
            'tableTitle' => 'รายชื่อผู้ป่วยวิกฤต ER (Triage ระดับ 1–2)',
            'riskFilterLabel' => 'เฉพาะวิกฤตที่มาเอง (ไม่ใช่ EMS)',
            'riskRowCount' => max(0, $total - $ems),
            'columns' => [
                ['key' => 'vn', 'label' => 'VN'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'vstdate', 'label' => 'วันที่รับบริการ', 'type' => 'date'],
                ['key' => 'triage_name', 'label' => 'ระดับความเร่งด่วน'],
                ['key' => 'pdx', 'label' => 'PDX'],
                ['key' => 'ems_label', 'label' => 'ช่องทาง EMS', 'type' => 'badge'],
            ],
            'rows' => $rows,
        ]);
    }

    /** SP1.1.02: ผู้ป่วย Stroke เฉียบพลันเข้าระบบ Fast Track (≥ 80%) */
    public function erStroke(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                e.vn, o.hn, e.vstdate, o.vsttime,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, e.vstdate) AS age_y,
                COALESCE(et.name, CONCAT('Level ', e.er_emergency_type)) AS triage_name,
                e.er_emergency_type,
                MIN(d.icd10) AS stroke_icd,
                MAX(CASE WHEN e.do_stroke_needle = 'Y' OR e.brain_imaging_start_datetime IS NOT NULL OR ro.vn IS NOT NULL THEN 1 ELSE 0 END) AS is_fast,
                MAX(ro.refer_hospcode) AS refer_hosp,
                o.an
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            INNER JOIN ovstdiag d ON d.vn = e.vn AND d.icd10 REGEXP '^I6[0-4]'
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN er_emergency_type et ON et.er_emergency_type = e.er_emergency_type
            LEFT JOIN referout ro ON ro.vn = e.vn
            WHERE e.vstdate BETWEEN ? AND ?
            GROUP BY e.vn, o.hn, e.vstdate, o.vsttime, p.pname, p.fname, p.lname, p.birthday, et.name, e.er_emergency_type, o.an
            ORDER BY e.vstdate DESC, o.vsttime DESC
            LIMIT 2000
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $fast = 0;
        $byMonth = [];
        $byTriage = [];
        $rows = [];

        foreach ($raw as $r) {
            $ok = (int) $r->is_fast === 1;
            if ($ok) $fast++;
            $ym = substr((string) $r->vstdate, 0, 7);
            $byMonth[$ym] ??= ['a' => 0, 'b' => 0];
            $byMonth[$ym]['b']++;
            if ($ok) $byMonth[$ym]['a']++;
            $byTriage[$r->triage_name] = ($byTriage[$r->triage_name] ?? 0) + 1;

            $outcome = $r->refer_hosp ? 'ส่งต่อ Refer (' . $r->refer_hosp . ')' : ($r->an ? 'Admit (' . $r->an . ')' : 'OPD/ER');
            $rows[] = [
                'vn' => $r->vn,
                'hn' => $r->hn,
                'ptname' => trim($r->ptname),
                'age_y' => $r->age_y,
                'vstdate' => $r->vstdate,
                'triage_name' => $r->triage_name,
                'stroke_icd' => $r->stroke_icd,
                'outcome' => $outcome,
                'status' => $ok ? 'เข้า Fast Track / Refer' : 'รอทบทวน Fast Track',
                'status_class' => $ok ? 'text-bg-success' : 'text-bg-warning',
                'is_risk' => !$ok,
            ];
        }

        $pct = $total > 0 ? round($fast / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyRateSeries($byMonth);

        return $this->renderReport($d, [
            'spCode' => 'SP1.1.02',
            'spColor' => '#23845e',
            'accent' => '#dc2626',
            'icon' => 'fas fa-brain',
            'backRoute' => 'hosxp.er.index',
            'title' => 'ผู้ป่วย Stroke เฉียบพลันเข้าระบบ Fast Track',
            'subtitle' => 'เคส ER วินิจฉัย Stroke (`I60–I64`) ตรวจสถานะ Fast Track / ส่งต่อ CT & แม่ข่าย',
            'targetText' => '≥ 80%',
            'targetLineValue' => 80,
            'cards' => [
                ['label' => 'เคส Stroke ที่ ER (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'รหัส I60–I64 ที่ ER', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'เข้า Fast Track / Refer (A)', 'value' => number_format($fast) . ' ราย', 'sub' => 'ลงบันทึก Fast Track หรือส่งต่อแม่ข่าย', 'color' => '#16a34a', 'icon' => 'fas fa-bolt'],
                ['label' => 'ร้อยละเบื้องต้น (A/B)', 'value' => number_format($pct, 2) . '%', 'sub' => 'เกณฑ์ ≥ 80% (ตรวจ Onset ≤ 4.5 ชม.)', 'color' => $pct >= 80 ? '#16a34a' : '#d97706', 'icon' => 'fas fa-bullseye'],
                ['label' => 'เคสที่ควรทบทวนเพิ่มเติม', 'value' => number_format(max(0, $total - $fast)) . ' ราย', 'sub' => 'ไม่ได้ส่งต่อ / ยังไม่ลงข้อมูล Fast Track', 'color' => '#d97706', 'icon' => 'fas fa-clipboard-check'],
            ],
            'trendTitle' => 'แนวโน้มร้อยละเคส Stroke เข้า Fast Track / Refer รายเดือน',
            'trendDatasetLabel' => 'ร้อยละ (%)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'เคส Stroke แยกตามระดับความเร่งด่วน (Triage)',
            'breakdownType' => 'doughnut',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($byTriage),
            'breakdownValues' => array_values($byTriage),
            'tableTitle' => 'รายชื่อผู้ป่วย Stroke ที่มารับบริการห้องฉุกเฉิน',
            'riskFilterLabel' => 'เฉพาะเคสที่ควรทบทวน',
            'riskRowCount' => max(0, $total - $fast),
            'columns' => [
                ['key' => 'vn', 'label' => 'VN'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'vstdate', 'label' => 'วันที่', 'type' => 'date'],
                ['key' => 'triage_name', 'label' => 'Triage'],
                ['key' => 'stroke_icd', 'label' => 'ICD-10'],
                ['key' => 'outcome', 'label' => 'การจำหน่าย/ส่งต่อ'],
                ['key' => 'status', 'label' => 'สถานะ', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'note' => 'รหัส I60–I64 รวมเคสที่ Onset > 4.5 ชม. หรือ Old Stroke ด้วย ทีม ER/PCT สามารถใช้รายชื่อนี้ตรวจสอบเวลา Onset เพื่อคัดตัวหารที่เข้าเกณฑ์ Stroke Fast Track จริง',
        ]);
    }

    /** SP1.1.03: ผู้ป่วย STEMI ได้รับยา SK ภายใน 30 นาที (≥ 80%) */
    public function erStemi(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                e.vn, o.hn, e.vstdate, o.vsttime,
                e.enter_er_time,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, e.vstdate) AS age_y,
                MIN(d.icd10) AS stemi_icd,
                MIN(op.rxtime) AS sk_time,
                MAX(CASE WHEN op.vn IS NOT NULL OR ero.vn IS NOT NULL THEN 1 ELSE 0 END) AS got_sk,
                MAX(ro.refer_hospcode) AS refer_hosp
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            INNER JOIN ovstdiag d ON d.vn = e.vn
                AND (d.icd10 IN ('I210','I211','I212','I213') OR d.icd10 LIKE 'I21.0%' OR d.icd10 LIKE 'I21.1%' OR d.icd10 LIKE 'I21.2%' OR d.icd10 LIKE 'I21.3%')
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN opitemrece op ON op.vn = e.vn AND op.icode = '1580011'
            LEFT JOIN er_regist_oper ero ON ero.vn = e.vn AND ero.er_oper_code = 285
            LEFT JOIN referout ro ON ro.vn = e.vn
            WHERE e.vstdate BETWEEN ? AND ?
            GROUP BY e.vn, o.hn, e.vstdate, o.vsttime, e.enter_er_time, p.pname, p.fname, p.lname, p.birthday
            ORDER BY e.vstdate DESC, o.vsttime DESC
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $gotSk = 0;
        $within30 = 0;
        $byMonth = [];
        $outcomes = ['ได้ SK ≤ 30 นาที' => 0, 'ได้ SK > 30 นาที/ไม่ระบุเวลา' => 0, 'ไม่ได้ให้ SK (ส่งต่อ/อื่น ๆ)' => 0];
        $rows = [];

        foreach ($raw as $r) {
            $hasSk = (int) $r->got_sk === 1;
            $mins = null;
            if ($hasSk && $r->sk_time && $r->vsttime) {
                $t1 = strtotime($r->vstdate . ' ' . $r->vsttime);
                $t2 = strtotime($r->vstdate . ' ' . $r->sk_time);
                if ($t1 && $t2 && $t2 >= $t1) {
                    $mins = (int) round(($t2 - $t1) / 60);
                }
            }
            if ($hasSk) $gotSk++;
            $ok = $hasSk && $mins !== null && $mins <= 30;
            if ($ok) {
                $within30++;
                $outcomes['ได้ SK ≤ 30 นาที']++;
            } elseif ($hasSk) {
                $outcomes['ได้ SK > 30 นาที/ไม่ระบุเวลา']++;
            } else {
                $outcomes['ไม่ได้ให้ SK (ส่งต่อ/อื่น ๆ)']++;
            }

            $ym = substr((string) $r->vstdate, 0, 7);
            $byMonth[$ym] = ($byMonth[$ym] ?? 0) + 1;

            $rows[] = [
                'vn' => $r->vn,
                'hn' => $r->hn,
                'ptname' => trim($r->ptname),
                'age_y' => $r->age_y,
                'vstdate' => $r->vstdate,
                'vsttime' => $r->vsttime,
                'stemi_icd' => $r->stemi_icd,
                'sk_time' => $r->sk_time ?: '-',
                'door_to_sk' => $mins,
                'status' => $ok ? 'ได้ SK ≤ 30 นาที' : ($hasSk ? 'ได้ SK (> 30 นาที/ตรวจเวลา)' : 'ไม่ได้ให้ SK'),
                'status_class' => $ok ? 'text-bg-success' : ($hasSk ? 'text-bg-warning' : 'text-bg-secondary'),
                'is_risk' => $hasSk && !$ok,
            ];
        }

        $pct = $gotSk > 0 ? round($within30 / $gotSk * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyCountSeries($byMonth);

        return $this->renderReport($d, [
            'spCode' => 'SP1.1.03',
            'spColor' => '#23845e',
            'accent' => '#e11d48',
            'icon' => 'fas fa-heart-circle-bolt',
            'backRoute' => 'hosxp.er.index',
            'title' => 'ผู้ป่วย STEMI ได้รับยาละลายลิ่มเลือด (SK) ภายใน 30 นาที',
            'subtitle' => 'เคส ER วินิจฉัย STEMI (`I21.0–I21.3`) ตรวจการสั่งยา Streptokinase (`1580011`) / หัตถการให้ยา SK (`285`)',
            'targetText' => '≥ 80%',
            'cards' => [
                ['label' => 'เคส STEMI ที่ ER ทั้งหมด', 'value' => number_format($total) . ' ราย', 'sub' => 'วินิจฉัย I21.0–I21.3', 'color' => '#0e7490', 'icon' => 'fas fa-heart-pulse'],
                ['label' => 'ได้รับยา SK (B)', 'value' => number_format($gotSk) . ' ราย', 'sub' => 'icode 1580011 หรือ oper 285', 'color' => '#2563eb', 'icon' => 'fas fa-syringe'],
                ['label' => 'ได้ SK ภายใน 30 นาที (A)', 'value' => number_format($within30) . ' ราย', 'sub' => 'ร้อยละ ' . number_format($pct, 1) . '% ของเคสที่ได้ SK', 'color' => $pct >= 80 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-stopwatch'],
                ['label' => 'เกิน 30 นาที / รอตรวจเวลา', 'value' => number_format(max(0, $gotSk - $within30)) . ' ราย', 'sub' => 'ตรวจเวลา Door-to-Needle จริงจากชาร์ต', 'color' => '#d97706', 'icon' => 'fas fa-triangle-exclamation'],
            ],
            'trendTitle' => 'จำนวนผู้ป่วย STEMI ที่ ER รายเดือน',
            'trendDatasetLabel' => 'จำนวนเคส STEMI (ราย)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'สรุปการให้ยา SK ในกลุ่ม STEMI',
            'breakdownType' => 'doughnut',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($outcomes),
            'breakdownValues' => array_values($outcomes),
            'tableTitle' => 'รายชื่อผู้ป่วย STEMI และเวลาการได้รับยา SK',
            'riskFilterLabel' => 'เฉพาะได้ SK เกิน 30 นาที',
            'riskRowCount' => max(0, $gotSk - $within30),
            'columns' => [
                ['key' => 'vn', 'label' => 'VN'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'vstdate', 'label' => 'วันที่', 'type' => 'date'],
                ['key' => 'vsttime', 'label' => 'เวลาเข้า ER'],
                ['key' => 'stemi_icd', 'label' => 'ICD-10'],
                ['key' => 'sk_time', 'label' => 'เวลาคีย์ SK'],
                ['key' => 'door_to_sk', 'label' => 'เวลา (นาที)', 'type' => 'number'],
                ['key' => 'status', 'label' => 'สถานะ', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'note' => 'เวลาคีย์ยาใน HOSxP (`opitemrece.rxtime`) ใช้คัดกรองเบื้องต้น ควรเทียบกับเวลาฉีดยาจริง (Door-to-Needle) ในแบบฟอร์ม STEMI Fast Track ด้วย',
        ]);
    }

    /** ER-TRAUMA: รายงานผู้ป่วยอุบัติเหตุ 19 สาเหตุ และอุบัติเหตุจราจร (Trauma & Traffic) */
    public function erAccident19(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                e.vn, o.hn, e.vstdate, o.vsttime,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, e.vstdate) AS age_y,
                et.name AS triage_name,
                nd.er_accident_type_id,
                COALESCE(eat.er_accident_type_name, 'ไม่ระบุสาเหตุ 19 กลุ่ม') AS cause_name,
                att.accident_transport_type_name AS transport_name,
                apt.accident_place_type_name AS place_name,
                nd.accident_alcohol_type_id,
                aal.accident_alcohol_type_name AS alcohol_name,
                nd.accident_helmet_type_id,
                ahl.accident_helmet_type_name AS helmet_name,
                nd.accident_belt_type_id,
                abt.accident_belt_type_name AS belt_name,
                o.ovstost,
                COALESCE(ost.name, '-') AS ost_name,
                CASE WHEN nd.er_accident_type_id = 1 OR EXISTS (
                    SELECT 1 FROM ovstdiag d2 WHERE d2.vn = e.vn AND d2.icd10 >= 'V01' AND d2.icd10 < 'W00'
                ) THEN 1 ELSE 0 END AS is_traffic
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN er_nursing_detail nd ON nd.vn = e.vn
            LEFT JOIN er_accident_type eat ON eat.er_accident_type_id = nd.er_accident_type_id
            LEFT JOIN accident_transport_type att ON att.accident_transport_type_id = nd.accident_transport_type_id
            LEFT JOIN accident_place_type apt ON apt.accident_place_type_id = nd.accident_place_type_id
            LEFT JOIN accident_alcohol_type aal ON aal.accident_alcohol_type_id = nd.accident_alcohol_type_id
            LEFT JOIN accident_helmet_type ahl ON ahl.accident_helmet_type_id = nd.accident_helmet_type_id
            LEFT JOIN accident_belt_type abt ON abt.accident_belt_type_id = nd.accident_belt_type_id
            LEFT JOIN er_emergency_type et ON et.er_emergency_type = e.er_emergency_type
            LEFT JOIN ovstost ost ON ost.ovstost = o.ovstost
            WHERE e.vstdate BETWEEN ? AND ?
              AND (e.er_pt_type = 2 OR nd.er_accident_type_id IS NOT NULL)
            ORDER BY e.vstdate DESC, o.vsttime DESC
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $traffic = 0;
        $alcohol = 0;
        $noHelmet = 0;
        $byMonth = [];
        $byCause = [];
        $rows = [];

        foreach ($raw as $r) {
            $isTraffic = (int) $r->is_traffic === 1;
            if ($isTraffic) {
                $traffic++;
                if ((int) $r->accident_alcohol_type_id === 1) $alcohol++;
                if ((int) $r->accident_helmet_type_id === 2) $noHelmet++;
            }
            $ym = substr((string) $r->vstdate, 0, 7);
            $byMonth[$ym] = ($byMonth[$ym] ?? 0) + 1;

            $causeShort = trim((string) preg_replace('/\s*\([^)]*\)\s*/', '', (string) $r->cause_name));
            $byCause[$causeShort] = ($byCause[$causeShort] ?? 0) + 1;

            if (count($rows) < 2000) {
                $risks = [];
                if ((int) $r->accident_alcohol_type_id === 1) $risks[] = 'ดื่มสุรา';
                if ((int) $r->accident_helmet_type_id === 2) $risks[] = 'ไม่สวมหมวก';
                elseif ((int) $r->accident_helmet_type_id === 1) $risks[] = 'สวมหมวก';
                if ((int) $r->accident_belt_type_id === 2 && $isTraffic && !$r->accident_helmet_type_id) $risks[] = 'ไม่คาดเข็มขัด';

                $badgeClass = 'text-bg-success';
                if (in_array((string) $r->ovstost, ['52', '15'], true)) $badgeClass = 'text-bg-dark';
                elseif ((string) $r->ovstost === '54') $badgeClass = 'text-bg-danger';
                elseif (str_contains((string) $r->ost_name, 'Admit')) $badgeClass = 'text-bg-warning';

                $rows[] = [
                    'vstdate' => $r->vstdate,
                    'hn' => $r->hn,
                    'ptname' => trim($r->ptname),
                    'age_y' => (int) $r->age_y,
                    'cause_name' => $causeShort,
                    'transport_place' => implode(' · ', array_filter([$r->transport_name, $r->place_name])) ?: '-',
                    'risk_text' => implode(', ', $risks) ?: '-',
                    'triage_name' => $r->triage_name ?: '-',
                    'ost_name' => $r->ost_name,
                    'ost_name_class' => $badgeClass,
                    'is_risk' => $isTraffic,
                ];
            }
        }

        $trafficPct = $total > 0 ? round($traffic / $total * 100, 1) : 0;
        $alcoholPct = $traffic > 0 ? round($alcohol / $traffic * 100, 1) : 0;
        $noHelmetPct = $traffic > 0 ? round($noHelmet / $traffic * 100, 1) : 0;
        [$trendLabels, $trendValues] = $this->monthlyCountSeries($byMonth);
        arsort($byCause);
        $topCauses = array_slice($byCause, 0, 8, true);

        return $this->renderReport($d, [
            'spCode' => 'ER-TRAUMA',
            'spColor' => '#dc2626',
            'accent' => '#dc2626',
            'icon' => 'fas fa-car-burst',
            'backRoute' => 'hosxp.er.index',
            'title' => 'รายงานผู้ป่วยอุบัติเหตุ 19 สาเหตุ และอุบัติเหตุจราจร',
            'subtitle' => 'ภาพรวมการบาดเจ็บที่ห้องฉุกเฉิน แยก 19 สาเหตุ ยานพาหนะ และปัจจัยเสี่ยง (ดื่มสุรา / ไม่สวมหมวก)',
            'targetText' => 'ติดตามแนวโน้ม',
            'cards' => [
                ['label' => 'ผู้ป่วยอุบัติเหตุทั้งหมด', 'value' => number_format($total) . ' ราย', 'sub' => 'ลงทะเบียน ER อุบัติเหตุ / 19 สาเหตุ', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'อุบัติเหตุจราจร (V01–V99)', 'value' => number_format($traffic) . ' ราย', 'sub' => "คิดเป็น {$trafficPct}% ของอุบัติเหตุทั้งหมด", 'color' => '#dc2626', 'icon' => 'fas fa-car-burst'],
                ['label' => 'ดื่มแอลกอฮอล์ (กลุ่มจราจร)', 'value' => number_format($alcohol) . ' ราย', 'sub' => "คิดเป็น {$alcoholPct}% ของเคสจราจร", 'color' => '#ea580c', 'icon' => 'fas fa-wine-bottle'],
                ['label' => 'ไม่สวมหมวกนิรภัย (จราจร)', 'value' => number_format($noHelmet) . ' ราย', 'sub' => "คิดเป็น {$noHelmetPct}% ของเคสจราจร", 'color' => '#d97706', 'icon' => 'fas fa-triangle-exclamation'],
            ],
            'trendTitle' => 'แนวโน้มจำนวนผู้ป่วยอุบัติเหตุที่ ER รายเดือน',
            'trendDatasetLabel' => 'จำนวน (ราย)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => '8 อันดับสาเหตุการบาดเจ็บสูงสุด (19 สาเหตุ)',
            'breakdownType' => 'bar',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($topCauses),
            'breakdownValues' => array_values($topCauses),
            'tableTitle' => 'รายชื่อผู้ป่วยอุบัติเหตุห้องฉุกเฉิน',
            'riskFilterLabel' => 'เฉพาะอุบัติเหตุจราจร (V01–V99)',
            'riskRowCount' => $traffic,
            'columns' => [
                ['key' => 'vstdate', 'label' => 'วันที่', 'type' => 'date'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'cause_name', 'label' => 'สาเหตุ 19 กลุ่ม'],
                ['key' => 'transport_place', 'label' => 'พาหนะ / สถานที่'],
                ['key' => 'risk_text', 'label' => 'ปัจจัยเสี่ยง'],
                ['key' => 'triage_name', 'label' => 'Triage'],
                ['key' => 'ost_name', 'label' => 'การจำหน่าย', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'note' => 'ดึงข้อมูลจาก er_regist ร่วมกับแบบบันทึกพยาบาลอุบัติเหตุ er_nursing_detail (19 สาเหตุ · แอลกอฮอล์ · หมวกนิรภัย · เข็มขัดนิรภัย · ยานพาหนะ · สถานที่เกิดเหตุ)',
        ]);
    }

    /** PCT-KPI59: อัตราตายของผู้ป่วยบาดเจ็บศีรษะ (Head Injury / TBI < 1%) */
    public function erHeadInjury(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                e.vn, o.hn, e.vstdate, o.vsttime,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, e.vstdate) AS age_y,
                GROUP_CONCAT(DISTINCT d.icd10 ORDER BY d.diagtype SEPARATOR ', ') AS hi_icd,
                et.name AS triage_name,
                nd.gcs,
                COALESCE(eat.er_accident_type_name, '-') AS cause_name,
                aal.accident_alcohol_type_name AS alcohol_name,
                o.ovstost,
                COALESCE(ost.name, '-') AS ost_name,
                MAX(ro.refer_hospcode) AS refer_hosp,
                MAX(i.an) AS admitted_an,
                MAX(CASE WHEN o.ovstost IN ('52','15') OR i.dchstts IN ('08','09') THEN 1 ELSE 0 END) AS is_dead
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            INNER JOIN ovstdiag d ON d.vn = e.vn AND (d.icd10 LIKE 'S06%' OR d.icd10 LIKE 'S02%')
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN er_nursing_detail nd ON nd.vn = e.vn
            LEFT JOIN er_accident_type eat ON eat.er_accident_type_id = nd.er_accident_type_id
            LEFT JOIN accident_alcohol_type aal ON aal.accident_alcohol_type_id = nd.accident_alcohol_type_id
            LEFT JOIN er_emergency_type et ON et.er_emergency_type = e.er_emergency_type
            LEFT JOIN ovstost ost ON ost.ovstost = o.ovstost
            LEFT JOIN referout ro ON ro.vn = e.vn
            LEFT JOIN ipt i ON i.hn = o.hn AND i.regdate BETWEEN e.vstdate AND DATE_ADD(e.vstdate, INTERVAL 1 DAY)
            WHERE e.vstdate BETWEEN ? AND ?
            GROUP BY e.vn, o.hn, e.vstdate, o.vsttime, p.pname, p.fname, p.lname, p.birthday,
                     et.name, nd.gcs, eat.er_accident_type_name, aal.accident_alcohol_type_name, o.ovstost, ost.name
            ORDER BY e.vstdate DESC, o.vsttime DESC
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $dead = 0;
        $referred = 0;
        $admitted = 0;
        $severeCount = 0;
        $byMonth = [];
        $outcomes = ['กลับบ้าน/ตรวจแล้ว' => 0, 'รับ Admit' => 0, 'ส่งต่อ (Refer)' => 0, 'เสียชีวิต' => 0];
        $rows = [];

        foreach ($raw as $r) {
            $isDead = (int) $r->is_dead === 1;
            $isRefer = !empty($r->refer_hosp) || (string) $r->ovstost === '54';
            $isAdmit = !empty($r->admitted_an) || str_contains((string) $r->ost_name, 'Admit');

            if ($isDead) {
                $dead++;
                $outcomes['เสียชีวิต']++;
                $statusLabel = 'เสียชีวิต';
                $statusClass = 'text-bg-dark';
            } elseif ($isRefer) {
                $referred++;
                $outcomes['ส่งต่อ (Refer)']++;
                $statusLabel = 'ส่งต่อ Refer';
                $statusClass = 'text-bg-danger';
            } elseif ($isAdmit) {
                $admitted++;
                $outcomes['รับ Admit']++;
                $statusLabel = 'รับ Admit';
                $statusClass = 'text-bg-warning';
            } else {
                $outcomes['กลับบ้าน/ตรวจแล้ว']++;
                $statusLabel = 'จำหน่ายกลับบ้าน';
                $statusClass = 'text-bg-success';
            }

            $isSevere = $isDead || $isRefer || $isAdmit;
            if ($isSevere) $severeCount++;

            $ym = substr((string) $r->vstdate, 0, 7);
            $byMonth[$ym] = ($byMonth[$ym] ?? 0) + 1;

            if (count($rows) < 2000) {
                $rows[] = [
                    'vstdate' => $r->vstdate,
                    'hn' => $r->hn,
                    'ptname' => trim($r->ptname),
                    'age_y' => (int) $r->age_y,
                    'hi_icd' => $r->hi_icd,
                    'gcs' => $r->gcs !== null ? (string) $r->gcs : '-',
                    'triage_name' => $r->triage_name ?: '-',
                    'cause_name' => trim((string) preg_replace('/\s*\([^)]*\)\s*/', '', (string) $r->cause_name))
                        . ($r->alcohol_name === 'ดื่ม' ? ' (ดื่มสุรา)' : ''),
                    'status' => $statusLabel,
                    'status_class' => $statusClass,
                    'is_risk' => $isSevere,
                ];
            }
        }

        $deathRate = $total > 0 ? round($dead / $total * 100, 2) : 0;
        [$trendLabels, $trendValues] = $this->monthlyCountSeries($byMonth);
        $outcomes = array_filter($outcomes, fn ($v) => $v > 0);

        return $this->renderReport($d, [
            'spCode' => 'PCT-KPI59',
            'spColor' => '#7559a8',
            'accent' => '#dc2626',
            'icon' => 'fas fa-head-side-virus',
            'backRoute' => 'hosxp.er.index',
            'title' => 'อัตราตายของผู้ป่วยบาดเจ็บศีรษะ (Head Injury / TBI)',
            'subtitle' => 'ติดตามผู้ป่วยบาดเจ็บศีรษะ (S06*, S02*) ที่ ER พร้อมผล Admit / ส่งต่อ และอัตราการเสียชีวิต',
            'targetText' => '< 1%',
            'cards' => [
                ['label' => 'ผู้ป่วยบาดเจ็บศีรษะ (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'รหัส S06* / S02* ที่ ER', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'เสียชีวิต ER/IPD (A)', 'value' => number_format($dead) . ' ราย', 'sub' => 'จำหน่ายเสียชีวิตที่ ER หรือหอผู้ป่วย', 'color' => $dead === 0 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-heart-crack'],
                ['label' => 'อัตราตาย (A/B)', 'value' => number_format($deathRate, 2) . '%', 'sub' => 'เกณฑ์ PCT < 1%', 'color' => $deathRate < 1 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'ส่งต่อ Refer / Admit', 'value' => number_format($referred) . ' / ' . number_format($admitted), 'sub' => 'ส่งต่อ ' . number_format($referred) . ' · Admit ' . number_format($admitted) . ' ราย', 'color' => '#ea580c', 'icon' => 'fas fa-truck-medical'],
            ],
            'trendTitle' => 'แนวโน้มผู้ป่วยบาดเจ็บศีรษะ (Head Injury) รายเดือน',
            'trendDatasetLabel' => 'จำนวน (ราย)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'จำแนกตามผลการดูแลรักษา',
            'breakdownType' => 'doughnut',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($outcomes),
            'breakdownValues' => array_values($outcomes),
            'tableTitle' => 'รายชื่อผู้ป่วยบาดเจ็บศีรษะ (S06 / S02)',
            'riskFilterLabel' => 'เฉพาะเคสส่งต่อ / Admit / เสียชีวิต',
            'riskRowCount' => $severeCount,
            'columns' => [
                ['key' => 'vstdate', 'label' => 'วันที่', 'type' => 'date'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'hi_icd', 'label' => 'รหัสบาดเจ็บ'],
                ['key' => 'gcs', 'label' => 'GCS', 'class' => 'text-center', 'td_class' => 'text-center'],
                ['key' => 'triage_name', 'label' => 'Triage'],
                ['key' => 'cause_name', 'label' => 'สาเหตุ'],
                ['key' => 'status', 'label' => 'ผลการดูแล', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'note' => 'ดึงเคส ER ที่มีรหัสวินิจฉัย S06* (Intracranial injury) หรือ S02* (Skull fracture) และเชื่อมโยงผล Admit ใน IPD ภายใน 24 ชม. เพื่อตรวจสอบการเสียชีวิตใน รพ.',
        ]);
    }

    /** PCT-KPI04: การเสียชีวิตที่ห้องอุบัติเหตุ-ฉุกเฉิน (ER Death & DOA) */
    public function erDeath(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                e.vn, o.hn, e.vstdate, o.vsttime,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, e.vstdate) AS age_y,
                e.er_pt_type,
                COALESCE(pt.name, '-') AS pt_type_name,
                COALESCE(et.name, '-') AS triage_name,
                o.ovstost,
                COALESCE(ost.name, '-') AS ost_name,
                vs.pdx,
                icd.name AS pdx_name,
                nd.dba,
                nd.accident_dead_before_arrive,
                nd.accident_dead_in_hospital
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN er_nursing_detail nd ON nd.vn = e.vn
            LEFT JOIN er_pt_type pt ON pt.er_pt_type = e.er_pt_type
            LEFT JOIN er_emergency_type et ON et.er_emergency_type = e.er_emergency_type
            LEFT JOIN ovstost ost ON ost.ovstost = o.ovstost
            LEFT JOIN vn_stat vs ON vs.vn = e.vn
            LEFT JOIN icd101 icd ON icd.code = vs.pdx
            WHERE e.vstdate BETWEEN ? AND ?
              AND (
                  o.ovstost IN ('52', '15')
                  OR nd.dba = 'Y'
                  OR nd.accident_dead_before_arrive = 'Y'
                  OR nd.accident_dead_in_hospital = 'Y'
              )
            ORDER BY e.vstdate DESC, o.vsttime DESC
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $inEr = 0;
        $doa = 0;
        $accident = 0;
        $byMonth = [];
        $byType = ['เสียชีวิตที่ห้อง ER' => 0, 'เสียชีวิตก่อนมาถึง รพ. (DOA)' => 0];
        $rows = [];

        foreach ($raw as $r) {
            $isInEr = (string) $r->ovstost === '52' || (string) $r->accident_dead_in_hospital === 'Y';
            if ($isInEr) {
                $inEr++;
                $byType['เสียชีวิตที่ห้อง ER']++;
                $catLabel = 'เสียชีวิตที่ ER';
                $catClass = 'text-bg-danger';
            } else {
                $doa++;
                $byType['เสียชีวิตก่อนมาถึง รพ. (DOA)']++;
                $catLabel = 'DOA (ก่อนถึง รพ.)';
                $catClass = 'text-bg-dark';
            }
            if ((int) $r->er_pt_type === 2) $accident++;

            $ym = substr((string) $r->vstdate, 0, 7);
            $byMonth[$ym] = ($byMonth[$ym] ?? 0) + 1;

            $rows[] = [
                'vstdate' => $r->vstdate,
                'vsttime' => $r->vsttime ? substr((string) $r->vsttime, 0, 5) : '-',
                'hn' => $r->hn,
                'ptname' => trim($r->ptname),
                'age_y' => (int) $r->age_y,
                'pt_type_name' => $r->pt_type_name,
                'triage_name' => $r->triage_name,
                'pdx_text' => trim(($r->pdx ? "[{$r->pdx}] " : '') . ($r->pdx_name ?: '')) ?: '-',
                'death_type' => $catLabel,
                'death_type_class' => $catClass,
                'is_risk' => $isInEr,
            ];
        }

        [$trendLabels, $trendValues] = $this->monthlyCountSeries($byMonth);
        $byType = array_filter($byType, fn ($v) => $v > 0);

        return $this->renderReport($d, [
            'spCode' => 'PCT-KPI04',
            'spColor' => '#7559a8',
            'accent' => '#991b1b',
            'icon' => 'fas fa-heart-crack',
            'backRoute' => 'hosxp.er.index',
            'title' => 'การเสียชีวิตที่ห้องอุบัติเหตุ-ฉุกเฉิน (ER Death & DOA)',
            'subtitle' => 'แยกเคสเสียชีวิตในห้อง ER (ovstost=52) และเสียชีวิตก่อนมาถึง รพ. (DOA · ovstost=15) เพื่อทบทวนรายเคส',
            'targetText' => 'ติดตามแนวโน้ม',
            'cards' => [
                ['label' => 'เสียชีวิตที่ห้อง ER (PCT-KPI04)', 'value' => number_format($inEr) . ' ราย', 'sub' => 'รหัสจำหน่าย 52 / เสียชีวิตใน รพ.', 'color' => $inEr === 0 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-heart-crack'],
                ['label' => 'เสียชีวิตก่อนถึง รพ. (DOA)', 'value' => number_format($doa) . ' ราย', 'sub' => 'รหัสจำหน่าย 15 / DBA', 'color' => '#475569', 'icon' => 'fas fa-truck-medical'],
                ['label' => 'รวมเสียชีวิตทั้งหมดที่ ER', 'value' => number_format($total) . ' ราย', 'sub' => 'ER Death + DOA', 'color' => '#0e7490', 'icon' => 'fas fa-users'],
                ['label' => 'กลุ่มผู้ป่วยอุบัติเหตุ', 'value' => number_format($accident) . ' ราย', 'sub' => 'er_pt_type = ผู้ป่วยอุบัติเหตุ', 'color' => '#ea580c', 'icon' => 'fas fa-car-burst'],
            ],
            'trendTitle' => 'แนวโน้มเคสเสียชีวิตที่รับแจ้งห้อง ER รายเดือน',
            'trendDatasetLabel' => 'จำนวน (ราย)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'จำแนกประเภทการเสียชีวิต (ER Death vs DOA)',
            'breakdownType' => 'doughnut',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($byType),
            'breakdownValues' => array_values($byType),
            'tableTitle' => 'รายชื่อผู้ป่วยเสียชีวิตห้องอุบัติเหตุ-ฉุกเฉิน (สำหรับทบทวน PCT)',
            'riskFilterLabel' => 'เฉพาะเสียชีวิตในห้อง ER',
            'riskRowCount' => $inEr,
            'columns' => [
                ['key' => 'vstdate', 'label' => 'วันที่', 'type' => 'date'],
                ['key' => 'vsttime', 'label' => 'เวลา'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'age_y', 'label' => 'อายุ', 'type' => 'number'],
                ['key' => 'pt_type_name', 'label' => 'ประเภทผู้ป่วย'],
                ['key' => 'triage_name', 'label' => 'Triage'],
                ['key' => 'pdx_text', 'label' => 'การวินิจฉัยหลัก (PDX)'],
                ['key' => 'death_type', 'label' => 'สถานะ', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'note' => 'แยกเคสเสียชีวิตที่ห้อง ER (ovstost=52) ออกจากเคสเสียชีวิตก่อนมาถึง รพ. (DOA: ovstost=15) เพื่อให้ทีม PCT และ ER ใช้ทบทวน Dead Case Conference ได้ชัดเจน',
        ]);
    }

    // =========================================================================
    // 4. งานผู้ป่วยนอก (OPD)
    // =========================================================================

    /** SP1.3.06: ผู้ป่วยนอกมีนัด ใช้เวลารับบริการ OPD ไม่เกิน 120 นาที (≥ 80%) */
    public function opdWait120(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                o.vn, o.hn, o.vstdate, o.vsttime,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                COALESCE(k.department, o.main_dep) AS dep_name,
                COALESCE(st.end_dt, rx.review_finish_datetime) AS finish_dt,
                TIMESTAMPDIFF(MINUTE, CONCAT(o.vstdate, ' ', o.vsttime), COALESCE(st.end_dt, rx.review_finish_datetime)) AS total_mins
            FROM ovst o
            INNER JOIN (SELECT DISTINCT hn, nextdate FROM oapp WHERE nextdate BETWEEN ? AND ?) ap
                ON ap.hn = o.hn AND ap.nextdate = o.vstdate
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN kskdepartment k ON k.depcode = o.main_dep
            LEFT JOIN er_regist er ON er.vn = o.vn
            LEFT JOIN (
                SELECT vn, MAX(COALESCE(service_end_datetime, service_begin_datetime)) AS end_dt
                FROM ovst_service_time
                WHERE service_date BETWEEN ? AND ?
                  AND ovst_service_time_type_code <> 'OPD-ER'
                GROUP BY vn
            ) st ON st.vn = o.vn
            LEFT JOIN rx_stat rx ON rx.vn = o.vn
            WHERE o.vstdate BETWEEN ? AND ?
              AND er.vn IS NULL
              AND COALESCE(st.end_dt, rx.review_finish_datetime) IS NOT NULL
              AND TIMESTAMPDIFF(MINUTE, CONCAT(o.vstdate, ' ', o.vsttime), COALESCE(st.end_dt, rx.review_finish_datetime)) BETWEEN 1 AND 600
            ORDER BY total_mins DESC
        ", [$d['start_date'], $d['end_date'], $d['start_date'], $d['end_date'], $d['start_date'], $d['end_date']]);

        $total = count($raw);
        $pass = 0;
        $over = 0;
        $byMonth = [];
        $byDep = [];
        $rows = [];

        foreach ($raw as $r) {
            $mins = (int) $r->total_mins;
            $ok = $mins <= 120;
            $ok ? $pass++ : $over++;

            $ym = substr((string) $r->vstdate, 0, 7);
            $byMonth[$ym] ??= ['a' => 0, 'b' => 0];
            $byMonth[$ym]['b']++;
            if ($ok) $byMonth[$ym]['a']++;
            if (!$ok) $byDep[$r->dep_name] = ($byDep[$r->dep_name] ?? 0) + 1;

            if (count($rows) < 2000) {
                $rows[] = [
                    'vn' => $r->vn,
                    'hn' => $r->hn,
                    'ptname' => trim($r->ptname),
                    'dep_name' => $r->dep_name,
                    'vstdate' => $r->vstdate,
                    'vsttime' => $r->vsttime,
                    'total_mins' => $mins,
                    'status' => $ok ? '≤ 120 นาที' : 'เกิน 120 นาที',
                    'status_class' => $ok ? 'text-bg-success' : 'text-bg-danger',
                    'is_risk' => !$ok,
                ];
            }
        }

        $pct = $total > 0 ? round($pass / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyRateSeries($byMonth);
        arsort($byDep);
        $topDep = array_slice($byDep, 0, 10, true);

        return $this->renderReport($d, [
            'spCode' => 'SP1.3.06',
            'spColor' => '#23845e',
            'accent' => '#3b82f6',
            'icon' => 'fas fa-stopwatch',
            'backRoute' => 'hosxp.opd.index',
            'title' => 'ผู้ป่วยนอกมีนัด ใช้เวลารับบริการ OPD ไม่เกิน 120 นาที',
            'subtitle' => 'นโยบาย กสธ. 2570 · Pure OPD (ไม่รวม ER) เฉพาะผู้ป่วยมีนัด (`oapp`) วัดจากเปิด Visit ถึงจุดปิดบริการสุดท้าย',
            'targetText' => '≥ 80%',
            'targetLineValue' => 80,
            'cards' => [
                ['label' => 'ผู้ป่วยนอกมีนัดที่มีเวลาครบ (B)', 'value' => number_format($total) . ' Visit', 'sub' => 'เฉพาะที่มีนัดในวันนั้น', 'color' => '#0e7490', 'icon' => 'fas fa-calendar-check'],
                ['label' => 'ใช้เวลา ≤ 120 นาที (A)', 'value' => number_format($pass) . ' Visit', 'sub' => 'ผ่านเกณฑ์ ≤ 2 ชม.', 'color' => '#16a34a', 'icon' => 'fas fa-circle-check'],
                ['label' => 'ร้อยละ ≤ 120 นาที (A/B)', 'value' => number_format($pct, 2) . '%', 'sub' => $pct >= 80 ? '✓ ผ่านเกณฑ์ (≥ 80%)' : '✕ ต่ำกว่าเกณฑ์ (≥ 80%)', 'color' => $pct >= 80 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'ใช้เวลาเกิน 120 นาที', 'value' => number_format($over) . ' Visit', 'sub' => 'จุดคอขวดที่ต้องปรับปรุง', 'color' => '#dc2626', 'icon' => 'fas fa-hourglass-end'],
            ],
            'trendTitle' => 'แนวโน้มร้อยละผู้ป่วยนอกมีนัดใช้เวลา ≤ 120 นาที รายเดือน',
            'trendDatasetLabel' => 'ร้อยละ ≤ 120 นาที (%)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => '10 อันดับแผนกที่มีผู้ป่วยมีนัดรอนานเกิน 120 นาที',
            'breakdownDatasetLabel' => 'จำนวน (Visit)',
            'breakdownLabels' => array_keys($topDep),
            'breakdownValues' => array_values($topDep),
            'tableTitle' => 'รายชื่อผู้ป่วยนอกมีนัดและระยะเวลารับบริการรวม',
            'riskFilterLabel' => 'เฉพาะเกิน 120 นาที',
            'riskRowCount' => $over,
            'columns' => [
                ['key' => 'vn', 'label' => 'VN'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'dep_name', 'label' => 'แผนก'],
                ['key' => 'vstdate', 'label' => 'วันที่', 'type' => 'date'],
                ['key' => 'vsttime', 'label' => 'เวลาเปิด Visit'],
                ['key' => 'total_mins', 'label' => 'เวลารวม (นาที)', 'type' => 'number'],
                ['key' => 'status', 'label' => 'เกณฑ์ 120 นาที', 'type' => 'badge'],
            ],
            'rows' => $rows,
        ]);
    }

    // =========================================================================
    // 5. งานรับ-ส่ง Refer
    // =========================================================================

    /** SP3.2.01: ร้อยละการรับ Refer กลับมานอนรักษาต่อ (≥ 50%) */
    public function referBack(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                r.vn, r.hn, r.refer_date,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                COALESCE(hc.name, r.refer_hospcode, r.hospcode, 'ไม่ระบุ รพ.') AS from_hosp,
                r.icd10,
                i.an,
                COALESCE(w.name, i.ward) AS ward_name
            FROM referin r
            INNER JOIN patient p ON p.hn = r.hn
            LEFT JOIN hospcode hc ON hc.hospcode = COALESCE(NULLIF(r.refer_hospcode, ''), r.hospcode)
            LEFT JOIN ipt i ON i.vn = r.vn
            LEFT JOIN ward w ON w.ward = i.ward
            WHERE r.refer_date BETWEEN ? AND ?
            ORDER BY r.refer_date DESC
            LIMIT 2000
        ", [$d['start_date'], $d['end_date']]);

        $total = count($raw);
        $admitted = 0;
        $byMonth = [];
        $byHosp = [];
        $rows = [];

        foreach ($raw as $r) {
            $ok = !empty($r->an);
            if ($ok) $admitted++;
            $ym = substr((string) $r->refer_date, 0, 7);
            $byMonth[$ym] ??= ['a' => 0, 'b' => 0];
            $byMonth[$ym]['b']++;
            if ($ok) $byMonth[$ym]['a']++;
            $byHosp[$r->from_hosp] = ($byHosp[$r->from_hosp] ?? 0) + 1;

            $rows[] = [
                'vn' => $r->vn,
                'hn' => $r->hn,
                'ptname' => trim($r->ptname),
                'refer_date' => $r->refer_date,
                'from_hosp' => $r->from_hosp,
                'icd10' => $r->icd10,
                'an' => $r->an ?: '-',
                'ward_name' => $r->ward_name ?: '-',
                'status' => $ok ? 'รับ Admit ต่อ' : 'ตรวจ OPD/ไม่ Admit',
                'status_class' => $ok ? 'text-bg-success' : 'text-bg-secondary',
                'is_risk' => !$ok,
            ];
        }

        $pct = $total > 0 ? round($admitted / $total * 100, 2) : 0.0;
        [$trendLabels, $trendValues] = $this->monthlyRateSeries($byMonth);
        arsort($byHosp);
        $topHosp = array_slice($byHosp, 0, 10, true);

        return $this->renderReport($d, [
            'spCode' => 'SP3.2.01',
            'spColor' => '#3478b5',
            'accent' => '#059669',
            'icon' => 'fas fa-rotate-left',
            'backRoute' => 'hosxp.refer.index',
            'title' => 'การรับ Refer กลับมานอนรักษาต่อ (Refer Back)',
            'subtitle' => 'ข้อมูลจากทะเบียน Refer In (`referin`) เชื่อมผู้ป่วยใน (`ipt`) แยกตามโรงพยาบาลต้นทาง',
            'targetText' => '≥ 50%',
            'targetLineValue' => 50,
            'cards' => [
                ['label' => 'เคส Refer In ทั้งหมด (B)', 'value' => number_format($total) . ' ราย', 'sub' => 'ทะเบียน referin ในช่วงวันที่', 'color' => '#0e7490', 'icon' => 'fas fa-right-to-bracket'],
                ['label' => 'รับ Admit นอนรักษาต่อ (A)', 'value' => number_format($admitted) . ' ราย', 'sub' => 'เชื่อมพบ AN ในตาราง ipt', 'color' => '#16a34a', 'icon' => 'fas fa-bed-pulse'],
                ['label' => 'ร้อยละรับ Admit ต่อ (A/B)', 'value' => number_format($pct, 2) . '%', 'sub' => $pct >= 50 ? '✓ ผ่านเกณฑ์ (≥ 50%)' : '✕ ต่ำกว่าเกณฑ์ (≥ 50%)', 'color' => $pct >= 50 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'ไม่ Admit / ตรวจ OPD', 'value' => number_format(max(0, $total - $admitted)) . ' ราย', 'sub' => 'รับรักษาแบบผู้ป่วยนอก', 'color' => '#64748b', 'icon' => 'fas fa-user-check'],
            ],
            'trendTitle' => 'แนวโน้มร้อยละการรับ Refer Back นอนรักษาต่อรายเดือน',
            'trendDatasetLabel' => 'ร้อยละรับ Admit (%)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'จำนวนเคส Refer In แยกตามโรงพยาบาลต้นทาง',
            'breakdownDatasetLabel' => 'จำนวน (ราย)',
            'breakdownLabels' => array_keys($topHosp),
            'breakdownValues' => array_values($topHosp),
            'tableTitle' => 'รายชื่อผู้ป่วยรับส่งต่อ (Refer In / Refer Back)',
            'riskFilterLabel' => 'เฉพาะไม่ได้ Admit',
            'riskRowCount' => max(0, $total - $admitted),
            'columns' => [
                ['key' => 'refer_date', 'label' => 'วันที่รับส่งต่อ', 'type' => 'date'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'from_hosp', 'label' => 'รพ. ต้นทาง'],
                ['key' => 'icd10', 'label' => 'ICD-10'],
                ['key' => 'an', 'label' => 'AN'],
                ['key' => 'ward_name', 'label' => 'หอผู้ป่วย'],
                ['key' => 'status', 'label' => 'สถานะ', 'type' => 'badge'],
            ],
            'rows' => $rows,
        ]);
    }

    // =========================================================================
    // 6. งานเภสัชกรรม (Phar)
    // =========================================================================

    /** SP1.3.02: ความคลาดเคลื่อนทางยาระดับ E ขึ้นไป (= 0) */
    public function pharMedError(Request $request)
    {
        $d = $this->resolveDates($request);
        $raw = DB::connection('hosxp')->select("
            SELECT
                m.med_error_id, m.hn, m.vn, m.dep_type,
                LEFT(m.update_datetime, 10) AS err_date,
                CONCAT(COALESCE(p.pname,''), COALESCE(p.fname,''), ' ', COALESCE(p.lname,'')) AS ptname,
                COALESCE(di.name, m.icode, '-') AS drug_name,
                COALESCE(pt.med_error_process_type_name, '-') AS process_name,
                m.med_error_risk_type_id,
                LEFT(COALESCE(rt.med_error_risk_type_name, CONCAT('Level ', m.med_error_risk_type_id)), 10) AS risk_short,
                m.med_error_note_text
            FROM med_error m
            LEFT JOIN patient p ON p.hn = m.hn
            LEFT JOIN drugitems di ON di.icode = m.icode
            LEFT JOIN med_error_process_type pt ON pt.med_error_process_type_id = m.med_error_process_type_id
            LEFT JOIN med_error_risk_type rt ON rt.med_error_risk_type_id = m.med_error_risk_type_id
            WHERE m.update_datetime BETWEEN ? AND ?
            ORDER BY (m.med_error_risk_type_id >= 5) DESC, m.update_datetime DESC
            LIMIT 2000
        ", [$d['start_date'] . ' 00:00:00', $d['end_date'] . ' 23:59:59']);

        $total = count($raw);
        $levelEUp = 0;
        $byMonth = [];
        $byRisk = [];
        $rows = [];

        foreach ($raw as $r) {
            $severe = (int) $r->med_error_risk_type_id >= 5;
            if ($severe) $levelEUp++;
            $ym = substr((string) $r->err_date, 0, 7);
            $byMonth[$ym] = ($byMonth[$ym] ?? 0) + 1;
            $riskCat = trim((string) $r->risk_short);
            $byRisk[$riskCat] = ($byRisk[$riskCat] ?? 0) + 1;

            $rows[] = [
                'err_date' => $r->err_date,
                'hn' => $r->hn ?: '-',
                'ptname' => trim($r->ptname) ?: '-',
                'dep_type' => $r->dep_type ?: '-',
                'drug_name' => $r->drug_name,
                'process_name' => $r->process_name,
                'risk_short' => $riskCat,
                'risk_short_class' => $severe ? 'text-bg-danger' : 'text-bg-info',
                'note' => \Illuminate\Support\Str::limit((string) $r->med_error_note_text, 120),
                'is_risk' => $severe,
            ];
        }

        [$trendLabels, $trendValues] = $this->monthlyCountSeries($byMonth);
        ksort($byRisk);

        return $this->renderReport($d, [
            'spCode' => 'SP1.3.02',
            'spColor' => '#23845e',
            'accent' => '#7c3aed',
            'icon' => 'fas fa-pills',
            'backRoute' => 'hosxp.phar.index',
            'title' => 'ความคลาดเคลื่อนทางยาระดับ E ขึ้นไป (Medication Error)',
            'subtitle' => 'ข้อมูลจากระบบบันทึก Medication Error ใน HOSxP (`med_error`) แยกระดับความรุนแรง Category A–I',
            'targetText' => '= 0 ครั้ง',
            'cards' => [
                ['label' => 'รายงาน Med Error ทั้งหมด', 'value' => number_format($total) . ' ครั้ง', 'sub' => 'ทุกระดับความรุนแรง (A–I)', 'color' => '#0e7490', 'icon' => 'fas fa-clipboard-list'],
                ['label' => 'ระดับ E ขึ้นไป (A)', 'value' => number_format($levelEUp) . ' ครั้ง', 'sub' => 'Category E–I (เป็นอันตรายต่อผู้ป่วย)', 'color' => $levelEUp === 0 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-triangle-exclamation'],
                ['label' => 'สถานะตามเกณฑ์ (= 0)', 'value' => $levelEUp === 0 ? '✓ ผ่าน' : '✕ ไม่ผ่าน', 'sub' => $levelEUp === 0 ? 'ไม่พบอุบัติการณ์ระดับ E ขึ้นไป' : 'ต้องทำ RCA และป้องกันซ้ำ', 'color' => $levelEUp === 0 ? '#16a34a' : '#dc2626', 'icon' => 'fas fa-bullseye'],
                ['label' => 'ระดับ A–D (Near Miss)', 'value' => number_format(max(0, $total - $levelEUp)) . ' ครั้ง', 'sub' => 'ดักจับได้ก่อนถึง/ไม่เป็นอันตราย', 'color' => '#7c3aed', 'icon' => 'fas fa-shield-halved'],
            ],
            'trendTitle' => 'จำนวนรายงานความคลาดเคลื่อนทางยา (ทุกระดับ) รายเดือน',
            'trendDatasetLabel' => 'จำนวน (ครั้ง)',
            'trendLabels' => $trendLabels,
            'trendValues' => $trendValues,
            'breakdownTitle' => 'แยกตามระดับความรุนแรง (Category A–I)',
            'breakdownDatasetLabel' => 'จำนวน (ครั้ง)',
            'breakdownLabels' => array_keys($byRisk),
            'breakdownValues' => array_values($byRisk),
            'tableTitle' => 'รายการบันทึกความคลาดเคลื่อนทางยา (med_error)',
            'riskFilterLabel' => 'เฉพาะระดับ E ขึ้นไป',
            'riskRowCount' => $levelEUp,
            'columns' => [
                ['key' => 'err_date', 'label' => 'วันที่', 'type' => 'date'],
                ['key' => 'hn', 'label' => 'HN'],
                ['key' => 'ptname', 'label' => 'ชื่อ-สกุล'],
                ['key' => 'dep_type', 'label' => 'แผนก'],
                ['key' => 'drug_name', 'label' => 'รายการยา'],
                ['key' => 'process_name', 'label' => 'ขั้นตอน'],
                ['key' => 'risk_short', 'label' => 'ระดับ', 'type' => 'badge'],
                ['key' => 'note', 'label' => 'รายละเอียด'],
            ],
            'rows' => $rows,
        ]);
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function resolveDates(Request $request): array
    {
        $now = now();
        $defaultBudgetYear = $now->month >= 10 ? $now->year + 544 : $now->year + 543;
        $budgetYear = (int) ($request->query('budget_year') ?: $defaultBudgetYear);

        $defaultStart = ($budgetYear - 544) . '-10-01';
        $defaultEnd = ($budgetYear - 543) . '-09-30';
        $startDate = (string) ($request->query('start_date') ?: $defaultStart);
        $endDate = (string) ($request->query('end_date') ?: $defaultEnd);

        $budgetYears = collect();
        if (Schema::hasTable('budget_year')) {
            $budgetYears = DB::table('budget_year')->select('LEAVE_YEAR_ID')->orderByDesc('LEAVE_YEAR_ID')->get();
        }
        if ($budgetYears->isEmpty()) {
            for ($y = $defaultBudgetYear + 1; $y >= $defaultBudgetYear - 5; $y--) {
                $budgetYears->push((object) ['LEAVE_YEAR_ID' => $y]);
            }
        }

        return [
            'budget_year' => $budgetYear,
            'budget_year_select' => $budgetYears,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    private function renderReport(array $dates, array $payload)
    {
        $smartKpiUrl = null;
        try {
            if (Schema::hasTable('kpi_strategy_links') && Schema::hasTable('kpi_items')) {
                $spCode = (string) ($payload['spCode'] ?? '');
                $link = KpiStrategyLink::where('sp_code', $spCode)
                    ->whereHas('item', fn ($q) => $q->where('budget_year', $dates['budget_year'])->where('active', 'Y'))
                    ->first();
                if ($link) {
                    $smartKpiUrl = route('kpi.show', $link->item_id);
                } elseif (str_starts_with($spCode, 'PCT-')) {
                    $item = \App\Models\KpiItem::where('budget_year', $dates['budget_year'])
                        ->where('active', 'Y')
                        ->whereHas('template', fn ($q) => $q->where('code', $spCode))
                        ->first();
                    $smartKpiUrl = $item
                        ? route('kpi.show', $item->id)
                        : route('kpi.teams', ['year' => $dates['budget_year']]);
                } else {
                    $smartKpiUrl = route('kpi.org', ['year' => $dates['budget_year']]);
                }
            }
        } catch (\Throwable $e) {
            $smartKpiUrl = null;
        }

        return view('hosxp.partials._kpi_report', $dates + $payload + [
            'smartKpiUrl' => $smartKpiUrl,
        ]);
    }

    private function ymThai(string $ym): string
    {
        [$y, $m] = array_pad(explode('-', $ym), 2, 1);

        return (self::THAI_MONTHS[(int) $m] ?? $m) . ' ' . (((int) $y + 543) % 100);
    }

    private function monthlyRateSeries(array $byMonth): array
    {
        ksort($byMonth);
        $labels = [];
        $values = [];
        foreach ($byMonth as $ym => $pair) {
            $labels[] = $this->ymThai($ym);
            $values[] = $pair['b'] > 0 ? round($pair['a'] / $pair['b'] * 100, 2) : 0;
        }

        return [$labels, $values];
    }

    private function monthlyCountSeries(array $byMonth): array
    {
        ksort($byMonth);
        $labels = [];
        $values = [];
        foreach ($byMonth as $ym => $cnt) {
            $labels[] = $this->ymThai($ym);
            $values[] = (int) $cnt;
        }

        return [$labels, $values];
    }
}
