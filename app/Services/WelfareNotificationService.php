<?php

namespace App\Services;

use App\Models\User;
use App\Models\WelfareClaim;
use App\Models\WelfareLoan;
use App\Models\WelfareLoanInstallment;
use App\Models\WelfareLoanQueue;
use App\Models\WelfareNotification;
use App\Models\WelfareOfficer;
use App\Models\WelfareAccount;
use App\Models\WelfareSetting;
use App\Models\WelfareTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class WelfareNotificationService
{
    /**
     * Dispatch a notification to a single recipient (in-module + optional MOPH Alert).
     */
    public function dispatch(
        ?int $recipientUserId,
        ?string $recipientCid,
        string $recipientName,
        string $recipientRole,
        ?WelfareLoan $loan,
        string $eventType,
        string $title,
        string $message,
        bool $sendMophAlert = true,
        ?int $actorId = null,
        ?WelfareClaim $claim = null
    ): WelfareNotification {
        $cid = trim((string) $recipientCid);
        if (!$recipientUserId && $cid !== '') {
            $recipientUserId = User::where('username', $cid)->value('id');
        }

        $notification = WelfareNotification::create([
            'recipient_user_id' => $recipientUserId,
            'recipient_cid'     => $cid !== '' ? $cid : null,
            'recipient_name'    => $recipientName,
            'recipient_role'    => $recipientRole,
            'loan_id'           => $loan?->id,
            'claim_id'          => $claim?->id,
            'event_type'        => $eventType,
            'title'             => $title,
            'message'           => $message,
            'is_read'           => false,
            'moph_alert_status' => 'skipped',
            'created_by'        => $actorId ?? auth()->id(),
        ]);

        $globalMophEnabled = WelfareSetting::getValue('enable_moph_alert', '1') === '1';

        if ($sendMophAlert && $globalMophEnabled && preg_match('/^\d{13}$/', $cid)) {
            $this->sendMophAlertForNotification($notification, $cid, $title, $message);
        }

        return $notification;
    }

    private function sendMophAlertForNotification(
        WelfareNotification $notification,
        string $cid,
        string $title,
        string $message
    ): void {
        try {
            $html = '<div style="font-family:sans-serif;line-height:1.6;">'
                . '<h4 style="margin:0 0 8px 0;color:#0268c7;">' . e($title) . '</h4>'
                . '<p style="margin:0;white-space:pre-line;">' . e($message) . '</p>'
                . '</div>';

            $result = MophAlertService::sendFreeForm(
                $cid,
                $title,
                $message,
                $html
            );

            if ($result !== false) {
                $notification->update([
                    'moph_alert_status'  => 'sent',
                    'moph_alert_sent_at' => now(),
                    'moph_alert_error'   => null,
                ]);
            } else {
                $notification->update([
                    'moph_alert_status' => 'failed',
                    'moph_alert_error'  => 'MOPH Alert ส่งไม่สำเร็จหรือยังไม่ได้ตั้งค่าคีย์',
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('WelfareNotificationService MOPH Alert failed: ' . $e->getMessage());
            $notification->update([
                'moph_alert_status' => 'failed',
                'moph_alert_error'  => mb_substr($e->getMessage(), 0, 500),
            ]);
        }
    }

    /**
     * Notify officers (and confirm to borrower) when a new loan request is submitted.
     */
    public function notifyLoanRequested(WelfareLoan $loan, ?int $actorId = null): void
    {
        $amountText = number_format((float) $loan->requested_amount, 2);
        $title = "คำขอยืมเงินสวัสดิการใหม่ ({$loan->loan_no})";
        $officerMsg = "ผู้ยืม: {$loan->borrower_name}"
            . ($loan->borrower_department ? " ({$loan->borrower_department})" : '')
            . "\nจำนวนเงินที่ขอยืม: {$amountText} บาท"
            . "\nวัตถุประสงค์: {$loan->purpose}"
            . "\nสถานะ: รอพิจารณา";

        foreach (WelfareOfficer::active()->get() as $officer) {
            if (!$officer->notify_in_app && !$officer->notify_moph_alert) {
                continue;
            }
            $this->dispatch(
                $officer->user_id,
                $officer->cid,
                $officer->full_name,
                'officer',
                $loan,
                'loan_requested',
                $title,
                $officerMsg,
                (bool) $officer->notify_moph_alert,
                $actorId
            );
        }

        // Confirm receipt to borrower
        $borrowerMsg = "ระบบได้รับคำขอยืมเงินสวัสดิการ {$loan->loan_no} จำนวน {$amountText} บาท เรียบร้อยแล้ว"
            . "\nกรุณาพิมพ์แบบฟอร์มใบยืมเพื่อลงนามและเสนอผู้อำนวยการพิจารณา";
        $this->dispatch(
            $loan->borrower_user_id,
            $loan->borrower_cid,
            $loan->borrower_name,
            'borrower',
            $loan,
            'loan_requested',
            "ส่งคำขอยืมเงินสวัสดิการแล้ว ({$loan->loan_no})",
            $borrowerMsg,
            true,
            $actorId
        );
    }

    /**
     * Notify borrower when loan is approved (waiting disbursement or disbursed immediately).
     */
    public function notifyLoanApproved(WelfareLoan $loan, bool $disbursedNow = false, ?int $actorId = null): void
    {
        $approvedText = number_format($loan->effectivePrincipal(), 2);
        $payableText = number_format($loan->effectiveTotalPayable(), 2);
        $dueText = $loan->due_date ? $this->thaiDate($loan->due_date) : 'ไม่ระบุ';

        if ($disbursedNow) {
            $title = "อนุมัติและจ่ายเงินยืมแล้ว ({$loan->loan_no})";
            $msg = "คำขอยืมเงินสวัสดิการ {$loan->loan_no} ได้รับการอนุมัติและจ่ายเงินแล้ว"
                . "\nยอดอนุมัติ: {$approvedText} บาท"
                . ($loan->has_interest ? " (ดอกเบี้ย " . number_format((float) $loan->interest_amount, 2) . " บาท | รวมต้องคืน {$payableText} บาท)" : '')
                . "\nกำหนดส่งคืน: {$dueText}";
            $event = 'loan_disbursed';
        } else {
            $title = "อนุมัติคำขอยืมเงินแล้ว ({$loan->loan_no})";
            $msg = "คำขอยืมเงินสวัสดิการ {$loan->loan_no} ได้รับการอนุมัติแล้ว"
                . "\nยอดอนุมัติ: {$approvedText} บาท"
                . ($loan->has_interest ? " (รวมดอกเบี้ยต้องคืน {$payableText} บาท)" : '')
                . "\nกรุณาติดต่อผู้รับผิดชอบเงินสวัสดิการเพื่อรับเงิน";
            $event = 'loan_approved';
        }

        $this->dispatch(
            $loan->borrower_user_id,
            $loan->borrower_cid,
            $loan->borrower_name,
            'borrower',
            $loan,
            $event,
            $title,
            $msg,
            true,
            $actorId
        );
    }

    /**
     * Notify borrower when an approved loan is disbursed.
     */
    public function notifyLoanDisbursed(WelfareLoan $loan, ?int $actorId = null): void
    {
        $this->notifyLoanApproved($loan, true, $actorId);
    }

    /**
     * Notify borrower when loan is rejected.
     */
    public function notifyLoanRejected(WelfareLoan $loan, ?int $actorId = null): void
    {
        $title = "คำขอยืมเงินไม่ได้รับอนุมัติ ({$loan->loan_no})";
        $msg = "คำขอยืมเงินสวัสดิการ {$loan->loan_no} จำนวน " . number_format((float) $loan->requested_amount, 2) . " บาท ไม่ได้รับอนุมัติ"
            . ($loan->approval_note ? "\nเหตุผล: {$loan->approval_note}" : '');

        $this->dispatch(
            $loan->borrower_user_id,
            $loan->borrower_cid,
            $loan->borrower_name,
            'borrower',
            $loan,
            'loan_rejected',
            $title,
            $msg,
            true,
            $actorId
        );
    }

    /**
     * Notify borrower or officers when a loan is cancelled.
     */
    public function notifyLoanCancelled(WelfareLoan $loan, bool $bySelf = false, ?int $actorId = null): void
    {
        $title = "ยกเลิกคำขอยืมเงิน ({$loan->loan_no})";
        $reason = $loan->cancelled_reason ? "\nเหตุผล: {$loan->cancelled_reason}" : '';

        if ($bySelf) {
            $msg = "ผู้ยืม ({$loan->borrower_name}) ได้ยกเลิกคำขอยืม {$loan->loan_no}{$reason}";
            foreach (WelfareOfficer::active()->get() as $officer) {
                $this->dispatch(
                    $officer->user_id,
                    $officer->cid,
                    $officer->full_name,
                    'officer',
                    $loan,
                    'loan_cancelled',
                    $title,
                    $msg,
                    (bool) $officer->notify_moph_alert,
                    $actorId
                );
            }
        } else {
            $msg = "รายการยืมเงินสวัสดิการ {$loan->loan_no} ถูกยกเลิกโดยผู้รับผิดชอบ{$reason}";
            $this->dispatch(
                $loan->borrower_user_id,
                $loan->borrower_cid,
                $loan->borrower_name,
                'borrower',
                $loan,
                'loan_cancelled',
                $title,
                $msg,
                true,
                $actorId
            );
        }
    }

    /**
     * Notify borrower when repayment is recorded (partial or full).
     */
    public function notifyLoanRepayment(WelfareLoan $loan, float $paidAmount, bool $fullyReturned = false, ?int $actorId = null): void
    {
        $paidText = number_format($paidAmount, 2);
        $remainText = number_format($loan->remainingBalance(), 2);

        if ($fullyReturned) {
            $title = "รับคืนเงินยืมครบถ้วนแล้ว ({$loan->loan_no})";
            $msg = "ได้รับคืนเงินยืมสวัสดิการ {$loan->loan_no} จำนวน {$paidText} บาท\nสถานะ: คืนครบถ้วนเรียบร้อยแล้ว (ยอดคงเหลือ 0.00 บาท)";
            $event = 'loan_returned';
        } else {
            $title = "บันทึกรับคืนเงินยืมบางส่วน ({$loan->loan_no})";
            $msg = "ได้รับคืนเงินยืมสวัสดิการ {$loan->loan_no} จำนวน {$paidText} บาท\nยอดคงเหลือค้างชำระ: {$remainText} บาท";
            $event = 'loan_repayment';
        }

        $this->dispatch(
            $loan->borrower_user_id,
            $loan->borrower_cid,
            $loan->borrower_name,
            'borrower',
            $loan,
            $event,
            $title,
            $msg,
            true,
            $actorId
        );
    }

    /**
     * Notify borrower when loan account is closed early / settled in full.
     */
    public function notifyLoanClosed(WelfareLoan $loan, float $netPaid, float $discount = 0.0, ?int $actorId = null): void
    {
        $title = "ปิดบัญชีเงินยืมเรียบร้อยแล้ว ({$loan->loan_no})";
        $msg = "ปิดบัญชีเงินยืมสวัสดิการ {$loan->loan_no} เรียบร้อยแล้ว"
            . "\nยอดชำระปิดบัญชีสุทธิ: " . number_format($netPaid, 2) . ' บาท'
            . ($discount > 0 ? "\nส่วนลดดอกเบี้ยปิดบัญชี: " . number_format($discount, 2) . ' บาท' : '')
            . "\nสถานะ: คืนครบถ้วน (ปิดบัญชีแล้ว)";

        $this->dispatch(
            $loan->borrower_user_id,
            $loan->borrower_cid,
            $loan->borrower_name,
            'borrower',
            $loan,
            'loan_returned',
            $title,
            $msg,
            true,
            $actorId
        );
    }

    /**
     * Notify borrower (and officers for scheduled/overdue alerts) about due date / manual reminder.
     */
    public function notifyLoanDueReminder(WelfareLoan $loan, string $eventType = 'manual_remind', bool $includeOfficers = true, ?int $actorId = null): void
    {
        $remainText = number_format($loan->remainingBalance(), 2);
        $dueText = $loan->due_date ? $this->thaiDate($loan->due_date) : 'ไม่ระบุ';

        if ($eventType === 'loan_overdue') {
            $daysOver = $loan->due_date ? (int) $loan->due_date->diffInDays(now()->startOfDay()) : 0;
            $title = "แจ้งเตือนเกินกำหนดคืนเงินยืม ({$loan->loan_no})";
            $borrowerMsg = "รายการยืมเงินสวัสดิการ {$loan->loan_no} เลยกำหนดคืนมาแล้ว {$daysOver} วัน (ครบกำหนด {$dueText})\nยอดคงเหลือค้างชำระ: {$remainText} บาท\nกรุณาติดต่อผู้รับผิดชอบเงินสวัสดิการ";
            $officerMsg = "รายการยืม {$loan->loan_no} ของคุณ {$loan->borrower_name} เกินกำหนดคืน {$daysOver} วัน (ครบกำหนด {$dueText}) ยอดค้าง {$remainText} บาท";
        } elseif ($eventType === 'loan_due_soon') {
            $daysLeft = $loan->due_date ? (int) now()->startOfDay()->diffInDays($loan->due_date) : 0;
            $title = "แจ้งเตือนใกล้ครบกำหนดคืนเงินยืม ({$loan->loan_no})";
            $borrowerMsg = "รายการยืมเงินสวัสดิการ {$loan->loan_no} จะครบกำหนดคืนในอีก {$daysLeft} วัน (วันที่ {$dueText})\nยอดคงเหลือค้างชำระ: {$remainText} บาท";
            $officerMsg = "รายการยืม {$loan->loan_no} ของคุณ {$loan->borrower_name} ใกล้ครบกำหนดคืนในอีก {$daysLeft} วัน ({$dueText}) ยอดค้าง {$remainText} บาท";
        } else {
            $title = "แจ้งเตือนติดตามสถานะเงินยืม ({$loan->loan_no})";
            $borrowerMsg = "แจ้งเตือนรายการยืมเงินสวัสดิการ {$loan->loan_no}\nสถานะปัจจุบัน: {$loan->statusLabel()}\nยอดคงเหลือค้างชำระ: {$remainText} บาท\nกำหนดคืน: {$dueText}";
            $officerMsg = $borrowerMsg;
        }

        $this->dispatch(
            $loan->borrower_user_id,
            $loan->borrower_cid,
            $loan->borrower_name,
            'borrower',
            $loan,
            $eventType,
            $title,
            $borrowerMsg,
            true,
            $actorId
        );

        if ($includeOfficers) {
            foreach (WelfareOfficer::active()->get() as $officer) {
                $this->dispatch(
                    $officer->user_id,
                    $officer->cid,
                    $officer->full_name,
                    'officer',
                    $loan,
                    $eventType,
                    $title,
                    $officerMsg,
                    (bool) $officer->notify_moph_alert,
                    $actorId
                );
            }
        }

        $loan->update([
            'last_reminded_at' => now(),
            'last_remind_type' => $eventType === 'loan_overdue' ? 'overdue' : 'upcoming',
        ]);
    }

    /**
     * Scheduled check for upcoming and overdue installments (and fallback loan due dates).
     */
    public function checkAndSendDueReminders(): array
    {
        $remindDays = max(1, (int) WelfareSetting::getValue('due_remind_days', 3));
        $repeatDays = max(1, (int) WelfareSetting::getValue('overdue_repeat_days', 3));
        $today = now()->startOfDay();

        $loans = WelfareLoan::with('installmentRows')
            ->whereIn('status', [WelfareLoan::STATUS_BORROWED, WelfareLoan::STATUS_PARTIAL])
            ->get();

        $sentUpcoming = 0;
        $sentOverdue = 0;

        foreach ($loans as $loan) {
            if ($loan->remainingBalance() <= 0) {
                continue;
            }

            // 1. Per-installment schedule reminders (primary)
            if ($loan->installmentRows->isNotEmpty()) {
                foreach ($loan->installmentRows as $inst) {
                    if (!in_array($inst->status, [WelfareLoanInstallment::STATUS_PENDING, WelfareLoanInstallment::STATUS_PARTIAL], true)) {
                        continue;
                    }
                    if (!$inst->due_date || $inst->remainingAmount() <= 0) {
                        continue;
                    }

                    $due = $inst->due_date->copy()->startOfDay();
                    if ($due->lt($today)) {
                        $alreadyRecently = $inst->last_remind_type === 'overdue'
                            && $inst->last_reminded_at
                            && $inst->last_reminded_at->gt(now()->subDays($repeatDays)->addMinutes(30));

                        if (!$alreadyRecently) {
                            $this->notifyInstallmentDue($loan, $inst, 'loan_overdue');
                            $sentOverdue++;
                        }
                    } elseif ($due->lte($today->copy()->addDays($remindDays))) {
                        $alreadySentUpcoming = $inst->last_remind_type === 'upcoming'
                            && $inst->last_reminded_at !== null;

                        if (!$alreadySentUpcoming) {
                            $this->notifyInstallmentDue($loan, $inst, 'loan_due_soon');
                            $sentUpcoming++;
                        }
                    }
                }
                continue;
            }

            // 2. Fallback for loans without installment rows
            if (!$loan->due_date) {
                continue;
            }
            $due = $loan->due_date->copy()->startOfDay();

            if ($due->lt($today)) {
                $alreadyRecently = $loan->last_remind_type === 'overdue'
                    && $loan->last_reminded_at
                    && $loan->last_reminded_at->gt(now()->subDays($repeatDays)->addMinutes(30));

                if (!$alreadyRecently) {
                    $this->notifyLoanDueReminder($loan, 'loan_overdue', true, null);
                    $sentOverdue++;
                }
            } elseif ($due->lte($today->copy()->addDays($remindDays))) {
                $alreadySentUpcoming = $loan->last_remind_type === 'upcoming'
                    && $loan->last_reminded_at !== null;

                if (!$alreadySentUpcoming) {
                    $this->notifyLoanDueReminder($loan, 'loan_due_soon', true, null);
                    $sentUpcoming++;
                }
            }
        }

        return [
            'upcoming' => $sentUpcoming,
            'overdue'  => $sentOverdue,
        ];
    }

    private function notifyInstallmentDue(WelfareLoan $loan, WelfareLoanInstallment $inst, string $eventType): void
    {
        $remainText = number_format($inst->remainingAmount(), 2);
        $dueText = $this->thaiDate($inst->due_date);
        $instLabel = "งวดที่ {$inst->installment_no}/{$loan->installments}";

        if ($eventType === 'loan_overdue') {
            $daysOver = (int) $inst->due_date->diffInDays(now()->startOfDay());
            $title = "แจ้งเตือนเกินกำหนดชำระ{$instLabel} ({$loan->loan_no})";
            $borrowerMsg = "เงินยืมสวัสดิการ {$loan->loan_no} {$instLabel} เลยกำหนดชำระมาแล้ว {$daysOver} วัน (ครบกำหนด {$dueText})\nยอดต้องชำระงวดนี้: {$remainText} บาท";
            $officerMsg = "รายการยืม {$loan->loan_no} ({$loan->borrower_name}) {$instLabel} เกินกำหนด {$daysOver} วัน ยอดงวดนี้ {$remainText} บาท";
        } else {
            $daysLeft = (int) now()->startOfDay()->diffInDays($inst->due_date);
            $title = "แจ้งเตือนใกล้ครบกำหนดชำระ{$instLabel} ({$loan->loan_no})";
            $borrowerMsg = "เงินยืมสวัสดิการ {$loan->loan_no} {$instLabel} จะครบกำหนดชำระในอีก {$daysLeft} วัน (วันที่ {$dueText})\nยอดต้องชำระงวดนี้: {$remainText} บาท";
            $officerMsg = "รายการยืม {$loan->loan_no} ({$loan->borrower_name}) {$instLabel} ใกล้ครบกำหนดในอีก {$daysLeft} วัน ({$dueText}) ยอด {$remainText} บาท";
        }

        $this->dispatch(
            $loan->borrower_user_id,
            $loan->borrower_cid,
            $loan->borrower_name,
            'borrower',
            $loan,
            $eventType,
            $title,
            $borrowerMsg,
            true,
            null
        );

        foreach (WelfareOfficer::active()->get() as $officer) {
            $this->dispatch(
                $officer->user_id,
                $officer->cid,
                $officer->full_name,
                'officer',
                $loan,
                $eventType,
                $title,
                $officerMsg,
                (bool) $officer->notify_moph_alert,
                null
            );
        }

        $inst->update([
            'last_reminded_at' => now(),
            'last_remind_type' => $eventType === 'loan_overdue' ? 'overdue' : 'upcoming',
        ]);
    }

    // ─── Welfare Claim Notifications (เบิกเงินสวัสดิการ) ─────────────────

    public function notifyClaimRequested(WelfareClaim $claim, ?int $actorId = null): void
    {
        $amountText = number_format((float) $claim->requested_amount, 2);
        $catName = $claim->category?->name ?? 'เบิกเงินสวัสดิการ';
        $title = "คำขอเบิกเงินสวัสดิการใหม่ ({$claim->claim_no})";
        $officerMsg = "ผู้ขอเบิก: {$claim->requester_name}"
            . ($claim->requester_department ? " ({$claim->requester_department})" : '')
            . "\nประเภท: {$catName}"
            . "\nจำนวนเงินที่ขอเบิก: {$amountText} บาท"
            . "\nเหตุผล: {$claim->purpose}";

        foreach (WelfareOfficer::active()->get() as $officer) {
            if (!$officer->notify_in_app && !$officer->notify_moph_alert) {
                continue;
            }
            $this->dispatch(
                $officer->user_id,
                $officer->cid,
                $officer->full_name,
                'officer',
                null,
                'claim_requested',
                $title,
                $officerMsg,
                (bool) $officer->notify_moph_alert,
                $actorId,
                $claim
            );
        }

        $requesterMsg = "ระบบได้รับคำขอเบิกเงินสวัสดิการ {$claim->claim_no} ({$catName}) จำนวน {$amountText} บาท เรียบร้อยแล้ว"
            . "\nกรุณาพิมพ์ใบขอเบิกเพื่อลงนามและเสนอผู้อำนวยการพิจารณา";

        $this->dispatch(
            $claim->requester_user_id,
            $claim->requester_cid,
            $claim->requester_name,
            'borrower',
            null,
            'claim_requested',
            "ส่งคำขอเบิกสวัสดิการแล้ว ({$claim->claim_no})",
            $requesterMsg,
            true,
            $actorId,
            $claim
        );
    }

    public function notifyClaimApproved(WelfareClaim $claim, bool $paidNow = false, ?int $actorId = null): void
    {
        $amountText = number_format($claim->effectiveAmount(), 2);

        if ($paidNow) {
            $title = "อนุมัติและจ่ายเงินเบิกสวัสดิการแล้ว ({$claim->claim_no})";
            $msg = "คำขอเบิกเงินสวัสดิการ {$claim->claim_no} ได้รับอนุมัติและจ่ายเงินเรียบร้อยแล้ว จำนวน {$amountText} บาท";
            $event = 'claim_paid';
        } else {
            $title = "อนุมัติคำขอเบิกสวัสดิการแล้ว ({$claim->claim_no})";
            $msg = "คำขอเบิกเงินสวัสดิการ {$claim->claim_no} ได้รับอนุมัติจำนวน {$amountText} บาท\nกรุณาติดต่อผู้รับผิดชอบเงินสวัสดิการเพื่อรับเงิน";
            $event = 'claim_approved';
        }

        $this->dispatch(
            $claim->requester_user_id,
            $claim->requester_cid,
            $claim->requester_name,
            'borrower',
            null,
            $event,
            $title,
            $msg,
            true,
            $actorId,
            $claim
        );
    }

    public function notifyClaimPaid(WelfareClaim $claim, ?int $actorId = null): void
    {
        $this->notifyClaimApproved($claim, true, $actorId);
    }

    public function notifyClaimRejected(WelfareClaim $claim, ?int $actorId = null): void
    {
        $title = "คำขอเบิกสวัสดิการไม่ได้รับอนุมัติ ({$claim->claim_no})";
        $msg = "คำขอเบิกเงินสวัสดิการ {$claim->claim_no} จำนวน " . number_format((float) $claim->requested_amount, 2) . " บาท ไม่ได้รับอนุมัติ"
            . ($claim->approval_note ? "\nเหตุผล: {$claim->approval_note}" : '');

        $this->dispatch(
            $claim->requester_user_id,
            $claim->requester_cid,
            $claim->requester_name,
            'borrower',
            null,
            'claim_rejected',
            $title,
            $msg,
            true,
            $actorId,
            $claim
        );
    }

    public function notifyClaimCancelled(WelfareClaim $claim, bool $bySelf = false, ?int $actorId = null): void
    {
        $title = "ยกเลิกคำขอเบิกสวัสดิการ ({$claim->claim_no})";
        $reason = $claim->cancelled_reason ? "\nเหตุผล: {$claim->cancelled_reason}" : '';

        if ($bySelf) {
            $msg = "ผู้ขอเบิก ({$claim->requester_name}) ได้ยกเลิกคำขอเบิก {$claim->claim_no}{$reason}";
            foreach (WelfareOfficer::active()->get() as $officer) {
                $this->dispatch(
                    $officer->user_id,
                    $officer->cid,
                    $officer->full_name,
                    'officer',
                    null,
                    'claim_cancelled',
                    $title,
                    $msg,
                    (bool) $officer->notify_moph_alert,
                    $actorId,
                    $claim
                );
            }
        } else {
            $msg = "คำขอเบิกเงินสวัสดิการ {$claim->claim_no} ถูกยกเลิกโดยผู้รับผิดชอบ{$reason}";
            $this->dispatch(
                $claim->requester_user_id,
                $claim->requester_cid,
                $claim->requester_name,
                'borrower',
                null,
                'claim_cancelled',
                $title,
                $msg,
                true,
                $actorId,
                $claim
            );
        }
    }

    /**
     * Notify a staff member that their loan queue slot is open (in-module on /welfare/my-loans + MOPH Alert).
     */
    public function notifyLoanQueueOpened(WelfareLoanQueue $queue, ?int $actorId = null): WelfareNotification
    {
        $title = "เปิดสิทธิ์ขอยืมเงินสวัสดิการแล้ว (คิวที่ {$queue->queue_no})";
        $msg = "เรียน {$queue->full_name}\n"
            . "ผู้รับผิดชอบเงินสวัสดิการได้เปิดสิทธิ์ให้ท่านยื่นขอยืมเงินสวัสดิการแล้ว (ลำดับคิวที่ {$queue->queue_no})"
            . ($queue->note ? "\nหมายเหตุ: {$queue->note}" : '')
            . "\nกรุณาเข้าเมนู \"ขอยืมสวัสดิการ\" ในระบบ SmartData เพื่อกดปุ่ม \"ยื่นความประสงค์ขอยืมเงิน\"";

        $notification = $this->dispatch(
            $queue->user_id,
            $queue->cid,
            $queue->full_name,
            'borrower',
            null,
            'loan_queue_opened',
            $title,
            $msg,
            true,
            $actorId
        );

        $queue->update([
            'notified_at'      => now(),
            'notify_count'     => (int) $queue->notify_count + 1,
            'last_moph_status' => $notification->moph_alert_status,
            'updated_by'       => $actorId ?? auth()->id(),
        ]);

        return $notification;
    }

    /**
     * Notify active welfare officers when a manual income/expense entry is recorded in any passbook.
     */
    public function notifyTransactionRecorded(WelfareTransaction $tx, ?int $actorId = null): void
    {
        if (WelfareSetting::getValue('notify_book_movement', '1') !== '1') {
            return;
        }

        $tx->loadMissing(['account', 'category']);
        $account = $tx->account;
        $bookLabel = match ($account?->account_scope) {
            WelfareAccount::SCOPE_LOAN => 'สมุดบัญชีเงินยืม',
            WelfareAccount::SCOPE_CASH => 'สมุดบัญชีเงินสด',
            default                    => 'สมุดบัญชีรับ-จ่าย',
        };
        $typeLabel = $tx->tx_type === 'income' ? 'รายรับ' : 'รายจ่าย';
        $amountText = number_format((float) $tx->amount, 2);
        $balanceText = $account ? number_format($account->fresh()->current_balance, 2) : '-';
        $dateText = $tx->tx_date ? $this->thaiDate(Carbon::parse($tx->tx_date)) : '-';
        $timeText = $tx->tx_time ? substr((string) $tx->tx_time, 0, 5) . ' น.' : '';
        $actorName = $actorId ? (User::find($actorId)?->name ?? 'เจ้าหน้าที่') : (auth()->user()?->name ?? 'เจ้าหน้าที่');

        $title = "บันทึกรายการ{$typeLabel} ({$bookLabel}) {$amountText} บาท";
        $msg = "สมุดบัญชี: {$bookLabel}" . ($account ? " ({$account->account_name})" : '')
            . "\nประเภท: {$typeLabel} · จำนวน {$amountText} บาท"
            . "\nรายการ: {$tx->title}"
            . ($tx->category ? "\nหมวดหมู่: {$tx->category->name}" : '')
            . ($tx->ref_no ? "\nอ้างอิง: {$tx->ref_no}" : '')
            . "\nวันที่รายการ: {$dateText}" . ($timeText ? " {$timeText}" : '')
            . "\nยอดคงเหลือบัญชีล่าสุด: {$balanceText} บาท"
            . "\nผู้บันทึก: {$actorName}";

        $this->notifyActiveOfficers('book_tx_recorded', $title, $msg, $actorId);
    }

    /**
     * Notify active welfare officers when money is transferred between passbook accounts.
     */
    public function notifyTransferRecorded(
        WelfareAccount $fromAccount,
        WelfareAccount $toAccount,
        float $amount,
        string $txDate,
        string $txTime,
        string $transferGroup,
        ?string $note = null,
        ?int $actorId = null
    ): void {
        if (WelfareSetting::getValue('notify_book_movement', '1') !== '1') {
            return;
        }

        $amountText = number_format($amount, 2);
        $fromBalance = number_format($fromAccount->fresh()->current_balance, 2);
        $toBalance = number_format($toAccount->fresh()->current_balance, 2);
        $dateText = $this->thaiDate(Carbon::parse($txDate));
        $timeText = substr($txTime, 0, 5) . ' น.';
        $actorName = $actorId ? (User::find($actorId)?->name ?? 'เจ้าหน้าที่') : (auth()->user()?->name ?? 'เจ้าหน้าที่');

        $title = "โอนเงินระหว่างบัญชี {$amountText} บาท ({$transferGroup})";
        $msg = "จากบัญชี: {$fromAccount->account_name} (คงเหลือ {$fromBalance} บาท)"
            . "\nไปยังบัญชี: {$toAccount->account_name} (คงเหลือ {$toBalance} บาท)"
            . "\nจำนวนเงิน: {$amountText} บาท"
            . "\nวันที่รายการ: {$dateText} {$timeText}"
            . "\nเลขที่อ้างอิง: {$transferGroup}"
            . ($note ? "\nหมายเหตุ: {$note}" : '')
            . "\nผู้ทำรายการ: {$actorName}";

        $this->notifyActiveOfficers('book_transfer_recorded', $title, $msg, $actorId);
    }

    private function notifyActiveOfficers(string $eventType, string $title, string $message, ?int $actorId = null): void
    {
        foreach (WelfareOfficer::active()->get() as $officer) {
            if (!$officer->notify_in_app && !$officer->notify_moph_alert) {
                continue;
            }
            $this->dispatch(
                $officer->user_id,
                $officer->cid,
                $officer->full_name,
                'officer',
                null,
                $eventType,
                $title,
                $message,
                (bool) $officer->notify_moph_alert,
                $actorId
            );
        }
    }

    private function thaiDate($date): string
    {
        $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $d = (int) $date->format('j');
        $m = (int) $date->format('n');
        $y = (int) $date->format('Y') + 543;

        return "{$d} {$months[$m]} {$y}";
    }
}
