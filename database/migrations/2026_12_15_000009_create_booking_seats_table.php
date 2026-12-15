<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_seats')) return;
        Schema::create('booking_seats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('showtime_id')->constrained('showtimes')->cascadeOnDelete();
            $table->foreignId('seat_id')->constrained('seats')->restrictOnDelete();
            $table->decimal('unit_price', 10, 2);
            $table->softDeletes();
            $table->index(['showtime_id', 'seat_id'], 'booking_seats_showtime_seat_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_seats');
    }
};
