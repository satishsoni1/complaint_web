<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DivisionSeeder::class,
            UserSeeder::class,
            EmployeeSeeder::class,
            ComplaintCategorySeeder::class,
            SettingSeeder::class,
            ComplaintSeeder::class,
            AnalyticsSeeder::class,
            WardSeeder::class,
        ]);
    }
}
