<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'is_active') || ! Schema::hasColumn('products', 'status')) {
            return;
        }

        // Normalize status values to lowercase and strictly sync is_active with status === 'active'
        DB::table('products')->whereNull('status')->update(['status' => 'active']);
        DB::statement("UPDATE products SET status = LOWER(status)");
        DB::table('products')->where('status', 'active')->update(['is_active' => true]);
        DB::table('products')->where('status', '!=', 'active')->update(['is_active' => false]);
    }

    public function down(): void
    {
        // Data synchronization migration — no destructive rollback needed.
    }
};
