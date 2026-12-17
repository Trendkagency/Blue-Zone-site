<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\Product\ProductSectionSettingsService;
use Illuminate\Http\Request;
use Tests\TestCase;

class ProductSectionSettingsServiceTest extends TestCase
{
    private ProductSectionSettingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = ProductSectionSettingsService::getInstance();
    }

    public function test_singleton_pattern_returns_same_instance(): void
    {
        $a = ProductSectionSettingsService::getInstance();
        $b = app(ProductSectionSettingsService::class);

        $this->assertSame($a, $b);
    }

    public function test_extract_raw_payload_prefers_serialized_json_for_large_forms(): void
    {
        $largePayload = [
            'hero_header' => [
                'back_to_products_en' => 'BACK TO LAB',
                'back_to_products_ar' => 'العودة للمعمل',
            ],
            'sec1' => [
                'enabled_desktop' => '1',
                'enabled_mobile' => '0',
                'use_custom_items' => '1',
                'items_present' => '1',
                'items' => [],
            ],
        ];

        // Generate 150 items (~900 individual fields) to prove max_input_vars bypass
        for ($i = 0; $i < 150; $i++) {
            $largePayload['sec1']['items'][] = [
                'compound_en' => "Compound {$i}",
                'compound_ar' => "مركب {$i}",
                'potency' => "{$i} mg",
                'purity' => '99.9%',
                'role_en' => "Role EN {$i}",
                'role_ar' => "دور {$i}",
            ];
        }

        $request = Request::create('/admin/products/1', 'PUT', [
            'section_settings_json' => json_encode($largePayload),
            'section_settings' => [
                'hero_header' => ['back_to_products_en' => 'SHOULD_BE_IGNORED'],
            ],
        ]);

        $raw = $this->service->extractRawPayload($request);
        $normalized = $this->service->normalize($raw, []);

        $this->assertSame('BACK TO LAB', $normalized['hero_header']['back_to_products_en']);
        $this->assertCount(150, $normalized['sec1']['items']);
        $this->assertTrue($normalized['sec1']['use_custom_items']);
        $this->assertTrue($normalized['sec1']['enabled_desktop']);
        $this->assertFalse($normalized['sec1']['enabled_mobile']);
    }

    public function test_clearing_any_text_field_to_empty_string_or_null_persists_empty_instead_of_resurrecting_old_value(): void
    {
        $existing = [
            'hero_header' => [
                'back_to_products_en' => 'OLD BACK LABEL',
                'sku_label_en' => 'OLD SKU:',
            ],
            'dossier' => [
                'title_en' => 'Old Custom Dossier Title',
                'subtitle_en' => 'Old Custom Subtitle',
                'expand_all_en' => 'Open All',
            ],
            'buy_box' => [
                'btn_add_cart_en' => 'OLD ADD BUTTON',
                'qty_label_en' => 'OLD QTY:',
            ],
            'footer' => [
                'tagline_en' => 'Old Footer Tagline',
                'cta_badge_en' => 'Old CTA Badge',
            ],
        ];

        // Simulate Laravel ConvertEmptyStringsToNull turning "" into null
        $incoming = [
            'hero_header' => [
                'back_to_products_en' => null,
                'sku_label_en' => '',
            ],
            'dossier' => [
                'title_en' => null,
                'subtitle_en' => '',
                'expand_all_en' => null,
            ],
            'buy_box' => [
                'btn_add_cart_en' => null,
                'qty_label_en' => '',
            ],
            'footer' => [
                'tagline_en' => null,
                'cta_badge_en' => '',
            ],
        ];

        $result = $this->service->normalize($incoming, $existing);

        $this->assertSame('', $result['hero_header']['back_to_products_en']);
        $this->assertSame('', $result['hero_header']['sku_label_en']);
        $this->assertSame('', $result['dossier']['title_en']);
        $this->assertSame('', $result['dossier']['subtitle_en']);
        $this->assertSame('', $result['dossier']['expand_all_en']);
        $this->assertSame('', $result['buy_box']['btn_add_cart_en']);
        $this->assertSame('', $result['buy_box']['qty_label_en']);
        $this->assertSame('', $result['footer']['tagline_en']);
        $this->assertSame('', $result['footer']['cta_badge_en']);
    }

    public function test_footer_section_toggles_and_cta_fields_persist_accurately(): void
    {
        $incoming = [
            'footer' => [
                'enabled_desktop' => '1',
                'enabled_mobile' => '0',
                'theme' => 'dark',
                'tagline_en' => 'Custom Footer Tagline',
                'tagline_ar' => 'شعار الفوتر المخصص',
                'cta_enabled' => '1',
                'cta_badge_en' => 'VIP PHARMACIST LINE',
                'cta_badge_ar' => 'خط صيدلاني خاص',
                'cta_title_en' => 'Talk to Dr. Longevity',
                'cta_title_ar' => 'تحدث مع دكتور طول العمر',
                'cta_desc_en' => 'Free consultation.',
                'cta_desc_ar' => 'استشارة مجانية.',
                'cta_btn_text_en' => 'BOOK NOW',
                'cta_btn_text_ar' => 'احجز الآن',
                'cta_btn_url' => 'https://bluezone.test/consult',
                'show_social_links' => '0',
                'show_explore_links' => '0',
                'show_support_links' => '1',
                'show_map_replay' => '0',
                'show_disclaimer' => '0',
            ],
        ];

        $normalized = $this->service->normalize($incoming, []);
        $footer = $normalized['footer'];

        $this->assertTrue($footer['enabled_desktop']);
        $this->assertFalse($footer['enabled_mobile']);
        $this->assertSame('dark', $footer['theme']);
        $this->assertTrue($footer['cta_enabled']);
        $this->assertSame('VIP PHARMACIST LINE', $footer['cta_badge_en']);
        $this->assertSame('خط صيدلاني خاص', $footer['cta_badge_ar']);
        $this->assertFalse($footer['show_social_links']);
        $this->assertFalse($footer['show_explore_links']);
        $this->assertTrue($footer['show_support_links']);
        $this->assertFalse($footer['show_map_replay']);
        $this->assertFalse($footer['show_disclaimer']);
    }

    public function test_footer_dangerous_javascript_url_is_sanitized(): void
    {
        $normalized = $this->service->normalize([
            'footer' => [
                'cta_btn_url' => 'javascript:alert(1)',
            ],
        ], []);

        $this->assertSame('', $normalized['footer']['cta_btn_url']);

        $safeRelative = $this->service->normalize([
            'footer' => [
                'cta_btn_url' => '/contact-us',
            ],
        ], []);

        $this->assertSame('/contact-us', $safeRelative['footer']['cta_btn_url']);
    }

    public function test_xss_sanitizer_strips_scripts_and_event_handlers_while_preserving_safe_html(): void
    {
        $dirty = '<div id="unique-custom-content-marker" class="p-4" onclick="alert(1)"><script>alert("xss")</script><p>Safe <strong>Bold</strong> <a href="javascript:evil()" target="_blank">Bad Link</a> <a href="https://example.com">Good Link</a></p><iframe src="https://evil.com"></iframe><img src="x" onerror="alert(2)"></div>';

        $clean = $this->service->sanitizeRichHtml($dirty);

        $this->assertStringContainsString('id="unique-custom-content-marker"', $clean);
        $this->assertStringContainsString('<strong>Bold</strong>', $clean);
        $this->assertStringContainsString('https://example.com', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
    }

    public function test_custom_blocks_normalizes_faq_rich_text_and_features_grid(): void
    {
        $incoming = [
            'custom_blocks_present' => '1',
            'custom_blocks' => [
                [
                    'id' => 'blk_faq',
                    'type' => 'faq',
                    'enabled_desktop' => '1',
                    'enabled_mobile' => '0',
                    'title_en' => 'Clinical FAQ',
                    'title_ar' => 'الأسئلة السريرية',
                    'subtitle_en' => 'Verified answers',
                    'subtitle_ar' => 'إجابات موثقة',
                    'items' => [
                        [
                            'question_en' => 'Is it vegan?',
                            'question_ar' => 'هل هو نباتي؟',
                            'answer_en' => 'Yes, 100% plant-based.',
                            'answer_ar' => 'نعم، نباتي 100%.',
                        ],
                        [
                            'q_en' => 'Legacy question key?',
                            'q_ar' => 'سؤال قديم؟',
                            'a_en' => 'Normalized cleanly.',
                            'a_ar' => 'يتم تحويله تلقائياً.',
                        ],
                    ],
                ],
                [
                    'id' => 'blk_rich',
                    'type' => 'rich_text',
                    'title_en' => 'Deep Guide',
                    'content_en' => '<p>Clean guide</p><script>alert(1)</script>',
                ],
                [
                    'id' => 'blk_feat',
                    'type' => 'features_grid',
                    'title_en' => 'Key Highlights',
                    'items' => [
                        [
                            'icon' => 'fa-dna',
                            'title_en' => 'DNA Support',
                            'title_ar' => 'دعم الحمض النووي',
                            'description_en' => 'Cellular protection',
                            'description_ar' => 'حماية خلوية',
                        ],
                    ],
                ],
            ],
        ];

        $normalized = $this->service->normalize($incoming, []);
        $blocks = $normalized['custom_blocks'];

        $this->assertCount(3, $blocks);

        // FAQ canonicalizes both question_en/answer_en and legacy q_en/a_en
        $this->assertSame('faq', $blocks[0]['type']);
        $this->assertTrue($blocks[0]['enabled_desktop']);
        $this->assertFalse($blocks[0]['enabled_mobile']);
        $this->assertCount(2, $blocks[0]['items']);
        $this->assertSame('Is it vegan?', $blocks[0]['items'][0]['question_en']);
        $this->assertSame('هل هو نباتي؟', $blocks[0]['items'][0]['question_ar']);
        $this->assertSame('نعم، نباتي 100%.', $blocks[0]['items'][0]['answer_ar']);
        $this->assertSame('Legacy question key?', $blocks[0]['items'][1]['question_en']);
        $this->assertSame('سؤال قديم؟', $blocks[0]['items'][1]['question_ar']);
        $this->assertSame('Normalized cleanly.', $blocks[0]['items'][1]['answer_en']);
        $this->assertSame('يتم تحويله تلقائياً.', $blocks[0]['items'][1]['answer_ar']);

        // Rich text sanitized
        $this->assertStringContainsString('<p>Clean guide</p>', $blocks[1]['content_en']);
        $this->assertStringNotContainsString('<script', $blocks[1]['content_en']);

        // Features grid preserved
        $this->assertSame('features_grid', $blocks[2]['type']);
        $this->assertSame('DNA Support', $blocks[2]['items'][0]['title_en']);
        $this->assertSame('fa-dna', $blocks[2]['items'][0]['icon']);
    }

    public function test_percentage_discounts_are_clamped_between_0_and_100(): void
    {
        $normalized = $this->service->normalize([
            'protocol_durations' => [
                'tiers_present' => '1',
                'tiers' => [
                    [
                        'id' => 'tier_over',
                        'title_en' => 'Over Discount',
                        'multiplier' => 3,
                        'discount_type' => 'percentage',
                        'discount_value' => 150,
                    ],
                    [
                        'id' => 'tier_neg',
                        'title_en' => 'Negative Discount',
                        'multiplier' => 1,
                        'discount_type' => 'percentage',
                        'discount_value' => -25,
                    ],
                ],
            ],
            'related' => [
                'bundle' => [
                    'enabled' => '1',
                    'discount_type' => 'percentage',
                    'discount_value' => 250,
                ],
            ],
        ], []);

        $this->assertSame(100.0, $normalized['protocol_durations']['tiers'][0]['discount_value']);
        $this->assertSame(0.0, $normalized['protocol_durations']['tiers'][1]['discount_value']);
        $this->assertSame(100.0, $normalized['related']['bundle']['discount_value']);
    }

    public function test_deleting_all_trust_badges_and_quality_badges_does_not_resurrect_defaults(): void
    {
        $normalized = $this->service->normalize([
            'buy_box' => [
                'trust_badges_present' => '1',
                'trust_badges' => [],
            ],
            'sec1' => [
                'quality_badges_present' => '1',
                'quality_badges' => [],
            ],
            'hero_overlays' => [
                'badges_present' => '1',
                'badges' => [],
            ],
        ], []);

        $product = new Product();
        $product->section_settings = $normalized;

        $buyBox = $product->getBuyBoxConfig();
        $sec1 = $product->getSectionConfig('sec1');
        $overlays = $product->getHeroOverlaysConfig();

        $this->assertTrue($buyBox['trust_badges_customized']);
        $this->assertSame([], $buyBox['trust_badges']);
        $this->assertTrue($sec1['quality_badges_customized']);
        $this->assertSame([], $sec1['quality_badges']);
        $this->assertTrue($overlays['badges_customized']);
        $this->assertSame([], $overlays['badges']);
    }

    public function test_dossier_section_order_and_all_editable_labels_resolve_for_en_and_ar(): void
    {
        $normalized = $this->service->normalize([
            'section_order' => ['sec5', 'sec1', 'sec3', 'sec2', 'sec6', 'sec4'],
            'hero_header' => [
                'back_to_products_en' => 'BACK TO CATALOG',
                'back_to_products_ar' => 'العودة للدليل',
                'reviews_label_en' => 'Clinical Ratings',
                'reviews_label_ar' => 'تقييمات طبية',
            ],
            'sec5' => [
                'section_tag_en' => 'SAFETY 05',
                'section_tag_ar' => 'أمان 05',
                'warning_box_title_en' => 'Doctor Notice:',
                'warning_box_title_ar' => 'تنبيه الطبيب:',
                'contraindications_title_en' => 'Do Not Use If:',
                'contraindications_title_ar' => 'يمنع استخدامه في حالة:',
                'use_custom_safety' => '1',
                'warnings_en' => 'Custom Warning EN',
                'warnings_ar' => 'تحذير مخصص عربي',
                'contraindications_en' => 'Avoid with warfarin',
                'contraindications_ar' => 'تجنب مع الوارفارين',
            ],
        ], []);

        $product = new Product();
        $product->section_settings = $normalized;

        $this->assertSame(['sec5', 'sec1', 'sec3', 'sec2', 'sec6', 'sec4'], $product->getDossierSectionOrder());

        app()->setLocale('en');
        $heroEn = $product->getHeroHeaderConfig();
        $sec5En = $product->getSectionConfig('sec5');
        $this->assertSame('BACK TO CATALOG', $heroEn['back_to_products']);
        $this->assertSame('Clinical Ratings', $heroEn['reviews_label']);
        $this->assertSame('SAFETY 05', $sec5En['section_tag']);
        $this->assertSame('Doctor Notice:', $sec5En['warning_box_title']);
        $this->assertSame('Do Not Use If:', $sec5En['contraindications_title']);
        $this->assertSame('Avoid with warfarin', $sec5En['contraindications']);

        app()->setLocale('ar');
        $heroAr = $product->getHeroHeaderConfig();
        $sec5Ar = $product->getSectionConfig('sec5');
        $this->assertSame('العودة للدليل', $heroAr['back_to_products']);
        $this->assertSame('تقييمات طبية', $heroAr['reviews_label']);
        $this->assertSame('أمان 05', $sec5Ar['section_tag']);
        $this->assertSame('تنبيه الطبيب:', $sec5Ar['warning_box_title']);
        $this->assertSame('يمنع استخدامه في حالة:', $sec5Ar['contraindications_title']);
        $this->assertSame('تجنب مع الوارفارين', $sec5Ar['contraindications']);

        app()->setLocale('en');
    }

    public function test_hero_overlays_protocol_durations_and_footer_persist_and_clear_bilingual_titles(): void
    {
        $normalized = $this->service->normalize([
            'hero_overlays' => [
                'title_en' => 'Custom Hero Visuals',
                'title_ar' => 'مؤثرات البطل المخصصة',
                'subtitle_en' => 'Hero subtitle EN',
                'subtitle_ar' => 'عنوان فرعي للبطل',
            ],
            'protocol_durations' => [
                'heading_en' => 'Choose Your Clinical Cycle',
                'heading_ar' => 'اختر دورتك العلاجية',
                'subheading_en' => 'Flexible duration tiers',
                'subheading_ar' => 'باقات مرنة',
            ],
            'footer' => [
                'title_en' => 'Clinical Footer Trust',
                'title_ar' => 'تذييل الثقة السريرية',
                'subtitle_en' => 'Footer subtitle EN',
                'subtitle_ar' => 'عنوان فرعي للتذييل',
            ],
        ], []);

        $this->assertSame('Custom Hero Visuals', $normalized['hero_overlays']['title_en']);
        $this->assertSame('مؤثرات البطل المخصصة', $normalized['hero_overlays']['title_ar']);
        $this->assertSame('Choose Your Clinical Cycle', $normalized['protocol_durations']['heading_en']);
        $this->assertSame('Choose Your Clinical Cycle', $normalized['protocol_durations']['title_en']);
        $this->assertSame('اختر دورتك العلاجية', $normalized['protocol_durations']['heading_ar']);
        $this->assertSame('اختر دورتك العلاجية', $normalized['protocol_durations']['title_ar']);
        $this->assertSame('Clinical Footer Trust', $normalized['footer']['title_en']);
        $this->assertSame('تذييل الثقة السريرية', $normalized['footer']['title_ar']);

        $product = new Product();
        $product->section_settings = $normalized;

        app()->setLocale('en');
        $this->assertSame('Custom Hero Visuals', $product->getHeroOverlaysConfig()['title']);
        $this->assertSame('Choose Your Clinical Cycle', $product->getProtocolDurationsConfig()['heading']);
        $this->assertSame('Choose Your Clinical Cycle', $product->getProtocolDurationsConfig()['title']);
        $this->assertSame('Clinical Footer Trust', $product->getFooterConfig()['title']);

        app()->setLocale('ar');
        $this->assertSame('مؤثرات البطل المخصصة', $product->getHeroOverlaysConfig()['title']);
        $this->assertSame('اختر دورتك العلاجية', $product->getProtocolDurationsConfig()['heading']);
        $this->assertSame('تذييل الثقة السريرية', $product->getFooterConfig()['title']);
        app()->setLocale('en');

        // Explicit clearing resets titles back to empty string
        $cleared = $this->service->normalize([
            'hero_overlays' => ['title_en' => '', 'title_ar' => ''],
            'protocol_durations' => ['heading_en' => '', 'heading_ar' => ''],
            'footer' => ['title_en' => '', 'title_ar' => ''],
        ], $normalized);

        $this->assertSame('', $cleared['hero_overlays']['title_en']);
        $this->assertSame('', $cleared['protocol_durations']['heading_en']);
        $this->assertSame('', $cleared['protocol_durations']['title_en']);
        $this->assertSame('', $cleared['footer']['title_en']);
    }

    public function test_sec1_custom_compounds_and_sec4_pathways_present_clearing(): void
    {
        $saved = $this->service->normalize([
            'sec1' => [
                'use_custom_items' => '1',
                'items_present' => '1',
                'items' => [
                    '1001' => [
                        'compound_en' => 'Liposomal Glutathione',
                        'compound_ar' => 'جلوتاثيون ليبوسومي',
                        'potency' => '250 mg',
                        'purity' => '99.4% Pure',
                        'role_en' => 'Master antioxidant defense',
                        'role_ar' => 'مضاد أكسدة خلوي رئيسي',
                    ],
                ],
            ],
            'sec4' => [
                'pathways_present' => '1',
                'pathways' => [
                    '1002' => [
                        'icon' => 'fa-microchip',
                        'title_en' => 'Mitochondrial Biogenesis',
                        'title_ar' => 'تخليق الميتوكوندريا',
                        'description_en' => 'Activates PGC-1a',
                        'description_ar' => 'ينشط مسار PGC-1a',
                    ],
                ],
            ],
        ], []);

        $this->assertTrue($saved['sec1']['use_custom_items']);
        $this->assertCount(1, $saved['sec1']['items']);
        $this->assertSame('Liposomal Glutathione', $saved['sec1']['items'][0]['compound_en']);
        $this->assertSame('250 mg', $saved['sec1']['items'][0]['potency']);
        $this->assertCount(1, $saved['sec4']['pathways']);
        $this->assertTrue($saved['sec4']['pathways_customized']);

        // Deleting all pathways on sec4 with pathways_present=1 must clear pathways rather than revert
        $cleared = $this->service->normalize([
            'sec4' => [
                'pathways_present' => '1',
            ],
        ], $saved);

        $this->assertSame([], $cleared['sec4']['pathways']);
        $this->assertTrue($cleared['sec4']['pathways_customized']);
    }
}
