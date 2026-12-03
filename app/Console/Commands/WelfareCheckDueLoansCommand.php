<?php

namespace App\Console\Commands;

use App\Services\WelfareNotificationService;
use Illuminate\Console\Command;

class WelfareCheckDueLoansCommand extends Command
{
    protected $signature = 'welfare:check-due-loans';

    protected $description = 'ตรวจสอบรายการยืมเงินสวัสดิการที่ใกล้ครบกำหนดหรือเกินกำหนดคืน และส่งแจ้งเตือนในระบบ + MOPH Alert';

    public function handle(WelfareNotificationService $service): int
    {
        $result = $service->checkAndSendDueReminders();
        $this->info("Welfare due check completed: upcoming={$result['upcoming']}, overdue={$result['overdue']}");

        return self::SUCCESS;
    }
}
