<?php

namespace App\Http\Controllers\Hosxp;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
     * Pharmacy & Lab depcodes whose completion may be recorded in rx_stat / lab_head
     * without updating opd_dep_queue.finish_datetime or ovst.cur_dep.
     */
    private const PHARMACY_OPD_DEPS = ['018', '025', '042'];
    private const LAB_OPD_DEPS = ['007'];

    /**
     * Finalized ovstost codes that are definitely no longer waiting in OPD
     * (01-14 = Admit, 15-18/52 = Dead/Refuse/Abscond, 54 = Refer out).
     */
    private const FINALIZED_OVSTOST = [
        '01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13', '14',
        '15', '16', '17', '18', '52', '54',
    ];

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

        $data = $this->buildOverviewData($selectedDate);

        return view('hosxp.overview', $data);
    }

    /**
     * Public TV wallboard view (aggregate counts only — zero patient PII / PDPA safe).
     */
    public function tv()
    {
        $data = $this->getTvOverviewData();

        return view('hosxp.tv', $data);
    }

    /**
     * Public JSON API for TV wallboard auto-refresh (aggregate counts only).
     */
    public function tvData()
    {
        $data = $this->getTvOverviewData();

        return response()->json([
            'success' => $data['dbError'] === null,
            ...$data,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Briefly cache TV aggregate payload (45s) so multiple screens do not overload HOSxP slave.
     */
    private function getTvOverviewData(): array
    {
        $today = date('Y-m-d');
        $cacheKey = 'hosxp_tv_overview_' . $today;

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $data = $this->buildOverviewData($today);
        if ($data['dbError'] === null) {
            Cache::put($cacheKey, $data, now()->addSeconds(45));
        }

        return $data;
    }

    /**
     * Shared aggregate query builder for /hosxp and /hosxp/tv.
     * Strictly aggregate counts only — no HN, AN, VN, patient names, or sensitive columns.
     */
    private function buildOverviewData(string $selectedDate): array
    {
        $isToday = ($selectedDate === date('Y-m-d'));
        $currentHour = $isToday ? (int) date('G') : null;
        $updatedAt = Carbon::now()->format('H:i:s');
        $dateThai = DateThai($selectedDate);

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
            'waiting_hours' => array_fill(0, 24, 0),
            'total' => 0,
            'total_waiting' => 0,
        ];
        $roomRows = [];
        $wards = [];

        try {
            $db = DB::connection('hosxp');

            $exDepPlaceholders = implode(',', array_fill(0, count(self::EXCLUDED_OPD_DEPS), '?'));
            $rxDepPlaceholders = implode(',', array_fill(0, count(self::PHARMACY_OPD_DEPS), '?'));
            $labDepPlaceholders = implode(',', array_fill(0, count(self::LAB_OPD_DEPS), '?'));
            $finalOstPlaceholders = implode(',', array_fill(0, count(self::FINALIZED_OVSTOST), '?'));

            // 1. Daily total visits (OPD vs ER) + overall 24h arrival & currently-waiting distribution (strictly GROUP BY vn)
            $ovstHourly = $db->select("
                SELECT
                    t.hr,
                    COUNT(*) AS total_cnt,
                    SUM(t.is_er) AS er_cnt,
                    SUM(t.is_waiting) AS wait_cnt
                FROM (
                    SELECT
                        o.vn,
                        HOUR(MIN(o.vsttime)) AS hr,
                        MAX(IF(er.vn IS NOT NULL, 1, 0)) AS is_er,
                        CASE
                            WHEN MAX(o.cur_dep) IS NOT NULL
                             AND MAX(o.cur_dep) NOT IN ({$exDepPlaceholders})
                             AND IFNULL(MAX(o.ovstost), '') NOT IN ({$finalOstPlaceholders})
                             AND MAX(qcur.finish_datetime) IS NULL
                             AND (MAX(qcur.queue_datetime) IS NULL OR DATE(MAX(qcur.queue_datetime)) = ?)
                             AND (MAX(o.cur_dep) NOT IN ({$rxDepPlaceholders}) OR (MAX(drg.vn) IS NOT NULL AND MAX(r.review_finish_datetime) IS NULL))
                             AND (MAX(o.cur_dep) NOT IN ({$labDepPlaceholders}) OR (MAX(lh.vn) IS NOT NULL AND IFNULL(MAX(lh.all_confirmed), 0) = 0))
                            THEN 1 ELSE 0
                        END AS is_waiting
                    FROM ovst o
                    LEFT JOIN er_regist er ON er.vn = o.vn
                    LEFT JOIN opd_dep_queue qcur ON qcur.vn = o.vn AND qcur.depcode = o.cur_dep
                    LEFT JOIN (
                        SELECT DISTINCT op.vn
                        FROM opitemrece op
                        INNER JOIN drugitems di ON di.icode = op.icode
                        WHERE op.vstdate = ?
                    ) drg ON drg.vn = o.vn
                    LEFT JOIN (
                        SELECT vn, MAX(review_finish_datetime) AS review_finish_datetime
                        FROM rx_stat
                        WHERE review_finish_datetime BETWEEN CONCAT(?, ' 00:00:00') AND CONCAT(?, ' 23:59:59')
                        GROUP BY vn
                    ) r ON r.vn = o.vn
                    LEFT JOIN (
                        SELECT vn, MIN(CASE WHEN confirm_report = 'Y' THEN 1 ELSE 0 END) AS all_confirmed
                        FROM lab_head
                        WHERE order_date = ?
                        GROUP BY vn
                    ) lh ON lh.vn = o.vn
                    WHERE o.vstdate = ?
                      AND o.vsttime IS NOT NULL
                    GROUP BY o.vn
                ) t
                GROUP BY t.hr
            ", array_merge(
                self::EXCLUDED_OPD_DEPS,
                self::FINALIZED_OVSTOST,
                [$selectedDate],
                self::PHARMACY_OPD_DEPS,
                self::LAB_OPD_DEPS,
                [$selectedDate, $selectedDate, $selectedDate, $selectedDate, $selectedDate]
            ));

            $totalAll = 0;
            $totalEr = 0;
            $totalWaitingAll = 0;
            foreach ($ovstHourly as $r) {
                $h = max(0, min(23, (int) $r->hr));
                $cnt = (int) $r->total_cnt;
                $erCnt = (int) $r->er_cnt;
                $waitCnt = (int) $r->wait_cnt;
                $totalHourlyRow['hours'][$h] += $cnt;
                $totalHourlyRow['waiting_hours'][$h] += $waitCnt;
                $totalAll += $cnt;
                $totalEr += $erCnt;
                $totalWaitingAll += $waitCnt;
            }
            $totalHourlyRow['total'] = $totalAll;
            $totalHourlyRow['total_waiting'] = $totalWaitingAll;

            $kpi['total_visits'] = $totalAll;
            $kpi['er_visits'] = $totalEr;
            $kpi['opd_visits'] = max(0, $totalAll - $totalEr);

            // 2. Per-room 24h crowding + currently-waiting counts from `opd_dep_queue` (strictly GROUP BY depcode, vn)
            $queueRaw = $db->select("
                SELECT
                    t.depcode,
                    IFNULL(k.department, CONCAT('ห้องตรวจ ', t.depcode)) AS dep_name,
                    t.hr,
                    COUNT(*) AS pt_cnt,
                    SUM(t.is_waiting) AS wait_cnt
                FROM (
                    SELECT
                        q.depcode,
                        q.vn,
                        HOUR(MIN(q.queue_datetime)) AS hr,
                        CASE
                            WHEN MAX(o.cur_dep) = q.depcode
                             AND IFNULL(MAX(o.ovstost), '') NOT IN ({$finalOstPlaceholders})
                             AND MAX(q.finish_datetime) IS NULL
                             AND DATE(MAX(q.queue_datetime)) = ?
                             AND (q.depcode NOT IN ({$rxDepPlaceholders}) OR (MAX(drg.vn) IS NOT NULL AND MAX(r.review_finish_datetime) IS NULL))
                             AND (q.depcode NOT IN ({$labDepPlaceholders}) OR (MAX(lh.vn) IS NOT NULL AND IFNULL(MAX(lh.all_confirmed), 0) = 0))
                            THEN 1 ELSE 0
                        END AS is_waiting
                    FROM opd_dep_queue q
                    INNER JOIN ovst o ON o.vn = q.vn
                    LEFT JOIN (
                        SELECT DISTINCT op.vn
                        FROM opitemrece op
                        INNER JOIN drugitems di ON di.icode = op.icode
                        WHERE op.vstdate = ?
                    ) drg ON drg.vn = q.vn
                    LEFT JOIN (
                        SELECT vn, MAX(review_finish_datetime) AS review_finish_datetime
                        FROM rx_stat
                        WHERE review_finish_datetime BETWEEN CONCAT(?, ' 00:00:00') AND CONCAT(?, ' 23:59:59')
                        GROUP BY vn
                    ) r ON r.vn = q.vn
                    LEFT JOIN (
                        SELECT vn, MIN(CASE WHEN confirm_report = 'Y' THEN 1 ELSE 0 END) AS all_confirmed
                        FROM lab_head
                        WHERE order_date = ?
                        GROUP BY vn
                    ) lh ON lh.vn = q.vn
                    WHERE o.vstdate = ?
                      AND q.queue_datetime IS NOT NULL
                      AND q.depcode NOT IN ({$exDepPlaceholders})
                    GROUP BY q.depcode, q.vn
                ) t
                LEFT JOIN kskdepartment k ON k.depcode = t.depcode
                WHERE k.department IS NULL
                   OR (k.department NOT LIKE '%ผู้ป่วยใน%' AND k.department NOT LIKE '%IPD%' AND k.department NOT LIKE '%ICU%' AND k.department NOT LIKE '%กลับบ้าน%')
                GROUP BY t.depcode, k.department, t.hr
            ", array_merge(
                self::FINALIZED_OVSTOST,
                [$selectedDate],
                self::PHARMACY_OPD_DEPS,
                self::LAB_OPD_DEPS,
                [$selectedDate, $selectedDate, $selectedDate, $selectedDate, $selectedDate],
                self::EXCLUDED_OPD_DEPS
            ));

            $depBuckets = [];
            foreach ($queueRaw as $row) {
                $dep = $row->depcode ?: 'unknown';
                $h = max(0, min(23, (int) $row->hr));
                $cnt = (int) $row->pt_cnt;
                $waitCnt = (int) $row->wait_cnt;

                if (!isset($depBuckets[$dep])) {
                    $depBuckets[$dep] = [
                        'depcode' => $dep,
                        'label' => $row->dep_name,
                        'hours' => array_fill(0, 24, 0),
                        'waiting_hours' => array_fill(0, 24, 0),
                        'peak' => 0,
                        'total_vns' => 0,
                        'total_waiting' => 0,
                    ];
                }
                $depBuckets[$dep]['hours'][$h] += $cnt;
                $depBuckets[$dep]['waiting_hours'][$h] += $waitCnt;
                $depBuckets[$dep]['total_vns'] += $cnt;
                $depBuckets[$dep]['total_waiting'] += $waitCnt;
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

        return compact(
            'selectedDate',
            'dateThai',
            'isToday',
            'currentHour',
            'updatedAt',
            'kpi',
            'hours',
            'totalHourlyRow',
            'roomRows',
            'wards',
            'dbError'
        );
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

    /**
     * Resolve ER depcode dynamically from HOSxP opdconfig.erdepcode (portable across hospitals).
     */
    private function resolveErDepcode($db): string
    {
        try {
            $row = $db->selectOne("SELECT erdepcode FROM opdconfig LIMIT 1");
            return trim((string) ($row->erdepcode ?? ''));
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * AJAX endpoint: Pure OPD waiting time breakdown by department.
     * Portable across HOSxP XE 4 hospitals:
     * - Permanently excludes ER visits (er_regist + dynamic opdconfig.erdepcode + OPD-ER service rows)
     * - Permanently excludes Hemodialysis visits (VN-level doctor_operation.icd9 IN ('3995', '39.95'))
     */
    public function waitingTimeDepartments(Request $request)
    {
        $selectedDate = $request->input('date', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $selectedDate)) {
            $selectedDate = date('Y-m-d');
        }

        try {
            $db = DB::connection('hosxp');
            $erDepcode = $this->resolveErDepcode($db);
            $erDepSql = $erDepcode !== '' ? ' AND o.main_dep <> ? ' : '';

            $bindings = [
                $selectedDate,   // ovst_service_time.service_date
                $selectedDate,   // rx_stat start
                $selectedDate,   // rx_stat end
                $selectedDate,   // lab_head order_date check
                $selectedDate,   // lab_head report_date check
                $selectedDate,   // lab_head WHERE order_date
                $selectedDate,   // xray_report WHERE request_date
                $selectedDate,   // ovst WHERE vstdate
            ];
            if ($erDepcode !== '') {
                $bindings[] = $erDepcode;
            }

            $rows = $db->select("
                SELECT
                    v.depcode,
                    v.department,
                    COUNT(DISTINCT v.vn) AS visit_cnt,
                    SUM(v.is_new_patient) AS new_patient_cnt,
                    ROUND(AVG(v.wait_screen_min), 1) AS wait_screen_min,
                    SUM(COALESCE(v.wait_screen_min, 0)) AS wait_screen_sum,
                    SUM(CASE WHEN v.wait_screen_min IS NOT NULL THEN 1 ELSE 0 END) AS wait_screen_cnt,
                    ROUND(AVG(v.wait_doctor_min), 1) AS wait_doctor_min,
                    SUM(COALESCE(v.wait_doctor_min, 0)) AS wait_doctor_sum,
                    SUM(CASE WHEN v.wait_doctor_min IS NOT NULL THEN 1 ELSE 0 END) AS wait_doctor_cnt,
                    ROUND(AVG(v.wait_rx_min), 1) AS wait_rx_min,
                    SUM(COALESCE(v.wait_rx_min, 0)) AS wait_rx_sum,
                    SUM(CASE WHEN v.wait_rx_min IS NOT NULL THEN 1 ELSE 0 END) AS wait_rx_cnt,
                    ROUND(AVG(v.wait_lab_min), 1) AS wait_lab_min,
                    SUM(COALESCE(v.wait_lab_min, 0)) AS wait_lab_sum,
                    SUM(CASE WHEN v.wait_lab_min IS NOT NULL THEN 1 ELSE 0 END) AS wait_lab_cnt,
                    ROUND(AVG(v.wait_xray_min), 1) AS wait_xray_min,
                    SUM(COALESCE(v.wait_xray_min, 0)) AS wait_xray_sum,
                    SUM(CASE WHEN v.wait_xray_min IS NOT NULL THEN 1 ELSE 0 END) AS wait_xray_cnt,
                    ROUND(AVG(v.total_min), 1) AS total_avg_min,
                    SUM(COALESCE(v.total_min, 0)) AS total_sum_min,
                    SUM(CASE WHEN v.total_min IS NOT NULL THEN 1 ELSE 0 END) AS measurable_cnt,
                    SUM(CASE WHEN v.total_min IS NOT NULL AND v.total_min <= 120.0 THEN 1 ELSE 0 END) AS within_2h_cnt
                FROM (
                    SELECT
                        base.vn,
                        base.depcode,
                        base.department,
                        base.is_new_patient,
                        base.wait_screen_min,
                        base.wait_doctor_min,
                        base.wait_rx_min,
                        base.wait_lab_min,
                        base.wait_xray_min,
                        CASE
                            WHEN base.effective_end IS NOT NULL
                                 AND DATE(base.effective_end) = base.vstdate
                                 AND base.effective_end >= base.vst_dt
                            THEN TIMESTAMPDIFF(SECOND, base.vst_dt, base.effective_end) / 60.0
                        END AS total_min
                    FROM (
                        SELECT
                            o.vn,
                            o.vstdate,
                            CONCAT(o.vstdate, ' ', o.vsttime) AS vst_dt,
                            o.main_dep AS depcode,
                            COALESCE(k.department, CONCAT('แผนก ', o.main_dep)) AS department,
                            CASE WHEN p.firstday = o.vstdate THEN 1 ELSE 0 END AS is_new_patient,
                            CASE
                                WHEN s.screen_begin IS NOT NULL AND DATE(s.screen_begin) = o.vstdate
                                     AND s.screen_begin >= CONCAT(o.vstdate, ' ', o.vsttime)
                                THEN TIMESTAMPDIFF(SECOND, CONCAT(o.vstdate, ' ', o.vsttime), s.screen_begin) / 60.0
                            END AS wait_screen_min,
                            CASE
                                WHEN s.doc_begin IS NOT NULL AND DATE(s.doc_begin) = o.vstdate
                                     AND COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)) <= s.doc_begin
                                THEN TIMESTAMPDIFF(SECOND, COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)), s.doc_begin) / 60.0
                            END AS wait_doctor_min,
                            CASE
                                WHEN COALESCE(s.rx_dispense_end, r.rx_finish) IS NOT NULL
                                     AND DATE(COALESCE(s.rx_dispense_end, r.rx_finish)) = o.vstdate
                                     AND COALESCE(s.rx_entry_begin, s.doc_end) IS NOT NULL
                                     AND COALESCE(s.rx_dispense_end, r.rx_finish) >= COALESCE(s.rx_entry_begin, s.doc_end)
                                THEN TIMESTAMPDIFF(SECOND, COALESCE(s.rx_entry_begin, s.doc_end), COALESCE(s.rx_dispense_end, r.rx_finish)) / 60.0
                            END AS wait_rx_min,
                            l.lab_wait_min AS wait_lab_min,
                            x.xray_wait_min AS wait_xray_min,
                            CASE
                                WHEN s.last_opd_end IS NOT NULL AND r.rx_finish IS NOT NULL THEN GREATEST(s.last_opd_end, r.rx_finish)
                                ELSE COALESCE(s.last_opd_end, r.rx_finish)
                            END AS effective_end
                        FROM ovst o
                        LEFT JOIN kskdepartment k ON k.depcode = o.main_dep
                        LEFT JOIN patient p ON p.hn = o.hn
                        LEFT JOIN er_regist er ON er.vn = o.vn
                        LEFT JOIN (
                            SELECT
                                vn,
                                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_begin_datetime END) AS screen_begin,
                                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS first_screen_end,
                                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_begin_datetime END) AS doc_begin,
                                MAX(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_end_datetime END) AS doc_end,
                                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-RX-ENTRY' THEN service_begin_datetime END) AS rx_entry_begin,
                                MAX(CASE WHEN ovst_service_time_type_code = 'OPD-RX-DISPENSE' THEN service_end_datetime END) AS rx_dispense_end,
                                MAX(CASE WHEN ovst_service_time_type_code <> 'OPD-ER' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS last_opd_end
                            FROM ovst_service_time
                            WHERE service_date = ?
                            GROUP BY vn
                        ) s ON s.vn = o.vn
                        LEFT JOIN (
                            SELECT vn, MAX(review_finish_datetime) AS rx_finish
                            FROM rx_stat
                            WHERE review_finish_datetime BETWEEN CONCAT(?, ' 00:00:00') AND CONCAT(?, ' 23:59:59')
                            GROUP BY vn
                        ) r ON r.vn = o.vn
                        LEFT JOIN (
                            SELECT
                                vn,
                                AVG(
                                    CASE
                                        WHEN order_date = ? AND report_date = ? AND order_time IS NOT NULL AND report_time IS NOT NULL
                                             AND CONCAT(report_date, ' ', report_time) >= CONCAT(order_date, ' ', order_time)
                                        THEN TIMESTAMPDIFF(SECOND, CONCAT(order_date, ' ', order_time), CONCAT(report_date, ' ', report_time)) / 60.0
                                    END
                                ) AS lab_wait_min
                            FROM lab_head
                            WHERE order_date = ?
                            GROUP BY vn
                        ) l ON l.vn = o.vn
                        LEFT JOIN (
                            SELECT
                                vn,
                                AVG(
                                    CASE
                                        WHEN COALESCE(
                                                 CONCAT(confirm_radiology_date, ' ', confirm_radiology_time),
                                                 CONCAT(accept_date, ' ', accept_time),
                                                 CONCAT(report_date, ' ', report_time)
                                             ) IS NOT NULL
                                             AND DATE(COALESCE(
                                                 CONCAT(confirm_radiology_date, ' ', confirm_radiology_time),
                                                 CONCAT(accept_date, ' ', accept_time),
                                                 CONCAT(report_date, ' ', report_time)
                                             )) = request_date
                                             AND COALESCE(order_datetime, CONCAT(request_date, ' ', request_time)) IS NOT NULL
                                             AND COALESCE(
                                                 CONCAT(confirm_radiology_date, ' ', confirm_radiology_time),
                                                 CONCAT(accept_date, ' ', accept_time),
                                                 CONCAT(report_date, ' ', report_time)
                                             ) >= COALESCE(order_datetime, CONCAT(request_date, ' ', request_time))
                                        THEN TIMESTAMPDIFF(
                                            SECOND,
                                            COALESCE(order_datetime, CONCAT(request_date, ' ', request_time)),
                                            COALESCE(
                                                CONCAT(confirm_radiology_date, ' ', confirm_radiology_time),
                                                CONCAT(accept_date, ' ', accept_time),
                                                CONCAT(report_date, ' ', report_time)
                                            )
                                        ) / 60.0
                                    END
                                ) AS xray_wait_min
                            FROM xray_report
                            WHERE request_date = ?
                              AND vn IS NOT NULL
                              AND vn <> ''
                            GROUP BY vn
                        ) x ON x.vn = o.vn
                        WHERE o.vstdate = ?
                          AND er.vn IS NULL
                          {$erDepSql}
                          AND NOT EXISTS (
                              SELECT 1 FROM doctor_operation hd
                              WHERE hd.vn = o.vn AND hd.icd9 IN ('3995', '39.95')
                          )
                    ) base
                ) v
                GROUP BY v.depcode, v.department
                ORDER BY visit_cnt DESC
            ", $bindings);

            $formatted = array_map(function ($r) {
                $dept = trim((string) $r->department);
                $measurable = (int) ($r->measurable_cnt ?? 0);
                $within2h = (int) ($r->within_2h_cnt ?? 0);
                $over2h = max(0, $measurable - $within2h);
                $withinPct = $measurable > 0 ? round(($within2h / $measurable) * 100, 1) : 0.0;
                $overPct = $measurable > 0 ? round(($over2h / $measurable) * 100, 1) : 0.0;

                return [
                    'depcode' => (string) $r->depcode,
                    'department' => $dept,
                    'visit_cnt' => (int) ($r->visit_cnt ?? 0),
                    'new_patient_cnt' => (int) ($r->new_patient_cnt ?? 0),
                    'wait_screen_min' => $r->wait_screen_min !== null ? (float) $r->wait_screen_min : 0.0,
                    'wait_screen_sum' => (float) ($r->wait_screen_sum ?? 0),
                    'wait_screen_cnt' => (int) ($r->wait_screen_cnt ?? 0),
                    'wait_doctor_min' => $r->wait_doctor_min !== null ? (float) $r->wait_doctor_min : 0.0,
                    'wait_doctor_sum' => (float) ($r->wait_doctor_sum ?? 0),
                    'wait_doctor_cnt' => (int) ($r->wait_doctor_cnt ?? 0),
                    'wait_rx_min' => $r->wait_rx_min !== null ? (float) $r->wait_rx_min : 0.0,
                    'wait_rx_sum' => (float) ($r->wait_rx_sum ?? 0),
                    'wait_rx_cnt' => (int) ($r->wait_rx_cnt ?? 0),
                    'wait_lab_min' => $r->wait_lab_min !== null ? (float) $r->wait_lab_min : 0.0,
                    'wait_lab_sum' => (float) ($r->wait_lab_sum ?? 0),
                    'wait_lab_cnt' => (int) ($r->wait_lab_cnt ?? 0),
                    'wait_xray_min' => $r->wait_xray_min !== null ? (float) $r->wait_xray_min : 0.0,
                    'wait_xray_sum' => (float) ($r->wait_xray_sum ?? 0),
                    'wait_xray_cnt' => (int) ($r->wait_xray_cnt ?? 0),
                    'total_avg_min' => $r->total_avg_min !== null ? (float) $r->total_avg_min : 0.0,
                    'total_sum_min' => (float) ($r->total_sum_min ?? 0),
                    'measurable_cnt' => $measurable,
                    'within_2h_cnt' => $within2h,
                    'within_2h_pct' => $withinPct,
                    'over_2h_cnt' => $over2h,
                    'over_2h_pct' => $overPct,
                ];
            }, $rows);

            return response()->json([
                'success' => true,
                'date' => $selectedDate,
                'date_thai' => DateThai($selectedDate),
                'rows' => $formatted,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถดึงข้อมูลระยะเวลารอคอยรายแผนกได้: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX endpoint: individual Pure OPD waiting time cases over 2 hours (permanently excludes ER & Hemodialysis).
     */
    public function waitingTimeCases(Request $request)
    {
        $selectedDate = $request->input('date', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $selectedDate)) {
            $selectedDate = date('Y-m-d');
        }
        $depcode = trim((string) $request->input('depcode', ''));
        $over2hOnly = $request->boolean('over_2h', true);

        try {
            $db = DB::connection('hosxp');
            $erDepcode = $this->resolveErDepcode($db);

            $bindings = [
                $selectedDate,   // ovst_service_time.service_date
                $selectedDate,   // rx_stat start
                $selectedDate,   // rx_stat end
                $selectedDate,   // lab_head order_date
                $selectedDate,   // lab_head report_date
                $selectedDate,   // lab_head WHERE
                $selectedDate,   // xray_report WHERE
                $selectedDate,   // ovst WHERE vstdate
            ];
            $depSql = '';
            if ($depcode !== '') {
                $depSql = ' AND o.main_dep = ? ';
                $bindings[] = $depcode;
            }
            $erDepSql = '';
            if ($erDepcode !== '') {
                $erDepSql = ' AND o.main_dep <> ? ';
                $bindings[] = $erDepcode;
            }

            $outerWhereSql = $over2hOnly ? ' WHERE total_min > 120 ' : '';

            $rows = $db->select("
                SELECT * FROM (
                    SELECT
                        base.vn,
                        base.hn,
                        base.vsttime,
                        base.depcode,
                        base.department,
                        base.fullname,
                        base.pttype_name,
                        base.is_new_patient,
                        base.wait_screen_min,
                        base.wait_doctor_min,
                        base.wait_rx_min,
                        base.wait_lab_min,
                        base.wait_xray_min,
                        ROUND(
                            CASE
                                WHEN base.effective_end IS NOT NULL
                                     AND DATE(base.effective_end) = base.vstdate
                                     AND base.effective_end >= base.vst_dt
                                THEN TIMESTAMPDIFF(SECOND, base.vst_dt, base.effective_end) / 60.0
                            END, 1
                        ) AS total_min
                    FROM (
                        SELECT
                            o.vn,
                            o.hn,
                            o.vstdate,
                            o.vsttime,
                            CONCAT(o.vstdate, ' ', o.vsttime) AS vst_dt,
                            o.main_dep AS depcode,
                            COALESCE(k.department, CONCAT('แผนก ', o.main_dep)) AS department,
                            CONCAT(IFNULL(p.pname, ''), IFNULL(p.fname, ''), ' ', IFNULL(p.lname, '')) AS fullname,
                            IFNULL(pt.name, '-') AS pttype_name,
                            CASE WHEN p.firstday = o.vstdate THEN 1 ELSE 0 END AS is_new_patient,
                            ROUND(
                                CASE
                                    WHEN s.screen_begin IS NOT NULL AND DATE(s.screen_begin) = o.vstdate
                                         AND s.screen_begin >= CONCAT(o.vstdate, ' ', o.vsttime)
                                    THEN TIMESTAMPDIFF(SECOND, CONCAT(o.vstdate, ' ', o.vsttime), s.screen_begin) / 60.0
                                END, 1
                            ) AS wait_screen_min,
                            ROUND(
                                CASE
                                    WHEN s.doc_begin IS NOT NULL AND DATE(s.doc_begin) = o.vstdate
                                         AND COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)) <= s.doc_begin
                                    THEN TIMESTAMPDIFF(SECOND, COALESCE(s.first_screen_end, CONCAT(o.vstdate, ' ', o.vsttime)), s.doc_begin) / 60.0
                                END, 1
                            ) AS wait_doctor_min,
                            ROUND(
                                CASE
                                    WHEN COALESCE(s.rx_dispense_end, r.rx_finish) IS NOT NULL
                                         AND DATE(COALESCE(s.rx_dispense_end, r.rx_finish)) = o.vstdate
                                         AND COALESCE(s.rx_entry_begin, s.doc_end) IS NOT NULL
                                         AND COALESCE(s.rx_dispense_end, r.rx_finish) >= COALESCE(s.rx_entry_begin, s.doc_end)
                                    THEN TIMESTAMPDIFF(SECOND, COALESCE(s.rx_entry_begin, s.doc_end), COALESCE(s.rx_dispense_end, r.rx_finish)) / 60.0
                                END, 1
                            ) AS wait_rx_min,
                            ROUND(l.lab_wait_min, 1) AS wait_lab_min,
                            ROUND(x.xray_wait_min, 1) AS wait_xray_min,
                            CASE
                                WHEN s.last_opd_end IS NOT NULL AND r.rx_finish IS NOT NULL THEN GREATEST(s.last_opd_end, r.rx_finish)
                                ELSE COALESCE(s.last_opd_end, r.rx_finish)
                            END AS effective_end
                        FROM ovst o
                        LEFT JOIN kskdepartment k ON k.depcode = o.main_dep
                        LEFT JOIN patient p ON p.hn = o.hn
                        LEFT JOIN pttype pt ON pt.pttype = o.pttype
                        LEFT JOIN er_regist er ON er.vn = o.vn
                        LEFT JOIN (
                            SELECT
                                vn,
                                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' THEN service_begin_datetime END) AS screen_begin,
                                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-SCREEN' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS first_screen_end,
                                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_begin_datetime END) AS doc_begin,
                                MAX(CASE WHEN ovst_service_time_type_code = 'OPD-DOCTOR' THEN service_end_datetime END) AS doc_end,
                                MIN(CASE WHEN ovst_service_time_type_code = 'OPD-RX-ENTRY' THEN service_begin_datetime END) AS rx_entry_begin,
                                MAX(CASE WHEN ovst_service_time_type_code = 'OPD-RX-DISPENSE' THEN service_end_datetime END) AS rx_dispense_end,
                                MAX(CASE WHEN ovst_service_time_type_code <> 'OPD-ER' AND service_end_datetime IS NOT NULL AND DATE(service_end_datetime) = service_date THEN service_end_datetime END) AS last_opd_end
                            FROM ovst_service_time
                            WHERE service_date = ?
                            GROUP BY vn
                        ) s ON s.vn = o.vn
                        LEFT JOIN (
                            SELECT vn, MAX(review_finish_datetime) AS rx_finish
                            FROM rx_stat
                            WHERE review_finish_datetime BETWEEN CONCAT(?, ' 00:00:00') AND CONCAT(?, ' 23:59:59')
                            GROUP BY vn
                        ) r ON r.vn = o.vn
                        LEFT JOIN (
                            SELECT
                                vn,
                                AVG(
                                    CASE
                                        WHEN order_date = ? AND report_date = ? AND order_time IS NOT NULL AND report_time IS NOT NULL
                                             AND CONCAT(report_date, ' ', report_time) >= CONCAT(order_date, ' ', order_time)
                                        THEN TIMESTAMPDIFF(SECOND, CONCAT(order_date, ' ', order_time), CONCAT(report_date, ' ', report_time)) / 60.0
                                    END
                                ) AS lab_wait_min
                            FROM lab_head
                            WHERE order_date = ?
                            GROUP BY vn
                        ) l ON l.vn = o.vn
                        LEFT JOIN (
                            SELECT
                                vn,
                                AVG(
                                    CASE
                                        WHEN COALESCE(
                                                 CONCAT(confirm_radiology_date, ' ', confirm_radiology_time),
                                                 CONCAT(accept_date, ' ', accept_time),
                                                 CONCAT(report_date, ' ', report_time)
                                             ) IS NOT NULL
                                             AND DATE(COALESCE(
                                                 CONCAT(confirm_radiology_date, ' ', confirm_radiology_time),
                                                 CONCAT(accept_date, ' ', accept_time),
                                                 CONCAT(report_date, ' ', report_time)
                                             )) = request_date
                                             AND COALESCE(order_datetime, CONCAT(request_date, ' ', request_time)) IS NOT NULL
                                             AND COALESCE(
                                                 CONCAT(confirm_radiology_date, ' ', confirm_radiology_time),
                                                 CONCAT(accept_date, ' ', accept_time),
                                                 CONCAT(report_date, ' ', report_time)
                                             ) >= COALESCE(order_datetime, CONCAT(request_date, ' ', request_time))
                                        THEN TIMESTAMPDIFF(
                                            SECOND,
                                            COALESCE(order_datetime, CONCAT(request_date, ' ', request_time)),
                                            COALESCE(
                                                CONCAT(confirm_radiology_date, ' ', confirm_radiology_time),
                                                CONCAT(accept_date, ' ', accept_time),
                                                CONCAT(report_date, ' ', report_time)
                                            )
                                        ) / 60.0
                                    END
                                ) AS xray_wait_min
                            FROM xray_report
                            WHERE request_date = ?
                              AND vn IS NOT NULL
                              AND vn <> ''
                            GROUP BY vn
                        ) x ON x.vn = o.vn
                        WHERE o.vstdate = ?
                          AND er.vn IS NULL
                          {$depSql}
                          {$erDepSql}
                          AND NOT EXISTS (
                              SELECT 1 FROM doctor_operation hd
                              WHERE hd.vn = o.vn AND hd.icd9 IN ('3995', '39.95')
                          )
                    ) base
                ) final_cases
                {$outerWhereSql}
                ORDER BY total_min DESC, vsttime ASC
                LIMIT 500
            ", $bindings);

            $formatted = array_map(function ($r) {
                $total = $r->total_min !== null ? (float) $r->total_min : null;
                return [
                    'vn' => (string) $r->vn,
                    'hn' => (string) $r->hn,
                    'vsttime' => $r->vsttime ? substr((string) $r->vsttime, 0, 5) : '-',
                    'depcode' => (string) $r->depcode,
                    'department' => trim((string) $r->department),
                    'fullname' => trim((string) $r->fullname),
                    'pttype_name' => (string) $r->pttype_name,
                    'is_new_patient' => (bool) $r->is_new_patient,
                    'wait_screen_min' => $r->wait_screen_min !== null ? (float) $r->wait_screen_min : null,
                    'wait_doctor_min' => $r->wait_doctor_min !== null ? (float) $r->wait_doctor_min : null,
                    'wait_rx_min' => $r->wait_rx_min !== null ? (float) $r->wait_rx_min : null,
                    'wait_lab_min' => $r->wait_lab_min !== null ? (float) $r->wait_lab_min : null,
                    'wait_xray_min' => $r->wait_xray_min !== null ? (float) $r->wait_xray_min : null,
                    'total_min' => $total,
                    'within_2h' => $total !== null ? ($total <= 120.0) : null,
                ];
            }, $rows);

            return response()->json([
                'success' => true,
                'date' => $selectedDate,
                'date_thai' => DateThai($selectedDate),
                'depcode' => $depcode,
                'count' => count($formatted),
                'cases' => $formatted,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถดึงรายการรายเคสได้: ' . $e->getMessage(),
            ], 500);
        }
    }
}
