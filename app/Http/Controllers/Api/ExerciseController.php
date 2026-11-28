<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateExercisesRequest;
use App\Http\Requests\NextPracticeRequest;
use App\Http\Requests\SubmitAnswerRequest;
use App\Http\Resources\ExerciseResource;
use App\Models\Exercise;
use App\Models\User;
use App\Services\Learning\DailyLearningService;
use App\Services\Learning\ExerciseSpeechService;
use App\Services\Learning\SpacedReviewService;
use App\Services\Workflows\FrenchinyWorkflows;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExerciseController extends Controller
{
    public function answer(
        SubmitAnswerRequest $request,
        Exercise $exercise,
        SpacedReviewService $reviews,
        DailyLearningService $learning,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $chosen = $request->string('chosen_option')->trim()->toString();

        $outcome = $reviews->recordAnswer($user, $exercise, $chosen);
        $stats = $learning->statsFor($user);

        return response()->json([
            'correct' => $outcome['is_correct'],
            'chosen_option' => $chosen,
            'missing_word' => $exercise->missing_word,
            'full_sentence' => $exercise->full_sentence,
            'explanation_fr' => $exercise->explanation_fr,
            'verb_infinitive' => $exercise->verb_infinitive,
            'category' => $exercise->category,
            'mastery_level' => $outcome['review']->mastery_level,
            'progress' => $stats,
        ]);
    }

    public function nextBatch(NextPracticeRequest $request, DailyLearningService $learning): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var list<int> $excludeIds */
        $excludeIds = array_values(array_map('intval', (array) $request->input('exclude_ids', [])));
        $mistakesOnly = $request->boolean('mistakes_only', false);
        $limit = (int) $request->input('limit', config('frenchiny.practice_batch_size', 5));

        $exercises = $learning->pickExercisesFor($user, $limit, $excludeIds, $mistakesOnly);

        return response()->json([
            'exercises' => ExerciseResource::collection($exercises)->resolve($request),
            'progress' => $learning->statsFor($user),
        ]);
    }

    public function generate(GenerateExercisesRequest $request, FrenchinyWorkflows $workflows): JsonResponse
    {
        $count = (int) $request->input('count', config('frenchiny.generation_batch_size', 8));
        $topic = $request->string('focus_topic')->trim()->toString();

        $workflow = $workflows->generateExerciseBatch($count, $topic !== '' ? $topic : null);

        return response()->json([
            'queued' => $workflow !== null,
            'workflow_id' => $workflow?->id,
            'is_generating' => $workflows->isGeneratingExercises(),
        ], 202);
    }

    public function speech(Request $request, Exercise $exercise, ExerciseSpeechService $speech): Response
    {
        $mode = $request->query('mode') === 'blank' ? 'blank' : 'full';
        $lang = $request->query('lang') === 'en' ? 'en' : 'fr';

        $audioBytes = $speech->audioFor($exercise, $mode, $lang);

        return response($audioBytes, 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
