<?php

namespace App\Http\Controllers\Smartdata;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WelfareLoanQueue;
use App\Models\WelfareSetting;
use App\Services\WelfareNotificationService;
use Illuminate\Http\Request;

class WelfareLoanQueueController extends Controller
{
    public function __construct(private WelfareNotificationService $notifier)
    {
    }

    /**
     * หน้าจัดการคิวและผู้มีสิทธิ์ยืมเงินสวัสดิการ (สำหรับผู้รับผิดชอบ)
     */
    public function index(Request $request)
    {
        $statusFilter = trim((string) $request->query('status', 'all'));
        $query = WelfareLoanQueue::with(['user', 'loan'])->orderBy('queue_no')->orderBy('id');
        if (in_array($statusFilter, [
            WelfareLoanQueue::STATUS_WAITING,
            WelfareLoanQueue::STATUS_OPEN,
            WelfareLoanQueue::STATUS_USED,
            WelfareLoanQueue::STATUS_SUSPENDED,
        ], true)) {
            $query->where('status', $statusFilter);
        } else {
            $statusFilter = 'all';
        }

        $loanQueues = $query->get();
        $allQueues = WelfareLoanQueue::query()->get(['status']);
        $stats = [
            'waiting'   => $allQueues->where('status', WelfareLoanQueue::STATUS_WAITING)->count(),
            'open'      => $allQueues->where('status', WelfareLoanQueue::STATUS_OPEN)->count(),
            'used'      => $allQueues->where('status', WelfareLoanQueue::STATUS_USED)->count(),
            'suspended' => $allQueues->where('status', WelfareLoanQueue::STATUS_SUSPENDED)->count(),
        ];

        $requireLoanQueue = WelfareSetting::getValue('require_loan_queue', '1') === '1';
        $nextQueueNo = WelfareLoanQueue::nextQueueNo();
        [$welfareNotifications, $unreadNotificationCount] = WelfareController::loadUserNotifications();

        return view('smartdata.welfare.loan_queues', compact(
            'loanQueues',
            'stats',
            'statusFilter',
            'requireLoanQueue',
            'nextQueueNo',
            'welfareNotifications',
            'unreadNotificationCount'
        ));
    }

    /**
     * เปิด/ปิดโหมดจำกัดสิทธิ์ยื่นขอยืมเฉพาะผู้ที่เปิดสิทธิ์ในคิว
     */
    public function updateMode(Request $request)
    {
        $enabled = $request->boolean('require_loan_queue');
        WelfareSetting::setValue('require_loan_queue', $enabled ? '1' : '0');

        return back()->with('success', $enabled
            ? 'เปิดโหมดจำกัดสิทธิ์ยื่นขอยืมเฉพาะผู้ที่เปิดสิทธิ์ในคิวเรียบร้อยแล้ว'
            : 'ปิดโหมดคิวเรียบร้อยแล้ว (เจ้าหน้าที่ที่เปิดใช้งานทุกคนยื่นขอยืมได้)');
    }

    /**
     * เพิ่มรายชื่อเจ้าหน้าที่เข้าคิวผู้มีสิทธิ์ยืมเงินสวัสดิการ
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id'    => 'nullable|exists:users,id',
            'cid'        => 'nullable|string|max:20',
            'full_name'  => 'required|string|max:200',
            'position'   => 'nullable|string|max:200',
            'department' => 'nullable|string|max:200',
            'queue_no'   => 'nullable|integer|min:1|max:99999',
            'status'     => 'required|in:waiting,open,suspended',
            'note'       => 'nullable|string|max:500',
        ]);

        $cid = trim((string) ($validated['cid'] ?? ''));
        $userId = $validated['user_id'] ?? null;
        if ($userId && $cid === '') {
            $cid = trim((string) User::where('id', $userId)->value('username'));
        } elseif (!$userId && $cid !== '') {
            $userId = User::where('username', $cid)->value('id');
        }

        if ($userId || $cid !== '') {
            $duplicate = WelfareLoanQueue::where(function ($q) use ($userId, $cid) {
                if ($userId) {
                    $q->where('user_id', $userId);
                }
                if ($cid !== '') {
                    $userId ? $q->orWhere('cid', $cid) : $q->where('cid', $cid);
                }
            })->whereIn('status', [WelfareLoanQueue::STATUS_WAITING, WelfareLoanQueue::STATUS_OPEN])->first();

            if ($duplicate) {
                return back()->with('error', "คุณ {$duplicate->full_name} มีรายชื่ออยู่ในคิวที่ {$duplicate->queue_no} ({$duplicate->statusLabel()}) แล้ว");
            }
        }

        $queue = WelfareLoanQueue::create([
            'user_id'    => $userId,
            'cid'        => $cid !== '' ? $cid : null,
            'full_name'  => trim($validated['full_name']),
            'position'   => ($validated['position'] ?? null) ?: null,
            'department' => ($validated['department'] ?? null) ?: null,
            'queue_no'   => (int) ($validated['queue_no'] ?? WelfareLoanQueue::nextQueueNo()),
            'status'     => $validated['status'],
            'note'       => ($validated['note'] ?? null) ?: null,
            'opened_at'  => $validated['status'] === WelfareLoanQueue::STATUS_OPEN ? now() : null,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        $msg = "เพิ่ม {$queue->full_name} เข้าคิวที่ {$queue->queue_no} ({$queue->statusLabel()}) เรียบร้อยแล้ว";

        if ($queue->status === WelfareLoanQueue::STATUS_OPEN && $request->boolean('send_notify')) {
            $notif = $this->notifier->notifyLoanQueueOpened($queue, auth()->id());
            $msg .= ' · ' . $this->formatNotifyStatus($notif->moph_alert_status);
        }

        return back()->with('success', $msg);
    }

    /**
     * แก้ไขลำดับคิว สถานะ และหมายเหตุ
     */
    public function update(Request $request, int $id)
    {
        $queue = WelfareLoanQueue::findOrFail($id);

        $validated = $request->validate([
            'queue_no' => 'required|integer|min:1|max:99999',
            'status'   => 'required|in:waiting,open,used,suspended',
            'note'     => 'nullable|string|max:500',
        ]);

        $data = [
            'queue_no'   => (int) $validated['queue_no'],
            'status'     => $validated['status'],
            'note'       => ($validated['note'] ?? null) ?: null,
            'updated_by' => auth()->id(),
        ];

        if ($validated['status'] === WelfareLoanQueue::STATUS_OPEN && $queue->status !== WelfareLoanQueue::STATUS_OPEN) {
            $data['opened_at'] = now();
        }
        if ($validated['status'] !== WelfareLoanQueue::STATUS_USED && $queue->status === WelfareLoanQueue::STATUS_USED) {
            $data['loan_id'] = null;
            $data['used_at'] = null;
        }

        $queue->update($data);

        return back()->with('success', "อัปเดตคิวที่ {$queue->queue_no} ({$queue->full_name}) เรียบร้อยแล้ว");
    }

