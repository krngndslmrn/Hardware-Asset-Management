<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'asset_type',
        'serial_number',
        'model',
        'manufacturer',
        'purchase_date',
        'purchase_value',
        'purchase_value_is_estimated',
        'condition',
        'status',
        'assignment_date',
        'assigned_to',
        'department',
        'location',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'purchase_value' => 'decimal:2',
        'purchase_value_is_estimated' => 'boolean',
        'assignment_date' => 'date',
    ];

    public function assignmentHistories(): HasMany
    {
        return $this->hasMany(AssetAssignmentHistory::class);
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function maintenanceWorkOrders(): HasMany
    {
        return $this->hasMany(MaintenanceWorkOrder::class);
    }
}
