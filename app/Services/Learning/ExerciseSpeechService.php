<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Models\Exercise;
use App\Services\Ai\FrenchSpeechClient;
use Illuminate\Support\Facades\Storage;

class ExerciseSpeechService
{
    public function __construct(
        private readonly FrenchSpeechClient $speech,
    ) {}

    public function audioFor(Exercise $exercise, string $mode = 'full', string $lang = 'fr'): string
    {
        $language = $lang === 'en' && $exercise->sentence_en !== null ? 'en' : 'fr';

        if ($language === 'en') {
            $text = (string) $exercise->sentence_en;
        } elseif ($mode === 'blank') {
            $text = str_replace('___', ' … ', $exercise->sentence_with_blank);
        } else {
            $text = $exercise->full_sentence;
        }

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
