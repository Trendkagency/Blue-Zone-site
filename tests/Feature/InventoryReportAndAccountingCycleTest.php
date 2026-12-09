<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Role;
use App\Models\User;
use App\Services\CogsProfitabilityReportService;
use App\Services\InventoryReportService;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class InventoryReportAndAccountingCycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(
            ['name' => 'Super Administrator'],
            ['slug' => 'super-admin', 'permissions' => ['*'], 'is_system' => true]
        );

        $this->admin = User::firstOrCreate(
            ['email' => 'cycle.audit@bluezone.com'],
            ['name' => 'Cycle Auditor', 'password' => bcrypt('password'), 'role_id' => $role->id, 'status' => 'active']
        );

        Location::firstOrCreate(
            ['id' => 'online'],
            ['name_en' => 'Warehouse 1 (Online)', 'name_ar' => 'مستودع 1', 'code' => 'WH-1', 'type' => 'online', 'is_active' => true]
        );
        Location::firstOrCreate(
            ['id' => 'central_wh'],
            ['name_en' => 'Warehouse 2 (Central)', 'name_ar' => 'مستودع 2', 'code' => 'WH-2', 'type' => 'warehouse', 'is_active' => true]
        );
        Location::firstOrCreate(
            ['id' => 'wh_3'],
            ['name_en' => 'Warehouse 3 (Alex)', 'name_ar' => 'مستودع 3', 'code' => 'WH-3', 'type' => 'warehouse', 'is_active' => true]
        );
        Location::firstOrCreate(
            ['id' => 'wh_4'],
            ['name_en' => 'Warehouse 4 (Inactive With Stock)', 'name_ar' => 'مستودع 4', 'code' => 'WH-4', 'type' => 'warehouse', 'is_active' => false]
        );

        $this->category = Category::create([
            'name_en' => 'Clinical Supplements',
            'name_ar' => 'مكملات طبية',
            'slug' => 'clinical-supplements',
            'is_active' => true,
        ]);
    }

    public function test_inventory_report_matches_cogs_closing_valuation_and_exports_xlsx_with_formulas(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'sku' => 'BZ-JNT-001',
            'name_en' => 'BlueJoint',
            'name_ar' => 'بلو جوينت',
            'slug' => 'bluejoint-inv',
            'price' => 450.00,
            'cost_price' => 100.00,
            'stock_online' => 10,
            'is_active' => true,
        ]);

        // WH 1 (Online): 10 physical owned (8 avail, 2 reserved) @ 100 = 1,000
        InventoryItem::create([
            'product_id' => $product->id,
            'location_id' => 'online',
            'location_name_en' => 'Warehouse 1 (Online)',
            'current_stock' => 10,
            'available_stock' => 8,
            'reserved_stock' => 2,
            'unit_cost' => 100.00,
            'retail_price' => 450.00,
        ]);
        ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-WH1-01',
            'location_id' => 'online',
            'initial_qty' => 10,
            'current_qty' => 10,
            'available_qty' => 8,
            'reserved_qty' => 2,
            'quarantine_qty' => 0,
            'unit_cost' => 100.00,
            'manufacture_date' => '2026-12-01',
            'expiry_date' => '2028-12-01',
            'status' => 'approved',
        ]);

        // WH 2 (Central): 20 units across two batch cost layers (10 @ 90 + 10 @ 110 = 2,000)
        InventoryItem::create([
            'product_id' => $product->id,
            'location_id' => 'central_wh',
            'location_name_en' => 'Warehouse 2 (Central)',
            'current_stock' => 20,
            'available_stock' => 20,
            'reserved_stock' => 0,
            'unit_cost' => 100.00,
            'retail_price' => 450.00,
        ]);
        ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-WH2-01',
            'location_id' => 'central_wh',
            'initial_qty' => 10,
            'current_qty' => 10,
            'available_qty' => 10,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 90.00,
            'manufacture_date' => '2026-12-01',
            'expiry_date' => '2028-12-01',
            'status' => 'approved',
        ]);
        ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-WH2-02',
            'location_id' => 'central_wh',
            'initial_qty' => 10,
            'current_qty' => 10,
            'available_qty' => 10,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 110.00,
            'manufacture_date' => '2026-12-05',
            'expiry_date' => '2028-12-05',
            'status' => 'approved',
        ]);

        // WH 4 (Inactive but holds stock > 0): 5 units @ 100 = 500 — must NOT be hidden!
        InventoryItem::create([
            'product_id' => $product->id,
            'location_id' => 'wh_4',
            'location_name_en' => 'Warehouse 4 (Inactive With Stock)',
            'current_stock' => 5,
            'available_stock' => 5,
            'reserved_stock' => 0,
            'unit_cost' => 100.00,
            'retail_price' => 450.00,
        ]);
        ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-WH4-01',
            'location_id' => 'wh_4',
            'initial_qty' => 5,
            'current_qty' => 5,
            'available_qty' => 5,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 100.00,
            'manufacture_date' => '2026-12-01',
            'expiry_date' => '2028-12-01',
            'status' => 'approved',
        ]);

        $invReport = app(InventoryReportService::class)->generate();
        $cogsReport = app(CogsProfitabilityReportService::class)->generate(now()->startOfMonth(), now()->endOfDay());

        $this->assertSame(4, $invReport['audit']['warehouse_count']);
        $this->assertTrue($invReport['audit']['is_fully_reconciled']);

        $row = $invReport['rows'][0];
        $this->assertSame(10, $row['warehouses']['online']['qty']);
        $this->assertEquals(1000.00, $row['warehouses']['online']['value']);
        $this->assertSame(20, $row['warehouses']['central_wh']['qty']);
        $this->assertEquals(2000.00, $row['warehouses']['central_wh']['value']);
        $this->assertSame(5, $row['warehouses']['wh_4']['qty']);
        $this->assertEquals(500.00, $row['warehouses']['wh_4']['value']);
        $this->assertSame(35, $row['total_qty']);
        $this->assertEquals(3500.00, $row['total_value']);

        // Exact reconciliation with COGS Closing Balance today
        $this->assertEquals($cogsReport['totals']['closing_value'], $invReport['totals']['total_value']);

        // HTTP View & Export
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.finance.inventory-report'))
            ->assertStatus(200)
            ->assertSee('Inventory Report')
            ->assertSee('BlueJoint');

        $export = $this->actingAs($this->admin, 'web')
            ->get(route('admin.finance.inventory-report.export'));
        $export->assertStatus(200);

        $tmpFile = tempnam(sys_get_temp_dir(), 'inv_rep_') . '.xlsx';
        file_put_contents($tmpFile, $export->streamedContent());

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $this->assertSame(2, $spreadsheet->getSheetCount());
            $sheet = $spreadsheet->getSheet(0);
            $this->assertSame('Inventory Report', $sheet->getCell('A1')->getValue());
            $this->assertSame('Total', $sheet->getCell('A4')->getValue());
            // Columns B..I = 4 warehouses (qty,val), J = Total Qty, K = Total Value
            $this->assertSame('=B3+D3+F3+H3', $sheet->getCell('J3')->getValue());
            $this->assertSame('=C3+E3+G3+I3', $sheet->getCell('K3')->getValue());
            $this->assertSame('=SUM(J3:J3)', $sheet->getCell('J4')->getValue());
            $this->assertSame('=SUM(K3:K3)', $sheet->getCell('K4')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_order_return_and_delete_restore_inventory_and_batches(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'sku' => 'BZ-SHD-01',
            'name_en' => 'Blue Shield',
            'name_ar' => 'بلو شيلد',
            'slug' => 'blue-shield-ret',
            'price' => 200.00,
            'cost_price' => 80.00,
            'stock_online' => 7,
            'is_active' => true,
        ]);

        $invItem = InventoryItem::create([
            'product_id' => $product->id,
            'location_id' => 'online',
            'location_name_en' => 'Warehouse 1 (Online)',
            'current_stock' => 7,
            'available_stock' => 7,
            'reserved_stock' => 0,
            'unit_cost' => 80.00,
            'retail_price' => 200.00,
        ]);

        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-RET-01',
            'location_id' => 'online',
            'initial_qty' => 10,
            'current_qty' => 7,
            'available_qty' => 7,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 80.00,
            'manufacture_date' => '2026-12-01',
            'expiry_date' => '2028-12-01',
            'status' => 'approved',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-RET-001',
            'channel' => 'online',
            'customer_name' => 'Clinic Return',
            'date' => '2026-12-09',
            'status' => 'Delivered',
            'payment_status' => 'Paid',
            'subtotal' => 600.00,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => 600.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_batch_id' => $batch->id,
            'product_name_en' => $product->name_en,
            'sku' => $product->sku,
            'unit_price' => 200.00,
            'quantity' => 3,
            'total' => 600.00,
        ]);

        // 1. Mark Order as Returned -> restores +3 (7 -> 10)
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.orders.update-status', $order->id), ['status' => 'Returned'])
            ->assertRedirect();

        $this->assertSame(10, $invItem->fresh()->current_stock);
        $this->assertSame(10, $batch->fresh()->current_qty);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => 'Return',
            'quantity' => 3,
            'unit_cost' => 80.0000,
        ]);

        // 2. Reactivate back to Delivered -> re-deducts -3 (10 -> 7)
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.orders.update-status', $order->id), ['status' => 'Delivered'])
            ->assertRedirect();

        $this->assertSame(7, $invItem->fresh()->current_stock);
        $this->assertSame(7, $batch->fresh()->current_qty);

        // 3. Soft-delete active order -> restores +3 (7 -> 10)
        $this->actingAs($this->admin, 'web')
            ->delete(route('admin.orders.destroy', $order->id))
            ->assertRedirect();

        $this->assertSoftDeleted('orders', ['id' => $order->id]);
        $this->assertSame(10, $invItem->fresh()->current_stock);
        $this->assertSame(10, $batch->fresh()->current_qty);

        // 4. Restore active order from trash -> re-deducts -3 (10 -> 7)
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.orders.restore', $order->id))
            ->assertRedirect();

        $this->assertSame(7, $invItem->fresh()->current_stock);
        $this->assertSame(7, $batch->fresh()->current_qty);
    }

    public function test_quotation_conversion_deducts_stock_from_third_warehouse_and_transfer_syncs_wac(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'sku' => 'BZ-BIO-01',
            'name_en' => 'Blue Biotic',
            'name_ar' => 'بلو بيوتيك',
            'slug' => 'blue-biotic-wh3',
            'price' => 300.00,
            'cost_price' => 60.00,
            'stock_online' => 0,
            'is_active' => true,
        ]);

        InventoryItem::create([
            'product_id' => $product->id,
            'location_id' => 'wh_3',
            'location_name_en' => 'Warehouse 3 (Alex)',
            'current_stock' => 15,
            'available_stock' => 15,
            'reserved_stock' => 0,
            'unit_cost' => 60.00,
            'retail_price' => 300.00,
        ]);

        ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-WH3-01',
            'location_id' => 'wh_3',
            'initial_qty' => 15,
            'current_qty' => 15,
            'available_qty' => 15,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 60.00,
            'manufacture_date' => '2026-12-01',
            'expiry_date' => '2028-12-01',
            'status' => 'approved',
        ]);

        $quotation = Quotation::create([
            'quotation_number' => 'QT-2026-0999',
            'customer_name' => 'Alex Pharmacy',
            'date' => '2026-12-09',
            'status' => 'Approved',
            'subtotal' => 1500.00,
            'discount' => 0,
            'tax' => 0,
            'total' => 1500.00,
            'created_by' => $this->admin->id,
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'product_id' => $product->id,
            'item_type' => 'product',
            'item_name' => $product->name_en,
            'sku' => $product->sku,
            'unit_price' => 300.00,
            'disc_1' => 0,
            'disc_2' => 0,
            'discount' => 0,
            'quantity' => 5,
            'total' => 1500.00,
        ]);

        // Convert quotation -> must allocate and deduct 5 from wh_3
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.sales.quotations.convert', $quotation->id))
            ->assertRedirect();

        $wh3Item = InventoryItem::where('product_id', $product->id)->where('location_id', 'wh_3')->firstOrFail();
        $this->assertSame(10, $wh3Item->current_stock);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'movement_type' => 'Sales Issue',
            'quantity' => -5,
            'unit_cost' => 60.0000,
        ]);

        // Transfer 4 units from wh_3 (cost 60) -> central_wh (had 0 @ 0) and verify WAC cost sync
        InventoryService::transferStock($product, 'wh_3', 'central_wh', 4, 'Rebalance stock');

        $centralItem = InventoryItem::where('product_id', $product->id)->where('location_id', 'central_wh')->firstOrFail();
        $this->assertSame(4, $centralItem->current_stock);
        $this->assertEquals(60.00, (float) $centralItem->unit_cost);
    }
}
