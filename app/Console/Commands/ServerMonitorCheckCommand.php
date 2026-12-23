<?php

namespace App\Console\Commands;

use App\Services\ServerMonitor\ServerMonitorService;
use Illuminate\Console\Command;

class ServerMonitorCheckCommand extends Command
{
    protected $signature = 'server-monitor:check';

    protected $description = 'ตรวจสอบเครื่อง Server ที่ Offline, ส่ง MOPH Alert และล้างข้อมูล Metric เก่า';

    public function handle(ServerMonitorService $service): int
    {
        $res = $service->checkOfflineHostsAndPrune();
        $this->line("Checked {$res['checked']} host(s), offline: {$res['offline']}, pruned: {$res['pruned']}");

        return self::SUCCESS;
    }
}
