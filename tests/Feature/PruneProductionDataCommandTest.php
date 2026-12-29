<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PruneProductionDataCommandTest extends TestCase
{
    protected string $databaseFile;

    protected string $backupFolder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databaseFile = sys_get_temp_dir().'/bz-prune-test-'.uniqid().'.sqlite';
        touch($this->databaseFile);
        $this->backupFolder = sys_get_temp_dir().'/bz-prune-backups-'.uniqid();
        mkdir($this->backupFolder, 0777, true);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->databaseFile,
        ]);
        DB::purge('sqlite');

        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

        $this->seedMinimalData();
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        @unlink($this->databaseFile);
        foreach (glob($this->backupFolder.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->backupFolder);

        parent::tearDown();
    }

    protected function seedMinimalData(): void
    {
        DB::table('roles')->insert([
            'name' => 'Admin',
            'permissions' => json_encode(['*']),
            'users_count' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('users')->insert([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('secret'),
            'role_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('categories')->insert([
            'name_en' => 'Joint Care',
            'name_ar' => 'المفاصل',
            'slug' => 'joint-care',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('products')->insert([
            'slug' => 'product-one',
            'sku' => 'BZ-001',
            'name_en' => 'Product One',
            'name_ar' => 'منتج',
            'category_id' => 1,
            'price' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('customers')->insert([
            'name' => 'Customer One',
            'email' => 'customer@example.test',
            'phone' => '01000000000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('orders')->insert([
            'order_number' => 'ORD-1',
            'customer_name' => 'Customer One',
            'customer_id' => 1,
            'date' => now()->toDateString(),
            'status' => 'Pending',
            'subtotal' => 100,
            'total' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_dry_run_deletes_nothing(): void
    {
        $this->artisan('bz:prune-production')
            ->expectsOutputToContain('Dry run. Nothing was deleted.')
            ->assertExitCode(0);

        $this->assertSame(1, DB::table('orders')->count());
        $this->assertSame(1, DB::table('customers')->count());
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(1, DB::table('products')->count());
    }

    public function test_force_keeps_users_products_and_roles_and_truncates_the_rest(): void
    {
        $this->artisan('bz:prune-production', [
            '--force' => true,
            '--no-interaction' => true,
            '--backup-path' => $this->backupFolder,
        ])->assertExitCode(0);

        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(0, DB::table('customers')->count());
        $this->assertSame(0, DB::table('countries')->count());

        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(1, DB::table('roles')->count());
        $this->assertSame(1, DB::table('products')->count());
        $this->assertSame(1, DB::table('categories')->count());

        $backups = glob($this->backupFolder.'/*');
        $this->assertNotEmpty($backups, 'The command must leave a backup behind.');
        $this->assertGreaterThan(1024, filesize($backups[0]));
    }

    public function test_refuses_when_a_kept_table_is_missing(): void
    {
        $this->artisan('bz:prune-production', [
            '--force' => true,
            '--no-interaction' => true,
            '--keep' => ['table_that_does_not_exist'],
            '--backup-path' => $this->backupFolder,
        ])->assertExitCode(1);

        $this->assertSame(1, DB::table('orders')->count());
        $this->assertSame(1, DB::table('customers')->count());
    }
}
