<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Demo\Demo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Demo identity (skill trendk-demo): the demo shows its own name and colour, never the client's,
 * and a brand chosen on the settings screen is kept outside the database so a reset cannot take it.
 */
class DemoIdentityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');
        config(['demo.enabled' => true]);

        File::delete(Demo::brandStorePath());

        $role = Role::create([
            'name' => 'Super Admin',
            'description' => 'Full system access',
            'permissions' => ['*'],
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Demo Manager',
            'email' => 'manager@demo.test',
            'password' => Hash::make(str()->random(40)),
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        File::delete(Demo::brandStorePath());

        parent::tearDown();
    }

    public function test_the_demo_brand_defaults_to_the_configured_identity(): void
    {
        $this->assertSame('Nova Pharma', Demo::brandName());
        $this->assertSame('نوفا فارما', Demo::brandName('ar'));
        $this->assertSame('#0F766E', Demo::brandColor());
    }

    public function test_a_brand_saved_on_the_settings_screen_is_kept_outside_the_database(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.settings.demo-brand'), [
                'name' => 'Delta Labs',
                'name_ar' => 'دلتا لابس',
                'tagline' => 'Demo',
                'tagline_ar' => 'تجريبي',
                'color' => '#B45309',
                'color_dark' => '#78350F',
                'email' => 'hello@demo.test',
                'phone' => '+201000000000',
            ])
            ->assertRedirect(route('admin.settings.index', ['tab' => 'demo']));

        $this->assertTrue(File::exists(Demo::brandStorePath()));

        $stored = json_decode(File::get(Demo::brandStorePath()), true);
        $this->assertSame('Delta Labs', $stored['name']);
        $this->assertSame('#B45309', $stored['color']);

        // the running app reads it back, and the settings rows follow
        $this->assertSame('Delta Labs', Demo::brandName());
        $this->assertSame('دلتا لابس', Demo::brandName('ar'));
        $this->assertSame('#B45309', Demo::brandColor());
        $this->assertSame('Delta Labs', Setting::get('brand_name_en'));
        $this->assertSame('#B45309', Setting::get('brand_color'));
    }

    public function test_the_stored_brand_is_read_even_when_the_config_says_otherwise(): void
    {
        File::ensureDirectoryExists(dirname(Demo::brandStorePath()));
        File::put(Demo::brandStorePath(), json_encode(['name' => 'Stored Name', 'color' => '#123456']));

        $this->assertSame('Stored Name', Demo::brandName());
        $this->assertSame('#123456', Demo::brandColor());
    }

    public function test_the_admin_shows_the_demo_identity_and_never_the_client(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.products.index'))->assertOk();

        $response->assertSeeText('Nova Pharma');
        $response->assertDontSeeText('BZ-OS');
        $response->assertDontSeeText('Blue Zone');
        $response->assertDontSeeText('Bluezone OS');
        $response->assertDontSeeText('بلو زون');
        $response->assertDontSee('assets/logo/logo-', false);
    }

    public function test_the_login_page_shows_the_demo_identity_and_never_the_client(): void
    {
        $response = $this->get(route('admin.login'))->assertOk();

        $response->assertSeeText('Nova Pharma');
        // visible text only: the layout carries an HTML comment with the client's name
        $response->assertDontSeeText('Blue Zone');
        $response->assertDontSeeText('بلو زون');
        $response->assertDontSee('assets/logo/logo-', false);
    }

    public function test_the_settings_screen_carries_the_demo_tab(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Demo identity')
            ->assertSee('admin/settings/demo-brand', false);
    }

    public function test_the_demo_tab_is_absent_when_the_demo_is_off(): void
    {
        config(['demo.enabled' => false]);

        $this->actingAs($this->admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('Demo identity');
    }
}
