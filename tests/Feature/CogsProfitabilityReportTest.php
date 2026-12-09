<?php

namespace Tests\Feature;

use App\Enums\WorkOrderStatus;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\CogsProfitabilityReportService;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class CogsProfitabilityReportTest extends TestCase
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
            ['email' => 'finance.tester@bluezone.com'],
            ['name' => 'Finance Tester', 'password' => bcrypt('password'), 'role_id' => $role->id, 'status' => 'active']
        );

        Location::firstOrCreate(
            ['id' => 'central_wh'],
            [
                'name_en' => 'Central Warehouse',
                'name_ar' => 'المستودع المركزي',
                'code' => 'LOC-CWH',
                'type' => 'warehouse',
                'is_active' => true,
            ]
        );

        $this->category = Category::create([
            'name_en' => 'Joint Health',
            'name_ar' => 'صحة المفاصل',
            'slug' => 'joint-health',
            'is_active' => true,
        ]);
    }

    public function test_unauthorized_user_cannot_access_cogs_report(): void
    {
        $limitedRole = Role::create([
            'name' => 'Limited Role',
            'slug' => 'limited-role',
            'permissions' => ['customers.view'],
            'is_system' => false,
        ]);

        $limitedUser = User::create([
            'name' => 'Limited User',
            'email' => 'limited@bluezone.com',
            'password' => bcrypt('password'),
            'role_id' => $limitedRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($limitedUser, 'web')
            ->get(route('admin.finance.cogs-profitability'))
            ->assertStatus(403);
    }

    public function test_periodic_cogs_and_profitability_math_with_net_sales_and_weighted_totals(): void
    {
        $from = Carbon::parse('2026-12-01');
        $to = Carbon::parse('2026-12-10');

        // Product A: BlueJoint (Opening 10 @ 50 = 500, Manufactured 20 @ 50 = 1000, Sold 12 net 1080, Closing 18 @ 50 = 900)
        $blueJoint = Product::create([
            'category_id' => $this->category->id,
            'sku' => 'BZ-JNT-01',
            'name_en' => 'BlueJoint',
            'name_ar' => 'بلو جوينت',
            'slug' => 'blue-joint-test',
            'price' => 100.00,
            'cost_price' => 50.00,
            'stock_online' => 0,
            'is_active' => true,
        ]);

        InventoryItem::create([
            'product_id' => $blueJoint->id,
            'location_id' => 'central_wh',
            'location_name_en' => 'Central Warehouse',
            'location_name_ar' => 'المستودع المركزي',
            'current_stock' => 18,
            'available_stock' => 18,
            'reserved_stock' => 0,
            'unit_cost' => 50.00,
            'retail_price' => 100.00,
        ]);

        $batchJoint = ProductBatch::create([
            'product_id' => $blueJoint->id,
            'batch_number' => 'LOT-JNT-001',
            'location_id' => 'central_wh',
            'initial_qty' => 30,
            'current_qty' => 18,
            'available_qty' => 18,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 50.00,
            'manufacture_date' => '2026-11-25',
            'expiry_date' => '2028-11-25',
            'status' => 'approved',
        ]);

        // Movements inside [2026-12-01, 2026-12-10] so rollback to 2026-11-30 gives Opening = 18 - (20 - 12) = 10 units
        InventoryMovement::create([
            'product_id' => $blueJoint->id,
            'location_id' => 'central_wh',
            'product_name_en' => $blueJoint->name_en,
            'sku' => $blueJoint->sku,
            'movement_type' => 'production_receipt',
            'quantity' => 20,
            'previous_qty' => 10,
            'new_qty' => 30,
            'unit_cost' => 50.00,
            'total_value' => 1000.00,
            'date' => '2026-12-03',
            'time' => '10:00:00',
            'user' => 'System',
        ]);

        InventoryMovement::create([
            'product_id' => $blueJoint->id,
            'location_id' => 'central_wh',
            'product_name_en' => $blueJoint->name_en,
            'sku' => $blueJoint->sku,
            'movement_type' => 'Sales Issue',
            'quantity' => -12,
            'previous_qty' => 30,
            'new_qty' => 18,
            'unit_cost' => 50.00,
            'total_value' => -600.00,
            'date' => '2026-12-05',
            'time' => '14:00:00',
            'user' => 'System',
        ]);

        // Completed WorkOrder on 2026-12-03 (Material 900 + Landed 100 = 1000)
        $woA = WorkOrder::create([
            'order_number' => 'WO-2026-0901',
            'product_id' => $blueJoint->id,
            'target_finished_lot' => 'LOT-202612-0901',
            'planned_qty' => 20,
            'produced_qty' => 20,
            'rejected_qty' => 0,
            'status' => WorkOrderStatus::Completed->value,
            'location_id' => 'central_wh',
            'scheduled_start' => '2026-12-03 08:00:00',
            'completed_at' => '2026-12-03 10:00:00',
            'total_material_cost' => 900.00,
            'total_landed_cost' => 100.00,
            'unit_cost' => 50.00,
            'created_by' => $this->admin->id,
        ]);

        // Confirmed Order with order-level discount (1200 subtotal - 120 order discount = 1080 net sales, VAT 162 excluded)
        $orderA = Order::create([
            'order_number' => 'ORD-2026-0001',
            'channel' => 'online',
            'customer_name' => 'Clinic Alpha',
            'date' => '2026-12-05',
            'status' => 'Delivered',
            'payment_status' => 'Paid',
            'subtotal' => 1200.00,
            'discount' => 120.00,
            'shipping' => 50.00,
            'tax' => 162.00,
            'total' => 1292.00,
        ]);

        OrderItem::create([
            'order_id' => $orderA->id,
            'product_id' => $blueJoint->id,
            'product_batch_id' => $batchJoint->id,
            'product_name_en' => $blueJoint->name_en,
            'sku' => $blueJoint->sku,
            'unit_price' => 100.00,
            'quantity' => 12,
            'total' => 1200.00,
        ]);

        // Cancelled order must be excluded
        $cancelledOrder = Order::create([
            'order_number' => 'ORD-2026-0002',
            'channel' => 'online',
            'customer_name' => 'Clinic Beta',
            'date' => '2026-12-06',
            'status' => 'Cancelled',
            'payment_status' => 'Refunded',
            'subtotal' => 500.00,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 75.00,
            'total' => 575.00,
        ]);

        OrderItem::create([
            'order_id' => $cancelledOrder->id,
            'product_id' => $blueJoint->id,
            'product_name_en' => $blueJoint->name_en,
            'sku' => $blueJoint->sku,
            'unit_price' => 100.00,
            'quantity' => 5,
            'total' => 500.00,
        ]);

        // Product B: Blue Shield (Opening 0, Manufactured 10 @ 25 = 250, Sold 4 for 400, Closing 6 @ 25 = 150 -> COGS 100)
        $blueShield = Product::create([
            'category_id' => $this->category->id,
            'sku' => 'BZ-SHD-01',
            'name_en' => 'Blue Shield',
            'name_ar' => 'بلو شيلد',
            'slug' => 'blue-shield-test',
            'price' => 100.00,
            'cost_price' => 25.00,
            'stock_online' => 0,
            'is_active' => true,
        ]);

        InventoryItem::create([
            'product_id' => $blueShield->id,
            'location_id' => 'central_wh',
            'location_name_en' => 'Central Warehouse',
            'location_name_ar' => 'المستودع المركزي',
            'current_stock' => 6,
            'available_stock' => 6,
            'reserved_stock' => 0,
            'unit_cost' => 25.00,
            'retail_price' => 100.00,
        ]);

        $batchShield = ProductBatch::create([
            'product_id' => $blueShield->id,
            'batch_number' => 'LOT-SHD-001',
            'location_id' => 'central_wh',
            'initial_qty' => 10,
            'current_qty' => 6,
            'available_qty' => 6,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 25.00,
            'manufacture_date' => '2026-12-02',
            'expiry_date' => '2028-12-02',
            'status' => 'approved',
        ]);

        InventoryMovement::create([
            'product_id' => $blueShield->id,
            'location_id' => 'central_wh',
            'product_name_en' => $blueShield->name_en,
            'sku' => $blueShield->sku,
            'movement_type' => 'production_receipt',
            'quantity' => 10,
            'previous_qty' => 0,
            'new_qty' => 10,
            'unit_cost' => 25.00,
            'total_value' => 250.00,
            'date' => '2026-12-02',
            'time' => '09:00:00',
            'user' => 'System',
        ]);

        InventoryMovement::create([
            'product_id' => $blueShield->id,
            'location_id' => 'central_wh',
            'product_name_en' => $blueShield->name_en,
            'sku' => $blueShield->sku,
            'movement_type' => 'Sales Issue',
            'quantity' => -4,
            'previous_qty' => 10,
            'new_qty' => 6,
            'unit_cost' => 25.00,
            'total_value' => -100.00,
            'date' => '2026-12-04',
            'time' => '11:00:00',
            'user' => 'System',
        ]);

        WorkOrder::create([
            'order_number' => 'WO-2026-0902',
            'product_id' => $blueShield->id,
            'target_finished_lot' => 'LOT-202612-0902',
            'planned_qty' => 10,
            'produced_qty' => 10,
            'rejected_qty' => 0,
            'status' => WorkOrderStatus::Completed->value,
            'location_id' => 'central_wh',
            'scheduled_start' => '2026-12-02 08:00:00',
            'completed_at' => '2026-12-02 09:00:00',
            'total_material_cost' => 250.00,
            'total_landed_cost' => 0.00,
            'unit_cost' => 25.00,
            'created_by' => $this->admin->id,
        ]);

        $orderB = Order::create([
            'order_number' => 'ORD-2026-0003',
            'channel' => 'offline',
            'customer_name' => 'Clinic Gamma',
            'date' => '2026-12-04',
            'status' => 'Delivered',
            'payment_status' => 'Paid',
            'subtotal' => 400.00,
            'discount' => 0.00,
            'shipping' => 0.00,
            'tax' => 60.00,
            'total' => 460.00,
        ]);

        OrderItem::create([
            'order_id' => $orderB->id,
            'product_id' => $blueShield->id,
            'product_batch_id' => $batchShield->id,
            'product_name_en' => $blueShield->name_en,
            'sku' => $blueShield->sku,
            'unit_price' => 100.00,
            'quantity' => 4,
            'total' => 400.00,
        ]);

        $service = app(CogsProfitabilityReportService::class);
        $report = $service->generate($from, $to);

        $rowsBySku = collect($report['rows'])->keyBy('sku');
        $rowA = $rowsBySku['BZ-JNT-01'];
        $rowB = $rowsBySku['BZ-SHD-01'];

        $this->assertSame(12, $rowA['units_sold']);
        $this->assertEquals(1080.00, $rowA['sales']);
        $this->assertEquals(500.00, $rowA['opening_value']);
        $this->assertEquals(1000.00, $rowA['manufactured_value']);
        $this->assertEquals(900.00, $rowA['closing_value']);
        $this->assertEquals(600.00, $rowA['cogs']);
        $this->assertEquals(50.00, $rowA['unit_cogs']);
        $this->assertEquals(480.00, $rowA['gross_profit']);
        $this->assertEquals(44.44, $rowA['gross_margin_pct']);
        $this->assertEquals(85.71, $rowA['cogs_cont_pct']);

        $this->assertSame(4, $rowB['units_sold']);
        $this->assertEquals(400.00, $rowB['sales']);
        $this->assertEquals(0.00, $rowB['opening_value']);
        $this->assertEquals(250.00, $rowB['manufactured_value']);
        $this->assertEquals(150.00, $rowB['closing_value']);
        $this->assertEquals(100.00, $rowB['cogs']);
        $this->assertEquals(25.00, $rowB['unit_cogs']);
        $this->assertEquals(300.00, $rowB['gross_profit']);
        $this->assertEquals(75.00, $rowB['gross_margin_pct']);
        $this->assertEquals(14.29, $rowB['cogs_cont_pct']);

        // Totals: Total Unit COGS MUST be weighted average (700 / 16 = 43.75), not sum (75)
        $totals = $report['totals'];
        $this->assertSame(16, $totals['units_sold']);
        $this->assertEquals(1480.00, $totals['sales']);
        $this->assertEquals(500.00, $totals['opening_value']);
        $this->assertEquals(1250.00, $totals['manufactured_value']);
        $this->assertEquals(1050.00, $totals['closing_value']);
        $this->assertEquals(700.00, $totals['cogs']);
        $this->assertEquals(43.75, $totals['unit_cogs']);
        $this->assertEquals(780.00, $totals['gross_profit']);
        $this->assertEquals(52.70, $totals['gross_margin_pct']);
        $this->assertEquals(100.00, $totals['cogs_cont_pct']);

        // HTTP View & Excel Export assertions
        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.finance.cogs-profitability', ['from' => '2026-12-01', 'to' => '2026-12-10']));
        $response->assertStatus(200);
        $response->assertSee('COGS &amp; Product Profitability', false);
        $response->assertSee('BlueJoint');
        $response->assertSee('Blue Shield');

        $exportResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.finance.cogs-profitability.export', ['from' => '2026-12-01', 'to' => '2026-12-10']));
        $exportResponse->assertStatus(200);

        $binary = $exportResponse->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'cogs_test_') . '.xlsx';
        file_put_contents($tmpFile, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $this->assertSame(2, $spreadsheet->getSheetCount());
            $sheet = $spreadsheet->getSheet(0);
            $this->assertSame('COGS & Product Profitability', $sheet->getCell('A1')->getValue());
            $this->assertSame('=D3+E3-F3', $sheet->getCell('G3')->getValue());
            $this->assertSame('=IFERROR(G3/$G$5,0)', $sheet->getCell('H3')->getValue());
            $this->assertSame('=IFERROR(G3/B3,0)', $sheet->getCell('I3')->getValue());
            $this->assertSame('=C3-G3', $sheet->getCell('J3')->getValue());
            $this->assertSame('=IFERROR(J3/C3,0)', $sheet->getCell('K3')->getValue());
            $this->assertSame('Total', $sheet->getCell('A5')->getValue());
            $this->assertSame('=IFERROR(G5/B5,0)', $sheet->getCell('I5')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_inventory_adjustment_and_unit_cost_tracking_surface_in_reconciliation(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'sku' => 'BZ-MND-01',
            'name_en' => 'Blue Mind',
            'name_ar' => 'بلو مايند',
            'slug' => 'blue-mind-test',
            'price' => 150.00,
            'cost_price' => 40.00,
            'stock_online' => 0,
            'is_active' => true,
        ]);

        InventoryItem::create([
            'product_id' => $product->id,
            'location_id' => 'central_wh',
            'location_name_en' => 'Central Warehouse',
            'location_name_ar' => 'المستودع المركزي',
            'current_stock' => 10,
            'available_stock' => 10,
            'reserved_stock' => 0,
            'unit_cost' => 40.00,
            'retail_price' => 150.00,
        ]);

        $movement = InventoryService::adjustStock(
            product: $product,
            locationId: 'central_wh',
            quantityDelta: -2,
            movementType: 'Damaged',
            reason: 'Broken vials during inspection',
            userName: 'QA Inspector'
        );

        $this->assertSame('central_wh', $movement->location_id);
        $this->assertEquals(40.00, (float) $movement->unit_cost);
        $this->assertEquals(-80.00, (float) $movement->total_value);

        $service = app(CogsProfitabilityReportService::class);
        $report = $service->generate(now()->startOfMonth(), now()->endOfDay());

        $this->assertTrue($report['reconciliation']['has_adj_outflows']);
        $this->assertSame(2, $report['reconciliation']['adj_outflow_qty']);
        $this->assertEquals(80.00, $report['reconciliation']['adj_outflow_val']);
    }
}
