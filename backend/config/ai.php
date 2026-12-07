<?php

return [
    'default_provider' => env('AI_PROVIDER', 'gemini'),
    'default_model' => env('AI_MODEL', 'gemini-2.0-flash'),
    'rate_limit_per_minute' => (int) env('AI_RATE_LIMIT_PER_MINUTE', 10),
    'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 25),
    'keys' => [
        'GEMINI_API_KEY' => env('GEMINI_API_KEY', ''),
        'OPENROUTER_API_KEY' => env('OPENROUTER_API_KEY', ''),
        'OPENAI_API_KEY' => env('OPENAI_API_KEY', ''),
        'ANTHROPIC_API_KEY' => env('ANTHROPIC_API_KEY', ''),
    ],
];
