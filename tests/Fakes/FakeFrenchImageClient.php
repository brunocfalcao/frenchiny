<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Services\Ai\FrenchImageClient;

final class FakeFrenchImageClient implements FrenchImageClient
{
    public int $calls = 0;

    public ?string $lastPrompt = null;

    public function __construct(private readonly bool $configured = true) {}

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function generateIllustration(string $prompt): string
    {
        $this->calls++;
        $this->lastPrompt = $prompt;

        return "\x89PNG\r\n\x1a\nFAKE-PNG-BYTES";
    }
}
