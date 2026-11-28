<?php

declare(strict_types=1);

use App\Models\DailyWord;
use App\Models\Exercise;
use App\Services\Ai\AiSettingsManager;
use App\Services\Ai\FrenchAiClient;
use App\Services\Ai\FrenchSpeechClient;
use App\Services\Workflows\FrenchinyWorkflows;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeFrenchAiClient;
use Tests\Fakes\FakeFrenchSpeechClient;

it('authenticates a local device anonymously and serves today word and exercises', function (): void {
    $auth = $this->postJson('/api/auth/device', [
        'device_id' => 'iphone-bruno-local-001',
        'device_name' => 'iPhone de Bruno',
    ])->assertOk();

    $token = $auth->json('token');
    expect($token)->toBeString()->not->toBeEmpty();

    $today = $this->withToken($token)
        ->getJson('/api/today')
        ->assertOk()
        ->assertJsonStructure([
            'daily_word' => ['id', 'word_date', 'word', 'part_of_speech', 'level', 'definition_fr', 'example_sentence_fr', 'usage_note_fr'],
            'exercises' => [['id', 'sentence_with_blank', 'full_sentence', 'sentence_en', 'missing_word', 'explanation_fr', 'options', 'category', 'difficulty']],
            'progress' => ['daily_goal', 'daily_completed', 'daily_correct', 'daily_done', 'streak_days', 'missed_due_count', 'total_mastered'],
        ]);

    expect($today->json('exercises'))->toHaveCount(10);
    expect($today->json('exercises.0.sentence_en'))->toBeString()->not->toBeEmpty();
    expect($today->json('exercises.0.missing_word'))->toBeString()->not->toBeEmpty();
    expect($today->json('exercises.0.explanation_fr'))->toBeString()->not->toBeEmpty();
    expect($today->json('exercises.0.options'))->toHaveCount(3);
    expect($today->json('progress.daily_goal'))->toBe(6);
    expect($today->json('progress.daily_completed'))->toBe(0);
});

it('records right and wrong answers, surfaces mistakes, and supports keep practicing', function (): void {
    $token = $this->postJson('/api/auth/device', [
        'device_id' => 'iphone-bruno-local-002',
    ])->assertOk()->json('token');

    $today = $this->withToken($token)->getJson('/api/today')->assertOk();
    $firstId = $today->json('exercises.0.id');
    $secondId = $today->json('exercises.1.id');

    $first = Exercise::query()->findOrFail($firstId);
    $second = Exercise::query()->findOrFail($secondId);

    $wrongOption = collect($first->options)->first(fn (string $opt): bool => $opt !== $first->missing_word);

    $wrongResponse = $this->withToken($token)
        ->postJson("/api/exercises/{$first->id}/answer", [
            'chosen_option' => $wrongOption,
        ])
        ->assertOk()
        ->assertJsonPath('correct', false)
        ->assertJsonPath('missing_word', $first->missing_word)
        ->assertJsonPath('progress.daily_completed', 1)
        ->assertJsonPath('progress.missed_due_count', 1);

    expect($wrongResponse->json('explanation_fr'))->toBe($first->explanation_fr);

    $this->withToken($token)
        ->postJson("/api/exercises/{$second->id}/answer", [
            'chosen_option' => $second->missing_word,
        ])
        ->assertOk()
        ->assertJsonPath('correct', true)
        ->assertJsonPath('progress.daily_completed', 2)
        ->assertJsonPath('progress.daily_correct', 1);

    $mistakes = $this->withToken($token)->getJson('/api/mistakes')->assertOk();
    expect($mistakes->json('mistakes'))->toHaveCount(1);
    expect($mistakes->json('mistakes.0.exercise_id'))->toBe($first->id);

    $next = $this->withToken($token)->postJson('/api/practice/next', [
        'exclude_ids' => [$second->id],
        'limit' => 5,
    ])->assertOk();

    expect($next->json('exercises'))->toHaveCount(5);

    $words = $this->withToken($token)->getJson('/api/words')->assertOk();
    expect($words->json('words'))->not->toBeEmpty();
});

it('runs Scarlett workflows to generate AI daily words and exercise batches', function (): void {
    $fakeAi = new FakeFrenchAiClient(configured: true);
    $this->app->instance(FrenchAiClient::class, $fakeAi);

    $workflows = $this->app->make(FrenchinyWorkflows::class);

    $tomorrow = now()->addDay()->toDateString();
    $wordWorkflow = $workflows->ensureDailyWord($tomorrow);
    expect($wordWorkflow)->not->toBeNull();

    $word = DailyWord::query()->forDate($tomorrow)->first();
    expect($word)->not->toBeNull();
    expect($word->word)->toBe('s’y retrouver');
    expect($word->source)->toBe('ai');

    $batchWorkflow = $workflows->generateExerciseBatch(2, 'subjonctif');
    expect($batchWorkflow)->not->toBeNull();

    expect(Exercise::query()->where('source', 'ai')->count())->toBe(2);
    expect($fakeAi->dailyWordCalls)->toBe(1);
    expect($fakeAi->exerciseBatchCalls)->toBe(1);
});

