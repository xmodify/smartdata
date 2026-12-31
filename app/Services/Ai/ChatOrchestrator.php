<?php

namespace App\Services\Ai;

use App\Services\Ai\Modules\WarehouseAgent;
use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\AiSetting;
use App\Models\User;
use App\Services\Ai\Contracts\ModuleAgentInterface;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Laravel Gateway Orchestrator for Donkey AI.
 *
 * Responsibilities kept in Laravel:
 *  - Authentication, Module RBAC (1 main module = 1 isolated Donkey, no global fallback)
 *  - Chat session & message persistence (ai_chat_sessions / ai_chat_messages)
 *  - Cross-module redirect card URL generation
 *
 * Execution delegated to Go microservice (smartdata-ai):
 *  - Intent routing, Step 1 Schema Retrieval (hospital-embed), Step 2 Text-to-SQL & PDPA Guard (hospital-fast),
 *    Deterministic metrics (eGFR, LOS, growth, Reorder Point), Step 3 Analysis & SSE Streaming (hospital-fast / hospital-deep).
 */
class ChatOrchestrator
{
    public function __construct(
        protected ModuleAgentRegistry $registry,
        protected GoAiClient $goClient
    ) {
    }

    /**
     * Resolve the module's own Donkey for a user, enforcing module RBAC.
     * Returns null when no module is given, the module has no Donkey, or the user lacks access
     * (1 main module = 1 isolated Donkey — there is no global fallback).
     */
    public function resolveAgentForUser(User $user, ?string $requestedModuleCode): ?ModuleAgentInterface
    {
        $code = trim((string) $requestedModuleCode);
        if ($code === '') {
            return null;
        }

        // Knowledge-only hospital info ("ข้อมูล รพ.") has zero SQL access and is available to all Copilot users.
        if ($code === 'hospital_info') {
            return $user->hasAccessCopilot() ? $this->registry->resolve('hospital_info') : null;
        }

        if (!in_array($code, PermissionService::getAccessibleModuleCodes($user), true)) {
            return null;
        }

        return $this->registry->resolve($code);
    }

    /**
     * Process an incoming chat message synchronously (JSON response) via Go ai-service.
     */
    public function handleMessage(
        User $user,
        string $sessionUuid,
        string $messageText,
        ?string $requestedModuleCode = null,
        string $mode = 'smart',
        string $targetDb = 'auto',
        ?int $docId = null,
        ?string $predefinedSql = null,
        ?string $forceTier = null,
        string $channel = 'web',
        ?string $warehouse = null,
        array $images = []
    ): array {
        $prep = $this->prepareSessionAndPayload(
            $user,
            $sessionUuid,
            $messageText,
            $requestedModuleCode,
            $mode,
            $docId,
            $predefinedSql,
            $forceTier,
            false,
            $channel,
            $warehouse,
            $images
        );

        if (isset($prep['early_response'])) {
            return $prep['early_response'];
        }

        try {
            $goResult = $this->goClient->chat($prep['payload']);
            for ($retry = 0; $retry < 3 && $this->goClient->failoverBmsPayload($prep['payload'], $goResult); $retry++) {
                $goResult = $this->goClient->chat($prep['payload']); // BMS session โดนโควตา → ลอง session ถัดไป
            }
        } catch (\Throwable $e) {
            return $this->saveGoUnavailableError($prep['session'], $prep['agent'], $e->getMessage());
        }

        return $this->finalizeGoResult(
            $user,
            $prep['session'],
            $prep['agent'],
            $messageText,
            $prep['allowed_module_codes'],
            $goResult,
            (string) ($prep['payload']['llm']['provider'] ?? '')
        );
    }

