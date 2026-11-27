<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceRequest>
 */
class MaintenanceRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'requested_by' => User::factory(),
            'reviewed_by' => null,
            'title' => fake()->sentence(4),
            'issue_description' => fake()->paragraph(),
            'priority' => 'normal',
            'status' => 'submitted',
            'reviewed_at' => null,
            'review_notes' => null,
        ];
    }
}
