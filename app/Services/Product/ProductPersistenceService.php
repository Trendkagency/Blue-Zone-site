<?php

namespace App\Services\Product;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductRecipeItem;
use App\Models\RawMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Singleton Service: Transactional Single Source of Truth for Product
 * Create, Update, Step Auto-Save, Inventory/Reserved-Stock Accounting,
 * Batch Provisioning, and BOM Recipe Synchronization.
 */
class ProductPersistenceService
{
    private static ?self $instance = null;

    private ProductSectionSettingsService $sectionSettingsService;

    private function __construct()
    {
        $this->sectionSettingsService = ProductSectionSettingsService::getInstance();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Parse and sanitize clinical/science inputs (supporting clearing to empty arrays).
     */
    public function formatScienceInputs(array &$data): void
    {
        if (array_key_exists('benefits_en', $data)) {
            if ($data['benefits_en'] === null || $data['benefits_en'] === '') {
                $data['benefits_en'] = [];
            } elseif (is_string($data['benefits_en'])) {
                $lines = preg_split('/\r\n|\r|\n/', trim($data['benefits_en']));
                $data['benefits_en'] = array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
            } elseif (is_array($data['benefits_en'])) {
                $data['benefits_en'] = array_values(array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data['benefits_en'])));
            }
        }

