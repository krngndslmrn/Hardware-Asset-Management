<?php

namespace Database\Factories;

use App\Models\Delivery;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_number' => 'DL-'.strtoupper(Str::random(10)),
            'recipient_name' => fake()->name(),
            'destination' => fake()->address(),
            'delivery_details' => fake()->sentence(),
            'status' => 'requested',
            'requested_by' => User::factory(),
            'assigned_to' => null,
            'carrier' => null,
            'tracking_number' => null,
            'assigned_at' => null,
            'dispatched_at' => null,
            'delivered_at' => null,
            'received_at' => null,
            'receipt_confirmed_by' => null,
            'receipt_notes' => null,
            'warehouse_id' => null,
            'dispatched_by' => null,
        ];
    }
}
