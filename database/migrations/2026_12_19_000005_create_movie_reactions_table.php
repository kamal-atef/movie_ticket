<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('movie_reactions')) return;
        Schema::create('movie_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reaction', 10);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['movie_id', 'user_id'], 'movie_reactions_movie_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movie_reactions');
    }
};
