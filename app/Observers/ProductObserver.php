<?php

namespace App\Observers;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class ProductObserver
{
    /**
     * Keep `status` and legacy `is_active` strictly synchronized as a Single Source of Truth.
     */
    public function saving(Product $product): void
    {
        if (! $product->exists) {
            if ($product->status === null || $product->status === '') {
                $isActive = $product->is_active !== null ? (bool) $product->is_active : true;
                $product->status = $isActive ? 'active' : 'inactive';
                $product->is_active = $isActive;
            } else {
                $normalized = strtolower((string) $product->status);
                $product->status = $normalized;
                $product->is_active = ($normalized === 'active');
            }

            return;
        }

        if ($product->isDirty('status')) {
            $normalized = strtolower((string) $product->status);
            $product->status = $normalized;
            $product->is_active = ($normalized === 'active');
        } elseif ($product->isDirty('is_active')) {
            $isActive = (bool) $product->is_active;
            $product->is_active = $isActive;
            $product->status = $isActive ? 'active' : 'inactive';
        }
    }

    public function saved(Product $product): void
    {
        $this->flushProductCaches($product);
    }

    public function deleted(Product $product): void
    {
        $this->flushProductCaches($product);
    }

    public function restored(Product $product): void
    {
        $this->flushProductCaches($product);
    }

    private function flushProductCaches(Product $product): void
    {
        Cache::forget('bz_landing_products');
        Cache::forget('bz_active_products');
        Cache::forget('bz_shop_catalog');
        if (! empty($product->slug)) {
            Cache::forget('bz_product_' . $product->slug);
        }
    }
}
