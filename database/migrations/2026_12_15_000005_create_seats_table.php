<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seats')) return;
        Schema::create('seats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('auditorium_id')->constrained('auditoriums')->cascadeOnDelete();
            $table->string('row_label', 5);
            $table->unsignedSmallInteger('seat_number');
            $table->enum('seat_type', ['standard', 'premium', 'accessible'])->default('standard');
            $table->boolean('active')->default(true);
            $table->softDeletes();
            $table->unique(['auditorium_id', 'row_label', 'seat_number'], 'uq_aud_seat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};
