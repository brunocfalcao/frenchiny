<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_words', function (Blueprint $table): void {
            $table->id();
            $table->date('word_date')->unique();
            $table->string('word', 120);
            $table->string('part_of_speech', 80);
            $table->string('level', 16)->default('B1');
            $table->text('definition_fr');
            $table->text('example_sentence_fr');
            $table->text('usage_note_fr');
            $table->string('source', 20)->default('seed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_words');
    }
};
