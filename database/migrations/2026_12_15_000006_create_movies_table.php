<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('movies')) return;
        Schema::create('movies', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('title_ar', 180)->nullable();
            $table->text('synopsis');
            $table->text('synopsis_ar')->nullable();
            $table->string('genre', 80);
            $table->string('language', 60)->default('English');
            $table->string('rating', 20)->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->date('release_date')->nullable();
            $table->string('poster_path')->nullable();
            $table->string('trailer_url', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
            $table->index(['active', 'title'], 'movies_active_title_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movies');
    }
};
