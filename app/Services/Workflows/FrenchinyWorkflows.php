<?php

declare(strict_types=1);

namespace App\Services\Workflows;

use App\Steps\GenerateDailyWordImageStep;
use App\Steps\GenerateDailyWordStep;
use App\Steps\GenerateExerciseBatchStep;
use App\Steps\GenerateWordLookupStep;
use Illuminate\Support\Facades\DB;
use Scarlett\Definition\Node;
use Scarlett\Definition\Workflow;
use Scarlett\Engine;
use Scarlett\Models\WorkflowRecord;

/**
 * Central starter for every asynchronous Frenchiny workflow on Scarlett.
 */
class FrenchinyWorkflows
{
    private const string SUBJECT_DAILY_WORD = 'daily_word';

    private const string SUBJECT_DAILY_WORD_IMAGE = 'daily_word_image';

    private const string SUBJECT_EXERCISE_POOL = 'exercise_pool';

    private const string SUBJECT_WORD_LOOKUP = 'word_lookup';

    public function __construct(private readonly Engine $engine) {}

    public function ensureDailyWord(
        string $isoDate,
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): ?WorkflowRecord {
        $subjectId = "{$language}:{$isoDate}";

        return $this->startUnique(
            subjectType: self::SUBJECT_DAILY_WORD,
            subjectId: $subjectId,
            lockKey: "frenchiny.daily_word.{$subjectId}",
            build: fn (string $queue, ?string $connection): Workflow => new Workflow(
                [
                    new Node(
                        'generate-daily-word',
                        GenerateDailyWordStep::class,
                        inputs: [
                            'wordDate' => $isoDate,
                            'language' => $language,
                            'fallbackLanguage' => $fallbackLanguage,
                        ],
                        queue: $queue,
                        connection: $connection,
                        title: "Generate Daily Word ({$language} / {$isoDate})",
                        description: 'Generates the intermediate word of the day for the active learning language.',
                        canonical: 'frenchiny.daily_word.generate',
                    ),
                ],
                self::SUBJECT_DAILY_WORD,
                $subjectId,
                ['word_date' => $isoDate, 'language' => $language, 'fallback_language' => $fallbackLanguage],
                title: "Daily Word {$language} {$isoDate}",
                description: 'Creates the Daily Word entry for the given language and date.',
                canonical: 'frenchiny.daily_word.generate',
            ),
        );
    }

    public function generateDailyWordImage(int $dailyWordId): ?WorkflowRecord
    {
        $subjectId = (string) $dailyWordId;

        return $this->startUnique(
            subjectType: self::SUBJECT_DAILY_WORD_IMAGE,
            subjectId: $subjectId,
            lockKey: "frenchiny.daily_word_image.{$subjectId}",
            build: fn (string $queue, ?string $connection): Workflow => new Workflow(
                [
                    new Node(
                        'generate-daily-word-image',
                        GenerateDailyWordImageStep::class,
                        inputs: ['dailyWordId' => $dailyWordId],
                        queue: $queue,
                        connection: $connection,
                        title: "Illustrate Daily Word (#{$dailyWordId})",
                        description: 'Generates a French editorial illustration for the daily word.',
                        canonical: 'frenchiny.daily_word.illustrate',
                    ),
                ],
                self::SUBJECT_DAILY_WORD_IMAGE,
                $subjectId,
                ['daily_word_id' => $dailyWordId],
                title: "Daily Word Illustration #{$dailyWordId}",
                description: 'Creates an editorial visual card for the daily word.',
                canonical: 'frenchiny.daily_word.illustrate',
            ),
        );
    }

