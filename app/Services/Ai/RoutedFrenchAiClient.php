<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Anthropic\Client as AnthropicClient;
use Anthropic\Messages\TextBlock;
use App\Models\AiSetting;
use App\Services\Learning\LanguageCatalog;
use App\Services\Learning\VerbFocusCatalog;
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

    public function generateDailyWord(
        string $isoDate,
        array $recentWords = [],
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array {
        $langName = LanguageCatalog::nameEn($language);
        $fallbackName = LanguageCatalog::nameEn($fallbackLanguage);
        $avoid = $recentWords !== [] ? 'Already used words/expressions to avoid: '.implode(', ', $recentWords).'.' : '';

        $system = <<<PROMPT
You are a native {$langName} language coach specializing in real-life intermediate (B1–B2) {$langName}.
Return ONLY valid JSON (no surrounding text, no markdown fences).
All learning fields ("word", "part_of_speech", "definition_fr", "example_sentence_fr", "extra_examples[].fr", "synonyms_fr", "trap_fr", "usage_note_fr", and mini_drill sentences/options/explanations) MUST be written in natural, idiomatic {$langName}.
All translation fields ("word_en", "part_of_speech_en", "definition_en", "example_en", "extra_examples[].en", "synonyms_en", "trap_en", "usage_note_en", "mini_drill[].sentence_en", "mini_drill[].explanation_en") MUST be written in natural {$fallbackName}.
PROMPT;

        $user = <<<PROMPT
Propose 1 practical everyday "Word of the Day" in {$langName} (intermediate B1 or B2 useful verb, separable/pronominal verb, or real-life expression) for {$isoDate}, with complete translations into {$fallbackName}.
{$avoid}

Respond ONLY with this exact JSON structure (keep the exact key names):
{
  "word": "natural {$langName} expression",
  "word_en": "natural {$fallbackName} translation",
  "part_of_speech": "grammatical type in {$langName}",
  "part_of_speech_en": "grammatical type in {$fallbackName}",
  "level": "B1",
  "definition_fr": "Short, clear definition in {$langName}.",
  "definition_en": "Short, clear definition in {$fallbackName}.",
  "example_sentence_fr": "Natural everyday sentence in {$langName}.",
  "example_en": "Natural {$fallbackName} translation of the example sentence.",
  "extra_examples": [
    {"fr": "Second real-life sentence in {$langName}.", "en": "Translation in {$fallbackName}."},
    {"fr": "Third real-life sentence in {$langName}.", "en": "Translation in {$fallbackName}."}
  ],
  "synonyms_fr": ["{$langName} synonym 1", "{$langName} synonym 2", "{$langName} synonym 3"],
  "synonyms_en": ["{$fallbackName} equivalent 1", "{$fallbackName} equivalent 2", "{$fallbackName} equivalent 3"],
  "trap_fr": "One classic mistake learners make with this expression, written in {$langName}.",
  "trap_en": "Same classic mistake explained in {$fallbackName}.",
  "usage_note_fr": "Practical usage/register note in one sentence in {$langName}.",
  "usage_note_en": "Same usage note in {$fallbackName}.",
  "visual_prompt": "Short concrete English scene description for a flat editorial gouache illustration (strictly no text).",
  "mini_drill": [
    {
      "sentence_with_blank": "Short {$langName} sentence with ___ testing this expression.",
      "full_sentence": "Complete {$langName} sentence.",
      "sentence_en": "Natural {$fallbackName} translation.",
      "missing_word": "missing word in {$langName}",
      "options": ["missing word in {$langName}", "plausible trap 1", "plausible trap 2"],
      "explanation_fr": "Short explanation in {$langName}.",
      "explanation_en": "Short explanation in {$fallbackName}."
    },
    {
      "sentence_with_blank": "Second short {$langName} sentence with ___ testing this expression.",
      "full_sentence": "Second complete {$langName} sentence.",
      "sentence_en": "Natural {$fallbackName} translation.",
      "missing_word": "missing word in {$langName}",
      "options": ["missing word in {$langName}", "plausible trap 1", "plausible trap 2"],
      "explanation_fr": "Short explanation in {$langName}.",
      "explanation_en": "Short explanation in {$fallbackName}."
    }
  ]
}
PROMPT;

        $decoded = $this->callJsonWithFailover($system, $user, 3000);
        $validated = ExercisePayloadValidator::validateDailyWord($decoded);

        if ($validated === null) {
            throw new RuntimeException('Réponse IA invalide pour le mot du jour.');
        }

        return $validated;
    }

    public function generateExerciseBatch(
        int $count,
        ?string $focusTopic = null,
        array $recentSentences = [],
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array {
        $langName = LanguageCatalog::nameEn($language);
        $fallbackName = LanguageCatalog::nameEn($fallbackLanguage);
        $validCategories = array_column(VerbFocusCatalog::tracksFor($language), 'key');
        $categoryHint = implode(', ', $validCategories);

        $topicLine = $focusTopic !== null && trim($focusTopic) !== ''
            ? 'Priority topic requested: '.trim($focusTopic).'.'
            : "Vary real-life intermediate {$langName} verb & grammar traps across these categories: {$categoryHint}.";

        $avoidLine = $recentSentences !== []
            ? "Existing sentences NOT to repeat:\n- ".implode("\n- ", array_slice($recentSentences, 0, 20))
            : '';

        $system = <<<PROMPT
You are a native {$langName} language coach creating realistic fill-in-the-blank exercises for intermediate (B1–B2) learners.
Return ONLY valid JSON (an array of objects, no surrounding text, no markdown fences).
Sentences, missing_word, options, verb_infinitive, and explanation_fr MUST be in natural {$langName}.
"sentence_en" and "explanation_en" MUST be natural {$fallbackName} translations.
Each sentence MUST contain exactly one blank written as "___" and exactly 3 plausible options (1 correct answer + 2 credible traps).
Set "category" to one of: {$categoryHint}.
PROMPT;

        $user = <<<PROMPT
Generate exactly {$count} intermediate (B1–B2) fill-in-the-blank exercises in {$langName} with {$fallbackName} translations.
{$topicLine}
{$avoidLine}

Strict JSON array format (keep exact key names):
[
  {
    "sentence_with_blank": "Natural {$langName} sentence with ___.",
    "full_sentence": "Complete {$langName} sentence.",
    "sentence_en": "Natural {$fallbackName} translation of the full sentence.",
    "missing_word": "exact missing word",
    "options": ["exact missing word", "plausible trap 1", "plausible trap 2"],
    "verb_infinitive": "base verb or idiom in {$langName}",
    "category": "{$validCategories[0]}",
    "difficulty": "B1",
    "explanation_fr": "Short, clear 1-2 sentence explanation in {$langName}.",
    "explanation_en": "Short, clear 1-2 sentence explanation in {$fallbackName}."
  }
]
PROMPT;

        $decoded = $this->callJsonWithFailover($system, $user, 2400);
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
                $explanationEn = is_string($item['explanation_en'] ?? null) ? trim($item['explanation_en']) : null;
                $clean['explanation_en'] = $explanationEn !== '' ? $explanationEn : null;
                $validated[] = $clean;
            }
        }

        if ($validated === []) {
            throw new RuntimeException('Aucun exercice valide dans la réponse IA.');
        }

        return $validated;
    }

    public function translateDailyWord(
        array $wordData,
        string $sourceLanguage,
        string $targetLanguage,
    ): array {
        $srcName = LanguageCatalog::nameEn($sourceLanguage);
        $dstName = LanguageCatalog::nameEn($targetLanguage);
        $encoded = json_encode($wordData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $system = <<<PROMPT
You are a professional bilingual translator translating {$srcName} learning material into natural, idiomatic {$dstName}.
Return ONLY valid JSON with no surrounding text or markdown fences.
PROMPT;

        $user = <<<PROMPT
Translate every text field of this {$srcName} Word of the Day card into natural {$dstName}:
{$encoded}

Return ONLY this exact JSON object:
{
  "word": "translated expression in {$dstName}",
  "part_of_speech": "translated part of speech in {$dstName}",
  "definition": "translated definition in {$dstName}",
  "example": "translated main example sentence in {$dstName}",
  "extra_examples": ["translated extra example 1", "translated extra example 2"],
  "synonyms": ["translated synonym 1", "translated synonym 2"],
  "trap": "translated trap warning in {$dstName}",
  "usage_note": "translated usage note in {$dstName}",
  "mini_drill": [
    {"sentence": "translated mini-drill sentence 1", "explanation": "translated explanation 1"},
    {"sentence": "translated mini-drill sentence 2", "explanation": "translated explanation 2"}
  ]
}
PROMPT;

        return $this->callJsonWithFailover($system, $user, 2000);
    }

    public function translateExercise(
        string $fullSentence,
        string $explanation,
        string $sourceLanguage,
        string $targetLanguage,
    ): array {
        $srcName = LanguageCatalog::nameEn($sourceLanguage);
        $dstName = LanguageCatalog::nameEn($targetLanguage);

        $system = <<<PROMPT
You are a professional bilingual translator translating {$srcName} into natural {$dstName}.
Return ONLY valid JSON with no surrounding text or markdown fences.
PROMPT;

        $user = <<<PROMPT
Translate this {$srcName} sentence and grammar explanation into natural {$dstName}:
Sentence: {$fullSentence}
Explanation: {$explanation}

Return ONLY:
{
  "sentence": "natural {$dstName} translation of the sentence",
  "explanation": "natural {$dstName} translation of the explanation"
}
PROMPT;

        $decoded = $this->callJsonWithFailover($system, $user, 400);

        return [
            'sentence' => is_string($decoded['sentence'] ?? null) ? trim($decoded['sentence']) : '',
            'explanation' => is_string($decoded['explanation'] ?? null) ? trim($decoded['explanation']) : '',
        ];
    }

    public function generateWordLookup(
        string $word,
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array {
        $langName = LanguageCatalog::nameEn($language);
        $fallbackName = LanguageCatalog::nameEn($fallbackLanguage);

        $tenseGuidance = $language === 'fr'
            ? 'Use these exact 4 tense groups in order: present ("Présent"), passe_compose ("Passé composé"), imparfait ("Imparfait"), futur ("Futur simple").'
            : "Use these exact 4 tense keys in order (with natural {$langName} labels for tense_label): present (present tense), passe_compose (completed past / preterite / perfect), imparfait (imperfect / habitual or descriptive past), futur (future tense).";

        $system = <<<PROMPT
You are a native {$langName} language coach helping an intermediate (B1–B2) learner see how to use any word or expression in real-life scenarios across tenses.
Return ONLY valid JSON (no surrounding text, no markdown fences).
If the user typed a minor typo or a word in another language, resolve it naturally to the intended {$langName} word/expression in "canonical_word".
All learning fields ("canonical_word", "part_of_speech", "meaning", "tenses[].tense_label", "tenses[].examples[].scenario", "tenses[].examples[].sentence") MUST be written in natural, idiomatic {$langName}.
All translation fields ("word_translation", "part_of_speech_translation", "meaning_translation", "tenses[].examples[].scenario_translation", "tenses[].examples[].translation") MUST be written in natural {$fallbackName}.
Each tense MUST have exactly 2 distinct, concrete everyday scenarios (e.g., at work, with friends, travel, home, daily errands) where the word or expression is used naturally.
PROMPT;

        $user = <<<PROMPT
Word or expression entered by the learner: "{$word}"
Target learning language: {$langName}
Translation language: {$fallbackName}
{$tenseGuidance}

Respond ONLY with this exact JSON structure (keep the exact key names):
{
  "canonical_word": "natural {$langName} word or expression",
  "word_translation": "natural {$fallbackName} translation",
  "part_of_speech": "grammatical type in {$langName}",
  "part_of_speech_translation": "grammatical type in {$fallbackName}",
  "meaning": "Short, clear 1-sentence meaning in {$langName}.",
  "meaning_translation": "Short, clear 1-sentence meaning in {$fallbackName}.",
  "tenses": [
    {
      "tense_key": "present",
      "tense_label": "Present tense label in {$langName}",
      "examples": [
        {
          "scenario": "Short scenario label in {$langName} (2-4 words)",
          "scenario_translation": "Short scenario label in {$fallbackName}",
          "sentence": "Natural everyday {$langName} sentence using the word in present tense.",
          "translation": "Natural {$fallbackName} translation."
        },
        {
          "scenario": "Different short scenario label in {$langName}",
          "scenario_translation": "Short scenario label in {$fallbackName}",
          "sentence": "Second distinct everyday {$langName} sentence using the word in present tense.",
          "translation": "Natural {$fallbackName} translation."
        }
      ]
    },
    {
      "tense_key": "passe_compose",
      "tense_label": "Completed past tense label in {$langName}",
      "examples": [
        {
          "scenario": "Short scenario label in {$langName}",
          "scenario_translation": "Short scenario label in {$fallbackName}",
          "sentence": "Natural {$langName} sentence in completed past.",
          "translation": "Natural {$fallbackName} translation."
        },
        {
          "scenario": "Different short scenario label in {$langName}",
          "scenario_translation": "Short scenario label in {$fallbackName}",
          "sentence": "Second distinct {$langName} sentence in completed past.",
          "translation": "Natural {$fallbackName} translation."
        }
      ]
    },
    {
      "tense_key": "imparfait",
      "tense_label": "Imperfect / habitual past tense label in {$langName}",
      "examples": [
        {
          "scenario": "Short scenario label in {$langName}",
          "scenario_translation": "Short scenario label in {$fallbackName}",
          "sentence": "Natural {$langName} sentence in imperfect / habitual past.",
          "translation": "Natural {$fallbackName} translation."
        },
        {
          "scenario": "Different short scenario label in {$langName}",
          "scenario_translation": "Short scenario label in {$fallbackName}",
          "sentence": "Second distinct {$langName} sentence in imperfect / habitual past.",
          "translation": "Natural {$fallbackName} translation."
        }
      ]
    },
    {
      "tense_key": "futur",
      "tense_label": "Future tense label in {$langName}",
      "examples": [
        {
          "scenario": "Short scenario label in {$langName}",
          "scenario_translation": "Short scenario label in {$fallbackName}",
          "sentence": "Natural {$langName} sentence in future tense.",
          "translation": "Natural {$fallbackName} translation."
        },
        {
          "scenario": "Different short scenario label in {$langName}",
          "scenario_translation": "Short scenario label in {$fallbackName}",
          "sentence": "Second distinct {$langName} sentence in future tense.",
          "translation": "Natural {$fallbackName} translation."
        }
      ]
    }
  ]
}
PROMPT;

        $decoded = $this->callJsonWithFailover($system, $user, 3000);
        if (! is_array($decoded['tenses'] ?? null) || $decoded['tenses'] === []) {
            throw new RuntimeException('Réponse IA invalide pour la recherche de mot.');
        }

        return $decoded;
    }

    public function translateWordLookup(
        array $lookupData,
        string $sourceLanguage,
        string $targetLanguage,
    ): array {
        $srcName = LanguageCatalog::nameEn($sourceLanguage);
        $dstName = LanguageCatalog::nameEn($targetLanguage);
        $encoded = json_encode($lookupData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $system = <<<PROMPT
You are a professional bilingual translator translating {$srcName} learning examples into natural, idiomatic {$dstName}.
Return ONLY valid JSON with no surrounding text or markdown fences.
PROMPT;

        $user = <<<PROMPT
Translate every text field of this {$srcName} word lookup card into natural {$dstName}:
{$encoded}

Return ONLY this exact JSON object (keep the exact tense keys from "sentences"):
{
  "word": "translated word in {$dstName}",
  "part_of_speech": "translated part of speech in {$dstName}",
  "meaning": "translated meaning in {$dstName}",
  "sentences": {
    "present": [
      {"scenario": "translated scenario", "translation": "translated sentence"}
    ],
    "passe_compose": [
      {"scenario": "translated scenario", "translation": "translated sentence"}
    ],
    "imparfait": [
      {"scenario": "translated scenario", "translation": "translated sentence"}
    ],
    "futur": [
      {"scenario": "translated scenario", "translation": "translated sentence"}
    ]
  }
}
PROMPT;

        return $this->callJsonWithFailover($system, $user, 2000);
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

        if ($response->stopReason === 'max_tokens') {
            Log::warning('Anthropic reply was cut at the token limit.', [
                'model' => $model,
                'max_tokens' => $maxTokens,
                'reply_length' => strlen($text),
            ]);
        }

        if ($text === '') {
            Log::warning('Anthropic reply had no text block.', [
                'model' => $model,
                'stop_reason' => $response->stopReason ?? null,
                'block_types' => array_map(static fn (object $b): string => $b::class, $response->content),
                'max_tokens' => $maxTokens,
            ]);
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

        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/u', $clean, $m) === 1) {
            $clean = trim($m[1]);
        }

        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Fall back to extracting the outermost JSON object or array if the model added prose around it.
        $firstBrace = strpos($clean, '{');
        $firstBracket = strpos($clean, '[');
        $starts = array_filter([$firstBrace, $firstBracket], fn ($pos): bool => $pos !== false);
        if ($starts !== []) {
            $start = min($starts);
            $openChar = $clean[$start];
            $closeChar = $openChar === '{' ? '}' : ']';
            $end = strrpos($clean, $closeChar);
            if ($end !== false && $end > $start) {
                $slice = substr($clean, $start, $end - $start + 1);
                $decoded = json_decode($slice, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        Log::warning('Frenchiny AI reply held no JSON object.', [
            'reply_length' => strlen($text),
            'reply_excerpt' => mb_substr($text, 0, 600),
        ]);

        throw new RuntimeException('JSON introuvable dans la réponse du modèle.');
    }
}
