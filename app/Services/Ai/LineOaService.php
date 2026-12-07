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
use App\Services\Ai\Modules\WarehouseAgent;
use Illuminate\Support\Facades\Cache;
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
     * Send one or more LINE message objects (Text / Flex) with optional Quick Reply chips.
     *
     * @param array<int, array<string, mixed>> $messages
     * @param array<int, array{label: string, text: string}> $quickReplies
     */
    public function replyMessages(string $replyToken, array $messages, array $quickReplies = []): bool
    {
        $token = $this->channelAccessToken();
        if ($token === '' || $replyToken === '' || empty($messages)) {
            return false;
        }

        if (!empty($quickReplies)) {
            $items = [];
            foreach (array_slice($quickReplies, 0, 13) as $qr) {
                $label = $this->truncateLineLabel(trim((string) ($qr['label'] ?? '')), 20);
                $actionText = mb_substr(trim((string) ($qr['text'] ?? '')), 0, 300);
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
                $lastIdx = count($messages) - 1;
                $messages[$lastIdx]['quickReply'] = ['items' => $items];
            }
        }

        try {
            $resp = Http::timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->post('https://api.line.me/v2/bot/message/reply', [
                    'replyToken' => $replyToken,
                    'messages' => array_slice($messages, 0, 5),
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
     * ส่งข้อความเชิงรุก (Push) หาผู้ใช้ LINE รายบุคคล — ใช้แจ้งเตือนผู้ดูแลระบบ (นับโควตาข้อความของ LINE OA)
     */
    public function pushText(string $lineUserId, string $text): bool
    {
        $token = $this->channelAccessToken();
        if ($token === '' || $lineUserId === '' || trim($text) === '') {
            return false;
        }

        try {
            $resp = Http::timeout(10)->withToken($token)->acceptJson()
                ->post('https://api.line.me/v2/bot/message/push', [
                    'to' => $lineUserId,
                    'messages' => [['type' => 'text', 'text' => mb_substr($text, 0, 4900)]],
                ]);
            if (!$resp->successful()) {
                Log::warning('LINE push failed', ['status' => $resp->status(), 'body' => $resp->body()]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('LINE push exception: ' . $e->getMessage());

            return false;
        }
    }
    /**
     * Send a text reply (with optional Quick Reply buttons) via LINE Reply API (free & unlimited).
     *
     * @param array<int, array{label: string, text: string}> $quickReplies
     */
    public function replyText(string $replyToken, string $text, array $quickReplies = []): bool
    {
        $messages = array_map(fn (string $part) => ['type' => 'text', 'text' => $part], $this->splitLineText($text));

        return $this->replyMessages($replyToken, $messages, $quickReplies);
    }

    /**
     * LINE รับข้อความละไม่เกิน 5,000 ตัวอักษร และตอบได้ครั้งละ 5 ข้อความ — แบ่งที่ท้ายบรรทัด
     *
     * @return array<int, string>
     */
    protected function splitLineText(string $text, int $limit = 4800, int $max = 5): array
    {
        $parts = [];
        while (mb_strlen($text) > $limit && count($parts) < $max - 1) {
            $cut = mb_strrpos(mb_substr($text, 0, $limit), "\n");
            $cut = $cut === false || $cut < $limit / 2 ? $limit : $cut;
            $parts[] = rtrim(mb_substr($text, 0, $cut));
            $text = ltrim(mb_substr($text, $cut), "\n");
        }
        $parts[] = mb_strlen($text) > $limit
            ? mb_substr($text, 0, $limit - 20) . "\n...(ข้อความยาวเกินขีดจำกัด LINE)"
            : $text;

        return $parts;
    }

    public function moduleEmoji(string $code): string
    {
        return match ($code) {
            'hospital_info' => '🏥',
            'hosxp' => '🩺',
            'hr_payroll' => '👥',
            'warehouse' => '📦',
            'asset' => '🖥️',
            'incident' => '⚠️',
            'dashboard' => '📊',
            'skpcard' => '💳',
            'lend' => '🤝',
            'welfare' => '💰',
            'complain' => '💬',
            'moph_alert' => '🔔',
            'mra' => '📋',
            'kpi' => '🎯',
            'admin' => '🛡️',
            default => '🫏',
        };
    }

    /**
     * Build a clean LINE Flex Message menu card showing ONLY the user's authorized Donkey modules with icons & colors.
     *
     * @param array<string, \App\Services\Ai\Contracts\ModuleAgentInterface> $agents
     */
    public function buildModuleMenuFlex(array $agents, string $activeCode, ?string $welcomeHeader = null): array
    {
        $cells = [];
        foreach ($agents as $code => $agent) {
            $isActive = ($code === $activeCode);
            $emoji = $this->moduleEmoji($code);
            $accent = $agent->accentColor() ?: '#0284c7';
            $subtitle = trim((string) ($agent->uiConfig()['subtitle'] ?? $agent->displayName()));
            if ($subtitle === '') {
                $subtitle = $agent->displayName() ?: $code;
            }
            $cells[] = [
                'type' => 'box',
                'layout' => 'vertical',
                'flex' => 1,
                'spacing' => 'xs',
                'paddingAll' => '8px',
                'backgroundColor' => $isActive ? '#e0f2fe' : '#f8fafc',
                'cornerRadius' => '10px',
                'borderWidth' => '1px',
                'borderColor' => $isActive ? '#0284c7' : '#e2e8f0',
                'action' => [
                    'type' => 'message',
                    'label' => $this->truncateLineLabel($agent->shortName(), 20),
                    'text' => '/use ' . $code,
                ],
                'contents' => [
                    [
                        'type' => 'box',
                        'layout' => 'horizontal',
                        'spacing' => 'xs',
                        'contents' => [
                            ['type' => 'text', 'text' => $emoji, 'size' => 'md', 'flex' => 0, 'gravity' => 'center'],
                            [
                                'type' => 'text',
                                'text' => $agent->shortName() . ($isActive ? ' ✓' : ''),
                                'weight' => 'bold',
                                'size' => 'sm',
                                'flex' => 1,
                                'wrap' => true,
                                'gravity' => 'center',
                                'color' => $isActive ? '#0369a1' : '#0f172a',
                            ],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'text' => $subtitle,
                        'size' => 'xxs',
                        'color' => $accent,
                        'wrap' => true,
                        'maxLines' => 2,
                    ],
                ],
            ];
        }

        // จัดเป็น 2 คอลัมน์ (เติมช่องว่างเมื่อจำนวนคี่เพื่อให้ความกว้างเท่ากัน)
        $rows = [];
        foreach (array_chunk($cells, 2) as $pair) {
            if (count($pair) === 1) {
                $pair[] = ['type' => 'filler', 'flex' => 1];
            }
            $rows[] = ['type' => 'box', 'layout' => 'horizontal', 'spacing' => 'sm', 'contents' => $pair];
        }

        $activeName = isset($agents[$activeCode])
            ? $this->moduleEmoji($activeCode) . ' ' . $agents[$activeCode]->shortName()
            : '-';

        $headerContents = [
            [
                'type' => 'text',
                'text' => $welcomeHeader ?: '🫏 เลือกโมดูลดองกี้',
                'weight' => 'bold',
                'size' => 'md',
                'color' => '#ffffff',
                'wrap' => true,
            ],
            [
                'type' => 'text',
                'text' => 'กำลังใช้งาน: ' . $activeName,
                'size' => 'xs',
                'color' => '#e0f2fe',
                'margin' => 'xs',
            ],
        ];

        return [
            'type' => 'flex',
            'altText' => 'เลือกโมดูลดองกี้ (กำลังใช้งาน: ' . $activeName . ')',
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#0284c7',
                    'paddingAll' => '16px',
                    'contents' => $headerContents,
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'spacing' => 'sm',
                    'paddingAll' => '12px',
                    'contents' => $rows,
                ],
                'footer' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'paddingAll' => '10px',
                    'backgroundColor' => '#f8fafc',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => 'แตะโมดูลที่ต้องการ หรือพิมพ์ /home เพื่อเปิดเมนูนี้ได้ตลอด',
                            'size' => 'xxs',
                            'color' => '#64748b',
                            'align' => 'center',
                            'wrap' => true,
                        ],
                    ],
                ],
            ],
        ];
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
            : $this->defaultActiveModuleCode($accessible);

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
                . "โมดูลปัจจุบัน: {$this->moduleEmoji($activeCode)} {$activeAgent->displayName()}\n\n"
                . "พิมพ์ถามคำถามได้เลย (ไม่ต้องพิมพ์คำว่า ดองกี้ นำหน้า) หรือแตะเลือกโมดูลจากเมนูด้านล่างครับ 👇",
            'flex' => $this->buildModuleMenuFlex($accessible, $activeCode, "🫏 ยินดีต้อนรับคุณ {$user->name}"),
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
        return $this->withHomeButton($this->handleDirectUserMessageCore($lineUser, $rawText));
    }

    /**
     * ทุกหน้าจอย่อยบน LINE ต้องมีปุ่ม "🏠 หน้าหลัก" (กลับเมนูเลือกโมดูล) — ยกเว้นหน้าเมนูหลักเอง
     * /home เป็นคำสั่งหลัก — /mode และคำไทยเดิม (สลับโมดูล/เมนู) ยังรับไว้เป็นนามแฝง แต่ไม่แสดงให้ผู้ใช้เห็น
     *
     * @param array{reply: string, quick_replies?: array<int, array{label: string, text: string}>, flex?: array} $res
     */
    protected function withHomeButton(array $res): array
    {
        if (!empty($res['flex'])) {
            return $res;
        }
        $chips = [];
        foreach ((array) ($res['quick_replies'] ?? []) as $q) {
            if (in_array($q['text'] ?? '', ['/mode', '/home'], true)) {
                continue;
            }
            $chips[] = $q;
        }
        // LINE จำกัด quick reply 13 ปุ่ม — เหลือที่ให้ปุ่มหน้าหลักเสมอ
        $chips = array_slice($chips, 0, 12);
        $chips[] = ['label' => '🏠 หน้าหลัก', 'text' => '/home'];
        $res['quick_replies'] = $chips;

        return $res;
    }

    protected function handleDirectUserMessageCore(AiLineUser $lineUser, string $rawText): array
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

        // 1. Module switcher menu (หน้าแรกบน LINE = เมนูเลือกโมดูล) -> send rich Flex Message card + Emoji Quick Replies
        if (in_array($lower, ['/mode', '/module', '/modules', '/home', '/start', 'สลับโมดูล', 'เปลี่ยนโมดูล', 'เมนู', 'หน้าแรก', 'หน้าหลัก', 'home', 'เมนูหลัก'], true)) {
            $curCode = ($lineUser->active_module_code && isset($accessible[$lineUser->active_module_code]))
                ? $lineUser->active_module_code
                : $this->defaultActiveModuleCode($accessible);
            $curName = $accessible[$curCode]->displayName();

            return [
                'reply' => "🫏 โมดูลปัจจุบันของคุณ: {$this->moduleEmoji($curCode)} {$curName}\nเลือกโมดูลที่ต้องการสลับจากเมนูด้านล่างได้เลยครับ 👇",
                'flex' => $this->buildModuleMenuFlex($accessible, $curCode),
                'quick_replies' => $this->moduleQuickReplies($accessible),
            ];
        }

        // 2. Switch active module (/use <code >) -> clean plain Thai + module's own Quick Prompts!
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
            $emoji = $this->moduleEmoji($targetCode);

            $promptChips = [];
            foreach (array_slice((array) ($agent->uiConfig()['quick_prompts'] ?? []), 0, 4) as $qp) {
                $pText = trim((string) ($qp['prompt'] ?? ''));
                $pLabel = trim((string) (($qp['icon'] ?? '💡') . ' ' . ($qp['label'] ?? '')));
                if ($pText !== '' && $pLabel !== '') {
                    $promptChips[] = ['label' => $pLabel, 'text' => $pText];
                }
            }
            $promptChips[] = ['label' => '🏠 หน้าหลัก', 'text' => '/home'];

            if ($targetCode === 'warehouse') {
                return $this->warehousePickReply($lineUser, "{$emoji} สลับเป็นดองกี้ประจำโมดูล {$agent->displayName()} เรียบร้อยแล้วครับ");
            }

            return [
                'reply' => "{$emoji} สลับเป็นดองกี้ประจำโมดูล {$agent->displayName()} เรียบร้อยแล้วครับ\nพิมพ์คำถามเกี่ยวกับ {$agent->shortName()} หรือแตะคำถามแนะนำด้านล่างได้เลยครับ 👇",
                'quick_replies' => $promptChips,
            ];
        }

        // 2.5 ระบบคลัง: เลือกคลังก่อนถาม (/คลัง เปิดเมนู · /wh <รหัส|ชื่อคลัง> เลือกคลัง) — 1 คำถาม = 1 คลัง
        if ($lineUser->active_module_code === 'warehouse' && isset($accessible['warehouse'])) {
            if (preg_match('/^\/(?:wh|คลัง)(?:\s+(.+))?$/iu', $text, $m)) {
                $arg = trim((string) ($m[1] ?? ''));
                $picked = $arg !== '' ? $this->matchWarehouse($arg) : null;
                if ($picked === null) {
                    return $this->warehousePickReply($lineUser, $arg !== '' ? "ไม่พบคลัง \"{$arg}\" ครับ" : null);
                }
                Cache::forever($this->warehouseCacheKey($lineUser), $picked);
                $w = WarehouseAgent::warehouses()[$picked];

                return [
                    'reply' => "{$w['icon']} เลือก{$w['label']} เรียบร้อยแล้วครับ\nพิมพ์คำถามเกี่ยวกับ{$w['label']}ได้เลย (ค้นเฉพาะคลังนี้) หรือพิมพ์ /คลัง เพื่อเปลี่ยนคลังครับ 👇",
                    'quick_replies' => $this->warehouseChips($picked),
                ];
            }
            if ($this->currentWarehouse($lineUser) === null) {
                return $this->warehousePickReply($lineUser, null);
            }
        }

        // 3. Normal 1:1 question -> strip optional trigger prefix if typed, then run through unified ChatOrchestrator -> Go AI
        $prompt = $this->extractPrompt($text) ?? $text;
        $activeCode = ($lineUser->active_module_code && isset($accessible[$lineUser->active_module_code]))
            ? $lineUser->active_module_code
            : $this->defaultActiveModuleCode($accessible);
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
            'smart',
            'auto',
            null,
            null,
            null,
            'line',
            $activeCode === 'warehouse' ? $this->currentWarehouse($lineUser) : null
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
        if ($activeCode === 'warehouse') {
            $quickReplies[] = ['label' => '🏬 เปลี่ยนคลัง', 'text' => '/คลัง'];
        }
        $quickReplies[] = ['label' => '🏠 หน้าหลัก', 'text' => '/home'];

        $redirectName = $result['recommended_module']['name'] ?? null;
        $replyText = $this->formatForLine($result, $activeAgent->displayName(), $redirectName);
        if ($activeCode === 'warehouse' && ($wh = $this->currentWarehouse($lineUser)) && ($result['mode'] ?? '') !== 'redirect') {
            $replyText = '🏬 ' . WarehouseAgent::warehouses()[$wh]['label'] . "\n" . $replyText;
        }

        return [
            'reply' => $replyText,
            'quick_replies' => $quickReplies,
        ];
    }

    private function warehouseCacheKey(AiLineUser $lineUser): string
    {
        return 'line_donkey_warehouse:' . $lineUser->id;
    }

    /** คลังที่ผู้ใช้ LINE คนนี้เลือกไว้ล่าสุด (null = ยังไม่เลือก) */
    protected function currentWarehouse(AiLineUser $lineUser): ?string
    {
        $code = Cache::get($this->warehouseCacheKey($lineUser));

        return is_string($code) && isset(WarehouseAgent::warehouses()[$code]) ? $code : null;
    }

    /** แปลงข้อความที่ผู้ใช้พิมพ์ (รหัส/ชื่อคลัง/ชื่อย่อ) เป็นรหัสคลัง */
    protected function matchWarehouse(string $input): ?string
    {
        $needle = mb_strtolower(trim($input));
        foreach (WarehouseAgent::warehouses() as $code => $w) {
            if ($needle === $code || $needle === mb_strtolower($w['label']) || $needle === mb_strtolower($w['short'])) {
                return $code;
            }
        }
        foreach (WarehouseAgent::warehouses() as $code => $w) {
            if (mb_stripos($w['label'], $needle) !== false || mb_stripos($needle, $w['short']) !== false) {
                return $code;
            }
        }

        return null;
    }

    /** ปุ่มลัดหลังเลือกคลัง: คำถามแนะนำของคลังนั้น + เปลี่ยนคลัง */
    protected function warehouseChips(string $code): array
    {
        $chips = [];
        foreach (array_slice(WarehouseAgent::quickPromptsFor($code), 0, 4) as $qp) {
            $chips[] = ['label' => mb_substr($qp['icon'] . ' ' . $qp['label'], 0, 20), 'text' => $qp['prompt']];
        }
        $chips[] = ['label' => '🏬 เปลี่ยนคลัง', 'text' => '/คลัง'];

        return $chips;
    }

    /** ข้อความให้เลือกคลัง + ปุ่มลัดทุกคลัง */
    protected function warehousePickReply(AiLineUser $lineUser, ?string $intro): array
    {
        $chips = [];
        foreach (WarehouseAgent::warehouses() as $code => $w) {
            $chips[] = ['label' => mb_substr($w['icon'] . ' ' . $w['short'], 0, 20), 'text' => '/wh ' . $code];
        }
        $chips[] = ['label' => '🏠 หน้าแรก', 'text' => '/home'];
        $cur = $this->currentWarehouse($lineUser);
        $curLine = $cur ? "\nคลังที่เลือกอยู่ตอนนี้: " . WarehouseAgent::warehouses()[$cur]['label'] : '';

        return [
            'reply' => trim(($intro ? $intro . "\n" : '') . "🏬 กรุณาเลือกคลังที่ต้องการถามก่อนครับ (ดองกี้จะค้นเฉพาะคลังที่เลือก เพื่อให้ได้ข้อมูลแม่นยำ){$curLine}\n👇 แตะเลือกคลังด้านล่างได้เลย"),
            'quick_replies' => $chips,
        ];
    }

    /**
     * Return all Donkey module agents the user is allowed to access in SmartData (starting with ข้อมูล รพ.).
     *
     * @return array<string, \App\Services\Ai\Contracts\ModuleAgentInterface>
     */
    protected function accessibleDonkeyAgents(User $user): array
    {
        $out = [];
        if ($hosp = $this->registry->resolve('hospital_info')) {
            $out['hospital_info'] = $hosp;
        }
        foreach (PermissionService::getAccessibleModuleCodes($user) as $code) {
            if ($agent = $this->registry->resolve($code)) {
                $out[$code] = $agent;
            }
        }

        return $out;
    }

    /**
     * Pick the first operational module as default active module, falling back to hospital_info.
     *
     * @param array<string, \App\Services\Ai\Contracts\ModuleAgentInterface> $accessible
     */
    protected function defaultActiveModuleCode(array $accessible): string
    {
        foreach (array_keys($accessible) as $code) {
            if ($code !== 'hospital_info') {
                return $code;
            }
        }

        return (string) array_key_first($accessible);
    }

    /**
     * Truncate a label safely to LINE Messaging API's UTF-16 code-unit limit (20 for Quick Reply).
     */
    protected function truncateLineLabel(string $text, int $maxUtf16Units = 20): string
    {
        $out = '';
        $units = 0;
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($chars as $ch) {
            $chUnits = (int) (strlen(mb_convert_encoding($ch, 'UTF-16BE', 'UTF-8')) / 2);
            if ($units + $chUnits > $maxUtf16Units) {
                break;
            }
            $out .= $ch;
            $units += $chUnits;
        }

        return trim($out);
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
                'label' => $this->moduleEmoji($code) . ' ' . $agent->shortName(),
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
            ->reorder('id', 'desc') // relation เรียง asc ไว้แล้ว ต้องล้างก่อน ไม่งั้นได้ข้อความแรกสุดของเซสชัน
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
                // Go รอรับ object — array ว่างของ PHP จะกลายเป็น [] แล้วคำขอถูกปฏิเสธ (ดองกี้ที่ไม่มีตาราง เช่น ข้อมูล รพ.)
                'allowed_tables_by_db' => $agent->allowedTablesByDb() ?: new \stdClass(),
                'sql_keywords' => array_values($agent->sqlKeywords()),
                'domain_keywords' => $this->normalizeKeywordWeights($agent->domainKeywords()),
                'system_prompt' => $agent->systemPrompt(),
            ],
            'directory' => $directory,
            'allowed_module_codes' => [$moduleCode],
            'history' => $history,
            'doc_id' => null,
            'llm' => $this->goClient->buildLlmConfig(['_rotate' => true]),
            'rag' => array_merge([
                'top_k' => (int) AiSetting::get('rag_top_k', 4),
                'min_score' => (float) AiSetting::get('rag_min_score', 0.55),
            ], $agent->ragOptions()),
            'sensitive_pattern' => $this->goSensitivePattern(),
            'sql_denied' => '',
            'enable_analysis' => AiSetting::get('go_ai_enable_analysis', 'N') === 'Y',
            'deep_fallback' => AiSetting::get('go_ai_deep_fallback', 'Y') !== 'N',
            'channel' => 'line',
            'stream' => false,
            'user_id' => 0,
        ];

        $quota = app(GeminiQuota::class);
        if (($blocked = $quota->blockedMessage($payload)) && !$this->goClient->fallbackToBms($payload)) {
            return ['success' => false, 'reply' => $blocked];
        }

        try {
            $goResult = $this->goClient->chat($payload);
            for ($retry = 0; $retry < 3 && $this->goClient->failoverBmsPayload($payload, $goResult); $retry++) {
                $goResult = $this->goClient->chat($payload);
            }
            $goResult = $quota->afterChat($payload, $goResult);
            if ($this->goClient->geminiQuotaFailed($payload, $goResult) && $this->goClient->fallbackToBms($payload)) {
                $goResult = $this->goClient->chat($payload);
                for ($retry = 0; $retry < 3 && $this->goClient->failoverBmsPayload($payload, $goResult); $retry++) {
                    $goResult = $this->goClient->chat($payload);
                }
            }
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
     * Format Go AI result into clean, mobile-friendly plain text for LINE (with defense-in-depth patient name masking).
     */
    public function formatForLine(array $go, string $currentModuleName, ?string $redirectTargetName = null): string
    {
        if (($go['mode'] ?? '') === 'redirect') {
            $target = $redirectTargetName ?: ($go['target_module_code'] ?? 'โมดูลอื่น');

            return "🫏 คำถามนี้อยู่นอกขอบเขตของโมดูล {$currentModuleName} ครับ\n"
                . "เรื่องนี้เกี่ยวข้องกับโมดูล {$target} กรุณาสลับโมดูลหรือสอบถามในหน้าของโมดูลนั้นโดยตรงครับ";
        }

        $text = trim((string) ($go['content'] ?? ''));
        // LINE ไม่แสดงบล็อก "คำถามแนะนำเพื่อเจาะลึกข้อมูลต่อ" ที่ต่อท้ายคำตอบ (สับสน/ขัดกับคลังที่เลือก) — ใช้ปุ่มลัดแทน
        $text = trim((string) preg_replace('/\s*💡\s*\**\s*คำถามแนะนำเพื่อเจาะลึกข้อมูลต่อ.*$/us', '', $text));
        // Clean markdown **bold** and *italic* markers so LINE text looks tidy
        $text = preg_replace('/\*\*(.+?)\*\*/u', '$1', $text);
        $text = preg_replace('/(?<!\S)\*(.+?)\*(?!\S)/u', '$1', (string) $text);

        // If SQL returned entity rows that aren't already listed in summary, format compactly for mobile screens
        $rows = $go['rows'] ?? [];
        if (($go['mode'] ?? '') === 'sql' && !empty($rows) && str_contains($text, 'ดังแสดงในตารางด้านล่าง')) {
            $preview = [];
            foreach (array_slice($rows, 0, 5) as $idx => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $lines = [];
                $colIdx = 0;
                foreach (array_slice($row, 0, 5, true) as $k => $v) {
                    $cleanKey = str_replace('_', ' ', trim((string) $k));
                    $valStr = $v === null || $v === '' ? '-' : (string) $v;
                    if (preg_match('/^\d{4}-\d{2}-\d{2}([ T][\d:.+Z-]+)?$/', $valStr)) {
                        $valStr = DateThai($valStr);
                    }
                    if ($this->isPatientNameColumn((string) $k)) {
                        $valStr = $this->maskPersonName($valStr);
                    }
                    if ($colIdx === 0) {
                        $lines[] = ($idx + 1) . ". {$cleanKey}: {$valStr}";
                    } else {
                        $lines[] = "   • {$cleanKey}: {$valStr}";
                    }
                    $colIdx++;
                }
                if (!empty($lines)) {
                    $preview[] = implode("\n", $lines);
                }
            }
            if (!empty($preview)) {
                $more = count($rows) > 5 ? "\n...และอีก " . (count($rows) - 5) . ' รายการ (ดูตารางเต็มได้บนเว็บ SmartData)' : '';
                $text = str_replace('ดังแสดงในตารางด้านล่าง', "\n" . implode("\n\n", $preview) . $more, $text);
            }
        }

        if ($text === '') {
            $text = 'ขออภัยครับ ไม่สามารถสร้างคำตอบได้ในขณะนี้';
        }

        return "🫏 ดองกี้ ({$currentModuleName})\n" . $text;
    }

    protected function isPatientNameColumn(string $col): bool
    {
        return (bool) preg_match('/(fname|lname|ptname|patient_name|fullname|ชื่อ.*สกุล|ชื่อผู้ป่วย|ชื่อคนไข้)/iu', $col);
    }

    public function maskPersonName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '' || $trimmed === '-' || str_contains($trimmed, '***')) {
            return $trimmed;
        }
        $prefix = '';
        if (preg_match('/^(ด\.ญ\.|ด\.ช\.|น\.ส\.|นางสาว|นาง|นาย|พระ|นพ\.|พญ\.|ทพ\.|ทพญ\.|ภก\.|ภญ\.)\s*/u', $trimmed, $m)) {
            $prefix = $m[1] . ' ';
            $trimmed = trim(mb_substr($trimmed, mb_strlen($m[0])));
        }
        $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $masked = array_map(function (string $part): string {
            return mb_substr($part, 0, 1) . '***';
        }, $parts);

        return trim($prefix . implode(' ', $masked));
    }

    /**
     * Go expects `map[string]int`; an empty PHP array would encode as JSON `[]` and break unmarshalling,
     * so return an empty object (`{}`) when the agent has no keywords (e.g. HospitalInfoAgent).
     */
    protected function normalizeKeywordWeights(array $keywords): array|\stdClass
    {
        $out = [];
        foreach ($keywords as $k => $v) {
            if (is_int($k)) {
                $out[(string) $v] = 2;
            } else {
                $out[(string) $k] = (int) $v;
            }
        }

        return $out ?: new \stdClass();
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
