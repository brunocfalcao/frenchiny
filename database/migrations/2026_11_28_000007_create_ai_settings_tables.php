<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_provider_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 40)->unique();
            $table->text('api_key');
            $table->timestamps();
        });

        Schema::create('ai_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('capability', 32); // text | voice | images
            $table->string('slot', 24); // primary | fallback
            $table->string('provider', 40); // openai | anthropic | google | elevenlabs
            $table->string('model', 120);
            $table->string('effort', 24)->default('medium');
            $table->text('custom_api_key')->nullable(); // optional dedicated key for this slot (e.g. fallback key)
            $table->timestamps();

            $table->unique(['capability', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
        Schema::dropIfExists('ai_provider_keys');
    }
};
