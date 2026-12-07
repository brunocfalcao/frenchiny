<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Models\DailyWord;
use App\Models\Exercise;
use App\Models\WordLookup;
use App\Services\Ai\FrenchSpeechClient;
use Illuminate\Support\Facades\Storage;

class ExerciseSpeechService
{
    public function __construct(
        private readonly FrenchSpeechClient $speech,
    ) {}

    public function audioFor(Exercise $exercise, string $mode = 'full', ?string $lang = null): string
    {
        $targetLang = $exercise->language ?: 'fr';
        $requestedLang = $lang !== null && LanguageCatalog::isSupported($lang) ? strtolower(trim($lang)) : $targetLang;

        if ($requestedLang !== $targetLang) {
            $translated = $exercise->translationFor($requestedLang);
            $fallbackSentence = $translated['sentence'] ?? ($requestedLang === 'en' ? $exercise->sentence_en : null);
            if (is_string($fallbackSentence) && trim($fallbackSentence) !== '') {
                return $this->synthesizeCached($fallbackSentence, $requestedLang);
            }
        }

        $text = $mode === 'blank'
            ? str_replace('___', ' … ', $exercise->sentence_with_blank)
            : $exercise->full_sentence;

        return $this->synthesizeCached($text, $targetLang);
    }

    public function audioForDailyWord(DailyWord $word, string $part = 'example', ?string $lang = null): string
    {
        $targetLang = $word->language ?: 'fr';
        $requestedLang = $lang !== null && LanguageCatalog::isSupported($lang) ? strtolower(trim($lang)) : $targetLang;

        if ($requestedLang !== $targetLang) {
            $translated = $word->translationFor($requestedLang);
            $fallbackWord = is_string($translated['word'] ?? null) ? trim($translated['word']) : '';
            $fallbackExample = is_string($translated['example'] ?? null) ? trim($translated['example']) : '';
            if ($fallbackExample !== '' || $fallbackWord !== '') {
                $text = $fallbackWord !== '' && $fallbackExample !== ''
                    ? "{$fallbackWord}. {$fallbackExample}"
                    : ($fallbackExample !== '' ? $fallbackExample : $fallbackWord);

                return $this->synthesizeCached($text, $requestedLang);
            }
        }

        $text = $part === 'word'
            ? $word->word
            : "{$word->word}. {$word->example_sentence_fr}";

        return $this->synthesizeCached($text, $targetLang);
    }

    public function audioForWordLookup(
        WordLookup $lookup,
        ?string $tenseKey = null,
        ?int $index = null,
        ?string $lang = null,
    ): string {
        $targetLang = $lookup->language ?: 'fr';
        $requestedLang = $lang !== null && LanguageCatalog::isSupported($lang) ? strtolower(trim($lang)) : $targetLang;

        if ($tenseKey !== null && $tenseKey !== '' && $index !== null && $index >= 0) {
            $sentence = $lookup->sentenceTextAt($tenseKey, $index, $requestedLang);
            if ($sentence !== null && $sentence !== '') {
                return $this->synthesizeCached($sentence, $requestedLang);
            }
        }

        if ($requestedLang !== $targetLang) {
            $translated = $lookup->translationFor($requestedLang);
            $fallbackWord = is_string($translated['word'] ?? null) ? trim($translated['word']) : '';
            if ($fallbackWord !== '') {
                return $this->synthesizeCached($fallbackWord, $requestedLang);
            }
        }

        $wordText = is_string($lookup->canonical_word) && trim($lookup->canonical_word) !== ''
            ? trim($lookup->canonical_word)
            : $lookup->query_word;

        return $this->synthesizeCached($wordText, $targetLang);
    }

    private function synthesizeCached(string $text, string $language): string
    {
        $provider = (string) config('frenchiny.tts.provider', 'elevenlabs');
        $model = $provider === 'openai'
            ? (string) config('frenchiny.tts.model', 'gpt-4o-mini-tts')
            : (string) config('frenchiny.tts.elevenlabs_model_id', 'eleven_multilingual_v2');
        $voice = $provider === 'openai'
            ? (string) config('frenchiny.tts.voice', 'coral')
            : (string) config('frenchiny.tts.elevenlabs_voice_id', 'EXAVITQu4vr4xnSDxMaL');
        $hash = hash('sha256', "{$provider}|{$model}|{$voice}|{$language}|{$text}");
        $path = "tts/{$hash}.mp3";

        $disk = Storage::disk('local');
        if ($disk->exists($path)) {
            $cached = $disk->get($path);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $bytes = $this->speech->synthesize($text, $language);
        $disk->put($path, $bytes);

        return $bytes;
    }
}
