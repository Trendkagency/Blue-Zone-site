<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('qc_inspection_parameters', 'test_method')) {
            return;
        }

        Schema::table('qc_inspection_parameters', function (Blueprint $table) {
            $table->string('test_method', 50)->nullable()->after('parameter_name');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('qc_inspection_parameters', 'test_method')) {
            return;
        }

        Schema::table('qc_inspection_parameters', function (Blueprint $table) {
            $table->dropColumn('test_method');
        });
    }
};
