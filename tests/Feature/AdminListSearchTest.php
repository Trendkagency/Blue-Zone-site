<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * QA items 07, 08, 14 and 20: a list page showed two search boxes - the page's
 * own filter form and the table toolbar's quick filter. The toolbar filter is the
 * one that stays, and it now searches server-side as you type.
 */
class AdminListSearchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrator'],
            ['slug' => 'super-admin', 'permissions' => ['*'], 'is_system' => true]
        );

        return User::firstOrCreate(
            ['email' => 'admin@bluezone.com'],
            ['name' => 'Bluezone Admin', 'password' => bcrypt('password'), 'role_id' => $role->id, 'status' => 'active']
        );
    }

    public function test_double_search_bar_screens_keep_only_the_quick_filter(): void
    {
        $admin = $this->admin();

        foreach (['admin.categories.index', 'admin.customers.index', 'admin.work-orders.index', 'admin.inventory.movements'] as $route) {
            $response = $this->actingAs($admin)->get(route($route));

            $response->assertOk();
            $html = $response->getContent();
            $this->assertSame(1, substr_count($html, 'data-table-filter'), "$route should render one quick filter");
            $this->assertSame(0, substr_count($html, 'name="search"'), "$route should not also render a page search box");
        }
    }

    public function test_pages_without_a_toolbar_keep_one_live_search_box(): void
    {
        $admin = $this->admin();

        foreach (['admin.warehouses.index', 'admin.finance.ar-statement', 'admin.finance.inventory-report', 'admin.finance.purchase-invoices.index'] as $route) {
            $response = $this->actingAs($admin)->get(route($route));

            $response->assertOk();
            $html = $response->getContent();
            $this->assertSame(1, substr_count($html, 'name="search"'), "$route should keep exactly one search box");
        }
    }
}
