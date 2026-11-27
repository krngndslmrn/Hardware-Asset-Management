@extends('layouts.app')

@section('page-title', 'Order '.$purchaseOrder->order_number)

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <div>
            <a href="{{ route('purchase-orders.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Purchase orders</a>
            <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="font-mono text-sm text-slate-500">{{ $purchaseOrder->order_number }}</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">{{ $purchaseOrder->supplier->name }}</h2>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-sm font-semibold capitalize text-indigo-700">{{ $purchaseOrder->status }}</span>
            </div>
        </div>

        <article class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="text-sm text-slate-500">Purchase request</p>
                    <a href="{{ route('purchase-requests.show', $purchaseOrder->purchaseRequest) }}" class="mt-1 block font-semibold text-indigo-700 hover:text-indigo-900">{{ $purchaseOrder->purchaseRequest->request_number }}</a>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Order date</p>
                    <p class="mt-1 font-semibold text-[#14213d]">{{ $purchaseOrder->ordered_at->format('M j, Y') }}</p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Expected delivery</p>
                    <p class="mt-1 font-semibold text-[#14213d]">{{ $purchaseOrder->expected_delivery_at?->format('M j, Y') ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Tracking reference</p>
                    <p class="mt-1 font-mono font-semibold text-[#14213d]">{{ $purchaseOrder->tracking_reference ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Created by</p>
                    <p class="mt-1 font-semibold text-[#14213d]">{{ $purchaseOrder->creator?->name ?? 'Former user' }}</p>
                </div>
                @if ($purchaseOrder->warehouse)
                    <div>
                        <p class="text-sm text-slate-500">Received into</p>
                        <p class="mt-1 font-semibold text-[#14213d]">{{ $purchaseOrder->warehouse->name }}</p>
                    </div>
                @endif
            </div>

            <div class="border-t border-slate-100 pt-5">
                <h3 class="font-semibold text-[#14213d]">Order items</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="py-2">Item</th>
                                <th class="px-3 py-2">Inventory mapping</th>
                                <th class="px-3 py-2">Quantity</th>
                                <th class="px-3 py-2">Unit price</th>
                                <th class="px-3 py-2 text-right">Line total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($purchaseOrder->items as $item)
                                <tr>
                                    <td class="py-3 font-semibold text-[#14213d]">{{ $item->name }} <span class="font-normal text-slate-500">({{ $item->unit }})</span></td>
                                    <td class="px-3 py-3 text-slate-600">{{ $item->inventoryItem?->name ?? 'Not mapped' }}</td>
                                    <td class="px-3 py-3 text-slate-600">{{ number_format($item->quantity) }}</td>
                                    <td class="px-3 py-3 text-slate-600">{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td class="px-3 py-3 text-right font-semibold text-[#14213d]">{{ number_format((float) $item->unit_price * $item->quantity, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-slate-200">
                                <th colspan="4" class="py-3 text-right font-semibold text-slate-700">Order total</th>
                                <td class="px-3 py-3 text-right text-base font-semibold text-[#14213d]">{{ number_format((float) $purchaseOrder->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            @if ($purchaseOrder->received_at)
                <p class="border-t border-slate-100 pt-5 text-sm text-emerald-800">Received {{ $purchaseOrder->received_at->format('M j, Y · g:i A') }} by {{ $purchaseOrder->receiver?->name ?? 'Former user' }}.</p>
            @endif
        </article>

        @can('manage-procurement')
            @if ($purchaseOrder->status === 'ordered')
                <form method="POST" action="{{ route('purchase-orders.receive', $purchaseOrder) }}" class="space-y-4 rounded-xl border border-emerald-200 bg-emerald-50 p-5">
                    @csrf
                    <h3 class="font-semibold text-emerald-900">Record order receipt</h3>
                    <p class="text-sm text-emerald-800">Map every order line to an existing inventory item and choose the receiving warehouse. Receipt updates on-hand stock and movement history.</p>
                    <div class="space-y-2">
                        <label for="warehouse_id" class="block text-sm font-medium text-emerald-900">Receiving warehouse</label>
                        <select id="warehouse_id" name="warehouse_id" required class="min-h-10 w-full rounded-lg border border-emerald-200 bg-white px-3 text-sm">
                            <option value="">Select a warehouse</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach ($purchaseOrder->items as $item)
                        <div class="space-y-2">
                            <label for="inventory-item-{{ $item->id }}" class="block text-sm font-medium text-emerald-900">{{ $item->name }} · {{ number_format($item->quantity) }} {{ $item->unit }}</label>
                            <select id="inventory-item-{{ $item->id }}" name="items[{{ $item->id }}][inventory_item_id]" required class="min-h-10 w-full rounded-lg border border-emerald-200 bg-white px-3 text-sm">
                                <option value="">Map to an inventory item</option>
                                @foreach ($inventoryItems as $inventoryItem)
                                    <option value="{{ $inventoryItem->id }}" @selected(old('items.'.$item->id.'.inventory_item_id', $item->inventory_item_id) == $inventoryItem->id)>{{ $inventoryItem->name }} · {{ $inventoryItem->sku }} ({{ $inventoryItem->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div class="space-y-2">
                        <label for="receipt-notes" class="block text-sm font-medium text-emerald-900">Receipt notes <span class="font-normal text-emerald-700">(optional)</span></label>
                        <textarea id="receipt-notes" name="notes" rows="2" maxlength="2000" class="w-full rounded-lg border border-emerald-200 bg-white px-3 py-2 text-sm">{{ old('notes') }}</textarea>
                    </div>
                    <button type="submit" class="min-h-10 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">Receive and add to inventory</button>
                </form>
            @endif
        @endcan
    </div>
@endsection
