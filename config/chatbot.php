<?php

return [

    'ai' => [
        'provider_mode' => env('AI_PROVIDER_MODE', 'hybrid'),
        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
            'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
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
