<?php

namespace Database\Factories;

use App\Models\MaintenanceEvent;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceEvent>
 */
class MaintenanceEventFactory extends Factory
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
            'maintenance_work_order_id' => null,
            'performed_by' => User::factory(),
            'event' => 'submitted',
            'previous_status' => null,
            'status' => 'submitted',
            'notes' => null,
        ];
    }
}
