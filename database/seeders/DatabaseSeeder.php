<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Hanya membuat akun administrator awal. Tidak ada data siswa dummy.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@alqudwah.local',
                'password' => env('SEED_ADMIN_PASSWORD') ?: 'Admin12345',
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}