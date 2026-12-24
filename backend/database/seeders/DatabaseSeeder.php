<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            MediaSeeder::class,
            SettingsSeeder::class,
            BranchSeeder::class,
            CatalogSeeder::class,
            ScheduleSeeder::class,
            PageSeeder::class,
            PostSeeder::class,
            NavigationSeeder::class,
            ReviewsSeeder::class,
        ]);
    }
}
