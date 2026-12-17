<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes;

    public const VAT_MODE_AFTER_DISCOUNT = 'after_discount';
    public const VAT_MODE_BEFORE_DISCOUNT = 'before_discount';
    public const VAT_MODE_ON_TOTAL = 'on_total';

    protected $fillable = [
        'quotation_number',
        'customer_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'company_name',
        'date',
        'valid_until',
        'status',
        'subtotal',
        'discount',
        'extra_discount',
        'extra_discount_type',
        'extra_discount_value',
        'extra_discount_amount',
        'discount_reason',
        'vat_enabled',
        'vat_mode',
        'vat_rate',
        'tax',
        'total',
        'currency',
        'terms_conditions',
        'notes',
        'converted_order_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'extra_discount' => 'decimal:2',
            'extra_discount_value' => 'decimal:2',
            'extra_discount_amount' => 'decimal:2',
            'vat_enabled' => 'boolean',
            'vat_rate' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public static function generateNumber(): string
    {
        $year = now()->format('Y');
        $count = static::whereYear('created_at', $year)->count() + 1;
        return sprintf('QT-%s-%04d', $year, $count);
    }

    /**
     * Resolve the effective VAT percentage stored on this quotation (with legacy fallback).
     */
    public function effectiveVatRate(): float
    {
        if ($this->vat_enabled === false) {
            return 0.0;
        }

        if ((float) ($this->vat_rate ?? 0) > 0) {
            return round((float) $this->vat_rate, 2);
        }

        if ((float) ($this->tax ?? 0) <= 0) {
            return 0.0;
        }

        $firstItemRate = $this->relationLoaded('items')
            ? (float) ($this->items->first()?->tax_rate ?? 0)
            : 0.0;

        if ($firstItemRate > 0) {
            return round($firstItemRate, 2);
        }

        $net = max(0.0, (float) $this->subtotal - (float) $this->discount);
        if ($net > 0) {
            return round(((float) $this->tax / $net) * 100, 2);
        }

        return 0.0;
    }

    /**
     * Localized human-readable label describing how VAT is applied on this quotation.
     */
    public function vatModeLabel(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        if ($this->vat_enabled === false || ((float) ($this->tax ?? 0) <= 0 && (float) ($this->vat_rate ?? 0) <= 0)) {
            return $isAr ? 'بدون ضريبة قيمة مضافة' : 'VAT Exempt / Disabled';
        }

        return match ($this->vat_mode ?? self::VAT_MODE_AFTER_DISCOUNT) {
            self::VAT_MODE_BEFORE_DISCOUNT => $isAr ? 'قبل الخصم (على المجموع الفرعي)' : 'Before Discount (on Subtotal)',
            self::VAT_MODE_ON_TOTAL => $isAr ? 'على صافي البنود قبل خصم العرض' : 'On Net Items Total (Pre-Quote Discount)',
            default => $isAr ? 'بعد كل الخصومات' : 'After All Discounts',
        };
    }
}
