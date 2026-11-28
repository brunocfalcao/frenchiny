<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $exercise_id
 * @property int $mastery_level
 * @property int $times_seen
 * @property int $times_correct
 * @property int $times_missed
 * @property ?string $last_result
 * @property ?string $last_chosen_option
 * @property ?CarbonInterface $last_answered_at
 * @property ?CarbonInterface $next_review_at
 */
class ExerciseReview extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'exercise_id',
        'mastery_level',
        'times_seen',
        'times_correct',
        'times_missed',
        'last_result',
        'last_chosen_option',
        'last_answered_at',
        'next_review_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mastery_level' => 'integer',
            'times_seen' => 'integer',
            'times_correct' => 'integer',
            'times_missed' => 'integer',
            'last_answered_at' => 'immutable_datetime',
            'next_review_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Exercise, $this> */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /** @param Builder<self> $query */
    public function scopeDue(Builder $query): void
    {
        $query->whereNotNull('next_review_at')
            ->where('next_review_at', '<=', now());
    }

    /** @param Builder<self> $query */
    public function scopeNeedsAttention(Builder $query): void
    {
        $query->where(function (Builder $q): void {
            $q->where('last_result', 'wrong')
                ->orWhere(function (Builder $sub): void {
                    $sub->where('times_missed', '>', 0)->where('mastery_level', '<=', 1);
                });
        });
    }
}
