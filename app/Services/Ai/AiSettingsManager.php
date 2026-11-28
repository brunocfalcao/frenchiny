<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiProviderKey;
use App\Models\AiSetting;
use Illuminate\Support\Facades\DB;

class AiSettingsManager
{
    /** @return array<string, array{label: string, capabilities: list<string>, models: list<array{id: string, label: string, capabilities: list<string>}>}> */
    public function catalog(): array
    {
        return [
            'openai' => [
                'label' => 'GPT (OpenAI)',
                'capabilities' => ['text', 'voice', 'images'],
                'models' => [
                    ['id' => 'gpt-6.2-sol', 'label' => 'GPT 6.2-Sol', 'capabilities' => ['text', 'voice', 'images']],
                    ['id' => 'gpt-5.2', 'label' => 'GPT 5.2', 'capabilities' => ['text', 'images']],
                    ['id' => 'gpt-4o-mini-tts', 'label' => 'GPT-4o Mini TTS', 'capabilities' => ['voice']],
                    ['id' => 'gpt-image-1', 'label' => 'GPT Image 1', 'capabilities' => ['images']],
                ],
            ],
            'anthropic' => [
                'label' => 'Claude (Anthropic)',
                'capabilities' => ['text', 'images'],
                'models' => [
                    ['id' => 'claude-haiku-5-5', 'label' => 'Haiku 5.5', 'capabilities' => ['text', 'images']],
                    ['id' => 'claude-sonnet-5-5', 'label' => 'Sonnet 5.5', 'capabilities' => ['text', 'images']],
                    ['id' => 'claude-opus-5-5', 'label' => 'Opus 5.5', 'capabilities' => ['text', 'images']],
                ],
            ],
            'google' => [
                'label' => 'Gemini (Google)',
                'capabilities' => ['text', 'voice', 'images'],
                'models' => [
                    ['id' => 'gemini-hydrogen', 'label' => 'Gemini Hydrogen', 'capabilities' => ['text', 'voice', 'images']],
                    ['id' => 'gemini-3.8-flash', 'label' => 'Gemini 3.8 Flash', 'capabilities' => ['text', 'voice', 'images']],
                    ['id' => 'gemini-3.5-flash', 'label' => 'Gemini 3.5 Flash', 'capabilities' => ['text', 'images']],
                ],
            ],
            'elevenlabs' => [
                'label' => 'ElevenLabs',
                'capabilities' => ['voice'],
                'models' => [
                    ['id' => 'eleven_multilingual_v2', 'label' => 'ElevenLabs Multilingual v2', 'capabilities' => ['voice']],
                    ['id' => 'eleven_flash_v2_5', 'label' => 'ElevenLabs Flash v2.5', 'capabilities' => ['voice']],
                ],
            ],
        ];
    }

    /**
     * Resolves ordered active routes [primary, fallback?] for a capability.
     *
     * @return list<array{slot: string, provider: string, model: string, effort: string, api_key: string}>
     */
    public function routesFor(string $capability): array
    {
        $rows = AiSetting::query()
            ->where('capability', $capability)
            ->get()
            ->keyBy('slot');

        $routes = [];
        foreach (AiSetting::SLOTS as $slot) {
            /** @var ?AiSetting $row */
            $row = $rows->get($slot);
            if ($row === null) {
                continue;
            }

            $key = $this->resolveApiKey($row->provider, $row->custom_api_key);
            if ($key === '') {
                continue;
            }

            $routes[] = [
                'slot' => $slot,
                'provider' => $row->provider,
                'model' => $row->model,
                'effort' => $row->effort,
                'api_key' => $key,
            ];
        }

        if ($routes !== []) {
            return $routes;
        }

        return $this->envDefaultRoutesFor($capability);
    }

