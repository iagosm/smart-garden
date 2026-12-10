<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'llm' => [
        'base_url' => env('LLM_BASE_URL'),
        'api_key' => env('LLM_API_KEY'),
        'model' => env('LLM_MODEL'),
        'timeout' => (int) env('LLM_TIMEOUT', 15),
        'temperature' => env('LLM_TEMPERATURE'),
        // Chamadas à IA por minuto, somando todos os usuários (protege a cota). 0 = sem limite.
        'max_calls_per_minute' => (int) env('LLM_MAX_CALLS_PER_MINUTE', 10),
        // Tokens por dia, somando todas as chamadas. 0 = sem limite.
        'max_tokens_per_day' => (int) env('LLM_MAX_TOKENS_PER_DAY', 200000),
        // Minutos que uma resposta válida fica guardada para análises idênticas. 0 = sem cache.
        'cache_ttl' => (int) env('LLM_CACHE_TTL', 60),
    ],

];
