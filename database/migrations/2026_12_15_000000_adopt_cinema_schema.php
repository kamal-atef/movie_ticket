<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Historical compatibility migration. The cinema schema is now maintained
 * in one detailed create_*_table migration per table.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Intentionally empty; table definitions are split into individual files.
    }

    public function down(): void
    {
        // Preserve adopted database records during rollback.
    }
};
