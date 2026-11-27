<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Delivery;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\MaintenanceRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_introduces_the_platform_and_links_to_sign_in(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Efcharisto Nexus')
            ->assertSee('Manage construction hardware, purchasing, warehouse stock, reports, and maintenance in one centralized platform.', false)
            ->assertSee('About the system')
            ->assertSee('Reports &amp; Monitoring Management', false)
            ->assertDontSee('Logistics', false)
            ->assertSee(route('login'), false);
    }

    public function test_authenticated_users_can_view_the_landing_page_and_open_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Efcharisto Nexus')
            ->assertSee('Go to dashboard')
            ->assertDontSee('Sign in to your workspace')
            ->assertSee(route('dashboard'), false);
    }

    public function test_guests_are_redirected_to_login_from_the_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_role_appropriate_workspace_modules_and_counts(): void
    {
        Asset::query()->create([
            'name' => 'Assigned laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
        ]);
        Asset::query()->create([
            'name' => 'Maintenance monitor',
            'asset_type' => 'Monitor',
            'condition' => 'fair',
            'status' => 'maintenance',
        ]);
        $inventoryItem = InventoryItem::factory()->create([
            'name' => 'Dashboard supplies',
            'category' => null,
            'reorder_level' => 5,
        ]);
        $warehouse = Warehouse::factory()->create();
        InventoryStock::factory()->create([
            'inventory_item_id' => $inventoryItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 4,
        ]);
        $user = User::factory()->create(['name' => 'Alex Rivera', 'role' => 'staff']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Here’s what’s happening across your materials and equipment today.')
            ->assertSee('Alex Rivera')
            ->assertSee('Hardware &amp; Asset Management', false)
            ->assertSee('Inventory &amp; Warehouse Management', false)
            ->assertSee('Procurement &amp; Purchasing Management', false)
            ->assertSee('Reports &amp; Monitoring Management', false)
            ->assertSee('Operations &amp; Maintenance Management', false)
            ->assertDontSee('Logistics')
            ->assertDontSee('Settings')
            ->assertSee('Total Materials')
            ->assertSee('Total Equipment')
            ->assertSee('Pending Purchase Requests')
            ->assertSee('Low Stock Items')
            ->assertSee('Recent Activities')
            ->assertSee('Inventory distribution')
            ->assertSee('Stock levels by category')
            ->assertSee('Inventory activity')
            ->assertSee('Purchase requests')
            ->assertDontSee('Delivery Status Overview')
            ->assertSee(route('logout'), false)
            ->assertSee('Log out')
            ->assertSee('Uncategorized')
            ->assertViewHas('totalMaterials', 1)
            ->assertViewHas('totalEquipment', 2)
            ->assertViewHas('pendingPurchaseRequestCount', 0)
            ->assertViewHas('lowStockItems', 1)
            ->assertViewHas('greeting', fn (string $greeting): bool => in_array($greeting, ['Good morning', 'Good afternoon', 'Good evening'], true))
            ->assertSee(route('inventory.index', ['availability' => 'low_stock']), false)
            ->assertViewHas('inventoryOverviewChart', fn ($categories): bool => $categories->count() === 1
                && $categories->first()['category'] === 'Uncategorized'
                && $categories->first()['item_count'] === 1
                && $categories->first()['percentage'] === 100);
    }

    public function test_dashboard_shows_monthly_sales_and_recent_priced_transactions(): void
    {
        $user = User::factory()->create(['role' => 'staff']);
        $item = InventoryItem::factory()->create(['name' => 'Dashboard cement']);
        $legacyItem = InventoryItem::factory()->create(['name' => 'Legacy stock out']);
        $warehouse = Warehouse::factory()->create();
        Sale::factory()->create([
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'sold_by' => $user->id,
            'quantity' => 2,
            'unit_price' => 75,
            'total_amount' => 150,
        ]);
        Sale::factory()->create([
            'inventory_item_id' => $legacyItem->id,
            'warehouse_id' => $warehouse->id,
            'sold_by' => $user->id,
            'quantity' => 1,
            'unit_price' => null,
            'total_amount' => null,
            'is_legacy_stock_out' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sales this month')
            ->assertSee('Recent sales')
            ->assertSee('Dashboard cement')
            ->assertSee('150.00')
            ->assertDontSee('Legacy stock out')
            ->assertViewHas('salesThisMonthCount', 1)
            ->assertViewHas('salesThisMonthTotal', 150.0)
            ->assertViewHas('recentSales', fn ($sales): bool => $sales->count() === 1
                && $sales->first()->item->name === 'Dashboard cement');
    }

    public function test_dashboard_cards_and_inventory_status_reflect_current_database_records(): void
    {
        $user = User::factory()->create(['role' => 'staff']);
        Asset::factory()->count(2)->create();
        $purchaseRequests = PurchaseRequest::factory()->for($user, 'requester')->count(3)->create();
        $purchaseRequests[1]->update(['status' => 'approved']);
        $purchaseRequests[2]->update(['status' => 'received']);
        PurchaseOrder::factory()->for($purchaseRequests[0], 'purchaseRequest')->create(['total_amount' => '125.00']);
        PurchaseOrder::factory()->for($purchaseRequests[1], 'purchaseRequest')->create(['total_amount' => '75.50']);
        $items = InventoryItem::factory()->count(2)->sequence(
            ['category' => 'Raw Materials'],
            ['category' => 'Fasteners'],
        )->create(['reorder_level' => 5]);
        $warehouse = Warehouse::factory()->create();
        InventoryStock::query()->create([
            'inventory_item_id' => $items[0]->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 0,
        ]);
        InventoryStock::query()->create([
            'inventory_item_id' => $items[1]->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 3,
        ]);
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-stat="total-materials" data-dashboard-value="2"', false)
            ->assertSee('data-dashboard-stat="total-equipment" data-dashboard-value="2"', false)
            ->assertSee('data-dashboard-stat="pending-purchase-requests" data-dashboard-value="1"', false)
            ->assertSee('data-dashboard-stat="low-stock-items" data-dashboard-value="1"', false)
            ->assertSee('Raw Materials')
            ->assertSee('Fasteners')
            ->assertViewHas('inventoryOverviewChart', fn ($categories): bool => $categories->count() === 2
                && $categories->pluck('percentage')->sum() === 100
                && $categories->pluck('bar_width')->min() === 100)
            ->assertViewHas('totalMaterials', 2)
            ->assertViewHas('totalEquipment', 2)
            ->assertViewHas('pendingPurchaseRequestCount', 1)
            ->assertViewHas('lowStockItems', 1);
    }

    public function test_dashboard_analytics_are_based_on_inventory_movements_stock_and_request_statuses(): void
    {
        $user = User::factory()->create(['role' => 'staff']);
        $items = InventoryItem::factory()->count(2)->sequence(
            ['name' => 'Lumber', 'category' => 'Building materials'],
            ['name' => 'Bolts', 'category' => 'Fasteners'],
        )->create();
        $warehouse = Warehouse::factory()->create();
        InventoryStock::factory()->create([
            'inventory_item_id' => $items[0]->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 28,
        ]);
        InventoryStock::factory()->create([
            'inventory_item_id' => $items[1]->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 9,
        ]);
        $stockIn = InventoryMovement::factory()->create([
            'inventory_item_id' => $items[0]->id,
            'warehouse_id' => $warehouse->id,
            'performed_by' => $user->id,
            'type' => 'in',
            'quantity' => 15,
        ]);
        $stockIn->created_at = now()->startOfMonth()->addDay();
        $stockIn->save();
        $stockOut = InventoryMovement::factory()->create([
            'inventory_item_id' => $items[1]->id,
            'warehouse_id' => $warehouse->id,
            'performed_by' => $user->id,
            'type' => 'out',
            'quantity' => 4,
        ]);
        $stockOut->created_at = now()->startOfMonth()->addDays(2);
        $stockOut->save();
        PurchaseRequest::factory()
            ->for($user, 'requester')
            ->count(5)
            ->sequence(
                ['status' => 'submitted'],
                ['status' => 'approved'],
                ['status' => 'ordered'],
                ['status' => 'received'],
                ['status' => 'rejected'],
            )
            ->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('inventoryDistribution', fn ($segments): bool => $segments->mapWithKeys(
                fn (array $segment): array => [$segment['label'] => $segment['value']],
            )->all() === [
                'Building materials' => 1,
                'Fasteners' => 1,
            ])
            ->assertViewHas('categoryStockLevels', fn ($categories): bool => $categories->mapWithKeys(
                fn (array $category): array => [$category['category'] => $category['stock_quantity']],
            )->all() === [
                'Building materials' => 28,
                'Fasteners' => 9,
            ])
            ->assertViewHas('inventoryActivityTrend', fn ($months): bool => $months->firstWhere('month', now()->format('Y-m'))['stock_in'] === 15
                && $months->firstWhere('month', now()->format('Y-m'))['stock_out'] === 4)
            ->assertViewHas('purchaseStatusChart', fn ($statuses): bool => $statuses->mapWithKeys(
                fn (array $status): array => [$status['label'] => $status['value']],
            )->all() === [
                'Pending' => 1,
                'Approved' => 1,
                'Ordered' => 1,
                'Received' => 1,
                'Rejected' => 1,
            ])
            ->assertViewHas('purchaseRequestTotal', 5);
    }

    public function test_dashboard_recent_activities_include_asset_and_inventory_updates(): void
    {
        $user = User::factory()->create(['name' => 'Alex Rivera', 'role' => 'staff']);
        $asset = Asset::query()->create([
            'name' => 'Assigned laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
        ]);
        $asset->assignmentHistories()->create([
            'event' => 'assigned',
            'status' => 'assigned',
            'performed_by' => $user->id,
        ]);
        InventoryMovement::factory()->create([
            'performed_by' => $user->id,
            'type' => 'in',
            'quantity' => 12,
            'reference' => 'PO-123',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Asset assigned')
            ->assertSee('Stock received')
            ->assertSee('Assigned laptop')
            ->assertSee('12 unit')
            ->assertSee('by Alex Rivera');
    }

    public function test_dashboard_does_not_expose_legacy_deliveries_in_search_or_activity(): void
    {
        $requester = User::factory()->create(['name' => 'Morgan Chen', 'role' => 'staff']);
        $legacyDelivery = Delivery::factory()->for($requester, 'requester')->create([
            'request_number' => 'DL-DASHBOARD-1',
            'recipient_name' => 'Dashboard recipient',
            'destination' => 'Legacy delivery location',
            'status' => 'in_transit',
        ]);
        $legacyDelivery->events()->create([
            'performed_by' => $requester->id,
            'event' => 'status_updated',
            'previous_status' => 'assigned',
            'status' => 'in_transit',
        ]);

        $this->actingAs($requester)
            ->get(route('dashboard', ['q' => 'Legacy delivery']))
            ->assertOk()
            ->assertDontSee('DL-DASHBOARD-1')
            ->assertDontSee('Legacy delivery location')
            ->assertDontSee('Delivery status updated');
    }

    public function test_dashboard_shows_purchase_request_count_pending_approvals_and_recent_activity(): void
    {
        $requester = User::factory()->create(['name' => 'Taylor Reed', 'role' => 'staff']);
        $pendingRequest = PurchaseRequest::factory()->for($requester, 'requester')->create([
            'request_number' => 'PR-PENDING-1',
            'title' => 'Replacement workstations',
            'status' => 'submitted',
        ]);
        PurchaseRequest::factory()->for($requester, 'requester')->create([
            'status' => 'approved',
        ]);
        $pendingRequest->events()->create([
            'performed_by' => $requester->id,
            'event' => 'submitted',
            'status' => 'submitted',
        ]);

        $this->actingAs($requester)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Purchase request submitted')
            ->assertSee('PR-PENDING-1')
            ->assertViewHas('pendingPurchaseRequestCount', 1)
            ->assertSee('data-dashboard-stat="pending-purchase-requests" data-dashboard-value="1"', false)
            ->assertSee($pendingRequest->title);
    }

    public function test_dashboard_search_finds_assets_inventory_items_and_purchase_requests(): void
    {
        $asset = Asset::query()->create([
            'name' => 'Searchable Device',
            'asset_type' => 'Laptop',
            'serial_number' => 'SEARCH-100',
            'condition' => 'good',
            'status' => 'available',
        ]);
        $item = InventoryItem::factory()->create([
            'name' => 'Searchable Supply',
            'sku' => 'SEARCH-SKU',
        ]);
        $purchaseRequest = PurchaseRequest::factory()->create([
            'request_number' => 'PR-SEARCH-100',
            'title' => 'Searchable purchase request',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->get(route('dashboard', ['q' => 'Searchable']))
            ->assertOk()
            ->assertSee($asset->name)
            ->assertSee($item->name)
            ->assertSee($purchaseRequest->request_number);
    }

    public function test_dashboard_escapes_search_terms_and_matching_record_names(): void
    {
        $dangerousName = '<script>alert("nexus")</script>';
        Asset::query()->create([
            'name' => $dangerousName,
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->get(route('dashboard', ['q' => 'script']))
            ->assertOk()
            ->assertSee($dangerousName)
            ->assertDontSee($dangerousName, false);
    }

    public function test_dashboard_shows_service_request_counts_and_maintenance_activity(): void
    {
        $requester = User::factory()->create(['name' => 'Jamie Rivera', 'role' => 'staff']);
        $maintenanceRequest = MaintenanceRequest::factory()
            ->for($requester, 'requester')
            ->create([
                'title' => 'Repair office laptop',
                'status' => 'submitted',
            ]);
        $maintenanceRequest->events()->create([
            'performed_by' => $requester->id,
            'event' => 'submitted',
            'status' => 'submitted',
            'notes' => 'Laptop will not power on.',
        ]);

        $this->actingAs($requester)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Service request submitted')
            ->assertSee('Repair office laptop')
            ->assertViewHas('recentActivities', fn ($activities): bool => $activities->contains(
                fn (array $activity): bool => $activity['description'] === 'Repair office laptop · '.$maintenanceRequest->asset->name,
            ));
    }
}
