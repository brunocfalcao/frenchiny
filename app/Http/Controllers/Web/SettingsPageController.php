<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAiSettingsRequest;
use App\Services\Ai\AiSettingsManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsPageController extends Controller
{
    public function edit(AiSettingsManager $settings): View
    {
        return view('settings', [
            'summary' => $settings->summary(),
        ]);
    }

    public function update(UpdateAiSettingsRequest $request, AiSettingsManager $settings): RedirectResponse
    {
        $settings->save($request->validated());

        return redirect()->route('web.settings.edit')->with('status', 'Réglages IA enregistrés.');
    }
}
