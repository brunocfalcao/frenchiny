<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWordLookupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'word' => ['required', 'string', 'min:1', 'max:120'],
        ];
    }

    public function word(): string
    {
        $raw = (string) $this->validated('word');
        $collapsed = preg_replace('/\s+/u', ' ', trim($raw));

        return is_string($collapsed) ? $collapsed : trim($raw);
    }
}
