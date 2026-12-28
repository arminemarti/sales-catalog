<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            [
                'code' => 'AM',
                'name' => 'Armenia',
                'is_active' => true,
            ],
        ];

        foreach ($regions as $region) {
            DB::table('regions')->updateOrInsert(
                ['code' => $region['code']],
                [
                    ...$region,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}