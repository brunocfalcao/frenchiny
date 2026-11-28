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
     * @return ?array{word: string, part_of_speech: string, level: string, definition_fr: string, example_sentence_fr: string, usage_note_fr: string}
     */
    public static function validateDailyWord(array $raw): ?array
    {
        $word = self::cleanString($raw['word'] ?? null);
        $pos = self::cleanString($raw['part_of_speech'] ?? null);
        $definition = self::cleanString($raw['definition_fr'] ?? null);
        $example = self::cleanString($raw['example_sentence_fr'] ?? null);
        $note = self::cleanString($raw['usage_note_fr'] ?? null);
        $level = self::cleanString($raw['level'] ?? null);

        if ($word === '' || $pos === '' || $definition === '' || $example === '') {
            return null;
        }

        if (! in_array($level, ['B1', 'B2', 'C1'], true)) {
            $level = 'B1';
        }

        return [
            'word' => mb_substr($word, 0, 120),
            'part_of_speech' => mb_substr($pos, 0, 80),
            'level' => $level,
            'definition_fr' => $definition,
            'example_sentence_fr' => $example,
            'usage_note_fr' => $note !== '' ? $note : 'Expression courante en français de tous les jours.',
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
