<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the first administrator from .env:
 *   SEED_ADMIN_ID, SEED_ADMIN_NAME, SEED_ADMIN_EMAIL, SEED_ADMIN_PASSWORD
 * Without SEED_ADMIN_PASSWORD a random password is generated and printed once.
 * An existing account with that ID is left untouched.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $id = strtoupper(env('SEED_ADMIN_ID', 'EC/ADMIN/001'));

        if (User::where('school_id', $id)->exists()) {
            $this->command?->info("Admin {$id} already exists; left unchanged.");

            return;
        }

        [$first, $last] = array_pad(explode(' ', env('SEED_ADMIN_NAME', 'Electoral Commission'), 2), 2, 'Admin');
        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(14, symbols: false);

        User::forceCreate([
            'firstName' => $first,
            'lastName' => $last,
            'school_id' => $id,
            'email' => env('SEED_ADMIN_EMAIL'),
            'gender' => 'male',
            'role' => 'admin',
            'evotepassword' => Str::random(12),
            'password' => $password,
        ]);

        $this->command?->warn("Administrator created → staff login ID: {$id}".(env('SEED_ADMIN_PASSWORD') ? '' : "  password: {$password}  (shown once, change it after signing in)"));
    }
}
