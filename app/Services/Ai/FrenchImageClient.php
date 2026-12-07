<?php

declare(strict_types=1);

namespace App\Services\Ai;

interface FrenchImageClient
{
    public function isConfigured(): bool;

    /**
     * Generates a PNG editorial illustration for a Daily Word prompt.
     */
    public function generateIllustration(string $scenePrompt): string;
}
