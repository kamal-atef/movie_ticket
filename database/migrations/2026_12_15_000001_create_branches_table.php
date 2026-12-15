<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('branches')) return;
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 140);
            $table->string('code', 30)->unique();
            $table->string('address');
            $table->string('phone', 30)->nullable();
            $table->string('timezone', 64)->default('Africa/Cairo');
            $table->decimal('ticket_price', 10, 2)->default(150);
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
