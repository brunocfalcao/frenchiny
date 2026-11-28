<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\DailyWord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DailyWord */
class DailyWordResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'word_date' => $this->word_date->toDateString(),
            'word' => $this->word,
            'part_of_speech' => $this->part_of_speech,
            'level' => $this->level,
            'definition_fr' => $this->definition_fr,
            'example_sentence_fr' => $this->example_sentence_fr,
            'usage_note_fr' => $this->usage_note_fr,
            'source' => $this->source,
        ];
    }
}
