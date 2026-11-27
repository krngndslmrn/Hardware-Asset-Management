<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Sale;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function index(Request $request): View
    {
        $period = $request->validate([
            'period' => ['nullable', Rule::in(['all', 'day', 'week', 'month', 'year'])],
        ])['period'] ?? 'all';
        $now = now();

        [$periodStart, $periodEnd, $periodLabel] = match ($period) {
            'day' => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Today'],
            'week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek(), 'This week'],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'This month'],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear(), 'This year'],
            default => [null, null, 'All time'],
        };
        $salesQuery = Sale::query();

        if ($periodStart !== null && $periodEnd !== null) {
            $salesQuery->whereBetween('created_at', [$periodStart, $periodEnd]);
        }

        return view('sales.index', [
            'sales' => (clone $salesQuery)
                ->with(['item:id,name,sku,unit', 'warehouse:id,name', 'soldBy:id,name', 'movement:id,sale_id,reference'])
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'salesCount' => (clone $salesQuery)->where('is_legacy_stock_out', false)->count(),
            'salesTotal' => (float) (clone $salesQuery)->where('is_legacy_stock_out', false)->sum('total_amount'),
            'period' => $period,
            'periodLabel' => $periodLabel,
        ]);
    }

    public function create(): View
    {
        return view('sales.create', [
            'availableStocks' => InventoryStock::query()
                ->with(['item:id,name,sku,unit,is_active,selling_price,selling_price_is_estimated', 'warehouse:id,name,code,is_active'])
                ->where('quantity', '>', 0)
                ->whereHas('item', fn (Builder $query) => $query->where('is_active', true))
                ->whereHas('warehouse', fn (Builder $query) => $query->where('is_active', true))
                ->orderBy('inventory_item_id')
                ->orderBy('warehouse_id')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'inventory_stock_id' => ['required', 'integer', 'exists:inventory_stocks,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $selectedStock = InventoryStock::query()->findOrFail($validated['inventory_stock_id']);
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($selectedStock->inventory_item_id);
            $warehouse = Warehouse::query()->lockForUpdate()->findOrFail($selectedStock->warehouse_id);
            $stock = InventoryStock::query()->lockForUpdate()->findOrFail($selectedStock->id);

            if (! $item->is_active || ! $warehouse->is_active) {
                throw ValidationException::withMessages([
                    'inventory_stock_id' => 'Sales require an active inventory item and warehouse.',
                ]);
            }

            if ($stock->quantity < $validated['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$stock->quantity} units are currently available at the selected warehouse.",
                ]);
            }

            $quantity = (int) $validated['quantity'];
            $unitPriceCents = (int) round((float) $item->selling_price * 100);
            $maximumTotalCents = 99999999999999;

            if ($unitPriceCents > 0 && $unitPriceCents > intdiv($maximumTotalCents, $quantity)) {
                throw ValidationException::withMessages([
                    'quantity' => 'The sale total exceeds the supported amount.',
                ]);
            }

            $sale = Sale::query()->create([
                'inventory_item_id' => $item->id,
                'warehouse_id' => $warehouse->id,
                'sold_by' => $request->user()->id,
                'quantity' => $quantity,
                'unit_price' => number_format($unitPriceCents / 100, 2, '.', ''),
                'total_amount' => number_format(($unitPriceCents * $quantity) / 100, 2, '.', ''),
                'customer_name' => $validated['customer_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $stock->decrement('quantity', $quantity);

            InventoryMovement::query()->create([
                'inventory_item_id' => $item->id,
                'warehouse_id' => $warehouse->id,
                'performed_by' => $request->user()->id,
                'sale_id' => $sale->id,
                'type' => 'out',
                'quantity' => $quantity,
                'reference' => 'SALE-'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT),
                'notes' => $validated['notes'] ?? null,
            ]);
        }, attempts: 3);

        return redirect()->route('sales.index')->with('success', 'Sale recorded and inventory updated.');
    }
}
