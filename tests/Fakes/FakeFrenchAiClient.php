<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Services\Ai\FrenchAiClient;

final class FakeFrenchAiClient implements FrenchAiClient
{
    public int $dailyWordCalls = 0;

    public int $exerciseBatchCalls = 0;

    public int $translateWordCalls = 0;

    public int $translateExerciseCalls = 0;

    public int $wordLookupCalls = 0;

    public int $translateWordLookupCalls = 0;

    public function __construct(private readonly bool $configured = true) {}

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function generateDailyWord(
        string $isoDate,
        array $recentWords = [],
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array {
        $this->dailyWordCalls++;

        if ($language === 'es') {
            return [
                'word' => 'darse cuenta',
                'word_en' => 'to realize',
                'part_of_speech' => 'locución verbal',
                'part_of_speech_en' => 'verbal phrase',
                'level' => 'B1',
                'definition_fr' => 'Percibir o comprender algo de repente.',
                'definition_en' => 'To suddenly notice or understand something.',
                'example_sentence_fr' => 'No me di cuenta de que ya eran las ocho.',
                'example_en' => 'I didn’t realize it was already eight o’clock.',
                'usage_note_fr' => 'Muy común en el español diario.',
                'usage_note_en' => 'Very common in everyday Spanish.',
            ];
        }

        return [
            'word' => 's’y retrouver',
            'word_en' => 'to find your way around',
            'part_of_speech' => 'verbe pronominal',
            'part_of_speech_en' => 'pronominal verb',
            'level' => 'B2',
            'definition_fr' => 'Comprendre une situation complexe ou se repérer facilement.',
            'definition_en' => 'To make sense of a complex situation easily.',
            'example_sentence_fr' => 'Avec ce nouveau tableau, tout le monde arrive enfin à s’y retrouver.',
            'example_en' => 'With this new chart, everyone can finally follow along.',
            'usage_note_fr' => 'Très utilisé au travail comme dans la vie courante.',
            'usage_note_en' => 'Common both at work and in daily life.',
        ];
    }

    public function generateExerciseBatch(
        int $count,
        ?string $focusTopic = null,
        array $recentSentences = [],
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array {
        $this->exerciseBatchCalls++;

        if ($language === 'es') {
            return [
                [
                    'sentence_with_blank' => 'Espero que ___ tiempo para vernos hoy.',
                    'full_sentence' => 'Espero que tengas tiempo para vernos hoy.',
                    'sentence_en' => 'I hope you have time to meet today.',
                    'missing_word' => 'tengas',
                    'options' => ['tengas', 'tienes', 'tendrás'],
                    'verb_infinitive' => 'tener',
                    'category' => 'subjuntivo',
                    'difficulty' => 'B1',
                    'explanation_fr' => 'Tras «espero que» siempre va el subjuntivo.',
                    'explanation_en' => 'After “espero que”, Spanish requires the subjunctive.',
                ],
            ];
        }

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
                'explanation_en' => 'After “il vaut mieux que”, use the present subjunctive.',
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
                'explanation_en' => 'Use “se décider à” before an infinitive.',
            ],
        ];
    }

    public function translateDailyWord(
        array $wordData,
        string $sourceLanguage,
        string $targetLanguage,
    ): array {
        $this->translateWordCalls++;
        $tag = strtoupper($targetLanguage);

        return [
            'word' => "[{$tag}] ".($wordData['word'] ?? ''),
            'part_of_speech' => "[{$tag}] ".($wordData['part_of_speech'] ?? ''),
            'definition' => "[{$tag}] ".($wordData['definition'] ?? ''),
            'example' => "[{$tag}] ".($wordData['example'] ?? ''),
            'extra_examples' => array_map(
                fn (mixed $ex): string => "[{$tag}] ".(is_string($ex) ? $ex : ''),
                is_array($wordData['extra_examples'] ?? null) ? $wordData['extra_examples'] : [],
            ),
            'synonyms' => array_map(
                fn (mixed $s): string => "[{$tag}] ".(is_string($s) ? $s : ''),
                is_array($wordData['synonyms'] ?? null) ? $wordData['synonyms'] : [],
            ),
            'trap' => "[{$tag}] ".($wordData['trap'] ?? ''),
            'usage_note' => "[{$tag}] ".($wordData['usage_note'] ?? ''),
            'mini_drill' => array_map(
                fn (mixed $d): array => [
                    'sentence' => "[{$tag}] ".(is_array($d) ? (string) ($d['sentence'] ?? '') : ''),
                    'explanation' => "[{$tag}] ".(is_array($d) ? (string) ($d['explanation'] ?? '') : ''),
                ],
                is_array($wordData['mini_drill'] ?? null) ? $wordData['mini_drill'] : [],
            ),
        ];
    }

