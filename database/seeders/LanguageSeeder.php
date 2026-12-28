<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $languages = [
            ['name' => 'Armenian', 'code' => 'HY', 'sort_order' => 1],
            ['name' => 'Russian', 'code' => 'RU', 'sort_order' => 2],
            ['name' => 'English', 'code' => 'EN', 'sort_order' => 3],
        ];

        foreach ($languages as $language) {
            Language::updateOrCreate(
                ['code' => $language['code']],
                [
                    'name' => $language['name'],
                    'sort_order' => $language['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}