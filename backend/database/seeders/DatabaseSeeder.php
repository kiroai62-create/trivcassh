<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Resilient: each seeder is isolated. Admin (DemoUserSeeder) runs EARLY and
        // is self-sufficient, so even if a later seeder fails, admin login still works.
        // Production gets configuration only: no demo accounts, no fake bookings/reviews.
        // Create the first admin with `php artisan trivcash:create-admin you@company.com`.
        $seeders = app()->environment('production')
            ? [
                RolePermissionSeeder::class,
                SettingsSeeder::class,
                ProviderSeeder::class,
                AiProviderSeeder::class,
                LegalPageSeeder::class,
                HomepageSeeder::class,
            ]
            : [
                RolePermissionSeeder::class,
                DemoUserSeeder::class,   // <-- admin + user created up front, guaranteed
                SettingsSeeder::class,
                ProviderSeeder::class,
                AiProviderSeeder::class,
                LegalPageSeeder::class,
                HomepageSeeder::class,
                DemoDataSeeder::class,
            ];

        foreach ($seeders as $seeder) {
            try {
                $this->call($seeder);
            } catch (\Throwable $e) {
                $this->command?->warn("Seeder {$seeder} failed (skipped): ".$e->getMessage());
            }
        }
    }
}
