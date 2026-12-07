<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $language
 * @property CarbonInterface $word_date
 * @property string $word
 * @property ?string $word_en
 * @property string $part_of_speech
 * @property ?string $part_of_speech_en
 * @property string $level
 * @property string $definition_fr
 * @property ?string $definition_en
 * @property string $example_sentence_fr
 * @property ?string $example_en
 * @property ?list<array{fr: string, en: string}> $extra_examples
 * @property ?list<string> $synonyms_fr
 * @property ?list<string> $synonyms_en
 * @property ?string $trap_fr
 * @property ?string $trap_en
 * @property string $usage_note_fr
 * @property ?string $usage_note_en
 * @property ?string $visual_prompt
 * @property ?string $image_path
 * @property ?list<array{sentence_with_blank: string, full_sentence: string, sentence_en: ?string, missing_word: string, options: list<string>, explanation_fr: string, explanation_en?: ?string}> $mini_drill
 * @property ?array<string, array<string, mixed>> $translations
 * @property string $source
 */
class DailyWord extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'language',
        'word_date',
        'word',
        'word_en',
        'part_of_speech',
        'part_of_speech_en',
        'level',
        'definition_fr',
        'definition_en',
        'example_sentence_fr',
        'example_en',
        'extra_examples',
        'synonyms_fr',
        'synonyms_en',
        'trap_fr',
        'trap_en',
        'usage_note_fr',
        'usage_note_en',
        'visual_prompt',
        'image_path',
        'mini_drill',
        'translations',
        'source',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'word_date' => 'immutable_date',
            'extra_examples' => 'array',
            'synonyms_fr' => 'array',
            'synonyms_en' => 'array',
            'mini_drill' => 'array',
            'translations' => 'array',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeForLanguage(Builder $query, string $language): void
    {
        $query->where('language', $language);
    }

    /** @param Builder<self> $query */
    public function scopeForDate(Builder $query, CarbonInterface|string $date): void
    {
        $iso = $date instanceof CarbonInterface ? $date->toDateString() : $date;
        $query->whereDate('word_date', $iso);
    }

    /**
     * Resolves cached translation payload for a given fallback language.
     *
     * @return ?array<string, mixed>
     */
    public function translationFor(string $fallbackLang): ?array
    {
        $map = is_array($this->translations) ? $this->translations : [];
        if (isset($map[$fallbackLang]) && is_array($map[$fallbackLang])) {
            return $map[$fallbackLang];
        }

        if ($fallbackLang === 'en' && ($this->word_en !== null || $this->example_en !== null || $this->definition_en !== null)) {
            return [
                'word' => $this->word_en,
                'part_of_speech' => $this->part_of_speech_en,
                'definition' => $this->definition_en,
                'example' => $this->example_en,
                'extra_examples' => array_map(
                    fn (array $ex): string => (string) ($ex['en'] ?? ''),
                    is_array($this->extra_examples) ? $this->extra_examples : [],
                ),
                'synonyms' => is_array($this->synonyms_en) ? $this->synonyms_en : [],
                'trap' => $this->trap_en,
                'usage_note' => $this->usage_note_en,
                'mini_drill' => array_map(
                    fn (array $d): array => [
                        'sentence' => $d['sentence_en'] ?? null,
                        'explanation' => $d['explanation_en'] ?? null,
                    ],
                    is_array($this->mini_drill) ? $this->mini_drill : [],
                ),
            ];
        }

        return null;
    }
}
