<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackController extends Controller
{
    /** GET /api/track?code=TRK-XXXXXXXX  (public) */
    public function __invoke(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->query('code', '')));
        if ($code === '') {
            return response()->json(['error' => 'Enter a tracking code.'], 400);
        }

        $delivery = Delivery::where('tracking_code', $code)->first();
        if (! $delivery) {
            return response()->json(['error' => 'No delivery found for that code.'], 404);
        }

        return response()->json([
            ...$delivery->only([
                'tracking_code', 'status', 'item_description', 'recipient_name',
                'created_at', 'delivered_at', 'received_at',
            ]),
            'events' => $delivery->events()->get(['status', 'note', 'created_at']),
        ]);
    }
}
