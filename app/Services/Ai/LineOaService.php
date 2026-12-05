<?php

namespace App\Services\Ai;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\AiLineGroup;
use App\Models\AiLineUser;
use App\Models\AiSetting;
use App\Models\User;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * LINE OA Messaging API bridge for Donkey AI (LINE Group -> Laravel Webhook -> Go AI Service -> Reply).
 *
 * Enforces:
 *  - HMAC-SHA256 X-Line-Signature verification
 *  - Explicit admin group whitelist (`ai_line_groups.is_active = 1`)
 *  - 1 LINE Group = 1 isolated Donkey module (no global fallback)
 *  - Trigger prefix filtering so normal group chatter is never sent to LLM
 *  - Full PDPA Guardrail & masking via Go AI Service
 */
class LineOaService
{
    public const DEFAULT_TRIGGERS = 'ดองกี้,@ดองกี้,/ai,donkey';

    public function __construct(
        protected ModuleAgentRegistry $registry,
        protected GoAiClient $goClient,
        protected ChatOrchestrator $orchestrator
    ) {
    }

    public function isEnabled(): bool
    {
        return AiSetting::isCopilotEnabled() && AiSetting::get('line_oa_enabled', 'N') === 'Y';
    }

    public function channelSecret(): string
    {
        return trim((string) AiSetting::get('line_channel_secret', ''));
    }

    public function channelAccessToken(): string
    {
        return trim((string) AiSetting::get('line_channel_access_token', ''));
    }

    /**
     * @return array<int, string>
     */
    public function triggerKeywords(): array
    {
        $raw = (string) AiSetting::get('line_trigger_keywords', self::DEFAULT_TRIGGERS);
        $parts = array_filter(array_map('trim', explode(',', $raw)), fn ($s) => $s !== '');

        return !empty($parts) ? array_values($parts) : ['ดองกี้', '@ดองกี้', '/ai', 'donkey'];
    }

    /**
     * Verify LINE Webhook X-Line-Signature (HMAC-SHA256 base64).
     */
    public function verifySignature(string $rawBody, string $signature): bool
    {
        $secret = $this->channelSecret();
        if ($secret === '' || $signature === '') {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $rawBody, $secret, true));

