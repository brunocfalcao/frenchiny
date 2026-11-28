<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Exercise;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Exercise */
class ExerciseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sentence_with_blank' => $this->sentence_with_blank,
            'full_sentence' => $this->full_sentence,
            'sentence_en' => $this->sentence_en,
            'missing_word' => $this->missing_word,
            'explanation_fr' => $this->explanation_fr,
            'options' => $this->options,
            'verb_infinitive' => $this->verb_infinitive,
            'category' => $this->category,
            'difficulty' => $this->difficulty,
            'source' => $this->source,
        ];
    }
}
