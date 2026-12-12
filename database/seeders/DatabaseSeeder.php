<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Creates the first admin from ADMIN_* in .env. With no ADMIN_PASSWORD, a random one is printed once. */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        if (User::where('email', $email)->exists()) {
            $this->command?->info("Admin {$email} already exists.");

            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
        User::create(['name' => env('ADMIN_NAME', 'Administrator'), 'email' => $email, 'password' => $password, 'role' => 'admin', 'is_active' => true]);

        $this->command?->info("Admin created: {$email}");
        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Generated password (shown once, change it after signing in): {$password}");
        }
    }
}
