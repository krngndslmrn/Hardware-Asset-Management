<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\Driver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    /** GET /api/drivers */
    public function index(): JsonResponse
    {
        $drivers = Driver::query()
            ->withCount(['deliveries as active_deliveries' => fn ($q) => $q->whereIn('status', Delivery::ACTIVE_STATUSES)])
            ->orderBy('name')
            ->get();

        return response()->json($drivers);
    }

    /** POST /api/drivers */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'vehicle' => 'nullable|string|max:255',
            'plate' => 'nullable|string|max:255',
        ], ['name.required' => 'Driver name is required.']);

        return response()->json(Driver::create($data)->fresh(), 201);
    }
}
