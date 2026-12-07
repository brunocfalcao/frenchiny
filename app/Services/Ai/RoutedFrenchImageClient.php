<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Generates editorial illustrations for Daily Words using the Images primary -> fallback
 * route configured on the Settings page (Google Gemini / OpenAI).
 */
class RoutedFrenchImageClient implements FrenchImageClient
{
    public function __construct(
        private readonly AiSettingsManager $settings,
    ) {}

    public function isConfigured(): bool
    {
        return $this->settings->routesFor(AiSetting::CAP_IMAGES) !== [];
    }

    public function generateIllustration(string $scenePrompt): string
    {
        $routes = $this->settings->routesFor(AiSetting::CAP_IMAGES);
        if ($routes === []) {
            throw new RuntimeException('Aucune clé API configurée pour les images.');
        }

        $styledPrompt = "Modern minimalist French editorial gouache illustration, 16:9 landscape, warm cream paper background (#F6F3EC), deep midnight navy (#131D30), cobalt blue (#1D4ED8), warm amber accents. Strictly NO text, NO letters, NO words anywhere in the image. Scene: {$scenePrompt}";

        $lastError = null;
        foreach ($routes as $route) {
            try {
                return match ($route['provider']) {
                    'openai' => $this->callOpenAi($route['api_key'], $route['model'], $styledPrompt),
                    'google' => $this->callGemini($route['api_key'], $route['model'], $styledPrompt),
                    default => throw new RuntimeException("Génération d'images non supportée sur {$route['provider']}."),
                };
            } catch (Throwable $e) {
                $lastError = $e;
                Log::warning('Frenchiny image route failed, trying fallback if configured.', [
                    'slot' => $route['slot'],
                    'provider' => $route['provider'],
                    'model' => $route['model'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw new RuntimeException($lastError?->getMessage() ?? 'Échec génération image.', 0, $lastError);
    }

    private function callOpenAi(string $apiKey, string $model, string $prompt): string
    {
        $resolvedModel = $model === 'gpt-6.2-sol' ? 'gpt-image-1' : $model;

        $response = Http::withToken($apiKey)
            ->timeout(60)
            ->acceptJson()
            ->post('https://api.openai.com/v1/images/generations', [
                'model' => $resolvedModel,
                'prompt' => $prompt,
                'size' => '1536x1024',
                'output_format' => 'png',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Erreur OpenAI Images (HTTP {$response->status()}).");
        }

        $b64 = $response->json('data.0.b64_json');
        if (! is_string($b64) || $b64 === '') {
            throw new RuntimeException('Image vide renvoyée par OpenAI.');
        }

        $bytes = base64_decode($b64, true);
        if (! is_string($bytes) || $bytes === '') {
            throw new RuntimeException('Décodage image OpenAI impossible.');
        }

        return $bytes;
    }

    private function callGemini(string $apiKey, string $model, string $prompt): string
    {
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($model),
            rawurlencode($apiKey),
        );

        $response = Http::timeout(60)
            ->acceptJson()
            ->post($url, [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseModalities' => ['IMAGE'],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Erreur Gemini Images (HTTP {$response->status()}).");
        }

        $parts = $response->json('candidates.0.content.parts', []);
        if (is_array($parts)) {
            foreach ($parts as $part) {
                $data = $part['inlineData']['data'] ?? null;
                if (is_string($data) && $data !== '') {
                    $bytes = base64_decode($data, true);
                    if (is_string($bytes) && $bytes !== '') {
                        return $bytes;
                    }
                }
            }
        }

        throw new RuntimeException('Aucune image renvoyée par Gemini.');
    }
}