    public function translateExercise(
        string $fullSentence,
        string $explanation,
        string $sourceLanguage,
        string $targetLanguage,
    ): array {
        $this->translateExerciseCalls++;
        $tag = strtoupper($targetLanguage);

        return [
            'sentence' => "[{$tag}] {$fullSentence}",
            'explanation' => "[{$tag}] {$explanation}",
        ];
    }

    public function generateWordLookup(
        string $word,
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): array {
        $this->wordLookupCalls++;
        $tag = strtoupper($fallbackLanguage);

        return [
            'canonical_word' => $word,
            'word_translation' => "[{$tag}] {$word}",
            'part_of_speech' => $language === 'fr' ? 'verbe' : 'verb',
            'part_of_speech_translation' => "[{$tag}] verb",
            'meaning' => "Expression courante autour de « {$word} ».",
            'meaning_translation' => "[{$tag}] Everyday usage of {$word}.",
            'tenses' => [
                [
                    'tense_key' => 'present',
                    'tense_label' => 'Présent',
                    'examples' => [
                        [
                            'scenario' => 'Au travail',
                            'scenario_translation' => "[{$tag}] At work",
                            'sentence' => "Aujourd’hui, on utilise « {$word} » en réunion.",
                            'translation' => "[{$tag}] Today we use {$word} in a meeting.",
                        ],
                        [
                            'scenario' => 'Entre amis',
                            'scenario_translation' => "[{$tag}] With friends",
                            'sentence' => "Je emploie souvent « {$word} » quand je parle à mes amis.",
                            'translation' => "[{$tag}] I often use {$word} with friends.",
                        ],
                    ],
                ],
                [
                    'tense_key' => 'passe_compose',
                    'tense_label' => 'Passé composé',
                    'examples' => [
                        [
                            'scenario' => 'Hier soir',
                            'scenario_translation' => "[{$tag}] Last night",
                            'sentence' => "Hier, j’ai entendu « {$word} » au restaurant.",
                            'translation' => "[{$tag}] Yesterday I heard {$word} at the restaurant.",
                        ],
                        [
                            'scenario' => 'Au bureau',
                            'scenario_translation' => "[{$tag}] At the office",
                            'sentence' => "Elle a employé « {$word} » pendant la présentation.",
                            'translation' => "[{$tag}] She used {$word} during the presentation.",
                        ],
                    ],
                ],
                [
                    'tense_key' => 'imparfait',
                    'tense_label' => 'Imparfait',
                    'examples' => [
                        [
                            'scenario' => 'Habitude',
                            'scenario_translation' => "[{$tag}] Habit",
                            'sentence' => "Avant, nous utilisions « {$word} » chaque semaine.",
                            'translation' => "[{$tag}] Before, we used {$word} every week.",
                        ],
                        [
                            'scenario' => 'Souvenir',
                            'scenario_translation' => "[{$tag}] Memory",
                            'sentence' => "Quand j’étais étudiant, on disait souvent « {$word} ».",
                            'translation' => "[{$tag}] When I was a student, we often said {$word}.",
                        ],
                    ],
                ],
                [
                    'tense_key' => 'futur',
                    'tense_label' => 'Futur simple',
                    'examples' => [
                        [
                            'scenario' => 'Demain',
                            'scenario_translation' => "[{$tag}] Tomorrow",
                            'sentence' => "Demain, je réutiliserai « {$word} » avec mes collègues.",
                            'translation' => "[{$tag}] Tomorrow I will use {$word} again with my colleagues.",
                        ],
                        [
                            'scenario' => 'En voyage',
                            'scenario_translation' => "[{$tag}] Travelling",
                            'sentence' => "La semaine prochaine, tu entendras sûrement « {$word} » à Paris.",
                            'translation' => "[{$tag}] Next week you will surely hear {$word} in Paris.",
                        ],
                    ],
                ],
            ],
        ];
    }

    public function translateWordLookup(
        array $lookupData,
        string $sourceLanguage,
        string $targetLanguage,
    ): array {
        $this->translateWordLookupCalls++;
        $tag = strtoupper($targetLanguage);
        $sentences = [];
        foreach (($lookupData['sentences'] ?? []) as $tenseKey => $items) {
            if (! is_array($items)) {
                continue;
            }
            $sentences[$tenseKey] = array_map(
                fn (mixed $item): array => [
                    'scenario' => "[{$tag}] ".(is_array($item) ? (string) ($item['scenario'] ?? '') : ''),
                    'translation' => "[{$tag}] ".(is_array($item) ? (string) ($item['sentence'] ?? '') : ''),
                ],
                $items,
            );
        }

        return [
            'word' => "[{$tag}] ".(string) ($lookupData['word'] ?? ''),
            'part_of_speech' => "[{$tag}] ".(string) ($lookupData['part_of_speech'] ?? ''),
            'meaning' => "[{$tag}] ".(string) ($lookupData['meaning'] ?? ''),
            'sentences' => $sentences,
        ];
    }
}