    /**
     * Stream an incoming chat message (SSE) directly from Go ai-service to the browser.
     *
     * @param callable(string $eventType, array $eventData): void $onEvent
     */
    public function streamMessage(
        User $user,
        string $sessionUuid,
        string $messageText,
        ?string $requestedModuleCode,
        string $mode,
        ?int $docId,
        ?string $predefinedSql,
        ?string $forceTier,
        callable $onEvent,
        ?string $warehouse = null,
        array $images = []
    ): array {
        $prep = $this->prepareSessionAndPayload(
            $user,
            $sessionUuid,
            $messageText,
            $requestedModuleCode,
            $mode,
            $docId,
            $predefinedSql,
            $forceTier,
            true,
            'web',
            $warehouse,
            $images
        );

        if (isset($prep['early_response'])) {
            $onEvent('result', ['type' => 'result', 'data' => $prep['early_response']]);

            return $prep['early_response'];
        }

        try {
            $forward = function (string $eventType, array $eventData) use ($onEvent): void {
                if ($eventType !== 'result') {
                    $onEvent($eventType, $eventData);
                }
            };
            $goResult = $this->goClient->streamChat(
                $prep['payload'],
                $forward
            );
            for ($retry = 0; $retry < 3 && $this->goClient->failoverBmsPayload($prep['payload'], $goResult); $retry++) {
                $onEvent('status', ['type' => 'status', 'text' => 'สลับไปใช้ Session สำรอง...']);
                $goResult = $this->goClient->streamChat($prep['payload'], $forward);
            }
        } catch (\Throwable $e) {
            $err = $this->saveGoUnavailableError($prep['session'], $prep['agent'], $e->getMessage());
            $onEvent('result', ['type' => 'result', 'data' => $err]);

            return $err;
        }

        if (!is_array($goResult)) {
            $err = $this->saveGoUnavailableError($prep['session'], $prep['agent'], 'ไม่ได้รับผลลัพธ์สุดท้ายจาก Go AI Service');
            $onEvent('result', ['type' => 'result', 'data' => $err]);

            return $err;
        }

        $final = $this->finalizeGoResult(
            $user,
            $prep['session'],
            $prep['agent'],
            $messageText,
            $prep['allowed_module_codes'],
            $goResult,
            (string) ($prep['payload']['llm']['provider'] ?? '')
        );
        $onEvent('result', ['type' => 'result', 'data' => $final]);

        return $final;
    }

