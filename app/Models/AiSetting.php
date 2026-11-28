<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $capability
 * @property string $slot
 * @property string $provider
 * @property string $model
 * @property string $effort
 * @property ?string $custom_api_key
 */
class AiSetting extends Model
{
    public const string CAP_TEXT = 'text';

    public const string CAP_VOICE = 'voice';

    public const string CAP_IMAGES = 'images';

    /** @var list<string> */
    public const array CAPABILITIES = [self::CAP_TEXT, self::CAP_VOICE, self::CAP_IMAGES];

    public const string SLOT_PRIMARY = 'primary';

    public const string SLOT_FALLBACK = 'fallback';

    /** @var list<string> */
    public const array SLOTS = [self::SLOT_PRIMARY, self::SLOT_FALLBACK];

    /** @var list<string> */
    public const array PROVIDERS = ['openai', 'anthropic', 'google', 'elevenlabs'];

    /** @var list<string> */
    public const array EFFORTS = ['none', 'minimal', 'low', 'medium', 'high', 'xhigh', 'max'];

    /** @var list<string> */
    protected $fillable = [
        'capability',
        'slot',
        'provider',
        'model',
        'effort',
        'custom_api_key',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'custom_api_key' => 'encrypted',
        ];
    }
}
