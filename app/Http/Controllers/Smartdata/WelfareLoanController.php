<?php

namespace App\Http\Controllers\Smartdata;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WelfareAccount;
use App\Models\WelfareCategory;
use App\Models\WelfareLoan;
use App\Models\WelfareLoanInstallment;
use App\Models\WelfareOfficer;
use App\Models\WelfareSetting;
use App\Models\WelfareTransaction;
use App\Services\WelfareNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WelfareLoanController extends Controller
{
    public function __construct(private WelfareNotificationService $notifier)
    {
    }

    /**
     * หน้าจัดการยืม-คืนทั้งหมด (สำหรับผู้รับผิดชอบเงินสวัสดิการ)
     */
    public function index(Request $request)
    {
        WelfareCategory::ensureDefaults();
        WelfareAccount::ensureBothDefaultAccounts();

        $dates = WelfareController::resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $status_filter = $request->status ?? 'all';

        $baseQuery = WelfareLoan::query()->whereBetween('loan_date', [$start_date, $end_date]);
        $query = (clone $baseQuery)->with([
            'account',
            'installmentRows',
            'transactions' => fn ($q) => $q->orderByDesc('tx_date')->orderByDesc('id'),
        ])
            ->orderByDesc('loan_date')
            ->orderByDesc('id');

        if ($status_filter === 'overdue') {
            $query->whereIn('status', [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL])
                ->where(function ($q) {
                    $q->whereHas('installmentRows', function ($iq) {
                        $iq->whereIn('status', [WelfareLoanInstallment::STATUS_PENDING, WelfareLoanInstallment::STATUS_PARTIAL])
                            ->where('due_date', '<', now()->toDateString());
                    })->orWhere(function ($lq) {
                        $lq->whereDoesntHave('installmentRows')
                            ->whereNotNull('due_date')
                            ->where('due_date', '<', now()->toDateString());
                    });
                });
        } elseif ($status_filter === 'active') {
            $query->whereIn('status', [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL]);
        } elseif ($status_filter !== 'all') {
            $query->where('status', $status_filter);
        }

        $loans = $query->get();

        $allInPeriod = (clone $baseQuery)->with('installmentRows')->get();
        $activeLoans = $allInPeriod->whereIn('status', [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL]);

        $stats = [
            'pending'           => $allInPeriod->where('status', WelfareLoan::STATUS_PENDING)->count(),
            'approved'          => $allInPeriod->where('status', WelfareLoan::STATUS_APPROVED)->count(),
            'active_count'      => $activeLoans->count(),
            'active_remaining'  => round($activeLoans->sum(fn (WelfareLoan $l) => $l->remainingBalance()), 2),
            'overdue'           => $activeLoans->filter(fn (WelfareLoan $l) => $l->isOverdue())->count(),
            'returned'          => $allInPeriod->where('status', WelfareLoan::STATUS_RETURNED)->count(),
            'rejected'          => $allInPeriod->where('status', WelfareLoan::STATUS_REJECTED)->count(),
        ];

        $accounts = WelfareAccount::active()
            ->whereIn('account_scope', [WelfareAccount::SCOPE_LOAN, WelfareAccount::SCOPE_CASH])
            ->orderByRaw("CASE WHEN account_scope = 'loan' THEN 0 ELSE 1 END")
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
        $settings = WelfareSetting::allMap();
        [$welfareNotifications, $unreadNotificationCount] = WelfareController::loadUserNotifications();

        return view('smartdata.welfare.loans', compact(
            'loans',
            'stats',
            'status_filter',
            'accounts',
            'settings',
            'start_date',
            'end_date',
            'budget_year',
            'budget_year_select',
            'welfareNotifications',
            'unreadNotificationCount'
        ));
    }

    /**
     * ค้นหารายชื่อเจ้าหน้าที่ รพ. แบบ AJAX (จาก backoffice.hrd_person + users)
     */
    public function searchStaff(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $results = [];
        $seenCids = [];

        // 1. ค้นหาจาก backoffice.hrd_person (รองรับค้นตั้งแต่ 1 ตัวอักษร หรือแสดงรายการแรกเมื่อยังไม่พิมพ์)
        try {
            if ($q === '') {
                $rows = DB::connection('backoffice')->select("
                    SELECT hr.HR_CID as cid,
                           TRIM(CONCAT(COALESCE(hrp.HR_PREFIX_NAME, ''), COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, ''))) as full_name,
                           COALESCE(hr.POSITION_IN_WORK, '') as position,
                           COALESCE(hrds.HR_DEPARTMENT_SUB_SUB_NAME, hrd.HR_DEPARTMENT_NAME, '') as department,
                           COALESCE(hr.HR_PHONE, '') as phone
                    FROM hrd_person hr
                    LEFT JOIN hrd_prefix hrp ON hrp.HR_PREFIX_ID = hr.HR_PREFIX_ID
                    LEFT JOIN hrd_department hrd ON hrd.HR_DEPARTMENT_ID = hr.HR_DEPARTMENT_ID
                    LEFT JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID = hr.HR_DEPARTMENT_SUB_SUB_ID
                    WHERE hr.HR_STATUS_ID = 1
                    ORDER BY hr.HR_FNAME, hr.HR_LNAME
                    LIMIT 20
                ");
            } else {
                $like = "%{$q}%";
                $rows = DB::connection('backoffice')->select("
                    SELECT hr.HR_CID as cid,
                           TRIM(CONCAT(COALESCE(hrp.HR_PREFIX_NAME, ''), COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, ''))) as full_name,
                           COALESCE(hr.POSITION_IN_WORK, '') as position,
                           COALESCE(hrds.HR_DEPARTMENT_SUB_SUB_NAME, hrd.HR_DEPARTMENT_NAME, '') as department,
                           COALESCE(hr.HR_PHONE, '') as phone
                    FROM hrd_person hr
                    LEFT JOIN hrd_prefix hrp ON hrp.HR_PREFIX_ID = hr.HR_PREFIX_ID
                    LEFT JOIN hrd_department hrd ON hrd.HR_DEPARTMENT_ID = hr.HR_DEPARTMENT_ID
                    LEFT JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID = hr.HR_DEPARTMENT_SUB_SUB_ID
                    WHERE hr.HR_STATUS_ID = 1
                      AND (
                          hr.HR_FNAME LIKE ?
                          OR hr.HR_LNAME LIKE ?
                          OR CONCAT(COALESCE(hrp.HR_PREFIX_NAME, ''), COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, '')) LIKE ?
                          OR CONCAT(COALESCE(hr.HR_FNAME, ''), ' ', COALESCE(hr.HR_LNAME, '')) LIKE ?
                          OR hr.HR_CID LIKE ?
                          OR hr.POSITION_IN_WORK LIKE ?
                          OR hrds.HR_DEPARTMENT_SUB_SUB_NAME LIKE ?
                          OR hrd.HR_DEPARTMENT_NAME LIKE ?
                      )
                    ORDER BY hr.HR_FNAME, hr.HR_LNAME
                    LIMIT 20
                ", [$like, $like, $like, $like, $like, $like, $like, $like]);
            }

            $cidsToLookup = array_values(array_filter(array_map(fn ($r) => trim((string) ($r->cid ?? '')), $rows)));
            $userMap = !empty($cidsToLookup)
                ? User::whereIn('username', $cidsToLookup)->pluck('id', 'username')->toArray()
                : [];

            foreach ($rows as $r) {
                $cid = trim((string) ($r->cid ?? ''));
                $results[] = [
                    'cid'        => $cid,
                    'user_id'    => ($cid !== '' && isset($userMap[$cid])) ? (int) $userMap[$cid] : null,
                    'name'       => trim((string) ($r->full_name ?? '')),
                    'position'   => trim((string) ($r->position ?? '')),
                    'department' => trim((string) ($r->department ?? '')),
                    'phone'      => trim((string) ($r->phone ?? '')),
                    'source'     => 'HRD',
                ];
                if ($cid !== '') {
                    $seenCids[$cid] = true;
                }
            }
        } catch (\Throwable $e) {
            // fallback to users table
        }

        // 2. เสริมจากตาราง users ใน SmartData
        $userQuery = User::where('active', 'Y');
        if ($q !== '') {
            $userQuery->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%");
            });
        }
        $users = $userQuery->orderBy('name')->limit(15)->get();

        foreach ($users as $u) {
            $cid = trim((string) $u->username);
            if ($cid !== '' && isset($seenCids[$cid])) {
                continue;
            }
            $results[] = [
                'cid'        => $cid,
                'user_id'    => $u->id,
                'name'       => $u->name,
                'position'   => '',
                'department' => '',
                'phone'      => '',
                'source'     => 'User',
            ];
        }

        return response()->json(array_slice($results, 0, 20));
    }

    /**
     * ผู้รับผิดชอบสร้างคำขอยืมเงินแทนเจ้าหน้าที่
     */
    public function store(Request $request)
    {
        $settings = WelfareSetting::allMap();
        $maxInst = max(1, (int) ($settings['max_installments'] ?? 12));

        $validated = $request->validate([
            'account_id'          => 'nullable|exists:welfare_accounts,id',
            'borrower_user_id'    => 'nullable|exists:users,id',
            'borrower_cid'        => 'nullable|string|max:20',
            'borrower_name'       => 'required|string|max:200',
            'borrower_position'   => 'nullable|string|max:200',
            'borrower_department' => 'nullable|string|max:200',
            'borrower_phone'      => 'nullable|string|max:30',
            'guarantor_name'      => 'nullable|string|max:200',
            'guarantor_position'  => 'nullable|string|max:200',
            'requested_amount'    => 'required|numeric|min:1',
            'installments'        => "nullable|integer|min:1|max:{$maxInst}",
            'loan_date'           => 'required|date',
            'due_date'            => 'nullable|date|after_or_equal:loan_date',
            'purpose'             => 'required|string|max:1000',
            'repayment_note'      => 'nullable|string|max:255',
            'note'                => 'nullable|string|max:1000',
        ]);

        $cid = trim((string) ($validated['borrower_cid'] ?? ''));
        $borrowerUserId = $validated['borrower_user_id'] ?? null;
        if (!$borrowerUserId && $cid !== '') {
            $borrowerUserId = User::where('username', $cid)->value('id');
        }

        $hasInterest = ($settings['enable_interest'] ?? '0') === '1';
        $interestType = $hasInterest ? ($settings['interest_type'] ?? 'flat_per_month') : 'none';
        $interestRate = $hasInterest ? (float) ($settings['default_interest_rate'] ?? 0) : 0.0;
        $installments = (int) ($validated['installments'] ?? ($settings['default_installments'] ?? 1));

        $calc = WelfareLoan::calculateInterest(
            (float) $validated['requested_amount'],
            $hasInterest,
            $interestType,
            $interestRate,
            $installments
        );

        $accountId = $validated['account_id'] ?? WelfareAccount::ensureDefaultAccount(WelfareAccount::SCOPE_LOAN)->id;

        $loan = WelfareLoan::create([
            'loan_no'             => WelfareLoan::generateLoanNo($validated['loan_date']),
            'account_id'          => $accountId,
            'borrower_user_id'    => $borrowerUserId,
            'borrower_cid'        => $cid !== '' ? $cid : null,
            'borrower_name'       => $validated['borrower_name'],
            'borrower_position'   => $validated['borrower_position'] ?? null,
            'borrower_department' => $validated['borrower_department'] ?? null,
            'borrower_phone'      => $validated['borrower_phone'] ?? null,
            'guarantor_name'      => $validated['guarantor_name'] ?? null,
            'guarantor_position'  => $validated['guarantor_position'] ?? null,
            'requested_amount'    => round((float) $validated['requested_amount'], 2),
            'approved_amount'     => null,
            'has_interest'        => $calc['has_interest'],
            'interest_type'       => $calc['interest_type'],
            'interest_rate'       => $calc['interest_rate'],
            'installments'        => $calc['installments'],
            'interest_amount'     => $calc['interest_amount'],
            'total_payable'       => $calc['total_payable'],
            'installment_amount'  => $calc['installment_amount'],
            'returned_amount'     => 0,
            'loan_date'           => $validated['loan_date'],
            'due_date'            => $validated['due_date'] ?? null,
            'purpose'             => $validated['purpose'],
            'repayment_note'      => $validated['repayment_note'] ?? null,
            'status'              => WelfareLoan::STATUS_PENDING,
            'requested_by_self'   => false,
            'created_by'          => auth()->id(),
            'note'                => $validated['note'] ?? null,
        ]);

        $this->notifier->notifyLoanRequested($loan, auth()->id());

        return redirect()->route('welfare.loans')->with('success', "สร้างคำขอยืม {$loan->loan_no} เรียบร้อยแล้ว สามารถพิมพ์ใบยืมให้ผู้ยืมและ ผอ. ลงนามได้ทันที");
    }

    /**
     * อนุมัติคำขอยืม (ระบุยอดอนุมัติจริง + งวด/ดอกเบี้ย และเลือกจ่ายเงินทันทีหรือรอจ่ายได้)
     */
    public function approve(Request $request, int $id)
    {
        $loan = WelfareLoan::findOrFail($id);

        if ($loan->status !== WelfareLoan::STATUS_PENDING) {
            return back()->with('error', 'รายการนี้ไม่อยู่ในสถานะรอพิจารณา');
        }

        $validated = $request->validate([
            'account_id'      => 'required|exists:welfare_accounts,id',
            'approved_amount' => 'required|numeric|min:1',
            'has_interest'    => 'nullable|boolean',
            'interest_type'   => 'nullable|in:none,flat_per_month,flat_per_year,flat_fixed',
            'interest_rate'   => 'nullable|numeric|min:0|max:100',
            'installments'    => 'required|integer|min:1|max:60',
            'first_due_date'  => 'nullable|date',
            'due_date'        => 'nullable|date',
            'disbursed_date'  => 'nullable|date',
            'disbursed_time'  => 'nullable|string|max:8',
            'disburse_now'    => 'nullable|boolean',
            'approval_note'   => 'nullable|string|max:1000',
            'ref_no'          => 'nullable|string|max:80',
        ]);

        $hasInterest = $request->boolean('has_interest');
        $interestType = $hasInterest ? ($validated['interest_type'] ?? 'flat_per_month') : 'none';
        $interestRate = $hasInterest ? (float) ($validated['interest_rate'] ?? 0) : 0.0;
        $installments = (int) $validated['installments'];
        $approvedAmount = round((float) $validated['approved_amount'], 2);
        $disburseNow = $request->boolean('disburse_now');
        $dueDay = (int) WelfareSetting::getValue('installment_due_day', 25);

        $calc = WelfareLoan::calculateInterest(
            $approvedAmount,
            $hasInterest,
            $interestType,
            $interestRate,
            $installments
        );

        DB::transaction(function () use ($loan, $validated, $approvedAmount, $calc, $disburseNow, $dueDay) {
            $disbursedDate = $disburseNow ? ($validated['disbursed_date'] ?? now()->toDateString()) : null;
            $firstDueDate = $validated['first_due_date']
                ?? $validated['due_date']
                ?? $loan->due_date?->format('Y-m-d')
                ?? WelfareLoan::suggestFirstDueDate($disbursedDate ?? now()->toDateString(), $dueDay);

            $loan->update([
                'account_id'         => $validated['account_id'],
                'approved_amount'    => $approvedAmount,
                'has_interest'       => $calc['has_interest'],
                'interest_type'      => $calc['interest_type'],
                'interest_rate'      => $calc['interest_rate'],
                'installments'       => $calc['installments'],
                'interest_amount'    => $calc['interest_amount'],
                'total_payable'      => $calc['total_payable'],
                'installment_amount' => $calc['installment_amount'],
                'first_due_date'     => $firstDueDate,
                'due_date'           => $validated['due_date'] ?? $firstDueDate,
                'status'             => $disburseNow ? WelfareLoan::STATUS_BORROWED : WelfareLoan::STATUS_APPROVED,
                'approved_by'        => auth()->id(),
                'approved_at'        => now(),
                'approval_note'      => $validated['approval_note'] ?? null,
                'disbursed_date'     => $disbursedDate,
                'disbursed_by'       => $disburseNow ? auth()->id() : null,
            ]);

            $loan->fresh()->generateInstallmentSchedule($firstDueDate, $dueDay);

            if ($disburseNow) {
                $this->createDisburseTransaction($loan->fresh(), $disbursedDate, $validated['ref_no'] ?? null, $validated['disbursed_time'] ?? null);
            }
        });

        $this->notifier->notifyLoanApproved($loan->fresh(), $disburseNow, auth()->id());

        $msg = $disburseNow
            ? "อนุมัติและจ่ายเงินยืม {$loan->loan_no} จำนวน " . number_format($approvedAmount, 2) . ' บาท พร้อมบันทึกลงสมุดบัญชีเรียบร้อยแล้ว'
            : "อนุมัติคำขอยืม {$loan->loan_no} จำนวน " . number_format($approvedAmount, 2) . ' บาท เรียบร้อยแล้ว (รอจ่ายเงิน)';

        return back()->with('success', $msg);
    }

    /**
     * จ่ายเงินสำหรับรายการที่อนุมัติไว้แล้ว (approved -> borrowed + ลงสมุดบัญชีอัตโนมัติ)
     */
    public function disburse(Request $request, int $id)
    {
        $loan = WelfareLoan::findOrFail($id);

        if ($loan->status !== WelfareLoan::STATUS_APPROVED) {
            return back()->with('error', 'สามารถจ่ายเงินได้เฉพาะรายการที่มีสถานะ "อนุมัติแล้ว (รอจ่าย)" เท่านั้น');
        }

        $validated = $request->validate([
            'account_id'     => 'required|exists:welfare_accounts,id',
            'disbursed_date' => 'required|date',
            'disbursed_time' => 'nullable|string|max:8',
            'due_date'       => 'nullable|date|after_or_equal:disbursed_date',
            'ref_no'         => 'nullable|string|max:80',
        ]);

        DB::transaction(function () use ($loan, $validated) {
            $loan->update([
                'account_id'     => $validated['account_id'],
                'disbursed_date' => $validated['disbursed_date'],
                'due_date'       => $validated['due_date'] ?? $loan->due_date,
                'status'         => WelfareLoan::STATUS_BORROWED,
                'disbursed_by'   => auth()->id(),
            ]);

            $this->createDisburseTransaction($loan->fresh(), $validated['disbursed_date'], $validated['ref_no'] ?? null, $validated['disbursed_time'] ?? null);
        });

        $this->notifier->notifyLoanDisbursed($loan->fresh(), auth()->id());

        return back()->with('success', "จ่ายเงินยืม {$loan->loan_no} และบันทึกรายจ่ายลงสมุดบัญชีเรียบร้อยแล้ว");
    }

    /**
     * ไม่อนุมัติคำขอยืม
     */
    public function reject(Request $request, int $id)
    {
        $loan = WelfareLoan::findOrFail($id);

        if (!in_array($loan->status, [WelfareLoan::STATUS_PENDING, WelfareLoan::STATUS_APPROVED], true)) {
            return back()->with('error', 'ไม่สามารถปฏิเสธรายการที่จ่ายเงินหรือปิดสัญญาแล้วได้');
        }

        $validated = $request->validate([
            'approval_note' => 'required|string|max:1000',
        ]);

        $loan->update([
            'status'        => WelfareLoan::STATUS_REJECTED,
            'approved_by'   => auth()->id(),
            'approved_at'   => now(),
            'approval_note' => $validated['approval_note'],
        ]);

        $this->notifier->notifyLoanRejected($loan->fresh(), auth()->id());

        return back()->with('success', "บันทึกไม่อนุมัติคำขอยืม {$loan->loan_no} และแจ้งผู้ยืมเรียบร้อยแล้ว");
    }

    /**
     * บันทึกรับคืนเงินยืม (คืนเต็มจำนวนหรือทยอยคืนเป็นงวด + ลงสมุดบัญชีรายรับอัตโนมัติ)
     */
    public function repay(Request $request, int $id)
    {
        $loan = WelfareLoan::findOrFail($id);

        if (!in_array($loan->status, [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL], true)) {
            return back()->with('error', 'รายการนี้ไม่อยู่ในสถานะกำลังยืม');
        }

        $remaining = $loan->remainingBalance();
        if ($remaining <= 0) {
            return back()->with('error', 'รายการนี้มียอดคืนครบถ้วนแล้ว');
        }

        $validated = $request->validate([
            'account_id'  => 'required|exists:welfare_accounts,id',
            'paid_amount' => 'required|numeric|min:0.01',
            'tx_date'     => 'required|date',
            'tx_time'     => 'nullable|string|max:8',
            'ref_no'      => 'nullable|string|max:80',
            'note'        => 'nullable|string|max:1000',
        ]);

        $paidAmount = round((float) $validated['paid_amount'], 2);
        if ($paidAmount > $remaining + 0.01) {
            return back()->with('error', 'จำนวนเงินที่รับคืน (' . number_format($paidAmount, 2) . ' บาท) มากกว่ายอดคงเหลือค้างชำระ (' . number_format($remaining, 2) . ' บาท)');
        }

        // Clamp rounding epsilon
        if ($paidAmount > $remaining) {
            $paidAmount = $remaining;
        }

        $fullyReturned = false;
        $coveredInstallments = [];

        DB::transaction(function () use ($loan, $validated, $paidAmount, &$fullyReturned, &$coveredInstallments) {
            $repayCategory = WelfareCategory::getSystemCategory(WelfareCategory::CODE_LOAN_REPAYMENT);
            $unpaidRows = $loan->installmentRows()
                ->whereIn('status', [WelfareLoanInstallment::STATUS_PENDING, WelfareLoanInstallment::STATUS_PARTIAL])
                ->orderBy('installment_no')
                ->get();

            $principalPart = 0.0;
            $interestPart = 0.0;
            $firstInstallmentNo = null;

            if ($unpaidRows->isNotEmpty()) {
                $left = $paidAmount;
                foreach ($unpaidRows as $row) {
                    if ($left <= 0.005) {
                        break;
                    }
                    $rowRemain = $row->remainingAmount();
                    if ($rowRemain <= 0) {
                        continue;
                    }

                    $apply = min($left, $rowRemain);
                    $ratio = (float) $row->total_due > 0 ? ($apply / (float) $row->total_due) : 1.0;
                    $intShare = round((float) $row->interest_due * $ratio, 2);
                    $prinShare = round($apply - $intShare, 2);

                    $principalPart = round($principalPart + $prinShare, 2);
                    $interestPart = round($interestPart + $intShare, 2);

                    $newPaid = round((float) $row->paid_amount + $apply, 2);
                    $isRowDone = ((float) $row->total_due - $newPaid) <= 0.005;

                    $row->update([
                        'paid_amount' => $isRowDone ? (float) $row->total_due : $newPaid,
                        'status'      => $isRowDone ? WelfareLoanInstallment::STATUS_PAID : WelfareLoanInstallment::STATUS_PARTIAL,
                        'paid_date'   => $isRowDone ? $validated['tx_date'] : $row->paid_date,
                    ]);

                    $coveredInstallments[] = $row->installment_no;
                    if ($firstInstallmentNo === null) {
                        $firstInstallmentNo = $row->installment_no;
                    }

                    $left = round($left - $apply, 2);
                }
            } else {
                $prevRepaymentsCount = $loan->transactions()->where('tx_type', 'income')->count();
                $firstInstallmentNo = $prevRepaymentsCount + 1;
                $totalPayable = $loan->effectiveTotalPayable();
                $interestPart = ($loan->has_interest && $totalPayable > 0)
                    ? round($paidAmount * ((float) $loan->interest_amount / $totalPayable), 2)
                    : 0.0;
                $principalPart = round($paidAmount - $interestPart, 2);
            }

            $instText = '';
            if (count($coveredInstallments) > 1) {
                $instText = ' งวดที่ ' . min($coveredInstallments) . '-' . max($coveredInstallments) . "/{$loan->installments} (จ่ายเกิน/โปะ)";
            } elseif (count($coveredInstallments) === 1 && $loan->installments > 1) {
                $instText = " งวดที่ {$coveredInstallments[0]}/{$loan->installments}";
            } elseif ($loan->installments > 1 && $firstInstallmentNo) {
                $instText = " งวดที่ {$firstInstallmentNo}/{$loan->installments}";
            }

            $title = "รับคืนเงินยืม {$loan->loan_no} ({$loan->borrower_name}){$instText}";

            WelfareTransaction::create([
                'account_id'       => $validated['account_id'],
                'category_id'      => $repayCategory?->id,
                'loan_id'          => $loan->id,
                'tx_date'          => $validated['tx_date'],
                'tx_time'          => WelfareController::normalizeTime($validated['tx_time'] ?? null),
                'tx_type'          => 'income',
                'amount'           => $paidAmount,
                'principal_amount' => $principalPart,
                'interest_part'    => $interestPart,
                'installment_no'   => $firstInstallmentNo,
                'title'            => $title,
                'ref_no'           => $validated['ref_no'] ?? $loan->loan_no,
                'note'             => $validated['note'] ?? null,
                'created_by'       => auth()->id(),
            ]);

            $totalPayable = $loan->effectiveTotalPayable();
            $newReturned = round((float) $loan->returned_amount + $paidAmount, 2);
            $newRemaining = max(0.0, round($totalPayable - $newReturned, 2));
            $fullyReturned = $newRemaining <= 0.005;

            $loan->update([
                'returned_amount' => $fullyReturned ? $totalPayable : $newReturned,
                'status'          => $fullyReturned ? WelfareLoan::STATUS_RETURNED : WelfareLoan::STATUS_PARTIAL,
                'returned_at'     => $fullyReturned ? now() : null,
            ]);
        });

        $this->notifier->notifyLoanRepayment($loan->fresh(), $paidAmount, $fullyReturned, auth()->id());

        $msg = $fullyReturned
            ? "รับคืนเงินยืม {$loan->loan_no} ครบถ้วนเรียบร้อยแล้ว และบันทึกเข้าสมุดบัญชีเงินยืมแล้ว"
            : "รับคืนเงินยืม {$loan->loan_no} จำนวน " . number_format($paidAmount, 2) . ' บาท'
                . (count($coveredInstallments) > 1 ? ' (จ่ายเกิน/ตัดทบงวดที่ ' . min($coveredInstallments) . '-' . max($coveredInstallments) . ' อัตโนมัติ)' : '')
                . ' และบันทึกเข้าสมุดบัญชีเงินยืมแล้ว';

        return back()->with('success', $msg);
    }

    /**
     * ปิดบัญชีเงินยืมทั้งหมด (รองรับส่วนลดดอกเบี้ยกรณีปิดบัญชีก่อนกำหนด)
     */
    public function closeAccount(Request $request, int $id)
    {
        $loan = WelfareLoan::with('installmentRows')->findOrFail($id);

        if (!in_array($loan->status, [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL], true)) {
            return back()->with('error', 'ปิดบัญชีได้เฉพาะรายการที่อยู่ในสถานะกำลังยืมหรือคืนบางส่วนเท่านั้น');
        }

        $remaining = $loan->remainingBalance();
        if ($remaining <= 0) {
            return back()->with('error', 'รายการนี้ปิดยอดเรียบร้อยแล้ว');
        }

        $validated = $request->validate([
            'account_id'        => 'required|exists:welfare_accounts,id',
            'tx_date'           => 'required|date',
            'tx_time'           => 'nullable|string|max:8',
            'interest_discount' => 'nullable|numeric|min:0',
            'ref_no'            => 'nullable|string|max:80',
            'note'              => 'nullable|string|max:1000',
        ]);

        $discount = round((float) ($validated['interest_discount'] ?? 0), 2);
        $maxDiscount = max(0.0, round((float) $loan->interest_amount - (float) $loan->interest_discount, 2));
        if ($discount > $maxDiscount + 0.01) {
            return back()->with('error', 'ส่วนลดดอกเบี้ยปิดบัญชีต้องไม่เกินดอกเบี้ยคงเหลือ (' . number_format($maxDiscount, 2) . ' บาท)');
        }
        $discount = min($discount, $maxDiscount);

        $netPayoff = max(0.0, round($remaining - $discount, 2));

        DB::transaction(function () use ($loan, $validated, $discount, $netPayoff) {
            $repayCategory = WelfareCategory::getSystemCategory(WelfareCategory::CODE_LOAN_REPAYMENT);

            if ($netPayoff > 0) {
                $discountText = $discount > 0 ? ' (ลดดอกเบี้ยปิดบัญชี ' . number_format($discount, 2) . ' บ.)' : '';
                WelfareTransaction::create([
                    'account_id'       => $validated['account_id'],
                    'category_id'      => $repayCategory?->id,
                    'loan_id'          => $loan->id,
                    'tx_date'          => $validated['tx_date'],
                    'tx_time'          => WelfareController::normalizeTime($validated['tx_time'] ?? null),
                    'tx_type'          => 'income',
                    'amount'           => $netPayoff,
                    'principal_amount' => $netPayoff,
                    'interest_part'    => 0,
                    'title'            => "ปิดบัญชีเงินยืม {$loan->loan_no} ({$loan->borrower_name}){$discountText}",
                    'ref_no'           => $validated['ref_no'] ?? $loan->loan_no,
                    'note'             => $validated['note'] ?? 'ปิดบัญชีเงินยืมทั้งหมด',
                    'created_by'       => auth()->id(),
                ]);
            }

            $loan->installmentRows()
                ->whereIn('status', [WelfareLoanInstallment::STATUS_PENDING, WelfareLoanInstallment::STATUS_PARTIAL])
                ->update([
                    'status'    => WelfareLoanInstallment::STATUS_CLOSED,
                    'paid_date' => $validated['tx_date'],
                    'note'      => 'ปิดบัญชีทั้งหมด',
                ]);

            $newDiscount = round((float) $loan->interest_discount + $discount, 2);
            $newReturned = round((float) $loan->returned_amount + $netPayoff, 2);

            $loan->update([
                'interest_discount' => $newDiscount,
                'returned_amount'   => $newReturned,
                'status'            => WelfareLoan::STATUS_RETURNED,
                'returned_at'       => now(),
                'closed_early'      => true,
            ]);
        });

        $this->notifier->notifyLoanClosed($loan->fresh(), $netPayoff, $discount, auth()->id());

        return back()->with('success', "ปิดบัญชีเงินยืม {$loan->loan_no} เรียบร้อยแล้ว รับชำระสุทธิ " . number_format($netPayoff, 2) . ' บาท และบันทึกลงสมุดบัญชีเงินยืมแล้ว');
    }

    /**
     * ยกเลิกรายการยืมโดยผู้รับผิดชอบ (ถ้ายังไม่เคยรับคืนจะคืนรายการบัญชีให้ด้วย)
     */
    public function cancel(Request $request, int $id)
    {
        $loan = WelfareLoan::findOrFail($id);

        if (in_array($loan->status, [WelfareLoan::STATUS_RETURNED, WelfareLoan::STATUS_CANCELLED, WelfareLoan::STATUS_REJECTED], true)) {
            return back()->with('error', 'รายการนี้ปิดสถานะไปแล้ว ไม่สามารถยกเลิกได้');
        }

        if ((float) $loan->returned_amount > 0) {
            return back()->with('error', 'รายการนี้มีการรับคืนเงินแล้ว ไม่สามารถยกเลิกได้');
        }

        $validated = $request->validate([
            'cancelled_reason' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($loan, $validated) {
            // Remove linked disbursement transaction if loan had been disbursed with zero repayments
            if ($loan->status === WelfareLoan::STATUS_BORROWED) {
                $loan->transactions()->where('tx_type', 'expense')->delete();
            }

            $loan->update([
                'status'           => WelfareLoan::STATUS_CANCELLED,
                'cancelled_by'     => auth()->id(),
                'cancelled_at'     => now(),
                'cancelled_reason' => $validated['cancelled_reason'],
            ]);
        });

        $this->notifier->notifyLoanCancelled($loan->fresh(), false, auth()->id());

        return back()->with('success', "ยกเลิกรายการยืม {$loan->loan_no} เรียบร้อยแล้ว");
    }

    /**
     * กดส่งแจ้งเตือนด้วยมือ (ในโมดูล + MOPH Alert)
     */
    public function sendReminder(int $id)
    {
        $loan = WelfareLoan::findOrFail($id);
        $eventType = $loan->isOverdue() ? 'loan_overdue' : 'manual_remind';

        $this->notifier->notifyLoanDueReminder($loan, $eventType, false, auth()->id());

        return back()->with('success', "ส่งแจ้งเตือนติดตามสถานะรายการ {$loan->loan_no} ไปยังผู้ยืมเรียบร้อยแล้ว");
    }

    /**
     * หน้า "ยืมเงินของฉัน" (สำหรับเจ้าหน้าที่ที่มีสิทธิ์ welfare.my_loans)
     */
    public function myLoans()
    {
        WelfareAccount::ensureBothDefaultAccounts();
        $user = auth()->user();

        $loans = WelfareLoan::forBorrower($user)
            ->with([
                'account',
                'installmentRows',
                'transactions' => fn ($q) => $q->orderByDesc('tx_date')->orderByDesc('id'),
            ])
            ->orderByDesc('loan_date')
            ->orderByDesc('id')
            ->get();

        $activeLoans = $loans->whereIn('status', [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL]);
        $stats = [
            'pending'          => $loans->where('status', WelfareLoan::STATUS_PENDING)->count(),
            'approved'         => $loans->where('status', WelfareLoan::STATUS_APPROVED)->count(),
            'active_count'     => $activeLoans->count(),
            'active_remaining' => round($activeLoans->sum(fn (WelfareLoan $l) => $l->remainingBalance()), 2),
            'returned'         => $loans->where('status', WelfareLoan::STATUS_RETURNED)->count(),
        ];

        $staffProfile = self::resolveStaffProfile($user);
        $settings = WelfareSetting::allMap();
        [$welfareNotifications, $unreadNotificationCount] = WelfareController::loadUserNotifications();

        return view('smartdata.welfare.my_loans', compact(
            'loans',
            'stats',
            'staffProfile',
            'settings',
            'welfareNotifications',
            'unreadNotificationCount'
        ));
    }

    /**
     * เจ้าหน้าที่ยื่นคำขอยืมเงินสวัสดิการด้วยตนเอง
     */
    public function storeMyLoan(Request $request)
    {
        $user = auth()->user();
        $settings = WelfareSetting::allMap();
        $maxInst = max(1, (int) ($settings['max_installments'] ?? 12));

        $validated = $request->validate([
            'borrower_name'       => 'required|string|max:200',
            'borrower_position'   => 'nullable|string|max:200',
            'borrower_department' => 'nullable|string|max:200',
            'borrower_phone'      => 'nullable|string|max:30',
            'guarantor_name'      => 'nullable|string|max:200',
            'guarantor_position'  => 'nullable|string|max:200',
            'requested_amount'    => 'required|numeric|min:1',
            'installments'        => "nullable|integer|min:1|max:{$maxInst}",
            'due_date'            => 'nullable|date|after_or_equal:today',
            'purpose'             => 'required|string|max:1000',
            'repayment_note'      => 'nullable|string|max:255',
        ]);

        $hasInterest = ($settings['enable_interest'] ?? '0') === '1';
        $interestType = $hasInterest ? ($settings['interest_type'] ?? 'flat_per_month') : 'none';
        $interestRate = $hasInterest ? (float) ($settings['default_interest_rate'] ?? 0) : 0.0;
        $installments = (int) ($validated['installments'] ?? ($settings['default_installments'] ?? 1));

        $calc = WelfareLoan::calculateInterest(
            (float) $validated['requested_amount'],
            $hasInterest,
            $interestType,
            $interestRate,
            $installments
        );

        $defaultAccount = WelfareAccount::ensureDefaultAccount(WelfareAccount::SCOPE_LOAN);
        $cid = trim((string) $user->username);

        $loan = WelfareLoan::create([
            'loan_no'             => WelfareLoan::generateLoanNo(),
            'account_id'          => $defaultAccount->id,
            'borrower_user_id'    => $user->id,
            'borrower_cid'        => $cid !== '' ? $cid : null,
            'borrower_name'       => $validated['borrower_name'],
            'borrower_position'   => $validated['borrower_position'] ?? null,
            'borrower_department' => $validated['borrower_department'] ?? null,
            'borrower_phone'      => $validated['borrower_phone'] ?? null,
            'guarantor_name'      => $validated['guarantor_name'] ?? null,
            'guarantor_position'  => $validated['guarantor_position'] ?? null,
            'requested_amount'    => round((float) $validated['requested_amount'], 2),
            'approved_amount'     => null,
            'has_interest'        => $calc['has_interest'],
            'interest_type'       => $calc['interest_type'],
            'interest_rate'       => $calc['interest_rate'],
            'installments'        => $calc['installments'],
            'interest_amount'     => $calc['interest_amount'],
            'total_payable'       => $calc['total_payable'],
            'installment_amount'  => $calc['installment_amount'],
            'returned_amount'     => 0,
            'loan_date'           => now()->toDateString(),
            'due_date'            => $validated['due_date'] ?? null,
            'purpose'             => $validated['purpose'],
            'repayment_note'      => $validated['repayment_note'] ?? null,
            'status'              => WelfareLoan::STATUS_PENDING,
            'requested_by_self'   => true,
            'created_by'          => $user->id,
        ]);

        $this->notifier->notifyLoanRequested($loan, $user->id);

        return redirect()->route('welfare.my_loans')
            ->with('success', "ยื่นคำขอยืมเงินสวัสดิการ {$loan->loan_no} เรียบร้อยแล้ว กรุณาพิมพ์แบบฟอร์มใบยืมเพื่อลงนามและเสนอ ผอ. พิจารณา");
    }

    /**
     * เจ้าหน้าที่ยกเลิกคำขอยืมของตัวเอง (เฉพาะสถานะ pending)
     */
    public function cancelMyLoan(Request $request, int $id)
    {
        $loan = WelfareLoan::findOrFail($id);
        $user = auth()->user();

        if (!$loan->isOwnedBy($user)) {
            abort(403);
        }

        if ($loan->status !== WelfareLoan::STATUS_PENDING) {
            return back()->with('error', 'ยกเลิกด้วยตนเองได้เฉพาะคำขอที่อยู่ระหว่างรอพิจารณาเท่านั้น');
        }

        $reason = trim((string) $request->input('cancelled_reason', 'ผู้ยืมขอยกเลิกคำขอ'));

        $loan->update([
            'status'           => WelfareLoan::STATUS_CANCELLED,
            'cancelled_by'     => $user->id,
            'cancelled_at'     => now(),
            'cancelled_reason' => $reason !== '' ? $reason : 'ผู้ยืมขอยกเลิกคำขอ',
        ]);

        $this->notifier->notifyLoanCancelled($loan->fresh(), true, $user->id);

        return back()->with('success', "ยกเลิกคำขอยืม {$loan->loan_no} เรียบร้อยแล้ว");
    }

    /**
     * พิมพ์แบบฟอร์มใบยืมเงินสวัสดิการ (A4)
     */
    public function printForm(int $id)
    {
        $loan = WelfareLoan::with([
            'account',
            'installmentRows',
            'transactions' => fn ($q) => $q->orderBy('tx_date')->orderBy('id'),
        ])->findOrFail($id);

        $user = auth()->user();
        $canManageLoans = $user->canModule('welfare.loans', 'view');
        if (!$canManageLoans && !$loan->isOwnedBy($user)) {
            abort(403);
        }

        $settings = WelfareSetting::allMap();
        $primaryOfficer = WelfareOfficer::getPrimaryOfficer();

        $requestedBahtText = WelfareLoan::bahtText((float) $loan->requested_amount);
        $approvedBahtText = $loan->approved_amount !== null ? WelfareLoan::bahtText((float) $loan->approved_amount) : null;
        $payableBahtText = WelfareLoan::bahtText($loan->effectiveTotalPayable());

        return view('smartdata.welfare.print', compact(
            'loan',
            'settings',
            'primaryOfficer',
            'requestedBahtText',
            'approvedBahtText',
            'payableBahtText'
        ));
    }

    private function createDisburseTransaction(WelfareLoan $loan, string $txDate, ?string $refNo = null, ?string $txTime = null): void
    {
        $category = WelfareCategory::getSystemCategory(WelfareCategory::CODE_LOAN_DISBURSE);
        $amount = $loan->effectivePrincipal();

        WelfareTransaction::create([
            'account_id'       => $loan->account_id ?: WelfareAccount::ensureDefaultAccount(WelfareAccount::SCOPE_LOAN)->id,
            'category_id'      => $category?->id,
            'loan_id'          => $loan->id,
            'tx_date'          => $txDate,
            'tx_time'          => WelfareController::normalizeTime($txTime),
            'tx_type'          => 'expense',
            'amount'           => $amount,
            'principal_amount' => $amount,
            'interest_part'    => 0,
            'title'            => "จ่ายเงินยืมสวัสดิการ {$loan->loan_no} ({$loan->borrower_name})",
            'ref_no'           => $refNo ?: $loan->loan_no,
            'note'             => $loan->purpose,
            'created_by'       => auth()->id(),
        ]);
    }

    public static function resolveStaffProfile(User $user): array
    {
        $cid = trim((string) $user->username);
        $profile = [
            'cid'        => $cid,
            'name'       => $user->name,
            'position'   => '',
            'department' => '',
            'phone'      => '',
        ];

        if ($cid === '') {
            return $profile;
        }

        try {
            $row = DB::connection('backoffice')->selectOne("
                SELECT CONCAT(COALESCE(hrp.HR_PREFIX_NAME, ''), hr.HR_FNAME, ' ', hr.HR_LNAME) as full_name,
                       hr.POSITION_IN_WORK as position,
                       hrds.HR_DEPARTMENT_SUB_SUB_NAME as department,
                       hr.HR_PHONE as phone
                FROM hrd_person hr
                LEFT JOIN hrd_prefix hrp ON hrp.HR_PREFIX_ID = hr.HR_PREFIX_ID
                LEFT JOIN hrd_department_sub_sub hrds ON hrds.HR_DEPARTMENT_SUB_SUB_ID = hr.HR_DEPARTMENT_SUB_SUB_ID
                WHERE hr.HR_CID = ?
                LIMIT 1
            ", [$cid]);

            if ($row) {
                $profile['name'] = trim((string) ($row->full_name ?: $user->name));
                $profile['position'] = trim((string) ($row->position ?? ''));
                $profile['department'] = trim((string) ($row->department ?? ''));
                $profile['phone'] = trim((string) ($row->phone ?? ''));
            }
        } catch (\Throwable $e) {
            // fallback gracefully
        }

        return $profile;
    }
}
