<?php

namespace App\Http\Controllers\Smartdata;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WelfareAccount;
use App\Models\WelfareCategory;
use App\Models\WelfareLoan;
use App\Models\WelfareLoanInstallment;
use App\Models\WelfareLoanQueue;
use App\Models\WelfareNotification;
use App\Models\WelfareOfficer;
use App\Models\WelfareSetting;
use App\Models\WelfareTransaction;
use App\Services\WelfareNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

        // เงินยืมต้องลงสมุดบัญชีเงินยืมเท่านั้น (กันรายการไปลงสมุดเงินสดแล้วยอดสมุดไม่ตรงหน้าสัญญา)
        $accounts = WelfareAccount::active()
            ->ofScope(WelfareAccount::SCOPE_LOAN)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
        $settings = WelfareSetting::allMap();
        $loanPlans = WelfareSetting::loanPlans(true);
        // บัญชีรับดอกเบี้ยเงินยืม (สมุดรับ-จ่าย / เงินสด) ค่าเริ่มต้น = สมุดรับ-จ่ายหลัก
        $interestAccounts = WelfareAccount::active()
            ->whereIn('account_scope', [WelfareAccount::SCOPE_GENERAL, WelfareAccount::SCOPE_CASH])
            ->orderByRaw("CASE WHEN account_scope = 'general' THEN 0 ELSE 1 END")
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
        [$welfareNotifications, $unreadNotificationCount] = WelfareController::loadUserNotifications();

        return view('smartdata.welfare.loans', compact(
            'loans',
            'stats',
            'status_filter',
            'accounts',
            'loanPlans',
            'interestAccounts',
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
     * ค้นหารายชื่อเจ้าหน้าที่ รพ. (ใช้มาตรฐานกลาง StaffSearchService)
     */
    public function searchStaff(Request $request)
    {
        return response()->json(
            \App\Services\StaffSearchService::search((string) $request->input('q', ''), 20)
        );
    }

    /**
     * ผู้รับผิดชอบสร้างคำขอยืมเงินแทนเจ้าหน้าที่
     */
    public function store(Request $request)
    {
        $plan = $this->applyLoanPlan($request, 'requested_amount');
        $settings = WelfareSetting::allMap();
        $maxInst = max(1, (int) ($settings['max_installments'] ?? 12));

        $validated = $request->validate([
            'account_id'          => ['nullable', Rule::exists('welfare_accounts', 'id')->where('account_scope', WelfareAccount::SCOPE_LOAN)],
            'borrower_user_id'    => 'nullable|exists:users,id',
            'borrower_cid'        => 'nullable|string|max:20',
            'borrower_name'       => 'required|string|max:200',
            'borrower_position'   => 'nullable|string|max:200',
            'borrower_department' => 'nullable|string|max:200',
            'borrower_phone'      => 'nullable|string|max:30',
            'guarantor_name'      => 'nullable|string|max:200',
            'guarantor_position'  => 'nullable|string|max:200',
            'requested_amount'    => 'required|numeric|min:1',
            'installments'        => $plan ? 'nullable|integer|min:1' : "nullable|integer|min:1|max:{$maxInst}",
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
        if ($plan) {
            $calc = self::planCalc($plan);
            $validated['repayment_note'] = ($validated['repayment_note'] ?? null) ?: $plan['name'];
        }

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

        // อนุมัติแล้วแต่ยังไม่จ่ายเงิน = แก้ไขเงื่อนไขอนุมัติได้ (ยอด/งวด/ดอกเบี้ย) ตารางงวดจะสร้างใหม่
        $isReapprove = $loan->status === WelfareLoan::STATUS_APPROVED;
        if ($loan->status !== WelfareLoan::STATUS_PENDING && !$isReapprove) {
            return back()->with('error', 'แก้ไขเงื่อนไขอนุมัติได้เฉพาะรายการที่รอพิจารณาหรืออนุมัติแล้วแต่ยังไม่จ่ายเงิน');
        }

        $plan = $this->applyLoanPlan($request, 'approved_amount');

        $validated = $request->validate([
            'account_id'      => ['required', Rule::exists('welfare_accounts', 'id')->where('account_scope', WelfareAccount::SCOPE_LOAN)],
            'approved_amount' => 'required|numeric|min:1',
            'has_interest'    => 'nullable|boolean',
            'interest_type'   => 'nullable|in:none,flat_per_month,flat_per_year,flat_fixed,' . WelfareLoan::INTEREST_FIXED_LAST . ',' . WelfareLoan::INTEREST_FIXED_EVEN,
            'interest_fixed_amount' => 'nullable|numeric|min:0',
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

        $calc = $plan ? self::planCalc($plan) : WelfareLoan::calculateInterest(
            $approvedAmount,
            $hasInterest,
            $interestType,
            $interestRate,
            $installments,
            (float) ($validated['interest_fixed_amount'] ?? 0)
        );
        if (!$plan && $hasInterest && WelfareLoan::isFixedAmountType($interestType) && (float) ($validated['interest_fixed_amount'] ?? 0) <= 0) {
            return back()->withInput()->with('error', 'กรุณาระบุจำนวนดอกเบี้ย (บาท) สำหรับดอกเบี้ยแบบชำระงวดสุดท้าย');
        }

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

        // แก้เงื่อนไขอนุมัติโดยยังไม่จ่ายเงิน ไม่ต้องแจ้งเตือนอนุมัติซ้ำ
        if (!$isReapprove || $disburseNow) {
            $this->notifier->notifyLoanApproved($loan->fresh(), $disburseNow, auth()->id());
        }

        if ($isReapprove && !$disburseNow) {
            return back()->with('success', "แก้ไขเงื่อนไขอนุมัติ {$loan->loan_no} เป็น " . number_format($approvedAmount, 2) . " บาท {$calc['installments']} งวด และสร้างตารางงวดใหม่เรียบร้อยแล้ว");
        }

        $msg = $disburseNow
            ? "อนุมัติและจ่ายเงินยืม {$loan->loan_no} จำนวน " . number_format($approvedAmount, 2) . ' บาท พร้อมบันทึกลงสมุดบัญชีเรียบร้อยแล้ว'
            : "อนุมัติคำขอยืม {$loan->loan_no} จำนวน " . number_format($approvedAmount, 2) . ' บาท เรียบร้อยแล้ว (รอจ่ายเงิน)';

        return back()->with('success', $msg);
    }

    /**
     * แก้ไขคำขอยืม (ผู้รับผิดชอบ) — ช่องที่แก้ได้ขึ้นกับสถานะ
     * - รอพิจารณา: แก้ได้ทุกช่องของคำขอ (ยอดขอยืม/จำนวนงวด/วันที่ คำนวณดอกเบี้ยใหม่)
     * - อนุมัติรอจ่าย: แก้ข้อมูลทั่วไป ส่วนยอด/งวด/ดอกเบี้ย ให้แก้ผ่านปุ่ม "แก้เงื่อนไขอนุมัติ"
     * - จ่ายเงินแล้ว (กำลังยืม/คืนบางส่วน/คืนครบ): แก้ได้เฉพาะข้อมูลทั่วไป ยอดเงินห้ามแก้
     */
    public function update(Request $request, int $id)
    {
        $loan = WelfareLoan::findOrFail($id);

        if (in_array($loan->status, [WelfareLoan::STATUS_REJECTED, WelfareLoan::STATUS_CANCELLED], true)) {
            return back()->with('error', 'รายการนี้ปิดสถานะไปแล้ว แก้ไขไม่ได้');
        }

        $rules = [
            'borrower_position'   => 'nullable|string|max:200',
            'borrower_department' => 'nullable|string|max:200',
            'borrower_phone'      => 'nullable|string|max:30',
            'guarantor_name'      => 'nullable|string|max:200',
            'guarantor_position'  => 'nullable|string|max:200',
            'purpose'             => 'required|string|max:1000',
            'repayment_note'      => 'nullable|string|max:255',
            'note'                => 'nullable|string|max:1000',
        ];
        $isPending = $loan->status === WelfareLoan::STATUS_PENDING;
        $plan = $isPending ? $this->applyLoanPlan($request, 'requested_amount') : null;
        if ($isPending) {
            $maxInst = max(1, (int) WelfareSetting::getValue('max_installments', 12));
            $rules += [
                'borrower_name'    => 'required|string|max:200',
                'requested_amount' => 'required|numeric|min:1',
                'installments'     => $plan ? 'required|integer|min:1' : "required|integer|min:1|max:{$maxInst}",
                'loan_date'        => 'required|date',
                'due_date'         => 'nullable|date|after_or_equal:loan_date',
            ];
        }
        $validated = $request->validate($rules);

        if ($isPending) {
            $calc = $plan ? self::planCalc($plan) : WelfareLoan::calculateInterest(
                (float) $validated['requested_amount'],
                (bool) $loan->has_interest,
                (string) $loan->interest_type,
                (float) $loan->interest_rate,
                (int) $validated['installments'],
                (float) $loan->interest_amount
            );
            $validated['requested_amount'] = round((float) $validated['requested_amount'], 2);
            $validated = array_merge($validated, \Illuminate\Support\Arr::only($calc, [
                'has_interest', 'interest_type', 'interest_rate', 'interest_amount', 'total_payable', 'installment_amount', 'installments',
            ]));
            $validated['due_date'] = $validated['due_date'] ?? null;
        }

        $loan->update($validated);

        return back()->with('success', "แก้ไขคำขอยืม {$loan->loan_no} เรียบร้อยแล้ว");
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
            'account_id'     => ['required', Rule::exists('welfare_accounts', 'id')->where('account_scope', WelfareAccount::SCOPE_LOAN)],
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
            'account_id'  => ['required', Rule::exists('welfare_accounts', 'id')->where('account_scope', WelfareAccount::SCOPE_LOAN)],
            'interest_account_id' => 'nullable|exists:welfare_accounts,id',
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

            // แยกลงบัญชี: เงินต้น -> สมุดเงินยืม, ดอกเบี้ย -> บัญชีที่เลือก (หมวดดอกเบี้ยเงินยืมสวัสดิการ)
            $this->recordRepaymentSplit($loan, $validated, $paidAmount, $interestPart, [
                'category_id'    => $repayCategory?->id,
                'installment_no' => $firstInstallmentNo,
                'title'          => "รับคืนเงินยืม {$loan->loan_no} ({$loan->borrower_name}){$instText}",
                'interest_title' => "รับดอกเบี้ยเงินยืม {$loan->loan_no} ({$loan->borrower_name}){$instText}",
                'note'           => $validated['note'] ?? null,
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

            if ($fullyReturned) {
                $this->transferAccruedInterest($loan->fresh(), $validated);
            }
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
            'account_id'        => ['required', Rule::exists('welfare_accounts', 'id')->where('account_scope', WelfareAccount::SCOPE_LOAN)],
            'interest_account_id' => 'nullable|exists:welfare_accounts,id',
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
                // ดอกเบี้ยคงเหลือ = ดอกเบี้ยทั้งสัญญา - ส่วนลด - ดอกเบี้ยที่รับไปแล้ว
                $interestPaid = (float) $loan->transactions()->where('tx_type', 'income')->sum('interest_part');
                $interestLeft = max(0.0, round((float) $loan->interest_amount - (float) $loan->interest_discount - $interestPaid - $discount, 2));
                $interestLeft = min($interestLeft, $netPayoff);

                $this->recordRepaymentSplit($loan, $validated, $netPayoff, $interestLeft, [
                    'category_id'    => $repayCategory?->id,
                    'installment_no' => null,
                    'title'          => "ปิดบัญชีเงินยืม {$loan->loan_no} ({$loan->borrower_name}){$discountText}",
                    'interest_title' => "ปิดบัญชีเงินยืม {$loan->loan_no} - ดอกเบี้ย ({$loan->borrower_name})",
                    'note'           => $validated['note'] ?? 'ปิดบัญชีเงินยืมทั้งหมด',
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

            $this->transferAccruedInterest($loan->fresh(), $validated);
        });

        $this->notifier->notifyLoanClosed($loan->fresh(), $netPayoff, $discount, auth()->id());

        return back()->with('success', "ปิดบัญชีเงินยืม {$loan->loan_no} เรียบร้อยแล้ว รับชำระสุทธิ " . number_format($netPayoff, 2) . ' บาท และบันทึกลงสมุดบัญชีเงินยืมแล้ว');
    }

    /**
     * บันทึกรับเงินจากผู้ยืมลงสมุดเงินยืม เป็น 1 รายการต่อการรับชำระ (ยอดเต็ม = เงินต้น + ดอกเบี้ย)
     * ส่วนดอกเบี้ยสะสมอยู่ในสมุดเงินยืมก่อน (เก็บใน interest_part) แล้วโอนไปบัญชีรับดอกเบี้ย
     * ครั้งเดียวเมื่อชำระครบ — ดู transferAccruedInterest()
     */
    private function recordRepaymentSplit(WelfareLoan $loan, array $validated, float $totalAmount, float $interestPart, array $meta): void
    {
        $interestPart = max(0.0, min(round($interestPart, 2), round($totalAmount, 2)));
        $principalPart = round($totalAmount - $interestPart, 2);
        $batch = 'RP-' . now()->format('ymdHis') . '-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6));

        WelfareTransaction::create([
            'loan_id'          => $loan->id,
            'account_id'       => $validated['account_id'],
            'category_id'      => $meta['category_id'],
            'tx_date'          => $validated['tx_date'],
            'tx_time'          => WelfareController::normalizeTime($validated['tx_time'] ?? null),
            'tx_type'          => 'income',
            'amount'           => round($totalAmount, 2),
            'principal_amount' => $principalPart,
            'interest_part'    => $interestPart,
            'installment_no'   => $meta['installment_no'],
            'repayment_batch'  => $batch,
            'title'            => $meta['title'],
            'ref_no'           => $validated['ref_no'] ?? $loan->loan_no,
            'note'             => $meta['note'],
            'created_by'       => auth()->id(),
        ]);
    }

    /**
     * ชำระครบแล้ว -> โอนดอกเบี้ยที่สะสมในสมุดเงินยืมไปบัญชีรับดอกเบี้ย (ค่าเริ่มต้น = สมุดรับ-จ่ายหลัก) เป็นรายการเดียว
     * รายการโอนไม่ผูก loan_id (ไม่ถูกนับเป็นยอดรับคืน) แต่ใช้ transfer_group ขึ้นต้น LINT-{loan_id}- เพื่ออ้างอิงใบยืม
     */
    private function transferAccruedInterest(WelfareLoan $loan, array $validated): void
    {
        $pending = $loan->interestPendingTransfer();
        if ($pending <= 0.005) {
            return;
        }

        $loanAccountId = (int) $validated['account_id'];
        $interestAccountId = (int) ($validated['interest_account_id']
            ?? WelfareAccount::ensureDefaultAccount(WelfareAccount::SCOPE_GENERAL)->id);
        if ($interestAccountId === $loanAccountId) {
            return; // บัญชีเดียวกัน ไม่ต้องโอน
        }

        $loanAccount = WelfareAccount::find($loanAccountId);
        $interestAccount = WelfareAccount::find($interestAccountId);
        $group = WelfareLoan::INTEREST_TRANSFER_PREFIX . $loan->id . '-' . now()->format('ymdHis');
        $common = [
            'tx_date'        => $validated['tx_date'],
            'tx_time'        => WelfareController::normalizeTime($validated['tx_time'] ?? null),
            'amount'         => $pending,
            'transfer_group' => $group,
            'ref_no'         => $loan->loan_no,
            'created_by'     => auth()->id(),
        ];

        WelfareTransaction::create($common + [
            'account_id'             => $loanAccountId,
            'category_id'            => WelfareCategory::getSystemCategory(WelfareCategory::CODE_TRANSFER_OUT)?->id,
            'counterpart_account_id' => $interestAccountId,
            'tx_type'                => 'expense',
            'title'                  => "โอนดอกเบี้ยเงินยืม {$loan->loan_no} ({$loan->borrower_name}) ไปยัง " . ($interestAccount?->account_name ?? ''),
        ]);
        WelfareTransaction::create($common + [
            'account_id'             => $interestAccountId,
            'category_id'            => WelfareCategory::getSystemCategory(WelfareCategory::CODE_LOAN_INTEREST)?->id,
            'counterpart_account_id' => $loanAccountId,
            'tx_type'                => 'income',
            'principal_amount'       => 0,
            'interest_part'          => $pending,
            'title'                  => "รับดอกเบี้ยเงินยืม {$loan->loan_no} ({$loan->borrower_name}) โอนจาก " . ($loanAccount?->account_name ?? ''),
        ]);
    }

    /**
     * ถ้าผู้ใช้เลือกแผนเงินยืม ให้ใช้ยอด/จำนวนงวดของแผนจาก server (ไม่เชื่อค่าที่ส่งมาจาก client)
     */
    private function applyLoanPlan(Request $request, string $amountField): ?array
    {
        $planId = trim((string) $request->input('loan_plan', ''));
        if ($planId === '') {
            // ตั้งค่า "บังคับเลือกแผนเงินยืม" -> ไม่อนุญาตกำหนดเอง
            if (WelfareSetting::getValue('require_loan_plan', '0') === '1' && !empty(WelfareSetting::loanPlans(true))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'loan_plan' => 'กรุณาเลือกแผนเงินยืม (ระบบตั้งค่าให้บังคับเลือกแผน)',
                ]);
            }

            return null;
        }

        $plan = WelfareSetting::findLoanPlan($planId);
        if ($plan === null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'loan_plan' => 'ไม่พบแผนเงินยืมที่เลือก หรือแผนถูกปิดใช้งานแล้ว',
            ]);
        }

        $request->merge([
            $amountField   => $plan['amount'],
            'installments' => $plan['installments'],
        ]);

        return $plan;
    }

    private static function planCalc(array $plan): array
    {
        return WelfareLoan::calculateInterest(
            (float) $plan['amount'],
            $plan['interest_amount'] > 0,
            ($plan['interest_timing'] ?? 'last') === 'even' ? WelfareLoan::INTEREST_FIXED_EVEN : WelfareLoan::INTEREST_FIXED_LAST,
            0.0,
            (int) $plan['installments'],
            (float) $plan['interest_amount']
        );
    }

    /**
     * ยกเลิกการรับคืนเงินยืมครั้งล่าสุด (กรณีบันทึกผิด) หรือยกเลิกการปิดบัญชี
     * - ลบรายการรับคืนในสมุดบัญชี (soft delete + เก็บประวัติ)
     * - คำนวณยอดคืนและสถานะงวดใหม่จากรายการรับคืนที่เหลืออยู่
     */
    public function undoLastRepayment(Request $request, int $id)
    {
        $loan = WelfareLoan::findOrFail($id);

        if (!in_array($loan->status, [WelfareLoan::STATUS_PARTIAL, WelfareLoan::STATUS_RETURNED], true)) {
            return back()->with('error', 'ยกเลิกการรับคืนได้เฉพาะรายการที่มีการรับคืนเงินแล้วเท่านั้น');
        }

        $validated = $request->validate([
            'undo_reason' => 'required|string|max:1000',
        ]);

        $incomeTxs = $loan->transactions()->where('tx_type', 'income')->orderBy('id')->get();
        $lastTx = $incomeTxs->last();
        $wasClosed = (bool) $loan->closed_early;

        // รับคืน 1 ครั้งอาจมี 2 รายการ (เงินต้น + ดอกเบี้ย) ที่ใช้ repayment_batch เดียวกัน
        $targetTxs = collect();
        if ($lastTx) {
            $targetTxs = $lastTx->repayment_batch
                ? $incomeTxs->where('repayment_batch', $lastTx->repayment_batch)->values()
                : collect([$lastTx]);
        }
        // ปิดบัญชีที่ส่วนลดครอบคลุมยอดทั้งหมดจะไม่มีรายการรับเงิน จึงหา "รายการปิดบัญชี" จากชื่อรายการ
        if ($wasClosed && !$targetTxs->contains(fn ($tx) => str_starts_with($tx->title, 'ปิดบัญชีเงินยืม'))) {
            $targetTxs = collect();
        }

        if (!$wasClosed && $targetTxs->isEmpty()) {
            return back()->with('error', 'ไม่พบรายการรับคืนเงินของใบยืมนี้');
        }

        $wasReturned = $loan->status === WelfareLoan::STATUS_RETURNED;

        DB::transaction(function () use ($loan, $incomeTxs, $targetTxs, $wasClosed, $wasReturned, $validated) {
            // ดอกเบี้ยถูกโอนตอนชำระครบ -> ยกเลิกการรับคืนแล้วต้องยกเลิกการโอนด้วย (ดอกเบี้ยกลับไปอยู่สมุดเงินยืม)
            if ($wasReturned) {
                WelfareTransaction::where('transfer_group', 'like', WelfareLoan::INTEREST_TRANSFER_PREFIX . $loan->id . '-%')
                    ->get()->each(function ($t) use ($validated) {
                        $t->note = trim(($t->note ? $t->note . ' | ' : '') . 'ยกเลิกการโอนดอกเบี้ย: ' . $validated['undo_reason']);
                        $t->saveQuietly();
                        $t->delete();
                    });
            }

            foreach ($targetTxs as $targetTx) {
                // เก็บเหตุผลไว้ในรายการก่อนลบ (ประวัติการลบจะบันทึกค่านี้ไว้)
                $targetTx->note = trim(($targetTx->note ? $targetTx->note . ' | ' : '') . 'ยกเลิกการรับคืน: ' . $validated['undo_reason']);
                $targetTx->saveQuietly();
                $targetTx->delete();
            }

            if ($wasClosed) {
                // ส่วนลดดอกเบี้ยมีที่มาจากการปิดบัญชีเท่านั้น จึงคืนค่าเป็น 0
                $loan->interest_discount = 0;
                $loan->closed_early = false;
            }

            $targetIds = $targetTxs->pluck('id')->all();
            $remainingTxs = $incomeTxs->reject(fn ($tx) => in_array($tx->id, $targetIds, true));
            $this->rebuildInstallmentProgress($loan, $remainingTxs);

            $returned = round((float) $remainingTxs->sum('amount'), 2);
            $loan->returned_amount = $returned;
            $fullyReturned = $returned > 0 && ($loan->effectiveTotalPayable() - $returned) <= 0.005;
            $loan->status = $returned <= 0
                ? WelfareLoan::STATUS_BORROWED
                : ($fullyReturned ? WelfareLoan::STATUS_RETURNED : WelfareLoan::STATUS_PARTIAL);
            $loan->returned_at = $fullyReturned ? $loan->returned_at : null;
            $loan->save();
        });

        $what = $wasClosed ? 'การปิดบัญชี' : 'การรับคืนเงิน ' . number_format((float) $targetTxs->sum('amount'), 2) . ' บาท';

        return back()->with('success', "ยกเลิก{$what} ของ {$loan->loan_no} เรียบร้อยแล้ว ยอดค้างชำระคงเหลือ " . number_format($loan->fresh()->remainingBalance(), 2) . ' บาท');
    }

    /**
     * รีเซ็ตตารางงวด แล้วไล่ตัดยอดจากรายการรับคืนที่เหลือตามลำดับ (ตรรกะเดียวกับ repay)
     */
    private function rebuildInstallmentProgress(WelfareLoan $loan, $repaymentTxs): void
    {
        $rows = $loan->installmentRows()->orderBy('installment_no')->get();
        if ($rows->isEmpty()) {
            return;
        }

        foreach ($rows as $row) {
            $row->paid_amount = 0;
            $row->status = WelfareLoanInstallment::STATUS_PENDING;
            $row->paid_date = null;
            if ($row->note === 'ปิดบัญชีทั้งหมด') {
                $row->note = null;
            }
        }

        foreach ($repaymentTxs as $tx) {
            $left = round((float) $tx->amount, 2);
            foreach ($rows as $row) {
                if ($left <= 0.005) {
                    break;
                }
                $rowRemain = $row->remainingAmount();
                if ($rowRemain <= 0) {
                    continue;
                }
                $apply = min($left, $rowRemain);
                $newPaid = round((float) $row->paid_amount + $apply, 2);
                $isRowDone = ((float) $row->total_due - $newPaid) <= 0.005;
                $row->paid_amount = $isRowDone ? (float) $row->total_due : $newPaid;
                $row->status = $isRowDone ? WelfareLoanInstallment::STATUS_PAID : WelfareLoanInstallment::STATUS_PARTIAL;
                if ($isRowDone) {
                    $row->paid_date = $tx->tx_date;
                }
                $left = round($left - $apply, 2);
            }
        }

        $rows->each->save();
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
                // ลบทีละรายการเพื่อให้ soft delete + บันทึกประวัติทำงาน
                $loan->transactions()->where('tx_type', 'expense')->get()->each->delete();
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
     * หน้า "ยืมเงินของฉัน" (เจ้าหน้าที่ทุกคนดูประวัติ/สถานะคิวได้ แต่ยื่นคำขอได้เฉพาะผู้ที่เปิดสิทธิ์ในคิว)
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
        $requireLoanQueue = ($settings['require_loan_queue'] ?? '1') === '1';
        $openQueue = WelfareLoanQueue::openSlotFor($user);
        $displayQueue = $openQueue ?? WelfareLoanQueue::displaySlotFor($user);
        $canSubmitLoan = !$requireLoanQueue || $openQueue !== null;
        $unreadQueueNotification = WelfareNotification::forUser($user)
            ->where('event_type', 'loan_queue_opened')
            ->unread()
            ->latest('id')
            ->first();

        [$welfareNotifications, $unreadNotificationCount] = WelfareController::loadUserNotifications();

        return view('smartdata.welfare.my_loans', compact(
            'loans',
            'stats',
            'staffProfile',
            'settings',
            'requireLoanQueue',
            'openQueue',
            'displayQueue',
            'canSubmitLoan',
            'unreadQueueNotification',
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
        $requireLoanQueue = ($settings['require_loan_queue'] ?? '1') === '1';
        $openQueue = WelfareLoanQueue::openSlotFor($user);

        if ($requireLoanQueue && !$openQueue) {
            abort(403, 'คุณยังไม่ได้รับเปิดสิทธิ์หรือยังไม่ถึงคิวขอยืมเงินสวัสดิการ กรุณาติดต่อผู้รับผิดชอบเงินสวัสดิการ');
        }

        $plan = $this->applyLoanPlan($request, 'requested_amount');
        $maxInst = max(1, (int) ($settings['max_installments'] ?? 12));

        $validated = $request->validate([
            'borrower_name'       => 'required|string|max:200',
            'borrower_position'   => 'nullable|string|max:200',
            'borrower_department' => 'nullable|string|max:200',
            'borrower_phone'      => 'nullable|string|max:30',
            'guarantor_name'      => 'nullable|string|max:200',
            'guarantor_position'  => 'nullable|string|max:200',
            'requested_amount'    => 'required|numeric|min:1',
            'installments'        => $plan ? 'nullable|integer|min:1' : "nullable|integer|min:1|max:{$maxInst}",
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
        if ($plan) {
            $calc = self::planCalc($plan);
            $validated['repayment_note'] = ($validated['repayment_note'] ?? null) ?: $plan['name'];
        }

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

        if ($openQueue) {
            $openQueue->update([
                'status'     => WelfareLoanQueue::STATUS_USED,
                'loan_id'    => $loan->id,
                'used_at'    => now(),
                'updated_by' => $user->id,
            ]);
        }

        WelfareNotification::forUser($user)
            ->where('event_type', 'loan_queue_opened')
            ->unread()
            ->update(['is_read' => true, 'read_at' => now()]);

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

        // คืนสิทธิ์คิวให้กลับเป็น "เปิดสิทธิ์ให้ยืม" หากคำขอนี้ใช้สิทธิ์จากคิว
        WelfareLoanQueue::where('loan_id', $loan->id)
            ->where('status', WelfareLoanQueue::STATUS_USED)
            ->update([
                'status'     => WelfareLoanQueue::STATUS_OPEN,
                'loan_id'    => null,
                'used_at'    => null,
                'updated_by' => $user->id,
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

    /**
     * พิมพ์รายชื่อหักเงินยืมประจำเดือน (ส่งการเงิน)
     * นับทุกสัญญาที่ยังค้างโดยไม่จำกัดปีงบประมาณ: งวดที่ครบกำหนดในเดือนที่เลือก + งวดค้างจากเดือนก่อน
     */
    public function printDue(Request $request)
    {
        $month = (string) $request->query('month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }
        $monthStart = $month . '-01';
        $monthEnd = \Carbon\Carbon::parse($monthStart)->endOfMonth()->toDateString();

        $loans = WelfareLoan::with('installmentRows')
            ->whereIn('status', [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL])
            ->orderBy('loan_date')
            ->orderBy('id')
            ->get();

        $people = [];
        foreach ($loans as $loan) {
            $current = 0.0;
            $arrears = 0.0;
            $installmentNos = [];

            // [วันครบกำหนด, ยอดค้าง, งวดที่] — สัญญาที่ไม่มีตารางงวดใช้กำหนดคืนของสัญญา
            $dues = $loan->installmentRows->isNotEmpty()
                ? $loan->installmentRows->map(fn (WelfareLoanInstallment $r) => [$r->due_date?->toDateString(), $r->remainingAmount(), $r->installment_no])->all()
                : [[$loan->due_date?->toDateString(), $loan->remainingBalance(), null]];

            foreach ($dues as [$dueDate, $amount, $no]) {
                if (!$dueDate || $dueDate > $monthEnd || $amount <= 0) {
                    continue;
                }
                if ($dueDate < $monthStart) {
                    $arrears += $amount;
                } else {
                    $current += $amount;
                }
                if ($no !== null) {
                    $installmentNos[] = $no;
                }
            }

            if (round($current + $arrears, 2) <= 0) {
                continue;
            }

            // cid ใช้จัดกลุ่มคนเดียวกันเท่านั้น ห้ามส่งออกไปหน้าพิมพ์
            $key = $loan->borrower_cid ?: ($loan->borrower_user_id ? 'u' . $loan->borrower_user_id : 'n' . $loan->borrower_name);
            $people[$key] ??= [
                'name'       => $loan->borrower_name,
                'department' => $loan->borrower_department ?: '-',
                'contracts'  => [],
                'current'    => 0.0,
                'arrears'    => 0.0,
            ];
            $people[$key]['contracts'][] = [
                'loan_no'     => $loan->loan_no,
                'installment' => $installmentNos ? implode(',', $installmentNos) . '/' . $loan->installmentRows->count() : '-',
                'current'     => round($current, 2),
                'arrears'     => round($arrears, 2),
            ];
            $people[$key]['current'] = round($people[$key]['current'] + $current, 2);
            $people[$key]['arrears'] = round($people[$key]['arrears'] + $arrears, 2);
        }

        // Collator เรียงภาษาไทยถูกต้อง (สระหน้า) ถ้าเครื่องไม่มี intl ใช้การเรียงปกติ
        $collator = class_exists(\Collator::class) ? new \Collator('th_TH') : null;
        $compare = fn (string $a, string $b) => $collator ? $collator->compare($a, $b) : strcmp($a, $b);
        $people = collect($people)
            ->sort(fn (array $a, array $b) => $compare($a['department'], $b['department']) ?: $compare($a['name'], $b['name']))
            ->values();

        // ตัวเลือกเดือน: ย้อนหลัง 3 เดือน ถึงล่วงหน้า 12 เดือน
        $monthLabel = fn (string $ym) => preg_replace('/^1 /', '', DateThai($ym . '-01'));
        $monthOptions = collect(range(-3, 12))
            ->map(fn (int $i) => now()->startOfMonth()->addMonths($i)->format('Y-m'))
            ->push($month)
            ->unique()
            ->sort()
            ->mapWithKeys(fn (string $ym) => [$ym => $monthLabel($ym)]);

        return view('smartdata.welfare.print_due', [
            'people'         => $people,
            'departments'    => $people->groupBy('department'),
            'month'          => $month,
            'monthLabel'     => $monthLabel($month),
            'monthOptions'   => $monthOptions,
            'totalCurrent'   => round($people->sum('current'), 2),
            'totalArrears'   => round($people->sum('arrears'), 2),
            'settings'       => WelfareSetting::allMap(),
            'primaryOfficer' => WelfareOfficer::getPrimaryOfficer(),
        ]);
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
