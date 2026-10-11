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
     * Seed the application's database with demo accounts (password: "password").
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo seeders must never run in production. Use `php artisan app:create-admin` instead.');
        }

        if (! User::query()->where('email', 'admin@example.com')->exists()) {
            User::factory()->admin()->create([
                'name' => 'Admin User',
                'username' => 'demo-admin',
                'email' => 'admin@example.com',
            ]);
        }

        if (! User::query()->where('email', 'customer@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Customer User',
                'username' => 'demo-customer',
                'email' => 'customer@example.com',
            ]);
        }

        $this->call(SiteContentSeeder::class);
    }
}
