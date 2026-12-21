<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Every order carries an unguessable public token for tracking and invoice links.
 *
 * The guards matter on shared hosting: if an earlier run added the column but died
 * before the backfill/index (or before the migration was recorded), a plain re-run
 * must finish the job instead of failing with "duplicate column".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'public_token')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('public_token', 40)->nullable()->after('invoice_number');
            });
        }

        // Every existing order gets its own unguessable token.
        DB::table('orders')
            ->select('id')
            ->whereNull('public_token')
            ->orderBy('id')
            ->chunkById(500, function ($orders) {
                foreach ($orders as $order) {
                    DB::table('orders')->where('id', $order->id)->update([
                        'public_token' => (string) Str::ulid(),
                    ]);
                }
            });

        if (! $this->hasPublicTokenIndex()) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unique('public_token');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('orders', 'public_token')) {
            return;
        }

        if ($this->hasPublicTokenIndex()) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropUnique(['public_token']);
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('public_token');
        });
    }

    private function hasPublicTokenIndex(): bool
    {
        foreach (Schema::getIndexes('orders') as $index) {
            $columns = $index['columns'] ?? [];

            if (($index['unique'] ?? false) && in_array('public_token', $columns, true)) {
                return true;
            }
        }

        return false;
    }
};
