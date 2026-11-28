<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $provider
 * @property string $api_key
 */
class AiProviderKey extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'provider',
        'api_key',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
        ];
    }

    public static function mask(?string $key): ?string
    {
        if ($key === null || trim($key) === '') {
            return null;
        }

        $clean = trim($key);
        $len = strlen($clean);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return substr($clean, 0, 4).'…'.substr($clean, -4);
    }
}
