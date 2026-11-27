<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAssignmentHistory extends Model
{
    protected $fillable = [
        'event',
        'previous_status',
        'previous_assigned_to',
        'previous_department',
        'previous_condition',
        'status',
        'assigned_to',
        'department',
        'condition',
        'assignment_date',
        'returned_at',
        'performed_by',
    ];

    protected function casts(): array
    {
        return [
            'assignment_date' => 'date',
            'returned_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
