<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWordLookupRequest;
use App\Http\Resources\WordLookupResource;
use App\Models\User;
use App\Models\WordLookup;
use App\Services\Learning\ExerciseSpeechService;
use App\Services\Learning\WordLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WordLookupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $language = $user->learningLanguage();

        $lookups = WordLookup::query()
            ->forUserAndLanguage($user, $language)
            ->orderByDesc('updated_at')
            ->limit(60)
            ->get();

        return response()->json([
            'language' => $language,
            'fallback_language' => $user->fallbackLanguage(),
            'lookups' => WordLookupResource::collection($lookups)->resolve($request),
        ]);
    }

    public function store(StoreWordLookupRequest $request, WordLookupService $service): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $service->submit($user, $request->word());

        $status = $result['lookup']->status === WordLookup::STATUS_READY ? 200 : 202;

        return response()->json([
            'lookup' => (new WordLookupResource($result['lookup']))->resolve($request),
            'queued' => $result['queued'],
        ], $status);
    }

    public function show(Request $request, WordLookup $wordLookup): JsonResponse
    {
        $this->assertOwned($request, $wordLookup);

        return response()->json([
            'lookup' => (new WordLookupResource($wordLookup))->resolve($request),
        ]);
    }

    public function retry(Request $request, WordLookup $wordLookup, WordLookupService $service): JsonResponse
    {
        $this->assertOwned($request, $wordLookup);

        /** @var User $user */
        $user = $request->user();
        $result = $service->retry($wordLookup, $user->fallbackLanguage());

        return response()->json([
            'lookup' => (new WordLookupResource($result['lookup']))->resolve($request),
            'queued' => $result['queued'],
        ], 202);
    }

    public function translate(Request $request, WordLookup $wordLookup, WordLookupService $service): JsonResponse
    {
        $this->assertOwned($request, $wordLookup);

        /** @var User $user */
        $user = $request->user();
        $translated = $service->ensureTranslation($wordLookup, $user->fallbackLanguage());

        return response()->json([
            'lookup' => (new WordLookupResource($translated))->resolve($request),
        ]);
    }

    public function speech(Request $request, WordLookup $wordLookup, ExerciseSpeechService $speech): Response
    {
        $this->assertOwned($request, $wordLookup);

        $tenseParam = $request->query('tense');
        $tense = is_string($tenseParam) && trim($tenseParam) !== '' ? trim($tenseParam) : null;

        $indexParam = $request->query('index');
        $index = is_numeric($indexParam) ? max(0, (int) $indexParam) : null;

        $langParam = $request->query('lang');
        $lang = is_string($langParam) && trim($langParam) !== '' ? trim($langParam) : null;

        $audioBytes = $speech->audioForWordLookup($wordLookup, $tense, $index, $lang);

        return response($audioBytes, 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(Request $request, WordLookup $wordLookup): JsonResponse
    {
        $this->assertOwned($request, $wordLookup);
        $wordLookup->delete();

        return response()->json(['deleted' => true]);
    }

    private function assertOwned(Request $request, WordLookup $wordLookup): void
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($wordLookup->user_id === $user->id, 404);
    }
}
