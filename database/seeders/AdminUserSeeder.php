<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) env('CINEMA_ADMIN_NAME'));
        $email = strtolower(trim((string) env('CINEMA_ADMIN_EMAIL')));
        $password = (string) env('CINEMA_ADMIN_PASSWORD');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
            throw new RuntimeException('Set CINEMA_ADMIN_NAME, a valid CINEMA_ADMIN_EMAIL, and a CINEMA_ADMIN_PASSWORD of at least 12 characters before seeding the administrator.');
        }

        $existing = DB::table('users')->where('email', $email)->first();
        if ($existing) {
            if ($existing->role !== 'admin') {
                throw new RuntimeException('The configured administrator email already belongs to a non-admin user.');
            }
            return;
        }

        DB::table('users')->insert([
            'full_name' => $name,
            'email' => $email,
            'password_hash' => Hash::make($password),
            'role' => 'admin',
            'branch_id' => null,
            'monthly_salary' => 0,
            'active' => true,
            'created_at' => now(),
        ]);
    }
}
