<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\AiLineGroup;
use App\Models\AiLineUser;
use App\Services\Ai\LineOaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * LINE OA Webhook receiver: POST /api/line/webhook
 *
 * Flow: LINE Group -> LINE Platform -> Laravel Webhook (verify signature + group whitelist)
 *       -> Go AI Service (127.0.0.1:8090) -> PDPA-safe answer -> LINE Reply API.
 */
class LineWebhookController extends Controller
{
    public function __construct(protected LineOaService $lineService)
    {
    }

    public function handle(Request $request)
    {
        $rawBody = (string) $request->getContent();
        $signature = (string) $request->header('X-Line-Signature', '');

        if (!$this->lineService->verifySignature($rawBody, $signature)) {
            Log::warning('LINE webhook rejected: invalid X-Line-Signature', [
                'ip' => $request->ip(),
                'has_signature' => $signature !== '',
                'secret_configured' => $this->lineService->channelSecret() !== '',
            ]);

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return response()->json(['error' => 'Invalid JSON'], 400);
        }

        $events = $payload['events'] ?? [];
        // LINE Developers Console "Verify" sends an empty events array — always return 200 OK
        if (empty($events) || !$this->lineService->isEnabled()) {
            Log::info('LINE webhook ping OK', [
                'ip' => $request->ip(),
                'events_count' => count($events),
                'line_enabled' => $this->lineService->isEnabled(),
            ]);

            return response()->json(['ok' => true]);
        }

        if (!Schema::hasTable('ai_line_groups')) {
            Log::warning('LINE webhook skipped: ai_line_groups table does not exist yet.');

            return response()->json(['ok' => true]);
        }

        foreach ($events as $event) {
            try {
                $this->processEvent($event);
            } catch (\Throwable $e) {
                Log::error('LINE webhook event error: ' . $e->getMessage());
            }
        }

        return response()->json(['ok' => true]);
    }

    protected function processEvent(array $event): void
    {
        $type = (string) ($event['type'] ?? '');
        $source = (array) ($event['source'] ?? []);
        $sourceType = (string) ($source['type'] ?? 'group');
        $groupId = (string) ($source['groupId'] ?? $source['roomId'] ?? $source['userId'] ?? '');
        $replyToken = (string) ($event['replyToken'] ?? '');

        if ($groupId === '') {
            return;
        }

        // Auto-register group when bot is invited (pending Admin approval)
        if ($type === 'join') {
            $group = $this->upsertGroup($groupId, $sourceType);
            if ($replyToken !== '' && !$group->is_active) {
                $this->lineService->replyText(
                    $replyToken,
                    "สวัสดีครับ ผมคือดองกี้ AI ประจำโรงพยาบาล 🫏\n"
                    . "บันทึกกลุ่มนี้เข้าสู่ระบบแล้ว (รหัสกลุ่ม: {$groupId})\n"
                    . "กรุณาให้ผู้ดูแลระบบ SmartData อนุมัติและเลือกโมดูลประจำกลุ่มที่หน้า ตั้งค่า AI Engine ก่อนเริ่มใช้งานครับ"
                );
            }

            return;
        }

        if ($type !== 'message' || (($event['message']['type'] ?? '') !== 'text')) {
            return;
        }

        $text = (string) ($event['message']['text'] ?? '');

        // 1:1 Direct Chat with Hospital Staff (linked to SmartData user via 6-digit OTP; enforces live RBAC + allow_copilot)
        if ($sourceType === 'user') {
            $this->processDirectUserMessage($groupId, $text, $replyToken);

            return;
        }

        // Group / Room Chat (Admin Group Whitelist: 1 group = 1 module + trigger keyword required)
        $question = $this->lineService->extractPrompt($text);
        if ($question === null) {
            return; // Normal chatter in LINE group — ignore silently
        }

        $group = $this->upsertGroup($groupId, $sourceType);

        if (!$group->is_active || empty($group->module_code)) {
            if ($replyToken !== '') {
                $this->lineService->replyText(
                    $replyToken,
                    "🫏 กลุ่มนี้ยังไม่ได้รับอนุมัติหรือยังไม่ได้ผูกโมดูลดองกี้ครับ\n"
                    . "รหัสกลุ่ม: {$groupId}\n"
                    . "กรุณาแจ้ง Admin ไปเปิดสิทธิ์และเลือกโมดูลที่หน้า SmartData → ตั้งค่า AI Engine → LINE OA ครับ"
                );
            }

            return;
        }

        // Anti-spam lock per group (prevents overlapping LLM queries in the same group)
        $lock = Cache::lock('line_donkey_group_' . md5($groupId), 25);
        if (!$lock->get()) {
            if ($replyToken !== '') {
                $this->lineService->replyText($replyToken, '⏳ ดองกี้กำลังหาคำตอบให้คำถามก่อนหน้าในกลุ่มนี้อยู่ รอสักครู่แล้วถามใหม่นะครับ');
            }

            return;
        }

        try {
            $res = $this->lineService->handleGroupQuestion($group, $question);
            if ($replyToken !== '' && !empty($res['reply'])) {
                $this->lineService->replyText($replyToken, $res['reply']);
            }
        } finally {
            $lock->release();
        }
    }

