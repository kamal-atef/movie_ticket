<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') return;
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','customer','cashier','usher','manager','customer_service') NOT NULL DEFAULT 'customer'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') return;
        DB::table('users')->where('role', 'customer_service')->update(['role' => 'customer']);
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','customer','cashier','usher','manager') NOT NULL DEFAULT 'customer'");
    }
};
