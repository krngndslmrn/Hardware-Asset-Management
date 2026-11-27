<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_before_viewing_inventory(): void
    {
        $this->get(route('inventory.index'))
            ->assertRedirect(route('login'));
    }

    public function test_staff_can_read_inventory_and_manage_items_and_warehouses(): void
    {
        $item = InventoryItem::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee($item->name);

        $this->get(route('inventory.items.create'))->assertOk();
        $this->get(route('inventory.warehouses.edit', $warehouse))->assertOk();
        $this->post(route('inventory.items.store'), [
            'sku' => 'STAFF-STOCK-001',
            'name' => 'Staff inventory item',
            'unit' => 'box',
            'reorder_level' => 5,
            'selling_price' => '25.00',
        ])->assertRedirect(route('inventory.index'));
        $this->post(route('inventory.warehouses.store'), [
            'code' => 'WH-STAFF',
            'name' => 'Staff warehouse',
        ])->assertRedirect(route('inventory.warehouses.index'));
        $this->assertDatabaseCount('inventory_items', 2);
        $this->assertDatabaseCount('warehouses', 2);
    }

    public function test_staff_can_create_and_update_inventory_items_and_warehouses(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->post(route('inventory.items.store'), [
            'sku' => 'PAPER-A4',
            'name' => 'A4 Paper',
            'category' => 'Office supplies',
            'unit' => 'ream',
            'reorder_level' => 8,
            'selling_price' => '12.50',
            'description' => 'Copy paper',
            'is_active' => '1',
        ])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHas('success', 'Inventory item created successfully.');

        $item = InventoryItem::query()->where('sku', 'PAPER-A4')->firstOrFail();
        $this->put(route('inventory.items.update', $item), [
            'sku' => 'PAPER-A4',
            'name' => 'A4 Copy Paper',
            'category' => 'Office supplies',
            'unit' => 'ream',
            'reorder_level' => 10,
            'selling_price' => '14.25',
            'selling_price_is_estimated' => '1',
            'description' => 'Updated description',
        ])->assertRedirect(route('inventory.index'));

        $this->post(route('inventory.warehouses.store'), [
            'code' => 'WH-MNL',
            'name' => 'Manila Warehouse',
            'location' => 'Manila',
            'is_active' => '1',
        ])->assertRedirect(route('inventory.warehouses.index'));

        $warehouse = Warehouse::query()->where('code', 'WH-MNL')->firstOrFail();
        $this->put(route('inventory.warehouses.update', $warehouse), [
            'code' => 'WH-MNL',
            'name' => 'Manila Central Warehouse',
            'location' => 'Metro Manila',
        ])->assertRedirect(route('inventory.warehouses.index'));

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'name' => 'A4 Copy Paper',
            'reorder_level' => 10,
            'selling_price' => 14.25,
            'selling_price_is_estimated' => true,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('warehouses', [
            'id' => $warehouse->id,
            'name' => 'Manila Central Warehouse',
            'is_active' => false,
        ]);
    }

    public function test_duplicate_skus_and_negative_reorder_levels_are_rejected(): void
    {
        $existingItem = InventoryItem::factory()->create(['sku' => 'DUPLICATE-SKU']);
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->from(route('inventory.items.create'))
            ->post(route('inventory.items.store'), [
                'sku' => $existingItem->sku,
                'name' => 'Duplicate item',
                'unit' => 'unit',
                'reorder_level' => 5,
            ])
            ->assertRedirect(route('inventory.items.create'))
            ->assertSessionHasErrors(['sku']);

        $this->from(route('inventory.items.create'))
            ->post(route('inventory.items.store'), [
                'sku' => 'VALID-SKU',
                'name' => 'Invalid threshold item',
                'unit' => 'unit',
                'reorder_level' => -1,
            ])
            ->assertRedirect(route('inventory.items.create'))
            ->assertSessionHasErrors(['reorder_level']);

        $this->assertDatabaseCount('inventory_items', 1);
    }

    public function test_inventory_items_reject_prices_with_more_than_two_decimal_places(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->from(route('inventory.items.create'))
            ->post(route('inventory.items.store'), [
                'sku' => 'INVALID-PRICE',
                'name' => 'Invalid price item',
                'unit' => 'unit',
                'reorder_level' => 0,
                'selling_price' => '1.999',
            ])
            ->assertRedirect(route('inventory.items.create'))
            ->assertSessionHasErrors(['selling_price']);

        $this->assertDatabaseCount('inventory_items', 0);
    }

    public function test_inventory_filters_use_combined_warehouse_stock_and_render_statuses(): void
    {
        $warehouse = Warehouse::factory()->create();
        $secondWarehouse = Warehouse::factory()->create();
        $inStockItem = InventoryItem::factory()->create(['name' => 'In stock item', 'reorder_level' => 5]);
        $lowStockItem = InventoryItem::factory()->create(['name' => 'Low stock item', 'reorder_level' => 5]);
        $outOfStockItem = InventoryItem::factory()->create(['name' => 'Out of stock item', 'reorder_level' => 5]);

        InventoryStock::factory()->create([
            'inventory_item_id' => $inStockItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 6,
        ]);
        InventoryStock::factory()->create([
            'inventory_item_id' => $inStockItem->id,
            'warehouse_id' => $secondWarehouse->id,
            'quantity' => 2,
        ]);
        InventoryStock::factory()->create([
            'inventory_item_id' => $lowStockItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 2,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->get(route('inventory.index', ['availability' => 'low_stock']))
            ->assertOk()
            ->assertViewHas('items', fn ($items): bool => $items->pluck('id')->all() === [$lowStockItem->id]);

        $this->get(route('inventory.index', ['availability' => 'out_of_stock']))
            ->assertOk()
            ->assertViewHas('items', fn ($items): bool => $items->pluck('id')->all() === [$outOfStockItem->id]);

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Low stock')
            ->assertSee('Out of stock')
            ->assertSee('In stock item');
    }

    public function test_inventory_overview_shows_active_item_and_available_stock_totals(): void
    {
        $warehouse = Warehouse::factory()->create();
        $inStockItem = InventoryItem::factory()->create([
            'name' => 'Available Steel',
            'reorder_level' => 5,
        ]);
        $lowStockItem = InventoryItem::factory()->create([
            'name' => 'Low Cement',
            'reorder_level' => 5,
        ]);
        InventoryItem::factory()->create([
            'name' => 'Empty Item',
            'reorder_level' => 5,
        ]);
        $inactiveItem = InventoryItem::factory()->create([
            'name' => 'Inactive Item',
            'is_active' => false,
        ]);
        InventoryStock::factory()->create([
            'inventory_item_id' => $inStockItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 8,
        ]);
        InventoryStock::factory()->create([
            'inventory_item_id' => $lowStockItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 2,
        ]);
        InventoryStock::factory()->create([
            'inventory_item_id' => $inactiveItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 50,
        ]);

        $response = $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('inventory.index'));

        $response->assertOk()
            ->assertViewHas('totalItems', 3)
            ->assertViewHas('availableUnits', 10)
            ->assertViewHas('inStockItems', 1)
            ->assertViewHas('lowStockItems', 1)
            ->assertViewHas('outOfStockItems', 1)
            ->assertSee('Total Stock Items')
            ->assertSee('Available Stocks')
            ->assertSee('Low Stock')
            ->assertSee('Out of Stock')
            ->assertSee('Inventory Table')
            ->assertSee('Search and Filter')
            ->assertSee('Inventory')
            ->assertSee('Record Sale')
            ->assertDontSee('Stock In / Stock Out');
    }

    public function test_inventory_search_and_category_filter_can_be_combined(): void
    {
        $matchingItem = InventoryItem::factory()->create([
            'name' => 'Steel Bar',
            'sku' => 'STEEL-001',
            'category' => 'Construction',
        ]);
        InventoryItem::factory()->create([
            'name' => 'Steel Brush',
            'sku' => 'BRUSH-001',
            'category' => 'Tools',
        ]);
        InventoryItem::factory()->create([
            'name' => 'Cement Bag',
            'sku' => 'CEMENT-001',
            'category' => 'Construction',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('inventory.index', [
                'search' => 'Steel',
                'category' => 'Construction',
            ]))
            ->assertOk()
            ->assertViewHas('items', fn ($items): bool => $items->pluck('id')->all() === [$matchingItem->id])
            ->assertSee('STEEL-001');
    }

    public function test_inventory_status_filter_separates_available_low_and_inactive_items(): void
    {
        $warehouse = Warehouse::factory()->create();
        $availableItem = InventoryItem::factory()->create([
            'name' => 'Available',
            'reorder_level' => 5,
        ]);
        $lowStockItem = InventoryItem::factory()->create([
            'name' => 'Low',
            'reorder_level' => 5,
        ]);
        $inactiveItem = InventoryItem::factory()->create([
            'name' => 'Inactive',
            'is_active' => false,
        ]);
        InventoryStock::factory()->create([
            'inventory_item_id' => $availableItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 6,
        ]);
        InventoryStock::factory()->create([
            'inventory_item_id' => $lowStockItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 2,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->get(route('inventory.index', ['availability' => 'available']))
            ->assertOk()
            ->assertViewHas('items', fn ($items): bool => $items->pluck('id')->all() === [$availableItem->id]);
        $this->get(route('inventory.index', ['availability' => 'inactive']))
            ->assertOk()
            ->assertViewHas('items', fn ($items): bool => $items->pluck('id')->all() === [$inactiveItem->id]);
    }

    public function test_inventory_names_are_escaped_in_the_html_response(): void
    {
        InventoryItem::factory()->create(['name' => '<script>alert("stock")</script>']);
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('<script>alert("stock")</script>')
            ->assertDontSee('<script>alert("stock")</script>', false);
    }
}
