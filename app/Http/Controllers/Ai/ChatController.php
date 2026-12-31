<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\AiChatSession;
use App\Models\AiKnowledgeDoc;
use App\Models\AiSetting;
use App\Models\SysModule;
use App\Services\Ai\ChatOrchestrator;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use App\Services\PermissionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function __construct(
        protected ChatOrchestrator $orchestrator,
        protected ModuleAgentRegistry $registry,
        protected \App\Services\Ai\CopilotConcurrency $concurrency
    ) {
    }

    /**
     * Main Full-Screen Chat UI (module-scoped when ?module=xxx is provided).
     */
    public function index(Request $request)
    {
        if (!AiSetting::isCopilotEnabled()) {
            return redirect()->route('hub.index')
                ->with('warning', 'ระบบ SmartData Copilot ปิดให้บริการชั่วคราวโดยผู้ดูแลระบบ');
        }

        if (!auth()->check() || !auth()->user()->hasAccessCopilot()) {
            return redirect()->route('hub.index')
                ->with('warning', 'คุณไม่มีสิทธิ์เข้าใช้งานระบบ SmartData Copilot กรุณาติดต่อผู้ดูแลระบบ');
        }

        $user = auth()->user();
        $userId = $user->id;
        $requestedModule = $request->query('module');
        $prefillQuery = trim((string) $request->query('q', ''));
        $allowedModuleCodes = PermissionService::getAccessibleModuleCodes($user);

        // If a specific session UUID is requested without ?module=, inherit its module_code
        $sessionUuid = $request->query('session');
        $requestedSession = null;
        if ($sessionUuid) {
            $requestedSession = AiChatSession::where('session_uuid', $sessionUuid)
                ->where('user_id', $userId)
                ->with('messages')
                ->first();
            if (!$requestedModule && $requestedSession && !empty($requestedSession->module_code)) {
                $requestedModule = $requestedSession->module_code;
            }
        }

        // 1 โมดูลหลัก = 1 ดองกี้ — ไม่มีดองกี้กลาง: ต้องเปิดจากโมดูลที่มีดองกี้และผู้ใช้มีสิทธิ์
        $activeAgent = $this->orchestrator->resolveAgentForUser($user, $requestedModule);
        if ($activeAgent === null) {
            return redirect()->route('hub.index')
                ->with('warning', 'ดองกี้ทำงานแยกตามโมดูลหลัก กรุณาเปิดดองกี้จากหน้าโมดูลที่ต้องการครับ');
        }
        $activeModuleCode = $activeAgent->code();
        $agentConfig = $activeAgent->uiConfig();
        $activeModule = SysModule::where('code', $activeModuleCode)->first();

        // Build accessible module switcher list for header dropdown (starting with ข้อมูล รพ.)
        $accessibleAgents = [];
        if ($hospAgent = $this->registry->resolve('hospital_info')) {
            $accessibleAgents[] = $hospAgent->uiConfig();
        }
        foreach ($allowedModuleCodes as $code) {
            if ($modAgent = $this->registry->resolve($code)) {
                $accessibleAgents[] = $modAgent->uiConfig();
            }
        }

        // Scope chat history to active module
        $hasSessionModuleCol = Schema::hasColumn('ai_chat_sessions', 'module_code');
        $sessionsQuery = AiChatSession::where('user_id', $userId)
            ->orderBy('updated_at', 'desc');
        if ($hasSessionModuleCol) {
            $sessionsQuery->where('module_code', $activeModuleCode);
        }
        $sessions = $sessionsQuery->take(25)->get();

        $currentSession = $requestedSession;
        if ($currentSession && $hasSessionModuleCol && $currentSession->module_code !== $activeModuleCode) {
            $currentSession = null;
        }

        // If prefill query came from a cross-module redirect, start a clean session for that module
        if ($prefillQuery !== '' && !$requestedSession) {
            $currentSession = null;
        } elseif (!$currentSession) {
            $currentSession = $sessions->first();
            if ($currentSession) {
                $currentSession->load('messages');
            }
        }

        if (!$currentSession) {
            $sessionData = [
                'user_id' => $userId,
                'session_uuid' => (string) Str::uuid(),
                'title' => 'การสนทนาใหม่',
                'target_db' => $activeAgent->targetDb() ?: 'auto',
            ];
            if ($hasSessionModuleCol) {
                $sessionData['module_code'] = $activeModuleCode;
            }
            $currentSession = AiChatSession::create($sessionData);
            $sessions->prepend($currentSession);
        }

        $docsQuery = AiKnowledgeDoc::where('status', 'indexed')->select(['id', 'title']);
        if (Schema::hasColumn('ai_knowledge_docs', 'module_code')) {
            // เอกสารของโมดูลนี้ + เอกสารกลางของ รพ. (module_code = 'global')
            $scopeCodes = ['global', $activeModuleCode];
            $docsQuery->where(function ($q) use ($scopeCodes) {
                $q->whereIn('module_code', $scopeCodes)->orWhereNull('module_code');
            });
        }
        $docs = $docsQuery->get();

        return view('ai.chat', compact(
            'sessions',
            'currentSession',
            'docs',
            'activeModuleCode',
            'activeModule',
            'agentConfig',
            'accessibleAgents',
            'prefillQuery'
        ));
    }

    /**
     * Handle incoming chat message from AJAX (Floating Widget & Full Chat UI).
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string',
            'session_uuid' => 'required|string',
            'images' => 'nullable|array|max:3',
            'images.*' => 'file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $images = $this->storeUploadedImages($request);
        if (trim((string) $request->input('message', '')) === '' && empty($images)) {
            return response()->json(['success' => false, 'content' => 'กรุณาพิมพ์คำถามหรือแนบรูปภาพอย่างน้อย 1 รูป'], 422);
        }

        if (!AiSetting::isCopilotEnabled()) {
            return response()->json([
                'success' => false,
                'content' => 'ระบบ SmartData Copilot ปิดให้บริการชั่วคราวโดยผู้ดูแลระบบ',
            ], 403);
        }

        if (!auth()->check() || !auth()->user()->hasAccessCopilot()) {
            return response()->json([
                'success' => false,
                'content' => 'คุณไม่มีสิทธิ์เข้าใช้งานระบบ SmartData Copilot กรุณาติดต่อผู้ดูแลระบบ',
            ], 403);
        }

        $user = auth()->user();
        $userId = $user->id;
        $messageText = trim((string) $request->input('message', ''));
        if ($messageText === '' && !empty($images)) {
            $messageText = 'ช่วยอ่านและสรุปรายละเอียดสำคัญจากภาพนี้ให้ชัดเจน';
        }
        $sessionUuid = (string) $request->input('session_uuid');
        $mode = (string) $request->input('mode', 'smart');
        $targetDb = (string) $request->input('target_db', 'auto');
        $docId = $request->filled('doc_id') ? (int) $request->input('doc_id') : null;
        $requestedModuleCode = trim((string) $request->input('module_code', ''));
        // ห้ามรับ raw predefined_sql จาก client โดยตรง (ป้องกัน bypass LLM guard / SQL Oracle)
        $predefinedSql = null;
        $forceTier = $request->filled('force_tier') ? (string) $request->input('force_tier') : null;
        $warehouse = $request->filled('warehouse') ? (string) $request->input('warehouse') : null;

        // 1. User Anti-Spam / In-Flight Lock
        $userLock = $this->concurrency->acquireUser($userId);
        if (!$userLock) {
            return response()->json([
                'success' => false,
                'content' => 'ระบบกำลังประมวลผลคำถามก่อนหน้าของคุณอยู่ กรุณารอสักครู่ครับ ⏳',
            ], 429);
        }

        // 2. System-wide Concurrency Limiter (ความจุปรับตามจำนวน session เมื่อใช้ BMS)
        $slotLock = $this->concurrency->acquireSlot();
        if (!$slotLock) {
            $userLock->release();
            return response()->json([
                'success' => false,
                'content' => $this->concurrency->busyMessage(),
            ], 429);
        }

        try {
            $result = $this->orchestrator->handleMessage(
                $user,
                $sessionUuid,
                $messageText,
                $requestedModuleCode,
                $mode,
                $targetDb,
                $docId,
                $predefinedSql,
                $forceTier,
                'web',
                $warehouse,
                $images
            );

            return response()->json($result);
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('AI Chat sendMessage error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'content' => 'ขออภัยครับ ระบบเกิดข้อขัดข้องชั่วคราวในการประมวลผล กรุณาลองใหม่อีกครั้ง',
            ], 500);
        } finally {
            $slotLock?->release();
            $userLock?->release();
        }
    }

    /**
     * Stream chat response via Server-Sent Events (text/event-stream) backed by Go ai-service.
     */
    public function streamMessage(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string',
            'session_uuid' => 'required|string',
            'images' => 'nullable|array|max:3',
            'images.*' => 'file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $images = $this->storeUploadedImages($request);
        if (trim((string) $request->input('message', '')) === '' && empty($images)) {
            return response()->json(['success' => false, 'content' => 'กรุณาพิมพ์คำถามหรือแนบรูปภาพอย่างน้อย 1 รูป'], 422);
        }

        if (!AiSetting::isCopilotEnabled() || !auth()->check() || !auth()->user()->hasAccessCopilot()) {
            return response()->json([
                'success' => false,
                'content' => 'คุณไม่มีสิทธิ์เข้าใช้งานระบบ SmartData Copilot กรุณาติดต่อผู้ดูแลระบบ',
            ], 403);
        }

        $user = auth()->user();
        $messageText = trim((string) $request->input('message', ''));
        if ($messageText === '' && !empty($images)) {
            $messageText = 'ช่วยอ่านและสรุปรายละเอียดสำคัญจากภาพนี้ให้ชัดเจน';
        }
        $sessionUuid = (string) $request->input('session_uuid');
        $mode = (string) $request->input('mode', 'smart');
        $docId = $request->filled('doc_id') ? (int) $request->input('doc_id') : null;
        $requestedModuleCode = trim((string) $request->input('module_code', ''));
        // ห้ามรับ raw predefined_sql จาก client โดยตรง (ป้องกัน bypass LLM guard / SQL Oracle)
        $predefinedSql = null;
        $forceTier = $request->filled('force_tier') ? (string) $request->input('force_tier') : null;
        $warehouse = $request->filled('warehouse') ? (string) $request->input('warehouse') : null;

        return response()->stream(function () use (
            $user,
            $sessionUuid,
            $messageText,
            $requestedModuleCode,
            $mode,
            $docId,
            $predefinedSql,
            $forceTier,
            $warehouse,
            $images
        ) {
            @set_time_limit(180);
            if (function_exists('apache_setenv')) {
                @apache_setenv('no-gzip', '1');
            }
            @ini_set('zlib.output_compression', '0');

            $emit = function (string $eventType, array $eventData): void {
                echo "event: {$eventType}\n";
                echo 'data: ' . json_encode($eventData, JSON_UNESCAPED_UNICODE) . "\n\n";
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            };

            // จัดคิวเหมือนเส้นทางปกติ: 1 ผู้ใช้ 1 คำถาม + จำกัดจำนวนพร้อมกัน (รอคิวแล้วแจ้งสถานะให้ผู้ใช้เห็น)
            $userLock = $this->concurrency->acquireUser((int) $user->id);
            if (!$userLock) {
                $emit('result', ['type' => 'result', 'data' => ['success' => false, 'mode' => 'general', 'content' => 'ระบบกำลังประมวลผลคำถามก่อนหน้าของคุณอยู่ กรุณารอสักครู่ครับ ⏳']]);

                return;
            }
            $slotLock = $this->concurrency->acquireSlot(
                fn () => $emit('status', ['type' => 'status', 'text' => 'กำลังรอคิวประมวลผล... (มีผู้ใช้งานพร้อมกันหลายคน)'])
            );
            if (!$slotLock) {
                $userLock->release();
                $emit('result', ['type' => 'result', 'data' => ['success' => false, 'mode' => 'general', 'content' => $this->concurrency->busyMessage()]]);

                return;
            }

            try {
                $this->orchestrator->streamMessage(
                    $user,
                    $sessionUuid,
                    $messageText,
                    $requestedModuleCode,
                    $mode,
                    $docId,
                    $predefinedSql,
                    $forceTier,
                    $emit,
                    $warehouse,
                    $images
                );
            } finally {
                $slotLock->release();
                $userLock->release();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=utf-8',
            'Cache-Control' => 'no-cache, no-transform',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Create new chat session (scoped to requested module_code).
     */
    public function newSession(Request $request)
    {
        if (!AiSetting::isCopilotEnabled() || !auth()->check() || !auth()->user()->hasAccessCopilot()) {
            return response()->json(['success' => false, 'content' => 'คุณไม่มีสิทธิ์เข้าใช้งานระบบ SmartData Copilot'], 403);
        }

        $user = auth()->user();
        $agent = $this->orchestrator->resolveAgentForUser($user, $request->input('module_code'));
        if ($agent === null) {
            return response()->json(['success' => false, 'content' => 'กรุณาเปิดดองกี้จากหน้าโมดูลที่คุณมีสิทธิ์ใช้งาน'], 403);
        }
        $targetDb = $agent->targetDb() ?: 'auto';

        $data = [
            'user_id' => $user->id,
            'session_uuid' => (string) Str::uuid(),
            'title' => 'การสนทนาใหม่',
            'target_db' => $targetDb,
        ];
        if (Schema::hasColumn('ai_chat_sessions', 'module_code')) {
            $data['module_code'] = $agent->code();
        }

        $session = AiChatSession::create($data);

        return response()->json([
            'success' => true,
            'session_uuid' => $session->session_uuid,
            'title' => $session->title,
            'module_code' => $agent->code(),
        ]);
    }

    /**
     * ผู้ใช้กด "คำตอบไม่ถูกต้อง" ที่คำตอบของดองกี้ — เก็บคู่คำถาม/SQL ไว้ให้ผู้ดูแลตรวจ (ไม่เก็บผลลัพธ์ข้อมูล)
     */
    public function feedback(Request $request, \App\Services\Ai\AiFailureLogger $logger)
    {
        if (!AiSetting::isCopilotEnabled() || !auth()->check() || !auth()->user()->hasAccessCopilot()) {
            return response()->json(['success' => false, 'content' => 'คุณไม่มีสิทธิ์เข้าใช้งานระบบ SmartData Copilot'], 403);
        }
        $data = $request->validate([
            'message_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        // ต้องเป็นข้อความตอบของดองกี้ในแชตของผู้ใช้คนนี้เท่านั้น
        $msg = \App\Models\AiChatMessage::where('id', $data['message_id'])->where('role', 'assistant')
            ->whereHas('session', fn ($q) => $q->where('user_id', auth()->id()))->first();
        if (!$msg) {
            return response()->json(['success' => false, 'content' => 'ไม่พบข้อความที่ต้องการแจ้ง'], 404);
        }
        $logger->recordThumbsDown($msg, auth()->id(), $data['note'] ?? null, strtolower((string) AiSetting::get('active_provider', '')));

        return response()->json(['success' => true, 'content' => 'ขอบคุณครับ บันทึกให้ผู้ดูแลตรวจสอบแล้ว']);
    }

    /**
     * Load messages for a session.
     */
    public function loadSession(string $uuid)
    {
        if (!AiSetting::isCopilotEnabled() || !auth()->check() || !auth()->user()->hasAccessCopilot()) {
            return response()->json(['success' => false, 'content' => 'คุณไม่มีสิทธิ์เข้าใช้งานระบบ SmartData Copilot'], 403);
        }

        $session = AiChatSession::where('session_uuid', $uuid)
            ->where('user_id', auth()->id())
            ->with(['messages'])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'session' => $session,
            'messages' => $session->messages,
        ]);
    }

    /**
     * Serve an uploaded private chat attachment strictly to the session owner.
     */
    public function showAttachment(int $messageId, int $index)
    {
        if (!auth()->check() || !auth()->user()->hasAccessCopilot()) {
            abort(403);
        }
        $msg = \App\Models\AiChatMessage::where('id', $messageId)
            ->whereHas('session', fn ($q) => $q->where('user_id', auth()->id()))
            ->firstOrFail();
        $attachments = is_array($msg->attachments) ? $msg->attachments : [];
        $item = $attachments[$index] ?? null;
        if (!$item || empty($item['path'])) {
            abort(404);
        }
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        if (!$disk->exists($item['path'])) {
            abort(404);
        }
        return response($disk->get($item['path']), 200, [
            'Content-Type' => $item['mime_type'] ?? 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Validate and save up to 3 chat images on the private disk (never public!).
     *
     * @return array<int, array{path: string, mime_type: string, filename: string, data_base64: string}>
     */
    protected function storeUploadedImages(Request $request): array
    {
        if (!$request->hasFile('images')) {
            return [];
        }
        $files = $request->file('images');
        if (!is_array($files)) {
            $files = [$files];
        }
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        $out = [];
        foreach (array_slice($files, 0, 3) as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $mime = (string) ($file->getMimeType() ?: 'image/jpeg');
            $ext = match ($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };
            $relPath = 'ai_attachments/' . auth()->id() . '/' . Str::uuid() . '.' . $ext;
            $bytes = file_get_contents($file->getRealPath());
            if ($bytes === false || $bytes === '') {
                continue;
            }
            $disk->put($relPath, $bytes);
            $out[] = [
                'path' => $relPath,
                'mime_type' => $mime,
                'filename' => mb_substr((string) $file->getClientOriginalName(), 0, 120),
                'data_base64' => base64_encode($bytes),
            ];
        }
        return $out;
    }

    protected function deleteSessionAttachments(AiChatSession $session): void
    {
        if (!Schema::hasColumn('ai_chat_messages', 'attachments')) {
            return;
        }
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        foreach ($session->messages()->whereNotNull('attachments')->get(['id', 'attachments']) as $msg) {
            foreach ((array) $msg->attachments as $att) {
                if (!empty($att['path'])) {
                    $disk->delete($att['path']);
                }
            }
        }
    }

    /**
     * Delete a single chat session.
     */
    public function deleteSession(string $uuid)
    {
        if (!AiSetting::isCopilotEnabled() || !auth()->check() || !auth()->user()->hasAccessCopilot()) {
            return response()->json(['success' => false, 'content' => 'คุณไม่มีสิทธิ์เข้าใช้งานระบบ SmartData Copilot'], 403);
        }

        $session = AiChatSession::where('session_uuid', $uuid)
            ->where('user_id', auth()->id())
            ->first();

        if ($session) {
            $this->deleteSessionAttachments($session);
            $session->messages()->delete();
            $session->delete();
        }

        return response()->json(['success' => true]);
    }

    /**
     * Clear chat sessions for current user (optionally scoped to a module_code).
     */
    public function clearAllSessions(Request $request)
    {
        if (!AiSetting::isCopilotEnabled() || !auth()->check() || !auth()->user()->hasAccessCopilot()) {
            return response()->json(['success' => false, 'content' => 'คุณไม่มีสิทธิ์เข้าใช้งานระบบ SmartData Copilot'], 403);
        }

        $userId = auth()->id();
        $moduleCode = trim((string) $request->input('module_code', ''));

        $query = AiChatSession::where('user_id', $userId);
        if ($moduleCode !== '' && $moduleCode !== 'global' && Schema::hasColumn('ai_chat_sessions', 'module_code')) {
            $query->where('module_code', $moduleCode);
        }

        $sessions = $query->get();
        foreach ($sessions as $session) {
            $this->deleteSessionAttachments($session);
            $session->messages()->delete();
            $session->delete();
        }

        return response()->json(['success' => true]);
    }
}