    /**
     * Validate RBAC, persist user message, and assemble the Go /v1/chat request payload.
     */
    protected function prepareSessionAndPayload(
        User $user,
        string $sessionUuid,
        string $messageText,
        ?string $requestedModuleCode,
        string $mode,
        ?int $docId,
        ?string $predefinedSql,
        ?string $forceTier,
        bool $stream,
        string $channel = 'web',
        ?string $warehouse = null,
        array $images = []
    ): array {
        $allowedModuleCodes = PermissionService::getAccessibleModuleCodes($user);
        $agent = $this->resolveAgentForUser($user, $requestedModuleCode);
        if ($agent === null) {
            return [
                'early_response' => [
                    'success' => false,
                    'mode' => 'general',
                    'content' => 'ดองกี้ทำงานแยกตามโมดูลหลัก กรุณาเปิดดองกี้จากหน้าโมดูลที่คุณมีสิทธิ์ใช้งานครับ 🙏',
                ],
            ];
        }

        // ระบบคลัง: ต้องเลือกคลังก่อนถาม (1 คำถาม = 1 คลัง) เพื่อให้ค้นเฉพาะคลังนั้นได้แม่นยำ
        $taggedQuestion = $messageText;
        if ($agent instanceof WarehouseAgent) {
            $choices = WarehouseAgent::warehouses();
            if ($warehouse === null || !isset($choices[$warehouse])) {
                return [
                    'early_response' => [
                        'success' => false,
                        'mode' => 'select_warehouse',
                        'content' => 'กรุณาเลือกคลังที่ต้องการถามก่อนครับ 🏬 (' . implode(', ', array_column($choices, 'label')) . ')',
                        'warehouses' => array_map(fn ($c, $k) => ['code' => $k, 'label' => $c['label']], $choices, array_keys($choices)),
                    ],
                ];
            }
            $agent = $agent->scopeTo($warehouse);
            $taggedQuestion = WarehouseAgent::tagQuestion($messageText, $warehouse);
        }

        $moduleCode = $agent->code();
        $effectiveRequestedDb = $agent->targetDb() ?: 'auto';

        $sessionAttrs = [
            'title' => mb_substr($messageText, 0, 35) . (mb_strlen($messageText) > 35 ? '...' : ''),
            'target_db' => $effectiveRequestedDb,
        ];
        if (Schema::hasColumn('ai_chat_sessions', 'module_code')) {
            $sessionAttrs['module_code'] = $moduleCode;
        }

        $session = AiChatSession::firstOrCreate(
            ['session_uuid' => $sessionUuid, 'user_id' => $user->id],
            $sessionAttrs
        );

        if (Schema::hasColumn('ai_chat_sessions', 'module_code') && empty($session->module_code)) {
            $session->update(['module_code' => $moduleCode]);
        }

        $recentMessages = $session->messages()
            ->reorder('id', 'desc') // relation เรียง asc ไว้แล้ว ต้องล้างก่อน ไม่งั้นได้ข้อความแรกสุดของเซสชัน
            ->take(6)
            ->get()
            ->reverse()
            ->values();

        if ($session->messages()->count() === 0) {
            $updateData = [
                'title' => mb_substr($messageText, 0, 35) . (mb_strlen($messageText) > 35 ? '...' : ''),
                'target_db' => $effectiveRequestedDb,
            ];
            if (Schema::hasColumn('ai_chat_sessions', 'module_code')) {
                $updateData['module_code'] = $moduleCode;
            }
            $session->update($updateData);
        }

        $attachmentMeta = [];
        foreach ($images as $img) {
            if (!empty($img['path'])) {
                $attachmentMeta[] = [
                    'path' => (string) $img['path'],
                    'mime_type' => (string) ($img['mime_type'] ?? 'image/jpeg'),
                    'filename' => (string) ($img['filename'] ?? 'image.jpg'),
                ];
            }
        }
        $userMsgData = [
            'session_id' => $session->id,
            'role' => 'user',
            'content' => $messageText,
            'message_type' => !empty($attachmentMeta) ? 'image' : 'text',
            'target_db' => $effectiveRequestedDb,
        ];
        if (!empty($attachmentMeta) && Schema::hasColumn('ai_chat_messages', 'attachments')) {
            $userMsgData['attachments'] = $attachmentMeta;
        }
        AiChatMessage::create($userMsgData);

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

        $allowDomainsRaw = (string) AiSetting::get('web_search_allow_domains', '');
        $allowDomains = array_values(array_filter(array_map('trim', preg_split('/[,\s]+/', $allowDomainsRaw) ?: [])));
        $goImages = [];
        foreach ($images as $img) {
            if (!empty($img['data_base64'])) {
                $goImages[] = [
                    'mime_type' => (string) ($img['mime_type'] ?? 'image/jpeg'),
                    'data_base64' => (string) $img['data_base64'],
                    'filename' => (string) ($img['filename'] ?? ''),
                ];
            }
        }

        $llmConfig = $this->goClient->buildLlmConfig(['_rotate' => true]);
        $llmProvider = (string) ($llmConfig['provider'] ?? '');
        $systemPrompt = $agent->systemPrompt();

        if (in_array($moduleCode, ['hosxp', 'mra'], true)) {
            $clinicalAccess = app(ClinicalAccessService::class);
            $emrAccess = $clinicalAccess->evaluate($user, $channel, $llmProvider);
            $isEmrLookup = $clinicalAccess->isIndividualEmrQuery($messageText);

            if ($isEmrLookup && !$emrAccess['allowed']) {
                \Illuminate\Support\Facades\Log::info('ai.emr.denied', [
                    'user_id' => $user->id,
                    'module' => $moduleCode,
                    'channel' => $channel,
                    'provider' => $llmProvider,
                    'reason' => $emrAccess['reason'],
                    'profession' => $emrAccess['profession_code'],
                ]);

                return [
                    'early_response' => [
                        'success' => false,
                        'mode' => 'general',
                        'module_code' => $moduleCode,
                        'content' => (string) $emrAccess['message'],
                    ],
                ];
            }

            if ($isEmrLookup && $emrAccess['allowed']) {
                \Illuminate\Support\Facades\Log::info('ai.emr.allowed', [
                    'user_id' => $user->id,
                    'module' => $moduleCode,
                    'channel' => $channel,
                    'profession' => $emrAccess['profession_code'],
                    'has_doctor_code' => !empty($emrAccess['doctor_code']),
                ]);
            }

            $systemPrompt .= $clinicalAccess->promptContext($emrAccess);
        }

        $payload = [
            'module_code' => $moduleCode,
            'question' => $taggedQuestion,
            'mode' => $mode,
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
                'system_prompt' => $systemPrompt,
            ],
            'directory' => $directory,
            'allowed_module_codes' => array_values($allowedModuleCodes),
            'history' => $history,
            'doc_id' => $docId,
            'llm' => $llmConfig,
            'rag' => array_merge([
                'top_k' => (int) AiSetting::get('rag_top_k', 4),
                'min_score' => (float) AiSetting::get('rag_min_score', 0.55),
            ], $agent->ragOptions()),
            'images' => $goImages,
            'web_search' => [
                'enabled' => AiSetting::get('web_search_enabled', 'N') === 'Y',
                'provider' => (string) AiSetting::get('web_search_provider', 'searxng'),
                'base_url' => (string) AiSetting::get('web_search_base_url', ''),
                'api_key' => (string) AiSetting::get('web_search_api_key', ''),
                'allow_domains' => $allowDomains,
            ],
            'sensitive_pattern' => $this->goSensitivePattern(),
            'sql_denied' => $this->sqlDeniedMessage($user, $effectiveRequestedDb),
            'predefined_sql' => $predefinedSql ?: '',
            'enable_analysis' => AiSetting::get('go_ai_enable_analysis', config('ai.go_enable_analysis', false) ? 'Y' : 'N') === 'Y',
            'deep_fallback' => AiSetting::get('go_ai_deep_fallback', config('ai.go_deep_fallback', true) ? 'Y' : 'N') !== 'N',
            'force_tier' => $forceTier ?: '',
            'channel' => $channel,
            'stream' => $stream,
            'user_id' => (int) $user->id,
        ];

