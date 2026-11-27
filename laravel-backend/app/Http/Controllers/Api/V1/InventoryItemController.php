<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Traits\AppResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryItemController extends Controller
{
    use AppResponses;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'warehouse_id' => ['sometimes', 'integer', 'exists:warehouses,id'],
            'search' => ['sometimes', 'string', 'max:255'],
            'stock_status' => ['sometimes', Rule::in(['available', 'low_stock', 'out_of_stock'])],
        ]);

        $items = InventoryItem::with('warehouse')->orderBy('name');

        if (isset($filters['warehouse_id'])) {
            $items->where('warehouse_id', $filters['warehouse_id']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $items->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if (($filters['stock_status'] ?? null) === 'available') {
            $items->where('quantity', '>', 0);
        } elseif (($filters['stock_status'] ?? null) === 'low_stock') {
            $items->whereColumn('quantity', '<=', 'low_stock_threshold');
        } elseif (($filters['stock_status'] ?? null) === 'out_of_stock') {
            $items->where('quantity', '<=', 0);
        }

        return $this->success('Inventory retrieved', $items->paginate(15));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'sku' => ['required', 'string', 'max:255', 'unique:inventory_items,sku'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'unit' => ['sometimes', 'required', 'string', 'max:32'],
            'low_stock_threshold' => ['sometimes', 'required', 'numeric', 'min:0', 'decimal:0,3', 'max:999999999.999'],
            'description' => ['nullable', 'string'],
            'initial_stock' => ['sometimes', 'required', 'numeric', 'min:0', 'decimal:0,3', 'max:999999999.999'],
        ]);

        $initialStock = (float) ($validated['initial_stock'] ?? 0);
        unset($validated['initial_stock']);

        $item = DB::transaction(function () use ($validated, $initialStock, $request) {
            $item = InventoryItem::create($validated + ['quantity' => 0]);

            if ($initialStock > 0) {
                $quantity = number_format($initialStock, 3, '.', '');
                $item->update(['quantity' => $quantity]);
                StockMovement::create([
                    'inventory_item_id' => $item->id,
                    'user_id' => $request->user()->id,
                    'type' => 'in',
                    'quantity' => $quantity,
                    'quantity_before' => '0.000',
                    'quantity_after' => $quantity,
                    'notes' => 'Initial stock',
                ]);
            }

            return $item->load('warehouse');
        });

        return $this->success('Inventory item created', $item, 201);
    }

    public function show(InventoryItem $inventoryItem)
    {
        return $this->success('Inventory item retrieved', $inventoryItem->load('warehouse'));
    }

    public function update(Request $request, InventoryItem $inventoryItem)
    {
        $validated = $request->validate([
            'warehouse_id' => ['sometimes', 'required', 'integer', 'exists:warehouses,id'],
            'sku' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('inventory_items', 'sku')->ignore($inventoryItem->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['sometimes', 'nullable', 'string', 'max:255'],
            'unit' => ['sometimes', 'required', 'string', 'max:32'],
            'low_stock_threshold' => ['sometimes', 'required', 'numeric', 'min:0', 'decimal:0,3', 'max:999999999.999'],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);

        $inventoryItem->update($validated);

        return $this->success('Inventory item updated', $inventoryItem->refresh()->load('warehouse'));
    }

    public function destroy(InventoryItem $inventoryItem)
    {
        if ($inventoryItem->stockMovements()->exists()) {
            return $this->error('Inventory item cannot be deleted because it has stock movement history', null, 409);
        }

        $inventoryItem->delete();

        return $this->success('Inventory item deleted');
    }
}