it('synthesizes and caches spoken MP3 audio for an exercise sentence', function (): void {
    Storage::fake('local');

    $fakeSpeech = new FakeFrenchSpeechClient;
    $this->app->instance(FrenchSpeechClient::class, $fakeSpeech);

    $token = $this->postJson('/api/auth/device', [
        'device_id' => 'iphone-bruno-local-003',
    ])->assertOk()->json('token');

    $today = $this->withToken($token)->getJson('/api/today')->assertOk();
    $exerciseId = $today->json('exercises.0.id');

    $first = $this->withToken($token)
        ->get("/api/exercises/{$exerciseId}/speech?mode=full&lang=fr")
        ->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg');

    expect($first->getContent())->toBe('ID3-FAKE-MP3-AUDIO-BYTES');
    expect($fakeSpeech->calls)->toBe(1);
    expect($fakeSpeech->lastLanguage)->toBe('fr');

    // Second request hits local cache without calling the voice LLM again.
    $this->withToken($token)
        ->get("/api/exercises/{$exerciseId}/speech?mode=full&lang=fr")
        ->assertOk();

    expect($fakeSpeech->calls)->toBe(1);
});

it('saves encrypted LLM provider keys, primary and fallback routes with effort, and masks keys', function (): void {
    $token = $this->postJson('/api/auth/device', [
        'device_id' => 'iphone-bruno-local-004',
    ])->assertOk()->json('token');

    $this->withToken($token)
        ->putJson('/api/settings', [
            'provider_keys' => [
                'openai' => 'sk-openai-live-secret-9999',
                'anthropic' => 'sk-ant-live-secret-8888',
                'google' => 'AIza-gemini-secret-7777',
            ],
            'lanes' => [
                'text' => [
                    'primary' => ['provider' => 'anthropic', 'model' => 'claude-haiku-5-5', 'effort' => 'medium'],
                    'fallback' => [
                        'provider' => 'openai',
                        'model' => 'gpt-6.2-sol',
                        'effort' => 'high',
                        'custom_api_key' => 'sk-fallback-dedicated-1234',
                    ],
                ],
                'voice' => [
                    'primary' => ['provider' => 'openai', 'model' => 'gpt-4o-mini-tts', 'effort' => 'none'],
                    'fallback' => ['provider' => 'elevenlabs', 'model' => 'eleven_multilingual_v2', 'effort' => 'none'],
                ],
                'images' => [
                    'primary' => ['provider' => 'google', 'model' => 'gemini-hydrogen', 'effort' => 'low'],
                    'fallback' => ['provider' => 'openai', 'model' => 'gpt-6.2-sol', 'effort' => 'medium'],
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('saved', true)
        ->assertJsonPath('settings.lanes.text.primary.model', 'claude-haiku-5-5')
        ->assertJsonPath('settings.lanes.text.fallback.model', 'gpt-6.2-sol')
        ->assertJsonPath('settings.lanes.text.fallback.effort', 'high')
        ->assertJsonPath('settings.lanes.text.fallback.has_custom_key', true)
        ->assertJsonPath('settings.lanes.images.primary.model', 'gemini-hydrogen')
        ->assertJsonPath('settings.providers.openai.masked_key', 'sk-o…9999')
        ->assertJsonPath('settings.lanes.text.fallback.masked_custom_key', 'sk-f…1234');

    $routes = app(AiSettingsManager::class)->routesFor('text');
    expect($routes)->toHaveCount(2);
    expect($routes[0]['model'])->toBe('claude-haiku-5-5');
    expect($routes[0]['api_key'])->toBe('sk-ant-live-secret-8888');
    expect($routes[1]['model'])->toBe('gpt-6.2-sol');
    expect($routes[1]['api_key'])->toBe('sk-fallback-dedicated-1234');

    $this->get('/settings')->assertOk()->assertSee('GPT 6.2-Sol');
});

it('rejects requests arriving through the public tunnel without the tunnel pass', function (): void {
    config()->set('frenchiny.tunnel.hosts', ['mac.frenchiny.com']);
    config()->set('frenchiny.tunnel.pass', 'secret-tunnel-pass-123');

    $this->get('http://mac.frenchiny.com/up')
        ->assertNotFound();

    $this->withHeaders(['X-Forwarded-Host' => 'mac.frenchiny.com'])
        ->get('/up')
        ->assertNotFound();

    $this->withHeaders([
        'X-Frenchiny-Tunnel-Pass' => 'secret-tunnel-pass-123',
    ])
        ->get('http://mac.frenchiny.com/up')
        ->assertOk();
});

it('protects the web settings page with basic auth when an admin password is set', function (): void {
    config()->set('frenchiny.admin_password', 'prod-secret-pass');

    $this->get('/settings')->assertUnauthorized();

    $this->withHeaders([
        'Authorization' => 'Basic '.base64_encode('bruno:prod-secret-pass'),
    ])->get('/settings')->assertOk();
});
