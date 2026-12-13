<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('#####'),
            'model' => fake()->optional()->bothify('??-###'),
            'sku' => fake()->unique()->bothify('SKU-########'),
            'short_description' => fake()->optional()->sentence(),
            'description' => fake()->optional()->paragraph(),
            'condition_status' => fake()->randomElement(['new', 'used', 'refurbished']),
            'availability_status' => 'available',
            'warranty' => fake()->optional()->randomElement(['12 months', '24 months']),
            'is_featured' => false,
            'meta_title' => null,
            'meta_description' => null,
        ];
    }
}
