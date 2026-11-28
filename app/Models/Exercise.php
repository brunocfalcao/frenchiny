<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $sentence_with_blank
 * @property string $full_sentence
 * @property ?string $sentence_en
 * @property string $missing_word
 * @property list<string> $options
 * @property ?string $verb_infinitive
 * @property string $category
 * @property string $difficulty
 * @property string $explanation_fr
 * @property string $content_hash
 * @property string $source
 */
class Exercise extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'sentence_with_blank',
        'full_sentence',
        'sentence_en',
        'missing_word',
        'options',
        'verb_infinitive',
        'category',
        'difficulty',
        'explanation_fr',
        'content_hash',
        'source',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }

    public static function hashFor(string $sentenceWithBlank, string $missingWord): string
    {
        $normalized = mb_strtolower(trim($sentenceWithBlank).'|'.trim($missingWord));

        return hash('sha256', $normalized);
    }

    /** @return HasMany<ExerciseReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ExerciseReview::class);
    }

    /** @param Builder<self> $query */
    public function scopeUnseenBy(Builder $query, User $user): void
    {
        $query->whereDoesntHave('reviews', fn (Builder $reviewQuery) => $reviewQuery->where('user_id', $user->id));
    }
}
