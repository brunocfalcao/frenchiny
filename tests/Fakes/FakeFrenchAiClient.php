<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Services\Ai\FrenchAiClient;

final class FakeFrenchAiClient implements FrenchAiClient
{
    public int $dailyWordCalls = 0;

    public int $exerciseBatchCalls = 0;

    public function __construct(private readonly bool $configured = true) {}

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function generateDailyWord(string $isoDate, array $recentWords = []): array
    {
        $this->dailyWordCalls++;

        return [
            'word' => 's’y retrouver',
            'part_of_speech' => 'verbe pronominal',
            'level' => 'B2',
            'definition_fr' => 'Comprendre une situation complexe ou se repérer facilement.',
            'example_sentence_fr' => 'Avec ce nouveau tableau, tout le monde arrive enfin à s’y retrouver.',
            'usage_note_fr' => 'Très utilisé au travail comme dans la vie courante.',
        ];
    }

    public function generateExerciseBatch(int $count, ?string $focusTopic = null, array $recentSentences = []): array
    {
        $this->exerciseBatchCalls++;

        return [
            [
                'sentence_with_blank' => 'Il vaut mieux que nous ___ plus tôt demain matin.',
                'full_sentence' => 'Il vaut mieux que nous partions plus tôt demain matin.',
                'sentence_en' => 'It is better that we leave earlier tomorrow morning.',
                'missing_word' => 'partions',
                'options' => ['partions', 'partons', 'partirons'],
                'verb_infinitive' => 'partir',
                'category' => 'subjonctif',
                'difficulty' => 'B1',
                'explanation_fr' => 'Après « il vaut mieux que », le verbe se conjugue au subjonctif présent : « que nous partions ».',
            ],
            [
                'sentence_with_blank' => 'Elle s’est enfin décidée ___ changer de poste.',
                'full_sentence' => 'Elle s’est enfin décidée à changer de poste.',
                'sentence_en' => 'She finally made up her mind to change roles.',
                'missing_word' => 'à',
                'options' => ['à', 'de', 'pour'],
                'verb_infinitive' => 'se décider à',
                'category' => 'préposition',
                'difficulty' => 'B1',
                'explanation_fr' => 'On dit « se décider à faire quelque chose » (alors qu’on dit « décider de faire »).',
            ],
        ];
    }
}
