<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('DEFAULT_ADMIN_PASSWORD');

        if (app()->isProduction() && (! is_string($password) || strlen($password) < 12)) {
            throw new RuntimeException('Set DEFAULT_ADMIN_PASSWORD (at least 12 characters) before seeding the admin user in production.');
        }

        $admin = User::query()->firstOrCreate(
            ['email' => env('DEFAULT_ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => env('DEFAULT_ADMIN_NAME', 'Super Admin'),
                'phone' => '01700000001',
                'password' => $password ?: 'password',
                'user_type' => UserType::Admin,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );

        if (! $admin->hasRole('Super Admin')) {
            $admin->assignRole('Super Admin');
        }
    }
}
