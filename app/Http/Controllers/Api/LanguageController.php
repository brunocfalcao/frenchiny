<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLanguagePreferencesRequest;
use App\Models\User;
use App\Services\Learning\DailyLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function index(Request $request, DailyLearningService $learning): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($learning->languageOverviewFor($user));
    }

    public function update(
        UpdateLanguagePreferencesRequest $request,
        DailyLearningService $learning,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $learningLang = $request->string('learning_language')->lower()->toString();
        $fallbackLang = $request->string('fallback_language')->lower()->toString();

        $user->update([
            'learning_language' => $learningLang,
            'fallback_language' => $fallbackLang,
        ]);

        // Ensure immediate starter content + today's word in the selected language pair.
        $learning->ensureStarterContent($learningLang, $fallbackLang);
        $learning->resolveTodayWord($learningLang, $fallbackLang);

        return response()->json([
            'saved' => true,
            ...$learning->languageOverviewFor($user),
        ]);
    }
}
