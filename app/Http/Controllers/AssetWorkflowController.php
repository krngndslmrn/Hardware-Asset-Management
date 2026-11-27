<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\MaintenanceWorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssetWorkflowController extends Controller
{
    public function assign(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'assignment_type' => ['required', Rule::in(['employee', 'department'])],
            'assignee' => ['required', 'string', 'max:150'],
            'assignment_date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $assigned = DB::transaction(function () use ($asset, $validated): bool {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);

            if ($lockedAsset->status !== 'available' || $lockedAsset->condition === 'damaged') {
                return false;
            }

            $assignedTo = $validated['assignment_type'] === 'employee' ? $validated['assignee'] : null;
            $department = $validated['assignment_type'] === 'department' ? $validated['assignee'] : null;

            $updatedAssets = Asset::query()
                ->whereKey($lockedAsset->id)
                ->where('status', 'available')
                ->where('condition', '<>', 'damaged')
                ->update([
                    'status' => 'assigned',
                    'assigned_to' => $assignedTo,
                    'department' => $department,
                    'assignment_date' => $validated['assignment_date'],
                ]);

            if ($updatedAssets !== 1) {
                return false;
            }

            $lockedAsset->assignmentHistories()->create([
                'event' => 'assigned',
                'previous_status' => 'available',
                'previous_condition' => $lockedAsset->condition,
                'status' => 'assigned',
                'assigned_to' => $assignedTo,
                'department' => $department,
                'condition' => $lockedAsset->condition,
                'assignment_date' => $validated['assignment_date'],
                'performed_by' => auth()->id(),
            ]);

            return true;
        });

        if (! $assigned) {
            return back()
                ->withErrors(['asset' => 'Only available assets that are not damaged can be assigned.'])
                ->withInput();
        }

        return redirect()->route('assets.show', $asset)->with('success', 'Asset assigned successfully.');
    }

    public function returnAsset(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'return_status' => ['required', Rule::in(['available', 'maintenance', 'retired'])],
        ]);

        $returned = DB::transaction(function () use ($asset, $validated): bool {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);

            if ($lockedAsset->status !== 'assigned') {
                return false;
            }

            if ($lockedAsset->condition === 'damaged' && $validated['return_status'] === 'available') {
                return false;
            }

            $assignmentDate = $lockedAsset->assignment_date?->toDateString()
                ?? $lockedAsset->created_at->toDateString();
            $returnedAt = now();
            $previousAssignedTo = $lockedAsset->assigned_to;
            $previousDepartment = $lockedAsset->department;
            $condition = $lockedAsset->condition;

            $updatedAssets = Asset::query()
                ->whereKey($lockedAsset->id)
                ->where('status', 'assigned')
                ->where('condition', $condition)
                ->update([
                    'status' => $validated['return_status'],
                    'assigned_to' => null,
                    'department' => null,
                    'assignment_date' => null,
                ]);

            if ($updatedAssets !== 1) {
                return false;
            }

            $lockedAsset->assignmentHistories()->create([
                'event' => 'returned',
                'previous_status' => 'assigned',
                'previous_assigned_to' => $previousAssignedTo,
                'previous_department' => $previousDepartment,
                'previous_condition' => $condition,
                'status' => $validated['return_status'],
                'condition' => $condition,
                'assignment_date' => $assignmentDate,
                'returned_at' => $returnedAt,
                'performed_by' => auth()->id(),
            ]);

            return true;
        });

        if (! $returned) {
            return back()
                ->withErrors(['return_status' => 'Only assigned assets can be returned. Damaged assets must go to maintenance or be retired.'])
                ->withInput();
        }

        return redirect()->route('assets.show', $asset)->with('success', 'Asset returned successfully.');
    }

    public function updateConditionAndStatus(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'condition' => ['required', Rule::in(['excellent', 'good', 'fair', 'damaged'])],
            'status' => ['nullable', Rule::in(['available', 'assigned', 'maintenance', 'retired'])],
        ]);

        $updated = DB::transaction(function () use ($asset, $validated): string {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $newCondition = $validated['condition'];
            $newStatus = $validated['status'] ?? $lockedAsset->status;

            if (MaintenanceWorkOrder::query()
                ->where('asset_id', $lockedAsset->id)
                ->whereIn('status', ['open', 'in_progress'])
                ->exists()) {
                return 'invalid';
            }

            if (
                ($lockedAsset->status === 'retired' && $newStatus !== 'retired')
                || ($lockedAsset->status === 'assigned' && $newStatus !== 'assigned')
                || ($lockedAsset->status !== 'assigned' && $newStatus === 'assigned')
                || ($newCondition === 'damaged' && $newStatus === 'available')
            ) {
                return 'invalid';
            }

            if ($lockedAsset->condition === $newCondition && $lockedAsset->status === $newStatus) {
                return 'unchanged';
            }

            $previousCondition = $lockedAsset->condition;
            $previousStatus = $lockedAsset->status;

            $updatedAssets = Asset::query()
                ->whereKey($lockedAsset->id)
                ->where('condition', $lockedAsset->condition)
                ->where('status', $lockedAsset->status)
                ->update([
                    'condition' => $newCondition,
                    'status' => $newStatus,
                ]);

            if ($updatedAssets !== 1) {
                return 'invalid';
            }

            $lockedAsset->assignmentHistories()->create([
                'event' => $previousStatus !== $newStatus ? 'status_updated' : 'condition_updated',
                'previous_status' => $previousStatus,
                'previous_condition' => $previousCondition,
                'previous_assigned_to' => $lockedAsset->assigned_to,
                'previous_department' => $lockedAsset->department,
                'status' => $newStatus,
                'condition' => $newCondition,
                'assigned_to' => $lockedAsset->assigned_to,
                'department' => $lockedAsset->department,
                'performed_by' => auth()->id(),
            ]);

            return 'updated';
        });

        if ($updated === 'invalid') {
            return back()
                ->withErrors(['status' => 'That status transition is not allowed. Assigned assets must be returned first, and retired assets cannot be reactivated. Damaged assets cannot be marked available.'])
                ->withInput();
        }

        if ($updated === 'unchanged') {
            return redirect()->route('assets.show', $asset)->with('success', 'No condition or availability changes were needed.');
        }

        return redirect()->route('assets.show', $asset)->with('success', 'Asset condition and availability updated successfully.');
    }
}
