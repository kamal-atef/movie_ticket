<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seat_holds')) return;
        Schema::create('seat_holds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('showtime_id')->constrained('showtimes')->cascadeOnDelete();
            $table->foreignId('seat_id')->constrained('seats')->restrictOnDelete();
            $table->dateTime('expires_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
            $table->unique(['showtime_id', 'seat_id'], 'uq_held_show_seat');
            $table->unique(['booking_id', 'seat_id'], 'uq_hold_booking_seat');
            $table->index('expires_at', 'seat_holds_expires_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_holds');
    }
};
