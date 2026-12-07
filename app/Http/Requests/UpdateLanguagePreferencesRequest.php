<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Learning\LanguageCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLanguagePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $codes = LanguageCatalog::codes();

        return [
            'learning_language' => ['required', 'string', Rule::in($codes)],
            'fallback_language' => ['required', 'string', Rule::in($codes), 'different:learning_language'],
        ];
    }
}
