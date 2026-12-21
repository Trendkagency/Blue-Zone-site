<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use App\View\ViewModels\ProductViewModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Render the customer cart page.
     */
    public function index(): View
    {
        $summary = CartService::getSummary();
        $crossSell = Product::active()
            ->whereNotIn('id', array_column($summary['items'], 'id'))
            ->take(3)
            ->get();

        return view('customer.cart.index', [
            'cartItems' => $summary['items'],
            'cartCount' => $summary['count'],
            'subtotal' => $summary['subtotal'],
            'discount' => $summary['discount'],
            'coupon' => $summary['coupon'],
            'shipping' => $summary['shipping'],
            'tax' => $summary['tax'],
            'taxPercentage' => $summary['tax_percentage'],
            'total' => $summary['total'],
            'freeShippingThreshold' => $summary['free_shipping_threshold'],
            'neededForFreeShipping' => $summary['needed_for_free_shipping'],
            'freeShippingUnlocked' => $summary['free_shipping_unlocked'],
            'crossSellProducts' => $crossSell,
        ]);
    }

    /**
     * Return JSON representation of cart state for drawer synchronization.
     */
    public function items(): JsonResponse
    {
        return response()->json(CartService::getSummary());
    }

    /**
     * Add an item to the cart.
     */
    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $productId = $request->input('product_id')
            ?? $request->input('productId')
            ?? $request->input('id')
            ?? $request->input('slug')
            ?? $request->json('product_id')
            ?? $request->json('productId')
            ?? $request->json('id')
            ?? $request->json('slug');

        if (!$productId && $request->getContent()) {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $productId = $decoded['product_id'] ?? $decoded['productId'] ?? $decoded['id'] ?? $decoded['slug'] ?? null;
            }
        }

        $quantity = (int) ($request->input('quantity') ?? $request->json('quantity') ?? 1);
        // Display-only hints. Money never comes from the browser: the cart
        // re-prices every line from the database (see CartService::addItem).
        $fallback = [
            'name' => $request->input('name') ?? $request->json('name'),
            'name_en' => $request->input('name_en') ?? $request->json('name_en'),
            'name_ar' => $request->input('name_ar') ?? $request->json('name_ar'),
            'image' => $request->input('image') ?? $request->json('image'),
            'slug' => $request->input('slug') ?? $request->json('slug'),
            'id' => $productId,
            'tier_id' => $request->input('tier_id') ?? $request->json('tier_id'),
        ];

        try {
            $summary = CartService::add($productId, max(1, $quantity), $fallback);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => app()->getLocale() === 'ar' ? 'تمت إضافة المنتج إلى السلة بنجاح!' : 'Added to cart successfully!',
                    'cart' => $summary,
                ]);
            }

            return redirect()->back()->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة المنتج إلى السلة بنجاح!' : 'Added to cart!');
        } catch (\Throwable $e) {
            Log::warning('Cart Add Warning: ' . $e->getMessage(), [
                'input' => $request->all(),
                'ip' => $request->ip(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Add multiple synergistic bundle items to cart with controlled bundle discount.
     */
    public function addBundle(Request $request): JsonResponse|RedirectResponse
    {
        $items = $request->input('items', []);
        if (empty($items) && $request->getContent()) {
            $decoded = json_decode($request->getContent(), true);
            $items = $decoded['items'] ?? [];
        }

        if (empty($items) || !is_array($items)) {
            return response()->json([
                'success' => false,
                'message' => app()->getLocale() === 'ar' ? 'لم يتم تحديد عناصر الباقة.' : 'No bundle items selected.',
            ], 422);
        }

        $summary = null;
        $addedCount = 0;

        // The bundle discount is resolved on the server from the primary product's own
        // bundle configuration. Client-supplied discounted_price values are ignored:
        // prices always come from the catalogue, the discount from the product config.
        $discountRatio = 1.0;
        $bundleProductIds = [];
        $primaryId = null;
        foreach ($items as $item) {
            if (! empty($item['product_id'])) {
                $primaryId = (int) $item['product_id'];
                break;
            }
        }

        $primary = $primaryId ? Product::find($primaryId) : null;
        $bundle = $primary?->getSynergisticBundle();

        if ($bundle) {
            $originalTotal = (float) ($bundle['total_original'] ?? 0);
            if ($originalTotal > 0) {
                $discountRatio = max(0.0, min(1.0, (float) $bundle['final_price'] / $originalTotal));
            }
            $bundleProductIds[] = (int) $primary->id;
            foreach ($bundle['items'] as $bundleProduct) {
                $bundleProductIds[] = (int) $bundleProduct->id;
            }
        }

        foreach ($items as $item) {
            $productId = $item['product_id'] ?? $item['id'] ?? null;
            if (!$productId) continue;

            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $fallback = [
                'id' => $productId,
                'name_en' => $item['name_en'] ?? null,
                'name_ar' => $item['name_ar'] ?? null,
                'image' => $item['image'] ?? null,
                'slug' => $item['slug'] ?? null,
            ];

            // Only members of the configured bundle earn the protocol discount.
            $itemRatio = in_array((int) $productId, $bundleProductIds, true) ? $discountRatio : null;

            try {
                $summary = CartService::add($productId, $quantity, $fallback, $itemRatio);
                $addedCount++;
            } catch (\Throwable $e) {
                Log::warning('Add bundle item error: ' . $e->getMessage(), ['item' => $item]);
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $addedCount > 0,
                'message' => app()->getLocale() === 'ar'
                    ? "تمت إضافة البروتوكول التكاملي ({$addedCount} منتجات) إلى السلة بنجاح مع الخصم المعتمد!"
                    : "Synergistic protocol bundle ({$addedCount} items) added to cart with controlled discount!",
                'cart' => $summary ?: CartService::getSummary(),
            ]);
        }

        return redirect()->back()->with('success', app()->getLocale() === 'ar'
            ? 'تمت إضافة البروتوكول التكاملي إلى سلة مشترياتك!'
            : 'Synergistic protocol bundle added to your cart!');
    }

    /**
     * Update item quantity.
     */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $productId = $request->input('product_id')
            ?? $request->input('productId')
            ?? $request->input('id')
            ?? $request->json('product_id')
            ?? $request->json('id');
        $quantity = (int) ($request->input('quantity') ?? $request->json('quantity') ?? 1);

        $summary = CartService::updateQuantity($productId, $quantity);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'cart' => $summary,
            ]);
        }

        return redirect()->route('customer.cart');
    }

    /**
     * Remove item from cart.
     */
    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        $productId = $request->input('product_id')
            ?? $request->input('productId')
            ?? $request->input('id')
            ?? $request->json('product_id')
            ?? $request->json('id');
        $summary = CartService::remove($productId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'cart' => $summary,
            ]);
        }

        return redirect()->route('customer.cart')->with('info', app()->getLocale() === 'ar' ? 'تم حذف العنصر من السلة.' : 'Item removed from cart.');
    }

    /**
     * Clear cart.
     */
    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        CartService::clear();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'cart' => CartService::getSummary(),
            ]);
        }

        return redirect()->route('customer.cart');
    }

    /**
     * Apply coupon code.
     */
    public function applyCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $code = (string) ($request->input('code') ?? $request->json('code') ?? '');

        try {
            $summary = CartService::applyCoupon($code);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => app()->getLocale() === 'ar' ? 'تم تطبيق رمز الخصم بنجاح!' : 'Coupon applied successfully!',
                    'cart' => $summary,
                ]);
            }

            return redirect()->route('customer.cart')->with('success', app()->getLocale() === 'ar' ? 'تم تطبيق رمز الخصم بنجاح!' : 'Coupon applied!');
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('customer.cart')->with('error', $e->getMessage());
        }
    }

    /**
     * Remove coupon code.
     */
    public function removeCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $summary = CartService::removeCoupon();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'cart' => $summary,
            ]);
        }

        return redirect()->route('customer.cart');
    }
}
