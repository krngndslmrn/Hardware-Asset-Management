<?php

namespace App\Models;

use Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use HasFactory;

    protected $fillable = [
        'sku',
        'name',
        'category',
        'unit',
        'reorder_level',
        'description',
        'is_active',
        'selling_price',
        'selling_price_is_estimated',
    ];

    protected function casts(): array
    {
        return [
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
            'selling_price' => 'decimal:2',
            'selling_price_is_estimated' => 'boolean',
        ];
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}
