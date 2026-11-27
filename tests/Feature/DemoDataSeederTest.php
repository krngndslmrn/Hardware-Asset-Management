<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_each_module_with_linked_repeatable_demo_data(): void
    {
        $legacyInventoryItem = InventoryItem::factory()->create([
            'sku' => 'ITM-KEY-001',
            'name' => 'Wireless Keyboard',
        ]);

        $this->seed();

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseHas('users', ['email' => 'admin@efcharisto.test', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'employee@efcharisto.test', 'role' => 'staff']);
        $this->assertDatabaseMissing('users', ['role' => 'asset_manager']);
        $this->assertDatabaseMissing('users', ['role' => 'viewer']);
        $this->assertDatabaseCount('assets', 10);
        $this->assertDatabaseCount('asset_assignment_histories', 6);
        $this->assertDatabaseCount('inventory_items', 18);
        $this->assertDatabaseCount('warehouses', 2);
        $this->assertDatabaseCount('inventory_stocks', 20);
        $this->assertDatabaseCount('inventory_movements', 30);
        $this->assertDatabaseCount('sales', 8);
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertDatabaseCount('purchase_requests', 3);
        $this->assertDatabaseCount('purchase_request_items', 6);
        $this->assertDatabaseCount('purchase_request_events', 8);
        $this->assertDatabaseCount('purchase_orders', 2);
        $this->assertDatabaseCount('purchase_order_items', 4);
        $this->assertDatabaseCount('deliveries', 0);
        $this->assertDatabaseCount('delivery_items', 0);
        $this->assertDatabaseCount('delivery_events', 0);
        $this->assertDatabaseCount('maintenance_requests', 3);
        $this->assertDatabaseCount('maintenance_work_orders', 2);
        $this->assertDatabaseCount('maintenance_events', 10);

        $steel = InventoryItem::query()->where('sku', 'MAT-STEEL-001')->firstOrFail();
        $mainWarehouse = Warehouse::query()->where('code', 'WH-MAIN')->firstOrFail();
        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_item_id' => $steel->id,
            'warehouse_id' => $mainWarehouse->id,
            'quantity' => 18,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $legacyInventoryItem->id,
            'sku' => 'MAT-STEEL-001',
            'name' => 'Deformed Steel Bar 10mm',
            'selling_price' => 320,
            'selling_price_is_estimated' => false,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'sku' => 'MAT-NAIL-001',
            'selling_price' => 180,
            'selling_price_is_estimated' => true,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'sku' => 'MAT-CEMENT-001',
            'selling_price' => 295,
            'selling_price_is_estimated' => true,
        ]);
        $cement = InventoryItem::query()->where('sku', 'MAT-CEMENT-001')->firstOrFail();
        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_item_id' => $cement->id,
            'quantity' => 37,
        ]);
        $this->assertDatabaseMissing('inventory_items', [
            'sku' => 'ITM-KEY-001',
        ]);
        $this->assertDatabaseHas('assets', [
            'serial_number' => 'AST-DEMO-001',
            'name' => 'Miller Arc Welding Machine',
            'purchase_value' => 35000,
            'purchase_value_is_estimated' => true,
        ]);
        $this->assertDatabaseHas('assets', [
            'serial_number' => 'DEMO-EQUIP-001',
            'name' => 'DeWalt Circular Saw',
            'purchase_value' => 18000,
            'purchase_value_is_estimated' => true,
        ]);
        $this->assertDatabaseHas('sales', [
            'inventory_item_id' => InventoryItem::query()->where('sku', 'MAT-CEMENT-001')->value('id'),
            'quantity' => 3,
            'unit_price' => 295,
            'total_amount' => 885,
            'is_legacy_stock_out' => false,
        ]);
        $this->assertDatabaseHas('purchase_orders', [
            'order_number' => 'PO-DEMO-002',
            'status' => 'received',
        ]);
        $this->assertDatabaseHas('maintenance_work_orders', [
            'status' => 'in_progress',
            'work_description' => 'Inspect the fuel filter, lines, and carburetor; test the generator under load.',
        ]);

        $counts = [
            'users' => 5,
            'assets' => 10,
            'asset_assignment_histories' => 6,
            'inventory_items' => 18,
            'warehouses' => 2,
            'inventory_stocks' => 20,
            'inventory_movements' => 30,
            'sales' => 8,
            'purchase_request_items' => 6,
            'purchase_request_events' => 8,
            'purchase_requests' => 3,
            'purchase_orders' => 2,
            'purchase_order_items' => 4,
            'deliveries' => 0,
            'delivery_items' => 0,
            'delivery_events' => 0,
            'maintenance_requests' => 3,
            'maintenance_work_orders' => 2,
            'maintenance_events' => 10,
        ];

        $steel->update(['name' => 'Old demo material name']);
        $this->seed();

        foreach ($counts as $table => $expectedCount) {
            $this->assertDatabaseCount($table, $expectedCount);
        }

        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_item_id' => $cement->id,
            'quantity' => 37,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $legacyInventoryItem->id,
            'sku' => 'MAT-STEEL-001',
            'name' => 'Deformed Steel Bar 10mm',
        ]);
    }
}
