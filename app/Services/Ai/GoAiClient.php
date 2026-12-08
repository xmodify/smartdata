<?php

namespace App\Services\Ai;

use App\Models\AiSetting;
use Exception;
use Illuminate\Support\Facades\Http;

/**
 * HTTP / SSE client connecting Laravel (Gateway, RBAC, UI) to the local Go AI microservice (smartdata-ai).
 *
 * Pipeline: Browser -> Laravel (auth + RBAC) -> Go ai-service (127.0.0.1:8090) -> LiteLLM -> On-Premise AI Server.
 */
class GoAiClient
{
    public function baseUrl(): string
    {
        $url = trim((string) AiSetting::get('go_ai_url', config('ai.go_url', 'http://127.0.0.1:8090')));

        return rtrim($url !== '' ? $url : 'http://127.0.0.1:8090', '/');
    }

    public function token(): string
    {
        $saved = trim((string) AiSetting::get('go_ai_token', ''));
        if ($saved !== '') {
            return $saved;
        }

        $envTok = trim((string) config('ai.go_token', ''));
        if ($envTok !== '') {
            return $envTok;
        }

        // Zero-config production default: derive a shared 256-bit token from Laravel's APP_KEY
        // (Go reads the exact same APP_KEY from .env and computes the identical SHA-256 hex digest).
        $appKey = trim((string) config('app.key', ''));
        if ($appKey !== '') {
            return hash('sha256', 'smartdata-go-ai:' . $appKey);
        }

        return '';
    }

    public function expectedVersion(): string
    {
        return trim((string) config('ai.go_version'));
    }

    public function isWindows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    public function binaryPath(): string
    {
        return $this->isWindows()
            ? (string) config('ai.binaries.windows_amd64', base_path('bin/smartdata-ai-windows-amd64.exe'))
            : (string) config('ai.binaries.linux_amd64', base_path('bin/smartdata-ai-linux-amd64'));
    }

    /**
     * Build the OpenAI-compatible 3-model alias payload sent to Go per request.
     *
     * @return array{base_url: string, api_key: string, fast_model: string, deep_model: string, embed_model: string}
     */
    public function buildLlmConfig(array $overrides = []): array
    {
        $provider = strtolower(trim((string) ($overrides['provider'] ?? AiSetting::get('active_provider', 'gb10'))));

        if ($provider === 'gemini') {
            $fast = trim((string) ($overrides['gemini_model'] ?? AiSetting::get('gemini_model', 'gemini-2.0-flash')));
            $deep = trim((string) ($overrides['gemini_deep_model'] ?? AiSetting::get('gemini_deep_model', ''))) ?: $fast;
            $embed = trim((string) ($overrides['gemini_embed_model'] ?? AiSetting::get('gemini_embed_model', 'text-embedding-004')));
            $apiKey = trim((string) ($overrides['gemini_api_key'] ?? AiSetting::get('gemini_api_key', '')));

            return [
                'provider' => 'gemini',
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
                'api_key' => $apiKey,
                'fast_model' => $fast,
                'deep_model' => $deep,
                'embed_model' => $embed,
            ];
        }

        if ($provider === 'bms') {
            // BMS Cloud AI Gateway (OpenAI-compatible) — Bearer = bms-session-id ที่เก็บไว้ใน bms_sessions
            $session = \Illuminate\Support\Facades\Schema::hasTable('bms_sessions')
                // _rotate = นับเป็นการใช้งานจริง (ตอนส่งคำถามให้ AI) → หมุนเวียน session ระหว่างผู้ใช้
                ? \App\Models\BmsSession::pickSession((bool) ($overrides['_rotate'] ?? false))
                : null;
            $fast = trim((string) AiSetting::get('bms_model_fast', '')) ?: 'gemma4';
            $deep = trim((string) AiSetting::get('bms_model_deep', '')) ?: 'glm-5.1';
            $embed = ''; // BMS Gateway ไม่มีโมเดล Embedding → ปิดการค้น vector/RAG ทั้งหมด

            return [
                'provider' => 'bms',
                'base_url' => \App\Services\Bms\BmsSessionService::AI_GATEWAY_URL,
                'api_key' => (string) ($session?->session_id ?? ''),
                'fast_model' => $fast,
                'deep_model' => $deep,
                'embed_model' => $embed,
            ];
        }

        // Default: On-Premise AI Server via LiteLLM / vLLM OpenAI-compatible endpoint
        $baseUrl = trim((string) ($overrides['gb10_base_url'] ?? AiSetting::get('gb10_base_url', config('ai.api_url', 'http://192.168.1.100:4000/v1'))));
        if ($baseUrl !== '' && !preg_match('#/v1$#i', $baseUrl)) {
            $baseUrl = rtrim($baseUrl, '/') . '/v1';
        }

        $apiKey = (string) ($overrides['gb10_api_key'] ?? AiSetting::get('gb10_api_key', config('ai.api_key', '')));
        $fast = trim((string) ($overrides['gb10_model_fast']
            ?? $overrides['gb10_model']
            ?? AiSetting::get('gb10_model_fast', '')
            ?: AiSetting::get('gb10_model', config('ai.models.fast', 'hospital-fast'))));
        $deep = trim((string) ($overrides['gb10_model_deep']
            ?? AiSetting::get('gb10_model_deep', config('ai.models.deep', 'hospital-deep'))));
        $embed = trim((string) ($overrides['gb10_embed_model']
            ?? AiSetting::get('gb10_embed_model', config('ai.models.embed', 'hospital-embed'))));

        return [
            'provider' => 'gb10',
            'base_url' => $baseUrl ?: 'http://192.168.1.100:4000/v1',
            'api_key' => trim($apiKey),
            'fast_model' => $fast ?: 'hospital-fast',
            'deep_model' => $deep ?: 'hospital-deep',
            'embed_model' => $embed ?: 'hospital-embed',
        ];
    }

