<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\PurchaseOrder;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(): View
    {
        return view('purchase-orders.index', [
            'purchaseOrders' => PurchaseOrder::query()
                ->with(['supplier:id,name', 'purchaseRequest:id,request_number,title'])
                ->latest('ordered_at')
                ->paginate(15),
        ]);
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load([
            'supplier',
            'creator:id,name',
            'receiver:id,name',
            'items.inventoryItem:id,name,sku,unit',
            'warehouse:id,name',
            'purchaseRequest:id,request_number,title,requested_by,status',
        ]);

        return view('purchase-orders.show', [
            'purchaseOrder' => $purchaseOrder,
            'inventoryItems' => auth()->user()->can('manage-procurement')
                ? InventoryItem::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'unit'])
                : collect(),
            'warehouses' => auth()->user()->can('manage-procurement')
                ? Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array:'.implode(',', $purchaseOrder->items()->orderBy('id')->pluck('id')->all())],
        ]);

        $orderItems = $purchaseOrder->items()->orderBy('id')->get(['id', 'quantity']);

        if ($orderItems->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'A purchase order without line items cannot be received into inventory.',
            ]);
        }

        $rules = [];

        foreach ($orderItems as $item) {
            $rules['items.'.$item->id.'.inventory_item_id'] = ['required', 'integer', 'exists:inventory_items,id'];
        }

        $validated = [...$validated, ...$request->validate($rules)];

        DB::transaction(function () use ($request, $purchaseOrder, $validated): void {
            $purchaseOrder = PurchaseOrder::query()
                ->lockForUpdate()
                ->with('purchaseRequest')
                ->findOrFail($purchaseOrder->id);

            if ($purchaseOrder->status !== 'ordered') {
                throw ValidationException::withMessages([
                    'status' => 'Only open purchase orders can be marked received.',
                ]);
            }

            $orderItems = $purchaseOrder->items()->orderBy('id')->lockForUpdate()->get();
            $inventoryItemIds = collect($orderItems)
                ->map(fn ($item): int => (int) $validated['items'][$item->id]['inventory_item_id'])
                ->unique()
                ->sort()
                ->values();
            $inventoryItems = InventoryItem::query()
                ->whereIn('id', $inventoryItemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $warehouse = Warehouse::query()->lockForUpdate()->findOrFail($validated['warehouse_id']);

            if (! $warehouse->is_active) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'Choose an active warehouse for receipt.',
                ]);
            }

            foreach ($orderItems as $item) {
                $inventoryItemId = (int) $validated['items'][$item->id]['inventory_item_id'];

                if (! $inventoryItems->has($inventoryItemId) || ! $inventoryItems[$inventoryItemId]->is_active) {
                    throw ValidationException::withMessages([
                        'items.'.$item->id.'.inventory_item_id' => 'Choose an active inventory item for every order line.',
                    ]);
                }

                if ($inventoryItems[$inventoryItemId]->unit !== $item->unit) {
                    throw ValidationException::withMessages([
                        'items.'.$item->id.'.inventory_item_id' => 'The inventory item unit must match the purchase order line unit.',
                    ]);
                }

                $item->update(['inventory_item_id' => $inventoryItemId]);
            }

            $quantitiesByItem = $orderItems
                ->groupBy('inventory_item_id')
                ->map(fn ($items): int => (int) $items->sum('quantity'));

            foreach ($quantitiesByItem as $quantity) {
                if ($quantity > 2147483647) {
                    throw ValidationException::withMessages([
                        'items' => 'The received quantity exceeds the inventory system limit.',
                    ]);
                }
            }

            $stocks = InventoryStock::query()
                ->where('warehouse_id', $warehouse->id)
                ->whereIn('inventory_item_id', $quantitiesByItem->keys())
                ->orderBy('inventory_item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('inventory_item_id');

            foreach ($quantitiesByItem as $inventoryItemId => $quantity) {
                $stock = $stocks->get($inventoryItemId);

                if ($stock === null) {
                    $stocks->put($inventoryItemId, InventoryStock::query()->create([
                        'inventory_item_id' => $inventoryItemId,
                        'warehouse_id' => $warehouse->id,
                        'quantity' => $quantity,
                    ]));

                    continue;
                }

                if ($stock->quantity > 2147483647 - $quantity) {
                    throw ValidationException::withMessages([
                        'items' => 'The resulting stock quantity exceeds the inventory system limit.',
                    ]);
                }

                $stock->increment('quantity', $quantity);
            }

            foreach ($orderItems as $item) {
                $inventoryItems[$item->inventory_item_id]->update([
                    'selling_price' => $item->unit_price,
                    'selling_price_is_estimated' => false,
                ]);

                InventoryMovement::query()->create([
                    'inventory_item_id' => $item->inventory_item_id,
                    'warehouse_id' => $warehouse->id,
                    'performed_by' => $request->user()->id,
                    'type' => 'in',
                    'quantity' => $item->quantity,
                    'reference' => $purchaseOrder->order_number,
                    'notes' => $validated['notes'] ?? 'Purchase order received',
                ]);
            }

            $purchaseOrder->update([
                'status' => 'received',
                'received_at' => now(),
                'received_by' => $request->user()->id,
                'warehouse_id' => $warehouse->id,
            ]);
            $purchaseOrder->purchaseRequest->update(['status' => 'received']);
            $purchaseOrder->purchaseRequest->events()->create([
                'performed_by' => $request->user()->id,
                'event' => 'received',
                'previous_status' => 'ordered',
                'status' => 'received',
                'notes' => $validated['notes'] ?? 'Received into '.$warehouse->name,
            ]);
        }, attempts: 3);

        return back()->with('status', 'Purchase order received and inventory updated.');
    }
}
