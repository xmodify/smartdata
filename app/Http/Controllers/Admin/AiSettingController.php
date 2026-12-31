<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiLineGroup;
use App\Models\AiLineUser;
use App\Models\AiSetting;
use App\Services\Ai\GoAiClient;
use App\Services\Ai\GoAiProcessManager;
use App\Services\Ai\LineOaService;
use App\Services\Ai\Modules\ModuleAgentRegistry;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AiSettingController extends Controller
{
    public function __construct(
        protected GoAiClient $goClient,
        protected GoAiProcessManager $goProcessManager,
        protected LineOaService $lineService,
        protected ModuleAgentRegistry $registry
    ) {
    }

    public function index()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $settings = AiSetting::getAllSettings();
        $goStatus = $this->goClient->statusReport();
        $lineGroups = Schema::hasTable('ai_line_groups')
            ? AiLineGroup::orderByDesc('is_active')->orderByDesc('updated_at')->get()
            : collect();
        $lineUsers = Schema::hasTable('ai_line_users')
            ? AiLineUser::with('user')->whereNotNull('line_user_id')->orderByDesc('linked_at')->get()
            : collect();
        $donkeyModules = collect($this->registry->allModuleAgents())
            ->map(fn ($agent) => ['code' => $agent->code(), 'name' => $agent->displayName()])
            ->values();

        $alertNames = array_values(array_filter(array_map('trim', explode(',', (string) ($settings['ai_alert_usernames'] ?? '')))));
        $lineMatched = 0;
        if ($alertNames && Schema::hasTable('ai_line_users')) {
            $uIds = \App\Models\User::whereIn('username', $alertNames)->where('active', 'Y')->pluck('id');
            $lineMatched = AiLineUser::whereIn('user_id', $uIds)->where('is_active', 1)->whereNotNull('line_user_id')->distinct('line_user_id')->count('line_user_id');
        }
        $telegramReady = false;
        if (Schema::hasTable('telegram_notify')) {
            $validTg = fn ($v) => is_string($v) && trim($v) !== '' && !preg_match('/^x+$/i', trim($v));
            $tgTok = \App\Models\TelegramNotify::where('name', 'telegram_bot_token')->value('value');
            $tgIds = \App\Models\TelegramNotify::where('name', 'telegram_chat_id_ai_alert')->value('value');
            if (!$validTg($tgIds)) {
                $tgIds = \App\Models\TelegramNotify::where('name', 'telegram_chat_id_register')->value('value');
            }
            $telegramReady = $validTg($tgTok) && $validTg($tgIds);
        }
        $alertStatus = [
            'line_configured' => count($alertNames),
            'line_matched' => $lineMatched,
            'telegram_ready' => $telegramReady,
        ];

        return view('admin.ai.settings', compact('settings', 'goStatus', 'lineGroups', 'lineUsers', 'donkeyModules', 'alertStatus'));
    }

    public function goStatus()
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'status' => $this->goClient->statusReport(),
        ]);
    }

    /**
     * Start, restart, stop, or read logs of the bundled Go AI microservice directly from SmartData's bin/ folder.
     */
    public function manageGoService(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $action = strtolower((string) $request->input('action', 'restart'));

        return match ($action) {
            'start' => response()->json($this->goProcessManager->ensureRunning(false)),
            'restart' => response()->json($this->goProcessManager->ensureRunning(true)),
            'stop' => response()->json($this->goProcessManager->stop()),
            'logs' => response()->json([
                'success' => true,
                'log' => $this->goProcessManager->tailLog(40) ?: '(ยังไม่มีบันทึกใน storage/logs/smartdata-ai.log)',
                'status' => $this->goClient->statusReport(),
            ]),
            default => response()->json(['success' => false, 'message' => 'คำสั่งไม่ถูกต้อง'], 400),
        };
    }

    public function update(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $section = (string) $request->input('form_section', 'all');

        if ($section === 'line') {
            AiSetting::set('line_oa_enabled', $request->has('line_oa_enabled') ? 'Y' : 'N', 'เปิด/ปิดให้ดองกี้ตอบคำถามในกลุ่ม LINE OA');
            foreach (['line_channel_secret', 'line_channel_access_token', 'line_trigger_keywords'] as $field) {
                if ($request->has($field)) {
                    AiSetting::set($field, $request->input($field));
                }
            }

            return redirect()->route('admin.ai.settings')
                ->with('active_tab', 'line')
                ->with('success', 'บันทึกการตั้งค่า LINE OA สำเร็จเรียบร้อยแล้ว');
        }

        $fields = [
            'active_provider',
            'gb10_base_url',
            'gb10_api_mode',
            'gb10_api_key',
            'gb10_model',
            'gb10_model_fast',
            'gb10_model_deep',
            'gb10_embed_model',
            'gb10_embed_dim',
            'bms_model_fast',
            'bms_model_deep',
            'bms_hospital_code',
            'ai_alert_usernames',
            'openai_api_key',
            'openai_model',
            'openai_embed_model',
            'ollama_base_url',
            'ollama_model',
            'ollama_embed_model',
            'copilot_max_concurrent',
            'go_ai_url',
            'go_ai_token',
            'go_ai_deep_concurrent',
            'line_channel_secret',
            'line_channel_access_token',
            'line_trigger_keywords',
            'rag_top_k',
            'rag_min_score',
            'sql_default_db',
            'web_search_provider',
            'web_search_base_url',
            'web_search_api_key',
            'web_search_allow_domains',
        ];

        $embedModelBefore = $this->currentEmbedModel();

        AiSetting::set('copilot_enabled', $request->has('copilot_enabled') ? 'Y' : 'N', 'เปิด/ปิดการใช้งาน SmartData Copilot ทั่วทั้งระบบ');
        AiSetting::set('go_ai_deep_fallback', $request->has('go_ai_deep_fallback') ? 'Y' : 'N', 'สลับไปใช้ hospital-fast อัตโนมัติเมื่อ hospital-deep คิวเต็มหรือไม่พร้อม');
        AiSetting::set('go_ai_enable_analysis', $request->has('go_ai_enable_analysis') ? 'Y' : 'N', 'ให้โมเดลช่วยวิเคราะห์คำอธิบายเพิ่มหลังสืบค้น SQL ทุกครั้ง');
        AiSetting::set('web_search_enabled', $request->has('web_search_enabled') ? 'Y' : 'N', 'เปิด/ปิด Web Search แบบมี Privacy Gate (ค่าเริ่มต้นปิด)');
        if ($section === 'all') {
            AiSetting::set('line_oa_enabled', $request->has('line_oa_enabled') ? 'Y' : 'N', 'เปิด/ปิดให้ดองกี้ตอบคำถามในกลุ่ม LINE OA');
        }

        foreach ($fields as $field) {
            if ($request->has($field)) {
                AiSetting::set($field, $request->input($field));
            }
        }

        // Keep legacy gb10_model synced with gb10_model_fast so existing references stay consistent
        if ($request->filled('gb10_model_fast')) {
            AiSetting::set('gb10_model', $request->input('gb10_model_fast'));
        }

        $redirect = redirect()->route('admin.ai.settings')
            ->with('success', 'บันทึกการตั้งค่า SmartData Copilot (3 โมเดล + Go AI Engine) สำเร็จเรียบร้อยแล้ว');

        $embedModel = $this->currentEmbedModel();
        if ($embedModel !== '' && $embedModel !== $embedModelBefore && $this->hasKnowledgeFromOtherModel($embedModel)) {
            $redirect->with('warning', "โมเดล Embedding เปลี่ยนเป็น {$embedModel} — ความรู้ที่สร้างไว้ด้วยโมเดลเดิมจะค้นไม่เจอ กรุณาไปที่หน้าฐานความรู้ AI แล้วกด \"อัปเดตทั้งหมด\" และ \"Re-Embed ทั้งหมด\"");
        }

        return $redirect;
    }

    private function currentEmbedModel(): string
    {
        return (string) (app(\App\Services\Ai\GoAiClient::class)->buildLlmConfig()['embed_model'] ?? '');
    }

    private function hasKnowledgeFromOtherModel(string $embedModel): bool
    {
        $schema = \Illuminate\Support\Facades\Schema::class;

        return ($schema::hasTable('ai_knowledge_vectors') && \App\Models\AiKnowledgeVector::where('embed_model', '!=', $embedModel)->exists())
            || ($schema::hasTable('ai_knowledge_docs') && \App\Models\AiKnowledgeDoc::where('status', 'indexed')
                ->whereNotNull('embedded_model')->where('embedded_model', '!=', $embedModel)->exists());
    }

    public function testConnection(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $provider = strtolower((string) $request->input('provider', 'gb10'));

        try {
            if (!($this->goClient->health(2)['ok'] ?? false)) {
                $this->goProcessManager->ensureRunning();
            }

            $overrides = $request->only([
                    'provider',
                    'gb10_base_url',
                    'gb10_api_key',
                    'gb10_model',
                    'gb10_model_fast',
                    'gb10_model_deep',
                    'gb10_embed_model',
                    'bms_model_fast',
                    'bms_model_deep',
                ]);
            if (!empty($overrides['gb10_base_url']) && !$this->isSafeLlmUrl((string) $overrides['gb10_base_url'])) {
                return response()->json(['success' => false, 'message' => 'Endpoint URL ไม่ได้รับอนุญาต กรุณาใช้ http:// หรือ https:// เท่านั้น']);
            }
            if (!empty($overrides['gb10_base_url']) && empty($overrides['gb10_api_key'])) {
                $savedBase = (string) AiSetting::get('gb10_base_url', '');
                if ($savedBase === '' || strtolower((string) parse_url($overrides['gb10_base_url'], PHP_URL_HOST)) !== strtolower((string) parse_url($savedBase, PHP_URL_HOST))) {
                    $overrides['gb10_api_key'] = '';
                }
            }
            $res = $this->goClient->testConnection(
                $overrides,
                true,
                $provider !== 'bms' // BMS ไม่มี Embed
            );

            return response()->json($res);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'ข้อผิดพลาด (Go AI Service): ' . $e->getMessage(),
            ]);
        }
    }

    public function testWebSearch(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $provider = strtolower(trim((string) $request->input('web_search_provider', 'tavily')));
        if (!in_array($provider, ['tavily', 'brave', 'searxng'], true)) {
            return response()->json(['success' => false, 'message' => 'ผู้ให้บริการ Web Search ไม่ถูกต้อง'], 422);
        }

        $baseUrl = trim((string) $request->input('web_search_base_url', ''));
        $apiKey = trim((string) $request->input('web_search_api_key', ''));
        $allowDomainsRaw = (string) $request->input('web_search_allow_domains', '');
        $allowDomains = array_values(array_filter(array_map('trim', preg_split('/[,\s]+/', $allowDomainsRaw) ?: [])));
        $query = trim((string) $request->input('query', 'เกณฑ์ MRA สปสช.')) ?: 'เกณฑ์ MRA สปสช.';

        if ($provider === 'searxng') {
            if ($baseUrl === '' || !$this->isSafeLlmUrl($baseUrl)) {
                return response()->json(['success' => false, 'message' => 'กรุณาระบุ SearXNG URL ที่ถูกต้อง (http:// หรือ https://)']);
            }
        } elseif ($apiKey === '') {
            return response()->json(['success' => false, 'message' => 'กรุณากรอก API Key ก่อนกดทดสอบ']);
        }

        try {
            if (!($this->goClient->health(2)['ok'] ?? false)) {
                $this->goProcessManager->ensureRunning();
            }

            $res = $this->goClient->testWebSearch([
                'enabled' => true,
                'provider' => $provider,
                'base_url' => $baseUrl,
                'api_key' => $apiKey,
                'allow_domains' => $allowDomains,
            ], $query);

            return response()->json($res);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'ข้อผิดพลาด (Go AI Service): ' . $e->getMessage(),
            ]);
        }
    }

    public function getGb10Models(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $savedBaseUrl = (string) AiSetting::get('gb10_base_url', '');
        $inputBaseUrl = trim((string) $request->input('gb10_base_url', ''));
        $baseUrl = $inputBaseUrl ?: $savedBaseUrl;
        if (empty($baseUrl)) {
            return response()->json(['success' => false, 'message' => 'กรุณาระบุ Endpoint URL ของเครื่อง On-Premise AI (Local Server) ก่อนดึงรายชื่อโมเดล']);
        }
        if (!$this->isSafeLlmUrl($baseUrl)) {
            return response()->json(['success' => false, 'message' => 'Endpoint URL ไม่ได้รับอนุญาต กรุณาใช้ http:// หรือ https:// เท่านั้น']);
        }

        $sameHost = $savedBaseUrl !== '' && strtolower((string) parse_url($baseUrl, PHP_URL_HOST)) === strtolower((string) parse_url($savedBaseUrl, PHP_URL_HOST));
        $inputKey = (string) $request->input('gb10_api_key', '');
        $apiKey = $inputKey !== '' ? $inputKey : ($sameHost ? (string) AiSetting::get('gb10_api_key', '') : '');

        try {
            if (!($this->goClient->health(2)['ok'] ?? false)) {
                $this->goProcessManager->ensureRunning();
            }

            return response()->json($this->goClient->listModels([
                'provider' => 'gb10',
                'gb10_base_url' => $baseUrl,
                'gb10_api_key' => $apiKey,
            ]));
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function testLineConnection(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $token = (string) $request->input('line_channel_access_token', '');

        return response()->json($this->lineService->testBotInfo($token));
    }

    private function isSafeLlmUrl(string $url): bool
    {
        $parsed = parse_url(trim($url));
        if ($parsed === false) {
            return false;
        }
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }
        if (in_array($host, ['169.254.169.254', 'metadata.google.internal', 'metadata.goog'], true)) {
            return false;
        }
        return true;
    }

    public function storeLineGroup(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $validModules = array_keys($this->registry->allModuleAgents());
        $validated = $request->validate([
            'group_id' => 'required|string|max:100',
            'group_name' => 'nullable|string|max:255',
            'module_code' => ['required', Rule::in($validModules)],
            'is_active' => 'nullable',
        ]);

        AiLineGroup::updateOrCreate(
            ['group_id' => trim($validated['group_id'])],
            [
                'source_type' => str_starts_with(trim($validated['group_id']), 'U') ? 'user' : 'group',
                'group_name' => trim((string) ($validated['group_name'] ?? '')) ?: null,
                'module_code' => $validated['module_code'],
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        return redirect()->route('admin.ai.settings')->with('active_tab', 'line')->with('success', 'บันทึกกลุ่ม LINE OA เรียบร้อยแล้ว');
    }

    public function updateLineGroup(Request $request, int $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $group = AiLineGroup::findOrFail($id);
        $validModules = array_keys($this->registry->allModuleAgents());
        $validated = $request->validate([
            'group_name' => 'nullable|string|max:255',
            'module_code' => ['nullable', Rule::in($validModules)],
            'is_active' => 'nullable',
        ]);

        $isActive = $request->boolean('is_active');
        if ($isActive && empty($validated['module_code'])) {
            return redirect()->route('admin.ai.settings')->with('error', 'กรุณาเลือกโมดูลดองกี้ประจำกลุ่มก่อนเปิดใช้งาน');
        }

        $group->update([
            'group_name' => trim((string) ($validated['group_name'] ?? '')) ?: $group->group_name,
            'module_code' => $validated['module_code'] ?: null,
            'is_active' => $isActive,
        ]);

        return redirect()->route('admin.ai.settings')->with('active_tab', 'line')->with('success', 'อัปเดตสิทธิ์กลุ่ม LINE OA เรียบร้อยแล้ว');
    }

    public function destroyLineGroup(int $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        AiLineGroup::where('id', $id)->delete();

        return redirect()->route('admin.ai.settings')->with('active_tab', 'line')->with('success', 'ลบกลุ่ม LINE OA ออกจากรายการแล้ว');
    }

    public function toggleLineUser(Request $request, int $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $rec = AiLineUser::findOrFail($id);
        $rec->update(['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.ai.settings')->with('active_tab', 'line')->with('success', 'อัปเดตสถานะการใช้งาน LINE ส่วนตัวเรียบร้อยแล้ว');
    }

    public function destroyLineUser(int $id)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        AiLineUser::where('id', $id)->delete();

        return redirect()->route('admin.ai.settings')->with('active_tab', 'line')->with('success', 'ยกเลิกการผูกบัญชี LINE ของเจ้าหน้าที่เรียบร้อยแล้ว');
    }
}
