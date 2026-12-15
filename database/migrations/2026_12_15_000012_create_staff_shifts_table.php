<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_shifts')) return;
        Schema::create('staff_shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->decimal('cash_opening', 10, 2)->default(0);
            $table->decimal('cash_closing', 10, 2)->nullable();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->softDeletes();
            $table->index(['branch_id', 'starts_at', 'status'], 'staff_shifts_branch_start_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_shifts');
    }
};
