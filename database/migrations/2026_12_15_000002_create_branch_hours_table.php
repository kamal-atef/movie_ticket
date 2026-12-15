<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('branch_hours')) return;
        Schema::create('branch_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday')->comment('0=Sunday through 6=Saturday');
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->softDeletes();
            $table->unique(['branch_id', 'weekday'], 'uq_branch_weekday');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_hours');
    }
};
