<?php

declare(strict_types=1);

namespace App\Services\Ai;

interface FrenchAiClient
{
    public function isConfigured(): bool;

    /**
     * @param  list<string>  $recentWords
     * @return array<string, mixed>
     */
    public function generateDailyWord(
        string $isoDate,
        array $recentWords = [],
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array;

    /**
     * @param  list<string>  $recentSentences
     * @return list<array<string, mixed>>
     */
    public function generateExerciseBatch(
        int $count,
        ?string $focusTopic = null,
        array $recentSentences = [],
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array;

    /**
     * Translates a daily word's full learning card into the requested fallback language.
     *
     * @param  array<string, mixed>  $wordData
     * @return array<string, mixed>
     */
    public function translateDailyWord(
        array $wordData,
        string $sourceLanguage,
        string $targetLanguage,
    ): array;

    /**
     * Translates an exercise sentence and its grammar explanation into the requested fallback language.
     *
     * @return array{sentence: string, explanation: string}
     */
    public function translateExercise(
        string $fullSentence,
        string $explanation,
        string $sourceLanguage,
        string $targetLanguage,
    ): array;

    /**
     * Generates real-life scenario sentences across past, present, imparfait, and future for a user-supplied word.
     *
     * @return array<string, mixed>
     */
    public function generateWordLookup(
        string $word,
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array;

    /**
     * Translates a word lookup card and all tense examples into the requested fallback language.
     *
     * @param  array<string, mixed>  $lookupData
     * @return array<string, mixed>
     */
    public function translateWordLookup(
        array $lookupData,
        string $sourceLanguage,
        string $targetLanguage,
    ): array;
}
