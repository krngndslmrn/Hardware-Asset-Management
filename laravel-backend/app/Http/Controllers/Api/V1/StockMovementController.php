<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Traits\AppResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    use AppResponses;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'inventory_item_id' => ['sometimes', 'integer', 'exists:inventory_items,id'],
            'type' => ['sometimes', Rule::in(['in', 'out'])],
            'from_date' => ['sometimes', 'date'],
            'to_date' => [
                'sometimes',
                'date',
                ...($request->filled('from_date') ? ['after_or_equal:from_date'] : []),
            ],
        ]);

        $movements = StockMovement::with(['inventoryItem.warehouse', 'user'])->latest();

        if (isset($filters['inventory_item_id'])) {
            $movements->where('inventory_item_id', $filters['inventory_item_id']);
        }

        if (isset($filters['type'])) {
            $movements->where('type', $filters['type']);
        }

        if (isset($filters['from_date'])) {
            $movements->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $movements->whereDate('created_at', '<=', $filters['to_date']);
        }

        return $this->success('Stock movements retrieved', $movements->paginate(15));
    }

    public function storeIn(Request $request, InventoryItem $inventoryItem)
    {
        return $this->storeMovement($request, $inventoryItem, 'in');
    }

    public function storeOut(Request $request, InventoryItem $inventoryItem)
    {
        return $this->storeMovement($request, $inventoryItem, 'out');
    }

    private function storeMovement(Request $request, InventoryItem $inventoryItem, string $type)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:999999999.999'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $movement = DB::transaction(function () use ($request, $inventoryItem, $type, $validated) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($inventoryItem->id);
            $quantityBefore = (float) $item->quantity;
            $quantity = (float) $validated['quantity'];
            $quantityAfter = $type === 'in'
                ? $quantityBefore + $quantity
                : $quantityBefore - $quantity;

            if ($type === 'out' && $quantityAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => ['The requested stock-out exceeds the available quantity.'],
                ]);
            }

            if ($quantityAfter > 999999999.999) {
                throw ValidationException::withMessages([
                    'quantity' => ['The resulting stock exceeds the maximum supported quantity.'],
                ]);
            }

            $quantityAfter = number_format(round($quantityAfter, 3), 3, '.', '');
            $quantity = number_format($quantity, 3, '.', '');
            $quantityBefore = number_format($quantityBefore, 3, '.', '');

            $item->update(['quantity' => $quantityAfter]);

            return StockMovement::create([
                'inventory_item_id' => $item->id,
                'user_id' => $request->user()->id,
                'type' => $type,
                'quantity' => $quantity,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ])->load(['inventoryItem.warehouse', 'user']);
        });

        return $this->success('Stock movement recorded', $movement, 201);
    }
}
