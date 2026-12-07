<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('quotations') && !Schema::hasColumn('quotations', 'extra_discount')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->decimal('extra_discount', 12, 2)->default(0)->after('discount');
            });
        }

        if (Schema::hasTable('quotation_items')) {
            Schema::table('quotation_items', function (Blueprint $table) {
                if (!Schema::hasColumn('quotation_items', 'disc_1')) {
                    $table->decimal('disc_1', 5, 2)->default(0)->after('unit_price');
                }
                if (!Schema::hasColumn('quotation_items', 'disc_2')) {
                    $table->decimal('disc_2', 5, 2)->default(0)->after('disc_1');
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('order_items', 'disc_1')) {
                    $table->decimal('disc_1', 5, 2)->default(0)->after('unit_price');
                }
                if (!Schema::hasColumn('order_items', 'disc_2')) {
                    $table->decimal('disc_2', 5, 2)->default(0)->after('disc_1');
                }
                if (!Schema::hasColumn('order_items', 'discount')) {
                    $table->decimal('discount', 10, 2)->default(0)->after('disc_2');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('quotations') && Schema::hasColumn('quotations', 'extra_discount')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->dropColumn('extra_discount');
            });
        }

        if (Schema::hasTable('quotation_items')) {
            Schema::table('quotation_items', function (Blueprint $table) {
                $cols = array_values(array_filter(['disc_1', 'disc_2'], fn ($c) => Schema::hasColumn('quotation_items', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                $cols = array_values(array_filter(['disc_1', 'disc_2', 'discount'], fn ($c) => Schema::hasColumn('order_items', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
