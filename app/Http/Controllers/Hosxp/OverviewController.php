<?php

namespace App\Http\Controllers\Hosxp;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OverviewController extends Controller
{
    /**
     * Excluded non-standard inpatient wards (HomeWard, Colonoscopy, Cataract).
     */
    private const EXCLUDED_WARDS = ['06', '07', '09'];

    /**
     * Excluded non-OPD depcodes from opd_dep_queue (999 = กลับบ้าน, 014 = ผู้ป่วยใน).
     */
    private const EXCLUDED_OPD_DEPS = ['999', '014'];

    /**
     * Live HOSxP Operations Overview:
     * 1. Real-time KPI summary (Visits, Admit|Discharge, Refer Out|Refer In, OPD Waiting Time)
     * 2. Per-room 24h crowding heatmap from `opd_dep_queue` (red gradient, last col = Total)
     * 3. Currently admitted IPD patients per real ward (clickable -> modal)
     */
    public function index(Request $request)
    {
        $selectedDate = $request->input('date');
        if (!$selectedDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
            $selectedDate = date('Y-m-d');
        }

        $isToday = ($selectedDate === date('Y-m-d'));
        $currentHour = $isToday ? (int) date('G') : null;
        $updatedAt = Carbon::now()->format('H:i:s');

        $dbError = null;
        $kpi = [
            'total_visits' => 0,
            'opd_visits' => 0,
            'er_visits' => 0,
            'admit_today' => 0,
            'discharge_today' => 0,
            'refer_out_today' => 0,
            'refer_in_today' => 0,
            'opd_wait_avg_min' => null,
            'opd_doctor_wait_min' => null,
            'opd_wait_cases' => 0,
            'active_ipd_total' => 0,
            'total_beds' => 0,
            'occupancy_rate' => 0,
        ];

        $hours = range(0, 23);
        $totalHourlyRow = [
            'label' => 'รวมผู้รับบริการทั้งหมด',
            'hours' => array_fill(0, 24, 0),
            'total' => 0,
        ];
        $roomRows = [];
        $wards = [];

        try {
            $db = DB::connection('hosxp');

            // 1. Daily total visits (OPD vs ER) + overall 24h arrival distribution (strictly GROUP BY vn)
            $ovstHourly = $db->select("
                SELECT
                    t.hr,
                    COUNT(*) AS total_cnt,
                    SUM(t.is_er) AS er_cnt
                FROM (
                    SELECT
                        o.vn,
                        HOUR(MIN(o.vsttime)) AS hr,
                        MAX(IF(er.vn IS NOT NULL, 1, 0)) AS is_er
                    FROM ovst o
                    LEFT JOIN er_regist er ON er.vn = o.vn
                    WHERE o.vstdate = ?
                      AND o.vsttime IS NOT NULL
                    GROUP BY o.vn
                ) t
                GROUP BY t.hr
            ", [$selectedDate]);

            $totalAll = 0;
            $totalEr = 0;
            foreach ($ovstHourly as $r) {
                $h = max(0, min(23, (int) $r->hr));
                $cnt = (int) $r->total_cnt;
                $erCnt = (int) $r->er_cnt;
                $totalHourlyRow['hours'][$h] += $cnt;
                $totalAll += $cnt;
                $totalEr += $erCnt;
            }
            $totalHourlyRow['total'] = $totalAll;

            $kpi['total_visits'] = $totalAll;
            $kpi['er_visits'] = $totalEr;
            $kpi['opd_visits'] = max(0, $totalAll - $totalEr);

            // 2. Per-room 24h crowding from `opd_dep_queue` (strictly GROUP BY depcode, vn — 1 vn counted once per room)
            $exDepPlaceholders = implode(',', array_fill(0, count(self::EXCLUDED_OPD_DEPS), '?'));
            $queueRaw = $db->select("
                SELECT
                    t.depcode,
                    IFNULL(k.department, CONCAT('ห้องตรวจ ', t.depcode)) AS dep_name,
                    t.hr,
                    COUNT(*) AS pt_cnt
                FROM (
                    SELECT
                        q.depcode,
                        q.vn,
                        HOUR(MIN(q.queue_datetime)) AS hr
                    FROM opd_dep_queue q
                    INNER JOIN ovst o ON o.vn = q.vn
                    WHERE o.vstdate = ?
                      AND q.queue_datetime IS NOT NULL
                      AND q.depcode NOT IN ({$exDepPlaceholders})
                    GROUP BY q.depcode, q.vn
                ) t
                LEFT JOIN kskdepartment k ON k.depcode = t.depcode
                WHERE k.department IS NULL
                   OR (k.department NOT LIKE '%ผู้ป่วยใน%' AND k.department NOT LIKE '%IPD%' AND k.department NOT LIKE '%ICU%' AND k.department NOT LIKE '%กลับบ้าน%')
                GROUP BY t.depcode, k.department, t.hr
            ", array_merge([$selectedDate], self::EXCLUDED_OPD_DEPS));

            $depBuckets = [];
            foreach ($queueRaw as $row) {
                $dep = $row->depcode ?: 'unknown';
                $h = max(0, min(23, (int) $row->hr));
                $cnt = (int) $row->pt_cnt;

                if (!isset($depBuckets[$dep])) {
                    $depBuckets[$dep] = [
                        'depcode' => $dep,
                        'label' => $row->dep_name,
                        'hours' => array_fill(0, 24, 0),
                        'peak' => 0,
                        'total_vns' => 0,
                    ];
                }
                $depBuckets[$dep]['hours'][$h] += $cnt;
                $depBuckets[$dep]['total_vns'] += $cnt;
                if ($depBuckets[$dep]['hours'][$h] > $depBuckets[$dep]['peak']) {
                    $depBuckets[$dep]['peak'] = $depBuckets[$dep]['hours'][$h];
                }
            }

            usort($depBuckets, function ($a, $b) {
                return ($b['total_vns'] <=> $a['total_vns']) ?: ($b['peak'] <=> $a['peak']);
            });

            $roomRows = array_values($depBuckets);

            // 3. Admit, Discharge, Refer Out & Refer In counts for selected date
            $admitDch = $db->selectOne("
                SELECT
                    (SELECT COUNT(DISTINCT an) FROM ipt WHERE regdate = ?) AS admit_today,
                    (SELECT COUNT(DISTINCT an) FROM ipt WHERE dchdate = ?) AS discharge_today,
                    (SELECT COUNT(DISTINCT vn) FROM referout WHERE refer_date = ?) AS refer_out_today,
                    (SELECT COUNT(DISTINCT vn) FROM referin WHERE refer_date = ?) AS refer_in_today
            ", [$selectedDate, $selectedDate, $selectedDate, $selectedDate]);

            $kpi['admit_today'] = (int) ($admitDch->admit_today ?? 0);
            $kpi['discharge_today'] = (int) ($admitDch->discharge_today ?? 0);
            $kpi['refer_out_today'] = (int) ($admitDch->refer_out_today ?? 0);
            $kpi['refer_in_today'] = (int) ($admitDch->refer_in_today ?? 0);

            // 4. OPD Waiting Time (matching OpdController::waitTime formula, date-scoped for speed)
            $waitRow = $db->selectOne("
                SELECT
                    COUNT(DISTINCT o.vn) AS cases_cnt,
                    ROUND(AVG(GREATEST(0, TIMESTAMPDIFF(SECOND, s.end_time_screen, s.begin_time_doctor))) / 60, 1) AS doctor_wait_min,
                    ROUND(AVG(GREATEST(0, TIMESTAMPDIFF(SECOND, CONCAT(o.vstdate, ' ', o.vsttime), IFNULL(r.end_time_rx, s.end_time_doctor)))) / 60, 1) AS success_all_min
                FROM ovst o
                INNER JOIN (
                    SELECT
                        vn,
                        MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_begin_datetime END) AS begin_time_screen,
                        MAX(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_end_datetime END) AS end_time_screen,
                        MIN(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_begin_datetime END) AS begin_time_doctor,
                        MAX(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_end_datetime END) AS end_time_doctor
                    FROM ovst_service_time
                    WHERE service_date = ?
                      AND ovst_service_time_type_code IN ('OPD-SCREEN', 'OPD-DOCTOR')
                    GROUP BY vn
                ) s ON s.vn = o.vn
                LEFT JOIN (
                    SELECT vn, MAX(review_finish_datetime) AS end_time_rx
                    FROM rx_stat
                    WHERE review_finish_datetime BETWEEN CONCAT(?, ' 00:00:00') AND CONCAT(?, ' 23:59:59')
                    GROUP BY vn
                ) r ON r.vn = o.vn
                LEFT JOIN er_regist er ON er.vn = o.vn
                WHERE o.vstdate = ?
                  AND o.main_dep = '002'
                  AND er.vn IS NULL
                  AND s.begin_time_screen IS NOT NULL
                  AND s.begin_time_doctor IS NOT NULL
                  AND DATE(s.begin_time_screen) = o.vstdate
                  AND DATE(s.end_time_screen) = o.vstdate
                  AND DATE(s.begin_time_doctor) = o.vstdate
                  AND DATE(s.end_time_doctor) = o.vstdate
                  AND (r.end_time_rx IS NULL OR DATE(r.end_time_rx) = o.vstdate)
            ", [$selectedDate, $selectedDate, $selectedDate, $selectedDate]);

            if ($waitRow && (int) ($waitRow->cases_cnt ?? 0) > 0) {
                $kpi['opd_wait_cases'] = (int) $waitRow->cases_cnt;
                $kpi['opd_wait_avg_min'] = $waitRow->success_all_min !== null ? (float) $waitRow->success_all_min : null;
                $kpi['opd_doctor_wait_min'] = $waitRow->doctor_wait_min !== null ? (float) $waitRow->doctor_wait_min : null;
            }

            // 5. Currently Admitted IPD Patients per Ward (excluding 06 HomeWard, 07 Colonoscopy, 09 Cataract)
            $excludedPlaceholders = implode(',', array_fill(0, count(self::EXCLUDED_WARDS), '?'));
            $wardRows = $db->select("
                SELECT
                    w.ward,
                    w.name AS ward_name,
                    IFNULL(b.export_beds, 0) AS export_beds,
                    IFNULL(w.bedcount, 0) AS ward_bedcount,
                    IFNULL(ipd.admit_count, 0) AS admit_count,
                    IFNULL(ipd.admit_today_ward, 0) AS admit_today_ward,
                    IFNULL(ipd.male_count, 0) AS male_count,
                    IFNULL(ipd.female_count, 0) AS female_count
                FROM ward w
                LEFT JOIN (
                    SELECT
                        r.ward,
                        COUNT(DISTINCT bn.bedno) AS export_beds
                    FROM bedno bn
                    INNER JOIN roomno r ON r.roomno = bn.roomno
                    WHERE bn.export_code IS NOT NULL
                    GROUP BY r.ward
                ) b ON b.ward = w.ward
                LEFT JOIN (
                    SELECT
                        i.ward,
                        COUNT(DISTINCT i.an) AS admit_count,
                        SUM(CASE WHEN i.regdate = CURDATE() THEN 1 ELSE 0 END) AS admit_today_ward,
                        SUM(CASE WHEN p.sex = '1' THEN 1 ELSE 0 END) AS male_count,
                        SUM(CASE WHEN p.sex = '2' THEN 1 ELSE 0 END) AS female_count
                    FROM ipt i
                    LEFT JOIN patient p ON p.hn = i.hn
                    WHERE i.confirm_discharge = 'N'
                    GROUP BY i.ward
                ) ipd ON ipd.ward = w.ward
                WHERE (w.ward_active = 'Y' OR IFNULL(ipd.admit_count, 0) > 0)
                  AND w.ward NOT IN ({$excludedPlaceholders})
                ORDER BY IFNULL(ipd.admit_count, 0) DESC, w.ward ASC
            ", self::EXCLUDED_WARDS);

            $totalAdmit = 0;
            $totalBedsForRate = 0;

            foreach ($wardRows as $w) {
                $admitCnt = (int) $w->admit_count;
                $bedQty = ((int) $w->export_beds > 0) ? (int) $w->export_beds : (int) $w->ward_bedcount;
                $occ = $bedQty > 0 ? round(($admitCnt / $bedQty) * 100, 1) : 0;

                $totalAdmit += $admitCnt;
                $totalBedsForRate += $bedQty;

                $wards[] = [
                    'ward' => $w->ward,
                    'name' => $w->ward_name,
                    'admit_count' => $admitCnt,
                    'bed_qty' => $bedQty,
                    'occupancy_rate' => $occ,
                    'admit_today' => (int) $w->admit_today_ward,
                    'male_count' => (int) $w->male_count,
                    'female_count' => (int) $w->female_count,
                ];
            }

            $kpi['active_ipd_total'] = $totalAdmit;
            $kpi['total_beds'] = $totalBedsForRate;
            $kpi['occupancy_rate'] = $totalBedsForRate > 0 ? round(($totalAdmit / $totalBedsForRate) * 100, 1) : 0;
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        return view('hosxp.overview', compact(
            'selectedDate',
            'isToday',
            'currentHour',
            'updatedAt',
            'kpi',
            'hours',
            'totalHourlyRow',
            'roomRows',
            'wards',
            'dbError'
        ));
    }

    /**
     * AJAX endpoint: list currently admitted IPD patients in a specific ward.
     */
    public function wardPatients(string $ward)
    {
        try {
            $db = DB::connection('hosxp');

            $wardInfo = $db->table('ward')->where('ward', $ward)->first();
            $wardName = $wardInfo->name ?? ('หอผู้ป่วย ' . $ward);

            $patients = $db->select("
                SELECT
                    i.an,
                    i.hn,
                    IFNULL(ia.bedno, '-') AS bedno,
                    CONCAT(IFNULL(p.pname, ''), IFNULL(p.fname, ''), ' ', IFNULL(p.lname, '')) AS fullname,
                    p.sex,
                    TIMESTAMPDIFF(YEAR, p.birthday, CURDATE()) AS age_y,
                    IFNULL(pt.name, '-') AS pttype_name,
                    i.regdate,
                    i.regtime,
                    DATEDIFF(CURDATE(), i.regdate) AS los_days,
                    IFNULL(d.name, '-') AS doctor_name,
                    IFNULL(NULLIF(TRIM(i.prediag), ''), '-') AS prediag
                FROM ipt i
                LEFT JOIN iptadm ia ON ia.an = i.an
                LEFT JOIN patient p ON p.hn = i.hn
                LEFT JOIN pttype pt ON pt.pttype = i.pttype
                LEFT JOIN doctor d ON d.code = i.admdoctor
                WHERE i.confirm_discharge = 'N'
                  AND i.ward = ?
                ORDER BY ia.bedno ASC, i.regdate ASC, i.regtime ASC
            ", [$ward]);

            $formatted = array_map(function ($p) {
                $regDateThai = $p->regdate ? DateThai($p->regdate) : '-';
                $regTimeShort = $p->regtime ? substr((string) $p->regtime, 0, 5) : '';
                return [
                    'an' => $p->an,
                    'hn' => $p->hn,
                    'bedno' => trim((string) $p->bedno) ?: '-',
                    'fullname' => trim((string) $p->fullname),
                    'sex' => $p->sex === '1' ? 'ชาย' : ($p->sex === '2' ? 'หญิง' : '-'),
                    'age_y' => $p->age_y !== null ? (int) $p->age_y : '-',
                    'pttype_name' => $p->pttype_name,
                    'regdate_thai' => $regDateThai,
                    'regtime' => $regTimeShort,
                    'los_days' => max(0, (int) $p->los_days),
                    'doctor_name' => $p->doctor_name,
                    'prediag' => $p->prediag,
                ];
            }, $patients);

            return response()->json([
                'success' => true,
                'ward' => $ward,
                'ward_name' => $wardName,
                'count' => count($formatted),
                'patients' => $formatted,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถดึงรายชื่อผู้ป่วยในได้: ' . $e->getMessage(),
            ], 500);
        }
    }
}
