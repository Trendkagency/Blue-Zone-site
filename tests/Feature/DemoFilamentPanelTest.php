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
 * Demo branch: the Filament panel is a stub with an empty dashboard, so while DEMO_MODE is on its
 * URLs send the visitor to the real admin. With the demo off the panel is exactly as it was.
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

    public function test_the_stub_panel_sends_the_visitor_to_the_real_admin_in_demo_mode(): void
    {
        config(['demo.enabled' => true]);

        $this->get('/admin/filament')->assertRedirect(url('/admin'));
        $this->get('/admin/filament/login')->assertRedirect(url('/admin'));
    }

    public function test_the_stub_panel_still_serves_its_own_pages_with_the_demo_off(): void
    {
        config(['demo.enabled' => false]);

        $response = $this->get('/admin/filament/login');

        $response->assertOk();
        $response->assertSee('BLUE ZONE', false);
        $response->assertDontSee(Demo::brandName(), false);
        $response->assertDontSee(__('demo.banner_title'), false);
    }

    public function test_a_signed_in_user_is_sent_to_the_real_admin_too(): void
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

        $this->actingAs($user)->get('/admin/filament')->assertRedirect(url('/admin'));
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

    public function test_no_demo_screen_links_to_the_stub_panel(): void
    {
        config(['demo.enabled' => true]);

        // the paths a visitor is actually given
        $pages = ['/admin/login'];

        foreach ($pages as $page) {
            $html = (string) $this->get($page)->getContent();

            $this->assertStringNotContainsString('/admin/filament', $html, "{$page} links to the stub panel");
        }

        // and nowhere in the demo's own views or routes
        $offenders = [];

        foreach (['resources/views', 'routes'] as $directory) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($directory)));

            foreach ($files as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                if (str_contains((string) file_get_contents($file->getPathname()), 'admin/filament')) {
                    $offenders[] = $file->getPathname();
                }
            }
        }

        $this->assertSame([], $offenders, 'these files point at the stub panel: ' . implode(', ', $offenders));
    }
}
