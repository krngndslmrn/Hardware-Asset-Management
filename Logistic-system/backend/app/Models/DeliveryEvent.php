<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['delivery_id', 'status', 'note'];
}
