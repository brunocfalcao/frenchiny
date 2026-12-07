<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DailyHistoryDayResource;
use App\Models\User;
use App\Services\Learning\DailyLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyHistoryController extends Controller
{
    public function __invoke(Request $request, DailyLearningService $learning): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'language' => $user->learningLanguage(),
            'days' => DailyHistoryDayResource::collection($learning->recentDaysFor($user, 7))->resolve($request),
        ]);
    }
}
