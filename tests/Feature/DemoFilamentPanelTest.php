<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Demo\Demo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Demo branch: the Filament panel at /admin/filament carries the demo identity and the demo banner
 * while DEMO_MODE is on, and is exactly as it was with the demo off.
 */
class DemoFilamentPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');
        File::delete(Demo::brandStorePath());
    }

    public function test_the_panel_login_shows_the_demo_identity_and_never_the_client(): void
    {
        config(['demo.enabled' => true]);

        $response = $this->get('/admin/filament/login');

        $response->assertOk();
        $response->assertSee(Demo::brandName(), false);
        $response->assertSee(__('demo.banner_title'), false);

        foreach (Demo::clientMarkers() as $marker) {
            $response->assertDontSee($marker, false);
        }
    }

    public function test_the_panel_login_is_unchanged_with_the_demo_off(): void
    {
        config(['demo.enabled' => false]);

        $response = $this->get('/admin/filament/login');

        $response->assertOk();
        $response->assertSee('BLUE ZONE', false);
        $response->assertDontSee(Demo::brandName(), false);
        $response->assertDontSee(__('demo.banner_title'), false);
    }

    public function test_the_panel_shows_the_demo_banner_to_a_signed_in_user(): void
    {
        config(['demo.enabled' => true]);

        $role = Role::create([
            'name' => 'Super Admin',
            'description' => 'Full system access',
            'permissions' => ['*'],
        ]);

        $user = User::factory()->create([
            'name' => 'Demo Manager',
            'email' => 'manager@demo.test',
            'password' => Hash::make(str()->random(40)),
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get('/admin/filament');

        $response->assertOk();
        $response->assertSee('tk-demo-banner', false);
        $response->assertSee(__('demo.banner_title'), false);

        foreach (Demo::clientMarkers() as $marker) {
            $response->assertDontSee($marker, false);
        }
    }

    public function test_the_demo_mark_is_an_inline_svg_on_the_brand_colour(): void
    {
        config(['demo.enabled' => true]);

        $uri = Demo::logoDataUri();

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $uri);

        $svg = base64_decode(substr($uri, strlen('data:image/svg+xml;base64,')));

        $this->assertStringContainsString(Demo::brandColor(), $svg);
        $this->assertStringContainsString(mb_strtoupper(mb_substr(Demo::brandName(), 0, 2)), $svg);
    }

    public function test_the_banner_pluralises_the_days_left(): void
    {
        app()->setLocale('en');

        $this->assertSame(
            'The data returns to its original state in 1 day',
            trans_choice('demo.banner_days', 1, ['days' => 1])
        );

        $this->assertSame(
            'The data returns to its original state in 3 days',
            trans_choice('demo.banner_days', 3, ['days' => 3])
        );
    }
}
