<?php

namespace Database\Factories;

use App\Models\Attribute as ProductAttribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ProductAttribute> */
class AttributeFactory extends Factory
{
    protected $model = ProductAttribute::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'input_type' => 'text',
            'unit' => null,
            'options' => null,
            'is_filterable' => false,
            'sort_order' => 0,
        ];
    }
}
