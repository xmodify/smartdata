<?php

namespace App\Http\Controllers\MophAlert;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\MophAlert;
use App\Models\MophAlertDetail;
use App\Services\MophAlertService;

class HrdAlertController extends Controller
{
    public function index(Request $request)
    {
        // Permission check
        if (!auth()->user()->canModule('moph_alert.hrd', 'view')) {
            abort(403);
        }

        // Fetch Alert settings for SmartData to check if Moph Alert is active
        $mophAlert = MophAlert::where('name', 'SmartData')->first() 
            ?: MophAlert::where('active', 'Y')->first() 
            ?: MophAlert::find(1);

        // Handle Filters (Department)
        $dept_ids = $request->dept_ids ?: [];

        // Fetch Only Departments for Filter
        try {
            $depts = DB::connection('backoffice')->select('
                SELECT DISTINCT hrds.HR_DEPARTMENT_SUB_SUB_ID, hrds.HR_DEPARTMENT_SUB_SUB_NAME, hds.HR_DEPARTMENT_ID
                FROM hrd_person hr
                INNER JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID = hr.HR_DEPARTMENT_SUB_SUB_ID
                LEFT JOIN hrd_department_sub hds ON hds.HR_DEPARTMENT_SUB_ID = hrds.HR_DEPARTMENT_SUB_ID
                WHERE hr.HR_STATUS_ID = 1
                ORDER BY hds.HR_DEPARTMENT_ID, hrds.HR_DEPARTMENT_SUB_SUB_NAME
            ');
        } catch (\Exception $e) {
            $depts = [];
        }

        // Build Where Clause for Departments
        $where_dept = "";
        $dept_params = [];
        if (!empty($dept_ids)) {
            $placeholders = implode(',', array_fill(0, count($dept_ids), '?'));
            $where_dept = " AND hrds.HR_DEPARTMENT_SUB_SUB_ID IN ($placeholders) ";
            $dept_params = $dept_ids;
        }

        // Fetch active hospital staff from Backoffice
        try {
            $staffList = DB::connection('backoffice')->select('
                SELECT hr.HR_CID as cid, hrp.HR_PREFIX_NAME as prefix, hr.HR_FNAME as fname, hr.HR_LNAME as lname,
                hr.POSITION_IN_WORK as position, hrds.HR_DEPARTMENT_SUB_SUB_NAME as department
                FROM hrd_person hr
                LEFT JOIN hrd_prefix hrp ON hrp.HR_PREFIX_ID=hr.HR_PREFIX_ID
                LEFT JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID=hr.HR_DEPARTMENT_SUB_SUB_ID
                WHERE hr.HR_STATUS_ID = 1 ' . $where_dept . '
                ORDER BY hr.HR_FNAME, hr.HR_LNAME
            ', $dept_params);
        } catch (\Exception $e) {
            $staffList = [];
        }

        // Get selected department names for display
        $selected_dept_names = [];
        if (!empty($dept_ids)) {
            foreach ($depts as $dept) {
                if (in_array($dept->HR_DEPARTMENT_SUB_SUB_ID, $dept_ids)) {
                    $selected_dept_names[] = $dept->HR_DEPARTMENT_SUB_SUB_NAME;
                }
            }
        }

        return view('mophalert.hrd', compact('mophAlert', 'staffList', 'depts', 'dept_ids', 'selected_dept_names'));
    }

    public function history(Request $request)
    {
        if (!auth()->user()->canModule('moph_alert.history', 'view')) {
            abort(403);
        }

        $dates = $this->resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $mophAlert = MophAlert::where('name', 'SmartData')->first()
            ?: MophAlert::where('active', 'Y')->first()
            ?: MophAlert::find(1);

        $baseQuery = MophAlertDetail::query()
            ->whereBetween('created_at', [
                $start_date . ' 00:00:00',
                $end_date . ' 23:59:59',
            ]);

        $totalSent       = (clone $baseQuery)->count();
        $successCount    = (clone $baseQuery)->where('status', 'success')->count();
        $failedCount     = (clone $baseQuery)->where('status', '!=', 'success')->count();
        $totalRecipients = (int) (clone $baseQuery)->sum('recipient_count');

        $statusFilter = in_array($request->status, ['success', 'failed']) ? $request->status : '';

        $query = (clone $baseQuery)->with('user')->orderBy('created_at', 'desc');
        if ($statusFilter === 'success') {
            $query->where('status', 'success');
        } elseif ($statusFilter === 'failed') {
            $query->where('status', '!=', 'success');
        }

        $history = $query->get();

        return view('mophalert.history', compact(
            'mophAlert',
            'history',
            'start_date',
            'end_date',
            'budget_year',
            'budget_year_select',
            'totalSent',
            'successCount',
            'failedCount',
            'totalRecipients',
            'statusFilter'
        ));
    }

    private function resolveDateRange(Request $request): array
    {
        $curMonth = (int) date('m');
        $curYear = (int) date('Y');
        $calculatedYearNow = $curMonth >= 10 ? ($curYear + 544) : ($curYear + 543);

        try {
            $budget_year_select = DB::table('budget_year')
                ->select('LEAVE_YEAR_ID', 'LEAVE_YEAR_NAME')
                ->orderByDesc('LEAVE_YEAR_ID')
                ->limit(7)
                ->get();

            $budget_year_now = DB::table('budget_year')
                ->whereDate('DATE_END', '>=', date('Y-m-d'))
                ->whereDate('DATE_BEGIN', '<=', date('Y-m-d'))
                ->value('LEAVE_YEAR_ID') ?: $calculatedYearNow;
        } catch (\Throwable $e) {
            $budget_year_select = collect();
            $budget_year_now = $calculatedYearNow;
        }

        if ($budget_year_select->isEmpty()) {
            for ($i = 0; $i < 5; $i++) {
                $y = $calculatedYearNow - $i;
                $budget_year_select->push((object) [
                    'LEAVE_YEAR_ID' => (string) $y,
                    'LEAVE_YEAR_NAME' => 'ปีงบประมาณ ' . $y,
                ]);
            }
        }

        $budget_year = $request->budget_year ?: $budget_year_now;

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start_date = $request->start_date;
            $end_date = $request->end_date;

            try {
                $matched_year = DB::table('budget_year')
                    ->where('DATE_BEGIN', '<=', $start_date)
                    ->where('DATE_END', '>=', $start_date)
                    ->value('LEAVE_YEAR_ID');
            } catch (\Throwable $e) {
                $matched_year = null;
            }

            if ($matched_year) {
                $budget_year = $matched_year;
            } else {
                $ts = strtotime($start_date);
                if ($ts) {
                    $sm = (int) date('m', $ts);
                    $sy = (int) date('Y', $ts);
                    $budget_year = $sm >= 10 ? ($sy + 544) : ($sy + 543);
                }
            }
        } else {
            try {
                $year_data = DB::table('budget_year')
                    ->where('LEAVE_YEAR_ID', $budget_year)
                    ->first();
            } catch (\Throwable $e) {
                $year_data = null;
            }

            if ($year_data) {
                $start_date = $year_data->DATE_BEGIN;
                $end_date = $year_data->DATE_END;
            } else {
                $start_date = ((int) $budget_year - 544) . '-10-01';
                $end_date = ((int) $budget_year - 543) . '-09-30';
            }
        }

        if ($budget_year && $budget_year_select->where('LEAVE_YEAR_ID', (string) $budget_year)->isEmpty()) {
            $budget_year_select->prepend((object) [
                'LEAVE_YEAR_ID' => (string) $budget_year,
                'LEAVE_YEAR_NAME' => 'ปีงบประมาณ ' . $budget_year,
            ]);
        }

        return [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'budget_year' => $budget_year,
            'budget_year_select' => $budget_year_select,
        ];
    }

    public function send(Request $request)
    {
        if (!auth()->user()->canModule('moph_alert.hrd', 'create')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'cids'   => 'required|array',
            'cids.*' => 'required|string|max:20',
            'title'  => 'required|string|max:255',
            'html'   => 'required|string',
        ]);

        $cids = $request->cids;
        $title = $request->title;
        $html = $request->html;

        // Extract plain text from HTML to include in the Line chat bubble notification
        $plainDetail = trim(strip_tags($html));
        // Remove potential duplicate title/footer components from Javascript auto-formatting
        $plainDetail = preg_replace('/📣\s*.*?\n/u', '', $plainDetail);
        $plainDetail = preg_replace('/📢\s*.*?\n/u', '', $plainDetail);
        $plainDetail = str_replace('โรงพยาบาลหัวตะพาน', '', $plainDetail);
        // Replace newlines and multiple spaces with a single space to prevent manual line wrapping
        $plainDetail = str_replace(["\r", "\n"], " ", $plainDetail);
        $plainDetail = preg_replace('/\s+/', ' ', $plainDetail);
        $plainDetail = trim($plainDetail);

        // Combine into the requested format using non-breaking space (\u{00A0}) after colons
        // to prevent Line from wrapping text right after the colons.
        $nbsp = "\u{00A0}";
        $bubbleText = "📢" . $nbsp . "ประชาสัมพันธ์จาก รพ.หัวตะพาน\n\n📌" . $nbsp . "เรื่อง:" . $nbsp . trim($title);
        if (!empty($plainDetail)) {
            $bubbleText .= "\n📝" . $nbsp . "รายละเอียด:" . $nbsp . $plainDetail;
        }

        $activeAlert = MophAlert::where('name', 'SmartData')->where('active', 'Y')->first() 
            ?: MophAlert::where('active', 'Y')->first() 
            ?: MophAlert::find(1);
        $alertId = $activeAlert ? $activeAlert->id : 1;

        // Message text for MorProm App (strip any complex characters/formatting)
        $morpromText = trim($title);

        $result = MophAlertService::sendFreeForm($cids, $title, $morpromText, $html, $alertId, $bubbleText);

        // Save log to moph_alert_detail
        MophAlertDetail::create([
            'moph_alert_id' => $alertId,
            'user_id' => auth()->id(),
            'title' => $title,
            'message_text' => $bubbleText,
            'message_html' => $html,
            'recipient_count' => count($cids),
            'recipients' => $cids,
            'status' => $result ? 'success' : 'failed',
            'response_message' => $result ? 'Sent successfully' : 'Failed to call MOPH Alert API',
        ]);

        if ($result) {
            return response()->json([
                'success' => true, 
                'message' => 'ส่งแจ้งเตือนสำเร็จไปยังเจ้าหน้าที่จำนวน ' . count($cids) . ' คน!',
                'data' => $result
            ]);
        }

        return response()->json([
            'success' => false, 
            'message' => 'ส่งแจ้งเตือนล้มเหลว กรุณาตรวจสอบการตั้งค่า Moph Alert ในระบบหลังบ้าน'
        ]);
    }
}
