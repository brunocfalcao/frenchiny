<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\ExerciseReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SpacedReviewService
{
    /** Intervals in hours per mastery level (after a correct answer). */
    private const array INTERVAL_HOURS = [
        1 => 12,
        2 => 24,
        3 => 72,
        4 => 168,
        5 => 336,
    ];

    /**
     * Records an attempt and updates spaced-repetition scheduling atomically.
     *
     * @return array{is_correct: bool, review: ExerciseReview}
     */
    public function recordAnswer(User $user, Exercise $exercise, string $chosenOption): array
    {
        $isCorrect = mb_strtolower(trim($chosenOption)) === mb_strtolower(trim($exercise->missing_word));
        $now = CarbonImmutable::now();

        $review = DB::transaction(function () use ($user, $exercise, $chosenOption, $isCorrect, $now): ExerciseReview {
            ExerciseAttempt::query()->create([
                'user_id' => $user->id,
                'exercise_id' => $exercise->id,
                'attempt_date' => $now->toDateString(),
                'chosen_option' => $chosenOption,
                'is_correct' => $isCorrect,
                'created_at' => $now,
            ]);

            $review = ExerciseReview::query()
                ->where('user_id', $user->id)
                ->where('exercise_id', $exercise->id)
                ->lockForUpdate()
                ->first();

            if ($review === null) {
                $review = new ExerciseReview([
                    'user_id' => $user->id,
                    'exercise_id' => $exercise->id,
                    'mastery_level' => 0,
                    'times_seen' => 0,
                    'times_correct' => 0,
                    'times_missed' => 0,
                ]);
            }

            $review->times_seen++;
            $review->last_chosen_option = $chosenOption;
            $review->last_answered_at = $now;

            if ($isCorrect) {
                $review->times_correct++;
                $review->last_result = 'correct';
                $review->mastery_level = min(5, $review->mastery_level + 1);
                $hours = self::INTERVAL_HOURS[$review->mastery_level] ?? 336;
                $review->next_review_at = $now->addHours($hours);
            } else {
                $review->times_missed++;
                $review->last_result = 'wrong';
                $review->mastery_level = 0;
                // Missed sentences come back quickly (5 minutes) so they reappear in review or next session.
                $review->next_review_at = $now->addMinutes(5);
            }

            $review->save();

            return $review;
        });

        return ['is_correct' => $isCorrect, 'review' => $review];
    }
}
