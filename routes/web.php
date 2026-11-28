<?php

declare(strict_types=1);

use App\Http\Controllers\Web\SettingsPageController;
use App\Http\Middleware\ProtectWebSettings;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/settings');

Route::middleware(ProtectWebSettings::class)->group(function (): void {
    Route::get('/settings', [SettingsPageController::class, 'edit'])->name('web.settings.edit');
    Route::post('/settings', [SettingsPageController::class, 'update'])->name('web.settings.update');
});
