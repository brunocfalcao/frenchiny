<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Models\DailyWord;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\ExerciseReview;
use App\Models\User;
use App\Services\Ai\FallbackFrenchDeck;
use App\Services\Workflows\FrenchinyWorkflows;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DailyLearningService
{
    public function __construct(
        private readonly FrenchinyWorkflows $workflows,
    ) {}

    public function ensureStarterContent(): void
    {
        $needsSeed = Exercise::query()->count() === 0
            || Exercise::query()->where('source', 'seed')->whereNull('sentence_en')->exists();

        if ($needsSeed) {
            foreach (FallbackFrenchDeck::exercises() as $item) {
                $hash = Exercise::hashFor($item['sentence_with_blank'], $item['missing_word']);
                $existing = Exercise::query()->where('content_hash', $hash)->first();

                if ($existing !== null) {
                    if ($existing->sentence_en === null) {
                        $existing->update(['sentence_en' => $item['sentence_en']]);
                    }

                    continue;
                }

                $options = $item['options'];
                shuffle($options);

                Exercise::query()->create([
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
                    'source' => 'seed',
                ]);
            }
        }
    }

    public function resolveTodayWord(): DailyWord
    {
        $today = CarbonImmutable::today();
        $isoDate = $today->toDateString();

        $word = DailyWord::query()->forDate($isoDate)->first();

        if ($word === null) {
            // Ensure an immediate word exists while Scarlett pre-generates tomorrow's word.
            $deck = FallbackFrenchDeck::dailyWords();
            $index = abs(crc32($isoDate)) % count($deck);
            $payload = $deck[$index];

            $word = DailyWord::query()->firstOrCreate(
                ['word_date' => $isoDate],
                [
                    'word' => $payload['word'],
                    'part_of_speech' => $payload['part_of_speech'],
                    'level' => $payload['level'],
                    'definition_fr' => $payload['definition_fr'],
                    'example_sentence_fr' => $payload['example_sentence_fr'],
                    'usage_note_fr' => $payload['usage_note_fr'],
                    'source' => 'seed',
                ],
            );
        }

        // Pre-generate tomorrow's Daily Word via Scarlett if not ready yet.
        $tomorrow = $today->addDay()->toDateString();
        if (! DailyWord::query()->forDate($tomorrow)->exists()) {
            $this->workflows->ensureDailyWord($tomorrow);
        }

        return $word;
    }

    /**
     * Returns exercises for the user: due missed reviews first, then unseen sentences,
     * then earliest scheduled reviews if the pool is small.
     *
     * @param  list<int>  $excludeIds
     * @return Collection<int, Exercise>
     */
    public function pickExercisesFor(User $user, int $limit, array $excludeIds = [], bool $mistakesOnly = false): Collection
    {
        $this->ensureStarterContent();

        $selected = collect();

        $dueReviews = ExerciseReview::query()
            ->with('exercise')
            ->where('user_id', $user->id)
            ->when($mistakesOnly, fn ($q) => $q->needsAttention(), fn ($q) => $q->due())
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('exercise_id', $excludeIds))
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
            ->unseenBy($user)
            ->when($takenIds !== [], fn ($q) => $q->whereNotIn('id', $takenIds))
            ->inRandomOrder()
            ->limit($remaining)
            ->get();

        $selected = $selected->concat($unseen);

        // If unseen pool is getting low, ask Scarlett to generate more in the background.
        $unseenCount = Exercise::query()->unseenBy($user)->count();
        if ($unseenCount < (int) config('frenchiny.min_unseen_pool', 12)) {
            $this->workflows->generateExerciseBatch((int) config('frenchiny.generation_batch_size', 8));
        }

        if ($selected->count() < $limit) {
            $takenIds = array_merge($excludeIds, $selected->pluck('id')->all());
            $fallback = Exercise::query()
                ->when($takenIds !== [], fn ($q) => $q->whereNotIn('id', $takenIds))
                ->inRandomOrder()
                ->limit($limit - $selected->count())
                ->get();

            $selected = $selected->concat($fallback);
        }

        return $selected->take($limit)->values();
    }

    /**
     * @return array{daily_goal: int, daily_completed: int, daily_correct: int, daily_done: bool, streak_days: int, missed_due_count: int, total_mastered: int, is_generating: bool}
     */
    public function statsFor(User $user): array
    {
        $today = CarbonImmutable::today();
        $goal = (int) config('frenchiny.daily_goal', 6);

        $todayAttempts = ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->whereDate('attempt_date', $today->toDateString())
            ->get(['is_correct']);

        $dailyCompleted = $todayAttempts->count();
        $dailyCorrect = $todayAttempts->where('is_correct', true)->count();

        $missedDueCount = ExerciseReview::query()
            ->where('user_id', $user->id)
            ->needsAttention()
            ->count();

        $totalMastered = ExerciseReview::query()
            ->where('user_id', $user->id)
            ->where('mastery_level', '>=', 2)
            ->count();

        return [
            'daily_goal' => $goal,
            'daily_completed' => $dailyCompleted,
            'daily_correct' => $dailyCorrect,
            'daily_done' => $dailyCompleted >= $goal,
            'streak_days' => $this->calculateStreak($user, $today),
            'missed_due_count' => $missedDueCount,
            'total_mastered' => $totalMastered,
            'is_generating' => $this->workflows->isGeneratingExercises(),
        ];
    }

    private function calculateStreak(User $user, CarbonImmutable $today): int
    {
        $dates = ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->select('attempt_date')
            ->distinct()
            ->orderByDesc('attempt_date')
            ->limit(90)
            ->pluck('attempt_date')
            ->map(fn (mixed $d): string => $d instanceof CarbonInterface ? $d->toDateString() : (string) $d)
            ->all();

        if ($dates === []) {
            return 0;
        }

        $cursor = in_array($today->toDateString(), $dates, true)
            ? $today
            : $today->subDay();

        $dateSet = array_flip($dates);
        $streak = 0;

        while (isset($dateSet[$cursor->toDateString()])) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }
}
