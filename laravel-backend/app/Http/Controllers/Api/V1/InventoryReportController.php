<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Traits\AppResponses;
use Illuminate\Http\Request;

class InventoryReportController extends Controller
{
    use AppResponses;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'from_date' => ['sometimes', 'date'],
            'to_date' => [
                'sometimes',
                'date',
                ...($request->filled('from_date') ? ['after_or_equal:from_date'] : []),
            ],
        ]);

        $movementTotals = StockMovement::query()
            ->when(isset($filters['from_date']), fn ($query) => $query->whereDate('created_at', '>=', $filters['from_date']))
            ->when(isset($filters['to_date']), fn ($query) => $query->whereDate('created_at', '<=', $filters['to_date']))
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN quantity ELSE 0 END), 0) as stock_in_quantity")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN quantity ELSE 0 END), 0) as stock_out_quantity")
            ->first();

        $warehouseInventory = InventoryItem::query()
            ->selectRaw('warehouse_id, COUNT(*) as item_count, COALESCE(SUM(quantity), 0) as total_quantity')
            ->selectRaw('SUM(CASE WHEN quantity <= low_stock_threshold THEN 1 ELSE 0 END) as low_stock_count')
            ->selectRaw('SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END) as out_of_stock_count')
            ->groupBy('warehouse_id')
            ->get()
            ->keyBy('warehouse_id');

        $warehouses = Warehouse::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'address', 'description'])
            ->map(function (Warehouse $warehouse) use ($warehouseInventory) {
                $inventory = $warehouseInventory->get($warehouse->id);

                return [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                    'address' => $warehouse->address,
                    'description' => $warehouse->description,
                    'item_count' => (int) ($inventory->item_count ?? 0),
                    'total_quantity' => (float) ($inventory->total_quantity ?? 0),
                    'low_stock_count' => (int) ($inventory->low_stock_count ?? 0),
                    'out_of_stock_count' => (int) ($inventory->out_of_stock_count ?? 0),
                ];
            });

        return $this->success('Inventory report retrieved', [
            'summary' => [
                'item_count' => InventoryItem::count(),
                'total_quantity' => (float) InventoryItem::sum('quantity'),
                'low_stock_count' => InventoryItem::whereColumn('quantity', '<=', 'low_stock_threshold')->count(),
                'out_of_stock_count' => InventoryItem::where('quantity', '<=', 0)->count(),
                'warehouse_count' => Warehouse::count(),
                'stock_in_quantity' => (float) $movementTotals->stock_in_quantity,
                'stock_out_quantity' => (float) $movementTotals->stock_out_quantity,
            ],
            'warehouses' => $warehouses,
        ]);
    }
}
