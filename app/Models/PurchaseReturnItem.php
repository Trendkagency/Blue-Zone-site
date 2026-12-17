<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturnItem extends Model
{
    use HasFactory;

    public const CONDITIONS = [
        'damaged' => ['en' => 'Damaged in Transit', 'ar' => 'تالف أثناء النقل'],
        'defective' => ['en' => 'Manufacturing Defect', 'ar' => 'عيب تصنيع'],
        'qc_rejected' => ['en' => 'QC Lab Rejected', 'ar' => 'مرفوض من معمل الجودة (QC)'],
        'expired' => ['en' => 'Expired / Near Expiry', 'ar' => 'منتهي أو قريب الصلاحية'],
        'wrong_item' => ['en' => 'Wrong Item Supplied', 'ar' => 'صنف غير مطابق للطلب'],
        'excess' => ['en' => 'Excess Quantity', 'ar' => 'كمية زائدة عن المطلوب'],
    ];

    protected $fillable = [
        'purchase_return_id',
        'purchase_order_item_id',
        'item_type',
        'product_id',
        'raw_material_id',
        'product_batch_id',
        'raw_material_batch_id',
        'return_qty',
        'unit_cost',
        'line_total',
        'condition',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'return_qty' => 'decimal:4',
            'unit_cost' => 'decimal:4',
            'line_total' => 'decimal:2',
        ];
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }

    public function productBatch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class);
    }

    public function rawMaterialBatch(): BelongsTo
    {
        return $this->belongsTo(RawMaterialBatch::class);
    }

    public function getItemNameAttribute(): string
    {
        if ($this->item_type === 'product') {
            $this->loadMissing('product');
            return app()->getLocale() === 'ar'
                ? ($this->product?->name_ar ?? $this->product?->name_en ?? '—')
                : ($this->product?->name_en ?? '—');
        }

        $this->loadMissing('rawMaterial');
        return $this->rawMaterial
            ? (app()->getLocale() === 'ar'
                ? ($this->rawMaterial->name_ar ?? $this->rawMaterial->name_en ?? '—')
                : ($this->rawMaterial->name_en ?? '—'))
            : '—';
    }

    public function getItemSkuAttribute(): string
    {
        if ($this->item_type === 'product') {
            $this->loadMissing('product');
            return $this->product?->sku ?? ('PRD-' . $this->product_id);
        }

        $this->loadMissing('rawMaterial');
        return $this->rawMaterial
            ? ($this->rawMaterial->material_code ?? $this->rawMaterial->code ?? $this->rawMaterial->sku ?? ('RM-' . $this->raw_material_id))
            : '—';
    }

    public function getConditionLabelAttribute(): string
    {
        $loc = app()->getLocale() === 'ar' ? 'ar' : 'en';
        return self::CONDITIONS[$this->condition][$loc] ?? ucfirst(str_replace('_', ' ', (string) $this->condition));
    }
}
