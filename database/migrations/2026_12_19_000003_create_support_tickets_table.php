<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_tickets')) return;
        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 180);
            $table->text('message');
            $table->enum('status', ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'])->default('open');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['branch_id', 'status', 'updated_at'], 'support_tickets_branch_status_updated_index');
            $table->index(['customer_id', 'status', 'updated_at'], 'support_tickets_customer_status_updated_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
