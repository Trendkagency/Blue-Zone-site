<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\Demo\Demo;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The acceptance test for settings-controlled design (skill trendk-demo): a brand chosen on the
 * settings screen is still there after a reset, because it lives outside the database and the
 * seeder re-applies it.
 *
 * No RefreshDatabase: the reset runs migrate:fresh, which cannot happen inside the trait's
 * transaction on sqlite. The reset itself is what prepares the database here.
 */
class DemoResetAcceptanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');
        File::delete(Demo::markerPath());
        File::delete(Demo::brandStorePath());
    }

    protected function tearDown(): void
    {
        File::delete(Demo::markerPath());
        File::delete(Demo::brandStorePath());

        parent::tearDown();
    }

    public function test_a_brand_edited_in_the_settings_screen_survives_a_reset(): void
    {
        config(['demo.enabled' => true, 'demo.reset_days' => 3, 'demo.reset_time' => '03:00']);

        Demo::storeBrand([
            'name' => 'Delta Labs',
            'name_ar' => 'دلتا لابس',
            'tagline' => 'Demo',
            'tagline_ar' => 'تجريبي',
            'color' => '#B45309',
            'color_dark' => '#78350F',
            'email' => 'hello@demo.test',
            'phone' => '+201000000000',
        ]);

        $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

        // the brand survived the wipe, and the seeder wrote it back into the fresh settings rows
        $this->assertSame('Delta Labs', Demo::brandName());
        $this->assertSame('دلتا لابس', Demo::brandName('ar'));
        $this->assertSame('#B45309', Demo::brandColor());
        $this->assertSame('Delta Labs', Setting::get('brand_name_en'));
        $this->assertSame('#B45309', Setting::get('brand_color'));

        // the reset really wiped and re-seeded
        $this->assertDatabaseHas('users', ['email' => 'manager@demo.test']);
        $this->assertDatabaseHas('users', ['email' => 'inventory@demo.test']);
        $this->assertDatabaseMissing('users', ['email' => 'admin@bluezone.com']);
        $this->assertDatabaseMissing('users', ['email' => 'm.elkholy@bluezone.com']);

        $this->assertNotNull(Demo::lastResetAt());
        $this->assertFalse(Demo::isResetDue());
    }

    public function test_a_reset_leaves_no_client_name_anywhere_a_visitor_can_read(): void
    {
        config(['demo.enabled' => true]);

        $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

        // the free text a visitor reads on a screen, including the rows that keep their own copy
        // of a customer's name, the storefront slogans and the settings the pages read
        $targets = [
            'products' => ['name_en', 'name_ar', 'tagline_en', 'brand'],
            'orders' => ['customer_name', 'customer_email'],
            'customers' => ['name', 'email'],
            'employees' => ['first_name', 'last_name', 'email'],
            'suppliers' => ['name_en', 'contact_name'],
            'hero_slides' => ['title_en', 'card_title_en', 'card_badge_en'],
            'settings' => ['value'],
        ];

        $markers = ['Blue Zone', 'Bluezone', 'BLUE ZONE', 'BZ-OS', 'بلو زون', 'bluezone', 'example.com'];
        $found = [];

        foreach ($targets as $table => $columns) {
            foreach ($columns as $column) {
                foreach ($markers as $marker) {
                    $hits = \Illuminate\Support\Facades\DB::table($table)
                        ->where($column, 'like', '%' . $marker . '%')
                        ->count();

                    if ($hits > 0) {
                        $found[] = "{$table}.{$column} still has '{$marker}' in {$hits} row(s)";
                    }
                }
            }
        }

        $this->assertSame([], $found, implode('; ', $found));
    }

    public function test_a_reset_wipes_the_files_a_visitor_uploaded(): void
    {
        config(['demo.enabled' => true]);

        $uploads = public_path('uploads/demo-reset-test');
        $public = storage_path('app/public/demo-reset-test');

        File::ensureDirectoryExists($uploads);
        File::ensureDirectoryExists($public);
        File::put($uploads . '/product.jpg', 'visitor upload');
        File::put($public . '/catalogue.pdf', 'visitor upload');

        $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

        // the visitor's files are gone, so nothing they uploaded is still served after a reset
        $this->assertFileDoesNotExist($uploads . '/product.jpg');
        $this->assertFileDoesNotExist($public . '/catalogue.pdf');

        // and the folders the app writes into are still there, ready for the next visitor
        $this->assertDirectoryExists(public_path('uploads'));
        $this->assertDirectoryExists(storage_path('app/public'));

        File::deleteDirectory($uploads);
        File::deleteDirectory($public);
    }
}
