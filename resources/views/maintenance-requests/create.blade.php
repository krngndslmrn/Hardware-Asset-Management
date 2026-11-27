@extends('layouts.app')

@section('page-title', 'Create Maintenance Request')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('maintenance-requests.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Operations & maintenance</a>
            <h2 class="mt-3 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">Create Maintenance Request</h2>
            <p class="mt-2 text-sm text-slate-500">Choose the equipment and describe the problem. After approval, a staff member will be assigned and a maintenance date scheduled.</p>
        </div>
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('maintenance-requests.store') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            <div class="space-y-2">
                <label for="asset_id" class="block text-sm font-semibold text-slate-700">Equipment Name</label>
                <select id="asset_id" name="asset_id" required class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">
                    <option value="">Select an asset</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>{{ $asset->name }}{{ $asset->serial_number ? ' · '.$asset->serial_number : '' }} ({{ str_replace('_', ' ', $asset->status) }} · {{ $asset->condition }})</option>
                    @endforeach
                </select>
                @if ($assets->isEmpty())
                    <p class="text-sm text-amber-700">No active assets are available for maintenance requests.</p>
                @endif
            </div>
            <div class="space-y-2">
                <label for="title" class="block text-sm font-semibold text-slate-700">Problem / Description</label>
                <input id="title" name="title" value="{{ old('title') }}" required maxlength="160" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-2">
                    <label for="priority" class="block text-sm font-semibold text-slate-700">Priority</label>
                    <select id="priority" name="priority" required class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        @foreach (['low', 'normal', 'high', 'urgent'] as $priority)
                            <option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="space-y-2">
                <label for="issue_description" class="block text-sm font-semibold text-slate-700">Additional Details</label>
                <textarea id="issue_description" name="issue_description" rows="5" required maxlength="10000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('issue_description') }}</textarea>
            </div>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('maintenance-requests.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Create Maintenance Request</button>
            </div>
        </form>
    </div>
@endsection
