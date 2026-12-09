<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_movements', 'location_id')) {
                $table->string('location_id', 50)->nullable()->after('product_id');
            }
            if (! Schema::hasColumn('inventory_movements', 'unit_cost')) {
                $table->decimal('unit_cost', 12, 4)->nullable()->after('new_qty');
            }
            if (! Schema::hasColumn('inventory_movements', 'total_value')) {
                $table->decimal('total_value', 14, 4)->nullable()->after('unit_cost');
            }
        });

        if (! Schema::hasIndex('inventory_movements', 'idx_inv_mov_product_date_id')) {
            Schema::table('inventory_movements', function (Blueprint $table) {
                $table->index(['product_id', 'date', 'id'], 'idx_inv_mov_product_date_id');
            });
        }

        if (! Schema::hasIndex('orders', 'idx_orders_status_date')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index(['status', 'date'], 'idx_orders_status_date');
            });
        }

        if (! Schema::hasIndex('work_orders', 'idx_wo_status_completed_product')) {
            Schema::table('work_orders', function (Blueprint $table) {
                $table->index(['status', 'completed_at', 'product_id'], 'idx_wo_status_completed_product');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('inventory_movements', 'idx_inv_mov_product_date_id')) {
            Schema::table('inventory_movements', function (Blueprint $table) {
                $table->dropIndex('idx_inv_mov_product_date_id');
            });
        }

        if (Schema::hasIndex('orders', 'idx_orders_status_date')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex('idx_orders_status_date');
            });
        }

        if (Schema::hasIndex('work_orders', 'idx_wo_status_completed_product')) {
            Schema::table('work_orders', function (Blueprint $table) {
                $table->dropIndex('idx_wo_status_completed_product');
            });
        }

        Schema::table('inventory_movements', function (Blueprint $table) {
            foreach (['total_value', 'unit_cost', 'location_id'] as $col) {
                if (Schema::hasColumn('inventory_movements', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
