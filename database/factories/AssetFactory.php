<?php

namespace Database\Factories;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'asset_type' => fake()->randomElement(['Laptop', 'Desktop', 'Monitor', 'Printer']),
            'serial_number' => fake()->unique()->bothify('AST-########'),
            'model' => fake()->bothify('Model-##'),
            'manufacturer' => fake()->company(),
            'purchase_date' => fake()->date(),
            'purchase_value' => fake()->randomFloat(2, 100, 50000),
            'purchase_value_is_estimated' => true,
            'condition' => 'good',
            'status' => 'available',
            'assignment_date' => null,
            'assigned_to' => null,
            'department' => null,
            'location' => fake()->city(),
            'notes' => null,
        ];
    }
}
