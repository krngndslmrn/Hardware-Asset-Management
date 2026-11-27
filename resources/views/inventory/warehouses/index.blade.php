@extends('layouts.app')

@section('page-title', 'Warehouses')

@section('content')
    <div class="space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('inventory.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">Back to inventory</a>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-[#14213d]">Warehouse records</h2>
                <p class="mt-1 text-sm text-slate-500">Maintain warehouse locations and review the stock movement history.</p>
            </div>
        </div>

        @can('manage-inventory')
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-[#14213d]">Add a warehouse</h3>
                @if ($errors->any())
                    <div role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('inventory.warehouses.store') }}" class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    @csrf
                    <div>
                        <label for="code" class="mb-1 block text-sm font-medium text-slate-700">Warehouse code</label>
                        <input id="code" name="code" value="{{ old('code') }}" required maxlength="50" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <div>
                        <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Warehouse name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <div>
                        <label for="location" class="mb-1 block text-sm font-medium text-slate-700">Location</label>
                        <input id="location" name="location" value="{{ old('location') }}" maxlength="255" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <div class="flex items-end">
                        <button class="min-h-11 w-full rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Add warehouse</button>
                    </div>
                    <div class="md:col-span-2 xl:col-span-4">
                        <label for="notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">{{ old('notes') }}</textarea>
                    </div>
                </form>
            </section>
        @endcan

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Warehouse</th>
                            <th class="px-5 py-3">Location</th>
                            <th class="px-5 py-3">Units on hand</th>
                            <th class="px-5 py-3">Movements</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($warehouses as $warehouse)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#14213d]">{{ $warehouse->name }}</p>
                                    <p class="mt-1 font-mono text-xs text-slate-500">{{ $warehouse->code }}</p>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $warehouse->location ?: '—' }}</td>
                                <td class="px-5 py-4 font-medium text-[#14213d]">{{ number_format((int) ($warehouse->stocks_sum_quantity ?? 0)) }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ number_format($warehouse->movements_count) }}</td>
                                <td class="px-5 py-4">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-50 text-emerald-700' => $warehouse->is_active,
                                        'bg-slate-100 text-slate-600' => ! $warehouse->is_active,
                                    ])>{{ $warehouse->is_active ? 'Active' : 'Inactive' }}</span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    @can('manage-inventory')
                                        <a href="{{ route('inventory.warehouses.edit', $warehouse) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">Edit</a>
                                    @else
                                        <span class="text-slate-400">View only</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No warehouses have been added.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $warehouses->links() }}</div>
        </section>
    </div>
@endsection
