<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Ai\AiSettingsManager;
use App\Services\Ai\FrenchAiClient;
use App\Services\Ai\FrenchImageClient;
use App\Services\Ai\FrenchSpeechClient;
use App\Services\Ai\RoutedFrenchAiClient;
use App\Services\Ai\RoutedFrenchImageClient;
use App\Services\Ai\RoutedFrenchSpeechClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiSettingsManager::class);

        $this->app->singleton(FrenchAiClient::class, function ($app): FrenchAiClient {
            return new RoutedFrenchAiClient($app->make(AiSettingsManager::class));
        });

        $this->app->singleton(FrenchSpeechClient::class, function ($app): FrenchSpeechClient {
            return new RoutedFrenchSpeechClient($app->make(AiSettingsManager::class));
        });

        $this->app->singleton(FrenchImageClient::class, function ($app): FrenchImageClient {
            return new RoutedFrenchImageClient($app->make(AiSettingsManager::class));
        });
    }

    public function boot(): void
    {
        //
    }
}
