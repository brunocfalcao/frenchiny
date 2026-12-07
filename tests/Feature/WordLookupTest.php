<?php

declare(strict_types=1);

use App\Models\WordLookup;
use App\Services\Ai\FrenchAiClient;
use App\Services\Ai\FrenchSpeechClient;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeFrenchAiClient;
use Tests\Fakes\FakeFrenchSpeechClient;

function issueDeviceToken($test, string $deviceId): string
{
    return $test->postJson('/api/auth/device', [
        'device_id' => $deviceId,
        'device_name' => 'iPhone Test',
    ])->assertOk()->json('token');
}

it('creates a word lookup, generates 4 tenses via Scarlett, deduplicates, and lists history', function (): void {
    $fakeAi = new FakeFrenchAiClient(configured: true);
    $this->app->instance(FrenchAiClient::class, $fakeAi);

    $token = issueDeviceToken($this, 'iphone-lookup-001');

    $created = $this->withToken($token)
        ->postJson('/api/word-lookups', ['word' => '  se débrouiller  '])
        ->assertSuccessful()
        ->assertJsonPath('lookup.query_word', 'se débrouiller')
        ->assertJsonPath('lookup.status', 'ready')
        ->assertJsonPath('lookup.canonical_word', 'se débrouiller');

    $lookupId = $created->json('lookup.id');
    $tenseKeys = collect($created->json('lookup.sentences'))->pluck('tense_key')->all();

    expect($tenseKeys)->toBe(['present', 'passe_compose', 'imparfait', 'futur']);
    expect($fakeAi->wordLookupCalls)->toBe(1);

    // Submitting the same word with different casing reuses the ready entry without calling AI again.
    $this->withToken($token)
        ->postJson('/api/word-lookups', ['word' => 'SE DÉBROUILLER'])
        ->assertOk()
        ->assertJsonPath('lookup.id', $lookupId)
        ->assertJsonPath('queued', false);

    expect($fakeAi->wordLookupCalls)->toBe(1);
    expect(WordLookup::query()->count())->toBe(1);

    $this->withToken($token)
        ->getJson('/api/word-lookups')
        ->assertOk()
        ->assertJsonCount(1, 'lookups')
        ->assertJsonPath('lookups.0.id', $lookupId);
});

it('isolates word lookups per user and supports translation, speech, and deletion', function (): void {
    Storage::fake('local');

    $fakeAi = new FakeFrenchAiClient(configured: true);
    $fakeSpeech = new FakeFrenchSpeechClient;
    $this->app->instance(FrenchAiClient::class, $fakeAi);
    $this->app->instance(FrenchSpeechClient::class, $fakeSpeech);

    $ownerToken = issueDeviceToken($this, 'iphone-lookup-owner');
    $otherToken = issueDeviceToken($this, 'iphone-lookup-other');

    $lookupId = $this->withToken($ownerToken)
        ->postJson('/api/word-lookups', ['word' => 'profiter'])
        ->assertSuccessful()
        ->json('lookup.id');

    // Another device cannot read, retry, translate, speak, or delete the owner's lookup.
    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)->getJson("/api/word-lookups/{$lookupId}")->assertNotFound();
    $this->withToken($otherToken)->postJson("/api/word-lookups/{$lookupId}/retry")->assertNotFound();
    $this->withToken($otherToken)->postJson("/api/word-lookups/{$lookupId}/translate")->assertNotFound();
    $this->withToken($otherToken)->get("/api/word-lookups/{$lookupId}/speech")->assertNotFound();
    $this->withToken($otherToken)->deleteJson("/api/word-lookups/{$lookupId}")->assertNotFound();

    // Switching fallback language to Portuguese triggers on-demand translation and caches it.
    $this->app['auth']->forgetGuards();
    $this->withToken($ownerToken)
        ->putJson('/api/preferences/language', [
            'learning_language' => 'fr',
            'fallback_language' => 'pt',
        ])
        ->assertOk();

    $translated = $this->withToken($ownerToken)
        ->postJson("/api/word-lookups/{$lookupId}/translate")
        ->assertOk()
        ->assertJsonPath('lookup.fallback_language', 'pt')
        ->assertJsonPath('lookup.has_fallback_translation', true);

    expect($translated->json('lookup.word_translation'))->toContain('[PT]');
    expect($fakeAi->translateWordLookupCalls)->toBe(1);

    // Speech endpoint returns cached audio for a specific tense example.
    $this->withToken($ownerToken)
        ->get("/api/word-lookups/{$lookupId}/speech?tense=imparfait&index=0&lang=fr")
        ->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg');

    // Delete removes the lookup from history.
    $this->withToken($ownerToken)
        ->deleteJson("/api/word-lookups/{$lookupId}")
        ->assertOk()
        ->assertJsonPath('deleted', true);

    expect(WordLookup::query()->find($lookupId))->toBeNull();
});