    public function generateExerciseBatch(
        int $count = 8,
        ?string $focusTopic = null,
        string $language = 'fr',
        string $fallbackLanguage = 'en',
    ): ?WorkflowRecord {
        $topicKey = $focusTopic !== null && trim($focusTopic) !== '' ? mb_strtolower(trim($focusTopic)) : 'general';
        $subjectId = "{$language}:{$topicKey}";

        return $this->startUnique(
            subjectType: self::SUBJECT_EXERCISE_POOL,
            subjectId: $subjectId,
            lockKey: "frenchiny.exercise_pool.{$subjectId}",
            build: fn (string $queue, ?string $connection): Workflow => new Workflow(
                [
                    new Node(
                        'generate-exercises',
                        GenerateExerciseBatchStep::class,
                        inputs: [
                            'count' => $count,
                            'focusTopic' => $focusTopic,
                            'language' => $language,
                            'fallbackLanguage' => $fallbackLanguage,
                        ],
                        queue: $queue,
                        connection: $connection,
                        title: "Generate real-life sentences ({$language})",
                        description: 'Creates a fresh batch of 3-option fill-in-the-blank exercises.',
                        canonical: 'frenchiny.exercises.generate',
                    ),
                ],
                self::SUBJECT_EXERCISE_POOL,
                $subjectId,
                ['count' => $count, 'focus_topic' => $focusTopic, 'language' => $language, 'fallback_language' => $fallbackLanguage],
                title: "Generate {$language} exercises",
                description: 'Replenishes the pool of intermediate real-life sentences.',
                canonical: 'frenchiny.exercises.generate',
            ),
        );
    }

    public function isGeneratingDailyWord(string $isoDate, string $language): bool
    {
        return WorkflowRecord::query()
            ->forSubject(self::SUBJECT_DAILY_WORD, "{$language}:{$isoDate}")
            ->whereNull('finished_at')
            ->exists();
    }

    public function isGeneratingExercises(): bool
    {
        return WorkflowRecord::query()
            ->where('subject_type', self::SUBJECT_EXERCISE_POOL)
            ->whereNull('finished_at')
            ->exists();
    }

    public function generateWordLookup(
        int $wordLookupId,
        string $fallbackLanguage = 'en',
    ): ?WorkflowRecord {
        $subjectId = (string) $wordLookupId;

        return $this->startUnique(
            subjectType: self::SUBJECT_WORD_LOOKUP,
            subjectId: $subjectId,
            lockKey: "frenchiny.word_lookup.{$subjectId}",
            build: fn (string $queue, ?string $connection): Workflow => new Workflow(
                [
                    new Node(
                        'generate-word-lookup',
                        GenerateWordLookupStep::class,
                        inputs: [
                            'wordLookupId' => $wordLookupId,
                            'fallbackLanguage' => $fallbackLanguage,
                        ],
                        queue: $queue,
                        connection: $connection,
                        title: "Generate Word Lookup (#{$wordLookupId})",
                        description: 'Generates multi-tense scenario sentences for a user-supplied word.',
                        canonical: 'frenchiny.word_lookup.generate',
                    ),
                ],
                self::SUBJECT_WORD_LOOKUP,
                $subjectId,
                ['word_lookup_id' => $wordLookupId, 'fallback_language' => $fallbackLanguage],
                title: "Word Lookup #{$wordLookupId}",
                description: 'Creates past, present, imparfait, and future examples for a searched word.',
                canonical: 'frenchiny.word_lookup.generate',
            ),
        );
    }

    /**
     * @param  callable(string, ?string): Workflow  $build
     */
    private function startUnique(string $subjectType, string $subjectId, string $lockKey, callable $build): ?WorkflowRecord
    {
        $queue = (string) config('frenchiny.steps_queue', 'default');
        $connection = config('frenchiny.steps_connection');
        $connection = is_string($connection) && trim($connection) !== '' ? trim($connection) : null;

        return DB::transaction(function () use ($subjectType, $subjectId, $lockKey, $build, $queue, $connection): ?WorkflowRecord {
            if (DB::getDriverName() === 'pgsql') {
                DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?))', [$lockKey]);
            }

            $active = WorkflowRecord::query()
                ->forSubject($subjectType, $subjectId)
                ->whereNull('finished_at')
                ->exists();

            if ($active) {
                return null;
            }

            return $this->engine->start($build($queue, $connection));
        });
    }
}
