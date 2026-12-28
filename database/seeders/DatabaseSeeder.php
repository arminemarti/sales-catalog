<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DirectionSeeder::class,
            ProductSeeder::class,
            RegionSeeder::class,
            LanguageSeeder::class,
            UserSeeder::class,
        ]);
    }
}