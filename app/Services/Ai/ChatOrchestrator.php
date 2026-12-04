<?php

namespace App\Services\Ai;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\User;
use App\Services\Ai\Contracts\ModuleAgentInterface;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class ChatOrchestrator
{
    public function __construct(
        protected ModuleAgentRegistry $registry,
        protected IntentRouter $intentRouter,
        protected TextToSqlService $sqlService,
        protected VectorRagService $ragService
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
        if ($code === '' || !in_array($code, PermissionService::getAccessibleModuleCodes($user), true)) {
            return null;
        }

        return $this->registry->resolve($code);
    }

    /**
     * Process an incoming chat message within the resolved module agent's scope.
     */
    public function handleMessage(
        User $user,
        string $sessionUuid,
        string $messageText,
        ?string $requestedModuleCode = null,
        string $mode = 'smart',
        string $targetDb = 'auto',
        ?int $docId = null
    ): array {
        $allowedModuleCodes = PermissionService::getAccessibleModuleCodes($user);
        $agent = $this->resolveAgentForUser($user, $requestedModuleCode);
        if ($agent === null) {
            return [
                'success' => false,
                'mode' => 'general',
                'content' => 'ดองกี้ทำงานแยกตามโมดูลหลัก กรุณาเปิดดองกี้จากหน้าโมดูลที่คุณมีสิทธิ์ใช้งานครับ 🙏',
            ];
        }
        $moduleCode = $agent->code();

        // Lock target DB to the module's configured DB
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

        // Ensure module_code is kept synced on brand-new or legacy empty sessions
        if (Schema::hasColumn('ai_chat_sessions', 'module_code') && empty($session->module_code)) {
            $session->update(['module_code' => $moduleCode]);
        }

        // Load recent conversation messages before saving this new user message
        $recentMessages = $session->messages()
            ->orderBy('created_at', 'desc')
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

        // Save user message
        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'user',
            'content' => $messageText,
            'message_type' => 'text',
            'target_db' => $effectiveRequestedDb,
        ]);

        // Route intent & apply cross-module scope guard
        $routeResult = $this->intentRouter->route(
            $messageText,
            $agent,
            $session,
            $recentMessages,
            $mode,
            $effectiveRequestedDb
        );

        $intent = $routeResult['intent'];

        if ($intent === 'out_of_scope' && isset($routeResult['target_agent'])) {
            return $this->handleOutOfScopeRedirect(
                $user,
                $session,
                $agent,
                $routeResult['target_agent'],
                $messageText,
                $allowedModuleCodes
            );
        }

        if ($intent === 'sql') {
            return $this->handleSqlIntent(
                $user,
                $session,
                $agent,
                $messageText,
                $effectiveRequestedDb,
                $recentMessages,
                $allowedModuleCodes
            );
        }

        if ($intent === 'rag') {
            return $this->handleRagIntent(
                $session,
                $agent,
                $messageText,
                $docId,
                $allowedModuleCodes
            );
        }

        // คำถามทั่วไป: ลองค้นคลังความรู้ของโมดูลก่อน (เอกสารโมดูลนี้ + ส่วนกลาง) — เจอท่อนที่ถึงเกณฑ์ค่อยตอบจากเอกสาร
        if (empty($routeResult['skip_rag'])
            && $this->ragService->hasSearchableChunks($agent->code(), $allowedModuleCodes)) {
            $ragResult = $this->ragService->searchAndAnswer($messageText, null, $agent->code(), $allowedModuleCodes);
            if (!empty($ragResult['sources'])) {
                return $this->saveRagAnswer($session, $agent, $ragResult);
            }
        }

        return $this->handleGeneralIntent($session, $agent);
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

    /**
     * Handle Text-to-SQL within the active module's DB & Table Whitelist.
     */
    protected function handleSqlIntent(
        User $user,
        AiChatSession $session,
        ModuleAgentInterface $agent,
        string $messageText,
        string $targetDb,
        $recentMessages,
        array $allowedModuleCodes
    ): array {
        $lastSqlMsg = $recentMessages->where('message_type', 'sql_query')->last();
        $previousDb = $lastSqlMsg?->target_db ?? ($session->target_db !== 'auto' ? $session->target_db : null);

        $effectiveTargetDb = $agent->targetDb() ?: 'auto';

        // RBAC Data Access Guardrail for SQL Databases
        if ($user->role !== 'admin') {
            if ($effectiveTargetDb === 'hosxp'
                && !$user->canAccessMainModule('hosxp')
                && !$user->canAccessMainModule('dashboard')
                && !$user->canAccessMainModule('mra')) {
                return [
                    'success' => false,
                    'mode' => 'sql',
                    'content' => 'ขออภัยครับ บัญชีของคุณยังไม่ได้รับสิทธิ์เข้าถึงข้อมูลฐานข้อมูล HOSxP กรุณาติดต่อผู้ดูแลระบบครับ 🙏',
                ];
            }
            if ($effectiveTargetDb === 'backoffice'
                && !$user->canAccessMainModule('hr_payroll')
                && !$user->canAccessMainModule('warehouse')
                && !$user->canAccessMainModule('asset')
                && !$user->canAccessMainModule('incident')) {
                return [
                    'success' => false,
                    'mode' => 'sql',
                    'content' => 'ขออภัยครับ บัญชีของคุณยังไม่ได้รับสิทธิ์เข้าถึงข้อมูลฐานข้อมูล BackOffice กรุณาติดต่อผู้ดูแลระบบครับ 🙏',
                ];
            }
        }

        // Determine strict Table Whitelist
        $allowedTables = $agent->allowedTables();

        $sqlHistory = [];
        foreach ($recentMessages->take(-4) as $m) {
            $sqlHistory[] = [
                'role' => $m->role,
                'content' => $m->content,
                'sql' => $m->generated_sql,
                'target_db' => $m->target_db,
            ];
        }

        $sqlResult = $this->sqlService->query(
            $messageText,
            $effectiveTargetDb,
            $sqlHistory,
            $agent,
            $allowedTables
        );

        if ($sqlResult['success']) {
            AiChatMessage::create([
                'session_id' => $session->id,
                'role' => 'assistant',
                'content' => $sqlResult['explanation'],
                'message_type' => 'sql_query',
                'generated_sql' => $sqlResult['sql'],
                'query_result' => $sqlResult['rows'],
                'target_db' => $sqlResult['target_db'],
            ]);

            $session->touch();

            return [
                'success' => true,
                'mode' => 'sql',
                'module_code' => $agent->code(),
                'target_db' => $sqlResult['target_db'],
                'content' => $sqlResult['explanation'],
                'sql' => $sqlResult['sql'],
                'columns' => $sqlResult['columns'],
                'rows' => $sqlResult['rows'],
                'count' => $sqlResult['count'],
                'execution_ms' => $sqlResult['execution_ms'] ?? 0,
                'user_prompt' => $messageText,
            ];
        }

        $displayMsg = $sqlResult['polite_message'] ?? $sqlResult['error'];
        $rawError = $sqlResult['raw_error'] ?? null;

        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $displayMsg,
            'message_type' => 'sql_query',
            'generated_sql' => $sqlResult['sql'] ?? null,
            'target_db' => $sqlResult['target_db'] ?? null,
        ]);

        return [
            'success' => false,
            'mode' => 'sql',
            'module_code' => $agent->code(),
            'content' => $displayMsg,
            'sql' => $sqlResult['sql'] ?? null,
            'raw_error' => $rawError,
            'target_db' => $sqlResult['target_db'] ?? null,
        ];
    }

    /**
     * Handle module-scoped Vector RAG search.
     */
    protected function handleRagIntent(
        AiChatSession $session,
        ModuleAgentInterface $agent,
        string $messageText,
        ?int $docId,
        array $allowedModuleCodes
    ): array {
        $ragResult = $this->ragService->searchAndAnswer(
            $messageText,
            $docId,
            $agent->code(),
            $allowedModuleCodes
        );

        return $this->saveRagAnswer($session, $agent, $ragResult);
    }

    /**
     * บันทึกและส่งคำตอบที่มาจากคลังความรู้
     */
    protected function saveRagAnswer(AiChatSession $session, ModuleAgentInterface $agent, array $ragResult): array
    {
        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $ragResult['answer'],
            'message_type' => 'rag_result',
            'sources' => $ragResult['sources'],
        ]);

        $session->touch();

        return [
            'success' => true,
            'mode' => 'rag',
            'module_code' => $agent->code(),
            'content' => $ragResult['answer'],
            'sources' => $ragResult['sources'],
        ];
    }

    /**
     * Handle general conversation constrained strictly to the active module's persona & scope.
     */
    protected function handleGeneralIntent(AiChatSession $session, ModuleAgentInterface $agent): array
    {
        $provider = AiManager::getActiveProvider();

        $recentMsgs = $session->messages()
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get()
            ->reverse()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->toArray();

        $systemPrompt = $agent->systemPrompt()
            . "\n\nรายชื่อโมดูลทั้งหมดในระบบ SmartData (ใช้อ้างอิงเมื่อต้องแนะนำให้ผู้ใช้สลับไปโมดูลอื่นที่เกี่ยวข้องเท่านั้น):\n"
            . $this->registry->moduleDirectorySummary();

        array_unshift($recentMsgs, ['role' => 'system', 'content' => $systemPrompt]);

        $reply = $provider->chat($recentMsgs);

        AiChatMessage::create([
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $reply,
            'message_type' => 'text',
        ]);

        $session->touch();

        return [
            'success' => true,
            'mode' => 'general',
            'module_code' => $agent->code(),
            'content' => $reply,
        ];
    }
}
