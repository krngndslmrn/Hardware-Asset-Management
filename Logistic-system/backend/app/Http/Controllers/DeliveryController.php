<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\Driver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DeliveryController extends Controller
{
    private const EDITABLE = [
        'item_description', 'quantity', 'weight_kg', 'priority',
        'sender_name', 'sender_phone', 'pickup_address',
        'recipient_name', 'recipient_phone', 'delivery_address',
        'scheduled_date', 'notes',
    ];

    private const REQUIRED = [
        'item_description', 'pickup_address', 'recipient_name',
        'delivery_address', 'quantity', 'priority',
    ];

    private const RULES = [
        'item_description' => 'string',
        'quantity' => 'integer|min:1',
        'weight_kg' => 'numeric|min:0',
        'priority' => 'string|max:50',
        'sender_name' => 'string|max:255',
        'sender_phone' => 'string|max:255',
        'pickup_address' => 'string',
        'recipient_name' => 'string|max:255',
        'recipient_phone' => 'string|max:255',
        'delivery_address' => 'string',
        'scheduled_date' => 'date',
        'notes' => 'string',
    ];

    /** GET /api/deliveries */
    public function index(): JsonResponse
    {
        $rows = Delivery::with('driver')->latest()->latest('id')->limit(500)->get();

        return response()->json($rows->map(fn (Delivery $d) => $d->toApi()));
    }

    /** POST /api/deliveries */
    public function store(Request $request): JsonResponse
    {
        $required = ['item_description', 'pickup_address', 'recipient_name', 'delivery_address'];
        $rules = [];
        $messages = [];
        foreach (self::RULES as $field => $rule) {
            $rules[$field] = in_array($field, $required, true)
                ? "required|$rule"
                : "nullable|$rule";
            $messages["$field.required"] = '"' . str_replace('_', ' ', $field) . '" is required.';
        }

        $data = Validator::make($request->all(), $rules, $messages)->validate();

        $delivery = Delivery::create([
            ...$data,
            'tracking_code' => Delivery::newTrackingCode(),
            'quantity' => $data['quantity'] ?? 1,
            'priority' => $data['priority'] ?? 'normal',
        ]);
        $delivery->logEvent('pending', 'Delivery request created');

        return response()->json($delivery->fresh(), 201);
    }

    /** GET /api/deliveries/{id} */
    public function show(Delivery $delivery): JsonResponse
    {
        return response()->json($delivery->toApi(detail: true));
    }

    /** PATCH /api/deliveries/{id} — record / update details */
    public function update(Request $request, Delivery $delivery): JsonResponse
    {
        $rules = array_map(fn ($r) => "sometimes|nullable|$r", self::RULES);
        $input = Validator::make($request->all(), $rules)->validate();

        $changes = [];
        foreach (self::EDITABLE as $field) {
            if (! array_key_exists($field, $input)) {
                continue;
            }
            // Blank values are ignored for required fields, cleared (null) for optional ones.
            if ($input[$field] === null && in_array($field, self::REQUIRED, true)) {
                continue;
            }
            $changes[$field] = $input[$field];
        }

        if (! $changes) {
            return response()->json(['error' => 'Nothing to update.'], 400);
        }

        $delivery->update($changes);
        $delivery->logEvent($delivery->status, 'Delivery details updated');

        return response()->json($delivery->fresh()->toApi(detail: true));
    }

    /** POST /api/deliveries/{id}/assign  { driver_id } */
    public function assign(Request $request, Delivery $delivery): JsonResponse
    {
        $driverId = (int) $request->input('driver_id');
        if (! $driverId) {
            return $this->fail('Choose a driver.');
        }
        if (! $delivery->canAssign()) {
            return $this->fail("A {$delivery->status} delivery can't be assigned.");
        }
        $driver = Driver::find($driverId);
        if (! $driver) {
            return $this->fail('Driver not found.', 404);
        }

        DB::transaction(function () use ($delivery, $driver) {
            $delivery->update(['driver_id' => $driver->id, 'status' => 'assigned']);
            $delivery->logEvent('assigned', "Assigned to {$driver->name}");
        });

        return response()->json($delivery->fresh());
    }

    /** POST /api/deliveries/{id}/status  { status, note } */
    public function status(Request $request, Delivery $delivery): JsonResponse
    {
        $status = $request->input('status');
        if (! $status) {
            return $this->fail('Status is required.');
        }
        if (! in_array($status, $delivery->nextStatuses(), true)) {
            return $this->fail("Can't move from \"{$delivery->status}\" to \"{$status}\".");
        }

        DB::transaction(function () use ($delivery, $status, $request) {
            $changes = ['status' => $status];
            if ($status === 'delivered') {
                $changes['delivered_at'] = now();
            }
            if ($status === 'pending') {
                $changes['driver_id'] = null;
            }
            $delivery->update($changes);
            $delivery->logEvent($status, $request->input('note'));
        });

        return response()->json($delivery->fresh());
    }

    /** POST /api/deliveries/{id}/confirm  { received_by, receipt_notes } */
    public function confirm(Request $request, Delivery $delivery): JsonResponse
    {
        $receivedBy = trim((string) $request->input('received_by'));
        if ($receivedBy === '') {
            return $this->fail('Enter the name of the person who received the items.');
        }
        if (! $delivery->canConfirm()) {
            return $this->fail('Receipt can only be confirmed once the item is out for delivery or delivered.');
        }

        DB::transaction(function () use ($delivery, $receivedBy, $request) {
            $delivery->update([
                'status' => 'received',
                'received_by' => $receivedBy,
                'receipt_notes' => $request->input('receipt_notes'),
                'received_at' => now(),
                'delivered_at' => $delivery->delivered_at ?? now(),
            ]);
            $delivery->logEvent('received', "Received by {$receivedBy}");
        });

        return response()->json($delivery->fresh());
    }

    private function fail(string $message, int $code = 400): JsonResponse
    {
        return response()->json(['error' => $message], $code);
    }
}
