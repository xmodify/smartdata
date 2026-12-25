<?php

namespace App\Http\Controllers\Smartdata;

use App\Http\Controllers\Controller;
use App\Models\WelfareAccount;
use App\Models\WelfareCategory;
use App\Models\WelfareClaim;
use App\Models\WelfareLoan;
use App\Models\WelfareNotification;
use App\Models\WelfareTransaction;
use App\Models\WelfareTransactionLog;
use App\Services\WelfareNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WelfareController extends Controller
{
    public function __construct(private WelfareNotificationService $notifier)
    {
    }
    /**
     * ระบบที่ 1: สมุดบัญชีรับ-จ่ายสวัสดิการ (account_scope = general)
     */
    public function index(Request $request)
    {
        WelfareCategory::ensureDefaults();
        WelfareAccount::ensureBothDefaultAccounts();

        $data = $this->buildPassbookData($request, WelfareAccount::SCOPE_GENERAL);

        $pendingClaimsCount = WelfareClaim::where('status', WelfareClaim::STATUS_PENDING)->count();
        $approvedClaimsCount = WelfareClaim::where('status', WelfareClaim::STATUS_APPROVED)->count();
        $periodPaidClaims = (float) WelfareClaim::where('status', WelfareClaim::STATUS_PAID)
            ->whereBetween('paid_date', [$data['start_date'], $data['end_date']])
            ->sum(DB::raw('COALESCE(approved_amount, requested_amount)'));

        $data['stats']['pending_claims'] = $pendingClaimsCount;
        $data['stats']['approved_claims'] = $approvedClaimsCount;
        $data['stats']['period_paid_claims'] = round($periodPaidClaims, 2);

        return view('smartdata.welfare.index', $data);
    }

    /**
     * ระบบที่ 2: สมุดบัญชีเงินยืมสวัสดิการ (account_scope = loan)
     */
    public function loanBook(Request $request)
    {
        WelfareCategory::ensureDefaults();
        WelfareAccount::ensureBothDefaultAccounts();

        $data = $this->buildPassbookData($request, WelfareAccount::SCOPE_LOAN);

        $activeLoans = WelfareLoan::whereIn('status', [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL])
            ->when($data['selectedAccountId'] > 0, fn ($q) => $q->where('account_id', $data['selectedAccountId']))
            ->get();

        $outstandingLoans = round($activeLoans->sum(fn (WelfareLoan $l) => $l->remainingBalance()), 2);
        $overdueLoanCount = $activeLoans->filter(fn (WelfareLoan $l) => $l->isOverdue())->count();
        $pendingLoanCount = WelfareLoan::where('status', WelfareLoan::STATUS_PENDING)->count();

        $data['stats']['outstanding_loans'] = $outstandingLoans;
        $data['stats']['active_loan_count'] = $activeLoans->count();
        $data['stats']['overdue_count'] = $overdueLoanCount;
        $data['stats']['pending_count'] = $pendingLoanCount;
        $data['stats']['fund_net_worth'] = round($data['stats']['book_balance'] + $outstandingLoans, 2);

        return view('smartdata.welfare.loan_book', $data);
    }

    /**
     * ระบบที่ 3: สมุดบัญชีเงินสดสวัสดิการ (account_scope = cash)
     */
    public function cashBook(Request $request)
    {
        WelfareCategory::ensureDefaults();
        WelfareAccount::ensureBothDefaultAccounts();

        $data = $this->buildPassbookData($request, WelfareAccount::SCOPE_CASH);

        $allAccounts = $data['allActiveAccounts'];
        $data['stats']['total_all_books'] = round($allAccounts->sum(fn (WelfareAccount $a) => $a->current_balance), 2);
        $data['stats']['transfer_in_period'] = round((float) $data['transactions']->whereNotNull('transfer_group')->where('tx_type', 'income')->sum('amount'), 2);
        $data['stats']['transfer_out_period'] = round((float) $data['transactions']->whereNotNull('transfer_group')->where('tx_type', 'expense')->sum('amount'), 2);

        return view('smartdata.welfare.cash_book', $data);
    }

    private function buildPassbookData(Request $request, string $scope): array
    {
        $defaultAccount = WelfareAccount::ensureDefaultAccount($scope);

        $dates = self::resolveDateRange($request);
        $start_date = $dates['start_date'];
        $end_date = $dates['end_date'];
        $budget_year = $dates['budget_year'];
        $budget_year_select = $dates['budget_year_select'];

        $accounts = WelfareAccount::active()->ofScope($scope)->orderByDesc('is_default')->orderBy('id')->get();
        $selectedAccountId = $request->filled('account_id')
            ? (int) $request->account_id
            : ($accounts->count() === 1 ? $defaultAccount->id : 0);

        if ($selectedAccountId > 0 && !$accounts->contains('id', $selectedAccountId)) {
            $selectedAccountId = 0;
        }

        $txTypeFilter = in_array($request->tx_type, ['income', 'expense'], true) ? $request->tx_type : 'all';

        $targetAccountIds = $selectedAccountId > 0
            ? [$selectedAccountId]
            : $accounts->pluck('id')->all();

        $openingBase = (float) WelfareAccount::whereIn('id', $targetAccountIds)->sum('opening_balance');

        $priorIncome = (float) WelfareTransaction::whereIn('account_id', $targetAccountIds)
            ->where('tx_date', '<', $start_date)
            ->where('tx_type', 'income')
            ->sum('amount');

        $priorExpense = (float) WelfareTransaction::whereIn('account_id', $targetAccountIds)
            ->where('tx_date', '<', $start_date)
            ->where('tx_type', 'expense')
            ->sum('amount');

        $broughtForward = round($openingBase + $priorIncome - $priorExpense, 2);

        $periodAll = WelfareTransaction::with(['account', 'category', 'loan', 'claim', 'counterpartAccount', 'creator'])
            ->whereIn('account_id', $targetAccountIds)
            ->whereBetween('tx_date', [$start_date, $end_date])
            ->orderBy('tx_date')
            ->orderBy('tx_time')
            ->orderBy('id')
            ->get();

        $running = $broughtForward;
        $periodIncome = 0.0;
        $periodExpense = 0.0;

        foreach ($periodAll as $tx) {
            if ($tx->tx_type === 'income') {
                $running = round($running + (float) $tx->amount, 2);
                $periodIncome = round($periodIncome + (float) $tx->amount, 2);
            } else {
                $running = round($running - (float) $tx->amount, 2);
                $periodExpense = round($periodExpense + (float) $tx->amount, 2);
            }
            $tx->running_balance = $running;
        }

        $transactions = $periodAll
            ->when($txTypeFilter !== 'all', fn ($col) => $col->where('tx_type', $txTypeFilter))
            ->sortByDesc(fn ($tx) => $tx->tx_date->format('Y-m-d') . ' ' . ($tx->tx_time ?: '00:00:00') . '-' . str_pad((string) $tx->id, 10, '0', STR_PAD_LEFT))
            ->values();

        $allIncome = (float) WelfareTransaction::whereIn('account_id', $targetAccountIds)->where('tx_type', 'income')->sum('amount');
        $allExpense = (float) WelfareTransaction::whereIn('account_id', $targetAccountIds)->where('tx_type', 'expense')->sum('amount');
        $bookBalance = round($openingBase + $allIncome - $allExpense, 2);

        $stats = [
            'book_balance'    => $bookBalance,
            'brought_forward' => $broughtForward,
            'period_income'   => $periodIncome,
            'period_expense'  => $periodExpense,
            'period_net'      => round($periodIncome - $periodExpense, 2),
        ];

        $incomeCategories = WelfareCategory::active()->where('type', 'income')->orderBy('sort_order')->orderBy('name')->get();
        $expenseCategories = WelfareCategory::active()->where('type', 'expense')->orderBy('sort_order')->orderBy('name')->get();
        $allActiveAccounts = WelfareAccount::active()->orderBy('account_scope')->orderByDesc('is_default')->orderBy('id')->get();
        [$welfareNotifications, $unreadNotificationCount] = self::loadUserNotifications();

        return compact(
            'scope',
            'accounts',
            'allActiveAccounts',
            'selectedAccountId',
            'txTypeFilter',
            'transactions',
            'stats',
            'incomeCategories',
            'expenseCategories',
            'start_date',
            'end_date',
            'budget_year',
            'budget_year_select',
            'welfareNotifications',
            'unreadNotificationCount'
        );
    }

    /**
     * บันทึกรายรับ-รายจ่ายทั่วไปลงสมุดบัญชีรับ-จ่าย
     */
    public function storeTransaction(Request $request)
    {
        return $this->persistManualTransaction($request);
    }

    /**
     * บันทึกรายรับ-รายจ่ายทั่วไปลงสมุดบัญชีเงินยืม (เช่น เติมกองทุน/ดอกเบี้ยธนาคาร)
     */
    public function storeLoanBookTransaction(Request $request)
    {
        return $this->persistManualTransaction($request);
    }

    /**
     * บันทึกรายรับ-รายจ่ายลงสมุดบัญชีเงินสด
     */
    public function storeCashBookTransaction(Request $request)
    {
        return $this->persistManualTransaction($request);
    }

    /**
     * โอนเงินระหว่างบัญชี (เช่น บัญชีรับ-จ่าย <-> บัญชีเงินสด <-> บัญชีเงินยืม)
     * สร้างรายการจ่ายออก (บัญชีต้นทาง) และรับเข้า (บัญชีปลายทาง) คู่กันแบบ Atomic
     */
    public function storeTransfer(Request $request)
    {
        $user = auth()->user();
        $canCreateAnyBook = $user->canModule('welfare.index', 'create')
            || $user->canModule('welfare.loan_book', 'create')
            || $user->canModule('welfare.cash_book', 'create');

        if (!$canCreateAnyBook) {
            abort(403);
        }

        WelfareCategory::ensureDefaults();

        $validated = $request->validate([
            'from_account_id' => 'required|exists:welfare_accounts,id',
            'to_account_id'   => 'required|exists:welfare_accounts,id|different:from_account_id',
            'amount'          => 'required|numeric|min:0.01',
            'tx_date'         => 'required|date',
            'tx_time'         => 'nullable|string|max:8',
            'ref_no'          => 'nullable|string|max:80',
            'note'            => 'nullable|string|max:1000',
        ], [
            'to_account_id.different' => 'บัญชีต้นทางและบัญชีปลายทางต้องไม่เป็นบัญชีเดียวกัน',
        ]);

        $fromAccount = WelfareAccount::findOrFail($validated['from_account_id']);
        $toAccount = WelfareAccount::findOrFail($validated['to_account_id']);
        $amount = round((float) $validated['amount'], 2);
        $txTime = self::normalizeTime($validated['tx_time'] ?? null);
        $transferGroup = 'TRF-' . date('YmdHis') . '-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($fromAccount, $toAccount, $amount, $validated, $txTime, $transferGroup) {
            $catOut = WelfareCategory::getSystemCategory(WelfareCategory::CODE_TRANSFER_OUT);
            $catIn = WelfareCategory::getSystemCategory(WelfareCategory::CODE_TRANSFER_IN);
            $refNo = ($validated['ref_no'] ?? null) ?: $transferGroup;

            // 1. จ่ายออกจากบัญชีต้นทาง
            WelfareTransaction::create([
                'account_id'             => $fromAccount->id,
                'category_id'            => $catOut?->id,
                'transfer_group'         => $transferGroup,
                'counterpart_account_id' => $toAccount->id,
                'tx_date'                => $validated['tx_date'],
                'tx_time'                => $txTime,
                'tx_type'                => 'expense',
                'amount'                 => $amount,
                'title'                  => "โอนเงินไปยัง {$toAccount->account_name}",
                'ref_no'                 => $refNo,
                'note'                   => $validated['note'] ?? null,
                'created_by'             => auth()->id(),
            ]);

            // 2. รับเข้าบัญชีปลายทาง
            WelfareTransaction::create([
                'account_id'             => $toAccount->id,
                'category_id'            => $catIn?->id,
                'transfer_group'         => $transferGroup,
                'counterpart_account_id' => $fromAccount->id,
                'tx_date'                => $validated['tx_date'],
                'tx_time'                => $txTime,
                'tx_type'                => 'income',
                'amount'                 => $amount,
                'title'                  => "รับโอนเงินจาก {$fromAccount->account_name}",
                'ref_no'                 => $refNo,
                'note'                   => $validated['note'] ?? null,
                'created_by'             => auth()->id(),
            ]);
        });

        $this->notifier->notifyTransferRecorded(
            $fromAccount,
            $toAccount,
            $amount,
            $validated['tx_date'],
            $txTime,
            $transferGroup,
            $validated['note'] ?? null,
            auth()->id()
        );

        return back()->with('success', "โอนเงินจำนวน " . number_format($amount, 2) . " บาท จาก {$fromAccount->account_name} ไปยัง {$toAccount->account_name} เรียบร้อยแล้ว ({$transferGroup})");
    }

    /**
     * ยกเลิก/ลบคู่รายการโอนระหว่างบัญชี (ลบทั้งฝั่งต้นทางและปลายทางพร้อมกัน)
     */
    public function destroyTransfer(string $transferGroup)
    {
        $user = auth()->user();
        $canDeleteAnyBook = $user->canModule('welfare.index', 'delete')
            || $user->canModule('welfare.loan_book', 'delete')
            || $user->canModule('welfare.cash_book', 'delete');

        if (!$canDeleteAnyBook) {
            abort(403);
        }

        $deleted = DB::transaction(function () use ($transferGroup) {
            // ลบทีละรายการเพื่อให้ soft delete + บันทึกประวัติทำงาน
            $pair = WelfareTransaction::where('transfer_group', $transferGroup)->get();
            $pair->each->delete();

            return $pair->count();
        });

        if ($deleted === 0) {
            return back()->with('error', 'ไม่พบรายการโอนระหว่างบัญชีนี้');
        }

        return back()->with('success', "ลบคู่รายการโอนระหว่างบัญชี ({$transferGroup}) ทั้ง 2 ฝั่งเรียบร้อยแล้ว");
    }

    private function persistManualTransaction(Request $request)
    {
        $validated = $request->validate([
            'account_id'  => 'required|exists:welfare_accounts,id',
            'tx_type'     => 'required|in:income,expense',
            'category_id' => 'nullable|exists:welfare_categories,id',
            'tx_date'     => 'required|date',
            'tx_time'     => 'nullable|string|max:8',
            'amount'      => 'required|numeric|min:0.01',
            'title'       => 'required|string|max:255',
            'ref_no'      => 'nullable|string|max:80',
            'note'        => 'nullable|string|max:1000',
        ]);

        $tx = WelfareTransaction::create([
            'account_id'  => $validated['account_id'],
            'category_id' => $validated['category_id'] ?? null,
            'tx_type'     => $validated['tx_type'],
            'tx_date'     => $validated['tx_date'],
            'tx_time'     => self::normalizeTime($validated['tx_time'] ?? null),
            'amount'      => round((float) $validated['amount'], 2),
            'title'       => $validated['title'],
            'ref_no'      => $validated['ref_no'] ?? null,
            'note'        => $validated['note'] ?? null,
            'created_by'  => auth()->id(),
        ]);

        $this->notifier->notifyTransactionRecorded($tx, auth()->id());

        return back()->with('success', 'บันทึกรายการลงสมุดบัญชีเรียบร้อยแล้ว');
    }

    /**
     * แก้ไขรายการรับ-จ่ายทั่วไป
     */
    public function updateTransaction(Request $request, int $id)
    {
        $tx = WelfareTransaction::with('account')->findOrFail($id);

        $scopeSub = self::bookModuleKey($tx->account?->account_scope);
        if (!auth()->user()->canModule($scopeSub, 'edit')) {
            abort(403);
        }

        if ($tx->loan_id !== null || $tx->claim_id !== null || $tx->transfer_group !== null) {
            return back()->with('error', 'รายการนี้เชื่อมโยงกับใบยืม ใบเบิก หรือรายการโอนระหว่างบัญชี กรุณาจัดการผ่านเมนูที่เกี่ยวข้อง');
        }

        $validated = $request->validate([
            'account_id'  => 'required|exists:welfare_accounts,id',
            'tx_type'     => 'required|in:income,expense',
            'category_id' => 'nullable|exists:welfare_categories,id',
            'tx_date'     => 'required|date',
            'tx_time'     => 'nullable|string|max:8',
            'amount'      => 'required|numeric|min:0.01',
            'title'       => 'required|string|max:255',
            'ref_no'      => 'nullable|string|max:80',
            'note'        => 'nullable|string|max:1000',
        ]);

        // ย้ายรายการไปสมุดอื่นได้ (กรณีลงผิดสมุด) แต่ต้องมีสิทธิ์บันทึกในสมุดปลายทางด้วย
        $targetAccount = WelfareAccount::findOrFail($validated['account_id']);
        if ($targetAccount->account_scope !== $tx->account?->account_scope) {
            if (!auth()->user()->canModule(self::bookModuleKey($targetAccount->account_scope), 'create')) {
                return back()->with('error', 'คุณไม่มีสิทธิ์บันทึกรายการใน' . $targetAccount->scopeLabel() . ' จึงย้ายรายการไปสมุดนี้ไม่ได้');
            }
        }

        $tx->update([
            'account_id'  => $validated['account_id'],
            'category_id' => $validated['category_id'] ?? null,
            'tx_type'     => $validated['tx_type'],
            'tx_date'     => $validated['tx_date'],
            'tx_time'     => self::normalizeTime($validated['tx_time'] ?? $tx->tx_time),
            'amount'      => round((float) $validated['amount'], 2),
            'title'       => $validated['title'],
            'ref_no'      => $validated['ref_no'] ?? null,
            'note'        => $validated['note'] ?? null,
        ]);

        return back()->with('success', 'แก้ไขรายการบัญชีเรียบร้อยแล้ว');
    }

    /**
     * ลบรายการรับ-จ่ายทั่วไป
     */
    public function destroyTransaction(int $id)
    {
        $tx = WelfareTransaction::with('account')->findOrFail($id);

        $scopeSub = self::bookModuleKey($tx->account?->account_scope);
        if (!auth()->user()->canModule($scopeSub, 'delete')) {
            abort(403);
        }

        if ($tx->loan_id !== null || $tx->claim_id !== null || $tx->transfer_group !== null) {
            return back()->with('error', 'ไม่สามารถลบรายการที่เชื่อมกับใบยืม ใบเบิก หรือรายการโอนได้โดยตรง');
        }

        $tx->delete();

        return back()->with('success', 'ลบรายการบัญชีเรียบร้อยแล้ว');
    }

    /**
     * ประวัติการแก้ไข / ลบ / กู้คืน รายการในสมุดบัญชี (แสดงเฉพาะสมุดที่ผู้ใช้มีสิทธิ์ดู)
     */
    public function transactionLogs(Request $request)
    {
        $user = auth()->user();
        $visibleScopes = collect([WelfareAccount::SCOPE_GENERAL, WelfareAccount::SCOPE_LOAN, WelfareAccount::SCOPE_CASH])
            ->filter(fn ($scope) => $user->canModule(self::bookModuleKey($scope), 'view'))
            ->values();
        if ($visibleScopes->isEmpty()) {
            abort(403);
        }

        $scope = $request->input('scope');
        $scopes = $visibleScopes->contains($scope) ? collect([$scope]) : $visibleScopes;
        $action = in_array($request->input('action'), [WelfareTransactionLog::ACTION_UPDATE, WelfareTransactionLog::ACTION_DELETE, WelfareTransactionLog::ACTION_RESTORE], true)
            ? $request->input('action')
            : null;

        $logs = WelfareTransactionLog::with(['user', 'transaction.account'])
            ->whereHas('transaction', fn ($q) => $q->withTrashed()->whereHas('account', fn ($a) => $a->whereIn('account_scope', $scopes)))
            ->when($action, fn ($q) => $q->where('action', $action))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $accountNames = WelfareAccount::pluck('account_name', 'id');
        $categoryNames = WelfareCategory::pluck('name', 'id');
        [$welfareNotifications, $unreadNotificationCount] = self::loadUserNotifications();

        return view('smartdata.welfare.transaction_logs', compact(
            'logs',
            'visibleScopes',
            'scope',
            'action',
            'accountNames',
            'categoryNames',
            'welfareNotifications',
            'unreadNotificationCount'
        ));
    }

    /**
     * กู้คืนรายการที่ถูกลบ (เฉพาะรายการที่บันทึกเอง ส่วนรายการโอนจะกู้คืนทั้ง 2 ฝั่งพร้อมกัน)
     */
    public function restoreTransaction(int $id)
    {
        $tx = WelfareTransaction::onlyTrashed()->with('account')->findOrFail($id);

        if ($tx->loan_id !== null || $tx->claim_id !== null) {
            return back()->with('error', 'รายการนี้เชื่อมกับใบยืมหรือใบเบิก กู้คืนจากที่นี่ไม่ได้ กรุณาบันทึกใหม่ผ่านเมนูที่เกี่ยวข้อง');
        }

        $pair = $tx->transfer_group !== null
            ? WelfareTransaction::onlyTrashed()->with('account')->where('transfer_group', $tx->transfer_group)->get()
            : collect([$tx]);

        foreach ($pair as $item) {
            if (!auth()->user()->canModule(self::bookModuleKey($item->account?->account_scope), 'delete')) {
                abort(403);
            }
        }

        DB::transaction(fn () => $pair->each->restore());

        return back()->with('success', $pair->count() > 1
            ? "กู้คืนคู่รายการโอนระหว่างบัญชี ({$tx->transfer_group}) ทั้ง 2 ฝั่งเรียบร้อยแล้ว"
            : "กู้คืนรายการ \"{$tx->title}\" เรียบร้อยแล้ว");
    }

    /** สิทธิ์ (module key) ของสมุดบัญชีแต่ละประเภท */
    private static function bookModuleKey(?string $scope): string
    {
        return match ($scope) {
            WelfareAccount::SCOPE_LOAN => 'welfare.loan_book',
            WelfareAccount::SCOPE_CASH => 'welfare.cash_book',
            default                    => 'welfare.index',
        };
    }

    /**
     * อ่านแจ้งเตือน 1 รายการ
     */
    public function markNotificationRead(Request $request, int $id)
    {
        $notification = WelfareNotification::forUser(auth()->user())->findOrFail($id);
        if (!$notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    /**
     * อ่านแจ้งเตือนทั้งหมดของผู้ใช้ปัจจุบัน
     */
    public function markAllNotificationsRead(Request $request)
    {
        WelfareNotification::forUser(auth()->user())
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'ทำเครื่องหมายอ่านแจ้งเตือนทั้งหมดแล้ว');
    }

    public static function normalizeTime(?string $time): string
    {
        $raw = trim((string) $time);
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $raw)) {
            return $raw;
        }
        if (preg_match('/^\d{2}:\d{2}$/', $raw)) {
            return $raw . ':00';
        }

        return now()->format('H:i:s');
    }

    public static function loadUserNotifications(): array
    {
        $user = auth()->user();
        if (!$user) {
            return [collect(), 0];
        }

        $items = WelfareNotification::forUser($user)
            ->with(['loan', 'claim'])
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $unread = WelfareNotification::forUser($user)->unread()->count();

        return [$items, $unread];
    }

    public static function resolveDateRange(Request $request): array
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
                    'LEAVE_YEAR_ID'   => (string) $y,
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
                'LEAVE_YEAR_ID'   => (string) $budget_year,
                'LEAVE_YEAR_NAME' => 'ปีงบประมาณ ' . $budget_year,
            ]);
        }

        return [
            'start_date'         => $start_date,
            'end_date'           => $end_date,
            'budget_year'        => $budget_year,
            'budget_year_select' => $budget_year_select,
        ];
    }
}