    /**
     * เปลี่ยนสถานะคิวแบบด่วน (เปิดสิทธิ์ / รอคิว / ระงับ)
     */
    public function updateStatus(Request $request, int $id)
    {
        $queue = WelfareLoanQueue::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:waiting,open,used,suspended',
        ]);

        $data = [
            'status'     => $validated['status'],
            'updated_by' => auth()->id(),
        ];
        if ($validated['status'] === WelfareLoanQueue::STATUS_OPEN) {
            $data['opened_at'] = now();
            if ($queue->status === WelfareLoanQueue::STATUS_USED) {
                $data['loan_id'] = null;
                $data['used_at'] = null;
            }
        }

        $queue->update($data);

        $msg = "เปลี่ยนสถานะคิวที่ {$queue->queue_no} ({$queue->full_name}) เป็น \"{$queue->statusLabel()}\" เรียบร้อยแล้ว";
        if ($validated['status'] === WelfareLoanQueue::STATUS_OPEN && $request->boolean('send_notify')) {
            $notif = $this->notifier->notifyLoanQueueOpened($queue, auth()->id());
            $msg .= ' · ' . $this->formatNotifyStatus($notif->moph_alert_status);
        }

        return back()->with('success', $msg);
    }

    /**
     * ส่งแจ้งเตือนเปิดสิทธิ์ (หน้าขอยืมสวัสดิการ + MOPH Alert) ให้เจ้าหน้าที่ตามคิว
     */
    public function notify(int $id)
    {
        $queue = WelfareLoanQueue::findOrFail($id);

        if ($queue->status !== WelfareLoanQueue::STATUS_OPEN) {
            return back()->with('error', 'กรุณาเปิดสิทธิ์ให้คิวนี้ก่อนส่งแจ้งเตือนเปิดสิทธิ์ขอยืมเงิน');
        }

        $notif = $this->notifier->notifyLoanQueueOpened($queue, auth()->id());

        return back()->with('success',
            "ส่งแจ้งเตือนไปยัง {$queue->full_name} (คิวที่ {$queue->queue_no}) หน้าขอยืมสวัสดิการแล้ว · "
            . $this->formatNotifyStatus($notif->moph_alert_status)
        );
    }

    public function destroy(int $id)
    {
        $queue = WelfareLoanQueue::findOrFail($id);
        $name = $queue->full_name;
        $queueNo = $queue->queue_no;
        $queue->delete();

        return back()->with('success', "ลบรายชื่อ {$name} (คิวที่ {$queueNo}) ออกจากรายการคิวเรียบร้อยแล้ว");
    }

    private function formatNotifyStatus(?string $status): string
    {
        return match ($status) {
            'sent'   => 'MOPH Alert ส่งสำเร็จ',
            'failed' => 'MOPH Alert ส่งไม่สำเร็จ (ตรวจสอบการตั้งค่าคีย์หรือการเชื่อมโยงหมอพร้อม)',
            default  => 'ไม่ได้ส่ง MOPH Alert (ไม่มีเลขบัตรประชาชน 13 หลัก หรือปิด MOPH Alert อยู่)',
        };
    }
}
