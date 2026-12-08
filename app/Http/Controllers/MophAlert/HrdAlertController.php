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

        // Handle Initial Filters (Department IDs from URL query if any)
        $dept_ids = array_values(array_filter(array_map('strval', (array) ($request->dept_ids ?: []))));

        // Fetch Active Departments with Staff Count for Filter
        try {
            $depts = DB::connection('backoffice')->select("
                SELECT hrds.HR_DEPARTMENT_SUB_SUB_ID,
                       hrds.HR_DEPARTMENT_SUB_SUB_NAME,
                       hds.HR_DEPARTMENT_ID,
                       COUNT(DISTINCT hr.ID) AS staff_count
                FROM hrd_person hr
                INNER JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID = hr.HR_DEPARTMENT_SUB_SUB_ID
                LEFT JOIN hrd_department_sub hds ON hds.HR_DEPARTMENT_SUB_ID = hrds.HR_DEPARTMENT_SUB_ID
                WHERE hr.HR_STATUS_ID = 1
                  AND hr.HR_CID IS NOT NULL
                  AND TRIM(hr.HR_CID) != ''
                GROUP BY hrds.HR_DEPARTMENT_SUB_SUB_ID, hrds.HR_DEPARTMENT_SUB_SUB_NAME, hds.HR_DEPARTMENT_ID
                ORDER BY hds.HR_DEPARTMENT_ID, hrds.HR_DEPARTMENT_SUB_SUB_NAME
            ");
        } catch (\Exception $e) {
            $depts = [];
        }

        // Fetch all active hospital staff from Backoffice (PDPA: do not SELECT HR_CID to display on web)
        try {
            $staffList = DB::connection('backoffice')->select("
                SELECT hr.ID as staff_id,
                       hrp.HR_PREFIX_NAME as prefix,
                       hr.HR_FNAME as fname,
                       hr.HR_LNAME as lname,
                       hr.POSITION_IN_WORK as position,
                       hr.HR_DEPARTMENT_SUB_SUB_ID as dept_id,
                       hrds.HR_DEPARTMENT_SUB_SUB_NAME as department
                FROM hrd_person hr
                LEFT JOIN hrd_prefix hrp ON hrp.HR_PREFIX_ID = hr.HR_PREFIX_ID
                LEFT JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID = hr.HR_DEPARTMENT_SUB_SUB_ID
                WHERE hr.HR_STATUS_ID = 1
                  AND hr.HR_CID IS NOT NULL
                  AND TRIM(hr.HR_CID) != ''
                ORDER BY hr.HR_FNAME, hr.HR_LNAME
            ");
        } catch (\Exception $e) {
            $staffList = [];
        }

        return view('mophalert.hrd', compact('mophAlert', 'staffList', 'depts', 'dept_ids'));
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
            'staff_ids'   => 'required_without:cids|array|min:1',
            'staff_ids.*' => 'integer',
            'cids'        => 'required_without:staff_ids|array|min:1',
            'cids.*'      => 'string|max:20',
            'title'       => 'required|string|max:255',
            'message'     => 'required_without:html|nullable|string',
            'html'        => 'required_without:message|nullable|string',
        ]);

        // Resolve CIDs server-side from backoffice.hrd_person (active staff only) so raw CIDs never touch the browser
        $cids = [];
        $recipientLog = [];

        if ($request->filled('staff_ids')) {
            $staffIds = array_values(array_unique(array_map('intval', (array) $request->staff_ids)));
            $placeholders = implode(',', array_fill(0, count($staffIds), '?'));
            try {
                $rows = DB::connection('backoffice')->select("
                    SELECT hr.ID as staff_id,
                           hr.HR_CID as cid,
                           TRIM(CONCAT(COALESCE(hrp.HR_PREFIX_NAME, ''), COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, ''))) as full_name
                    FROM hrd_person hr
                    LEFT JOIN hrd_prefix hrp ON hrp.HR_PREFIX_ID = hr.HR_PREFIX_ID
                    WHERE hr.HR_STATUS_ID = 1
                      AND hr.ID IN ({$placeholders})
                      AND hr.HR_CID IS NOT NULL
                      AND TRIM(hr.HR_CID) != ''
                ", $staffIds);

                foreach ($rows as $row) {
                    $cidVal = trim((string) $row->cid);
                    if ($cidVal !== '') {
                        $cids[] = $cidVal;
                        $recipientLog[] = trim((string) $row->full_name);
                    }
                }
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่สามารถดึงข้อมูลผู้รับจากระบบบุคลากรได้ กรุณาลองใหม่อีกครั้ง',
                ], 500);
            }
        } else {
            $cids = array_values(array_unique(array_filter(array_map(
                fn ($c) => trim((string) $c),
                (array) $request->cids
            ))));
            $recipientLog = ['จำนวน ' . count($cids) . ' คน'];
        }

        $cids = array_values(array_unique($cids));
        if (empty($cids)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลเลขบัตรประชาชนของเจ้าหน้าที่ที่เลือก กรุณาตรวจสอบข้อมูลบุคลากร',
            ], 422);
        }

        $title = trim((string) $request->title);

        if ($request->filled('message')) {
            // Preserve user's line breaks cleanly for both LINE OA and MorProm App
            $plainDetail = str_replace(["\r\n", "\r"], "\n", (string) $request->message);
            $plainDetail = preg_replace("/\n{3,}/", "\n\n", trim($plainDetail));

            $escapedTitle = e($title);
            $escapedBody = nl2br(e($plainDetail));
            $html = "<div style=\"font-family: 'Sarabun', sans-serif; padding: 16px; background-color: #ffffff; border-left: 5px solid #198754; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin: 8px 0; border-top: 1px solid #f0f0f0; border-right: 1px solid #f0f0f0; border-bottom: 1px solid #f0f0f0;\">"
                . "<div style=\"font-size: 16px; font-weight: bold; color: #198754; margin-bottom: 8px; border-bottom: 1px solid #f0f0f0; padding-bottom: 6px;\">📢 {$escapedTitle}</div>"
                . "<div style=\"font-size: 14px; color: #333333; line-height: 1.6; padding-top: 4px;\">{$escapedBody}</div>"
                . "<div style=\"margin-top: 16px; font-size: 11px; color: #888888; text-align: right; border-top: 1px dashed #eeeeee; padding-top: 8px;\">โรงพยาบาลหัวตะพาน</div>"
                . "</div>";
        } else {
            $html = (string) $request->html;
            $withBreaks = preg_replace('/<br\s*\/?>/i', "\n", $html);
            $withBreaks = preg_replace('/<\/(p|div)>/i', "\n", $withBreaks);
            $plainDetail = trim(html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $plainDetail = preg_replace("/\n{3,}/", "\n\n", $plainDetail);
        }

        // Build LINE chat bubble notification while preserving user line breaks
        $nbsp = "\u{00A0}";
        $bubbleText = "📢" . $nbsp . "ประชาสัมพันธ์จาก รพ.หัวตะพาน\n\n📌" . $nbsp . "เรื่อง:" . $nbsp . $title;
        if ($plainDetail !== '') {
            $bubbleText .= "\n📝" . $nbsp . "รายละเอียด:\n" . $plainDetail;
        }

        // Enforce LINE Messaging API limit (5,000 UTF-16 code units)
        $lineUtf16Length = (int) (strlen(mb_convert_encoding($bubbleText, 'UTF-16BE', 'UTF-8')) / 2);
        if ($lineUtf16Length > 5000) {
            return response()->json([
                'success' => false,
                'message' => "ข้อความรวมทั้งหมดยาวเกินกำหนดของ LINE ({$lineUtf16Length} / 5,000 ตัวอักษร) กรุณาย่อข้อความให้สั้นลง",
            ], 422);
        }

        $activeAlert = MophAlert::where('name', 'SmartData')->where('active', 'Y')->first()
            ?: MophAlert::where('active', 'Y')->first()
            ?: MophAlert::find(1);
        $alertId = $activeAlert ? $activeAlert->id : 1;

        // Message text for MorProm App
        $morpromText = $title;

        $result = MophAlertService::sendFreeForm($cids, $title, $morpromText, $html, $alertId, $bubbleText);

        $sentCount = is_array($result) && isset($result['sent_count'])
            ? (int) $result['sent_count']
            : ($result ? count($cids) : 0);
        $failedCount = is_array($result) && isset($result['failed_count'])
            ? (int) $result['failed_count']
            : ($result ? 0 : count($cids));
        $isFullSuccess = $result && $failedCount === 0;

        $responseMessage = $isFullSuccess
            ? 'Sent successfully'
            : ($sentCount > 0
                ? "Sent {$sentCount} succeeded, {$failedCount} failed"
                : 'Failed to call MOPH Alert API');

        // Save log to moph_alert_detail (PDPA: store staff names, not raw CIDs)
        MophAlertDetail::create([
            'moph_alert_id' => $alertId,
            'user_id' => auth()->id(),
            'title' => $title,
            'message_text' => $bubbleText,
            'message_html' => $html,
            'recipient_count' => $sentCount > 0 ? $sentCount : count($cids),
            'recipients' => $recipientLog,
            'status' => $isFullSuccess ? 'success' : 'failed',
            'response_message' => $responseMessage,
        ]);

        if ($result) {
            $msg = $failedCount > 0
                ? "ส่งแจ้งเตือนสำเร็จ {$sentCount} คน (ส่งไม่สำเร็จ {$failedCount} คน)"
                : "ส่งแจ้งเตือนสำเร็จไปยังเจ้าหน้าที่จำนวน {$sentCount} คน!";

            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $result
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'ส่งแจ้งเตือนล้มเหลว กรุณาตรวจสอบการตั้งค่า Moph Alert ในระบบหลังบ้าน'
        ]);
    }
}
