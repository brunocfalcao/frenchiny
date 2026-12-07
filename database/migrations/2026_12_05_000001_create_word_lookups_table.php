<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('word_lookups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('language', 8)->default('fr');
            $table->string('query_word', 120);
            $table->string('normalized_word', 120);
            $table->string('status', 16)->default('generating');
            $table->string('canonical_word', 160)->nullable();
            $table->string('part_of_speech', 80)->nullable();
            $table->text('meaning')->nullable();
            $table->json('sentences')->nullable();
            $table->json('translations')->nullable();
            $table->string('source', 16)->default('ai');
            $table->string('error_message', 255)->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'language', 'normalized_word']);
            $table->index(['user_id', 'language', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('word_lookups');
    }
};
