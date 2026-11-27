@extends('layouts.app')

@section('page-title', 'Edit warehouse')

@section('content')
    <div class="mx-auto max-w-2xl space-y-5">
        <div>
            <a href="{{ route('inventory.warehouses.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">Back to warehouses</a>
            <h2 class="mt-3 text-2xl font-semibold tracking-tight text-[#14213d]">Update warehouse</h2>
            <p class="mt-1 text-sm text-slate-500">Inactive warehouses remain in history but cannot receive stock movements.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('inventory.warehouses.update', $warehouse) }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @method('PUT')
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="code" class="mb-1.5 block text-sm font-medium text-slate-700">Warehouse code</label>
                    <input id="code" name="code" value="{{ old('code', $warehouse->code) }}" required maxlength="50" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('code')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Warehouse name</label>
                    <input id="name" name="name" value="{{ old('name', $warehouse->name) }}" required maxlength="255" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="location" class="mb-1.5 block text-sm font-medium text-slate-700">Location</label>
                    <input id="location" name="location" value="{{ old('location', $warehouse->location) }}" maxlength="255" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    @error('location')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">Notes</label>
                    <textarea id="notes" name="notes" rows="4" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">{{ old('notes', $warehouse->notes) }}</textarea>
                    @error('notes')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-3 sm:col-span-2">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $warehouse->is_active)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="text-sm font-medium text-slate-700">Warehouse is active</span>
                </label>
            </div>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('inventory.warehouses.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button class="min-h-11 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white hover:bg-indigo-700">Save changes</button>
            </div>
        </form>
    </div>
@endsection
