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
 * @property string $language
 * @property string $query_word
 * @property string $normalized_word
 * @property string $status
 * @property ?string $canonical_word
 * @property ?string $part_of_speech
 * @property ?string $meaning
 * @property ?list<array{tense_key: string, tense_label: string, examples: list<array{scenario: string, sentence: string, translation?: ?string}>}> $sentences
 * @property ?array<string, array<string, mixed>> $translations
 * @property string $source
 * @property ?string $error_message
 * @property ?CarbonInterface $generated_at
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class WordLookup extends Model
{
    public const string STATUS_GENERATING = 'generating';

    public const string STATUS_READY = 'ready';

    public const string STATUS_FAILED = 'failed';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'language',
        'query_word',
        'normalized_word',
        'status',
        'canonical_word',
        'part_of_speech',
        'meaning',
        'sentences',
        'translations',
        'source',
        'error_message',
        'generated_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sentences' => 'array',
            'translations' => 'array',
            'generated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<self> $query */
    public function scopeForUserAndLanguage(Builder $query, User $user, string $language): void
    {
        $query->where('user_id', $user->id)->where('language', $language);
    }

    public static function normalizeWord(string $word): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($word));

        return mb_strtolower(is_string($collapsed) ? $collapsed : trim($word), 'UTF-8');
    }

    /**
     * @return ?array<string, mixed>
     */
    public function translationFor(string $fallbackLang): ?array
    {
        $map = is_array($this->translations) ? $this->translations : [];
        if (isset($map[$fallbackLang]) && is_array($map[$fallbackLang])) {
            return $map[$fallbackLang];
        }

        return null;
    }

    public function sentenceTextAt(string $tenseKey, int $index, ?string $lang = null): ?string
    {
        $groups = is_array($this->sentences) ? $this->sentences : [];
        $targetLang = $this->language ?: 'fr';

        if ($lang !== null && $lang !== $targetLang) {
            $translated = $this->translationFor($lang);
            $tenseMap = is_array($translated['sentences'] ?? null) ? $translated['sentences'] : [];
            $translatedList = $tenseMap[$tenseKey] ?? null;
            if (is_array($translatedList) && isset($translatedList[$index]) && is_array($translatedList[$index])) {
                $text = $translatedList[$index]['translation'] ?? null;
                if (is_string($text) && trim($text) !== '') {
                    return trim($text);
                }
            }
        }

        foreach ($groups as $group) {
            if (! is_array($group) || ($group['tense_key'] ?? null) !== $tenseKey) {
                continue;
            }
            $examples = is_array($group['examples'] ?? null) ? $group['examples'] : [];
            $item = $examples[$index] ?? null;
            if (is_array($item) && is_string($item['sentence'] ?? null) && trim($item['sentence']) !== '') {
                return trim($item['sentence']);
            }
        }

        return null;
    }
}
