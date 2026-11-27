@extends('layouts.app')

@section('page-title', 'Procurement & Purchasing')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Procurement &amp; Purchasing Management</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Purchase Requests</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Submit material and equipment requests, then follow approval and purchasing progress.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('suppliers.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Suppliers</a>
                <a href="{{ route('purchase-orders.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Purchase Orders</a>
                <a href="{{ route('purchase-requests.create') }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5.25v13.5m6.75-6.75H5.25" />
                    </svg>
                    Create Purchase Request
                </a>
            </div>
        </section>

        <section aria-label="Purchase request status summary" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            @foreach ([
                ['label' => 'All Requests', 'value' => $statusCounts->sum(), 'status' => ''],
                ['label' => 'Pending Approval', 'value' => (int) ($statusCounts['submitted'] ?? 0), 'status' => 'submitted'],
                ['label' => 'Approved', 'value' => (int) ($statusCounts['approved'] ?? 0), 'status' => 'approved'],
                ['label' => 'Ordered', 'value' => (int) ($statusCounts['ordered'] ?? 0), 'status' => 'ordered'],
                ['label' => 'Received', 'value' => (int) ($statusCounts['received'] ?? 0), 'status' => 'received'],
            ] as $summary)
                <a href="{{ route('purchase-requests.index', array_filter(['status' => $summary['status']]) ) }}"
                    @class([
                        'rounded-xl border bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md',
                        'border-indigo-300 ring-2 ring-indigo-100' => $status === $summary['status'],
                        'border-slate-200' => $status !== $summary['status'],
                    ])>
                    <p class="text-xs font-medium text-slate-500">{{ $summary['label'] }}</p>
                    <p class="mt-2 text-2xl font-semibold tracking-tight text-[#14213d]">{{ number_format($summary['value']) }}</p>
                </a>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <form method="GET" action="{{ route('purchase-requests.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center">
                <label for="request-search" class="sr-only">Search purchase requests</label>
                <input id="request-search" name="search" value="{{ $search }}" placeholder="Search request number or title" class="min-h-10 min-w-0 flex-1 rounded-lg border border-slate-300 px-3 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white transition hover:bg-slate-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="10.8" cy="10.8" r="6.8" />
                        <path stroke-linecap="round" d="m16 16 4.2 4.2" />
                    </svg>
                    Search
                </button>
                @if ($search !== '' || $status !== '')
                    <a href="{{ route('purchase-requests.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg px-3 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Clear filters</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left text-sm">
                    <caption class="sr-only">Purchase requests including item quantities, supplier, estimated cost, request date, and approval status</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Request / Item Name</th>
                            <th scope="col" class="px-4 py-3">Quantity</th>
                            <th scope="col" class="px-4 py-3">Requested By</th>
                            <th scope="col" class="px-4 py-3">Supplier</th>
                            <th scope="col" class="px-4 py-3 text-right">Estimated Cost</th>
                            <th scope="col" class="px-4 py-3">Request Date</th>
                            <th scope="col" class="px-4 py-3">Approval Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($purchaseRequests as $purchaseRequest)
                            @php
                                $hasCompleteEstimate = $purchaseRequest->items->isNotEmpty()
                                    && $purchaseRequest->items->every(fn ($item): bool => $item->estimated_unit_price !== null);
                                $estimatedTotal = $hasCompleteEstimate
                                    ? $purchaseRequest->items->sum(fn ($item): float => (float) $item->estimated_unit_price * $item->quantity)
                                    : null;
                            @endphp
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="px-4 py-4">
                                    <a href="{{ route('purchase-requests.show', $purchaseRequest) }}" class="font-semibold text-[#14213d] transition hover:text-indigo-700 focus:outline-none focus:underline">{{ $purchaseRequest->title }}</a>
                                    <p class="mt-1 font-mono text-xs text-slate-500">{{ $purchaseRequest->request_number }}</p>
                                    <div class="mt-2 space-y-1">
                                        @foreach ($purchaseRequest->items->take(3) as $item)
                                            <p class="text-slate-700">{{ $item->name }}</p>
                                        @endforeach
                                        @if ($purchaseRequest->items_count > 3)
                                            <p class="text-xs text-slate-500">+ {{ $purchaseRequest->items_count - 3 }} more items</p>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-slate-600">
                                    <div class="space-y-1">
                                        @foreach ($purchaseRequest->items->take(3) as $item)
                                            <p>{{ number_format($item->quantity) }} <span class="text-slate-400">{{ $item->unit }}</span></p>
                                        @endforeach
                                        @if ($purchaseRequest->items_count > 3)
                                            <p class="text-xs text-slate-500">+ {{ $purchaseRequest->items_count - 3 }} more</p>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-slate-600">{{ $purchaseRequest->requester?->name ?? 'Former user' }}</td>
                                <td class="px-4 py-4 text-slate-600">
                                    {{ $purchaseRequest->purchaseOrder?->supplier?->name ?? 'Selected after approval' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-medium text-slate-700">
                                    {{ $estimatedTotal === null ? 'Not fully estimated' : number_format($estimatedTotal, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $purchaseRequest->created_at->format('M j, Y') }}</td>
                                <td class="px-4 py-4">
                                    <span @class([
                                        'inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold capitalize',
                                        'bg-amber-50 text-amber-800' => $purchaseRequest->status === 'submitted',
                                        'bg-emerald-50 text-emerald-700' => in_array($purchaseRequest->status, ['approved', 'received'], true),
                                        'bg-indigo-50 text-indigo-700' => $purchaseRequest->status === 'ordered',
                                        'bg-rose-50 text-rose-700' => $purchaseRequest->status === 'rejected',
                                    ])>{{ $purchaseRequest->status === 'submitted' ? 'Pending Approval' : ucfirst($purchaseRequest->status) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right"><a href="{{ route('purchase-requests.show', $purchaseRequest) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-12 text-center text-slate-500">No purchase requests match your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $purchaseRequests->links() }}</div>
        </section>
    </div>
@endsection
