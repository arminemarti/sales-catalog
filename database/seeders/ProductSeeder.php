<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $direction = DB::table('directions')
            ->where('slug', 'ai-products')
            ->first();

        if (!$direction) {
            throw new RuntimeException(
                'AI Products direction was not found. Run DirectionSeeder first.'
            );
        }

        $products = [
            [
                'slug' => 'lead-generation',
                'name' => 'Lead Generation',
                'description' => 'AI-powered lead generation product.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'slug' => 'sales-manager',
                'name' => 'Sales Manager',
                'description' => 'AI-powered sales manager product.',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            DB::table('products')->updateOrInsert(
                [
                    'direction_id' => $direction->id,
                    'slug' => $product['slug'],
                ],
                [
                    ...$product,
                    'direction_id' => $direction->id,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}