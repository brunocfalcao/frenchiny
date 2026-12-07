<?php

declare(strict_types=1);

use App\Models\DailyWord;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use App\Services\Ai\FallbackFrenchDeck;
use App\Services\Ai\FrenchAiClient;
use App\Services\Workflows\FrenchinyWorkflows;
use Carbon\CarbonImmutable;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\Fakes\FakeFrenchAiClient;

function historyStoredWord(string $language, string $isoDate, string $word): DailyWord
{
    return DailyWord::query()->create([
        'language' => $language,
        'word_date' => $isoDate,
        'word' => $word,
        'part_of_speech' => 'expressão',
        'level' => 'B1',
        'definition_fr' => 'Definição de teste.',
        'example_sentence_fr' => 'Frase de exemplo.',
        'usage_note_fr' => 'Nota de uso.',
        'source' => 'ai',
    ]);
}

function historyAttempts(User $user, Exercise $exercise, string $isoDate, int $count, int $correct): void
{
    for ($i = 0; $i < $count; $i++) {
        ExerciseAttempt::query()->create([
            'user_id' => $user->id,
            'exercise_id' => $exercise->id,
            'attempt_date' => $isoDate,
            'chosen_option' => $i < $correct ? $exercise->missing_word : 'faux',
            'is_correct' => $i < $correct,
            'created_at' => $isoDate.' 10:00:00',
        ]);
    }
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00:00'));
});

it('returns the last 7 stored French words with each day practice and streak, without calling AI', function (): void {
    $fakeAi = new FakeFrenchAiClient(configured: false);
    $this->app->instance(FrenchAiClient::class, $fakeAi);

    $user = User::factory()->create(['learning_language' => 'fr', 'fallback_language' => 'en']);
    Sanctum::actingAs($user);

    $exercise = Exercise::query()->create([
        'language' => 'fr',
        'content_hash' => Exercise::hashFor('Il faut que tu ___ là.', 'sois'),
        'sentence_with_blank' => 'Il faut que tu ___ là.',
        'full_sentence' => 'Il faut que tu sois là.',
        'sentence_en' => 'You must be there.',
        'missing_word' => 'sois',
        'options' => ['sois', 'es', 'seras'],
        'verb_infinitive' => 'être',
        'category' => 'subjonctif',
        'difficulty' => 'B1',
        'explanation_fr' => 'Subjonctif après il faut que.',
        'source' => 'seed',
    ]);

    // Practice: today 6 (goal), yesterday 2, 2 days ago none, 3 days ago 6, 4 days ago 1.
    historyAttempts($user, $exercise, '2026-11-30', 6, 5);
    historyAttempts($user, $exercise, '2026-11-29', 2, 1);
    historyAttempts($user, $exercise, '2026-11-27', 6, 6);
    historyAttempts($user, $exercise, '2026-11-26', 1, 0);

    $response = $this->getJson('/api/today/history')->assertOk()->assertJsonPath('language', 'fr');
    $days = $response->json('days');

    expect($days)->toHaveCount(7);
    expect(array_column($days, 'date'))->toBe([
        '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27', '2026-11-28', '2026-11-29', '2026-11-30',
    ]);
    expect(array_column($days, 'is_today'))->toBe([false, false, false, false, false, false, true]);
    expect(array_column($days, 'attempts'))->toBe([0, 0, 1, 6, 0, 2, 6]);
    expect(array_column($days, 'correct'))->toBe([0, 0, 0, 6, 0, 1, 5]);
    expect(array_column($days, 'goal'))->toBe([6, 6, 6, 6, 6, 6, 6]);
    expect(array_column($days, 'goal_met'))->toBe([false, false, false, true, false, false, true]);
    expect(array_column($days, 'practiced'))->toBe([false, false, true, true, false, true, true]);
    expect(array_column($days, 'streak_days'))->toBe([0, 0, 1, 2, 2, 1, 2]);

    // Every day shows the seed-deck word the server stored for that exact date.
    $deck = FallbackFrenchDeck::dailyWords();
    $todayIndex = abs(crc32('fr:2026-11-30')) % count($deck);
    $ordered = array_merge(array_slice($deck, $todayIndex), array_slice($deck, 0, $todayIndex));
    foreach ($days as $i => $day) {
        $daysAgo = 6 - $i;
        expect($day['word_status'])->toBe('ready');
        expect($day['daily_word']['word_date'])->toBe($day['date']);
        expect($day['daily_word']['language'])->toBe('fr');
        expect($day['daily_word']['source'])->toBe('seed');
        expect($day['daily_word']['word'])->toBe($ordered[$daysAgo]['word']);
    }

    expect($fakeAi->dailyWordCalls)->toBe(0);
    expect($fakeAi->translateWordCalls)->toBe(0);

    // Today's entry matches what /api/today serves.
    $today = $this->getJson('/api/today')->assertOk();
    expect($today->json('daily_word.id'))->toBe($days[6]['daily_word']['id']);
    expect($today->json('progress.streak_days'))->toBe($days[6]['streak_days']);
    expect($today->json('progress.daily_completed'))->toBe($days[6]['attempts']);
});

