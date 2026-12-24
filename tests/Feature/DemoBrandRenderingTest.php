<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Demo\Demo;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The rule for the demo: every name a visitor reads comes from `app.name`, not from a literal in a
 * view, a lang file or a seeded row. This test fetches the real pages and fails if any brand other
 * than the current app name appears in them, so a name typed into a template cannot ship.
 *
 * No RefreshDatabase: the demo reset seeds the database this test reads.
 */
class DemoBrandRenderingTest extends TestCase
{
    private const BRAND = 'Aurora Labs';

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');
        config(['demo.enabled' => true]);

        File::delete(Demo::brandStorePath());
        File::delete(Demo::markerPath());

        $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

        // the identity a visitor must see: set after seeding, so anything that reads a literal
        // instead of app.name is caught rather than accidentally matching what the seed wrote
        config([
            'app.name' => self::BRAND,
            'mail.from.address' => 'hello@aurora.test',
        ]);
    }

    protected function tearDown(): void
    {
        File::delete(Demo::markerPath());
        File::delete(Demo::brandStorePath());

        parent::tearDown();
    }

    /** @return array<int, string> */
    public static function storefrontPages(): array
    {
        return [['/'], ['/about'], ['/contact'], ['/blog'], ['/cart'], ['/products']];
    }

    #[DataProvider('storefrontPages')]
    public function test_a_storefront_page_shows_only_the_app_name(string $path): void
    {
        $response = $this->get($path);

        if ($response->isRedirect()) {
            $response = $this->get($response->headers->get('Location'));
        }

        $response->assertOk();

        $this->assertPageCarriesOnlyTheBrand((string) $response->getContent(), $path);
    }

    public function test_the_admin_pages_show_only_the_app_name(): void
    {
        $manager = User::query()->where('email', 'manager@demo.test')->firstOrFail();

        foreach (['/admin', '/admin/orders', '/admin/products', '/admin/settings'] as $path) {
            $response = $this->actingAs($manager)->get($path);

            $response->assertOk();

            $this->assertPageCarriesOnlyTheBrand((string) $response->getContent(), $path);
        }
    }

    public function test_the_brand_in_the_page_is_the_one_from_the_environment(): void
    {
        $html = (string) $this->get('/contact')->getContent();

        $this->assertStringContainsString(self::BRAND, $html);
        $this->assertStringContainsString('support@aurora.test', $html);
    }

    private function assertPageCarriesOnlyTheBrand(string $html, string $path): void
    {
        // a JavaScript identifier is not a name a visitor reads
        $visible = preg_replace('/<script\b[^>]*>.*?<\/script>|<style\b[^>]*>.*?<\/style>/is', '', $html) ?? $html;

        $forbidden = [
            'Blue Zone', 'BLUE ZONE', 'Bluezone', 'BZ-OS', 'بلو زون', 'bluezone.com', 'example.com',
            'Nova Pharma', 'Laravel',
        ];

        foreach ($forbidden as $literal) {
            $this->assertStringNotContainsString(
                $literal,
                $visible,
                "{$path} still shows '{$literal}' instead of the name from app.name"
            );
        }
    }
}
