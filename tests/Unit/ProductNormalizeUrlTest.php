<?php

namespace Tests\Unit;

use App\Models\Product;
use Tests\TestCase;

class ProductNormalizeUrlTest extends TestCase
{
    public function test_it_heals_double_slash_and_extensionless_asset_paths(): void
    {
        $this->assertSame('/assets/products/blue-mind.webp', Product::normalizeUrl('/assets//products/blue-mind'));
        $this->assertSame('/assets/products/blue-mind.webp', Product::normalizeUrl('assets//products/blue-mind'));
        $this->assertSame('/assets/products/blue-mind.webp', Product::normalizeUrl('/assets/products/blue-mind'));
        $this->assertSame(
            '/assets/products/blue-mind.webp',
            Product::normalizeUrl('https://blue-zone.trendksoftware.com/assets//products/blue-mind')
        );
    }

    public function test_it_heals_accidental_product_route_paths_to_product_assets(): void
    {
        $this->assertSame('/assets/products/blue-mind.webp', Product::normalizeUrl('/products/blue-mind'));
    }

    public function test_it_preserves_valid_local_storage_and_external_urls(): void
    {
        $this->assertSame('/assets/products/blue-mind.jpg', Product::normalizeUrl('/assets/products/blue-mind.jpg'));
        $this->assertSame('/storage/products/custom-item.webp', Product::normalizeUrl('/storage/products/custom-item.webp'));
        $this->assertSame('https://cdn.example.com/img.png', Product::normalizeUrl('https://cdn.example.com/img.png'));
    }

    public function test_it_falls_back_cleanly_for_unknown_extensionless_assets_and_garbage(): void
    {
        $this->assertSame('/assets/products/blue-mind.webp', Product::normalizeUrl('/assets/products/nonexistent-slug-xyz'));
        $this->assertSame('/assets/products/blue-mind.jpg', Product::normalizeUrl('invalid-faker-string'));
    }
}
