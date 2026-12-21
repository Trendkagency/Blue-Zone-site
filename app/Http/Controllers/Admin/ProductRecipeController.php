<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductRecipeItem;
use App\Models\RawMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductRecipeController extends Controller
{
    /**
     * Display all products and their BOM / raw-material linking status.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $filter = $request->query('filter', 'all');

        $query = Product::query()
            ->with(['recipeItems.rawMaterial'])
            ->withCount('recipeItems')
            ->orderBy('name_en');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name_en', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($filter === 'linked') {
            $query->has('recipeItems');
        } elseif ($filter === 'unlinked') {
            $query->doesntHave('recipeItems');
        }

        $products = $query->paginate(20)->withQueryString();

        $stats = [
            'total_products' => Product::count(),
            'linked_products' => Product::has('recipeItems')->count(),
            'unlinked_products' => Product::doesntHave('recipeItems')->count(),
            'active_raw_materials' => RawMaterial::where('is_active', true)->count(),
        ];

        return view('admin.supply_chain.product_recipes.index', compact('products', 'stats', 'search', 'filter'));
    }

    /**
     * Show the interactive BOM Recipe builder for a specific product.
     */
    public function edit(Product $product): View
    {
        $product->load(['recipeItems.rawMaterial']);
        $rawMaterials = RawMaterial::where('is_active', true)
            ->orderBy('name_en')
            ->get();

        return view('admin.supply_chain.product_recipes.edit', compact('product', 'rawMaterials'));
    }

    /**
     * Sync raw material recipe items for a product and recalculate BOM cost.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'cost_calculation_mode' => 'nullable|in:manual_locked,auto_bom',
            'items' => 'nullable|array',
            'items.*.raw_material_id' => 'required|exists:raw_materials,id',
            'items.*.quantity_per_unit' => 'required|numeric|min:0.000001',
            'items.*.loss_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.is_critical' => 'nullable|boolean',
            'items.*.instructions' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($product, $validated) {
            if (! empty($validated['cost_calculation_mode'])) {
                $product->update([
                    'cost_calculation_mode' => $validated['cost_calculation_mode'],
                ]);
            }

            // Delete existing rows individually or via query, then create fresh rows so Observers fire
            $product->recipeItems()->get()->each->delete();

            $seenMaterials = [];
            foreach ($validated['items'] ?? [] as $item) {
                $rmId = (int) $item['raw_material_id'];
                if (in_array($rmId, $seenMaterials, true)) {
                    continue;
                }
                $seenMaterials[] = $rmId;

                ProductRecipeItem::create([
                    'product_id' => $product->id,
                    'raw_material_id' => $rmId,
                    'quantity_per_unit' => (float) $item['quantity_per_unit'],
                    'loss_percentage' => (float) ($item['loss_percentage'] ?? 0),
                    'is_critical' => ! empty($item['is_critical']),
                    'instructions' => ! empty($item['instructions']) ? trim((string) $item['instructions']) : null,
                ]);
            }

            $product->refresh();
            $product->syncCostFromBom();
        });

        $isAr = app()->getLocale() === 'ar';

        // QA 21-12: saving a recipe returns to the Product Recipes & BOM table.
        return redirect()
            ->route('admin.product-recipes.index')
            ->with('status', $isAr
                ? "تم حفظ تركيبة الخامات للمنتج ({$product->name_ar}) وتحديث التكلفة بنجاح."
                : "BOM recipe for {$product->name_en} saved and synced successfully.");
    }
}
