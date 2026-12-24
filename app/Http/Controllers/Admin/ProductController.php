<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductRecipeItem;
use App\Models\RawMaterial;
use App\Models\Setting;
use App\Services\Product\ProductPersistenceService;
use App\Services\Product\ProductSectionSettingsService;
use App\Services\TaxService;
use App\View\ViewModels\CategoryViewModel;
use App\View\ViewModels\ProductViewModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $categoryId = $request->query('category_id');

        $query = Product::with('category')->latest();

        $status = $request->query('status');
        $isTrashed = $status === 'trashed';

        if ($isTrashed) {
            $query->onlyTrashed();
        } else {
            if ($status && in_array($status, ['active', 'inactive', 'out_of_stock', 'low_stock'])) {
                if ($status === 'out_of_stock') {
                    $query->where('stock_online', '<=', 0);
                } elseif ($status === 'low_stock') {
                    $query->where('stock_online', '>', 0)->whereColumn('stock_online', '<=', 'low_stock_threshold');
                } else {
                    $query->where('status', $status);
                }
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name_en', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $trashedCount = Product::onlyTrashed()->count();
        $activeCount = Product::count();
        $dbProducts = $query->paginate(15)->withQueryString();

        $totalDbCount = Product::withTrashed()->count();

        if ($totalDbCount > 0) {
            $products = $dbProducts->map(function ($p) {
                return [
                    'id' => $p->id,
                    'slug' => $p->slug,
                    'name_en' => $p->name_en,
                    'name_ar' => $p->name_ar,
                    'sku' => $p->sku,
                    'barcode' => $p->barcode ?? '6281100' . rand(1000, 9999),
                    'category_en' => $p->category?->name_en ?? 'Cellular Longevity',
                    'category_name_en' => $p->category?->name_en ?? 'Cellular Longevity',
                    'category_id' => $p->category_id,
                    'price' => (float) $p->price,
                    'sale_price' => $p->sale_price ? (float) $p->sale_price : null,
                    'cost_price' => (float) $p->cost_price,
                    'stock_online' => $p->stock_online,
                    'low_stock_threshold' => $p->low_stock_threshold ?? 10,
                    'status' => $p->status ?? 'active',
                    'show_on_landing' => (bool) ($p->show_on_landing ?? true),
                    'landing_order' => (int) ($p->landing_order ?? 0),
                    'landing_badge_en' => $p->landing_badge_en ?? '',
                    'landing_badge_ar' => $p->landing_badge_ar ?? '',
                    'image' => $p->primary_image_url,
                    'deleted_at' => $p->deleted_at,
                ];
            })->toArray();
            $currentPage = $dbProducts->currentPage();
            $totalPages = $dbProducts->lastPage();
        } else {
            $products = ProductViewModel::all();
            $currentPage = 1;
            $totalPages = 1;
        }

        $dbCategories = Category::all();
        $categories = $dbCategories->isNotEmpty() ? $dbCategories->toArray() : CategoryViewModel::all();

        $landingSettings = [
            'landing_featured_products_enabled' => (bool) (\App\Models\Setting::get('landing_featured_products_enabled', true)),
            'landing_products_badge_en' => \App\Models\Setting::get('landing_products_badge_en', 'CLINICAL FORMULATIONS'),
            'landing_products_badge_ar' => \App\Models\Setting::get('landing_products_badge_ar', 'التركيبات الطبية السريرية'),
            'landing_products_title_en' => \App\Models\Setting::get('landing_products_title_en', 'Engineered for Systemic Longevity & Vitality'),
            'landing_products_title_ar' => \App\Models\Setting::get('landing_products_title_ar', 'مصممة خصيصاً للصحة الخلوية وطول العمر المديد'),
            'landing_products_subtitle_en' => \App\Models\Setting::get('landing_products_subtitle_en', 'Targeted botanical bio-compounds designed to support cellular repair, cognitive sharpness, and daily metabolic energy.'),
            'landing_products_subtitle_ar' => \App\Models\Setting::get('landing_products_subtitle_ar', 'مركبات نباتية نشطة بيولوجياً تستهدف تحفيز الترميم الخلوي، تعزيز صفاء الذهن، ودعم الطاقة الأيضية اليومية.'),
            'landing_products_limit' => (int) \App\Models\Setting::get('landing_products_limit', 6),
            'landing_products_cta_text_en' => \App\Models\Setting::get('landing_products_cta_text_en', 'VIEW ALL FORMULATIONS'),
            'landing_products_cta_text_ar' => \App\Models\Setting::get('landing_products_cta_text_ar', 'عرض جميع المستحضرات'),
        ];

        $landingProductsCount = Product::active()->where('show_on_landing', true)->count();

        $detailsSettings = $this->getGlobalDetailsSettings();
        $buttonSettings = $this->getGlobalButtonSettings();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categories,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'totalCount' => $totalDbCount > 0 ? $dbProducts->total() : count($products),
            'trashedCount' => $trashedCount,
            'activeCount' => $activeCount,
            'isTrashed' => $isTrashed,
            'currentStatus' => $status,
            'landingSettings' => $landingSettings,
            'landingProductsCount' => $landingProductsCount,
            'detailsSettings' => $detailsSettings,
            'buttonSettings' => $buttonSettings,
        ]);
    }

    public function create(): View
    {
        $dbCategories = Category::all();
        $categories = $dbCategories->isNotEmpty() ? $dbCategories->toArray() : CategoryViewModel::all();

        // Default dynamic tax calculation for a starting price
        $taxInfo = TaxService::breakdownPrice(68.00, 22.00);

        return view('admin.products.create', [
            'product' => new Product(),
            'categories' => $categories,
            'taxInfo' => $taxInfo,
            'detailsSettings' => $this->getGlobalDetailsSettings(),
            'rawMaterials' => RawMaterial::where('is_active', true)->orderBy('name_en')->get(),
            'allProducts' => Product::active()->select('id', 'name_en', 'name_ar', 'price', 'sale_price', 'image', 'sku')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        try {
            $product = ProductPersistenceService::getInstance()->createProduct($request->validated(), $request);

            return redirect()->route('admin.products.index')
                ->with('success', app()->getLocale() === 'ar'
                    ? "تم تسجيل وإدراج التركيبة الحيوية [{$product->name_ar}] في الكتالوج بنجاح!"
                    : "Bioceutical formulation [{$product->name_en}] successfully registered in catalog!");
        } catch (\Throwable $e) {
            \Log::error('Product store failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->back()->withInput()->with('error', $this->formatUserFriendlyErrorMessage($e));
        }
    }

    public function show(int $id): View
    {
        $dbProduct = Product::with(['category', 'inventoryItems', 'inventoryMovements'])->find($id);

        if ($dbProduct) {
            $product = [
                'id' => $dbProduct->id,
                'slug' => $dbProduct->slug,
                'name_en' => $dbProduct->name_en,
                'name_ar' => $dbProduct->name_ar,
                'sku' => $dbProduct->sku,
                'barcode' => $dbProduct->barcode ?? '6281100' . rand(1000, 9999),
                'category_en' => $dbProduct->category?->name_en ?? 'Cellular Longevity',
                'category_name_en' => $dbProduct->category?->name_en ?? 'Cellular Longevity',
                'category_id' => $dbProduct->category_id,
                'price' => (float) $dbProduct->price,
                'sale_price' => $dbProduct->sale_price ? (float) $dbProduct->sale_price : null,
                'cost_price' => (float) $dbProduct->cost_price,
                'stock_online' => $dbProduct->stock_online,
                'low_stock_threshold' => $dbProduct->low_stock_threshold ?? 10,
                'status' => $dbProduct->status ?? 'active',
                'image' => $dbProduct->primary_image_url,
                'short_description_en' => $dbProduct->short_description_en,
                'description_en' => $dbProduct->description_en,
                'ingredients' => is_array($dbProduct->ingredients) ? $dbProduct->ingredients : (is_string($dbProduct->ingredients) ? (json_decode($dbProduct->ingredients, true) ?: []) : []),
                'science_en' => $dbProduct->science_en,
                'science_ar' => $dbProduct->science_ar,
                'benefits_en' => $dbProduct->benefits_en,
                'benefits_ar' => $dbProduct->benefits_ar,
                'section_settings' => $dbProduct->section_settings ?? [],
            ];
        } else {
            $product = ProductViewModel::find($id);
        }

        if (!$product) {
            abort(404);
        }

        return view('admin.products.show', [
            'product' => $product,
        ]);
    }

    public function edit(int|string $id): View
    {
        if (!ctype_digit((string) $id)) {
            abort(404);
        }
        $id = (int) $id;
        $dbProduct = Product::with(['category', 'inventoryItems'])->find($id);

        if ($dbProduct) {
            $product = [
                'id' => $dbProduct->id,
                'slug' => $dbProduct->slug,
                'name_en' => $dbProduct->name_en,
                'name_ar' => $dbProduct->name_ar,
                'tagline_en' => $dbProduct->tagline_en,
                'tagline_ar' => $dbProduct->tagline_ar,
                'sku' => $dbProduct->sku,
                'barcode' => $dbProduct->barcode ?? '6281100' . rand(1000, 9999),
                'category_en' => $dbProduct->category?->name_en ?? 'Cellular Longevity',
                'category_id' => $dbProduct->category_id,
                'subcategory_en' => $dbProduct->subcategory_en,
                'subcategory_ar' => $dbProduct->subcategory_ar,
                'brand' => $dbProduct->brand ?? 'Blue Zone Bioceuticals',
                'target_gender' => $dbProduct->target_gender ?? 'Unisex',
                'age_group' => $dbProduct->age_group ?? '18+',
                'product_size' => $dbProduct->product_size ?? '60 Vegetable Capsules',
                'price' => (float) $dbProduct->price,
                'sale_price' => $dbProduct->sale_price ? (float) $dbProduct->sale_price : null,
                'cost_price' => (float) $dbProduct->cost_price,
                'stock_online' => $dbProduct->stock_online,
                'low_stock_threshold' => $dbProduct->low_stock_threshold ?? 10,
                'status' => $dbProduct->status ?? 'active',
                'image' => $dbProduct->primary_image_url,
                'images' => $dbProduct->gallery_urls,
                'short_description_en' => $dbProduct->short_description_en,
                'short_description_ar' => $dbProduct->short_description_ar,
                'description_en' => $dbProduct->description_en,
                'description_ar' => $dbProduct->description_ar,
                'usage_en' => $dbProduct->usage_en,
                'usage_ar' => $dbProduct->usage_ar,
                'clinical_mechanism' => $dbProduct->clinical_mechanism,
                'formula_details' => $dbProduct->formula_details,
                'science_en' => $dbProduct->science_en,
                'science_ar' => $dbProduct->science_ar,
                'benefits_en' => is_array($dbProduct->benefits_en) ? implode("\n", $dbProduct->benefits_en) : ($dbProduct->benefits_en ?? ''),
                'benefits_ar' => is_array($dbProduct->benefits_ar) ? implode("\n", $dbProduct->benefits_ar) : ($dbProduct->benefits_ar ?? ''),
                'ingredients' => is_array($dbProduct->ingredients) ? $dbProduct->ingredients : [],
                'contraindications' => $dbProduct->contraindications,
                'warnings' => $dbProduct->warnings,
                'is_featured' => (bool) $dbProduct->is_featured,
                'is_best_seller' => (bool) $dbProduct->is_best_seller,
                'is_new' => (bool) $dbProduct->is_new,
                'enable_backorders' => (bool) $dbProduct->enable_backorders,
                'show_on_landing' => (bool) ($dbProduct->show_on_landing ?? true),
                'landing_order' => (int) ($dbProduct->landing_order ?? 0),
                'landing_badge_en' => $dbProduct->landing_badge_en ?? '',
                'landing_badge_ar' => $dbProduct->landing_badge_ar ?? '',
                'shelf_life_months' => (int) ($dbProduct->shelf_life_months ?? 24),
                'cost_calculation_mode' => $dbProduct->cost_calculation_mode ?? 'manual_locked',
                'packaging_overhead_cost' => (float) ($dbProduct->packaging_overhead_cost ?? 0.0),
                'labor_overhead_cost' => (float) ($dbProduct->labor_overhead_cost ?? 0.0),
                'bom_material_cost' => (float) $dbProduct->calculateBomMaterialCost(),
                'bom_total_cost' => (float) $dbProduct->calculateTotalBomCost(),
                'rating' => $dbProduct->rating !== null ? (float) $dbProduct->rating : 4.9,
                'reviews_count' => (int) ($dbProduct->reviews_count ?? 0),
                'section_settings' => is_array($dbProduct->section_settings) ? $dbProduct->section_settings : [],
            ];
        } else {
            $product = ProductViewModel::find($id);
            if ($product) {
                $product['science_en'] = $product['science_en'] ?? ($product['description_en'] ?? '');
                $product['science_ar'] = $product['science_ar'] ?? ($product['description_ar'] ?? '');
                $product['benefits_en'] = isset($product['benefits_en']) && is_array($product['benefits_en']) ? implode("\n", $product['benefits_en']) : ($product['benefits_en'] ?? '');
                $product['benefits_ar'] = isset($product['benefits_ar']) && is_array($product['benefits_ar']) ? implode("\n", $product['benefits_ar']) : ($product['benefits_ar'] ?? '');
                $product['ingredients'] = $product['ingredients'] ?? [];
                $product['clinical_mechanism'] = $product['clinical_mechanism'] ?? ($product['professional_info']['clinical_mechanism'] ?? '');
                $product['formula_details'] = $product['formula_details'] ?? ($product['professional_info']['formula_details'] ?? '');
                $product['contraindications'] = $product['contraindications'] ?? ($product['professional_info']['contraindications'] ?? '');
                $product['warnings'] = $product['warnings'] ?? ($product['professional_info']['warnings'] ?? '');
            }
        }

        if (!$product) {
            abort(404);
        }

        $dbCategories = Category::all();
        $categories = $dbCategories->isNotEmpty() ? $dbCategories->toArray() : CategoryViewModel::all();

        $taxInfo = TaxService::breakdownPrice(
            (float) ($product['price'] ?? 68.00),
            (float) ($product['cost_price'] ?? 22.00),
            isset($product['sale_price']) && $product['sale_price'] ? (float) $product['sale_price'] : null
        );

        $onlineStock = (int) ($dbProduct->stock_online ?? ($product['stock_online'] ?? 0));
        $centralStock = (int) ($dbProduct?->inventoryItems?->where('location_id', 'central_wh')->sum('current_stock') ?? 0);
        $totalStock = $onlineStock + $centralStock;

        $inventoryBreakdown = [
            'online' => $onlineStock,
            'central' => $centralStock,
            'total' => $totalStock,
            'valuation' => $totalStock * (float) ($product['price'] ?? 68.00),
        ];

        $locations = \App\Models\Location::where('is_active', true)->get();
        if ($locations->isEmpty()) {
            $locations = collect([
                (object) ['id' => 'online', 'name_en' => 'Online Fulfillment Hub', 'name_ar' => 'مستودع المتجر الإلكتروني', 'code' => 'LOC-ONL'],
                (object) ['id' => 'central_wh', 'name_en' => 'Central Quarantine Warehouse', 'name_ar' => 'المستودع المركزي الرئيسي', 'code' => 'LOC-CWH'],
            ]);
        }

        return view('admin.products.edit', [
            'product' => $product,
            'productModel' => $dbProduct,
            'recipeItems' => $dbProduct ? $dbProduct->recipeItems()->with('rawMaterial')->get() : collect(),
            'batches' => $dbProduct ? $dbProduct->batches()->orderBy('expiry_date', 'asc')->get() : collect(),
            'categories' => $categories,
            'taxInfo' => $taxInfo,
            'inventoryBreakdown' => $inventoryBreakdown,
            'locations' => $locations,
            'detailsSettings' => $this->getGlobalDetailsSettings(),
            'sectionSettings' => $dbProduct?->section_settings ?? ($product['section_settings'] ?? []),
            'rawMaterials' => RawMaterial::where('is_active', true)->orderBy('name_en')->get(),
            'allProducts' => Product::active()->select('id', 'name_en', 'name_ar', 'price', 'sale_price', 'image', 'sku')->where('id', '!=', $id)->get(),
        ]);
    }

    public function update(UpdateProductRequest $request, int $id): RedirectResponse
    {
        try {
            $product = Product::findOrFail($id);
            $product = ProductPersistenceService::getInstance()->updateProduct($product, $request->validated(), $request);

            return redirect()
                ->route('admin.products.index')
                ->with(
                    'success',
                    app()->getLocale() === 'ar'
                    ? "تم تحديث بيانات التركيبة [{$product->name_ar}] بنجاح!"
                    : "Bioceutical formulation [{$product->name_en}] updated successfully!"
                );
        } catch (\Throwable $e) {
            \Log::error("Product update failed for product {$id}: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->back()->withInput()->with('error', $this->formatUserFriendlyErrorMessage($e));
        }
    }


    public function destroy(int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $name = $product->name;
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', app()->getLocale() === 'ar'
                ? "تم نقل التركيبة [{$name}] إلى سلة المحذوفات بنجاح."
                : "Formulation [{$name}] moved to trash successfully.");
    }

    public function restore(int $id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $name = $product->name;
        $product->restore();

        return redirect()->route('admin.products.index', ['status' => 'trashed'])
            ->with('success', app()->getLocale() === 'ar'
                ? "تم استعادة التركيبة [{$name}] وإعادتها للكتالوج بنجاح!"
                : "Formulation [{$name}] restored to active catalog successfully!");
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $product = Product::withTrashed()->findOrFail($id);
        $name = $product->name;

        // Clean up linked inventory items
        InventoryItem::where('product_id', $product->id)->delete();
        InventoryMovement::where('product_id', $product->id)->delete();

        $product->forceDelete();

        return redirect()->route('admin.products.index', ['status' => 'trashed'])
            ->with('success', app()->getLocale() === 'ar'
                ? "تم الحذف النهائي للتركيبة [{$name}] وجميع سجلاتها المرتبطة نهائياً!"
                : "Formulation [{$name}] and all associated records permanently erased!");
    }

    /**
     * Parse and sanitize Our Science & Clinical fields before saving.
     */
    protected function formatScienceInputs(array &$data): void
    {
        ProductPersistenceService::getInstance()->formatScienceInputs($data);
    }

    /**
     * Normalize and sanitize per-product section settings via Singleton Service.
     */
    protected function formatSectionSettings(array &$data, Request $request, array $existing = []): void
    {
        $service = ProductSectionSettingsService::getInstance();
        $raw = $service->extractRawPayload($request, $data);
        if ($raw !== null) {
            $data['section_settings'] = $service->normalize($raw, $existing);
        }
    }

    /**
     * Update global landing page products showcase section settings.
     */
    public function updateLandingSectionSettings(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $request->validate([
            'landing_featured_products_enabled' => ['nullable'],
            'landing_products_badge_en' => ['nullable', 'string', 'max:150'],
            'landing_products_badge_ar' => ['nullable', 'string', 'max:150'],
            'landing_products_title_en' => ['nullable', 'string', 'max:255'],
            'landing_products_title_ar' => ['nullable', 'string', 'max:255'],
            'landing_products_subtitle_en' => ['nullable', 'string', 'max:500'],
            'landing_products_subtitle_ar' => ['nullable', 'string', 'max:500'],
            'landing_products_limit' => ['nullable', 'integer', 'min:0'],
            'landing_products_cta_text_en' => ['nullable', 'string', 'max:100'],
            'landing_products_cta_text_ar' => ['nullable', 'string', 'max:100'],
        ]);

        $enabled = $request->boolean('landing_featured_products_enabled');
        \App\Models\Setting::set('landing_featured_products_enabled', $enabled, 'landing', 'boolean');

        if ($request->has('landing_products_badge_en')) {
            \App\Models\Setting::set('landing_products_badge_en', $request->input('landing_products_badge_en', ''), 'landing');
        }
        if ($request->has('landing_products_badge_ar')) {
            \App\Models\Setting::set('landing_products_badge_ar', $request->input('landing_products_badge_ar', ''), 'landing');
        }
        if ($request->has('landing_products_title_en')) {
            \App\Models\Setting::set('landing_products_title_en', $request->input('landing_products_title_en', ''), 'landing');
        }
        if ($request->has('landing_products_title_ar')) {
            \App\Models\Setting::set('landing_products_title_ar', $request->input('landing_products_title_ar', ''), 'landing');
        }
        if ($request->has('landing_products_subtitle_en')) {
            \App\Models\Setting::set('landing_products_subtitle_en', $request->input('landing_products_subtitle_en', ''), 'landing');
        }
        if ($request->has('landing_products_subtitle_ar')) {
            \App\Models\Setting::set('landing_products_subtitle_ar', $request->input('landing_products_subtitle_ar', ''), 'landing');
        }
        if ($request->has('landing_products_limit')) {
            \App\Models\Setting::set('landing_products_limit', (int) $request->input('landing_products_limit', 6), 'landing', 'integer');
        }
        if ($request->has('landing_products_cta_text_en')) {
            \App\Models\Setting::set('landing_products_cta_text_en', $request->input('landing_products_cta_text_en', ''), 'landing');
        }
        if ($request->has('landing_products_cta_text_ar')) {
            \App\Models\Setting::set('landing_products_cta_text_ar', $request->input('landing_products_cta_text_ar', ''), 'landing');
        }

        \Illuminate\Support\Facades\Cache::flush();
        \App\Models\Setting::flushRuntimeCache();

        $message = app()->getLocale() === 'ar'
            ? 'تم حفظ وتحديث إعدادات قسم المنتجات بالصفحة الرئيسية بنجاح!'
            : 'Landing page products section configuration updated successfully!';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'enabled' => $enabled,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Quick AJAX toggle for displaying/hiding a specific product on the landing page.
     */
    public function toggleLandingVisibility(Request $request, int $id): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->show_on_landing = !$product->show_on_landing;
        $product->save();

        \Illuminate\Support\Facades\Cache::flush();
        \App\Models\Setting::flushRuntimeCache();

        $prodName = app()->getLocale() === 'ar' && !empty($product->name_ar) ? $product->name_ar : $product->name_en;
        $message = $product->show_on_landing
            ? (app()->getLocale() === 'ar' ? "تم إظهار المستحضر [{$prodName}] في قسم الصفحة الرئيسية بنجاح!" : "Formulation [{$prodName}] is now visible in the landing page products section!")
            : (app()->getLocale() === 'ar' ? "تم إخفاء المستحضر [{$prodName}] من قسم الصفحة الرئيسية!" : "Formulation [{$prodName}] is now hidden from the landing page products section!");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'show_on_landing' => (bool) $product->show_on_landing,
                'product_id' => $product->id,
                'product_name' => $prodName,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Toggle product publication status (Active <-> Inactive) with full system sync via ProductObserver.
     */
    public function toggleStatus(Request $request, int $id): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $product = Product::findOrFail($id);
        $newStatus = $product->isEffectivelyActive() ? 'inactive' : 'active';
        $product->status = $newStatus;
        $product->is_active = ($newStatus === 'active');
        $product->save();

        \Illuminate\Support\Facades\Cache::flush();

        $prodName = app()->getLocale() === 'ar' && ! empty($product->name_ar) ? $product->name_ar : $product->name_en;
        $isActive = $product->isEffectivelyActive();
        $message = $isActive
            ? (app()->getLocale() === 'ar' ? "تم تفعيل المنتج [{$prodName}] ومزامنته مع كافة أقسام النظام!" : "Product [{$prodName}] is now Active across the entire system!")
            : (app()->getLocale() === 'ar' ? "تم تعطيل المنتج [{$prodName}] وإخفاؤه من المتجر والـ Bundles والعمليات الجديدة!" : "Product [{$prodName}] is now Inactive and hidden from Storefront, Bundles & new operations!");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => $product->status,
                'is_active' => $isActive,
                'product_id' => $product->id,
                'product_name' => $prodName,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Update product details page sections customization settings.
     */
    public function updateDetailsSectionSettings(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $fields = [
            'pdetail_dossier_badge_en', 'pdetail_dossier_badge_ar',
            'pdetail_dossier_title_en', 'pdetail_dossier_title_ar',
            'pdetail_sec1_badge_en', 'pdetail_sec1_badge_ar',
            'pdetail_sec1_title_en', 'pdetail_sec1_title_ar',
            'pdetail_sec2_badge_en', 'pdetail_sec2_badge_ar',
            'pdetail_sec2_title_en', 'pdetail_sec2_title_ar',
            'pdetail_sec3_badge_en', 'pdetail_sec3_badge_ar',
            'pdetail_sec3_title_en', 'pdetail_sec3_title_ar',
            'pdetail_sec4_badge_en', 'pdetail_sec4_badge_ar',
            'pdetail_sec4_title_en', 'pdetail_sec4_title_ar',
            'pdetail_sec5_badge_en', 'pdetail_sec5_badge_ar',
            'pdetail_sec5_title_en', 'pdetail_sec5_title_ar',
            'pdetail_sec6_badge_en', 'pdetail_sec6_badge_ar',
            'pdetail_sec6_title_en', 'pdetail_sec6_title_ar',
            'pdetail_related_badge_en', 'pdetail_related_badge_ar',
            'pdetail_related_title_en', 'pdetail_related_title_ar',
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                \App\Models\Setting::set($field, $request->input($field, ''), 'product_details');
            }
        }

        \Illuminate\Support\Facades\Cache::flush();
        \App\Models\Setting::flushRuntimeCache();

        $message = app()->getLocale() === 'ar'
            ? 'تم حفظ وتحديث إعدادات وعناوين أقسام صفحة تفاصيل المنتج بنجاح!'
            : 'Product details page sections configuration updated successfully!';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Update product action buttons customization settings (Add to Cart, Buy Now, Clinical Protocol CTAs).
     */
    public function updateButtonSettings(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $fields = [
            'btn_buy_now_text_en', 'btn_buy_now_text_ar', 'btn_buy_now_icon',
            'btn_buy_now_subtext_en', 'btn_buy_now_subtext_ar',
            'btn_cart_text_en', 'btn_cart_text_ar',
            'btn_quick_add_text_en', 'btn_quick_add_text_ar',
            'btn_view_details_text_en', 'btn_view_details_text_ar',
            'btn_out_of_stock_text_en', 'btn_out_of_stock_text_ar',
            'btn_preorder_text_en', 'btn_preorder_text_ar',
            'btn_bundle_buy_text_en', 'btn_bundle_buy_text_ar',
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                Setting::set($field, trim((string) $request->input($field, '')), 'product_buttons');
            }
        }

        \Illuminate\Support\Facades\Cache::flush();
        Setting::flushRuntimeCache();

        $message = app()->getLocale() === 'ar'
            ? 'تم حفظ وتحديث نصوص وأيقونات أزرار المنتجات بنجاح!'
            : 'Product action buttons and protocol CTAs updated successfully!';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Get baseline global product button settings from Setting model.
     */
    protected function getGlobalButtonSettings(): array
    {
        return [
            'btn_buy_now_text_en' => Setting::get('btn_buy_now_text_en', 'ADD TO CLINICAL PROTOCOL'),
            'btn_buy_now_text_ar' => Setting::get('btn_buy_now_text_ar', 'إضافة إلى السلة والبروتوكول'),
            'btn_buy_now_icon' => Setting::get('btn_buy_now_icon', 'fa-cart-shopping'),
            'btn_buy_now_subtext_en' => Setting::get('btn_buy_now_subtext_en', 'Clinically Verified Formulation • 100% Purity Guaranteed'),
            'btn_buy_now_subtext_ar' => Setting::get('btn_buy_now_subtext_ar', 'تركيبة سريرية موثقة • نقاء ومطابقة دوائية 100%'),
            'btn_cart_text_en' => Setting::get('btn_cart_text_en', 'ADD TO CART'),
            'btn_cart_text_ar' => Setting::get('btn_cart_text_ar', 'أضف للسلة'),
            'btn_quick_add_text_en' => Setting::get('btn_quick_add_text_en', 'QUICK ADD'),
            'btn_quick_add_text_ar' => Setting::get('btn_quick_add_text_ar', 'إضافة سريعة'),
            'btn_view_details_text_en' => Setting::get('btn_view_details_text_en', 'VIEW DOSSIER'),
            'btn_view_details_text_ar' => Setting::get('btn_view_details_text_ar', 'عرض الملف السريري'),
            'btn_out_of_stock_text_en' => Setting::get('btn_out_of_stock_text_en', 'CURRENTLY OUT OF STOCK'),
            'btn_out_of_stock_text_ar' => Setting::get('btn_out_of_stock_text_ar', 'نفذت الكمية حالياً'),
            'btn_preorder_text_en' => Setting::get('btn_preorder_text_en', 'PRE-ORDER PROTOCOL'),
            'btn_preorder_text_ar' => Setting::get('btn_preorder_text_ar', 'طلب حجز مسبق'),
            'btn_bundle_buy_text_en' => Setting::get('btn_bundle_buy_text_en', 'ADD COMPLETE PROTOCOL TO CART'),
            'btn_bundle_buy_text_ar' => Setting::get('btn_bundle_buy_text_ar', 'إضافة البروتوكول التكاملي بالكامل للسلة'),
        ];
    }

    /**
     * Get baseline global product detail page section settings from Setting model.
     */
    protected function getGlobalDetailsSettings(): array
    {
        return [
            'pdetail_dossier_enabled' => (bool) \App\Models\Setting::get('pdetail_dossier_enabled', true),
            'pdetail_dossier_badge_en' => \App\Models\Setting::get('pdetail_dossier_badge_en', 'CLINICAL DOSSIER & BIO-MOLECULAR MONOGRAPH'),
            'pdetail_dossier_badge_ar' => \App\Models\Setting::get('pdetail_dossier_badge_ar', 'الملف الطبي والمواصفات السريرية المعتمدة'),
            'pdetail_dossier_title_en' => \App\Models\Setting::get('pdetail_dossier_title_en', 'Comprehensive Formulation Specifications'),
            'pdetail_dossier_title_ar' => \App\Models\Setting::get('pdetail_dossier_title_ar', 'التفاصيل الدقيقة والخصائص الدوائية للمستحضر'),

            'pdetail_sec1_badge_en' => \App\Models\Setting::get('pdetail_sec1_badge_en', 'Standardized Monograph'),
            'pdetail_sec1_badge_ar' => \App\Models\Setting::get('pdetail_sec1_badge_ar', 'النقاء والجرعات القياسية'),
            'pdetail_sec1_title_en' => \App\Models\Setting::get('pdetail_sec1_title_en', 'Active Bio-Compounds & Potencies'),
            'pdetail_sec1_title_ar' => \App\Models\Setting::get('pdetail_sec1_title_ar', 'المكونات الفعالة والجرعات المعيارية'),

            'pdetail_sec2_badge_en' => \App\Models\Setting::get('pdetail_sec2_badge_en', 'Physiological Biomarkers'),
            'pdetail_sec2_badge_ar' => \App\Models\Setting::get('pdetail_sec2_badge_ar', 'الأثر الفسيولوجي المباشر والمستدام'),
            'pdetail_sec2_title_en' => \App\Models\Setting::get('pdetail_sec2_title_en', 'Clinical Benefits & Physiological Targets'),
            'pdetail_sec2_title_ar' => \App\Models\Setting::get('pdetail_sec2_title_ar', 'الفوائد السريرية والمسارات البيولوجية'),

            'pdetail_sec3_badge_en' => \App\Models\Setting::get('pdetail_sec3_badge_en', 'Synergistic Protocol'),
            'pdetail_sec3_badge_ar' => \App\Models\Setting::get('pdetail_sec3_badge_ar', 'الجرعات والتكامل الحيوي'),
            'pdetail_sec3_title_en' => \App\Models\Setting::get('pdetail_sec3_title_en', 'Clinical Protocol & Usage Guidelines'),
            'pdetail_sec3_title_ar' => \App\Models\Setting::get('pdetail_sec3_title_ar', 'بروتوكول الاستخدام والتوجيهات السريرية'),

            'pdetail_sec4_badge_en' => \App\Models\Setting::get('pdetail_sec4_badge_en', 'Molecular Pharmacokinetics'),
            'pdetail_sec4_badge_ar' => \App\Models\Setting::get('pdetail_sec4_badge_ar', 'الأبحاث الصيدلانية وطول العمر'),
            'pdetail_sec4_title_en' => \App\Models\Setting::get('pdetail_sec4_title_en', 'Cellular Science & Mechanism of Action'),
            'pdetail_sec4_title_ar' => \App\Models\Setting::get('pdetail_sec4_title_ar', 'الآلية العلمية الدوائية المتقدمة'),

            'pdetail_sec5_badge_en' => \App\Models\Setting::get('pdetail_sec5_badge_en', 'Clinical Safety & Warnings'),
            'pdetail_sec5_badge_ar' => \App\Models\Setting::get('pdetail_sec5_badge_ar', 'الأمان والنزاهة الصيدلانية'),
            'pdetail_sec5_title_en' => \App\Models\Setting::get('pdetail_sec5_title_en', 'Safety Profile, Warnings & Precautions'),
            'pdetail_sec5_title_ar' => \App\Models\Setting::get('pdetail_sec5_title_ar', 'إرشادات السلامة، التحذيرات وموانع الاستعمال'),

            'pdetail_sec6_badge_en' => \App\Models\Setting::get('pdetail_sec6_badge_en', 'Batch Certification'),
            'pdetail_sec6_badge_ar' => \App\Models\Setting::get('pdetail_sec6_badge_ar', 'بيانات التوثيق والضمان'),
            'pdetail_sec6_title_en' => \App\Models\Setting::get('pdetail_sec6_title_en', 'Monograph & Supply Specifications'),
            'pdetail_sec6_title_ar' => \App\Models\Setting::get('pdetail_sec6_title_ar', 'المواصفات الفنية، التعبئة وضمان النقاء'),

            'pdetail_related_badge_en' => \App\Models\Setting::get('pdetail_related_badge_en', 'SYNERGISTIC LONGEVITY PROTOCOLS'),
            'pdetail_related_badge_ar' => \App\Models\Setting::get('pdetail_related_badge_ar', 'التكامل الحيوي'),
            'pdetail_related_title_en' => \App\Models\Setting::get('pdetail_related_title_en', 'Complementary Formulations'),
            'pdetail_related_title_ar' => \App\Models\Setting::get('pdetail_related_title_ar', 'تركيبات متكاملة تعزز النتائج'),
        ];
    }

    /**
     * Auto-create a draft product during Step 1 creation to convert the wizard into live auto-saving mode.
     */
    public function autoCreateDraft(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $nameEn = trim($request->input('name_en', ''));
            if (empty($nameEn)) {
                $nameEn = 'Bioceutical Draft ' . now()->format('Y-m-d H:i');
            }
            $nameAr = trim($request->input('name_ar', ''));
            if (empty($nameAr)) {
                $nameAr = 'مسودة تركيبة حيوية ' . now()->format('Y-m-d H:i');
            }

            $sku = trim($request->input('sku', ''));
            if (empty($sku)) {
                $sku = 'BZ-DFT-' . strtoupper(\Illuminate\Support\Str::random(6));
            } else {
                $count = Product::where('sku', $sku)->count();
                if ($count > 0) {
                    $sku .= '-' . rand(100, 999);
                }
            }

            $categoryId = $request->input('category_id');
            if (!$categoryId || !Category::where('id', $categoryId)->exists()) {
                $categoryId = Category::first()?->id ?? 1;
            }

            $product = new Product();
            $product->name_en = $nameEn;
            $product->name_ar = $nameAr;
            $product->sku = $sku;
            $product->category_id = $categoryId;
            $product->slug = \Illuminate\Support\Str::slug($nameEn) . '-' . strtolower(\Illuminate\Support\Str::random(5));
            $product->barcode = $request->input('barcode') ?: ('628' . rand(1000000, 9999999));
            
            $brand = trim((string) $request->input('brand', ''));
            $product->brand = !empty($brand) ? $brand : 'Blue Zone Bioceuticals';

            $productSize = trim((string) $request->input('product_size', ''));
            $product->product_size = !empty($productSize) ? $productSize : '60 Vegetable Capsules';

            $targetGender = trim((string) $request->input('target_gender', ''));
            $product->target_gender = !empty($targetGender) ? $targetGender : 'Unisex';

            $ageGroup = trim((string) $request->input('age_group', ''));
            $product->age_group = !empty($ageGroup) ? $ageGroup : '18+';

            $costPrice = $request->input('cost_price');
            $product->cost_price = ($costPrice !== null && $costPrice !== '') ? (float) $costPrice : 20.00;

            $price = $request->input('price');
            $product->price = ($price !== null && $price !== '') ? (float) $price : 60.00;

            $product->sale_price = $request->input('sale_price') ? (float) $request->input('sale_price') : null;
            $product->stock_online = 0;
            $product->shelf_life_months = (int) $request->input('shelf_life_months', 24);
            // A record started from the wizard is a draft by definition: creating it must never
            // publish it, and it must never be stored with a status the wizard does not show.
            $product->status = 'draft';
            $product->save();

            // Ensure linked InventoryItem exists for central inventory tracking
            InventoryItem::firstOrCreate(
                ['product_id' => $product->id, 'location_id' => 'online'],
                [
                    'location_name_en' => 'Online Store Buffer',
                    'location_name_ar' => 'مستودع المتجر الإلكتروني',
                    'current_stock' => 0,
                    'available_stock' => 0,
                    'reserved_stock' => 0,
                    'low_stock_threshold' => 10,
                    'unit_cost' => $product->cost_price,
                    'retail_price' => $product->price,
                ]
            );

            return response()->json([
                'success' => true,
                'product_id' => $product->id,
                'status' => $product->status,
                'is_active' => (bool) $product->is_active,
                'edit_url' => route('admin.products.edit', $product->id),
                'message' => app()->getLocale() === 'ar' ? 'تم إنشاء مسودة المنتج بنجاح!' : 'Product draft initiated successfully!',
            ]);
        } catch (\Throwable $e) {
            \Log::error('autoCreateDraft error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => $this->formatUserFriendlyErrorMessage($e),
            ], 422);
        }
    }

    /**
     * Real-time step-by-step autosave endpoint for wizard.
     */
    public function autoSaveStep(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $product = Product::findOrFail($id);
        $step = (int) $request->input('step', 1);

        try {
            $product = ProductPersistenceService::getInstance()->autoSaveStep($product, $step, $request);

            $taxInfo = null;
            if ($step === 3) {
                $taxInfo = TaxService::breakdownPrice(
                    (float) ($product->price ?? 68.00),
                    (float) ($product->cost_price ?? 22.00),
                    $product->sale_price ? (float) $product->sale_price : null
                );
            }

            return response()->json([
                'success' => true,
                'step' => $step,
                'message' => app()->getLocale() === 'ar' ? "تم حفظ الخطوة ({$step}) بنجاح!" : "Step {$step} auto-saved successfully!",
                'product_id' => $product->id,
                'product_name' => $product->name_en,
                'taxInfo' => $taxInfo,
                'primary_image_url' => $product->primary_image_url,
                'gallery_urls' => $product->gallery_urls,
                'gallery_count' => count($product->gallery_urls),
                'saved_at' => now()->format('H:i:s'),
            ]);
        } catch (\Throwable $e) {
            \Log::error("autoSaveStep error for product {$id}: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => $this->formatUserFriendlyErrorMessage($e),
            ], 422);
        }
    }

    /**
     * Convert low-level exceptions into professional, customer-friendly messages without exposing database internals.
     */
    protected function formatUserFriendlyErrorMessage(\Throwable $e): string
    {
        $msg = $e->getMessage();
        $isAr = app()->getLocale() === 'ar';

        // Check for SQL / Database integrity violations
        if (str_contains($msg, 'SQLSTATE') || str_contains($msg, 'Integrity constraint') || $e instanceof \Illuminate\Database\QueryException) {
            if (preg_match("/Column '([^']+)' cannot be null/i", $msg, $matches)) {
                $col = $matches[1];
                $colMap = [
                    'brand' => $isAr ? 'العلامة التجارية' : 'Brand',
                    'name_en' => $isAr ? 'اسم المنتج بالإنجليزي' : 'English Name',
                    'name_ar' => $isAr ? 'اسم المنتج بالعربي' : 'Arabic Name',
                    'sku' => $isAr ? 'رمز المنتج (SKU)' : 'SKU',
                    'category_id' => $isAr ? 'التصنيف' : 'Category',
                    'price' => $isAr ? 'سعر البيع' : 'Retail Price',
                    'cost_price' => $isAr ? 'سعر التكلفة' : 'Cost Price',
                ];
                $colLabel = $colMap[$col] ?? $col;
                return $isAr
                    ? "يرجى تحديد حقل «{$colLabel}» لاستكمال حفظ البيانات بنجاح."
                    : "Please specify the required field [{$colLabel}] to save formulation data.";
            }

            if (str_contains($msg, 'Duplicate entry') || str_contains($msg, '1062 Duplicate')) {
                return $isAr
                    ? 'رمز المنتج (SKU) أو الباركود مستخدم بالفعل لمنتج آخر. يرجى استخدام رمز فريد.'
                    : 'The SKU or Barcode is already assigned to another formulation. Please use a unique value.';
            }

            return $isAr
                ? 'تعذر حفظ بيانات المستحضر مؤقتاً بسبب عدم اكتمال بعض الحقول الأساسية. يرجى مراجعة المدخلات والمتابعة.'
                : 'Unable to save formulation draft. Please ensure all mandatory core fields are completed.';
        }

        return $msg;
    }

    /**
     * Safely delete an uploaded product image file from physical disk.
     */
    public function deletePhysicalProductFile(?string $url): void
    {
        if (empty($url) || !is_string($url)) {
            return;
        }

        $norm = Product::normalizeUrl($url);

        // Never delete seeded or static theme assets
        if (str_starts_with($norm, '/assets/') || str_starts_with($norm, 'assets/')) {
            return;
        }

        // Check storage path
        if (str_starts_with($norm, '/storage/')) {
            $relativePath = substr($norm, 9);
            $diskPath = storage_path('app/public/' . $relativePath);
            if (file_exists($diskPath) && is_file($diskPath)) {
                @unlink($diskPath);
            }
            $publicPath = public_path('storage/' . $relativePath);
            if (file_exists($publicPath) && is_file($publicPath)) {
                @unlink($publicPath);
            }
        }

        // Check uploads path
        if (str_starts_with($norm, '/uploads/')) {
            $publicPath = public_path(ltrim($norm, '/'));
            if (file_exists($publicPath) && is_file($publicPath)) {
                @unlink($publicPath);
            }
        }
    }

    /**
     * Remove a gallery image from both database array, Spatie media collection, and physical disk.
     */
    public function removeGalleryImageFromProduct(Product $product, string $urlToRemove): bool
    {
        $normTarget = Product::normalizeUrl($urlToRemove);
        $removed = false;

        // 1. Remove from database JSON array
        $currentImages = is_array($product->images) ? $product->images : [];
        $filteredImages = array_values(array_filter($currentImages, function ($img) use ($normTarget) {
            return Product::normalizeUrl($img) !== $normTarget;
        }));

        if (count($filteredImages) !== count($currentImages)) {
            $product->images = $filteredImages;
            $removed = true;
        }

        // 2. Remove from Spatie Media collection if found
        try {
            if (method_exists($product, 'getMedia')) {
                foreach ($product->getMedia('gallery') as $m) {
                    $mediaNorm = Product::normalizeUrl($m->getUrl());
                    if ($mediaNorm === $normTarget || Product::normalizeUrl($m->getPath()) === $normTarget) {
                        $m->delete();
                        $removed = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            \Log::warning("Error deleting media from Spatie: " . $e->getMessage());
        }

        // 3. Remove physical disk file
        $this->deletePhysicalProductFile($urlToRemove);

        if ($removed) {
            $product->save();
        }

        return $removed;
    }

    /**
     * 1-Click Ajax endpoint to delete a specific gallery image permanently.
     */
    public function deleteGalleryImage(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $product = Product::findOrFail($id);
        $imageUrl = $request->input('image_url');

        if (empty($imageUrl)) {
            return response()->json([
                'success' => false,
                'message' => app()->getLocale() === 'ar' ? 'مسار الصورة غير محدد.' : 'Image URL not specified.',
            ], 422);
        }

        $this->removeGalleryImageFromProduct($product, $imageUrl);

        return response()->json([
            'success' => true,
            'message' => app()->getLocale() === 'ar' ? 'تم حذف الصورة من المعرض وقرص التخزين بنجاح.' : 'Image permanently removed from gallery and storage.',
            'remaining_images' => $product->gallery_urls,
            'count' => count($product->gallery_urls),
        ]);
    }

    /**
     * 1-Click Ajax endpoint to set any gallery photo as the primary product hero image.
     */
    public function setPrimaryImage(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $product = Product::findOrFail($id);
        $imageUrl = $request->input('image_url');

        if (empty($imageUrl)) {
            return response()->json([
                'success' => false,
                'message' => app()->getLocale() === 'ar' ? 'مسار الصورة غير صالح.' : 'Invalid image URL.',
            ], 422);
        }

        $normUrl = Product::normalizeUrl($imageUrl);
        $product->image = $normUrl;
        $product->save();

        return response()->json([
            'success' => true,
            'message' => app()->getLocale() === 'ar' ? 'تم تعيين الصورة كصورة رئيسية للمنتج بنجاح.' : 'Image set as primary hero image successfully.',
            'primary_image_url' => $product->primary_image_url,
        ]);
    }

    /**
     * Sync inline BOM recipe items submitted from the product create/edit form.
     */
    protected function syncRecipeItemsFromRequest(Request $request, Product $product): void
    {
        if (!$request->boolean('recipe_items_submitted')) {
            return;
        }

        $submitted = collect($request->input('recipe_items', []))
            ->filter(fn ($row) => is_array($row) && !empty($row['raw_material_id']) && (float) ($row['quantity_per_unit'] ?? 0) > 0)
            ->keyBy(fn ($row) => (int) $row['raw_material_id']);

        $validMaterialIds = $submitted->isNotEmpty()
            ? RawMaterial::whereIn('id', $submitted->keys())->pluck('id')->all()
            : [];

        ProductRecipeItem::where('product_id', $product->id)
            ->when(!empty($validMaterialIds), fn ($q) => $q->whereNotIn('raw_material_id', $validMaterialIds))
            ->get()
            ->each
            ->delete();

        foreach ($validMaterialIds as $materialId) {
            $row = $submitted->get($materialId);
            $qty = round((float) $row['quantity_per_unit'], 6);
            $loss = max(0.0, min(99.99, (float) ($row['loss_percentage'] ?? 0)));

            ProductRecipeItem::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'raw_material_id' => $materialId,
                ],
                [
                    'quantity_per_unit' => $qty,
                    'quantity' => $qty,
                    'loss_percentage' => $loss,
                    'is_critical' => !empty($row['is_critical']),
                ]
            );
        }

        if ($product->cost_calculation_mode === 'auto_bom') {
            $product->syncCostFromBom();
        }
    }
}
