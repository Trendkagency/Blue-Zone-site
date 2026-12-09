<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    protected $fillable = [
        'product_id',
        'location_id',
        'product_name_en',
        'product_name_ar',
        'sku',
        'variant',
        'movement_type',
        'from_location',
        'to_location',
        'quantity',
        'previous_qty',
        'new_qty',
        'unit_cost',
        'total_value',
        'date',
        'time',
        'user',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantity' => 'integer',
            'previous_qty' => 'integer',
            'new_qty' => 'integer',
            'unit_cost' => 'decimal:4',
            'total_value' => 'decimal:4',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getMovementNumberAttribute(): string
    {
        return 'MOV-' . str_pad((string)$this->id, 5, '0', STR_PAD_LEFT);
    }
}
