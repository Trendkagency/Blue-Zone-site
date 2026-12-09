<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ProductActiveStatusSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(
            ['name' => 'Super Administrator'],
            ['slug' => 'super-admin', 'permissions' => ['*'], 'is_system' => true]
        );

        $this->admin = User::firstOrCreate(
            ['email' => 'product.sync.tester@bluezone.com'],
            ['name' => 'Product Sync Tester', 'password' => bcrypt('password'), 'role_id' => $role->id, 'status' => 'active']
        );

        $this->category = Category::create([
            'name_en' => 'Cellular Health',
            'name_ar' => 'صحة الخلايا',
            'slug' => 'cellular-health',
        ]);
    }

    private function makeProduct(array $overrides = []): Product
    {
        $seq = Product::withTrashed()->count() + 1;

        return Product::create(array_merge([
            'category_id' => $this->category->id,
            'name_en' => "Blue Formula {$seq}",
            'name_ar' => "تركيبة بلو {$seq}",
            'slug' => "blue-formula-{$seq}",
            'sku' => "BZ-TST-00{$seq}",
            'price' => 250,
            'cost_price' => 100,
            'stock_online' => 20,
            'show_on_landing' => true,
            'status' => 'active',
        ], $overrides));
    }

    public function test_product_observer_synchronizes_status_and_is_active_bidirectionally(): void
    {
        $product = $this->makeProduct(['status' => 'active']);
        $this->assertTrue($product->is_active);
        $this->assertTrue($product->isEffectivelyActive());

        // Deactivate via status
        $product->status = 'inactive';
        $product->save();
        $product->refresh();

        $this->assertSame('inactive', $product->status);
        $this->assertFalse($product->is_active);
        $this->assertFalse($product->isEffectivelyActive());
        $this->assertSame(0, Product::active()->where('id', $product->id)->count());
        $this->assertSame(0, Product::forLanding()->where('id', $product->id)->count());

        // Reactivate via is_active
        $product->is_active = true;
        $product->save();
        $product->refresh();

        $this->assertSame('active', $product->status);
        $this->assertTrue($product->is_active);
        $this->assertTrue($product->isEffectivelyActive());
    }

    public function test_inactive_product_is_excluded_from_protocol_bundles_storefront_and_cart(): void
    {
        $primary = $this->makeProduct(['name_en' => 'Blue Shield', 'slug' => 'blue-shield-test']);
        $companion = $this->makeProduct(['name_en' => 'Blue Mind', 'slug' => 'blue-mind-test']);

        // Link companion in primary's synergistic protocol bundle
        $primary->section_settings = [
            'related' => [
                'bundle' => [
                    'enabled' => true,
                    'discount_type' => 'percentage',
                    'discount_value' => 15,
                    'product_ids' => [$companion->id],
                ],
            ],
        ];
        $primary->save();

        // While active, companion appears in bundle
        $this->assertNotNull($primary->fresh()->getSynergisticBundle());

        // Deactivate companion via one-click admin toggle endpoint
        $toggleRes = $this->actingAs($this->admin)
            ->postJson(route('admin.products.toggle-status', $companion->id));

        $toggleRes->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'inactive',
                'is_active' => false,
            ]);

        // 1. Excluded from storefront Synergistic Protocol Bundle
        $this->assertNull($primary->fresh()->getSynergisticBundle());

        // 2. Excluded from Admin Edit Step 6 complementary product picker (allProducts)
        $editRes = $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $primary->id));
        $editRes->assertOk();
        $allProducts = $editRes->viewData('allProducts');
        $this->assertFalse($allProducts->contains('id', $companion->id));

        // 3. Storefront direct product URL returns 404
        $this->get(route('customer.products.show', $companion->slug))->assertNotFound();

        // 4. CartService rejects adding inactive product
        $this->expectException(InvalidArgumentException::class);
        CartService::add($companion->id, 1);
    }
}
