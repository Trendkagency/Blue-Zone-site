<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('extra_discount_type', 20)->default('fixed')->after('discount');
            $table->decimal('extra_discount_value', 12, 2)->default(0)->after('extra_discount_type');
            $table->decimal('extra_discount_amount', 12, 2)->default(0)->after('extra_discount_value');
            $table->string('discount_reason', 500)->nullable()->after('extra_discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn([
                'extra_discount_type',
                'extra_discount_value',
                'extra_discount_amount',
                'discount_reason',
            ]);
        });
    }
};
