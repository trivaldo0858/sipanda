<?php

return [
    'ai' => [
        'mode' => env('AI_PROVIDER_MODE', 'hybrid'),
        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),
            'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
        ],
        'ollama' => [
            'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
            'model' => env('OLLAMA_MODEL', 'llama3.1'),
            // qwen3:4b CPU-only di lingkungan ini butuh ~3-4 menit per jawaban (ukur via `ollama run`),
            // sehingga timeout default dilebarkan. Untuk tunjang lebih aman bisa set OLLAMA_TIMEOUT di .env.
            'timeout' => (int) env('OLLAMA_TIMEOUT', 45),
        ],
    ],
    'knowledge_base' => [
        'sync_hour' => env('KB_SYNC_HOUR', 2),
        'seed_on_boot' => (bool) env('KB_SEED_ON_BOOT', true),
    ],
    'consultation' => [
        'accept_timeout_minutes' => 15,
        'inactive_auto_close_hours' => 12,
    ],
    'retention' => [
        'inactive_days' => 30,
    ],
    'whatsapp' => [
        'provider' => env('WHATSAPP_PROVIDER'),
        'api_key' => env('WHATSAPP_API_KEY'),
        'base_url' => env('WHATSAPP_BASE_URL'),
    ],
];
