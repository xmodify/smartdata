<?php

namespace App\Http\Controllers\Smartdata;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WelfareAccount;
use App\Models\WelfareCategory;
use App\Models\WelfareClaim;
use App\Models\WelfareLoan;
use App\Models\WelfareOfficer;
use App\Models\WelfareSetting;
use App\Models\WelfareTransaction;
use App\Services\WelfareNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WelfareClaimController extends Controller
{
    public function __construct(private WelfareNotificationService $notifier)
    {
    }

    /**
     * จัดการคำขอเบิกสวัสดิการทั้งหมด (สำหรับผู้รับผิดชอบเงินสวัสดิการ)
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
        $type_filter = in_array($request->claim_type, [WelfareClaim::TYPE_OUTRIGHT, WelfareClaim::TYPE_REFUNDABLE], true) ? $request->claim_type : 'all';
        $return_filter = array_key_exists((string) $request->return_status, WelfareClaim::returnStatusLabels()) ? $request->return_status : 'all';

        $baseQuery = WelfareClaim::query()->whereBetween('claim_date', [$start_date, $end_date]);
        $query = (clone $baseQuery)->with(['account', 'category', 'transactions'])
            ->orderByDesc('claim_date')
            ->orderByDesc('id');

        if ($status_filter !== 'all') {
            $query->where('status', $status_filter);
        }
        if ($type_filter !== 'all') {
            $query->where('claim_type', $type_filter);
        }
        if ($return_filter !== 'all') {
            // สถานะการคืนเงินมีเฉพาะเบิกแบบต้องคืนที่จ่ายแล้ว
            $query->where('claim_type', WelfareClaim::TYPE_REFUNDABLE)->where('status', WelfareClaim::STATUS_PAID);
        }

        $claims = $query->get();
        if ($return_filter !== 'all') {
            $claims = $claims->filter(fn (WelfareClaim $c) => $c->returnStatus() === $return_filter)->values();
        }
        $allInPeriod = (clone $baseQuery)->get();
        $paidInPeriod = $allInPeriod->where('status', WelfareClaim::STATUS_PAID);
        $paidOutright = $paidInPeriod->filter(fn (WelfareClaim $c) => !$c->isRefundable());
        // ยอดค้างคืนนับทุกช่วงเวลา (ค้างจากปีก่อนก็ต้องตามคืน)
        $refundOutstanding = WelfareClaim::where('claim_type', WelfareClaim::TYPE_REFUNDABLE)
            ->where('status', WelfareClaim::STATUS_PAID)
            ->get()
            ->filter(fn (WelfareClaim $c) => $c->outstandingReturn() > 0.005);

        $stats = [
            'pending'    => $allInPeriod->where('status', WelfareClaim::STATUS_PENDING)->count(),
            'approved'   => $allInPeriod->where('status', WelfareClaim::STATUS_APPROVED)->count(),
            'paid_count' => $allInPeriod->where('status', WelfareClaim::STATUS_PAID)->count(),
            'paid_total' => round($allInPeriod->where('status', WelfareClaim::STATUS_PAID)->sum(fn (WelfareClaim $c) => $c->effectiveAmount()), 2),
            'rejected'   => $allInPeriod->where('status', WelfareClaim::STATUS_REJECTED)->count(),
            'outright_count'      => $paidOutright->count(),
            'outright_total'      => round($paidOutright->sum(fn (WelfareClaim $c) => $c->effectiveAmount()), 2),
            'refund_outstanding_count' => $refundOutstanding->count(),
            'refund_outstanding_total' => round($refundOutstanding->sum(fn (WelfareClaim $c) => $c->outstandingReturn()), 2),
        ];

        $accounts = WelfareAccount::active()
            ->whereIn('account_scope', [WelfareAccount::SCOPE_GENERAL, WelfareAccount::SCOPE_CASH])
            ->orderByRaw("CASE WHEN account_scope = 'general' THEN 0 ELSE 1 END")
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
        $claimCategories = WelfareCategory::active()
            ->where('type', 'expense')
            ->where(fn ($q) => $q->whereNull('system_code')->orWhere('system_code', WelfareCategory::CODE_CLAIM_DISBURSE))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        [$welfareNotifications, $unreadNotificationCount] = WelfareController::loadUserNotifications();

        return view('smartdata.welfare.claims', compact(
            'claims',
            'stats',
            'status_filter',
            'type_filter',
            'return_filter',
            'accounts',
            'claimCategories',
            'start_date',
            'end_date',
            'budget_year',
            'budget_year_select',
            'welfareNotifications',
            'unreadNotificationCount'
        ));
    }

    /**
     * ผู้รับผิดชอบสร้างคำขอเบิกแทนเจ้าหน้าที่
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_id'           => 'nullable|exists:welfare_accounts,id',
            'category_id'          => 'nullable|exists:welfare_categories,id',
            'requester_user_id'    => 'nullable|exists:users,id',
            'requester_cid'        => 'nullable|string|max:20',
            'requester_name'       => 'required|string|max:200',
            'requester_position'   => 'nullable|string|max:200',
            'requester_department' => 'nullable|string|max:200',
            'requester_phone'      => 'nullable|string|max:30',
            'requested_amount'     => 'required|numeric|min:1',
            'claim_date'           => 'required|date',
            'purpose'              => 'required|string|max:1000',
            'note'                 => 'nullable|string|max:1000',
        ]);

        $cid = trim((string) ($validated['requester_cid'] ?? ''));
        $requesterUserId = $validated['requester_user_id'] ?? null;
        if (!$requesterUserId && $cid !== '') {
            $requesterUserId = User::where('username', $cid)->value('id');
        }

        $accountId = $validated['account_id'] ?? WelfareAccount::ensureDefaultAccount(WelfareAccount::SCOPE_GENERAL)->id;

        $claim = WelfareClaim::create([
            'claim_no'             => WelfareClaim::generateClaimNo($validated['claim_date']),
            'account_id'           => $accountId,
            'category_id'          => $validated['category_id'] ?? null,
            'requester_user_id'    => $requesterUserId,
            'requester_cid'        => $cid !== '' ? $cid : null,
            'requester_name'       => $validated['requester_name'],
            'requester_position'   => $validated['requester_position'] ?? null,
            'requester_department' => $validated['requester_department'] ?? null,
            'requester_phone'      => $validated['requester_phone'] ?? null,
            'requested_amount'     => round((float) $validated['requested_amount'], 2),
            'approved_amount'      => null,
            'claim_date'           => $validated['claim_date'],
            'purpose'              => $validated['purpose'],
            'status'               => WelfareClaim::STATUS_PENDING,
            'requested_by_self'    => false,
            'created_by'           => auth()->id(),
            'note'                 => $validated['note'] ?? null,
        ]);

        $this->notifier->notifyClaimRequested($claim->load('category'), auth()->id());

        return redirect()->route('welfare.claims')->with('success', "สร้างคำขอเบิกสวัสดิการ {$claim->claim_no} เรียบร้อยแล้ว");
    }

    /**
     * อนุมัติคำขอเบิก (ระบุยอดอนุมัติจริง + เลือกจ่ายเงินลงสมุดบัญชีรับ-จ่ายทันทีได้)
     */
    public function approve(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);

        if ($claim->status !== WelfareClaim::STATUS_PENDING) {
            return back()->with('error', 'รายการนี้ไม่อยู่ในสถานะรอพิจารณา');
        }

        $validated = $request->validate([
            'account_id'      => 'required|exists:welfare_accounts,id',
            'approved_amount' => 'required|numeric|min:1',
            'paid_date'       => 'nullable|date',
            'paid_time'       => 'nullable|string|max:8',
            'pay_now'         => 'nullable|boolean',
            'approval_note'   => 'nullable|string|max:1000',
            'ref_no'          => 'nullable|string|max:80',
            'claim_type'      => 'nullable|in:outright,refundable',
        ]);

        $approvedAmount = round((float) $validated['approved_amount'], 2);
        $payNow = $request->boolean('pay_now');

        DB::transaction(function () use ($claim, $validated, $approvedAmount, $payNow) {
            $paidDate = $payNow ? ($validated['paid_date'] ?? now()->toDateString()) : null;

            $claim->update([
                'account_id'      => $validated['account_id'],
                'approved_amount' => $approvedAmount,
                'claim_type'      => $validated['claim_type'] ?? WelfareClaim::TYPE_OUTRIGHT,
                'status'          => $payNow ? WelfareClaim::STATUS_PAID : WelfareClaim::STATUS_APPROVED,
                'approved_by'     => auth()->id(),
                'approved_at'     => now(),
                'approval_note'   => $validated['approval_note'] ?? null,
                'paid_date'       => $paidDate,
                'paid_by'         => $payNow ? auth()->id() : null,
            ]);

            if ($payNow) {
                $this->createClaimPaymentTransaction($claim->fresh(['category']), $paidDate, $validated['ref_no'] ?? null, $validated['paid_time'] ?? null);
            }
        });

        $this->notifier->notifyClaimApproved($claim->fresh(), $payNow, auth()->id());

        $msg = $payNow
            ? "อนุมัติและจ่ายเงินเบิกสวัสดิการ {$claim->claim_no} จำนวน " . number_format($approvedAmount, 2) . ' บาท พร้อมบันทึกลงสมุดบัญชีรับ-จ่ายแล้ว'
            : "อนุมัติคำขอเบิกสวัสดิการ {$claim->claim_no} จำนวน " . number_format($approvedAmount, 2) . ' บาท เรียบร้อยแล้ว (รอจ่ายเงิน)';

        return back()->with('success', $msg);
    }

    /**
     * แก้ไขคำขอเบิก (ผู้รับผิดชอบ) — ช่องที่แก้ได้ขึ้นกับสถานะ
     * - รอพิจารณา: แก้ได้ทุกช่อง
     * - อนุมัติรอจ่าย: แก้ข้อมูล/ประเภท/เหตุผล และยอดอนุมัติ (ต้องระบุเหตุผลการแก้ยอด)
     * - จ่ายเงินแล้ว: แก้ได้เฉพาะข้อมูล/ประเภท/เหตุผล (ยอดเงินลงบัญชีแล้ว ถ้าผิดให้ยกเลิกแล้วสร้างใหม่)
     */
    public function update(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);

        if (!in_array($claim->status, [WelfareClaim::STATUS_PENDING, WelfareClaim::STATUS_APPROVED, WelfareClaim::STATUS_PAID], true)) {
            return back()->with('error', 'รายการนี้ปิดสถานะไปแล้ว แก้ไขไม่ได้');
        }

        $rules = [
            'category_id'          => 'nullable|exists:welfare_categories,id',
            'requester_position'   => 'nullable|string|max:200',
            'requester_department' => 'nullable|string|max:200',
            'requester_phone'      => 'nullable|string|max:30',
            'purpose'              => 'required|string|max:1000',
            'note'                 => 'nullable|string|max:1000',
            'claim_type'           => 'nullable|in:outright,refundable',
        ];
        if ($claim->status === WelfareClaim::STATUS_PENDING) {
            $rules += [
                'requester_name'   => 'required|string|max:200',
                'requested_amount' => 'required|numeric|min:1',
                'claim_date'       => 'required|date',
            ];
        }
        if ($claim->status === WelfareClaim::STATUS_APPROVED) {
            $rules += [
                'approved_amount' => 'required|numeric|min:1',
                'edit_reason'     => 'nullable|string|max:500',
            ];
        }
        $validated = $request->validate($rules);

        $data = collect($validated)->except(['edit_reason'])->all();
        $data['category_id'] = $validated['category_id'] ?? null;

        // เปลี่ยนประเภทการเบิกได้เฉพาะเมื่อยังไม่มีการรับคืนเงิน
        if (!empty($data['claim_type']) && $data['claim_type'] !== $claim->claim_type && (float) $claim->returned_amount > 0.005) {
            return back()->withInput()->with('error', 'คำขอนี้มีการรับคืนเงินแล้ว เปลี่ยนเป็นเบิกจ่ายขาดไม่ได้ (ยกเลิกการรับคืนก่อน)');
        }
        if (empty($data['claim_type'])) {
            unset($data['claim_type']);
        }

        if (isset($data['requested_amount'])) {
            $data['requested_amount'] = round((float) $data['requested_amount'], 2);
        }
        if (isset($data['approved_amount'])) {
            $data['approved_amount'] = round((float) $data['approved_amount'], 2);
            if (abs($data['approved_amount'] - (float) $claim->approved_amount) > 0.005) {
                $reason = trim((string) ($validated['edit_reason'] ?? ''));
                if ($reason === '') {
                    return back()->withInput()->with('error', 'กรุณาระบุเหตุผลการแก้ไขยอดอนุมัติ');
                }
                $data['approval_note'] = trim(($claim->approval_note ? $claim->approval_note . "\n" : '')
                    . 'แก้ยอดอนุมัติ ' . number_format((float) $claim->approved_amount, 2) . ' → ' . number_format($data['approved_amount'], 2)
                    . " โดย " . auth()->user()->name . ' (' . now()->format('d/m/Y H:i') . "): {$reason}");
            }
        }

        DB::transaction(function () use ($claim, $data) {
            $claim->update($data);

            // จ่ายแล้ว: ปรับชื่อรายการ/หมวด/หมายเหตุในสมุดบัญชีให้ตรงกับคำขอ (จำนวนเงินคงเดิม และบันทึกประวัติอัตโนมัติ)
            if ($claim->status === WelfareClaim::STATUS_PAID) {
                $claim->load('category');
                $meta = $this->claimPaymentMeta($claim);
                foreach ($claim->transactions()->where('tx_type', 'expense')->get() as $tx) {
                    $tx->update([
                        'category_id' => $meta['category_id'] ?: $tx->category_id,
                        'title'       => $meta['title'],
                        'note'        => $claim->purpose,
                    ]);
                }
                $claim->recalcReturned();
            }
        });

        return back()->with('success', "แก้ไขคำขอเบิก {$claim->claim_no} เรียบร้อยแล้ว");
    }

    /**
     * จ่ายเงินสำหรับคำขอเบิกที่อนุมัติไว้แล้ว (approved -> paid + ลงสมุดบัญชีรับ-จ่ายอัตโนมัติ)
     */
    public function pay(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);

        if ($claim->status !== WelfareClaim::STATUS_APPROVED && !($claim->status === WelfareClaim::STATUS_PAID && $claim->transactions()->count() === 0)) {
            return back()->with('error', 'รายการนี้บันทึกลงสมุดบัญชีเรียบร้อยแล้ว หรือยังไม่อยู่ในสถานะอนุมัติ');
        }

        $validated = $request->validate([
            'account_id' => 'required|exists:welfare_accounts,id',
            'paid_date'  => 'required|date',
            'paid_time'  => 'nullable|string|max:8',
            'ref_no'     => 'nullable|string|max:80',
            'claim_type' => 'nullable|in:outright,refundable',
        ]);

        DB::transaction(function () use ($claim, $validated) {
            $claim->update([
                'account_id' => $validated['account_id'],
                'claim_type' => $validated['claim_type'] ?? ($claim->claim_type ?: WelfareClaim::TYPE_OUTRIGHT),
                'paid_date'  => $validated['paid_date'],
                'status'     => WelfareClaim::STATUS_PAID,
                'paid_by'    => auth()->id(),
            ]);

            $this->createClaimPaymentTransaction($claim->fresh(['category']), $validated['paid_date'], $validated['ref_no'] ?? null, $validated['paid_time'] ?? null);
        });

        $this->notifier->notifyClaimPaid($claim->fresh(), auth()->id());

        return back()->with('success', "จ่ายเงินเบิกสวัสดิการ {$claim->claim_no} และบันทึกรายจ่ายลงสมุดบัญชีรับ-จ่ายเรียบร้อยแล้ว");
    }

    /**
     * ไม่อนุมัติคำขอเบิก
     */
    public function reject(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);

        if (!in_array($claim->status, [WelfareClaim::STATUS_PENDING, WelfareClaim::STATUS_APPROVED], true)) {
            return back()->with('error', 'ไม่สามารถปฏิเสธรายการที่จ่ายเงินหรือปิดสถานะแล้วได้');
        }

        $validated = $request->validate([
            'approval_note' => 'required|string|max:1000',
        ]);

        $claim->update([
            'status'        => WelfareClaim::STATUS_REJECTED,
            'approved_by'   => auth()->id(),
            'approved_at'   => now(),
            'approval_note' => $validated['approval_note'],
        ]);

        $this->notifier->notifyClaimRejected($claim->fresh(), auth()->id());

        return back()->with('success', "บันทึกไม่อนุมัติคำขอเบิก {$claim->claim_no} และแจ้งผู้ขอเบิกเรียบร้อยแล้ว");
    }

    /**
     * ยกเลิกคำขอเบิกโดยผู้รับผิดชอบ (ถ้าเคยจ่ายจะลบรายการรายจ่ายที่ผูก claim_id ให้ด้วย)
     */
    public function cancel(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);

        if (in_array($claim->status, [WelfareClaim::STATUS_REJECTED, WelfareClaim::STATUS_CANCELLED], true)) {
            return back()->with('error', 'รายการนี้ปิดสถานะไปแล้ว');
        }

        $validated = $request->validate([
            'cancelled_reason' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($claim, $validated) {
            if ($claim->status === WelfareClaim::STATUS_PAID) {
                // ลบทีละรายการเพื่อให้ soft delete + บันทึกประวัติทำงาน
                $claim->transactions()->get()->each->delete();
            }

            $claim->update([
                'status'           => WelfareClaim::STATUS_CANCELLED,
                'cancelled_by'     => auth()->id(),
                'cancelled_at'     => now(),
                'cancelled_reason' => $validated['cancelled_reason'],
            ]);
        });

        $this->notifier->notifyClaimCancelled($claim->fresh(), false, auth()->id());

        return back()->with('success', "ยกเลิกคำขอเบิก {$claim->claim_no} เรียบร้อยแล้ว");
    }

    /**
     * รับคืนเงิน (เบิกแบบต้องคืน) — คืนได้หลายครั้งจนครบ ไม่มีดอกเบี้ย
     */
    public function returnRefund(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);

        if (!$claim->isRefundable() || $claim->status !== WelfareClaim::STATUS_PAID) {
            return back()->with('error', 'รายการนี้ไม่ใช่เบิกแบบต้องคืนที่จ่ายเงินแล้ว');
        }

        $outstanding = $claim->outstandingReturn();
        if ($outstanding <= 0.005) {
            return back()->with('error', "คำขอเบิก {$claim->claim_no} คืนเงินครบแล้ว");
        }

        $validated = $request->validate([
            'account_id' => 'required|exists:welfare_accounts,id',
            'amount'     => 'required|numeric|min:0.01|max:' . $outstanding,
            'tx_date'    => 'required|date',
            'tx_time'    => 'nullable|string|max:8',
            'ref_no'     => 'nullable|string|max:80',
            'note'       => 'nullable|string|max:1000',
        ], [
            'amount.max' => 'ยอดรับคืนเกินยอดคงค้าง (' . number_format($outstanding, 2) . ' บาท)',
        ]);

        $amount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($claim, $validated, $amount) {
            WelfareTransaction::create([
                'account_id'  => $validated['account_id'],
                'category_id' => WelfareCategory::getSystemCategory(WelfareCategory::CODE_CLAIM_REFUNDABLE_IN)?->id,
                'claim_id'    => $claim->id,
                'tx_date'     => $validated['tx_date'],
                'tx_time'     => WelfareController::normalizeTime($validated['tx_time'] ?? null),
                'tx_type'     => 'income',
                'amount'      => $amount,
                'title'       => "รับคืนเงินเบิกแบบต้องคืน {$claim->claim_no} ({$claim->requester_name})",
                'ref_no'      => ($validated['ref_no'] ?? null) ?: $claim->claim_no,
                'note'        => $validated['note'] ?? null,
                'created_by'  => auth()->id(),
            ]);

            $claim->recalcReturned();
        });

        $claim->refresh();
        $left = $claim->outstandingReturn();
        $msg = "รับคืนเงิน {$claim->claim_no} จำนวน " . number_format($amount, 2) . ' บาทแล้ว '
            . ($left <= 0.005 ? '(คืนครบแล้ว)' : '(คงค้าง ' . number_format($left, 2) . ' บาท)');

        return back()->with('success', $msg);
    }

    /**
     * ยกเลิกการรับคืนเงินครั้งล่าสุด (กรณีบันทึกผิด)
     */
    public function undoLastReturn(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $last = $claim->transactions()->where('tx_type', 'income')
            ->orderByDesc('tx_date')->orderByDesc('id')->first();
        if (!$last) {
            return back()->with('error', 'ไม่พบรายการรับคืนเงินของคำขอนี้');
        }

        DB::transaction(function () use ($claim, $last, $validated) {
            $last->note = trim(($last->note ? $last->note . "\n" : '') . 'ยกเลิกการรับคืน: ' . $validated['reason']);
            $last->saveQuietly();
            $last->delete();
            $claim->recalcReturned();
        });

        return back()->with('success', "ยกเลิกการรับคืนเงิน " . number_format((float) $last->amount, 2) . " บาท ของ {$claim->claim_no} แล้ว");
    }

    /**
     * หน้า "ขอเบิกสวัสดิการของฉัน" (จนท. ทุกคนในระบบมีสิทธิ์เบิก)
     */
    public function myClaims()
    {
        WelfareCategory::ensureDefaults();
        WelfareAccount::ensureBothDefaultAccounts();
        $user = auth()->user();

        $claims = WelfareClaim::forRequester($user)
            ->with(['account', 'category'])
            ->orderByDesc('claim_date')
            ->orderByDesc('id')
            ->get();

        $stats = [
            'pending'    => $claims->where('status', WelfareClaim::STATUS_PENDING)->count(),
            'approved'   => $claims->where('status', WelfareClaim::STATUS_APPROVED)->count(),
            'paid_count' => $claims->where('status', WelfareClaim::STATUS_PAID)->count(),
            'paid_total' => round($claims->where('status', WelfareClaim::STATUS_PAID)->sum(fn (WelfareClaim $c) => $c->effectiveAmount()), 2),
        ];

        $staffProfile = WelfareLoanController::resolveStaffProfile($user);
        $claimCategories = WelfareCategory::active()
            ->where('type', 'expense')
            ->where(fn ($q) => $q->whereNull('system_code')->orWhere('system_code', WelfareCategory::CODE_CLAIM_DISBURSE))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        [$welfareNotifications, $unreadNotificationCount] = WelfareController::loadUserNotifications();

        return view('smartdata.welfare.my_claims', compact(
            'claims',
            'stats',
            'staffProfile',
            'claimCategories',
            'welfareNotifications',
            'unreadNotificationCount'
        ));
    }

    /**
     * เจ้าหน้าที่ยื่นคำขอเบิกสวัสดิการด้วยตนเอง
     */
    public function storeMyClaim(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'category_id'          => 'nullable|exists:welfare_categories,id',
            'requester_name'       => 'required|string|max:200',
            'requester_position'   => 'nullable|string|max:200',
            'requester_department' => 'nullable|string|max:200',
            'requester_phone'      => 'nullable|string|max:30',
            'requested_amount'     => 'required|numeric|min:1',
            'purpose'              => 'required|string|max:1000',
        ]);

        $defaultGeneralAccount = WelfareAccount::ensureDefaultAccount(WelfareAccount::SCOPE_GENERAL);
        $cid = trim((string) $user->username);

        $claim = WelfareClaim::create([
            'claim_no'             => WelfareClaim::generateClaimNo(),
            'account_id'           => $defaultGeneralAccount->id,
            'category_id'          => $validated['category_id'] ?? null,
            'requester_user_id'    => $user->id,
            'requester_cid'        => $cid !== '' ? $cid : null,
            'requester_name'       => $validated['requester_name'],
            'requester_position'   => $validated['requester_position'] ?? null,
            'requester_department' => $validated['requester_department'] ?? null,
            'requester_phone'      => $validated['requester_phone'] ?? null,
            'requested_amount'     => round((float) $validated['requested_amount'], 2),
            'approved_amount'      => null,
            'claim_date'           => now()->toDateString(),
            'purpose'              => $validated['purpose'],
            'status'               => WelfareClaim::STATUS_PENDING,
            'requested_by_self'    => true,
            'created_by'           => $user->id,
        ]);

        $this->notifier->notifyClaimRequested($claim->load('category'), $user->id);

        return redirect()->route('welfare.my_claims')
            ->with('success', "ยื่นคำขอเบิกเงินสวัสดิการ {$claim->claim_no} เรียบร้อยแล้ว สามารถพิมพ์ใบขอเบิกไปเสนอลงนามได้ทันที");
    }

    /**
     * เจ้าหน้าที่ยกเลิกคำขอเบิกของตัวเอง (เฉพาะสถานะ pending)
     */
    /**
     * ผู้ขอเบิกแก้ไขคำขอของตนเอง (เฉพาะระหว่างรอพิจารณา)
     */
    public function updateMyClaim(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);
        if (!$claim->isOwnedBy(auth()->user())) {
            abort(403);
        }
        if ($claim->status !== WelfareClaim::STATUS_PENDING) {
            return back()->with('error', 'แก้ไขด้วยตนเองได้เฉพาะคำขอเบิกที่อยู่ระหว่างรอพิจารณาเท่านั้น');
        }

        $validated = $request->validate([
            'category_id'          => 'nullable|exists:welfare_categories,id',
            'requester_position'   => 'nullable|string|max:200',
            'requester_department' => 'nullable|string|max:200',
            'requester_phone'      => 'nullable|string|max:30',
            'requested_amount'     => 'required|numeric|min:1',
            'purpose'              => 'required|string|max:1000',
        ]);
        $validated['category_id'] = $validated['category_id'] ?? null;
        $validated['requested_amount'] = round((float) $validated['requested_amount'], 2);

        $claim->update($validated);

        return back()->with('success', "แก้ไขคำขอเบิก {$claim->claim_no} เรียบร้อยแล้ว");
    }

    public function cancelMyClaim(Request $request, int $id)
    {
        $claim = WelfareClaim::findOrFail($id);
        $user = auth()->user();

        if (!$claim->isOwnedBy($user)) {
            abort(403);
        }

        if ($claim->status !== WelfareClaim::STATUS_PENDING) {
            return back()->with('error', 'ยกเลิกด้วยตนเองได้เฉพาะคำขอเบิกที่อยู่ระหว่างรอพิจารณาเท่านั้น');
        }

        $reason = trim((string) $request->input('cancelled_reason', 'ผู้ขอเบิกขอยกเลิกคำขอ'));

        $claim->update([
            'status'           => WelfareClaim::STATUS_CANCELLED,
            'cancelled_by'     => $user->id,
            'cancelled_at'     => now(),
            'cancelled_reason' => $reason !== '' ? $reason : 'ผู้ขอเบิกขอยกเลิกคำขอ',
        ]);

        $this->notifier->notifyClaimCancelled($claim->fresh(), true, $user->id);

        return back()->with('success', "ยกเลิกคำขอเบิก {$claim->claim_no} เรียบร้อยแล้ว");
    }

    /**
     * พิมพ์แบบฟอร์มใบขอเบิกเงินสวัสดิการ (A4)
     */
    public function printForm(int $id)
    {
        $claim = WelfareClaim::with(['account', 'category'])->findOrFail($id);
        $user = auth()->user();

        $canManageClaims = $user->canModule('welfare.claims', 'view');
        if (!$canManageClaims && !$claim->isOwnedBy($user)) {
            abort(403);
        }

        $settings = WelfareSetting::allMap();
        $primaryOfficer = WelfareOfficer::getPrimaryOfficer();

        $requestedBahtText = WelfareLoan::bahtText((float) $claim->requested_amount);
        $approvedBahtText = $claim->approved_amount !== null ? WelfareLoan::bahtText((float) $claim->approved_amount) : null;

        return view('smartdata.welfare.print_claim', compact(
            'claim',
            'settings',
            'primaryOfficer',
            'requestedBahtText',
            'approvedBahtText'
        ));
    }

    /**
     * หมวด/ชื่อรายการรายจ่ายของคำขอเบิก
     * - เบิกจ่ายขาด: หมวดตามประเภทสวัสดิการที่ขอ (หรือหมวดระบบ "จ่ายเบิกเงินสวัสดิการเจ้าหน้าที่")
     * - เบิกแบบต้องคืน: หมวดระบบ "จ่ายเบิกแบบต้องคืน" เพื่อไม่ให้ปนกับค่าใช้จ่ายสวัสดิการจริง
     */
    private function claimPaymentMeta(WelfareClaim $claim): array
    {
        $catLabel = $claim->category?->name ? " [{$claim->category->name}]" : '';

        if ($claim->isRefundable()) {
            return [
                'category_id' => WelfareCategory::getSystemCategory(WelfareCategory::CODE_CLAIM_REFUNDABLE_OUT)?->id,
                'title'       => "จ่ายเบิกแบบต้องคืน {$claim->claim_no} ({$claim->requester_name}){$catLabel}",
            ];
        }

        return [
            'category_id' => $claim->category_id ?: WelfareCategory::getSystemCategory(WelfareCategory::CODE_CLAIM_DISBURSE)?->id,
            'title'       => "จ่ายเบิกสวัสดิการ {$claim->claim_no} ({$claim->requester_name}){$catLabel}",
        ];
    }

    private function createClaimPaymentTransaction(WelfareClaim $claim, string $txDate, ?string $refNo = null, ?string $txTime = null): void
    {
        $meta = $this->claimPaymentMeta($claim);
        $amount = $claim->effectiveAmount();

        WelfareTransaction::create([
            'account_id' => $claim->account_id ?: WelfareAccount::ensureDefaultAccount(WelfareAccount::SCOPE_GENERAL)->id,
            'category_id'=> $meta['category_id'],
            'claim_id'   => $claim->id,
            'tx_date'    => $txDate,
            'tx_time'    => WelfareController::normalizeTime($txTime),
            'tx_type'    => 'expense',
            'amount'     => $amount,
            'title'      => $meta['title'],
            'ref_no'     => $refNo ?: $claim->claim_no,
            'note'       => $claim->purpose,
            'created_by' => auth()->id(),
        ]);
    }
}
