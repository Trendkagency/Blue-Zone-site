<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function makeRole(string $name, array $permissions): Role
    {
        return Role::create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'permissions' => $permissions,
            'is_system' => true,
        ]);
    }

    protected function makeUser(Role $role, string $email = 'user@bluezone.test'): User
    {
        return User::create([
            'name' => 'Test ' . $role->name,
            'email' => $email,
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }

    protected function makeOrder(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'BZ-SEC-' . random_int(1000, 9999),
            'invoice_number' => 'INV-SEC-' . random_int(1000, 9999),
            'channel' => 'online',
            'customer_name' => 'Security Test Customer',
            'customer_email' => 'sec@bluezone.test',
            'customer_phone' => '+966500000000',
            'date' => now()->toDateString(),
            'status' => 'Pending',
            'payment_status' => 'Pending',
            'subtotal' => 100,
            'total' => 100,
        ], $overrides));
    }

    // ---- C2: order tracking must not be reachable by a guessable id ----

    public function test_order_tracking_rejects_numeric_id_and_order_number(): void
    {
        $order = $this->makeOrder();

        $this->get('/orders/track/' . $order->id)->assertStatus(404);
        $this->get('/orders/track/' . $order->order_number)->assertStatus(404);
        $this->get('/orders/' . $order->id . '/download-invoice')->assertStatus(404);
    }

    public function test_order_tracking_answers_404_when_the_token_column_is_missing(): void
    {
        // Reproduces a deployment that has the code but has not run the
        // public_token migration: the public page must not answer 500.
        $order = $this->makeOrder();
        \Illuminate\Support\Facades\Schema::table('orders', function ($table) {
            $table->dropUnique(['public_token']);
        });
        \Illuminate\Support\Facades\Schema::table('orders', function ($table) {
            $table->dropColumn('public_token');
        });

        $this->get('/orders/track/' . $order->id)->assertStatus(404);
        $this->get('/orders/track/abc123')->assertStatus(404);
        $this->get('/orders/' . $order->id . '/download-invoice')->assertStatus(404);
    }

    public function test_order_tracking_works_with_its_public_token(): void
    {
        $order = $this->makeOrder();

        $this->assertNotEmpty($order->public_token);

        $this->get('/orders/track/' . $order->public_token)->assertStatus(200);
        $this->get('/orders/' . $order->public_token . '/download-invoice')->assertStatus(200);
    }

    // ---- C3: admin utility endpoints are no longer public ----

    public function test_admin_utility_routes_require_authentication_and_permission(): void
    {
        foreach (['/fresh-products', '/clear-cache', '/migrate-database', '/seed-products'] as $uri) {
            $this->get($uri)->assertRedirect();
        }

        $salesRole = $this->makeRole('Sales Limited', ['orders.view']);
        $sales = $this->makeUser($salesRole, 'sales-limited@bluezone.test');

        $this->actingAs($sales, 'web')->get('/fresh-products')->assertStatus(403);
        $this->actingAs($sales, 'web')->get('/clear-cache')->assertStatus(403);
    }

    // ---- C1: no path may mark an order paid without the gateway ----

    public function test_session_id_in_query_string_does_not_mark_order_paid(): void
    {
        $order = $this->makeOrder();

        $this->get('/pay/order/' . $order->order_number . '?session_id=cs_test_fake')->assertStatus(200);

        $this->assertEquals('Pending', $order->fresh()->payment_status);
    }

    public function test_pay_process_does_not_mark_order_paid_without_a_gateway(): void
    {
        $order = $this->makeOrder();

        $this->post('/pay/order/' . $order->order_number . '/process', [
            'cardholder_name' => 'Security Test',
            'card_number' => '4242424242424242',
            'card_expiry' => '12/28',
            'card_cvc' => '123',
        ])->assertRedirect();

        $this->assertEquals('Pending', $order->fresh()->payment_status);
    }

    public function test_webhook_simulator_cannot_mark_order_paid(): void
    {
        $order = $this->makeOrder();

        $response = $this->postJson('/webhooks/simulate', [
            'gateway' => 'stripe',
            'order_number' => $order->order_number,
        ]);

        $this->assertContains($response->getStatusCode(), [400, 404]);
        $this->assertEquals('Pending', $order->fresh()->payment_status);
    }

    // ---- C5: the browser cannot set the price ----

    public function test_cart_ignores_client_supplied_price(): void
    {
        $category = Category::create([
            'name_en' => 'Security', 'name_ar' => 'أمان', 'slug' => 'security', 'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name_en' => 'SECURE PRODUCT',
            'name_ar' => 'منتج',
            'slug' => 'secure-product',
            'sku' => 'BZ-SEC-01',
            'price' => 250.00,
            'cost_price' => 100.00,
            'stock_online' => 20,
            'stock_offline' => 5,
            'low_stock_threshold' => 2,
            'status' => 'Active',
        ]);

        $this->post('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 1,
            'original_price' => 1,
            'savings' => 249,
            'tier_id' => 'tier_30',
            'tier_multiplier' => 1,
        ])->assertRedirect();

        $summary = CartService::getSummary();
        $line = collect($summary['items'])->firstWhere('id', $product->id);

        $this->assertNotNull($line, 'The product should be in the cart.');
        $this->assertEqualsWithDelta(250.00, (float) $line['price'], 0.01);
        $this->assertEqualsWithDelta(250.00, (float) $summary['subtotal'], 0.01);
    }

    // ---- H1: finance and HR are no longer open to every staff account ----

    public function test_finance_and_hr_require_their_permissions(): void
    {
        $salesRole = $this->makeRole('Sales Floor', ['orders.view', 'customers.view']);
        $sales = $this->makeUser($salesRole, 'sales-floor@bluezone.test');

        $this->actingAs($sales, 'web')->get('/admin/finance/dashboard')->assertStatus(403);
        $this->actingAs($sales, 'web')->get('/admin/hr/payroll')->assertStatus(403);
    }

    public function test_finance_is_reachable_with_the_permission(): void
    {
        $financeRole = $this->makeRole('Finance Officer', ['finance.view']);
        $officer = $this->makeUser($financeRole, 'finance@bluezone.test');

        $this->actingAs($officer, 'web')->get('/admin/finance/dashboard')->assertStatus(200);
    }

    // ---- H2: the Filament panel is not open to field users ----

    public function test_medical_rep_cannot_access_the_admin_panel(): void
    {
        $repRole = $this->makeRole('Medical Rep', ['orders.view']);
        $rep = $this->makeUser($repRole, 'rep@bluezone.test');

        $panel = \Filament\Facades\Filament::getPanel('admin');

        $this->assertFalse($rep->canAccessPanel($panel));
    }

    public function test_back_office_user_can_access_the_admin_panel(): void
    {
        $role = $this->makeRole('Back Office', ['products.view']);
        $user = $this->makeUser($role, 'backoffice@bluezone.test');

        $panel = \Filament\Facades\Filament::getPanel('admin');

        $this->assertTrue($user->canAccessPanel($panel));
    }

    // ---- H3: privilege escalation ----

    public function test_user_without_permission_cannot_grant_the_super_admin_role(): void
    {
        $adminRole = $this->makeRole('Super Admin', ['*']);
        $managerRole = $this->makeRole('HR Manager', ['users.view', 'users.edit']);

        $manager = $this->makeUser($managerRole, 'hr-manager@bluezone.test');
        $victim = $this->makeUser($managerRole, 'victim@bluezone.test');

        $this->actingAs($manager, 'web')
            ->put('/admin/users/' . $victim->id, [
                'name' => 'Victim',
                'email' => 'victim@bluezone.test',
                'status' => 'active',
                'role_id' => $adminRole->id,
            ])
            ->assertStatus(403);

        $this->assertNotEquals($adminRole->id, $victim->fresh()->role_id);
    }

    public function test_user_without_permission_cannot_impersonate_the_admin(): void
    {
        $adminRole = $this->makeRole('Super Admin', ['*']);
        $viewerRole = $this->makeRole('Support Viewer', ['users.view']);

        $admin = $this->makeUser($adminRole, 'root@bluezone.test');
        $viewer = $this->makeUser($viewerRole, 'viewer@bluezone.test');

        $this->actingAs($viewer, 'web')
            ->post('/admin/users/' . $admin->id . '/impersonate')
            ->assertStatus(403);
    }

    // ---- M4: a guest order belongs to nobody ----

    public function test_customer_cannot_open_a_guest_order(): void
    {
        $guestOrder = $this->makeOrder(['customer_id' => null]);

        $customer = Customer::create([
            'name' => 'Other Customer',
            'email' => 'other@bluezone.test',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($customer, 'customer')
            ->get('/account/orders/' . $guestOrder->order_number)
            ->assertStatus(403);
    }
}
