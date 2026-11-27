<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaintenanceRequestController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,ongoing,completed,rejected,cancelled'],
        ]);
        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? '';

        return view('maintenance-requests.index', [
            'maintenanceRequests' => MaintenanceRequest::query()
                ->with([
                    'asset:id,name,serial_number',
                    'requester:id,name',
                    'workOrder:id,maintenance_request_id,assigned_to,status,scheduled_for',
                    'workOrder.assignee:id,name',
                ])
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhere('issue_description', 'like', "%{$search}%")
                            ->orWhereHas('asset', fn (Builder $assets) => $assets
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('serial_number', 'like', "%{$search}%"));
                    });
                })
                ->when($status === 'pending', fn (Builder $query) => $query->whereIn('status', ['submitted', 'approved']))
                ->when($status === 'ongoing', fn (Builder $query) => $query->where('status', 'in_progress'))
                ->when(in_array($status, ['completed', 'rejected', 'cancelled'], true), fn (Builder $query) => $query->where('status', $status))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'search' => $search,
            'status' => $status,
            'statusCounts' => [
                'pending' => MaintenanceRequest::query()->whereIn('status', ['submitted', 'approved'])->count(),
                'ongoing' => MaintenanceRequest::query()->where('status', 'in_progress')->count(),
                'completed' => MaintenanceRequest::query()->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('maintenance-requests.create', [
            'assets' => Asset::query()
                ->where('status', '<>', 'retired')
                ->orderBy('name')
                ->get(['id', 'name', 'serial_number', 'status', 'condition']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'title' => ['required', 'string', 'max:160'],
            'issue_description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
        ]);

        $maintenanceRequest = DB::transaction(function () use ($request, $validated): MaintenanceRequest {
            $asset = Asset::query()->lockForUpdate()->findOrFail($validated['asset_id']);

            if ($asset->status === 'retired') {
                throw ValidationException::withMessages([
                    'asset_id' => 'A retired asset cannot receive a maintenance request.',
                ]);
            }

            $maintenanceRequest = MaintenanceRequest::query()->create([
                ...$validated,
                'requested_by' => $request->user()->id,
                'status' => 'submitted',
            ]);
            $maintenanceRequest->events()->create([
                'performed_by' => $request->user()->id,
                'event' => 'submitted',
                'status' => 'submitted',
                'notes' => $validated['issue_description'],
            ]);

            return $maintenanceRequest;
        });

        return redirect()
            ->route('maintenance-requests.show', $maintenanceRequest)
            ->with('status', 'Service request submitted for review.');
    }

    public function show(MaintenanceRequest $maintenanceRequest): View
    {
        $maintenanceRequest->load([
            'asset',
            'requester:id,name',
            'reviewer:id,name',
            'workOrder.asset',
            'workOrder.assignee:id,name',
            'workOrder.creator:id,name',
            'events' => fn (HasMany $events) => $events->with(['performedBy:id,name', 'workOrder'])->latest(),
        ]);

        return view('maintenance-requests.show', [
            'maintenanceRequest' => $maintenanceRequest,
            'assignableUsers' => auth()->user()->can('manage-assets')
                ? User::query()->where('role', UserRole::Staff->value)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function review(Request $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $maintenanceRequest, $validated): void {
            $maintenanceRequest = MaintenanceRequest::query()
                ->lockForUpdate()
                ->findOrFail($maintenanceRequest->id);

            if ((int) $maintenanceRequest->requested_by === (int) $request->user()->id) {
                throw ValidationException::withMessages([
                    'decision' => 'You cannot review your own service request.',
                ]);
            }

            if ($maintenanceRequest->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'decision' => 'Only submitted service requests can be reviewed.',
                ]);
            }

            $maintenanceRequest->update([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? null,
            ]);
            $maintenanceRequest->events()->create([
                'performed_by' => $request->user()->id,
                'event' => $validated['decision'],
                'previous_status' => 'submitted',
                'status' => $validated['decision'],
                'notes' => $validated['review_notes'] ?? null,
            ]);
        });

        return back()->with('status', 'Service request '.$validated['decision'].'.');
    }

    public function createWorkOrder(Request $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Staff->value),
            ],
            'scheduled_for' => ['required', 'date_format:Y-m-d'],
            'work_description' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $maintenanceRequest, $validated): void {
            $maintenanceRequest = MaintenanceRequest::query()
                ->lockForUpdate()
                ->findOrFail($maintenanceRequest->id);

            if ($maintenanceRequest->status !== 'approved' || $maintenanceRequest->workOrder()->exists()) {
                throw ValidationException::withMessages([
                    'assigned_to' => 'A work order can only be created once for an approved service request.',
                ]);
            }

            $asset = Asset::query()->lockForUpdate()->findOrFail($maintenanceRequest->asset_id);

            if ($asset->status === 'retired') {
                throw ValidationException::withMessages([
                    'assigned_to' => 'A retired asset cannot be placed into a maintenance work order.',
                ]);
            }

            if (MaintenanceRequest::query()
                ->where('asset_id', $asset->id)
                ->whereIn('status', ['in_progress'])
                ->where('id', '<>', $maintenanceRequest->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'assigned_to' => 'This asset already has an active maintenance work order.',
                ]);
            }

            $previousStatus = $asset->status;
            $previousCondition = $asset->condition;
            $workOrder = $maintenanceRequest->workOrder()->create([
                'asset_id' => $asset->id,
                'assigned_to' => $validated['assigned_to'],
                'scheduled_for' => $validated['scheduled_for'],
                'created_by' => $request->user()->id,
                'status' => 'open',
                'previous_asset_status' => $previousStatus,
                'previous_asset_condition' => $previousCondition,
                'work_description' => $validated['work_description'],
            ]);

            if ($previousStatus !== 'maintenance') {
                $asset->update(['status' => 'maintenance']);
                $asset->assignmentHistories()->create([
                    'event' => 'maintenance_started',
                    'previous_status' => $previousStatus,
                    'previous_assigned_to' => $asset->assigned_to,
                    'previous_department' => $asset->department,
                    'previous_condition' => $previousCondition,
                    'status' => 'maintenance',
                    'assigned_to' => $asset->assigned_to,
                    'department' => $asset->department,
                    'condition' => $previousCondition,
                    'assignment_date' => $asset->assignment_date,
                    'performed_by' => $request->user()->id,
                ]);
            }

            $maintenanceRequest->update(['status' => 'in_progress']);
            $maintenanceRequest->events()->create([
                'maintenance_work_order_id' => $workOrder->id,
                'performed_by' => $request->user()->id,
                'event' => 'work_order_created',
                'previous_status' => 'approved',
                'status' => 'in_progress',
                'notes' => $validated['work_description'],
            ]);
        }, attempts: 3);

        return back()->with('status', 'Maintenance work order created and assigned.');
    }
}
