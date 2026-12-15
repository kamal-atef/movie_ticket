<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('showtimes')) return;
        Schema::create('showtimes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movie_id')->constrained('movies')->restrictOnDelete();
            $table->foreignId('auditorium_id')->constrained('auditoriums')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->decimal('ticket_price', 10, 2);
            $table->enum('status', ['scheduled', 'cancelled', 'completed'])->default('scheduled');
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
            $table->index(['starts_at', 'status', 'auditorium_id'], 'showtimes_start_status_hall_index');
            $table->index(['movie_id', 'starts_at'], 'showtimes_movie_start_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showtimes');
    }
};
