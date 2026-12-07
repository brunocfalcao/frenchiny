<?php

declare(strict_types=1);

namespace App\Services\Ai;

final class ExercisePayloadValidator
{
    /**
     * Normalizes and validates one 3-option fill-in-the-blank exercise payload.
     *
     * @param  array<string, mixed>  $raw
     * @return ?array{sentence_with_blank: string, full_sentence: string, sentence_en: ?string, missing_word: string, options: list<string>, verb_infinitive: ?string, category: string, difficulty: string, explanation_fr: string}
     */
    public static function validateExercise(array $raw): ?array
    {
        $sentence = self::cleanString($raw['sentence_with_blank'] ?? null);
        $missing = self::cleanString($raw['missing_word'] ?? null);
        $explanation = self::cleanString($raw['explanation_fr'] ?? null);

        if ($sentence === '' || $missing === '' || $explanation === '' || ! str_contains($sentence, '___')) {
            return null;
        }

        $rawOptions = $raw['options'] ?? null;
        if (! is_array($rawOptions)) {
            return null;
        }

        $options = [];
        $seen = [];
        foreach ($rawOptions as $opt) {
            $clean = self::cleanString($opt);
            $key = mb_strtolower($clean);
            if ($clean === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $options[] = $clean;
        }

        if (count($options) !== 3) {
            return null;
        }

        if (! in_array($missing, $options, true)) {
            return null;
        }

        $fullSentence = self::cleanString($raw['full_sentence'] ?? null);
        if ($fullSentence === '' || str_contains($fullSentence, '___')) {
            $fullSentence = str_replace('___', $missing, $sentence);
        }

        $sentenceEn = self::cleanString($raw['sentence_en'] ?? null);

        $verb = self::cleanString($raw['verb_infinitive'] ?? null);
        $category = self::cleanString($raw['category'] ?? null) ?: 'verbe';
        $difficulty = self::cleanString($raw['difficulty'] ?? null);
        if (! in_array($difficulty, ['B1', 'B2', 'C1'], true)) {
            $difficulty = 'B1';
        }

        shuffle($options);

        return [
            'sentence_with_blank' => $sentence,
            'full_sentence' => $fullSentence,
            'sentence_en' => $sentenceEn !== '' ? $sentenceEn : null,
            'missing_word' => $missing,
            'options' => array_values($options),
            'verb_infinitive' => $verb !== '' ? $verb : null,
            'category' => mb_substr($category, 0, 60),
            'difficulty' => $difficulty,
            'explanation_fr' => $explanation,
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return ?array{
     *   word: string,
     *   word_en: ?string,
     *   part_of_speech: string,
     *   part_of_speech_en: ?string,
     *   level: string,
     *   definition_fr: string,
     *   definition_en: ?string,
     *   example_sentence_fr: string,
     *   example_en: ?string,
     *   extra_examples: list<array{fr: string, en: string}>,
     *   synonyms_fr: list<string>,
     *   synonyms_en: list<string>,
     *   trap_fr: ?string,
     *   trap_en: ?string,
     *   usage_note_fr: string,
     *   usage_note_en: ?string,
     *   visual_prompt: ?string,
     *   mini_drill: list<array{sentence_with_blank: string, full_sentence: string, sentence_en: ?string, missing_word: string, options: list<string>, explanation_fr: string, explanation_en: ?string}>
     * }
     */
    public static function validateDailyWord(array $raw): ?array
    {
        $word = self::cleanString($raw['word'] ?? null);
        $wordEn = self::cleanString($raw['word_en'] ?? null);
        $pos = self::cleanString($raw['part_of_speech'] ?? null);
        $posEn = self::cleanString($raw['part_of_speech_en'] ?? null);
        $definition = self::cleanString($raw['definition_fr'] ?? null);
        $definitionEn = self::cleanString($raw['definition_en'] ?? null);
        $example = self::cleanString($raw['example_sentence_fr'] ?? null);
        $exampleEn = self::cleanString($raw['example_en'] ?? null);
        $trap = self::cleanString($raw['trap_fr'] ?? null);
        $trapEn = self::cleanString($raw['trap_en'] ?? null);
        $note = self::cleanString($raw['usage_note_fr'] ?? null);
        $noteEn = self::cleanString($raw['usage_note_en'] ?? null);
        $visualPrompt = self::cleanString($raw['visual_prompt'] ?? null);
        $level = self::cleanString($raw['level'] ?? null);

        if ($word === '' || $pos === '' || $definition === '' || $example === '') {
            return null;
        }

        if (! in_array($level, ['B1', 'B2', 'C1'], true)) {
            $level = 'B1';
        }

        $extraExamples = [];
        if (is_array($raw['extra_examples'] ?? null)) {
            foreach (array_slice($raw['extra_examples'], 0, 3) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $fr = self::cleanString($item['fr'] ?? null);
                $en = self::cleanString($item['en'] ?? null);
                if ($fr !== '') {
                    $extraExamples[] = ['fr' => $fr, 'en' => $en];
                }
            }
        }

        $synonyms = [];
        if (is_array($raw['synonyms_fr'] ?? null)) {
            foreach (array_slice($raw['synonyms_fr'], 0, 5) as $syn) {
                $clean = self::cleanString($syn);
                if ($clean !== '') {
                    $synonyms[] = $clean;
                }
            }
        }

        $synonymsEn = [];
        if (is_array($raw['synonyms_en'] ?? null)) {
            foreach (array_slice($raw['synonyms_en'], 0, 5) as $syn) {
                $clean = self::cleanString($syn);
                if ($clean !== '') {
                    $synonymsEn[] = $clean;
                }
            }
        }

        $miniDrill = [];
        if (is_array($raw['mini_drill'] ?? null)) {
            foreach (array_slice($raw['mini_drill'], 0, 2) as $drillItem) {
                if (! is_array($drillItem)) {
                    continue;
                }
                $valid = self::validateExercise($drillItem);
                if ($valid !== null) {
                    $explanationEn = self::cleanString($drillItem['explanation_en'] ?? null);
                    $miniDrill[] = [
                        'sentence_with_blank' => $valid['sentence_with_blank'],
                        'full_sentence' => $valid['full_sentence'],
                        'sentence_en' => $valid['sentence_en'],
                        'missing_word' => $valid['missing_word'],
                        'options' => $valid['options'],
                        'explanation_fr' => $valid['explanation_fr'],
                        'explanation_en' => $explanationEn !== '' ? $explanationEn : null,
                    ];
                }
            }
        }

        return [
            'word' => mb_substr($word, 0, 120),
            'word_en' => $wordEn !== '' ? mb_substr($wordEn, 0, 160) : null,
            'part_of_speech' => mb_substr($pos, 0, 80),
            'part_of_speech_en' => $posEn !== '' ? mb_substr($posEn, 0, 80) : null,
            'level' => $level,
            'definition_fr' => $definition,
            'definition_en' => $definitionEn !== '' ? $definitionEn : null,
            'example_sentence_fr' => $example,
            'example_en' => $exampleEn !== '' ? $exampleEn : null,
            'extra_examples' => $extraExamples,
            'synonyms_fr' => $synonyms,
            'synonyms_en' => $synonymsEn,
            'trap_fr' => $trap !== '' ? $trap : null,
            'trap_en' => $trapEn !== '' ? $trapEn : null,
            'usage_note_fr' => $note !== '' ? $note : 'Expression courante en français de tous les jours.',
            'usage_note_en' => $noteEn !== '' ? $noteEn : null,
            'visual_prompt' => $visualPrompt !== '' ? $visualPrompt : null,
            'mini_drill' => $miniDrill,
        ];
    }

    private static function cleanString(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return trim($value);
    }
}