        return hash_equals($expected, trim($signature));
    }

    /**
     * Check if text begins with one of the configured trigger keywords and return the cleaned question.
     * Returns null if message is ordinary group chatter (should be ignored).
     */
    public function extractPrompt(string $text): ?string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return null;
        }

        $lower = mb_strtolower($trimmed);
        foreach ($this->triggerKeywords() as $kw) {
            $kwLower = mb_strtolower($kw);
            if ($kwLower !== '' && str_starts_with($lower, $kwLower)) {
                $rest = trim(mb_substr($trimmed, mb_strlen($kw)));
                // Strip leading separators like ":", "-", "," after keyword
                $rest = ltrim($rest, " \t:：-,");

                return $rest !== '' ? $rest : 'ช่วยอะไรได้บ้าง';
            }
        }

        return null;
    }

    /**
     * Fetch LINE group display name via LINE Messaging API (best-effort).
     */
    public function fetchGroupName(string $groupId): ?string
    {
        $token = $this->channelAccessToken();
        if ($token === '' || !str_starts_with($groupId, 'C')) {
            return null;
        }

        try {
            $resp = Http::timeout(5)
                ->withToken($token)
                ->acceptJson()
                ->get("https://api.line.me/v2/bot/group/{$groupId}/summary");

            if ($resp->successful()) {
                $name = trim((string) $resp->json('groupName', ''));

                return $name !== '' ? $name : null;
            }
        } catch (\Throwable $e) {
            Log::warning('LINE fetchGroupName failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Fetch LINE 1:1 user display name via LINE Messaging API (best-effort).
     */
    public function fetchUserProfileName(string $lineUserId): ?string
    {
        $token = $this->channelAccessToken();
        if ($token === '' || !str_starts_with($lineUserId, 'U')) {
            return null;
        }

        try {
            $resp = Http::timeout(5)
                ->withToken($token)
                ->acceptJson()
                ->get("https://api.line.me/v2/bot/profile/{$lineUserId}");

            if ($resp->successful()) {
                $name = trim((string) $resp->json('displayName', ''));

                return $name !== '' ? $name : null;
            }
        } catch (\Throwable $e) {
            Log::warning('LINE fetchUserProfileName failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Test LINE Channel Access Token via GET /v2/bot/info.
     */
    public function testBotInfo(?string $accessToken = null): array
    {
        $token = trim((string) ($accessToken ?: $this->channelAccessToken()));
        if ($token === '') {
            return ['success' => false, 'message' => 'กรุณาระบุ LINE Channel Access Token ก่อนทดสอบ'];
        }

        try {
            $resp = Http::timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->get('https://api.line.me/v2/bot/info');

            if (!$resp->successful()) {
                return [
                    'success' => false,
                    'message' => 'Token ไม่ถูกต้องหรือหมดอายุ (HTTP ' . $resp->status() . ')',
                ];
            }

            $info = $resp->json();

            return [
                'success' => true,
                'message' => 'เชื่อมต่อ LINE OA สำเร็จ! บอท: ' . ($info['displayName'] ?? '-') . ' (' . ($info['basicId'] ?? '') . ')',
                'bot' => $info,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'ไม่สามารถเชื่อมต่อ LINE API ได้: ' . $e->getMessage()];
        }
    }

    /**
     * Send a text reply (with optional Quick Reply buttons) via LINE Reply API (free & unlimited).
     *
     * @param array<int, array{label: string, text: string}> $quickReplies
     */
    public function replyText(string $replyToken, string $text, array $quickReplies = []): bool
    {
        $token = $this->channelAccessToken();
        if ($token === '' || $replyToken === '') {
            return false;
        }

        // LINE single text message limit is 5,000 characters
        $safeText = mb_strlen($text) > 4800
            ? mb_substr($text, 0, 4780) . "\n...(ข้อความยาวเกินขีดจำกัด LINE)"
            : $text;

        $message = ['type' => 'text', 'text' => $safeText];
        if (!empty($quickReplies)) {
            $items = [];
            foreach (array_slice($quickReplies, 0, 13) as $qr) {
                $label = mb_substr(trim((string) ($qr['label'] ?? '')), 0, 20);
                $actionText = trim((string) ($qr['text'] ?? ''));
                if ($label === '' || $actionText === '') {
                    continue;
                }
                $items[] = [
                    'type' => 'action',
                    'action' => [
                        'type' => 'message',
                        'label' => $label,
                        'text' => $actionText,
                    ],
                ];
            }
            if (!empty($items)) {
                $message['quickReply'] = ['items' => $items];
            }
        }

        try {
            $resp = Http::timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->post('https://api.line.me/v2/bot/message/reply', [
                    'replyToken' => $replyToken,
                    'messages' => [$message],
                ]);

            if (!$resp->successful()) {
                Log::warning('LINE reply failed', ['status' => $resp->status(), 'body' => $resp->body()]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('LINE reply exception: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Link a LINE 1:1 user to their SmartData staff account using a one-time 6-digit code.
     *
     * @return array{success: bool, reply: string, quick_replies?: array<int, array{label: string, text: string}>}
     */
    public function linkUserByCode(string $lineUserId, string $code): array
    {
        if (!Schema::hasTable('ai_line_users')) {
            return ['success' => false, 'reply' => 'ระบบยังไม่ได้อัปเกรดตารางผูกบัญชี LINE กรุณาแจ้ง Admin ครับ'];
        }

        $rec = AiLineUser::where('link_code', $code)
            ->where('link_expires_at', '>', now())
            ->first();

        if (!$rec) {
            return [
                'success' => false,
                'reply' => 'รหัสผูกบัญชีไม่ถูกต้องหรือหมดอายุแล้วครับ กรุณากดสร้างรหัสใหม่ในหน้าแชตดองกี้ของ SmartData (อายุรหัส 10 นาที)',
            ];
        }

        $user = User::find($rec->user_id);
        if (!$user || $user->active !== 'Y' || !$user->hasAccessCopilot()) {
            return [
                'success' => false,
                'reply' => 'บัญชี SmartData นี้ยังไม่ได้เปิดสิทธิ์ใช้งานดองกี้ AI (allow_copilot) กรุณาติดต่อผู้ดูแลระบบครับ',
            ];
        }

        $accessible = $this->accessibleDonkeyAgents($user);
        if (empty($accessible)) {
            return [
                'success' => false,
                'reply' => 'บัญชีของคุณยังไม่ได้รับสิทธิ์เข้าถึงโมดูลที่มีดองกี้ในระบบ SmartData ครับ',
            ];
        }

        // Release this LINE userId from any stale record before binding
        AiLineUser::where('line_user_id', $lineUserId)->where('id', '!=', $rec->id)->update([
            'line_user_id' => null,
            'linked_at' => null,
        ]);

        $activeCode = ($rec->active_module_code && isset($accessible[$rec->active_module_code]))
            ? $rec->active_module_code
            : array_key_first($accessible);

        $rec->forceFill([
            'line_user_id' => $lineUserId,
            'line_display_name' => $this->fetchUserProfileName($lineUserId) ?: $rec->line_display_name,
            'active_module_code' => $activeCode,
            'link_code' => null,
            'link_expires_at' => null,
            'linked_at' => now(),
            'is_active' => true,
        ])->save();

        $activeAgent = $accessible[$activeCode];
        $quickReplies = $this->moduleQuickReplies($accessible);

        return [
            'success' => true,
            'reply' => "🫏 ผูกบัญชี SmartData สำเร็จแล้วครับ!\n"
                . "ยินดีต้อนรับคุณ {$user->name}\n"
                . "โมดูลปัจจุบัน: {$activeAgent->displayName()}\n\n"
                . "พิมพ์ถามคำถามได้เลย (ไม่ต้องพิมพ์คำว่า ดองกี้ นำหน้า) หรือกดปุ่มด้านล่างเพื่อสลับโมดูลที่คุณมีสิทธิ์ครับ 👇",
            'quick_replies' => $quickReplies,
        ];
    }

    /**
     * Handle a 1:1 LINE message from a linked hospital staff member using their live SmartData RBAC.
     *
     * @return array{reply: string, quick_replies: array<int, array{label: string, text: string}>}
     */
    public function handleDirectUserMessage(AiLineUser $lineUser, string $rawText): array
    {
        $user = $lineUser->user;
        if (!$lineUser->is_active || !$user || $user->active !== 'Y' || !$user->hasAccessCopilot()) {
            return [
                'reply' => 'ขออภัยครับ สิทธิ์ใช้งานดองกี้ของบัญชีคุณถูกปิดใช้งานอยู่ กรุณาติดต่อผู้ดูแลระบบ SmartData ครับ',
                'quick_replies' => [],
            ];
        }

        $accessible = $this->accessibleDonkeyAgents($user);
        if (empty($accessible)) {
            return [
                'reply' => 'บัญชีของคุณยังไม่ได้รับสิทธิ์เข้าถึงโมดูลที่มีดองกี้ในระบบ SmartData ครับ',
                'quick_replies' => [],
            ];
        }

        $text = trim($rawText);
        $lower = mb_strtolower($text);

        // 1. Module switcher menu
        if (in_array($lower, ['/mode', '/module', '/modules', 'สลับโมดูล', 'เปลี่ยนโมดูล', 'เมนู'], true)) {
            $curCode = ($lineUser->active_module_code && isset($accessible[$lineUser->active_module_code]))
                ? $lineUser->active_module_code
                : array_key_first($accessible);
            $curName = $accessible[$curCode]->displayName();

            return [
                'reply' => "🫏 โมดูลปัจจุบันของคุณ: {$curName}\nเลือกโมดูลที่ต้องการสลับจากปุ่มด้านล่างได้เลยครับ 👇",
                'quick_replies' => $this->moduleQuickReplies($accessible),
            ];
        }

        // 2. Switch active module (/use <code >)
        if (preg_match('/^\/use\s+([a-z0-9_]+)$/i', $text, $m)) {
            $targetCode = strtolower($m[1]);
            if (!isset($accessible[$targetCode])) {
                return [
                    'reply' => 'คุณไม่มีสิทธิ์ใช้งานโมดูลนี้ในระบบ SmartData ครับ กรุณาเลือกจากโมดูลที่มีสิทธิ์ด้านล่าง',
                    'quick_replies' => $this->moduleQuickReplies($accessible),
                ];
            }
            $lineUser->update(['active_module_code' => $targetCode]);
            $agent = $accessible[$targetCode];

            return [
                'reply' => "🫏 สลับเป็นดองกี้ประจำโมดูล **{$agent->displayName()}** เรียบร้อยแล้วครับ\nพิมพ์คำถามเกี่ยวกับ {$agent->shortName()} ได้เลยครับ!",
                'quick_replies' => [['label' => '🔄 สลับโมดูล', 'text' => '/mode']],
            ];
        }

        // 3. Normal 1:1 question -> strip optional trigger prefix if typed, then run through unified ChatOrchestrator -> Go AI
        $prompt = $this->extractPrompt($text) ?? $text;
        $activeCode = ($lineUser->active_module_code && isset($accessible[$lineUser->active_module_code]))
            ? $lineUser->active_module_code
            : array_key_first($accessible);
        if ($lineUser->active_module_code !== $activeCode) {
            $lineUser->update(['active_module_code' => $activeCode]);
        }

        $activeAgent = $accessible[$activeCode];
        $sessionUuid = 'line-user-' . $user->id . '-' . $activeCode;

        $result = $this->orchestrator->handleMessage(
            $user,
            $sessionUuid,
            $prompt,
            $activeCode,
            'smart'
        );

        $lineUser->forceFill([
            'last_message_at' => now(),
            'message_count' => ((int) $lineUser->message_count) + 1,
        ])->save();

        $quickReplies = [];
        if (($result['mode'] ?? '') === 'redirect' && !empty($result['recommended_module']['code'])) {
            $rec = $result['recommended_module'];
            if (!empty($rec['can_access']) && isset($accessible[$rec['code']])) {
                $quickReplies[] = [
                    'label' => '➡️ ไป ' . $rec['short_name'],
                    'text' => '/use ' . $rec['code'],
                ];
            }
        }
        $quickReplies[] = ['label' => '🔄 สลับโมดูล', 'text' => '/mode'];

        $redirectName = $result['recommended_module']['name'] ?? null;
        $replyText = $this->formatForLine($result, $activeAgent->displayName(), $redirectName);

        return [
            'reply' => $replyText,
            'quick_replies' => $quickReplies,
        ];
    }

    /**
     * Return all Donkey module agents the user is allowed to access in SmartData.
     *
     * @return array<string, \App\Services\Ai\Contracts\ModuleAgentInterface>
     */
    protected function accessibleDonkeyAgents(User $user): array
    {
        $out = [];
        foreach (PermissionService::getAccessibleModuleCodes($user) as $code) {
            if ($agent = $this->registry->resolve($code)) {
                $out[$code] = $agent;
            }
        }

        return $out;
    }

    /**
     * @param array<string, \App\Services\Ai\Contracts\ModuleAgentInterface> $agents
     * @return array<int, array{label: string, text: string}>
     */
    protected function moduleQuickReplies(array $agents): array
    {
        $items = [];
        foreach ($agents as $code => $agent) {
            $items[] = [
                'label' => $agent->shortName(),
                'text' => '/use ' . $code,
            ];
        }

        return $items;
    }

    /**
     * Execute a question from an approved LINE group through Go AI Service (scoped strictly to the group's module).
     */
    public function handleGroupQuestion(AiLineGroup $group, string $question): array
    {
        $agent = $this->registry->resolve($group->module_code);
        if ($agent === null) {
            return [
                'success' => false,
                'reply' => 'กลุ่มนี้ยังไม่ได้ผูกกับโมดูลดองกี้ที่ถูกต้อง กรุณาให้ผู้ดูแลระบบเลือกโมดูลในหน้า ตั้งค่า AI Engine ของ SmartData ครับ',
            ];
        }

        $moduleCode = $agent->code();
        $sessionUuid = 'line-' . substr(hash('sha256', $group->group_id), 0, 32);

        $sessionAttrs = [
            'title' => 'LINE: ' . ($group->group_name ?: $group->group_id),
            'target_db' => $agent->targetDb() ?: 'auto',
        ];
        if (Schema::hasColumn('ai_chat_sessions', 'module_code')) {
            $sessionAttrs['module_code'] = $moduleCode;
        }

        $session = AiChatSession::firstOrCreate(
            ['session_uuid' => $sessionUuid],
            $sessionAttrs + ['user_id' => null]
        );

        $recentMessages = $session->messages()
            ->orderBy('created_at', 'desc')
            ->take(4)
            ->get()
            ->reverse()
            ->values();

        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => $question,
            'message_type' => 'text',
            'target_db' => $agent->targetDb() ?: 'auto',
        ]);

        $history = [];
        foreach ($recentMessages as $m) {
            $history[] = [
                'role' => (string) $m->role,
                'content' => (string) $m->content,
                'sql' => (string) ($m->generated_sql ?? ''),
                'target_db' => (string) ($m->target_db ?? ''),
                'message_type' => (string) ($m->message_type ?? 'text'),
            ];
        }

        $directory = [];
        foreach ($this->registry->allModuleAgents() as $modAgent) {
            $directory[] = [
                'code' => $modAgent->code(),
                'name' => $modAgent->displayName(),
                'short_name' => $modAgent->shortName(),
                'subtitle' => $modAgent->uiConfig()['subtitle'] ?? '',
                'domain_keywords' => $this->normalizeKeywordWeights($modAgent->domainKeywords()),
            ];
        }

        $payload = [
            'module_code' => $moduleCode,
            'question' => $question,
            'mode' => 'smart',
            'agent' => [
                'code' => $moduleCode,
                'name' => $agent->displayName(),
                'short_name' => $agent->shortName(),
                'subtitle' => $agent->uiConfig()['subtitle'] ?? '',
                'target_db' => $agent->targetDb() ?: '',
                'sql_capable' => (bool) ($agent->capabilities()['sql'] ?? false),
                'allowed_tables' => array_values($agent->allowedTables()),
                'sql_keywords' => array_values($agent->sqlKeywords()),
                'domain_keywords' => $this->normalizeKeywordWeights($agent->domainKeywords()),
                'system_prompt' => $agent->systemPrompt(),
            ],
            'directory' => $directory,
            'allowed_module_codes' => [$moduleCode],
            'history' => $history,
            'doc_id' => null,
            'llm' => $this->goClient->buildLlmConfig(),
            'rag' => [
                'top_k' => (int) AiSetting::get('rag_top_k', 4),
                'min_score' => (float) AiSetting::get('rag_min_score', 0.55),
            ],
            'sensitive_pattern' => $this->goSensitivePattern(),
            'sql_denied' => '',
            'enable_analysis' => AiSetting::get('go_ai_enable_analysis', 'N') === 'Y',
            'deep_fallback' => AiSetting::get('go_ai_deep_fallback', 'Y') !== 'N',
            'stream' => false,
            'user_id' => 0,
        ];

        try {
            $goResult = $this->goClient->chat($payload);
        } catch (\Throwable $e) {
            $errMsg = 'ขออภัยครับ ขณะนี้บริการ Go AI Engine ยังไม่พร้อมใช้งาน กรุณาแจ้งผู้ดูแลระบบตรวจสอบครับ';

            return ['success' => false, 'reply' => $errMsg, 'error' => $e->getMessage()];
        }

        $redirectTargetName = null;
        if (($goResult['mode'] ?? '') === 'redirect' && !empty($goResult['target_module_code'])) {
            $targetAgent = $this->registry->resolve((string) $goResult['target_module_code']);
            $redirectTargetName = $targetAgent?->displayName();
        }

        $reply = $this->formatForLine($goResult, $agent->displayName(), $redirectTargetName);

        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $reply,
            'message_type' => ($goResult['mode'] ?? '') === 'sql' ? 'sql_query' : 'text',
            'generated_sql' => $goResult['sql'] ?? null,
            'target_db' => $goResult['target_db'] ?? $agent->targetDb(),
        ]);
        $session->touch();

        $group->forceFill([
            'last_message_at' => now(),
            'message_count' => ((int) $group->message_count) + 1,
        ])->save();

        return [
            'success' => (bool) ($goResult['success'] ?? true),
            'mode' => $goResult['mode'] ?? 'general',
            'reply' => $reply,
        ];
    }

    /**
     * Format Go AI result into clean, readable plain text for LINE Group chats.
     */
    public function formatForLine(array $go, string $currentModuleName, ?string $redirectTargetName = null): string
    {
        if (($go['mode'] ?? '') === 'redirect') {
            $target = $redirectTargetName ?: ($go['target_module_code'] ?? 'โมดูลอื่น');

            return "🫏 คำถามนี้อยู่นอกขอบเขตของกลุ่ม ({$currentModuleName}) ครับ\n"
                . "เรื่องนี้เกี่ยวข้องกับโมดูล {$target} กรุณาสอบถามในกลุ่มหรือหน้าเว็บของโมดูลนั้นโดยตรงครับ";
        }

        $text = trim((string) ($go['content'] ?? ''));
        // Clean markdown **bold** and *italic* markers so LINE text looks tidy
        $text = preg_replace('/\*\*(.+?)\*\*/u', '$1', $text);
        $text = preg_replace('/(?<!\S)\*(.+?)\*(?!\S)/u', '$1', (string) $text);

        // If SQL returned entity rows that aren't already listed in summary (e.g. > 1 col listing), attach top 5 preview lines
        $rows = $go['rows'] ?? [];
        if (($go['mode'] ?? '') === 'sql' && !empty($rows) && str_contains($text, 'ดังแสดงในตารางด้านล่าง')) {
            $preview = [];
            foreach (array_slice($rows, 0, 5) as $idx => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $pairs = [];
                foreach (array_slice($row, 0, 4, true) as $k => $v) {
                    $pairs[] = "{$k}: " . ($v === null ? '-' : (string) $v);
                }
                $preview[] = ($idx + 1) . '. ' . implode(' | ', $pairs);
            }
            if (!empty($preview)) {
                $text = str_replace('ดังแสดงในตารางด้านล่าง', "ตัวอย่างรายการ:\n" . implode("\n", $preview), $text);
            }
        }

        if ($text === '') {
            $text = 'ขออภัยครับ ไม่สามารถสร้างคำตอบได้ในขณะนี้';
        }

        return "🫏 ดองกี้ ({$currentModuleName})\n" . $text;
    }

    protected function normalizeKeywordWeights(array $keywords): array
    {
        $out = [];
        foreach ($keywords as $k => $v) {
            if (is_int($k)) {
                $out[(string) $v] = 2;
            } else {
                $out[(string) $k] = (int) $v;
            }
        }

        return $out;
    }

    protected function goSensitivePattern(): string
    {
        $raw = (string) config('schema_docs.sensitive_columns', '');
        if ($raw === '') {
            return '';
        }
        if (preg_match('#^/(.*)/([a-z]*)$#s', $raw, $m)) {
            $flags = str_contains($m[2], 'i') ? '(?i)' : '';

            return $flags . $m[1];
        }

        return $raw;
    }
}
