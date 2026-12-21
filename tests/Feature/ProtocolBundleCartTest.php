<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests for the storefront protocol-bundle add-to-cart path.
 *
 * Bug 1: the bundle button showed a success toast while the cart drawer still
 *        said "Your Protocol Cart is Empty" — the drawer never refreshed
 *        because the client called BLUEZONE_CART.fetchCart(), which cart.js
 *        never exported.
 * Bug 2: the empty drawer's "EXPLORE FORMULATIONS" call to action pointed at
 *        /shop, a route that does not exist, so it 404'd.
 */
class ProtocolBundleCartTest extends TestCase
{
    use RefreshDatabase;

    protected Product $primary;
    protected Product $companion;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name_en' => 'Cognitive',
            'name_ar' => 'الإدراك والتركيز',
            'slug' => 'cognitive',
            'is_active' => true,
        ]);

        $this->primary = Product::create([
            'category_id' => $category->id,
            'name_en' => 'BLUE MIND',
            'name_ar' => 'بلو مايند',
            'slug' => 'blue-mind',
            'sku' => 'BZ-MIND-01',
            'price' => 100.00,
            'cost_price' => 25.00,
            'stock_online' => 50,
            'stock_offline' => 20,
            'low_stock_threshold' => 10,
            'status' => 'Active',
        ]);

        $this->companion = Product::create([
            'category_id' => $category->id,
            'name_en' => 'BLUE ENERGY',
            'name_ar' => 'بلو إنرجي',
            'slug' => 'blue-energy',
            'sku' => 'BZ-ENRG-01',
            'price' => 100.00,
            'cost_price' => 25.00,
            'stock_online' => 50,
            'stock_offline' => 20,
            'low_stock_threshold' => 10,
            'status' => 'Active',
        ]);

        $this->primary->section_settings = [
            'related' => [
                'bundle' => [
                    'enabled' => true,
                    'product_ids' => [$this->companion->id],
                    'discount_type' => 'percentage',
                    'discount_value' => 20,
                ],
            ],
        ];
        $this->primary->save();
    }

    public function test_bundle_add_returns_every_selected_item(): void
    {
        $response = $this->postJson('/cart/add-bundle', [
            'items' => [
                ['product_id' => $this->primary->id, 'quantity' => 1],
                ['product_id' => $this->companion->id, 'quantity' => 1],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);

        $cart = CartService::getSummary();
        $this->assertCount(2, $cart['items'], 'Both bundle products must reach the server cart.');
        $this->assertSame(2, $cart['count']);
    }

    public function test_client_supplied_bundle_prices_are_ignored(): void
    {
        $this->postJson('/cart/add-bundle', [
            'items' => [
                ['product_id' => $this->primary->id, 'quantity' => 1, 'price' => 1, 'discounted_price' => 1],
                ['product_id' => $this->companion->id, 'quantity' => 1, 'price' => 1, 'discounted_price' => 1],
            ],
        ])->assertOk();

        $cart = CartService::getSummary();

        foreach ($cart['items'] as $item) {
            $this->assertGreaterThan(1, $item['price'], 'A client-supplied price must never reach the cart.');
        }
    }

    public function test_bundle_discount_comes_from_the_product_configuration(): void
    {
        $this->postJson('/cart/add-bundle', [
            'items' => [
                ['product_id' => $this->primary->id, 'quantity' => 1],
                ['product_id' => $this->companion->id, 'quantity' => 1],
            ],
        ])->assertOk();

        $cart = CartService::getSummary();
        $prices = collect($cart['items'])->pluck('price')->sort()->values()->all();

        // 20% off 100.00 = 80.00 for each member of the configured bundle.
        $this->assertEquals([80.0, 80.0], array_map(fn ($p) => round((float) $p, 2), $prices));
        $this->assertEquals(160.0, round((float) $cart['subtotal'], 2));
        $this->assertEquals(40.0, round((float) $cart['tier_savings'], 2));
    }

    public function test_bundle_discount_is_not_applied_to_products_outside_the_bundle(): void
    {
        $outsider = Product::create([
            'category_id' => $this->primary->category_id,
            'name_en' => 'BLUE SHIELD',
            'name_ar' => 'بلو شيلد',
            'slug' => 'blue-shield',
            'sku' => 'BZ-SHLD-01',
            'price' => 100.00,
            'cost_price' => 25.00,
            'stock_online' => 50,
            'stock_offline' => 20,
            'low_stock_threshold' => 10,
            'status' => 'Active',
        ]);

        $this->postJson('/cart/add-bundle', [
            'items' => [
                ['product_id' => $this->primary->id, 'quantity' => 1],
                ['product_id' => $outsider->id, 'quantity' => 1],
            ],
        ])->assertOk();

        $cart = CartService::getSummary();
        $outsiderItem = collect($cart['items'])->firstWhere('id', $outsider->id);

        $this->assertNotNull($outsiderItem);
        $this->assertEquals(100.0, round((float) $outsiderItem['price'], 2));
    }

    public function test_cart_drawer_refresh_api_exists_in_the_cart_client(): void
    {
        $cartJs = file_get_contents(public_path('js/cart.js'));

        $this->assertStringContainsString(
            'fetchCart:',
            $cartJs,
            'The product page refreshes the drawer with BLUEZONE_CART.fetchCart(); cart.js must export it.'
        );
        $this->assertStringContainsString('sync: syncWithServer', $cartJs);
    }

    public function test_empty_cart_call_to_action_does_not_point_at_a_missing_route(): void
    {
        $cartJs = file_get_contents(public_path('js/cart.js'));

        $this->assertStringNotContainsString('href="/shop"', $cartJs, 'The empty-cart CTA pointed at a route that does not exist.');
        $this->assertStringContainsString('BLUEZONE_CART_ROUTES.products', $cartJs);
    }

    public function test_legacy_shop_url_redirects_to_the_catalogue(): void
    {
        $response = $this->get('/shop');

        $response->assertRedirect('/products');
        $this->assertSame(302, $response->getStatusCode());
    }
}
