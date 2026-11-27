@extends('layouts.app')

@section('page-title', 'Reports & Monitoring Management')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="text-sm font-medium text-indigo-600">Workspace insights</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Reports &amp; Monitoring Management</h2>
            <p class="mt-2 text-sm text-slate-500">Review purchase, inventory, equipment, and maintenance activity across the system.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="GET" action="{{ route('reports.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
            <div class="space-y-2">
                <label for="start_date" class="block text-sm font-medium text-slate-700">From</label>
                <input id="start_date" name="start_date" type="date" value="{{ $filters['start_date'] ?? '' }}" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
            </div>
            <div class="space-y-2">
                <label for="end_date" class="block text-sm font-medium text-slate-700">To</label>
                <input id="end_date" name="end_date" type="date" value="{{ $filters['end_date'] ?? '' }}" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
            </div>
            <button type="submit" class="min-h-10 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Apply dates</button>
            <a href="{{ route('reports.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Clear</a>
        </form>

        <section class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($reports as $report)
                <article class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-[#14213d]">{{ $report['label'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-500">{{ $report['description'] }}</p>
                        </div>
                        <span class="shrink-0 rounded-lg bg-indigo-50 px-3 py-1.5 text-lg font-semibold text-indigo-700">{{ number_format($report['count']) }}</span>
                    </div>
                    <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <a href="{{ route('reports.show', ['type' => $report['type']] + $filters) }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">View report</a>
                        @can('export-reports')
                            <div class="flex flex-wrap gap-2">
                                @foreach (['pdf' => 'PDF', 'xlsx' => 'Excel', 'csv' => 'CSV'] as $format => $label)
                                    <a href="{{ route('reports.export', ['type' => $report['type'], 'format' => $format] + $filters) }}" class="rounded-md border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">{{ $label }}</a>
                                @endforeach
                            </div>
                        @endcan
                    </div>
                </article>
            @endforeach
        </section>
    </div>
@endsection
