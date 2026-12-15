<?php

namespace App\Http\Controllers\Hosxp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HmedController extends Controller
{
    public const SHIFT_OPTIONS = PhysicController::SHIFT_OPTIONS;

    public function index(Request $request)
    {
        $title = 'งานแพทย์แผนไทย';
        return view('hosxp.hmed.index', compact('title'));
    }

    /**
     * 1. สถิติผู้รับบริการแพทย์แผนไทย (OPD รองรับกรองเวร + รวมมูลค่ายาสมุนไพร did LIKE '4%')
     */
    public function service_stats(Request $request)
    {
        $title = 'สถิติผู้รับบริการแพทย์แผนไทย';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');
        $monthSql = $this->monthLabelSql('vstdate');

        $stats_opd = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(vstdate, '%Y-%m') AS ym,
                {$monthSql} AS month_name,
                COUNT(DISTINCT hn) AS total_hn,
                COUNT(DISTINCT vn) AS total_visit,
                SUM(sum_price_service + sum_price_other) AS total_sum_price,
                SUM(sum_price_service) AS total_sum_service,
                SUM(sum_price_other) AS total_sum_other,

                -- UCS
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN hn END) AS hn_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN sum_price_other ELSE 0 END) AS sum_price_other_ucs,

                -- OFC
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN hn END) AS hn_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN sum_price_other ELSE 0 END) AS sum_price_other_ofc,

                -- SSS
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN hn END) AS hn_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN sum_price_other ELSE 0 END) AS sum_price_other_sss,

                -- LGO
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN hn END) AS hn_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN sum_price_other ELSE 0 END) AS sum_price_other_lgo,

                -- Pay
                COUNT(DISTINCT CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN hn END) AS hn_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN 1 ELSE 0 END) AS visit_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN sum_price_service ELSE 0 END) AS sum_price_service_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN sum_price_other ELSE 0 END) AS sum_price_other_pay

            FROM (
                SELECT
                    o.vn, o.hn, o.vstdate,
                    p.hipdata_code, p.paidst,
                    COALESCE(o1.sum_price_service, 0) AS sum_price_service,
                    COALESCE(o1.sum_price_herb, 0) AS sum_price_other
                FROM ovst o
                LEFT JOIN pttype p ON p.pttype = o.pttype
                LEFT JOIN (
                    SELECT
                        ot.vn,
                        SUM(CASE WHEN n.income = '15' THEN ot.sum_price ELSE 0 END) AS sum_price_service,
                        SUM(CASE WHEN dr.did LIKE '4%' THEN ot.sum_price ELSE 0 END) AS sum_price_herb
                    FROM opitemrece ot
                    LEFT JOIN nondrugitems n ON n.icode = ot.icode
                    LEFT JOIN drugitems dr ON dr.icode = ot.icode
                    WHERE ot.rxdate BETWEEN ? AND ?
                      AND ot.vn IS NOT NULL AND ot.vn <> ''
                      AND (n.income = '15' OR dr.did LIKE '4%')
                      AND EXISTS (SELECT 1 FROM health_med_service hms2 WHERE hms2.vn = ot.vn)
                    GROUP BY ot.vn
                ) o1 ON o1.vn = o.vn
                WHERE o.vstdate BETWEEN ? AND ?
                  AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
                  {$shiftCondition}
            ) AS a
            GROUP BY YEAR(vstdate), MONTH(vstdate)
            ORDER BY YEAR(vstdate), MONTH(vstdate)
        ", [$start_date, $end_date, $start_date, $end_date]);

        return view('hosxp.hmed.service_stats', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'stats_opd'
        ));
    }

    /**
     * 2. 20 อันดับโรค แพทย์แผนไทย (รองรับกรองเวร)
     */
    public function top20_diag(Request $request)
    {
        $title = '20 อันดับโรค แพทย์แผนไทย';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');

        $diag_top20 = DB::connection('hosxp')->select("
            SELECT
                v.pdx AS code,
                i.name AS name,
                i.tname AS tname,
                CONCAT('[', v.pdx, '] ', i.name) AS full_name,
                COUNT(v.pdx) AS sum,
                SUM(CASE WHEN v.sex = 1 THEN 1 ELSE 0 END) AS male,
                SUM(CASE WHEN v.sex = 2 THEN 1 ELSE 0 END) AS female
            FROM vn_stat v
            INNER JOIN ovst o ON o.vn = v.vn
            LEFT OUTER JOIN icd101 i ON i.code = v.pdx
            WHERE v.vstdate BETWEEN ? AND ?
              AND o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = v.vn)
              {$shiftCondition}
            GROUP BY v.pdx, i.name, i.tname
            ORDER BY sum DESC
            LIMIT 20
        ", [$start_date, $end_date, $start_date, $end_date]);

        return view('hosxp.hmed.top20_diag', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'diag_top20'
        ));
    }

    /**
     * 3. มูลค่าการให้บริการแพทย์แผนไทย (หัตถการหมวด 15 + ยาสมุนไพร รหัส 4xxxx + รายการอื่น ๆ)
     */
    public function service_value(Request $request)
    {
        $title = 'มูลค่าการให้บริการแพทย์แผนไทย';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');

        $params = [$start_date, $end_date, $start_date, $end_date];

        // 1. หัตถการแพทย์แผนไทย (Income 15)
        $data_hmed = DB::connection('hosxp')->select("
            SELECT
                n.`name`,
                ot.icode,
                SUM(ot.qty) AS qty,
                MAX(ot.unitprice) AS unitprice,
                SUM(ot.sum_price) AS sum_price,
                SUM(CASE WHEN p.sex = '1' THEN 1 ELSE 0 END) AS male,
                SUM(CASE WHEN p.sex = '2' THEN 1 ELSE 0 END) AS female
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            INNER JOIN nondrugitems n ON n.icode = ot.icode
            INNER JOIN patient p ON p.hn = o.hn
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
              AND n.income IN ('15')
            GROUP BY ot.icode, n.`name`
            ORDER BY sum_price DESC
        ", $params);

        // 2. ยาสมุนไพร (drugitems.did LIKE '4%')
        $data_herb = DB::connection('hosxp')->select("
            SELECT
                dr.`name`,
                ot.icode,
                SUM(ot.qty) AS qty,
                MAX(ot.unitprice) AS unitprice,
                SUM(ot.sum_price) AS sum_price,
                SUM(CASE WHEN p.sex = '1' THEN 1 ELSE 0 END) AS male,
                SUM(CASE WHEN p.sex = '2' THEN 1 ELSE 0 END) AS female
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            INNER JOIN drugitems dr ON dr.icode = ot.icode
            INNER JOIN patient p ON p.hn = o.hn
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
              AND dr.did LIKE '4%'
            GROUP BY ot.icode, dr.`name`
            ORDER BY sum_price DESC
        ", $params);

        // 3. รายการอื่น ๆ (nondrugitems ที่ไม่ใช่หมวด 15)
        $data_other = DB::connection('hosxp')->select("
            SELECT
                n.`name`,
                ot.icode,
                SUM(ot.qty) AS qty,
                MAX(ot.unitprice) AS unitprice,
                SUM(ot.sum_price) AS sum_price,
                SUM(CASE WHEN p.sex = '1' THEN 1 ELSE 0 END) AS male,
                SUM(CASE WHEN p.sex = '2' THEN 1 ELSE 0 END) AS female
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            INNER JOIN nondrugitems n ON n.icode = ot.icode
            INNER JOIN patient p ON p.hn = o.hn
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
              AND n.income NOT IN ('15')
            GROUP BY ot.icode, n.`name`
            ORDER BY sum_price DESC
            LIMIT 100
        ", $params);

        return view('hosxp.hmed.service_value', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'data_hmed', 'data_herb', 'data_other'
        ));
    }

    /**
     * 4. [แผนธุรกิจ #1] เปรียบเทียบเวรเช้า วันหยุด และเวร BD แพทย์แผนไทย
     */
    public function shift_compare(Request $request)
    {
        $title = 'เปรียบเทียบเวรเช้า วันหยุด และเวร BD แพทย์แผนไทย';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $monthSql = $this->monthLabelSql('vstdate');
        $shiftCase = "
            CASE
                WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN 'bd'
                WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NOT NULL THEN 'morning_holiday'
                WHEN o.vsttime < '16:00:00' THEN 'morning_workday'
                ELSE 'other'
            END
        ";

        $shift_rows = DB::connection('hosxp')->select("
            SELECT
                shift_key,
                COUNT(DISTINCT hn) AS unique_hn,
                COUNT(DISTINCT vn) AS total_visits,
                COUNT(DISTINCT vstdate) AS service_days,
                SUM(service_rev) AS service_rev,
                SUM(herb_rev) AS herb_rev,
                SUM(service_rev + herb_rev) AS total_rev,
                SUM(CASE WHEN hipdata_code = 'UCS' AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ucs,
                SUM(CASE WHEN hipdata_code IN ('OFC','LGO') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ofc_lgo,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_sss,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9') OR hipdata_code NOT IN ('UCS','OFC','LGO','SSS','SSI') OR hipdata_code IS NULL) THEN 1 ELSE 0 END) AS visit_pay
            FROM (
                SELECT
                    o.vn, o.hn, o.vstdate,
                    {$shiftCase} AS shift_key,
                    p.hipdata_code, p.paidst,
                    COALESCE(rev.service_rev, 0) AS service_rev,
                    COALESCE(rev.herb_rev, 0) AS herb_rev
                FROM ovst o
                LEFT JOIN holiday h ON h.holiday_date = o.vstdate
                LEFT JOIN pttype p ON p.pttype = o.pttype
                LEFT JOIN (
                    SELECT
                        ot.vn,
                        SUM(CASE WHEN n.income = '15' THEN ot.sum_price ELSE 0 END) AS service_rev,
                        SUM(CASE WHEN dr.did LIKE '4%' THEN ot.sum_price ELSE 0 END) AS herb_rev
                    FROM opitemrece ot
                    LEFT JOIN nondrugitems n ON n.icode = ot.icode
                    LEFT JOIN drugitems dr ON dr.icode = ot.icode
                    WHERE ot.rxdate BETWEEN ? AND ?
                      AND ot.vn IS NOT NULL AND ot.vn <> ''
                      AND (n.income = '15' OR dr.did LIKE '4%')
                      AND EXISTS (SELECT 1 FROM health_med_service hms2 WHERE hms2.vn = ot.vn)
                    GROUP BY ot.vn
                ) rev ON rev.vn = o.vn
                WHERE o.vstdate BETWEEN ? AND ?
                  AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
            ) t
            WHERE shift_key IN ('morning_workday', 'morning_holiday', 'bd')
            GROUP BY shift_key
        ", [$start_date, $end_date, $start_date, $end_date]);

        $shiftMap = collect($shift_rows)->keyBy('shift_key');
        $shift_summary = [];
        foreach ([
            'morning_workday' => ['label' => 'เวรเช้า วันทำการ (00.00–16.00)', 'color' => '#3b82f6'],
            'morning_holiday' => ['label' => 'เวรเช้า วันหยุด (00.00–16.00)', 'color' => '#10b981'],
            'bd' => ['label' => 'เวร BD นอกเวลา (16.00–20.00)', 'color' => '#f59e0b'],
        ] as $key => $meta) {
            $r = $shiftMap->get($key);
            $visits = (int) ($r->total_visits ?? 0);
            $days = (int) ($r->service_days ?? 0);
            $totalRev = (float) ($r->total_rev ?? 0);
            $shift_summary[$key] = (object) [
                'key' => $key,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'unique_hn' => (int) ($r->unique_hn ?? 0),
                'total_visits' => $visits,
                'service_days' => $days,
                'avg_visits_per_day' => $days > 0 ? round($visits / $days, 1) : 0,
                'service_rev' => (float) ($r->service_rev ?? 0),
                'herb_rev' => (float) ($r->herb_rev ?? 0),
                'total_rev' => $totalRev,
                'avg_rev_per_visit' => $visits > 0 ? round($totalRev / $visits, 2) : 0,
                'visit_ucs' => (int) ($r->visit_ucs ?? 0),
                'visit_ofc_lgo' => (int) ($r->visit_ofc_lgo ?? 0),
                'visit_sss' => (int) ($r->visit_sss ?? 0),
                'visit_pay' => (int) ($r->visit_pay ?? 0),
            ];
        }

        $monthly_compare = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(vstdate, '%Y-%m') AS ym,
                {$monthSql} AS month_name,
                COUNT(DISTINCT CASE WHEN shift_key = 'morning_workday' THEN vn END) AS workday_visits,
                SUM(CASE WHEN shift_key = 'morning_workday' THEN total_rev ELSE 0 END) AS workday_rev,
                COUNT(DISTINCT CASE WHEN shift_key = 'morning_holiday' THEN vn END) AS holiday_visits,
                SUM(CASE WHEN shift_key = 'morning_holiday' THEN total_rev ELSE 0 END) AS holiday_rev,
                COUNT(DISTINCT CASE WHEN shift_key = 'bd' THEN vn END) AS bd_visits,
                SUM(CASE WHEN shift_key = 'bd' THEN total_rev ELSE 0 END) AS bd_rev
            FROM (
                SELECT
                    o.vn, o.vstdate,
                    {$shiftCase} AS shift_key,
                    COALESCE(rev.total_rev, 0) AS total_rev
                FROM ovst o
                LEFT JOIN holiday h ON h.holiday_date = o.vstdate
                LEFT JOIN (
                    SELECT ot.vn, SUM(ot.sum_price) AS total_rev
                    FROM opitemrece ot
                    LEFT JOIN nondrugitems n ON n.icode = ot.icode
                    LEFT JOIN drugitems dr ON dr.icode = ot.icode
                    WHERE ot.rxdate BETWEEN ? AND ?
                      AND ot.vn IS NOT NULL AND ot.vn <> ''
                      AND (n.income = '15' OR dr.did LIKE '4%')
                      AND EXISTS (SELECT 1 FROM health_med_service hms2 WHERE hms2.vn = ot.vn)
                    GROUP BY ot.vn
                ) rev ON rev.vn = o.vn
                WHERE o.vstdate BETWEEN ? AND ?
                  AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
            ) t
            GROUP BY YEAR(vstdate), MONTH(vstdate)
            ORDER BY YEAR(vstdate), MONTH(vstdate)
        ", [$start_date, $end_date, $start_date, $end_date]);

        $dow_rows = DB::connection('hosxp')->select("
            SELECT
                WEEKDAY(o.vstdate) AS dow_idx,
                COUNT(DISTINCT CASE WHEN o.vsttime < '16:00:00' THEN o.vn END) AS morning_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN o.vn END) AS bd_visits
            FROM ovst o
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
            GROUP BY WEEKDAY(o.vstdate)
            ORDER BY dow_idx
        ", [$start_date, $end_date]);

        $dayNames = ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์', 'อาทิตย์'];
        $dowMap = collect($dow_rows)->keyBy('dow_idx');
        $dow_compare = [];
        for ($i = 0; $i < 7; $i++) {
            $r = $dowMap->get($i);
            $dow_compare[] = (object) [
                'day_name' => $dayNames[$i],
                'morning_visits' => (int) ($r->morning_visits ?? 0),
                'bd_visits' => (int) ($r->bd_visits ?? 0),
            ];
        }

        $hourly_rows = DB::connection('hosxp')->select("
            SELECT
                HOUR(o.vsttime) AS hr,
                COUNT(DISTINCT CASE WHEN h.holiday_date IS NULL THEN o.vn END) AS workday_visits,
                COUNT(DISTINCT CASE WHEN h.holiday_date IS NOT NULL THEN o.vn END) AS holiday_visits
            FROM ovst o
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
            GROUP BY HOUR(o.vsttime)
            ORDER BY hr
        ", [$start_date, $end_date]);

        $hrMap = collect($hourly_rows)->keyBy('hr');
        $hourly_dist = [];
        for ($h = 5; $h <= 20; $h++) {
            $r = $hrMap->get($h);
            $hourly_dist[] = (object) [
                'hour_label' => sprintf('%02d:00', $h),
                'workday_visits' => (int) ($r->workday_visits ?? 0),
                'holiday_visits' => (int) ($r->holiday_visits ?? 0),
            ];
        }

        return view('hosxp.hmed.shift_compare', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift_summary', 'monthly_compare', 'dow_compare', 'hourly_dist'
        ));
    }

    /**
     * 5. [แผนธุรกิจ #2] วิเคราะห์บริการทำเงินและยาสมุนไพร (Service Mix & ROI) แพทย์แผนไทย
     */
    public function service_roi(Request $request)
    {
        $title = 'วิเคราะห์บริการทำเงินและยาสมุนไพร (Service Mix & ROI)';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');
        $monthSql = $this->monthLabelSql('o.vstdate');

        $categoryCase = "
            CASE
                WHEN dr.did LIKE '4%' THEN 'ยาสมุนไพรไทย (รหัส 4xxxx)'
                WHEN n.name LIKE '%ทับหม้อเกลือ%' OR n.name LIKE '%หลังคลอด%' THEN 'บริบาลหญิงหลังคลอด / ทับหม้อเกลือ'
                WHEN n.name LIKE '%ฝังเข็ม%' THEN 'ฝังเข็ม / กระตุ้นไฟฟ้าฝังเข็ม'
                WHEN n.name LIKE '%อบไอน้ำ%' OR n.name LIKE '%อบสมุนไพร%' THEN 'อบไอน้ำสมุนไพร'
                WHEN n.name LIKE '%นวดและประคบ%' THEN 'นวดและประคบสมุนไพร'
                WHEN n.name LIKE '%ประคบ%' THEN 'ประคบสมุนไพร'
                WHEN n.name LIKE '%นวด%' THEN 'นวดเพื่อการบำบัดรักษา'
                ELSE 'หัตถการแพทย์แผนไทยอื่น ๆ'
            END
        ";

        $group_summary = DB::connection('hosxp')->select("
            SELECT
                {$categoryCase} AS category_name,
                COUNT(DISTINCT o.vn) AS total_visits,
                SUM(ot.qty) AS total_qty,
                SUM(ot.sum_price) AS total_rev,
                SUM(CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NULL THEN ot.sum_price ELSE 0 END) AS workday_rev,
                SUM(CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NOT NULL THEN ot.sum_price ELSE 0 END) AS holiday_rev,
                SUM(CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN ot.sum_price ELSE 0 END) AS bd_rev,
                SUM(CASE WHEN pt.hipdata_code = 'UCS' AND pt.paidst NOT IN ('01','03') THEN ot.sum_price ELSE 0 END) AS ucs_rev,
                SUM(CASE WHEN pt.hipdata_code IN ('OFC','LGO') AND pt.paidst NOT IN ('01','03') THEN ot.sum_price ELSE 0 END) AS ofc_lgo_rev,
                SUM(CASE WHEN pt.hipdata_code IN ('SSS','SSI') AND pt.paidst NOT IN ('01','03') THEN ot.sum_price ELSE 0 END) AS sss_rev
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            LEFT JOIN nondrugitems n ON n.icode = ot.icode
            LEFT JOIN drugitems dr ON dr.icode = ot.icode
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            LEFT JOIN pttype pt ON pt.pttype = COALESCE(ot.pttype, o.pttype)
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND (n.income = '15' OR dr.did LIKE '4%')
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
            GROUP BY category_name
            ORDER BY total_rev DESC
        ", [$start_date, $end_date, $start_date, $end_date]);

        $monthly_mix = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(o.vstdate, '%Y-%m') AS ym,
                {$monthSql} AS month_name,
                SUM(CASE WHEN n.income = '15' AND (n.name LIKE '%นวด%' OR n.name LIKE '%ประคบ%') THEN ot.sum_price ELSE 0 END) AS rev_massage,
                SUM(CASE WHEN dr.did LIKE '4%' THEN ot.sum_price ELSE 0 END) AS rev_herb,
                SUM(CASE WHEN n.income = '15' AND (n.name LIKE '%ทับหม้อเกลือ%' OR n.name LIKE '%หลังคลอด%') THEN ot.sum_price ELSE 0 END) AS rev_postnatal,
                SUM(CASE WHEN n.income = '15' AND (n.name LIKE '%ฝังเข็ม%' OR n.name LIKE '%อบ%') THEN ot.sum_price ELSE 0 END) AS rev_acu_steam
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            LEFT JOIN nondrugitems n ON n.icode = ot.icode
            LEFT JOIN drugitems dr ON dr.icode = ot.icode
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND (n.income = '15' OR dr.did LIKE '4%')
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
            GROUP BY YEAR(o.vstdate), MONTH(o.vstdate)
            ORDER BY YEAR(o.vstdate), MONTH(o.vstdate)
        ", [$start_date, $end_date, $start_date, $end_date]);

        $item_detail = DB::connection('hosxp')->select("
            SELECT
                ot.icode,
                COALESCE(n.name, dr.name) AS name,
                {$categoryCase} AS category_name,
                MAX(ot.unitprice) AS unitprice,
                SUM(ot.qty) AS total_qty,
                SUM(ot.sum_price) AS total_rev,
                SUM(CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NULL THEN ot.qty ELSE 0 END) AS workday_qty,
                SUM(CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NOT NULL THEN ot.qty ELSE 0 END) AS holiday_qty,
                SUM(CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN ot.qty ELSE 0 END) AS bd_qty
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            LEFT JOIN nondrugitems n ON n.icode = ot.icode
            LEFT JOIN drugitems dr ON dr.icode = ot.icode
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND (n.income = '15' OR dr.did LIKE '4%')
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
            GROUP BY ot.icode, name, category_name
            ORDER BY total_rev DESC
        ", [$start_date, $end_date, $start_date, $end_date]);

        $daysSpan = max(1, (int) ((strtotime($end_date) - strtotime($start_date)) / 86400) + 1);
        $months_span = max(1, round($daysSpan / 30.4375, 2));

        return view('hosxp.hmed.service_roi', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'group_summary', 'monthly_mix', 'item_detail', 'months_span'
        ));
    }

    /**
     * 6. [แผนธุรกิจ #3] ภาระงานและผลิตภาพรายผู้ให้บริการแพทย์แผนไทย
     */
    public function provider_workload(Request $request)
    {
        $title = 'ภาระงานและผลิตภาพรายผู้ให้บริการแพทย์แผนไทย';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');
        $monthSql = $this->monthLabelSql('o.vstdate');

        // ปันส่วนมูลค่าหัตถการหมวด 15 ของแต่ละ Visit ตามสัดส่วนจำนวนหัตถการของผู้ให้บริการใน Visit นั้นเพื่อไม่ให้นับซ้ำ
        $providers = DB::connection('hosxp')->select("
            SELECT
                COALESCE(NULLIF(CAST(hmso.health_med_provider_id AS CHAR), ''), '0') AS provider_code,
                COALESCE(NULLIF(hp.health_med_provider_full_name, ''), 'ไม่ระบุผู้ให้บริการ') AS provider_name,
                COUNT(DISTINCT o.hn) AS unique_hn,
                COUNT(DISTINCT hms.vn) AS total_visits,
                COUNT(hmso.health_med_service_operation_id) AS total_ops,
                COUNT(DISTINCT o.vstdate) AS working_days,
                COUNT(DISTINCT CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NULL THEN hms.vn END) AS workday_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NOT NULL THEN hms.vn END) AS holiday_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN hms.vn END) AS bd_visits,
                ROUND(SUM(COALESCE(vrev.svc_rev, 0) / GREATEST(COALESCE(vcnt.op_cnt, 1), 1)), 2) AS total_rev
            FROM health_med_service hms
            INNER JOIN ovst o ON o.vn = hms.vn
            INNER JOIN health_med_service_operation hmso ON hmso.health_med_service_id = hms.health_med_service_id
            LEFT JOIN health_med_provider hp ON hp.health_med_provider_id = hmso.health_med_provider_id
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            LEFT JOIN (
                SELECT health_med_service_id, COUNT(*) AS op_cnt
                FROM health_med_service_operation
                GROUP BY health_med_service_id
            ) vcnt ON vcnt.health_med_service_id = hms.health_med_service_id
            LEFT JOIN (
                SELECT ot.vn, SUM(ot.sum_price) AS svc_rev
                FROM opitemrece ot
                INNER JOIN nondrugitems n ON n.icode = ot.icode AND n.income = '15'
                WHERE ot.rxdate BETWEEN ? AND ?
                  AND ot.vn IS NOT NULL AND ot.vn <> ''
                  AND EXISTS (SELECT 1 FROM health_med_service h2 WHERE h2.vn = ot.vn)
                GROUP BY ot.vn
            ) vrev ON vrev.vn = hms.vn
            WHERE o.vstdate BETWEEN ? AND ?
              {$shiftCondition}
            GROUP BY provider_code, provider_name
            ORDER BY total_visits DESC
        ", [$start_date, $end_date, $start_date, $end_date]);

        $monthly_raw = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(o.vstdate, '%Y-%m') AS ym,
                {$monthSql} AS month_name,
                COALESCE(NULLIF(CAST(hmso.health_med_provider_id AS CHAR), ''), '0') AS provider_code,
                COUNT(DISTINCT hms.vn) AS visits
            FROM health_med_service hms
            INNER JOIN ovst o ON o.vn = hms.vn
            INNER JOIN health_med_service_operation hmso ON hmso.health_med_service_id = hms.health_med_service_id
            WHERE o.vstdate BETWEEN ? AND ?
              {$shiftCondition}
            GROUP BY YEAR(o.vstdate), MONTH(o.vstdate), provider_code
            ORDER BY YEAR(o.vstdate), MONTH(o.vstdate)
        ", [$start_date, $end_date]);

        $months = collect($monthly_raw)->unique('ym')->values();
        $topCodes = collect($providers)->take(6)->pluck('provider_code')->all();
        $monthly_series = [];
        foreach ($topCodes as $code) {
            $prov = collect($providers)->firstWhere('provider_code', $code);
            $byYm = collect($monthly_raw)->where('provider_code', $code)->keyBy('ym');
            $monthly_series[] = [
                'name' => $prov->provider_name,
                'data' => $months->map(fn ($m) => (int) ($byYm->get($m->ym)->visits ?? 0))->values()->all(),
            ];
        }
        $month_labels = $months->pluck('month_name')->values()->all();

        // Top 10 หัตถการตามตำแหน่งร่างกาย (จาก health_med_service_operation)
        $top_operations = DB::connection('hosxp')->select("
            SELECT
                COALESCE(NULLIF(hoi.health_med_operation_item_name, ''), 'ไม่ระบุหัตถการ') AS op_name,
                COUNT(*) AS op_count,
                COUNT(DISTINCT hms.vn) AS visit_count
            FROM health_med_service hms
            INNER JOIN ovst o ON o.vn = hms.vn
            INNER JOIN health_med_service_operation hmso ON hmso.health_med_service_id = hms.health_med_service_id
            LEFT JOIN health_med_operation_item hoi ON hoi.health_med_operation_item_id = hmso.health_med_operation_item_id
            WHERE o.vstdate BETWEEN ? AND ?
              {$shiftCondition}
            GROUP BY op_name
            ORDER BY op_count DESC
            LIMIT 10
        ", [$start_date, $end_date]);

        $dept_totals = DB::connection('hosxp')->selectOne("
            SELECT
                COUNT(DISTINCT o.vn) AS total_visits,
                COUNT(DISTINCT o.hn) AS unique_hn,
                COUNT(DISTINCT o.vstdate) AS active_days
            FROM health_med_service hms
            INNER JOIN ovst o ON o.vn = hms.vn
            WHERE o.vstdate BETWEEN ? AND ?
              {$shiftCondition}
        ", [$start_date, $end_date]);

        return view('hosxp.hmed.provider_workload', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'providers', 'month_labels', 'monthly_series',
            'top_operations', 'dept_totals'
        ));
    }

    /**
     * 7. [แผนธุรกิจ #4] ฐานผู้ป่วย แหล่งส่งต่อ และการมาตามนัด แพทย์แผนไทย
     */
    public function patient_retention(Request $request)
    {
        $title = 'ฐานผู้ป่วย แหล่งส่งต่อ และการมาตามนัด แพทย์แผนไทย';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');
        $monthAppSql = $this->monthLabelSql('oapp.nextdate');

        $hn_stats = DB::connection('hosxp')->select("
            SELECT
                o.hn,
                COUNT(DISTINCT o.vn) AS visit_cnt,
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM ovst o_prev
                        INNER JOIN health_med_service h_prev ON h_prev.vn = o_prev.vn
                        WHERE o_prev.hn = o.hn AND o_prev.vstdate < ?
                    ) THEN 0 ELSE 1
                END AS is_new
            FROM ovst o
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
            GROUP BY o.hn
        ", [$start_date, $start_date, $end_date]);

        $totalHn = count($hn_stats);
        $totalVisits = 0;
        $newHn = 0;
        $repeatHn = 0;
        $multiVisitHn = 0;
        $freqBuckets = [
            '1 ครั้ง' => 0,
            '2–3 ครั้ง' => 0,
            '4–6 ครั้ง' => 0,
            '7–10 ครั้ง' => 0,
            'มากกว่า 10 ครั้ง' => 0,
        ];
        foreach ($hn_stats as $row) {
            $vc = (int) $row->visit_cnt;
            $totalVisits += $vc;
            if ((int) $row->is_new === 1) {
                $newHn++;
            } else {
                $repeatHn++;
            }
            if ($vc >= 2) {
                $multiVisitHn++;
            }
            if ($vc === 1) {
                $freqBuckets['1 ครั้ง']++;
            } elseif ($vc <= 3) {
                $freqBuckets['2–3 ครั้ง']++;
            } elseif ($vc <= 6) {
                $freqBuckets['4–6 ครั้ง']++;
            } elseif ($vc <= 10) {
                $freqBuckets['7–10 ครั้ง']++;
            } else {
                $freqBuckets['มากกว่า 10 ครั้ง']++;
            }
        }

        $retention_kpi = (object) [
            'total_hn' => $totalHn,
            'total_visits' => $totalVisits,
            'visits_per_hn' => $totalHn > 0 ? round($totalVisits / $totalHn, 2) : 0,
            'new_hn' => $newHn,
            'repeat_hn' => $repeatHn,
            'new_pct' => $totalHn > 0 ? round(($newHn / $totalHn) * 100, 1) : 0,
            'multi_visit_hn' => $multiVisitHn,
            'multi_visit_pct' => $totalHn > 0 ? round(($multiVisitHn / $totalHn) * 100, 1) : 0,
        ];

        $age_gender = DB::connection('hosxp')->select("
            SELECT
                CASE
                    WHEN TIMESTAMPDIFF(YEAR, p.birthday, o.vstdate) < 15 THEN '1. ต่ำกว่า 15 ปี'
                    WHEN TIMESTAMPDIFF(YEAR, p.birthday, o.vstdate) BETWEEN 15 AND 29 THEN '2. 15–29 ปี'
                    WHEN TIMESTAMPDIFF(YEAR, p.birthday, o.vstdate) BETWEEN 30 AND 44 THEN '3. 30–44 ปี'
                    WHEN TIMESTAMPDIFF(YEAR, p.birthday, o.vstdate) BETWEEN 45 AND 59 THEN '4. 45–59 ปี'
                    WHEN TIMESTAMPDIFF(YEAR, p.birthday, o.vstdate) BETWEEN 60 AND 74 THEN '5. 60–74 ปี'
                    ELSE '6. 75 ปีขึ้นไป'
                END AS age_group,
                COUNT(DISTINCT o.hn) AS unique_hn,
                COUNT(DISTINCT CASE WHEN p.sex = '1' THEN o.hn END) AS male_hn,
                COUNT(DISTINCT CASE WHEN p.sex = '2' THEN o.hn END) AS female_hn
            FROM ovst o
            INNER JOIN patient p ON p.hn = o.hn
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
            GROUP BY age_group
            ORDER BY age_group
        ", [$start_date, $end_date]);

        $referral_sources = DB::connection('hosxp')->select("
            SELECT
                o.main_dep,
                COALESCE(NULLIF(d.department, ''), 'ไม่ระบุแผนก') AS department_name,
                COUNT(DISTINCT o.hn) AS unique_hn,
                COUNT(DISTINCT o.vn) AS total_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NULL THEN o.vn END) AS workday_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NOT NULL THEN o.vn END) AS holiday_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN o.vn END) AS bd_visits,
                SUM(COALESCE(rev.total_rev, 0)) AS total_rev
            FROM ovst o
            LEFT JOIN kskdepartment d ON d.depcode = o.main_dep
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            LEFT JOIN (
                SELECT ot.vn, SUM(ot.sum_price) AS total_rev
                FROM opitemrece ot
                LEFT JOIN nondrugitems n ON n.icode = ot.icode
                LEFT JOIN drugitems dr ON dr.icode = ot.icode
                WHERE ot.rxdate BETWEEN ? AND ?
                  AND ot.vn IS NOT NULL AND ot.vn <> ''
                  AND (n.income = '15' OR dr.did LIKE '4%')
                  AND EXISTS (SELECT 1 FROM health_med_service hms2 WHERE hms2.vn = ot.vn)
                GROUP BY ot.vn
            ) rev ON rev.vn = o.vn
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM health_med_service hms WHERE hms.vn = o.vn)
              {$shiftCondition}
            GROUP BY o.main_dep, department_name
            ORDER BY total_visits DESC
        ", [$start_date, $end_date, $start_date, $end_date]);

        $oapp_monthly = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(oapp.nextdate, '%Y-%m') AS ym,
                {$monthAppSql} AS month_name,
                COUNT(*) AS total_app,
                SUM(CASE WHEN EXISTS (
                    SELECT 1 FROM ovst o2 WHERE o2.hn = oapp.hn AND o2.vstdate = oapp.nextdate
                ) THEN 1 ELSE 0 END) AS came_app
            FROM oapp
            LEFT JOIN clinic c ON c.clinic = oapp.clinic
            LEFT JOIN kskdepartment kd ON kd.depcode = oapp.depcode
            WHERE oapp.nextdate BETWEEN ? AND ?
              AND (c.name LIKE '%แผนไทย%' OR kd.department LIKE '%แผนไทย%')
            GROUP BY YEAR(oapp.nextdate), MONTH(oapp.nextdate)
            ORDER BY YEAR(oapp.nextdate), MONTH(oapp.nextdate)
        ", [$start_date, $end_date]);

        $totalApp = collect($oapp_monthly)->sum('total_app');
        $cameApp = collect($oapp_monthly)->sum('came_app');
        $oapp_kpi = (object) [
            'total_app' => (int) $totalApp,
            'came_app' => (int) $cameApp,
            'noshow_app' => (int) ($totalApp - $cameApp),
            'show_rate' => $totalApp > 0 ? round(($cameApp / $totalApp) * 100, 1) : 0,
            'noshow_rate' => $totalApp > 0 ? round((($totalApp - $cameApp) / $totalApp) * 100, 1) : 0,
        ];

        return view('hosxp.hmed.patient_retention', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'retention_kpi', 'freqBuckets', 'age_gender',
            'referral_sources', 'oapp_monthly', 'oapp_kpi'
        ));
    }

    private function resolveShift(Request $request): string
    {
        $shift = (string) $request->input('shift', 'all');
        return array_key_exists($shift, self::SHIFT_OPTIONS) ? $shift : 'all';
    }

    private function buildShiftCondition(string $shift, string $alias = 'o'): string
    {
        return match ($shift) {
            'morning_all' => " AND {$alias}.vsttime < '16:00:00' ",
            'morning_workday' => " AND {$alias}.vsttime < '16:00:00' AND NOT EXISTS (SELECT 1 FROM holiday h_s WHERE h_s.holiday_date = {$alias}.vstdate) ",
            'morning_holiday' => " AND {$alias}.vsttime < '16:00:00' AND EXISTS (SELECT 1 FROM holiday h_s WHERE h_s.holiday_date = {$alias}.vstdate) ",
            'bd' => " AND {$alias}.vsttime >= '16:00:00' AND {$alias}.vsttime <= '20:00:00' ",
            default => '',
        };
    }

    private function monthLabelSql(string $col): string
    {
        return "
            CASE MONTH({$col})
                WHEN 10 THEN CONCAT('ต.ค. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 11 THEN CONCAT('พ.ย. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 12 THEN CONCAT('ธ.ค. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 1  THEN CONCAT('ม.ค. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 2  THEN CONCAT('ก.พ. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 3  THEN CONCAT('มี.ค. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 4  THEN CONCAT('เม.ย. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 5  THEN CONCAT('พ.ค. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 6  THEN CONCAT('มิ.ย. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 7  THEN CONCAT('ก.ค. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 8  THEN CONCAT('ส.ค. ', RIGHT(YEAR({$col})+543, 2))
                WHEN 9  THEN CONCAT('ก.ย. ', RIGHT(YEAR({$col})+543, 2))
            END
        ";
    }

    private function resolveDateRange(Request $request): array
    {
        $hasBudgetTable = Schema::hasTable('budget_year');

        if ($hasBudgetTable) {
            $budget_year_select = DB::table('budget_year')
                ->select('LEAVE_YEAR_ID', 'LEAVE_YEAR_NAME')
                ->orderByDesc('LEAVE_YEAR_ID')
                ->limit(7)
                ->get();
            $budget_year_now = DB::table('budget_year')
                ->whereDate('DATE_END', '>=', date('Y-m-d'))
                ->whereDate('DATE_BEGIN', '<=', date('Y-m-d'))
                ->value('LEAVE_YEAR_ID');
        } else {
            $currentFy = (int) date('n') >= 10 ? (int) date('Y') + 544 : (int) date('Y') + 543;
            $budget_year_now = $currentFy;
            $budget_year_select = collect(range($currentFy, $currentFy - 6))->map(fn ($y) => (object) [
                'LEAVE_YEAR_ID' => $y,
                'LEAVE_YEAR_NAME' => 'ปีงบประมาณ ' . $y,
            ]);
        }

        $budget_year = $request->budget_year ?: $budget_year_now;

        if ($request->start_date && $request->end_date && $request->budget_year_changed != '1') {
            $start_date = $request->start_date;
            $end_date = $request->end_date;
            if ($hasBudgetTable) {
                $matched_year = DB::table('budget_year')
                    ->where('DATE_BEGIN', '<=', $start_date)
                    ->where('DATE_END', '>=', $start_date)
                    ->value('LEAVE_YEAR_ID');
                if ($matched_year) {
                    $budget_year = $matched_year;
                }
            }
        } else {
            $year_data = $hasBudgetTable
                ? DB::table('budget_year')->where('LEAVE_YEAR_ID', $budget_year)->first()
                : null;
            if ($year_data) {
                $start_date = $year_data->DATE_BEGIN;
                $end_date = $year_data->DATE_END;
            } else {
                $start_date = ($budget_year - 544) . '-10-01';
                $end_date = ($budget_year - 543) . '-09-30';
            }
        }

        return [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'budget_year' => $budget_year,
            'budget_year_select' => $budget_year_select,
        ];
    }
}
