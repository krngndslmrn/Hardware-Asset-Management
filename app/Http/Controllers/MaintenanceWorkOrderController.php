<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\MaintenanceWorkOrder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaintenanceWorkOrderController extends Controller
{
    public function show(MaintenanceWorkOrder $maintenanceWorkOrder): View
    {
        $maintenanceWorkOrder->load([
            'maintenanceRequest.asset',
            'maintenanceRequest.requester:id,name',
            'asset',
            'assignee:id,name',
            'creator:id,name',
            'events' => fn (HasMany $events) => $events->with('performedBy:id,name')->latest(),
        ]);

        return view('maintenance-work-orders.show', [
            'workOrder' => $maintenanceWorkOrder,
        ]);
    }

    public function update(Request $request, MaintenanceWorkOrder $maintenanceWorkOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:in_progress,completed,cancelled'],
            'work_notes' => [
                Rule::requiredIf($request->input('status') === 'completed'),
                'nullable',
                'string',
                'max:5000',
            ],
            'resulting_condition' => [
                Rule::requiredIf($request->input('status') === 'completed'),
                'nullable',
                'in:excellent,good,fair,damaged',
            ],
        ]);

        DB::transaction(function () use ($request, $maintenanceWorkOrder, $validated): void {
            $workOrder = MaintenanceWorkOrder::query()
                ->lockForUpdate()
                ->with('maintenanceRequest')
                ->findOrFail($maintenanceWorkOrder->id);
            $allowedTransitions = [
                'open' => ['in_progress', 'cancelled'],
                'in_progress' => ['completed'],
            ];

            if (! in_array($validated['status'], $allowedTransitions[$workOrder->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This work order cannot move to the selected status.',
                ]);
            }

            $previousStatus = $workOrder->status;
            $attributes = ['status' => $validated['status']];
            $requestStatus = 'in_progress';
            $asset = Asset::query()->lockForUpdate()->findOrFail($workOrder->asset_id);

            if ($validated['status'] === 'in_progress') {
                $attributes['started_at'] = now();
            } elseif ($validated['status'] === 'completed') {
                $previousAssetStatus = $asset->status;
                $previousAssetCondition = $asset->condition;
                $previousAssignedTo = $asset->assigned_to;
                $previousDepartment = $asset->department;
                $previousAssignmentDate = $asset->assignment_date;
                $assetStatus = $validated['resulting_condition'] === 'damaged'
                    ? 'maintenance'
                    : $workOrder->previous_asset_status;
                $clearAssignment = $workOrder->previous_asset_status === 'assigned'
                    && $validated['resulting_condition'] === 'damaged';
                $assetAttributes = [
                    'condition' => $validated['resulting_condition'],
                    'status' => $assetStatus,
                ];

                if ($clearAssignment) {
                    $assetAttributes += [
                        'assigned_to' => null,
                        'department' => null,
                        'assignment_date' => null,
                    ];
                }

                if ($asset->status === 'retired') {
                    throw ValidationException::withMessages([
                        'status' => 'A retired asset cannot be changed by a maintenance work order.',
                    ]);
                }

                $asset->update($assetAttributes);
                $asset->assignmentHistories()->create([
                    'event' => 'maintenance_completed',
                    'previous_status' => $previousAssetStatus,
                    'previous_assigned_to' => $previousAssignedTo,
                    'previous_department' => $previousDepartment,
                    'previous_condition' => $previousAssetCondition,
                    'status' => $assetStatus,
                    'assigned_to' => $clearAssignment ? null : $asset->assigned_to,
                    'department' => $clearAssignment ? null : $asset->department,
                    'condition' => $validated['resulting_condition'],
                    'assignment_date' => $clearAssignment ? null : $previousAssignmentDate,
                    'performed_by' => $request->user()->id,
                ]);

                $attributes['work_notes'] = $validated['work_notes'];
                $attributes['resulting_condition'] = $validated['resulting_condition'];
                $attributes['completed_at'] = now();
                $requestStatus = 'completed';
            } else {
                $previousAssetStatus = $asset->status;
                $previousAssetCondition = $asset->condition;
                $asset->update([
                    'status' => $workOrder->previous_asset_status,
                    'condition' => $workOrder->previous_asset_condition,
                ]);
                $asset->assignmentHistories()->create([
                    'event' => 'maintenance_cancelled',
                    'previous_status' => $previousAssetStatus,
                    'previous_assigned_to' => $asset->assigned_to,
                    'previous_department' => $asset->department,
                    'previous_condition' => $previousAssetCondition,
                    'status' => $workOrder->previous_asset_status,
                    'assigned_to' => $asset->assigned_to,
                    'department' => $asset->department,
                    'condition' => $workOrder->previous_asset_condition,
                    'assignment_date' => $asset->assignment_date,
                    'performed_by' => $request->user()->id,
                ]);

                $attributes['work_notes'] = $validated['work_notes'] ?? $workOrder->work_notes;
                $requestStatus = 'cancelled';
            }

            $workOrder->update($attributes);
            $workOrder->maintenanceRequest->update(['status' => $requestStatus]);
            $workOrder->maintenanceRequest->events()->create([
                'maintenance_work_order_id' => $workOrder->id,
                'performed_by' => $request->user()->id,
                'event' => match ($validated['status']) {
                    'in_progress' => 'work_started',
                    'completed' => 'work_completed',
                    'cancelled' => 'work_order_cancelled',
                },
                'previous_status' => $previousStatus,
                'status' => $validated['status'],
                'notes' => $validated['work_notes'] ?? null,
            ]);
        }, attempts: 3);

        return back()->with('status', 'Maintenance work order updated.');
    }
}
