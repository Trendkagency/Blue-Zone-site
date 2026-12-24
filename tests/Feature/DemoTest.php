<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Demo\Demo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Demo environment (skill trendk-demo). Runs with or without Pest, and switches the demo on
 * for itself so the rest of the suite keeps testing the product.
 */
class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');

        $role = Role::create([
            'name' => 'Super Admin',
            'description' => 'Full system access',
            'permissions' => ['*'],
        ]);

        foreach (array_keys(Demo::users()) as $email) {
            User::factory()->create([
                'name' => 'Demo Person',
                'email' => $email,
                'password' => Hash::make(str()->random(40)),
                'role_id' => $role->id,
                'status' => 'active',
            ]);
        }
    }

    private function enableDemo(): void
    {
        config(['demo.enabled' => true]);
    }

    // ---------------------------------------------------------------- demo off (the product)

    public function test_demo_off_keeps_the_normal_login_and_disables_the_demo_routes(): void
    {
        config(['demo.enabled' => false]);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertDontSee('tk-demo-login', false)
            ->assertSee('staffLoginForm', false);

        $this->post(route('admin.demo-login'), ['email' => 'manager@demo.test'])->assertNotFound();
        $this->get('/demo/sso?email=manager@demo.test')->assertNotFound();
    }

    // ---------------------------------------------------------------- login cards

    public function test_login_page_renders_one_card_per_demo_account(): void
    {
        $this->enableDemo();

        $response = $this->get(route('admin.login'))->assertOk();

        foreach (array_keys(Demo::users()) as $email) {
            $response->assertSee('value="'.$email.'"', false);
        }

        $response->assertSee('Demo Manager');
        $response->assertSee('Demo Inventory Officer');
        $this->assertCount(4, Demo::loginCards());
    }

    public function test_a_card_signs_that_demo_user_in(): void
    {
        $this->enableDemo();

        $user = User::where('email', 'sales@demo.test')->firstOrFail();

        $this->post(route('admin.demo-login'), ['email' => 'sales@demo.test'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_any_other_email_is_refused(): void
    {
        $this->enableDemo();

        $this->post(route('admin.demo-login'), ['email' => 'someone@example.com'])->assertForbidden();
        $this->post(route('admin.demo-login'), ['email' => 'admin@bluezone.com'])->assertForbidden();

        $this->assertGuest();
    }

    // ---------------------------------------------------------------- SSO links

    public function test_a_signed_link_lands_an_authenticated_session_on_the_admin(): void
    {
        $this->enableDemo();

        $user = User::where('email', 'manager@demo.test')->firstOrFail();
        $link = Demo::link('manager@demo.test');

        $this->get($link)->assertRedirect(Demo::home());

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_signed_link_can_land_on_a_deep_page(): void
    {
        $this->enableDemo();

        $this->get(Demo::link('manager@demo.test', '/admin/products'))
            ->assertRedirect(url('/admin/products'));

        $this->assertAuthenticated();
    }

    public function test_unsigned_tampered_and_expired_links_are_refused(): void
    {
        $this->enableDemo();

        // unsigned
        $this->get('/demo/sso?email=manager@demo.test')->assertForbidden();

        // tampered: a valid signature for one email, used for another
        $signed = Demo::link('sales@demo.test');
        $this->get(str_replace('sales%40demo.test', 'manager%40demo.test', $signed))->assertForbidden();

        // tampered: the signature itself changed
        $this->get(substr($signed, 0, -4).'beef')->assertForbidden();

        // expired
        $expired = Demo::link('manager@demo.test', null, -1);
        $this->get($expired)->assertForbidden();

        $this->assertGuest();
    }

    public function test_a_link_never_redirects_off_site(): void
    {
        $this->enableDemo();

        $evil = URL::temporarySignedRoute('demo.sso', now()->addDay(), [
            'email' => 'manager@demo.test',
            'to' => '//evil.example.com/steal',
        ]);

        $this->get($evil)->assertRedirect(Demo::home());
        $this->assertAuthenticated();
    }

    public function test_a_link_for_a_non_demo_email_is_refused(): void
    {
        $this->enableDemo();

        User::factory()->create(['email' => 'staff@bluezone.com', 'status' => 'active']);

        $this->get(Demo::link('staff@bluezone.com'))->assertForbidden();
        $this->assertGuest();
    }
}
