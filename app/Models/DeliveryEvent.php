<?php

namespace App\Models;

use Database\Factories\DeliveryEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryEvent extends Model
{
    /** @use HasFactory<DeliveryEventFactory> */
    use HasFactory;

    protected $fillable = [
        'delivery_id',
        'performed_by',
        'event',
        'previous_status',
        'status',
        'notes',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
