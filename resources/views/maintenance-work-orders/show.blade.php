@extends('layouts.app')

@section('page-title', 'Maintenance work order')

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
            <a href="{{ route('maintenance-requests.show', $workOrder->maintenanceRequest) }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Service request</a>
            <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">Work order · {{ $workOrder->created_at->format('M j, Y') }}</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">{{ $workOrder->maintenanceRequest->title }}</h2>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700">{{ match ($workOrder->status) {'open' => 'Pending', 'in_progress' => 'Ongoing', 'completed' => 'Completed', 'cancelled' => 'Cancelled', default => str_replace('_', ' ', $workOrder->status)} }}</span>
            </div>
        </div>

        <section class="grid gap-5 lg:grid-cols-3">
            <article class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2 sm:p-7">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-sm text-slate-500">Registered asset</p>
                        <a href="{{ route('assets.show', $workOrder->asset) }}" class="mt-1 block font-semibold text-indigo-700 hover:text-indigo-900">{{ $workOrder->asset->name }}</a>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500">Assigned Staff</p>
                        <p class="mt-1 font-semibold text-[#14213d]">{{ $workOrder->assignee->name }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500">Maintenance Date</p>
                        <p class="mt-1 font-semibold text-[#14213d]">{{ $workOrder->scheduled_for?->format('M j, Y') ?? 'Not scheduled' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500">Asset state before work</p>
                        <p class="mt-1 font-semibold capitalize text-[#14213d]">{{ str_replace('_', ' ', $workOrder->previous_asset_status) }} · {{ $workOrder->previous_asset_condition }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500">Current asset state</p>
                        <p class="mt-1 font-semibold capitalize text-[#14213d]">{{ str_replace('_', ' ', $workOrder->asset->status) }} · {{ $workOrder->asset->condition }}</p>
                    </div>
                </div>
                <div class="border-t border-slate-100 pt-5">
                    <h3 class="font-semibold text-[#14213d]">Work instructions</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $workOrder->work_description }}</p>
                </div>
                @if ($workOrder->work_notes)
                    <div class="border-t border-slate-100 pt-5">
                        <h3 class="font-semibold text-[#14213d]">Completed work</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $workOrder->work_notes }}</p>
                        @if ($workOrder->resulting_condition)
                            <p class="mt-2 text-sm font-medium capitalize text-slate-700">Recorded asset condition: {{ $workOrder->resulting_condition }}</p>
                        @endif
                    </div>
                @endif
            </article>

            <div class="space-y-5">
                @can('manage-assets')
                    @if (in_array($workOrder->status, ['open', 'in_progress'], true))
                        <form method="POST" action="{{ route('maintenance-work-orders.update', $workOrder) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            @csrf
                            @method('PATCH')
                            <h3 class="font-semibold text-[#14213d]">Update repair status</h3>
                            @if ($workOrder->status === 'open')
                                <button name="status" value="in_progress" class="min-h-10 w-full rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Start work</button>
                                <button name="status" value="cancelled" class="min-h-10 w-full rounded-lg border border-rose-200 px-4 text-sm font-semibold text-rose-700 hover:bg-rose-50">Cancel work order</button>
                            @else
                                <input type="hidden" name="status" value="completed">
                                <div class="space-y-2">
                                    <label for="resulting_condition" class="block text-sm font-medium text-slate-700">Asset condition after repair</label>
                                    <select id="resulting_condition" name="resulting_condition" required class="min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">
                                        @foreach (['excellent', 'good', 'fair', 'damaged'] as $condition)
                                            <option value="{{ $condition }}" @selected(old('resulting_condition', $workOrder->asset->condition) === $condition)>{{ ucfirst($condition) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="space-y-2">
                                    <label for="work_notes" class="block text-sm font-medium text-slate-700">Completed work notes</label>
                                    <textarea id="work_notes" name="work_notes" rows="4" required maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('work_notes') }}</textarea>
                                </div>
                                <button type="submit" class="min-h-10 w-full rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">Record completed work</button>
                            @endif
                        </form>
                    @endif
                @endcan

                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-[#14213d]">Work order history</h3>
                    <div class="mt-4 space-y-4">
                        @foreach ($workOrder->events as $event)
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
