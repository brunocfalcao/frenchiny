<?php

declare(strict_types=1);

namespace App\Steps;

use App\Models\DailyWord;
use App\Services\Ai\FallbackFrenchDeck;
use App\Services\Ai\FallbackGermanDeck;
use App\Services\Ai\FrenchAiClient;
use App\Services\Workflows\FrenchinyWorkflows;
use Carbon\CarbonImmutable;
use Scarlett\Execution\Context;

class GenerateDailyWordStep extends BaseFrenchinyStep
{
    /** @return array<string, mixed> */
    public function handle(
        Context $context,
        string $wordDate,
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array {
        $isoDate = $wordDate !== '' ? $wordDate : CarbonImmutable::today()->toDateString();

        $existing = DailyWord::query()->forLanguage($language)->forDate($isoDate)->first();
        if ($existing !== null) {
            return ['daily_word_id' => $existing->id, 'source' => $existing->source, 'reused' => true];
        }

        $ai = app(FrenchAiClient::class);
        $recentWords = DailyWord::query()
            ->forLanguage($language)
            ->latest('word_date')
            ->limit(30)
            ->pluck('word')
            ->all();

        if ($ai->isConfigured()) {
            $payload = $ai->generateDailyWord($isoDate, $recentWords, $language, $fallbackLanguage);
            $source = 'ai';
        } else {
            $deck = $language === 'de' ? FallbackGermanDeck::dailyWords() : FallbackFrenchDeck::dailyWords();
            $index = abs(crc32("{$language}:{$isoDate}")) % count($deck);
            $payload = $deck[$index];
            $source = 'seed';
        }

        $bundledImage = isset($payload['bundled_image']) && is_string($payload['bundled_image'])
            ? 'bundled:'.$payload['bundled_image']
            : null;

        $translations = [
            $fallbackLanguage => [
                'word' => $payload['word_en'] ?? null,
                'part_of_speech' => $payload['part_of_speech_en'] ?? null,
                'definition' => $payload['definition_en'] ?? null,
                'example' => $payload['example_en'] ?? null,
                'extra_examples' => array_map(
                    fn (array $ex): string => (string) ($ex['en'] ?? ''),
                    is_array($payload['extra_examples'] ?? null) ? $payload['extra_examples'] : [],
                ),
                'synonyms' => is_array($payload['synonyms_en'] ?? null) ? $payload['synonyms_en'] : [],
                'trap' => $payload['trap_en'] ?? null,
                'usage_note' => $payload['usage_note_en'] ?? null,
                'mini_drill' => array_map(
                    fn (array $d): array => [
                        'sentence' => $d['sentence_en'] ?? null,
                        'explanation' => $d['explanation_en'] ?? null,
                    ],
                    is_array($payload['mini_drill'] ?? null) ? $payload['mini_drill'] : [],
                ),
            ],
        ];

        $word = DailyWord::query()->firstOrCreate(
            ['language' => $language, 'word_date' => $isoDate],
            [
                'word' => $payload['word'],
                'word_en' => $fallbackLanguage === 'en' ? ($payload['word_en'] ?? null) : null,
                'part_of_speech' => $payload['part_of_speech'],
                'part_of_speech_en' => $fallbackLanguage === 'en' ? ($payload['part_of_speech_en'] ?? null) : null,
                'level' => $payload['level'],
                'definition_fr' => $payload['definition_fr'],
                'definition_en' => $fallbackLanguage === 'en' ? ($payload['definition_en'] ?? null) : null,
                'example_sentence_fr' => $payload['example_sentence_fr'],
                'example_en' => $fallbackLanguage === 'en' ? ($payload['example_en'] ?? null) : null,
                'extra_examples' => $payload['extra_examples'] ?? null,
                'synonyms_fr' => $payload['synonyms_fr'] ?? null,
                'synonyms_en' => $fallbackLanguage === 'en' ? ($payload['synonyms_en'] ?? null) : null,
                'trap_fr' => $payload['trap_fr'] ?? null,
                'trap_en' => $fallbackLanguage === 'en' ? ($payload['trap_en'] ?? null) : null,
                'usage_note_fr' => $payload['usage_note_fr'],
                'usage_note_en' => $fallbackLanguage === 'en' ? ($payload['usage_note_en'] ?? null) : null,
                'visual_prompt' => $payload['visual_prompt'] ?? null,
                'image_path' => $bundledImage,
                'mini_drill' => $payload['mini_drill'] ?? null,
                'translations' => $translations,
                'source' => $source,
            ],
        );

        if ($word->image_path === null) {
            app(FrenchinyWorkflows::class)->generateDailyWordImage($word->id);
        }

        return ['daily_word_id' => $word->id, 'source' => $word->source, 'reused' => false];
    }
}
