<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table): void {
            $table->id();
            $table->text('sentence_with_blank');
            $table->text('full_sentence');
            $table->string('missing_word', 120);
            $table->json('options');
            $table->string('verb_infinitive', 120)->nullable();
            $table->string('category', 60)->default('verbe');
            $table->string('difficulty', 16)->default('B1');
            $table->text('explanation_fr');
            $table->string('content_hash', 64)->unique();
            $table->string('source', 20)->default('seed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
