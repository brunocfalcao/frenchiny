<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DailyWordResource;
use App\Models\DailyWord;
use App\Models\User;
use App\Services\Learning\DailyLearningService;
use App\Services\Learning\ExerciseSpeechService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class WordController extends Controller
{
    public function index(Request $request, DailyLearningService $learning): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $language = $user->learningLanguage();
        $fallback = $user->fallbackLanguage();

        $learning->resolveTodayWord($language, $fallback);

        $words = DailyWord::query()
            ->forLanguage($language)
            ->whereDate('word_date', '<=', now()->toDateString())
            ->orderByDesc('word_date')
            ->limit(60)
            ->get();

        return response()->json([
            'language' => $language,
            'fallback_language' => $fallback,
            'words' => DailyWordResource::collection($words)->resolve($request),
        ]);
    }

    public function translate(Request $request, DailyWord $dailyWord, DailyLearningService $learning): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $fallback = $user->fallbackLanguage();

        $translated = $learning->ensureDailyWordTranslation($dailyWord, $fallback);

        return response()->json([
            'word' => (new DailyWordResource($translated))->resolve($request),
        ]);
    }

    public function image(DailyWord $dailyWord): Response
    {
        $path = $dailyWord->image_path;
        if ($path === null || $path === '') {
            abort(404);
        }

        if (str_starts_with($path, 'bundled:')) {
            $filename = basename(substr($path, 8));
            $fullPath = resource_path("word-illustrations/{$filename}");
            if (! is_file($fullPath)) {
                abort(404);
            }

            $bytes = file_get_contents($fullPath);
            if ($bytes === false || $bytes === '') {
                abort(404);
            }

            $mime = str_ends_with(strtolower($filename), '.png') ? 'image/png' : 'image/jpeg';

            return response($bytes, 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'private, max-age=604800',
            ]);
        }

        if (! str_starts_with($path, 'word-images/')) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            abort(404);
        }

        $bytes = $disk->get($path);
        if (! is_string($bytes) || $bytes === '') {
            abort(404);
        }

        $mime = str_ends_with(strtolower($path), '.jpg') || str_ends_with(strtolower($path), '.jpeg')
            ? 'image/jpeg'
            : 'image/png';

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    public function speech(Request $request, DailyWord $dailyWord, ExerciseSpeechService $speech): Response
    {
        $part = $request->query('part') === 'word' ? 'word' : 'example';
        $langParam = $request->query('lang');
        $lang = is_string($langParam) && trim($langParam) !== '' ? trim($langParam) : null;

        $audioBytes = $speech->audioForDailyWord($dailyWord, $part, $lang);

        return response($audioBytes, 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