    public function resolveApiKey(string $provider, ?string $customSlotKey = null): string
    {
        if (is_string($customSlotKey) && trim($customSlotKey) !== '') {
            return trim($customSlotKey);
        }

        $saved = AiProviderKey::query()->where('provider', $provider)->first();
        if ($saved !== null && trim($saved->api_key) !== '') {
            return trim($saved->api_key);
        }

        return match ($provider) {
            'anthropic' => trim((string) config('frenchiny.ai.anthropic_api_key', '')),
            'openai' => trim((string) config('frenchiny.tts.openai_api_key', '')),
            'google' => trim((string) config('frenchiny.ai.google_api_key', '')),
            'elevenlabs' => trim((string) config('frenchiny.tts.elevenlabs_api_key', '')),
            default => '',
        };
    }

    /**
     * Sanitized payload for both web and mobile Settings pages (keys masked only).
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $savedKeys = AiProviderKey::query()->get()->keyBy('provider');
        $providers = [];

        foreach ($this->catalog() as $code => $meta) {
            $envKey = $this->resolveApiKey($code);
            $dbRow = $savedKeys->get($code);
            $hasDb = $dbRow !== null && trim($dbRow->api_key) !== '';
            $effective = $hasDb ? $dbRow->api_key : $envKey;

            $providers[$code] = [
                'code' => $code,
                'label' => $meta['label'],
                'capabilities' => $meta['capabilities'],
                'models' => $meta['models'],
                'has_key' => $effective !== '',
                'key_source' => $hasDb ? 'saved' : ($effective !== '' ? 'env' : 'missing'),
                'masked_key' => AiProviderKey::mask($effective),
            ];
        }

        $savedSettings = AiSetting::query()->get()->groupBy('capability');
        $lanes = [];

        foreach (AiSetting::CAPABILITIES as $cap) {
            $capRows = $savedSettings->get($cap, collect())->keyBy('slot');
            $defaults = $this->defaultLaneConfig($cap);

            $slotData = [];
            foreach (AiSetting::SLOTS as $slot) {
                /** @var ?AiSetting $row */
                $row = $capRows->get($slot);
                $fallbackDefault = $defaults[$slot];

