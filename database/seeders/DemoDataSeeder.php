<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceWorkOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed linked example records for local development and demonstrations.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        DB::transaction(function (): void {
            $users = $this->seedUsers();
            $warehouses = $this->seedWarehouses();
            $items = $this->seedInventoryItems();
            $supplier = Supplier::query()->updateOrCreate([
                'email' => 'sales@northstar.example',
            ], [
                'name' => 'Northstar Construction Supply',
                'contact_name' => 'Samuel Rivera',
                'phone' => '+1-555-0142',
                'address' => '1200 Building Materials Avenue',
                'is_active' => true,
            ]);

            $this->clearDemoInventoryMovements();
            $assets = $this->seedAssets($users['employee']);

            $this->seedProcurement($users, $supplier, $warehouses['main'], $items);
            $this->seedOpeningInventory($users['manager'], $warehouses, $items);
            $this->seedMaintenance($users, $assets);
        });
    }

    /**
     * @return array{admin: User, manager: User, employee: User, technician: User}
     */
    private function seedUsers(): array
    {
        return [
            'admin' => $this->firstOrCreateUser('admin@efcharisto.test', 'Efcharisto Admin', UserRole::Admin),
            'manager' => $this->firstOrCreateUser('manager@efcharisto.test', 'Morgan Santos', UserRole::Staff),
            'employee' => $this->firstOrCreateUser('employee@efcharisto.test', 'Jordan Lee', UserRole::Staff),
            'technician' => $this->firstOrCreateUser('technician@efcharisto.test', 'Taylor Kim', UserRole::Staff),
        ];
    }

    private function firstOrCreateUser(string $email, string $name, UserRole $role): User
    {
        return User::query()->firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'password',
            'role' => $role,
        ]);
    }

    /**
     * @return array{main: Warehouse, north: Warehouse}
     */
    private function seedWarehouses(): array
    {
        return [
            'main' => Warehouse::query()->firstOrCreate(['code' => 'WH-MAIN'], [
                'name' => 'Main Warehouse',
                'location' => 'Manila',
                'notes' => 'Primary receiving and dispatch location.',
                'is_active' => true,
            ]),
            'north' => Warehouse::query()->firstOrCreate(['code' => 'WH-NORTH'], [
                'name' => 'North Annex',
                'location' => 'Quezon City',
                'notes' => 'Secondary storage location.',
                'is_active' => true,
            ]),
        ];
    }

    /**
     * @return array{steel: InventoryItem, nails: InventoryItem, screws: InventoryItem, roofing: InventoryItem, pipes: InventoryItem, welding: InventoryItem}
     */
    private function seedInventoryItems(): array
    {
        $items = [
            'steel' => ['legacy_sku' => 'ITM-KEY-001', 'sku' => 'MAT-STEEL-001', 'name' => 'Deformed Steel Bar 10mm', 'category' => 'Construction Materials', 'unit' => 'pcs', 'reorder_level' => 20, 'selling_price' => 320, 'selling_price_is_estimated' => false, 'description' => '10mm deformed steel reinforcement bar for concrete work.', 'is_active' => true],
            'nails' => ['legacy_sku' => 'ITM-MOU-001', 'sku' => 'MAT-NAIL-001', 'name' => 'Common Wire Nails 2in', 'category' => 'Fasteners', 'unit' => 'kg', 'reorder_level' => 10, 'selling_price' => 180, 'selling_price_is_estimated' => true, 'description' => 'Two-inch common wire nails for formwork and general construction.', 'is_active' => true],
            'screws' => ['legacy_sku' => 'ITM-TON-001', 'sku' => 'MAT-SCREW-001', 'name' => 'Self-Drilling Roofing Screws', 'category' => 'Fasteners', 'unit' => 'boxes', 'reorder_level' => 8, 'selling_price' => 350, 'selling_price_is_estimated' => true, 'description' => 'Corrosion-resistant self-drilling screws with sealing washers.', 'is_active' => true],
            'roofing' => ['legacy_sku' => null, 'sku' => 'MAT-ROOF-001', 'name' => 'Pre-painted Roofing Sheet', 'category' => 'Roofing Materials', 'unit' => 'sheets', 'reorder_level' => 8, 'selling_price' => 1250, 'selling_price_is_estimated' => false, 'description' => 'Pre-painted long-span metal roofing sheet.', 'is_active' => true],
            'pipes' => ['legacy_sku' => 'ITM-CAB-001', 'sku' => 'MAT-PIPE-001', 'name' => 'PVC Plumbing Pipe 1/2in', 'category' => 'Plumbing Materials', 'unit' => 'lengths', 'reorder_level' => 6, 'selling_price' => 240, 'selling_price_is_estimated' => false, 'description' => 'One-half-inch PVC pipe for building plumbing.', 'is_active' => true],
            'welding' => ['legacy_sku' => null, 'sku' => 'MAT-WELD-001', 'name' => 'Welding Electrode E6013', 'category' => 'Welding Materials', 'unit' => 'kg', 'reorder_level' => 10, 'selling_price' => 280, 'selling_price_is_estimated' => false, 'description' => 'E6013 mild-steel welding electrodes for general fabrication.', 'is_active' => true],
        ];

        $seededItems = [];

        foreach ($items as $key => $attributes) {
            $legacySku = $attributes['legacy_sku'];
            unset($attributes['legacy_sku']);
            $sku = $attributes['sku'];
            unset($attributes['sku']);
            $inventoryItem = $legacySku === null
                ? null
                : InventoryItem::query()->where('sku', $legacySku)->first();
            $inventoryItem ??= InventoryItem::query()->where('sku', $sku)->first();

            if ($inventoryItem === null) {
                $inventoryItem = new InventoryItem;
            }

            $inventoryItem->fill(['sku' => $sku, ...$attributes]);
            $inventoryItem->save();
            $seededItems[$key] = $inventoryItem;
        }

        return $seededItems;
    }

    /**
     * @return array{assigned: Asset, activeMaintenance: Asset, pendingMaintenance: Asset, completedMaintenance: Asset}
     */
    private function seedAssets(User $employee): array
    {
        $assigned = $this->firstOrCreateAsset('AST-DEMO-001', [
            'name' => 'Miller Arc Welding Machine',
            'asset_type' => 'Welding Equipment',
            'model' => 'Thunderbolt 225',
            'manufacturer' => 'Miller',
            'purchase_date' => now()->subMonths(5)->toDateString(),
            'purchase_value' => 35000,
            'purchase_value_is_estimated' => true,
            'condition' => 'good',
            'status' => 'assigned',
            'assignment_date' => now()->subMonths(2)->toDateString(),
            'assigned_to' => 'Jordan Lee',
            'department' => 'Welding Crew',
            'location' => 'Main Workshop',
            'notes' => 'Assigned reusable welding machine for fabrication work.',
        ]);
        $this->firstOrCreateAssignmentHistory($assigned, 'assigned', $employee, [
            'status' => 'assigned',
            'assigned_to' => 'Jordan Lee',
            'department' => 'Welding Crew',
            'condition' => 'good',
            'assignment_date' => now()->subMonths(2)->toDateString(),
        ]);

        $activeMaintenance = $this->firstOrCreateAsset('AST-DEMO-002', [
            'name' => 'Honda Portable Generator',
            'asset_type' => 'Power Equipment',
            'model' => 'EG6500CXS',
            'manufacturer' => 'Honda',
            'purchase_date' => now()->subYear()->toDateString(),
            'purchase_value' => 85000,
            'purchase_value_is_estimated' => true,
            'condition' => 'fair',
            'status' => 'maintenance',
            'assignment_date' => now()->subMonths(8)->toDateString(),
            'assigned_to' => 'Jordan Lee',
            'department' => 'Site Operations',
            'location' => 'Main Workshop',
            'notes' => 'Awaiting inspection of the generator fuel system.',
        ]);
        $this->firstOrCreateAssignmentHistory($activeMaintenance, 'assigned', $employee, [
            'status' => 'assigned',
            'assigned_to' => 'Jordan Lee',
            'department' => 'Site Operations',
            'condition' => 'fair',
            'assignment_date' => now()->subMonths(8)->toDateString(),
        ]);
        $this->firstOrCreateAssignmentHistory($activeMaintenance, 'maintenance_started', $employee, [
            'previous_status' => 'assigned',
            'previous_assigned_to' => 'Jordan Lee',
            'previous_department' => 'Site Operations',
            'previous_condition' => 'fair',
            'status' => 'maintenance',
            'assigned_to' => 'Jordan Lee',
            'department' => 'Site Operations',
            'condition' => 'fair',
            'assignment_date' => now()->subMonths(8)->toDateString(),
        ]);

        $pendingMaintenance = $this->firstOrCreateAsset('AST-DEMO-003', [
            'name' => 'Aluminum Extension Ladder',
            'asset_type' => 'Access Equipment',
            'model' => 'Pro Reach 24ft',
            'manufacturer' => 'Werner',
            'purchase_date' => now()->subMonths(10)->toDateString(),
            'purchase_value' => 15000,
            'purchase_value_is_estimated' => true,
            'condition' => 'good',
            'status' => 'assigned',
            'assignment_date' => now()->subMonths(6)->toDateString(),
            'assigned_to' => 'Jordan Lee',
            'department' => 'Facilities Maintenance',
            'location' => 'Main Workshop',
            'notes' => 'Service request reports a loose locking hinge.',
        ]);
        $this->firstOrCreateAssignmentHistory($pendingMaintenance, 'assigned', $employee, [
            'status' => 'assigned',
            'assigned_to' => 'Jordan Lee',
            'department' => 'Facilities Maintenance',
            'condition' => 'good',
            'assignment_date' => now()->subMonths(6)->toDateString(),
        ]);

        $completedMaintenance = $this->firstOrCreateAsset('AST-DEMO-004', [
            'name' => 'Makita Angle Grinder',
            'asset_type' => 'Power Tool',
            'model' => 'GA7021',
            'manufacturer' => 'Makita',
            'purchase_date' => now()->subMonths(7)->toDateString(),
            'purchase_value' => 15000,
            'purchase_value_is_estimated' => true,
            'condition' => 'good',
            'status' => 'assigned',
            'assignment_date' => now()->subMonths(5)->toDateString(),
            'assigned_to' => 'Jordan Lee',
            'department' => 'Welding Crew',
            'location' => 'Main Workshop',
            'notes' => 'Returned to service after guard and bearing inspection.',
        ]);
        $this->firstOrCreateAssignmentHistory($completedMaintenance, 'assigned', $employee, [
            'status' => 'assigned',
            'assigned_to' => 'Jordan Lee',
            'department' => 'Welding Crew',
            'condition' => 'good',
            'assignment_date' => now()->subMonths(5)->toDateString(),
        ]);

        return [
            'assigned' => $assigned,
            'activeMaintenance' => $activeMaintenance,
            'pendingMaintenance' => $pendingMaintenance,
            'completedMaintenance' => $completedMaintenance,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function firstOrCreateAsset(string $serialNumber, array $attributes): Asset
    {
        return Asset::query()->updateOrCreate(
            ['serial_number' => $serialNumber],
            $attributes,
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function firstOrCreateAssignmentHistory(Asset $asset, string $event, User $performedBy, array $attributes): void
    {
        $asset->assignmentHistories()->updateOrCreate(
            ['event' => $event],
            ['performed_by' => $performedBy->id, ...$attributes],
        );
    }

    /**
     * @param  array{admin: User, manager: User, employee: User, technician: User, courier: User}  $users
     * @param  array{steel: InventoryItem, nails: InventoryItem, screws: InventoryItem, roofing: InventoryItem, pipes: InventoryItem, welding: InventoryItem}  $items
     */
    private function seedProcurement(array $users, Supplier $supplier, Warehouse $warehouse, array $items): void
    {
        $this->firstOrCreatePurchaseRequest(
            'PR-DEMO-001',
            'Fasteners for workshop and roofing work',
            'Restock common nails and roofing screws for scheduled repair work.',
            'submitted',
            $users['employee'],
            $users['manager'],
            [
                ['name' => $items['nails']->name, 'description' => $items['nails']->description, 'quantity' => 20, 'unit' => $items['nails']->unit, 'estimated_unit_price' => 180],
                ['name' => $items['screws']->name, 'description' => $items['screws']->description, 'quantity' => 8, 'unit' => $items['screws']->unit, 'estimated_unit_price' => 350],
            ],
        );

        $orderedRequest = $this->firstOrCreatePurchaseRequest(
            'PR-DEMO-002',
            'Roofing and plumbing materials',
            'Purchase roofing sheets and PVC pipe for the north annex repairs.',
            'ordered',
            $users['employee'],
            $users['manager'],
            [
                ['name' => $items['roofing']->name, 'description' => $items['roofing']->description, 'quantity' => 5, 'unit' => $items['roofing']->unit, 'estimated_unit_price' => 1250],
                ['name' => $items['pipes']->name, 'description' => $items['pipes']->description, 'quantity' => 10, 'unit' => $items['pipes']->unit, 'estimated_unit_price' => 240],
            ],
        );
        $orderedOrder = PurchaseOrder::query()->updateOrCreate(['order_number' => 'PO-DEMO-001'], [
            'purchase_request_id' => $orderedRequest->id,
            'supplier_id' => $supplier->id,
            'status' => 'ordered',
            'expected_delivery_at' => now()->addDays(5)->toDateString(),
            'ordered_at' => now()->subDay(),
            'tracking_reference' => 'NS-TRACK-2048',
            'created_by' => $users['manager']->id,
            'total_amount' => 8650,
            'warehouse_id' => $warehouse->id,
        ]);
        $orderedOrder->items()->delete();
        foreach ([
            ['item' => $items['roofing'], 'quantity' => 5, 'price' => 1250],
            ['item' => $items['pipes'], 'quantity' => 10, 'price' => 240],
        ] as $line) {
            $orderedOrder->items()->create([
                'name' => $line['item']->name,
                'description' => $line['item']->description,
                'quantity' => $line['quantity'],
                'unit' => $line['item']->unit,
                'unit_price' => $line['price'],
                'inventory_item_id' => $line['item']->id,
            ]);
        }

        $receivedRequest = $this->firstOrCreatePurchaseRequest(
            'PR-DEMO-003',
            'Structural steel and welding supplies',
            'Restock steel bars and welding electrodes for fabrication and repair.',
            'received',
            $users['employee'],
            $users['manager'],
            [
                ['name' => $items['steel']->name, 'description' => $items['steel']->description, 'quantity' => 10, 'unit' => $items['steel']->unit, 'estimated_unit_price' => 320],
                ['name' => $items['welding']->name, 'description' => $items['welding']->description, 'quantity' => 5, 'unit' => $items['welding']->unit, 'estimated_unit_price' => 280],
            ],
        );
        $receivedOrder = PurchaseOrder::query()->updateOrCreate(['order_number' => 'PO-DEMO-002'], [
            'purchase_request_id' => $receivedRequest->id,
            'supplier_id' => $supplier->id,
            'status' => 'received',
            'expected_delivery_at' => now()->subDays(2)->toDateString(),
            'ordered_at' => now()->subDays(7),
            'received_at' => now()->subDays(2),
            'tracking_reference' => 'NS-TRACK-2016',
            'created_by' => $users['manager']->id,
            'received_by' => $users['manager']->id,
            'total_amount' => 4600,
            'warehouse_id' => $warehouse->id,
        ]);
        $receivedOrder->items()->delete();
        foreach ([
            ['item' => $items['steel'], 'quantity' => 10, 'price' => 320],
            ['item' => $items['welding'], 'quantity' => 5, 'price' => 280],
        ] as $line) {
            $receivedOrder->items()->create([
                'name' => $line['item']->name,
                'description' => $line['item']->description,
                'quantity' => $line['quantity'],
                'unit' => $line['item']->unit,
                'unit_price' => $line['price'],
                'inventory_item_id' => $line['item']->id,
            ]);

            $this->firstOrCreateMovement(
                $line['item'],
                $warehouse,
                $users['manager'],
                'in',
                $line['quantity'],
                'PO-DEMO-002',
                'Received against purchase order PO-DEMO-002.',
            );
        }
    }

    /**
     * @param  list<array{name: string, description: string, quantity: int, unit: string, estimated_unit_price: int}>  $lines
     */
    private function firstOrCreatePurchaseRequest(
        string $number,
        string $title,
        string $purpose,
        string $status,
        User $requester,
        User $reviewer,
        array $lines,
    ): PurchaseRequest {
        $reviewed = $status !== 'submitted';
        $purchaseRequest = PurchaseRequest::query()->updateOrCreate(['request_number' => $number], [
            'title' => $title,
            'purpose' => $purpose,
            'status' => $status,
            'requested_by' => $requester->id,
            'reviewed_by' => $reviewed ? $reviewer->id : null,
            'reviewed_at' => $reviewed ? now()->subDays(3) : null,
            'review_notes' => $reviewed ? 'Approved for fulfillment.' : null,
        ]);

        $purchaseRequest->items()->delete();
        $purchaseRequest->events()->delete();
        foreach ($lines as $line) {
            $purchaseRequest->items()->create([
                'name' => $line['name'],
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'unit' => $line['unit'],
                'estimated_unit_price' => $line['estimated_unit_price'],
            ]);
        }

        $purchaseRequest->events()->create([
            'event' => 'submitted',
            'performed_by' => $requester->id,
            'status' => 'submitted',
            'notes' => $purpose,
        ]);

        if ($reviewed) {
            $purchaseRequest->events()->create([
                'event' => 'approved',
                'performed_by' => $reviewer->id,
                'previous_status' => 'submitted',
                'status' => 'approved',
                'notes' => 'Approved for fulfillment.',
            ]);
        }

        if (in_array($status, ['ordered', 'received'], true)) {
            $purchaseRequest->events()->create([
                'event' => 'purchase_order_created',
                'performed_by' => $reviewer->id,
                'previous_status' => 'approved',
                'status' => 'ordered',
                'notes' => 'Purchase order created.',
            ]);
        }

        if ($status === 'received') {
            $purchaseRequest->events()->create([
                'event' => 'received',
                'performed_by' => $reviewer->id,
                'previous_status' => 'ordered',
                'status' => 'received',
                'notes' => 'Received into the main warehouse.',
            ]);
        }

        return $purchaseRequest;
    }

    /**
     * @param  array{main: Warehouse, north: Warehouse}  $warehouses
     * @param  array{steel: InventoryItem, nails: InventoryItem, screws: InventoryItem, roofing: InventoryItem, pipes: InventoryItem, welding: InventoryItem}  $items
     */
    private function seedOpeningInventory(User $manager, array $warehouses, array $items): void
    {
        $openingBalances = [
            ['item' => $items['steel'], 'warehouse' => $warehouses['main'], 'quantity' => 8, 'reference' => 'DEMO-OPENING-MAIN-STEEL'],
            ['item' => $items['nails'], 'warehouse' => $warehouses['main'], 'quantity' => 15, 'reference' => 'DEMO-OPENING-MAIN-NAILS'],
            ['item' => $items['screws'], 'warehouse' => $warehouses['main'], 'quantity' => 4, 'reference' => 'DEMO-OPENING-MAIN-SCREWS'],
            ['item' => $items['screws'], 'warehouse' => $warehouses['north'], 'quantity' => 2, 'reference' => 'DEMO-OPENING-NORTH-SCREWS'],
            ['item' => $items['roofing'], 'warehouse' => $warehouses['main'], 'quantity' => 8, 'reference' => 'DEMO-OPENING-MAIN-ROOFING'],
            ['item' => $items['pipes'], 'warehouse' => $warehouses['main'], 'quantity' => 12, 'reference' => 'DEMO-OPENING-MAIN-PIPES'],
            ['item' => $items['pipes'], 'warehouse' => $warehouses['north'], 'quantity' => 4, 'reference' => 'DEMO-OPENING-NORTH-PIPES'],
            ['item' => $items['welding'], 'warehouse' => $warehouses['main'], 'quantity' => 8, 'reference' => 'DEMO-OPENING-MAIN-WELDING'],
        ];

        foreach ($openingBalances as $balance) {
            $this->firstOrCreateMovement(
                $balance['item'],
                $balance['warehouse'],
                $manager,
                'in',
                $balance['quantity'],
                $balance['reference'],
                'Demo opening stock balance.',
            );
        }

        $stockBalances = [
            ['item' => $items['steel'], 'warehouse' => $warehouses['main'], 'quantity' => 18],
            ['item' => $items['nails'], 'warehouse' => $warehouses['main'], 'quantity' => 15],
            ['item' => $items['screws'], 'warehouse' => $warehouses['main'], 'quantity' => 4],
            ['item' => $items['screws'], 'warehouse' => $warehouses['north'], 'quantity' => 2],
            ['item' => $items['roofing'], 'warehouse' => $warehouses['main'], 'quantity' => 6],
            ['item' => $items['pipes'], 'warehouse' => $warehouses['main'], 'quantity' => 12],
            ['item' => $items['pipes'], 'warehouse' => $warehouses['north'], 'quantity' => 4],
            ['item' => $items['welding'], 'warehouse' => $warehouses['main'], 'quantity' => 11],
        ];

        foreach ($stockBalances as $balance) {
            InventoryStock::query()->updateOrCreate([
                'inventory_item_id' => $balance['item']->id,
                'warehouse_id' => $balance['warehouse']->id,
            ], ['quantity' => $balance['quantity']]);
        }
    }

    private function clearDemoInventoryMovements(): void
    {
        InventoryMovement::query()
            ->whereIn('reference', [
                'PO-DEMO-002',
                'DL-DEMO-001',
                'DL-DEMO-002',
                'DEMO-OPENING-MAIN-KEYBOARD',
                'DEMO-OPENING-MAIN-MOUSE',
                'DEMO-OPENING-MAIN-TONER',
                'DEMO-OPENING-NORTH-TONER',
                'DEMO-OPENING-MAIN-CABLE',
                'DEMO-OPENING-NORTH-CABLE',
            ])
            ->delete();
    }

    private function firstOrCreateMovement(
        InventoryItem $item,
        Warehouse $warehouse,
        User $performedBy,
        string $type,
        int $quantity,
        string $reference,
        string $notes,
    ): void {
        InventoryMovement::query()->firstOrCreate([
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'reference' => $reference,
        ], [
            'performed_by' => $performedBy->id,
            'type' => $type,
            'quantity' => $quantity,
            'notes' => $notes,
        ]);
    }

    /**
     * @param  array{admin: User, manager: User, employee: User, technician: User, courier: User}  $users
     * @param  array{assigned: Asset, activeMaintenance: Asset, pendingMaintenance: Asset, completedMaintenance: Asset}  $assets
     */
    private function seedMaintenance(array $users, array $assets): void
    {
        $pending = $this->firstOrCreateMaintenanceRequest(
            $assets['pendingMaintenance'],
            $users['employee'],
            'Extension ladder locking hinge is loose',
            'Inspect and repair the ladder locking hinge before it is returned to service.',
            'normal',
            'submitted',
        );
        $pending->events()->firstOrCreate(['event' => 'submitted'], [
            'performed_by' => $users['employee']->id,
            'status' => 'submitted',
            'notes' => 'Service request submitted.',
        ]);

        $active = $this->firstOrCreateMaintenanceRequest(
            $assets['activeMaintenance'],
            $users['employee'],
            'Generator fuel system inspection',
            'The portable generator stalls under load; inspect its fuel filter and delivery system.',
            'high',
            'in_progress',
            $users['manager'],
        );
        $active->events()->firstOrCreate(['event' => 'submitted'], [
            'performed_by' => $users['employee']->id,
            'status' => 'submitted',
            'notes' => 'Service request submitted.',
        ]);
        $active->events()->firstOrCreate(['event' => 'approved'], [
            'performed_by' => $users['manager']->id,
            'previous_status' => 'submitted',
            'status' => 'approved',
            'notes' => 'Approved for inspection.',
        ]);
        $activeWorkOrder = MaintenanceWorkOrder::query()->updateOrCreate(['maintenance_request_id' => $active->id], [
            'asset_id' => $assets['activeMaintenance']->id,
            'assigned_to' => $users['technician']->id,
            'created_by' => $users['manager']->id,
            'status' => 'in_progress',
            'previous_asset_status' => 'assigned',
            'previous_asset_condition' => 'fair',
            'work_description' => 'Inspect the fuel filter, lines, and carburetor; test the generator under load.',
            'started_at' => now()->subHours(6),
        ]);
        $active->events()->firstOrCreate(['event' => 'work_order_created'], [
            'maintenance_work_order_id' => $activeWorkOrder->id,
            'performed_by' => $users['manager']->id,
            'previous_status' => 'approved',
            'status' => 'in_progress',
            'notes' => 'Work order assigned to Taylor Kim.',
        ]);
        $active->events()->firstOrCreate(['event' => 'work_started'], [
            'maintenance_work_order_id' => $activeWorkOrder->id,
            'performed_by' => $users['technician']->id,
            'previous_status' => 'open',
            'status' => 'in_progress',
            'notes' => 'Inspection started.',
        ]);

        $completed = $this->firstOrCreateMaintenanceRequest(
            $assets['completedMaintenance'],
            $users['employee'],
            'Angle grinder guard and bearing service',
            'The grinder guard was sticking and the bearings required inspection.',
            'low',
            'completed',
            $users['manager'],
        );
        $completed->events()->firstOrCreate(['event' => 'submitted'], [
            'performed_by' => $users['employee']->id,
            'status' => 'submitted',
            'notes' => 'Service request submitted.',
        ]);
        $completed->events()->firstOrCreate(['event' => 'approved'], [
            'performed_by' => $users['manager']->id,
            'previous_status' => 'submitted',
            'status' => 'approved',
            'notes' => 'Approved for repair.',
        ]);
        $completedWorkOrder = MaintenanceWorkOrder::query()->updateOrCreate(['maintenance_request_id' => $completed->id], [
            'asset_id' => $assets['completedMaintenance']->id,
            'assigned_to' => $users['technician']->id,
            'created_by' => $users['manager']->id,
            'status' => 'completed',
            'previous_asset_status' => 'assigned',
            'previous_asset_condition' => 'fair',
            'work_description' => 'Inspect and secure the wheel guard; service the spindle bearings.',
            'work_notes' => 'Secured the guard, serviced the bearings, and verified the grinder under no load.',
            'resulting_condition' => 'good',
            'started_at' => now()->subDays(4),
            'completed_at' => now()->subDays(3),
        ]);
        $completed->events()->firstOrCreate(['event' => 'work_order_created'], [
            'maintenance_work_order_id' => $completedWorkOrder->id,
            'performed_by' => $users['manager']->id,
            'previous_status' => 'approved',
            'status' => 'in_progress',
            'notes' => 'Work order assigned to Taylor Kim.',
        ]);
        $completed->events()->firstOrCreate(['event' => 'work_started'], [
            'maintenance_work_order_id' => $completedWorkOrder->id,
            'performed_by' => $users['technician']->id,
            'previous_status' => 'open',
            'status' => 'in_progress',
            'notes' => 'Repair started.',
        ]);
        $completed->events()->firstOrCreate(['event' => 'work_completed'], [
            'maintenance_work_order_id' => $completedWorkOrder->id,
            'performed_by' => $users['technician']->id,
            'previous_status' => 'in_progress',
            'status' => 'completed',
            'notes' => 'Guard secured and spindle bearings serviced; tool passed a no-load test.',
        ]);
        $this->firstOrCreateAssignmentHistory($assets['completedMaintenance'], 'maintenance_completed', $users['technician'], [
            'previous_status' => 'maintenance',
            'previous_assigned_to' => 'Jordan Lee',
            'previous_department' => 'Welding Crew',
            'previous_condition' => 'fair',
            'status' => 'assigned',
            'assigned_to' => 'Jordan Lee',
            'department' => 'Welding Crew',
            'condition' => 'good',
            'assignment_date' => now()->subMonths(5)->toDateString(),
        ]);
    }

    private function firstOrCreateMaintenanceRequest(
        Asset $asset,
        User $requester,
        string $title,
        string $description,
        string $priority,
        string $status,
        ?User $reviewer = null,
    ): MaintenanceRequest {
        $maintenanceRequest = MaintenanceRequest::query()->updateOrCreate([
            'asset_id' => $asset->id,
        ], [
            'requested_by' => $requester->id,
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => $reviewer === null ? null : now()->subDays(2),
            'title' => $title,
            'issue_description' => $description,
            'priority' => $priority,
            'status' => $status,
            'review_notes' => $reviewer === null ? null : 'Reviewed and approved.',
        ]);

        $maintenanceRequest->events()->delete();

        return $maintenanceRequest;
    }
}
