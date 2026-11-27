<?php

namespace App\Models;

use Database\Factories\PurchaseRequestEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequestEvent extends Model
{
    /** @use HasFactory<PurchaseRequestEventFactory> */
    use HasFactory;

    protected $fillable = [
        'purchase_request_id',
        'performed_by',
        'event',
        'previous_status',
        'status',
        'notes',
    ];

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
