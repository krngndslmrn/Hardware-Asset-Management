@extends('layouts.app')

@section('page-title', 'Sales')

@section('content')
    <div class="space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Sales &amp; Transactions</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Sales</h2>
                <p class="mt-2 text-sm text-slate-500">Every sale records its stock-out and updates the inventory balance automatically.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('inventory.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">View Inventory</a>
                @can('manage-inventory')
                    <a href="{{ route('sales.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700">Record Sale</a>
                @endcan
            </div>
        </section>

        <nav aria-label="Filter sales by period" class="flex gap-2 overflow-x-auto rounded-xl border border-slate-200 bg-white p-2 shadow-sm">
            @foreach ([
                ['label' => 'All time', 'value' => 'all'],
                ['label' => 'Day', 'value' => 'day'],
                ['label' => 'Week', 'value' => 'week'],
                ['label' => 'Month', 'value' => 'month'],
                ['label' => 'Year', 'value' => 'year'],
            ] as $periodOption)
                <a href="{{ route('sales.index', ['period' => $periodOption['value']]) }}"
                    @class([
                        'inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg px-4 text-sm font-semibold transition',
                        'bg-indigo-600 text-white' => $period === $periodOption['value'],
                        'text-slate-600 hover:bg-slate-100' => $period !== $periodOption['value'],
                    ])
                    @if ($period === $periodOption['value']) aria-current="page" @endif>
                    {{ $periodOption['label'] }}
                </a>
            @endforeach
        </nav>

        <section aria-label="Sales summary" class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Sales Transactions · {{ $periodLabel }}</p>
                <p class="mt-3 text-3xl font-semibold tracking-tight text-[#14213d]">{{ number_format($salesCount) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Total Sales · {{ $periodLabel }}</p>
                <p class="mt-3 text-3xl font-semibold tracking-tight text-[#14213d]">{{ number_format($salesTotal, 2) }}</p>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 class="font-semibold text-[#14213d]">Sales History</h3>
                <p class="mt-1 text-sm text-slate-500">Showing sales and stock-outs for {{ strtolower($periodLabel) }}.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Sale / Stock-out</th>
                            <th scope="col" class="px-5 py-3">Item</th>
                            <th scope="col" class="px-5 py-3">Warehouse</th>
                            <th scope="col" class="px-5 py-3">Quantity</th>
                            <th scope="col" class="px-5 py-3">Unit Price</th>
                            <th scope="col" class="px-5 py-3 text-right">Total</th>
                            <th scope="col" class="px-5 py-3">Recorded by</th>
                            <th scope="col" class="px-5 py-3">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($sales as $sale)
                            <tr>
                                <td class="px-5 py-4">
                                    @if ($sale->is_legacy_stock_out)
                                        <p class="font-mono font-semibold text-[#14213d]">{{ $sale->movement?->reference ?: 'Historical stock-out' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">Price and customer were not recorded</p>
                                    @else
                                        <p class="font-mono font-semibold text-[#14213d]">SALE-{{ str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT) }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $sale->customer_name ?: 'No customer recorded' }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#14213d]">{{ $sale->item->name }}</p>
                                    <p class="mt-1 font-mono text-xs text-slate-500">{{ $sale->item->sku }}</p>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $sale->warehouse->name }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ number_format($sale->quantity) }} {{ $sale->item->unit }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $sale->unit_price === null ? '—' : number_format((float) $sale->unit_price, 2) }}</td>
                                <td class="px-5 py-4 text-right font-semibold text-[#14213d]">{{ $sale->total_amount === null ? '—' : number_format((float) $sale->total_amount, 2) }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $sale->soldBy?->name ?? 'Former user' }}</td>
                                <td class="px-5 py-4 text-slate-500">{{ $sale->created_at->format('M j, Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">No sales recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $sales->links() }}</div>
        </section>
    </div>
@endsection
