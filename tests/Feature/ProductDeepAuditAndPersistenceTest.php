<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductDeepAuditAndPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Super Admin Auditor',
            'email' => 'auditor@bluezone.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->category = Category::create([
            'name' => 'Longevity Science',
            'name_ar' => 'علوم طول العمر',
            'slug' => 'longevity-science',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_update_and_clear_all_product_section_texts_and_render_on_storefront(): void
    {
        $sectionPayload = [
            'section_order' => ['sec5', 'sec1', 'sec2', 'sec3', 'sec4', 'sec6'],
            'hero_header' => [
                'back_to_products_en' => 'RETURN TO FORMULATIONS',
                'back_to_products_ar' => 'العودة إلى التركيبات',
                'breadcrumb_home_en' => 'START',
                'breadcrumb_home_ar' => 'البداية',
                'breadcrumb_products_en' => 'SHOP',
                'breadcrumb_products_ar' => 'المستحضرات',
                'reviews_label_en' => 'Patient Reviews',
                'reviews_label_ar' => 'تقييمات المرضى',
                'sku_label_en' => 'CODE:',
                'sku_label_ar' => 'الكود:',
            ],
            'buy_box' => [
                'enabled_desktop' => '1',
                'enabled_mobile' => '1',
                'qty_label_en' => 'UNITS:',
                'qty_label_ar' => 'عدد العبوات:',
                'btn_add_cart_en' => 'ADD FORMULA NOW',
                'btn_add_cart_ar' => 'أضف التركيبة الآن',
                'show_buy_now' => '1',
                'btn_buy_now_en' => 'EXPRESS CHECKOUT',
                'btn_buy_now_ar' => 'شراء فوري',
                'trust_badges_present' => '1',
                'trust_badges' => [
                    ['icon' => 'fa-shield-halved', 'text_en' => 'Swiss Assay', 'text_ar' => 'فحص سويسري'],
                ],
            ],
            'dossier' => [
                'enabled_desktop' => '1',
                'enabled_mobile' => '1',
                'title_en' => 'Custom Monograph Title',
                'title_ar' => 'عنوان الملف المخصص',
                'subtitle_en' => 'Peer-reviewed specifications',
                'subtitle_ar' => 'مواصفات محكمة علمياً',
                'expand_all_en' => 'Open Sections',
                'expand_all_ar' => 'فتح الكل',
                'collapse_all_en' => 'Close Sections',
                'collapse_all_ar' => 'إغلاق الكل',
            ],
            'sec5' => [
                'enabled_desktop' => '1',
                'enabled_mobile' => '1',
                'default_open' => '1',
                'section_tag_en' => 'SAFETY NOTE',
                'section_tag_ar' => 'ملاحظة أمان',
                'warning_box_title_en' => 'Clinical Precaution:',
                'warning_box_title_ar' => 'تحذير طبي:',
                'contraindications_title_en' => 'Contraindicated For:',
                'contraindications_title_ar' => 'موانع الاستخدام:',
                'use_custom_safety' => '1',
                'warnings_en' => 'Store below 20C.',
                'warnings_ar' => 'يحفظ تحت 20 درجة.',
                'contraindications_en' => 'Do not combine with MAOIs.',
                'contraindications_ar' => 'لا يجمع مع مثبطات MAOI.',
            ],
            'custom_blocks_present' => '1',
            'custom_blocks' => [
                [
                    'id' => 'cb_faq_1',
                    'type' => 'faq',
                    'enabled_desktop' => '1',
                    'enabled_mobile' => '1',
                    'title_en' => 'Doctor FAQ',
                    'title_ar' => 'أسئلة الأطباء',
                    'items' => [
                        [
                            'question_en' => 'Can I take it at night?',
                            'question_ar' => 'هل يؤخذ ليلاً؟',
                            'answer_en' => 'Morning is optimal.',
                            'answer_ar' => 'الصباح هو الأفضل.',
                        ],
                    ],
                ],
            ],
            'footer' => [
                'enabled_desktop' => '1',
                'enabled_mobile' => '1',
                'cta_enabled' => '1',
                'cta_badge_en' => 'CLINICAL DESK',
                'cta_badge_ar' => 'مكتب الصيادلة',
                'cta_title_en' => 'Need Dosing Help?',
                'cta_title_ar' => 'تحتاج مساعدة في الجرعة؟',
                'show_social_links' => '0',
                'show_map_replay' => '0',
            ],
        ];

        $createRes = $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'sku' => 'BZ-DEEP-001',
            'name_en' => 'Deep Audit Formula',
            'name_ar' => 'تركيبة الفحص العميق',
            'category_id' => $this->category->id,
            'subcategory_en' => 'Mitochondria',
            'subcategory_ar' => 'الميتوكوندريا',
            'price' => 120.00,
            'sale_price' => 99.00,
            'stock_online' => 45,
            'is_active' => 1,
            'is_new' => 1,
            'rating' => 4.92,
            'reviews_count' => 128,
            'section_settings_json' => json_encode($sectionPayload),
        ]);

        $createRes->assertRedirect();
        $product = Product::where('sku', 'BZ-DEEP-001')->firstOrFail();

        $this->assertSame('الميتوكوندريا', $product->subcategory_ar);
        $this->assertTrue((bool) $product->is_new);
        $this->assertSame(128, (int) $product->reviews_count);
        $this->assertFalse($product->section_settings['footer']['show_social_links']);
        $this->assertSame('CLINICAL DESK', $product->section_settings['footer']['cta_badge_en']);

        // Storefront EN check
        app()->setLocale('en');
        $enRes = $this->get(route('customer.product.show', $product->slug));
        $enRes->assertOk();
        $enRes->assertSee('RETURN TO FORMULATIONS');
        $enRes->assertSee('EXPRESS CHECKOUT');
        $enRes->assertSee('Custom Monograph Title');
        $enRes->assertSee('Do not combine with MAOIs.');
        $enRes->assertSee('Can I take it at night?');
        $enRes->assertSee('CLINICAL DESK');

        // Clear custom title & sale_price via Update
        $sectionPayload['dossier']['title_en'] = '';
        $updateRes = $this->actingAs($this->admin)->put(route('admin.products.update', $product->id), [
            'sku' => 'BZ-DEEP-001',
            'name_en' => 'Deep Audit Formula Updated',
            'name_ar' => 'تركيبة الفحص العميق محدثة',
            'category_id' => $this->category->id,
            'price' => 120.00,
            'sale_price' => '',
            'stock_online' => 45,
            'is_active' => 1,
            'section_settings_json' => json_encode($sectionPayload),
        ]);

        $updateRes->assertRedirect();
        $product->refresh();
        $this->assertNull($product->sale_price);
        $this->assertSame('', $product->section_settings['dossier']['title_en']);
    }

    public function test_accounting_inventory_integrity_preserves_reserved_stock_and_locks_batch_products(): void
    {
        $product = Product::create([
            'sku' => 'BZ-ACC-001',
            'name_en' => 'Accounting Guard Product',
            'name_ar' => 'منتج حماية المحاسبة',
            'slug' => 'accounting-guard-product',
            'category_id' => $this->category->id,
            'price' => 100.00,
            'stock_online' => 50,
            'is_active' => true,
        ]);

        $inv = InventoryItem::create([
            'product_id' => $product->id,
            'warehouse_id' => 1,
            'quantity' => 50,
            'reserved_stock' => 12,
        ]);

        // Pre-batch direct stock adjustment via Step 7 auto-save must preserve reserved_stock and log InventoryMovement
        $res1 = $this->actingAs($this->admin)->postJson(route('admin.products.autosave-step', $product->id), [
            'step' => 7,
            'stock_online' => 80,
            'reorder_level' => 15,
        ]);

        $res1->assertOk()->assertJson(['success' => true]);
        $inv->refresh();
        $this->assertSame(80, (int) $inv->quantity);
        $this->assertSame(12, (int) $inv->reserved_stock);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'quantity' => 30,
        ]);

        // Once a batch exists, Step 7 auto-save MUST NOT overwrite stock_online directly
        ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'LOT-2026-01',
            'initial_quantity' => 80,
            'current_quantity' => 80,
            'unit_cost' => 30.00,
            'expiry_date' => now()->addYear(),
        ]);

        $res2 = $this->actingAs($this->admin)->postJson(route('admin.products.autosave-step', $product->id), [
            'step' => 7,
            'stock_online' => 999,
            'reorder_level' => 20,
        ]);

        $res2->assertOk()->assertJson(['success' => true]);
        $product->refresh();
        $this->assertSame(80, (int) $product->stock_online);
        $this->assertSame(20, (int) $product->reorder_level);
    }
}
