<?php

declare(strict_types=1);

namespace App\Services\Ai;

interface FrenchAiClient
{
    public function isConfigured(): bool;

    /**
     * @param  list<string>  $recentWords
     * @return array{word: string, part_of_speech: string, level: string, definition_fr: string, example_sentence_fr: string, usage_note_fr: string}
     */
    public function generateDailyWord(string $isoDate, array $recentWords = []): array;

    /**
     * @param  list<string>  $recentSentences
     * @return list<array{sentence_with_blank: string, full_sentence: string, sentence_en: ?string, missing_word: string, options: list<string>, verb_infinitive: ?string, category: string, difficulty: string, explanation_fr: string}>
     */
    public function generateExerciseBatch(int $count, ?string $focusTopic = null, array $recentSentences = []): array;
}
