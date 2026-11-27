<?php

namespace App\Models;

use Database\Factories\DeliveryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    /** @use HasFactory<DeliveryFactory> */
    use HasFactory;

    public const ACTIVE_STATUSES = ['assigned', 'in_transit', 'delivered'];

    protected $fillable = [
        'request_number',
        'recipient_name',
        'destination',
        'delivery_details',
        'status',
        'requested_by',
        'assigned_to',
        'carrier',
        'tracking_number',
        'assigned_at',
        'dispatched_at',
        'delivered_at',
        'received_at',
        'receipt_confirmed_by',
        'receipt_notes',
        'warehouse_id',
        'dispatched_by',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function receiptConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receipt_confirmed_by');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class);
    }
}
