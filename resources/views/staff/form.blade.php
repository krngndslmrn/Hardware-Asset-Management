@extends('layouts.app')

@section('page-title', $mode === 'edit' ? 'Edit staff account' : 'Add staff account')

@section('content')
    @php
        $fieldClass = 'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100';
    @endphp

    <div class="mx-auto max-w-3xl">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-indigo-600">Administration</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#14213d] sm:text-3xl">{{ $mode === 'edit' ? 'Edit account' : 'Add account' }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500">Set the account details and choose an access role.</p>
            </div>
            <a href="{{ route('staff.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-100">Back to accounts</a>
        </div>

        <form method="POST" action="{{ $mode === 'edit' ? route('staff.update', $staff) : route('staff.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Please correct the highlighted information.</p>
                    @foreach ($errors->all() as $error)
                        <p class="mt-1">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Name</label>
                <input id="name" name="name" value="{{ old('name', $staff->name) }}" autocomplete="name" required class="{{ $fieldClass }}">
                @error('name') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $staff->email) }}" autocomplete="email" required class="{{ $fieldClass }}">
                @error('email') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="role" class="mb-1.5 block text-sm font-medium text-slate-700">Role</label>
                <select id="role" name="role" required class="{{ $fieldClass }}">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $staff->role?->value) === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-sm text-slate-500">Staff can work across operational modules. Only Admins can manage accounts, settings, and asset deletion.</p>
                @error('role') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password{{ $mode === 'create' ? '' : ' (optional)' }}</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" @required($mode === 'create') class="{{ $fieldClass }}">
                    @error('password') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" @required($mode === 'create') class="{{ $fieldClass }}">
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('staff.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100">{{ $mode === 'edit' ? 'Save changes' : 'Create account' }}</button>
            </div>
        </form>
    </div>
@endsection
