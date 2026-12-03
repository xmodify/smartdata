<?php

namespace App\Http\Controllers\Hosxp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ErController extends Controller
{
    public function hub()
    {
        return view('hosxp.er.hub');
    }

    public function index(Request $request)
    {
        $title = 'รายงานอุบัติเหตุ-ฉุกเฉิน (ER)';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // 1. Monthly ER Statistics by Severity
        $monthly_stats = DB::connection('hosxp')->select("
            SELECT 
                CASE 
                    WHEN MONTH(e.vstdate) = 10 THEN CONCAT('ต.ค. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 11 THEN CONCAT('พ.ย. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 12 THEN CONCAT('ธ.ค. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 1 THEN CONCAT('ม.ค. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 2 THEN CONCAT('ก.พ. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 3 THEN CONCAT('มี.ค. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 4 THEN CONCAT('เม.ย. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 5 THEN CONCAT('พ.ค. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 6 THEN CONCAT('มิ.ย. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 7 THEN CONCAT('ก.ค. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 8 THEN CONCAT('ส.ค. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                    WHEN MONTH(e.vstdate) = 9 THEN CONCAT('ก.ย. ', RIGHT(YEAR(e.vstdate) + 543, 2))
                END AS 'month_year',
                COUNT(DISTINCT e.vn) AS 'total_visit',
                SUM(CASE WHEN e.er_emergency_type = 1 THEN 1 ELSE 0 END) AS 'level_1',
                SUM(CASE WHEN e.er_emergency_type = 2 THEN 1 ELSE 0 END) AS 'level_2',
                SUM(CASE WHEN e.er_emergency_type = 3 THEN 1 ELSE 0 END) AS 'level_3',
                SUM(CASE WHEN e.er_emergency_type = 4 THEN 1 ELSE 0 END) AS 'level_4',
                SUM(CASE WHEN e.er_emergency_type = 5 THEN 1 ELSE 0 END) AS 'level_5',
                SUM(CASE WHEN e.er_emergency_type IS NULL OR e.er_emergency_type NOT IN (1,2,3,4,5) THEN 1 ELSE 0 END) AS 'level_null'
            FROM er_regist e
            WHERE e.vstdate BETWEEN ? AND ?
            GROUP BY YEAR(e.vstdate), MONTH(e.vstdate)
            ORDER BY YEAR(e.vstdate), MONTH(e.vstdate)
        ", [$start_date, $end_date]);

        // 2. Summary Statistics for Cards
        $summary_stats = DB::connection('hosxp')->selectOne("
            SELECT 
                COUNT(DISTINCT e.vn) AS 'total_visit',
                IFNULL(SUM(CASE WHEN e.er_emergency_type = 1 THEN 1 ELSE 0 END), 0) AS 'level_1',
                IFNULL(SUM(CASE WHEN e.er_emergency_type = 2 THEN 1 ELSE 0 END), 0) AS 'level_2',
                IFNULL(SUM(CASE WHEN e.er_emergency_type = 3 THEN 1 ELSE 0 END), 0) AS 'level_3',
                IFNULL(SUM(CASE WHEN e.er_emergency_type = 4 THEN 1 ELSE 0 END), 0) AS 'level_4',
                IFNULL(SUM(CASE WHEN e.er_emergency_type = 5 THEN 1 ELSE 0 END), 0) AS 'level_5',
                IFNULL(SUM(CASE WHEN e.er_emergency_type IS NULL OR e.er_emergency_type NOT IN (1,2,3,4,5) THEN 1 ELSE 0 END), 0) AS 'level_null'
            FROM er_regist e
            WHERE e.vstdate BETWEEN ? AND ?
        ", [$start_date, $end_date]);

        // 3. Dynamic severity level names
        $severity_types = DB::connection('hosxp')->table('er_emergency_type')
            ->select('er_emergency_type', 'name')
            ->orderBy('er_emergency_type')
            ->get()
            ->keyBy('er_emergency_type');

        return view('hosxp.er.index', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'monthly_stats', 'summary_stats', 'severity_types'
        ));
    }

    public function ems(Request $request)
    {
        $title = 'รายงานผู้ป่วยให้บริการ EMS';
        $dates = $this->resolveDateRange($request);
        $year_start = $dates['year_start'];
        $year_end = $dates['year_end'];
        $table_start_date = $dates['table_start_date'];
        $table_end_date = $dates['table_end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $ems_type = $request->get('ems_type', 'all');
        $severity_type = $request->get('severity_type', 'all');

        // Master data for dynamic emergency severity types (1-5)
        $severity_types = DB::connection('hosxp')->table('er_emergency_type')
            ->select('er_emergency_type', 'name')
            ->orderBy('er_emergency_type')
            ->get()
            ->keyBy('er_emergency_type');

        // 1. Patient List for Table (Filtered by independent table date range, ems_type, and severity_type)
        $query_conditions = ['o.vstdate BETWEEN ? AND ?', 'o.ovstist IN ("08", "09", "10", "13")'];
        $params = [$table_start_date, $table_end_date];

        if ($ems_type !== 'all' && !empty($ems_type)) {
            $ovstist_map = ['ALS' => '08', 'ILS' => '09', 'FR' => '10', 'BLS' => '13'];
            if (isset($ovstist_map[$ems_type])) {
                $query_conditions[] = 'o.ovstist = ?';
                $params[] = $ovstist_map[$ems_type];
            }
        }

        if ($severity_type !== 'all' && !empty($severity_type)) {
            if ($severity_type === 'null' || $severity_type === 'unspecified') {
                $query_conditions[] = '(e.er_emergency_type IS NULL OR e.er_emergency_type NOT IN (1, 2, 3, 4, 5))';
            } elseif (in_array((int)$severity_type, [1, 2, 3, 4, 5])) {
                $query_conditions[] = 'e.er_emergency_type = ?';
                $params[] = (int)$severity_type;
            }
        }

        $where_clause = implode(' AND ', $query_conditions);

        $ems_list = DB::connection('hosxp')->select("
            SELECT o.vn, o.oqueue, o.vstdate, o.vsttime, o.hn, CONCAT(p.pname, p.fname, SPACE(1), p.lname) AS ptname,
            v.age_y, CONCAT(o.pttype, ' [', COALESCE(p1.hipdata_code, o.pttype), ']') AS pttype, o1.cc, v.pdx, d.`name` AS dx_doctor,
            CASE 
                WHEN o.ovstist = '08' THEN 'ALS' 
                WHEN o.ovstist = '09' THEN 'ILS' 
                WHEN o.ovstist = '10' THEN 'FR' 
                WHEN o.ovstist = '13' THEN 'BLS' 
            END AS ems,
            IF(o.an <> '' AND o.an IS NOT NULL, 'Admit', NULL) AS admit, 
            IF(r.vn <> '' AND r.vn IS NOT NULL, CONCAT(r.refer_hospcode, ' [', COALESCE(r.pdx, ''), ']'), NULL) AS refer,
            e.er_emergency_type AS emergency_type_id,
            et.name AS emergency_type_name,
            CASE 
                WHEN e.er_emergency_type = 1 THEN 'Resuscitate' 
                WHEN e.er_emergency_type = 2 THEN 'Emergency' 
                WHEN e.er_emergency_type = 3 THEN 'Urgency' 
                WHEN e.er_emergency_type = 4 THEN 'Semi_Urgency'  
                WHEN e.er_emergency_type = 5 THEN 'Non_Urgency' 
                ELSE 'Unspecified' 
            END AS er_emergency_type
            FROM ovst o
            LEFT JOIN patient p ON p.hn=o.hn
            LEFT JOIN pttype p1 ON p1.pttype=o.pttype
            LEFT JOIN opdscreen o1 ON o1.vn=o.vn
            LEFT JOIN vn_stat v ON v.vn=o.vn
            LEFT JOIN referout r ON r.vn=o.vn
            LEFT JOIN doctor d ON d.`code`=v.dx_doctor
            LEFT JOIN er_regist e ON e.vn=o.vn
            LEFT JOIN er_emergency_type et ON et.er_emergency_type=e.er_emergency_type
            WHERE {$where_clause}
            GROUP BY o.vn
            ORDER BY o.vstdate DESC, o.vsttime DESC
        ", $params);

        // Check if Ajax request
        if ($request->ajax()) {
            $html = view('hosxp.er.partials._table_ems', compact('ems_list', 'severity_types'))->render();
            return response()->json([
                'success' => true,
                'html' => $html,
                'start_date_thai' => DateThai($table_start_date),
                'end_date_thai' => DateThai($table_end_date),
                'table_start_date' => $table_start_date,
                'table_end_date' => $table_end_date,
                'total' => count($ems_list),
                'ems_type' => $ems_type,
                'severity_type' => $severity_type
            ]);
        }

        // 2. Executive Charts: Top 20 Diagnoses by EMS Team (ALS, BLS, ILS, FR) in a single fast query
        $all_ems_team_diags = DB::connection('hosxp')->select('
            SELECT 
                ovstist,
                CONCAT("[", pdx, "] ", name) AS name,
                count(*) as sum
            FROM (
                SELECT v.pdx, i.name, o.ovstist
                FROM vn_stat v
                LEFT JOIN icd101 i ON i.code=v.pdx
                INNER JOIN ovst o ON o.vn=v.vn AND o.ovstist IN ("08", "09", "10", "13")
                WHERE v.vstdate BETWEEN ? AND ?
                AND (v.pdx <> "" AND v.pdx IS NOT NULL)
                AND v.pdx NOT LIKE "z%" AND v.pdx NOT IN ("u119")
            ) AS a
            GROUP BY ovstist, pdx, name
            ORDER BY ovstist, sum DESC
        ', [$year_start, $year_end]);

        $ems_diag_grouped = [];
        foreach ($all_ems_team_diags as $row) {
            $ems_diag_grouped[$row->ovstist][] = $row;
        }

        $ems_diag_als = array_slice($ems_diag_grouped['08'] ?? [], 0, 20);
        $ems_diag_als_name = array_column($ems_diag_als, 'name');
        $ems_diag_als_sum = array_column($ems_diag_als, 'sum');

        $ems_diag_bls = array_slice($ems_diag_grouped['13'] ?? [], 0, 20);
        $ems_diag_bls_name = array_column($ems_diag_bls, 'name');
        $ems_diag_bls_sum = array_column($ems_diag_bls, 'sum');

        $ems_diag_ils = array_slice($ems_diag_grouped['09'] ?? [], 0, 20);
        $ems_diag_ils_name = array_column($ems_diag_ils, 'name');
        $ems_diag_ils_sum = array_column($ems_diag_ils, 'sum');

        $ems_diag_fr = array_slice($ems_diag_grouped['10'] ?? [], 0, 20);
        $ems_diag_fr_name = array_column($ems_diag_fr, 'name');
        $ems_diag_fr_sum = array_column($ems_diag_fr, 'sum');

        // 3. Executive Charts: Top 20 Diagnoses by 5 Severity Levels in a single fast query
        $all_severity_diags = DB::connection('hosxp')->select('
            SELECT 
                er_emergency_type,
                CONCAT("[", pdx, "] ", name) AS name,
                count(*) as sum
            FROM (
                SELECT v.pdx, i.name, e.er_emergency_type
                FROM vn_stat v
                LEFT JOIN icd101 i ON i.code=v.pdx
                INNER JOIN ovst o ON o.vn=v.vn AND o.ovstist IN ("08", "09", "10", "13")
                INNER JOIN er_regist e ON e.vn=v.vn AND e.er_emergency_type IN (1, 2, 3, 4, 5)
                WHERE v.vstdate BETWEEN ? AND ?
                AND (v.pdx <> "" AND v.pdx IS NOT NULL)
                AND v.pdx NOT LIKE "z%" AND v.pdx NOT IN ("u119")
            ) AS a
            GROUP BY er_emergency_type, pdx, name
            ORDER BY er_emergency_type, sum DESC
        ', [$year_start, $year_end]);

        $severity_diag_grouped = [];
        foreach ($all_severity_diags as $row) {
            $severity_diag_grouped[$row->er_emergency_type][] = $row;
        }

        $ems_diag_sev1 = array_slice($severity_diag_grouped[1] ?? [], 0, 20);
        $ems_diag_sev2 = array_slice($severity_diag_grouped[2] ?? [], 0, 20);
        $ems_diag_sev3 = array_slice($severity_diag_grouped[3] ?? [], 0, 20);
        $ems_diag_sev4 = array_slice($severity_diag_grouped[4] ?? [], 0, 20);
        $ems_diag_sev5 = array_slice($severity_diag_grouped[5] ?? [], 0, 20);

        // 4. Monthly Trend (both EMS types and 5 Severity Levels)
        $ems_monthly = DB::connection('hosxp')->select('
            SELECT 
                CASE 
                    WHEN MONTH(o.vstdate) = 10 THEN CONCAT("ต.ค. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 11 THEN CONCAT("พ.ย. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 12 THEN CONCAT("ธ.ค. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 1 THEN CONCAT("ม.ค. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 2 THEN CONCAT("ก.พ. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 3 THEN CONCAT("มี.ค. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 4 THEN CONCAT("เม.ย. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 5 THEN CONCAT("พ.ค. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 6 THEN CONCAT("มิ.ย. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 7 THEN CONCAT("ก.ค. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 8 THEN CONCAT("ส.ค. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 9 THEN CONCAT("ก.ย. ", RIGHT(YEAR(o.vstdate) + 543, 2))
                END AS month_year,
                COUNT(DISTINCT o.vn) AS total_visit,
                COUNT(DISTINCT CASE WHEN o.ovstist = "08" THEN o.vn END) AS als,
                COUNT(DISTINCT CASE WHEN o.ovstist = "13" THEN o.vn END) AS bls,
                COUNT(DISTINCT CASE WHEN o.ovstist = "09" THEN o.vn END) AS ils,
                COUNT(DISTINCT CASE WHEN o.ovstist = "10" THEN o.vn END) AS fr,
                COUNT(DISTINCT CASE WHEN e.er_emergency_type = 1 THEN o.vn END) AS level_1,
                COUNT(DISTINCT CASE WHEN e.er_emergency_type = 2 THEN o.vn END) AS level_2,
                COUNT(DISTINCT CASE WHEN e.er_emergency_type = 3 THEN o.vn END) AS level_3,
                COUNT(DISTINCT CASE WHEN e.er_emergency_type = 4 THEN o.vn END) AS level_4,
                COUNT(DISTINCT CASE WHEN e.er_emergency_type = 5 THEN o.vn END) AS level_5,
                COUNT(DISTINCT CASE WHEN e.er_emergency_type IS NULL OR e.er_emergency_type NOT IN (1,2,3,4,5) THEN o.vn END) AS level_null
            FROM ovst o
            LEFT JOIN er_regist e ON e.vn=o.vn
            WHERE o.vstdate BETWEEN ? AND ?
            AND o.ovstist IN ("08", "09", "10", "13")
            GROUP BY YEAR(o.vstdate), MONTH(o.vstdate)
            ORDER BY YEAR(o.vstdate), MONTH(o.vstdate)
        ', [$year_start, $year_end]);

        // 5. Full Year Summary Stats for EMS & Severity
        $year_summary = [
            'total' => 0, 'als' => 0, 'bls' => 0, 'ils' => 0, 'fr' => 0,
            'level_1' => 0, 'level_2' => 0, 'level_3' => 0, 'level_4' => 0, 'level_5' => 0, 'level_null' => 0
        ];
        foreach ($ems_monthly as $m) {
            $year_summary['total'] += (int)$m->total_visit;
            $year_summary['als'] += (int)$m->als;
            $year_summary['bls'] += (int)$m->bls;
            $year_summary['ils'] += (int)$m->ils;
            $year_summary['fr'] += (int)$m->fr;
            $year_summary['level_1'] += (int)$m->level_1;
            $year_summary['level_2'] += (int)$m->level_2;
            $year_summary['level_3'] += (int)$m->level_3;
            $year_summary['level_4'] += (int)$m->level_4;
            $year_summary['level_5'] += (int)$m->level_5;
            $year_summary['level_null'] += (int)$m->level_null;
        }

        // Backwards compatibility variables
        $start_date = $year_start;
        $end_date = $year_end;

        return view('hosxp.er.ems', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'year_start', 'year_end', 'table_start_date', 'table_end_date',
            'ems_type', 'severity_type', 'severity_types',
            'ems_diag_als', 'ems_diag_als_name', 'ems_diag_als_sum',
            'ems_diag_bls', 'ems_diag_bls_name', 'ems_diag_bls_sum',
            'ems_diag_ils', 'ems_diag_ils_name', 'ems_diag_ils_sum',
            'ems_diag_fr', 'ems_diag_fr_name', 'ems_diag_fr_sum',
            'ems_diag_sev1', 'ems_diag_sev2', 'ems_diag_sev3', 'ems_diag_sev4', 'ems_diag_sev5',
            'ems_list', 'ems_monthly', 'year_summary'
        ));
    }

    public function wait_admit_2h(Request $request)
    {
        $title = 'รายงานผู้ป่วยรอ Admit ที่ ER เกิน 2 ชั่วโมง';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $waitingtime_admit = DB::connection('hosxp')->select('
            SELECT * FROM (
                SELECT o.vstdate, o.oqueue, o.hn, CONCAT(pt.pname, pt.fname, SPACE(1), pt.lname) AS ptname, o.an,
                TIME(e.enter_er_time) AS er_time, et.`name` AS emergency_type, i.regtime AS admit_time, d.`name` AS er_doctor,
                LEFT(SEC_TO_TIME(AVG((time_to_sec(TIME(i.regtime)) - time_to_sec(TIME(e.enter_er_time))) )), 8) AS time_wait_admit
                FROM ovst o
                INNER JOIN er_regist e ON e.vn=o.vn
                LEFT JOIN er_emergency_type et ON et.er_emergency_type=e.er_emergency_type
                LEFT JOIN ipt i ON i.an=o.an
                LEFT JOIN patient pt ON pt.hn=o.hn
                LEFT JOIN doctor d ON d.`code`=e.er_doctor
                WHERE o.vstdate BETWEEN ? AND ?
                AND (o.an IS NOT NULL AND o.vn <> "") 
                GROUP BY o.vn
            ) AS a
            WHERE time_wait_admit >= "02:00:00"
            ORDER BY time_wait_admit DESC
        ', [$start_date, $end_date]);

        return view('hosxp.er.wait_admit_2h', compact(
            'title', 'budget_year_select', 'budget_year', 'start_date', 'end_date',
            'waitingtime_admit'
        ));
    }

    public function revisit_48h(Request $request)
    {
        $title = 'รายงาน Re-visit ใน 48 ชม. ด้วยโรคเดิม ER';
        $dates = $this->resolveDateRange($request);
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];
        $year_start = $dates['year_start'];
        $year_end = $dates['year_end'];
        $table_start_date = $dates['table_start_date'];
        $table_end_date = $dates['table_end_date'];
        $start_date = $table_start_date;
        $end_date = $table_end_date;

        if ($request->ajax()) {
            $revisit_list = $this->fetch_revisit_48h_list($table_start_date, $table_end_date);
            $html = view('hosxp.er.partials._table_revisit_48h', compact('revisit_list'))->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'table_start_date' => $table_start_date,
                'table_end_date' => $table_end_date,
                'start_date_thai' => DateThai($table_start_date),
                'end_date_thai' => DateThai($table_end_date),
                'total' => count($revisit_list)
            ]);
        }

        $revisit_list = $this->fetch_revisit_48h_list($table_start_date, $table_end_date);
        $revisit_diagtop = $this->fetch_revisit_48h_diagtop($year_start, $year_end);
        $revisit_504 = $this->fetch_revisit_48h_504($year_start, $year_end);
        $revisit_monthly = $this->fetch_revisit_48h_monthly($year_start, $year_end);

        return view('hosxp.er.revisit_48h', compact(
            'title', 'budget_year_select', 'budget_year', 'year_start', 'year_end',
            'table_start_date', 'table_end_date', 'start_date', 'end_date',
            'revisit_list', 'revisit_diagtop', 'revisit_504', 'revisit_monthly'
        ));
    }

    private function fetch_revisit_48h_list($start_date, $end_date)
    {
        return DB::connection('hosxp')->select('
            SELECT o.vstdate, CONCAT(v.lastvisit_hour, " ช.ม.") AS p_vstdate, o.main_dep_queue AS q, o.hn, c.cc, CONCAT(p.pname, p.fname, SPACE(1), p.lname) AS ptname
            , v.age_y, v.pttype, v.pdx, "ER" AS depart, IF(o.an <> "", "Admit", NULL) AS admit, IF(r.vn <> "", "Refer", NULL) AS refer
            FROM ovst o
            LEFT JOIN vn_stat v ON v.vn=o.vn
            INNER JOIN er_regist e ON e.vn=o.vn
            LEFT JOIN opdscreen c ON c.vn=o.vn
            LEFT JOIN ovstdiag o1 ON o1.vn=o.vn
            LEFT JOIN referout r ON r.vn=o.vn
            LEFT JOIN patient p ON p.hn=o.hn
            WHERE v.lastvisit_hour <= 48
            AND o.vstdate BETWEEN ? AND ?
            AND v.pdx NOT LIKE "Z%" AND v.old_diagnosis = "Y"
            AND e.vn <> ""
            AND o1.icd10 NOT IN ("U071", "U072", "Z290", "Z208")
            AND c.cc NOT LIKE "%นัด%" AND c.cc NOT LIKE "%ต่อเนื่อง%" AND c.cc NOT LIKE "%ออกซิเจน%" AND c.cc NOT LIKE "%ออกชิเจน%"
            AND c.cc NOT LIKE "%ยาเดิม%"  AND c.cc NOT LIKE "%ใบความเห็นแพทย์%"  AND c.cc NOT LIKE "%covid%" AND c.cc NOT LIKE "%ยาแทน%"
            AND c.cc NOT LIKE "%ใบส่งตัว%" AND c.cc NOT LIKE "%ใบรับรองแพทย์%"
            GROUP BY o.vn, v.pdx
            ORDER BY v.pdx, o.hn, o.vstdate
        ', [$start_date, $end_date]);
    }

    private function fetch_revisit_48h_diagtop($start_date, $end_date)
    {
        return DB::connection('hosxp')->select('
            SELECT a.pdx AS code, i.`name` AS pdx_name, i.`tname` AS pdx_tname,
            SUM(CASE WHEN a.sex=1 THEN 1 ELSE 0 END) AS male,
            SUM(CASE WHEN a.sex=2 THEN 1 ELSE 0 END) AS female,
            COUNT(a.pdx) AS total
            FROM (
                SELECT o.vstdate, o.hn, p.sex, v.pdx
                FROM ovst o
                LEFT JOIN vn_stat v ON v.vn=o.vn
                INNER JOIN er_regist e ON e.vn=o.vn
                LEFT JOIN opdscreen c ON c.vn=o.vn
                LEFT JOIN ovstdiag o1 ON o1.vn=o.vn
                LEFT JOIN patient p ON p.hn=o.hn
                WHERE v.lastvisit_hour <= 48
                AND o.vstdate BETWEEN ? AND ?
                AND v.pdx NOT LIKE "Z%" AND v.old_diagnosis = "Y"
                AND e.vn <> ""
                AND o1.icd10 NOT IN ("U071", "U072", "Z290", "Z208")
                AND c.cc NOT LIKE "%นัด%" AND c.cc NOT LIKE "%ต่อเนื่อง%" AND c.cc NOT LIKE "%ออกซิเจน%" AND c.cc NOT LIKE "%ออกชิเจน%"
                AND c.cc NOT LIKE "%ยาเดิม%"  AND c.cc NOT LIKE "%ใบความเห็นแพทย์%"  AND c.cc NOT LIKE "%covid%" AND c.cc NOT LIKE "%ยาแทน%"
                AND c.cc NOT LIKE "%ใบส่งตัว%" AND c.cc NOT LIKE "%ใบรับรองแพทย์%"
                GROUP BY o.vn, v.pdx
            ) AS a
            LEFT JOIN icd101 i ON i.`code`=a.pdx
            GROUP BY a.pdx 
            ORDER BY total DESC 
            LIMIT 20
        ', [$start_date, $end_date]);
    }

    private function fetch_revisit_48h_504($start_date, $end_date)
    {
        return DB::connection('hosxp')->select('
            SELECT 
                CONCAT(n.name1, " [", n.id, "]") AS name,
                IFNULL(d.male, 0) AS male,
                IFNULL(d.female, 0) AS female,
                IFNULL(d.total, 0) AS total
            FROM rpt_504_name n
            LEFT JOIN (
                SELECT c.id,
                       SUM(CASE WHEN a.sex = 1 THEN 1 ELSE 0 END) AS male,
                       SUM(CASE WHEN a.sex = 2 THEN 1 ELSE 0 END) AS female,
                       COUNT(c.id) AS total
                FROM rpt_504_code c
                INNER JOIN (
                    SELECT o.vstdate, p.sex, v.pdx
                    FROM ovst o
                    LEFT JOIN vn_stat v ON v.vn=o.vn
                    INNER JOIN er_regist e ON e.vn=o.vn
                    LEFT JOIN opdscreen c ON c.vn=o.vn
                    LEFT JOIN ovstdiag o1 ON o1.vn=o.vn
                    LEFT JOIN patient p ON p.hn=o.hn
                    WHERE v.lastvisit_hour <= 48
                    AND o.vstdate BETWEEN ? AND ?
                    AND v.pdx NOT LIKE "Z%" AND v.old_diagnosis = "Y"
                    AND e.vn <> ""
                    AND o1.icd10 NOT IN ("U071", "U072", "Z290", "Z208")
                    AND c.cc NOT LIKE "%นัด%" AND c.cc NOT LIKE "%ต่อเนื่อง%" AND c.cc NOT LIKE "%ออกซิเจน%" AND c.cc NOT LIKE "%ออกชิเจน%"
                    AND c.cc NOT LIKE "%ยาเดิม%"  AND c.cc NOT LIKE "%ใบความเห็นแพทย์%"  AND c.cc NOT LIKE "%covid%" AND c.cc NOT LIKE "%ยาแทน%"
                    AND c.cc NOT LIKE "%ใบส่งตัว%" AND c.cc NOT LIKE "%ใบรับรองแพทย์%"
                    GROUP BY o.vn, v.pdx
                ) a ON a.pdx BETWEEN c.code1 AND c.code2
                GROUP BY c.id
            ) d ON d.id = n.id
            WHERE IFNULL(d.total, 0) > 0
            ORDER BY total DESC
        ', [$start_date, $end_date]);
    }

    private function fetch_revisit_48h_monthly($start_date, $end_date)
    {
        return DB::connection('hosxp')->select('
            SELECT 
                CASE 
                    WHEN MONTH(a.vstdate) = 10 THEN CONCAT("ต.ค. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 11 THEN CONCAT("พ.ย. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 12 THEN CONCAT("ธ.ค. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 1 THEN CONCAT("ม.ค. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 2 THEN CONCAT("ก.พ. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 3 THEN CONCAT("มี.ค. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 4 THEN CONCAT("เม.ย. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 5 THEN CONCAT("พ.ค. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 6 THEN CONCAT("มิ.ย. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 7 THEN CONCAT("ก.ค. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 8 THEN CONCAT("ส.ค. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                    WHEN MONTH(a.vstdate) = 9 THEN CONCAT("ก.ย. ", RIGHT(YEAR(a.vstdate) + 543, 2))
                END AS month_year,
                COUNT(*) AS er,
                COUNT(*) AS total
            FROM (
                SELECT o.vstdate
                FROM ovst o
                LEFT JOIN vn_stat v ON v.vn=o.vn
                INNER JOIN er_regist e ON e.vn=o.vn
                LEFT JOIN opdscreen c ON c.vn=o.vn
                LEFT JOIN ovstdiag o1 ON o1.vn=o.vn
                WHERE v.lastvisit_hour <= 48
                AND o.vstdate BETWEEN ? AND ?
                AND v.pdx NOT LIKE "Z%" AND v.old_diagnosis = "Y"
                AND e.vn <> ""
                AND o1.icd10 NOT IN ("U071", "U072", "Z290", "Z208")
                AND c.cc NOT LIKE "%นัด%" AND c.cc NOT LIKE "%ต่อเนื่อง%" AND c.cc NOT LIKE "%ออกซิเจน%" AND c.cc NOT LIKE "%ออกชิเจน%"
                AND c.cc NOT LIKE "%ยาเดิม%"  AND c.cc NOT LIKE "%ใบความเห็นแพทย์%"  AND c.cc NOT LIKE "%covid%" AND c.cc NOT LIKE "%ยาแทน%"
                AND c.cc NOT LIKE "%ใบส่งตัว%" AND c.cc NOT LIKE "%ใบรับรองแพทย์%"
                GROUP BY o.vn, v.pdx
            ) AS a
            GROUP BY YEAR(a.vstdate), MONTH(a.vstdate)
            ORDER BY YEAR(a.vstdate), MONTH(a.vstdate)
        ', [$start_date, $end_date]);
    }

    public function top20(Request $request)
    {
        $title = '20 อันดับโรค งานอุบัติเหตุ-ฉุกเฉิน';

        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $diag_icd10 = DB::connection('hosxp')->select("
            select 
                i.`code`,
                i.`name`,
                i.tname,
                count(v.pdx) as sum , 
                sum(case when v.sex=1 THEN 1 ELSE 0 END) as male,   
                sum(case when v.sex=2 THEN 1 ELSE 0 END) as female,
                sum(v.inc03) as inc_lab,
                sum(v.inc12) as inc_drug   
            FROM vn_stat v   
            inner join er_regist e on e.vn=v.vn
            left outer join icd101 i on i.code=v.pdx 
            where v.vstdate BETWEEN ? AND ?
            and v.pdx<>'' AND v.pdx is not null 
            group by v.pdx,i.name  
            order by sum desc limit 20
        ", [$start_date, $end_date]);

        $diag_504 = DB::connection('hosxp')->select("
            select 
                concat(a.name1,' [',a.id,']') as name,
                ifnull(d.male,0) as male,
                ifnull(d.female,0) as female,
                ifnull(d.amount,0) as sum,
                ifnull(d.inc_lab,0) as inc_lab,
                ifnull(d.inc_drug,0) as inc_drug
            from rpt_504_name a 
            left join (
                select b.id,
                    sum(case when v.sex=1 THEN 1 ELSE 0 END) as male,   
                    sum(case when v.sex=2 THEN 1 ELSE 0 END) as female,
                    count(b.id) as amount,
                    sum(v.inc03) as inc_lab,
                    sum(v.inc12) as inc_drug
                from rpt_504_code b
                inner join vn_stat v on v.pdx between b.code1 and b.code2
                inner join er_regist e on e.vn=v.vn
                where v.vstdate between ? AND ? 
                group by b.id
            ) d on d.id = a.id 
            order by sum desc
        ", [$start_date, $end_date]);

        return view('hosxp.er.top20', compact('title', 'budget_year_select', 'budget_year', 'diag_icd10', 'diag_504', 'start_date', 'end_date'));
    }

    public function procedure(Request $request)
    {
        $title = 'รายงานหัตถการสำคัญ ER';
        $dates = $this->resolveDateRange($request);
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];
        $year_start = $dates['year_start'];
        $year_end = $dates['year_end'];
        $table_start_date = $dates['table_start_date'];
        $table_end_date = $dates['table_end_date'];
        $start_date = $table_start_date;
        $end_date = $table_end_date;

        $proc_filter = $request->get('proc_filter', 'all');

        if ($request->ajax()) {
            $procedure_list = $this->fetch_er_procedure_list($table_start_date, $table_end_date, $proc_filter);
            $html = view('hosxp.er.partials._table_procedure', compact('procedure_list'))->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'table_start_date' => $table_start_date,
                'table_end_date' => $table_end_date,
                'start_date_thai' => DateThai($table_start_date),
                'end_date_thai' => DateThai($table_end_date),
                'total' => count($procedure_list)
            ]);
        }

        $procedure_list = $this->fetch_er_procedure_list($table_start_date, $table_end_date, $proc_filter);
        $procedure_monthly = $this->fetch_er_procedure_monthly($year_start, $year_end);
        $summary_stats = $this->fetch_er_procedure_summary($year_start, $year_end);
        $diag_intubation = $this->fetch_er_procedure_diag($year_start, $year_end, 'intubation');
        $diag_cpr = $this->fetch_er_procedure_diag($year_start, $year_end, 'cpr');

        return view('hosxp.er.procedure', compact(
            'title', 'budget_year_select', 'budget_year', 'year_start', 'year_end',
            'table_start_date', 'table_end_date', 'start_date', 'end_date',
            'proc_filter', 'procedure_list', 'procedure_monthly', 'summary_stats',
            'diag_intubation', 'diag_cpr'
        ));
    }

    private function fetch_er_procedure_list($start_date, $end_date, $filter = 'all')
    {
        $having = '';
        if ($filter === 'intubation') {
            $having = ' HAVING has_intubation = 1 ';
        } elseif ($filter === 'cpr') {
            $having = ' HAVING has_cpr = 1 ';
        } elseif ($filter === 'both') {
            $having = ' HAVING has_intubation = 1 AND has_cpr = 1 ';
        }

        return DB::connection('hosxp')->select("
            SELECT 
                o.vn,
                o.vstdate,
                o.vsttime,
                o.oqueue,
                o.hn,
                CONCAT(p.pname, p.fname, SPACE(1), p.lname) AS ptname,
                v.age_y,
                CONCAT(o.pttype, ' [', COALESCE(p1.hipdata_code, o.pttype), ']') AS pttype,
                o1.cc,
                v.pdx,
                d.name AS dx_doctor,
                MAX(CASE WHEN REPLACE(proc.icd9, '.', '') IN ('9604', '9671', '9672', '9605') THEN 1 ELSE 0 END) AS has_intubation,
                MAX(CASE WHEN REPLACE(proc.icd9, '.', '') IN ('9960', '9963') THEN 1 ELSE 0 END) AS has_cpr,
                GROUP_CONCAT(DISTINCT 
                    CASE 
                        WHEN REPLACE(proc.icd9, '.', '') IN ('9604') THEN 'ใส่ท่อช่วยหายใจ [96.04]'
                        WHEN REPLACE(proc.icd9, '.', '') IN ('9671', '9672', '9605') THEN 'ช่วยหายใจ [96.7x]'
                        WHEN REPLACE(proc.icd9, '.', '') IN ('9960') THEN 'ฟื้นคืนชีพ CPR [99.60]'
                        WHEN REPLACE(proc.icd9, '.', '') IN ('9963') THEN 'นวดหัวใจ [99.63]'
                        ELSE proc.icd9
                    END 
                    ORDER BY proc.icd9 ASC
                    SEPARATOR ', '
                ) AS procedure_summary,
                IF(o.an <> '' AND o.an IS NOT NULL, 'Admit', NULL) AS admit,
                IF(r.vn <> '' AND r.vn IS NOT NULL, CONCAT(r.refer_hospcode, ' [', COALESCE(r.pdx, ''), ']'), NULL) AS refer,
                CASE 
                    WHEN e.er_emergency_type = '1' THEN 'Resuscitate' 
                    WHEN e.er_emergency_type = '2' THEN 'Emergency' 
                    WHEN e.er_emergency_type = '3' THEN 'Urgency' 
                    WHEN e.er_emergency_type = '4' THEN 'Semi_Urgency'  
                    WHEN (e.er_emergency_type = '5' OR e.er_emergency_type IS NULL) THEN 'Non_Urgency' 
                END AS er_emergency_type
            FROM ovst o
            INNER JOIN er_regist e ON e.vn = o.vn
            INNER JOIN (
                SELECT vn, icd9, doctor FROM doctor_operation
                WHERE REPLACE(icd9, '.', '') IN ('9604', '9671', '9672', '9605', '9960', '9963')
                UNION
                SELECT eop.vn, COALESCE(eoc.icd9cm, '') AS icd9, eop.doctor
                FROM er_regist_oper eop
                LEFT JOIN er_oper_code eoc ON eoc.er_oper_code = eop.er_oper_code
                WHERE REPLACE(COALESCE(eoc.icd9cm, ''), '.', '') IN ('9604', '9671', '9672', '9605', '9960', '9963')
            ) AS proc ON proc.vn = o.vn
            LEFT JOIN patient p ON p.hn = o.hn
            LEFT JOIN pttype p1 ON p1.pttype = o.pttype
            LEFT JOIN opdscreen o1 ON o1.vn = o.vn
            LEFT JOIN vn_stat v ON v.vn = o.vn
            LEFT JOIN referout r ON r.vn = o.vn
            LEFT JOIN doctor d ON d.code = v.dx_doctor
            WHERE o.vstdate BETWEEN ? AND ?
            GROUP BY o.vn
            {$having}
            ORDER BY o.vstdate DESC, o.vsttime DESC
        ", [$start_date, $end_date]);
    }

    private function fetch_er_procedure_monthly($start_date, $end_date)
    {
        return DB::connection('hosxp')->select("
            SELECT 
                CASE 
                    WHEN MONTH(o.vstdate) = 10 THEN CONCAT('ต.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 11 THEN CONCAT('พ.ย. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 12 THEN CONCAT('ธ.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 1 THEN CONCAT('ม.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 2 THEN CONCAT('ก.พ. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 3 THEN CONCAT('มี.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 4 THEN CONCAT('เม.ย. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 5 THEN CONCAT('พ.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 6 THEN CONCAT('มิ.ย. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 7 THEN CONCAT('ก.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 8 THEN CONCAT('ส.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 9 THEN CONCAT('ก.ย. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                END AS month_year,
                COUNT(DISTINCT o.vn) AS total_cases,
                COUNT(DISTINCT CASE WHEN REPLACE(proc.icd9, '.', '') IN ('9604', '9671', '9672', '9605') THEN o.vn END) AS intubation_cases,
                COUNT(DISTINCT CASE WHEN REPLACE(proc.icd9, '.', '') IN ('9960', '9963') THEN o.vn END) AS cpr_cases,
                COUNT(DISTINCT CASE WHEN o.an <> '' AND o.an IS NOT NULL THEN o.vn END) AS admit_cases,
                COUNT(DISTINCT CASE WHEN r.vn <> '' AND r.vn IS NOT NULL THEN o.vn END) AS refer_cases
            FROM ovst o
            INNER JOIN er_regist e ON e.vn = o.vn
            INNER JOIN (
                SELECT vn, icd9 FROM doctor_operation
                WHERE REPLACE(icd9, '.', '') IN ('9604', '9671', '9672', '9605', '9960', '9963')
                UNION
                SELECT eop.vn, COALESCE(eoc.icd9cm, '') AS icd9
                FROM er_regist_oper eop
                LEFT JOIN er_oper_code eoc ON eoc.er_oper_code = eop.er_oper_code
                WHERE REPLACE(COALESCE(eoc.icd9cm, ''), '.', '') IN ('9604', '9671', '9672', '9605', '9960', '9963')
            ) AS proc ON proc.vn = o.vn
            LEFT JOIN referout r ON r.vn = o.vn
            WHERE o.vstdate BETWEEN ? AND ?
            GROUP BY YEAR(o.vstdate), MONTH(o.vstdate)
            ORDER BY YEAR(o.vstdate), MONTH(o.vstdate)
        ", [$start_date, $end_date]);
    }

    private function fetch_er_procedure_summary($start_date, $end_date)
    {
        return DB::connection('hosxp')->selectOne("
            SELECT 
                COUNT(DISTINCT o.vn) AS total_patients,
                COUNT(DISTINCT CASE WHEN REPLACE(proc.icd9, '.', '') IN ('9604', '9671', '9672', '9605') THEN o.vn END) AS intubation_patients,
                COUNT(DISTINCT CASE WHEN REPLACE(proc.icd9, '.', '') IN ('9960', '9963') THEN o.vn END) AS cpr_patients,
                COUNT(DISTINCT CASE WHEN REPLACE(proc.icd9, '.', '') IN ('9604', '9671', '9672', '9605') AND REPLACE(proc2.icd9, '.', '') IN ('9960', '9963') THEN o.vn END) AS both_patients,
                COUNT(DISTINCT CASE WHEN o.an <> '' AND o.an IS NOT NULL THEN o.vn END) AS admit_patients,
                COUNT(DISTINCT CASE WHEN r.vn <> '' AND r.vn IS NOT NULL THEN o.vn END) AS refer_patients
            FROM ovst o
            INNER JOIN er_regist e ON e.vn = o.vn
            INNER JOIN (
                SELECT vn, icd9 FROM doctor_operation
                WHERE REPLACE(icd9, '.', '') IN ('9604', '9671', '9672', '9605', '9960', '9963')
                UNION
                SELECT eop.vn, COALESCE(eoc.icd9cm, '') AS icd9
                FROM er_regist_oper eop
                LEFT JOIN er_oper_code eoc ON eoc.er_oper_code = eop.er_oper_code
                WHERE REPLACE(COALESCE(eoc.icd9cm, ''), '.', '') IN ('9604', '9671', '9672', '9605', '9960', '9963')
            ) AS proc ON proc.vn = o.vn
            LEFT JOIN (
                SELECT vn, icd9 FROM doctor_operation
                WHERE REPLACE(icd9, '.', '') IN ('9960', '9963')
                UNION
                SELECT eop.vn, COALESCE(eoc.icd9cm, '') AS icd9
                FROM er_regist_oper eop
                LEFT JOIN er_oper_code eoc ON eoc.er_oper_code = eop.er_oper_code
                WHERE REPLACE(COALESCE(eoc.icd9cm, ''), '.', '') IN ('9960', '9963')
            ) AS proc2 ON proc2.vn = o.vn
            LEFT JOIN referout r ON r.vn = o.vn
            WHERE o.vstdate BETWEEN ? AND ?
        ", [$start_date, $end_date]);
    }

    private function fetch_er_procedure_diag($start_date, $end_date, $type = 'intubation')
    {
        $codes = ($type === 'intubation') 
            ? "('9604', '9671', '9672', '9605')" 
            : "('9960', '9963')";

        return DB::connection('hosxp')->select("
            SELECT CONCAT('[', pdx, '] ', name) AS name, count(*) AS sum
            FROM (
                SELECT v.vn, v.hn, v.vstdate, v.pdx, i.name 
                FROM vn_stat v
                INNER JOIN er_regist e ON e.vn = v.vn
                INNER JOIN (
                    SELECT vn, icd9 FROM doctor_operation
                    WHERE REPLACE(icd9, '.', '') IN {$codes}
                    UNION
                    SELECT eop.vn, COALESCE(eoc.icd9cm, '') AS icd9
                    FROM er_regist_oper eop
                    LEFT JOIN er_oper_code eoc ON eoc.er_oper_code = eop.er_oper_code
                    WHERE REPLACE(COALESCE(eoc.icd9cm, ''), '.', '') IN {$codes}
                ) AS proc ON proc.vn = v.vn
                LEFT JOIN icd101 i ON i.code = v.pdx
                WHERE v.vstdate BETWEEN ? AND ?
                AND (v.pdx <> '' AND v.pdx IS NOT NULL)
                AND v.pdx NOT LIKE 'z%' AND v.pdx NOT IN ('u119')
                GROUP BY v.vn, v.pdx
            ) AS a
            GROUP BY pdx
            ORDER BY sum DESC LIMIT 20
        ", [$start_date, $end_date]);
    }

    public function non_doctor(Request $request)
    {
        $title = 'รายงานข้อมูลคนไข้รับบริการช่วงเวลา 19.00-08.00 น. (ไม่ใช่แพทย์ตรวจ)';
        $dates = $this->resolveDateRange($request);
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];
        $year_start = $dates['year_start'];
        $year_end = $dates['year_end'];
        $table_start_date = $dates['table_start_date'];
        $table_end_date = $dates['table_end_date'];
        $start_date = $table_start_date;
        $end_date = $table_end_date;

        $period_filter = $request->get('period_filter', 'all');
        $position_filter = $request->get('position_filter', 'all');

        if ($request->ajax()) {
            $patient_list = $this->fetch_non_doctor_list($table_start_date, $table_end_date, $period_filter, $position_filter);
            $html = view('hosxp.er.partials._table_non_doctor', compact('patient_list'))->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'table_start_date' => $table_start_date,
                'table_end_date' => $table_end_date,
                'start_date_thai' => DateThai($table_start_date),
                'end_date_thai' => DateThai($table_end_date),
                'total' => count($patient_list)
            ]);
        }

        $patient_list = $this->fetch_non_doctor_list($table_start_date, $table_end_date, $period_filter, $position_filter);
        $monthly_stats = $this->fetch_non_doctor_monthly($year_start, $year_end);
        $summary_stats = $this->fetch_non_doctor_summary($year_start, $year_end);
        $top_diags = $this->fetch_non_doctor_diagtop($year_start, $year_end);
        $top_staff = $this->fetch_non_doctor_stafftop($year_start, $year_end);
        $position_types = $this->fetch_non_doctor_positions($year_start, $year_end);

        return view('hosxp.er.non_doctor', compact(
            'title', 'budget_year_select', 'budget_year', 'year_start', 'year_end',
            'table_start_date', 'table_end_date', 'start_date', 'end_date',
            'period_filter', 'position_filter', 'patient_list', 'monthly_stats',
            'summary_stats', 'top_diags', 'top_staff', 'position_types'
        ));
    }

    private function fetch_non_doctor_list($start_date, $end_date, $period = 'all', $position = 'all')
    {
        $query = "
            SELECT 
                o.vn,
                o.vstdate,
                o.vsttime,
                o.oqueue,
                o.hn,
                CONCAT(p.pname, p.fname, SPACE(1), p.lname) AS ptname,
                v.age_y,
                CONCAT(o.pttype, ' [', COALESCE(p1.hipdata_code, o.pttype), ']') AS pttype,
                o1.cc,
                v.pdx,
                COALESCE(i.name, '') AS pdx_name,
                COALESCE(d.name, 'ไม่ระบุ') AS dx_doctor,
                COALESCE(dp.name, 'ไม่ระบุตำแหน่ง') AS dx_position,
                COALESCE(ed.name, 'ไม่ระบุ') AS er_doctor,
                IF(o.an <> '' AND o.an IS NOT NULL, 'Admit', NULL) AS admit,
                IF(r.vn <> '' AND r.vn IS NOT NULL, CONCAT(r.refer_hospcode, ' [', COALESCE(r.pdx, ''), ']'), NULL) AS refer,
                CASE 
                    WHEN e.er_emergency_type = 1 THEN 'Resuscitate' 
                    WHEN e.er_emergency_type = 2 THEN 'Emergency' 
                    WHEN e.er_emergency_type = 3 THEN 'Urgency' 
                    WHEN e.er_emergency_type = 4 THEN 'Semi_Urgency'  
                    ELSE 'Non_Urgency' 
                END AS er_emergency_type,
                CASE 
                    WHEN TIME(o.vsttime) >= '19:00:00' THEN '19:00-24:00'
                    ELSE '00:00-08:00'
                END AS shift_period
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            LEFT JOIN patient p ON p.hn = o.hn
            LEFT JOIN pttype p1 ON p1.pttype = o.pttype
            LEFT JOIN opdscreen o1 ON o1.vn = o.vn
            LEFT JOIN vn_stat v ON v.vn = o.vn
            LEFT JOIN icd101 i ON i.code = v.pdx
            LEFT JOIN doctor d ON d.code = v.dx_doctor
            LEFT JOIN doctor_position dp ON dp.id = d.position_id
            LEFT JOIN doctor ed ON ed.code = e.er_doctor
            LEFT JOIN referout r ON r.vn = o.vn
            WHERE o.vstdate BETWEEN ? AND ?
            AND (TIME(o.vsttime) >= '19:00:00' OR TIME(o.vsttime) < '08:00:00')
            AND (d.position_id <> 1 OR d.position_id IS NULL)
        ";

        $bindings = [$start_date, $end_date];

        if ($period === 'evening') {
            $query .= " AND TIME(o.vsttime) >= '19:00:00' ";
        } elseif ($period === 'night') {
            $query .= " AND TIME(o.vsttime) < '08:00:00' ";
        }

        if ($position !== 'all' && $position !== '') {
            if ($position === '0') {
                $query .= " AND (d.position_id IS NULL OR d.position_id = 0) ";
            } else {
                $query .= " AND d.position_id = ? ";
                $bindings[] = $position;
            }
        }

        $query .= " ORDER BY o.vstdate DESC, o.vsttime DESC ";

        return DB::connection('hosxp')->select($query, $bindings);
    }

    private function fetch_non_doctor_monthly($start_date, $end_date)
    {
        return DB::connection('hosxp')->select("
            SELECT 
                CASE 
                    WHEN MONTH(o.vstdate) = 10 THEN CONCAT('ต.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 11 THEN CONCAT('พ.ย. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 12 THEN CONCAT('ธ.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 1 THEN CONCAT('ม.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 2 THEN CONCAT('ก.พ. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 3 THEN CONCAT('มี.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 4 THEN CONCAT('เม.ย. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 5 THEN CONCAT('พ.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 6 THEN CONCAT('มิ.ย. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 7 THEN CONCAT('ก.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 8 THEN CONCAT('ส.ค. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                    WHEN MONTH(o.vstdate) = 9 THEN CONCAT('ก.ย. ', RIGHT(YEAR(o.vstdate) + 543, 2))
                END AS month_year,
                COUNT(DISTINCT o.vn) AS total_cases,
                SUM(CASE WHEN TIME(o.vsttime) >= '19:00:00' THEN 1 ELSE 0 END) AS evening_cases,
                SUM(CASE WHEN TIME(o.vsttime) < '08:00:00' THEN 1 ELSE 0 END) AS night_cases
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            LEFT JOIN vn_stat v ON v.vn = o.vn
            LEFT JOIN doctor d ON d.code = v.dx_doctor
            WHERE o.vstdate BETWEEN ? AND ?
            AND (TIME(o.vsttime) >= '19:00:00' OR TIME(o.vsttime) < '08:00:00')
            AND (d.position_id <> 1 OR d.position_id IS NULL)
            GROUP BY YEAR(o.vstdate), MONTH(o.vstdate)
            ORDER BY YEAR(o.vstdate), MONTH(o.vstdate)
        ", [$start_date, $end_date]);
    }

    private function fetch_non_doctor_summary($start_date, $end_date)
    {
        return DB::connection('hosxp')->selectOne("
            SELECT 
                COUNT(DISTINCT o.vn) AS total_cases,
                SUM(CASE WHEN TIME(o.vsttime) >= '19:00:00' THEN 1 ELSE 0 END) AS evening_cases,
                SUM(CASE WHEN TIME(o.vsttime) < '08:00:00' THEN 1 ELSE 0 END) AS night_cases,
                SUM(CASE WHEN o.an <> '' AND o.an IS NOT NULL THEN 1 ELSE 0 END) AS admit_cases,
                SUM(CASE WHEN r.vn <> '' AND r.vn IS NOT NULL THEN 1 ELSE 0 END) AS refer_cases,
                SUM(CASE WHEN e.er_emergency_type = 1 THEN 1 ELSE 0 END) AS level_1,
                SUM(CASE WHEN e.er_emergency_type = 2 THEN 1 ELSE 0 END) AS level_2,
                SUM(CASE WHEN e.er_emergency_type = 3 THEN 1 ELSE 0 END) AS level_3,
                SUM(CASE WHEN e.er_emergency_type = 4 THEN 1 ELSE 0 END) AS level_4,
                SUM(CASE WHEN e.er_emergency_type = 5 OR e.er_emergency_type IS NULL THEN 1 ELSE 0 END) AS level_5
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            LEFT JOIN vn_stat v ON v.vn = o.vn
            LEFT JOIN doctor d ON d.code = v.dx_doctor
            LEFT JOIN referout r ON r.vn = o.vn
            WHERE o.vstdate BETWEEN ? AND ?
            AND (TIME(o.vsttime) >= '19:00:00' OR TIME(o.vsttime) < '08:00:00')
            AND (d.position_id <> 1 OR d.position_id IS NULL)
        ", [$start_date, $end_date]);
    }

    private function fetch_non_doctor_diagtop($start_date, $end_date)
    {
        return DB::connection('hosxp')->select("
            SELECT CONCAT('[', v.pdx, '] ', COALESCE(i.name, 'ไม่ระบุ')) AS name,
                   i.tname AS tname,
                   COUNT(*) AS sum
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            LEFT JOIN vn_stat v ON v.vn = o.vn
            LEFT JOIN icd101 i ON i.code = v.pdx
            LEFT JOIN doctor d ON d.code = v.dx_doctor
            WHERE o.vstdate BETWEEN ? AND ?
            AND (TIME(o.vsttime) >= '19:00:00' OR TIME(o.vsttime) < '08:00:00')
            AND (d.position_id <> 1 OR d.position_id IS NULL)
            AND v.pdx <> '' AND v.pdx IS NOT NULL
            GROUP BY v.pdx, i.name, i.tname
            ORDER BY sum DESC
            LIMIT 10
        ", [$start_date, $end_date]);
    }

    private function fetch_non_doctor_stafftop($start_date, $end_date)
    {
        return DB::connection('hosxp')->select("
            SELECT COALESCE(d.name, 'ไม่ระบุชื่อ') AS staff_name,
                   COALESCE(dp.name, 'ไม่ระบุตำแหน่ง') AS position_name,
                   COUNT(*) AS total_count
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            LEFT JOIN vn_stat v ON v.vn = o.vn
            LEFT JOIN doctor d ON d.code = v.dx_doctor
            LEFT JOIN doctor_position dp ON dp.id = d.position_id
            WHERE o.vstdate BETWEEN ? AND ?
            AND (TIME(o.vsttime) >= '19:00:00' OR TIME(o.vsttime) < '08:00:00')
            AND (d.position_id <> 1 OR d.position_id IS NULL)
            GROUP BY d.code, d.name, dp.name
            ORDER BY total_count DESC
            LIMIT 10
        ", [$start_date, $end_date]);
    }

    private function fetch_non_doctor_positions($start_date, $end_date)
    {
        return DB::connection('hosxp')->select("
            SELECT 
                COALESCE(dp.id, 0) AS position_id,
                COALESCE(dp.name, 'ไม่ระบุตำแหน่ง') AS position_name,
                COUNT(DISTINCT o.vn) AS total_count
            FROM er_regist e
            INNER JOIN ovst o ON o.vn = e.vn
            LEFT JOIN vn_stat v ON v.vn = o.vn
            LEFT JOIN doctor d ON d.code = v.dx_doctor
            LEFT JOIN doctor_position dp ON dp.id = d.position_id
            WHERE o.vstdate BETWEEN ? AND ?
            AND (TIME(o.vsttime) >= '19:00:00' OR TIME(o.vsttime) < '08:00:00')
            AND (d.position_id <> 1 OR d.position_id IS NULL)
            GROUP BY dp.id, dp.name
            ORDER BY total_count DESC
        ", [$start_date, $end_date]);
    }

    private function resolveDateRange(Request $request)
    {
        $budget_year_select = DB::table('budget_year')
            ->select('LEAVE_YEAR_ID', 'LEAVE_YEAR_NAME')
            ->orderByDesc('LEAVE_YEAR_ID')
            ->limit(7)
            ->get();

        $budget_year_now = DB::table('budget_year')
            ->whereDate('DATE_END', '>=', date('Y-m-d'))
            ->whereDate('DATE_BEGIN', '<=', date('Y-m-d'))
            ->value('LEAVE_YEAR_ID');

        $budget_year = $request->budget_year ?: $budget_year_now;

        $year_start = ($budget_year - 544) . '-10-01';
        $year_end = ($budget_year - 543) . '-09-30';

        $year_data = DB::table('budget_year')->where('LEAVE_YEAR_ID', $budget_year)->first();
        if ($year_data) {
            $year_start = $year_data->DATE_BEGIN;
            $year_end = $year_data->DATE_END;
        }

        // Default table date range: current month if in budget year, else September of budget year
        $today = date('Y-m-d');
        if ($today >= $year_start && $today <= $year_end) {
            $table_start_date = date('Y-m-01');
            $table_end_date = date('Y-m-t');
        } else {
            $table_start_date = ($budget_year - 543) . '-09-01';
            $table_end_date = ($budget_year - 543) . '-09-30';
        }

        if ($request->filled('table_start_date') && $request->filled('table_end_date')) {
            $table_start_date = $request->table_start_date;
            $table_end_date = $request->table_end_date;
        } elseif ($request->filled('start_date') && $request->filled('end_date') && !$request->has('budget_year_changed')) {
            $table_start_date = $request->start_date;
            $table_end_date = $request->end_date;
        }

        return [
            'year_start' => $year_start,
            'year_end' => $year_end,
            'table_start_date' => $table_start_date,
            'table_end_date' => $table_end_date,
            'start_date' => $year_start,
            'end_date' => $year_end,
            'budget_year' => $budget_year,
            'budget_year_select' => $budget_year_select
        ];
    }
}
