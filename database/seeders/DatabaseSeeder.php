<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $username = (string) config('pos.admin_username');
        $email = (string) config('pos.admin_email');
        $password = (string) config('pos.admin_password');

        if ($username === '' || $email === '' || strlen($password) < 12 || $password === 'ChangeThisBeforeSeeding!') {
            throw new RuntimeException(
                'Set POS_ADMIN_USERNAME, POS_ADMIN_EMAIL, and a unique POS_ADMIN_PASSWORD (at least 12 characters) before seeding.'
            );
        }

        User::firstOrCreate(
            ['username' => $username],
            [
                'name' => 'POS Administrator',
                'full_name' => 'POS Administrator',
                'email' => $email,
                'password' => $password,
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}
