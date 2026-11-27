<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use App\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoCatalogSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        DB::transaction(function (): void {
            $manager = User::query()->firstOrCreate(['email' => 'manager@efcharisto.test'], [
                'name' => 'Morgan Santos',
                'password' => 'password',
                'role' => UserRole::Staff,
            ]);
            $warehouse = Warehouse::query()->firstOrCreate(['code' => 'WH-MAIN'], [
                'name' => 'Main Warehouse',
                'location' => 'Manila',
                'is_active' => true,
            ]);

            $items = $this->seedMaterials();
            $this->seedEquipment();
            $this->seedOpeningStock($items, $warehouse, $manager);
            $this->seedSales($items, $warehouse, $manager);
        });
    }

    /**
     * @return array<string, InventoryItem>
     */
    private function seedMaterials(): array
    {
        $catalog = [
            'cement' => ['sku' => 'MAT-CEMENT-001', 'name' => 'Portland Cement 40kg', 'category' => 'Construction Materials', 'unit' => 'bags', 'reorder_level' => 10, 'selling_price' => 295],
            'sand' => ['sku' => 'MAT-SAND-001', 'name' => 'Washed Sand', 'category' => 'Aggregates', 'unit' => 'm3', 'reorder_level' => 5, 'selling_price' => 1650],
            'gravel' => ['sku' => 'MAT-GRAVEL-001', 'name' => 'Crushed Gravel 3/4in', 'category' => 'Aggregates', 'unit' => 'm3', 'reorder_level' => 5, 'selling_price' => 1950],
            'plywood' => ['sku' => 'MAT-PLYWOOD-001', 'name' => 'Marine Plywood 12mm 4x8', 'category' => 'Lumber & Sheet Goods', 'unit' => 'sheets', 'reorder_level' => 8, 'selling_price' => 720],
            'lumber' => ['sku' => 'MAT-LUMBER-001', 'name' => 'Treated Lumber 2x4x8', 'category' => 'Lumber & Sheet Goods', 'unit' => 'pcs', 'reorder_level' => 10, 'selling_price' => 420],
            'block' => ['sku' => 'MAT-CHB-001', 'name' => 'Concrete Hollow Block 4in', 'category' => 'Masonry', 'unit' => 'pcs', 'reorder_level' => 100, 'selling_price' => 18],
            'pvc_cement' => ['sku' => 'MAT-PVC-CEMENT-001', 'name' => 'PVC Solvent Cement 500ml', 'category' => 'Plumbing Materials', 'unit' => 'cans', 'reorder_level' => 6, 'selling_price' => 180],
            'copper_wire' => ['sku' => 'MAT-WIRE-001', 'name' => 'Copper Wire 2.0mm', 'category' => 'Electrical Materials', 'unit' => 'rolls', 'reorder_level' => 5, 'selling_price' => 1450],
            'gi_pipe' => ['sku' => 'MAT-GI-PIPE-001', 'name' => 'Galvanized Iron Pipe 1in', 'category' => 'Plumbing Materials', 'unit' => 'lengths', 'reorder_level' => 8, 'selling_price' => 590],
            'paint' => ['sku' => 'MAT-PAINT-001', 'name' => 'Interior Latex Paint 4L', 'category' => 'Paint & Finishes', 'unit' => 'cans', 'reorder_level' => 5, 'selling_price' => 980],
            'tile_adhesive' => ['sku' => 'MAT-TILE-ADHESIVE-001', 'name' => 'Tile Adhesive 25kg', 'category' => 'Masonry', 'unit' => 'bags', 'reorder_level' => 8, 'selling_price' => 275],
            'roofing_nails' => ['sku' => 'MAT-ROOF-NAIL-001', 'name' => 'Umbrella Roofing Nails 1kg', 'category' => 'Fasteners', 'unit' => 'kg', 'reorder_level' => 5, 'selling_price' => 170],
        ];
        $items = [];

        foreach ($catalog as $key => $attributes) {
            $items[$key] = InventoryItem::query()->updateOrCreate(
                ['sku' => $attributes['sku']],
                [
                    ...$attributes,
                    'selling_price_is_estimated' => true,
                    'description' => 'Estimated demo catalog price; update it when a purchase order is received.',
                    'is_active' => true,
                ],
            );
        }

        return $items;
    }

    private function seedEquipment(): void
    {
        foreach ([
            ['serial_number' => 'DEMO-EQUIP-001', 'name' => 'DeWalt Circular Saw', 'asset_type' => 'Power Tool', 'model' => 'DWE575', 'manufacturer' => 'DeWalt', 'purchase_value' => 18000],
            ['serial_number' => 'DEMO-EQUIP-002', 'name' => 'Honda Plate Compactor', 'asset_type' => 'Construction Equipment', 'model' => 'FG110', 'manufacturer' => 'Honda', 'purchase_value' => 85000],
            ['serial_number' => 'DEMO-EQUIP-003', 'name' => 'Bosch Rotary Hammer', 'asset_type' => 'Power Tool', 'model' => 'GBH 2-28', 'manufacturer' => 'Bosch', 'purchase_value' => 20000],
            ['serial_number' => 'DEMO-EQUIP-004', 'name' => 'Industrial Wheelbarrow', 'asset_type' => 'Material Handling', 'model' => 'WB-100', 'manufacturer' => 'Demo Supply', 'purchase_value' => 7000],
            ['serial_number' => 'DEMO-EQUIP-005', 'name' => 'Portable Air Compressor', 'asset_type' => 'Power Equipment', 'model' => 'AC-24L', 'manufacturer' => 'Demo Supply', 'purchase_value' => 35000],
            ['serial_number' => 'DEMO-EQUIP-006', 'name' => 'Portable Water Pump', 'asset_type' => 'Power Equipment', 'model' => 'WB30X', 'manufacturer' => 'Honda', 'purchase_value' => 24000],
        ] as $asset) {
            Asset::query()->updateOrCreate(
                ['serial_number' => $asset['serial_number']],
                [
                    ...$asset,
                    'purchase_value_is_estimated' => true,
                    'purchase_date' => now()->subMonths(6)->toDateString(),
                    'condition' => 'good',
                    'status' => 'available',
                    'location' => 'Main Warehouse',
                    'notes' => 'Demo equipment with estimated purchase value.',
                ],
            );
        }
    }

    /**
     * @param  array<string, InventoryItem>  $items
     */
    private function seedOpeningStock(array $items, Warehouse $warehouse, User $manager): void
    {
        foreach ([
            'cement' => 40,
            'sand' => 12,
            'gravel' => 10,
            'plywood' => 20,
            'lumber' => 30,
            'block' => 500,
            'pvc_cement' => 24,
            'copper_wire' => 18,
            'gi_pipe' => 20,
            'paint' => 20,
            'tile_adhesive' => 40,
            'roofing_nails' => 25,
        ] as $key => $quantity) {
            $item = $items[$key];
            $reference = 'DEMO-OPENING-'.$item->sku;
            $movement = InventoryMovement::query()->where('reference', $reference)->first();

            if ($movement === null) {
                InventoryMovement::query()->create([
                    'inventory_item_id' => $item->id,
                    'warehouse_id' => $warehouse->id,
                    'performed_by' => $manager->id,
                    'type' => 'in',
                    'quantity' => $quantity,
                    'reference' => $reference,
                    'notes' => 'Demo opening stock balance.',
                ]);
                InventoryStock::query()->firstOrCreate([
                    'inventory_item_id' => $item->id,
                    'warehouse_id' => $warehouse->id,
                ], ['quantity' => 0])->increment('quantity', $quantity);

                continue;
            }

            if ((int) $movement->inventory_item_id !== $item->id
                || (int) $movement->warehouse_id !== $warehouse->id
                || $movement->type !== 'in'
                || $movement->quantity !== $quantity
                || ! InventoryStock::query()
                    ->where('inventory_item_id', $item->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->exists()) {
                throw new RuntimeException("Demo opening stock reference {$reference} conflicts with existing inventory data.");
            }
        }
    }

    /**
     * @param  array<string, InventoryItem>  $items
     */
    private function seedSales(array $items, Warehouse $warehouse, User $manager): void
    {
        foreach ([
            ['reference' => 'DEMO-SALE-001', 'item' => 'cement', 'quantity' => 3, 'customer' => 'North Ridge Builders'],
            ['reference' => 'DEMO-SALE-002', 'item' => 'sand', 'quantity' => 1, 'customer' => 'Summit Construction'],
            ['reference' => 'DEMO-SALE-003', 'item' => 'plywood', 'quantity' => 2, 'customer' => 'Harbor Renovations'],
            ['reference' => 'DEMO-SALE-004', 'item' => 'block', 'quantity' => 30, 'customer' => 'Pioneer Homes'],
            ['reference' => 'DEMO-SALE-005', 'item' => 'paint', 'quantity' => 2, 'customer' => 'Vista Property Group'],
            ['reference' => 'DEMO-SALE-006', 'item' => 'copper_wire', 'quantity' => 1, 'customer' => 'Brightline Electrical'],
            ['reference' => 'DEMO-SALE-007', 'item' => 'tile_adhesive', 'quantity' => 3, 'customer' => 'Cedar Renovation'],
            ['reference' => 'DEMO-SALE-008', 'item' => 'roofing_nails', 'quantity' => 4, 'customer' => 'North Ridge Builders'],
        ] as $saleData) {
            $item = $items[$saleData['item']];
            $movement = InventoryMovement::query()->where('reference', $saleData['reference'])->first();

            if ($movement !== null) {
                if ((int) $movement->inventory_item_id !== $item->id
                    || (int) $movement->warehouse_id !== $warehouse->id
                    || $movement->type !== 'out'
                    || $movement->quantity !== $saleData['quantity']) {
                    throw new RuntimeException("Demo sale reference {$saleData['reference']} conflicts with existing inventory data.");
                }

                if ($movement->sale_id === null) {
                    $sale = $this->createSale($item, $warehouse, $manager, $saleData);
                    $movement->update(['sale_id' => $sale->id]);
                } else {
                    $sale = Sale::query()->findOrFail($movement->sale_id);

                    if ((int) $sale->inventory_item_id !== $item->id
                        || (int) $sale->warehouse_id !== $warehouse->id
                        || $sale->quantity !== $saleData['quantity']) {
                        throw new RuntimeException("Demo sale reference {$saleData['reference']} points to an incompatible sale.");
                    }
                }

                continue;
            }

            $stock = InventoryStock::query()
                ->where('inventory_item_id', $item->id)
                ->where('warehouse_id', $warehouse->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($stock->quantity < $saleData['quantity']) {
                throw new RuntimeException("Not enough demo stock for {$saleData['reference']}.");
            }

            $sale = $this->createSale($item, $warehouse, $manager, $saleData);
            $stock->decrement('quantity', $saleData['quantity']);

            InventoryMovement::query()->create([
                'inventory_item_id' => $item->id,
                'warehouse_id' => $warehouse->id,
                'performed_by' => $manager->id,
                'sale_id' => $sale->id,
                'type' => 'out',
                'quantity' => $saleData['quantity'],
                'reference' => $saleData['reference'],
                'notes' => 'Demo sale; stock deducted automatically.',
            ]);
        }
    }

    /**
     * @param  array{reference: string, item: string, quantity: int, customer: string}  $saleData
     */
    private function createSale(InventoryItem $item, Warehouse $warehouse, User $manager, array $saleData): Sale
    {
        $unitPriceCents = (int) round((float) $item->selling_price * 100);

        return Sale::query()->create([
            'inventory_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'sold_by' => $manager->id,
            'quantity' => $saleData['quantity'],
            'unit_price' => number_format($unitPriceCents / 100, 2, '.', ''),
            'total_amount' => number_format(($unitPriceCents * $saleData['quantity']) / 100, 2, '.', ''),
            'customer_name' => $saleData['customer'],
            'notes' => 'Demo sale generated from the saved catalog price.',
        ]);
    }
}
