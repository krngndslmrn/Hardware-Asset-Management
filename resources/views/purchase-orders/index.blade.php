@extends('layouts.app')

@section('page-title', 'Purchase orders')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif
        <div>
            <a href="{{ route('purchase-requests.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Procurement</a>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Purchase orders</h2>
            <p class="mt-1 text-sm text-slate-500">Track orders issued to suppliers through receipt.</p>
        </div>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Order</th>
                            <th class="px-5 py-3">Supplier</th>
                            <th class="px-5 py-3">Purchase request</th>
                            <th class="px-5 py-3">Ordered</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($purchaseOrders as $purchaseOrder)
                            <tr>
                                <td class="px-5 py-4 font-mono font-semibold text-[#14213d]">{{ $purchaseOrder->order_number }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $purchaseOrder->supplier->name }}</td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('purchase-requests.show', $purchaseOrder->purchaseRequest) }}" class="font-medium text-indigo-700 hover:text-indigo-900">{{ $purchaseOrder->purchaseRequest->request_number }}</a>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $purchaseOrder->ordered_at->format('M j, Y') }}</td>
                                <td class="px-5 py-4"><span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold capitalize text-indigo-700">{{ $purchaseOrder->status }}</span></td>
                                <td class="px-5 py-4 text-right"><a href="{{ route('purchase-orders.show', $purchaseOrder) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">View order</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No purchase orders have been issued.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $purchaseOrders->links() }}</div>
        </section>
    </div>
@endsection
