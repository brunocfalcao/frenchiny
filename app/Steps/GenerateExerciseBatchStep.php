<?php

declare(strict_types=1);

namespace App\Steps;

use App\Models\Exercise;
use App\Services\Ai\FallbackFrenchDeck;
use App\Services\Ai\FrenchAiClient;
use Scarlett\Execution\Context;

class GenerateExerciseBatchStep extends BaseFrenchinyStep
{
    /** @return array<string, mixed> */
    public function handle(Context $context, int $count = 8, ?string $focusTopic = null): array
    {
        $count = max(1, min(15, $count));
        $focusTopic = $focusTopic !== null ? trim($focusTopic) : null;

        $ai = app(FrenchAiClient::class);
        $recentSentences = Exercise::query()
            ->latest('id')
            ->limit(25)
            ->pluck('sentence_with_blank')
            ->all();

        if ($ai->isConfigured()) {
            $items = $ai->generateExerciseBatch($count, $focusTopic, $recentSentences);
            $source = 'ai';
        } else {
            $items = FallbackFrenchDeck::exercises();
            $source = 'seed';
        }

        $created = 0;
        foreach ($items as $item) {
            $hash = Exercise::hashFor($item['sentence_with_blank'], $item['missing_word']);
            $options = $item['options'];
            shuffle($options);

            $record = Exercise::query()->firstOrCreate(
                ['content_hash' => $hash],
                [
                    'sentence_with_blank' => $item['sentence_with_blank'],
                    'full_sentence' => $item['full_sentence'],
                    'sentence_en' => $item['sentence_en'],
                    'missing_word' => $item['missing_word'],
                    'options' => array_values($options),
                    'verb_infinitive' => $item['verb_infinitive'],
                    'category' => $item['category'],
                    'difficulty' => $item['difficulty'],
                    'explanation_fr' => $item['explanation_fr'],
                    'source' => $source,
                ],
            );

            if ($record->wasRecentlyCreated) {
                $created++;
            }
        }

        return ['created' => $created, 'source' => $source];
    }
}
