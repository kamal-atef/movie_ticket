<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MovieSeeder::class);

        if (env('CINEMA_ADMIN_NAME') || env('CINEMA_ADMIN_EMAIL') || env('CINEMA_ADMIN_PASSWORD')) {
            $this->call(AdminUserSeeder::class);
        }
    }
}
