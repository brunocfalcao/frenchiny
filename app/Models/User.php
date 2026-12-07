<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'device_id',
        'learning_language',
        'fallback_language',
        'name',
        'email',
        'password',
    ];

    public function learningLanguage(): string
    {
        return \App\Services\Learning\LanguageCatalog::normalize(
            $this->learning_language,
            \App\Services\Learning\LanguageCatalog::DEFAULT_LEARNING,
        );
    }

    public function fallbackLanguage(): string
    {
        $learning = $this->learningLanguage();
        $fallback = \App\Services\Learning\LanguageCatalog::normalize(
            $this->fallback_language,
            \App\Services\Learning\LanguageCatalog::DEFAULT_FALLBACK,
        );

        if ($fallback === $learning) {
            return $learning === 'en' ? 'fr' : 'en';
        }

        return $fallback;
    }

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return HasMany<ExerciseReview, $this> */
    public function exerciseReviews(): HasMany
    {
        return $this->hasMany(ExerciseReview::class);
    }

    /** @return HasMany<ExerciseAttempt, $this> */
    public function exerciseAttempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }
}
