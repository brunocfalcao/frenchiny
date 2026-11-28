<?php

declare(strict_types=1);

namespace App\Services\Ai;

interface FrenchSpeechClient
{
    public function isConfigured(): bool;

    /**
     * Synthesizes spoken MP3 audio bytes for the given sentence.
     */
    public function synthesize(string $text, string $language = 'fr'): string;
}
