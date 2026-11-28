<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ElevenLabsSpeechClient implements FrenchSpeechClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $voiceId,
        private readonly string $modelId = 'eleven_multilingual_v2',
        private readonly int $timeoutSeconds = 30,
    ) {}

    public function isConfigured(): bool
    {
        return trim($this->apiKey) !== '';
    }

    public function synthesize(string $text, string $language = 'fr'): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Clé API ElevenLabs non configurée.');
        }

        $url = "https://api.elevenlabs.io/v1/text-to-speech/{$this->voiceId}?output_format=mp3_44100_128";

        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])
            ->timeout($this->timeoutSeconds)
            ->accept('audio/mpeg')
            ->post($url, [
                'text' => $text,
                'model_id' => $this->modelId,
                'voice_settings' => [
                    'stability' => 0.55,
                    'similarity_boost' => 0.75,
                    'speed' => 0.94,
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Erreur synthèse vocale ElevenLabs (HTTP {$response->status()}).");
        }

        $bytes = $response->body();
        if ($bytes === '') {
            throw new RuntimeException('Audio vide renvoyé par le service vocal.');
        }

        return $bytes;
    }
}
