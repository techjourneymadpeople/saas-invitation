<?php

return [
    'default_driver' => env('AI_DEFAULT_DRIVER', 'gemini'),
    'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 45),

    'drivers' => [
        'gemini' => [
            'name' => 'Google Gemini (Env Fallback)',
            'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'api_key' => env('GEMINI_API_KEY'),
        ],
        'openai_compatible' => [
            'name' => 'OpenAI Compatible (Env Fallback)',
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'api_key' => env('OPENAI_API_KEY'),
        ],
    ],
];
