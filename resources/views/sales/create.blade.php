@extends('layouts.app')

@section('page-title', 'Record Sale')

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div>
            <a href="{{ route('sales.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Sales history</a>
            <h2 class="mt-3 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Record a Sale</h2>
            <p class="mt-2 text-sm text-slate-500">Choose from available warehouse stock. Saving the sale automatically deducts its quantity and records the stock-out.</p>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
            <form method="POST" action="{{ route('sales.store') }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @csrf
                <div>
                    <label for="inventory_stock_id" class="mb-1.5 block text-sm font-medium text-slate-700">Item and warehouse</label>
                    <select id="inventory_stock_id" name="inventory_stock_id" required class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        <option value="">Select available inventory</option>
                        @foreach ($availableStocks as $stock)
                            <option value="{{ $stock->id }}" data-price="{{ number_format((float) $stock->item->selling_price, 2, '.', '') }}" data-estimated="{{ $stock->item->selling_price_is_estimated ? '1' : '0' }}" @selected(old('inventory_stock_id') == $stock->id)>
                                {{ $stock->item->name }} ({{ $stock->item->sku }}) — {{ $stock->warehouse->name }} · {{ number_format($stock->quantity) }} {{ $stock->item->unit }} available · {{ number_format((float) $stock->item->selling_price, 2) }} per {{ $stock->item->unit }}
                            </option>
                        @endforeach
                    </select>
                    @if ($availableStocks->isEmpty())
                        <p class="mt-2 text-sm text-amber-700">No active inventory is currently in stock. <a href="{{ route('purchase-orders.index') }}" class="font-semibold underline">Receive a purchase order</a> before recording a sale.</p>
                    @endif
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="quantity" class="mb-1.5 block text-sm font-medium text-slate-700">Quantity sold</label>
                        <input id="quantity" name="quantity" type="number" min="1" max="2147483647" value="{{ old('quantity') }}" required class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                        <span class="block text-sm font-medium text-slate-700">Automatic unit price</span>
                        <span id="sale-unit-price" class="mt-1 block text-lg font-semibold text-[#14213d]" aria-live="polite">0.00</span>
                        <span id="sale-price-estimate" class="text-xs text-amber-700"></span>
                    </div>
                </div>
                <div class="rounded-lg border border-indigo-100 bg-indigo-50/60 px-3 py-2.5">
                    <span class="text-sm font-medium text-slate-700">Sale total</span>
                    <span id="sale-total" class="float-right text-lg font-semibold text-[#14213d]" aria-live="polite">0.00</span>
                </div>
                <div>
                    <label for="customer_name" class="mb-1.5 block text-sm font-medium text-slate-700">Customer <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" maxlength="255" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">Notes <span class="font-normal text-slate-400">(optional)</span></label>
                    <textarea id="notes" name="notes" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">{{ old('notes') }}</textarea>
                </div>
                <button type="submit" @disabled($availableStocks->isEmpty()) class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">Save Sale and Update Inventory</button>
            </form>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold text-[#14213d]">Available Inventory</h3>
                    <p class="mt-1 text-sm text-slate-500">Current quantities by item and warehouse.</p>
                </div>
                <div class="max-h-[34rem] overflow-auto">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead class="sticky top-0 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Item / SKU</th>
                                <th scope="col" class="px-4 py-3">Warehouse</th>
                                <th scope="col" class="px-4 py-3 text-right">Unit Price</th>
                                <th scope="col" class="px-4 py-3 text-right">Available</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($availableStocks as $stock)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-[#14213d]">{{ $stock->item->name }}</p>
                                        <p class="mt-1 font-mono text-xs text-slate-500">{{ $stock->item->sku }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $stock->warehouse->name }}</td>
                                    <td class="px-4 py-3 text-right text-slate-700">
                                        {{ number_format((float) $stock->item->selling_price, 2) }}
                                        @if ($stock->item->selling_price_is_estimated)
                                            <span class="block text-xs text-amber-700">Estimated</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-[#14213d]">{{ number_format($stock->quantity) }} {{ $stock->item->unit }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">No inventory available to sell.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
    <script>
        const stockSelect = document.getElementById('inventory_stock_id');
        const quantityInput = document.getElementById('quantity');
        const unitPriceOutput = document.getElementById('sale-unit-price');
        const priceEstimateOutput = document.getElementById('sale-price-estimate');
        const saleTotalOutput = document.getElementById('sale-total');
        const moneyFormat = new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        function updateSaleTotal() {
            const selectedOption = stockSelect.options[stockSelect.selectedIndex];
            const unitPrice = Number(selectedOption.dataset.price || 0);
            const quantity = Number(quantityInput.value || 0);

            unitPriceOutput.textContent = moneyFormat.format(unitPrice);
            saleTotalOutput.textContent = moneyFormat.format(unitPrice * quantity);
            priceEstimateOutput.textContent = selectedOption.dataset.estimated === '1' ? 'Estimated catalog price' : '';
        }

        stockSelect.addEventListener('change', updateSaleTotal);
        quantityInput.addEventListener('input', updateSaleTotal);
        updateSaleTotal();
    </script>
@endsection
