<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Delivery extends Model
{
    /** Which status can follow which. "assigned" is set by assign(), "received" by confirm(). */
    public const TRANSITIONS = [
        'pending' => ['cancelled'],
        'assigned' => ['picked_up', 'cancelled'],
        'picked_up' => ['in_transit', 'failed'],
        'in_transit' => ['out_for_delivery', 'delivered', 'failed'],
        'out_for_delivery' => ['delivered', 'failed'],
        'delivered' => [],
        'failed' => ['pending'],
        'received' => [],
        'cancelled' => [],
    ];

    public const ACTIVE_STATUSES = ['assigned', 'picked_up', 'in_transit', 'out_for_delivery'];

    protected $guarded = ['id'];

    protected $casts = [
        'quantity' => 'integer',
        'weight_kg' => 'decimal:2',
        'scheduled_date' => 'date:Y-m-d',
        'delivered_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function nextStatuses(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    public function canAssign(): bool
    {
        return in_array($this->status, ['pending', 'assigned'], true);
    }

    public function canConfirm(): bool
    {
        return in_array($this->status, ['out_for_delivery', 'delivered'], true);
    }

    public function logEvent(string $status, ?string $note = null): void
    {
        $this->events()->create(['status' => $status, 'note' => $note]);
    }

    public static function newTrackingCode(): string
    {
        do {
            $code = 'TRK-' . Str::upper(Str::random(8));
        } while (static::where('tracking_code', $code)->exists());

        return $code;
    }

    /** Flat array shape the React app expects (driver_* fields next to the delivery columns). */
    public function toApi(bool $detail = false): array
    {
        $this->loadMissing('driver');
        $data = $this->attributesToArray();
        $data['driver_name'] = $this->driver?->name;

        if ($detail) {
            $data += [
                'driver_phone' => $this->driver?->phone,
                'driver_vehicle' => $this->driver?->vehicle,
                'driver_plate' => $this->driver?->plate,
                'next_statuses' => $this->nextStatuses(),
                'can_assign' => $this->canAssign(),
                'can_confirm' => $this->canConfirm(),
                'events' => $this->events()->get(),
            ];
        }

        return $data;
    }
}
