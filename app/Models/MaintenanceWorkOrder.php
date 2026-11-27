<?php

namespace App\Models;

use Database\Factories\MaintenanceWorkOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceWorkOrder extends Model
{
    /** @use HasFactory<MaintenanceWorkOrderFactory> */
    use HasFactory;

    protected $fillable = [
        'maintenance_request_id',
        'asset_id',
        'assigned_to',
        'scheduled_for',
        'created_by',
        'status',
        'previous_asset_status',
        'previous_asset_condition',
        'work_description',
        'work_notes',
        'resulting_condition',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function maintenanceRequest(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MaintenanceEvent::class);
    }
}
