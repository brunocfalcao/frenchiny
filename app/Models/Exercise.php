<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $language
 * @property string $sentence_with_blank
 * @property string $full_sentence
 * @property ?string $sentence_en
 * @property string $missing_word
 * @property list<string> $options
 * @property ?string $verb_infinitive
 * @property string $category
 * @property string $difficulty
 * @property string $explanation_fr
 * @property ?array<string, array{sentence?: ?string, explanation?: ?string}> $translations
 * @property string $content_hash
 * @property string $source
 */
class Exercise extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'language',
        'sentence_with_blank',
        'full_sentence',
        'sentence_en',
        'missing_word',
        'options',
        'verb_infinitive',
        'category',
        'difficulty',
        'explanation_fr',
        'translations',
        'content_hash',
        'source',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'translations' => 'array',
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
    public function scopeForLanguage(Builder $query, string $language): void
    {
        $query->where('language', $language);
    }

    /** @param Builder<self> $query */
    public function scopeUnseenBy(Builder $query, User $user): void
    {
        $query->whereDoesntHave('reviews', fn (Builder $reviewQuery) => $reviewQuery->where('user_id', $user->id));
    }

    /**
     * Resolves cached translation for a given fallback language.
     *
     * @return ?array{sentence: ?string, explanation: ?string}
     */
    public function translationFor(string $fallbackLang): ?array
    {
        $map = is_array($this->translations) ? $this->translations : [];
        if (isset($map[$fallbackLang]) && is_array($map[$fallbackLang])) {
            return [
                'sentence' => isset($map[$fallbackLang]['sentence']) && is_string($map[$fallbackLang]['sentence']) ? $map[$fallbackLang]['sentence'] : null,
                'explanation' => isset($map[$fallbackLang]['explanation']) && is_string($map[$fallbackLang]['explanation']) ? $map[$fallbackLang]['explanation'] : null,
            ];
        }

        if ($fallbackLang === 'en' && $this->sentence_en !== null) {
            return [
                'sentence' => $this->sentence_en,
                'explanation' => null,
            ];
        }

        return null;
    }
}