it('starts one Scarlett workflow per missing past day and reports missing words honestly', function (): void {
    $fakeAi = new FakeFrenchAiClient(configured: true);
    $this->app->instance(FrenchAiClient::class, $fakeAi);

    $started = [];
    $this->mock(FrenchinyWorkflows::class, function (MockInterface $mock) use (&$started): void {
        $mock->shouldReceive('ensureDailyWord')->andReturnUsing(function (string $isoDate, string $language, string $fallback) use (&$started) {
            $started[] = [$isoDate, $language, $fallback];

            return null;
        });
        $mock->shouldReceive('isGeneratingDailyWord')->andReturnUsing(
            fn (string $isoDate, string $language): bool => $isoDate === '2026-11-27' && $language === 'pt',
        );
    });

    $user = User::factory()->create(['learning_language' => 'pt', 'fallback_language' => 'fr']);
    Sanctum::actingAs($user);

    historyStoredWord('pt', '2026-11-28', 'dar conta');
    historyStoredWord('pt', '2026-11-25', 'ficar a ver navios');
    // A word in another language never fills a Portuguese day.
    historyStoredWord('fr', '2026-11-29', 's’y retrouver');

    $days = $this->getJson('/api/today/history')->assertOk()->assertJsonPath('language', 'pt')->json('days');

    expect($started)->toBe([
        ['2026-11-30', 'pt', 'fr'],
        ['2026-11-29', 'pt', 'fr'],
        ['2026-11-27', 'pt', 'fr'],
        ['2026-11-26', 'pt', 'fr'],
        ['2026-11-24', 'pt', 'fr'],
    ]);
    expect(array_column($days, 'word_status'))->toBe([
        'unavailable', 'ready', 'unavailable', 'generating', 'ready', 'unavailable', 'unavailable',
    ]);
    expect($days[1]['daily_word']['word'])->toBe('ficar a ver navios');
    expect($days[4]['daily_word']['word'])->toBe('dar conta');
    expect($days[5]['daily_word'])->toBeNull();
    expect($days[6]['daily_word'])->toBeNull();
    expect(array_column($days, 'streak_days'))->toBe([0, 0, 0, 0, 0, 0, 0]);
    expect(array_column($days, 'practiced'))->toBe([false, false, false, false, false, false, false]);

    expect($fakeAi->dailyWordCalls)->toBe(0);
    expect($fakeAi->translateWordCalls)->toBe(0);
});

it('starts no generation for an AI-only language when AI is not configured', function (): void {
    $fakeAi = new FakeFrenchAiClient(configured: false);
    $this->app->instance(FrenchAiClient::class, $fakeAi);

    $started = [];
    $this->mock(FrenchinyWorkflows::class, function (MockInterface $mock) use (&$started): void {
        $mock->shouldReceive('ensureDailyWord')->andReturnUsing(function (string $isoDate) use (&$started) {
            $started[] = $isoDate;

            return null;
        });
        $mock->shouldReceive('isGeneratingDailyWord')->andReturn(false);
    });

    $user = User::factory()->create(['learning_language' => 'pt', 'fallback_language' => 'fr']);
    Sanctum::actingAs($user);

    $days = $this->getJson('/api/today/history')->assertOk()->json('days');

    expect($started)->toBe([]);
    expect(array_column($days, 'word_status'))->toBe(array_fill(0, 7, 'unavailable'));
    expect(array_column($days, 'daily_word'))->toBe(array_fill(0, 7, null));
    expect(DailyWord::query()->count())->toBe(0);
});

it('requires authentication for the day history', function (): void {
    $this->getJson('/api/today/history')->assertUnauthorized();
});
