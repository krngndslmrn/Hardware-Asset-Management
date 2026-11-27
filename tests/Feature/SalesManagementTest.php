<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SalesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_before_viewing_or_recording_sales(): void
    {
        $this->get(route('sales.index'))
            ->assertRedirect(route('login'));

        $this->get(route('sales.create'))
            ->assertRedirect(route('login'));
    }

    public function test_staff_can_view_available_inventory_before_recording_a_sale(): void
    {
        $item = InventoryItem::factory()->create([
            'name' => 'A4 Paper',
            'sku' => 'PAPER-A4',
            'selling_price' => '12.50',
        ]);
        $warehouse = Warehouse::factory()->create(['name' => 'Main Warehouse']);
        InventoryStock::factory()->create([
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 12,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Available Inventory')
            ->assertSee('A4 Paper')
            ->assertSee('PAPER-A4')
            ->assertSee('Main Warehouse')
            ->assertSee('12 unit')
            ->assertSee('12.50')
            ->assertSee('Automatic unit price')
            ->assertDontSee('name="unit_price"', false);
    }

    public function test_recording_a_sale_creates_sales_history_and_decrements_inventory(): void
    {
        $item = InventoryItem::factory()->create([
            'name' => 'A4 Paper',
            'selling_price' => '12.50',
        ]);
        $warehouse = Warehouse::factory()->create(['name' => 'Main Warehouse']);
        $stock = InventoryStock::factory()->create([
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 8,
        ]);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->post(route('sales.store'), [
                'inventory_stock_id' => $stock->id,
                'quantity' => 3,
                'unit_price' => '1.00',
                'customer_name' => 'Jordan Reyes',
                'notes' => 'Counter sale',
            ])
            ->assertRedirect(route('sales.index'))
            ->assertSessionHas('success', 'Sale recorded and inventory updated.');

        $sale = Sale::query()->firstOrFail();
        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'sold_by' => $staff->id,
            'quantity' => 3,
            'unit_price' => 12.5,
            'total_amount' => 37.5,
            'customer_name' => 'Jordan Reyes',
        ]);
        $this->assertDatabaseHas('inventory_stocks', [
            'id' => $stock->id,
            'quantity' => 5,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'sale_id' => $sale->id,
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'performed_by' => $staff->id,
            'type' => 'out',
            'quantity' => 3,
            'reference' => 'SALE-000001',
        ]);
        $this->assertSame(1, Sale::query()->count());
        $this->assertSame(1, InventoryMovement::query()->count());

        $this->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Sales History')
            ->assertSee('SALE-000001')
            ->assertSee('A4 Paper')
            ->assertSee('37.50');
    }

    public function test_sales_history_includes_legacy_stock_outs_without_inventing_revenue(): void
    {
        $item = InventoryItem::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $user = User::factory()->create(['role' => 'staff']);
        $sale = Sale::factory()->create([
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'sold_by' => $user->id,
            'quantity' => 2,
            'unit_price' => null,
            'total_amount' => null,
            'is_legacy_stock_out' => true,
            'customer_name' => null,
        ]);
        InventoryMovement::factory()->create([
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'performed_by' => $user->id,
            'sale_id' => $sale->id,
            'type' => 'out',
            'quantity' => 2,
            'reference' => 'DL-DEMO-001',
        ]);

        $this->actingAs($user)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertViewHas('salesCount', 0)
            ->assertViewHas('salesTotal', 0.0)
            ->assertSee('DL-DEMO-001')
            ->assertSee('Price and customer were not recorded')
            ->assertSee('—');
    }

    public function test_sale_quantity_cannot_exceed_available_stock(): void
    {
        $stock = InventoryStock::factory()->create(['quantity' => 2]);

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'inventory_stock_id' => $stock->id,
                'quantity' => 3,
                'unit_price' => '10.00',
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors([
                'quantity' => 'Only 2 units are currently available at the selected warehouse.',
            ]);

        $this->assertDatabaseHas('inventory_stocks', [
            'id' => $stock->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_sale_cannot_use_an_inactive_inventory_item(): void
    {
        $item = InventoryItem::factory()->create(['is_active' => false]);
        $stock = InventoryStock::factory()->for($item, 'item')->create(['quantity' => 2]);

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'inventory_stock_id' => $stock->id,
                'quantity' => 1,
                'unit_price' => '10.00',
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors([
                'inventory_stock_id' => 'Sales require an active inventory item and warehouse.',
            ]);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_sale_cannot_use_an_inactive_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create(['is_active' => false]);
        $stock = InventoryStock::factory()->for($warehouse)->create(['quantity' => 2]);

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'inventory_stock_id' => $stock->id,
                'quantity' => 1,
                'unit_price' => '10.00',
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors([
                'inventory_stock_id' => 'Sales require an active inventory item and warehouse.',
            ]);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_sale_price_comes_from_inventory_instead_of_request_input(): void
    {
        $stock = InventoryStock::factory()
            ->for(InventoryItem::factory()->state(['selling_price' => '3.50']), 'item')
            ->create(['quantity' => 2]);
        $user = User::factory()->create(['role' => 'staff']);

        $this->actingAs($user)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'inventory_stock_id' => $stock->id,
                'quantity' => 1,
                'unit_price' => '1.999',
            ])
            ->assertRedirect(route('sales.index'));

        $this->assertDatabaseHas('sales', [
            'sold_by' => $user->id,
            'quantity' => 1,
            'unit_price' => 3.5,
            'total_amount' => 3.5,
        ]);
        $this->assertDatabaseCount('inventory_movements', 1);
        $this->assertDatabaseHas('inventory_stocks', [
            'id' => $stock->id,
            'quantity' => 1,
        ]);
    }

    public function test_sales_history_filters_transactions_and_totals_by_day_week_month_and_year(): void
    {
        $this->travelTo(Carbon::parse('2026-11-24 12:00:00'));

        foreach ([
            '2026-11-24 10:00:00',
            '2026-11-23 10:00:00',
            '2026-11-01 10:00:00',
            '2026-01-01 10:00:00',
            '2025-12-31 23:00:00',
        ] as $createdAt) {
            Sale::factory()->create([
                'quantity' => 1,
                'unit_price' => 10,
                'total_amount' => 10,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->get(route('sales.index'))
            ->assertOk()
            ->assertViewHas('sales', fn ($sales): bool => $sales->total() === 5)
            ->assertViewHas('salesTotal', 50.0);

        foreach ([
            'day' => 1,
            'week' => 2,
            'month' => 3,
            'year' => 4,
        ] as $period => $count) {
            $this->get(route('sales.index', ['period' => $period]))
                ->assertOk()
                ->assertViewHas('sales', fn ($sales): bool => $sales->total() === $count)
                ->assertViewHas('salesCount', $count)
                ->assertViewHas('salesTotal', $count * 10.0);
        }
    }

    public function test_manual_inventory_movement_endpoint_is_not_available(): void
    {
        $stock = InventoryStock::factory()->create(['quantity' => 2]);

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->post('/inventory/movements', [
                'inventory_item_id' => $stock->inventory_item_id,
                'warehouse_id' => $stock->warehouse_id,
                'type' => 'out',
                'quantity' => 1,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('inventory_stocks', [
            'id' => $stock->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
    }
}
