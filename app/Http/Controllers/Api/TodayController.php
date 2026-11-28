<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DailyWordResource;
use App\Http\Resources\ExerciseResource;
use App\Models\User;
use App\Services\Learning\DailyLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TodayController extends Controller
{
    public function __invoke(Request $request, DailyLearningService $learning): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $dailyWord = $learning->resolveTodayWord();
        $stats = $learning->statsFor($user);

        // Always deliver a rolling offline-ready cache (default 10 exercises) so the iPhone works without internet.
        $cacheSize = max(
            (int) config('frenchiny.offline_cache_size', 10),
            max(1, $stats['daily_goal'] - $stats['daily_completed']),
        );

        $exercises = $learning->pickExercisesFor($user, $cacheSize);

        return response()->json([
            'daily_word' => (new DailyWordResource($dailyWord))->resolve($request),
            'exercises' => ExerciseResource::collection($exercises)->resolve($request),
            'progress' => $stats,
        ]);
    }
}
