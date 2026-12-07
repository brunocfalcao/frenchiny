<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\DailyWord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One day of the Today screen history: the stored Daily Word (never a placeholder) and that day's practice.
 *
 * @property array{date: string, is_today: bool, daily_word: ?DailyWord, word_status: string, attempts: int, correct: int, goal: int, goal_met: bool, practiced: bool, streak_days: int} $resource
 */
class DailyHistoryDayResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $day = $this->resource;
        $word = $day['daily_word'];

        return [
            'date' => $day['date'],
            'is_today' => $day['is_today'],
            'daily_word' => $word !== null ? (new DailyWordResource($word))->resolve($request) : null,
            'word_status' => $day['word_status'],
            'attempts' => $day['attempts'],
            'correct' => $day['correct'],
            'goal' => $day['goal'],
            'goal_met' => $day['goal_met'],
            'practiced' => $day['practiced'],
            'streak_days' => $day['streak_days'],
        ];
    }
}
