<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAiSettingsRequest;
use App\Services\Ai\AiSettingsManager;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function show(AiSettingsManager $settings): JsonResponse
    {
        return response()->json($settings->summary());
    }

    public function update(UpdateAiSettingsRequest $request, AiSettingsManager $settings): JsonResponse
    {
        $settings->save($request->validated());

        return response()->json([
            'saved' => true,
            'settings' => $settings->summary(),
        ]);
    }
}
