<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Models\WordLookup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WordLookup
 */
class WordLookupResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ?User $user */
        $user = $request->user();
        $fallback = $user !== null ? $user->fallbackLanguage() : 'en';
        $tr = $this->translationFor($fallback);
        $trSentences = is_array($tr['sentences'] ?? null) ? $tr['sentences'] : [];

        $groups = [];
        foreach (is_array($this->sentences) ? $this->sentences : [] as $group) {
            if (! is_array($group)) {
                continue;
            }
            $tenseKey = (string) ($group['tense_key'] ?? '');
            $tenseLabel = (string) ($group['tense_label'] ?? $tenseKey);
            $trGroup = is_array($trSentences[$tenseKey] ?? null) ? $trSentences[$tenseKey] : [];

            $examples = [];
            foreach (is_array($group['examples'] ?? null) ? $group['examples'] : [] as $idx => $ex) {
                if (! is_array($ex)) {
                    continue;
                }
                $trItem = is_array($trGroup[$idx] ?? null) ? $trGroup[$idx] : [];
                $examples[] = [
                    'scenario' => (string) ($ex['scenario'] ?? ''),
                    'scenario_translation' => is_string($trItem['scenario'] ?? null) && $trItem['scenario'] !== ''
                        ? $trItem['scenario']
                        : null,
                    'sentence' => (string) ($ex['sentence'] ?? ''),
                    'translation' => is_string($trItem['translation'] ?? null) && $trItem['translation'] !== ''
                        ? $trItem['translation']
                        : null,
                ];
            }

            $groups[] = [
                'tense_key' => $tenseKey,
                'tense_label' => $tenseLabel,
                'examples' => $examples,
            ];
        }

        return [
            'id' => $this->id,
            'language' => $this->language ?: 'fr',
            'fallback_language' => $fallback,
            'has_fallback_translation' => $tr !== null,
            'query_word' => $this->query_word,
            'status' => $this->status,
            'canonical_word' => $this->canonical_word ?: $this->query_word,
            'word_translation' => is_string($tr['word'] ?? null) ? $tr['word'] : null,
            'part_of_speech' => $this->part_of_speech,
            'part_of_speech_translation' => is_string($tr['part_of_speech'] ?? null) ? $tr['part_of_speech'] : null,
            'meaning' => $this->meaning,
            'meaning_translation' => is_string($tr['meaning'] ?? null) ? $tr['meaning'] : null,
            'sentences' => $groups,
            'source' => $this->source,
            'error_message' => $this->error_message,
            'generated_at' => $this->generated_at?->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
