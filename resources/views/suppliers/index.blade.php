@extends('layouts.app')

@section('page-title', 'Suppliers')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('purchase-requests.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Procurement</a>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Supplier directory</h2>
                <p class="mt-1 text-sm text-slate-500">Maintain supplier contacts and select active suppliers for purchase orders.</p>
            </div>
            <a href="{{ route('purchase-orders.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">View purchase orders</a>
        </div>

        @can('manage-procurement')
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-[#14213d]">Add a supplier</h3>
                <form method="POST" action="{{ route('suppliers.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @csrf
                    <div class="space-y-1">
                        <label for="supplier-name" class="block text-sm font-medium text-slate-700">Supplier name</label>
                        <input id="supplier-name" name="name" value="{{ old('name') }}" required maxlength="180" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                    </div>
                    <div class="space-y-1">
                        <label for="supplier-contact" class="block text-sm font-medium text-slate-700">Contact person</label>
                        <input id="supplier-contact" name="contact_name" value="{{ old('contact_name') }}" maxlength="160" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                    </div>
                    <div class="space-y-1">
                        <label for="supplier-email" class="block text-sm font-medium text-slate-700">Email</label>
                        <input id="supplier-email" name="email" type="email" value="{{ old('email') }}" maxlength="255" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                    </div>
                    <div class="space-y-1">
                        <label for="supplier-phone" class="block text-sm font-medium text-slate-700">Phone</label>
                        <input id="supplier-phone" name="phone" value="{{ old('phone') }}" maxlength="60" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <label for="supplier-address" class="block text-sm font-medium text-slate-700">Address</label>
                        <input id="supplier-address" name="address" value="{{ old('address') }}" maxlength="500" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                    </div>
                    <div class="flex items-end">
                        <button class="min-h-10 w-full rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Add supplier</button>
                    </div>
                </form>
            </section>
        @endcan

        <section class="grid gap-4 xl:grid-cols-2">
            @forelse ($suppliers as $supplier)
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @can('manage-procurement')
                        <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-semibold text-[#14213d]">{{ $supplier->name }}</h3>
                                    <p class="mt-1 text-sm text-slate-500">{{ number_format($supplier->purchase_orders_count) }} purchase orders</p>
                                </div>
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-700' => $supplier->is_active,
                                    'bg-slate-100 text-slate-600' => ! $supplier->is_active,
                                ])>{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="space-y-1">
                                    <label for="supplier-name-{{ $supplier->id }}" class="block text-xs font-medium text-slate-600">Supplier name</label>
                                    <input id="supplier-name-{{ $supplier->id }}" name="name" value="{{ $supplier->name }}" required maxlength="180" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                </div>
                                <div class="space-y-1">
                                    <label for="supplier-contact-{{ $supplier->id }}" class="block text-xs font-medium text-slate-600">Contact person</label>
                                    <input id="supplier-contact-{{ $supplier->id }}" name="contact_name" value="{{ $supplier->contact_name }}" maxlength="160" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                </div>
                                <div class="space-y-1">
                                    <label for="supplier-email-{{ $supplier->id }}" class="block text-xs font-medium text-slate-600">Email</label>
                                    <input id="supplier-email-{{ $supplier->id }}" name="email" type="email" value="{{ $supplier->email }}" maxlength="255" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                </div>
                                <div class="space-y-1">
                                    <label for="supplier-phone-{{ $supplier->id }}" class="block text-xs font-medium text-slate-600">Phone</label>
                                    <input id="supplier-phone-{{ $supplier->id }}" name="phone" value="{{ $supplier->phone }}" maxlength="60" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                </div>
                                <div class="space-y-1 sm:col-span-2">
                                    <label for="supplier-address-{{ $supplier->id }}" class="block text-xs font-medium text-slate-600">Address</label>
                                    <input id="supplier-address-{{ $supplier->id }}" name="address" value="{{ $supplier->address }}" maxlength="500" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($supplier->is_active) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    Active supplier
                                </label>
                                <button class="min-h-9 rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Save changes</button>
                            </div>
                        </form>
                    @else
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-[#14213d]">{{ $supplier->name }}</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ $supplier->contact_name ?: 'No contact listed' }}</p>
                                <p class="mt-2 text-sm text-slate-600">{{ $supplier->email ?: '—' }} · {{ $supplier->phone ?: '—' }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $supplier->address ?: 'No address listed' }}</p>
                            </div>
                            <span @class([
                                'rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-700' => $supplier->is_active,
                                'bg-slate-100 text-slate-600' => ! $supplier->is_active,
                            ])>{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span>
                        </div>
                        <p class="mt-4 text-sm text-slate-500">{{ number_format($supplier->purchase_orders_count) }} purchase orders</p>
                    @endcan
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500 xl:col-span-2">No suppliers have been added.</p>
            @endforelse
        </section>
        <div>{{ $suppliers->links() }}</div>
    </div>
@endsection
