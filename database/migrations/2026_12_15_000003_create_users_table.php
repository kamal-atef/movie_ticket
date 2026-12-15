<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('full_name', 120);
                $table->string('email', 190)->unique();
                $table->string('password_hash');
                $table->enum('role', ['admin', 'customer', 'cashier', 'usher', 'manager'])->default('customer');
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('phone', 30)->nullable();
                $table->decimal('monthly_salary', 10, 2)->default(0);
                $table->boolean('active')->default(true);
                $table->timestamp('created_at')->useCurrent();
                $table->softDeletes();
                $table->index(['role', 'branch_id', 'active'], 'users_role_branch_active_index');
            });
            return;
        }
        if (!Schema::hasColumn('users', 'monthly_salary')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->decimal('monthly_salary', 10, 2)->default(0)->after('phone');
            });
        }
        if (!Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
