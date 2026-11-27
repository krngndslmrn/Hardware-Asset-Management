<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceWorkOrder;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('staff.index', [
            'users' => User::query()->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('staff.form', [
            'staff' => new User,
            'roles' => UserRole::cases(),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        User::query()->create($validated);

        return redirect()->route('staff.index')->with('success', 'Staff account created successfully.');
    }

    public function edit(User $staff): View
    {
        return view('staff.form', [
            'staff' => $staff,
            'roles' => UserRole::cases(),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        if ($staff->is(auth()->user()) && $validated['role'] !== UserRole::Admin->value) {
            return redirect()->route('staff.edit', $staff)
                ->withErrors(['role' => 'You cannot remove your own administrator access.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        if ($validated['password'] === null) {
            unset($validated['password']);
        }

        $staff->update($validated);

        return redirect()->route('staff.index')->with('success', 'Staff account updated successfully.');
    }

    public function destroy(User $staff): RedirectResponse
    {
        if ($staff->is(auth()->user())) {
            return redirect()->route('staff.index')
                ->withErrors(['staff' => 'You cannot delete your own account.']);
        }

        if (MaintenanceWorkOrder::query()->where('assigned_to', $staff->id)->exists()) {
            return redirect()->route('staff.index')
                ->withErrors(['staff' => 'Reassign this user’s maintenance work orders before deleting the account.']);
        }

        $staff->delete();

        return redirect()->route('staff.index')->with('success', 'Staff account deleted successfully.');
    }
}
