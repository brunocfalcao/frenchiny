<?php

declare(strict_types=1);

use App\Http\Controllers\Api\DailyHistoryController;
use App\Http\Controllers\Api\DeviceAuthController;
use App\Http\Controllers\Api\ExerciseController;
use App\Http\Controllers\Api\LanguageController;
use App\Http\Controllers\Api\MistakeController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\TodayController;
use App\Http\Controllers\Api\VerbController;
use App\Http\Controllers\Api\WordController;
use App\Http\Controllers\Api\WordLookupController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/device', [DeviceAuthController::class, 'store'])->name('api.auth.device');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/today', TodayController::class)->name('api.today');
    Route::get('/today/history', DailyHistoryController::class)->name('api.today.history');
    Route::get('/languages', [LanguageController::class, 'index'])->name('api.languages.index');
    Route::put('/preferences/language', [LanguageController::class, 'update'])->name('api.preferences.language');
    Route::post('/exercises/{exercise}/answer', [ExerciseController::class, 'answer'])->name('api.exercises.answer');
    Route::post('/exercises/{exercise}/translate', [ExerciseController::class, 'translate'])->name('api.exercises.translate');
    Route::get('/exercises/{exercise}/speech', [ExerciseController::class, 'speech'])->name('api.exercises.speech');
    Route::post('/practice/next', [ExerciseController::class, 'nextBatch'])->name('api.practice.next');
    Route::post('/exercises/generate', [ExerciseController::class, 'generate'])->name('api.exercises.generate');
    Route::get('/words', [WordController::class, 'index'])->name('api.words.index');
    Route::post('/words/{dailyWord}/translate', [WordController::class, 'translate'])->name('api.words.translate');
    Route::get('/words/{dailyWord}/image', [WordController::class, 'image'])->name('api.words.image');
    Route::get('/words/{dailyWord}/speech', [WordController::class, 'speech'])->name('api.words.speech');
    Route::get('/word-lookups', [WordLookupController::class, 'index'])->name('api.word-lookups.index');
    Route::post('/word-lookups', [WordLookupController::class, 'store'])->name('api.word-lookups.store');
    Route::get('/word-lookups/{wordLookup}', [WordLookupController::class, 'show'])->name('api.word-lookups.show');
    Route::post('/word-lookups/{wordLookup}/retry', [WordLookupController::class, 'retry'])->name('api.word-lookups.retry');
    Route::post('/word-lookups/{wordLookup}/translate', [WordLookupController::class, 'translate'])->name('api.word-lookups.translate');
    Route::get('/word-lookups/{wordLookup}/speech', [WordLookupController::class, 'speech'])->name('api.word-lookups.speech');
    Route::delete('/word-lookups/{wordLookup}', [WordLookupController::class, 'destroy'])->name('api.word-lookups.destroy');
    Route::get('/verbs', [VerbController::class, 'index'])->name('api.verbs.index');
    Route::get('/mistakes', [MistakeController::class, 'index'])->name('api.mistakes.index');
    Route::get('/settings', [SettingsController::class, 'show'])->name('api.settings.show');
    Route::put('/settings', [SettingsController::class, 'update'])->name('api.settings.update');
});
