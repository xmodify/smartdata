<?php

namespace App\Console\Commands;

use App\Models\AiChatMessage;
use App\Models\AiSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * ลบรูปภาพแนบในแชทดองกี้ที่เก่าเกินกำหนดออกจาก private disk (`storage/app/private/ai_attachments`)
 * พร้อมล้าง metadata ใน `ai_chat_messages.attachments` และเก็บกวาดไฟล์กำพร้า/โฟลเดอร์ว่าง
 */
class PruneAiAttachmentsCommand extends Command
{
    protected $signature = 'ai:prune-attachments
                            {--days= : จำนวนวันที่เก็บไฟล์ (ค่าเริ่มต้นจาก ai_settings หรือ 30 วัน)}
                            {--dry-run : แสดงรายการที่จะลบโดยไม่ลบจริง}';

    protected $description = 'ลบรูปภาพแนบเก่าในแชทดองกี้ (storage/app/private/ai_attachments) เพื่อไม่ให้เปลืองพื้นที่ดิสก์';

    private const BASE_DIR = 'ai_attachments';

    public function handle(): int
    {
        $daysOpt = $this->option('days');
        if ($daysOpt !== null && $daysOpt !== '') {
            $days = max(1, (int) $daysOpt);
        } else {
            $settingDays = Schema::hasTable('ai_settings')
                ? (int) AiSetting::get('ai_attachment_retention_days', 30)
                : 30;
            $days = $settingDays >= 1 ? $settingDays : 30;
        }

        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);
        $cutoffTs = $cutoff->timestamp;
        $disk = Storage::disk('local');

        $deletedFiles = 0;
        $freedBytes = 0;
        $updatedMessages = 0;

        // 1. ล้างไฟล์และ metadata จากข้อความใน ai_chat_messages ที่เก่ากว่า cutoff
        if (Schema::hasTable('ai_chat_messages') && Schema::hasColumn('ai_chat_messages', 'attachments')) {
            AiChatMessage::whereNotNull('attachments')
                ->where('created_at', '<', $cutoff)
                ->select(['id', 'attachments'])
                ->chunkById(100, function ($messages) use ($disk, $dryRun, &$deletedFiles, &$freedBytes, &$updatedMessages) {
                    foreach ($messages as $msg) {
                        $items = is_array($msg->attachments) ? $msg->attachments : [];
                        foreach ($items as $att) {
                            $path = (string) ($att['path'] ?? '');
                            if ($path === '' || !str_starts_with($path, self::BASE_DIR . '/')) {
                                continue;
                            }
                            if ($disk->exists($path)) {
                                $freedBytes += (int) $disk->size($path);
                                $deletedFiles++;
                                if (!$dryRun) {
                                    $disk->delete($path);
                                }
                            }
                        }
                        $updatedMessages++;
                        if (!$dryRun) {
                            AiChatMessage::whereKey($msg->id)->update(['attachments' => null]);
                        }
                    }
                });
        }

        // 2. เก็บกวาดไฟล์กำพร้าใต้ storage/app/private/ai_attachments ที่เก่ากว่า cutoff
        if ($disk->exists(self::BASE_DIR)) {
            foreach ($disk->allFiles(self::BASE_DIR) as $path) {
                if (!str_starts_with($path, self::BASE_DIR . '/')) {
                    continue;
                }
                if ((int) $disk->lastModified($path) < $cutoffTs) {
                    $freedBytes += (int) $disk->size($path);
                    $deletedFiles++;
                    if (!$dryRun) {
                        $disk->delete($path);
                    }
                }
            }

            // ลบโฟลเดอร์ย่อยที่ว่างเปล่า
            if (!$dryRun) {
                $dirs = $disk->allDirectories(self::BASE_DIR);
                rsort($dirs); // ลบจากชั้นในสุดขึ้นนอกสุด
                foreach ($dirs as $dir) {
                    if (empty($disk->allFiles($dir))) {
                        $disk->deleteDirectory($dir);
                    }
                }
            }
        }

        $mb = number_format($freedBytes / 1048576, 2);
        $prefix = $dryRun ? '[DRY-RUN] จะลบ' : 'ลบเรียบร้อย';
        $this->info("{$prefix}: {$deletedFiles} ไฟล์ ({$mb} MB) · ล้าง metadata {$updatedMessages} ข้อความ (เก็บรูปไม่เกิน {$days} วัน)");

        return self::SUCCESS;
    }
}
