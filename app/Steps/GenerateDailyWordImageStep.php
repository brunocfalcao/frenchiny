<?php

declare(strict_types=1);

namespace App\Steps;

use App\Models\DailyWord;
use App\Services\Ai\FrenchImageClient;
use Illuminate\Support\Facades\Storage;
use Scarlett\Execution\Context;

class GenerateDailyWordImageStep extends BaseFrenchinyStep
{
    /** @return array<string, mixed> */
    public function handle(Context $context, int $dailyWordId): array
    {
        $word = DailyWord::query()->findOrFail($dailyWordId);
        if ($word->image_path !== null && $word->image_path !== '') {
            return ['daily_word_id' => $word->id, 'skipped' => true];
        }

        $images = app(FrenchImageClient::class);
        if (! $images->isConfigured()) {
            return ['daily_word_id' => $word->id, 'skipped' => true, 'reason' => 'not_configured'];
        }

        $prompt = $word->visual_prompt ?: "Real-life everyday French scene illustrating the expression '{$word->word}': {$word->example_sentence_fr}";
        $bytes = $images->generateIllustration($prompt);
        $path = "word-images/word-{$word->id}.png";

        Storage::disk('local')->put($path, $bytes);
        $word->update(['image_path' => $path]);

        return ['daily_word_id' => $word->id, 'image_path' => $path];
    }
}
