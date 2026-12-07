<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Models\User;
use App\Models\WordLookup;
use App\Services\Ai\FrenchAiClient;
use App\Services\Workflows\FrenchinyWorkflows;
use Illuminate\Support\Facades\DB;

class WordLookupService
{
    public function __construct(
        private readonly FrenchinyWorkflows $workflows,
        private readonly FrenchAiClient $ai,
    ) {}

    /**
     * Finds or creates a lookup for this user & language, queuing Scarlett generation if needed.
     *
     * @return array{lookup: WordLookup, queued: bool}
     */
    public function submit(User $user, string $word): array
    {
        $language = $user->learningLanguage();
        $fallback = $user->fallbackLanguage();
        $normalized = WordLookup::normalizeWord($word);

        $needsGeneration = false;

        /** @var WordLookup $lookup */
        $lookup = DB::transaction(function () use ($user, $language, $word, $normalized, &$needsGeneration): WordLookup {
            $existing = WordLookup::query()
                ->where('user_id', $user->id)
                ->where('language', $language)
                ->where('normalized_word', $normalized)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->status === WordLookup::STATUS_FAILED) {
                    $existing->forceFill([
                        'query_word' => $word,
                        'status' => WordLookup::STATUS_GENERATING,
                        'error_message' => null,
                    ])->save();
                    $needsGeneration = true;
                } elseif ($existing->status === WordLookup::STATUS_GENERATING) {
                    $needsGeneration = true;
                } else {
                    $existing->touch();
                }

                return $existing;
            }

            $needsGeneration = true;

            return WordLookup::query()->create([
                'user_id' => $user->id,
                'language' => $language,
                'query_word' => $word,
                'normalized_word' => $normalized,
                'status' => WordLookup::STATUS_GENERATING,
                'source' => 'ai',
            ]);
        });

        $queued = false;
        if ($needsGeneration) {
            $queued = $this->workflows->generateWordLookup($lookup->id, $fallback) !== null;
        }

        return [
            'lookup' => $lookup->fresh() ?? $lookup,
            'queued' => $queued,
        ];
    }

    /**
     * Re-queues generation for an existing lookup (e.g. after failure or to refresh examples).
     *
     * @return array{lookup: WordLookup, queued: bool}
     */
    public function retry(WordLookup $lookup, string $fallbackLanguage): array
    {
        $lookup->forceFill([
            'status' => WordLookup::STATUS_GENERATING,
            'error_message' => null,
        ])->save();

        $queued = $this->workflows->generateWordLookup($lookup->id, $fallbackLanguage) !== null;

        return [
            'lookup' => $lookup->fresh() ?? $lookup,
            'queued' => $queued,
        ];
    }

    public function ensureTranslation(WordLookup $lookup, string $fallbackLanguage): WordLookup
    {
        if ($lookup->status !== WordLookup::STATUS_READY) {
            return $lookup;
        }

        if ($lookup->translationFor($fallbackLanguage) !== null) {
            return $lookup;
        }

        if (! $this->ai->isConfigured()) {
            return $lookup;
        }

        $sentencesMap = [];
        foreach (is_array($lookup->sentences) ? $lookup->sentences : [] as $group) {
            if (! is_array($group) || ! is_string($group['tense_key'] ?? null)) {
                continue;
            }
            $sentencesMap[$group['tense_key']] = is_array($group['examples'] ?? null) ? $group['examples'] : [];
        }

        $translated = $this->ai->translateWordLookup(
            [
                'word' => $lookup->canonical_word ?: $lookup->query_word,
                'part_of_speech' => $lookup->part_of_speech,
                'meaning' => $lookup->meaning,
                'sentences' => $sentencesMap,
            ],
            $lookup->language ?: 'fr',
            $fallbackLanguage,
        );

        $map = is_array($lookup->translations) ? $lookup->translations : [];
        $map[$fallbackLanguage] = $translated;
        $lookup->forceFill(['translations' => $map])->save();

        return $lookup->fresh() ?? $lookup;
    }
}
