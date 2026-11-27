@extends('layouts.app')

@section('page-title', 'Inventory & Warehouse')

@section('content')
    <div class="space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Inventory &amp; Warehouse Management</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Inventory</h2>
                <p class="mt-2 text-sm text-slate-500">Stock receipts come from purchase orders; every new stock-out is recorded as a sale. Warehouse balances stay visible below.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('sales.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">Sales</a>
                <a href="{{ route('purchase-orders.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">Purchase Orders</a>
                @can('manage-inventory')
                    <a href="{{ route('sales.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">Record Sale</a>
                @endcan
                <a href="{{ route('inventory.warehouses.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">Warehouses</a>
                @can('manage-inventory')
                    <a href="{{ route('inventory.items.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">Add Stock Item</a>
                @endcan
            </div>
        </div>

        <section aria-label="Inventory statistics" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['label' => 'Total Stock Items', 'value' => number_format($totalItems), 'hint' => 'Active inventory items', 'status' => ''],
                ['label' => 'Available Stocks', 'value' => number_format($availableUnits), 'hint' => 'Units across all warehouses', 'status' => 'available'],
                ['label' => 'Low Stock', 'value' => number_format($lowStockItems), 'hint' => 'At or below reorder level', 'status' => 'low_stock'],
                ['label' => 'Out of Stock', 'value' => number_format($outOfStockItems), 'hint' => 'Active items with zero stock', 'status' => 'out_of_stock'],
            ] as $stat)
                @php
                    $statQuery = array_filter([
                        'search' => $filters['search'],
                        'category' => $filters['category'],
                        'availability' => $stat['status'],
                    ]);
                @endphp
                <a href="{{ route('inventory.index', $statQuery) }}"
                    @class([
                        'rounded-xl border bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md',
                        'border-indigo-300 ring-2 ring-indigo-100' => $filters['availability'] === $stat['status'],
                        'border-slate-200' => $filters['availability'] !== $stat['status'],
                    ])>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                            <p class="mt-3 text-3xl font-semibold tracking-tight text-[#14213d]">{{ $stat['value'] }}</p>
                        </div>
                        <span @class([
                            'flex h-10 w-10 items-center justify-center rounded-lg text-sm font-bold',
                            'bg-indigo-50 text-indigo-600' => $stat['label'] === 'Total Stock Items',
                            'bg-emerald-50 text-emerald-600' => $stat['label'] === 'Available Stocks',
                            'bg-amber-50 text-amber-600' => $stat['label'] === 'Low Stock',
                            'bg-rose-50 text-rose-600' => $stat['label'] === 'Out of Stock',
                        ]) aria-hidden="true">
                            {{ match ($stat['label']) {
                                'Total Stock Items' => 'S',
                                'Available Stocks' => '+',
                                'Low Stock' => '!',
                                default => '0',
                            } }}
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">{{ $stat['hint'] }}</p>
                </a>
            @endforeach
        </section>

        <nav aria-label="Filter inventory by stock status" class="flex gap-6 overflow-x-auto rounded-t-xl border border-b-0 border-slate-200 bg-white px-5 sm:px-6">
            @foreach ([
                ['label' => 'All Inventory', 'availability' => ''],
                ['label' => 'Available Stocks', 'availability' => 'available'],
                ['label' => 'Low Stock', 'availability' => 'low_stock'],
                ['label' => 'Out of Stock', 'availability' => 'out_of_stock'],
                ['label' => 'Inactive', 'availability' => 'inactive'],
            ] as $tab)
                @php
                    $tabQuery = array_filter([
                        'search' => $filters['search'],
                        'category' => $filters['category'],
                        'availability' => $tab['availability'],
                    ]);
                @endphp
                <a href="{{ route('inventory.index', $tabQuery) }}"
                    @class([
                        'inline-flex min-h-12 shrink-0 items-center border-b-2 px-0.5 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-indigo-100',
                        'border-indigo-600 text-indigo-700' => $filters['availability'] === $tab['availability'],
                        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' => $filters['availability'] !== $tab['availability'],
                    ])
                    @if ($filters['availability'] === $tab['availability']) aria-current="page" @endif>
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:px-6">
                <div>
                    <h3 class="font-semibold text-[#14213d]">Inventory Table</h3>
                    <p class="mt-1 text-sm text-slate-500">Availability is calculated from combined warehouse balances and each item's reorder threshold.</p>
                </div>
                <form method="GET" action="{{ route('inventory.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    <label class="sr-only" for="inventory-search">Search inventory</label>
                    <input id="inventory-search" name="search" value="{{ $filters['search'] }}" placeholder="Search name, SKU, category" class="min-h-10 rounded-lg border border-slate-300 px-3 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 sm:col-span-2">
                    <label class="sr-only" for="category-filter">Filter by category</label>
                    <select id="category-filter" name="category" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    <label class="sr-only" for="availability-filter">Filter by availability</label>
                    <select id="availability-filter" name="availability" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        <option value="">All statuses</option>
                        <option value="available" @selected($filters['availability'] === 'available')>Available</option>
                        <option value="low_stock" @selected($filters['availability'] === 'low_stock')>Low stock</option>
                        <option value="out_of_stock" @selected($filters['availability'] === 'out_of_stock')>Out of stock</option>
                        <option value="inactive" @selected($filters['availability'] === 'inactive')>Inactive</option>
                    </select>
                    <div class="flex gap-2 sm:col-span-2 xl:col-span-5">
                        <button class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white transition hover:bg-slate-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <circle cx="10.8" cy="10.8" r="6.8" />
                                <path stroke-linecap="round" d="m16 16 4.2 4.2" />
                            </svg>
                            Search and Filter
                        </button>
                        @if ($filters['search'] !== '' || $filters['category'] !== '' || $filters['availability'] !== '')
                            <a href="{{ route('inventory.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg px-3 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50">Clear filters</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Item / SKU</th>
                            <th scope="col" class="px-5 py-3">Category</th>
                            <th scope="col" class="px-5 py-3">Stock Quantity</th>
                            <th scope="col" class="px-5 py-3">Selling Price</th>
                            <th scope="col" class="px-5 py-3">Low-stock Threshold</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $item)
                            @php
                                $quantity = (int) ($item->stocks_sum_quantity ?? 0);
                            @endphp
                            <tr class="align-top">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#14213d]">{{ $item->name }}</p>
                                    <p class="mt-1 font-mono text-xs text-slate-500">{{ $item->sku }}</p>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @forelse ($item->stocks as $stock)
                                            <span class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">{{ $stock->warehouse?->name ?? 'Former warehouse' }}: {{ number_format($stock->quantity) }}</span>
                                        @empty
                                            <span class="text-xs text-slate-400">No warehouse stock recorded</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $item->category ?: '—' }}</td>
                                <td class="px-5 py-4 font-semibold text-[#14213d]">{{ number_format($quantity) }} <span class="font-normal text-slate-500">{{ $item->unit }}</span></td>
                                <td class="px-5 py-4 text-slate-700">
                                    <span class="font-medium">{{ number_format((float) $item->selling_price, 2) }}</span>
                                    @if ($item->selling_price_is_estimated)
                                        <span class="mt-1 block text-xs text-amber-700">Estimated</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ number_format($item->reorder_level) }} {{ $item->unit }}</td>
                                <td class="px-5 py-4">
                                    @if (! $item->is_active)
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Inactive</span>
                                    @elseif ($quantity === 0)
                                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Out of stock</span>
                                    @elseif ($quantity <= $item->reorder_level)
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">Low stock</span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Available</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    @can('manage-inventory')
                                        <a href="{{ route('inventory.items.edit', $item) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">Edit</a>
                                    @else
                                        <span class="text-slate-400">View only</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <p class="font-medium text-slate-700">No inventory items found</p>
                                    <p class="mt-1 text-sm text-slate-500">Try another search or add your first item.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 class="font-semibold text-[#14213d]">Recent Inventory Movements</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Item</th>
                            <th class="px-5 py-3">Warehouse</th>
                            <th class="px-5 py-3">Movement</th>
                            <th class="px-5 py-3">Reference</th>
                            <th class="px-5 py-3">Recorded by</th>
                            <th class="px-5 py-3">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentMovements as $movement)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-[#14213d]">{{ $movement->item->name }}</span>
                                    <span class="block font-mono text-xs text-slate-500">{{ $movement->item->sku }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $movement->warehouse->name }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-50 text-emerald-700' => $movement->type === 'in',
                                        'bg-amber-50 text-amber-800' => $movement->type === 'out',
                                    ])>{{ $movement->type === 'in' ? '+' : '-' }}{{ number_format($movement->quantity) }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    @if ($movement->sale_id)
                                        <a href="{{ route('sales.index') }}" class="font-semibold text-indigo-700 hover:text-indigo-900">{{ $movement->reference }}</a>
                                    @else
                                        <span>{{ $movement->reference ?: '—' }}</span>
                                    @endif
                                    @if ($movement->notes)
                                        <span class="mt-1 block max-w-xs truncate text-xs text-slate-500" title="{{ $movement->notes }}">{{ $movement->notes }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $movement->performedBy?->name ?? 'Former user' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $movement->created_at->format('M j, Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">No stock movements have been recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
