<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\AiSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'provider_keys' => ['nullable', 'array'],
            'lanes' => ['nullable', 'array'],
        ];

        foreach (AiSetting::PROVIDERS as $provider) {
            $rules["provider_keys.{$provider}"] = ['nullable', 'string', 'max:400'];
        }

        foreach (AiSetting::CAPABILITIES as $cap) {
            foreach (AiSetting::SLOTS as $slot) {
                $prefix = "lanes.{$cap}.{$slot}";
                $rules[$prefix] = ['nullable', 'array'];
                $rules["{$prefix}.provider"] = ['nullable', 'string', Rule::in(AiSetting::PROVIDERS)];
                $rules["{$prefix}.model"] = ['nullable', 'string', 'max:120'];
                $rules["{$prefix}.effort"] = ['nullable', 'string', Rule::in(AiSetting::EFFORTS)];
                $rules["{$prefix}.custom_api_key"] = ['nullable', 'string', 'max:400'];
                $rules["{$prefix}.clear"] = ['nullable', 'boolean'];
                $rules["{$prefix}.clear_custom_key"] = ['nullable', 'boolean'];
            }
        }

        return $rules;
    }
}
