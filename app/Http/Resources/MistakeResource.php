<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ExerciseReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExerciseReview */
class MistakeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $exercise = $this->exercise;

        return [
            'exercise_id' => $this->exercise_id,
            'sentence_with_blank' => $exercise?->sentence_with_blank,
            'full_sentence' => $exercise?->full_sentence,
            'missing_word' => $exercise?->missing_word,
            'verb_infinitive' => $exercise?->verb_infinitive,
            'category' => $exercise?->category,
            'difficulty' => $exercise?->difficulty,
            'explanation_fr' => $exercise?->explanation_fr,
            'times_missed' => $this->times_missed,
            'last_chosen_option' => $this->last_chosen_option,
            'last_answered_at' => $this->last_answered_at?->toIso8601String(),
        ];
    }
}
