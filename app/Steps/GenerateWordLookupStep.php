<?php

declare(strict_types=1);

namespace App\Steps;

use App\Models\WordLookup;
use App\Services\Ai\FrenchAiClient;
use RuntimeException;
use Scarlett\Execution\Context;
use Scarlett\Execution\Decision;
use Throwable;

class GenerateWordLookupStep extends BaseFrenchinyStep
{
    /** @var list<string> */
    private const array TENSE_ORDER = ['present', 'passe_compose', 'imparfait', 'futur'];

    /** @return array<string, mixed> */
    public function handle(
        Context $context,
        int $wordLookupId,
        string $fallbackLanguage = 'en',
    ): array {
        $lookup = WordLookup::query()->find($wordLookupId);
        if ($lookup === null) {
            return ['word_lookup_id' => $wordLookupId, 'skipped' => true, 'reason' => 'deleted'];
        }

        $ai = app(FrenchAiClient::class);

        if ($ai->isConfigured()) {
            $payload = $ai->generateWordLookup($lookup->query_word, $lookup->language, $fallbackLanguage);
            $source = 'ai';
        } else {
            $payload = $this->fallbackPayload($lookup->query_word, $lookup->language);
            $source = 'fallback';
        }

        $normalized = $this->normalizePayload($payload, $lookup->query_word);
        if ($normalized['sentences'] === []) {
            throw new RuntimeException('Réponse IA invalide : aucune phrase exploitable.');
        }

        $translations = is_array($lookup->translations) ? $lookup->translations : [];
        if ($normalized['translation'] !== null) {
            $translations[$fallbackLanguage] = $normalized['translation'];
        }

        $lookup->forceFill([
            'status' => WordLookup::STATUS_READY,
            'canonical_word' => $normalized['canonical_word'],
            'part_of_speech' => $normalized['part_of_speech'],
            'meaning' => $normalized['meaning'],
            'sentences' => $normalized['sentences'],
            'translations' => $translations,
            'source' => $source,
            'error_message' => null,
            'generated_at' => now(),
        ])->save();

        return [
            'word_lookup_id' => $lookup->id,
            'status' => $lookup->status,
            'source' => $source,
        ];
    }

    public function onException(Throwable $exception, Context $context): Decision
    {
        $decision = parent::onException($exception, $context);

        if ($context->failures + 1 >= static::ATTEMPTS) {
            $lookupId = $context->inputs['wordLookupId'] ?? null;
            if (is_int($lookupId) || (is_string($lookupId) && ctype_digit($lookupId))) {
                WordLookup::query()
                    ->whereKey((int) $lookupId)
                    ->where('status', WordLookup::STATUS_GENERATING)
                    ->update([
                        'status' => WordLookup::STATUS_FAILED,
                        'error_message' => 'Impossible de générer les phrases pour ce mot. Réessaie dans un instant.',
                    ]);
            }
        }

        return $decision;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *   canonical_word: string,
     *   part_of_speech: ?string,
     *   meaning: ?string,
     *   sentences: list<array{tense_key: string, tense_label: string, examples: list<array{scenario: string, sentence: string}>}>,
     *   translation: ?array<string, mixed>
     * }
     */
    private function normalizePayload(array $payload, string $queryWord): array
    {
        $canonical = is_string($payload['canonical_word'] ?? null) && trim($payload['canonical_word']) !== ''
            ? trim($payload['canonical_word'])
            : $queryWord;
        $partOfSpeech = is_string($payload['part_of_speech'] ?? null) && trim($payload['part_of_speech']) !== ''
            ? trim($payload['part_of_speech'])
            : null;
        $meaning = is_string($payload['meaning'] ?? null) && trim($payload['meaning']) !== ''
            ? trim($payload['meaning'])
            : null;

        $rawTenses = is_array($payload['tenses'] ?? null) ? $payload['tenses'] : [];
        $indexed = [];
        $translatedSentences = [];

        foreach ($rawTenses as $rawGroup) {
            if (! is_array($rawGroup)) {
                continue;
            }
            $tenseKey = is_string($rawGroup['tense_key'] ?? null) ? strtolower(trim($rawGroup['tense_key'])) : '';
            if (! in_array($tenseKey, self::TENSE_ORDER, true)) {
                continue;
            }
            $tenseLabel = is_string($rawGroup['tense_label'] ?? null) && trim($rawGroup['tense_label']) !== ''
                ? trim($rawGroup['tense_label'])
                : $this->defaultTenseLabel($tenseKey);

            $rawExamples = is_array($rawGroup['examples'] ?? null) ? $rawGroup['examples'] : [];
            $cleanExamples = [];
            $cleanTranslations = [];

            foreach ($rawExamples as $ex) {
                if (! is_array($ex)) {
                    continue;
                }
                $sentence = is_string($ex['sentence'] ?? null) ? trim($ex['sentence']) : '';
                if ($sentence === '') {
                    continue;
                }
                $scenario = is_string($ex['scenario'] ?? null) && trim($ex['scenario']) !== ''
                    ? trim($ex['scenario'])
                    : 'Vie quotidienne';

                $cleanExamples[] = [
                    'scenario' => $scenario,
                    'sentence' => $sentence,
                ];

                $scenarioTr = is_string($ex['scenario_translation'] ?? null) && trim($ex['scenario_translation']) !== ''
                    ? trim($ex['scenario_translation'])
                    : $scenario;
                $sentenceTr = is_string($ex['translation'] ?? null) ? trim($ex['translation']) : '';
                $cleanTranslations[] = [
                    'scenario' => $scenarioTr,
                    'translation' => $sentenceTr,
                ];
            }

            if ($cleanExamples !== []) {
                $indexed[$tenseKey] = [
                    'tense_key' => $tenseKey,
                    'tense_label' => $tenseLabel,
                    'examples' => array_slice($cleanExamples, 0, 3),
                ];
                $translatedSentences[$tenseKey] = array_slice($cleanTranslations, 0, 3);
            }
        }

        $ordered = [];
        foreach (self::TENSE_ORDER as $key) {
            if (isset($indexed[$key])) {
                $ordered[] = $indexed[$key];
            }
        }

        $hasTranslation = is_string($payload['word_translation'] ?? null)
            || is_string($payload['meaning_translation'] ?? null)
            || $this->hasAnySentenceTranslation($translatedSentences);

        $translation = $hasTranslation ? [
            'word' => is_string($payload['word_translation'] ?? null) ? trim($payload['word_translation']) : $canonical,
            'part_of_speech' => is_string($payload['part_of_speech_translation'] ?? null)
                ? trim($payload['part_of_speech_translation'])
                : $partOfSpeech,
            'meaning' => is_string($payload['meaning_translation'] ?? null) ? trim($payload['meaning_translation']) : $meaning,
            'sentences' => $translatedSentences,
        ] : null;

        return [
            'canonical_word' => $canonical,
            'part_of_speech' => $partOfSpeech,
            'meaning' => $meaning,
            'sentences' => $ordered,
            'translation' => $translation,
        ];
    }

