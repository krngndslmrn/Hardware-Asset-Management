@extends('layouts.app')

@section('page-title', $title)

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('reports.index', $filters) }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Reports</a>
            <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-indigo-600">Filtered results · {{ number_format($rows->total()) }} records</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">{{ $title }}</h2>
                </div>
                @can('export-reports')
                    <div class="flex flex-wrap gap-2">
                        @foreach (['pdf' => 'Export PDF', 'xlsx' => 'Export Excel', 'csv' => 'Export CSV'] as $format => $label)
                            <a href="{{ route('reports.export', ['type' => $type, 'format' => $format] + $filters) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ $label }}</a>
                        @endforeach
                    </div>
                @endcan
            </div>
        </div>

        <form method="GET" action="{{ route('reports.show', ['type' => $type]) }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
            <div class="space-y-2">
                <label for="start_date" class="block text-sm font-medium text-slate-700">From</label>
                <input id="start_date" name="start_date" type="date" value="{{ $filters['start_date'] ?? '' }}" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
            </div>
            <div class="space-y-2">
                <label for="end_date" class="block text-sm font-medium text-slate-700">To</label>
                <input id="end_date" name="end_date" type="date" value="{{ $filters['end_date'] ?? '' }}" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
            </div>
            <button type="submit" class="min-h-10 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Apply dates</button>
            <a href="{{ route('reports.show', ['type' => $type]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Clear</a>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            @foreach ($headers as $header)
                                <th class="px-4 py-3">{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rows as $row)
                            <tr>
                                @foreach ($row as $value)
                                    <td class="max-w-72 px-4 py-3 text-slate-700">{{ $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : ($value ?? '—') }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($headers) }}" class="px-4 py-12 text-center text-slate-500">No records match these dates.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($rows->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $rows->links() }}</div>
            @endif
        </div>
    </div>
@endsection
