@extends('layouts.app')

@section('page-title', 'Asset details')

@section('content')
    <div class="mx-auto max-w-5xl">
        @if (session('success'))
            <div role="status" aria-live="polite" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Inventory management</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">{{ $asset->name }}</h2>
                <p class="mt-2 font-mono text-sm text-slate-500">HA-{{ str_pad((string) $asset->id, 6, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <a href="{{ route('assets.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-100">Back to inventory</a>
                @can('manage-assets')
                    <a href="{{ route('assets.edit', $asset) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">Edit asset</a>
                @endcan
                @can('delete-assets')
                    <form action="{{ route('assets.destroy', $asset) }}" method="POST" data-confirm="Permanently delete {{ $asset->name }} and its assignment history? This cannot be undone.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" data-loading-label="Deleting..." class="inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-4 focus:ring-rose-100 disabled:cursor-wait disabled:opacity-70 sm:w-auto">Delete asset</button>
                    </form>
                @endcan
            </div>
        </div>

        <nav aria-label="Asset details sections" class="mb-6 flex flex-wrap gap-2 rounded-xl border border-slate-200 bg-white p-2 shadow-sm">
            <a href="#asset-overview" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">Overview</a>
            <a href="#assignment-history" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">Assignment history</a>
            <a href="#status-history" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">Status history</a>
        </nav>

        <section id="asset-overview" aria-labelledby="asset-details-heading" class="mb-6 scroll-mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 id="asset-details-heading" class="text-base font-semibold text-[#14213d]">Asset details</h3>
                    <p class="mt-1 text-sm text-slate-500">Tool or equipment, assignment, purchase, and lifecycle information.</p>
                </div>
                <span @class([
                    'inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold capitalize',
                    'bg-emerald-50 text-emerald-700' => $asset->status === 'available',
                    'bg-sky-50 text-sky-700' => $asset->status === 'assigned',
                    'bg-amber-50 text-amber-700' => $asset->status === 'maintenance',
                    'bg-slate-100 text-slate-700' => $asset->status === 'retired',
                ])>{{ $asset->status === 'maintenance' ? 'Under Maintenance' : ucfirst($asset->status) }}</span>
            </div>

            <div class="space-y-7 p-5 sm:p-6">
                <section aria-labelledby="hardware-information-heading">
                    <h4 id="hardware-information-heading" class="mb-4 text-sm font-semibold text-[#14213d]">Tool and equipment information</h4>
                    <dl class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Asset type</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->asset_type }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Serial number</dt>
                            <dd class="mt-1.5 font-mono text-sm text-slate-800">{{ $asset->serial_number ?: 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Model</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->model ?: 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Manufacturer</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->manufacturer ?: 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Condition</dt>
                            <dd class="mt-1.5 text-sm font-medium capitalize {{ $asset->condition === 'damaged' ? 'text-rose-700' : 'text-slate-800' }}">{{ $asset->condition }}</dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="assignment-information-heading" class="border-t border-slate-100 pt-6">
                    <h4 id="assignment-information-heading" class="mb-4 text-sm font-semibold text-[#14213d]">Assignment and location</h4>
                    <dl class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assigned employee</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->assigned_to ?: 'Unassigned' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Department</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->department ?: 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assignment date</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->assignment_date?->format('M j, Y') ?? 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Location</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->location ?: 'Not provided' }}</dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="purchase-information-heading" class="border-t border-slate-100 pt-6">
                    <h4 id="purchase-information-heading" class="mb-4 text-sm font-semibold text-[#14213d]">Purchase and record</h4>
                    <dl class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Purchase value</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">
                                {{ number_format((float) $asset->purchase_value, 2) }}
                                @if ($asset->purchase_value_is_estimated)
                                    <span class="ml-1 text-xs text-amber-700">Estimated</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Purchase date</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->purchase_date?->format('M j, Y') ?? 'Not provided' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Registered</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->created_at->format('M j, Y g:i A') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Last updated</dt>
                            <dd class="mt-1.5 text-sm text-slate-800">{{ $asset->updated_at->format('M j, Y g:i A') }}</dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="asset-notes-heading" class="border-t border-slate-100 pt-6">
                    <h4 id="asset-notes-heading" class="mb-2 text-sm font-semibold text-[#14213d]">Notes</h4>
                    <p class="whitespace-pre-wrap break-words text-sm text-slate-700">{{ $asset->notes ?: 'No notes added.' }}</p>
                </section>
            </div>
        </section>

        @if ($asset->condition === 'damaged' || $asset->status === 'maintenance')
            <div role="alert" class="mb-6 flex gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800">
                <span class="font-semibold">Needs attention</span>
                <span>{{ $asset->condition === 'damaged' ? 'Damaged condition' : 'Under maintenance' }}{{ $asset->condition === 'damaged' && $asset->status === 'maintenance' ? ' and under maintenance' : '' }}. It must be in good working condition and Available before it can be assigned.</span>
            </div>
        @endif

        @can('manage-assets')
            <section aria-labelledby="workflow-heading" class="mb-6 grid gap-5 lg:grid-cols-2">
                @if ($asset->status === 'available' && $asset->condition !== 'damaged')
                    <form method="POST" action="{{ route('assets.assign', $asset) }}" data-confirm="Confirm assignment of {{ $asset->name }}? This will change its status to Assigned." class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        @csrf
                        <h3 id="workflow-heading" class="text-base font-semibold text-[#14213d]">Assign asset</h3>
                        <p class="mt-1 text-sm text-slate-500">Select an employee or department and record the assignment date.</p>

                        <label for="assignment_type" class="mt-5 block text-sm font-medium text-slate-700">Assign to</label>
                        <select id="assignment_type" name="assignment_type" required class="mt-1.5 min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                            <option value="employee" {{ old('assignment_type') === 'department' ? '' : 'selected' }}>Employee</option>
                            <option value="department" {{ old('assignment_type') === 'department' ? 'selected' : '' }}>Department</option>
                        </select>

                        <label for="assignee" class="mt-4 block text-sm font-medium text-slate-700">Employee or department name</label>
                        <input id="assignee" name="assignee" value="{{ old('assignee') }}" placeholder="Enter a name" required maxlength="150" class="mt-1.5 min-h-10 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">

                        <label for="assignment_date" class="mt-4 block text-sm font-medium text-slate-700">Assignment date</label>
                        <input id="assignment_date" name="assignment_date" type="date" value="{{ old('assignment_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="mt-1.5 min-h-10 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">

                        <button type="submit" data-loading-label="Assigning..." class="mt-5 inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100 disabled:cursor-wait disabled:opacity-70">Confirm assignment</button>
                    </form>
                @elseif ($asset->status === 'assigned')
                    <form method="POST" action="{{ route('assets.return', $asset) }}" data-confirm="Confirm return of {{ $asset->name }}? Its assignment will be closed and recorded in history." class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        @csrf
                        <h3 class="text-base font-semibold text-[#14213d]">Return asset</h3>
                        <p class="mt-1 text-sm text-slate-500">Choose the asset's availability after return. Damaged items must be serviced or retired.</p>

                        <label for="return_status" class="mt-5 block text-sm font-medium text-slate-700">Status after return</label>
                        <select id="return_status" name="return_status" required class="mt-1.5 min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                            @if ($asset->condition !== 'damaged')
                                <option value="available">Available</option>
                            @endif
                            <option value="maintenance" {{ $asset->condition === 'damaged' ? 'selected' : '' }}>Under Maintenance</option>
                            <option value="retired">Retired</option>
                        </select>
                        <button type="submit" data-loading-label="Returning..." class="mt-5 inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-800 transition hover:bg-indigo-100 focus:outline-none focus:ring-4 focus:ring-indigo-100 disabled:cursor-wait disabled:opacity-70">Confirm return</button>
                    </form>
                @endif

                @if ($asset->status !== 'retired')
                    <form method="POST" action="{{ route('assets.condition.update', $asset) }}" data-confirm="Save the condition and availability changes for {{ $asset->name }}? This change will be added to asset history." class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        @csrf
                        @method('PATCH')
                        <h3 class="text-base font-semibold text-[#14213d]">Update condition and availability</h3>
                        <p class="mt-1 text-sm text-slate-500">Changes are checked against assignment and damage rules and saved to history.</p>

                        <label for="condition" class="mt-5 block text-sm font-medium text-slate-700">Condition</label>
                        <select id="condition" name="condition" required class="mt-1.5 min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                            @foreach (['excellent', 'good', 'fair', 'damaged'] as $condition)
                                <option value="{{ $condition }}" {{ old('condition', $asset->condition) === $condition ? 'selected' : '' }}>{{ ucfirst($condition) }}</option>
                            @endforeach
                        </select>

                        @if ($asset->status !== 'assigned')
                            <label for="asset_status" class="mt-4 block text-sm font-medium text-slate-700">Availability</label>
                            <select id="asset_status" name="status" required class="mt-1.5 min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100">
                                @foreach ($asset->status === 'available' ? ['available', 'maintenance', 'retired'] : ['maintenance', 'available', 'retired'] as $status)
                                    <option value="{{ $status }}" {{ old('status', $asset->status) === $status ? 'selected' : '' }}>{{ $status === 'maintenance' ? 'Under Maintenance' : ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        @endif

                        <button type="submit" data-loading-label="Saving..." class="mt-5 inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100 disabled:cursor-wait disabled:opacity-70">Save condition and status</button>
                    </form>
                @else
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 sm:p-6">
                        <h3 class="text-base font-semibold text-[#14213d]">Retired asset</h3>
                        <p class="mt-1 text-sm text-slate-600">Retired assets cannot be reassigned or reactivated.</p>
                    </div>
                @endif
            </section>
        @endcan

        <section id="assignment-history" aria-labelledby="assignment-history-heading" class="mb-6 scroll-mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                <h3 id="assignment-history-heading" class="text-base font-semibold text-[#14213d]">Assignment history</h3>
                <p class="mt-1 text-sm text-slate-500">Employee or department assignments and returns for this asset.</p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($assignmentHistories as $history)
                    @include('assets.partials.history-entry', ['history' => $history])
                @empty
                    <p class="px-6 py-10 text-center text-sm text-slate-500">No assignment history is available for this asset.</p>
                @endforelse
            </div>

            @if ($assignmentHistories->hasPages())
                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                    {{ $assignmentHistories->links() }}
                </div>
            @endif
        </section>

        <section id="status-history" aria-labelledby="status-history-heading" class="scroll-mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                <h3 id="status-history-heading" class="text-base font-semibold text-[#14213d]">Status history</h3>
                <p class="mt-1 text-sm text-slate-500">Condition and availability changes recorded over time.</p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($statusHistories as $history)
                    @include('assets.partials.history-entry', ['history' => $history])
                @empty
                    <p class="px-6 py-10 text-center text-sm text-slate-500">No status history is available for this asset.</p>
                @endforelse
            </div>

            @if ($statusHistories->hasPages())
                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                    {{ $statusHistories->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
