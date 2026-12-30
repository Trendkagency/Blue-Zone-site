<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ExpenseCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'color',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'expense_category_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        $column = app()->getLocale() === 'ar' ? 'name_ar' : 'name_en';

        return $query->orderBy($column)->orderBy('id');
    }

    public function getLocalizedNameAttribute(): string
    {
        if (app()->getLocale() === 'ar') {
            return (string) ($this->name_ar ?: $this->name_en);
        }

        return (string) ($this->name_en ?: $this->name_ar);
    }

    /**
     * Standard corporate default expense categories.
     *
     * @return array<int, array{code: string, name_en: string, name_ar: string, color: string, is_active: bool}>
     */
    public static function defaultCatalog(): array
    {
        return [
            [
                'code' => 'EXP-FACILITY',
                'name_en' => 'Rent, Utilities & Facility Operations',
                'name_ar' => 'الإيجارات والمرافق وتشغيل المنشأة',
                'color' => '#EF4444',
                'is_active' => true,
            ],
            [
                'code' => 'EXP-PAYROLL',
                'name_en' => 'Salaries, Allowances & Staff Benefits',
                'name_ar' => 'الرواتب والبدلات ومزايا الموظفين',
                'color' => '#0284C7',
                'is_active' => true,
            ],
            [
                'code' => 'EXP-MARKETING',
                'name_en' => 'Marketing & Digital Campaigns',
                'name_ar' => 'التسويق والإعلان والحملات الرقمية',
                'color' => '#67B34A',
                'is_active' => true,
            ],
            [
                'code' => 'EXP-LOGISTICS',
                'name_en' => 'Shipping, Cold-Chain & Logistics',
                'name_ar' => 'الشحن والخدمات اللوجستية والنقل المبرد',
                'color' => '#2A8FC2',
                'is_active' => true,
            ],
            [
                'code' => 'EXP-CLINICAL',
                'name_en' => 'Clinical Research & Laboratory Assays',
                'name_ar' => 'الأبحاث السريرية والتحاليل المخبرية',
                'color' => '#0A4F78',
                'is_active' => true,
            ],
            [
                'code' => 'EXP-OFFICE',
                'name_en' => 'Maintenance & Office Supplies',
                'name_ar' => 'الصيانة والمستلزمات المكتبية',
                'color' => '#E08E45',
                'is_active' => true,
            ],
            [
                'code' => 'EXP-REGULATORY',
                'name_en' => 'Government Fees, Taxes & Compliance',
                'name_ar' => 'الرسوم الحكومية والتراخيص والامتثال',
                'color' => '#7C3AED',
                'is_active' => true,
            ],
            [
                'code' => 'EXP-PETTY',
                'name_en' => 'Petty Cash & Miscellaneous Expenses',
                'name_ar' => 'المصروفات النثرية والتشغيلية العامة',
                'color' => '#64748B',
                'is_active' => true,
            ],
        ];
    }

    /**
     * Generate a clean uppercase unique category code (e.g. EXP-RENT or EXP-CAT-01).
     */
    public static function generateUniqueCode(?string $name = null, ?int $ignoreId = null, bool $checkDatabase = true): string
    {
        $slug = Str::upper((string) Str::slug((string) $name, ''));
        $slug = preg_replace('/[^A-Z0-9]/', '', $slug) ?? '';
        $prefix = $slug !== '' ? 'EXP-'.substr($slug, 0, 12) : 'EXP-CAT';

        if (! $checkDatabase) {
            return $prefix;
        }

        $candidate = $prefix;
        $counter = 1;

        while (self::query()
            ->where('code', $candidate)
            ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $counter++;
            $suffix = '-'.str_pad((string) $counter, 2, '0', STR_PAD_LEFT);
            $candidate = substr($prefix, 0, 50 - strlen($suffix)).$suffix;
        }

        return $candidate;
    }
}
