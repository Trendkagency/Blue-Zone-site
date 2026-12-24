<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Brand;
use App\Support\Demo\Demo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Which name wins: the demo identity tab, or APP_NAME.
 *
 * The answer has to be visible on the screen where the choice is made, and reversible, or someone
 * edits the wrong one and cannot get back.
 */
class DemoNamePrecedenceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');
        config(['demo.enabled' => true, 'app.name' => 'Env Name Ltd']);
        File::delete(Demo::brandStorePath());

        $role = Role::create(['name' => 'Super Admin', 'description' => 'all', 'permissions' => ['*']]);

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

    public function test_the_settings_tab_wins_over_the_environment(): void
    {
        $this->assertSame('Env Name Ltd', Brand::name());

        $this->actingAs($this->admin)->post(route('admin.settings.demo-brand'), [
            'name' => 'Typed Name',
            'name_ar' => 'اسم',
            'color' => '#0F766E',
            'color_dark' => '#134E4A',
            'email' => 'hello@demo.test',
            'phone' => '+20 100 274 9136',
        ])->assertRedirect();

        $this->assertSame('Typed Name', Brand::name());
        $this->assertStringContainsString('Typed Name', (string) $this->get('/contact')->getContent());
    }

    public function test_clearing_the_name_goes_back_to_the_environment_value(): void
    {
        Demo::storeBrand(['name' => 'Typed Name']);
        $this->assertSame('Typed Name', Brand::name());

        $this->actingAs($this->admin)->post(route('admin.settings.demo-brand'), [
            'name' => '',
            'name_ar' => '',
            'color' => '#0F766E',
            'color_dark' => '#134E4A',
        ])->assertRedirect();

        $this->assertSame('Env Name Ltd', Brand::name());
        $this->assertStringContainsString('Env Name Ltd', (string) $this->get('/contact')->getContent());
    }

    public function test_the_tab_says_which_name_is_in_force(): void
    {
        $html = (string) $this->actingAs($this->admin)->get('/admin/settings?tab=demo')->getContent();

        $this->assertStringContainsString('APP_NAME', $html);
        $this->assertStringContainsString('Env Name Ltd', $html);

        Demo::storeBrand(['name' => 'Typed Name']);

        $html = (string) $this->actingAs($this->admin)->get('/admin/settings?tab=demo')->getContent();

        $this->assertStringContainsString('Typed Name', $html);
        $this->assertStringContainsString('Env Name Ltd', $html);
    }
}
