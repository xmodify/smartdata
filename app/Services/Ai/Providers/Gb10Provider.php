<?php

namespace App\Services\Ai\Providers;

use App\Services\Ai\Contracts\LlmProviderInterface;
use Illuminate\Support\Facades\Http;
use Exception;

/**
 * Local AI Workstation Provider for Acer Altos BrainSphere GB10 F1
 * (NVIDIA DGX OS + Altos aiGeni / vLLM / NVIDIA NIM / Ollama).
 *
 * Supports both OpenAI-compatible endpoints (/v1/chat/completions, /v1/embeddings, /v1/models)
 * and Ollama native endpoints (/api/chat, /api/embed, /api/embeddings, /api/tags).
 */
class Gb10Provider implements LlmProviderInterface
{
    protected string $baseUrl;
    protected string $model;
    protected string $embedModel;
    protected string $apiKey;
    protected string $apiMode; // 'auto', 'openai', 'ollama'

    public function __construct(
        string $baseUrl = 'http://192.168.1.100:4000/v1',
        string $model = 'qwen2.5-32b',
        string $embedModel = 'bge-m3',
        string $apiKey = '',
        string $apiMode = 'openai'
    ) {
        $this->baseUrl = rtrim(trim($baseUrl) ?: 'http://192.168.1.100:4000/v1', '/');
        $this->model = trim($model) ?: 'qwen2.5-32b';
        $this->embedModel = trim($embedModel) ?: 'bge-m3';
        $this->apiKey = trim($apiKey);
        $this->apiMode = in_array(strtolower(trim($apiMode)), ['auto', 'openai', 'ollama'], true)
            ? strtolower(trim($apiMode))
            : 'openai';
    }

    public function getProviderName(): string
    {
        return 'Altos BrainSphere GB10 F1 (' . $this->model . ')';
    }

    /**
     * Resolve whether to use OpenAI-compatible protocol or Ollama native protocol.
     */
    protected function useOpenAiProtocol(): bool
    {
        return $this->apiMode !== 'ollama';
    }

    protected function openAiBaseUrl(): string
    {
        return preg_match('#/v1$#i', $this->baseUrl)
            ? $this->baseUrl
            : $this->baseUrl . '/v1';
    }

    protected function ollamaBaseUrl(): string
    {
        return preg_replace('#/v1$#i', '', $this->baseUrl);
    }

    protected function buildHttp(int $timeout = 120)
    {
        $client = Http::withoutVerifying()->timeout($timeout);
        if ($this->apiKey !== '') {
            $client = $client->withToken($this->apiKey);
        }
        return $client;
    }

    public function chat(array $messages, array $options = []): string
    {
        $formattedMessages = [];
        foreach ($messages as $msg) {
            $formattedMessages[] = [
                'role' => $msg['role'] ?? 'user',
                'content' => (string) ($msg['content'] ?? ''),
            ];
        }

        if ($this->useOpenAiProtocol()) {
            return $this->chatOpenAi($formattedMessages, $options);
        }

        return $this->chatOllama($formattedMessages, $options);
    }

    protected function chatOpenAi(array $formattedMessages, array $options): string
    {
        $payload = [
            'model' => $this->model,
            'messages' => $formattedMessages,
            'temperature' => $options['temperature'] ?? 0.3,
            'max_tokens' => $options['maxTokens'] ?? 2048,
        ];

        $endpoint = $this->openAiBaseUrl() . '/chat/completions';

        try {
            $response = $this->buildHttp(180)->post($endpoint, $payload);

            if (!$response->successful()) {
                $err = $response->json('error.message') ?? $response->body();
                throw new Exception("GB10 OpenAI-Compatible Error ({$response->status()}): {$err}");
            }

            $content = (string) ($response->json('choices.0.message.content') ?? '');
            return $this->cleanThinkingTags($content);
        } catch (Exception $e) {
            throw new Exception("ไม่สามารถเชื่อมต่อเครื่อง Altos BrainSphere GB10 F1 ได้ที่ {$endpoint}: " . $e->getMessage());
        }
    }

    protected function chatOllama(array $formattedMessages, array $options): string
    {
        $payload = [
            'model' => $this->model,
            'messages' => $formattedMessages,
            'stream' => false,
            'options' => [
                'temperature' => $options['temperature'] ?? 0.3,
            ],
        ];

        $endpoint = $this->ollamaBaseUrl() . '/api/chat';

        try {
            $response = $this->buildHttp(180)->post($endpoint, $payload);

            if (!$response->successful()) {
                throw new Exception("GB10 Ollama Error ({$response->status()}): " . $response->body());
            }

            $content = (string) ($response->json('message.content') ?? '');
            return $this->cleanThinkingTags($content);
        } catch (Exception $e) {
            throw new Exception("ไม่สามารถเชื่อมต่อเครื่อง Altos BrainSphere GB10 F1 ได้ที่ {$endpoint}: " . $e->getMessage());
        }
    }