    protected function processDirectUserMessage(string $lineUserId, string $text, string $replyToken): void
    {
        $trimmed = trim($text);

        // 1. Check for 6-digit account linking command: "link 123456", "/link 123456", or bare "123456"
        if (preg_match('/^(?:\/?link\s+)?(\d{6})$/i', $trimmed, $m)) {
            $linkRes = $this->lineService->linkUserByCode($lineUserId, $m[1]);
            if ($replyToken !== '') {
                $msgs = [['type' => 'text', 'text' => $linkRes['reply']]];
                if (!empty($linkRes['flex'])) {
                    $msgs[] = $linkRes['flex'];
                }
                $this->lineService->replyMessages($replyToken, $msgs, $linkRes['quick_replies'] ?? []);
            }

            return;
        }

        if (!Schema::hasTable('ai_line_users')) {
            return;
        }

        $lineUser = AiLineUser::with('user')->where('line_user_id', $lineUserId)->first();
        if (!$lineUser || !$lineUser->isLinked()) {
            if ($replyToken !== '') {
                $this->lineService->replyText(
                    $replyToken,
                    "สวัสดีครับ ผมคือดองกี้ AI ประจำโรงพยาบาล 🫏\n\n"
                    . "เพื่อความปลอดภัยของข้อมูลโรงพยาบาล การแชตส่วนตัวเปิดให้เฉพาะเจ้าหน้าที่ที่มีบัญชี SmartData เท่านั้นครับ\n\n"
                    . "วิธีผูกบัญชี (ทำครั้งเดียว):\n"
                    . "1. เข้าสู่ระบบ SmartData → เปิดหน้าแชตดองกี้\n"
                    . "2. กดปุ่ม \"ผูก LINE\" เพื่อรับรหัส 6 หลัก\n"
                    . "3. นำรหัสมาส่งในแชตนี้ เช่น link 123456"
                );
            }

            return;
        }

        $lock = Cache::lock('line_donkey_user_' . md5($lineUserId), 25);
        if (!$lock->get()) {
            if ($replyToken !== '') {
                $this->lineService->replyText($replyToken, '⏳ ดองกี้กำลังประมวลผลคำถามก่อนหน้าของคุณอยู่ รอสักครู่นะครับ');
            }

            return;
        }

        try {
            $res = $this->lineService->handleDirectUserMessage($lineUser, $trimmed);
            if ($replyToken !== '') {
                if (!empty($res['flex'])) {
                    $this->lineService->replyMessages($replyToken, [$res['flex']], $res['quick_replies'] ?? []);
                } elseif (!empty($res['reply'])) {
                    $this->lineService->replyText($replyToken, $res['reply'], $res['quick_replies'] ?? []);
                }
            }
        } finally {
            $lock->release();
        }
    }

    protected function upsertGroup(string $groupId, string $sourceType): AiLineGroup
    {
        $group = AiLineGroup::firstOrNew(['group_id' => $groupId]);
        if (!$group->exists) {
            $group->source_type = $sourceType;
            $group->is_active = false;
            $group->message_count = 0;
        }
        if (empty($group->group_name) && $sourceType === 'group') {
            $name = $this->lineService->fetchGroupName($groupId);
            if ($name !== null) {
                $group->group_name = $name;
            }
        }
        $group->save();

        return $group;
    }
}
