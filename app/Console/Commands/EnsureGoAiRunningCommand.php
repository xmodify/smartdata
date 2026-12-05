<?php

namespace App\Console\Commands;

use App\Models\AiSetting;
use App\Services\Ai\GoAiProcessManager;
use Illuminate\Console\Command;

/**
 * Watchdog / CLI helper to start, restart, or stop the bundled smartdata-ai Go microservice
 * directly from SmartData's `bin/` directory. Runs every minute via Laravel Scheduler.
 */
class EnsureGoAiRunningCommand extends Command
{
    protected $signature = 'ai:ensure-running {--restart : Force restart smartdata-ai (e.g. after updating binary)} {--stop : Stop the SmartData-managed smartdata-ai process}';

    protected $description = 'ตรวจสอบและเปิด/รีสตาร์ต Go AI Microservice (smartdata-ai) จากโฟลเดอร์ SmartData อัตโนมัติ';

    public function handle(GoAiProcessManager $manager): int
    {
        if ($this->option('stop')) {
            $res = $manager->stop();
            $this->info($res['message']);

            return self::SUCCESS;
        }

        $forceRestart = (bool) $this->option('restart');

        if (!$forceRestart && !AiSetting::isCopilotEnabled()) {
            $this->line('SmartData Copilot ถูกปิดใช้งานอยู่ — ข้ามการเปิด Go AI Service');

            return self::SUCCESS;
        }

        $res = $manager->ensureRunning($forceRestart);

        if ($res['success']) {
            $this->info($res['message']);

            return self::SUCCESS;
        }

        $this->error($res['message']);
        if (!empty($res['log_tail'])) {
            $this->line("--- Last log lines ---\n" . $res['log_tail']);
        }

        return self::FAILURE;
    }
}