    public function embed(string $text): array
    {
        if ($this->useOpenAiProtocol()) {
            $endpoint = $this->openAiBaseUrl() . '/embeddings';
            try {
                $response = $this->buildHttp(60)->post($endpoint, [
                    'model' => $this->embedModel,
                    'input' => $text,
                ]);

                if (!$response->successful()) {
                    $err = $response->json('error.message') ?? $response->body();
                    throw new Exception("GB10 Embed Error ({$response->status()}): {$err}");
                }

                $values = $response->json('data.0.embedding');
                if (!is_array($values)) {
                    throw new Exception('ไม่พบข้อมูล Vector จากเครื่อง GB10 F1');
                }

                return $values;
            } catch (Exception $e) {
                throw new Exception("GB10 Embed Failed: " . $e->getMessage());
            }
        }

        // Ollama native: try modern /api/embed first, fallback to /api/embeddings
        $base = $this->ollamaBaseUrl();
        try {
            $response = $this->buildHttp(60)->post("{$base}/api/embed", [
                'model' => $this->embedModel,
                'input' => $text,
            ]);

            if ($response->successful()) {
                $values = $response->json('embeddings.0') ?? $response->json('embedding');
                if (is_array($values)) {
                    return $values;
                }
            }

            $fallback = $this->buildHttp(60)->post("{$base}/api/embeddings", [
                'model' => $this->embedModel,
                'prompt' => $text,
            ]);

            if (!$fallback->successful()) {
                throw new Exception("GB10 Ollama Embed Error ({$fallback->status()}): " . $fallback->body());
            }

            $values = $fallback->json('embedding');
            if (!is_array($values)) {
                throw new Exception('ไม่พบข้อมูล Vector จาก GB10 F1');
            }

            return $values;
        } catch (Exception $e) {
            throw new Exception("GB10 Embed Failed: " . $e->getMessage());
        }
    }

    /**
     * List installed models on the GB10 F1 workstation.
     */
    public function listModels(): array
    {
        $models = [];
        $protocol = $this->useOpenAiProtocol() ? 'openai' : 'ollama';

        if ($protocol === 'openai') {
            $endpoint = $this->openAiBaseUrl() . '/models';
            $response = $this->buildHttp(15)->get($endpoint);
            if (!$response->successful()) {
                throw new Exception("ไม่สามารถดึงรายชื่อโมเดลจาก {$endpoint} (HTTP {$response->status()})");
            }
            foreach (($response->json('data') ?? []) as $item) {
                $id = (string) ($item['id'] ?? '');
                if ($id !== '') {
                    $models[] = [
                        'id' => $id,
                        'name' => $id,
                        'owned_by' => $item['owned_by'] ?? 'GB10 Local',
                        'is_embed' => (bool) preg_match('/(embed|bge|nomic|e5|gte)/i', $id),
                    ];
                }
            }
        } else {
            $endpoint = $this->ollamaBaseUrl() . '/api/tags';
            $response = $this->buildHttp(15)->get($endpoint);
            if (!$response->successful()) {
                throw new Exception("ไม่สามารถดึงรายชื่อโมเดลจาก {$endpoint} (HTTP {$response->status()})");
            }
            foreach (($response->json('models') ?? []) as $item) {
                $id = (string) ($item['name'] ?? ($item['model'] ?? ''));
                if ($id !== '') {
                    $sizeGb = isset($item['size']) ? round(((float) $item['size']) / (1024 * 1024 * 1024), 1) . ' GB' : '';
                    $models[] = [
                        'id' => $id,
                        'name' => $id . ($sizeGb ? " ({$sizeGb})" : ''),
                        'owned_by' => $item['details']['family'] ?? 'Ollama DGX',
                        'is_embed' => (bool) preg_match('/(embed|bge|nomic|e5|gte)/i', $id),
                    ];
                }
            }
        }

        $chatModels = array_values(array_filter($models, fn ($m) => !$m['is_embed']));
        $embedModels = array_values(array_filter($models, fn ($m) => $m['is_embed']));

        return [
            'success' => true,
            'protocol' => $protocol,
            'chat_models' => $chatModels,
            'embed_models' => $embedModels,
            'all_models' => $models,
            'total' => count($models),
        ];
    }

    public function testConnection(): array
    {
        $start = microtime(true);
        $protocolLabel = $this->useOpenAiProtocol() ? 'OpenAI-Compatible (vLLM/NIM/aiGeni)' : 'Ollama Native';

        try {
            $reply = $this->chat([
                ['role' => 'user', 'content' => 'ตอบคำว่า "การเชื่อมต่อระบบ AI สำเร็จ" เพียงข้อความเดียวสั้นๆ'],
            ], ['temperature' => 0.1, 'maxTokens' => 64]);

            $latency = round((microtime(true) - $start) * 1000);
            return [
                'success' => true,
                'message' => "เชื่อมต่อ Altos BrainSphere GB10 F1 สำเร็จ! ({$protocolLabel} • {$this->model})",
                'model' => $this->model,
                'latency_ms' => $latency,
                'response' => trim($reply),
            ];
        } catch (Exception $e) {
            $latency = round((microtime(true) - $start) * 1000);
            return [
                'success' => false,
                'message' => 'เชื่อมต่อเครื่อง GB10 F1 ล้มเหลว: ' . $e->getMessage(),
                'latency_ms' => $latency,
            ];
        }
    }

    protected function cleanThinkingTags(string $content): string
    {
        $cleaned = preg_replace('/<think>[\s\S]*?<\/think>/i', '', $content);
        return trim($cleaned ?: $content);
    }
}
