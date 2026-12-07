<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Exercise */
class ExerciseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ?User $user */
        $user = $request->user();
        $fallbackLang = $user?->fallbackLanguage() ?? 'en';
        $translated = $this->translationFor($fallbackLang);

        $sentenceFallback = $translated['sentence'] ?? ($fallbackLang === 'en' ? $this->sentence_en : null);
        $explanationFallback = $translated['explanation'] ?? null;

        return [
            'id' => $this->id,
            'language' => $this->language ?: 'fr',
            'fallback_language' => $fallbackLang,
            'has_fallback_translation' => $sentenceFallback !== null && trim($sentenceFallback) !== '',
            'sentence_with_blank' => $this->sentence_with_blank,
            'full_sentence' => $this->full_sentence,
            'sentence_en' => $sentenceFallback,
            'missing_word' => $this->missing_word,
            'explanation_fr' => $this->explanation_fr,
            'explanation_en' => $explanationFallback,
            'options' => $this->options,
            'verb_infinitive' => $this->verb_infinitive,
            'category' => $this->category,
            'difficulty' => $this->difficulty,
            'source' => $this->source,
        ];
    }
}
