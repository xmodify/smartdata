<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Http\Controllers\MophNotify\ServiceController;
use App\Http\Controllers\MophNotify\ReplicationController;
use App\Http\Controllers\MophNotify\BackupController;
use App\Http\Controllers\MophNotify\AuditEmrController;

// Default inspiring quote command
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Laravel Task Scheduler
|--------------------------------------------------------------------------
|
| Define your scheduled tasks directly in the code.
| To activate these tasks, you only need to configure EXACTLY ONE
| Windows Task Scheduler job to run:
|
| powershell -Command "php d:\Project Laravel\smartdata\artisan schedule:run"
|
| running every 1 minute.
|
*/

// 1. ส่งสถิติเวรดึก (ตรวจงาน 00.00-08.00 น.) ส่งเวลา 08:00 น.
Schedule::call(function () {
    app(ServiceController::class)->service_night();
})->dailyAt('08:00');

// 2. ส่งสถิติเวรเช้า (ตรวจงาน 08.00-16.00 น.) ส่งเวลา 16:00 น.
Schedule::call(function () {
    app(ServiceController::class)->service_morning();
})->dailyAt('16:00');

// 3. ส่งสถิติเวรบ่าย (ตรวจงาน 16.00-24.00 น.) ส่งเวลา 00:01 น. (เที่ยงคืน 1 นาที ของวันถัดไป)
Schedule::call(function () {
    app(ServiceController::class)->service_afternoon();
})->dailyAt('00:01');

// 4. ตรวจสอบ MySQL Replication (Master-Slaves) ทุกๆ 10 นาที
Schedule::call(function () {
    app(ReplicationController::class)->check(request());
})->everyTenMinutes();

// 5. ตรวจสอบสถานะการสำรองข้อมูล (Backup HOSxP) ทุกๆ 10 นาที
Schedule::call(function () {
    app(BackupController::class)->check(request());
})->everyTenMinutes();

// 6. ส่งรายงาน EMR Audit วันละ 2 เวลา: 08:00 น. และ 20:00 น.
Schedule::call(function () {
    app(AuditEmrController::class)->check(request());
})->dailyAt('07:00');

Schedule::call(function () {
    app(AuditEmrController::class)->check(request());
})->dailyAt('19:00');

// 7. สำรองฐานข้อมูล SmartData อัตโนมัติ (.sql.gz) ทุกวันเวลา 02:00 น.
Schedule::command('db:backup')->dailyAt('02:00');

// 7.1 ตรวจสอบรายการยืมเงินสวัสดิการใกล้ครบกำหนด/เกินกำหนด ทุกวันเวลา 08:30 น.
Schedule::command('welfare:check-due-loans')->dailyAt('08:30');

// 7.2 แจ้งเตือนตัวชี้วัด Smart KPI ค้างส่งผ่าน MOPH Alert (วันที่ 1, 8 และ 11 ของเดือน เวลา 08:30 น.)
Schedule::command('kpi:send-reminders')->dailyAt('08:30')->withoutOverlapping();

// 8. Heartbeat ตรวจสอบความเคลื่อนไหวของ Scheduler ทุกๆ 1 นาที
Schedule::call(function () {
    $nowStr = now()->toDateTimeString();
    cache(['scheduler_last_run' => $nowStr], now()->addDays(7));
    @file_put_contents(storage_path('framework/scheduler_heartbeat.txt'), $nowStr);
})->everyMinute();

// 9. Watchdog ดูแล Go AI Microservice (smartdata-ai) ให้ทำงานอัตโนมัติ (รันตรงจาก bin/ หลัง reboot หรือหลุด)
Schedule::command('ai:ensure-running')->everyMinute()->withoutOverlapping();
Schedule::command('ai:check-alerts')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('ai:prune-attachments --days=30')->dailyAt('03:15')->withoutOverlapping();

// 10. Server Monitor ตรวจเครื่อง Offline, ส่ง MOPH Alert และล้างข้อมูล Metric เก่าตาม Retention
Schedule::command('server-monitor:check')->everyMinute()->withoutOverlapping();

