@extends('layouts.app')

@section('page-title', $mode === 'edit' ? 'Edit inventory item' : 'Add inventory item')

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div>
            <a href="{{ route('inventory.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">Back to inventory</a>
            <h2 class="mt-3 text-2xl font-semibold tracking-tight text-[#14213d]">{{ $mode === 'edit' ? 'Update inventory item' : 'Add inventory item' }}</h2>
            <p class="mt-1 text-sm text-slate-500">Set a unique SKU, selling price, and the reorder threshold used to flag low stock.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Please correct the following:</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $mode === 'edit' ? route('inventory.items.update', $inventoryItem) : route('inventory.items.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="sku" class="mb-1.5 block text-sm font-medium text-slate-700">SKU <span class="text-rose-600">*</span></label>
                    <input id="sku" name="sku" value="{{ old('sku', $inventoryItem->sku) }}" required maxlength="100" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('sku') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Item name <span class="text-rose-600">*</span></label>
                    <input id="name" name="name" value="{{ old('name', $inventoryItem->name) }}" required maxlength="255" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('name') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="category" class="mb-1.5 block text-sm font-medium text-slate-700">Category</label>
                    <input id="category" name="category" value="{{ old('category', $inventoryItem->category) }}" maxlength="100" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('category') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="unit" class="mb-1.5 block text-sm font-medium text-slate-700">Unit of measure <span class="text-rose-600">*</span></label>
                    <input id="unit" name="unit" value="{{ old('unit', $inventoryItem->unit) }}" required maxlength="30" placeholder="unit, box, pack" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('unit') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reorder_level" class="mb-1.5 block text-sm font-medium text-slate-700">Low-stock threshold <span class="text-rose-600">*</span></label>
                    <input id="reorder_level" name="reorder_level" type="number" min="0" max="2147483647" value="{{ old('reorder_level', $inventoryItem->reorder_level ?? 0) }}" required class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('reorder_level') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="selling_price" class="mb-1.5 block text-sm font-medium text-slate-700">Selling price per {{ $inventoryItem->unit ?: 'unit' }} <span class="text-rose-600">*</span></label>
                    <input id="selling_price" name="selling_price" type="number" min="0.01" max="9999999999.99" step="0.01" value="{{ old('selling_price', $inventoryItem->selling_price) }}" required class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('selling_price') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                    <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="selling_price_is_estimated" value="1" @checked(old('selling_price_is_estimated', $inventoryItem->selling_price_is_estimated)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        This price is estimated
                    </label>
                </div>
                <label class="flex items-center gap-3 self-end rounded-lg border border-slate-200 p-3">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $inventoryItem->is_active)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>
                        <span class="block text-sm font-medium text-slate-700">Active item</span>
                        <span class="block text-xs text-slate-500">Inactive items cannot receive or issue stock.</span>
                    </span>
                </label>
                <div class="sm:col-span-2">
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Description</label>
                    <textarea id="description" name="description" rows="4" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">{{ old('description', $inventoryItem->description) }}</textarea>
                    @error('description') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('inventory.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button class="min-h-11 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white hover:bg-indigo-700">{{ $mode === 'edit' ? 'Save changes' : 'Create item' }}</button>
            </div>
        </form>
    </div>
@endsection
