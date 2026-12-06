<?php

namespace App\Console\Commands;

use App\Models\BmsSession;
use App\Services\Bms\BmsSessionService;
use Illuminate\Console\Command;

class BmsAddSessionCommand extends Command
{
    protected $signature = 'bms:add-session {session_id : bms-session-id จาก HOSxP}';

    protected $description = 'ตรวจสอบ bms-session-id กับ BMS แล้วเก็บเข้า Session Pool (ใช้ทดสอบ)';

    public function handle(BmsSessionService $bms): int
    {
        try {
            $data = $bms->resolve((string) $this->argument('session_id'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (!$data || empty($data['bms_session_code'])) {
            $this->error('Session ไม่ถูกต้องหรือหมดอายุ');

            return self::FAILURE;
        }

        $s = BmsSession::storeOrUpdateSession($data);
        $this->info("บันทึกแล้ว: {$s->maskedId()} ผู้ใช้ {$s->user_name} รพ. {$s->hospital_code} หมดอายุ {$s->expires_at}");

        return self::SUCCESS;
    }
}