    /** @param array<string, list<array{scenario: string, translation: string}>> $translatedSentences */
    private function hasAnySentenceTranslation(array $translatedSentences): bool
    {
        foreach ($translatedSentences as $items) {
            foreach ($items as $item) {
                if ($item['translation'] !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    private function defaultTenseLabel(string $tenseKey): string
    {
        return match ($tenseKey) {
            'present' => 'Présent',
            'passe_compose' => 'Passé composé',
            'imparfait' => 'Imparfait',
            'futur' => 'Futur simple',
            default => ucfirst($tenseKey),
        };
    }

    /** @return array<string, mixed> */
    private function fallbackPayload(string $word, string $language): array
    {
        $isFr = $language === 'fr';

        return [
            'canonical_word' => $word,
            'word_translation' => $word,
            'part_of_speech' => $isFr ? 'expression' : 'expression',
            'part_of_speech_translation' => 'expression',
            'meaning' => $isFr
                ? "Configure une clé IA dans Réglages pour générer des exemples sur mesure pour « {$word} »."
                : "Configure an AI key in Settings to generate tailored examples for \"{$word}\".",
            'meaning_translation' => "Configure an AI key in Settings to generate tailored examples for \"{$word}\".",
            'tenses' => [
                [
                    'tense_key' => 'present',
                    'tense_label' => 'Présent',
                    'examples' => [
                        [
                            'scenario' => 'Au quotidien',
                            'scenario_translation' => 'Everyday',
                            'sentence' => "Aujourd’hui, j’utilise « {$word} » dans une conversation.",
                            'translation' => "Today, I use \"{$word}\" in a conversation.",
                        ],
                    ],
                ],
                [
                    'tense_key' => 'passe_compose',
                    'tense_label' => 'Passé composé',
                    'examples' => [
                        [
                            'scenario' => 'Hier',
                            'scenario_translation' => 'Yesterday',
                            'sentence' => "Hier, j’ai entendu « {$word} » pour la première fois.",
                            'translation' => "Yesterday, I heard \"{$word}\" for the first time.",
                        ],
                    ],
                ],
                [
                    'tense_key' => 'imparfait',
                    'tense_label' => 'Imparfait',
                    'examples' => [
                        [
                            'scenario' => 'Habitude',
                            'scenario_translation' => 'Habit',
                            'sentence' => "Avant, nous utilisions souvent « {$word} » ensemble.",
                            'translation' => "Before, we often used \"{$word}\" together.",
                        ],
                    ],
                ],
                [
                    'tense_key' => 'futur',
                    'tense_label' => 'Futur simple',
                    'examples' => [
                        [
                            'scenario' => 'Demain',
                            'scenario_translation' => 'Tomorrow',
                            'sentence' => "Demain, je réutiliserai « {$word} » avec assurance.",
                            'translation' => "Tomorrow, I will use \"{$word}\" again with confidence.",
                        ],
                    ],
                ],
            ],
        ];
    }
}
