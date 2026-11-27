<article class="px-5 py-5 sm:px-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-[#14213d]">{{ match ($history->event) {
                'registered' => 'Asset registered',
                'assigned' => 'Asset assigned',
                'returned' => 'Asset returned',
                'condition_updated' => 'Condition updated',
                'status_updated' => 'Availability updated',
                'maintenance_started' => 'Maintenance started',
                'maintenance_completed' => 'Maintenance completed',
                'maintenance_cancelled' => 'Maintenance work order cancelled',
                default => 'Assignment details updated',
            } }}</p>
            <time datetime="{{ $history->created_at->toAtomString() }}" class="mt-1 block text-xs text-slate-500">{{ $history->created_at->format('M j, Y g:i A') }}</time>
        </div>
        <span class="inline-flex w-fit rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $history->performedBy?->name ?? 'System / legacy record' }}</span>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        @if ($history->previous_status !== null)
            <div class="rounded-lg bg-slate-50 p-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Previous state</p>
                <p class="mt-2 text-sm text-slate-700">{{ $history->previous_assigned_to ?: 'Unassigned' }} <span class="text-slate-400">·</span> {{ $history->previous_department ?: 'No department' }}</p>
                <p class="mt-1 text-xs capitalize text-slate-500">Status: {{ $history->previous_status }}</p>
                @if ($history->previous_condition)
                    <p class="mt-1 text-xs capitalize text-slate-500">Condition: {{ $history->previous_condition }}</p>
                @endif
            </div>
        @endif

        <div class="rounded-lg border border-indigo-100 bg-indigo-50/50 p-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ $history->previous_status === null ? 'Recorded state' : 'New state' }}</p>
            @if (in_array($history->event, ['assigned', 'returned', 'assignment_updated'], true) || $history->assigned_to || $history->department)
                <p class="mt-2 text-sm text-slate-800">{{ $history->assigned_to ?: 'Unassigned' }} <span class="text-slate-400">·</span> {{ $history->department ?: 'No department' }}</p>
            @endif
            <p class="mt-1 text-xs capitalize text-slate-600">Status: {{ $history->status }}</p>
            @if ($history->condition)
                <p class="mt-1 text-xs capitalize text-slate-600">Condition: {{ $history->condition }}</p>
            @endif
            @if ($history->assignment_date)
                <p class="mt-1 text-xs text-slate-600">Assignment date: {{ $history->assignment_date->format('M j, Y') }}</p>
            @endif
            @if ($history->returned_at)
                <p class="mt-1 text-xs text-slate-600">Returned: {{ $history->returned_at->format('M j, Y g:i A') }}</p>
            @endif
        </div>
    </div>
</article>
