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
 * The demo timer (skill trendk-demo): a reset every DEMO_RESET_DAYS, checked once a day,
 * with the last reset kept in a file because the reset wipes the database.
 */
class DemoResetTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');
        File::delete(Demo::markerPath());

        $role = Role::create(['name' => 'Super Admin', 'description' => 'x', 'permissions' => ['*']]);

        $this->admin = User::factory()->create([
            'email' => 'manager@demo.test',
            'password' => Hash::make(str()->random(40)),
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        File::delete(Demo::markerPath());
        File::delete(Demo::brandStorePath());

        parent::tearDown();
    }

    public function test_the_command_refuses_when_the_demo_is_off(): void
    {
        config(['demo.enabled' => false]);

        $this->artisan('demo:reset', ['--force' => true])->assertFailed();
    }

    public function test_a_fresh_demo_is_due_because_it_has_never_been_reset(): void
    {
        config(['demo.enabled' => true, 'demo.reset_days' => 3]);

        $this->assertTrue(Demo::isResetDue());
    }

    public function test_a_recent_reset_is_not_due_and_the_next_one_is_known(): void
    {
        config(['demo.enabled' => true, 'demo.reset_days' => 3, 'demo.reset_time' => '03:00']);

        File::ensureDirectoryExists(dirname(Demo::markerPath()));
        File::put(Demo::markerPath(), now()->subDay()->toIso8601String());

        $this->assertFalse(Demo::isResetDue());
        $this->assertSame(2, Demo::daysLeft());
        $this->assertNotNull(Demo::nextResetAt());
        $this->assertSame('03:00', Demo::nextResetAt()->format('H:i'));

        // --if-due stays quiet and reports when the next reset is
        $this->artisan('demo:reset --if-due')
            ->expectsOutputToContain('Not due yet')
            ->assertSuccessful();
    }

    public function test_an_old_reset_is_due_again(): void
    {
        config(['demo.enabled' => true, 'demo.reset_days' => 3]);

        File::ensureDirectoryExists(dirname(Demo::markerPath()));
        File::put(Demo::markerPath(), now()->subDays(4)->toIso8601String());

        $this->assertTrue(Demo::isResetDue());
        $this->assertSame(0, Demo::daysLeft());
    }

    public function test_reset_days_zero_never_resets_automatically(): void
    {
        config(['demo.enabled' => true, 'demo.reset_days' => 0]);

        $this->assertFalse(Demo::isResetDue());
        $this->assertNull(Demo::nextResetAt());
        $this->assertNull(Demo::daysLeft());
    }

    public function test_the_banner_tells_the_visitor_when_the_data_returns(): void
    {
        config(['demo.enabled' => true, 'demo.reset_days' => 3]);

        File::ensureDirectoryExists(dirname(Demo::markerPath()));
        File::put(Demo::markerPath(), now()->subDay()->toIso8601String());

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('tk-demo-banner', false)
            ->assertSeeText('Demo version')
            ->assertSeeText('in 2 days');
    }

    public function test_the_demo_does_not_ambush_a_first_visit_with_the_notification_modal(): void
    {
        config(['demo.enabled' => true]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            // the bell still opens it by hand; what is gone is the automatic prompt
            ->assertDontSee('Auto-prompt permission modal if default and not dismissed recently', false)
            ->assertSee('openFcmPermissionModal', false);

        config(['demo.enabled' => false]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Auto-prompt permission modal if default and not dismissed recently', false);
    }

    public function test_the_banner_is_absent_when_the_demo_is_off(): void
    {
        config(['demo.enabled' => false]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('tk-demo-banner', false);
    }
}
