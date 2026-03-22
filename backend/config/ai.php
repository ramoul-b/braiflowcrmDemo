<?php

return [
    'enabled' => env('AI_ENABLED', false),
    'provider' => env('AI_PROVIDER', 'openrouter'),
    'model' => env('AI_MODEL', 'openai/gpt-4o-mini'),
    'max_tokens' => env('AI_MAX_TOKENS', 800),
    'temperature' => env('AI_TEMPERATURE', 0.2),
    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'site' => env('OPENROUTER_SITE', 'https://braiflow.ramoul.me'),
        'title' => env('OPENROUTER_TITLE', 'Braiflow CRM'),
    ],
    'pricing_usd_per_1k_tokens' => env('AI_PRICE_USD_PER_1K', null),
];
