<?php

namespace Tests\Feature;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\RawMaterialBatchStatus;
use App\Models\Category;
use App\Models\GoodsReceipt;
use App\Models\InventoryItem;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RawMaterial;
use App\Models\RawMaterialBatch;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseReturnService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseReturnAvailabilityAndLookupTest extends TestCase
{
    use RefreshDatabase;

    protected User $creator;
    protected User $approver;
    protected Supplier $supplier;
    protected Location $location;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $opsRole = Role::create([
            'name' => 'Supply Chain Operator',
            'permissions' => [
                'purchase_returns.view',
                'purchase_returns.create',
                'purchase_returns.edit',
                'purchase_returns.approve',
            ],
        ]);

        $this->creator = User::factory()->create([
            'role_id' => $opsRole->id,
            'status' => 'active',
        ]);

        $this->approver = User::factory()->create([
            'role_id' => $opsRole->id,
            'status' => 'active',
        ]);

        $this->supplier = Supplier::create([
            'name_en' => 'BioActives GmbH',
            'name_ar' => 'بايو أكتيفز الألمانية',
            'code' => 'SUP-BIO-01',
            'type' => 'ingredient_supplier',
            'email' => 'orders@bioactives.de',
            'currency' => 'EGP',
            'is_active' => true,
        ]);

        $this->location = Location::firstOrCreate(
            ['id' => 'central_wh'],
            ['name_en' => 'Central Warehouse', 'name_ar' => 'المستودع المركزي', 'code' => 'CWH', 'is_active' => true]
        );

        $this->category = Category::create([
            'name_en' => 'Clinical Supplements',
            'name_ar' => 'مكملات سريرية',
            'slug' => 'clinical-supplements',
        ]);
    }

    public function test_create_screen_exposes_catalog_lookup_and_item_availability_inspector(): void
    {
        $product = Product::create([
            'slug' => 'blue-shield-rtv',
            'sku' => 'BZ-SHIELD-RTV',
            'barcode' => '6281001001001',
            'name_en' => 'Blue Shield Cellular Defense',
            'name_ar' => 'بلو شيلد للدفاع الخلوي',
            'category_id' => $this->category->id,
            'price' => 450,
            'cost_price' => 180,
            'status' => 'active',
            'is_active' => true,
        ]);

        $po = PurchaseOrder::create([
            'supplier_id' => $this->supplier->id,
            'status' => PurchaseOrderStatus::Received,
            'order_date' => now()->toDateString(),
            'destination_location_id' => $this->location->id,
            'currency' => 'EGP',
            'created_by' => $this->creator->id,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'item_type' => 'product',
            'product_id' => $product->id,
            'ordered_qty' => 10,
            'received_qty' => 10,
            'returned_qty' => 0,
            'unit_price' => 180,
            'landed_unit_cost' => 190,
            'total_price' => 1800,
        ]);

        $grn = GoodsReceipt::create([
            'purchase_order_id' => $po->id,
            'supplier_id' => $this->supplier->id,
            'location_id' => $this->location->id,
            'received_date' => now()->toDateString(),
            'receiver_id' => $this->creator->id,
            'container_count' => 1,
            'status' => GoodsReceiptStatus::Received,
        ]);

        ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-PROD-900',
            'goods_receipt_id' => $grn->id,
            'location_id' => $this->location->id,
            'storage_bin' => 'A-12',
            'initial_qty' => 10,
            'current_qty' => 4,
            'available_qty' => 4,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 190,
            'expiry_date' => now()->addYear()->toDateString(),
            'status' => 'approved',
        ]);

        InventoryItem::create([
            'product_id' => $product->id,
            'location_id' => $this->location->id,
            'location_name_en' => 'Central Warehouse',
            'location_name_ar' => 'المستودع المركزي',
            'current_stock' => 4,
            'available_stock' => 4,
            'reserved_stock' => 0,
            'low_stock_threshold' => 2,
            'status' => 'in_stock',
            'unit_cost' => 190,
            'retail_price' => 450,
        ]);

        $response = $this->actingAs($this->creator)
            ->get(route('admin.purchase-returns.create', ['po_id' => $po->id]));

        $response->assertStatus(200)
            ->assertSee('BZ-SHIELD-RTV')
            ->assertSee('LOT-PROD-900')
            ->assertSee('A-12')
            ->assertSee('catalogLookupSelect')
            ->assertSee('itemInspectorPanel');
    }

    public function test_product_return_is_strictly_capped_by_physical_stock_when_less_than_po_remaining(): void
    {
        $product = Product::create([
            'slug' => 'blue-mind-cap',
            'sku' => 'BZ-MIND-CAP',
            'name_en' => 'Blue Mind Nootropic',
            'name_ar' => 'بلو مايند',
            'category_id' => $this->category->id,
            'price' => 500,
            'cost_price' => 200,
            'status' => 'active',
            'is_active' => true,
        ]);

        $po = PurchaseOrder::create([
            'supplier_id' => $this->supplier->id,
            'status' => PurchaseOrderStatus::Received,
            'order_date' => now()->toDateString(),
            'destination_location_id' => $this->location->id,
            'currency' => 'EGP',
            'created_by' => $this->creator->id,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'item_type' => 'product',
            'product_id' => $product->id,
            'ordered_qty' => 10,
            'received_qty' => 10,
            'returned_qty' => 0,
            'unit_price' => 200,
            'landed_unit_cost' => 200,
            'total_price' => 2000,
        ]);

        $grn = GoodsReceipt::create([
            'purchase_order_id' => $po->id,
            'supplier_id' => $this->supplier->id,
            'location_id' => $this->location->id,
            'received_date' => now()->toDateString(),
            'receiver_id' => $this->creator->id,
            'container_count' => 1,
            'status' => GoodsReceiptStatus::Received,
        ]);

        // 10 received initially, 6 already sold -> only 4 remain physically
        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-MIND-01',
            'goods_receipt_id' => $grn->id,
            'location_id' => $this->location->id,
            'initial_qty' => 10,
            'current_qty' => 4,
            'available_qty' => 4,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 200,
            'expiry_date' => now()->addYear()->toDateString(),
            'status' => 'approved',
        ]);

        InventoryItem::create([
            'product_id' => $product->id,
            'location_id' => $this->location->id,
            'location_name_en' => 'Central Warehouse',
            'location_name_ar' => 'المستودع المركزي',
            'current_stock' => 4,
            'available_stock' => 4,
            'reserved_stock' => 0,
            'low_stock_threshold' => 1,
            'status' => 'in_stock',
            'unit_cost' => 200,
            'retail_price' => 500,
        ]);

        $service = PurchaseReturnService::getInstance();
        $rows = $service->getReturnableItemsForPo($po);

        $this->assertCount(1, $rows);
        $this->assertSame(10.0, $rows[0]['po_remaining_qty']);
        $this->assertSame(4.0, $rows[0]['physical_returnable_stock']);
        $this->assertSame(4.0, $rows[0]['max_returnable_qty']);
        $this->assertSame(6.0, $rows[0]['stock_discrepancy']);

        // Attempting to create return for 5 (exceeding physical 4) must fail
        try {
            $service->createReturn($po, [
                'return_date' => now()->toDateString(),
                'reason' => 'Damaged pack',
                'items' => [[
                    'purchase_order_item_id' => $poItem->id,
                    'product_batch_id' => $batch->id,
                    'return_qty' => 5,
                    'unit_cost' => 200,
                    'condition' => 'damaged',
                ]],
            ], $this->creator, true);
            $this->fail('Expected DomainException when return_qty exceeds physical stock.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('4', $e->getMessage());
        }

        // Returning the exact physical remaining 4 succeeds
        $return = $service->createReturn($po, [
            'return_date' => now()->toDateString(),
            'reason' => 'Damaged remaining units',
            'items' => [[
                'purchase_order_item_id' => $poItem->id,
                'product_batch_id' => $batch->id,
                'return_qty' => 4,
                'unit_cost' => 200,
                'condition' => 'damaged',
            ]],
        ], $this->creator, true);

        $this->assertDatabaseHas('purchase_returns', [
            'id' => $return->id,
            'status' => 'pending_approval',
        ]);
    }

    public function test_raw_material_batch_selection_enforces_selected_batch_availability(): void
    {
        $rm = RawMaterial::create([
            'code' => 'RM-PEA-99',
            'sku' => 'RM-PEA-99',
            'name_en' => 'Palmitoylethanolamide 99.5%',
            'name_ar' => 'بالميتويل إيثانولاميد',
            'inci_name' => 'Palmitoylethanolamide',
            'cas_number' => '544-31-0',
            'unit_of_measure' => 'kg',
            'standard_cost' => 120,
            'default_supplier_id' => $this->supplier->id,
        ]);

        $po = PurchaseOrder::create([
            'supplier_id' => $this->supplier->id,
            'status' => PurchaseOrderStatus::Received,
            'order_date' => now()->toDateString(),
            'destination_location_id' => $this->location->id,
            'currency' => 'EGP',
            'created_by' => $this->creator->id,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'item_type' => 'raw_material',
            'raw_material_id' => $rm->id,
            'ordered_qty' => 20,
            'received_qty' => 20,
            'returned_qty' => 0,
            'unit_price' => 120,
            'landed_unit_cost' => 120,
            'total_price' => 2400,
        ]);

        $batchA = RawMaterialBatch::create([
            'raw_material_id' => $rm->id,
            'batch_number' => 'LOT-RM-A',
            'purchase_order_id' => $po->id,
            'supplier_id' => $this->supplier->id,
            'location_id' => $this->location->id,
            'initial_qty' => 12,
            'current_qty' => 12,
            'available_qty' => 12,
            'reserved_qty' => 0,
            'quarantine_qty' => 0,
            'unit_cost' => 120,
            'expiry_date' => now()->addYear()->toDateString(),
            'status' => RawMaterialBatchStatus::Approved,
        ]);

        $batchB = RawMaterialBatch::create([
            'raw_material_id' => $rm->id,
            'batch_number' => 'LOT-RM-B',
            'purchase_order_id' => $po->id,
            'supplier_id' => $this->supplier->id,
            'location_id' => $this->location->id,
            'initial_qty' => 8,
            'current_qty' => 6,
            'available_qty' => 0,
            'reserved_qty' => 0,
            'quarantine_qty' => 6,
            'unit_cost' => 120,
            'expiry_date' => now()->addYear()->toDateString(),
            'status' => RawMaterialBatchStatus::Quarantine,
        ]);

        $service = PurchaseReturnService::getInstance();
        $catalog = $service->getReturnableCatalogLookup(collect([$po]));
        $this->assertCount(1, $catalog);
        $this->assertSame('Palmitoylethanolamide', $catalog[0]['specs']['inci_name']);
        $this->assertSame(18.0, $catalog[0]['orders'][0]['effective_max_returnable']);

        // Selecting batchB (only 6 in quarantine) and requesting 8 must throw DomainException
        $this->expectException(DomainException::class);
        $service->createReturn($po, [
            'return_date' => now()->toDateString(),
            'reason' => 'QC failed batch',
            'items' => [[
                'purchase_order_item_id' => $poItem->id,
                'raw_material_batch_id' => $batchB->id,
                'return_qty' => 8,
                'unit_cost' => 120,
                'condition' => 'qc_rejected',
            ]],
        ], $this->creator, false);
    }
}
