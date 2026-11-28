<?php

declare(strict_types=1);

return [
    'admin_password' => env('FRENCHINY_ADMIN_PASSWORD', ''),
    'daily_goal' => (int) env('FRENCHINY_DAILY_GOAL', 6),
    'offline_cache_size' => (int) env('FRENCHINY_OFFLINE_CACHE_SIZE', 10),
    'practice_batch_size' => (int) env('FRENCHINY_PRACTICE_BATCH_SIZE', 10),
    'min_unseen_pool' => (int) env('FRENCHINY_MIN_UNSEEN_POOL', 12),
    'generation_batch_size' => (int) env('FRENCHINY_GENERATION_BATCH_SIZE', 8),

    'steps_queue' => env('FRENCHINY_STEPS_QUEUE', 'default'),
    'steps_connection' => env('FRENCHINY_STEPS_CONNECTION'),

    'ai' => [
        'provider' => env('FRENCHINY_AI_PROVIDER', 'anthropic'),
        'anthropic_api_key' => env('ANTHROPIC_API_KEY', ''),
        'anthropic_model' => env('FRENCHINY_ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        'google_api_key' => env('GEMINI_API_KEY', ''),
        'timeout_seconds' => (int) env('FRENCHINY_AI_TIMEOUT', 45),
    ],

    'tts' => [
        'provider' => env('FRENCHINY_TTS_PROVIDER', 'elevenlabs'),
        'elevenlabs_api_key' => env('ELEVENLABS_API_KEY', ''),
        'elevenlabs_voice_id' => env('FRENCHINY_ELEVENLABS_VOICE_ID', 'EXAVITQu4vr4xnSDxMaL'),
        'elevenlabs_model_id' => env('FRENCHINY_ELEVENLABS_MODEL_ID', 'eleven_multilingual_v2'),
        'openai_api_key' => env('OPENAI_API_KEY', ''),
        'model' => env('FRENCHINY_TTS_MODEL', 'gpt-4o-mini-tts'),
        'voice' => env('FRENCHINY_TTS_VOICE', 'coral'),
        'timeout_seconds' => (int) env('FRENCHINY_TTS_TIMEOUT', 30),
    ],

    'tunnel' => [
        'hosts' => array_values(array_filter(array_map(
            static fn (string $h): string => strtolower(trim($h)),
            explode(',', (string) env('FRENCHINY_TUNNEL_HOSTS', 'mac.frenchiny.com')),
        ))),
        'pass' => env('FRENCHINY_TUNNEL_PASS', ''),
    ],
];
