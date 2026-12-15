<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payments')) return;
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->enum('provider', ['paymob', 'cashier']);
            $table->string('provider_reference', 120)->nullable();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('EGP');
            $table->enum('status', ['initiated', 'paid', 'failed', 'refunded', 'cash_collected'])->default('initiated');
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();
            $table->unique(['provider', 'provider_reference'], 'uq_payment_provider_ref');
            $table->index(['status', 'created_at'], 'payments_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
