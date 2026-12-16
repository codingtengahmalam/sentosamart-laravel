<?php

namespace Database\Factories;

use App\Enums\ProductCategory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('SM#####'),
            'name' => ucfirst(fake()->word()).' '.fake()->numerify('### g'),
            'category' => fake()->randomElement(ProductCategory::cases()),
            'unit_price' => fake()->numberBetween(5, 190) * 500,
        ];
    }
}
