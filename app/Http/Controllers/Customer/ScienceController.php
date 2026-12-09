<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\View\ViewModels\ProductViewModel;
use Illuminate\View\View;

class ScienceController extends Controller
{
    /**
     * Display the clinical and formulation science details specifically for the requested product.
     *
     * @param string $slug Product slug identifier
     * @return View
     */
    public function show(string $slug): View
    {
        $aliases = [
            'blue-energy' => 'blue-cell',
            'blue-immunity' => 'blue-defense',
            'blue-restore' => 'blue-sleep',
            'blue-calm' => 'blue-mind',
        ];
        $slug = $aliases[$slug] ?? $slug;

        $isInactiveInDb = false;
        try {
            // Check if product exists in database but is inactive
            $dbProduct = Product::where('slug', $slug)->first();
            if ($dbProduct && ! $dbProduct->isEffectivelyActive()) {
                $isInactiveInDb = true;
                $product = null;
            } else {
                // Safely fetch active product with eager loaded category to avoid N+1 queries
                $product = Product::with(['category', 'media'])
                    ->active()
                    ->where('slug', $slug)
                    ->first();
            }
        } catch (\Throwable) {
            $product = null;
        }

        if ($isInactiveInDb) {
            abort(404, 'Product science dossier not found.');
        }

        // Fallback to ViewModel if database is seeding or transitioning
        if (! $product) {
            $fallback = ProductViewModel::find($slug);
            if ($fallback && ($fallback['status'] ?? 'active') === 'active') {
                $product = $fallback;
            } else {
                abort(404, 'Product science dossier not found.');
            }
        }

        $productId = is_array($product) ? ($product['id'] ?? 0) : $product->id;

        // Eager-load related active products for the science cross-navigation carousel
        try {
            $relatedProducts = Product::with(['category', 'media'])
                ->where('id', '!=', $productId)
                ->active()
                ->orderBy('sort_order')
                ->take(4)
                ->get();
        } catch (\Throwable) {
            $relatedProducts = collect();
        }

        if ($relatedProducts->isEmpty()) {
            $all = ProductViewModel::all();
            $filtered = array_filter($all, fn ($p) => ($p['slug'] ?? $p['id'] ?? '') !== $slug);
            $relatedProducts = collect(array_slice($filtered, 0, 4));
        }

        return view('customer.pages.science-details', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
