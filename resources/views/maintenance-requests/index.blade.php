@extends('layouts.app')

@section('page-title', 'Operations & Maintenance')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Operations workspace</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Operations &amp; Maintenance</h2>
                <p class="mt-2 text-sm text-slate-500">Create maintenance requests, assign staff, and track equipment repairs through completion.</p>
            </div>
            <a href="{{ route('maintenance-requests.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Create Maintenance Request</a>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <section class="grid gap-4 sm:grid-cols-3">
            @foreach (['pending' => ['Pending', 'bg-amber-50 text-amber-700'], 'ongoing' => ['Ongoing', 'bg-sky-50 text-sky-700'], 'completed' => ['Completed', 'bg-emerald-50 text-emerald-700']] as $key => [$label, $color])
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">{{ $label }} Maintenance</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-[#14213d]">{{ number_format($statusCounts[$key]) }}</p>
                    <span class="mt-3 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $color }}">{{ $label }}</span>
                </article>
            @endforeach
        </section>

        <form method="GET" action="{{ route('maintenance-requests.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_12rem_auto]">
            <label class="sr-only" for="maintenance-search">Search requests</label>
            <input id="maintenance-search" name="search" value="{{ $search }}" placeholder="Search request or asset..." class="min-h-10 rounded-lg border border-slate-300 px-3 text-sm">
            <label class="sr-only" for="maintenance-status">Filter by status</label>
            <select id="maintenance-status" name="status" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                <option value="">All statuses</option>
                @foreach (['pending' => 'Pending', 'ongoing' => 'Ongoing', 'completed' => 'Completed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="min-h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
                <a href="{{ route('maintenance-requests.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Clear</a>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[920px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Problem / Description</th>
                            <th class="px-5 py-3">Equipment Name</th>
                            <th class="px-5 py-3">Assigned Staff</th>
                            <th class="px-5 py-3">Maintenance Date</th>
                            <th class="px-5 py-3">Priority</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Maintenance History</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($maintenanceRequests as $maintenanceRequest)
                            <tr>
                                <td class="px-5 py-4">
                                    <a href="{{ route('maintenance-requests.show', $maintenanceRequest) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">{{ $maintenanceRequest->title }}</a>
                                    <p class="mt-1 max-w-xs truncate text-xs text-slate-500" title="{{ $maintenanceRequest->issue_description }}">{{ $maintenanceRequest->issue_description }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800">{{ $maintenanceRequest->asset->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $maintenanceRequest->asset->serial_number ?: 'No serial number' }}</p>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $maintenanceRequest->workOrder?->assignee?->name ?? 'Awaiting assignment' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $maintenanceRequest->workOrder?->scheduled_for?->format('M j, Y') ?? 'Not scheduled' }}</td>
                                <td class="px-5 py-4 capitalize text-slate-600">{{ $maintenanceRequest->priority }}</td>
                                <td class="px-5 py-4">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-amber-50 text-amber-700' => in_array($maintenanceRequest->status, ['submitted', 'approved'], true),
                                        'bg-sky-50 text-sky-700' => $maintenanceRequest->status === 'in_progress',
                                        'bg-emerald-50 text-emerald-700' => $maintenanceRequest->status === 'completed',
                                        'bg-rose-50 text-rose-700' => $maintenanceRequest->status === 'rejected',
                                        'bg-slate-100 text-slate-700' => $maintenanceRequest->status === 'cancelled',
                                    ])>{{ match ($maintenanceRequest->status) {'submitted', 'approved' => 'Pending', 'in_progress' => 'Ongoing', 'completed' => 'Completed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', default => str_replace('_', ' ', $maintenanceRequest->status)} }}</span>
                                </td>
                                <td class="px-5 py-4 text-right"><a href="{{ route('maintenance-requests.show', $maintenanceRequest) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">View history</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">No maintenance requests match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($maintenanceRequests->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $maintenanceRequests->links() }}</div>
            @endif
        </div>
    </div>
@endsection
