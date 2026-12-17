<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationDiscountConversionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Product $product;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Administrator', 'permissions' => ['*'], 'is_system' => true]
        );

        $this->admin = User::firstOrCreate(
            ['email' => 'quote-discount-admin@bluezone.test'],
            ['name' => 'Quote Admin', 'password' => bcrypt('secret'), 'role_id' => $role->id, 'status' => 'active']
        );

        $category = Category::firstOrCreate(
            ['slug' => 'quote-discount-cat'],
            ['name_en' => 'Bioceuticals', 'name_ar' => 'مكملات']
        );

        $this->product = Product::create([
            'category_id' => $category->id,
            'sku' => 'BZ-JNT-001',
            'slug' => 'bz-jnt-001',
            'name_en' => 'Blue Joint',
            'name_ar' => 'بلو جوينت',
            'price' => 450.00,
            'cost_price' => 200.00,
            'stock_online' => 50,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'name' => 'Ziad Alsaghir',
            'email' => 'ziad@clinic.test',
            'phone' => '01099475854',
            'status' => 'active',
        ]);
    }

    public function test_quotation_with_two_cascading_discounts_and_extra_discount_converts_to_order_and_invoice_accurately(): void
    {
        Setting::set('tax_percentage', '15', 'tax', 'float');
        Setting::set('currency', 'SAR', 'general', 'string');

        $response = $this->actingAs($this->admin, 'web')->post(route('admin.sales.quotations.store'), [
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'customer_phone' => $this->customer->phone,
            'date' => now()->toDateString(),
            'extra_discount' => 10.00,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'item_name' => 'Blue Joint',
                    'item_type' => 'product',
                    'quantity' => 2,
                    'unit_price' => 450.00,
                    'disc_1' => 10,
                    'disc_2' => 5,
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $quotation = Quotation::with('items')->latest('id')->firstOrFail();
        $qItem = $quotation->items->firstOrFail();

        // 2 * 450 = 900.00 -> after 10% = 810.00 -> after 5% = 769.50 (item discount = 130.50)
        $this->assertEquals(10.00, (float) $qItem->disc_1);
        $this->assertEquals(5.00, (float) $qItem->disc_2);
        $this->assertEquals(130.50, (float) $qItem->discount);
        $this->assertEquals(769.50, (float) $qItem->total);

        // Quotation header stores gross subtotal + combined discount + extra_discount_amount
        $this->assertEquals(900.00, (float) $quotation->subtotal);
        $this->assertEquals(140.50, (float) $quotation->discount);
        $this->assertEquals(10.00, (float) $quotation->extra_discount_amount);
        $this->assertEquals(113.93, (float) $quotation->tax);
        $this->assertEquals(873.43, (float) $quotation->total);

        // Convert to Order
        $convertRes = $this->actingAs($this->admin, 'web')->post(route('admin.sales.quotations.convert', $quotation->id));
        $convertRes->assertRedirect();
        $convertRes->assertSessionHasNoErrors();

        $quotation->refresh();
        $order = Order::with('items')->findOrFail($quotation->converted_order_id);
        $orderItem = $order->items->firstOrFail();

        // Converted Order isolates net subtotal after item discounts (769.50) and extra discount (10.00)
        $this->assertEquals(769.50, (float) $order->subtotal);
        $this->assertEquals(10.00, (float) $order->discount);
        $this->assertEquals(113.93, (float) $order->tax);
        $this->assertEquals(873.43, (float) $order->total);

        $this->assertEquals(10.00, (float) $orderItem->disc_1);
        $this->assertEquals(5.00, (float) $orderItem->disc_2);
        $this->assertEquals(130.50, (float) $orderItem->discount);
        $this->assertEquals(769.50, (float) $orderItem->total);

        // Verify Invoice Show & Print display both item discounts and extra discount cleanly
        $currSym = currency_symbol('SAR');
        $showRes = $this->actingAs($this->admin, 'web')->get(route('admin.invoices.show', $order->id));
        $showRes->assertOk();
        $showRes->assertSee('10%');
        $showRes->assertSee('5%');
        $showRes->assertSee('769.50');
        $showRes->assertSee($currSym . ' 10.00');
        $showRes->assertSee($currSym . ' 873.43');

        $printRes = $this->actingAs($this->admin, 'web')->get(route('admin.invoices.print', $order->id));
        $printRes->assertOk();
        $printRes->assertSee('10%');
        $printRes->assertSee('5%');
        $printRes->assertSee('769.50');
        $printRes->assertSee($currSym . ' 10.00');
        $printRes->assertSee($currSym . ' 873.43');
    }

    public function test_legacy_flat_item_discount_quotation_converts_without_reclassifying_as_extra_discount(): void
    {
        Setting::set('tax_percentage', '14', 'tax', 'float');
        Setting::set('currency', 'EGP', 'general', 'string');

        // Replicate exact scenario from user screenshot: price 450, flat item discount 27.50, VAT 14%
        $quotation = Quotation::create([
            'quotation_number' => 'QT-2026-LEGACY1',
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'date' => now()->toDateString(),
            'status' => 'Draft',
            'subtotal' => 450.00,
            'discount' => 27.50,
            'extra_discount' => 0.00,
            'tax' => 59.15,
            'total' => 481.65,
            'currency' => 'EGP',
            'created_by' => $this->admin->id,
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'product_id' => $this->product->id,
            'item_type' => 'product',
            'item_name' => 'بلو جوينت',
            'sku' => 'BZ-JNT-001',
            'quantity' => 1,
            'unit_price' => 450.00,
            'disc_1' => 0.00,
            'disc_2' => 0.00,
            'discount' => 27.50,
            'tax_rate' => 14.00,
            'total' => 422.50,
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.sales.quotations.convert', $quotation->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $quotation->refresh();
        $order = Order::with('items')->findOrFail($quotation->converted_order_id);
        $orderItem = $order->items->firstOrFail();

        // Order item carries derived disc_1 (6.11%) + exact discount amount (27.50) + net total (422.50)
        $this->assertEquals(6.11, (float) $orderItem->disc_1);
        $this->assertEquals(0.00, (float) $orderItem->disc_2);
        $this->assertEquals(27.50, (float) $orderItem->discount);
        $this->assertEquals(422.50, (float) $orderItem->total);

        // Order header keeps subtotal after item discounts (422.50) and extra_discount = 0.00
        $this->assertEquals(422.50, (float) $order->subtotal);
        $this->assertEquals(0.00, (float) $order->discount);

        $currSym = currency_symbol('EGP');
        $printRes = $this->actingAs($this->admin, 'web')->get(route('admin.invoices.print', $order->id));
        $printRes->assertOk();
        $printRes->assertSee('6.11%');
        $printRes->assertSee('422.50');
        $printRes->assertSee('59.15');
        $printRes->assertSee('481.65');
        $printRes->assertSee($currSym . ' 0.00');
        $printRes->assertSee($currSym . ' 481.65');
    }

    public function test_quotation_form_fixed_and_percentage_discounts_roundtrip_edit_and_convert(): void
    {
        Setting::set('tax_percentage', '14', 'tax', 'float');
        Setting::set('currency', 'EGP', 'general', 'string');

        $storeRes = $this->actingAs($this->admin, 'web')->post(route('admin.sales.quotations.store'), [
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'date' => now()->toDateString(),
            'extra_discount_type' => 'fixed',
            'extra_discount_value' => 0,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'item_name' => 'بلو جوينت',
                    'item_type' => 'product',
                    'quantity' => 1,
                    'unit_price' => 450.00,
                    'discount_type' => 'fixed',
                    'discount' => 27.50,
                    'disc_2' => 0,
                ],
            ],
        ]);
        $storeRes->assertRedirect();
        $storeRes->assertSessionHasNoErrors();

        $quotation = Quotation::with('items')->latest('id')->firstOrFail();
        $this->actingAs($this->admin, 'web')->get(route('admin.sales.quotations.create'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.sales.quotations.edit', $quotation->id))->assertOk();

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.sales.quotations.convert', $quotation->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $quotation->refresh();
        $order = Order::with('items')->findOrFail($quotation->converted_order_id);
        $orderItem = $order->items->firstOrFail();

        $this->assertEquals(6.11, (float) $orderItem->disc_1);
        $this->assertEquals(0.00, (float) $orderItem->disc_2);
        $this->assertEquals(27.50, (float) $orderItem->discount);
        $this->assertEquals(422.50, (float) $orderItem->total);
        $this->assertEquals(422.50, (float) $order->subtotal);
        $this->assertEquals(0.00, (float) $order->discount);
        $this->assertEquals(59.15, (float) $order->tax);
        $this->assertEquals(481.65, (float) $order->total);
    }

    public function test_product_unit_price_is_locked_server_side_while_custom_service_stays_editable_and_vat_modes_work(): void
    {
        Setting::set('tax_percentage', '15', 'tax', 'float');
        Setting::set('currency', 'EGP', 'general', 'string');

        // Attempt to tamper product unit_price (send 1.00 instead of DB 450.00), add custom service at 100.00, VAT before discount
        $res = $this->actingAs($this->admin, 'web')->post(route('admin.sales.quotations.store'), [
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'date' => now()->toDateString(),
            'vat_enabled' => 1,
            'vat_mode' => 'before_discount',
            'vat_rate' => 14,
            'extra_discount_type' => 'fixed',
            'extra_discount_value' => 50,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'item_name' => 'Blue Joint',
                    'item_type' => 'product',
                    'quantity' => 2,
                    'unit_price' => 1.00, // tampered! Must be locked to 450.00
                    'discount_type' => 'percentage',
                    'discount' => 10,
                    'disc_2' => 0,
                ],
                [
                    'product_id' => null,
                    'item_name' => 'Clinical Consultation',
                    'item_type' => 'service',
                    'quantity' => 1,
                    'unit_price' => 100.00, // custom service allowed
                    'discount_type' => 'fixed',
                    'discount' => 0,
                    'disc_2' => 0,
                ],
            ],
        ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $quotation = Quotation::with('items')->latest('id')->firstOrFail();
        $productItem = $quotation->items->firstWhere('product_id', $this->product->id);
        $serviceItem = $quotation->items->firstWhere('product_id', null);

        $this->assertEquals(450.00, (float) $productItem->unit_price);
        $this->assertEquals(100.00, (float) $serviceItem->unit_price);
        $this->assertTrue((bool) $quotation->vat_enabled);
        $this->assertSame('before_discount', $quotation->vat_mode);
        $this->assertEquals(14.00, (float) $quotation->vat_rate);

        // Gross = 900 + 100 = 1000; Line disc = 90; Extra = 50 -> Total disc = 140; VAT 14% on 1000 = 140; Total = 860 + 140 = 1000
        $this->assertEquals(1000.00, (float) $quotation->subtotal);
        $this->assertEquals(140.00, (float) $quotation->discount);
        $this->assertEquals(140.00, (float) $quotation->tax);
        $this->assertEquals(1000.00, (float) $quotation->total);

        // Update catalog product price to 500.00 and edit quotation WITHOUT use_current_price -> snapshot (450.00) must remain frozen
        $this->product->update(['price' => 500.00]);

        $editRes = $this->actingAs($this->admin, 'web')->put(route('admin.sales.quotations.update', $quotation->id), [
            'customer_id' => $this->customer->id,
            'customer_name' => $this->customer->name,
            'date' => now()->toDateString(),
            'vat_enabled' => 0,
            'vat_mode' => 'after_discount',
            'vat_rate' => 14,
            'extra_discount_type' => 'fixed',
            'extra_discount_value' => 0,
            'items' => [
                [
                    'quotation_item_id' => $productItem->id,
                    'use_current_price' => 0,
                    'product_id' => $this->product->id,
                    'item_name' => 'Blue Joint',
                    'item_type' => 'product',
                    'quantity' => 1,
                    'unit_price' => 999.00, // ignored — snapshot 450.00 kept
                    'discount_type' => 'fixed',
                    'discount' => 0,
                    'disc_2' => 0,
                ],
            ],
        ]);

        $editRes->assertRedirect();
        $quotation->refresh()->load('items');
        $this->assertEquals(450.00, (float) $quotation->items->first()->unit_price);
        $this->assertFalse((bool) $quotation->vat_enabled);
        $this->assertEquals(0.00, (float) $quotation->tax);
        $this->assertEquals(450.00, (float) $quotation->total);
    }
}
