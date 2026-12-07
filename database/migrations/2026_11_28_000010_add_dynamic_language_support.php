<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('learning_language', 8)->default('fr')->after('device_id');
            $table->string('fallback_language', 8)->default('en')->after('learning_language');
        });

        Schema::table('daily_words', function (Blueprint $table): void {
            $table->string('language', 8)->default('fr')->after('id');
            $table->json('translations')->nullable()->after('mini_drill');
            $table->dropUnique('daily_words_word_date_unique');
            $table->unique(['language', 'word_date'], 'daily_words_language_word_date_unique');
            $table->index('language');
        });

        Schema::table('exercises', function (Blueprint $table): void {
            $table->string('language', 8)->default('fr')->after('id');
            $table->json('translations')->nullable()->after('explanation_fr');
            $table->dropUnique('exercises_content_hash_unique');
            $table->unique(['language', 'content_hash'], 'exercises_language_content_hash_unique');
            $table->index(['language', 'category']);
        });

        // Preserve existing English translations inside the universal translations map.
        DB::table('exercises')->whereNotNull('sentence_en')->orderBy('id')->chunk(100, function ($rows): void {
            foreach ($rows as $row) {
                $existing = is_string($row->translations) ? json_decode($row->translations, true) : [];
                $map = is_array($existing) ? $existing : [];
                if (! isset($map['en'])) {
                    $map['en'] = [
                        'sentence' => $row->sentence_en,
                    ];
                    DB::table('exercises')
                        ->where('id', $row->id)
                        ->update(['translations' => json_encode($map, JSON_UNESCAPED_UNICODE)]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table): void {
            $table->dropIndex(['language', 'category']);
            $table->dropUnique('exercises_language_content_hash_unique');
            $table->unique('content_hash', 'exercises_content_hash_unique');
            $table->dropColumn(['language', 'translations']);
        });

        Schema::table('daily_words', function (Blueprint $table): void {
            $table->dropIndex(['language']);
            $table->dropUnique('daily_words_language_word_date_unique');
            $table->unique('word_date', 'daily_words_word_date_unique');
            $table->dropColumn(['language', 'translations']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['learning_language', 'fallback_language']);
        });
    }
};
