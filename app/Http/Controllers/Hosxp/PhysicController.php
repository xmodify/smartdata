<?php

namespace App\Http\Controllers\Hosxp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PhysicController extends Controller
{
    public const SHIFT_OPTIONS = [
        'all' => 'ทุกเวร (ทั้งหมด)',
        'morning_all' => 'เวรเช้าทั้งหมด (00.00–16.00)',
        'morning_workday' => 'เวรเช้า วันทำการ (00.00–16.00)',
        'morning_holiday' => 'เวรเช้า วันหยุด (00.00–16.00)',
        'bd' => 'เวร BD นอกเวลา (16.00–20.00)',
    ];

    public function index(Request $request)
    {
        $title = 'งานกายภาพบำบัด';
        return view('hosxp.physic.index', compact('title'));
    }

    /**
     * 1. สถิติผู้รับบริการกายภาพบำบัด (OPD รองรับกรองเวรเช้า/วันหยุด/BD + แก้บั๊ก IPD ดึงจาก opitemrece)
     */
    public function service_stats(Request $request)
    {
        $title = 'สถิติผู้รับบริการกายภาพบำบัด';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');
        $monthOpdSql = $this->monthLabelSql('vstdate');
        $monthIpdSql = $this->monthLabelSql('dchdate');

        // OPD Query
        $stats_opd = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(vstdate, '%Y-%m') AS ym,
                {$monthOpdSql} AS month_name,
                COUNT(DISTINCT hn) AS total_hn,
                COUNT(DISTINCT vn) AS total_visit,
                SUM(sum_price_service + sum_price_inst) AS total_sum_price,
                SUM(sum_price_service) AS total_sum_service,
                SUM(sum_price_inst) AS total_sum_inst,

                -- UCS
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN hn END) AS hn_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN sum_price_inst ELSE 0 END) AS sum_price_inst_ucs,

                -- OFC
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN hn END) AS hn_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN sum_price_inst ELSE 0 END) AS sum_price_inst_ofc,

                -- SSS
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN hn END) AS hn_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN sum_price_inst ELSE 0 END) AS sum_price_inst_sss,

                -- LGO
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN hn END) AS hn_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN sum_price_inst ELSE 0 END) AS sum_price_inst_lgo,

                -- Pay
                COUNT(DISTINCT CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN hn END) AS hn_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN 1 ELSE 0 END) AS visit_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN sum_price_service ELSE 0 END) AS sum_price_service_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN sum_price_inst ELSE 0 END) AS sum_price_inst_pay

            FROM (
                SELECT
                    o.vn, o.hn, o.vstdate,
                    p.hipdata_code, p.paidst,
                    COALESCE(o1.sum_price_service, 0) AS sum_price_service,
                    COALESCE(o1.sum_price_inst, 0) AS sum_price_inst
                FROM ovst o
                LEFT JOIN pttype p ON p.pttype = o.pttype
                LEFT JOIN (
                    SELECT
                        ot.vn,
                        SUM(CASE WHEN n.income = '14' THEN ot.sum_price ELSE 0 END) AS sum_price_service,
                        SUM(CASE WHEN n.income = '02' THEN ot.sum_price ELSE 0 END) AS sum_price_inst
                    FROM opitemrece ot
                    INNER JOIN nondrugitems n ON n.icode = ot.icode
                    WHERE n.income IN ('02', '14')
                      AND ot.rxdate BETWEEN ? AND ?
                      AND ot.vn IS NOT NULL AND ot.vn <> ''
                      AND EXISTS (SELECT 1 FROM physic_list pl_r WHERE pl_r.vn = ot.vn)
                    GROUP BY ot.vn
                ) o1 ON o1.vn = o.vn
                WHERE o.vstdate BETWEEN ? AND ?
                  AND EXISTS (SELECT 1 FROM physic_list p_list WHERE p_list.vn = o.vn)
                  {$shiftCondition}
            ) AS a
            GROUP BY YEAR(vstdate), MONTH(vstdate)
            ORDER BY YEAR(vstdate), MONTH(vstdate)
        ", [$start_date, $end_date, $start_date, $end_date]);

        // IPD Query (แก้ไขให้ดึงจากผู้ป่วยในที่มีค่าบริการกายภาพ income=14 ใน opitemrece หรือ physic_plan โดยใช้ ipt.pttype ไม่ซ้ำแถว)
        $stats_ipd = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(dchdate, '%Y-%m') AS ym,
                {$monthIpdSql} AS month_name,
                COUNT(DISTINCT hn) AS total_hn,
                COUNT(DISTINCT an) AS total_visit,
                SUM(sum_price_service + sum_price_inst) AS total_sum_price,
                SUM(sum_price_service) AS total_sum_service,
                SUM(sum_price_inst) AS total_sum_inst,

                -- UCS
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN hn END) AS hn_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_ucs,
                SUM(CASE WHEN hipdata_code IN ('UCS') AND paidst NOT IN ('01','03') THEN sum_price_inst ELSE 0 END) AS sum_price_inst_ucs,

                -- OFC
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN hn END) AS hn_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_ofc,
                SUM(CASE WHEN hipdata_code IN ('OFC') AND paidst NOT IN ('01','03') THEN sum_price_inst ELSE 0 END) AS sum_price_inst_ofc,

                -- SSS
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN hn END) AS hn_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN sum_price_inst ELSE 0 END) AS sum_price_inst_sss,

                -- LGO
                COUNT(DISTINCT CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN hn END) AS hn_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN sum_price_service ELSE 0 END) AS sum_price_service_lgo,
                SUM(CASE WHEN hipdata_code IN ('LGO') AND paidst NOT IN ('01','03') THEN sum_price_inst ELSE 0 END) AS sum_price_inst_lgo,

                -- Pay
                COUNT(DISTINCT CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN hn END) AS hn_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN 1 ELSE 0 END) AS visit_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN sum_price_service ELSE 0 END) AS sum_price_service_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9')) THEN sum_price_inst ELSE 0 END) AS sum_price_inst_pay

            FROM (
                SELECT
                    i.an, i.hn, i.dchdate,
                    p.hipdata_code, p.paidst,
                    SUM(CASE WHEN n.income = '14' THEN ot.sum_price ELSE 0 END) AS sum_price_service,
                    SUM(CASE WHEN n.income = '02' THEN ot.sum_price ELSE 0 END) AS sum_price_inst
                FROM ipt i
                INNER JOIN opitemrece ot ON ot.an = i.an
                INNER JOIN nondrugitems n ON n.icode = ot.icode AND n.income IN ('02', '14')
                LEFT JOIN pttype p ON p.pttype = i.pttype
                WHERE i.dchdate BETWEEN ? AND ?
                GROUP BY i.an, i.hn, i.dchdate, p.hipdata_code, p.paidst
                HAVING SUM(CASE WHEN n.income = '14' THEN 1 ELSE 0 END) > 0
            ) AS a
            GROUP BY YEAR(dchdate), MONTH(dchdate)
            ORDER BY YEAR(dchdate), MONTH(dchdate)
        ", [$start_date, $end_date]);

        return view('hosxp.physic.service_stats', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'stats_opd', 'stats_ipd'
        ));
    }

    /**
     * 2. 20 อันดับโรค กายภาพบำบัด (รองรับกรองเวรเช้า/วันหยุด/BD)
     */
    public function top20_diag(Request $request)
    {
        $title = '20 อันดับโรค กายภาพบำบัด';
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
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = v.vn)
              {$shiftCondition}
            GROUP BY v.pdx, i.name, i.tname
            ORDER BY sum DESC
            LIMIT 20
        ", [$start_date, $end_date, $start_date, $end_date]);

        return view('hosxp.physic.top20_diag', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'diag_top20'
        ));
    }

    /**
     * 3. มูลค่าการให้บริการกายภาพบำบัด (รองรับกรองเวรเช้า/วันหยุด/BD)
     */
    public function service_value(Request $request)
    {
        $title = 'มูลค่าการให้บริการกายภาพบำบัด';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');

        $baseQuery = function (string $incomeWhere, bool $requirePhysicList = true) use ($shiftCondition) {
            $physicExists = $requirePhysicList
                ? 'AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)'
                : '';

            return "
                SELECT
                    n.`name`,
                    ot.icode,
                    SUM(ot.qty) AS qty,
                    MAX(ot.unitprice) AS unitprice,
                    SUM(ot.sum_price) AS sum_price,
                    SUM(CASE WHEN p.sex = '1' THEN 1 ELSE 0 END) AS male,
                    SUM(CASE WHEN p.sex = '2' THEN 1 ELSE 0 END) AS female,

                    SUM(ot.qty) AS total_qty,
                    SUM(ot.sum_price) AS total_price,
                    SUM(CASE WHEN pt.hipdata_code = 'UCS' AND pt.paidst NOT IN ('01','03') THEN ot.qty ELSE 0 END) AS ucs_qty,
                    SUM(CASE WHEN pt.hipdata_code = 'UCS' AND pt.paidst NOT IN ('01','03') THEN ot.sum_price ELSE 0 END) AS ucs_price,
                    SUM(CASE WHEN pt.hipdata_code = 'OFC' AND pt.paidst NOT IN ('01','03') THEN ot.qty ELSE 0 END) AS ofc_qty,
                    SUM(CASE WHEN pt.hipdata_code = 'OFC' AND pt.paidst NOT IN ('01','03') THEN ot.sum_price ELSE 0 END) AS ofc_price,
                    SUM(CASE WHEN pt.hipdata_code = 'LGO' AND pt.paidst NOT IN ('01','03') THEN ot.qty ELSE 0 END) AS lgo_qty,
                    SUM(CASE WHEN pt.hipdata_code = 'LGO' AND pt.paidst NOT IN ('01','03') THEN ot.sum_price ELSE 0 END) AS lgo_price,
                    SUM(CASE WHEN pt.hipdata_code IN ('SSS', 'SSI') AND pt.paidst NOT IN ('01','03') THEN ot.qty ELSE 0 END) AS sss_qty,
                    SUM(CASE WHEN pt.hipdata_code IN ('SSS', 'SSI') AND pt.paidst NOT IN ('01','03') THEN ot.sum_price ELSE 0 END) AS sss_price,
                    SUM(CASE WHEN (pt.paidst IN ('01','03') OR pt.hipdata_code IN ('A1','A9') OR pt.hipdata_code NOT IN ('UCS','OFC','LGO','SSS','SSI') OR pt.hipdata_code IS NULL) THEN ot.qty ELSE 0 END) AS other_qty,
                    SUM(CASE WHEN (pt.paidst IN ('01','03') OR pt.hipdata_code IN ('A1','A9') OR pt.hipdata_code NOT IN ('UCS','OFC','LGO','SSS','SSI') OR pt.hipdata_code IS NULL) THEN ot.sum_price ELSE 0 END) AS other_price
                FROM ovst o
                INNER JOIN opitemrece ot ON ot.vn = o.vn
                INNER JOIN nondrugitems n ON n.icode = ot.icode
                INNER JOIN patient p ON p.hn = o.hn
                LEFT JOIN pttype pt ON pt.pttype = COALESCE(ot.pttype, o.pttype)
                WHERE o.vstdate BETWEEN ? AND ?
                  AND ot.rxdate BETWEEN ? AND ?
                  {$physicExists}
                  {$shiftCondition}
                  AND {$incomeWhere}
                GROUP BY ot.icode, n.`name`
                ORDER BY sum_price DESC
            ";
        };

        $params = [$start_date, $end_date, $start_date, $end_date];
        $data_pt = DB::connection('hosxp')->select($baseQuery("n.income IN ('14')", true), $params);
        $data_inst = DB::connection('hosxp')->select($baseQuery("n.income IN ('02')", true), $params);
        $data_other = DB::connection('hosxp')->select($baseQuery("n.income NOT IN ('02', '14')", true), $params);
        $data_inst_all = DB::connection('hosxp')->select($baseQuery("n.income IN ('02')", false), $params);

        return view('hosxp.physic.service_value', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'data_pt', 'data_inst', 'data_other', 'data_inst_all'
        ));
    }

    /**
     * 4. [แผนธุรกิจ #1] เปรียบเทียบเวรเช้าวันทำการ vs เวรเช้าวันหยุด vs เวร BD (16.00-20.00)
     */
    public function shift_compare(Request $request)
    {
        $title = 'เปรียบเทียบเวรเช้า วันหยุด และเวร BD (16.00–20.00)';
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

        // 1. สรุปภาพรวมแยกตามเวร + สัดส่วนสิทธิ
        $shift_rows = DB::connection('hosxp')->select("
            SELECT
                shift_key,
                COUNT(DISTINCT hn) AS unique_hn,
                COUNT(DISTINCT vn) AS total_visits,
                COUNT(DISTINCT vstdate) AS service_days,
                SUM(item_qty) AS total_items,
                SUM(service_rev) AS service_rev,
                SUM(inst_rev) AS inst_rev,
                SUM(service_rev + inst_rev) AS total_rev,

                SUM(CASE WHEN hipdata_code = 'UCS' AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ucs,
                SUM(CASE WHEN hipdata_code = 'UCS' AND paidst NOT IN ('01','03') THEN service_rev + inst_rev ELSE 0 END) AS rev_ucs,

                SUM(CASE WHEN hipdata_code IN ('OFC','LGO') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_ofc_lgo,
                SUM(CASE WHEN hipdata_code IN ('OFC','LGO') AND paidst NOT IN ('01','03') THEN service_rev + inst_rev ELSE 0 END) AS rev_ofc_lgo,

                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN 1 ELSE 0 END) AS visit_sss,
                SUM(CASE WHEN hipdata_code IN ('SSS','SSI') AND paidst NOT IN ('01','03') THEN service_rev + inst_rev ELSE 0 END) AS rev_sss,

                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9') OR hipdata_code NOT IN ('UCS','OFC','LGO','SSS','SSI') OR hipdata_code IS NULL) THEN 1 ELSE 0 END) AS visit_pay,
                SUM(CASE WHEN (paidst IN ('01','03') OR hipdata_code IN ('A1','A9') OR hipdata_code NOT IN ('UCS','OFC','LGO','SSS','SSI') OR hipdata_code IS NULL) THEN service_rev + inst_rev ELSE 0 END) AS rev_pay
            FROM (
                SELECT
                    o.vn, o.hn, o.vstdate,
                    {$shiftCase} AS shift_key,
                    p.hipdata_code, p.paidst,
                    COALESCE(rev.item_qty, 0) AS item_qty,
                    COALESCE(rev.service_rev, 0) AS service_rev,
                    COALESCE(rev.inst_rev, 0) AS inst_rev
                FROM ovst o
                LEFT JOIN holiday h ON h.holiday_date = o.vstdate
                LEFT JOIN pttype p ON p.pttype = o.pttype
                LEFT JOIN (
                    SELECT
                        ot.vn,
                        SUM(ot.qty) AS item_qty,
                        SUM(CASE WHEN n.income = '14' THEN ot.sum_price ELSE 0 END) AS service_rev,
                        SUM(CASE WHEN n.income = '02' THEN ot.sum_price ELSE 0 END) AS inst_rev
                    FROM opitemrece ot
                    INNER JOIN nondrugitems n ON n.icode = ot.icode
                    WHERE n.income IN ('14', '02')
                      AND ot.rxdate BETWEEN ? AND ?
                      AND ot.vn IS NOT NULL AND ot.vn <> ''
                      AND EXISTS (SELECT 1 FROM physic_list pl_r WHERE pl_r.vn = ot.vn)
                    GROUP BY ot.vn
                ) rev ON rev.vn = o.vn
                WHERE o.vstdate BETWEEN ? AND ?
                  AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
            ) t
            WHERE shift_key IN ('morning_workday', 'morning_holiday', 'bd')
            GROUP BY shift_key
        ", [$start_date, $end_date, $start_date, $end_date]);

        $shiftMap = collect($shift_rows)->keyBy('shift_key');
        $shift_summary = [];
        foreach ([
            'morning_workday' => ['label' => 'เวรเช้า วันทำการ (00.00–16.00)', 'short' => 'เวรเช้า (วันทำการ)', 'color' => '#3b82f6'],
            'morning_holiday' => ['label' => 'เวรเช้า วันหยุด (00.00–16.00)', 'short' => 'เวรเช้า (วันหยุด)', 'color' => '#10b981'],
            'bd' => ['label' => 'เวร BD นอกเวลา (16.00–20.00)', 'short' => 'เวร BD (16.00–20.00)', 'color' => '#f97316'],
        ] as $key => $meta) {
            $r = $shiftMap->get($key);
            $visits = (int) ($r->total_visits ?? 0);
            $days = (int) ($r->service_days ?? 0);
            $totalRev = (float) ($r->total_rev ?? 0);
            $shift_summary[$key] = (object) [
                'key' => $key,
                'label' => $meta['label'],
                'short' => $meta['short'],
                'color' => $meta['color'],
                'unique_hn' => (int) ($r->unique_hn ?? 0),
                'total_visits' => $visits,
                'service_days' => $days,
                'avg_visits_per_day' => $days > 0 ? round($visits / $days, 1) : 0,
                'total_items' => (int) ($r->total_items ?? 0),
                'service_rev' => (float) ($r->service_rev ?? 0),
                'inst_rev' => (float) ($r->inst_rev ?? 0),
                'total_rev' => $totalRev,
                'avg_rev_per_visit' => $visits > 0 ? round($totalRev / $visits, 2) : 0,
                'visit_ucs' => (int) ($r->visit_ucs ?? 0),
                'rev_ucs' => (float) ($r->rev_ucs ?? 0),
                'visit_ofc_lgo' => (int) ($r->visit_ofc_lgo ?? 0),
                'rev_ofc_lgo' => (float) ($r->rev_ofc_lgo ?? 0),
                'visit_sss' => (int) ($r->visit_sss ?? 0),
                'rev_sss' => (float) ($r->rev_sss ?? 0),
                'visit_pay' => (int) ($r->visit_pay ?? 0),
                'rev_pay' => (float) ($r->rev_pay ?? 0),
            ];
        }

        // 2. เปรียบเทียบรายเดือน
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
                    INNER JOIN nondrugitems n ON n.icode = ot.icode
                    WHERE n.income IN ('14', '02')
                      AND ot.rxdate BETWEEN ? AND ?
                      AND ot.vn IS NOT NULL AND ot.vn <> ''
                      AND EXISTS (SELECT 1 FROM physic_list pl_r WHERE pl_r.vn = ot.vn)
                    GROUP BY ot.vn
                ) rev ON rev.vn = o.vn
                WHERE o.vstdate BETWEEN ? AND ?
                  AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
            ) t
            GROUP BY YEAR(vstdate), MONTH(vstdate)
            ORDER BY YEAR(vstdate), MONTH(vstdate)
        ", [$start_date, $end_date, $start_date, $end_date]);

        // 3. การกระจายตามวันในสัปดาห์ (จ.-อา.)
        $dow_rows = DB::connection('hosxp')->select("
            SELECT
                WEEKDAY(o.vstdate) AS dow_idx,
                COUNT(DISTINCT CASE WHEN o.vsttime < '16:00:00' THEN o.vn END) AS morning_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN o.vn END) AS bd_visits,
                COUNT(DISTINCT o.vstdate) AS active_days
            FROM ovst o
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
            GROUP BY WEEKDAY(o.vstdate)
            ORDER BY dow_idx
        ", [$start_date, $end_date]);

        $dayNames = ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์', 'อาทิตย์'];
        $dowMap = collect($dow_rows)->keyBy('dow_idx');
        $dow_compare = [];
        for ($i = 0; $i < 7; $i++) {
            $r = $dowMap->get($i);
            $days = (int) ($r->active_days ?? 0);
            $m = (int) ($r->morning_visits ?? 0);
            $b = (int) ($r->bd_visits ?? 0);
            $dow_compare[] = (object) [
                'day_name' => $dayNames[$i],
                'morning_visits' => $m,
                'bd_visits' => $b,
                'total_visits' => $m + $b,
                'active_days' => $days,
                'avg_per_day' => $days > 0 ? round(($m + $b) / $days, 1) : 0,
            ];
        }

        // 4. Peak Hour รายชั่วโมง (05:00 - 20:00)
        $hourly_rows = DB::connection('hosxp')->select("
            SELECT
                HOUR(o.vsttime) AS hr,
                COUNT(DISTINCT CASE WHEN h.holiday_date IS NULL THEN o.vn END) AS workday_visits,
                COUNT(DISTINCT CASE WHEN h.holiday_date IS NOT NULL THEN o.vn END) AS holiday_visits
            FROM ovst o
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
            GROUP BY HOUR(o.vsttime)
            ORDER BY hr
        ", [$start_date, $end_date]);

        $hrMap = collect($hourly_rows)->keyBy('hr');
        $hourly_dist = [];
        for ($h = 5; $h <= 20; $h++) {
            $r = $hrMap->get($h);
            $hourly_dist[] = (object) [
                'hour_label' => sprintf('%02d:00', $h),
                'hour_num' => $h,
                'workday_visits' => (int) ($r->workday_visits ?? 0),
                'holiday_visits' => (int) ($r->holiday_visits ?? 0),
            ];
        }

        return view('hosxp.physic.shift_compare', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift_summary', 'monthly_compare', 'dow_compare', 'hourly_dist'
        ));
    }

    /**
     * 5. [แผนธุรกิจ #2] วิเคราะห์บริการทำเงินและเครื่องมือ (Service Mix & ROI)
     */
    public function service_roi(Request $request)
    {
        $title = 'วิเคราะห์บริการทำเงินและเครื่องมือ (Service Mix & ROI)';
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
                WHEN n.income = '02' THEN 'กายอุปกรณ์ / อุปกรณ์พยุง (หมวด 02)'
                WHEN n.name LIKE '%PMS%' OR n.name LIKE '%คลื่นแม่เหล็ก%' THEN 'PMS คลื่นแม่เหล็กไฟฟ้า'
                WHEN n.name LIKE '%IMC%' OR n.name LIKE '%ฟื้นฟูระยะกลาง%' THEN 'IMC ฟื้นฟูระยะกลาง'
                WHEN n.name LIKE '%Short Wave%' OR n.name LIKE '%คลื่นสั้น%' THEN 'Short Wave (คลื่นสั้น)'
                WHEN n.name LIKE '%Traction%' OR n.name LIKE '%ดึงหลัง%' OR n.name LIKE '%ดึงคอ%' THEN 'Traction (ดึงหลัง/ดึงคอ)'
                WHEN n.name LIKE '%Electrical%' OR n.name LIKE '%กระตุ้นด้วยกระแสไฟฟ้า%' THEN 'Electrical Stimulation (กระตุ้นไฟฟ้า)'
                WHEN n.name LIKE '%Ultrasound%' OR n.name LIKE '%คลื่นเสียง%' OR n.name LIKE '%Hydrocollator%' OR n.name LIKE '%ประคบ%' THEN 'Ultrasound / ประคบร้อน'
                WHEN n.name LIKE '%Manipulation%' OR n.name LIKE '%ดัดดึง%' THEN 'ดัดดึงข้อต่อ (Mobilization)'
                WHEN n.name LIKE '%Exercise%' OR n.name LIKE '%ออกก%' OR n.name LIKE '%Home Program%' OR n.name LIKE '%สอนญาติ%' OR n.name LIKE '%ฝึกเดิน%' OR n.name LIKE '%Ambulation%' THEN 'Exercise / ฝึกเดิน / Home Program'
                ELSE 'หัตถการกายภาพอื่น ๆ'
            END
        ";

        // 1. สรุปตามกลุ่มเครื่องมือ/บริการ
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
                SUM(CASE WHEN pt.hipdata_code IN ('SSS','SSI') AND pt.paidst NOT IN ('01','03') THEN ot.sum_price ELSE 0 END) AS sss_rev,
                SUM(CASE WHEN (pt.paidst IN ('01','03') OR pt.hipdata_code IN ('A1','A9') OR pt.hipdata_code NOT IN ('UCS','OFC','LGO','SSS','SSI') OR pt.hipdata_code IS NULL) THEN ot.sum_price ELSE 0 END) AS pay_rev
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            INNER JOIN nondrugitems n ON n.icode = ot.icode
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            LEFT JOIN pttype pt ON pt.pttype = COALESCE(ot.pttype, o.pttype)
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND n.income IN ('14', '02')
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
              {$shiftCondition}
            GROUP BY category_name
            ORDER BY total_rev DESC
        ", [$start_date, $end_date, $start_date, $end_date]);

        // 2. แนวโน้มรายได้รายเดือนของกลุ่มบริการทำเงินหลัก
        $monthly_mix = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(o.vstdate, '%Y-%m') AS ym,
                {$monthSql} AS month_name,
                SUM(CASE WHEN n.income = '14' AND (n.name LIKE '%PMS%' OR n.name LIKE '%คลื่นแม่เหล็ก%') THEN ot.sum_price ELSE 0 END) AS rev_pms,
                SUM(CASE WHEN n.income = '02' THEN ot.sum_price ELSE 0 END) AS rev_inst,
                SUM(CASE WHEN n.income = '14' AND (n.name LIKE '%Exercise%' OR n.name LIKE '%ออกก%' OR n.name LIKE '%Home Program%' OR n.name LIKE '%สอนญาติ%' OR n.name LIKE '%ฝึกเดิน%') THEN ot.sum_price ELSE 0 END) AS rev_exercise,
                SUM(CASE WHEN n.income = '14' AND (n.name LIKE '%Short Wave%' OR n.name LIKE '%คลื่นสั้น%' OR n.name LIKE '%Traction%' OR n.name LIKE '%ดึงหลัง%' OR n.name LIKE '%ดึงคอ%') THEN ot.sum_price ELSE 0 END) AS rev_modality,
                SUM(CASE WHEN n.income = '14' AND NOT (n.name LIKE '%PMS%' OR n.name LIKE '%คลื่นแม่เหล็ก%' OR n.name LIKE '%Exercise%' OR n.name LIKE '%ออกก%' OR n.name LIKE '%Home Program%' OR n.name LIKE '%สอนญาติ%' OR n.name LIKE '%ฝึกเดิน%' OR n.name LIKE '%Short Wave%' OR n.name LIKE '%คลื่นสั้น%' OR n.name LIKE '%Traction%' OR n.name LIKE '%ดึงหลัง%' OR n.name LIKE '%ดึงคอ%') THEN ot.sum_price ELSE 0 END) AS rev_other
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            INNER JOIN nondrugitems n ON n.icode = ot.icode
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND n.income IN ('14', '02')
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
              {$shiftCondition}
            GROUP BY YEAR(o.vstdate), MONTH(o.vstdate)
            ORDER BY YEAR(o.vstdate), MONTH(o.vstdate)
        ", [$start_date, $end_date, $start_date, $end_date]);

        // 3. รายการหัตถการ/อุปกรณ์ละเอียด (สำหรับวางแผน ROI)
        $item_detail = DB::connection('hosxp')->select("
            SELECT
                ot.icode,
                n.income,
                n.name,
                {$categoryCase} AS category_name,
                MAX(ot.unitprice) AS unitprice,
                SUM(ot.qty) AS total_qty,
                SUM(ot.sum_price) AS total_rev,
                SUM(CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NULL THEN ot.qty ELSE 0 END) AS workday_qty,
                SUM(CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NOT NULL THEN ot.qty ELSE 0 END) AS holiday_qty,
                SUM(CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN ot.qty ELSE 0 END) AS bd_qty,
                SUM(CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN ot.sum_price ELSE 0 END) AS bd_rev
            FROM ovst o
            INNER JOIN opitemrece ot ON ot.vn = o.vn
            INNER JOIN nondrugitems n ON n.icode = ot.icode
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            WHERE o.vstdate BETWEEN ? AND ?
              AND ot.rxdate BETWEEN ? AND ?
              AND n.income IN ('14', '02')
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
              {$shiftCondition}
            GROUP BY ot.icode, n.income, n.name, category_name
            ORDER BY total_rev DESC
        ", [$start_date, $end_date, $start_date, $end_date]);

        // จำนวนเดือนในช่วงวันที่ (ใช้คำนวณรายได้เฉลี่ยต่อเดือนในเครื่องคิดเลข ROI)
        $daysSpan = max(1, (int) ((strtotime($end_date) - strtotime($start_date)) / 86400) + 1);
        $months_span = max(1, round($daysSpan / 30.4375, 2));

        return view('hosxp.physic.service_roi', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'group_summary', 'monthly_mix', 'item_detail', 'months_span'
        ));
    }

    /**
     * 6. [แผนธุรกิจ #3] ภาระงานและผลิตภาพรายนักกายภาพบำบัด (Therapist Workload)
     */
    public function therapist_workload(Request $request)
    {
        $title = 'ภาระงานและผลิตภาพรายนักกายภาพบำบัด';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');
        $monthSql = $this->monthLabelSql('o.vstdate');

        // 1. สรุปภาระงานรายนักกายภาพ (ผูก opitemrece ผ่าน vn + opi_guid เพื่อได้มูลค่าจริงรวม qty)
        $therapists = DB::connection('hosxp')->select("
            SELECT
                COALESCE(NULLIF(pl.doctor, ''), 'UNSPECIFIED') AS doctor_code,
                COALESCE(NULLIF(d.name, ''), 'ไม่ระบุผู้ให้บริการ') AS doctor_name,
                COUNT(DISTINCT o.hn) AS unique_hn,
                COUNT(DISTINCT pl.vn) AS total_visits,
                COUNT(pl.physic_id) AS total_items,
                COUNT(DISTINCT o.vstdate) AS working_days,
                COUNT(DISTINCT CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NULL THEN pl.vn END) AS workday_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime < '16:00:00' AND h.holiday_date IS NOT NULL THEN pl.vn END) AS holiday_visits,
                COUNT(DISTINCT CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN pl.vn END) AS bd_visits,
                SUM(COALESCE(ot.sum_price, pl.price, 0)) AS total_rev,
                SUM(CASE WHEN o.vsttime >= '16:00:00' AND o.vsttime <= '20:00:00' THEN COALESCE(ot.sum_price, pl.price, 0) ELSE 0 END) AS bd_rev
            FROM physic_list pl
            INNER JOIN ovst o ON o.vn = pl.vn
            LEFT JOIN doctor d ON d.code = pl.doctor
            LEFT JOIN holiday h ON h.holiday_date = o.vstdate
            LEFT JOIN opitemrece ot ON ot.vn = pl.vn AND ot.hos_guid = pl.opi_guid
            WHERE o.vstdate BETWEEN ? AND ?
              {$shiftCondition}
            GROUP BY doctor_code, doctor_name
            ORDER BY total_visits DESC
        ", [$start_date, $end_date]);

        // 2. แนวโน้มรายเดือน (Top 5 นักกายภาพหลัก)
        $monthly_raw = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(o.vstdate, '%Y-%m') AS ym,
                {$monthSql} AS month_name,
                COALESCE(NULLIF(pl.doctor, ''), 'UNSPECIFIED') AS doctor_code,
                COALESCE(NULLIF(d.name, ''), 'ไม่ระบุผู้ให้บริการ') AS doctor_name,
                COUNT(DISTINCT pl.vn) AS visits,
                COUNT(pl.physic_id) AS items
            FROM physic_list pl
            INNER JOIN ovst o ON o.vn = pl.vn
            LEFT JOIN doctor d ON d.code = pl.doctor
            WHERE o.vstdate BETWEEN ? AND ?
              {$shiftCondition}
            GROUP BY YEAR(o.vstdate), MONTH(o.vstdate), doctor_code, doctor_name
            ORDER BY YEAR(o.vstdate), MONTH(o.vstdate)
        ", [$start_date, $end_date]);

        $months = collect($monthly_raw)->unique('ym')->values();
        $topDoctorCodes = collect($therapists)->take(5)->pluck('doctor_code')->all();
        $monthly_series = [];
        foreach ($topDoctorCodes as $code) {
            $docObj = collect($therapists)->firstWhere('doctor_code', $code);
            $byYm = collect($monthly_raw)->where('doctor_code', $code)->keyBy('ym');
            $monthly_series[] = [
                'name' => $docObj->doctor_name,
                'data' => $months->map(fn ($m) => (int) ($byYm->get($m->ym)->visits ?? 0))->values()->all(),
            ];
        }
        $month_labels = $months->pluck('month_name')->values()->all();

        // 3. ภาพรวมทั้งแผนก
        $dept_totals = DB::connection('hosxp')->selectOne("
            SELECT
                COUNT(DISTINCT o.vn) AS total_visits,
                COUNT(DISTINCT o.hn) AS unique_hn,
                COUNT(DISTINCT o.vstdate) AS active_days,
                COUNT(DISTINCT NULLIF(pl.doctor, '')) AS therapist_count
            FROM physic_list pl
            INNER JOIN ovst o ON o.vn = pl.vn
            WHERE o.vstdate BETWEEN ? AND ?
              {$shiftCondition}
        ", [$start_date, $end_date]);

        return view('hosxp.physic.therapist_workload', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'therapists', 'month_labels', 'monthly_series', 'dept_totals'
        ));
    }

    /**
     * 7. [แผนธุรกิจ #4] ฐานผู้ป่วย แหล่งส่งต่อ และการมาตามนัด (Customer & Retention)
     */
    public function patient_retention(Request $request)
    {
        $title = 'ฐานผู้ป่วย แหล่งส่งต่อ และการมาตามนัด';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $shift = $this->resolveShift($request);
        $shift_options = self::SHIFT_OPTIONS;
        $shiftCondition = $this->buildShiftCondition($shift, 'o');
        $monthAppSql = $this->monthLabelSql('oapp.nextdate');

        // 1. ผู้ป่วยใหม่ (ไม่เคยมาทำกายภาพก่อน start_date) vs ผู้ป่วยเก่า + ความถี่การมารักษา
        $hn_stats = DB::connection('hosxp')->select("
            SELECT
                o.hn,
                COUNT(DISTINCT o.vn) AS visit_cnt,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM ovst o_prev
                        INNER JOIN physic_list pl_prev ON pl_prev.vn = o_prev.vn
                        WHERE o_prev.hn = o.hn AND o_prev.vstdate < ?
                    ) THEN 0 ELSE 1
                END AS is_new
            FROM ovst o
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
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

        // 2. กลุ่มอายุและเพศ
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
                COUNT(DISTINCT o.vn) AS total_visits,
                COUNT(DISTINCT CASE WHEN p.sex = '1' THEN o.hn END) AS male_hn,
                COUNT(DISTINCT CASE WHEN p.sex = '2' THEN o.hn END) AS female_hn
            FROM ovst o
            INNER JOIN patient p ON p.hn = o.hn
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
              {$shiftCondition}
            GROUP BY age_group
            ORDER BY age_group
        ", [$start_date, $end_date]);

        // 3. แหล่งส่งต่อ / แผนกที่เปิด Visit (Internal Referral)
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
                INNER JOIN nondrugitems n ON n.icode = ot.icode
                WHERE n.income IN ('14', '02')
                  AND ot.rxdate BETWEEN ? AND ?
                  AND ot.vn IS NOT NULL AND ot.vn <> ''
                GROUP BY ot.vn
            ) rev ON rev.vn = o.vn
            WHERE o.vstdate BETWEEN ? AND ?
              AND EXISTS (SELECT 1 FROM physic_list pl WHERE pl.vn = o.vn)
              {$shiftCondition}
            GROUP BY o.main_dep, department_name
            ORDER BY total_visits DESC
        ", [$start_date, $end_date, $start_date, $end_date]);

        // 4. อัตราการมาตามนัด / ขาดนัด (oapp คลินิกกายภาพบำบัด)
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
              AND (c.name LIKE '%กายภาพ%' OR kd.department LIKE '%กายภาพ%')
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

        return view('hosxp.physic.patient_retention', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'shift', 'shift_options', 'retention_kpi', 'freqBuckets', 'age_gender',
            'referral_sources', 'oapp_monthly', 'oapp_kpi'
        ));
    }

    /**
     * 8. [แผนธุรกิจ #5] บริการผู้ป่วยใน (IPD Rehab) และกลุ่ม IMC (ใน รพ. + เยี่ยมบ้าน)
     */
    public function ipd_imc(Request $request)
    {
        $title = 'บริการผู้ป่วยใน (IPD Rehab) และกลุ่ม IMC';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $monthIpdSql = $this->monthLabelSql('i.dchdate');
        $monthRxSql = $this->monthLabelSql('ot.rxdate');

        // ดึงข้อมูลผู้ป่วยในราย AN เพียงครั้งเดียวแล้วสรุปแยกตามหอผู้ป่วย / กลุ่มโรค / รายเดือน (เร็วกว่ายิง 3 รอบ)
        $ipd_rows = DB::connection('hosxp')->select("
            SELECT
                i.an,
                i.hn,
                i.dchdate,
                DATE_FORMAT(i.dchdate, '%Y-%m') AS ym,
                {$monthIpdSql} AS month_name,
                COALESCE(NULLIF(w.name, ''), 'ไม่ระบุหอผู้ป่วย') AS ward_name,
                CASE
                    WHEN a.pdx REGEXP '^I6[0-9]' THEN 'โรคหลอดเลือดสมอง (Stroke)'
                    WHEN a.pdx LIKE 'S72%' THEN 'กระดูกสะโพกหัก (Hip Fracture)'
                    WHEN a.pdx LIKE 'S06%' THEN 'บาดเจ็บสมอง (TBI)'
                    WHEN a.pdx REGEXP '^(S14|S24|S34|G82)' THEN 'บาดเจ็บไขสันหลัง (SCI)'
                    WHEN a.pdx REGEXP '^J[0-9]' THEN 'ระบบทางเดินหายใจ (Chest PT)'
                    WHEN a.pdx REGEXP '^(M|S|T|Z47)' THEN 'กระดูก กล้ามเนื้อ และหลังผ่าตัด'
                    WHEN a.pdx REGEXP '^(C|D[0-4])' THEN 'โรคมะเร็ง / ดูแลประคับประคอง'
                    ELSE 'กลุ่มโรคอื่น ๆ'
                END AS diag_group,
                GREATEST(DATEDIFF(i.dchdate, i.regdate), 1) AS los_days,
                SUM(CASE WHEN n.income = '14' THEN ot.qty ELSE 0 END) AS item_qty,
                SUM(CASE WHEN n.income = '14' THEN ot.sum_price ELSE 0 END) AS service_rev,
                SUM(CASE WHEN n.income = '02' THEN ot.sum_price ELSE 0 END) AS inst_rev
            FROM ipt i
            INNER JOIN opitemrece ot ON ot.an = i.an
            INNER JOIN nondrugitems n ON n.icode = ot.icode AND n.income IN ('14', '02')
            LEFT JOIN ward w ON w.ward = i.ward
            LEFT JOIN an_stat a ON a.an = i.an
            WHERE i.dchdate BETWEEN ? AND ?
            GROUP BY i.an, i.hn, i.dchdate, ward_name, diag_group, los_days
            HAVING SUM(CASE WHEN n.income = '14' THEN 1 ELSE 0 END) > 0
        ", [$start_date, $end_date]);

        $ipdCol = collect($ipd_rows);

        $ipd_by_ward = $ipdCol->groupBy('ward_name')->map(function ($rows, $ward) {
            $svc = (float) $rows->sum('service_rev');
            $inst = (float) $rows->sum('inst_rev');
            return (object) [
                'ward_name' => $ward,
                'total_an' => $rows->count(),
                'unique_hn' => $rows->pluck('hn')->unique()->count(),
                'total_items' => (int) $rows->sum('item_qty'),
                'avg_los' => round((float) $rows->avg('los_days'), 1),
                'service_rev' => $svc,
                'inst_rev' => $inst,
                'total_rev' => $svc + $inst,
            ];
        })->sortByDesc('total_an')->values()->all();

        $ipd_by_diag = $ipdCol->groupBy('diag_group')->map(function ($rows, $diag) {
            return (object) [
                'diag_group' => $diag,
                'total_an' => $rows->count(),
                'total_items' => (int) $rows->sum('item_qty'),
                'avg_los' => round((float) $rows->avg('los_days'), 1),
                'total_rev' => (float) $rows->sum('service_rev') + (float) $rows->sum('inst_rev'),
            ];
        })->sortByDesc('total_an')->values()->all();

        $ipd_monthly = $ipdCol->groupBy('ym')->sortKeys()->map(function ($rows, $ym) {
            return (object) [
                'ym' => $ym,
                'month_name' => $rows->first()->month_name,
                'total_an' => $rows->count(),
                'total_items' => (int) $rows->sum('item_qty'),
                'service_rev' => (float) $rows->sum('service_rev'),
                'inst_rev' => (float) $rows->sum('inst_rev'),
            ];
        })->values()->all();

        // 4. บริการ IMC (Intermediate Care: ใน รพ. vs เยี่ยมบ้าน)
        $imc_items = DB::connection('hosxp')->select("
            SELECT
                ot.icode,
                n.name,
                CASE WHEN n.name LIKE '%บ้าน%' OR n.name LIKE '%ที่พัก%' THEN 'เยี่ยมบ้าน (Home IMC)' ELSE 'ใน รพ. (Hospital IMC)' END AS imc_type,
                COUNT(DISTINCT ot.hn) AS unique_hn,
                COUNT(DISTINCT COALESCE(NULLIF(ot.vn, ''), ot.an)) AS total_visits,
                SUM(ot.qty) AS total_qty,
                SUM(ot.sum_price) AS total_rev
            FROM opitemrece ot
            INNER JOIN nondrugitems n ON n.icode = ot.icode
            WHERE ot.rxdate BETWEEN ? AND ?
              AND (n.name LIKE '%IMC%' OR n.name LIKE '%ฟื้นฟูระยะกลาง%')
            GROUP BY ot.icode, n.name, imc_type
            ORDER BY total_rev DESC
        ", [$start_date, $end_date]);

        $imc_monthly = DB::connection('hosxp')->select("
            SELECT
                DATE_FORMAT(ot.rxdate, '%Y-%m') AS ym,
                {$monthRxSql} AS month_name,
                SUM(CASE WHEN NOT (n.name LIKE '%บ้าน%' OR n.name LIKE '%ที่พัก%') THEN ot.qty ELSE 0 END) AS hosp_qty,
                SUM(CASE WHEN NOT (n.name LIKE '%บ้าน%' OR n.name LIKE '%ที่พัก%') THEN ot.sum_price ELSE 0 END) AS hosp_rev,
                SUM(CASE WHEN (n.name LIKE '%บ้าน%' OR n.name LIKE '%ที่พัก%') THEN ot.qty ELSE 0 END) AS home_qty,
                SUM(CASE WHEN (n.name LIKE '%บ้าน%' OR n.name LIKE '%ที่พัก%') THEN ot.sum_price ELSE 0 END) AS home_rev
            FROM opitemrece ot
            INNER JOIN nondrugitems n ON n.icode = ot.icode
            WHERE ot.rxdate BETWEEN ? AND ?
              AND (n.name LIKE '%IMC%' OR n.name LIKE '%ฟื้นฟูระยะกลาง%')
            GROUP BY YEAR(ot.rxdate), MONTH(ot.rxdate)
            ORDER BY YEAR(ot.rxdate), MONTH(ot.rxdate)
        ", [$start_date, $end_date]);

        $ipd_kpi = (object) [
            'total_an' => (int) collect($ipd_by_ward)->sum('total_an'),
            'total_items' => (int) collect($ipd_by_ward)->sum('total_items'),
            'service_rev' => (float) collect($ipd_by_ward)->sum('service_rev'),
            'inst_rev' => (float) collect($ipd_by_ward)->sum('inst_rev'),
            'total_rev' => (float) collect($ipd_by_ward)->sum('total_rev'),
        ];

        $imc_kpi = (object) [
            'total_qty' => (int) collect($imc_items)->sum('total_qty'),
            'total_rev' => (float) collect($imc_items)->sum('total_rev'),
            'hosp_qty' => (int) collect($imc_items)->where('imc_type', 'ใน รพ. (Hospital IMC)')->sum('total_qty'),
            'home_qty' => (int) collect($imc_items)->where('imc_type', 'เยี่ยมบ้าน (Home IMC)')->sum('total_qty'),
        ];

        return view('hosxp.physic.ipd_imc', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'ipd_by_ward', 'ipd_by_diag', 'ipd_monthly', 'imc_items', 'imc_monthly',
            'ipd_kpi', 'imc_kpi'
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
