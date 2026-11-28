<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Services\Ai\FrenchSpeechClient;

final class FakeFrenchSpeechClient implements FrenchSpeechClient
{
    public int $calls = 0;

    public string $lastText = '';

    public string $lastLanguage = '';

    public function isConfigured(): bool
    {
        return true;
    }

    public function synthesize(string $text, string $language = 'fr'): string
    {
        $this->calls++;
        $this->lastText = $text;
        $this->lastLanguage = $language;

        return 'ID3-FAKE-MP3-AUDIO-BYTES';
    }
}
