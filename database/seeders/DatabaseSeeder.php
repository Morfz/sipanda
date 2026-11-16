<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Secara default, seeder menjalankan ProductionSeeder (bersih tanpa data dummy).
     * Jika parameter --demo diberikan atau APP_SEED_DEMO=true, maka memuat data dummy pengujian.
     */
    public function run(): void
    {
        $argv = $_SERVER['argv'] ?? [];
        $seedDemo = (bool) env('APP_SEED_DEMO', false) || in_array('--demo', $argv);

        if ($seedDemo) {
            $this->call([
                RoleAndUserSeeder::class,
                EmployeeSeeder::class,
                PhoneSeeder::class,
                PhoneLogSeeder::class,
            ]);
            return;
        }

        // Default bersih untuk produksi/instalasi baru
        $this->call([
            ProductionSeeder::class,
        ]);
    }
}
