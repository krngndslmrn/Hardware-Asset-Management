@extends('layouts.app')

@section('page-title', 'Service request')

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
        <div>
            <a href="{{ route('maintenance-requests.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Operations & maintenance</a>
            <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">Maintenance request · {{ $maintenanceRequest->created_at->format('M j, Y') }}</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">{{ $maintenanceRequest->title }}</h2>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700">{{ match ($maintenanceRequest->status) {'submitted', 'approved' => 'Pending', 'in_progress' => 'Ongoing', 'completed' => 'Completed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', default => str_replace('_', ' ', $maintenanceRequest->status)} }}</span>
            </div>
        </div>

        <section class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <article class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-sm text-slate-500">Equipment Name</p>
                            <a href="{{ route('assets.show', $maintenanceRequest->asset) }}" class="mt-1 block font-semibold text-indigo-700 hover:text-indigo-900">{{ $maintenanceRequest->asset->name }}</a>
                            <p class="mt-1 text-sm text-slate-500">{{ $maintenanceRequest->asset->serial_number ?: 'No serial number' }} · {{ str_replace('_', ' ', $maintenanceRequest->asset->status) }} · {{ $maintenanceRequest->asset->condition }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500">Requested by</p>
                            <p class="mt-1 font-semibold text-[#14213d]">{{ $maintenanceRequest->requester?->name ?? 'Former user' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500">Priority</p>
                            <p class="mt-1 font-semibold capitalize text-[#14213d]">{{ $maintenanceRequest->priority }}</p>
                        </div>
                        @if ($maintenanceRequest->reviewer)
                            <div>
                                <p class="text-sm text-slate-500">Reviewed by</p>
                                <p class="mt-1 font-semibold text-[#14213d]">{{ $maintenanceRequest->reviewer->name }}</p>
                            </div>
                        @endif
                    </div>
                    <div class="border-t border-slate-100 pt-5">
                        <h3 class="font-semibold text-[#14213d]">Issue details</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $maintenanceRequest->issue_description }}</p>
                    </div>
                    @if ($maintenanceRequest->review_notes)
                        <div class="border-t border-slate-100 pt-5">
                            <h3 class="font-semibold text-[#14213d]">Review notes</h3>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $maintenanceRequest->review_notes }}</p>
                        </div>
                    @endif
                </article>

                @if ($maintenanceRequest->workOrder)
                    <article class="rounded-xl border border-indigo-200 bg-indigo-50 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-indigo-700">Maintenance work order</p>
                                <p class="mt-1 font-semibold text-[#14213d]">{{ match ($maintenanceRequest->workOrder->status) {'open' => 'Pending', 'in_progress' => 'Ongoing', 'completed' => 'Completed', 'cancelled' => 'Cancelled', default => str_replace('_', ' ', $maintenanceRequest->workOrder->status)} }} · {{ $maintenanceRequest->workOrder->assignee->name }} · {{ $maintenanceRequest->workOrder->scheduled_for?->format('M j, Y') ?? 'No maintenance date' }}</p>
                            </div>
                            <a href="{{ route('maintenance-work-orders.show', $maintenanceRequest->workOrder) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-700 px-4 text-sm font-semibold text-white hover:bg-indigo-800">Open work order</a>
                        </div>
                    </article>
                @endif
            </div>

            <div class="space-y-5">
                @can('manage-assets')
                    @if ($maintenanceRequest->status === 'submitted' && (int) $maintenanceRequest->requested_by !== (int) auth()->id())
                        <form method="POST" action="{{ route('maintenance-requests.review', $maintenanceRequest) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            @csrf
                            <h3 class="font-semibold text-[#14213d]">Review service request</h3>
                            <label class="block text-sm font-medium text-slate-700" for="review_notes">Review notes <span class="font-normal text-slate-400">(optional)</span></label>
                            <textarea id="review_notes" name="review_notes" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('review_notes') }}</textarea>
                            <div class="grid grid-cols-2 gap-3">
                                <button name="decision" value="approved" class="min-h-10 rounded-lg bg-emerald-700 px-3 text-sm font-semibold text-white hover:bg-emerald-800">Approve</button>
                                <button name="decision" value="rejected" class="min-h-10 rounded-lg bg-rose-700 px-3 text-sm font-semibold text-white hover:bg-rose-800">Reject</button>
                            </div>
                        </form>
                    @endif
                    @if ($maintenanceRequest->status === 'approved' && ! $maintenanceRequest->workOrder)
                        <form method="POST" action="{{ route('maintenance-requests.work-order.store', $maintenanceRequest) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            @csrf
                            <h3 class="font-semibold text-[#14213d]">Create maintenance work order</h3>
                            <div class="space-y-2">
                                <label for="assigned_to" class="block text-sm font-medium text-slate-700">Assigned Staff</label>
                                <select id="assigned_to" name="assigned_to" required class="min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">
                                    <option value="">Select staff</option>
                                    @foreach ($assignableUsers as $user)
                                        <option value="{{ $user->id }}" @selected(old('assigned_to') == $user->id)>{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-2">
                                <label for="scheduled_for" class="block text-sm font-medium text-slate-700">Maintenance Date</label>
                                <input id="scheduled_for" name="scheduled_for" type="date" value="{{ old('scheduled_for') }}" required class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
                                @error('scheduled_for') <p class="text-sm text-rose-700">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-2">
                                <label for="work_description" class="block text-sm font-medium text-slate-700">Work instructions</label>
                                <textarea id="work_description" name="work_description" rows="3" required maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('work_description') }}</textarea>
                            </div>
                            <button type="submit" class="min-h-10 w-full rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Assign Staff &amp; Schedule Maintenance</button>
                        </form>
                    @endif
                @endcan

                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-[#14213d]">Maintenance history</h3>
                    <div class="mt-4 space-y-4">
                        @foreach ($maintenanceRequest->events as $event)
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
