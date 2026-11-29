<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'admin@example.test';
        $password = config('portfolio.admin_password');

        if (! is_string($password) || mb_strlen($password) < 6 || strlen($password) > 72) {
            throw new RuntimeException('Set PORTFOLIO_ADMIN_PASSWORD to a password with at least 6 characters and at most 72 bytes.');
        }

        $admin = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Portfolio Admin',
                'password' => $password,
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );

        if (! $admin->is_admin) {
            throw new RuntimeException("A non-admin account already uses {$email}.");
        }

        if (! $admin->wasRecentlyCreated) {
            $this->command?->info("Administrator already exists: {$email}");

            return;
        }

        $this->command?->info('Administrator created. Sign in at /login.');
        $this->command?->line("Email: {$email}");
    }
}
