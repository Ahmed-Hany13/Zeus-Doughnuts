<?php

namespace Database\Factories;

use App\Enums\ProductCategory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'image' => 'images/products/traditional-glazed.svg',
            'category' => ProductCategory::Classic,
            'price' => fake()->randomFloat(2, 2, 20),
            'stock' => fake()->numberBetween(10, 50),
            'is_active' => true,
            'is_featured' => false,
        ];
    }
}
