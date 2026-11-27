@extends('layouts.app')

@section('page-title', 'Hardware & Asset Management')

@section('content')
    @if (session('success'))
        <div role="status" aria-live="polite" class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-sm">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m9 12.75 2 2 4-4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p class="font-medium">{{ session('success') }}</p>
        </div>
    @endif

    <section class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-medium text-indigo-600">Hardware &amp; Asset Management</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Equipment</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Register equipment and track its condition, location, and availability.</p>
        </div>
        @can('manage-assets')
            <a href="{{ route('assets.create') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5.25v13.5m6.75-6.75H5.25" />
                </svg>
                Add New Hardware / Equipment
            </a>
        @endcan
    </section>

    <section aria-label="Hardware and equipment records" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <nav aria-label="Filter by availability" class="flex gap-6 overflow-x-auto border-b border-slate-200 px-5 sm:px-6">
            @foreach ([
                ['label' => 'All', 'status' => ''],
                ['label' => 'In Use', 'status' => 'assigned'],
                ['label' => 'Available', 'status' => 'available'],
                ['label' => 'Unavailable', 'status' => 'unavailable'],
            ] as $statusTab)
                @php
                    $tabQuery = request()->except(['page', 'status']);
                    if ($statusTab['status'] !== '') {
                        $tabQuery['status'] = $statusTab['status'];
                    }
                @endphp
                <a href="{{ route('assets.index', $tabQuery) }}"
                    @class([
                        'inline-flex min-h-12 shrink-0 items-center border-b-2 px-0.5 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-indigo-100',
                        'border-indigo-600 text-indigo-700' => $filters['status'] === $statusTab['status'],
                        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' => $filters['status'] !== $statusTab['status'],
                    ])
                    @if ($filters['status'] === $statusTab['status']) aria-current="page" @endif>
                    {{ $statusTab['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-semibold text-[#14213d]">Equipment inventory</h3>
                    <p class="mt-1 text-sm text-slate-500">Showing {{ $assets->count() }} of {{ $assets->total() }} {{ \Illuminate\Support\Str::plural('record', $assets->total()) }}</p>
                </div>
                @if ($hasActiveFilters)
                    <a href="{{ route('assets.index') }}" class="text-sm font-medium text-indigo-700 transition hover:text-indigo-900 focus:outline-none focus:underline">Clear search and filters</a>
                @endif
            </div>

            <form method="GET" action="{{ route('assets.index') }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div class="relative min-w-0 sm:col-span-2 xl:col-span-2">
                    <label for="search" class="mb-1.5 block text-xs font-medium text-slate-600">Search equipment</label>
                    <svg class="pointer-events-none absolute left-3 top-[2.4rem] h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="10.8" cy="10.8" r="6.8" />
                        <path stroke-linecap="round" d="m16 16 4.2 4.2" />
                    </svg>
                    <input id="search" name="search" value="{{ $filters['search'] }}" type="search" placeholder="Name, Asset ID, category, location..."
                        class="min-h-10 w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 shadow-sm transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                </div>

                <div>
                    <label for="asset_type" class="mb-1.5 block text-xs font-medium text-slate-600">Category</label>
                    <select id="asset_type" name="asset_type" class="min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                        <option value="">All categories</option>
                        @foreach ($assetTypes as $assetType)
                            <option value="{{ $assetType }}" {{ $filters['asset_type'] === $assetType ? 'selected' : '' }}>{{ $assetType }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="condition" class="mb-1.5 block text-xs font-medium text-slate-600">Condition</label>
                    <select id="condition" name="condition" class="min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                        <option value="">All conditions</option>
                        @foreach (['excellent', 'good', 'fair', 'damaged'] as $condition)
                            <option value="{{ $condition }}" {{ $filters['condition'] === $condition ? 'selected' : '' }}>{{ ucfirst($condition) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-medium text-slate-600">Availability</label>
                    <select id="status" name="status" class="min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                        <option value="">All availability</option>
                        <option value="available" {{ $filters['status'] === 'available' ? 'selected' : '' }}>Available</option>
                        <option value="assigned" {{ $filters['status'] === 'assigned' ? 'selected' : '' }}>In Use</option>
                        <option value="maintenance" {{ $filters['status'] === 'maintenance' ? 'selected' : '' }}>In Maintenance</option>
                        <option value="retired" {{ $filters['status'] === 'retired' ? 'selected' : '' }}>Decommissioned</option>
                        <option value="unavailable" {{ $filters['status'] === 'unavailable' ? 'selected' : '' }}>Unavailable</option>
                    </select>
                </div>

                <div class="sm:col-span-2 xl:col-span-5">
                    <button type="submit" data-loading-label="Searching..." class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#14213d] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-200 disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="10.8" cy="10.8" r="6.8" />
                            <path stroke-linecap="round" d="m16 16 4.2 4.2" />
                        </svg>
                        Search
                    </button>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1020px] divide-y divide-slate-200 text-left">
                <caption class="sr-only">Hardware and equipment inventory</caption>
                <thead class="bg-slate-50">
                    <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th scope="col" class="px-4 py-3">Asset ID</th>
                        <th scope="col" class="px-4 py-3">Equipment Name</th>
                        <th scope="col" class="px-4 py-3">Category</th>
                        <th scope="col" class="px-4 py-3">Purchase Value</th>
                        <th scope="col" class="px-4 py-3">Condition</th>
                        <th scope="col" class="px-4 py-3">Location</th>
                        <th scope="col" class="px-4 py-3">Availability</th>
                        <th scope="col" class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($assets as $asset)
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-4 py-3 font-mono font-medium text-indigo-700">HA-{{ str_pad((string) $asset->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('assets.show', $asset) }}" class="font-semibold text-[#14213d] transition hover:text-indigo-700 focus:outline-none focus:underline">{{ $asset->name }}</a>
                                @if ($asset->model || $asset->serial_number)
                                    <span class="mt-1 block text-xs text-slate-500">{{ $asset->model ?: $asset->serial_number }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $asset->asset_type }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                <span class="font-medium">{{ number_format((float) $asset->purchase_value, 2) }}</span>
                                @if ($asset->purchase_value_is_estimated)
                                    <span class="mt-1 block text-xs text-amber-700">Estimated</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold capitalize',
                                    'bg-emerald-50 text-emerald-700' => in_array($asset->condition, ['excellent', 'good'], true),
                                    'bg-amber-50 text-amber-700' => $asset->condition === 'fair',
                                    'bg-rose-50 text-rose-700' => $asset->condition === 'damaged',
                                ])>{{ $asset->condition }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $asset->location ?: 'No location set' }}</td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-700' => $asset->status === 'available',
                                    'bg-sky-50 text-sky-700' => $asset->status === 'assigned',
                                    'bg-amber-50 text-amber-700' => $asset->status === 'maintenance',
                                    'bg-slate-100 text-slate-700' => $asset->status === 'retired',
                                ])>{{ match ($asset->status) {
                                    'assigned' => 'In Use',
                                    'maintenance' => 'In Maintenance',
                                    'retired' => 'Decommissioned',
                                    default => 'Available',
                                } }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('assets.show', $asset) }}" class="font-medium text-slate-600 transition hover:text-slate-900 focus:outline-none focus:underline">View</a>
                                    @can('manage-assets')
                                        <a href="{{ route('assets.edit', $asset) }}" class="font-medium text-indigo-700 transition hover:text-indigo-900 focus:outline-none focus:underline">Edit</a>
                                    @endcan
                                    @can('delete-assets')
                                        <form action="{{ route('assets.destroy', $asset) }}" method="POST" data-confirm="Permanently delete {{ $asset->name }} and its assignment history? This cannot be undone.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" data-loading-label="Deleting..." class="font-medium text-rose-600 transition hover:text-rose-800 focus:outline-none focus:underline disabled:cursor-wait disabled:opacity-70">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 6.75h15v10.5h-15zM8.25 20.25h7.5m-3.75-3v3" />
                                    </svg>
                                </span>
                                <p class="mt-4 font-semibold text-[#14213d]">{{ $hasActiveFilters ? 'No matching equipment' : 'No hardware or equipment registered yet' }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $hasActiveFilters ? 'Try changing or clearing the search and filters.' : 'Add your first item to start managing your equipment.' }}</p>
                                @if (! $hasActiveFilters && auth()->user()->can('manage-assets'))
                                    <a href="{{ route('assets.create') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-indigo-700 transition hover:text-indigo-900">
                                        Add New Hardware / Equipment
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($assets->hasPages())
            <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                {{ $assets->links() }}
            </div>
        @endif
    </section>
@endsection