                $slotData[$slot] = [
                    'configured' => $row !== null,
                    'provider' => $row?->provider ?? $fallbackDefault['provider'],
                    'model' => $row?->model ?? $fallbackDefault['model'],
                    'effort' => $row?->effort ?? $fallbackDefault['effort'],
                    'has_custom_key' => $row !== null && is_string($row->custom_api_key) && trim($row->custom_api_key) !== '',
                    'masked_custom_key' => AiProviderKey::mask($row?->custom_api_key),
                ];
            }

            $lanes[$cap] = $slotData;
        }

        return [
            'providers' => $providers,
            'lanes' => $lanes,
            'efforts' => AiSetting::EFFORTS,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function save(array $payload): void
    {
        DB::transaction(function () use ($payload): void {
            $providerKeys = $payload['provider_keys'] ?? [];
            if (is_array($providerKeys)) {
                foreach ($providerKeys as $provider => $value) {
                    if (! in_array($provider, AiSetting::PROVIDERS, true) || ! is_string($value)) {
                        continue;
                    }
                    $trimmed = trim($value);
                    if ($trimmed === '') {
                        continue;
                    }
                    AiProviderKey::query()->updateOrCreate(
                        ['provider' => $provider],
                        ['api_key' => $trimmed],
                    );
                }
            }

            $lanes = $payload['lanes'] ?? [];
            if (is_array($lanes)) {
                foreach (AiSetting::CAPABILITIES as $cap) {
                    $lane = $lanes[$cap] ?? null;
                    if (! is_array($lane)) {
                        continue;
                    }

                    foreach (AiSetting::SLOTS as $slot) {
                        $cfg = $lane[$slot] ?? null;
                        if (! is_array($cfg)) {
                            continue;
                        }

                        if (($cfg['clear'] ?? false) === true && $slot === AiSetting::SLOT_FALLBACK) {
                            AiSetting::query()
                                ->where('capability', $cap)
                                ->where('slot', $slot)
                                ->delete();

                            continue;
                        }

                        $provider = is_string($cfg['provider'] ?? null) ? trim($cfg['provider']) : '';
                        $model = is_string($cfg['model'] ?? null) ? trim($cfg['model']) : '';
                        $effort = is_string($cfg['effort'] ?? null) ? trim($cfg['effort']) : 'medium';

                        if ($provider === '' || $model === '') {
                            continue;
                        }

                        $existing = AiSetting::query()
                            ->where('capability', $cap)
                            ->where('slot', $slot)
                            ->first();

                        $customKey = $existing?->custom_api_key;
                        if (isset($cfg['custom_api_key']) && is_string($cfg['custom_api_key'])) {
                            $typed = trim($cfg['custom_api_key']);
                            if ($typed !== '') {
                                $customKey = $typed;
                            }
                        }
                        if (($cfg['clear_custom_key'] ?? false) === true) {
                            $customKey = null;
                        }

                        AiSetting::query()->updateOrCreate(
                            ['capability' => $cap, 'slot' => $slot],
                            [
                                'provider' => $provider,
                                'model' => $model,
                                'effort' => in_array($effort, AiSetting::EFFORTS, true) ? $effort : 'medium',
                                'custom_api_key' => $customKey,
                            ],
                        );
                    }
                }
            }
        });
    }

    /** @return list<array{slot: string, provider: string, model: string, effort: string, api_key: string}> */
    private function envDefaultRoutesFor(string $capability): array
    {
        if ($capability === AiSetting::CAP_VOICE) {
            $elevenKey = $this->resolveApiKey('elevenlabs');
            if ($elevenKey !== '') {
                return [[
                    'slot' => AiSetting::SLOT_PRIMARY,
                    'provider' => 'elevenlabs',
                    'model' => (string) config('frenchiny.tts.elevenlabs_model_id', 'eleven_multilingual_v2'),
                    'effort' => 'none',
                    'api_key' => $elevenKey,
                ]];
            }

            $openAiKey = $this->resolveApiKey('openai');
            if ($openAiKey !== '') {
                return [[
                    'slot' => AiSetting::SLOT_PRIMARY,
                    'provider' => 'openai',
                    'model' => (string) config('frenchiny.tts.model', 'gpt-4o-mini-tts'),
                    'effort' => 'none',
                    'api_key' => $openAiKey,
                ]];
            }

            return [];
        }

        $anthropicKey = $this->resolveApiKey('anthropic');
        if ($anthropicKey !== '') {
            return [[
                'slot' => AiSetting::SLOT_PRIMARY,
                'provider' => 'anthropic',
                'model' => (string) config('frenchiny.ai.anthropic_model', 'claude-haiku-5-5'),
                'effort' => 'medium',
                'api_key' => $anthropicKey,
            ]];
        }

        return [];
    }

    /** @return array<string, array{provider: string, model: string, effort: string}> */
    private function defaultLaneConfig(string $capability): array
    {
        return match ($capability) {
            AiSetting::CAP_VOICE => [
                AiSetting::SLOT_PRIMARY => ['provider' => 'elevenlabs', 'model' => 'eleven_multilingual_v2', 'effort' => 'none'],
                AiSetting::SLOT_FALLBACK => ['provider' => 'openai', 'model' => 'gpt-4o-mini-tts', 'effort' => 'none'],
            ],
            AiSetting::CAP_IMAGES => [
                AiSetting::SLOT_PRIMARY => ['provider' => 'google', 'model' => 'gemini-hydrogen', 'effort' => 'medium'],
                AiSetting::SLOT_FALLBACK => ['provider' => 'openai', 'model' => 'gpt-6.2-sol', 'effort' => 'medium'],
            ],
            default => [
                AiSetting::SLOT_PRIMARY => ['provider' => 'anthropic', 'model' => 'claude-haiku-5-5', 'effort' => 'medium'],
                AiSetting::SLOT_FALLBACK => ['provider' => 'openai', 'model' => 'gpt-6.2-sol', 'effort' => 'medium'],
            ],
        };
    }
}
