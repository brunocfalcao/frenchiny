<?php

declare(strict_types=1);

use App\Http\Controllers\Api\DeviceAuthController;
use App\Http\Controllers\Api\ExerciseController;
use App\Http\Controllers\Api\MistakeController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\TodayController;
use App\Http\Controllers\Api\WordController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/device', [DeviceAuthController::class, 'store'])->name('api.auth.device');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/today', TodayController::class)->name('api.today');
    Route::post('/exercises/{exercise}/answer', [ExerciseController::class, 'answer'])->name('api.exercises.answer');
    Route::get('/exercises/{exercise}/speech', [ExerciseController::class, 'speech'])->name('api.exercises.speech');
    Route::post('/practice/next', [ExerciseController::class, 'nextBatch'])->name('api.practice.next');
    Route::post('/exercises/generate', [ExerciseController::class, 'generate'])->name('api.exercises.generate');
    Route::get('/words', [WordController::class, 'index'])->name('api.words.index');
    Route::get('/mistakes', [MistakeController::class, 'index'])->name('api.mistakes.index');
    Route::get('/settings', [SettingsController::class, 'show'])->name('api.settings.show');
    Route::put('/settings', [SettingsController::class, 'update'])->name('api.settings.update');
});
