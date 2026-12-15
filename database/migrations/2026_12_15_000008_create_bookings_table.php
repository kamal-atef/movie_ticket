<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings')) return;
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->char('booking_ref', 12)->unique();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_name', 120)->nullable();
            $table->string('guest_phone', 30)->nullable();
            $table->foreignId('showtime_id')->constrained('showtimes')->restrictOnDelete();
            $table->enum('status', ['pending_payment', 'confirmed', 'cancelled', 'expired', 'checked_in'])->default('pending_payment');
            $table->enum('payment_method', ['card', 'cash_at_cinema']);
            $table->enum('payment_status', ['unpaid', 'paid', 'cash_due', 'refunded', 'failed'])->default('unpaid');
            $table->decimal('total_amount', 10, 2);
            $table->dateTime('hold_expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
            $table->index(['created_at', 'payment_status', 'status'], 'bookings_created_payment_status_index');
            $table->index(['customer_id', 'created_at'], 'bookings_customer_created_index');
            $table->index(['status', 'hold_expires_at'], 'bookings_status_hold_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
