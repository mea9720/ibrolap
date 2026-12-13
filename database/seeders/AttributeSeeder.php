<?php

namespace Database\Seeders;

use App\Models\Attribute as ProductAttribute;
use App\Models\Category;
use Illuminate\Database\Seeder;

class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            'processor' => ['name' => 'المعالج', 'input_type' => 'text', 'unit' => null, 'options' => ['CORE I3', 'CORE I5', 'CORE I7']],
            'processor_generation' => ['name' => 'جيل المعالج', 'input_type' => 'text', 'unit' => null],
            'memory' => ['name' => 'الذاكرة', 'input_type' => 'number', 'unit' => 'GB'],
            'storage' => ['name' => 'سعة التخزين', 'input_type' => 'number', 'unit' => 'GB'],
            'screen_size' => ['name' => 'مقاس الشاشة', 'input_type' => 'number', 'unit' => 'inch'],
            'graphics' => ['name' => 'معالج الرسوميات', 'input_type' => 'text', 'unit' => null],
            'operating_system' => ['name' => 'نظام التشغيل', 'input_type' => 'text', 'unit' => null],
            'battery' => ['name' => 'سعة البطارية', 'input_type' => 'number', 'unit' => 'mAh'],
            'camera' => ['name' => 'الكاميرا', 'input_type' => 'text', 'unit' => null],
            'network' => ['name' => 'الشبكة', 'input_type' => 'text', 'unit' => null],
            'compatibility' => ['name' => 'التوافق', 'input_type' => 'text', 'unit' => null],
        ];

        $attributes = [];

        foreach ($definitions as $slug => $definition) {
            $attributes[$slug] = ProductAttribute::query()->firstOrCreate(
                ['slug' => $slug],
                [...$definition, 'is_filterable' => false, 'sort_order' => count($attributes) * 10],
            );

            if ($slug === 'processor') {
                $attributes[$slug]->forceFill(['options' => $definition['options']])->save();
            }
        }

        $categoryAttributes = [
            'laptops' => ['processor', 'processor_generation', 'memory', 'storage', 'screen_size', 'graphics', 'operating_system'],
            'smartphones' => ['processor', 'memory', 'storage', 'screen_size', 'battery', 'camera', 'operating_system', 'network'],
            'accessories' => ['compatibility'],
        ];

        foreach ($categoryAttributes as $categorySlug => $attributeSlugs) {
            $category = Category::query()->where('slug', $categorySlug)->first();

            if (! $category) {
                continue;
            }

            foreach ($attributeSlugs as $sortOrder => $attributeSlug) {
                $category->attributes()->syncWithoutDetaching([
                    $attributes[$attributeSlug]->id => [
                        'is_required' => false,
                        'sort_order' => ($sortOrder + 1) * 10,
                    ],
                ]);
            }
        }
    }
}
