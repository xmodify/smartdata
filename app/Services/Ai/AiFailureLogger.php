<?php

namespace App\Services\Ai;

use App\Models\AiChatMessage;
use App\Models\AiFailureLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * บันทึกคำถามที่ดองกี้ตอบพลาด/ต้องแก้ เพื่อใช้ปรับปรุงโมดูลและเทียบโมเดล (เช่น ตอน GB10 มาถึง)
 * ไม่เก็บผลลัพธ์ข้อมูล (rows) — เก็บเฉพาะคำถาม SQL สาเหตุ และปิดเลขบัตร/เบอร์โทรในคำถาม
 */
class AiFailureLogger
{
    /** ตัดสินจากผลของ Go ว่าเป็นเคสที่ควรเก็บหรือไม่ แล้วบันทึก (ล้มเหลวเงียบ ๆ ไม่กระทบการตอบ) */
    public function recordFromResult(array $go, array $ctx): ?AiFailureLog
    {
        $kind = $this->classify($go);
        if ($kind === null) {
            return null;
        }

        return $this->write($kind, $go, $ctx);
    }

    /** ผู้ใช้กด "คำตอบไม่ถูกต้อง" ที่ข้อความตอบนั้น */
    public function recordThumbsDown(AiChatMessage $answer, ?int $userId, ?string $note, ?string $provider = null): ?AiFailureLog
    {
        if (!Schema::hasTable('ai_failure_logs')) {
            return null;
        }
        $question = AiChatMessage::where('session_id', $answer->session_id)
            ->where('role', 'user')->where('id', '<', $answer->id)->orderByDesc('id')->value('content');
        $session = $answer->session()->first();

        return AiFailureLog::updateOrCreate(
            ['message_id' => $answer->id, 'kind' => 'thumbs_down', 'user_id' => $userId],
            [
                'module_code' => $session?->module_code,
                'provider' => $provider,
                'question' => $this->mask((string) $question),
                'reason' => $note !== null ? mb_substr(trim($note), 0, 1000) : null,
                'final_sql' => $answer->generated_sql,
            ]
        );
    }

    public function classify(array $go): ?string
    {
        $mode = (string) ($go['mode'] ?? '');
        if ($mode === 'redirect') {
            return null;
        }
        $ok = (bool) ($go['success'] ?? false);

        if (!$ok) {
            $err = (string) ($go['raw_error'] ?? '') . ' ' . (string) ($go['content'] ?? '');
            // โควตา/บริการไม่พร้อม ไม่ใช่ปัญหาคุณภาพคำตอบ — ไม่เก็บ
            if (str_contains($err, 'โควตา') || str_contains($err, 'ไม่สามารถเชื่อมต่อโมเดล') || str_contains($err, 'ไม่พร้อมใช้งาน')) {
                return null;
            }

            return str_contains($err, 'ความปลอดภัย') || str_contains($err, 'PDPA') ? 'refused' : 'error';
        }
        if ($mode !== 'sql') {
            return null;
        }
        if (($go['empty_review'] ?? '') === 'fixed' || (int) ($go['repair_rounds'] ?? 0) > 0) {
            return 'repaired';
        }
        if ((int) ($go['count'] ?? 0) === 0 && !empty($go['sql'])) {
            return 'empty';
        }

        return null;
    }

    protected function write(string $kind, array $go, array $ctx): ?AiFailureLog
    {
        if (!Schema::hasTable('ai_failure_logs')) {
            return null;
        }
        try {
            $reason = trim((string) ($go['raw_error'] ?? ''));
            if ($reason === '' && ($go['empty_review'] ?? '') !== '') {
                $reason = 'ผลว่างเมื่อรันครั้งแรก — ' . ($go['empty_review'] === 'fixed' ? 'ตรวจเงื่อนไขใหม่แล้วเจอข้อมูล' : 'ตรวจเงื่อนไขใหม่แล้วยังว่าง');
            }

            return AiFailureLog::create([
                'message_id' => $ctx['message_id'] ?? null,
                'user_id' => $ctx['user_id'] ?? null,
                'module_code' => $ctx['module_code'] ?? ($go['module_code'] ?? null),
                'kind' => $kind,
                'provider' => $ctx['provider'] ?? null,
                'model' => isset($go['model']) ? mb_substr((string) $go['model'], 0, 100) : null,
                'question' => $this->mask((string) ($ctx['question'] ?? '')),
                'reason' => $reason !== '' ? mb_substr($reason, 0, 2000) : null,
                'first_sql' => $go['first_sql'] ?? null,
                'final_sql' => $go['sql'] ?? null,
                'repair_rounds' => min(255, (int) ($go['repair_rounds'] ?? 0)),
                'execution_ms' => isset($go['execution_ms']) ? (int) $go['execution_ms'] : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('AiFailureLogger: ' . $e->getMessage());

            return null;
        }
    }

    /** ปิดเลขบัตรประชาชน 13 หลักและเบอร์โทรในคำถาม (PDPA) */
    public function mask(string $text): string
    {
        $text = preg_replace('/\b\d{1}-?\d{4}-?\d{5}-?\d{2}-?\d{1}\b/u', '[เลขบัตร]', $text);
        $text = preg_replace('/\b0\d{1,2}-?\d{3}-?\d{4}\b/u', '[เบอร์โทร]', $text);

        return mb_substr((string) $text, 0, 2000);
    }
}
