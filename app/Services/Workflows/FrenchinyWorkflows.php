<?php

declare(strict_types=1);

namespace App\Services\Workflows;

use App\Steps\GenerateDailyWordStep;
use App\Steps\GenerateExerciseBatchStep;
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

    private const string SUBJECT_EXERCISE_POOL = 'exercise_pool';

    public function __construct(private readonly Engine $engine) {}

    public function ensureDailyWord(string $isoDate): ?WorkflowRecord
    {
        return $this->startUnique(
            subjectType: self::SUBJECT_DAILY_WORD,
            subjectId: $isoDate,
            lockKey: "frenchiny.daily_word.{$isoDate}",
            build: fn (string $queue, ?string $connection): Workflow => new Workflow(
                [
                    new Node(
                        'generate-daily-word',
                        GenerateDailyWordStep::class,
                        inputs: ['wordDate' => $isoDate],
                        queue: $queue,
                        connection: $connection,
                        title: "Generate Daily Word ({$isoDate})",
                        description: 'Generates the intermediate French word of the day.',
                        canonical: 'frenchiny.daily_word.generate',
                    ),
                ],
                self::SUBJECT_DAILY_WORD,
                $isoDate,
                ['word_date' => $isoDate],
                title: "Daily Word {$isoDate}",
                description: 'Creates the French Daily Word entry for the given date.',
                canonical: 'frenchiny.daily_word.generate',
            ),
        );
    }

    public function generateExerciseBatch(int $count = 8, ?string $focusTopic = null): ?WorkflowRecord
    {
        $topicKey = $focusTopic !== null && trim($focusTopic) !== '' ? mb_strtolower(trim($focusTopic)) : 'general';

        return $this->startUnique(
            subjectType: self::SUBJECT_EXERCISE_POOL,
            subjectId: $topicKey,
            lockKey: "frenchiny.exercise_pool.{$topicKey}",
            build: fn (string $queue, ?string $connection): Workflow => new Workflow(
                [
                    new Node(
                        'generate-exercises',
                        GenerateExerciseBatchStep::class,
                        inputs: [
                            'count' => $count,
                            'focusTopic' => $focusTopic,
                        ],
                        queue: $queue,
                        connection: $connection,
                        title: 'Generate real-life French sentences',
                        description: 'Creates a fresh batch of 3-option fill-in-the-blank exercises.',
                        canonical: 'frenchiny.exercises.generate',
                    ),
                ],
                self::SUBJECT_EXERCISE_POOL,
                $topicKey,
                ['count' => $count, 'focus_topic' => $focusTopic],
                title: 'Generate French exercises',
                description: 'Replenishes the pool of intermediate real-life French sentences.',
                canonical: 'frenchiny.exercises.generate',
            ),
        );
    }

    public function isGeneratingExercises(): bool
    {
        return WorkflowRecord::query()
            ->where('subject_type', self::SUBJECT_EXERCISE_POOL)
            ->whereNull('finished_at')
            ->exists();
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
