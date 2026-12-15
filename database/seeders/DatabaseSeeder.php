<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MovieSeeder::class);

        if (filter_var(env('CINEMA_DEMO_DATA', false), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoCinemaSeeder::class);
        }

        if (env('CINEMA_ADMIN_NAME') || env('CINEMA_ADMIN_EMAIL') || env('CINEMA_ADMIN_PASSWORD')) {
            $this->call(AdminUserSeeder::class);
        }
    }
}
