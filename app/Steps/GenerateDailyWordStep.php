<?php

declare(strict_types=1);

namespace App\Steps;

use App\Models\DailyWord;
use App\Services\Ai\FallbackFrenchDeck;
use App\Services\Ai\FrenchAiClient;
use Carbon\CarbonImmutable;
use Scarlett\Execution\Context;

class GenerateDailyWordStep extends BaseFrenchinyStep
{
    /** @return array<string, mixed> */
    public function handle(Context $context, string $wordDate): array
    {
        $isoDate = $wordDate !== '' ? $wordDate : CarbonImmutable::today()->toDateString();

        $existing = DailyWord::query()->forDate($isoDate)->first();
        if ($existing !== null) {
            return ['daily_word_id' => $existing->id, 'source' => $existing->source, 'reused' => true];
        }

        $ai = app(FrenchAiClient::class);
        $recentWords = DailyWord::query()
            ->latest('word_date')
            ->limit(30)
            ->pluck('word')
            ->all();

        if ($ai->isConfigured()) {
            $payload = $ai->generateDailyWord($isoDate, $recentWords);
            $source = 'ai';
        } else {
            $deck = FallbackFrenchDeck::dailyWords();
            $index = abs(crc32($isoDate)) % count($deck);
            $payload = $deck[$index];
            $source = 'seed';
        }

        $word = DailyWord::query()->firstOrCreate(
            ['word_date' => $isoDate],
            [
                'word' => $payload['word'],
                'part_of_speech' => $payload['part_of_speech'],
                'level' => $payload['level'],
                'definition_fr' => $payload['definition_fr'],
                'example_sentence_fr' => $payload['example_sentence_fr'],
                'usage_note_fr' => $payload['usage_note_fr'],
                'source' => $source,
            ],
        );

        return ['daily_word_id' => $word->id, 'source' => $word->source, 'reused' => false];
    }
}
