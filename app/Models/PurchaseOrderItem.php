<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'item_type',
        'raw_material_id',
        'product_id',
        'ordered_qty',
        'quantity_ordered',
        'received_qty',
        'returned_qty',
        'quantity_received',
        'unit_price',
        'total_price',
        'allocated_landed_cost',
        'adjustment_cost',
        'landed_unit_cost',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'ordered_qty' => 'decimal:4',
            'received_qty' => 'decimal:4',
            'returned_qty' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'total_price' => 'decimal:2',
            'allocated_landed_cost' => 'decimal:2',
            'adjustment_cost' => 'decimal:2',
            'landed_unit_cost' => 'decimal:4',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getItemNameAttribute(): string
    {
        if ($this->item_type === 'product') {
            $this->loadMissing('product');
            return app()->getLocale() === 'ar' ? ($this->product?->name_ar ?? $this->product?->name_en ?? '—') : ($this->product?->name_en ?? '—');
        }
        $this->loadMissing('rawMaterial');
        return $this->rawMaterial ? (app()->getLocale() === 'ar' ? ($this->rawMaterial->name_ar ?? $this->rawMaterial->name_en ?? '—') : ($this->rawMaterial->name_en ?? '—')) : '—';
    }

    public function getItemSkuAttribute(): string
    {
        if ($this->item_type === 'product') {
            $this->loadMissing('product');
            return $this->product?->sku ?? ('PRD-' . $this->product_id);
        }
        $this->loadMissing('rawMaterial');
        return $this->rawMaterial ? ($this->rawMaterial->material_code ?? $this->rawMaterial->code ?? $this->rawMaterial->sku ?? ('RM-' . $this->raw_material_id)) : '—';
    }

    public function getPendingQtyAttribute(): float
    {
        return max(0.0, (float) $this->ordered_qty - (float) $this->received_qty);
    }

    public function getNetReceivedQtyAttribute(): float
    {
        return max(0.0, round((float) $this->received_qty - (float) ($this->returned_qty ?? 0), 4));
    }

    public function getQuantityOrderedAttribute(): float
    {
        return (float) ($this->ordered_qty ?? 0);
    }

    public function setQuantityOrderedAttribute(float|int|null $value): void
    {
        $this->attributes['ordered_qty'] = $value;
    }

    public function getQuantityReceivedAttribute(): float
    {
        return (float) ($this->received_qty ?? 0);
    }

    public function setQuantityReceivedAttribute(float|int|null $value): void
    {
        $this->attributes['received_qty'] = $value;
    }
}
