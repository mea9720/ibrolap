<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'أجهزة حاسوب محمولة', 'slug' => 'laptops', 'sort_order' => 10],
            ['name' => 'هواتف ذكية', 'slug' => 'smartphones', 'sort_order' => 20],
            ['name' => 'ملحقات', 'slug' => 'accessories', 'sort_order' => 30],
        ] as $category) {
            Category::query()->firstOrCreate(
                ['slug' => $category['slug']],
                [...$category, 'is_active' => true],
            );
        }
    }
}
