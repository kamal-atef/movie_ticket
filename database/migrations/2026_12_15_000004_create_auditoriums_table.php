<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('auditoriums')) return;
        Schema::create('auditoriums', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name', 100);
            $table->enum('screen_type', ['standard', 'imax', '4dx', 'vip'])->default('standard');
            $table->unsignedSmallInteger('total_rows')->default(8);
            $table->unsignedSmallInteger('seats_per_row')->default(12);
            $table->boolean('active')->default(true);
            $table->softDeletes();
            $table->unique(['branch_id', 'name'], 'uq_auditorium_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoriums');
    }
};
