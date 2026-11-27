<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->bothify('SKU-####'),
            'name' => fake()->words(3, true),
            'category' => fake()->word(),
            'unit' => 'unit',
            'reorder_level' => 5,
            'selling_price' => fake()->randomFloat(2, 1, 1000),
            'selling_price_is_estimated' => true,
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
