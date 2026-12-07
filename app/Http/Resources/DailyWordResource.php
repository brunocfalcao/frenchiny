<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\DailyWord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DailyWord */
class DailyWordResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ?User $user */
        $user = $request->user();
        $fallbackLang = $user?->fallbackLanguage() ?? 'en';
        $translated = $this->translationFor($fallbackLang);

        $rawExtras = is_array($this->extra_examples) ? $this->extra_examples : [];
        $translatedExtras = is_array($translated['extra_examples'] ?? null) ? $translated['extra_examples'] : [];
        $resolvedExtras = [];
        foreach ($rawExtras as $idx => $ex) {
            $enOrFallback = isset($translatedExtras[$idx]) && is_string($translatedExtras[$idx]) && trim($translatedExtras[$idx]) !== ''
                ? trim($translatedExtras[$idx])
                : ($fallbackLang === 'en' ? (string) ($ex['en'] ?? '') : '');
            $resolvedExtras[] = [
                'fr' => (string) ($ex['fr'] ?? ''),
                'en' => $enOrFallback,
            ];
        }

        $rawDrill = is_array($this->mini_drill) ? $this->mini_drill : [];
        $translatedDrill = is_array($translated['mini_drill'] ?? null) ? $translated['mini_drill'] : [];
        $resolvedDrill = [];
        foreach ($rawDrill as $idx => $item) {
            $tItem = is_array($translatedDrill[$idx] ?? null) ? $translatedDrill[$idx] : [];
            $sentenceFallback = isset($tItem['sentence']) && is_string($tItem['sentence']) && trim($tItem['sentence']) !== ''
                ? trim($tItem['sentence'])
                : ($fallbackLang === 'en' ? ($item['sentence_en'] ?? null) : null);
            $explanationFallback = isset($tItem['explanation']) && is_string($tItem['explanation']) && trim($tItem['explanation']) !== ''
                ? trim($tItem['explanation'])
                : ($fallbackLang === 'en' ? ($item['explanation_en'] ?? null) : null);

            $resolvedDrill[] = [
                ...$item,
                'sentence_en' => $sentenceFallback,
                'explanation_en' => $explanationFallback,
            ];
        }

        $wordFallback = is_string($translated['word'] ?? null) ? $translated['word'] : ($fallbackLang === 'en' ? $this->word_en : null);
        $posFallback = is_string($translated['part_of_speech'] ?? null) ? $translated['part_of_speech'] : ($fallbackLang === 'en' ? $this->part_of_speech_en : null);
        $defFallback = is_string($translated['definition'] ?? null) ? $translated['definition'] : ($fallbackLang === 'en' ? $this->definition_en : null);
        $exampleFallback = is_string($translated['example'] ?? null) ? $translated['example'] : ($fallbackLang === 'en' ? $this->example_en : null);
        $synonymsFallback = is_array($translated['synonyms'] ?? null) && $translated['synonyms'] !== []
            ? array_values($translated['synonyms'])
            : ($fallbackLang === 'en' ? ($this->synonyms_en ?? []) : []);
        $trapFallback = is_string($translated['trap'] ?? null) ? $translated['trap'] : ($fallbackLang === 'en' ? $this->trap_en : null);
        $noteFallback = is_string($translated['usage_note'] ?? null) ? $translated['usage_note'] : ($fallbackLang === 'en' ? $this->usage_note_en : null);

        return [
            'id' => $this->id,
            'language' => $this->language ?: 'fr',
            'fallback_language' => $fallbackLang,
            'has_fallback_translation' => $translated !== null,
            'word_date' => $this->word_date->toDateString(),
            'word' => $this->word,
            'word_en' => $wordFallback,
            'part_of_speech' => $this->part_of_speech,
            'part_of_speech_en' => $posFallback,
            'level' => $this->level,
            'definition_fr' => $this->definition_fr,
            'definition_en' => $defFallback,
            'example_sentence_fr' => $this->example_sentence_fr,
            'example_en' => $exampleFallback,
            'extra_examples' => $resolvedExtras,
            'synonyms_fr' => $this->synonyms_fr ?? [],
            'synonyms_en' => $synonymsFallback,
            'trap_fr' => $this->trap_fr,
            'trap_en' => $trapFallback,
            'usage_note_fr' => $this->usage_note_fr,
            'usage_note_en' => $noteFallback,
            'has_image' => $this->image_path !== null && $this->image_path !== '',
            'mini_drill' => $resolvedDrill,
            'source' => $this->source,
        ];
    }
}
