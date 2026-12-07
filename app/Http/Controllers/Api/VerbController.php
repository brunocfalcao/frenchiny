<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExerciseResource;
use App\Models\User;
use App\Services\Learning\DailyLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class VerbController extends Controller
{
    public function index(Request $request, DailyLearningService $learning): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $tracks = array_map(function (array $track) use ($request): array {
            /** @var Collection<int, \App\Models\Exercise> $exercises */
            $exercises = $track['exercises'];
            $track['exercises'] = ExerciseResource::collection($exercises)->resolve($request);

            return $track;
        }, $learning->verbTracksFor($user));

        return response()->json([
            'tracks' => $tracks,
            'progress' => $learning->statsFor($user),
        ]);
    }
}
