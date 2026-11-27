<?php

namespace App\Models;

use Database\Factories\MaintenanceEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceEvent extends Model
{
    /** @use HasFactory<MaintenanceEventFactory> */
    use HasFactory;

    protected $fillable = [
        'maintenance_request_id',
        'maintenance_work_order_id',
        'performed_by',
        'event',
        'previous_status',
        'status',
        'notes',
    ];

    public function maintenanceRequest(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(MaintenanceWorkOrder::class, 'maintenance_work_order_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
