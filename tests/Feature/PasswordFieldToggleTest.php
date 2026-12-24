<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The admin sign-in form asked for the password with no way to check what was
 * typed. The shared input component now renders a show/hide toggle for every
 * password field.
 */
class PasswordFieldToggleTest extends TestCase
{
    public function test_admin_login_password_field_has_a_show_hide_toggle(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('bz-password-toggle', false);
        $response->assertSee('aria-label="Show password"', false);
        $response->assertSee('fa-solid fa-eye', false);
    }

    public function test_a_text_field_does_not_get_a_toggle(): void
    {
        $html = $this->blade('<x-forms.input name="email" type="email" />');

        $this->assertStringNotContainsString('bz-password-toggle', (string) $html);
    }
}
