<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_weekly_schedules')) return;
        Schema::create('staff_weekly_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday')->comment('0=Sunday through 6=Saturday');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();
            $table->unique(['user_id', 'weekday'], 'uq_weekly_schedule_user_day');
            $table->index(['weekday', 'starts_at'], 'staff_weekly_schedules_day_start_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_weekly_schedules');
    }
};
