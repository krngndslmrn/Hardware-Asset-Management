@extends('layouts.app')

@section('page-title', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Efcharisto Nexus · Dashboard</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">{{ $greeting }}, {{ $userName }}</h2>
                <p class="mt-1 text-sm text-slate-500">Here’s what’s happening across your materials and equipment today.</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-sm text-slate-500">{{ $today }}</span>
                <a href="{{ route('reports.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">View reports</a>
            </div>
        </section>

        <section aria-label="Dashboard summary" class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            @foreach ([
                ['label' => 'Total Materials', 'value' => $totalMaterials, 'hint' => 'Active inventory items', 'route' => 'inventory.index', 'icon' => 'box', 'tone' => 'navy'],
                ['label' => 'Total Equipment', 'value' => $totalEquipment, 'hint' => 'Registered hardware and equipment', 'route' => 'assets.index', 'icon' => 'device', 'tone' => 'blue'],
                ['label' => 'Pending Purchase Requests', 'value' => $pendingPurchaseRequestCount, 'hint' => 'Awaiting Admin review', 'route' => 'purchase-requests.index', 'icon' => 'receipt', 'tone' => 'slate'],
                ['label' => 'Low Stock Items', 'value' => $lowStockItems, 'hint' => $lowStockItems > 0 ? 'Review items for replenishment' : 'No items currently need restocking', 'route' => 'inventory.index', 'parameters' => ['availability' => 'low_stock'], 'icon' => 'alert', 'tone' => 'amber'],
            ] as $stat)
                <a href="{{ route($stat['route'], $stat['parameters'] ?? []) }}" data-dashboard-stat="{{ \Illuminate\Support\Str::slug($stat['label']) }}" data-dashboard-value="{{ $stat['value'] }}" class="group rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_2px_12px_rgba(15,23,42,0.035)] transition duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-[0_10px_28px_rgba(15,23,42,0.08)]">
                    <span class="flex items-start justify-between gap-3">
                        <span class="text-sm font-medium leading-5 text-slate-500">{{ $stat['label'] }}</span>
                        <span @class([
                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset',
                            'bg-[#eef2f8] text-[#243b63] ring-[#e2e8f0]' => $stat['tone'] === 'navy',
                            'bg-blue-50 text-blue-700 ring-blue-100' => $stat['tone'] === 'blue',
                            'bg-slate-50 text-slate-700 ring-slate-200' => $stat['tone'] === 'slate',
                            'bg-amber-50 text-amber-700 ring-amber-100' => $stat['tone'] === 'amber',
                        ]) aria-hidden="true">
                            @if ($stat['icon'] === 'box')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 7.5 7.5 4.2 7.5-4.2M12 12v9"/></svg>
                            @elseif ($stat['icon'] === 'device')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="18" height="13" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4"/></svg>
                            @elseif ($stat['icon'] === 'receipt')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 8h8M8 12h8M8 16h3"/></svg>
                            @else
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2h16a1.4 1.4 0 0 0 1.2-2L12 3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 3h.01"/></svg>
                            @endif
                        </span>
                    </span>
                    <span class="mt-5 block text-3xl font-semibold tracking-tight text-[#17243c]">{{ number_format($stat['value']) }}</span>
                    <span class="mt-1.5 block text-xs leading-5 text-slate-500">{{ $stat['hint'] }}</span>
                </a>
            @endforeach
        </section>

        <section aria-label="Sales overview" class="grid gap-5 lg:grid-cols-12">
            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_2px_12px_rgba(15,23,42,0.035)] sm:p-6 lg:col-span-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-[#17243c]">Sales this month</h3>
                        <p class="mt-1 text-sm text-slate-500">Recorded sales, excluding historical stock-outs</p>
                    </div>
                    <a href="{{ route('sales.index', ['period' => 'month']) }}" class="shrink-0 text-xs font-semibold text-[#34527e] hover:text-[#17243c]">View sales <span aria-hidden="true">→</span></a>
                </div>
                <p class="mt-6 text-3xl font-semibold tracking-tight text-[#17243c]">{{ number_format($salesThisMonthTotal, 2) }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ number_format($salesThisMonthCount) }} {{ \Illuminate\Support\Str::plural('transaction', $salesThisMonthCount) }} this month</p>
                @can('manage-inventory')
                    <a href="{{ route('sales.create') }}" class="mt-5 inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700">Record sale</a>
                @endcan
            </article>

            <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_2px_12px_rgba(15,23,42,0.035)] lg:col-span-8">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-semibold text-[#17243c]">Recent sales</h3>
                        <p class="mt-1 text-sm text-slate-500">Latest priced transactions from inventory</p>
                    </div>
                    <a href="{{ route('sales.index') }}" class="shrink-0 text-xs font-semibold text-[#34527e] hover:text-[#17243c]">Sales history <span aria-hidden="true">→</span></a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Item</th>
                                <th scope="col" class="px-5 py-3">Warehouse</th>
                                <th scope="col" class="px-5 py-3 text-right">Quantity</th>
                                <th scope="col" class="px-5 py-3 text-right">Unit Price</th>
                                <th scope="col" class="px-5 py-3 text-right">Total</th>
                                <th scope="col" class="px-5 py-3">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recentSales as $sale)
                                <tr>
                                    <td class="px-5 py-3">
                                        <span class="font-semibold text-[#17243c]">{{ $sale->item->name }}</span>
                                        <span class="mt-1 block font-mono text-xs text-slate-500">{{ $sale->item->sku }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $sale->warehouse->name }}</td>
                                    <td class="px-5 py-3 text-right text-slate-600">{{ number_format($sale->quantity) }} {{ $sale->item->unit }}</td>
                                    <td class="px-5 py-3 text-right text-slate-600">{{ number_format((float) $sale->unit_price, 2) }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-[#17243c]">{{ number_format((float) $sale->total_amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $sale->created_at->format('M j, Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No sales recorded yet. New sales will appear here after inventory is sold.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>

        @if ($search !== '')
            <section class="space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-[#14213d]">Search results</h3>
                    <p class="mt-1 text-sm text-slate-500">Results for “{{ $search }}” across equipment, materials, purchasing, and maintenance.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-[#14213d]">Equipment</h4>
                        <div class="mt-3 divide-y divide-slate-100">
                            @forelse ($assets as $asset)
                                <a href="{{ route('assets.show', $asset) }}" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold">{{ $asset->name }}</span>
                                        <span class="mt-1 block truncate text-xs text-slate-500">{{ $asset->serial_number ?: $asset->asset_type }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs capitalize text-slate-500">{{ $asset->status }}</span>
                                </a>
                            @empty
                                <p class="py-4 text-sm text-slate-500">No matching equipment.</p>
                            @endforelse
                        </div>
                    </article>
                    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-[#14213d]">Materials</h4>
                        <div class="mt-3 divide-y divide-slate-100">
                            @forelse ($inventoryItems as $item)
                                <a href="{{ route('inventory.index', ['search' => $search]) }}" class="block py-3 first:pt-0 last:pb-0">
                                    <span class="block truncate text-sm font-semibold">{{ $item->name }}</span>
                                    <span class="mt-1 block text-xs text-slate-500">{{ $item->sku }}{{ $item->category ? ' · '.$item->category : '' }}</span>
                                </a>
                            @empty
                                <p class="py-4 text-sm text-slate-500">No matching materials.</p>
                            @endforelse
                        </div>
                    </article>
                    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-[#14213d]">Purchase requests</h4>
                        <div class="mt-3 divide-y divide-slate-100">
                            @forelse ($purchaseRequestSearchResults as $purchaseRequest)
                                <a href="{{ route('purchase-requests.show', $purchaseRequest) }}" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold">{{ $purchaseRequest->title }}</span>
                                        <span class="mt-1 block font-mono text-xs text-slate-500">{{ $purchaseRequest->request_number }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs capitalize text-slate-500">{{ $purchaseRequest->status }}</span>
                                </a>
                            @empty
                                <p class="py-4 text-sm text-slate-500">No matching purchase requests.</p>
                            @endforelse
                        </div>
                    </article>
                    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-[#14213d]">Maintenance</h4>
                        <div class="mt-3 divide-y divide-slate-100">
                            @forelse ($maintenanceSearchResults as $maintenanceRequest)
                                <a href="{{ route('maintenance-requests.show', $maintenanceRequest) }}" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold">{{ $maintenanceRequest->title }}</span>
                                        <span class="mt-1 block truncate text-xs text-slate-500">{{ $maintenanceRequest->asset->name }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs capitalize text-slate-500">{{ str_replace('_', ' ', $maintenanceRequest->status) }}</span>
                                </a>
                            @empty
                                <p class="py-4 text-sm text-slate-500">No matching maintenance requests.</p>
                            @endforelse
                        </div>
                    </article>
                </div>
            </section>
        @endif

        <section aria-label="Dashboard analytics" class="grid gap-5 xl:grid-cols-12">
            <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_2px_12px_rgba(15,23,42,0.035)] xl:col-span-4">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="font-semibold text-[#17243c]">Inventory distribution</h3>
                        <p class="mt-1 text-sm text-slate-500">Active materials by category</p>
                    </div>
                    <a href="{{ route('inventory.index') }}" class="shrink-0 text-xs font-semibold text-[#34527e] hover:text-[#17243c]">Inventory <span aria-hidden="true">→</span></a>
                </div>
                <div class="grid items-center gap-5 p-5 sm:grid-cols-[minmax(120px,0.85fr)_minmax(0,1.15fr)]">
                    <div class="relative mx-auto aspect-square w-full max-w-40" role="img" aria-label="Donut chart showing inventory distribution by material category">
                        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#eef2f6" stroke-width="11"/>
                            @foreach ($inventoryDistribution as $segment)
                                @if ($segment['value'] > 0)
                                    <circle cx="50" cy="50" r="40" fill="none" stroke="{{ $segment['color'] }}" stroke-width="11" stroke-dasharray="{{ $segment['dasharray'] }}" stroke-dashoffset="{{ $segment['dashoffset'] }}"/>
                                @endif
                            @endforeach
                        </svg>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-2xl font-semibold tracking-tight text-[#17243c]">{{ number_format($totalMaterials) }}</span>
                            <span class="text-[11px] text-slate-500">materials</span>
                        </div>
                    </div>
                    <div class="space-y-3" role="list" aria-label="Material categories">
                        @forelse ($inventoryDistribution as $segment)
                            <div class="flex items-center gap-2.5" role="listitem">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $segment['color'] }}"></span>
                                <span class="min-w-0 flex-1 truncate text-xs font-medium text-slate-600">{{ $segment['label'] }}</span>
                                <span class="shrink-0 text-xs tabular-nums text-slate-500">{{ $segment['percentage'] }}%</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Category data will appear when materials are added.</p>
                        @endforelse
                    </div>
                </div>
            </article>

            <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_2px_12px_rgba(15,23,42,0.035)] xl:col-span-8">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="font-semibold text-[#17243c]">Stock levels by category</h3>
                        <p class="mt-1 text-sm text-slate-500">Current warehouse quantity across active materials</p>
                    </div>
                    <a href="{{ route('inventory.index') }}" class="shrink-0 text-xs font-semibold text-[#34527e] hover:text-[#17243c]">View stock <span aria-hidden="true">→</span></a>
                </div>
                <div class="space-y-4 p-5" role="list" aria-label="Stock quantities by category">
                    @forelse ($categoryStockLevels as $category)
                        <div class="grid grid-cols-[minmax(5rem,0.85fr)_minmax(5rem,2fr)_auto] items-center gap-3" role="listitem">
                            <span class="truncate text-xs font-medium text-slate-600">{{ $category['category'] }}</span>
                            <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-[#506b97] transition-all duration-500" style="width: {{ $category['bar_width'] }}%"></div>
                            </div>
                            <span class="w-16 text-right text-xs tabular-nums text-slate-500">{{ number_format($category['stock_quantity']) }} <span class="sr-only">units</span></span>
                        </div>
                    @empty
                        <div class="flex min-h-36 items-center justify-center text-sm text-slate-500">Stock levels will appear when materials are added.</div>
                    @endforelse
                </div>
            </article>

            <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_2px_12px_rgba(15,23,42,0.035)] xl:col-span-8">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="font-semibold text-[#17243c]">Inventory activity</h3>
                        <p class="mt-1 text-sm text-slate-500">Stock movement over the last six months</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs text-slate-500" aria-label="Chart legend">
                        <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-[#34527e]"></span>Stock in</span>
                        <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-[#98a9c5]"></span>Stock out</span>
                    </div>
                </div>
                <div class="p-5">
                    <div class="w-full overflow-hidden">
                        <svg viewBox="0 0 500 145" class="h-48 w-full overflow-visible" role="img" aria-label="Line chart of monthly stock-in and stock-out quantities over the last six months">
                            <line x1="30" y1="24" x2="485" y2="24" stroke="#edf1f5" stroke-width="1"/>
                            <line x1="30" y1="68" x2="485" y2="68" stroke="#edf1f5" stroke-width="1"/>
                            <line x1="30" y1="112" x2="485" y2="112" stroke="#edf1f5" stroke-width="1"/>
                            <polyline points="{{ $inventoryActivityTrend->map(fn (array $month): string => $month['x'].','.$month['stock_in_y'])->implode(' ') }}" fill="none" stroke="#34527e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <polyline points="{{ $inventoryActivityTrend->map(fn (array $month): string => $month['x'].','.$month['stock_out_y'])->implode(' ') }}" fill="none" stroke="#98a9c5" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            @foreach ($inventoryActivityTrend as $month)
                                <circle cx="{{ $month['x'] }}" cy="{{ $month['stock_in_y'] }}" r="3" fill="#34527e" stroke="white" stroke-width="1.5"/>
                                <circle cx="{{ $month['x'] }}" cy="{{ $month['stock_out_y'] }}" r="3" fill="#98a9c5" stroke="white" stroke-width="1.5"/>
                                <text x="{{ $month['x'] }}" y="137" text-anchor="middle" fill="#8490a2" font-size="10">{{ $month['label'] }}</text>
                            @endforeach
                        </svg>
                    </div>
                    <div class="mt-1 flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-100 pt-4 text-xs text-slate-500">
                        <span>Total stock in: <strong class="font-semibold text-slate-700">{{ number_format($inventoryActivityTrend->sum('stock_in')) }}</strong></span>
                        <span>Total stock out: <strong class="font-semibold text-slate-700">{{ number_format($inventoryActivityTrend->sum('stock_out')) }}</strong></span>
                    </div>
                </div>
            </article>

            <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_2px_12px_rgba(15,23,42,0.035)] xl:col-span-4">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="font-semibold text-[#17243c]">Purchase requests</h3>
                        <p class="mt-1 text-sm text-slate-500">Requests by current status</p>
                    </div>
                    <a href="{{ route('purchase-requests.index') }}" class="shrink-0 text-xs font-semibold text-[#34527e] hover:text-[#17243c]">View requests <span aria-hidden="true">→</span></a>
                </div>
                <div class="grid items-center gap-4 p-5 sm:grid-cols-[minmax(105px,0.8fr)_minmax(0,1.2fr)] xl:grid-cols-1 2xl:grid-cols-[minmax(105px,0.8fr)_minmax(0,1.2fr)]">
                    <div class="relative mx-auto aspect-square w-full max-w-36" role="img" aria-label="Doughnut chart showing purchase request statuses">
                        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#eef2f6" stroke-width="11"/>
                            @foreach ($purchaseStatusChart as $segment)
                                @if ($segment['value'] > 0)
                                    <circle cx="50" cy="50" r="40" fill="none" stroke="{{ $segment['color'] }}" stroke-width="11" stroke-dasharray="{{ $segment['dasharray'] }}" stroke-dashoffset="{{ $segment['dashoffset'] }}"/>
                                @endif
                            @endforeach
                        </svg>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-2xl font-semibold tracking-tight text-[#17243c]">{{ number_format($purchaseRequestTotal) }}</span>
                            <span class="text-[11px] text-slate-500">requests</span>
                        </div>
                    </div>
                    <div class="space-y-3" role="list" aria-label="Purchase request status counts">
                        @forelse ($purchaseStatusChart as $segment)
                            <div class="flex items-center gap-2.5" role="listitem">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $segment['color'] }}"></span>
                                <span class="min-w-0 flex-1 text-xs font-medium text-slate-600">{{ $segment['label'] }}</span>
                                <span class="text-xs tabular-nums text-slate-500">{{ number_format($segment['value']) }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Purchase request data will appear here.</p>
                        @endforelse
                    </div>
                </div>
            </article>
        </section>

        <section aria-labelledby="recent-activities-heading" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_2px_12px_rgba(15,23,42,0.035)]">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 id="recent-activities-heading" class="font-semibold text-[#17243c]">Recent Activities</h3>
                    <p class="mt-1 text-sm text-slate-500">Latest updates across equipment, purchasing, inventory, and maintenance</p>
                </div>
                <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $recentActivities->count() }} recent</span>
            </div>
            <div class="divide-y divide-slate-100 px-5 sm:px-6">
                    @forelse ($recentActivities as $activity)
                        <a href="{{ $activity['url'] }}" class="flex items-start gap-3 py-4 transition-colors hover:bg-slate-50/80 sm:items-center">
                            <span @class([
                                'mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset sm:mt-0',
                                'bg-[#eef2f8] text-[#34527e] ring-[#e2e8f0]' => $activity['type'] === 'asset',
                                'bg-emerald-50 text-emerald-700 ring-emerald-100' => $activity['type'] === 'inventory',
                                'bg-indigo-50 text-indigo-700 ring-indigo-100' => $activity['type'] === 'procurement',
                                'bg-amber-50 text-amber-700 ring-amber-100' => $activity['type'] === 'maintenance',
                            ]) aria-hidden="true">
                                @if ($activity['type'] === 'asset')
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="18" height="13" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4"/></svg>
                                @elseif ($activity['type'] === 'inventory')
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 7.5 7.5 4.2 7.5-4.2M12 12v9"/></svg>
                                @elseif ($activity['type'] === 'procurement')
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 8h8M8 12h8"/></svg>
                                @else
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l2.5 2.5M20 12a8 8 0 1 1-2.34-5.66M20 4v5h-5"/></svg>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-col justify-between gap-1 sm:flex-row sm:items-center sm:gap-4">
                                    <span class="truncate text-sm font-semibold text-[#17243c]">{{ $activity['title'] }}</span>
                                    <time datetime="{{ $activity['occurred_at']->toIso8601String() }}" class="shrink-0 text-xs text-slate-400">{{ $activity['occurred_at']->format('M j, Y · g:i A') }}</time>
                                </span>
                                <span class="mt-1 block truncate text-sm text-slate-600">{{ $activity['description'] }}</span>
                                <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                                    <span>by {{ $activity['actor'] }}</span>
                                    @if ($activity['status'])
                                        <span class="text-slate-300" aria-hidden="true">·</span>
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-600">{{ \Illuminate\Support\Str::headline($activity['status']) }}</span>
                                    @endif
                                </span>
                            </span>
                        </a>
                    @empty
                        <p class="py-10 text-center text-sm text-slate-500">No recent activity has been recorded.</p>
                    @endforelse
            </div>
        </section>
    </div>
@endsection
