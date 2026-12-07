<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SmartData Go AI Microservice (Laravel -> Go -> LiteLLM -> On-Premise AI)
    |--------------------------------------------------------------------------
    */
    'go_url' => env('GO_AI_URL', 'http://127.0.0.1:8090'),
    'go_token' => env('GO_AI_TOKEN', ''),
    'go_version' => '1.1.2', // ต้องตรงกับที่ build ลง bin/ (ai-service/build.ps1 -Version)
    'go_timeout' => (int) env('GO_AI_TIMEOUT', 180),
    'go_max_deep_concurrent' => (int) env('GO_AI_MAX_DEEP_CONCURRENT', 4),
    'go_deep_fallback' => filter_var(env('GO_AI_DEEP_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
    'go_enable_analysis' => filter_var(env('GO_AI_ENABLE_ANALYSIS', false), FILTER_VALIDATE_BOOLEAN),

    // Default OpenAI-compatible LiteLLM / GX10 endpoint & 3 model aliases
    'api_url' => env('AI_API_URL', 'http://192.168.1.100:4000/v1'),
    'api_key' => env('AI_API_KEY', ''),
    'models' => [
        'fast' => env('AI_MODEL_FAST', 'hospital-fast'),
        'deep' => env('AI_MODEL_DEEP', 'hospital-deep'),
        'embed' => env('AI_MODEL_EMBED', 'hospital-embed'),
    ],

    // Pre-built release binaries bundled with SmartData
    'binaries' => [
        'linux_amd64' => base_path('bin/smartdata-ai-linux-amd64'),
        'windows_amd64' => base_path('bin/smartdata-ai-windows-amd64.exe'),
    ],
];
