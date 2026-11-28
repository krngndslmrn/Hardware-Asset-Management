<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    protected $fillable = ['name', 'phone', 'vehicle', 'plate'];

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }
}
