<?php

namespace Database\Factories;

use App\Models\MaintenanceRequest;
use App\Models\MaintenanceWorkOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceWorkOrder>
 */
class MaintenanceWorkOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'maintenance_request_id' => MaintenanceRequest::factory(),
            'asset_id' => null,
            'assigned_to' => User::factory(),
            'scheduled_for' => null,
            'created_by' => User::factory(),
            'status' => 'open',
            'previous_asset_status' => 'available',
            'previous_asset_condition' => 'good',
            'work_description' => fake()->paragraph(),
            'work_notes' => null,
            'resulting_condition' => null,
            'started_at' => null,
            'completed_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (MaintenanceWorkOrder $workOrder): void {
            $workOrder->asset_id = MaintenanceRequest::query()
                ->findOrFail($workOrder->maintenance_request_id)
                ->asset_id;
        });
    }
}
