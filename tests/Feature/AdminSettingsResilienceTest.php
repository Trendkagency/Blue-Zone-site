<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsResilienceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * QA 21-12 (item 27): GET /admin/settings returned 500. A setting stored as JSON
     * comes back from Setting::getAll() as an array; the form echoed it through
     * <x-forms.input>, which raised a TypeError in htmlspecialchars() and took the
     * whole page down. The page must render and log instead.
     */
    public function test_settings_page_survives_a_json_typed_scalar_setting(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrator'],
            ['slug' => 'super-admin', 'permissions' => ['*'], 'is_system' => true]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@bluezone.com'],
            ['name' => 'Bluezone Admin', 'password' => bcrypt('password'), 'role_id' => $role->id, 'status' => 'active']
        );

        // A setting saved once as an array/JSON comes back from Setting::getAll() as an
        // array. The form renders it through <x-forms.input>, which used to choke on it.
        Setting::create([
            'key' => 'site_name',
            'value' => json_encode(['BLUE ZONE', 'legacy']),
            'type' => 'json',
            'group' => 'general',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.settings.index'));

        $response->assertStatus(200);
        $response->assertSee('BLUE ZONE', false);
        $response->assertSee('legacy', false);
    }
}
