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
            $table->text('example_en')->nullable()->after('example_sentence_fr');
            $table->json('extra_examples')->nullable()->after('example_en');
            $table->json('synonyms_fr')->nullable()->after('extra_examples');
            $table->text('trap_fr')->nullable()->after('synonyms_fr');
            $table->text('visual_prompt')->nullable()->after('usage_note_fr');
            $table->string('image_path', 255)->nullable()->after('visual_prompt');
            $table->json('mini_drill')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('daily_words', function (Blueprint $table): void {
            $table->dropColumn([
                'example_en',
                'extra_examples',
                'synonyms_fr',
                'trap_fr',
                'visual_prompt',
                'image_path',
                'mini_drill',
            ]);
        });
    }
};
