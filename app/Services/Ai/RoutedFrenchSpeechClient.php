<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiSetting;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Voice synthesis client that follows the Voice primary -> fallback route chain
 * configured on the Settings page.
 */
class RoutedFrenchSpeechClient implements FrenchSpeechClient
{
    public function __construct(
        private readonly AiSettingsManager $settings,
    ) {}

    public function isConfigured(): bool
    {
        return $this->settings->routesFor(AiSetting::CAP_VOICE) !== [];
    }

    public function synthesize(string $text, string $language = 'fr'): string
    {
        $routes = $this->settings->routesFor(AiSetting::CAP_VOICE);
        if ($routes === []) {
            throw new RuntimeException('Aucune clé API configurée pour la voix.');
        }

        $timeout = (int) config('frenchiny.tts.timeout_seconds', 30);
        $lastError = null;

        foreach ($routes as $route) {
            try {
                return match ($route['provider']) {
                    'elevenlabs' => (new ElevenLabsSpeechClient(
                        apiKey: $route['api_key'],
                        voiceId: (string) config('frenchiny.tts.elevenlabs_voice_id', 'EXAVITQu4vr4xnSDxMaL'),
                        modelId: $route['model'],
                        timeoutSeconds: $timeout,
                    ))->synthesize($text, $language),
                    'openai' => (new OpenAiSpeechClient(
                        apiKey: $route['api_key'],
                        model: $route['model'] === 'gpt-6.2-sol' ? 'gpt-4o-mini-tts' : $route['model'],
                        voice: (string) config('frenchiny.tts.voice', 'coral'),
                        timeoutSeconds: $timeout,
                    ))->synthesize($text, $language),
                    default => throw new RuntimeException("Synthèse vocale non supportée sur {$route['provider']}."),
                };
            } catch (Throwable $e) {
                $lastError = $e;
                Log::warning('Frenchiny voice route failed, trying fallback if configured.', [
                    'slot' => $route['slot'],
                    'provider' => $route['provider'],
                    'model' => $route['model'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw new RuntimeException($lastError?->getMessage() ?? 'Échec synthèse vocale.', 0, $lastError);
    }
}
