<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property CarbonInterface $word_date
 * @property string $word
 * @property string $part_of_speech
 * @property string $level
 * @property string $definition_fr
 * @property string $example_sentence_fr
 * @property string $usage_note_fr
 * @property string $source
 */
class DailyWord extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'word_date',
        'word',
        'part_of_speech',
        'level',
        'definition_fr',
        'example_sentence_fr',
        'usage_note_fr',
        'source',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'word_date' => 'immutable_date',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeForDate(Builder $query, CarbonInterface|string $date): void
    {
        $iso = $date instanceof CarbonInterface ? $date->toDateString() : $date;
        $query->whereDate('word_date', $iso);
    }
}
