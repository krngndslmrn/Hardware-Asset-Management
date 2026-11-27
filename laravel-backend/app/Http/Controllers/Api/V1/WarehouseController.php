<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Traits\AppResponses;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    use AppResponses;

    public function index()
    {
        return $this->success('Warehouses retrieved', Warehouse::withCount('inventoryItems')->orderBy('name')->paginate(15));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255', 'unique:warehouses,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
        ]);

        return $this->success('Warehouse created', Warehouse::create($validated), 201);
    }

    public function show(Warehouse $warehouse)
    {
        return $this->success('Warehouse retrieved', $warehouse->loadCount('inventoryItems'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('warehouses', 'code')->ignore($warehouse->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'address' => ['sometimes', 'nullable', 'string'],
        ]);

        $warehouse->update($validated);

        return $this->success('Warehouse updated', $warehouse->refresh());
    }

    public function destroy(Warehouse $warehouse)
    {
        if ($warehouse->inventoryItems()->exists()) {
            return $this->error('Warehouse cannot be deleted while it contains inventory items', null, 409);
        }

        $warehouse->delete();

        return $this->success('Warehouse deleted');
    }
}