    /**
     * Human-readable active engine & fast model label for Admin UI badges.
     */
    public function activeProviderLabel(): string
    {
        $provider = strtolower(trim((string) AiSetting::get('active_provider', 'gb10')));
        $cfg = $this->buildLlmConfig();

        if ($provider === 'gemini') {
            return "Go AI → Gemini ({$cfg['fast_model']})";
        }

        if ($provider === 'bms') {
            return "Go AI → BMS Session ({$cfg['fast_model']})";
        }

        return "Go AI → On-Premise AI ({$cfg['fast_model']})";
    }

    /**
     * Check Go AI service /health endpoint.
     */
    public function health(int $timeout = 3): array
    {
        try {
            $resp = Http::timeout($timeout)->acceptJson()->get($this->baseUrl() . '/health');
            if (!$resp->successful()) {
                return ['ok' => false, 'http_status' => $resp->status(), 'error' => 'HTTP ' . $resp->status()];
            }
            $data = $resp->json();

            return is_array($data) ? $data : ['ok' => false, 'error' => 'Invalid JSON'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Comprehensive readiness report for Admin Settings & Upgrade Structure checks.
     */
    public function statusReport(): array
    {
        $binPath = $this->binaryPath();
        $binExists = file_exists($binPath);
        $binExecutable = $binExists && ($this->isWindows() || is_executable($binPath));
        $expectedVersion = $this->expectedVersion();
        $health = $this->health(2);
        $running = (bool) ($health['ok'] ?? false);
        $runningVersion = (string) ($health['version'] ?? '');
        $versionMatch = $running && ($runningVersion === '' || $runningVersion === $expectedVersion);

        $appRoot = base_path();
        $installCmd = $this->isWindows()
            ? "cd \"{$appRoot}\" && bin\\smartdata-ai-windows-amd64.exe"
            : "sudo bash {$appRoot}/deploy/install-ai-service.sh";
        $restartCmd = $this->isWindows()
            ? "bin\\smartdata-ai-windows-amd64.exe"
            : "sudo systemctl restart smartdata-ai";

        $status = 'ready';
        $message = "Go AI Service (smartdata-ai {$runningVersion}) พร้อมใช้งานที่ {$this->baseUrl()}";

        if (!$binExists) {
            $status = 'missing_binary';
            $message = 'ไม่พบไฟล์ไบนารี Go AI Service (' . basename($binPath) . ') กรุณารัน ai-service/build.ps1 ก่อนอัปเดต';
        } elseif (!$running) {
            $status = 'stopped';
            $message = "Go AI Service ยังไม่ทำงานที่ {$this->baseUrl()} " . ($this->isWindows()
                ? 'กดปุ่ม “เปิด / รีสตาร์ต Go AI” หรือเปิดจากบริการเบื้องหลังที่ใช้อยู่ (เช่น HostLite)'
                : 'กรุณารันคำสั่งติดตั้ง/เปิดบริการบนเซิร์ฟเวอร์');
        } elseif (!$versionMatch) {
            $status = 'outdated';
            $message = "Go AI Service ทำงานอยู่แต่เป็นเวอร์ชันเก่า ({$runningVersion} ≠ {$expectedVersion}) กรุณารันสคริปต์อัปเดตบริการ";
        }

        return [
            'status' => $status,
            'ready' => $status === 'ready',
            'message' => $message,
            'url' => $this->baseUrl(),
            'os' => PHP_OS_FAMILY,
            'binary_path' => $binPath,
            'binary_exists' => $binExists,
            'binary_executable' => $binExecutable,
            'expected_version' => $expectedVersion,
            'running' => $running,
            'running_version' => $runningVersion,
            'version_match' => $versionMatch,
            'mock_mode' => (bool) ($health['mock_mode'] ?? false),
            'databases' => $health['databases'] ?? [],
            'install_command' => $installCmd,
            'restart_command' => $restartCmd,
            'error' => $health['error'] ?? null,
        ];
    }

    /**
     * BMS: ถ้าผลลัพธ์คือ "โควตาเต็ม/หนาแน่น" (429/503) ให้พัก session ที่ใช้อยู่แล้วสลับ payload ไปใช้ session ตัวถัดไป
     * คืน true เมื่อสลับได้ (ผู้เรียกควรลองส่งใหม่) — ใช้ซ้ำได้สูงสุดตามจำนวน session
     */
    public function failoverBmsPayload(array &$payload, ?array $result): bool
    {
        $llm = $payload['llm'] ?? [];
        if (($llm['provider'] ?? '') !== 'bms' || !is_array($result) || ($result['success'] ?? true) !== false) {
            return false;
        }
        if (!str_contains((string) ($result['content'] ?? ''), 'โควตาการใช้งาน AI')) {
            return false;
        }

        $failed = (string) ($llm['api_key'] ?? '');
        if ($failed === '') {
            return false;
        }
        \App\Models\BmsSession::markCooldown($failed);

        $next = \App\Models\BmsSession::pickSession(true);
        if (!$next || $next->session_id === $failed || \App\Models\BmsSession::isCoolingDown($next->session_id)) {
            return false;
        }
        $payload['llm']['api_key'] = $next->session_id;

        return true;
    }

    /**
     * สำรองอัตโนมัติ: Gemini โควตาเต็ม/หนาแน่น → สลับ payload ไปตอบผ่าน BMS (ถ้าเปิดไว้และมี Session ที่ใช้ได้)
     * BMS ไม่มี embedding จึงตอบแบบไม่ค้นฐานความรู้ (Go ข้าม RAG เมื่อ embed_model ว่าง) — คืน true เมื่อสลับสำเร็จ
     */
    public function fallbackToBms(array &$payload): bool
    {
        if (($payload['llm']['provider'] ?? '') !== 'gemini') {
            return false;
        }
        if (AiSetting::get('ai_fallback_bms', 'Y') === 'N' || !\Illuminate\Support\Facades\Schema::hasTable('bms_sessions')) {
            return false;
        }
        $llm = $this->buildLlmConfig(['provider' => 'bms', '_rotate' => true]);
        if (($llm['api_key'] ?? '') === '') {
            return false;
        }
        $payload['llm'] = $llm;

        return true;
    }

    /** ผลลัพธ์จาก Gemini ที่ควรสลับไปใช้ BMS สำรอง (โควตาเต็ม/หนาแน่น) */
    public function geminiQuotaFailed(array $payload, ?array $result): bool
    {
        return ($payload['llm']['provider'] ?? '') === 'gemini'
            && is_array($result) && ($result['success'] ?? true) === false && !empty($result['quota_hit']);
    }

    /**
     * Send a non-streaming chat request to Go /v1/chat.
     */
    public function chat(array $payload): array
    {
        $timeout = (int) config('ai.go_timeout', 180);
        $resp = $this->http($timeout)->post($this->baseUrl() . '/v1/chat', $payload);

        if (!$resp->successful()) {
            $msg = $resp->json('content') ?? $resp->json('message') ?? ('HTTP ' . $resp->status());
            throw new Exception('Go AI Service error: ' . $msg);
        }

        $json = $resp->json();
        if (!is_array($json)) {
            throw new Exception('Go AI Service ตอบกลับรูปแบบข้อมูลไม่ถูกต้อง');
        }

        return $json;
    }

    /**
     * Stream SSE events from Go /v1/chat directly through PHP without buffering.
     * Returns the final `result` payload from the stream.
     *
     * @param callable(string $eventType, array $eventData): void $onEvent
     */
    public function streamChat(array $payload, callable $onEvent): ?array
    {
        $payload['stream'] = true;
        $url = $this->baseUrl() . '/v1/chat';
        $headers = [
            'Content-Type: application/json',
            'Accept: text/event-stream',
        ];
        if ($this->token() !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->token();
        }

        $buffer = '';
        $finalResult = null;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_TIMEOUT => (int) config('ai.go_timeout', 180),
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use (&$buffer, &$finalResult, $onEvent): int {
                $buffer .= $chunk;
                while (($pos = strpos($buffer, "\n\n")) !== false) {
                    $rawBlock = substr($buffer, 0, $pos);
                    $buffer = substr($buffer, $pos + 2);

                    $eventType = 'message';
                    $dataLines = [];
                    foreach (explode("\n", str_replace("\r", '', $rawBlock)) as $line) {
                        if (str_starts_with($line, 'event:')) {
                            $eventType = trim(substr($line, 6));
                        } elseif (str_starts_with($line, 'data:')) {
                            $dataLines[] = trim(substr($line, 5));
                        }
                    }

                    $dataStr = implode("\n", $dataLines);
                    if ($dataStr === '') {
                        continue;
                    }
                    $decoded = json_decode($dataStr, true);
                    if (!is_array($decoded)) {
                        continue;
                    }
                    if ($eventType === 'result' && isset($decoded['data']) && is_array($decoded['data'])) {
                        $finalResult = $decoded['data'];
                    }
                    $onEvent($eventType, $decoded);
                }

                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($ok === false || ($status >= 400 && $finalResult === null)) {
            throw new Exception('ไม่สามารถเชื่อมต่อ Go AI Service แบบ Stream ได้: ' . ($err ?: "HTTP {$status}"));
        }

        return $finalResult;
    }

    /**
     * Run a direct chat-completion prompt via Go /v1/complete (used by RAG test search).
     *
     * @param array<int, array{role: string, content: string}> $messages
     */
    public function complete(array $messages, array $options = [], array $llmOverrides = []): string
    {
        $llm = $this->buildLlmConfig($llmOverrides);
        $resp = $this->http(90)->post($this->baseUrl() . '/v1/complete', [
            'llm' => $llm,
            'model' => (string) ($options['model'] ?? $llm['fast_model']),
            'messages' => array_values($messages),
            'temperature' => (float) ($options['temperature'] ?? 0.2),
            'max_tokens' => (int) ($options['max_tokens'] ?? 1024),
        ]);

        if (!$resp->successful() || !$resp->json('success')) {
            $msg = $resp->json('message') ?? ('HTTP ' . $resp->status());
            throw new Exception('Go AI Complete Failed: ' . $msg);
        }

        return (string) $resp->json('content', '');
    }

    /**
     * Generate embedding vector(s) via Go /v1/embed (uses hospital-embed alias).
     *
     * @param string|array<int, string> $input
     * @return array<int, float>|array<int, array<int, float>>
     */
    public function embed(string|array $input, array $llmOverrides = []): array
    {
        $llm = $this->buildLlmConfig($llmOverrides);
        if (trim((string) $llm['embed_model']) === '') {
            throw new Exception('ผู้ให้บริการ AI ที่เลือกอยู่ (BMS Session) ไม่รองรับการสร้าง Embedding — สลับไปใช้ GX10/Gemini เพื่อทำ RAG');
        }
        $body = ['llm' => $llm];
        if (is_array($input)) {
            $body['inputs'] = array_values($input);
        } else {
            $body['input'] = $input;
        }

        $resp = $this->http(90)->post($this->baseUrl() . '/v1/embed', $body);
        // Go ตอบกลับ = คำขอถึง Gemini แล้ว (รวมที่ถูกปฏิเสธ) — แชตนับแยกจาก llm_calls จึงไม่นับซ้ำ
        if (($llm['provider'] ?? '') === 'gemini') {
            app(GeminiQuota::class)->recordCalls((string) $llm['embed_model'], is_array($input) ? count($input) : 1);
        }
        if (!$resp->successful() || !$resp->json('success')) {
            $msg = $resp->json('message') ?? ('HTTP ' . $resp->status());
            throw new Exception('Go AI Embed Failed: ' . $msg);
        }

        return is_array($input)
            ? (array) $resp->json('embeddings', [])
            : (array) $resp->json('embedding', []);
    }

    /**
     * Fetch available models from LiteLLM / GX10 via Go /v1/models.
     */
    public function listModels(array $llmOverrides = []): array
    {
        $resp = $this->http(20)->post($this->baseUrl() . '/v1/models', [
            'llm' => $this->buildLlmConfig($llmOverrides),
        ]);

        if (!$resp->successful()) {
            $msg = $resp->json('message') ?? ('HTTP ' . $resp->status());
            throw new Exception($msg);
        }

        return (array) $resp->json();
    }

    /**
     * Test Fast / Deep / Embed model aliases via Go /v1/test-connection.
     */
    public function testConnection(array $llmOverrides = [], bool $testDeep = true, bool $testEmbed = true): array
    {
        $resp = $this->http(60)->post($this->baseUrl() . '/v1/test-connection', [
            'llm' => $this->buildLlmConfig($llmOverrides),
            'test_deep' => $testDeep,
            'test_embed' => $testEmbed,
        ]);

        if (!$resp->successful()) {
            $msg = $resp->json('message') ?? ('HTTP ' . $resp->status());
            throw new Exception($msg);
        }

        return (array) $resp->json();
    }

    protected function http(int $timeout = 60)
    {
        $client = Http::timeout($timeout)->acceptJson();
        if ($this->token() !== '') {
            $client = $client->withToken($this->token());
        }

        return $client;
    }
}
