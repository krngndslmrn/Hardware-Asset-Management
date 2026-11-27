@extends('layouts.app')

@section('page-title', $mode === 'edit' ? 'Edit asset' : 'Register asset')

@section('content')
    @php
        $fieldBaseClass = 'w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400';
    @endphp

    <div class="mx-auto max-w-5xl">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Construction tools &amp; equipment</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">
                    {{ $mode === 'edit' ? 'Edit asset details' : 'Register a new asset' }}
                </h2>
                <p class="mt-2 text-sm leading-6 text-slate-500">Enter details for a reusable construction or maintenance tool or piece of equipment.</p>
            </div>
            <a href="{{ route('assets.index') }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-100">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.25 18.75-6.75-6.75 6.75-6.75" />
                </svg>
                Back to asset records
            </a>
        </div>

        <form method="POST" action="{{ $mode === 'edit' ? route('assets.update', $asset) : route('assets.store') }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif

            @if ($errors->any())
                <div role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-4 sm:px-7">
                    <div class="flex items-start gap-3">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v4.5m0 3h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <div>
                            <p class="text-sm font-semibold text-rose-800">Please check the information you entered.</p>
                            <p class="mt-1 text-sm text-rose-700">Correct the highlighted fields below and try again.</p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="space-y-8 p-5 sm:p-7">
                <section aria-labelledby="asset-details-heading">
                    <div class="mb-5 border-b border-slate-100 pb-3">
                        <h3 id="asset-details-heading" class="text-sm font-semibold text-[#14213d]">Asset details</h3>
                        <p class="mt-1 text-xs text-slate-500">Identify the tool or equipment and its purchase information. Track consumable materials in inventory.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                        <div class="rounded-lg border border-indigo-100 bg-indigo-50/60 px-4 py-3 md:col-span-2">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Asset ID</p>
                            @if ($mode === 'edit')
                                <p class="mt-1 font-mono text-sm font-semibold text-[#14213d]">HA-{{ str_pad((string) $asset->id, 6, '0', STR_PAD_LEFT) }}</p>
                            @else
                                <p class="mt-1 text-sm text-slate-600">Generated automatically after the asset is saved.</p>
                            @endif
                        </div>

                        <div>
                            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Asset name <span class="text-rose-600">*</span></label>
                            <input id="name" name="name" value="{{ old('name', $asset->name) }}" autocomplete="off" required
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('name'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('name'),
                                ])
                                @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
                            @error('name') <p id="name-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="asset_type" class="mb-1.5 block text-sm font-medium text-slate-700">Asset type <span class="text-rose-600">*</span></label>
                            <input id="asset_type" name="asset_type" value="{{ old('asset_type', $asset->asset_type) }}" required
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('asset_type'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('asset_type'),
                                ])
                                @if ($errors->has('asset_type')) aria-invalid="true" aria-describedby="asset_type-error" @endif>
                            @error('asset_type') <p id="asset_type-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="serial_number" class="mb-1.5 block text-sm font-medium text-slate-700">Serial number</label>
                            <input id="serial_number" name="serial_number" value="{{ old('serial_number', $asset->serial_number) }}"
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('serial_number'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('serial_number'),
                                ])
                                @if ($errors->has('serial_number')) aria-invalid="true" aria-describedby="serial_number-error" @endif>
                            @error('serial_number')
                                <p id="serial_number-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                            @else
                                <p class="mt-1.5 text-xs text-slate-500">Optional. Each serial number must be unique.</p>
                            @enderror
                        </div>

                        <div>
                            <label for="model" class="mb-1.5 block text-sm font-medium text-slate-700">Model</label>
                            <input id="model" name="model" value="{{ old('model', $asset->model) }}"
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('model'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('model'),
                                ])
                                @if ($errors->has('model')) aria-invalid="true" aria-describedby="model-error" @endif>
                            @error('model') <p id="model-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="manufacturer" class="mb-1.5 block text-sm font-medium text-slate-700">Manufacturer</label>
                            <input id="manufacturer" name="manufacturer" value="{{ old('manufacturer', $asset->manufacturer) }}"
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('manufacturer'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('manufacturer'),
                                ])
                                @if ($errors->has('manufacturer')) aria-invalid="true" aria-describedby="manufacturer-error" @endif>
                            @error('manufacturer') <p id="manufacturer-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="purchase_date" class="mb-1.5 block text-sm font-medium text-slate-700">Purchase date</label>
                            <input type="date" id="purchase_date" name="purchase_date" value="{{ old('purchase_date', optional($asset->purchase_date)->format('Y-m-d')) }}"
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('purchase_date'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('purchase_date'),
                                ])
                                @if ($errors->has('purchase_date')) aria-invalid="true" aria-describedby="purchase_date-error" @endif>
                            @error('purchase_date') <p id="purchase_date-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="purchase_value" class="mb-1.5 block text-sm font-medium text-slate-700">Purchase value <span class="text-rose-600">*</span></label>
                            <input type="number" id="purchase_value" name="purchase_value" min="0.01" max="999999999999.99" step="0.01" value="{{ old('purchase_value', $asset->purchase_value) }}" required
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('purchase_value'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('purchase_value'),
                                ])
                                @if ($errors->has('purchase_value')) aria-invalid="true" aria-describedby="purchase_value-error" @endif>
                            @error('purchase_value') <p id="purchase_value-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                            <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" name="purchase_value_is_estimated" value="1" @checked(old('purchase_value_is_estimated', $asset->purchase_value_is_estimated)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                This value is estimated
                            </label>
                        </div>
                    </div>
                </section>

                <section aria-labelledby="assignment-heading">
                    <div class="mb-5 border-b border-slate-100 pb-3">
                        <h3 id="assignment-heading" class="text-sm font-semibold text-[#14213d]">Condition &amp; availability</h3>
                        <p class="mt-1 text-xs text-slate-500">Track condition and status changes from the asset details page.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                        @if ($mode === 'create')
                            <div>
                                <label for="condition" class="mb-1.5 block text-sm font-medium text-slate-700">Condition <span class="text-rose-600">*</span></label>
                                <select id="condition" name="condition" required
                                    @class([
                                        $fieldBaseClass,
                                        'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('condition'),
                                        'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('condition'),
                                    ])
                                    @if ($errors->has('condition')) aria-invalid="true" aria-describedby="condition-error" @endif>
                                    @foreach (['excellent', 'good', 'fair', 'damaged'] as $option)
                                        <option value="{{ $option }}" {{ old('condition', 'good') === $option ? 'selected' : '' }}>{{ ucfirst($option) }}</option>
                                    @endforeach
                                </select>
                                @error('condition') <p id="condition-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                                <p class="mt-1.5 text-xs text-slate-500">New assets start as Available; damaged assets start Under Maintenance.</p>
                            </div>
                        @else
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 md:col-span-2">
                                <p class="text-sm font-medium text-slate-700">Condition and availability changes are recorded in asset history.</p>
                                <a href="{{ route('assets.show', $asset) }}" class="mt-2 inline-flex text-sm font-semibold text-indigo-700 hover:text-indigo-900 focus:outline-none focus:underline">Open asset details to update status or condition</a>
                            </div>
                        @endif

                        <div class="md:col-span-2">
                            <label for="location" class="mb-1.5 block text-sm font-medium text-slate-700">Location</label>
                            <input id="location" name="location" value="{{ old('location', $asset->location) }}" placeholder="Office, warehouse, branch"
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('location'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('location'),
                                ])
                                @if ($errors->has('location')) aria-invalid="true" aria-describedby="location-error" @endif>
                            @error('location') <p id="location-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">Notes</label>
                            <textarea id="notes" name="notes" rows="4" placeholder="Condition notes, warranty, assignment details..."
                                @class([
                                    $fieldBaseClass,
                                    'border-rose-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-100' => $errors->has('notes'),
                                    'border-slate-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100' => ! $errors->has('notes'),
                                ])
                                @if ($errors->has('notes')) aria-invalid="true" aria-describedby="notes-error" @endif>{{ old('notes', $asset->notes) }}</textarea>
                            @error('notes') <p id="notes-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-7">
                <a href="{{ route('assets.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-4 focus:ring-slate-100">Cancel</a>
                <button type="submit" data-loading-label="Saving..." class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100 disabled:cursor-wait disabled:opacity-70">
                    {{ $mode === 'edit' ? 'Save changes' : 'Register asset' }}
                </button>
            </div>
        </form>
    </div>
@endsection
