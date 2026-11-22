<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * php artisan db:seed
 *
 * Always: settings row + the first administrator.
 * Demo data (voters, elections, candidates, votes, nominations) only on a
 * local/testing environment or when SEED_DEMO=true. Never on production by accident.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([SettingsSeeder::class, AdminSeeder::class]);

        if (app()->environment('local', 'testing') || filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoSeeder::class);
        } else {
            $this->command?->info('Skipping demo data (set SEED_DEMO=true to include it).');
        }
    }
}
