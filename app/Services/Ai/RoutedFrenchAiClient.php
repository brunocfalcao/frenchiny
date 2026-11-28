<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Anthropic\Client as AnthropicClient;
use Anthropic\Messages\TextBlock;
use App\Models\AiSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Multi-provider text/JSON LLM client (Claude, GPT, Gemini) that reads primary
 * and fallback routes from AiSettingsManager and automatically fails over.
 */
class RoutedFrenchAiClient implements FrenchAiClient
{
    public function __construct(
        private readonly AiSettingsManager $settings,
    ) {}

    public function isConfigured(): bool
    {
        return $this->settings->routesFor(AiSetting::CAP_TEXT) !== [];
    }

    public function generateDailyWord(string $isoDate, array $recentWords = []): array
    {
        $avoid = $recentWords !== [] ? 'Mots déjà utilisés à éviter absolument : '.implode(', ', $recentWords).'.' : '';

        $system = <<<'PROMPT'
Tu es un professeur de français natif spécialisé dans le français réel du quotidien (niveau B1–B2).
Tu réponds UNIQUEMENT en JSON valide (aucun texte autour, aucun bloc markdown).
Tout le contenu doit être rédigé exclusivement en français naturel, clair et idiomatique.
PROMPT;

        $user = <<<PROMPT
Propose 1 "Mot du jour" utile dans la vraie vie pour un apprenant intermédiaire (verbe pronominal, locution verbale, verbe courant nuancé ou expression pratique, niveau B1 ou B2) pour le {$isoDate}.
{$avoid}

Réponds uniquement avec cet objet JSON exact :
{
  "word": "se débrouiller",
  "part_of_speech": "verbe pronominal",
  "level": "B1",
  "definition_fr": "Définition courte et claire en français.",
  "example_sentence_fr": "Une phrase naturelle de la vie quotidienne.",
  "usage_note_fr": "Une remarque pratique d'usage ou de registre en une phrase."
}
PROMPT;

        $decoded = $this->callJsonWithFailover($system, $user, 500);
        $validated = ExercisePayloadValidator::validateDailyWord($decoded);

        if ($validated === null) {
            throw new RuntimeException('Réponse IA invalide pour le mot du jour.');
        }

        return $validated;
    }

    public function generateExerciseBatch(int $count, ?string $focusTopic = null, array $recentSentences = []): array
    {
        $topicLine = $focusTopic !== null && trim($focusTopic) !== ''
            ? 'Thème prioritaire demandé : '.trim($focusTopic).'.'
            : 'Varie les cas réels intermédiaires : subjonctif courant, verbes pronominaux, prépositions après verbes (à/de), conditionnel, imparfait vs passé composé, locutions verbales du quotidien.';

        $avoidLine = $recentSentences !== []
            ? "Phrases déjà existantes à ne pas répéter :\n- ".implode("\n- ", array_slice($recentSentences, 0, 20))
            : '';

        $system = <<<'PROMPT'
Tu es un professeur de français natif qui crée des exercices à trous réalistes pour des apprenants intermédiaires (B1–B2).
Tu réponds UNIQUEMENT en JSON valide (un tableau d'objets, aucun texte autour, aucun bloc markdown).
Tout le contenu (phrases, choix, explications) doit être 100 % en français, sauf le champ "sentence_en" qui donne la traduction anglaise naturelle.
Chaque phrase doit refléter le français vivant et comporter exactement un trou écrit "___".
Il doit y avoir exactement 3 options plausibles : 1 seule bonne réponse et 2 pièges crédibles.
PROMPT;

        $user = <<<PROMPT
Génère exactement {$count} exercices à trous en français (niveau B1–B2).
{$topicLine}
{$avoidLine}

Format JSON strict (tableau) :
[
  {
    "sentence_with_blank": "Il faut absolument que tu ___ ce dossier avant midi.",
    "full_sentence": "Il faut absolument que tu finisses ce dossier avant midi.",
    "sentence_en": "You absolutely have to finish this file before noon.",
    "missing_word": "finisses",
    "options": ["finisses", "finis", "finiras"],
    "verb_infinitive": "finir",
    "category": "subjonctif",
    "difficulty": "B1",
    "explanation_fr": "Explication courte et claire en français (1 à 2 phrases) expliquant pourquoi cette forme ou ce mot convient."
  }
]
PROMPT;

        $decoded = $this->callJsonWithFailover($system, $user, 2200);
        $items = array_is_list($decoded) ? $decoded : ($decoded['exercises'] ?? []);
        if (! is_array($items)) {
            throw new RuntimeException('Réponse IA invalide pour le lot de phrases.');
        }

        $validated = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $clean = ExercisePayloadValidator::validateExercise($item);
            if ($clean !== null) {
                $validated[] = $clean;
            }
        }

        if ($validated === []) {
            throw new RuntimeException('Aucun exercice valide dans la réponse IA.');
        }

        return $validated;
    }

