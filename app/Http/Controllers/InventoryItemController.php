<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function create(): View
    {
        return view('inventory.items.form', [
            'inventoryItem' => new InventoryItem(['unit' => 'unit', 'is_active' => true]),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:100', Rule::unique('inventory_items', 'sku')],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'selling_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'selling_price_is_estimated' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['selling_price_is_estimated'] = $request->boolean('selling_price_is_estimated');

        InventoryItem::query()->create($validated);

        return redirect()->route('inventory.index')->with('success', 'Inventory item created successfully.');
    }

    public function edit(InventoryItem $inventoryItem): View
    {
        return view('inventory.items.form', [
            'inventoryItem' => $inventoryItem,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, InventoryItem $inventoryItem): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:100', Rule::unique('inventory_items', 'sku')->ignore($inventoryItem->id)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'selling_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'selling_price_is_estimated' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['selling_price_is_estimated'] = $request->boolean('selling_price_is_estimated');

        $inventoryItem->update($validated);

        return redirect()->route('inventory.index')->with('success', 'Inventory item updated successfully.');
    }
}
