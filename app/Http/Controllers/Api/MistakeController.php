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

        $mistakes = ExerciseReview::query()
            ->with('exercise')
            ->where('user_id', $user->id)
            ->needsAttention()
            ->orderByDesc('last_answered_at')
            ->limit(40)
            ->get();

        return response()->json([
            'mistakes' => MistakeResource::collection($mistakes)->resolve($request),
            'progress' => $learning->statsFor($user),
        ]);
    }
}
