<?php

namespace App\Http\Controllers\Hosxp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class PharController extends Controller
{
    public function index(Request $request)
    {
        $title = 'งานเภสัชกรรม';
        return view('hosxp.phar.index', compact('title'));
    }

    public function top20_value(Request $request)
    {
        $title = '20 อันดับมูลค่าการใช้ยา';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // Summary Data from HOSxP
        $summary_opd = DB::connection('hosxp')->selectOne('
            SELECT ROUND(SUM(sum_price),2) as value, COUNT(DISTINCT vn) as count
            FROM opitemrece
            WHERE rxdate BETWEEN ? AND ?
            AND icode LIKE "1%" AND vn IS NOT NULL
        ', [$start_date, $end_date]);

        $summary_ipd = DB::connection('hosxp')->selectOne('
            SELECT ROUND(SUM(o.sum_price),2) as value, COUNT(DISTINCT o.an) as count
            FROM opitemrece o
            LEFT JOIN an_stat a ON a.an = o.an
            WHERE o.rxdate BETWEEN ? AND ?
            AND o.icode LIKE "1%" AND o.an IS NOT NULL
        ', [$start_date, $end_date]);

        $summary = [
            'total_value' => ($summary_opd->value ?? 0) + ($summary_ipd->value ?? 0),
            'opd_value' => $summary_opd->value ?? 0,
            'ipd_value' => $summary_ipd->value ?? 0,
            'presc_count' => ($summary_opd->count ?? 0) + ($summary_ipd->count ?? 0),
        ];

        // Top 20 OPD Drugs
        $top20_opd = DB::connection('hosxp')->select('
            SELECT d.name, ROUND(SUM(o.sum_price),2) as value, SUM(o.qty) as qty
            FROM opitemrece o
            JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
            AND o.icode LIKE "1%" AND o.vn IS NOT NULL
            GROUP BY d.name
            ORDER BY value DESC
            LIMIT 20
        ', [$start_date, $end_date]);

        // Top 20 IPD Drugs
        $top20_ipd = DB::connection('hosxp')->select('
            SELECT d.name, ROUND(SUM(o.sum_price),2) as value, SUM(o.qty) as qty
            FROM opitemrece o
            JOIN drugitems d ON d.icode = o.icode
            LEFT JOIN an_stat a ON a.an = o.an
            WHERE o.rxdate BETWEEN ? AND ?
            AND o.icode LIKE "1%" AND o.an IS NOT NULL
            GROUP BY d.name
            ORDER BY value DESC
            LIMIT 20
        ', [$start_date, $end_date]);

        return view('hosxp.phar.top20_value', compact(
            'title', 
            'budget_year_select', 
            'budget_year', 
            'start_date', 
            'end_date',
            'summary',
            'top20_opd',
            'top20_ipd'
        ));
    }

    public function prescription_count(Request $request)
    {
        $title = 'จำนวนใบสั่งยา';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // Prescription Data OPD
        $prescription_opd = DB::connection('hosxp')->select('
            SELECT CASE 
                WHEN MONTH(rxdate)="10" THEN CONCAT("ต.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="11" THEN CONCAT("พ.ย. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="12" THEN CONCAT("ธ.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="1" THEN CONCAT("ม.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="2" THEN CONCAT("ก.พ. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="3" THEN CONCAT("มี.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="4" THEN CONCAT("เม.ย. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="5" THEN CONCAT("พ.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="6" THEN CONCAT("มิ.ย. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="7" THEN CONCAT("ก.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="8" THEN CONCAT("ส.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="9" THEN CONCAT("ก.ย. ",RIGHT(YEAR(rxdate)+543,2))
            END AS month_name, 
            COUNT(DISTINCT vn) AS count, 
            COUNT(icode) AS drug_count,
            ROUND(SUM(qty*cost),2) as sum_cost,
            ROUND(SUM(sum_price),2) as sum_price,
            YEAR(rxdate) as y, MONTH(rxdate) as m
            FROM opitemrece 
            WHERE rxdate BETWEEN ? AND ?
            AND icode LIKE "1%" AND (vn IS NOT NULL AND vn <> "")
            GROUP BY y, m, month_name
            ORDER BY y, m
        ', [$start_date, $end_date]);

        // Prescription Data IPD
        $prescription_ipd = DB::connection('hosxp')->select('
            SELECT CASE 
                WHEN MONTH(rxdate)="10" THEN CONCAT("ต.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="11" THEN CONCAT("พ.ย. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="12" THEN CONCAT("ธ.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="1" THEN CONCAT("ม.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="2" THEN CONCAT("ก.พ. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="3" THEN CONCAT("มี.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="4" THEN CONCAT("เม.ย. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="5" THEN CONCAT("พ.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="6" THEN CONCAT("มิ.ย. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="7" THEN CONCAT("ก.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="8" THEN CONCAT("ส.ค. ",RIGHT(YEAR(rxdate)+543,2))
                WHEN MONTH(rxdate)="9" THEN CONCAT("ก.ย. ",RIGHT(YEAR(rxdate)+543,2))
            END AS month_name, 
            COUNT(DISTINCT order_no) AS count, 
            COUNT(icode) AS drug_count,
            ROUND(SUM(qty*cost),2) as sum_cost,
            ROUND(SUM(sum_price),2) as sum_price,
            YEAR(rxdate) as y, MONTH(rxdate) as m
            FROM opitemrece 
            WHERE rxdate BETWEEN ? AND ?
            AND icode LIKE "1%" AND (an IS NOT NULL AND an <> "")
            GROUP BY y, m, month_name
            ORDER BY y, m
        ', [$start_date, $end_date]);

        return view('hosxp.phar.prescription_count', compact(
            'title', 
            'budget_year_select', 
            'budget_year', 
            'start_date', 
            'end_date',
            'prescription_opd',
            'prescription_ipd'
        ));
    }

    public function top20_diag(Request $request)
    {
        $title = '20 อันดับโรค (Primary Diagnosis)';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // Top 20 Diag OPD
        $top20_diag_opd = DB::connection('hosxp')->select('
            SELECT CONCAT("[",a.pdx,"] " ,a.name) as name,
            COUNT(DISTINCT a.hn) as hn_count, COUNT(DISTINCT a.vn) as visit_count, 
            SUM(b.sum_cost) AS sum_cost, SUM(b.sum_price) AS sum_price
            FROM
            (SELECT v.vstdate,v.hn,v.vn,v.sex,v.pdx,i.name
            FROM vn_stat v
            LEFT JOIN icd101 i ON i.code=v.pdx
            WHERE v.vstdate BETWEEN ? AND ?
            AND (v.pdx<>"" OR v.pdx IS NOT NULL) AND v.pdx NOT LIKE "z%" AND v.pdx NOT IN ("u119")) AS a
            LEFT JOIN
            (SELECT vn, SUM(qty*cost) as sum_cost, SUM(sum_price) as sum_price
            FROM opitemrece
            WHERE rxdate BETWEEN ? AND ?
            AND icode LIKE "1%" AND vn IS NOT NULL
            GROUP BY vn) AS b ON a.vn=b.vn
            GROUP BY a.pdx, a.name
            ORDER BY visit_count DESC LIMIT 20
        ', [$start_date, $end_date, $start_date, $end_date]);

        // Top 20 Diag IPD
        $top20_diag_ipd = DB::connection('hosxp')->select('
            SELECT CONCAT("[",a.pdx,"] " ,a.name) as name,
            COUNT(DISTINCT a.hn) as hn_count, COUNT(DISTINCT a.an) as visit_count, 
            SUM(b.sum_cost) AS sum_cost, SUM(b.sum_price) AS sum_price
            FROM
            (SELECT a.dchdate,a.hn,a.an,a.sex,a.pdx,i.name
            FROM an_stat a
            LEFT JOIN icd101 i ON i.code=a.pdx
            WHERE a.dchdate BETWEEN ? AND ?
            AND a.ward NOT IN ("06","07")
            AND (a.pdx <> "" AND a.pdx IS NOT NULL) AND a.pdx NOT LIKE "z%" AND a.pdx NOT IN ("u119")) AS a
            LEFT JOIN
            (SELECT an, SUM(qty*cost) as sum_cost, SUM(sum_price) as sum_price
            FROM opitemrece
            WHERE rxdate BETWEEN ? AND ?
            AND icode LIKE "1%" AND an IS NOT NULL AND an <>""
            GROUP BY an) AS b ON a.an=b.an
            GROUP BY a.pdx, a.name
            ORDER BY visit_count DESC LIMIT 20
        ', [$start_date, $end_date, $start_date, $end_date]);

        return view('hosxp.phar.top20_diag', compact(
            'title', 
            'budget_year_select', 
            'budget_year', 
            'start_date', 
            'end_date',
            'top20_diag_opd',
            'top20_diag_ipd'
        ));
    }

    public function warfarin(Request $request)
    {
        $title = 'ข้อมูลการใช้ยา Warfarin';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // OPD Query
        $warfarin_opd = DB::connection('hosxp')->select('
            SELECT o.vn, o.vstdate, o.vsttime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                v.age_y,o.hn,o1.rxdate,o1.rxtime,d2.`code` AS drugusage,lh.report_date,lh.report_time,
                lo.lab_items_name_ref AS pt,lo.lab_order_result AS pt_result,
                lo2.lab_items_name_ref AS inr,lo2.lab_order_result AS inr_result,
                CASE WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370601") THEN "รพ.สต.หัวตะพาน" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("4","5","6","10","11")) THEN "รพ.สต.โนนหนามแท่ง"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("1","2","3","7","8","9","12")) THEN "รพ.สต.คำพระ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370603" ) THEN "รพ.สต.เค็งใหญ่"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370604" ) THEN "รพ.สต.โคกเลาะ"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("2","5","6","7","8","9")) THEN "รพ.สต.ขุมเหล็ก" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("1","3","4","10","11","12")) THEN "รพ.สต.โพนเมืองน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606"AND p.moopart IN ("1","3","7","10","11","12","13")) THEN "รพ.สต.สร้างถ่อน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606" AND p.moopart IN ("2","4","5","6","8","9") ) THEN "รพ.สต.นาคู" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("3","6","7","8","9")) THEN "รพ.สต.หนองยอ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("1","2","4","5","10","11","12")) THEN "รพ.สต.จิกดู่"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370608" ) THEN "PCU รัตนวารี" 
                ELSE "นอกเขตอำเภอหัวตะพาน" END AS "pcu" 
            FROM ovst o
            INNER JOIN opitemrece o1 ON o1.vn=o.vn AND o1.icode IN ("1550002","1500035","1500036")
            LEFT JOIN patient p ON p.hn=o.hn
            LEFT JOIN vn_stat v ON v.vn=o.vn
            LEFT JOIN drugitems d1 ON d1.icode=o1.icode
            LEFT JOIN drugusage d2 ON d2.drugusage=o1.drugusage
            INNER JOIN lab_head lh ON lh.vn=o.vn
            LEFT JOIN lab_head lh2 ON lh2.vn=o.vn
            LEFT JOIN lab_order lo ON lo.lab_order_number=lh.lab_order_number AND lo.lab_items_code ="350" 
            LEFT JOIN lab_order lo2 ON lo2.lab_order_number=lh2.lab_order_number AND lo2.lab_items_code ="353" 
            WHERE o.vstdate BETWEEN ? AND ?
            AND ((lo.lab_items_code ="350" AND lo.lab_order_result <>"") OR (lo2.lab_items_code ="353" AND lo2.lab_order_result <>""))
            GROUP BY o.vn,o1.icode,lo.lab_items_code
            ORDER BY pcu,o.hn,o.vstdate,o1.icode,lo.lab_items_code
        ', [$start_date, $end_date]);

        // IPD Query
        $warfarin_ipd = DB::connection('hosxp')->select('
            SELECT i.an, i.regdate, i.regtime, i.dchdate, i.dchtime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                a.age_y,i.hn,o1.rxdate,o1.rxtime,d2.`code` AS drugusage,lh.report_date,lh.report_time,
                lo.lab_items_name_ref AS pt,lo.lab_order_result AS pt_result,
                lo2.lab_items_name_ref AS inr,lo2.lab_order_result AS inr_result,
                CASE WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370601") THEN "รพ.สต.หัวตะพาน" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("4","5","6","10","11")) THEN "รพ.สต.โนนหนามแท่ง"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("1","2","3","7","8","9","12")) THEN "รพ.สต.คำพระ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370603" ) THEN "รพ.สต.เค็งใหญ่"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370604" ) THEN "รพ.สต.โคกเลาะ"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("2","5","6","7","8","9")) THEN "รพ.สต.ขุมเหล็ก" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("1","3","4","10","11","12")) THEN "รพ.สต.โพนเมืองน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606"AND p.moopart IN ("1","3","7","10","11","12","13")) THEN "รพ.สต.สร้างถ่อน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606" AND p.moopart IN ("2","4","5","6","8","9") ) THEN "รพ.สต.นาคู" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("3","6","7","8","9")) THEN "รพ.สต.หนองยอ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("1","2","4","5","10","11","12")) THEN "รพ.สต.จิกดู่"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370608" ) THEN "PCU รัตนวารี" 
                ELSE "นอกเขตอำเภอหัวตะพาน" END AS "pcu" 
            FROM ipt i
            INNER JOIN opitemrece o1 ON o1.an=i.an AND o1.icode IN ("1550002","1500035","1500036")
            LEFT JOIN patient p ON p.hn=i.hn
            LEFT JOIN an_stat a ON a.an=i.an
            LEFT JOIN drugitems d1 ON d1.icode=o1.icode
            LEFT JOIN drugusage d2 ON d2.drugusage=o1.drugusage
            INNER JOIN lab_head lh ON lh.vn=i.an
            LEFT JOIN lab_head lh2 ON lh2.vn=i.an
            LEFT JOIN lab_order lo ON lo.lab_order_number=lh.lab_order_number AND lo.lab_items_code ="350" 
            LEFT JOIN lab_order lo2 ON lo2.lab_order_number=lh2.lab_order_number AND lo2.lab_items_code ="353" 
            WHERE i.regdate BETWEEN ? AND ?
            AND ((lo.lab_items_code ="350" AND lo.lab_order_result <>"") OR (lo2.lab_items_code ="353" AND lo2.lab_order_result <>""))
            GROUP BY i.an,o1.icode,o1.rxdate,lo.lab_items_code
            ORDER BY pcu,i.an,o1.icode,o1.rxdate,lo.lab_items_code
        ', [$start_date, $end_date]);

        // Process grouping by vn (OPD) and an (IPD)
        $grouped_opd = [];
        foreach ($warfarin_opd as $row) {
            $vn = $row->vn;
            if (!isset($grouped_opd[$vn])) {
                $grouped_opd[$vn] = [
                    'vn' => $vn,
                    'vstdate' => $row->vstdate,
                    'vsttime' => $row->vsttime,
                    'ptname' => $row->ptname,
                    'age_y' => $row->age_y,
                    'hn' => $row->hn,
                    'pcu' => $row->pcu,
                    'drugs' => [],
                    'labs' => []
                ];
            }
            
            // Add drug and usage if not already added
            $drug_exists = false;
            foreach ($grouped_opd[$vn]['drugs'] as $d) {
                if ($d['name'] == $row->drug && $d['usage'] == $row->drugusage) {
                    $drug_exists = true;
                    break;
                }
            }
            if (!$drug_exists) {
                $grouped_opd[$vn]['drugs'][] = [
                    'name' => $row->drug,
                    'usage' => $row->drugusage,
                    'rxdate' => $row->rxdate,
                    'rxtime' => $row->rxtime
                ];
            }

            // Add lab result if not already added
            $lab_key = ($row->report_date ?? '') . '_' . ($row->pt_result ?? '') . '_' . ($row->inr_result ?? '');
            if (!isset($grouped_opd[$vn]['labs'][$lab_key])) {
                $grouped_opd[$vn]['labs'][$lab_key] = [
                    'report_date' => $row->report_date,
                    'report_time' => $row->report_time,
                    'pt' => $row->pt,
                    'pt_result' => $row->pt_result,
                    'inr' => $row->inr,
                    'inr_result' => $row->inr_result
                ];
            }
        }

        $grouped_ipd = [];
        foreach ($warfarin_ipd as $row) {
            $an = $row->an;
            if (!isset($grouped_ipd[$an])) {
                $grouped_ipd[$an] = [
                    'an' => $an,
                    'regdate' => $row->regdate,
                    'regtime' => $row->regtime,
                    'dchdate' => $row->dchdate,
                    'dchtime' => $row->dchtime,
                    'ptname' => $row->ptname,
                    'age_y' => $row->age_y,
                    'hn' => $row->hn,
                    'pcu' => $row->pcu,
                    'drugs' => [],
                    'labs' => []
                ];
            }
            
            // Add drug and usage if not already added
            $drug_exists = false;
            foreach ($grouped_ipd[$an]['drugs'] as $d) {
                if ($d['name'] == $row->drug && $d['usage'] == $row->drugusage) {
                    $drug_exists = true;
                    break;
                }
            }
            if (!$drug_exists) {
                $grouped_ipd[$an]['drugs'][] = [
                    'name' => $row->drug,
                    'usage' => $row->drugusage,
                    'rxdate' => $row->rxdate,
                    'rxtime' => $row->rxtime
                ];
            }

            // Add lab result if not already added
            $lab_key = ($row->report_date ?? '') . '_' . ($row->pt_result ?? '') . '_' . ($row->inr_result ?? '');
            if (!isset($grouped_ipd[$an]['labs'][$lab_key])) {
                $grouped_ipd[$an]['labs'][$lab_key] = [
                    'report_date' => $row->report_date,
                    'report_time' => $row->report_time,
                    'pt' => $row->pt,
                    'pt_result' => $row->pt_result,
                    'inr' => $row->inr,
                    'inr_result' => $row->inr_result
                ];
            }
        }

        // Process monthly counts for charts
        $monthly_opd = $this->aggregateMonthly($warfarin_opd, $start_date, $end_date, 'rxdate');
        $monthly_ipd = $this->aggregateMonthly($warfarin_ipd, $start_date, $end_date, 'rxdate');

        return view('hosxp.phar.warfarin', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'grouped_opd',
            'grouped_ipd',
            'monthly_opd',
            'monthly_ipd'
        ));
    }

    public function metformin(Request $request)
    {
        $title = 'ข้อมูลการใช้ยา Metformin';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // OPD Query
        $metformin_opd = DB::connection('hosxp')->select('
            SELECT o.vn, o.vstdate, o.vsttime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                v.age_y,o.hn,o1.rxdate,o1.rxtime,d2.`code` AS drugusage,lh.report_date,lh.report_time,
                lo.lab_items_name_ref AS pt,lo.lab_order_result AS pt_result,
                CASE WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370601") THEN "รพ.สต.หัวตะพาน" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("4","5","6","10","11")) THEN "รพ.สต.โนนหนามแท่ง"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("1","2","3","7","8","9","12")) THEN "รพ.สต.คำพระ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370603" ) THEN "รพ.สต.เค็งใหญ่"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370604" ) THEN "รพ.สต.โคกเลาะ"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("2","5","6","7","8","9")) THEN "รพ.สต.ขุมเหล็ก" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("1","3","4","10","11","12")) THEN "รพ.สต.โพนเมืองน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606"AND p.moopart IN ("1","3","7","10","11","12","13")) THEN "รพ.สต.สร้างถ่อน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606" AND p.moopart IN ("2","4","5","6","8","9") ) THEN "รพ.สต.นาคู" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("3","6","7","8","9")) THEN "รพ.สต.หนองยอ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("1","2","4","5","10","11","12")) THEN "รพ.สต.จิกดู่"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370608" ) THEN "PCU รัตนวารี" 
                ELSE "นอกเขตอำเภอหัวตะพาน" END AS "pcu" 
            FROM ovst o
            INNER JOIN opitemrece o1 ON o1.vn=o.vn AND o1.icode IN ("1000189","1550032")
            LEFT JOIN patient p ON p.hn=o.hn
            LEFT JOIN vn_stat v ON v.vn=o.vn
            LEFT JOIN drugitems d1 ON d1.icode=o1.icode
            LEFT JOIN drugusage d2 ON d2.drugusage=o1.drugusage
            INNER JOIN lab_head lh ON lh.vn=o.vn
            INNER JOIN lab_order lo ON lo.lab_order_number=lh.lab_order_number AND lo.lab_items_code = "693" 
            WHERE o.vstdate BETWEEN ? AND ?
            AND lo.lab_order_result <> ""
            GROUP BY o.vn,o1.icode
            ORDER BY pcu,o.hn,o.vstdate,o1.icode
        ', [$start_date, $end_date]);

        // IPD Query
        $metformin_ipd = DB::connection('hosxp')->select('
            SELECT i.an, i.regdate, i.regtime, i.dchdate, i.dchtime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                a.age_y,i.hn,o1.rxdate,o1.rxtime,d2.`code` AS drugusage,lh.report_date,lh.report_time,
                lo.lab_items_name_ref AS pt,lo.lab_order_result AS pt_result,
                CASE WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370601") THEN "รพ.สต.หัวตะพาน" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("4","5","6","10","11")) THEN "รพ.สต.โนนหนามแท่ง"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("1","2","3","7","8","9","12")) THEN "รพ.สต.คำพระ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370603" ) THEN "รพ.สต.เค็งใหญ่"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370604" ) THEN "รพ.สต.โคกเลาะ"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("2","5","6","7","8","9")) THEN "รพ.สต.ขุมเหล็ก" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("1","3","4","10","11","12")) THEN "รพ.สต.โพนเมืองน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606"AND p.moopart IN ("1","3","7","10","11","12","13")) THEN "รพ.สต.สร้างถ่อน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606" AND p.moopart IN ("2","4","5","6","8","9") ) THEN "รพ.สต.นาคู" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("3","6","7","8","9")) THEN "รพ.สต.หนองยอ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("1","2","4","5","10","11","12")) THEN "รพ.สต.จิกดู่"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370608" ) THEN "PCU รัตนวารี" 
                ELSE "นอกเขตอำเภอหัวตะพาน" END AS "pcu" 
            FROM ipt i
            INNER JOIN opitemrece o1 ON o1.an=i.an AND o1.icode IN ("1000189","1550032")
            LEFT JOIN patient p ON p.hn=i.hn
            LEFT JOIN an_stat a ON a.an=i.an
            LEFT JOIN drugitems d1 ON d1.icode=o1.icode
            LEFT JOIN drugusage d2 ON d2.drugusage=o1.drugusage
            INNER JOIN lab_head lh ON lh.vn=i.an
            INNER JOIN lab_order lo ON lo.lab_order_number=lh.lab_order_number AND lo.lab_items_code = "693" 
            WHERE i.regdate BETWEEN ? AND ?
            AND lo.lab_order_result <> ""
            GROUP BY i.an,o1.icode,o1.rxdate
            ORDER BY pcu,i.an,o1.icode,o1.rxdate
        ', [$start_date, $end_date]);

        // Process grouping by vn (OPD) and an (IPD)
        $grouped_opd = [];
        foreach ($metformin_opd as $row) {
            $vn = $row->vn;
            if (!isset($grouped_opd[$vn])) {
                $grouped_opd[$vn] = [
                    'vn' => $vn,
                    'vstdate' => $row->vstdate,
                    'vsttime' => $row->vsttime,
                    'ptname' => $row->ptname,
                    'age_y' => $row->age_y,
                    'hn' => $row->hn,
                    'pcu' => $row->pcu,
                    'drugs' => [],
                    'labs' => []
                ];
            }
            
            // Add drug
            $drug_exists = false;
            foreach ($grouped_opd[$vn]['drugs'] as $d) {
                if ($d['name'] == $row->drug && $d['usage'] == $row->drugusage) {
                    $drug_exists = true;
                    break;
                }
            }
            if (!$drug_exists) {
                $grouped_opd[$vn]['drugs'][] = [
                    'name' => $row->drug,
                    'usage' => $row->drugusage,
                    'rxdate' => $row->rxdate,
                    'rxtime' => $row->rxtime
                ];
            }

            // Add lab
            $lab_key = ($row->report_date ?? '') . '_' . ($row->pt_result ?? '');
            if (!isset($grouped_opd[$vn]['labs'][$lab_key])) {
                $grouped_opd[$vn]['labs'][$lab_key] = [
                    'report_date' => $row->report_date,
                    'report_time' => $row->report_time,
                    'pt' => $row->pt,
                    'pt_result' => $row->pt_result
                ];
            }
        }

        $grouped_ipd = [];
        foreach ($metformin_ipd as $row) {
            $an = $row->an;
            if (!isset($grouped_ipd[$an])) {
                $grouped_ipd[$an] = [
                    'an' => $an,
                    'regdate' => $row->regdate,
                    'regtime' => $row->regtime,
                    'dchdate' => $row->dchdate,
                    'dchtime' => $row->dchtime,
                    'ptname' => $row->ptname,
                    'age_y' => $row->age_y,
                    'hn' => $row->hn,
                    'pcu' => $row->pcu,
                    'drugs' => [],
                    'labs' => []
                ];
            }
            
            // Add drug
            $drug_exists = false;
            foreach ($grouped_ipd[$an]['drugs'] as $d) {
                if ($d['name'] == $row->drug && $d['usage'] == $row->drugusage) {
                    $drug_exists = true;
                    break;
                }
            }
            if (!$drug_exists) {
                $grouped_ipd[$an]['drugs'][] = [
                    'name' => $row->drug,
                    'usage' => $row->drugusage,
                    'rxdate' => $row->rxdate,
                    'rxtime' => $row->rxtime
                ];
            }

            // Add lab
            $lab_key = ($row->report_date ?? '') . '_' . ($row->pt_result ?? '');
            if (!isset($grouped_ipd[$an]['labs'][$lab_key])) {
                $grouped_ipd[$an]['labs'][$lab_key] = [
                    'report_date' => $row->report_date,
                    'report_time' => $row->report_time,
                    'pt' => $row->pt,
                    'pt_result' => $row->pt_result
                ];
            }
        }

        // Process monthly counts for charts
        $monthly_opd = $this->aggregateMonthly($metformin_opd, $start_date, $end_date, 'rxdate');
        $monthly_ipd = $this->aggregateMonthly($metformin_ipd, $start_date, $end_date, 'rxdate');

        return view('hosxp.phar.metformin', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'grouped_opd',
            'grouped_ipd',
            'monthly_opd',
            'monthly_ipd'
        ));
    }

    public function due(Request $request)
    {
        $title = 'ข้อมูลการใช้ยา DUE';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // OPD Query
        $due_opd = DB::connection('hosxp')->select('
            SELECT o.vn, o.vstdate, o.vsttime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                v.age_y,o.hn,o1.rxdate,o1.rxtime,d2.`code` AS drugusage,lh.report_date,lh.report_time,
                lo.lab_items_name_ref AS pt,lo.lab_order_result AS pt_result,
                CASE WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370601") THEN "รพ.สต.หัวตะพาน" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("4","5","6","10","11")) THEN "รพ.สต.โนนหนามแท่ง"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("1","2","3","7","8","9","12")) THEN "รพ.สต.คำพระ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370603" ) THEN "รพ.สต.เค็งใหญ่"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370604" ) THEN "รพ.สต.โคกเลาะ"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("2","5","6","7","8","9")) THEN "รพ.สต.ขุมเหล็ก" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("1","3","4","10","11","12")) THEN "รพ.สต.โพนเมืองน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606"AND p.moopart IN ("1","3","7","10","11","12","13")) THEN "รพ.สต.สร้างถ่อน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606" AND p.moopart IN ("2","4","5","6","8","9") ) THEN "รพ.สต.นาคู" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("3","6","7","8","9")) THEN "รพ.สต.หนองยอ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("1","2","4","5","10","11","12")) THEN "รพ.สต.จิกดู่"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370608" ) THEN "PCU รัตนวารี" 
                ELSE "นอกเขตอำเภอหัวตะพาน" END AS "pcu" 
            FROM ovst o
            INNER JOIN opitemrece o1 ON o1.vn=o.vn AND o1.icode IN ("1000048","1520046","1610023","1610015","1631004")
            LEFT JOIN patient p ON p.hn=o.hn
            LEFT JOIN vn_stat v ON v.vn=o.vn
            LEFT JOIN drugitems d1 ON d1.icode=o1.icode
            LEFT JOIN drugusage d2 ON d2.drugusage=o1.drugusage
            INNER JOIN lab_head lh ON lh.vn=o.vn
            INNER JOIN lab_order lo ON lo.lab_order_number=lh.lab_order_number AND lo.lab_items_code = "4" 
            WHERE o.vstdate BETWEEN ? AND ?
            AND lo.lab_order_result <> ""
            GROUP BY o.vn,o1.icode
            ORDER BY pcu,o.hn,o.vstdate,o1.icode
        ', [$start_date, $end_date]);

        // IPD Query
        $due_ipd = DB::connection('hosxp')->select('
            SELECT i.an, i.regdate, i.regtime, i.dchdate, i.dchtime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                a.age_y,i.hn,o1.rxdate,o1.rxtime,d2.`code` AS drugusage,lh.report_date,lh.report_time,
                lo.lab_items_name_ref AS pt,lo.lab_order_result AS pt_result,
                CASE WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370601") THEN "รพ.สต.หัวตะพาน" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("4","5","6","10","11")) THEN "รพ.สต.โนนหนามแท่ง"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370602" AND p.moopart IN ("1","2","3","7","8","9","12")) THEN "รพ.สต.คำพระ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370603" ) THEN "รพ.สต.เค็งใหญ่"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370604" ) THEN "รพ.สต.โคกเลาะ"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("2","5","6","7","8","9")) THEN "รพ.สต.ขุมเหล็ก" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370605" AND p.moopart IN ("1","3","4","10","11","12")) THEN "รพ.สต.โพนเมืองน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606"AND p.moopart IN ("1","3","7","10","11","12","13")) THEN "รพ.สต.สร้างถ่อน้อย" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370606" AND p.moopart IN ("2","4","5","6","8","9") ) THEN "รพ.สต.นาคู" 
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("3","6","7","8","9")) THEN "รพ.สต.หนองยอ"  
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370607" AND p.moopart IN ("1","2","4","5","10","11","12")) THEN "รพ.สต.จิกดู่"   
                WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )="370608" ) THEN "PCU รัตนวารี" 
                ELSE "นอกเขตอำเภอหัวตะพาน" END AS "pcu" 
            FROM ipt i
            INNER JOIN opitemrece o1 ON o1.an=i.an AND o1.icode IN ("1000048","1520046","1610023","1610015","1631004")
            LEFT JOIN patient p ON p.hn=i.hn
            LEFT JOIN an_stat a ON a.an=i.an
            LEFT JOIN drugitems d1 ON d1.icode=o1.icode
            LEFT JOIN drugusage d2 ON d2.drugusage=o1.drugusage
            INNER JOIN lab_head lh ON lh.vn=i.an
            INNER JOIN lab_order lo ON lo.lab_order_number=lh.lab_order_number AND lo.lab_items_code = "4" 
            WHERE i.regdate BETWEEN ? AND ?
            AND lo.lab_order_result <> ""
            GROUP BY i.an,o1.icode,o1.rxdate
            ORDER BY pcu,i.an,o1.icode,o1.rxdate
        ', [$start_date, $end_date]);

        // Process grouping by vn (OPD) and an (IPD)
        $grouped_opd = [];
        foreach ($due_opd as $row) {
            $vn = $row->vn;
            if (!isset($grouped_opd[$vn])) {
                $grouped_opd[$vn] = [
                    'vn' => $vn,
                    'vstdate' => $row->vstdate,
                    'vsttime' => $row->vsttime,
                    'ptname' => $row->ptname,
                    'age_y' => $row->age_y,
                    'hn' => $row->hn,
                    'pcu' => $row->pcu,
                    'drugs' => [],
                    'labs' => []
                ];
            }
            
            // Add drug
            $drug_exists = false;
            foreach ($grouped_opd[$vn]['drugs'] as $d) {
                if ($d['name'] == $row->drug && $d['usage'] == $row->drugusage) {
                    $drug_exists = true;
                    break;
                }
            }
            if (!$drug_exists) {
                $grouped_opd[$vn]['drugs'][] = [
                    'name' => $row->drug,
                    'usage' => $row->drugusage,
                    'rxdate' => $row->rxdate,
                    'rxtime' => $row->rxtime
                ];
            }

            // Add lab
            $lab_key = ($row->report_date ?? '') . '_' . ($row->pt_result ?? '');
            if (!isset($grouped_opd[$vn]['labs'][$lab_key])) {
                $grouped_opd[$vn]['labs'][$lab_key] = [
                    'report_date' => $row->report_date,
                    'report_time' => $row->report_time,
                    'pt' => $row->pt,
                    'pt_result' => $row->pt_result
                ];
            }
        }

        $grouped_ipd = [];
        foreach ($due_ipd as $row) {
            $an = $row->an;
            if (!isset($grouped_ipd[$an])) {
                $grouped_ipd[$an] = [
                    'an' => $an,
                    'regdate' => $row->regdate,
                    'regtime' => $row->regtime,
                    'dchdate' => $row->dchdate,
                    'dchtime' => $row->dchtime,
                    'ptname' => $row->ptname,
                    'age_y' => $row->age_y,
                    'hn' => $row->hn,
                    'pcu' => $row->pcu,
                    'drugs' => [],
                    'labs' => []
                ];
            }
            
            // Add drug
            $drug_exists = false;
            foreach ($grouped_ipd[$an]['drugs'] as $d) {
                if ($d['name'] == $row->drug && $d['usage'] == $row->drugusage) {
                    $drug_exists = true;
                    break;
                }
            }
            if (!$drug_exists) {
                $grouped_ipd[$an]['drugs'][] = [
                    'name' => $row->drug,
                    'usage' => $row->drugusage,
                    'rxdate' => $row->rxdate,
                    'rxtime' => $row->rxtime
                ];
            }

            // Add lab
            $lab_key = ($row->report_date ?? '') . '_' . ($row->pt_result ?? '');
            if (!isset($grouped_ipd[$an]['labs'][$lab_key])) {
                $grouped_ipd[$an]['labs'][$lab_key] = [
                    'report_date' => $row->report_date,
                    'report_time' => $row->report_time,
                    'pt' => $row->pt,
                    'pt_result' => $row->pt_result
                ];
            }
        }

        // Process monthly counts for charts
        $monthly_opd = $this->aggregateMonthly($due_opd, $start_date, $end_date, 'rxdate');
        $monthly_ipd = $this->aggregateMonthly($due_ipd, $start_date, $end_date, 'rxdate');

        return view('hosxp.phar.due', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'grouped_opd',
            'grouped_ipd',
            'monthly_opd',
            'monthly_ipd'
        ));
    }

    public function antiviral(Request $request)
    {
        $title = 'ข้อมูลการใช้ยาต้านไวรัส';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // OPD Query
        $antiviral_opd = DB::connection('hosxp')->select('
            SELECT o.vn, o.vstdate, o.vsttime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                v.age_y,o.hn,p.cid,o1.rxdate,o1.rxtime,SUM(o1.qty) AS qty,pt.name AS pttype_name
            FROM ovst o
            INNER JOIN opitemrece o1 ON o1.vn=o.vn AND o1.icode IN ("1630768","1630855","1500051","1306001")
            LEFT JOIN patient p ON p.hn=o.hn
            LEFT JOIN vn_stat v ON v.vn=o.vn
            LEFT JOIN drugitems d1 ON d1.icode=o1.icode
            LEFT JOIN pttype pt ON pt.pttype=o.pttype
            WHERE o.vstdate BETWEEN ? AND ?
            AND pt.hipdata_code LIKE "SS%"
            GROUP BY o.vn,o1.icode
            ORDER BY o.vstdate,o.hn,o1.icode
        ', [$start_date, $end_date]);

        // IPD Query
        $antiviral_ipd = DB::connection('hosxp')->select('
            SELECT i.an, i.regdate, i.regtime, i.dchdate, i.dchtime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                a.age_y,i.hn,p.cid,o1.rxdate,o1.rxtime,SUM(o1.qty) AS qty,pt.name AS pttype_name
            FROM ipt i
            INNER JOIN opitemrece o1 ON o1.an=i.an AND o1.icode IN ("1630768","1630855","1500051","1306001")
            LEFT JOIN patient p ON p.hn=i.hn
            LEFT JOIN an_stat a ON a.an=i.an
            LEFT JOIN drugitems d1 ON d1.icode=o1.icode
            LEFT JOIN pttype pt ON pt.pttype=i.pttype
            WHERE i.regdate BETWEEN ? AND ?
            AND pt.hipdata_code LIKE "SS%"
            GROUP BY i.an,o1.icode
            ORDER BY i.regdate,i.hn,o1.icode
        ', [$start_date, $end_date]);

        return view('hosxp.phar.antiviral', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'antiviral_opd',
            'antiviral_ipd'
        ));
    }

    public function antiviral_pdf(Request $request)
    {
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $type = $request->type ?? 'opd';

        if ($type === 'ipd') {
            $data = DB::connection('hosxp')->select('
                SELECT i.an, i.regdate AS rxdate, i.regtime AS rxtime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                    a.age_y,i.hn,p.cid,SUM(o1.qty) AS qty,pt.name AS pttype_name
                FROM ipt i
                INNER JOIN opitemrece o1 ON o1.an=i.an AND o1.icode IN ("1630768","1630855","1500051","1306001")
                LEFT JOIN patient p ON p.hn=i.hn
                LEFT JOIN an_stat a ON a.an=i.an
                LEFT JOIN drugitems d1 ON d1.icode=o1.icode
                LEFT JOIN pttype pt ON pt.pttype=i.pttype
                WHERE i.regdate BETWEEN ? AND ?
                AND pt.hipdata_code LIKE "SS%"
                GROUP BY i.an,o1.icode
                ORDER BY i.regdate,i.hn,o1.icode
            ', [$start_date, $end_date]);
            $title = 'รายงานรายชื่อผู้ใช้เวชภัณฑ์ยาต้านไวรัส';
            $subtitle = 'สิทธิประกันสังคมผู้ป่วยใน โรงพยาบาลหัวตะพาน';
        } else {
            $data = DB::connection('hosxp')->select('
                SELECT o.vn, o.vstdate AS rxdate, o.vsttime AS rxtime, CONCAT(d1.`name`," ",d1.strength) AS drug ,CONCAT(p.pname,p.fname," ",p.lname) AS ptname,
                    v.age_y,o.hn,p.cid,SUM(o1.qty) AS qty,pt.name AS pttype_name
                FROM ovst o
                INNER JOIN opitemrece o1 ON o1.vn=o.vn AND o1.icode IN ("1630768","1630855","1500051","1306001")
                LEFT JOIN patient p ON p.hn=o.hn
                LEFT JOIN vn_stat v ON v.vn=o.vn
                LEFT JOIN drugitems d1 ON d1.icode=o1.icode
                LEFT JOIN pttype pt ON pt.pttype=o.pttype
                WHERE o.vstdate BETWEEN ? AND ?
                AND pt.hipdata_code LIKE "SS%"
                GROUP BY o.vn,o1.icode
                ORDER BY o.vstdate,o.hn,o1.icode
            ', [$start_date, $end_date]);
            $title = 'รายงานรายชื่อผู้ใช้เวชภัณฑ์ยาต้านไวรัส';
            $subtitle = 'สิทธิประกันสังคมผู้ป่วยนอก โรงพยาบาลหัวตะพาน';
        }

        // Calculate summary of each drug type at the bottom
        $summary = [];
        foreach ($data as $row) {
            $drug = $row->drug;
            if (!isset($summary[$drug])) {
                $summary[$drug] = 0;
            }
            $summary[$drug] += $row->qty;
        }

        $pdf = Pdf::loadView('hosxp.phar.antiviral_pdf', compact(
            'title',
            'subtitle',
            'start_date',
            'end_date',
            'data',
            'summary',
            'type'
        ));

        return $pdf->stream('antiviral_' . $type . '_report.pdf');
    }

    public function hd(Request $request)
    {
        $title = 'ข้อมูลการใช้ยา HD';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // OPD Query
        $hd_opd = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 8
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY o.icode
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // IPD Query
        $hd_ipd = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 8
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY o.icode
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // Monthly cost for chart
        $monthly_raw_opd = DB::connection('hosxp')->select('
            SELECT 
                d.name AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty * o.cost) AS cost
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 8
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY d.name, y, m
            ORDER BY d.name, y, m
        ', [$start_date, $end_date]);

        $monthly_raw_ipd = DB::connection('hosxp')->select('
            SELECT 
                d.name AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty * o.cost) AS cost
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 8
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY d.name, y, m
            ORDER BY d.name, y, m
        ', [$start_date, $end_date]);

        // Generate all months in range for X-Axis
        $thai_months = [
            '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
            '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
            '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
        ];
        
        $start = new \DateTime($start_date);
        $start->modify('first day of this month');
        $end = new \DateTime($end_date);
        $end->modify('last day of this month');
        
        $interval = new \DateInterval('P1M');
        $period = new \DatePeriod($start, $interval, $end);
        
        $month_keys = [];
        $month_categories = [];
        $months_list = [];
        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            $month_keys[] = $ym;
            list($y, $m) = explode('-', $ym);
            $thai_year = ($y + 543) % 100;
            $label = $thai_months[$m] . ' ' . $thai_year;
            $month_categories[] = $label;
            $months_list[] = [
                'key' => $ym,
                'label' => $label
            ];
        }

        // OPD Monthly rollup Query
        $hd_opd_monthly_raw = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 8
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY o.icode, month_key
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // IPD Monthly rollup Query
        $hd_ipd_monthly_raw = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 8
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY o.icode, month_key
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        $hd_opd_monthly = [];
        foreach ($hd_opd_monthly_raw as $row) {
            $hd_opd_monthly[$row->month_key][] = $row;
        }

        $hd_ipd_monthly = [];
        foreach ($hd_ipd_monthly_raw as $row) {
            $hd_ipd_monthly[$row->month_key][] = $row;
        }

        // Format chart helper
        $formatChart = function($raw_data) use ($month_keys) {
            $series = [];
            $drugs_data = [];
            
            // Group raw data by drug name
            foreach ($raw_data as $row) {
                $drug_name = $row->drug_name;
                $ym = sprintf('%04d-%02d', $row->y, $row->m);
                if (!isset($drugs_data[$drug_name])) {
                    $drugs_data[$drug_name] = array_fill_keys($month_keys, 0);
                }
                $drugs_data[$drug_name][$ym] = (float)$row->cost;
            }
            
            foreach ($drugs_data as $drug_name => $values) {
                $series[] = [
                    'name' => $drug_name,
                    'data' => array_values($values)
                ];
            }
            
            return $series;
        };

        $chart_series_opd = $formatChart($monthly_raw_opd);
        $chart_series_ipd = $formatChart($monthly_raw_ipd);

        return view('hosxp.phar.hd', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'hd_opd',
            'hd_ipd',
            'hd_opd_monthly',
            'hd_ipd_monthly',
            'month_categories',
            'months_list',
            'chart_series_opd',
            'chart_series_ipd'
        ));
    }

    public function esrd(Request $request)
    {
        $title = 'ข้อมูลการใช้ยา ESRD';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // OPD Query
        $esrd_opd = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 7
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY o.icode
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // IPD Query
        $esrd_ipd = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 7
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY o.icode
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // Monthly qty for chart
        $monthly_raw_opd = DB::connection('hosxp')->select('
            SELECT 
                d.name AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty) AS qty
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 7
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY d.name, y, m
            ORDER BY d.name, y, m
        ', [$start_date, $end_date]);

        $monthly_raw_ipd = DB::connection('hosxp')->select('
            SELECT 
                d.name AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty) AS qty
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 7
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY d.name, y, m
            ORDER BY d.name, y, m
        ', [$start_date, $end_date]);

        // Generate all months in range for X-Axis
        $thai_months = [
            '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
            '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
            '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
        ];
        
        $start = new \DateTime($start_date);
        $start->modify('first day of this month');
        $end = new \DateTime($end_date);
        $end->modify('last day of this month');
        
        $interval = new \DateInterval('P1M');
        $period = new \DatePeriod($start, $interval, $end);
        
        $month_keys = [];
        $month_categories = [];
        $months_list = [];
        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            $month_keys[] = $ym;
            list($y, $m) = explode('-', $ym);
            $thai_year = ($y + 543) % 100;
            $label = $thai_months[$m] . ' ' . $thai_year;
            $month_categories[] = $label;
            $months_list[] = [
                'key' => $ym,
                'label' => $label
            ];
        }

        // OPD Monthly rollup Query
        $esrd_opd_monthly_raw = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 7
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY o.icode, month_key
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // IPD Monthly rollup Query
        $esrd_ipd_monthly_raw = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = 7
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY o.icode, month_key
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        $esrd_opd_monthly = [];
        foreach ($esrd_opd_monthly_raw as $row) {
            $esrd_opd_monthly[$row->month_key][] = $row;
        }

        $esrd_ipd_monthly = [];
        foreach ($esrd_ipd_monthly_raw as $row) {
            $esrd_ipd_monthly[$row->month_key][] = $row;
        }

        // Format chart helper
        $formatChart = function($raw_data) use ($month_keys) {
            $series = [];
            $drugs_data = [];
            
            // Group raw data by drug name
            foreach ($raw_data as $row) {
                $drug_name = $row->drug_name;
                $ym = sprintf('%04d-%02d', $row->y, $row->m);
                if (!isset($drugs_data[$drug_name])) {
                    $drugs_data[$drug_name] = array_fill_keys($month_keys, 0);
                }
                $drugs_data[$drug_name][$ym] = (float)$row->qty;
            }
            
            foreach ($drugs_data as $drug_name => $values) {
                $series[] = [
                    'name' => $drug_name,
                    'data' => array_values($values)
                ];
            }
            
            return $series;
        };

        $chart_series_opd = $formatChart($monthly_raw_opd);
        $chart_series_ipd = $formatChart($monthly_raw_ipd);

        return view('hosxp.phar.esrd', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'esrd_opd',
            'esrd_ipd',
            'esrd_opd_monthly',
            'esrd_ipd_monthly',
            'month_categories',
            'months_list',
            'chart_series_opd',
            'chart_series_ipd'
        ));
    }

    public function herbal(Request $request)
    {
        $title = 'มูลค่าการใช้ยาสมุนไพร';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // OPD Query (Optimized)
        $herbal_opd = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                CONCAT(d.name, SPACE(1), d.strength) AS drug_name,
                d.generic_name,
                COUNT(DISTINCT o.hn) AS total_hn,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN (
                SELECT icode FROM drugitems_ref_code WHERE drugitems_ref_code_type_id = 1 AND ref_code LIKE "4%"
                UNION
                SELECT icode FROM drugitems_property_list WHERE drugitems_property_id = 1
            ) herbal ON herbal.icode = o.icode
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY o.icode
            ORDER BY d.name
        ', [$start_date, $end_date]);

        // IPD Query (Optimized)
        $herbal_ipd = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                CONCAT(d.name, SPACE(1), d.strength) AS drug_name,
                d.generic_name,
                COUNT(DISTINCT o.hn) AS total_hn,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN (
                SELECT icode FROM drugitems_ref_code WHERE drugitems_ref_code_type_id = 1 AND ref_code LIKE "4%"
                UNION
                SELECT icode FROM drugitems_property_list WHERE drugitems_property_id = 1
            ) herbal ON herbal.icode = o.icode
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY o.icode
            ORDER BY d.name
        ', [$start_date, $end_date]);

        // Monthly qty for chart
        $monthly_raw_opd = DB::connection('hosxp')->select('
            SELECT 
                d.name AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty) AS qty
            FROM opitemrece o
            INNER JOIN (
                SELECT icode FROM drugitems_ref_code WHERE drugitems_ref_code_type_id = 1 AND ref_code LIKE "4%"
                UNION
                SELECT icode FROM drugitems_property_list WHERE drugitems_property_id = 1
            ) herbal ON herbal.icode = o.icode
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY d.name, y, m
            ORDER BY d.name, y, m
        ', [$start_date, $end_date]);

        $monthly_raw_ipd = DB::connection('hosxp')->select('
            SELECT 
                d.name AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty) AS qty
            FROM opitemrece o
            INNER JOIN (
                SELECT icode FROM drugitems_ref_code WHERE drugitems_ref_code_type_id = 1 AND ref_code LIKE "4%"
                UNION
                SELECT icode FROM drugitems_property_list WHERE drugitems_property_id = 1
            ) herbal ON herbal.icode = o.icode
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY d.name, y, m
            ORDER BY d.name, y, m
        ', [$start_date, $end_date]);

        // Generate all months in range for X-Axis
        $thai_months = [
            '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
            '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
            '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
        ];
        
        $start = new \DateTime($start_date);
        $start->modify('first day of this month');
        $end = new \DateTime($end_date);
        $end->modify('last day of this month');
        
        $interval = new \DateInterval('P1M');
        $period = new \DatePeriod($start, $interval, $end);
        
        $month_keys = [];
        $month_categories = [];
        $months_list = [];
        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            $month_keys[] = $ym;
            list($y, $m) = explode('-', $ym);
            $thai_year = ($y + 543) % 100;
            $label = $thai_months[$m] . ' ' . $thai_year;
            $month_categories[] = $label;
            $months_list[] = [
                'key' => $ym,
                'label' => $label
            ];
        }

        // OPD Monthly rollup Query
        $herbal_opd_monthly_raw = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                CONCAT(d.name, SPACE(1), d.strength) AS drug_name,
                d.generic_name,
                DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                COUNT(DISTINCT o.hn) AS total_hn,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN (
                SELECT icode FROM drugitems_ref_code WHERE drugitems_ref_code_type_id = 1 AND ref_code LIKE "4%"
                UNION
                SELECT icode FROM drugitems_property_list WHERE drugitems_property_id = 1
            ) herbal ON herbal.icode = o.icode
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY o.icode, month_key
            ORDER BY d.name
        ', [$start_date, $end_date]);

        // IPD Monthly rollup Query
        $herbal_ipd_monthly_raw = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                CONCAT(d.name, SPACE(1), d.strength) AS drug_name,
                d.generic_name,
                DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                COUNT(DISTINCT o.hn) AS total_hn,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            INNER JOIN (
                SELECT icode FROM drugitems_ref_code WHERE drugitems_ref_code_type_id = 1 AND ref_code LIKE "4%"
                UNION
                SELECT icode FROM drugitems_property_list WHERE drugitems_property_id = 1
            ) herbal ON herbal.icode = o.icode
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY o.icode, month_key
            ORDER BY d.name
        ', [$start_date, $end_date]);

        $herbal_opd_monthly = [];
        foreach ($herbal_opd_monthly_raw as $row) {
            $herbal_opd_monthly[$row->month_key][] = $row;
        }

        $herbal_ipd_monthly = [];
        foreach ($herbal_ipd_monthly_raw as $row) {
            $herbal_ipd_monthly[$row->month_key][] = $row;
        }

        // Format chart helper (limit to top 10 drugs by total qty to keep chart clean)
        $formatChart = function($raw_data) use ($month_keys) {
            $series = [];
            $drugs_data = [];
            $drug_totals = [];
            
            // Group raw data by drug name
            foreach ($raw_data as $row) {
                $drug_name = $row->drug_name;
                $ym = sprintf('%04d-%02d', $row->y, $row->m);
                if (!isset($drugs_data[$drug_name])) {
                    $drugs_data[$drug_name] = array_fill_keys($month_keys, 0);
                    $drug_totals[$drug_name] = 0;
                }
                $drugs_data[$drug_name][$ym] = (float)$row->qty;
                $drug_totals[$drug_name] += (float)$row->qty;
            }
            
            // Sort by total quantity descending and slice top 10
            arsort($drug_totals);
            $top_drugs = array_slice(array_keys($drug_totals), 0, 10);
            
            foreach ($top_drugs as $drug_name) {
                if (isset($drugs_data[$drug_name])) {
                    $series[] = [
                        'name' => $drug_name,
                        'data' => array_values($drugs_data[$drug_name])
                    ];
                }
            }
            
            return $series;
        };

        $chart_series_opd = $formatChart($monthly_raw_opd);
        $chart_series_ipd = $formatChart($monthly_raw_ipd);

        return view('hosxp.phar.herbal', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'herbal_opd',
            'herbal_ipd',
            'herbal_opd_monthly',
            'herbal_ipd_monthly',
            'month_categories',
            'months_list',
            'chart_series_opd',
            'chart_series_ipd'
        ));
    }

    public function opoh(Request $request)
    {
        $title = 'ข้อมูลการใช้ยา OPOH';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // Get all properties matching LIKE '%OPOH%'
        $properties = DB::connection('hosxp')->select('
            SELECT drugitems_property_id, drugitems_property_name 
            FROM drugitems_property 
            WHERE drugitems_property_name LIKE "%OPOH%"
            ORDER BY drugitems_property_id
        ');

        // Generate all months in range for X-Axis
        $thai_months = [
            '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
            '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
            '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
        ];
        
        $start = new \DateTime($start_date);
        $start->modify('first day of this month');
        $end = new \DateTime($end_date);
        $end->modify('last day of this month');
        
        $interval = new \DateInterval('P1M');
        $period = new \DatePeriod($start, $interval, $end);
        
        $month_keys = [];
        $month_categories = [];
        $months_list = [];
        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            $month_keys[] = $ym;
            list($y, $m) = explode('-', $ym);
            $thai_year = ($y + 543) % 100;
            $label = $thai_months[$m] . ' ' . $thai_year;
            $month_categories[] = $label;
            $months_list[] = [
                'key' => $ym,
                'label' => $label
            ];
        }

        // Format chart helper
        $formatChart = function($raw_data) use ($month_keys) {
            $series = [];
            $drugs_data = [];
            
            // Group raw data by drug name
            foreach ($raw_data as $row) {
                $drug_name = $row->drug_name;
                $ym = sprintf('%04d-%02d', $row->y, $row->m);
                if (!isset($drugs_data[$drug_name])) {
                    $drugs_data[$drug_name] = array_fill_keys($month_keys, 0);
                }
                $drugs_data[$drug_name][$ym] = (float)$row->qty;
            }
            
            foreach ($drugs_data as $drug_name => $values) {
                $series[] = [
                    'name' => $drug_name,
                    'data' => array_values($values)
                ];
            }
            
            return $series;
        };

        $opoh_data = [];

        foreach ($properties as $prop) {
            $prop_id = $prop->drugitems_property_id;
            $prop_name = $prop->drugitems_property_name;

            // OPD Query
            $opd = DB::connection('hosxp')->select('
                SELECT 
                    o.icode,
                    d.name AS drug_name,
                    d.generic_name AS generic_name,
                    COUNT(DISTINCT o.vn) AS total_visit,
                    SUM(o.qty) AS total_qty,
                    SUM(o.qty * o.cost) AS total_cost,
                    SUM(o.sum_price) AS total_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
                FROM opitemrece o
                INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = ?
                LEFT JOIN pttype p ON p.pttype = o.pttype
                LEFT JOIN drugitems d ON d.icode = o.icode								
                WHERE o.rxdate BETWEEN ? AND ?
                  AND (o.vn IS NOT NULL AND o.vn <> "")
                GROUP BY o.icode
                ORDER BY total_price DESC
            ', [$prop_id, $start_date, $end_date]);

            // OPD Monthly Query
            $opd_monthly_raw = DB::connection('hosxp')->select('
                SELECT 
                    DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                    o.icode,
                    d.name AS drug_name,
                    d.generic_name AS generic_name,
                    COUNT(DISTINCT o.vn) AS total_visit,
                    SUM(o.qty) AS total_qty,
                    SUM(o.qty * o.cost) AS total_cost,
                    SUM(o.sum_price) AS total_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
                FROM opitemrece o
                INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = ?
                LEFT JOIN pttype p ON p.pttype = o.pttype
                LEFT JOIN drugitems d ON d.icode = o.icode								
                WHERE o.rxdate BETWEEN ? AND ?
                  AND (o.vn IS NOT NULL AND o.vn <> "")
                GROUP BY month_key, o.icode
                ORDER BY total_price DESC
            ', [$prop_id, $start_date, $end_date]);

            $opd_monthly = [];
            foreach ($opd_monthly_raw as $row) {
                $opd_monthly[$row->month_key][] = $row;
            }

            // IPD Query
            $ipd = DB::connection('hosxp')->select('
                SELECT 
                    o.icode,
                    d.name AS drug_name,
                    d.generic_name AS generic_name,
                    COUNT(DISTINCT o.an) AS total_visit,
                    SUM(o.qty) AS total_qty,
                    SUM(o.qty * o.cost) AS total_cost,
                    SUM(o.sum_price) AS total_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
                FROM opitemrece o
                INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = ?
                LEFT JOIN pttype p ON p.pttype = o.pttype
                LEFT JOIN drugitems d ON d.icode = o.icode								
                WHERE o.rxdate BETWEEN ? AND ?
                  AND (o.an IS NOT NULL AND o.an <> "")
                GROUP BY o.icode
                ORDER BY total_price DESC
            ', [$prop_id, $start_date, $end_date]);

            // IPD Monthly Query
            $ipd_monthly_raw = DB::connection('hosxp')->select('
                SELECT 
                    DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                    o.icode,
                    d.name AS drug_name,
                    d.generic_name AS generic_name,
                    COUNT(DISTINCT o.an) AS total_visit,
                    SUM(o.qty) AS total_qty,
                    SUM(o.qty * o.cost) AS total_cost,
                    SUM(o.sum_price) AS total_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                    SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                    SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                    SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                    SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                    
                    COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                    SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
                FROM opitemrece o
                INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = ?
                LEFT JOIN pttype p ON p.pttype = o.pttype
                LEFT JOIN drugitems d ON d.icode = o.icode								
                WHERE o.rxdate BETWEEN ? AND ?
                  AND (o.an IS NOT NULL AND o.an <> "")
                GROUP BY month_key, o.icode
                ORDER BY total_price DESC
            ', [$prop_id, $start_date, $end_date]);

            $ipd_monthly = [];
            foreach ($ipd_monthly_raw as $row) {
                $ipd_monthly[$row->month_key][] = $row;
            }

            // Monthly Qty for Chart
            $monthly_raw_opd = DB::connection('hosxp')->select('
                SELECT 
                    d.name AS drug_name,
                    YEAR(o.rxdate) as y,
                    MONTH(o.rxdate) as m,
                    SUM(o.qty) AS qty
                FROM opitemrece o
                INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = ?
                LEFT JOIN drugitems d ON d.icode = o.icode
                WHERE o.rxdate BETWEEN ? AND ?
                  AND (o.vn IS NOT NULL AND o.vn <> "")
                GROUP BY d.name, y, m
                ORDER BY d.name, y, m
            ', [$prop_id, $start_date, $end_date]);

            $monthly_raw_ipd = DB::connection('hosxp')->select('
                SELECT 
                    d.name AS drug_name,
                    YEAR(o.rxdate) as y,
                    MONTH(o.rxdate) as m,
                    SUM(o.qty) AS qty
                FROM opitemrece o
                INNER JOIN drugitems_property_list dpl ON dpl.icode = o.icode AND dpl.drugitems_property_id = ?
                LEFT JOIN drugitems d ON d.icode = o.icode
                WHERE o.rxdate BETWEEN ? AND ?
                  AND (o.an IS NOT NULL AND o.an <> "")
                GROUP BY d.name, y, m
                ORDER BY d.name, y, m
            ', [$prop_id, $start_date, $end_date]);

            $chart_series_opd = $formatChart($monthly_raw_opd);
            $chart_series_ipd = $formatChart($monthly_raw_ipd);

            $opoh_data[$prop_id] = [
                'name' => $prop_name,
                'opd' => $opd,
                'opd_monthly' => $opd_monthly,
                'ipd' => $ipd,
                'ipd_monthly' => $ipd_monthly,
                'chart_series_opd' => $chart_series_opd,
                'chart_series_ipd' => $chart_series_ipd,
            ];
        }

        return view('hosxp.phar.opoh', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'opoh_data',
            'month_categories',
            'months_list'
        ));
    }

    public function opoh_patients(Request $request)
    {
        $icode = $request->input('icode');
        $type = strtoupper($request->input('type'));
        $start_date = $request->input('start_date');
        $end_date = $request->input('end_date');
        $month_key = $request->input('month_key');

        if (empty($icode) || empty($start_date) || empty($end_date)) {
            return response()->json(['error' => 'Missing parameters'], 400);
        }

        $q_start = $start_date;
        $q_end = $end_date;
        if (!empty($month_key)) {
            $q_start = $month_key . '-01';
            $q_end = date('Y-m-t', strtotime($q_start));
        }

        $type_condition = ($type === 'IPD') ? '(o.an IS NOT NULL AND o.an <> "")' : '(o.vn IS NOT NULL AND o.vn <> "")';

        $query = '
            SELECT 
                o.hn,
                o.vn,
                o.an,
                p.cid,
                CONCAT(p.pname, p.fname, " ", p.lname) AS patient_name,
                DATE_FORMAT(o.rxdate, "%Y-%m-%d") AS rx_date,
                o.rxtime AS rx_time,
                o.qty,
                DATE_FORMAT(ipt.regdate, "%Y-%m-%d") AS admit_date,
                DATE_FORMAT(ipt.dchdate, "%Y-%m-%d") AS dc_date,
                CASE 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370601") THEN "รพ.สต.หัวตะพาน" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370602" AND p.moopart IN ("4","5","6","10","11")) THEN "รพ.สต.โนนหนามแท่ง"   
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370602" AND p.moopart IN ("1","2","3","7","8","9","12")) THEN "รพ.สต.คำพระ"  
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370603") THEN "รพ.สต.เค็งใหญ่"  
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370604") THEN "รพ.สต.โคกเลาะ"   
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370605" AND p.moopart IN ("2","5","6","7","8","9")) THEN "รพ.สต.ขุมเหล็ก" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370605" AND p.moopart IN ("1","3","4","10","11","12")) THEN "รพ.สต.โพนเมืองน้อย" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370606" AND p.moopart IN ("1","3","7","10","11","12","13")) THEN "รพ.สต.สร้างถ่อน้อย" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370606" AND p.moopart IN ("2","4","5","6","8","9")) THEN "รพ.สต.นาคู" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370607" AND p.moopart IN ("3","6","7","8","9")) THEN "รพ.สต.หนองยอ"  
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370607" AND p.moopart IN ("1","2","4","5","10","11","12")) THEN "รพ.สต.จิกดู่"   
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370608") THEN "PCU รัตนวารี" 
                    ELSE "นอกเขตอำเภอหัวตะพาน" 
                END AS hosp_name
            FROM opitemrece o
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN ipt ipt ON ipt.an = o.an
            WHERE o.icode = ?
              AND o.rxdate BETWEEN ? AND ?
              AND ' . $type_condition . '
            ORDER BY o.rxdate DESC, o.rxtime DESC
        ';

        $patients = DB::connection('hosxp')->select($query, [$icode, $q_start, $q_end]);

        return response()->json([
            'patients' => $patients
        ]);
    }

    public function dmht(Request $request)
    {
        $title = 'ข้อมูลการใช้ยา DM-HT';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $target_icodes = [
            "1000199","1000200","1000160","1510019","1000258","1510004","1550032","1000189","1610057",
            "1000013","1000120","1000121","1000122","1000123","1510023","1000286","1570010","1000016","1000209",
            "1000312","1000103","1000104","1540019","1000034","1560002","1000195","1000250","1000102","1520023","1500020"
        ];

        // OPD Query
        $dmht_opd = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND o.icode IN (' . implode(',', array_map(fn($c) => '"' . $c . '"', $target_icodes)) . ')
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY o.icode
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // IPD Query
        $dmht_ipd = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND o.icode IN (' . implode(',', array_map(fn($c) => '"' . $c . '"', $target_icodes)) . ')
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY o.icode
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // Monthly qty for chart
        $monthly_raw_opd = DB::connection('hosxp')->select('
            SELECT 
                d.name AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty) AS qty
            FROM opitemrece o
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND o.icode IN (' . implode(',', array_map(fn($c) => '"' . $c . '"', $target_icodes)) . ')
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY d.name, y, m
            ORDER BY d.name, y, m
        ', [$start_date, $end_date]);

        $monthly_raw_ipd = DB::connection('hosxp')->select('
            SELECT 
                d.name AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty) AS qty
            FROM opitemrece o
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              AND o.icode IN (' . implode(',', array_map(fn($c) => '"' . $c . '"', $target_icodes)) . ')
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY d.name, y, m
            ORDER BY d.name, y, m
        ', [$start_date, $end_date]);

        // Generate all months in range for X-Axis
        $thai_months = [
            '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
            '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
            '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
        ];
        
        $start = new \DateTime($start_date);
        $start->modify('first day of this month');
        $end = new \DateTime($end_date);
        $end->modify('last day of this month');
        
        $interval = new \DateInterval('P1M');
        $period = new \DatePeriod($start, $interval, $end);
        
        $month_keys = [];
        $month_categories = [];
        $months_list = [];
        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            $month_keys[] = $ym;
            list($y, $m) = explode('-', $ym);
            $thai_year = ($y + 543) % 100;
            $label = $thai_months[$m] . ' ' . $thai_year;
            $month_categories[] = $label;
            $months_list[] = [
                'key' => $ym,
                'label' => $label
            ];
        }

        // OPD Monthly rollup Query
        $dmht_opd_monthly_raw = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND o.icode IN (' . implode(',', array_map(fn($c) => '"' . $c . '"', $target_icodes)) . ')
              AND (o.vn IS NOT NULL AND o.vn <> "")
            GROUP BY o.icode, month_key
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        // IPD Monthly rollup Query
        $dmht_ipd_monthly_raw = DB::connection('hosxp')->select('
            SELECT 
                o.icode,
                d.name AS drug_name,
                d.generic_name AS generic_name,
                DATE_FORMAT(o.rxdate, "%Y-%m") AS month_key,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "UCS" THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = "UCS" THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "OFC" THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = "OFC" THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = "LGO" THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = "LGO" THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ("SSS", "SSI") THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ("UCS", "OFC", "LGO", "SSS", "SSI") OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              AND o.icode IN (' . implode(',', array_map(fn($c) => '"' . $c . '"', $target_icodes)) . ')
              AND (o.an IS NOT NULL AND o.an <> "")
            GROUP BY o.icode, month_key
            ORDER BY total_price DESC
        ', [$start_date, $end_date]);

        $dmht_opd_monthly = [];
        foreach ($dmht_opd_monthly_raw as $row) {
            $dmht_opd_monthly[$row->month_key][] = $row;
        }

        $dmht_ipd_monthly = [];
        foreach ($dmht_ipd_monthly_raw as $row) {
            $dmht_ipd_monthly[$row->month_key][] = $row;
        }

        // Format chart helper (limit to top 10 drugs by total qty to keep chart clean)
        $formatChart = function($raw_data) use ($month_keys) {
            $series = [];
            $drugs_data = [];
            $drug_totals = [];
            
            // Group raw data by drug name
            foreach ($raw_data as $row) {
                $drug_name = $row->drug_name;
                $ym = sprintf('%04d-%02d', $row->y, $row->m);
                if (!isset($drugs_data[$drug_name])) {
                    $drugs_data[$drug_name] = array_fill_keys($month_keys, 0);
                    $drug_totals[$drug_name] = 0;
                }
                $drugs_data[$drug_name][$ym] = (float)$row->qty;
                $drug_totals[$drug_name] += (float)$row->qty;
            }
            
            // Sort by total quantity descending and slice top 10
            arsort($drug_totals);
            $top_drugs = array_slice(array_keys($drug_totals), 0, 10);
            
            foreach ($top_drugs as $drug_name) {
                if (isset($drugs_data[$drug_name])) {
                    $series[] = [
                        'name' => $drug_name,
                        'data' => array_values($drugs_data[$drug_name])
                    ];
                }
            }
            
            return $series;
        };

        $chart_series_opd = $formatChart($monthly_raw_opd);
        $chart_series_ipd = $formatChart($monthly_raw_ipd);

        return view('hosxp.phar.dmht', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'dmht_opd',
            'dmht_ipd',
            'dmht_opd_monthly',
            'dmht_ipd_monthly',
            'month_categories',
            'months_list',
            'chart_series_opd',
            'chart_series_ipd'
        ));
    }

    public function nightShift(Request $request)
    {
        $title = 'ข้อมูลการสั่งยาช่วงเวลาเวรดึก 00.00-08.00 น.';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $night_shift_data = DB::connection('hosxp')->select('
            SELECT o.rxdate,o.rxtime,IF(o.an is NULL ,"ER","IPD") as department,d1.`name` AS doctor,o.hn,o.an,o.vn,o.icode,
            CONCAT(d.`name`," ",d.strength) as drug_name,CONCAT(p.pname,p.fname,SPACE(1),p.lname) AS ptname,
            CASE WHEN d.drugaccount ="" THEN "NED" when d.drugaccount <>"" THEN "ED" END AS "acc" ,
            sum(o.qty) AS qty,sum(o.cost*o.qty) AS sum_cost,sum(o.sum_price) AS sum_price       
            FROM opitemrece o INNER JOIN drugitems d ON d.icode=o.icode   
            LEFT OUTER JOIN (SELECT an,rxdate,rxtime,order_no,order_type    
            FROM ipt_order_no WHERE  order_type = "TRx") as i on i.an=o.an 
            LEFT JOIN doctor d1 ON d1.code=o.doctor
            LEFT JOIN patient p ON p.hn=o.hn
            WHERE o.rxdate BETWEEN ? AND ?
            AND  o.rxtime BETWEEN "00:00:00" AND "07:59:59" AND  o.icode LIKE "1%" 
            GROUP BY o.icode ORDER BY o.rxdate,o.rxtime
        ', [$start_date, $end_date]);

        // Monthly trend for chart
        $monthly_data = DB::connection('hosxp')->select('
            SELECT 
                CASE 
                    WHEN MONTH(rxdate)="10" THEN CONCAT("ต.ค. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="11" THEN CONCAT("พ.ย. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="12" THEN CONCAT("ธ.ค. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="1" THEN CONCAT("ม.ค. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="2" THEN CONCAT("ก.พ. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="3" THEN CONCAT("มี.ค. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="4" THEN CONCAT("เม.ย. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="5" THEN CONCAT("พ.ค. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="6" THEN CONCAT("มิ.ย. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="7" THEN CONCAT("ก.ค. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="8" THEN CONCAT("ส.ค. ",RIGHT(YEAR(rxdate)+543,2))
                    WHEN MONTH(rxdate)="9" THEN CONCAT("ก.ย. ",RIGHT(YEAR(rxdate)+543,2))
                END AS month_name,
                COUNT(icode) AS order_count,
                YEAR(rxdate) as y, MONTH(rxdate) as m
            FROM opitemrece
            WHERE rxdate BETWEEN ? AND ?
              AND rxtime BETWEEN "00:00:00" AND "07:59:59"
              AND icode LIKE "1%"
            GROUP BY y, m, month_name
            ORDER BY y, m
        ', [$start_date, $end_date]);

        return view('hosxp.phar.night_shift', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'night_shift_data',
            'monthly_data'
        ));
    }

    public function allergyPcu(Request $request)
    {
        $title = 'ข้อมูลการแพ้ยา แยก รพ.สต.';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // Allergy query (Optimized explicit JOINs)
        $allergy_data = DB::connection('hosxp')->select('
            SELECT 
                p.cid,
                p.hn,
                CONCAT(p.pname, p.fname, " ", p.lname) AS ptname,
                o.report_date,
                p.drugallergy,
                GROUP_CONCAT(DISTINCT o.symptom) AS symptom,
                GROUP_CONCAT(DISTINCT o1.seiousness_name) AS seiousness_name,
                GROUP_CONCAT(DISTINCT o2.result_name) AS result_name,
                COUNT(o.agent) AS agent_count,
                CASE 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370601") THEN "รพ.สต.หัวตะพาน" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370602" AND p.moopart IN ("4","5","6","10","11")) THEN "รพ.สต.โนนหนามแท่ง"   
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370602" AND p.moopart IN ("1","2","3","7","8","9","12")) THEN "รพ.สต.คำพระ"  
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370603") THEN "รพ.สต.เค็งใหญ่"  
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370604") THEN "รพ.สต.โคกเลาะ"   
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370605" AND p.moopart IN ("2","5","6","7","8","9")) THEN "รพ.สต.ขุมเหล็ก" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370605" AND p.moopart IN ("1","3","4","10","11","12")) THEN "รพ.สต.โพนเมืองน้อย" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370606" AND p.moopart IN ("1","3","7","10","11","12","13")) THEN "รพ.สต.สร้างถ่อน้อย" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370606" AND p.moopart IN ("2","4","5","6","8","9")) THEN "รพ.สต.นาคู" 
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370607" AND p.moopart IN ("3","6","7","8","9")) THEN "รพ.สต.หนองยอ"  
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370607" AND p.moopart IN ("1","2","4","5","10","11","12")) THEN "รพ.สต.จิกดู่"   
                    WHEN (CONCAT(p.chwpart, p.amppart, p.tmbpart) = "370608") THEN "PCU รัตนวารี" 
                    ELSE "นอกเขตอำเภอหัวตะพาน" 
                END AS pcu,
                o.agent
            FROM opd_allergy o
            INNER JOIN patient p ON p.hn = o.hn
            LEFT JOIN allergy_seriousness o1 ON o1.seriousness_id = o.seriousness_id
            LEFT JOIN allergy_result o2 ON o2.allergy_result_id = o.allergy_result_id
            WHERE o.report_date BETWEEN ? AND ?
            GROUP BY p.cid, p.hn, p.pname, p.fname, p.lname, o.report_date, p.drugallergy, o.agent, p.chwpart, p.amppart, p.tmbpart, p.moopart
            ORDER BY pcu, o.report_date DESC
        ', [$start_date, $end_date]);

        return view('hosxp.phar.allergy_pcu', compact(
            'title',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'allergy_data'
        ));
    }

    private function aggregateMonthly($data, $start_date, $end_date, $dateField = 'rxdate')
    {
        $thai_months = [
            '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
            '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
            '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
        ];

        // Generate all months in range
        $start = new \DateTime($start_date);
        $start->modify('first day of this month');
        $end = new \DateTime($end_date);
        $end->modify('last day of this month');
        
        $interval = new \DateInterval('P1M');
        $period = new \DatePeriod($start, $interval, $end);
        
        $months = [];
        foreach ($period as $dt) {
            $months[$dt->format('Y-m')] = 0;
        }

        // Count
        foreach ($data as $row) {
            if (isset($row->$dateField)) {
                $m = date('Y-m', strtotime($row->$dateField));
                if (isset($months[$m])) {
                    $months[$m]++;
                }
            }
        }

        $categories = [];
        $values = [];
        foreach ($months as $ym => $count) {
            list($y, $m) = explode('-', $ym);
            $thai_year = ($y + 543) % 100;
            $categories[] = $thai_months[$m] . ' ' . $thai_year;
            $values[] = $count;
        }

        return [
            'categories' => $categories,
            'values' => $values
        ];
    }

    public function customDrug(Request $request)
    {
        $title = 'ข้อมูลการใช้ยา (ระบุตัวยา)';
        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        // 1. Fetch active drug items for multi-select dropdown (ไม่เอายาที่ขึ้นต้นด้วย *)
        $drug_list = DB::connection('hosxp')->select("
            SELECT icode, CONCAT(name, ' ', IFNULL(strength, '')) AS drug_name, units
            FROM drugitems
            WHERE istatus = 'Y' AND icode LIKE '1%'
              AND TRIM(name) NOT LIKE '*%'
            ORDER BY name ASC
        ");

        // 2. Resolve selected drugs
        $selected_icodes = $request->input('drug_icodes', []);
        if (!is_array($selected_icodes)) {
            $selected_icodes = $selected_icodes ? [$selected_icodes] : [];
        }
        $selected_icodes = array_values(array_filter($selected_icodes));

        $has_searched = !empty($selected_icodes);

        // Generate all months in range for X-Axis & Tabs
        $thai_months = [
            '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
            '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
            '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
        ];
        
        $start = new \DateTime($start_date);
        $start->modify('first day of this month');
        $end = new \DateTime($end_date);
        $end->modify('last day of this month');
        
        $interval = new \DateInterval('P1M');
        $period = new \DatePeriod($start, $interval, $end);
        
        $month_keys = [];
        $month_categories = [];
        $months_list = [];
        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            $month_keys[] = $ym;
            list($y, $m) = explode('-', $ym);
            $thai_year = ($y + 543) % 100;
            $label = $thai_months[$m] . ' ' . $thai_year;
            $month_categories[] = $label;
            $months_list[] = [
                'key' => $ym,
                'label' => $label
            ];
        }

        // Resolve Table Date Range (for patient list below)
        // Default table date range: from the 1st day of the latest month in end_date to end_date
        $default_table_start = date('Y-m-01', strtotime($end_date));
        $table_start_date = $request->input('table_start_date', $default_table_start);
        $table_end_date = $request->input('table_end_date', $end_date);

        // Handle AJAX Request for Patient Prescriptions Table Data
        if ($request->ajax()) {
            list($patient_prescriptions, $sp_counts, $total_count, $is_limited) = $this->fetch_custom_drug_patient_list(
                $table_start_date,
                $table_end_date,
                $selected_icodes,
                2500
            );

            $html = view('hosxp.phar.partials._table_patient_prescriptions', compact('patient_prescriptions', 'is_limited', 'total_count'))->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'table_start_date' => $table_start_date,
                'table_end_date' => $table_end_date,
                'start_date_thai' => DateThai($table_start_date),
                'end_date_thai' => DateThai($table_end_date),
                'total' => $total_count,
                'displayed' => count($patient_prescriptions),
                'is_limited' => $is_limited,
                'sp_counts' => $sp_counts
            ]);
        }

        if (!$has_searched) {
            // Initial load without search: Do not run heavy queries
            $custom_opd = [];
            $custom_ipd = [];
            $custom_opd_monthly = [];
            $custom_ipd_monthly = [];
            $chart_series_opd = [];
            $chart_series_ipd = [];
            $patient_prescriptions = [];
            $total_count = 0;
            $is_limited = false;
            $sp_counts = [
                'ALL' => 0,
                'ER' => 0,
                'ICU' => 0,
                'VIP' => 0,
                'IPD' => 0,
                'OPD' => 0
            ];
        } else {
            // Build SQL filter clause
            $placeholders = implode(',', array_fill(0, count($selected_icodes), '?'));
            $drugFilterSql = " AND o.icode IN ($placeholders) ";
            $bindingsOpd = array_merge([$start_date, $end_date], $selected_icodes);
            $bindingsIpd = array_merge([$start_date, $end_date], $selected_icodes);
            $bindingsPt = array_merge([$start_date, $end_date], $selected_icodes);

            // 3. OPD Yearly Summary (Pivot Table)
        $custom_opd = DB::connection('hosxp')->select("
            SELECT 
                o.icode,
                CONCAT(d.name, ' ', IFNULL(d.strength, '')) AS drug_name,
                d.generic_name AS generic_name,
                COUNT(DISTINCT o.hn) AS total_hn,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'UCS' THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'OFC' THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'LGO' THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              $drugFilterSql
              AND (o.vn IS NOT NULL AND o.vn <> '')
            GROUP BY o.icode, d.name, d.strength, d.generic_name
            ORDER BY total_price DESC
        ", $bindingsOpd);

        // 4. IPD Yearly Summary (Pivot Table)
        $custom_ipd = DB::connection('hosxp')->select("
            SELECT 
                o.icode,
                CONCAT(d.name, ' ', IFNULL(d.strength, '')) AS drug_name,
                d.generic_name AS generic_name,
                COUNT(DISTINCT o.hn) AS total_hn,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'UCS' THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'OFC' THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'LGO' THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              $drugFilterSql
              AND (o.an IS NOT NULL AND o.an <> '')
            GROUP BY o.icode, d.name, d.strength, d.generic_name
            ORDER BY total_price DESC
        ", $bindingsIpd);

        // 5. Monthly raw queries for charts and monthly tabs
        $monthly_raw_opd = DB::connection('hosxp')->select("
            SELECT 
                CONCAT(d.name, ' ', IFNULL(d.strength, '')) AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty) AS qty
            FROM opitemrece o
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              $drugFilterSql
              AND (o.vn IS NOT NULL AND o.vn <> '')
            GROUP BY d.name, d.strength, y, m
            ORDER BY d.name, y, m
        ", $bindingsOpd);

        $monthly_raw_ipd = DB::connection('hosxp')->select("
            SELECT 
                CONCAT(d.name, ' ', IFNULL(d.strength, '')) AS drug_name,
                YEAR(o.rxdate) as y,
                MONTH(o.rxdate) as m,
                SUM(o.qty) AS qty
            FROM opitemrece o
            LEFT JOIN drugitems d ON d.icode = o.icode
            WHERE o.rxdate BETWEEN ? AND ?
              $drugFilterSql
              AND (o.an IS NOT NULL AND o.an <> '')
            GROUP BY d.name, d.strength, y, m
            ORDER BY d.name, y, m
        ", $bindingsIpd);

        // Generate all months in range for X-Axis & Tabs
        $thai_months = [
            '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
            '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
            '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
        ];
        
        $start = new \DateTime($start_date);
        $start->modify('first day of this month');
        $end = new \DateTime($end_date);
        $end->modify('last day of this month');
        
        $interval = new \DateInterval('P1M');
        $period = new \DatePeriod($start, $interval, $end);
        
        $month_keys = [];
        $month_categories = [];
        $months_list = [];
        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            $month_keys[] = $ym;
            list($y, $m) = explode('-', $ym);
            $thai_year = ($y + 543) % 100;
            $label = $thai_months[$m] . ' ' . $thai_year;
            $month_categories[] = $label;
            $months_list[] = [
                'key' => $ym,
                'label' => $label
            ];
        }

        // OPD Monthly rollup Query
        $custom_opd_monthly_raw = DB::connection('hosxp')->select("
            SELECT 
                o.icode,
                CONCAT(d.name, ' ', IFNULL(d.strength, '')) AS drug_name,
                d.generic_name AS generic_name,
                DATE_FORMAT(o.rxdate, '%Y-%m') AS month_key,
                COUNT(DISTINCT o.vn) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'UCS' THEN o.vn END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'OFC' THEN o.vn END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'LGO' THEN o.vn END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.vn END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.vn END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              $drugFilterSql
              AND (o.vn IS NOT NULL AND o.vn <> '')
            GROUP BY o.icode, d.name, d.strength, d.generic_name, month_key
            ORDER BY total_price DESC
        ", $bindingsOpd);

        // IPD Monthly rollup Query
        $custom_ipd_monthly_raw = DB::connection('hosxp')->select("
            SELECT 
                o.icode,
                CONCAT(d.name, ' ', IFNULL(d.strength, '')) AS drug_name,
                d.generic_name AS generic_name,
                DATE_FORMAT(o.rxdate, '%Y-%m') AS month_key,
                COUNT(DISTINCT o.an) AS total_visit,
                SUM(o.qty) AS total_qty,
                SUM(o.qty * o.cost) AS total_cost,
                SUM(o.sum_price) AS total_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'UCS' THEN o.an END) AS ucs_visit,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.qty ELSE 0 END) AS ucs_qty,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.qty * o.cost ELSE 0 END) AS ucs_cost,
                SUM(CASE WHEN p.hipdata_code = 'UCS' THEN o.sum_price ELSE 0 END) AS ucs_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'OFC' THEN o.an END) AS ofc_visit,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.qty ELSE 0 END) AS ofc_qty,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.qty * o.cost ELSE 0 END) AS ofc_cost,
                SUM(CASE WHEN p.hipdata_code = 'OFC' THEN o.sum_price ELSE 0 END) AS ofc_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code = 'LGO' THEN o.an END) AS lgo_visit,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.qty ELSE 0 END) AS lgo_qty,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.qty * o.cost ELSE 0 END) AS lgo_cost,
                SUM(CASE WHEN p.hipdata_code = 'LGO' THEN o.sum_price ELSE 0 END) AS lgo_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.an END) AS sss_visit,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.qty ELSE 0 END) AS sss_qty,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.qty * o.cost ELSE 0 END) AS sss_cost,
                SUM(CASE WHEN p.hipdata_code IN ('SSS', 'SSI') THEN o.sum_price ELSE 0 END) AS sss_price,
                
                COUNT(DISTINCT CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.an END) AS other_visit,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.qty ELSE 0 END) AS other_qty,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.qty * o.cost ELSE 0 END) AS other_cost,
                SUM(CASE WHEN p.hipdata_code NOT IN ('UCS', 'OFC', 'LGO', 'SSS', 'SSI') OR p.hipdata_code IS NULL THEN o.sum_price ELSE 0 END) AS other_price
            FROM opitemrece o
            LEFT JOIN pttype p ON p.pttype = o.pttype
            LEFT JOIN drugitems d ON d.icode = o.icode								
            WHERE o.rxdate BETWEEN ? AND ?
              $drugFilterSql
              AND (o.an IS NOT NULL AND o.an <> '')
            GROUP BY o.icode, d.name, d.strength, d.generic_name, month_key
            ORDER BY total_price DESC
        ", $bindingsIpd);

        $custom_opd_monthly = [];
        foreach ($custom_opd_monthly_raw as $row) {
            $custom_opd_monthly[$row->month_key][] = $row;
        }

        $custom_ipd_monthly = [];
        foreach ($custom_ipd_monthly_raw as $row) {
            $custom_ipd_monthly[$row->month_key][] = $row;
        }

        // Format chart helper
        $formatChart = function($raw_data) use ($month_keys) {
            $series = [];
            $drugs_data = [];
            
            foreach ($raw_data as $row) {
                $drug_name = $row->drug_name;
                $ym = sprintf('%04d-%02d', $row->y, $row->m);
                if (!isset($drugs_data[$drug_name])) {
                    $drugs_data[$drug_name] = array_fill_keys($month_keys, 0);
                }
                $drugs_data[$drug_name][$ym] = (float)$row->qty;
            }
            
            foreach ($drugs_data as $drug_name => $values) {
                $series[] = [
                    'name' => $drug_name,
                    'data' => array_values($values)
                ];
            }
            
            return $series;
        };

        $chart_series_opd = $formatChart($monthly_raw_opd);
        $chart_series_ipd = $formatChart($monthly_raw_ipd);

        // 6. Detailed Patient Prescriptions List (Bottom Table) - Fetched for table_start_date to table_end_date (limit 2500 for web view)
        list($patient_prescriptions, $sp_counts, $total_count, $is_limited) = $this->fetch_custom_drug_patient_list(
            $table_start_date,
            $table_end_date,
            $selected_icodes,
            2500
        );
        }

        return view('hosxp.phar.custom_drug', compact(
            'title',
            'has_searched',
            'budget_year_select',
            'budget_year',
            'start_date',
            'end_date',
            'table_start_date',
            'table_end_date',
            'drug_list',
            'selected_icodes',
            'custom_opd',
            'custom_ipd',
            'custom_opd_monthly',
            'custom_ipd_monthly',
            'month_categories',
            'months_list',
            'chart_series_opd',
            'chart_series_ipd',
            'patient_prescriptions',
            'total_count',
            'is_limited',
            'sp_counts'
        ));
    }

    /**
     * Direct Server-Side Streaming CSV/Excel Export
     */
    public function customDrugExport(Request $request)
    {
        $selected_icodes = $request->input('drug_icodes', []);
        if (!is_array($selected_icodes)) {
            $selected_icodes = $selected_icodes ? explode(',', $selected_icodes) : [];
        }
        $selected_icodes = array_values(array_filter($selected_icodes));

        if (empty($selected_icodes)) {
            return redirect()->back()->with('error', 'กรุณาเลือกตัวยาอย่างน้อย 1 รายการก่อนส่งออกข้อมูล');
        }

        $dates = $this->resolveDateRange($request);
        $start_date = $request->input('table_start_date', $request->input('start_date', $dates['start_date']));
        $end_date = $request->input('table_end_date', $request->input('end_date', $dates['end_date']));
        $service_point = strtoupper(trim($request->input('service_point', 'ALL')));

        list($patient_prescriptions) = $this->fetch_custom_drug_patient_list(
            $start_date,
            $end_date,
            $selected_icodes,
            false // No limit for server-side export!
        );

        // Filter by service point if specific
        if ($service_point && $service_point !== 'ALL') {
            $patient_prescriptions = array_values(array_filter($patient_prescriptions, function ($pt) use ($service_point) {
                return ($pt->service_point_code ?? '') === $service_point;
            }));
        }

        $filename = 'Patient_Drug_Prescriptions_' . $service_point . '_' . date('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function () use ($patient_prescriptions, $start_date, $end_date, $service_point) {
            $file = fopen('php://output', 'w');
            // Add UTF-8 Byte Order Mark (BOM) so Excel opens UTF-8 Thai text automatically
            fputs($file, "\xEF\xBB\xBF");

            // CSV Column Headers
            fputcsv($file, [
                'ลำดับ',
                'วันที่สั่งยา',
                'เวลาสั่งยา',
                'HN',
                'CID',
                'ชื่อ-นามสกุล',
                'อายุ (ปี)',
                'จุดบริการ',
                'รหัสยา',
                'ชื่อยา',
                'วิธีใช้ยา',
                'จำนวน',
                'หน่วย',
                'มูลค่า (บาท)',
                'แพทย์ผู้สั่ง',
                'สิทธิการรักษา',
                'รพ.สต. / พื้นที่'
            ]);

            $i = 1;
            $total_qty = 0;
            $total_price = 0;

            foreach ($patient_prescriptions as $pt) {
                $qty = (float)($pt->qty ?? 0);
                $price = (float)($pt->sum_price ?? 0);
                $total_qty += $qty;
                $total_price += $price;

                $sp_name = ($pt->service_point_code ?? '') . ' (' . ($pt->service_point_name ?? '') . ')';

                $safeHn = preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($pt->hn ?? ''));
                fputcsv($file, [
                    $i++,
                    $pt->rxdate ? DateThai($pt->rxdate) : '-',
                    $pt->rxtime ?: '-',
                    '="' . $safeHn . '"',
                    '-', // PDPA: ห้ามส่งออกเลขบัตรประชาชน (CID)
                    csv_safe($pt->ptname ?? '-'),
                    $pt->age_y ?? '-',
                    csv_safe($sp_name),
                    csv_safe($pt->icode ?? '-'),
                    csv_safe($pt->drug_name ?? '-'),
                    csv_safe(str_replace(["\r\n", "\r", "\n"], ' ', $pt->drugusage_text ?? '-')),
                    $qty,
                    csv_safe($pt->units ?: '-'),
                    number_format($price, 2, '.', ''),
                    csv_safe($pt->doctor_name ?? '-'),
                    csv_safe($pt->pttype_name ?? '-'),
                    csv_safe($pt->pcu ?? '-')
                ]);
            }

            // Summary Totals Row
            fputcsv($file, [
                'รวมทั้งหมด',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                $total_qty,
                '',
                number_format($total_price, 2, '.', ''),
                '',
                '',
                ''
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function fetch_custom_drug_patient_list($start_date, $end_date, array $selected_icodes, $limit = 2500)
    {
        if (empty($selected_icodes)) {
            return [[], ['ALL' => 0, 'ER' => 0, 'ICU' => 0, 'VIP' => 0, 'IPD' => 0, 'OPD' => 0], 0, false];
        }

        $placeholders = implode(',', array_fill(0, count($selected_icodes), '?'));
        $drugFilterSql = " AND o.icode IN ($placeholders) ";
        $bindingsPt = array_merge([$start_date, $end_date], $selected_icodes);

        $patient_prescriptions = DB::connection('hosxp')->select("
            SELECT 
                o.hos_guid,
                o.vn,
                o.an,
                o.hn,
                p.cid,
                CONCAT(p.pname, p.fname, ' ', p.lname) AS ptname,
                TIMESTAMPDIFF(YEAR, p.birthday, o.rxdate) AS age_y,
                o.rxdate,
                o.rxtime,
                o.icode,
                CONCAT(d.name, ' ', IFNULL(d.strength, '')) AS drug_name,
                d.units,
                o.qty,
                o.sum_price,
                du.name1 AS du_name1,
                du.name2 AS du_name2,
                du.name3 AS du_name3,
                du.shortlist AS du_shortlist,
                du.code AS du_code,
                su.name1 AS su_name1,
                su.name2 AS su_name2,
                su.name3 AS su_name3,
                doc.name AS doctor_name,
                u.name AS staff_name,
                pt.name AS pttype_name,
                pt.hipdata_code,
                i.ward AS ward_code,
                w.name AS ward_name,
                er.vn AS er_vn,
                k.department AS dept_name,
                
                CASE 
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370601') THEN 'รพ.สต.หัวตะพาน' 
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370602' AND p.moopart IN ('4','5','6','10','11')) THEN 'รพ.สต.โนนหนามแท่ง'   
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370602' AND p.moopart IN ('1','2','3','7','8','9','12')) THEN 'รพ.สต.คำพระ'  
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370603' ) THEN 'รพ.สต.เค็งใหญ่'  
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370604' ) THEN 'รพ.สต.โคกเลาะ'   
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370605' AND p.moopart IN ('2','5','6','7','8','9')) THEN 'รพ.สต.ขุมเหล็ก' 
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370605' AND p.moopart IN ('1','3','4','10','11','12')) THEN 'รพ.สต.โพนเมืองน้อย' 
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370606' AND p.moopart IN ('1','3','7','10','11','12','13')) THEN 'รพ.สต.สร้างถ่อน้อย' 
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370606' AND p.moopart IN ('2','4','5','6','8','9') ) THEN 'รพ.สต.นาคู' 
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370607' AND p.moopart IN ('3','6','7','8','9')) THEN 'รพ.สต.หนองยอ'  
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370607' AND p.moopart IN ('1','2','4','5','10','11','12')) THEN 'รพ.สต.จิกดู่'   
                    WHEN (CONCAT(p.chwpart,p.amppart,p.tmbpart )='370608' ) THEN 'PCU รัตนวารี' 
                    ELSE 'นอกเขตอำเภอหัวตะพาน' 
                END AS pcu

            FROM opitemrece o
            LEFT JOIN patient p ON p.hn = o.hn
            LEFT JOIN ipt i ON i.an = o.an
            LEFT JOIN ward w ON w.ward = i.ward
            LEFT JOIN er_regist er ON er.vn = o.vn
            LEFT JOIN kskdepartment k ON k.depcode = o.dep_code
            LEFT JOIN drugitems d ON d.icode = o.icode
            LEFT JOIN drugusage du ON du.drugusage = o.drugusage
            LEFT JOIN sp_use su ON su.sp_use = o.sp_use
            LEFT JOIN doctor doc ON doc.code = o.doctor
            LEFT JOIN opduser u ON u.loginname = o.staff
            LEFT JOIN pttype pt ON pt.pttype = o.pttype
            WHERE o.rxdate BETWEEN ? AND ?
              $drugFilterSql
            ORDER BY o.rxdate DESC, o.rxtime DESC
        ", $bindingsPt);

        $sp_counts = [
            'ALL' => count($patient_prescriptions),
            'ER' => 0,
            'ICU' => 0,
            'VIP' => 0,
            'IPD' => 0,
            'OPD' => 0
        ];

        foreach ($patient_prescriptions as $pt) {
            // 1. Format Drug Usage Text
            $usage_parts = array_filter([$pt->du_name1, $pt->du_name2, $pt->du_name3, $pt->du_shortlist]);
            if (!empty($usage_parts)) {
                $pt->drugusage_text = implode(' ', $usage_parts);
            } else {
                $sp_parts = array_filter([$pt->su_name1, $pt->su_name2, $pt->su_name3]);
                if (!empty($sp_parts)) {
                    $pt->drugusage_text = implode(' ', $sp_parts);
                } else {
                    $pt->drugusage_text = $pt->du_code ?: '-';
                }
            }

            // 2. Doctor Name fallback
            $pt->doctor_name = $pt->doctor_name ?: ($pt->staff_name ?: '-');
            $pt->pttype_name = $pt->pttype_name ?: '-';

            // 3. Service Point Mapping:
            // - IPD/VIP/ICU from ipt.ward
            // - ER from er_regist (vn in er_regist)
            // - Otherwise OPD
            if (!empty($pt->an)) {
                $w_code = trim((string)($pt->ward_code ?? ''));
                $w_name = trim((string)($pt->ward_name ?? ''));
                
                if ($w_code === '10' || stripos($w_name, 'ICU') !== false || stripos($w_name, 'วิกฤต') !== false) {
                    $pt->service_point_code = 'ICU';
                    $pt->service_point_name = $w_name ?: 'ICU (หอผู้ป่วยวิกฤต)';
                } elseif ($w_code === '03' || stripos($w_name, 'VIP') !== false || stripos($w_name, 'พิเศษ') !== false) {
                    $pt->service_point_code = 'VIP';
                    $pt->service_point_name = $w_name ?: 'VIP (ห้องพิเศษ)';
                } else {
                    $pt->service_point_code = 'IPD';
                    $pt->service_point_name = $w_name ?: 'หอผู้ป่วยใน (IPD)';
                }
            } elseif (!empty($pt->er_vn)) {
                $pt->service_point_code = 'ER';
                $pt->service_point_name = 'ห้องอุบัติเหตุฉุกเฉิน (ER)';
            } else {
                $pt->service_point_code = 'OPD';
                $pt->service_point_name = $pt->dept_name ?: 'แผนกผู้ป่วยนอก (OPD)';
            }

            // Increment Count
            $code = $pt->service_point_code;
            if (isset($sp_counts[$code])) {
                $sp_counts[$code]++;
            } else {
                $sp_counts['OPD']++;
            }
        }

        $total_count = count($patient_prescriptions);
        $is_limited = false;

        if ($limit !== false && $total_count > $limit) {
            $is_limited = true;
            $patient_prescriptions = array_slice($patient_prescriptions, 0, $limit);
        }

        return [$patient_prescriptions, $sp_counts, $total_count, $is_limited];
    }

    private function resolveDateRange(Request $request)
    {
        $budget_year_select = DB::table('budget_year')->select('LEAVE_YEAR_ID', 'LEAVE_YEAR_NAME')->orderByDesc('LEAVE_YEAR_ID')->limit(7)->get();
        $budget_year_now = DB::table('budget_year')->whereDate('DATE_END', '>=', date('Y-m-d'))->whereDate('DATE_BEGIN', '<=', date('Y-m-d'))->value('LEAVE_YEAR_ID');
        $budget_year = $request->budget_year ?: $budget_year_now;

        if ($request->start_date && $request->end_date && $request->budget_year_changed != '1') {
            $start_date = $request->start_date;
            $end_date = $request->end_date;

            // Sync budget_year to the start_date provided
            $matched_year = DB::table('budget_year')
                ->where('DATE_BEGIN', '<=', $start_date)
                ->where('DATE_END', '>=', $start_date)
                ->value('LEAVE_YEAR_ID');

            if ($matched_year) {
                $budget_year = $matched_year;
            }
        } else {
            $year_data = DB::table('budget_year')->where('LEAVE_YEAR_ID', $budget_year)->first();
            if ($year_data) {
                $start_date = $year_data->DATE_BEGIN;
                $end_date = $year_data->DATE_END;
            } else {
                $start_date = ($budget_year - 544) . '-10-01';
                $end_date = ($budget_year - 543) . '-09-30';
            }
        }

        return ['start_date' => $start_date, 'end_date' => $end_date, 'budget_year' => $budget_year, 'budget_year_select' => $budget_year_select];
    }
}