        return [
            'session' => $session,
            'agent' => $agent,
            'allowed_module_codes' => $allowedModuleCodes,
            'payload' => $payload,
        ];
    }

    /**
     * Persist assistant reply and enrich with Laravel-only fields (module redirect URLs, follow-up hints).
     */
    /**
     * บันทึกคำตอบ + แนบ message_id ให้หน้าแชต (ใช้ปุ่ม "คำตอบไม่ถูกต้อง") + เก็บเคสที่ตอบพลาดไว้ใน ai_failure_logs
     */
    protected function finalizeGoResult(
        User $user,
        AiChatSession $session,
        ModuleAgentInterface $agent,
        string $messageText,
        array $allowedModuleCodes,
        array $go,
        string $provider = ''
    ): array {
        $result = $this->persistGoResult($user, $session, $agent, $messageText, $allowedModuleCodes, $go);

        $messageId = AiChatMessage::where('session_id', $session->id)->where('role', 'assistant')->orderByDesc('id')->value('id');
        if ($messageId && is_array($result)) {
            $result['message_id'] = (int) $messageId;
        }
        app(AiFailureLogger::class)->recordFromResult($go, [
            'message_id' => $messageId,
            'user_id' => $user->id,
            'module_code' => $agent->code(),
            'provider' => $provider !== '' ? $provider : null,
            'question' => $messageText,
        ]);

        return $result;
    }

    protected function persistGoResult(
        User $user,
        AiChatSession $session,
        ModuleAgentInterface $agent,
        string $messageText,
        array $allowedModuleCodes,
        array $go
    ): array {
        $mode = (string) ($go['mode'] ?? 'general');

        if ($mode === 'redirect' && !empty($go['target_module_code'])) {
            $targetAgent = $this->registry->resolve((string) $go['target_module_code']);
            if ($targetAgent !== null) {
                return $this->handleOutOfScopeRedirect(
                    $user,
                    $session,
                    $agent,
                    $targetAgent,
                    $messageText,
                    $allowedModuleCodes
                );
            }
        }

        if ($mode === 'sql') {
            if ($mode === 'vision' || $mode === 'web') {
            $content = (string) ($go['content'] ?? '');
            $webSources = (array) ($go['web_sources'] ?? []);
            AiChatMessage::create([
                'session_id' => $session->id,
                'role' => 'assistant',
                'content' => $content,
                'message_type' => $mode === 'web' ? 'web_result' : 'text',
                'sources' => !empty($webSources) ? ['web_sources' => $webSources] : null,
            ]);
            $session->touch();

            return [
                'success' => (bool) ($go['success'] ?? true),
                'mode' => $mode,
                'module_code' => $agent->code(),
                'content' => $content,
                'web_sources' => $webSources,
                'model' => $go['model'] ?? null,
                'tier' => $go['tier'] ?? null,
                'timings_ms' => $go['timings_ms'] ?? null,
            ];
        }

        $content = (string) ($go['content'] ?? '');
            $sql = $go['sql'] ?? null;

            if (!empty($go['success'])) {
                if (!empty($go['append_hints']) && is_string($sql)) {
                    $hints = $agent->followUpHints($messageText, $sql);
                    if (empty($hints) && !empty($go['fallback_hints'])) {
                        $hints = (array) $go['fallback_hints'];
                    }
                    if (!empty($hints)) {
                        $hintItems = array_map(fn ($h) => "  • *\"{$h}\"*", $hints);
                        $content .= "\n\n💡 **คำถามแนะนำเพื่อเจาะลึกข้อมูลต่อ:**\n" . implode("\n", $hintItems);
                    }
                }

                AiChatMessage::create([
                    'session_id' => $session->id,
                    'role' => 'assistant',
                    'content' => $content,
                    'message_type' => 'sql_query',
                    'generated_sql' => $sql,
                    'query_result' => $go['rows'] ?? [],
                    'target_db' => $go['target_db'] ?? $agent->targetDb(),
                ]);
                $session->touch();

                return [
                    'success' => true,
                    'mode' => 'sql',
                    'module_code' => $agent->code(),
                    'target_db' => $go['target_db'] ?? $agent->targetDb(),
                    'content' => $content,
                    'sql' => $sql,
                    'columns' => $go['columns'] ?? [],
                    'rows' => $go['rows'] ?? [],
                    'count' => (int) ($go['count'] ?? 0),
                    'execution_ms' => (int) ($go['execution_ms'] ?? 0),
                    'user_prompt' => $messageText,
                    'web_sources' => $go['web_sources'] ?? [],
                    'model' => $go['model'] ?? null,
                    'tier' => $go['tier'] ?? null,
                    'timings_ms' => $go['timings_ms'] ?? null,
                ];
            }

            AiChatMessage::create([
                'session_id' => $session->id,
                'role' => 'assistant',
                'content' => $content,
                'message_type' => 'sql_query',
                'generated_sql' => $sql,
                'target_db' => $go['target_db'] ?? $agent->targetDb(),
            ]);
            $session->touch();

            return [
                'success' => false,
                'mode' => 'sql',
                'module_code' => $agent->code(),
                'content' => $content,
                'sql' => $sql,
                'raw_error' => $go['raw_error'] ?? null,
                'target_db' => $go['target_db'] ?? $agent->targetDb(),
            ];
        }

        if ($mode === 'rag') {
            if ($mode === 'vision' || $mode === 'web') {
            $content = (string) ($go['content'] ?? '');
            $webSources = (array) ($go['web_sources'] ?? []);
            AiChatMessage::create([
                'session_id' => $session->id,
                'role' => 'assistant',
                'content' => $content,
                'message_type' => $mode === 'web' ? 'web_result' : 'text',
                'sources' => !empty($webSources) ? ['web_sources' => $webSources] : null,
            ]);
            $session->touch();

            return [
                'success' => (bool) ($go['success'] ?? true),
                'mode' => $mode,
                'module_code' => $agent->code(),
                'content' => $content,
                'web_sources' => $webSources,
                'model' => $go['model'] ?? null,
                'tier' => $go['tier'] ?? null,
                'timings_ms' => $go['timings_ms'] ?? null,
            ];
        }

        $content = (string) ($go['content'] ?? '');
            $sources = (array) ($go['sources'] ?? []);

            AiChatMessage::create([
                'session_id' => $session->id,
                'role' => 'assistant',
                'content' => $content,
                'message_type' => 'rag_result',
                'sources' => $sources,
            ]);
            $session->touch();

            return [
                'success' => (bool) ($go['success'] ?? true),
                'mode' => 'rag',
                'module_code' => $agent->code(),
                'content' => $content,
                'sources' => $sources,
                'model' => $go['model'] ?? null,
                'tier' => $go['tier'] ?? null,
                'timings_ms' => $go['timings_ms'] ?? null,
            ];
        }

        if ($mode === 'vision' || $mode === 'web') {
            $content = (string) ($go['content'] ?? '');
            $webSources = (array) ($go['web_sources'] ?? []);
            AiChatMessage::create([
                'session_id' => $session->id,
                'role' => 'assistant',
                'content' => $content,
                'message_type' => $mode === 'web' ? 'web_result' : 'text',
                'sources' => !empty($webSources) ? ['web_sources' => $webSources] : null,
            ]);
            $session->touch();

            return [
                'success' => (bool) ($go['success'] ?? true),
                'mode' => $mode,
                'module_code' => $agent->code(),
                'content' => $content,
                'web_sources' => $webSources,
                'model' => $go['model'] ?? null,
                'tier' => $go['tier'] ?? null,
                'timings_ms' => $go['timings_ms'] ?? null,
            ];
        }

        $content = (string) ($go['content'] ?? '');
        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $content,
            'message_type' => 'text',
        ]);
        $session->touch();

        return [
            'success' => (bool) ($go['success'] ?? true),
            'mode' => 'general',
            'module_code' => $agent->code(),
            'content' => $content,
            'model' => $go['model'] ?? null,
            'tier' => $go['tier'] ?? null,
            'timings_ms' => $go['timings_ms'] ?? null,
        ];
    }

    protected function saveGoUnavailableError(AiChatSession $session, ModuleAgentInterface $agent, string $rawErr): array
    {
        // ข้อความถึงผู้ใช้เป็นแบบกลาง ๆ — สาเหตุจริง (บริการปิด / คำขอถูกปฏิเสธ / หมดเวลา) ต้องดูจาก log
        \Illuminate\Support\Facades\Log::warning("Donkey Go AI failed [{$agent->code()}]: {$rawErr}");

        $msg = "ขออภัยครับ ขณะนี้ไม่สามารถเชื่อมต่อบริการ Go AI Engine (`smartdata-ai`) ได้ครับ 🙏\n\n"
            . "💡 *สำหรับผู้ดูแลระบบ: กรุณาตรวจสอบสถานะบริการ `smartdata-ai` ที่หน้า ตั้งค่า AI Engine หรือหน้า อัปเกรดโครงสร้างระบบ*";

        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $msg,
            'message_type' => 'text',
        ]);
        $session->touch();

        return [
            'success' => false,
            'mode' => 'general',
            'module_code' => $agent->code(),
            'content' => $msg,
            'raw_error' => $rawErr,
        ];
    }

    /**
     * Politely inform user that question belongs to another module and provide a 1-click recommendation card.
     */
    protected function handleOutOfScopeRedirect(
        User $user,
        AiChatSession $session,
        ModuleAgentInterface $currentAgent,
        ModuleAgentInterface $targetAgent,
        string $messageText,
        array $allowedModuleCodes
    ): array {
        $canAccess = ($user->role === 'admin') || in_array($targetAgent->code(), $allowedModuleCodes, true);
        $currentName = $currentAgent->displayName();
        $targetName = $targetAgent->displayName();

        $moduleUrl = null;
        if ($canAccess && $targetAgent->entryRoute() && Route::has($targetAgent->entryRoute())) {
            try {
                $moduleUrl = route($targetAgent->entryRoute());
            } catch (\Throwable $e) {
                $moduleUrl = null;
            }
        }

        $chatUrl = $canAccess && Route::has('ai.chat')
            ? route('ai.chat', ['module' => $targetAgent->code(), 'q' => $messageText])
            : null;

        if ($canAccess) {
            $reply = "คำถามนี้อยู่นอกขอบเขตของโมดูล **{$currentName}** ครับ 🫏\n\n"
                . "ข้อมูลหรือเรื่องนี้เกี่ยวข้องกับโมดูล **{$targetName}** ({$targetAgent->shortName()}) โดยตรง "
                . "คุณสามารถกดปุ่มด้านล่างเพื่อสลับไปใช้งานดองกี้ในโมดูล **{$targetAgent->shortName()}** ได้ทันทีครับ 👇";
        } else {
            $reply = "คำถามนี้อยู่นอกขอบเขตของโมดูล **{$currentName}** ครับ 🫏\n\n"
                . "เรื่องดังกล่าวอยู่ในความรับผิดชอบของโมดูล **{$targetName}** ซึ่งบัญชีของคุณยังไม่ได้รับสิทธิ์เข้าถึงในขณะนี้ "
                . "หากจำเป็นต้องใช้งานข้อมูลส่วนนี้ กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อขอเปิดสิทธิ์ครับ 🙏";
        }

        $recommendation = [
            'code' => $targetAgent->code(),
            'name' => $targetName,
            'short_name' => $targetAgent->shortName(),
            'subtitle' => $targetAgent->uiConfig()['subtitle'] ?? '',
            'icon' => $targetAgent->icon(),
            'color' => $targetAgent->accentColor(),
            'can_access' => $canAccess,
            'module_url' => $moduleUrl,
            'chat_url' => $chatUrl,
        ];

        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $reply,
            'message_type' => 'module_redirect',
            'sources' => ['recommended_module' => $recommendation],
        ]);

        $session->touch();

        return [
            'success' => true,
            'mode' => 'redirect',
            'module_code' => $currentAgent->code(),
            'content' => $reply,
            'recommended_module' => $recommendation,
        ];
    }

    protected function sqlDeniedMessage(User $user, string $effectiveTargetDb): string
    {
        if ($user->role === 'admin') {
            return '';
        }

        if ($effectiveTargetDb === 'hosxp'
            && !$user->canAccessMainModule('hosxp')
            && !$user->canAccessMainModule('dashboard')
            && !$user->canAccessMainModule('mra')) {
            return 'ขออภัยครับ บัญชีของคุณยังไม่ได้รับสิทธิ์เข้าถึงข้อมูลฐานข้อมูล HOSxP กรุณาติดต่อผู้ดูแลระบบครับ 🙏';
        }

        if ($effectiveTargetDb === 'backoffice'
            && !$user->canAccessMainModule('hr_payroll')
            && !$user->canAccessMainModule('warehouse')
            && !$user->canAccessMainModule('asset')
            && !$user->canAccessMainModule('incident')) {
            return 'ขออภัยครับ บัญชีของคุณยังไม่ได้รับสิทธิ์เข้าถึงข้อมูลฐานข้อมูล BackOffice กรุณาติดต่อผู้ดูแลระบบครับ 🙏';
        }

        return '';
    }

    /**
     * Normalize domainKeywords() into map<string, int> for Go JSON decoding.
     *
     * @return array<string, int>
     */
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

    /**
     * Convert PHP regex `/pattern/i` from config/schema_docs.php to Go RE2 `(?i)pattern`.
     */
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