        if (array_key_exists('benefits_ar', $data)) {
            if ($data['benefits_ar'] === null || $data['benefits_ar'] === '') {
                $data['benefits_ar'] = [];
            } elseif (is_string($data['benefits_ar'])) {
                $lines = preg_split('/\r\n|\r|\n/', trim($data['benefits_ar']));
                $data['benefits_ar'] = array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
            } elseif (is_array($data['benefits_ar'])) {
                $data['benefits_ar'] = array_values(array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data['benefits_ar'])));
            }
        }

        if (array_key_exists('ingredients', $data)) {
            if (!is_array($data['ingredients'])) {
                $data['ingredients'] = [];
            } else {
                $data['ingredients'] = array_values(array_filter($data['ingredients'], function ($row) {
                    if (!is_array($row)) {
                        return false;
                    }
                    return !empty(trim((string) ($row['name_en'] ?? '')))
                        || !empty(trim((string) ($row['name_ar'] ?? '')))
                        || !empty(trim((string) ($row['dose'] ?? '')));
                }));
            }
        }
    }

    /**
     * Transactional product creation (all 7 steps + media + inventory + initial batch + BOM).
     */
    public function createProduct(array $validated, Request $request): Product
    {
        return DB::transaction(function () use ($validated, $request) {
            $data = $validated;

            $sourceName = !empty($data['name_en']) ? $data['name_en'] : ($data['name_ar'] ?? 'product');
            $data['slug'] = Product::generateUniqueSlug($sourceName);

            $data['is_featured'] = $request->boolean('is_featured');
            $data['is_best_seller'] = $request->boolean('is_best_seller');
            $data['is_new'] = $request->boolean('is_new');
            $data['enable_backorders'] = $request->boolean('enable_backorders');
            $data['show_on_landing'] = $request->has('show_on_landing') ? $request->boolean('show_on_landing') : true;
            $data['landing_order'] = (int) $request->input('landing_order', 0);
            $data['landing_badge_en'] = $request->input('landing_badge_en');
            $data['landing_badge_ar'] = $request->input('landing_badge_ar');
            $data['shelf_life_months'] = (int) ($data['shelf_life_months'] ?? 24);
            $data['cost_calculation_mode'] = in_array($data['cost_calculation_mode'] ?? '', ['manual_locked', 'auto_bom'], true)
                ? $data['cost_calculation_mode']
                : 'manual_locked';
            $data['packaging_overhead_cost'] = max(0.0, (float) ($data['packaging_overhead_cost'] ?? 0));
            $data['labor_overhead_cost'] = max(0.0, (float) ($data['labor_overhead_cost'] ?? 0));

            if (array_key_exists('rating', $data) && $data['rating'] !== null && $data['rating'] !== '') {
                $data['rating'] = max(0.0, min(5.0, (float) $data['rating']));
            }
            if (array_key_exists('reviews_count', $data) && $data['reviews_count'] !== null && $data['reviews_count'] !== '') {
                $data['reviews_count'] = max(0, (int) $data['reviews_count']);
            }

            $this->formatScienceInputs($data);

            $rawSections = $this->sectionSettingsService->extractRawPayload($request, $data);
            if ($rawSections !== null) {
                $data['section_settings'] = $this->sectionSettingsService->normalize($rawSections, []);
            }

            $fallbackImage = $data['image'] ?? null;
            unset(
                $data['section_settings_json'],
                $data['image'],
                $data['images'],
                $data['primary_image'],
                $data['gallery'],
                $data['documents'],
                $data['initial_batch_number'],
                $data['manufacture_date'],
                $data['expiry_date'],
                $data['batch_status']
            );

            $product = Product::create($data);
            $this->syncRecipeItemsFromRequest($request, $product);

            if ($product->cost_calculation_mode === 'auto_bom') {
                $product->syncCostFromBom();
            }

            $this->handleMediaUploads($product, $request, $fallbackImage, false);

            // Provision online & central warehouse inventory records
            InventoryItem::create([
                'product_id' => $product->id,
                'location_id' => 'online',
                'location_name_en' => 'Online Store Buffer',
                'location_name_ar' => 'مستودع المتجر الإلكتروني',
                'current_stock' => (int) $product->stock_online,
                'available_stock' => (int) $product->stock_online,
                'reserved_stock' => 0,
                'low_stock_threshold' => (int) $product->low_stock_threshold,
                'unit_cost' => (float) ($product->cost_price ?? 0),
                'retail_price' => (float) ($product->price ?? 0),
            ]);

            InventoryItem::create([
                'product_id' => $product->id,
                'location_id' => 'central_wh',
                'location_name_en' => 'Central Depot Buffer',
                'location_name_ar' => 'المستودع المركزي الاحتياطي',
                'current_stock' => 0,
                'available_stock' => 0,
                'reserved_stock' => 0,
                'low_stock_threshold' => (int) $product->low_stock_threshold,
                'unit_cost' => (float) ($product->cost_price ?? 0),
                'retail_price' => (float) ($product->price ?? 0),
            ]);

            // Record initial inventory movement
            $initUnitCost = (float) ($product->cost_price ?? 0);
            InventoryMovement::create([
                'product_id' => $product->id,
                'location_id' => 'online',
                'product_name_en' => $product->name_en,
                'product_name_ar' => $product->name_ar,
                'sku' => $product->sku,
                'movement_type' => 'Stock In',
                'from_location' => 'Supplier Lab',
                'to_location' => 'Online Hub',
                'quantity' => (int) $product->stock_online,
                'previous_qty' => 0,
                'new_qty' => (int) $product->stock_online,
                'unit_cost' => $initUnitCost,
                'total_value' => round((int) $product->stock_online * $initUnitCost, 4),
                'date' => now()->toDateString(),
                'time' => now()->format('H:i:s'),
                'user' => auth()->user()?->name ?? 'Clinical Admin',
                'note' => 'Initial formulation ingestion and catalog activation',
            ]);

            $this->syncInitialBatch($product, $request, true);

            return $product->fresh();
        });
    }

    /**
     * Transactional product update preserving reserved_stock accounting & batch locks.
     */
    public function updateProduct(Product $product, array $validated, Request $request): Product
    {
        return DB::transaction(function () use ($product, $validated, $request) {
            $data = $validated;

            // Slug Management (Permanent & Auto-Locked)
            if (!empty($product->slug)) {
                $data['slug'] = $product->slug;
            } else {
                $sourceName = !empty($data['name_en']) ? $data['name_en'] : ($data['name_ar'] ?? 'product');
                $data['slug'] = Product::generateUniqueSlug($sourceName, $product->id);
            }

            // Boolean & Landing Controls
            $data['is_featured'] = $request->boolean('is_featured');
            $data['is_best_seller'] = $request->boolean('is_best_seller');
            $data['is_new'] = $request->boolean('is_new');
            $data['enable_backorders'] = $request->boolean('enable_backorders');
            $data['show_on_landing'] = $request->boolean('show_on_landing');
            $data['landing_order'] = (int) $request->input('landing_order', 0);
            $data['landing_badge_en'] = $request->input('landing_badge_en');
            $data['landing_badge_ar'] = $request->input('landing_badge_ar');

            if (array_key_exists('rating', $data) && $data['rating'] !== null && $data['rating'] !== '') {
                $data['rating'] = max(0.0, min(5.0, (float) $data['rating']));
            }
            if (array_key_exists('reviews_count', $data) && $data['reviews_count'] !== null && $data['reviews_count'] !== '') {
                $data['reviews_count'] = max(0, (int) $data['reviews_count']);
            }

            $this->formatScienceInputs($data);

            $rawSections = $this->sectionSettingsService->extractRawPayload($request, $data);
            if ($rawSections !== null) {
                $data['section_settings'] = $this->sectionSettingsService->normalize(
                    $rawSections,
                    is_array($product->section_settings) ? $product->section_settings : []
                );
            }

            $fallbackImage = $data['image'] ?? null;
            $previousStock = (int) ($product->stock_online ?? 0);
            $submittedStock = $request->input('stock_online');
            $hasBatches = $product->batches()->count() > 0;

            unset(
                $data['section_settings_json'],
                $data['image'],
                $data['images'],
                $data['primary_image'],
                $data['gallery'],
                $data['removed_gallery_images'],
                $data['documents'],
                $data['stock_online'],
                $data['initial_batch_number'],
                $data['manufacture_date'],
                $data['expiry_date'],
                $data['batch_status']
            );

            $stockChanged = false;
            if (!$hasBatches && $submittedStock !== null && $submittedStock !== '') {
                $newStock = max(0, (int) $submittedStock);
                $data['stock_online'] = $newStock;
                $stockChanged = ($newStock !== $previousStock);
            }

            $product->update($data);
            $this->syncRecipeItemsFromRequest($request, $product);

            if (($data['cost_calculation_mode'] ?? $product->cost_calculation_mode) === 'auto_bom') {
                $product->syncCostFromBom();
            }

            $this->handleMediaUploads($product, $request, $fallbackImage, true);

            // Sync Online InventoryItem while strictly preserving reserved_stock
            $this->syncOnlineInventoryItem($product, !$hasBatches && $submittedStock !== null && $submittedStock !== '');

            // Record auditable InventoryMovement if non-batched stock changed directly
            if ($stockChanged) {
                $delta = (int) $product->stock_online - $previousStock;
                $unitCost = (float) ($product->cost_price ?? 0);
                InventoryMovement::create([
                    'product_id' => $product->id,
                    'location_id' => 'online',
                    'product_name_en' => $product->name_en,
                    'product_name_ar' => $product->name_ar,
                    'sku' => $product->sku,
                    'movement_type' => $delta > 0 ? 'Stock In' : 'Manual Adjustment',
                    'from_location' => 'Admin Product Edit',
                    'to_location' => 'Online Hub',
                    'quantity' => abs($delta),
                    'previous_qty' => $previousStock,
                    'new_qty' => (int) $product->stock_online,
                    'unit_cost' => $unitCost,
                    'total_value' => round(abs($delta) * $unitCost, 4),
                    'date' => now()->toDateString(),
                    'time' => now()->format('H:i:s'),
                    'user' => auth()->user()?->name ?? 'Clinical Admin',
                    'note' => 'Direct stock adjustment via Product Edit (pre-batch)',
                ]);
            }

            $this->syncInitialBatch($product, $request, false);

            return $product->fresh();
        });
    }

    /**
     * Transactional step-by-step auto-save using the same Single Source of Truth rules.
     */
    public function autoSaveStep(Product $product, int $step, Request $request): Product
    {
        return DB::transaction(function () use ($product, $step, $request) {
            $data = $request->all();

            switch ($step) {
                case 1:
                    if (!empty($data['sku'])) {
                        $sku = trim((string) $data['sku']);
                        $exists = Product::where('sku', $sku)->where('id', '!=', $product->id)->exists();
                        if (!$exists) {
                            $product->sku = $sku;
                        }
                    }
                    if (array_key_exists('barcode', $data)) {
                        $product->barcode = $data['barcode'] !== null ? trim((string) $data['barcode']) : null;
                    }
                    if (!empty($data['category_id'])) {
                        $product->category_id = (int) $data['category_id'];
                    }
                    if (array_key_exists('subcategory_en', $data)) {
                        $product->subcategory_en = $data['subcategory_en'] !== null ? trim((string) $data['subcategory_en']) : null;
                    }
                    if (array_key_exists('subcategory_ar', $data)) {
                        $product->subcategory_ar = $data['subcategory_ar'] !== null ? trim((string) $data['subcategory_ar']) : null;
                    }
                    if (array_key_exists('brand', $data) && trim((string) ($data['brand'] ?? '')) !== '') {
                        $product->brand = trim((string) $data['brand']);
                    }
                    if (array_key_exists('target_gender', $data)) {
                        $product->target_gender = $data['target_gender'] !== null ? trim((string) $data['target_gender']) : null;
                    }
                    if (array_key_exists('age_group', $data)) {
                        $product->age_group = $data['age_group'] !== null ? trim((string) $data['age_group']) : null;
                    }
                    if (array_key_exists('product_size', $data)) {
                        $product->product_size = $data['product_size'] !== null ? trim((string) $data['product_size']) : null;
                    }
                    if (empty($product->slug)) {
                        $source = !empty($product->name_en) ? $product->name_en : ($product->name_ar ?? 'product');
                        $product->slug = Product::generateUniqueSlug($source, $product->id);
                    }
                    break;

                case 2:
                    if (!empty($data['name_en'])) {
                        $product->name_en = trim((string) $data['name_en']);
                    }
                    if (!empty($data['name_ar'])) {
                        $product->name_ar = trim((string) $data['name_ar']);
                    }
                    if (empty($product->slug)) {
                        $source = !empty($data['name_en']) ? $data['name_en'] : ($data['name_ar'] ?? '');
                        if (!empty($source)) {
                            $product->slug = Product::generateUniqueSlug($source, $product->id);
                        }
                    }
                    foreach (['tagline_en', 'tagline_ar', 'short_description_en', 'short_description_ar', 'description_en', 'description_ar', 'usage_en', 'usage_ar'] as $fld) {
                        if (array_key_exists($fld, $data)) {
                            $product->{$fld} = $data[$fld];
                        }
                    }
                    break;

                case 3:
                    if (array_key_exists('cost_price', $data) && $data['cost_price'] !== null && $data['cost_price'] !== '') {
                        $product->cost_price = max(0.0, (float) $data['cost_price']);
                    }
                    if (array_key_exists('price', $data) && $data['price'] !== null && $data['price'] !== '') {
                        $product->price = max(0.01, (float) $data['price']);
                    }
                    if (array_key_exists('sale_price', $data)) {
                        $saleVal = ($data['sale_price'] !== null && $data['sale_price'] !== '') ? (float) $data['sale_price'] : null;
                        $product->sale_price = ($saleVal !== null && $saleVal > 0 && $saleVal < (float) $product->price)
                            ? $saleVal
                            : null;
                    }
                    if (!empty($data['cost_calculation_mode']) && in_array($data['cost_calculation_mode'], ['manual_locked', 'auto_bom'], true)) {
                        $product->cost_calculation_mode = $data['cost_calculation_mode'];
                    }
                    if (array_key_exists('packaging_overhead_cost', $data) && $data['packaging_overhead_cost'] !== null && $data['packaging_overhead_cost'] !== '') {
                        $product->packaging_overhead_cost = max(0.0, (float) $data['packaging_overhead_cost']);
                    }
                    if (array_key_exists('labor_overhead_cost', $data) && $data['labor_overhead_cost'] !== null && $data['labor_overhead_cost'] !== '') {
                        $product->labor_overhead_cost = max(0.0, (float) $data['labor_overhead_cost']);
                    }
                    break;

                case 4:
                    $this->handleMediaUploads($product, $request, is_string($data['image'] ?? null) ? $data['image'] : null, true);
                    break;

                case 5:
                    $clinicalData = $data;
                    $this->formatScienceInputs($clinicalData);
                    foreach (['science_en', 'science_ar', 'benefits_en', 'benefits_ar', 'ingredients', 'clinical_mechanism', 'formula_details', 'contraindications', 'warnings'] as $fld) {
                        if (array_key_exists($fld, $clinicalData)) {
                            $product->{$fld} = $clinicalData[$fld];
                        }
                    }
                    break;

                case 6:
                    $rawSections = $this->sectionSettingsService->extractRawPayload($request, []);
                    if ($rawSections !== null) {
                        $product->section_settings = $this->sectionSettingsService->normalize(
                            $rawSections,
                            is_array($product->section_settings) ? $product->section_settings : []
                        );
                    }
                    break;

                case 7:
                    if (array_key_exists('low_stock_threshold', $data) && $data['low_stock_threshold'] !== null && $data['low_stock_threshold'] !== '') {
                        $product->low_stock_threshold = max(1, (int) $data['low_stock_threshold']);
                    }
                    if (array_key_exists('shelf_life_months', $data) && $data['shelf_life_months'] !== null && $data['shelf_life_months'] !== '') {
                        $product->shelf_life_months = max(1, min(120, (int) $data['shelf_life_months']));
                    }
                    if (array_key_exists('rating', $data) && $data['rating'] !== null && $data['rating'] !== '') {
                        $product->rating = max(0.0, min(5.0, (float) $data['rating']));
                    }
                    if (array_key_exists('reviews_count', $data) && $data['reviews_count'] !== null && $data['reviews_count'] !== '') {
                        $product->reviews_count = max(0, (int) $data['reviews_count']);
                    }

                    $hasBatches = $product->batches()->count() > 0;
                    $previousStock = (int) ($product->stock_online ?? 0);
                    $stockChanged = false;
                    if (!$hasBatches && array_key_exists('stock_online', $data) && $data['stock_online'] !== null && $data['stock_online'] !== '') {
                        $newStock = max(0, (int) $data['stock_online']);
                        $product->stock_online = $newStock;
                        $stockChanged = ($newStock !== $previousStock);
                    }

                    $product->enable_backorders = $request->boolean('enable_backorders');
                    $product->is_featured = $request->boolean('is_featured');
                    $product->is_best_seller = $request->boolean('is_best_seller');
                    $product->is_new = $request->boolean('is_new');
                    $product->show_on_landing = $request->boolean('show_on_landing');

                    if (array_key_exists('landing_order', $data)) {
                        $product->landing_order = max(0, (int) ($data['landing_order'] ?? 0));
                    }
                    if (array_key_exists('landing_badge_en', $data)) {
                        $product->landing_badge_en = $data['landing_badge_en'];
                    }
                    if (array_key_exists('landing_badge_ar', $data)) {
                        $product->landing_badge_ar = $data['landing_badge_ar'];
                    }
                    $product->save();

                    $this->syncOnlineInventoryItem($product, !$hasBatches && array_key_exists('stock_online', $data) && $data['stock_online'] !== null && $data['stock_online'] !== '');

                    if ($stockChanged) {
                        $delta = (int) $product->stock_online - $previousStock;
                        $unitCost = (float) ($product->cost_price ?? 0);
                        InventoryMovement::create([
                            'product_id' => $product->id,
                            'location_id' => 'online',
                            'product_name_en' => $product->name_en,
                            'product_name_ar' => $product->name_ar,
                            'sku' => $product->sku,
                            'movement_type' => $delta > 0 ? 'Stock In' : 'Manual Adjustment',
                            'from_location' => 'Admin Auto-Save Step 7',
                            'to_location' => 'Online Hub',
                            'quantity' => abs($delta),
                            'previous_qty' => $previousStock,
                            'new_qty' => (int) $product->stock_online,
                            'unit_cost' => $unitCost,
                            'total_value' => round(abs($delta) * $unitCost, 4),
                            'date' => now()->toDateString(),
                            'time' => now()->format('H:i:s'),
                            'user' => auth()->user()?->name ?? 'Clinical Admin',
                            'note' => 'Direct stock adjustment via Step 7 auto-save (pre-batch)',
                        ]);
                    }

                    $this->syncInitialBatch($product, $request, false);
                    return $product->fresh();
            }

            // Publication status belongs to every step save, not only the final one: a Draft
            // chosen on any step has to reach the record immediately.
            if (!empty($data['status']) && in_array($data['status'], ['active', 'draft', 'inactive'], true)) {
                $product->status = strtolower((string) $data['status']);
            }

            $product->save();

            if ($step === 3) {
                $this->syncRecipeItemsFromRequest($request, $product);
                $product->refresh();
            }

            return $product->fresh();
        });
    }

    /**
     * Sync online InventoryItem while strictly preserving reserved_stock:
     * available_stock = max(0, current_stock - reserved_stock).
     */
    public function syncOnlineInventoryItem(Product $product, bool $updateCurrentStock = false): InventoryItem
    {
        $existing = InventoryItem::where('product_id', $product->id)
            ->where('location_id', 'online')
            ->first();

        $reserved = (int) ($existing?->reserved_stock ?? 0);
        $current = $updateCurrentStock
            ? (int) ($product->stock_online ?? 0)
            : (int) ($existing?->current_stock ?? $product->stock_online ?? 0);
        $available = max(0, $current - $reserved);

        return InventoryItem::updateOrCreate(
            ['product_id' => $product->id, 'location_id' => 'online'],
            [
                'location_name_en' => 'Online Store Buffer',
                'location_name_ar' => 'مستودع المتجر الإلكتروني',
                'current_stock' => $current,
                'available_stock' => $available,
                'reserved_stock' => $reserved,
                'low_stock_threshold' => (int) ($product->low_stock_threshold ?? 10),
                'unit_cost' => (float) ($product->cost_price ?? 0),
                'retail_price' => (float) ($product->price ?? 0),
            ]
        );
    }

    /**
     * Provision or update initial cGMP ProductBatch.
     */
    public function syncInitialBatch(Product $product, Request $request, bool $isCreate): void
    {
        $initialBatchNumber = trim((string) $request->input('initial_batch_number', ''));
        $batchCount = $product->batches()->count();

        if ($batchCount === 0 && ((int) $product->stock_online > 0 || !empty($initialBatchNumber))) {
            $batchStatus = in_array($request->input('batch_status'), ['approved', 'quarantine'], true)
                ? $request->input('batch_status')
                : 'approved';
            $manufactureDate = $request->input('manufacture_date') ?: now()->toDateString();
            $expiryDate = $request->input('expiry_date') ?: $product->calculateDefaultExpiryDate($manufactureDate);
            $batchNumber = !empty($initialBatchNumber) ? $initialBatchNumber : ProductBatch::generateBatchNumber();
            $qty = (int) $product->stock_online;

            ProductBatch::create([
                'product_id' => $product->id,
                'batch_number' => $batchNumber,
                'location_id' => 'online',
                'initial_qty' => $qty,
                'current_qty' => $qty,
                'available_qty' => $batchStatus === 'approved' ? $qty : 0,
                'reserved_qty' => 0,
                'quarantine_qty' => $batchStatus === 'quarantine' ? $qty : 0,
                'unit_cost' => (float) ($product->cost_price ?? 0),
                'manufacture_date' => $manufactureDate,
                'expiry_date' => $expiryDate,
                'status' => $batchStatus,
            ]);
        } elseif (!$isCreate && $batchCount > 0 && ($request->filled('expiry_date') || $request->filled('manufacture_date') || !empty($initialBatchNumber))) {
            $latestBatch = $product->batches()->latest('id')->first();
            if ($latestBatch) {
                if (!empty($initialBatchNumber)) {
                    $latestBatch->batch_number = $initialBatchNumber;
                }
                if ($request->filled('manufacture_date')) {
                    $latestBatch->manufacture_date = $request->input('manufacture_date');
                }
                if ($request->filled('expiry_date')) {
                    $latestBatch->expiry_date = $request->input('expiry_date');
                }
                if ($request->filled('batch_status') && in_array($request->input('batch_status'), ['approved', 'quarantine'], true)) {
                    $latestBatch->status = $request->input('batch_status');
                    $reserved = (int) ($latestBatch->reserved_qty ?? 0);
                    if ($latestBatch->status === 'approved') {
                        $latestBatch->available_qty = max(0, (int) $latestBatch->current_qty - $reserved);
                        $latestBatch->quarantine_qty = 0;
                    } elseif ($latestBatch->status === 'quarantine') {
                        $latestBatch->available_qty = 0;
                        $latestBatch->quarantine_qty = max(0, (int) $latestBatch->current_qty - $reserved);
                    }
                }
                $latestBatch->save();
            }
        }
    }

    /**
     * Sync inline BOM recipe items submitted from the product create/edit form.
     */
    public function syncRecipeItemsFromRequest(Request $request, Product $product): void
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

    /**
     * Handle primary image, gallery removals/additions, and documents uploads.
     */
    private function handleMediaUploads(Product $product, Request $request, mixed $fallbackImage, bool $allowRemovals): void
    {
        $primaryFile = $request->file('primary_image') ?? ($request->hasFile('image') ? $request->file('image') : null);
        if (is_array($primaryFile)) {
            $primaryFile = reset($primaryFile);
        }

        if ($primaryFile && $primaryFile->isValid()) {
            if ($allowRemovals && !empty($product->image)) {
                $this->deletePhysicalProductFile($product->image);
            }
            $ext = \App\Support\SafeUpload::image($primaryFile);
            $filename = 'product_' . $product->id . '_' . time() . '_' . Str::random(6) . '.' . $ext;
            $destDir = public_path('storage/products/hero');
            if (!file_exists($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $primaryFile->move($destDir, $filename);
            $product->image = Product::normalizeUrl('/storage/products/hero/' . $filename);
            $product->save();
        } elseif (!empty($fallbackImage) && is_string($fallbackImage)) {
            $product->image = Product::normalizeUrl($fallbackImage);
            $product->save();
        }

        if ($allowRemovals && $request->has('removed_gallery_images') && is_array($request->input('removed_gallery_images'))) {
            foreach ($request->input('removed_gallery_images') as $toRemove) {
                if (is_string($toRemove) && $toRemove !== '') {
                    $this->removeGalleryImageFromProduct($product, $toRemove);
                }
            }
        }

        if ($request->hasFile('gallery')) {
            $existingGallery = is_array($product->images) ? $product->images : [];
            $gallery = (array) $request->file('gallery');
            $destDir = public_path('storage/products/gallery');
            if (!file_exists($destDir)) {
                @mkdir($destDir, 0755, true);
            }

            foreach ($gallery as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $ext = \App\Support\SafeUpload::image($file);
                $filename = 'gallery_' . $product->id . '_' . time() . '_' . Str::random(8) . '.' . $ext;
                $file->move($destDir, $filename);
                $existingGallery[] = Product::normalizeUrl('/storage/products/gallery/' . $filename);
            }

            $product->images = array_values(array_unique(array_filter($existingGallery)));
            $product->save();
        }

        if ($request->hasFile('documents')) {
            $documents = is_array($request->file('documents'))
                ? $request->file('documents')
                : [$request->file('documents')];

            foreach ($documents as $file) {
                if ($file && $file->isValid()) {
                    $product->addMedia($file)->toMediaCollection('documents');
                }
            }
        }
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

        if (str_starts_with($norm, '/assets/') || str_starts_with($norm, 'assets/')) {
            return;
        }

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

        if (str_starts_with($norm, '/uploads/')) {
            $publicPath = public_path(ltrim($norm, '/'));
            if (file_exists($publicPath) && is_file($publicPath)) {
                @unlink($publicPath);
            }
        }
    }

    /**
     * Remove a gallery image from database array, Spatie media, and physical disk.
     */
    public function removeGalleryImageFromProduct(Product $product, string $urlToRemove): bool
    {
        $normTarget = Product::normalizeUrl($urlToRemove);
        $removed = false;

        $currentImages = is_array($product->images) ? $product->images : [];
        $filteredImages = array_values(array_filter($currentImages, function ($img) use ($normTarget) {
            return Product::normalizeUrl($img) !== $normTarget;
        }));

        if (count($filteredImages) !== count($currentImages)) {
            $product->images = $filteredImages;
            $removed = true;
        }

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
            \Log::warning('Error deleting media from Spatie: ' . $e->getMessage());
        }

        $this->deletePhysicalProductFile($urlToRemove);

        if ($removed) {
            $product->save();
        }

        return $removed;
    }
}
