<?php

namespace Database\Factories;

use App\Models\Delivery;
use App\Models\DeliveryEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryEvent>
 */
class DeliveryEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'delivery_id' => Delivery::factory(),
            'performed_by' => User::factory(),
            'event' => 'request_created',
            'previous_status' => null,
            'status' => 'requested',
            'notes' => null,
        ];
    }
}
