<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Models\DailyWord;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\ExerciseReview;
use App\Models\User;
use App\Services\Ai\FallbackFrenchDeck;
use App\Services\Ai\FallbackGermanDeck;
use App\Services\Ai\FrenchAiClient;
use App\Services\Workflows\FrenchinyWorkflows;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class DailyLearningService
{
    public function __construct(
        private readonly FrenchinyWorkflows $workflows,
        private readonly FrenchAiClient $ai,
    ) {}

    public function ensureStarterContent(string $language = 'fr', string $fallbackLanguage = 'en'): void
    {
        $starterExercises = match ($language) {
            'fr' => FallbackFrenchDeck::exercises(),
            'de' => FallbackGermanDeck::exercises(),
            default => [],
        };

        if ($starterExercises !== []) {
            $seedCount = Exercise::query()->forLanguage($language)->where('source', 'seed')->count();
            $needsSeed = $seedCount < count($starterExercises)
                || Exercise::query()->forLanguage($language)->where('source', 'seed')->whereNull('sentence_en')->exists();

            if ($needsSeed) {
                foreach ($starterExercises as $item) {
                    $hash = Exercise::hashFor($item['sentence_with_blank'], $item['missing_word']);
                    $existing = Exercise::query()
                        ->forLanguage($language)
                        ->where('content_hash', $hash)
                        ->first();

                    $enTranslation = [
                        'sentence' => $item['sentence_en'],
                        'explanation' => $item['explanation_en'] ?? null,
                    ];

                    if ($existing !== null) {
                        $updates = [];
                        if ($existing->sentence_en === null) {
                            $updates['sentence_en'] = $item['sentence_en'];
                        }
                        $map = is_array($existing->translations) ? $existing->translations : [];
                        if (! isset($map['en']) || (($map['en']['explanation'] ?? null) === null && isset($item['explanation_en']))) {
                            $map['en'] = $enTranslation;
                            $updates['translations'] = $map;
                        }
                        if ($updates !== []) {
                            $existing->update($updates);
                        }

                        continue;
                    }

                    $options = $item['options'];
                    shuffle($options);

                    Exercise::query()->create([
                        'language' => $language,
                        'content_hash' => $hash,
                        'sentence_with_blank' => $item['sentence_with_blank'],
                        'full_sentence' => $item['full_sentence'],
                        'sentence_en' => $item['sentence_en'],
                        'missing_word' => $item['missing_word'],
                        'options' => array_values($options),
                        'verb_infinitive' => $item['verb_infinitive'],
                        'category' => $item['category'],
                        'difficulty' => $item['difficulty'],
                        'explanation_fr' => $item['explanation_fr'],
                        'translations' => ['en' => $enTranslation],
                        'source' => 'seed',
                    ]);
                }
            }

            return;
        }

        // Other languages (es, it, pt, en) have no seed deck: the starter batch runs in the background
        // on Scarlett, so the request that switches language never waits on AI.
        if (Exercise::query()->forLanguage($language)->count() === 0 && $this->ai->isConfigured()) {
            $this->workflows->generateExerciseBatch(6, null, $language, $fallbackLanguage);
        }
    }

    public function ensureStarterDailyWords(string $language = 'fr', string $fallbackLanguage = 'en'): void
    {
        $deck = match ($language) {
            'fr' => FallbackFrenchDeck::dailyWords(),
            'de' => FallbackGermanDeck::dailyWords(),
            default => [],
        };

        $today = CarbonImmutable::today();

        if ($deck === []) {
            $isoDate = $today->toDateString();
            if (! DailyWord::query()->forLanguage($language)->forDate($isoDate)->exists() && $this->ai->isConfigured()) {
                $this->workflows->ensureDailyWord($isoDate, $language, $fallbackLanguage);
            }

            return;
        }

        $deckByWord = [];
        foreach ($deck as $item) {
            $deckByWord[mb_strtolower((string) $item['word'])] = $item;
        }

        // Backfill any existing seed rows missing visual or English translation columns.
        $existingSeedRows = DailyWord::query()
            ->forLanguage($language)
            ->where(function ($q): void {
                $q->whereNull('example_en')
                    ->orWhereNull('word_en')
                    ->orWhereNull('definition_en')
                    ->orWhereNull('translations')
                    ->orWhereNull('mini_drill');
            })
            ->get();

        foreach ($existingSeedRows as $row) {
            $match = $deckByWord[mb_strtolower($row->word)] ?? null;
            if ($match === null) {
                continue;
            }
            $map = is_array($row->translations) ? $row->translations : [];
            if (! isset($map['en'])) {
                $map['en'] = $this->buildTranslationEntryFromPayload($match);
            }
            $bundledImage = isset($match['bundled_image']) && is_string($match['bundled_image'])
                ? 'bundled:'.$match['bundled_image']
                : null;

            $row->update([
                'word_en' => $row->word_en ?? $match['word_en'],
                'part_of_speech_en' => $row->part_of_speech_en ?? $match['part_of_speech_en'],
                'definition_en' => $row->definition_en ?? $match['definition_en'],
                'example_en' => $row->example_en ?? $match['example_en'],
                'extra_examples' => $row->extra_examples ?: $match['extra_examples'],
                'synonyms_fr' => $row->synonyms_fr ?: $match['synonyms_fr'],
                'synonyms_en' => $row->synonyms_en ?: $match['synonyms_en'],
                'trap_fr' => $row->trap_fr ?? $match['trap_fr'],
                'trap_en' => $row->trap_en ?? $match['trap_en'],
                'usage_note_en' => $row->usage_note_en ?? $match['usage_note_en'],
                'visual_prompt' => $row->visual_prompt ?? $match['visual_prompt'],
                'image_path' => $row->image_path ?: $bundledImage,
                'mini_drill' => $match['mini_drill'],
                'translations' => $map,
            ]);
        }

        // Seed today + past days so Mots / Words archive is immediately rich and browsable.
        $usedWords = DailyWord::query()
            ->forLanguage($language)
            ->whereDate('word_date', '<=', $today->toDateString())
            ->pluck('word')
            ->map(fn (string $w): string => mb_strtolower($w))
            ->all();
        $usedSet = array_flip($usedWords);

        $todayIndex = abs(crc32("{$language}:{$today->toDateString()}")) % count($deck);
        $orderedDeck = array_merge(
            array_slice($deck, $todayIndex),
            array_slice($deck, 0, $todayIndex),
        );

        $available = array_values(array_filter(
            $orderedDeck,
            fn (array $item): bool => ! isset($usedSet[mb_strtolower((string) $item['word'])]),
        ));

        for ($daysAgo = 0; $daysAgo < count($deck); $daysAgo++) {
            $isoDate = $today->subDays($daysAgo)->toDateString();
            if (DailyWord::query()->forLanguage($language)->forDate($isoDate)->exists()) {
                continue;
            }

            $payload = array_shift($available) ?? $orderedDeck[$daysAgo % count($orderedDeck)];
            $this->persistDailyWordPayload($language, $isoDate, $payload, 'en', 'seed');
        }
    }

    public function resolveTodayWord(string $language = 'fr', string $fallbackLanguage = 'en'): ?DailyWord
    {
        $this->ensureStarterDailyWords($language, $fallbackLanguage);

        $today = CarbonImmutable::today();
        $isoDate = $today->toDateString();

        $word = DailyWord::query()->forLanguage($language)->forDate($isoDate)->first()
            ?? DailyWord::query()->forLanguage($language)->latest('word_date')->first();

        if ($word !== null && $fallbackLanguage !== $language && $word->translationFor($fallbackLanguage) === null) {
            $word = $this->ensureDailyWordTranslation($word, $fallbackLanguage);
        }

        // Pre-generate tomorrow's Daily Word via Scarlett if not ready yet.
        $tomorrow = $today->addDay()->toDateString();
        if (! DailyWord::query()->forLanguage($language)->forDate($tomorrow)->exists()) {
            $this->workflows->ensureDailyWord($tomorrow, $language, $fallbackLanguage);
        }

        return $word;
    }

    public function ensureDailyWordTranslation(DailyWord $word, string $fallbackLanguage): DailyWord
    {
        $target = LanguageCatalog::normalize($fallbackLanguage, LanguageCatalog::DEFAULT_FALLBACK);
        if ($target === $word->language || $word->translationFor($target) !== null) {
            return $word;
        }

        if (! $this->ai->isConfigured()) {
            return $word;
        }

        try {
            $sourcePayload = [
                'word' => $word->word,
                'part_of_speech' => $word->part_of_speech,
                'definition' => $word->definition_fr,
                'example' => $word->example_sentence_fr,
                'extra_examples' => array_map(
                    fn (array $ex): string => (string) ($ex['fr'] ?? ''),
                    is_array($word->extra_examples) ? $word->extra_examples : [],
                ),
                'synonyms' => is_array($word->synonyms_fr) ? $word->synonyms_fr : [],
                'trap' => $word->trap_fr,
                'usage_note' => $word->usage_note_fr,
                'mini_drill' => array_map(
                    fn (array $d): array => [
                        'sentence' => (string) ($d['full_sentence'] ?? ''),
                        'explanation' => (string) ($d['explanation_fr'] ?? ''),
                    ],
                    is_array($word->mini_drill) ? $word->mini_drill : [],
                ),
            ];

            $translated = $this->ai->translateDailyWord($sourcePayload, $word->language, $target);
            if (is_string($translated['word'] ?? null) && trim($translated['word']) !== '') {
                $map = is_array($word->translations) ? $word->translations : [];
                $map[$target] = $translated;
                $word->update(['translations' => $map]);
                $word->refresh();
            }
        } catch (Throwable $e) {
            Log::warning('DailyWord on-demand translation failed.', [
                'daily_word_id' => $word->id,
                'target' => $target,
                'error' => $e->getMessage(),
            ]);
        }

        return $word;
    }

    public function ensureExerciseTranslation(Exercise $exercise, string $fallbackLanguage): Exercise
    {
        $target = LanguageCatalog::normalize($fallbackLanguage, LanguageCatalog::DEFAULT_FALLBACK);
        if ($target === $exercise->language) {
            return $exercise;
        }

        $existing = $exercise->translationFor($target);
        if ($existing !== null && ($existing['sentence'] ?? null) !== null && ($existing['explanation'] ?? null) !== null) {
            return $exercise;
        }

        if (! $this->ai->isConfigured()) {
            return $exercise;
        }

        try {
            $translated = $this->ai->translateExercise(
                $exercise->full_sentence,
                $exercise->explanation_fr,
                $exercise->language,
                $target,
            );

            if ($translated['sentence'] !== '') {
                $map = is_array($exercise->translations) ? $exercise->translations : [];
                $map[$target] = [
                    'sentence' => $translated['sentence'],
                    'explanation' => $translated['explanation'] !== '' ? $translated['explanation'] : null,
                ];
                $exercise->update(['translations' => $map]);
                $exercise->refresh();
            }
        } catch (Throwable $e) {
            Log::warning('Exercise on-demand translation failed.', [
                'exercise_id' => $exercise->id,
                'target' => $target,
                'error' => $e->getMessage(),
            ]);
        }

        return $exercise;
    }

    /**
     * Returns exercises for the user in their active learning language:
     * due missed reviews first, then unseen sentences, then earliest scheduled reviews.
     *
     * @param  list<int>  $excludeIds
     * @return Collection<int, Exercise>
     */
    public function pickExercisesFor(
        User $user,
        int $limit,
        array $excludeIds = [],
        bool $mistakesOnly = false,
        ?string $category = null,
    ): Collection {
        $language = $user->learningLanguage();
        $fallback = $user->fallbackLanguage();

        $this->ensureStarterContent($language, $fallback);

        $cleanCategory = $category !== null && trim($category) !== '' ? trim($category) : null;
        $selected = collect();

        $dueReviews = ExerciseReview::query()
            ->with('exercise')
            ->where('user_id', $user->id)
            ->when($mistakesOnly, fn ($q) => $q->needsAttention(), fn ($q) => $q->due())
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('exercise_id', $excludeIds))
            ->whereHas('exercise', function ($eq) use ($language, $cleanCategory): void {
                $eq->where('language', $language);
                if ($cleanCategory !== null) {
                    $eq->where('category', $cleanCategory);
                }
            })
            ->orderByRaw("CASE WHEN last_result = 'wrong' THEN 0 ELSE 1 END")
            ->orderBy('next_review_at')
            ->limit($limit)
            ->get();

        foreach ($dueReviews as $review) {
            if ($review->exercise !== null) {
                $selected->push($review->exercise);
            }
        }

        if ($mistakesOnly || $selected->count() >= $limit) {
            return $selected->take($limit)->values();
        }

        $takenIds = array_merge($excludeIds, $selected->pluck('id')->all());
        $remaining = $limit - $selected->count();

        $unseen = Exercise::query()
            ->forLanguage($language)
            ->unseenBy($user)
            ->when($cleanCategory !== null, fn ($q) => $q->where('category', $cleanCategory))
            ->when($takenIds !== [], fn ($q) => $q->whereNotIn('id', $takenIds))
            ->inRandomOrder()
            ->limit($remaining)
            ->get();

        $selected = $selected->concat($unseen);

        // If unseen pool is getting low for this language, ask Scarlett to generate more in the background.
        $unseenCount = Exercise::query()->forLanguage($language)->unseenBy($user)->count();
        if ($unseenCount < (int) config('frenchiny.min_unseen_pool', 12)) {
            $this->workflows->generateExerciseBatch(
                (int) config('frenchiny.generation_batch_size', 8),
                $cleanCategory !== null ? VerbFocusCatalog::find($cleanCategory, $language)['ai_focus_topic'] ?? $cleanCategory : null,
                $language,
                $fallback,
            );
        }

        if ($selected->count() < $limit) {
            $takenIds = array_merge($excludeIds, $selected->pluck('id')->all());
            $fallbackRows = Exercise::query()
                ->forLanguage($language)
                ->when($cleanCategory !== null, fn ($q) => $q->where('category', $cleanCategory))
                ->when($takenIds !== [], fn ($q) => $q->whereNotIn('id', $takenIds))
                ->inRandomOrder()
                ->limit($limit - $selected->count())
                ->get();

            $selected = $selected->concat($fallbackRows);
        }

        return $selected->take($limit)->values();
    }

    /**
     * Returns all curated verb/grammar focus tracks for the user's active learning language.
     *
     * @return list<array<string, mixed>>
     */
    public function verbTracksFor(User $user): array
    {
        $language = $user->learningLanguage();
        $fallback = $user->fallbackLanguage();

        $this->ensureStarterContent($language, $fallback);

        $tracks = [];
        foreach (VerbFocusCatalog::tracksFor($language) as $track) {
            $key = $track['key'];

            $total = Exercise::query()
                ->forLanguage($language)
                ->where('category', $key)
                ->count();

            $mastered = ExerciseReview::query()
                ->where('user_id', $user->id)
                ->where('mastery_level', '>=', 2)
                ->whereHas('exercise', fn ($q) => $q->where('language', $language)->where('category', $key))
                ->count();

            $due = ExerciseReview::query()
                ->where('user_id', $user->id)
                ->needsAttention()
                ->whereHas('exercise', fn ($q) => $q->where('language', $language)->where('category', $key))
                ->count();

            $exercises = $this->pickExercisesFor($user, 5, [], false, $key);

            $tracks[] = [
                ...$track,
                'language' => $language,
                'total_exercises' => $total,
                'mastered_count' => $mastered,
                'due_count' => $due,
                'exercises' => $exercises,
            ];
        }

        return $tracks;
    }

    /**
     * @return array{language: string, fallback_language: string, daily_goal: int, daily_completed: int, daily_correct: int, daily_done: bool, streak_days: int, missed_due_count: int, total_mastered: int, is_generating: bool}
     */
    public function statsFor(User $user, ?string $language = null): array
    {
        $lang = $language ?? $user->learningLanguage();
        $today = CarbonImmutable::today();
        $goal = (int) config('frenchiny.daily_goal', 6);

        $todayAttempts = ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->whereDate('attempt_date', $today->toDateString())
            ->whereHas('exercise', fn ($q) => $q->where('language', $lang))
            ->get(['is_correct']);

        $dailyCompleted = $todayAttempts->count();
        $dailyCorrect = $todayAttempts->where('is_correct', true)->count();

        $missedDueCount = ExerciseReview::query()
            ->where('user_id', $user->id)
            ->needsAttention()
            ->whereHas('exercise', fn ($q) => $q->where('language', $lang))
            ->count();

        $totalMastered = ExerciseReview::query()
            ->where('user_id', $user->id)
            ->where('mastery_level', '>=', 2)
            ->whereHas('exercise', fn ($q) => $q->where('language', $lang))
            ->count();

        return [
            'language' => $lang,
            'fallback_language' => $user->fallbackLanguage(),
            'daily_goal' => $goal,
            'daily_completed' => $dailyCompleted,
            'daily_correct' => $dailyCorrect,
            'daily_done' => $dailyCompleted >= $goal,
            'streak_days' => $this->calculateStreak($user, $today, $lang),
            'missed_due_count' => $missedDueCount,
            'total_mastered' => $totalMastered,
            'is_generating' => $this->workflows->isGeneratingExercises(),
        ];
    }

    /**
     * Returns active language preferences plus per-language tracked learning progress.
     *
     * @return array{learning_language: string, fallback_language: string, languages: list<array<string, mixed>>}
     */
    public function languageOverviewFor(User $user): array
    {
        $today = CarbonImmutable::today();
        $rows = [];

        foreach (LanguageCatalog::all() as $lang) {
            $code = $lang['code'];

            $attempted = ExerciseAttempt::query()
                ->where('user_id', $user->id)
                ->whereHas('exercise', fn ($q) => $q->where('language', $code))
                ->count();

            $mastered = ExerciseReview::query()
                ->where('user_id', $user->id)
                ->where('mastery_level', '>=', 2)
                ->whereHas('exercise', fn ($q) => $q->where('language', $code))
                ->count();

            $missed = ExerciseReview::query()
                ->where('user_id', $user->id)
                ->needsAttention()
                ->whereHas('exercise', fn ($q) => $q->where('language', $code))
                ->count();

            $wordsCount = DailyWord::query()->forLanguage($code)->count();

            $rows[] = [
                ...$lang,
                'words_count' => $wordsCount,
                'attempted_count' => $attempted,
                'mastered_count' => $mastered,
                'missed_due_count' => $missed,
                'streak_days' => $attempted > 0 ? $this->calculateStreak($user, $today, $code) : 0,
            ];
        }

        return [
            'learning_language' => $user->learningLanguage(),
            'fallback_language' => $user->fallbackLanguage(),
            'languages' => $rows,
        ];
    }

    /**
     * The last $days days (oldest first, today last) for the user's learning language: the stored
     * Daily Word of each day, and that day's practice and streak. Missing past words are started on
     * Scarlett; the request never waits on AI.
     *
     * @return list<array{date: string, is_today: bool, daily_word: ?DailyWord, word_status: string, attempts: int, correct: int, goal: int, goal_met: bool, practiced: bool, streak_days: int}>
     */
    public function recentDaysFor(User $user, int $days = 7): array
    {
        $language = $user->learningLanguage();
        $fallback = $user->fallbackLanguage();
        $today = CarbonImmutable::today();
        $start = $today->subDays($days - 1);
        $goal = (int) config('frenchiny.daily_goal', 6);

        // Today follows the existing starter path (seed deck, or Scarlett for AI-only languages).
        $this->ensureStarterDailyWords($language, $fallback);

        $words = $this->wordsBetween($language, $start, $today);

        if ($this->ai->isConfigured()) {
            $started = false;
            for ($daysAgo = 1; $daysAgo < $days; $daysAgo++) {
                $isoDate = $today->subDays($daysAgo)->toDateString();
                if (! isset($words[$isoDate])) {
                    $this->workflows->ensureDailyWord($isoDate, $language, $fallback);
                    $started = true;
                }
            }

            if ($started) {
                $words = $this->wordsBetween($language, $start, $today);
            }
        }

        $attempts = ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->whereHas('exercise', fn ($q) => $q->where('language', $language))
            ->whereDate('attempt_date', '>=', $start->toDateString())
            ->whereDate('attempt_date', '<=', $today->toDateString())
            ->get(['attempt_date', 'is_correct'])
            ->groupBy(fn (ExerciseAttempt $a): string => $a->attempt_date->toDateString());

        $dateSet = array_flip($this->practiceDates($user, $language, 90 + $days, $today));

        $rows = [];
        for ($daysAgo = $days - 1; $daysAgo >= 0; $daysAgo--) {
            $day = $today->subDays($daysAgo);
            $isoDate = $day->toDateString();
            $word = $words[$isoDate] ?? null;
            $dayAttempts = $attempts->get($isoDate, collect());
            $count = $dayAttempts->count();

            $rows[] = [
                'date' => $isoDate,
                'is_today' => $daysAgo === 0,
                'daily_word' => $word,
                'word_status' => match (true) {
                    $word !== null => 'ready',
                    $this->workflows->isGeneratingDailyWord($isoDate, $language) => 'generating',
                    default => 'unavailable',
                },
                'attempts' => $count,
                'correct' => $dayAttempts->where('is_correct', true)->count(),
                'goal' => $goal,
                'goal_met' => $count >= $goal,
                'practiced' => $count > 0,
                'streak_days' => $this->streakOn($dateSet, $day),
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, DailyWord>
     */
    private function wordsBetween(string $language, CarbonImmutable $start, CarbonImmutable $end): array
    {
        return DailyWord::query()
            ->forLanguage($language)
            ->whereDate('word_date', '>=', $start->toDateString())
            ->whereDate('word_date', '<=', $end->toDateString())
            ->get()
            ->keyBy(fn (DailyWord $w): string => $w->word_date->toDateString())
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function persistDailyWordPayload(
        string $language,
        string $isoDate,
        array $payload,
        string $fallbackLanguage,
        string $source,
    ): DailyWord {
        $bundledImage = isset($payload['bundled_image']) && is_string($payload['bundled_image'])
            ? 'bundled:'.$payload['bundled_image']
            : null;

        $translations = [
            $fallbackLanguage => $this->buildTranslationEntryFromPayload($payload),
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
                'extra_examples' => $payload['extra_examples'] ?? [],
                'synonyms_fr' => $payload['synonyms_fr'] ?? [],
                'synonyms_en' => $fallbackLanguage === 'en' ? ($payload['synonyms_en'] ?? []) : [],
                'trap_fr' => $payload['trap_fr'] ?? null,
                'trap_en' => $fallbackLanguage === 'en' ? ($payload['trap_en'] ?? null) : null,
                'usage_note_fr' => $payload['usage_note_fr'],
                'usage_note_en' => $fallbackLanguage === 'en' ? ($payload['usage_note_en'] ?? null) : null,
                'visual_prompt' => $payload['visual_prompt'] ?? null,
                'image_path' => $bundledImage,
                'mini_drill' => $payload['mini_drill'] ?? [],
                'translations' => $translations,
                'source' => $source,
            ],
        );

        if ($word->image_path === null && $source === 'ai') {
            $this->workflows->generateDailyWordImage($word->id);
        }

        return $word;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function buildTranslationEntryFromPayload(array $payload): array
    {
        return [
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
        ];
    }

    private function calculateStreak(User $user, CarbonImmutable $today, string $language): int
    {
        return $this->streakOn(array_flip($this->practiceDates($user, $language, 90)), $today);
    }

    /**
     * Most recent distinct days on which the user answered at least one exercise in the language.
     *
     * @return list<string>
     */
    private function practiceDates(User $user, string $language, int $limit, ?CarbonImmutable $upTo = null): array
    {
        return ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->whereHas('exercise', fn ($q) => $q->where('language', $language))
            ->when($upTo !== null, fn ($q) => $q->whereDate('attempt_date', '<=', $upTo->toDateString()))
            ->select('attempt_date')
            ->distinct()
            ->orderByDesc('attempt_date')
            ->limit($limit)
            ->pluck('attempt_date')
            ->map(fn (mixed $d): string => $d instanceof CarbonInterface ? $d->toDateString() : (string) $d)
            ->values()
            ->all();
    }

    /**
     * Streak as the Today screen shows it on the given day: consecutive practice days ending
     * on that day, or on the day before when that day has no practice yet.
     *
     * @param  array<string, int>  $dateSet
     */
    private function streakOn(array $dateSet, CarbonImmutable $day): int
    {
        if ($dateSet === []) {
            return 0;
        }

        $cursor = isset($dateSet[$day->toDateString()])
            ? $day
            : $day->subDay();

        $streak = 0;

        while (isset($dateSet[$cursor->toDateString()])) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }
}
