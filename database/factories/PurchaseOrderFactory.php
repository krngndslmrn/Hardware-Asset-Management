<?php

namespace Database\Factories;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_request_id' => PurchaseRequest::factory(),
            'supplier_id' => Supplier::factory(),
            'order_number' => 'PO-'.Str::upper(Str::random(10)),
            'status' => 'ordered',
            'expected_delivery_at' => fake()->date(),
            'ordered_at' => now(),
            'received_at' => null,
            'tracking_reference' => null,
            'created_by' => User::factory(),
            'total_amount' => 100,
        ];
    }
}
