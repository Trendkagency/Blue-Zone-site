<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property int $id
 * @property string $sku
 * @property string|null $barcode
 * @property string $name_en
 * @property string $name_ar
 * @property string|null $tagline_en
 * @property string|null $tagline_ar
 * @property int|null $category_id
 * @property string|null $type
 * @property string|null $brand
 * @property float|string $price
 * @property float|string|null $cost_price
 * @property float|string|null $sale_price
 * @property int|null $stock_online
 * @property int|null $shelf_life_months
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Product extends Model implements HasMedia
{
    use SoftDeletes;
    use InteractsWithMedia;
    protected $fillable = [
        'slug',
        'sku',
        'barcode',
        'name_en',
        'name_ar',
        'tagline_en',
        'tagline_ar',
        'category_id',
        'type',
        'subcategory_en',
        'subcategory_ar',
        'brand',
        'price',
        'cost_price',
        'sale_price',
        'is_featured',
        'show_on_landing',
        'landing_order',
        'landing_badge_en',
        'landing_badge_ar',
        'is_best_seller',
        'is_new',
        'status',
        'is_active',
        'rating',
        'reviews_count',
        'image',
        'images',
        'stock_online',
        'low_stock_threshold',
        'short_description_en',
        'short_description_ar',
        'description_en',
        'description_ar',
        'usage_en',
        'usage_ar',
        'science_en',
        'science_ar',
        'benefits_en',
        'benefits_ar',
        'ingredients',
        'target_gender',
        'age_group',
        'product_size',
        'clinical_mechanism',
        'formula_details',
        'contraindications',
        'warnings',
        'enable_backorders',
        'section_settings',
        'shelf_life_months',
        'cost_calculation_mode',
        'packaging_overhead_cost',
        'labor_overhead_cost',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'rating' => 'decimal:1',
            'is_featured' => 'boolean',
            'show_on_landing' => 'boolean',
            'landing_order' => 'integer',
            'is_best_seller' => 'boolean',
            'is_new' => 'boolean',
            'is_active' => 'boolean',
            'enable_backorders' => 'boolean',
            'shelf_life_months' => 'integer',
            'packaging_overhead_cost' => 'decimal:4',
            'labor_overhead_cost' => 'decimal:4',
            'images' => 'array',
            'benefits_en' => 'array',
            'benefits_ar' => 'array',
            'ingredients' => 'array',
            'section_settings' => 'array',
        ];
    }

    /**
     * Generate a unique URL slug based on the product name.
     */
    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        if (empty($baseSlug)) {
            $baseSlug = 'formulation-' . Str::lower(Str::random(6));
        }

        $slug = $baseSlug;
        $counter = 1;

        while (static::where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if formulation currently has an active promotional discount.
     */
    public function getHasDiscountAttribute(): bool
    {
        return !empty($this->sale_price) && (float) $this->sale_price < (float) $this->price && (float) $this->sale_price > 0;
    }

    /**
     * Calculate discount percentage (e.g. 20 for 20% off).
     */
    public function getDiscountPercentageAttribute(): int
    {
        if (!$this->has_discount || (float) $this->price <= 0) {
            return 0;
        }

        return (int) round((((float) $this->price - (float) $this->sale_price) / (float) $this->price) * 100);
    }

    /**
     * Calculate direct monetary savings amount.
     */
    public function getDiscountAmountAttribute(): float
    {
        if (!$this->has_discount) {
            return 0.0;
        }

        return max(0.0, (float) $this->price - (float) $this->sale_price);
    }

    /**
     * Get active commercial price taking discounts into account.
     */
    public function getEffectivePriceAttribute(): float
    {
        return $this->has_discount ? (float) $this->sale_price : (float) $this->price;
    }

    /**
     * Localized discount badge string (e.g. "-20% OFF" or "خصم 20%").
     */
    public function getDiscountBadgeLabelAttribute(): string
    {
        if (!$this->has_discount) {
            return '';
        }

        $pct = $this->discount_percentage;
        $isAr = app()->getLocale() === 'ar';

        if ($pct > 0) {
            return $isAr ? "خصم {$pct}%" : "-{$pct}% OFF";
        }

        $savings = number_format($this->discount_amount, 2);
        return $isAr ? "وفر \${$savings}" : "SAVE \${$savings}";
    }

    /**
     * Single Source of Truth scope for active/published products across the entire platform.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')->where('is_active', true);
    }

    /**
     * Determine whether this product is effectively active and available for sale/selection.
     */
    public function isEffectivelyActive(): bool
    {
        return strtolower((string) $this->status) === 'active' && (bool) $this->is_active;
    }

    /**
     * Scope query to active products configured to display on the landing page.
     */
    public function scopeForLanding($query)
    {
        return $query->active()
            ->where('show_on_landing', true)
            ->orderBy('landing_order', 'asc')
            ->orderBy('sort_order', 'asc')
            ->orderByDesc('is_featured');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function heroSlides(): HasMany
    {
        return $this->hasMany(HeroSlide::class, 'product_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    public function activeBatches(): HasMany
    {
        return $this->hasMany(ProductBatch::class)
            ->where('status', 'approved')
            ->where('available_qty', '>', 0)
            ->where('expiry_date', '>', now()->toDateString())
            ->orderBy('expiry_date', 'asc');
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(ProductRecipeItem::class);
    }

    public function rawMaterials(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(RawMaterial::class, 'product_recipe_items')
            ->withPivot(['quantity_per_unit', 'loss_percentage', 'is_critical'])
            ->withTimestamps();
    }

    /**
     * Calculate default expiry date using product shelf life
     */
    public function calculateDefaultExpiryDate(\DateTimeInterface|string|null $manufactureDate = null): string
    {
        $base = $manufactureDate ? \Carbon\Carbon::parse($manufactureDate) : now();
        $shelfLifeMonths = max(1, (int) ($this->shelf_life_months ?? 24));

        return $base->copy()->addMonths($shelfLifeMonths)->toDateString();
    }

    /**
     * Calculate theoretical Raw Material base cost from BOM Recipe items
     */
    public function calculateBomMaterialCost(): float
    {
        $total = 0.0;
        $recipeItems = $this->recipeItems()->with('rawMaterial')->get();

        foreach ($recipeItems as $item) {
            $raw = $item->rawMaterial;
            if (!$raw)
                continue;

            $qtyPerUnit = (float) $item->quantity_per_unit;
            $lossMultiplier = 1 + ((float) ($item->loss_percentage ?? 0) / 100);
            $materialCost = (float) ($raw->standard_cost ?? 0);

            $total += ($qtyPerUnit * $lossMultiplier * $materialCost);
        }

        return round($total, 4);
    }

    /**
     * Calculate full theoretical unit cost (BOM materials + packaging + labor overheads)
     */
    public function calculateTotalBomCost(): float
    {
        $materialCost = $this->calculateBomMaterialCost();
        $packaging = (float) ($this->packaging_overhead_cost ?? 0);
        $labor = (float) ($this->labor_overhead_cost ?? 0);

        return round($materialCost + $packaging + $labor, 4);
    }

    /**
     * Sync cost_price from BOM calculation if product is in auto_bom mode
     */
    public function syncCostFromBom(): void
    {
        if ($this->cost_calculation_mode === 'manual_locked') {
            return;
        }

        $computed = $this->calculateTotalBomCost();
        if ($computed > 0) {
            $this->cost_price = $computed;
            $this->save();
        }
    }

    /**
     * Localized name accessor.
     */
    public function getNameAttribute(): string
    {
        $locale = app()->getLocale();

        return $locale === 'ar' && !empty($this->name_ar) ? $this->name_ar : ($this->name_en ?? '');
    }

    /**
     * Localized short description accessor.
     */
    public function getShortDescriptionAttribute(): string
    {
        $locale = app()->getLocale();

        return $locale === 'ar' && !empty($this->short_description_ar) ? $this->short_description_ar : ($this->short_description_en ?? '');
    }

    /**
     * Localized full description accessor.
     */
    public function getDescriptionAttribute(): string
    {
        $locale = app()->getLocale();

        return $locale === 'ar' && !empty($this->description_ar) ? $this->description_ar : ($this->description_en ?? '');
    }

    /**
     * Localized tagline accessor.
     */
    public function getTaglineAttribute(): string
    {
        $locale = app()->getLocale();

        return $locale === 'ar' && !empty($this->tagline_ar) ? $this->tagline_ar : ($this->tagline_en ?? '');
    }

    /**
     * Localized science description accessor.
     */
    public function getScienceAttribute(): string
    {
        $locale = app()->getLocale();

        return $locale === 'ar' && !empty($this->science_ar) ? $this->science_ar : ($this->science_en ?? '');
    }

    /**
     * Localized benefits array accessor.
     *
     * @return array<int, string>
     */
    public function getBenefitsAttribute(): array
    {
        $locale = app()->getLocale();
        $benefits = $locale === 'ar' && !empty($this->benefits_ar) ? $this->benefits_ar : ($this->benefits_en ?? []);

        return is_array($benefits) ? $benefits : [];
    }

    /**
     * Localized usage instruction accessor.
     */
    public function getUsageAttribute(): string
    {
        $locale = app()->getLocale();

        return $locale === 'ar' && !empty($this->usage_ar) ? $this->usage_ar : ($this->usage_en ?? '');
    }

    /**
     * Collapse duplicate slashes and resolve extensionless local asset/product paths
     * (e.g. '/assets//products/blue-mind' or '/products/blue-mind' -> '/assets/products/blue-mind.webp').
     */
    private static function resolveLocalAssetPath(string $path): string
    {
        $normalized = preg_replace('#/+#', '/', '/' . ltrim(trim($path), '/'));

        if (str_starts_with($normalized, '/public/storage/')) {
            $normalized = substr($normalized, 7);
        }

        // Map accidental product route paths like '/products/blue-mind' (without file extension)
        if (preg_match('#^/products/([a-zA-Z0-9_-]+)$#', $normalized, $matches)) {
            $normalized = '/assets/products/' . $matches[1];
        }

        if (str_starts_with($normalized, '/assets/') || str_starts_with($normalized, '/images/')) {
            $hasImageExtension = (bool) preg_match('/\.(webp|jpg|jpeg|png|gif|svg|avif)$/i', $normalized);

            if (function_exists('public_path')) {
                $fullPath = public_path(ltrim($normalized, '/'));
                if ($hasImageExtension && is_file($fullPath)) {
                    return $normalized;
                }

                $basePath = $hasImageExtension
                    ? preg_replace('/\.[^.]+$/', '', $normalized)
                    : rtrim($normalized, '/');

                foreach (['.webp', '.jpg', '.jpeg', '.png'] as $ext) {
                    $candidate = $basePath . $ext;
                    if (is_file(public_path(ltrim($candidate, '/')))) {
                        return $candidate;
                    }
                }

                if (!$hasImageExtension) {
                    return '/assets/products/blue-mind.webp';
                }
            } elseif (!$hasImageExtension) {
                return rtrim($normalized, '/') . '.webp';
            }
        }

        return $normalized;
    }

    /**
     * Normalize any product image URL to prevent Mixed Content, port 8000 mismatch, or broken faker strings.
     */
    public static function normalizeUrl(?string $url): string
    {
        if (empty($url) || !is_string($url)) {
            return '/assets/products/blue-mind.jpg';
        }

        $trimmed = trim($url);

        // If it starts with http:// or https://
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            $parsedPath = parse_url($trimmed, PHP_URL_PATH);
            if (!empty($parsedPath)) {
                $cleanedPath = preg_replace('#/+#', '/', '/' . ltrim($parsedPath, '/'));
                if (str_starts_with($cleanedPath, '/public/storage/')) {
                    $cleanedPath = substr($cleanedPath, 7);
                }
                // Strip foreign domain if path is internal storage, uploads, assets, or images
                if (str_starts_with($cleanedPath, '/storage/') || str_starts_with($cleanedPath, '/uploads/') || str_starts_with($cleanedPath, '/assets/') || str_starts_with($cleanedPath, '/images/')) {
                    return self::resolveLocalAssetPath($cleanedPath);
                }
            }

            // If it's pointing to a local or dev domain (localhost, 127.0.0.1, .test)
            if (str_contains($trimmed, 'localhost') || str_contains($trimmed, '127.0.0.1') || str_contains($trimmed, '.test')) {
                return self::resolveLocalAssetPath($parsedPath ?? '');
            }

            // If current page is HTTPS and URL is insecure HTTP, upgrade to HTTPS
            if (function_exists('request') && request()?->isSecure() && str_starts_with($trimmed, 'http://')) {
                return 'https://' . substr($trimmed, 7);
            }
            return $trimmed;
        }

        // If it contains /storage/ path
        if (str_contains($trimmed, '/storage/')) {
            $parsedPath = parse_url($trimmed, PHP_URL_PATH);
            if (!empty($parsedPath)) {
                return self::resolveLocalAssetPath($parsedPath);
            }
        }

        // If it starts with public/storage/
        if (str_starts_with($trimmed, 'public/storage/')) {
            return self::resolveLocalAssetPath(substr($trimmed, 7));
        }

        // If it starts with slash already
        if (str_starts_with($trimmed, '/')) {
            return self::resolveLocalAssetPath($trimmed);
        }

        // If it's a known valid asset or starts with assets/ or storage/ or uploads/
        if (str_starts_with($trimmed, 'assets/') || str_starts_with($trimmed, 'storage/') || str_starts_with($trimmed, 'uploads/')) {
            return self::resolveLocalAssetPath($trimmed);
        }

        // If it's a raw filename without directory (e.g. 'blue-mind.webp' or 'blue-cell.webp')
        if (!str_contains($trimmed, '/') && (str_ends_with($trimmed, '.webp') || str_ends_with($trimmed, '.jpg') || str_ends_with($trimmed, '.png') || str_ends_with($trimmed, '.jpeg'))) {
            if (function_exists('public_path') && file_exists(public_path('assets/products/' . $trimmed))) {
                return '/assets/products/' . $trimmed;
            }
        }

        // If it's a random faker text or broken placeholder without file extension
        if (!str_contains($trimmed, '/') && !str_contains($trimmed, '.')) {
            return '/assets/products/blue-mind.jpg';
        }

        return self::resolveLocalAssetPath($trimmed);
    }

    /**
     * Primary image URL accessor.
     */
    public function getPrimaryImageUrlAttribute(): string
    {
        if (method_exists($this, 'hasMedia') && $this->hasMedia('primary_image')) {
            $url = $this->getFirstMediaUrl('primary_image');
            if (!empty($url)) {
                return self::normalizeUrl($url);
            }
        }

        if (!empty($this->image)) {
            return self::normalizeUrl($this->image);
        }

        return asset('assets/products/blue-mind.jpg');
    }

    /**
     * Get all gallery image URLs.
     *
     * @return array<int, string>
     */
    public function getGalleryUrlsAttribute(): array
    {
        $urls = [];

        if (method_exists($this, 'hasMedia') && $this->hasMedia('gallery')) {
            foreach ($this->getMedia('gallery') as $media) {
                $norm = self::normalizeUrl($media->getUrl());
                if (!empty($norm) && !in_array($norm, $urls, true)) {
                    $urls[] = $norm;
                }
            }
        }

        if (!empty($this->images) && is_array($this->images)) {
            foreach ($this->images as $img) {
                $norm = self::normalizeUrl($img);
                if (!empty($norm) && !in_array($norm, $urls, true)) {
                    $urls[] = $norm;
                }
            }
        }

        if (empty($urls)) {
            $urls[] = $this->primary_image_url;
        }

        return array_values(array_unique($urls));
    }

    /**
     * Get stock status for display.
     */
    public function getStockStatusAttribute(): string
    {
        $total = (int) $this->stock_online;
        if ($this->relationLoaded('inventoryItems')) {
            $total += (int) $this->inventoryItems->where('location_id', 'central_wh')->sum('quantity');
        }
        if ($total <= 0) {
            return 'out_of_stock';
        }
        if ($total <= $this->low_stock_threshold) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    /**
     * Resolve section customization settings for this product, merging product overrides with global settings.
     *
     * @param string $key Section key ('dossier', 'sec1', 'sec2', 'sec3', 'sec4', 'sec5', 'sec6', 'buy_box', 'related')
     * @return array
     */
    public function getSectionConfig(string $key): array
    {
        $productSettings = is_array($this->section_settings) ? ($this->section_settings[$key] ?? []) : [];
        $isRtl = app()->getLocale() === 'ar';

        // Global defaults from Setting model with fallback defaults
        $defaultLabels = [
            'dossier' => [
                'badge_en' => 'CLINICAL DOSSIER & BIO-MOLECULAR MONOGRAPH',
                'badge_ar' => 'الملف الطبي والمواصفات السريرية المعتمدة',
                'title_en' => 'Comprehensive Formulation Specifications',
                'title_ar' => 'التفاصيل الدقيقة والخصائص الدوائية للمستحضر',
            ],
            'sec1' => [
                'badge_en' => 'Standardized Monograph',
                'badge_ar' => 'النقاء والجرعات القياسية',
                'title_en' => 'Active Bio-Compounds & Potencies',
                'title_ar' => 'المكونات الفعالة والجرعات المعيارية',
            ],
            'sec2' => [
                'badge_en' => 'Physiological Biomarkers',
                'badge_ar' => 'الأثر الفسيولوجي المباشر والمستدام',
                'title_en' => 'Clinical Benefits & Physiological Targets',
                'title_ar' => 'الفوائد السريرية والمسارات البيولوجية',
            ],
            'sec3' => [
                'badge_en' => 'Synergistic Protocol',
                'badge_ar' => 'الجرعات والتكامل الحيوي',
                'title_en' => 'Clinical Protocol & Usage Guidelines',
                'title_ar' => 'بروتوكول الاستخدام والتوجيهات السريرية',
            ],
            'sec4' => [
                'badge_en' => 'Molecular Pharmacokinetics',
                'badge_ar' => 'الأبحاث الصيدلانية وطول العمر',
                'title_en' => 'Cellular Science & Mechanism of Action',
                'title_ar' => 'الآلية العلمية الدوائية المتقدمة',
            ],
            'sec5' => [
                'badge_en' => 'Clinical Safety & Warnings',
                'badge_ar' => 'الأمان والنزاهة الصيدلانية',
                'title_en' => 'Safety Profile, Warnings & Precautions',
                'title_ar' => 'إرشادات السلامة، التحذيرات وموانع الاستعمال',
            ],
            'sec6' => [
                'badge_en' => 'Batch Certification',
                'badge_ar' => 'بيانات التوثيق والضمان',
                'title_en' => 'Monograph & Supply Specifications',
                'title_ar' => 'المواصفات الفنية، التعبئة وضمان النقاء',
            ],
            'buy_box' => [
                'badge_en' => 'Purchase Information',
                'badge_ar' => 'بيانات الشراء',
                'title_en' => 'Order & Quick Checkout',
                'title_ar' => 'طلب المستحضر والشراء السريع',
            ],
            'related' => [
                'badge_en' => 'SYNERGISTIC LONGEVITY PROTOCOLS',
                'badge_ar' => 'التكامل الحيوي',
                'title_en' => 'Complementary Formulations',
                'title_ar' => 'تركيبات متكاملة تعزز النتائج',
            ],
            'footer' => [
                'badge_en' => 'BLUE ZONE LONGEVITY SCIENCE ARCHIVE',
                'badge_ar' => 'أرشيف علوم وطب إطالة العمر والشباب - بلو زون',
                'title_en' => 'Clinical Community & Longevity Ecosystem',
                'title_ar' => 'منظومة طول العمر والمجتمعات المعمرة سريرياً',
            ],
        ];

        $globalEnabled = (bool) Setting::get("pdetail_{$key}_enabled", true);

        $enabledDesktop = array_key_exists('enabled_desktop', $productSettings)
            ? (bool) $productSettings['enabled_desktop']
            : $globalEnabled;

        $enabledMobile = array_key_exists('enabled_mobile', $productSettings)
            ? (bool) $productSettings['enabled_mobile']
            : $globalEnabled;

        $defaultOpen = array_key_exists('default_open', $productSettings)
            ? (bool) $productSettings['default_open']
            : ($key === 'sec1'); // Section 1 opens by default

        $badgeEn = !empty($productSettings['badge_en'])
            ? $productSettings['badge_en']
            : Setting::get("pdetail_{$key}_badge_en", $defaultLabels[$key]['badge_en'] ?? '');
        $badgeAr = !empty($productSettings['badge_ar'])
            ? $productSettings['badge_ar']
            : Setting::get("pdetail_{$key}_badge_ar", $defaultLabels[$key]['badge_ar'] ?? '');
        $titleEn = !empty($productSettings['title_en'])
            ? $productSettings['title_en']
            : Setting::get("pdetail_{$key}_title_en", $defaultLabels[$key]['title_en'] ?? '');
        $titleAr = !empty($productSettings['title_ar'])
            ? $productSettings['title_ar']
            : Setting::get("pdetail_{$key}_title_ar", $defaultLabels[$key]['title_ar'] ?? '');

        $badge = $isRtl && !empty($badgeAr) ? $badgeAr : ($badgeEn ?: $badgeAr);
        $title = $isRtl && !empty($titleAr) ? $titleAr : ($titleEn ?: $titleAr);

        $sanitizer = \App\Services\Product\ProductSectionSettingsService::getInstance();
        $customContentEnabled = !empty($productSettings['custom_content_enabled']);
        $customContentEnSanitized = $sanitizer->sanitizeRichHtml($productSettings['custom_content_en'] ?? '');
        $customContentArSanitized = $sanitizer->sanitizeRichHtml($productSettings['custom_content_ar'] ?? '');
        $customContent = $isRtl && !empty($customContentArSanitized)
            ? $customContentArSanitized
            : ($customContentEnSanitized ?: $customContentArSanitized ?: null);

        $contentScreenMode = $productSettings['content_screen_mode'] ?? 'unified';
        $customContentMobileEn = $sanitizer->sanitizeRichHtml($productSettings['custom_content_mobile_en'] ?? '');
        $customContentMobileAr = $sanitizer->sanitizeRichHtml($productSettings['custom_content_mobile_ar'] ?? '');
        $customContentMobile = $isRtl && !empty($customContentMobileAr)
            ? $customContentMobileAr
            : ($customContentMobileEn ?: $customContentMobileAr ?: null);

        $loc = function (string $field, string $defaultEn = '', string $defaultAr = '') use ($productSettings, $isRtl): array {
            $en = trim((string) ($productSettings["{$field}_en"] ?? ''));
            $ar = trim((string) ($productSettings["{$field}_ar"] ?? ''));
            $resolvedEn = $en !== '' ? $en : $defaultEn;
            $resolvedAr = $ar !== '' ? $ar : $defaultAr;
            $resolved = $isRtl && $resolvedAr !== '' ? $resolvedAr : ($resolvedEn !== '' ? $resolvedEn : $resolvedAr);
            return [$resolved, $en, $ar];
        };

        [$subtitle, $subtitleEn, $subtitleAr] = $loc('subtitle');
        $defaultSectionTags = [
            'sec1' => ['SECTION 01', 'القسم 01'],
            'sec2' => ['SECTION 02', 'القسم 02'],
            'sec3' => ['SECTION 03', 'القسم 03'],
            'sec4' => ['SECTION 04', 'القسم 04'],
            'sec5' => ['SECTION 05', 'القسم 05'],
            'sec6' => ['SECTION 06', 'القسم 06'],
        ];
        [$sectionTag, $sectionTagEn, $sectionTagAr] = $loc(
            'section_tag',
            $defaultSectionTags[$key][0] ?? '',
            $defaultSectionTags[$key][1] ?? ''
        );
        $defaultPills = [
            'sec4' => ['Precision Pathways', 'مسارات حيوية دقيقة'],
            'sec5' => ['cGMP Verified', 'معايير أمان معتمدة'],
            'sec6' => ['Technical Data', 'بيانات المنتج'],
        ];
        [$pillLabel, $pillLabelEn, $pillLabelAr] = $loc(
            'pill_label',
            $defaultPills[$key][0] ?? '',
            $defaultPills[$key][1] ?? ''
        );
        $defaultCountLabels = [
            'sec1' => ['Bio-Actives', 'مركبات نشطة'],
            'sec2' => ['Core Outcomes', 'محاور رئيسية'],
        ];
        [$pillCountLabel, $pillCountLabelEn, $pillCountLabelAr] = $loc(
            'pill_count_label',
            $defaultCountLabels[$key][0] ?? '',
            $defaultCountLabels[$key][1] ?? ''
        );
        [$expandAll, $expandAllEn, $expandAllAr] = $loc('expand_all', 'Expand All', 'توسيع الكل');
        [$collapseAll, $collapseAllEn, $collapseAllAr] = $loc('collapse_all', 'Collapse All', 'طي الكل');
        [$purityTag, $purityTagEn, $purityTagAr] = $loc('purity_tag', '99%+ PURE', 'نقاء 99%+');
        [$timelineHeading, $timelineHeadingEn, $timelineHeadingAr] = $loc('timeline_heading', 'Progressive Biological Timeline:', 'مراحل التراكم الحيوي واستجابة الجسم:');
        [$directiveLabel, $directiveLabelEn, $directiveLabelAr] = $loc('directive_label', 'Primary Administration Directive:', 'الإرشاد السريري المباشر:');
        [$warningBoxTitle, $warningBoxTitleEn, $warningBoxTitleAr] = $loc('warning_box_title', 'Medical Advisory & Precautions:', 'تنبيه سريري وإرشادات الحفظ:');
        [$contraindicationsTitle, $contraindicationsTitleEn, $contraindicationsTitleAr] = $loc('contraindications_title', 'Contraindications & Allergens:', 'موانع الاستعمال ومسببات الحساسية:');
        [$exploreAll, $exploreAllEn, $exploreAllAr] = $loc('explore_all', 'EXPLORE ALL', 'عرض المتجر كاملاً');
        [$cardGradeLabel, $cardGradeLabelEn, $cardGradeLabelAr] = $loc('card_grade_label', 'Clinical Grade', 'نقاء سريري');
        [$cardCta, $cardCtaEn, $cardCtaAr] = $loc('card_cta', 'VIEW CLINICAL FILE', 'عرض ملف المستحضر');

        $isVisible = $globalEnabled && ($enabledDesktop || $enabledMobile);

        $responsiveClass = '';
        if (!$enabledDesktop && !$enabledMobile) {
            $responsiveClass = 'hidden';
            $isVisible = false;
        } elseif ($enabledDesktop && !$enabledMobile) {
            $responsiveClass = 'hidden md:block';
        } elseif (!$enabledDesktop && $enabledMobile) {
            $responsiveClass = 'block md:hidden';
        }

        $bundleRaw = (isset($productSettings['bundle']) && is_array($productSettings['bundle'])) ? $productSettings['bundle'] : [];
        $bundleConfig = ($key === 'related') ? [
            'enabled' => !empty($bundleRaw['enabled']),
            'discount_type' => in_array($bundleRaw['discount_type'] ?? '', ['percentage', 'fixed'], true) ? $bundleRaw['discount_type'] : 'percentage',
            'discount_value' => (float) ($bundleRaw['discount_value'] ?? 15.0),
            'badge_en' => $bundleRaw['badge_en'] ?? '',
            'badge_ar' => $bundleRaw['badge_ar'] ?? '',
            'synergy_pill_en' => $bundleRaw['synergy_pill_en'] ?? '',
            'synergy_pill_ar' => $bundleRaw['synergy_pill_ar'] ?? '',
            'title_en' => $bundleRaw['title_en'] ?? '',
            'title_ar' => $bundleRaw['title_ar'] ?? '',
            'subtitle_en' => $bundleRaw['subtitle_en'] ?? '',
            'subtitle_ar' => $bundleRaw['subtitle_ar'] ?? '',
            'primary_tag_en' => $bundleRaw['primary_tag_en'] ?? '',
            'primary_tag_ar' => $bundleRaw['primary_tag_ar'] ?? '',
            'original_total_label_en' => $bundleRaw['original_total_label_en'] ?? '',
            'original_total_label_ar' => $bundleRaw['original_total_label_ar'] ?? '',
            'discount_label_en' => $bundleRaw['discount_label_en'] ?? '',
            'discount_label_ar' => $bundleRaw['discount_label_ar'] ?? '',
            'final_price_label_en' => $bundleRaw['final_price_label_en'] ?? '',
            'final_price_label_ar' => $bundleRaw['final_price_label_ar'] ?? '',
            'cta_text_en' => $bundleRaw['cta_text_en'] ?? '',
            'cta_text_ar' => $bundleRaw['cta_text_ar'] ?? '',
            'cta_subtext_en' => $bundleRaw['cta_subtext_en'] ?? '',
            'cta_subtext_ar' => $bundleRaw['cta_subtext_ar'] ?? '',
            'product_ids' => array_map('intval', (array) ($bundleRaw['product_ids'] ?? [])),
        ] : null;

        return [
            'enabled_desktop' => $enabledDesktop,
            'enabled_mobile' => $enabledMobile,
            'is_visible' => $isVisible,
            'responsive_class' => $responsiveClass,
            'default_open' => $defaultOpen,
            'badge' => $badge,
            'badge_en' => $badgeEn,
            'badge_ar' => $badgeAr,
            'title' => $title,
            'title_en' => $titleEn,
            'title_ar' => $titleAr,
            'subtitle' => $subtitle,
            'subtitle_en' => $subtitleEn,
            'subtitle_ar' => $subtitleAr,
            'section_tag' => $sectionTag,
            'section_tag_en' => $sectionTagEn,
            'section_tag_ar' => $sectionTagAr,
            'pill_label' => $pillLabel,
            'pill_label_en' => $pillLabelEn,
            'pill_label_ar' => $pillLabelAr,
            'pill_count_label' => $pillCountLabel,
            'pill_count_label_en' => $pillCountLabelEn,
            'pill_count_label_ar' => $pillCountLabelAr,
            'expand_all' => $expandAll,
            'expand_all_en' => $expandAllEn,
            'expand_all_ar' => $expandAllAr,
            'collapse_all' => $collapseAll,
            'collapse_all_en' => $collapseAllEn,
            'collapse_all_ar' => $collapseAllAr,
            'purity_tag' => $purityTag,
            'purity_tag_en' => $purityTagEn,
            'purity_tag_ar' => $purityTagAr,
            'timeline_heading' => $timelineHeading,
            'timeline_heading_en' => $timelineHeadingEn,
            'timeline_heading_ar' => $timelineHeadingAr,
            'directive_label' => $directiveLabel,
            'directive_label_en' => $directiveLabelEn,
            'directive_label_ar' => $directiveLabelAr,
            'warning_box_title' => $warningBoxTitle,
            'warning_box_title_en' => $warningBoxTitleEn,
            'warning_box_title_ar' => $warningBoxTitleAr,
            'contraindications_title' => $contraindicationsTitle,
            'contraindications_title_en' => $contraindicationsTitleEn,
            'contraindications_title_ar' => $contraindicationsTitleAr,
            'explore_all' => $exploreAll,
            'explore_all_en' => $exploreAllEn,
            'explore_all_ar' => $exploreAllAr,
            'card_grade_label' => $cardGradeLabel,
            'card_grade_label_en' => $cardGradeLabelEn,
            'card_grade_label_ar' => $cardGradeLabelAr,
            'card_cta' => $cardCta,
            'card_cta_en' => $cardCtaEn,
            'card_cta_ar' => $cardCtaAr,
            'custom_content_enabled' => $customContentEnabled,
            'content_screen_mode' => $contentScreenMode,
            'custom_content' => $customContent,
            'custom_content_en' => $customContentEnSanitized,
            'custom_content_ar' => $customContentArSanitized,
            'custom_content_mobile' => $customContentMobile,
            'custom_content_mobile_en' => $customContentMobileEn,
            'custom_content_mobile_ar' => $customContentMobileAr,
            'use_custom_items' => array_key_exists('use_custom_items', $productSettings) ? (bool) $productSettings['use_custom_items'] : !empty($productSettings['items']),
            'use_custom_benefits' => array_key_exists('use_custom_benefits', $productSettings) ? (bool) $productSettings['use_custom_benefits'] : !empty($productSettings['benefits']),
            'use_custom_directive' => array_key_exists('use_custom_directive', $productSettings) ? (bool) $productSettings['use_custom_directive'] : (!empty($productSettings['primary_directive_en']) || !empty($productSettings['primary_directive_ar'])),
            'use_custom_mechanism' => array_key_exists('use_custom_mechanism', $productSettings) ? (bool) $productSettings['use_custom_mechanism'] : (!empty($productSettings['mechanism_en']) || !empty($productSettings['mechanism_ar'])),
            'use_custom_safety' => array_key_exists('use_custom_safety', $productSettings) ? (bool) $productSettings['use_custom_safety'] : (!empty($productSettings['warnings_en']) || !empty($productSettings['warnings_ar']) || !empty($productSettings['contraindications_en']) || !empty($productSettings['contraindications_ar'])),
            'items' => $productSettings['items'] ?? [],
            'certificates' => $productSettings['certificates'] ?? [],
            'certificates_customized' => (bool) ($productSettings['certificates_customized'] ?? false),
            'intro_en' => $productSettings['intro_en'] ?? '',
            'intro_ar' => $productSettings['intro_ar'] ?? '',
            'intro' => $isRtl ? (($productSettings['intro_ar'] ?? '') ?: ($productSettings['intro_en'] ?? '')) : (($productSettings['intro_en'] ?? '') ?: ($productSettings['intro_ar'] ?? '')),
            'quality_badges' => $productSettings['quality_badges'] ?? [],
            'quality_badges_customized' => (bool) ($productSettings['quality_badges_customized'] ?? false),
            'benefits' => $productSettings['benefits'] ?? [],
            'phases' => $productSettings['phases'] ?? [],
            'phases_customized' => (bool) ($productSettings['phases_customized'] ?? false),
            'dose_badge_en' => $productSettings['dose_badge_en'] ?? '',
            'dose_badge_ar' => $productSettings['dose_badge_ar'] ?? '',
            'dose_badge' => $isRtl ? (($productSettings['dose_badge_ar'] ?? '') ?: ($productSettings['dose_badge_en'] ?? '')) : (($productSettings['dose_badge_en'] ?? '') ?: ($productSettings['dose_badge_ar'] ?? '')),
            'primary_directive_en' => $productSettings['primary_directive_en'] ?? '',
            'primary_directive_ar' => $productSettings['primary_directive_ar'] ?? '',
            'primary_directive' => $isRtl ? (($productSettings['primary_directive_ar'] ?? '') ?: ($productSettings['primary_directive_en'] ?? '')) : (($productSettings['primary_directive_en'] ?? '') ?: ($productSettings['primary_directive_ar'] ?? '')),
            'cards' => $productSettings['cards'] ?? [],
            'cards_customized' => (bool) ($productSettings['cards_customized'] ?? false),
            'mechanism_en' => $productSettings['mechanism_en'] ?? '',
            'mechanism_ar' => $productSettings['mechanism_ar'] ?? '',
            'mechanism' => $isRtl ? (($productSettings['mechanism_ar'] ?? '') ?: ($productSettings['mechanism_en'] ?? '')) : (($productSettings['mechanism_en'] ?? '') ?: ($productSettings['mechanism_ar'] ?? '')),
            'diagram_image' => $productSettings['diagram_image'] ?? '',
            'pathways' => $productSettings['pathways'] ?? [],
            'pathways_customized' => (bool) ($productSettings['pathways_customized'] ?? false),
            'research_note_en' => $productSettings['research_note_en'] ?? '',
            'research_note_ar' => $productSettings['research_note_ar'] ?? '',
            'research_note' => $isRtl ? (($productSettings['research_note_ar'] ?? '') ?: ($productSettings['research_note_en'] ?? '')) : (($productSettings['research_note_en'] ?? '') ?: ($productSettings['research_note_ar'] ?? '')),
            'warnings_en' => $productSettings['warnings_en'] ?? '',
            'warnings_ar' => $productSettings['warnings_ar'] ?? '',
            'warnings' => $isRtl ? (($productSettings['warnings_ar'] ?? '') ?: ($productSettings['warnings_en'] ?? '')) : (($productSettings['warnings_en'] ?? '') ?: ($productSettings['warnings_ar'] ?? '')),
            'contraindications_en' => $productSettings['contraindications_en'] ?? '',
            'contraindications_ar' => $productSettings['contraindications_ar'] ?? '',
            'contraindications' => $isRtl ? (($productSettings['contraindications_ar'] ?? '') ?: ($productSettings['contraindications_en'] ?? '')) : (($productSettings['contraindications_en'] ?? '') ?: ($productSettings['contraindications_ar'] ?? '')),
            'purity_badges' => $productSettings['purity_badges'] ?? [],
            'purity_badges_customized' => (bool) ($productSettings['purity_badges_customized'] ?? false),
            'specs' => $productSettings['specs'] ?? [],
            'bundle' => $bundleConfig,
        ];
    }

    /**
     * Get Hero Header & Top Navigation Editable Labels Configuration.
     */
    public function getHeroHeaderConfig(): array
    {
        $settings = is_array($this->section_settings) ? ($this->section_settings['hero_header'] ?? []) : [];
        $isRtl = app()->getLocale() === 'ar';

        $resolve = function (string $key, string $defEn, string $defAr) use ($settings, $isRtl): array {
            $en = trim((string) ($settings["{$key}_en"] ?? ''));
            $ar = trim((string) ($settings["{$key}_ar"] ?? ''));
            $outEn = $en !== '' ? $en : $defEn;
            $outAr = $ar !== '' ? $ar : $defAr;
            return [$isRtl ? $outAr : $outEn, $en, $ar];
        };

        [$back, $backEn, $backAr] = $resolve('back_to_products', 'BACK TO PRODUCTS', 'العودة لكتالوج المستحضرات');
        [$home, $homeEn, $homeAr] = $resolve('breadcrumb_home', 'HOME', 'الرئيسية');
        [$prods, $prodsEn, $prodsAr] = $resolve('breadcrumb_products', 'PRODUCTS', 'المتجر');
        [$reviews, $reviewsEn, $reviewsAr] = $resolve('reviews_label', 'Verified Clinical Reviews', 'تقييم سريري معتمد');
        [$sku, $skuEn, $skuAr] = $resolve('sku_label', 'SKU:', 'رمز المنتج:');

        return [
            'back_to_products' => $back,
            'back_to_products_en' => $backEn,
            'back_to_products_ar' => $backAr,
            'breadcrumb_home' => $home,
            'breadcrumb_home_en' => $homeEn,
            'breadcrumb_home_ar' => $homeAr,
            'breadcrumb_products' => $prods,
            'breadcrumb_products_en' => $prodsEn,
            'breadcrumb_products_ar' => $prodsAr,
            'reviews_label' => $reviews,
            'reviews_label_en' => $reviewsEn,
            'reviews_label_ar' => $reviewsAr,
            'sku_label' => $sku,
            'sku_label_en' => $skuEn,
            'sku_label_ar' => $skuAr,
        ];
    }

    /**
     * Get the ordered list of monograph accordion keys (sec1-sec6) for storefront rendering.
     */
    public function getDossierSectionOrder(): array
    {
        $default = \App\Services\Product\ProductSectionSettingsService::DEFAULT_DOSSIER_ORDER;
        $raw = is_array($this->section_settings) ? ($this->section_settings['section_order'] ?? null) : null;
        if (!is_array($raw) || empty($raw)) {
            return $default;
        }
        $ordered = array_values(array_unique(array_intersect($raw, $default)));
        foreach ($default as $k) {
            if (!in_array($k, $ordered, true)) {
                $ordered[] = $k;
            }
        }
        return $ordered;
    }

    /**
     * Get Hero Image Overlays Configuration (Floating badges, watermark, styling).
     */
    public function getHeroOverlaysConfig(): array
    {
        $settings = is_array($this->section_settings) ? ($this->section_settings['hero_overlays'] ?? []) : [];
        $isRtl = app()->getLocale() === 'ar';

        $enabledDesktop = array_key_exists('enabled_desktop', $settings) ? (bool) $settings['enabled_desktop'] : true;
        $enabledMobile = array_key_exists('enabled_mobile', $settings) ? (bool) $settings['enabled_mobile'] : true;
        $watermarkEnabled = array_key_exists('watermark_enabled', $settings) ? (bool) $settings['watermark_enabled'] : true;
        $watermarkEn = $settings['watermark_en'] ?? 'A Sharper You';
        $watermarkAr = $settings['watermark_ar'] ?? 'نسخة أكثر صفاءً وتركيزاً';

        $isVisible = $enabledDesktop || $enabledMobile;
        $responsiveClass = '';
        if (!$enabledDesktop && !$enabledMobile) {
            $responsiveClass = 'hidden';
            $isVisible = false;
        } elseif ($enabledDesktop && !$enabledMobile) {
            $responsiveClass = 'hidden md:block';
        } elseif (!$enabledDesktop && $enabledMobile) {
            $responsiveClass = 'block md:hidden';
        }

        $badges = $settings['badges'] ?? null;
        if ($badges === null) {
            // Smart Fallback only when overlays configuration has never been initialized
            $rawBenefitsEn = is_array($this->benefits_en) ? $this->benefits_en : [];
            $rawBenefitsAr = is_array($this->benefits_ar) ? $this->benefits_ar : [];

            $icons = ['fa-brain', 'fa-lightbulb', 'fa-gear', 'fa-shield-heart'];
            $defaultBadges = [];

            if (!empty($rawBenefitsEn)) {
                $count = 0;
                foreach ($rawBenefitsEn as $i => $benEn) {
                    if ($count >= 3) break;
                    $benAr = $rawBenefitsAr[$i] ?? $benEn;

                    $cleanEn = trim((string)$benEn);
                    if (preg_match('/^([^:\.\(\–\-]{3,38})/u', $cleanEn, $matches)) {
                        $shortEn = trim($matches[1]);
                    } else {
                        $shortEn = \Illuminate\Support\Str::limit($cleanEn, 35, '');
                    }

                    $cleanAr = trim((string)$benAr);
                    if (preg_match('/^([^:\.\(\–\-]{3,38})/u', $cleanAr, $mAr)) {
                        $shortAr = trim($mAr[1]);
                    } else {
                        $shortAr = \Illuminate\Support\Str::limit($cleanAr, 35, '');
                    }

                    $defaultBadges[] = [
                        'id' => 'b_' . ($count + 1),
                        'position' => 'top_right',
                        'icon' => $icons[$count % count($icons)],
                        'text_en' => strtoupper($shortEn),
                        'text_ar' => $shortAr,
                        'full_en' => $cleanEn,
                        'full_ar' => $cleanAr,
                        'style' => 'glass',
                    ];
                    $count++;
                }
            } else {
                $defaultBadges = [
                    ['id' => 'b1', 'position' => 'top_right', 'icon' => 'fa-brain', 'text_en' => 'SUPPORTS MEMORY', 'text_ar' => 'يدعم الذاكرة', 'style' => 'pill'],
                    ['id' => 'b2', 'position' => 'top_right', 'icon' => 'fa-lightbulb', 'text_en' => 'ENHANCES FOCUS', 'text_ar' => 'يعزز التركيز الذهني', 'style' => 'pill'],
                    ['id' => 'b3', 'position' => 'top_right', 'icon' => 'fa-gear', 'text_en' => 'BOOSTS MENTAL PERFORMANCE', 'text_ar' => 'يرفع الأداء الإدراكي', 'style' => 'pill'],
                ];
            }

            // Standard laboratory certified seal
            $defaultBadges[] = [
                'id' => 'b_hplc',
                'position' => 'bottom_left',
                'icon' => 'fa-check-double',
                'text_en' => 'HPLC TRIPLE-ASSAYED',
                'text_ar' => 'معاير ومفحوص مخبرياً (HPLC)',
                'style' => 'pulse_dot',
            ];

            $badges = $defaultBadges;
        }

        $titleEn = trim((string) ($settings['title_en'] ?? ''));
        $titleAr = trim((string) ($settings['title_ar'] ?? ''));
        $subtitleEn = trim((string) ($settings['subtitle_en'] ?? ''));
        $subtitleAr = trim((string) ($settings['subtitle_ar'] ?? ''));

        return [
            'is_visible' => (bool) $isVisible,
            'responsive_class' => $responsiveClass,
            'enabled_desktop' => (bool) $enabledDesktop,
            'enabled_mobile' => (bool) $enabledMobile,
            'title' => $isRtl ? ($titleAr ?: $titleEn) : ($titleEn ?: $titleAr),
            'title_en' => $titleEn,
            'title_ar' => $titleAr,
            'subtitle' => $isRtl ? ($subtitleAr ?: $subtitleEn) : ($subtitleEn ?: $subtitleAr),
            'subtitle_en' => $subtitleEn,
            'subtitle_ar' => $subtitleAr,
            'watermark_enabled' => (bool) $watermarkEnabled,
            'watermark_en' => $watermarkEn,
            'watermark_ar' => $watermarkAr,
            'watermark' => $isRtl && !empty($watermarkAr) ? $watermarkAr : $watermarkEn,
            'badges' => is_array($badges) ? array_values($badges) : [],
            'badges_customized' => !empty($settings['badges_customized']) || array_key_exists('badges', $settings),
        ];
    }

    /**
     * Get Commercial Buy Box and Trust Badges Configuration.
     */
    public function getBuyBoxConfig(): array
    {
        $settings = is_array($this->section_settings) ? ($this->section_settings['buy_box'] ?? []) : [];
        $isRtl = app()->getLocale() === 'ar';

        $stockStatusEn = !empty($settings['stock_status_en']) ? $settings['stock_status_en'] : 'In Stock • Cold-Chain Ready';
        $stockStatusAr = !empty($settings['stock_status_ar']) ? $settings['stock_status_ar'] : 'متوفر في المستودع • جاهز للشحن المبرد';

        $saveBadgeEn = !empty($settings['save_badge_en']) ? $settings['save_badge_en'] : 'SAVE 15% TODAY';
        $saveBadgeAr = !empty($settings['save_badge_ar']) ? $settings['save_badge_ar'] : 'وفّر 15% اليوم';

        $btnAddCartEn = !empty($settings['btn_add_cart_en']) ? $settings['btn_add_cart_en'] : Setting::get('btn_buy_now_text_en', 'ADD TO CLINICAL PROTOCOL');
        $btnAddCartAr = !empty($settings['btn_add_cart_ar']) ? $settings['btn_add_cart_ar'] : Setting::get('btn_buy_now_text_ar', 'إضافة إلى السلة والبروتوكول');

        $btnBuyNowEn = !empty($settings['btn_buy_now_en']) ? $settings['btn_buy_now_en'] : 'ORDER & INSTANT CHECKOUT';
        $btnBuyNowAr = !empty($settings['btn_buy_now_ar']) ? $settings['btn_buy_now_ar'] : 'طلب المستحضر والشراء السريع';

        $ctaSubtextEn = !empty($settings['cta_subtext_en']) ? $settings['cta_subtext_en'] : Setting::get('btn_buy_now_subtext_en', 'Clinically Verified Formulation • 100% Purity');
        $ctaSubtextAr = !empty($settings['cta_subtext_ar']) ? $settings['cta_subtext_ar'] : Setting::get('btn_buy_now_subtext_ar', 'تركيبة سريرية موثقة • نقاء دوائي 100%');

        $guaranteeDays = (int) ($settings['guarantee_days'] ?? 30);
        $guaranteeTextEn = !empty($settings['guarantee_text_en']) ? $settings['guarantee_text_en'] : "{$guaranteeDays}-Day Clinical Refund";
        $guaranteeTextAr = !empty($settings['guarantee_text_ar']) ? $settings['guarantee_text_ar'] : "{$guaranteeDays} يوماً استرداد كامل";
        $guaranteeTitleEn = !empty($settings['guarantee_title_en']) ? $settings['guarantee_title_en'] : 'Satisfaction Guarantee:';
        $guaranteeTitleAr = !empty($settings['guarantee_title_ar']) ? $settings['guarantee_title_ar'] : 'ضمان الرضا الطبي:';

        $qtyLabelEn = !empty($settings['qty_label_en']) ? $settings['qty_label_en'] : 'QUANTITY:';
        $qtyLabelAr = !empty($settings['qty_label_ar']) ? $settings['qty_label_ar'] : 'الكمية:';
        $showBuyNow = !empty($settings['show_buy_now']);

        $trustBadgesCustomized = !empty($settings['trust_badges_customized']) || array_key_exists('trust_badges', $settings);
        $trustBadges = $settings['trust_badges'] ?? null;
        if (!$trustBadgesCustomized && (!is_array($trustBadges) || empty($trustBadges))) {
            $trustBadges = [
                ['icon' => 'fa-check-double', 'text_en' => 'Triple HPLC Assayed', 'text_ar' => 'فحص HPLC ثلاثي'],
                ['icon' => 'fa-shield-virus', 'text_en' => 'Heavy Metal Screened', 'text_ar' => 'خالٍ من الملوثات والسموم'],
                ['icon' => 'fa-dna', 'text_en' => '100% Non-GMO & Vegan', 'text_ar' => 'نباتي غير معدل وراثياً'],
            ];
        } elseif (!is_array($trustBadges)) {
            $trustBadges = [];
        }

        return [
            'enabled_desktop' => (bool) ($settings['enabled_desktop'] ?? true),
            'enabled_mobile' => (bool) ($settings['enabled_mobile'] ?? true),
            'stock_status' => $isRtl ? $stockStatusAr : $stockStatusEn,
            'stock_status_en' => $stockStatusEn,
            'stock_status_ar' => $stockStatusAr,
            'save_badge' => $isRtl ? $saveBadgeAr : $saveBadgeEn,
            'save_badge_en' => $saveBadgeEn,
            'save_badge_ar' => $saveBadgeAr,
            'qty_label' => $isRtl ? $qtyLabelAr : $qtyLabelEn,
            'qty_label_en' => $settings['qty_label_en'] ?? '',
            'qty_label_ar' => $settings['qty_label_ar'] ?? '',
            'btn_add_cart' => $isRtl ? $btnAddCartAr : $btnAddCartEn,
            'btn_add_cart_en' => $btnAddCartEn,
            'btn_add_cart_ar' => $btnAddCartAr,
            'show_buy_now' => $showBuyNow,
            'btn_buy_now' => $isRtl ? $btnBuyNowAr : $btnBuyNowEn,
            'btn_buy_now_en' => $btnBuyNowEn,
            'btn_buy_now_ar' => $btnBuyNowAr,
            'cta_subtext' => $isRtl ? $ctaSubtextAr : $ctaSubtextEn,
            'cta_subtext_en' => $ctaSubtextEn,
            'cta_subtext_ar' => $ctaSubtextAr,
            'guarantee_days' => $guaranteeDays,
            'guarantee_text' => $isRtl ? $guaranteeTextAr : $guaranteeTextEn,
            'guarantee_text_en' => $guaranteeTextEn,
            'guarantee_text_ar' => $guaranteeTextAr,
            'guarantee_title' => $isRtl ? $guaranteeTitleAr : $guaranteeTitleEn,
            'guarantee_title_en' => $guaranteeTitleEn,
            'guarantee_title_ar' => $guaranteeTitleAr,
            'trust_badges' => array_values($trustBadges),
            'trust_badges_customized' => $trustBadgesCustomized,
        ];
    }

    /**
     * Get Protocol Duration Tiers Configuration (Multi-packs, duration plans, discounts).
     */
    public function getProtocolDurationsConfig(): array
    {
        $settings = is_array($this->section_settings) ? ($this->section_settings['protocol_durations'] ?? []) : [];
        $isRtl = app()->getLocale() === 'ar';

        $enabledDesktop = array_key_exists('enabled_desktop', $settings) ? (bool) $settings['enabled_desktop'] : true;
        $enabledMobile = array_key_exists('enabled_mobile', $settings) ? (bool) $settings['enabled_mobile'] : true;

        $isVisible = $enabledDesktop || $enabledMobile;
        $responsiveClass = '';
        if (!$enabledDesktop && !$enabledMobile) {
            $responsiveClass = 'hidden';
            $isVisible = false;
        } elseif ($enabledDesktop && !$enabledMobile) {
            $responsiveClass = 'hidden md:block';
        } elseif (!$enabledDesktop && $enabledMobile) {
            $responsiveClass = 'block md:hidden';
        }

        $rawHeadingEn = trim((string) ($settings['heading_en'] ?? ($settings['title_en'] ?? '')));
        $rawHeadingAr = trim((string) ($settings['heading_ar'] ?? ($settings['title_ar'] ?? '')));
        $headingEn = $rawHeadingEn !== '' ? $rawHeadingEn : 'SELECT PROTOCOL DURATION:';
        $headingAr = $rawHeadingAr !== '' ? $rawHeadingAr : 'اختر خطة البروتوكول العلاجي:';

        $rawSubheadingEn = trim((string) ($settings['subheading_en'] ?? ($settings['subtitle_en'] ?? '')));
        $rawSubheadingAr = trim((string) ($settings['subheading_ar'] ?? ($settings['subtitle_ar'] ?? '')));
        $subheadingEn = $rawSubheadingEn !== '' ? $rawSubheadingEn : 'Controlled Protocol Pricing';
        $subheadingAr = $rawSubheadingAr !== '' ? $rawSubheadingAr : 'تسعير بروتوكولي مدروس';

        $tiers = $settings['tiers'] ?? null;
        if ($tiers === null) {
            // Smart Fallback only when duration tiers have never been initialized
            $tiers = [
                [
                    'id' => 'tier_30',
                    'title_en' => '30-Day Starter',
                    'title_ar' => 'بروتوكول 30 يوماً (البداية)',
                    'multiplier' => 1,
                    'discount_type' => 'percentage',
                    'discount_value' => 0,
                    'badge_en' => '1x',
                    'badge_ar' => 'عبوة واحدة',
                    'serving_en' => '30 Tablets (Serving: 1 Tablet Daily)',
                    'serving_ar' => '30 قرصاً (الجرعة: قرص واحد يومياً)',
                    'is_recommended' => false,
                ],
                [
                    'id' => 'tier_90',
                    'title_en' => '90-Day Cellular',
                    'title_ar' => 'بروتوكول 90 يوماً (التجديد الخلوي)',
                    'multiplier' => 3,
                    'discount_type' => 'percentage',
                    'discount_value' => 15,
                    'badge_en' => 'SAVE 15%',
                    'badge_ar' => 'توفير 15%',
                    'serving_en' => '3 Complete Bottles (Recommended)',
                    'serving_ar' => '3 عبوات كاملة (البروتوكول الموصى به)',
                    'is_recommended' => true,
                ],
            ];
        }

        // Calculate pricing for each tier based on current product base price
        $basePrice = (float) ($this->sale_price ?: $this->price ?: 58.00);
        $originalUnit = (float) ($this->price ?: $basePrice);
        $calculatedTiers = [];

        if (is_array($tiers)) {
            foreach ($tiers as $tier) {
                if (!is_array($tier) || empty($tier['multiplier'])) continue;
                $multiplier = max(1, (int) ($tier['multiplier'] ?? 1));
                $rawTotal = $basePrice * $multiplier;
                $regularTotal = $originalUnit * $multiplier;
                $discType = $tier['discount_type'] ?? 'percentage';
                $discVal = (float) ($tier['discount_value'] ?? 0);

                $discAmount = ($discType === 'percentage') ? ($rawTotal * $discVal / 100.0) : min($rawTotal, $discVal);
                $finalPrice = max(0, $rawTotal - $discAmount);
                $totalSavings = max(0, $regularTotal - $finalPrice);
                $effectiveSavings = ($totalSavings > 0) ? $totalSavings : $discAmount;
                $unitPrice = $multiplier > 0 ? round($finalPrice / $multiplier, 2) : $finalPrice;
                $discPct = ($discType === 'percentage') ? round($discVal) : ($regularTotal > 0 ? round(($effectiveSavings / $regularTotal) * 100) : 0);

                $calculatedTiers[] = array_merge($tier, [
                    'multiplier' => $multiplier,
                    'raw_total' => round($rawTotal, 2),
                    'regular_total' => round($regularTotal, 2),
                    'discount_amount' => round($discAmount, 2),
                    'total_savings' => round($effectiveSavings, 2),
                    'discount_percent' => $discPct,
                    'has_discount' => ($effectiveSavings > 0.01),
                    'final_price' => round($finalPrice, 2),
                    'unit_price' => $unitPrice,
                    'display_title' => $isRtl && !empty($tier['title_ar']) ? $tier['title_ar'] : ($tier['title_en'] ?? ''),
                    'display_badge' => $isRtl && !empty($tier['badge_ar']) ? $tier['badge_ar'] : ($tier['badge_en'] ?? ''),
                    'display_serving' => $isRtl && !empty($tier['serving_ar']) ? $tier['serving_ar'] : ($tier['serving_en'] ?? ''),
                ]);
            }
        }

        return [
            'is_visible' => (bool) $isVisible,
            'responsive_class' => $responsiveClass,
            'enabled_desktop' => (bool) $enabledDesktop,
            'enabled_mobile' => (bool) $enabledMobile,
            'title' => $isRtl ? $headingAr : $headingEn,
            'title_en' => $headingEn,
            'title_ar' => $headingAr,
            'subtitle' => $isRtl ? $subheadingAr : $subheadingEn,
            'subtitle_en' => $subheadingEn,
            'subtitle_ar' => $subheadingAr,
            'heading' => $isRtl ? $headingAr : $headingEn,
            'heading_en' => $headingEn,
            'heading_ar' => $headingAr,
            'subheading' => $isRtl ? $subheadingAr : $subheadingEn,
            'subheading_en' => $subheadingEn,
            'subheading_ar' => $subheadingAr,
            'tiers' => $calculatedTiers,
        ];
    }

    /**
     * Get Custom Free-Form Modular Blocks (FAQs, rich text, features grid).
     */
    public function getCustomBlocksConfig(): array
    {
        $blocks = is_array($this->section_settings) ? ($this->section_settings['custom_blocks'] ?? []) : [];
        return is_array($blocks) ? array_values($blocks) : [];
    }

    /**
     * Get validated, responsive product detail footer and trust configuration.
     *
     * @return array
     */
    public function getFooterConfig(): array
    {
        $settings = is_array($this->section_settings) ? ($this->section_settings['footer'] ?? []) : [];
        $isRtl = app()->getLocale() === 'ar';

        $globalEnabled = (bool) Setting::get("pdetail_footer_enabled", true);

        $enabledDesktop = array_key_exists('enabled_desktop', $settings)
            ? (bool) $settings['enabled_desktop']
            : $globalEnabled;

        $enabledMobile = array_key_exists('enabled_mobile', $settings)
            ? (bool) $settings['enabled_mobile']
            : $globalEnabled;

        $isVisible = $globalEnabled && ($enabledDesktop || $enabledMobile);

        $responsiveClass = '';
        if (!$enabledDesktop && !$enabledMobile) {
            $responsiveClass = 'hidden';
            $isVisible = false;
        } elseif ($enabledDesktop && !$enabledMobile) {
            $responsiveClass = 'hidden md:block';
        } elseif (!$enabledDesktop && $enabledMobile) {
            $responsiveClass = 'block md:hidden';
        }

        // Custom section title overrides
        $titleEn = trim((string) ($settings['title_en'] ?? ''));
        $titleAr = trim((string) ($settings['title_ar'] ?? ''));
        $subtitleEn = trim((string) ($settings['subtitle_en'] ?? ''));
        $subtitleAr = trim((string) ($settings['subtitle_ar'] ?? ''));

        // Custom mission/tagline text
        $taglineEn = trim($settings['tagline_en'] ?? '');
        $taglineAr = trim($settings['tagline_ar'] ?? '');
        $tagline = $isRtl && !empty($taglineAr) ? $taglineAr : ($taglineEn ?: $taglineAr);

        // Custom Disclaimer (FDA/SFDA regulatory remark)
        $disclaimerEn = trim($settings['disclaimer_en'] ?? '');
        $disclaimerAr = trim($settings['disclaimer_ar'] ?? '');
        $disclaimer = $isRtl && !empty($disclaimerAr) ? $disclaimerAr : ($disclaimerEn ?: $disclaimerAr);

        // Custom CTA Banner (e.g. Longevity Consultation, Support Hotline, etc.)
        $ctaEnabled = !empty($settings['cta_enabled']);
        $ctaBadgeEn = trim($settings['cta_badge_en'] ?? '');
        $ctaBadgeAr = trim($settings['cta_badge_ar'] ?? '');
        $ctaBadge = $isRtl && !empty($ctaBadgeAr) ? $ctaBadgeAr : ($ctaBadgeEn ?: $ctaBadgeAr);
        $ctaTitleEn = trim($settings['cta_title_en'] ?? '');
        $ctaTitleAr = trim($settings['cta_title_ar'] ?? '');
        $ctaTitle = $isRtl && !empty($ctaTitleAr) ? $ctaTitleAr : ($ctaTitleEn ?: $ctaTitleAr);
        $ctaDescEn = trim($settings['cta_desc_en'] ?? '');
        $ctaDescAr = trim($settings['cta_desc_ar'] ?? '');
        $ctaDesc = $isRtl && !empty($ctaDescAr) ? $ctaDescAr : ($ctaDescEn ?: $ctaDescAr);
        $ctaBtnTextEn = trim($settings['cta_btn_text_en'] ?? '');
        $ctaBtnTextAr = trim($settings['cta_btn_text_ar'] ?? '');
        $ctaBtnText = $isRtl && !empty($ctaBtnTextAr) ? $ctaBtnTextAr : ($ctaBtnTextEn ?: $ctaBtnTextAr);
        $ctaBtnUrl = trim($settings['cta_btn_url'] ?? '');

        // Toggles
        $showSocialLinks = array_key_exists('show_social_links', $settings) ? (bool) $settings['show_social_links'] : true;
        $showExploreLinks = array_key_exists('show_explore_links', $settings) ? (bool) $settings['show_explore_links'] : true;
        $showSupportLinks = array_key_exists('show_support_links', $settings) ? (bool) $settings['show_support_links'] : true;
        $showMapReplay = array_key_exists('show_map_replay', $settings) ? (bool) $settings['show_map_replay'] : true;
        $showDisclaimer = array_key_exists('show_disclaimer', $settings) ? (bool) $settings['show_disclaimer'] : true;

        return [
            'is_visible' => $isVisible,
            'enabled_desktop' => $enabledDesktop,
            'enabled_mobile' => $enabledMobile,
            'responsive_class' => $responsiveClass,
            'title' => $isRtl ? ($titleAr ?: $titleEn) : ($titleEn ?: $titleAr),
            'title_en' => $titleEn,
            'title_ar' => $titleAr,
            'subtitle' => $isRtl ? ($subtitleAr ?: $subtitleEn) : ($subtitleEn ?: $subtitleAr),
            'subtitle_en' => $subtitleEn,
            'subtitle_ar' => $subtitleAr,
            'tagline' => $tagline,
            'tagline_en' => $taglineEn,
            'tagline_ar' => $taglineAr,
            'disclaimer' => $disclaimer,
            'disclaimer_en' => $disclaimerEn,
            'disclaimer_ar' => $disclaimerAr,
            'cta_enabled' => $ctaEnabled,
            'cta_badge' => $ctaBadge,
            'cta_badge_en' => $ctaBadgeEn,
            'cta_badge_ar' => $ctaBadgeAr,
            'cta_title' => $ctaTitle,
            'cta_title_en' => $ctaTitleEn,
            'cta_title_ar' => $ctaTitleAr,
            'cta_desc' => $ctaDesc,
            'cta_desc_en' => $ctaDescEn,
            'cta_desc_ar' => $ctaDescAr,
            'cta_btn_text' => $ctaBtnText,
            'cta_btn_text_en' => $ctaBtnTextEn,
            'cta_btn_text_ar' => $ctaBtnTextAr,
            'cta_btn_url' => $ctaBtnUrl,
            'show_social_links' => $showSocialLinks,
            'show_explore_links' => $showExploreLinks,
            'show_support_links' => $showSupportLinks,
            'show_map_replay' => $showMapReplay,
            'show_disclaimer' => $showDisclaimer,
            'theme' => in_array($settings['theme'] ?? '', ['default', 'dark', 'light'], true) ? $settings['theme'] : 'default',
        ];
    }

    /**
     * Get calculated Synergistic Protocol Bundle data for storefront display & 1-click cart addition.
     */
    public function getSynergisticBundle(): ?array
    {
        $relatedConfig = $this->getSectionConfig('related');
        $bundle = $relatedConfig['bundle'] ?? null;

        if (empty($bundle) || empty($bundle['enabled']) || empty($bundle['product_ids'])) {
            return null;
        }

        $bundleProducts = self::whereIn('id', $bundle['product_ids'])
            ->where('id', '!=', $this->id)
            ->active()
            ->get();

        if ($bundleProducts->isEmpty()) {
            return null;
        }

        $allProducts = collect([$this])->concat($bundleProducts);
        $totalOriginalPrice = $allProducts->sum(fn($p) => (float) ($p->sale_price ?: $p->price));

        $discountValue = (float) ($bundle['discount_value'] ?? 15.0);
        $discountType = $bundle['discount_type'] ?? 'percentage';

        if ($discountType === 'percentage') {
            $discountAmount = ($totalOriginalPrice * $discountValue) / 100.0;
        } else {
            $discountAmount = min($totalOriginalPrice, $discountValue);
        }

        $bundleFinalPrice = max(0, $totalOriginalPrice - $discountAmount);
        $savingsPercentage = $totalOriginalPrice > 0 ? round(($discountAmount / $totalOriginalPrice) * 100) : 0;

        $isRtl = app()->getLocale() === 'ar';
        $bLoc = function (string $key, string $defEn, string $defAr) use ($bundle, $isRtl): string {
            $en = trim((string) ($bundle["{$key}_en"] ?? ''));
            $ar = trim((string) ($bundle["{$key}_ar"] ?? ''));
            if ($isRtl) {
                return $ar !== '' ? $ar : ($en !== '' ? $en : $defAr);
            }
            return $en !== '' ? $en : ($ar !== '' ? $ar : $defEn);
        };

        $badge = $bLoc(
            'badge',
            "Save {$savingsPercentage}% with Protocol",
            "وفر {$savingsPercentage}% مع البروتوكول"
        );

        return [
            'enabled' => true,
            'primary' => $this,
            'items' => $bundleProducts,
            'all_products' => $allProducts,
            'total_original' => $totalOriginalPrice,
            'discount_amount' => $discountAmount,
            'final_price' => $bundleFinalPrice,
            'savings_percentage' => $savingsPercentage,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'badge' => $badge,
            'synergy_pill' => $bLoc('synergy_pill', 'Clinically Validated Synergy', 'تكامل حيوي موثق سريرياً'),
            'title' => $bLoc('title', 'Recommended Synergistic Protocol Bundle', 'بروتوكول التكامل الحيوي الموصى به (خصم تلقائي)'),
            'subtitle' => $bLoc(
                'subtitle',
                'Achieve enhanced metabolic longevity and bio-cellular efficacy by combining complementary formulations together at a controlled protocol discount.',
                'احصل على أقصى توافر حيوي ونتائج ممتدة عبر دمج المستحضرات التكميلية المتوافقة مع هذا المستحضر بخصم منسق خاص.'
            ),
            'primary_tag' => $bLoc('primary_tag', 'PRIMARY', 'المستحضر الأساسي'),
            'original_total_label' => $bLoc('original_total_label', 'Original Total:', 'المجموع الأصلي للمستحضرات:'),
            'discount_label' => $bLoc('discount_label', 'Protocol Bundle Savings:', 'خصم باقة البروتوكول:'),
            'final_price_label' => $bLoc('final_price_label', 'Bundle Price:', 'السعر النهائي للباقة:'),
            'cta_text' => $bLoc('cta_text', '', ''),
            'cta_subtext' => $bLoc('cta_subtext', 'Controlled discount applied instantly', 'تطبق نسبة الخصم تلقائياً عند الدفع'),
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('primary_image')
            ->singleFile();

        $this->addMediaCollection('gallery');

        $this->addMediaCollection('documents');
    }
}
