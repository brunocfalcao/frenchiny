<?php

declare(strict_types=1);

use App\Models\DailyWord;
use App\Models\Exercise;
use App\Services\Ai\AiSettingsManager;
use App\Services\Ai\FrenchAiClient;
use App\Services\Ai\FrenchImageClient;
use App\Services\Ai\FrenchSpeechClient;
use App\Services\Workflows\FrenchinyWorkflows;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeFrenchAiClient;
use Tests\Fakes\FakeFrenchImageClient;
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

it('seeds 7 illustrated past daily words, serves word images and audio, and runs the AI image workflow', function (): void {
    Storage::fake('local');

    $fakeSpeech = new FakeFrenchSpeechClient;
    $fakeImage = new FakeFrenchImageClient;
    $this->app->instance(FrenchSpeechClient::class, $fakeSpeech);
    $this->app->instance(FrenchImageClient::class, $fakeImage);

    $token = $this->postJson('/api/auth/device', [
        'device_id' => 'iphone-bruno-local-005',
    ])->assertOk()->json('token');

    $wordsRes = $this->withToken($token)->getJson('/api/words')->assertOk();
    $words = $wordsRes->json('words');

    expect($words)->toHaveCount(7);
    expect($words[0]['has_image'])->toBeTrue();
    expect($words[0]['word_en'])->toBeString()->not->toBeEmpty();
    expect($words[0]['part_of_speech_en'])->toBeString()->not->toBeEmpty();
    expect($words[0]['definition_en'])->toBeString()->not->toBeEmpty();
    expect($words[0]['example_en'])->toBeString()->not->toBeEmpty();
    expect($words[0]['usage_note_en'])->toBeString()->not->toBeEmpty();
    expect($words[0]['trap_en'])->toBeString()->not->toBeEmpty();
    expect($words[0]['synonyms_en'])->not->toBeEmpty();
    expect($words[0]['extra_examples'])->toHaveCount(2);
    expect($words[0]['synonyms_fr'])->not->toBeEmpty();
    expect($words[0]['trap_fr'])->toBeString()->not->toBeEmpty();
    expect($words[0]['mini_drill'])->toHaveCount(2);
    expect($words[0]['mini_drill'][0]['explanation_en'])->toBeString()->not->toBeEmpty();

    $wordId = $words[0]['id'];

    $img = $this->withToken($token)
        ->get("/api/words/{$wordId}/image")
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
    expect(strlen((string) $img->getContent()))->toBeGreaterThan(10000);

    $audio = $this->withToken($token)
        ->get("/api/words/{$wordId}/speech?part=example&lang=fr")
        ->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg');
    expect($audio->getContent())->toBe('ID3-FAKE-MP3-AUDIO-BYTES');
    expect($fakeSpeech->calls)->toBe(1);

    // Trigger AI image generation workflow for a new daily word without an image.
    $aiWord = DailyWord::query()->create([
        'word_date' => now()->addDays(5)->toDateString(),
        'word' => 'prendre du recul',
        'part_of_speech' => 'locution verbale',
        'level' => 'B2',
        'definition_fr' => 'Prendre de la distance pour mieux juger une situation.',
        'example_sentence_fr' => 'Il faut parfois prendre du recul avant de répondre à un e-mail tendu.',
        'usage_note_fr' => 'Très utile en milieu professionnel.',
        'visual_prompt' => 'Calm person stepping back from a painting in a Parisian gallery.',
        'source' => 'ai',
    ]);

    $workflows = $this->app->make(FrenchinyWorkflows::class);
    $workflows->generateDailyWordImage($aiWord->id);

    $aiWord->refresh();
    expect($fakeImage->calls)->toBe(1);
    expect($aiWord->image_path)->toBe("word-images/word-{$aiWord->id}.png");

    $this->withToken($token)
        ->get("/api/words/{$aiWord->id}/image")
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

it('serves 5 real-life verb focus tracks with exercises and supports category-filtered practice', function (): void {
    $token = $this->postJson('/api/auth/device', [
        'device_id' => 'iphone-bruno-local-006',
    ])->assertOk()->json('token');

    $verbsRes = $this->withToken($token)->getJson('/api/verbs')->assertOk();
    $tracks = $verbsRes->json('tracks');

    expect($tracks)->toHaveCount(5);
    foreach ($tracks as $track) {
        expect($track['total_exercises'])->toBeGreaterThanOrEqual(5);
        expect($track['exercises'])->toHaveCount(5);
        expect($track['patterns'])->toHaveCount(3);
    }

    $filtered = $this->withToken($token)
        ->postJson('/api/practice/next', [
            'category' => 'subjonctif',
            'limit' => 5,
        ])
        ->assertOk();

    $exercises = $filtered->json('exercises');
    expect($exercises)->toHaveCount(5);
    foreach ($exercises as $ex) {
        expect($ex['category'])->toBe('subjonctif');
    }
});

it('switches between French and German while preserving separate history, mistakes, words, and verb tracks', function (): void {
    $token = $this->postJson('/api/auth/device', [
        'device_id' => 'iphone-bruno-multi-001',
    ])->assertOk()->json('token');

    // 1. Practice 2 French sentences (1 wrong, 1 right).
    $frToday = $this->withToken($token)->getJson('/api/today')->assertOk();
    $frEx1 = Exercise::query()->findOrFail($frToday->json('exercises.0.id'));
    $frEx2 = Exercise::query()->findOrFail($frToday->json('exercises.1.id'));
    $frWrong = collect($frEx1->options)->first(fn (string $o): bool => $o !== $frEx1->missing_word);

    $this->withToken($token)->postJson("/api/exercises/{$frEx1->id}/answer", ['chosen_option' => $frWrong])->assertOk();
    $this->withToken($token)->postJson("/api/exercises/{$frEx2->id}/answer", ['chosen_option' => $frEx2->missing_word])->assertOk();

    // Reject identical learning and fallback language.
    $this->withToken($token)
        ->putJson('/api/preferences/language', [
            'learning_language' => 'de',
            'fallback_language' => 'de',
        ])
        ->assertUnprocessable();

    // 2. Switch to German (with English fallback).
    $this->withToken($token)
        ->putJson('/api/preferences/language', [
            'learning_language' => 'de',
            'fallback_language' => 'en',
        ])
        ->assertOk()
        ->assertJsonPath('learning_language', 'de')
        ->assertJsonPath('fallback_language', 'en');

    $deToday = $this->withToken($token)->getJson('/api/today')->assertOk();
    expect($deToday->json('daily_word.language'))->toBe('de');
    expect($deToday->json('progress.language'))->toBe('de');
    expect($deToday->json('progress.daily_completed'))->toBe(0);
    expect($deToday->json('progress.missed_due_count'))->toBe(0);
    expect($deToday->json('exercises.0.language'))->toBe('de');

    $deMistakes = $this->withToken($token)->getJson('/api/mistakes')->assertOk();
    expect($deMistakes->json('mistakes'))->toHaveCount(0);

    $deVerbs = $this->withToken($token)->getJson('/api/verbs')->assertOk();
    expect($deVerbs->json('tracks'))->toHaveCount(5);
    expect($deVerbs->json('tracks.0.key'))->toBe('konjunktiv');

    // Answer 1 German sentence correctly.
    $deEx1 = Exercise::query()->findOrFail($deToday->json('exercises.0.id'));
    $this->withToken($token)
        ->postJson("/api/exercises/{$deEx1->id}/answer", ['chosen_option' => $deEx1->missing_word])
        ->assertOk()
        ->assertJsonPath('progress.daily_completed', 1)
        ->assertJsonPath('progress.daily_correct', 1);

    // 3. Switch back to French — all French answers & mistakes are intact!
    $this->withToken($token)
        ->putJson('/api/preferences/language', [
            'learning_language' => 'fr',
            'fallback_language' => 'en',
        ])
        ->assertOk();

    $frBack = $this->withToken($token)->getJson('/api/today')->assertOk();
    expect($frBack->json('progress.daily_completed'))->toBe(2);
    expect($frBack->json('progress.daily_correct'))->toBe(1);
    expect($frBack->json('progress.missed_due_count'))->toBe(1);

    $frMistakes = $this->withToken($token)->getJson('/api/mistakes')->assertOk();
    expect($frMistakes->json('mistakes'))->toHaveCount(1);
    expect($frMistakes->json('mistakes.0.exercise_id'))->toBe($frEx1->id);

    // Language overview tracks both languages independently.
    $overview = $this->withToken($token)->getJson('/api/languages')->assertOk();
    $byCode = collect($overview->json('languages'))->keyBy('code');
    expect($byCode['fr']['attempted_count'])->toBe(2);
    expect($byCode['fr']['missed_due_count'])->toBe(1);
    expect($byCode['de']['attempted_count'])->toBe(1);
    expect($byCode['de']['missed_due_count'])->toBe(0);
});

it('supports configurable fallback language with cached on-demand AI translations and AI language bootstrap', function (): void {
    $fakeAi = new FakeFrenchAiClient(configured: true);
    $this->app->instance(FrenchAiClient::class, $fakeAi);

    $token = $this->postJson('/api/auth/device', [
        'device_id' => 'iphone-bruno-multi-002',
    ])->assertOk()->json('token');

    // Switch fallback language from English to Portuguese while learning French.
    $this->withToken($token)
        ->putJson('/api/preferences/language', [
            'learning_language' => 'fr',
            'fallback_language' => 'pt',
        ])
        ->assertOk()
        ->assertJsonPath('fallback_language', 'pt');

    $today = $this->withToken($token)->getJson('/api/today')->assertOk();
    expect($today->json('daily_word.fallback_language'))->toBe('pt');
    expect($today->json('daily_word.word_en'))->toStartWith('[PT] ');

    $wordId = $today->json('daily_word.id');
    $callsAfterToday = $fakeAi->translateWordCalls;
    expect($callsAfterToday)->toBe(1);

    // Translating the same word again uses the cached DB translation (0 extra AI calls).
    $this->withToken($token)->postJson("/api/words/{$wordId}/translate")->assertOk();
    expect($fakeAi->translateWordCalls)->toBe(1);

    // Translate an exercise on demand into Portuguese and confirm cache hit.
    $exId = $today->json('exercises.0.id');
    $translatedEx = $this->withToken($token)->postJson("/api/exercises/{$exId}/translate")->assertOk();
    expect($translatedEx->json('exercise.sentence_en'))->toStartWith('[PT] ');
    expect($translatedEx->json('exercise.explanation_en'))->toStartWith('[PT] ');
    expect($fakeAi->translateExerciseCalls)->toBe(1);

    $this->withToken($token)->postJson("/api/exercises/{$exId}/translate")->assertOk();
    expect($fakeAi->translateExerciseCalls)->toBe(1);

    // Switching to Spanish (non-seeded) bootstraps via AI immediately.
    $this->withToken($token)
        ->putJson('/api/preferences/language', [
            'learning_language' => 'es',
            'fallback_language' => 'en',
        ])
        ->assertOk();

    $esToday = $this->withToken($token)->getJson('/api/today')->assertOk();
    expect($esToday->json('daily_word.word'))->toBe('darse cuenta');
    expect($esToday->json('exercises.0.language'))->toBe('es');
});