    /** @return array<mixed> */
    private function callJsonWithFailover(string $system, string $user, int $maxTokens): array
    {
        $routes = $this->settings->routesFor(AiSetting::CAP_TEXT);
        if ($routes === []) {
            throw new RuntimeException('Aucune clé API configurée pour la génération de texte.');
        }

        $lastError = null;
        foreach ($routes as $route) {
            try {
                $rawText = match ($route['provider']) {
                    'anthropic' => $this->callAnthropic($route['api_key'], $route['model'], $system, $user, $maxTokens),
                    'openai' => $this->callOpenAi($route['api_key'], $route['model'], $route['effort'], $system, $user, $maxTokens),
                    'google' => $this->callGemini($route['api_key'], $route['model'], $route['effort'], $system, $user, $maxTokens),
                    default => throw new RuntimeException("Fournisseur texte non supporté : {$route['provider']}."),
                };

                return $this->decodeJson($rawText);
            } catch (Throwable $e) {
                $lastError = $e;
                Log::warning('Frenchiny AI text route failed, trying fallback if configured.', [
                    'slot' => $route['slot'],
                    'provider' => $route['provider'],
                    'model' => $route['model'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw new RuntimeException($lastError?->getMessage() ?? 'Échec des appels IA.', 0, $lastError);
    }

    private function callAnthropic(string $apiKey, string $model, string $system, string $user, int $maxTokens): string
    {
        $client = new AnthropicClient(apiKey: $apiKey);
        $response = $client->messages->create(
            maxTokens: $maxTokens,
            messages: [['role' => 'user', 'content' => $user]],
            model: $model,
            system: $system,
        );

        $text = '';
        foreach ($response->content as $block) {
            if ($block instanceof TextBlock) {
                $text .= $block->text;
            }
        }

        return $text;
    }

    private function callOpenAi(string $apiKey, string $model, string $effort, string $system, string $user, int $maxTokens): string
    {
        $body = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'max_completion_tokens' => $maxTokens,
        ];

        if ($effort !== 'none') {
            $mapped = match ($effort) {
                'minimal', 'low' => 'low',
                'medium' => 'medium',
                default => 'high',
            };
            $body['reasoning_effort'] = $mapped;
        }

        $response = Http::withToken($apiKey)
            ->timeout((int) config('frenchiny.ai.timeout_seconds', 45))
            ->acceptJson()
            ->post('https://api.openai.com/v1/chat/completions', $body);

        if (! $response->successful()) {
            throw new RuntimeException("Erreur OpenAI (HTTP {$response->status()}).");
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('Réponse vide renvoyée par OpenAI.');
        }

        return $content;
    }

    private function callGemini(string $apiKey, string $model, string $effort, string $system, string $user, int $maxTokens): string
    {
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($model),
            rawurlencode($apiKey),
        );

        $generationConfig = [
            'maxOutputTokens' => $maxTokens,
            'responseMimeType' => 'application/json',
        ];

        $budget = match ($effort) {
            'none' => 0,
            'minimal' => 256,
            'low' => 1024,
            'medium' => 2048,
            'high' => 4096,
            'xhigh', 'max' => 8192,
            default => null,
        };
        if ($budget !== null) {
            $generationConfig['thinkingConfig'] = ['thinkingBudget' => $budget];
        }

        $response = Http::timeout((int) config('frenchiny.ai.timeout_seconds', 45))
            ->acceptJson()
            ->post($url, [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
                'generationConfig' => $generationConfig,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Erreur Gemini (HTTP {$response->status()}).");
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Réponse vide renvoyée par Gemini.');
        }

        return $text;
    }

    /** @return array<mixed> */
    private function decodeJson(string $text): array
    {
        $clean = trim($text);
        if (str_starts_with($clean, '```')) {
            $clean = (string) preg_replace('/^```(?:json)?\s*|\s*```$/u', '', $clean);
        }

        $decoded = json_decode(trim($clean), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('JSON introuvable dans la réponse du modèle.');
        }

        return $decoded;
    }
}
