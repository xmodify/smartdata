<?php

namespace App\Services\Ai;

use App\Models\AiSetting;
use App\Services\Ai\Contracts\LlmProviderInterface;
use App\Services\Ai\Providers\Gb10Provider;
use App\Services\Ai\Providers\GeminiProvider;
use App\Services\Ai\Providers\OpenAiProvider;
use App\Services\Ai\Providers\OllamaProvider;
use Exception;

class AiManager
{
    /**
     * Resolve the currently active LLM provider based on ai_settings.
     */
    public static function getActiveProvider(): LlmProviderInterface
    {
        $active = AiSetting::get('active_provider', 'gemini');

        return static::resolveProvider($active);
    }

    /**
     * Resolve a specific provider by name.
     * Primary providers: 'gb10' (Acer Altos BrainSphere GB10 F1) and 'gemini' (Google Gemini).
     * Legacy 'ollama' and 'openai' remain supported for backward compatibility.
     */
    public static function resolveProvider(string $providerName): LlmProviderInterface
    {
        switch (strtolower($providerName)) {
            case 'gb10':
                $baseUrl = AiSetting::get('gb10_base_url', config('ai.api_url', 'http://192.168.1.100:4000/v1'));
                $model = AiSetting::get('gb10_model_fast', '')
                    ?: AiSetting::get('gb10_model', config('ai.models.fast', 'hospital-fast'));
                $embedModel = AiSetting::get('gb10_embed_model', config('ai.models.embed', 'hospital-embed'));
                $apiKey = AiSetting::get('gb10_api_key', config('ai.api_key', ''));
                $apiMode = AiSetting::get('gb10_api_mode', 'openai');
                return new Gb10Provider($baseUrl, $model, $embedModel, $apiKey, $apiMode);

            case 'openai':
                $key = AiSetting::get('openai_api_key', '');
                $model = AiSetting::get('openai_model', 'gpt-4o-mini');
                $embedModel = AiSetting::get('openai_embed_model', 'text-embedding-3-small');
                return new OpenAiProvider($key, $model, $embedModel);

            case 'ollama':
                $baseUrl = AiSetting::get('ollama_base_url', 'http://localhost:11434');
                $model = AiSetting::get('ollama_model', 'deepseek-r1:latest');
                $embedModel = AiSetting::get('ollama_embed_model', 'nomic-embed-text');
                return new OllamaProvider($baseUrl, $model, $embedModel);

            case 'gemini':
            default:
                $key = AiSetting::get('gemini_api_key', '');
                $model = AiSetting::get('gemini_model', 'gemini-2.0-flash');
                $embedModel = AiSetting::get('gemini_embed_model', 'text-embedding-004');
                return new GeminiProvider($key, $model, $embedModel);
        }
    }
}
