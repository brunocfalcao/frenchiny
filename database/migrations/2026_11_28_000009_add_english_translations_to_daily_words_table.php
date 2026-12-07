<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_words', function (Blueprint $table): void {
            $table->string('word_en', 160)->nullable()->after('word');
            $table->string('part_of_speech_en', 80)->nullable()->after('part_of_speech');
            $table->text('definition_en')->nullable()->after('definition_fr');
            $table->json('synonyms_en')->nullable()->after('synonyms_fr');
            $table->text('trap_en')->nullable()->after('trap_fr');
            $table->text('usage_note_en')->nullable()->after('usage_note_fr');
        });
    }

    public function down(): void
    {
        Schema::table('daily_words', function (Blueprint $table): void {
            $table->dropColumn([
                'word_en',
                'part_of_speech_en',
                'definition_en',
                'synonyms_en',
                'trap_en',
                'usage_note_en',
            ]);
        });
    }
};
