<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NextPracticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'exclude_ids' => ['nullable', 'array', 'max:50'],
            'exclude_ids.*' => ['integer'],
            'mistakes_only' => ['nullable', 'boolean'],
            'category' => ['nullable', 'string', 'max:60'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:12'],
        ];
    }
}
