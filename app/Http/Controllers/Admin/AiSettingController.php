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
use App\Services\Ai\Providers\Gb10Provider;
use App\Services\Ai\Providers\GeminiProvider;
use App\Services\Ai\Providers\OllamaProvider;
use App\Services\Ai\Providers\OpenAiProvider;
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

        return view('admin.ai.settings', compact('settings', 'goStatus', 'lineGroups', 'lineUsers', 'donkeyModules'));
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
            'gemini_api_key',
            'gemini_model',
            'gemini_deep_model',
            'gemini_embed_model',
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
        ];

        AiSetting::set('copilot_enabled', $request->has('copilot_enabled') ? 'Y' : 'N', 'เปิด/ปิดการใช้งาน SmartData Copilot ทั่วทั้งระบบ');
        AiSetting::set('go_ai_deep_fallback', $request->has('go_ai_deep_fallback') ? 'Y' : 'N', 'สลับไปใช้ hospital-fast อัตโนมัติเมื่อ hospital-deep คิวเต็มหรือไม่พร้อม');
        AiSetting::set('go_ai_enable_analysis', $request->has('go_ai_enable_analysis') ? 'Y' : 'N', 'ให้โมเดลช่วยวิเคราะห์คำอธิบายเพิ่มหลังสืบค้น SQL ทุกครั้ง');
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

        return redirect()->route('admin.ai.settings')
            ->with('success', 'บันทึกการตั้งค่า SmartData Copilot (3 โมเดล + Go AI Engine) สำเร็จเรียบร้อยแล้ว');
    }

    public function testConnection(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $provider = strtolower((string) $request->input('provider', 'gb10'));

        try {
            // Prefer testing through Go AI service (validates Laravel -> Go -> LiteLLM/GX10 or Gemini OpenAI-compat end-to-end)
            if (in_array($provider, ['gb10', 'gemini'], true) && ($this->goClient->health(2)['ok'] ?? false)) {
                $res = $this->goClient->testConnection(
                    $request->only([
                        'provider',
                        'gb10_base_url',
                        'gb10_api_key',
                        'gb10_model',
                        'gb10_model_fast',
                        'gb10_model_deep',
                        'gb10_embed_model',
                        'gemini_api_key',
                        'gemini_model',
                        'gemini_deep_model',
                        'gemini_embed_model',
                    ]),
                    true,
                    true
                );

                return response()->json($res);
            }

            switch ($provider) {
                case 'gb10':
                    $baseUrl = $request->input('gb10_base_url') ?: AiSetting::get('gb10_base_url', config('ai.api_url', 'http://192.168.1.100:4000/v1'));
                    $model = $request->input('gb10_model_fast') ?: $request->input('gb10_model') ?: AiSetting::get('gb10_model_fast', 'hospital-fast');
                    $embedModel = $request->input('gb10_embed_model') ?: AiSetting::get('gb10_embed_model', 'hospital-embed');
                    $apiKey = $request->input('gb10_api_key') ?? AiSetting::get('gb10_api_key', '');
                    $apiMode = $request->input('gb10_api_mode') ?: AiSetting::get('gb10_api_mode', 'openai');
                    $instance = new Gb10Provider($baseUrl, $model, $embedModel, (string) $apiKey, $apiMode);
                    break;

                case 'openai':
                    $key = $request->input('openai_api_key') ?: AiSetting::get('openai_api_key', '');
                    $model = $request->input('openai_model') ?: AiSetting::get('openai_model', 'gpt-4o-mini');
                    $embedModel = $request->input('openai_embed_model') ?: AiSetting::get('openai_embed_model', 'text-embedding-3-small');
                    $instance = new OpenAiProvider($key, $model, $embedModel);
                    break;

                case 'ollama':
                    $baseUrl = $request->input('ollama_base_url') ?: AiSetting::get('ollama_base_url', 'http://localhost:11434');
                    $model = $request->input('ollama_model') ?: AiSetting::get('ollama_model', 'deepseek-r1:latest');
                    $embedModel = $request->input('ollama_embed_model') ?: AiSetting::get('ollama_embed_model', 'nomic-embed-text');
                    $instance = new OllamaProvider($baseUrl, $model, $embedModel);
                    break;

                case 'gemini':
                default:
                    $key = $request->input('gemini_api_key') ?: AiSetting::get('gemini_api_key', '');
                    $model = $request->input('gemini_model') ?: AiSetting::get('gemini_model', 'gemini-2.0-flash');
                    $embedModel = $request->input('gemini_embed_model') ?: AiSetting::get('gemini_embed_model', 'text-embedding-004');
                    $instance = new GeminiProvider($key, $model, $embedModel);
                    break;
            }

            return response()->json($instance->testConnection());
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'ข้อผิดพลาด: ' . $e->getMessage(),
            ]);
        }
    }

    public function getGeminiModels(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $key = $request->input('gemini_api_key') ?: AiSetting::get('gemini_api_key', '');
        if (empty($key)) {
            return response()->json(['success' => false, 'message' => 'กรุณาระบุ Gemini API Key ก่อนดึงรายชื่อ Model']);
        }

        try {
            $gemini = new GeminiProvider($key);

            return response()->json($gemini->listModels());
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function getGb10Models(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $baseUrl = $request->input('gb10_base_url') ?: AiSetting::get('gb10_base_url', '');
        if (empty($baseUrl)) {
            return response()->json(['success' => false, 'message' => 'กรุณาระบุ URL ของเครื่อง Altos BrainSphere GB10 F1 / GX10 ก่อนดึงรายชื่อโมเดล']);
        }

        $apiKey = (string) ($request->input('gb10_api_key') ?? AiSetting::get('gb10_api_key', ''));
        $apiMode = (string) ($request->input('gb10_api_mode') ?: AiSetting::get('gb10_api_mode', 'openai'));

        try {
            if ($this->goClient->health(2)['ok'] ?? false) {
                return response()->json($this->goClient->listModels([
                    'provider' => 'gb10',
                    'gb10_base_url' => $baseUrl,
                    'gb10_api_key' => $apiKey,
                ]));
            }

            $gb10 = new Gb10Provider($baseUrl, 'hospital-fast', 'hospital-embed', $apiKey, $apiMode);

            return response()->json($gb10->listModels());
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
