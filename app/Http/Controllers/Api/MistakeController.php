<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MistakeResource;
use App\Models\ExerciseReview;
use App\Models\User;
use App\Services\Learning\DailyLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MistakeController extends Controller
{
    public function index(Request $request, DailyLearningService $learning): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $language = $user->learningLanguage();

        $mistakes = ExerciseReview::query()
            ->with('exercise')
            ->where('user_id', $user->id)
            ->needsAttention()
            ->whereHas('exercise', fn ($q) => $q->where('language', $language))
            ->orderByDesc('last_answered_at')
            ->limit(40)
            ->get();

        return response()->json([
            'language' => $language,
            'mistakes' => MistakeResource::collection($mistakes)->resolve($request),
            'progress' => $learning->statsFor($user, $language),
        ]);
    }
}
