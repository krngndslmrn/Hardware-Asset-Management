@extends('layouts.app')

@section('page-title', 'Request '.$purchaseRequest->request_number)

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('purchase-requests.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Purchase requests</a>
                <p class="mt-4 font-mono text-sm text-slate-500">{{ $purchaseRequest->request_number }}</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">{{ $purchaseRequest->title }}</h2>
            </div>
            <span @class([
                'inline-flex w-fit rounded-full px-3 py-1.5 text-sm font-semibold capitalize',
                'bg-amber-50 text-amber-800' => $purchaseRequest->status === 'submitted',
                'bg-emerald-50 text-emerald-700' => in_array($purchaseRequest->status, ['approved', 'received'], true),
                'bg-indigo-50 text-indigo-700' => $purchaseRequest->status === 'ordered',
                'bg-rose-50 text-rose-700' => $purchaseRequest->status === 'rejected',
            ])>{{ $purchaseRequest->status }}</span>
        </div>

        <section class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <article class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-sm font-medium text-slate-500">Requested by</p>
                            <p class="mt-1 font-semibold text-[#14213d]">{{ $purchaseRequest->requester?->name ?? 'Former user' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-slate-500">Submitted</p>
                            <p class="mt-1 font-semibold text-[#14213d]">{{ $purchaseRequest->created_at->format('M j, Y · g:i A') }}</p>
                        </div>
                    </div>
                    <div class="border-t border-slate-100 pt-5">
                        <h3 class="font-semibold text-[#14213d]">Business purpose</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $purchaseRequest->purpose }}</p>
                    </div>
                    <div class="border-t border-slate-100 pt-5">
                        <h3 class="font-semibold text-[#14213d]">Requested items</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full min-w-[560px] text-left text-sm">
                                <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="py-2">Item</th>
                                        <th class="px-3 py-2">Quantity</th>
                                        <th class="px-3 py-2">Estimated unit price</th>
                                        <th class="px-3 py-2">Specifications</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($purchaseRequest->items as $item)
                                        <tr>
                                            <td class="py-3 font-semibold text-[#14213d]">{{ $item->name }} <span class="font-normal text-slate-500">({{ $item->unit }})</span></td>
                                            <td class="px-3 py-3 text-slate-600">{{ number_format($item->quantity) }}</td>
                                            <td class="px-3 py-3 text-slate-600">{{ $item->estimated_unit_price === null ? '—' : number_format((float) $item->estimated_unit_price, 2) }}</td>
                                            <td class="px-3 py-3 text-slate-600">{{ $item->description ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @if ($purchaseRequest->reviewer || $purchaseRequest->review_notes)
                        <div class="border-t border-slate-100 pt-5">
                            <h3 class="font-semibold text-[#14213d]">Review</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $purchaseRequest->reviewer?->name ?? 'Former user' }}{{ $purchaseRequest->reviewed_at ? ' · '.$purchaseRequest->reviewed_at->format('M j, Y · g:i A') : '' }}</p>
                            @if ($purchaseRequest->review_notes)
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $purchaseRequest->review_notes }}</p>
                            @endif
                        </div>
                    @endif
                </article>

                @if ($purchaseRequest->purchaseOrder)
                    <article class="rounded-xl border border-indigo-200 bg-indigo-50 p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-medium text-indigo-700">Purchase order</p>
                                <p class="mt-1 font-semibold text-[#14213d]">{{ $purchaseRequest->purchaseOrder->order_number }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $purchaseRequest->purchaseOrder->supplier->name }} · {{ ucfirst($purchaseRequest->purchaseOrder->status) }}</p>
                            </div>
                            <a href="{{ route('purchase-orders.show', $purchaseRequest->purchaseOrder) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-700 px-4 text-sm font-semibold text-white hover:bg-indigo-800">View purchase order</a>
                        </div>
                    </article>
                @endif
            </div>

            <div class="space-y-5">
                @can('approve-purchase-requests')
                    @if ($purchaseRequest->status === 'submitted' && (int) $purchaseRequest->requested_by !== (int) auth()->id())
                        <form method="POST" action="{{ route('purchase-requests.review', $purchaseRequest) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            @csrf
                            <h3 class="font-semibold text-[#14213d]">Review request</h3>
                            <div class="space-y-2">
                                <label for="review_notes" class="block text-sm font-medium text-slate-700">Review notes <span class="font-normal text-slate-400">(optional)</span></label>
                                <textarea id="review_notes" name="review_notes" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('review_notes') }}</textarea>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <button name="decision" value="approved" class="min-h-10 rounded-lg bg-emerald-700 px-3 text-sm font-semibold text-white hover:bg-emerald-800">Approve</button>
                                <button name="decision" value="rejected" class="min-h-10 rounded-lg bg-rose-700 px-3 text-sm font-semibold text-white hover:bg-rose-800">Reject</button>
                            </div>
                        </form>
                    @endif
                @endcan

                @can('manage-procurement')
                    @if ($purchaseRequest->status === 'approved' && $suppliers->isNotEmpty())
                        <form method="POST" action="{{ route('purchase-requests.purchase-order', $purchaseRequest) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            @csrf
                            <h3 class="font-semibold text-[#14213d]">Create purchase order</h3>
                            <div class="space-y-2">
                                <label for="supplier_id" class="block text-sm font-medium text-slate-700">Supplier</label>
                                <select id="supplier_id" name="supplier_id" required class="min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">
                                    <option value="">Select a supplier</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-2">
                                <label for="expected_delivery_at" class="block text-sm font-medium text-slate-700">Expected delivery <span class="font-normal text-slate-400">(optional)</span></label>
                                <input id="expected_delivery_at" type="date" name="expected_delivery_at" value="{{ old('expected_delivery_at') }}" min="{{ now()->toDateString() }}" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                            </div>
                            <div class="space-y-2">
                                <label for="tracking_reference" class="block text-sm font-medium text-slate-700">Tracking reference <span class="font-normal text-slate-400">(optional)</span></label>
                                <input id="tracking_reference" name="tracking_reference" value="{{ old('tracking_reference') }}" maxlength="120" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                            </div>
                            <div class="space-y-3 border-t border-slate-100 pt-4">
                                <p class="text-sm font-semibold text-slate-700">Supplier unit prices</p>
                                @foreach ($purchaseRequest->items as $item)
                                    <div class="space-y-1">
                                        <label for="unit-price-{{ $item->id }}" class="block text-xs text-slate-600">{{ $item->name }} ({{ number_format($item->quantity) }} {{ $item->unit }})</label>
                                        <input id="unit-price-{{ $item->id }}" type="number" name="unit_prices[{{ $item->id }}]" min="0.01" max="999999.99" step="0.01" value="{{ old('unit_prices.'.$item->id, $item->estimated_unit_price) }}" required class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                    </div>
                                @endforeach
                            </div>
                            <button class="min-h-10 w-full rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Create purchase order</button>
                        </form>
                    @elseif ($purchaseRequest->status === 'approved')
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Add an active supplier before creating a purchase order.</div>
                    @endif
                @endcan

                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-[#14213d]">Request history</h3>
                    <div class="mt-4 space-y-4">
                        @foreach ($purchaseRequest->events as $event)
                            <div class="relative border-l-2 border-indigo-100 pl-4">
                                <span class="absolute -left-[5px] top-1 h-2 w-2 rounded-full bg-indigo-500"></span>
                                <p class="text-sm font-semibold capitalize text-[#14213d]">{{ str_replace('_', ' ', $event->event) }}</p>
                                @if ($event->notes)
                                    <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $event->notes }}</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">{{ $event->performedBy?->name ?? 'Former user' }} · {{ $event->created_at->format('M j, Y · g:i A') }}</p>
                            </div>
                        @endforeach
                    </div>
                </article>
            </div>
        </section>
    </div>
@endsection
