<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ComingSoonTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_is_open_by_default(): void
    {
        $this->get('/')->assertOk()->assertViewIs('customer.home.index');
    }

    public function test_home_shows_the_page_and_is_not_cached_when_on(): void
    {
        $this->switchOn();

        $response = $this->get('/')->assertOk()->assertViewIs('coming-soon')->assertSee('Good mornings are coming.');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    #[DataProvider('hiddenPages')]
    public function test_other_storefront_pages_redirect_home_when_on(string $path): void
    {
        $this->switchOn();

        $this->get($path)->assertRedirect(route('customer.home'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function hiddenPages(): array
    {
        return [
            'shop' => ['/shop'],
            'products' => ['/products'],
            'one product' => ['/products/blue-mind'],
            'cart' => ['/cart'],
            'checkout' => ['/checkout'],
            'customer login' => ['/login'],
            'customer account' => ['/account'],
            'unnamed science page' => ['/science/blue-mind'],
        ];
    }

    public function test_storefront_actions_are_refused_when_on(): void
    {
        $this->switchOn();

        $this->postJson('/cart/add', ['product_id' => 1])->assertStatus(503);
        $this->post('/checkout')->assertStatus(503);
        $this->getJson('/cart/items')->assertStatus(503);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_existing_customers_can_still_track_and_pay_when_on(): void
    {
        $this->switchOn();
        $order = $this->createOrder();

        $this->get(route('orders.track', $order->public_token))->assertOk();
        $this->get(route('customer.order-pay', $order->order_number))->assertOk()->assertViewIs('customer.orders.pay');
        $this->get(route('customer.checkout.confirmation', $order->order_number))->assertOk();
    }

    public function test_admin_mr_and_webhook_routes_are_not_hidden_when_on(): void
    {
        $this->switchOn();

        $this->get('/admin/login')->assertOk();
        $this->get('/mr')->assertRedirect(route('admin.login'));
        $this->assertNotSame(503, $this->post('/webhooks/payment/stripe')->getStatusCode());
    }

    public function test_only_staff_who_can_open_settings_see_the_storefront_when_on(): void
    {
        $this->switchOn();

        $this->actingAs($this->userWith(['settings.view']))->get('/')
            ->assertViewIs('customer.home.index')
            ->assertSee(__('coming_soon.staff_notice'));

        $this->actingAs($this->userWith(['orders.view']))->get('/')->assertViewIs('coming-soon');
    }

    public function test_page_is_shown_in_arabic(): void
    {
        $this->switchOn();

        $this->get('/?lang=ar')->assertSee('dir="rtl"', false)->assertSee('صباحات أجمل في الطريق');
    }

    public function test_admin_can_switch_the_page_on_and_off_without_changing_other_settings(): void
    {
        Setting::set('enable_whatsapp', true, 'general', 'boolean');
        Setting::set('timezone', 'Africa/Cairo');
        $admin = $this->userWith(['settings.view', 'settings.edit']);

        $this->actingAs($admin)->put(route('admin.settings.coming-soon.update'), [
            'enabled' => '1',
            'title_en' => 'Nearly there',
            'launch_at' => '2027-01-10T09:00',
        ])->assertRedirect(route('admin.settings.coming-soon.edit'))->assertSessionHasNoErrors();

        $this->assertTrue(Setting::get('coming_soon_enabled'));
        $this->assertSame('2027-01-10T07:00:00Z', Setting::get('coming_soon_launch_at'));
        $this->assertTrue(Setting::get('enable_whatsapp'));
        $this->actingAs($admin)->get(route('admin.settings.coming-soon.edit'))
            ->assertOk()->assertSee('value="2027-01-10T09:00"', false)->assertSee('Nearly there');

        $this->actingAs($admin)->put(route('admin.settings.coming-soon.update'), [])->assertSessionHasNoErrors();

        $this->assertFalse(Setting::get('coming_soon_enabled'));
        auth('web')->logout();
        $this->get('/')->assertViewIs('customer.home.index');
    }

    public function test_saving_needs_the_edit_permission(): void
    {
        $this->put(route('admin.settings.coming-soon.update'), ['enabled' => '1'])->assertRedirect(route('admin.login'));

        $this->actingAs($this->userWith(['settings.view']))
            ->put(route('admin.settings.coming-soon.update'), ['enabled' => '1'])
            ->assertForbidden();

        $this->assertFalse(Setting::get('coming_soon_enabled', false));
    }

    public function test_invalid_launch_date_is_rejected(): void
    {
        $this->actingAs($this->userWith(['settings.view', 'settings.edit']))
            ->put(route('admin.settings.coming-soon.update'), ['enabled' => '1', 'launch_at' => 'tomorrow'])
            ->assertSessionHasErrors('launch_at');

        $this->assertFalse(Setting::get('coming_soon_enabled', false));
    }

    public function test_countdown_follows_the_launch_date_and_never_opens_the_store(): void
    {
        $this->switchOn();
        $this->get('/')->assertDontSee('data-opening=', false);

        $this->travelTo('2027-01-01 00:00:00');
        Setting::set('coming_soon_launch_at', '2027-01-10T07:00:00Z');
        $this->get('/')->assertSee('data-opening="2027-01-10T07:00:00Z"', false)->assertSee('10 January 2027');

        $this->travelTo('2027-02-01 00:00:00');
        $this->get('/')->assertViewIs('coming-soon')->assertSee('Opening very soon');
    }

    public function test_page_opens_where_the_sun_rose_most_recently(): void
    {
        $this->switchOn();

        $this->travelTo('2027-01-10 13:00:00');
        $this->get('/')->assertSee('It’s 7:00 am in Nicoya, Costa Rica');

        $this->travelTo('2027-01-10 22:00:00');
        $this->get('/')->assertSee('It’s 7:00 am in Okinawa, Japan');
    }

    public function test_staff_can_preview_while_the_page_is_off(): void
    {
        $this->actingAs($this->userWith(['settings.view']))
            ->get(route('admin.settings.coming-soon.preview'))
            ->assertOk()->assertViewIs('coming-soon');

        $this->actingAs($this->userWith(['orders.view']))
            ->get(route('admin.settings.coming-soon.preview'))->assertForbidden();
    }

    private function switchOn(): void
    {
        Setting::set('coming_soon_enabled', true, 'coming_soon', 'boolean');
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function userWith(array $permissions): User
    {
        $name = 'Role '.implode(' ', $permissions);
        $role = Role::create(['name' => $name, 'slug' => str($name)->slug(), 'permissions' => $permissions]);

        return User::factory()->create(['role_id' => $role->id, 'status' => 'active']);
    }

    private function createOrder(): Order
    {
        return Order::create([
            'order_number' => 'BZ-COMING-SOON',
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '+201000000000',
            'date' => now()->toDateString(),
            'status' => 'Pending',
            'payment_status' => 'Unpaid',
            'payment_method' => 'cod',
            'subtotal' => 100,
            'total' => 100,
        ])->refresh();
    }
}
