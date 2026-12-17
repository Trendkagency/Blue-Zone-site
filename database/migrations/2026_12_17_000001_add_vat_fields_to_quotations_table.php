<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->boolean('vat_enabled')->default(true)->after('discount_reason');
            $table->string('vat_mode', 30)->default('after_discount')->after('vat_enabled');
            $table->decimal('vat_rate', 5, 2)->default(0)->after('vat_mode');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn([
                'vat_enabled',
                'vat_mode',
                'vat_rate',
            ]);
        });
    }
};
