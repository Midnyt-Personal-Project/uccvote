<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Setting::exists()) {
            Setting::create(['normal_mode' => true, 'school_network_restriction' => false, 'notification' => 'email']);
        }
    }
}
