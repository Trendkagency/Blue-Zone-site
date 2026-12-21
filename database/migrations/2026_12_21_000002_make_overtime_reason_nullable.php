<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The overtime request form treats the justification as optional, but the column was
 * created NOT NULL, so a request without a reason failed the INSERT with an SQL error.
 * The controller now always sends a string; this keeps the schema honest as well.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('overtime_requests') || ! Schema::hasColumn('overtime_requests', 'reason')) {
            return;
        }

        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->text('reason')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('overtime_requests') || ! Schema::hasColumn('overtime_requests', 'reason')) {
            return;
        }

        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->text('reason')->nullable(false)->change();
        });
    }
};
