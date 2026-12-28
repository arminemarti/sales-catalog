<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DirectionSeeder extends Seeder
{
    public function run(): void
    {
        $directions = [
            [
                'slug' => 'restaurants',
                'name' => 'Restaurants',
                'description' => 'Sales materials for restaurants.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'slug' => 'dental-clinics',
                'name' => 'Dental Clinics',
                'description' => 'Sales materials for dental clinics.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'slug' => 'construction-company',
                'name' => 'Construction Company',
                'description' => 'Sales materials for construction companies.',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'slug' => 'ai-products',
                'name' => 'AI Products',
                'description' => 'Sales materials for AI products.',
                'sort_order' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($directions as $direction) {
            DB::table('directions')->updateOrInsert(
                ['slug' => $direction['slug']],
                [
                    ...$direction,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}