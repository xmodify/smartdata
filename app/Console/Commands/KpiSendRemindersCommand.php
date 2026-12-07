<?php

namespace App\Console\Commands;

use App\Services\Kpi\KpiAlertService;
use Illuminate\Console\Command;

class KpiSendRemindersCommand extends Command
{
    protected $signature = 'kpi:send-reminders
        {--force : ส่งแจ้งเตือนทันทีโดยไม่รอวันที่ 1, 8, 11 และไม่ติดกันส่งซ้ำรายวัน}
        {--year= : ระบุปีงบประมาณ พ.ศ. ที่ต้องการตรวจ}';

    protected $description = 'ตรวจสอบตัวชี้วัด Smart KPI ที่ค้างส่งและแจ้งเตือนผู้รับผิดชอบผ่าน MOPH Alert';

    public function handle(KpiAlertService $service): int
    {
        $year = $this->option('year') !== null ? (int) $this->option('year') : null;
        $force = (bool) $this->option('force');

        $result = $service->runScheduled($force, $year);
        if (!$result['ran']) {
            $this->info("Smart KPI reminder skipped (day={$result['day']}, schedule days=" . implode(',', array_keys(KpiAlertService::SCHEDULE_DAYS)) . ')');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Smart KPI reminder (%s): recipients=%d sent=%d failed=%d skipped_no_cid=%d skipped_already_sent=%d items=%d unassigned=%d',
            $result['mode'],
            $result['recipients'],
            $result['sent'],
            $result['failed'],
            $result['skipped_no_cid'],
            $result['skipped_already_sent'],
            $result['items_count'],
            $result['unassigned_items']
        ));

        return self::SUCCESS;
    }
}
