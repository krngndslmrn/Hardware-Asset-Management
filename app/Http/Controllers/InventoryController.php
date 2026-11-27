<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'availability' => ['nullable', Rule::in(['available', 'low_stock', 'out_of_stock', 'inactive'])],
        ]);
        $stockTotal = '(SELECT COALESCE(SUM(inventory_stocks.quantity), 0) FROM inventory_stocks WHERE inventory_stocks.inventory_item_id = inventory_items.id)';

        $itemsQuery = InventoryItem::query()
            ->withSum('stocks', 'quantity')
            ->with(['stocks.warehouse:id,name']);

        if (filled($filters['category'] ?? null)) {
            $itemsQuery->where('category', $filters['category']);
        }

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $itemsQuery->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        match ($filters['availability'] ?? '') {
            'available' => $itemsQuery
                ->where('is_active', true)
                ->whereRaw("{$stockTotal} > inventory_items.reorder_level"),
            'low_stock' => $itemsQuery
                ->where('is_active', true)
                ->whereRaw("{$stockTotal} > 0")
                ->whereRaw("{$stockTotal} <= inventory_items.reorder_level"),
            'out_of_stock' => $itemsQuery->where('is_active', true)->whereRaw("{$stockTotal} = 0"),
            'inactive' => $itemsQuery->where('is_active', false),
            default => null,
        };

        return view('inventory.index', [
            'items' => $itemsQuery->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'categories' => InventoryItem::query()
                ->whereNotNull('category')
                ->where('category', '<>', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'recentMovements' => InventoryMovement::query()
                ->with(['item:id,name,sku', 'warehouse:id,name', 'performedBy:id,name'])
                ->latest()
                ->limit(10)
                ->get(),
            'totalItems' => InventoryItem::query()->where('is_active', true)->count(),
            'availableUnits' => (int) InventoryStock::query()
                ->whereHas('item', fn (Builder $query) => $query->where('is_active', true))
                ->sum('quantity'),
            'inStockItems' => InventoryItem::query()
                ->where('is_active', true)
                ->whereRaw("{$stockTotal} > inventory_items.reorder_level")
                ->count(),
            'lowStockItems' => InventoryItem::query()
                ->where('is_active', true)
                ->whereRaw("{$stockTotal} > 0")
                ->whereRaw("{$stockTotal} <= inventory_items.reorder_level")
                ->count(),
            'outOfStockItems' => InventoryItem::query()
                ->where('is_active', true)
                ->whereRaw("{$stockTotal} = 0")
                ->count(),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'category' => $filters['category'] ?? '',
                'availability' => $filters['availability'] ?? '',
            ],
        ]);
    }
}
