<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiSpeechClient implements FrenchSpeechClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $voice,
        private readonly int $timeoutSeconds = 30,
    ) {}

    public function isConfigured(): bool
    {
        return trim($this->apiKey) !== '';
    }

    public function synthesize(string $text, string $language = 'fr'): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Clé API vocale OpenAI non configurée.');
        }

        $instructions = $language === 'en'
            ? 'Speak in clear, natural English at a calm pace.'
            : 'Speak in clear, natural, everyday European French at a calm learner-friendly pace. If there is a pause marker like "…", pause briefly without saying the word dot.';

        $response = Http::withToken($this->apiKey)
            ->timeout($this->timeoutSeconds)
            ->accept('audio/mpeg')
            ->post('https://api.openai.com/v1/audio/speech', [
                'model' => $this->model,
                'voice' => $this->voice,
                'input' => $text,
                'instructions' => $instructions,
                'response_format' => 'mp3',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Erreur synthèse vocale OpenAI (HTTP {$response->status()}).");
        }

        $bytes = $response->body();
        if ($bytes === '') {
            throw new RuntimeException('Audio vide renvoyé par le service vocal.');
        }

        return $bytes;
    }
}
