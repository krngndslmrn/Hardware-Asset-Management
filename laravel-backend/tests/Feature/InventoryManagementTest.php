<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user, 'sanctum');
    }

    public function test_inventory_can_be_created_with_audited_initial_stock(): void
    {
        $warehouse = Warehouse::create(['code' => 'WH-1', 'name' => 'Main Warehouse']);

        $response = $this->postJson('/api/v1/inventory-items', [
            'warehouse_id' => $warehouse->id,
            'sku' => 'ITEM-1',
            'name' => 'Packing boxes',
            'unit' => 'box',
            'initial_stock' => 12,
            'low_stock_threshold' => 4,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.quantity', '12.000')
            ->assertJsonPath('data.warehouse.id', $warehouse->id);

        $this->assertDatabaseHas('stock_movements', [
            'type' => 'in',
            'quantity' => '12.000',
            'quantity_before' => '0.000',
            'quantity_after' => '12.000',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_stock_in_and_stock_out_update_quantity_and_record_movement_history(): void
    {
        $item = $this->createItem(10);

        $this->postJson("/api/v1/inventory-items/{$item->id}/stock-in", [
            'quantity' => 2.5,
            'reference' => 'PO-10',
        ])->assertCreated()
            ->assertJsonPath('data.quantity_after', '12.500');

        $this->postJson("/api/v1/inventory-items/{$item->id}/stock-out", [
            'quantity' => 3,
            'notes' => 'Used for order',
        ])->assertCreated()
            ->assertJsonPath('data.quantity_after', '9.500');

        $this->assertSame('9.500', $item->fresh()->quantity);
        $this->assertSame(2, StockMovement::where('inventory_item_id', $item->id)->count());
    }

    public function test_stock_out_cannot_reduce_inventory_below_zero(): void
    {
        $item = $this->createItem(2);

        $this->postJson("/api/v1/inventory-items/{$item->id}/stock-out", [
            'quantity' => 3,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertSame('2.000', $item->fresh()->quantity);
        $this->assertSame(0, StockMovement::where('inventory_item_id', $item->id)->count());
    }

    public function test_inventory_can_be_filtered_by_low_and_available_stock(): void
    {
        $lowStock = $this->createItem(4, 5);
        $available = $this->createItem(10, 5);

        $this->getJson('/api/v1/inventory-items?stock_status=low_stock')
            ->assertOk()
            ->assertJsonFragment(['id' => $lowStock->id])
            ->assertJsonMissing(['id' => $available->id]);

        $this->getJson('/api/v1/inventory-items?stock_status=available')
            ->assertOk()
            ->assertJsonFragment(['id' => $lowStock->id])
            ->assertJsonFragment(['id' => $available->id]);
    }

    public function test_warehouse_and_inventory_details_can_be_updated_without_bypassing_stock_history(): void
    {
        $warehouse = Warehouse::create(['code' => 'WH-UPDATE', 'name' => 'Old Warehouse']);
        $item = InventoryItem::create([
            'warehouse_id' => $warehouse->id,
            'sku' => 'SKU-UPDATE',
            'name' => 'Old Item Name',
            'quantity' => 6,
            'low_stock_threshold' => 2,
        ]);

        $this->patchJson("/api/v1/warehouses/{$warehouse->id}", [
            'name' => 'Updated Warehouse',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Warehouse');

        $this->patchJson("/api/v1/inventory-items/{$item->id}", [
            'name' => 'Updated Item Name',
            'quantity' => 99,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Item Name')
            ->assertJsonPath('data.quantity', '6.000');

        $this->deleteJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertStatus(409);
    }

    public function test_stock_movement_history_can_be_filtered_by_item_and_type(): void
    {
        $item = $this->createItem(5);

        $this->postJson("/api/v1/inventory-items/{$item->id}/stock-in", [
            'quantity' => 1,
        ])->assertCreated();

        $this->getJson("/api/v1/stock-movements?inventory_item_id={$item->id}&type=in")
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.type', 'in');
    }

    public function test_inventory_report_tracks_stock_totals_and_warehouse_records(): void
    {
        $warehouse = Warehouse::create(['code' => 'WH-REPORT', 'name' => 'Report Warehouse']);
        $item = InventoryItem::create([
            'warehouse_id' => $warehouse->id,
            'sku' => 'SKU-REPORT',
            'name' => 'Report Item',
            'quantity' => 100,
            'low_stock_threshold' => 10,
        ]);

        $this->postJson("/api/v1/inventory-items/{$item->id}/stock-in", ['quantity' => 50])
            ->assertCreated();
        $this->postJson("/api/v1/inventory-items/{$item->id}/stock-out", ['quantity' => 30])
            ->assertCreated();

        $this->getJson('/api/v1/inventory-reports')
            ->assertOk()
            ->assertJsonPath('data.summary.item_count', 1)
            ->assertJsonPath('data.summary.total_quantity', 120)
            ->assertJsonPath('data.summary.stock_in_quantity', 50)
            ->assertJsonPath('data.summary.stock_out_quantity', 30)
            ->assertJsonPath('data.warehouses.0.item_count', 1)
            ->assertJsonPath('data.warehouses.0.total_quantity', 120);
    }

    public function test_inventory_routes_require_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/inventory-items')->assertUnauthorized();
    }

    public function test_inventory_routes_accept_a_sanctum_bearer_token(): void
    {
        $token = $this->user->createToken('inventory-test')->plainTextToken;
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/inventory-items')
            ->assertOk();
    }

    private function createItem(float $quantity, float $threshold = 5): InventoryItem
    {
        $warehouse = Warehouse::create([
            'code' => 'WH-'.uniqid(),
            'name' => 'Test Warehouse',
        ]);

        return InventoryItem::create([
            'warehouse_id' => $warehouse->id,
            'sku' => 'SKU-'.uniqid(),
            'name' => 'Test Item',
            'quantity' => $quantity,
            'low_stock_threshold' => $threshold,
        ]);
    }
}
