<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DailyWordResource;
use App\Models\DailyWord;
use App\Services\Learning\DailyLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WordController extends Controller
{
    public function index(Request $request, DailyLearningService $learning): JsonResponse
    {
        $learning->resolveTodayWord();

        $words = DailyWord::query()
            ->whereDate('word_date', '<=', now()->toDateString())
            ->orderByDesc('word_date')
            ->limit(30)
            ->get();

        return response()->json([
            'words' => DailyWordResource::collection($words)->resolve($request),
        ]);
    }
}
