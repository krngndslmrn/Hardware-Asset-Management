<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $assetTypes = Asset::query()
            ->whereNotNull('asset_type')
            ->where('asset_type', '<>', '')
            ->distinct()
            ->orderBy('asset_type')
            ->pluck('asset_type');
        $departments = Asset::query()
            ->whereNotNull('department')
            ->whereRaw("TRIM(department) <> ''")
            ->distinct()
            ->orderBy('department')
            ->pluck('department');
        $departmentFilterValues = $departments
            ->mapWithKeys(fn (string $department): array => ['department:'.base64_encode($department) => $department])
            ->all();
        $departmentFilterOptions = ['__unassigned__' => 'Unassigned'] + $departmentFilterValues;

        $filters = array_merge([
            'search' => '',
            'asset_type' => '',
            'condition' => '',
            'status' => '',
            'department' => '',
            'sort' => 'name_asc',
        ], $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'asset_type' => ['nullable', 'string', 'max:100', Rule::in($assetTypes->all())],
            'condition' => ['nullable', Rule::in(['excellent', 'good', 'fair', 'damaged'])],
            'status' => ['nullable', Rule::in(['available', 'assigned', 'maintenance', 'retired', 'unavailable'])],
            'department' => ['nullable', Rule::in(array_keys($departmentFilterOptions))],
            'sort' => ['nullable', Rule::in(['name_asc', 'name_desc', 'newest', 'oldest', 'status_asc', 'status_desc'])],
        ]));
        $filters['search'] = trim((string) $filters['search']);
        $filters['asset_type'] = (string) $filters['asset_type'];
        $filters['condition'] = (string) $filters['condition'];
        $filters['status'] = (string) $filters['status'];
        $filters['department'] = (string) $filters['department'];
        $filters['sort'] = (string) ($filters['sort'] ?: 'name_asc');

        $assetsQuery = Asset::query();

        if ($filters['search'] !== '') {
            preg_match('/^(?:HA-)?(\d+)$/i', $filters['search'], $assetIdMatches);
            $assetId = isset($assetIdMatches[1]) ? (int) $assetIdMatches[1] : null;

            $assetsQuery->where(function (Builder $query) use ($filters, $assetId) {
                $query->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('serial_number', 'like', "%{$filters['search']}%")
                    ->orWhere('asset_type', 'like', "%{$filters['search']}%")
                    ->orWhere('model', 'like', "%{$filters['search']}%")
                    ->orWhere('manufacturer', 'like', "%{$filters['search']}%")
                    ->orWhere('assigned_to', 'like', "%{$filters['search']}%")
                    ->orWhere('department', 'like', "%{$filters['search']}%")
                    ->orWhere('location', 'like', "%{$filters['search']}%");

                if ($assetId !== null) {
                    $query->orWhere('id', $assetId);
                }
            });
        }

        if ($filters['asset_type'] !== '') {
            $assetsQuery->where('asset_type', $filters['asset_type']);
        }

        if ($filters['condition'] !== '') {
            $assetsQuery->where('condition', $filters['condition']);
        }

        if ($filters['status'] !== '') {
            if ($filters['status'] === 'unavailable') {
                $assetsQuery->whereIn('status', ['maintenance', 'retired']);
            } else {
                $assetsQuery->where('status', $filters['status']);
            }
        }

        if ($filters['department'] === '__unassigned__') {
            $assetsQuery->where(function (Builder $query) {
                $query->whereNull('department')
                    ->orWhereRaw("TRIM(department) = ''");
            });
        } elseif ($filters['department'] !== '') {
            $assetsQuery->where('department', $departmentFilterValues[$filters['department']]);
        }

        [$sortColumn, $sortDirection] = match ($filters['sort']) {
            'name_desc' => ['name', 'desc'],
            'newest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'status_asc' => ['status', 'asc'],
            'status_desc' => ['status', 'desc'],
            default => ['name', 'asc'],
        };

        $assets = $assetsQuery
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', $sortDirection)
            ->paginate(15)
            ->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'filters' => $filters,
            'assetTypes' => $assetTypes,
            'departmentFilterOptions' => $departmentFilterOptions,
            'hasActiveFilters' => $filters['search'] !== ''
                || $filters['asset_type'] !== ''
                || $filters['condition'] !== ''
                || $filters['status'] !== ''
                || $filters['department'] !== ''
                || $filters['sort'] !== 'name_asc',
        ]);
    }

    public function show(Asset $asset): View
    {
        return view('assets.show', [
            'asset' => $asset,
            'assignmentHistories' => $asset->assignmentHistories()
                ->whereIn('event', ['assigned', 'returned', 'assignment_updated'])
                ->with('performedBy:id,name')
                ->latest('created_at')
                ->latest('id')
                ->paginate(10, ['*'], 'assignment_history_page')
                ->withQueryString(),
            'statusHistories' => $asset->assignmentHistories()
                ->whereIn('event', ['registered', 'condition_updated', 'status_updated', 'maintenance_started', 'maintenance_completed', 'maintenance_cancelled'])
                ->with('performedBy:id,name')
                ->latest('created_at')
                ->latest('id')
                ->paginate(10, ['*'], 'status_history_page')
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('assets.form', [
            'asset' => new Asset,
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'asset_type' => ['required', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100', Rule::unique('assets', 'serial_number')],
            'model' => ['nullable', 'string', 'max:150'],
            'manufacturer' => ['nullable', 'string', 'max:150'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_value' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'purchase_value_is_estimated' => ['sometimes', 'boolean'],
            'condition' => ['required', 'in:excellent,good,fair,damaged'],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
        ], [
            'name.required' => 'Enter an asset name.',
            'asset_type.required' => 'Enter an asset type.',
            'serial_number.unique' => 'This serial number is already assigned to another asset.',
            'condition.required' => 'Choose an asset condition.',
        ]);

        $validated['status'] = $validated['condition'] === 'damaged' ? 'maintenance' : 'available';
        $validated['purchase_value_is_estimated'] = $request->boolean('purchase_value_is_estimated');

        DB::transaction(function () use ($validated): void {
            $asset = Asset::create($validated);
            $asset->assignmentHistories()->create([
                'event' => 'registered',
                'status' => $asset->status,
                'condition' => $asset->condition,
            ]);
        });

        return redirect()->route('assets.index')->with('success', 'Hardware asset added successfully.');
    }

    public function edit(Asset $asset): View
    {
        return view('assets.form', [
            'asset' => $asset,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'asset_type' => ['required', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100', Rule::unique('assets', 'serial_number')->ignore($asset)],
            'model' => ['nullable', 'string', 'max:150'],
            'manufacturer' => ['nullable', 'string', 'max:150'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_value' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'purchase_value_is_estimated' => ['sometimes', 'boolean'],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
        ], [
            'name.required' => 'Enter an asset name.',
            'asset_type.required' => 'Enter an asset type.',
            'serial_number.unique' => 'This serial number is already assigned to another asset.',
        ]);
        $validated['purchase_value_is_estimated'] = $request->boolean('purchase_value_is_estimated');

        $asset->update($validated);

        return redirect()->route('assets.index')->with('success', 'Asset information updated successfully.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        if ($asset->status === 'assigned') {
            return redirect()->route('assets.show', $asset)
                ->withErrors(['asset' => 'Return an assigned asset before deleting its record.']);
        }

        if ($asset->maintenanceRequests()->exists()) {
            return redirect()->route('assets.show', $asset)
                ->withErrors(['asset' => 'An asset with maintenance history cannot be deleted.']);
        }

        $asset->delete();

        return redirect()->route('assets.index')->with('success', 'Asset record removed successfully.');
    }
}
