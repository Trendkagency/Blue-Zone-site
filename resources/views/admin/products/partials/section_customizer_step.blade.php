@php
    $isAr = app()->getLocale() === 'ar';
    $product = $product ?? null;
    $secData = $sectionSettings ?? (is_array($product) ? ($product['section_settings'] ?? []) : ($product->section_settings ?? []));

    $sections = [
        'hero_overlays' => [
            'num' => '00-A',
            'icon' => 'fa-images',
            'color' => '#0ea5e9',
            'color_light' => 'rgba(14, 165, 233, 0.12)',
            'color_border' => 'rgba(14, 165, 233, 0.35)',
            'name_en' => 'Hero Visual Overlays & Watermark Studio',
            'name_ar' => 'شارات المعرض الصوري والعلامة المائية العائمة',
            'tag' => 'VISUAL HERO',
            'has_open_state' => false,
            'has_custom_content' => false,
            'default_badge_en' => '',
            'default_badge_ar' => '',
            'default_title_en' => 'Hero Visual Overlays & Watermark Studio',
            'default_title_ar' => 'شارات المعرض الصوري والعلامة المائية العائمة',
            'description_en' => 'Dynamic floating badges (HPLC seal, clinical benefits) and stylized background watermark on the hero product image.',
            'description_ar' => 'الشارات العائمة التفاعلية فوق صورة المنتج (ختم النقاء HPLC، الفوائد الطبية) والعلامة المائية الخلفية.',
        ],
        'protocol_durations' => [
            'num' => '00-B',
            'icon' => 'fa-calendar-days',
            'color' => '#14b8a6',
            'color_light' => 'rgba(20, 184, 166, 0.12)',
            'color_border' => 'rgba(20, 184, 166, 0.35)',
            'name_en' => 'Protocol Duration Plans & Tier Pricing Studio',
            'name_ar' => 'خطط مدة البروتوكول العلاجي وباقات التوفير المتعددة',
            'tag' => 'TIER PRICING',
            'has_open_state' => false,
            'has_custom_content' => false,
            'default_badge_en' => '',
            'default_badge_ar' => '',
            'default_title_en' => '',
            'default_title_ar' => '',
            'description_en' => 'Configures multi-pack duration plans (30-day starter, 90-day cellular, etc.) with multiplier pricing, custom discounts, and badge tags.',
            'description_ar' => 'إعداد باقات وخطط الاستخدام المجدولة (شهر، 3 أشهر) مع مضاعف الكمية، نسب الخصم المبرمجة وشارات التوفير.',
        ],
        'dossier' => [
            'num' => '00',
            'icon' => 'fa-folder-open',
            'color' => '#0A4F78',
            'color_light' => 'rgba(10, 79, 120, 0.12)',
            'color_border' => 'rgba(10, 79, 120, 0.35)',
            'name_en' => 'Master Monograph Header & Dossier Container',
            'name_ar' => 'رأس ملف المواصفات السريرية والحاوية الرئيسية',
            'tag' => 'CORE CONTAINER',
            'has_open_state' => false,
            'has_custom_content' => true,
            'default_badge_en' => $detailsSettings['pdetail_dossier_badge_en'] ?? 'CLINICAL DOSSIER & BIO-MOLECULAR MONOGRAPH',
            'default_badge_ar' => $detailsSettings['pdetail_dossier_badge_ar'] ?? 'الملف الطبي والمواصفات السريرية المعتمدة',
            'default_title_en' => $detailsSettings['pdetail_dossier_title_en'] ?? 'Comprehensive Formulation Specifications',
            'default_title_ar' => $detailsSettings['pdetail_dossier_title_ar'] ?? 'التفاصيل الدقيقة والخصائص الدوائية للمستحضر',
            'description_en' => 'Controls the master clinical header container, monograph title badge, and quick-filter pills bar.',
            'description_ar' => 'يتحكم في الحاوية الرئيسية للملف الطبي، شارة الرأس، وشريط التصفية السريع.',
        ],
        'sec1' => [
            'num' => '01',
            'icon' => 'fa-flask-vial',
            'color' => '#67B34A',
            'color_light' => 'rgba(103, 179, 74, 0.12)',
            'color_border' => 'rgba(103, 179, 74, 0.35)',
            'name_en' => 'Active Bio-Compounds & Potencies (Ingredients)',
            'name_ar' => 'المكونات الفعالة والجرعات المعيارية',
            'tag' => 'MONOGRAPH 01',
            'has_open_state' => true,
            'default_open' => true,
            'has_custom_content' => true,
            'default_badge_en' => $detailsSettings['pdetail_sec1_badge_en'] ?? 'Standardized Monograph',
            'default_badge_ar' => $detailsSettings['pdetail_sec1_badge_ar'] ?? 'النقاء والجرعات القياسية',
            'default_title_en' => $detailsSettings['pdetail_sec1_title_en'] ?? 'Active Bio-Compounds & Potencies',
            'default_title_ar' => $detailsSettings['pdetail_sec1_title_ar'] ?? 'المكونات الفعالة والجرعات المعيارية',
            'description_en' => 'Renders the standardized active ingredients table, elemental potencies, and botanical extracts.',
            'description_ar' => 'يعرض جدول المكونات النشطة، العيارات الدوائية، والمستخلصات العشبية القياسية.',
        ],
        'sec2' => [
            'num' => '02',
            'icon' => 'fa-bolt',
            'color' => '#f59e0b',
            'color_light' => 'rgba(245, 158, 11, 0.12)',
            'color_border' => 'rgba(245, 158, 11, 0.35)',
            'name_en' => 'Clinical Benefits & Physiological Targets',
            'name_ar' => 'الفوائد السريرية والمسارات البيولوجية',
            'tag' => 'MONOGRAPH 02',
            'has_open_state' => true,
            'default_open' => false,
            'has_custom_content' => true,
            'default_badge_en' => $detailsSettings['pdetail_sec2_badge_en'] ?? 'Physiological Biomarkers',
            'default_badge_ar' => $detailsSettings['pdetail_sec2_badge_ar'] ?? 'الأثر الفسيولوجي المباشر والمستدام',
            'default_title_en' => $detailsSettings['pdetail_sec2_title_en'] ?? 'Clinical Benefits & Physiological Targets',
            'default_title_ar' => $detailsSettings['pdetail_sec2_title_ar'] ?? 'الفوائد السريرية والمسارات البيولوجية',
            'description_en' => 'Displays verified clinical biomarker trial results, metabolic outcomes, and longevity benefits.',
            'description_ar' => 'يعرض المؤشرات الحيوية السريرية المعتمدة ونتائج التجارب على استعادة النشاط الحيوي.',
        ],
        'sec3' => [
            'num' => '03',
            'icon' => 'fa-calendar-check',
            'color' => '#2A8FC2',
            'color_light' => 'rgba(42, 143, 194, 0.12)',
            'color_border' => 'rgba(42, 143, 194, 0.35)',
            'name_en' => 'Clinical Protocol & Usage Guidelines (Direction of Use)',
            'name_ar' => 'بروتوكول الاستخدام والتوجيهات السريرية',
            'tag' => 'MONOGRAPH 03',
            'has_open_state' => true,
            'default_open' => false,
            'has_custom_content' => true,
            'default_badge_en' => $detailsSettings['pdetail_sec3_badge_en'] ?? 'Synergistic Protocol',
            'default_badge_ar' => $detailsSettings['pdetail_sec3_badge_ar'] ?? 'الجرعات والتكامل الحيوي',
            'default_title_en' => $detailsSettings['pdetail_sec3_title_en'] ?? 'Clinical Protocol & Usage Guidelines',
            'default_title_ar' => $detailsSettings['pdetail_sec3_title_ar'] ?? 'بروتوكول الاستخدام والتوجيهات السريرية',
            'description_en' => 'Step-by-step intake protocol, synergistic timing (morning/evening), and dietary guidance.',
            'description_ar' => 'إرشادات الاستخدام المجدولة زمنياً والتوافق مع الوجبات الغذائية اليومية.',
        ],
        'sec4' => [
            'num' => '04',
            'icon' => 'fa-dna',
            'color' => '#8b5cf6',
            'color_light' => 'rgba(139, 92, 246, 0.12)',
            'color_border' => 'rgba(139, 92, 246, 0.35)',
            'name_en' => 'Cellular Science & Pharmacokinetics (Supplement Facts)',
            'name_ar' => 'الآلية العلمية الدوائية المتقدمة والامتصاص',
            'tag' => 'MONOGRAPH 04',
            'has_open_state' => true,
            'default_open' => false,
            'has_custom_content' => true,
            'default_badge_en' => $detailsSettings['pdetail_sec4_badge_en'] ?? 'Molecular Pharmacokinetics',
            'default_badge_ar' => $detailsSettings['pdetail_sec4_badge_ar'] ?? 'الأبحاث الصيدلانية وطول العمر',
            'default_title_en' => $detailsSettings['pdetail_sec4_title_en'] ?? 'Cellular Science & Mechanism of Action',
            'default_title_ar' => $detailsSettings['pdetail_sec4_title_ar'] ?? 'الآلية العلمية الدوائية المتقدمة',
            'description_en' => 'Cellular pathway activation, NAD+ signaling, bio-availability kinetics, and supplement facts.',
            'description_ar' => 'الآلية الجزيئية ومسارات الطاقة الخلوية والتوافر الحيوي للمركبات النشطة.',
        ],
        'sec5' => [
            'num' => '05',
            'icon' => 'fa-shield-halved',
            'color' => '#10b981',
            'color_light' => 'rgba(16, 185, 129, 0.12)',
            'color_border' => 'rgba(16, 185, 129, 0.35)',
            'name_en' => 'Safety Profile, Warnings & Precautions',
            'name_ar' => 'إرشادات السلامة، التحذيرات وموانع الاستعمال',
            'tag' => 'MONOGRAPH 05',
            'has_open_state' => true,
            'default_open' => false,
            'has_custom_content' => true,
            'default_badge_en' => $detailsSettings['pdetail_sec5_badge_en'] ?? 'Pharmacovigilance & Safety',
            'default_badge_ar' => $detailsSettings['pdetail_sec5_badge_ar'] ?? 'السلامة والتحذيرات الطبية',
            'default_title_en' => $detailsSettings['pdetail_sec5_title_en'] ?? 'Safety Profile & Precautionary Directives',
            'default_title_ar' => $detailsSettings['pdetail_sec5_title_ar'] ?? 'إرشادات السلامة، التحذيرات وموانع الاستعمال',
            'description_en' => 'Safety certifications, allergen declarations, contraindications, and medical warnings.',
            'description_ar' => 'توجيهات السلامة الصيدلانية، موانع الاستعمال، والتحذيرات المعتمدة.',
        ],
        'sec6' => [
            'num' => '06',
            'icon' => 'fa-award',
            'color' => '#6366f1',
            'color_light' => 'rgba(99, 102, 241, 0.12)',
            'color_border' => 'rgba(99, 102, 241, 0.35)',
            'name_en' => 'Bio-Certifications & Quality Assurances (cGMP Standards)',
            'name_ar' => 'شهادات الجودة، الاعتمادات الدوائية وتراخيص cGMP',
            'tag' => 'MONOGRAPH 06',
            'has_open_state' => true,
            'default_open' => false,
            'has_custom_content' => true,
            'default_badge_en' => $detailsSettings['pdetail_sec6_badge_en'] ?? 'Batch Certification',
            'default_badge_ar' => $detailsSettings['pdetail_sec6_badge_ar'] ?? 'بيانات التوثيق والضمان',
            'default_title_en' => $detailsSettings['pdetail_sec6_title_en'] ?? 'Monograph & Supply Specifications',
            'default_title_ar' => $detailsSettings['pdetail_sec6_title_ar'] ?? 'المواصفات الفنية، التعبئة وضمان النقاء',
            'description_en' => 'Displays ISO/cGMP certification badges, third-party lab assay reports, and quality audits.',
            'description_ar' => 'يعرض شهادات الاعتماد العالمية، معايير cGMP، واختبارات النقاء المخبرية.',
        ],
        'buy_box' => [
            'num' => '07',
            'icon' => 'fa-cart-shopping',
            'color' => '#0A4F78',
            'color_light' => 'rgba(10, 79, 120, 0.12)',
            'color_border' => 'rgba(10, 79, 120, 0.35)',
            'name_en' => 'Commercial Buy Box & Order Action Container',
            'name_ar' => 'صندوق الشراء والطلب التجاري (السعر، الكمية، زر الإضافة للسلة)',
            'tag' => 'COMMERCIAL HUB',
            'has_open_state' => false,
            'has_custom_content' => false,
            'default_badge_en' => '',
            'default_badge_ar' => '',
            'default_title_en' => $detailsSettings['pdetail_buy_box_title_en'] ?? 'Order & Quick Checkout',
            'default_title_ar' => $detailsSettings['pdetail_buy_box_title_ar'] ?? 'طلب المستحضر والشراء السريع',
            'description_en' => 'The primary commercial action area: dynamic pricing, quantity selector, add-to-cart, and stock status.',
            'description_ar' => 'منطقة الطلب المباشر: التسعير، محدد الكمية، وزر الإضافة لسلة التسوق.',
        ],
        'related' => [
            'num' => '08',
            'icon' => 'fa-layer-group',
            'color' => '#ec4899',
            'color_light' => 'rgba(236, 72, 153, 0.12)',
            'color_border' => 'rgba(236, 72, 153, 0.35)',
            'name_en' => 'Synergistic Longevity Protocols (Related Formulations)',
            'name_ar' => 'التكامل الحيوي (التركيبات التكميلية وباقة الخصم المشترك)',
            'tag' => 'RECOMMENDATIONS',
            'has_open_state' => false,
            'has_custom_content' => false,
            'default_badge_en' => $detailsSettings['pdetail_related_badge_en'] ?? 'SYNERGISTIC LONGEVITY PROTOCOLS',
            'default_badge_ar' => $detailsSettings['pdetail_related_badge_ar'] ?? 'التكامل الحيوي',
            'default_title_en' => $detailsSettings['pdetail_related_title_en'] ?? 'Complementary Formulations',
            'default_title_ar' => $detailsSettings['pdetail_related_title_ar'] ?? 'تركيبات متكاملة تعزز النتائج',
            'description_en' => 'Recommended complementary formulations that act synergistically with this bioceutical with controlled discounts.',
            'description_ar' => 'المستحضرات التكميلية الموصى بها وباقات الخصم المنسق لتعزيز النتائج الحيوية.',
        ],
        'footer' => [
            'num' => '09',
            'icon' => 'fa-window-maximize',
            'color' => '#0A4F78',
            'color_light' => 'rgba(10, 79, 120, 0.12)',
            'color_border' => 'rgba(10, 79, 120, 0.35)',
            'name_en' => 'Storefront Footer & Regulatory Trust Studio',
            'name_ar' => 'تذييل صفحة المنتج وشريط الاستشارة والإخلاء الطبي',
            'tag' => 'PAGE FOOTER',
            'has_open_state' => false,
            'has_custom_content' => false,
            'default_badge_en' => '',
            'default_badge_ar' => '',
            'default_title_en' => 'Storefront Footer & Regulatory Trust Studio',
            'default_title_ar' => 'تذييل صفحة المنتج وشريط الاستشارة والإخلاء الطبي',
            'description_en' => 'Controls footer visibility on the product page, custom brand mission tagline, medical disclaimer, and optional consultation CTA banner.',
            'description_ar' => 'التحكم في ظهور الفوتر بصفحة المنتج، صياغة رسالة العلامة التجارية المخصصة، إخلاء المسؤولية الطبية، وشريط الاستشارة السريرية.',
        ],
    ];

    $allProductList = $allProducts ?? collect();
    $currentProductPrice = (float) (is_array($product) ? ($product['sale_price'] ?? ($product['price'] ?? 68.0)) : ($product->sale_price ?? ($product->price ?? 68.0)));
    $currentProductName = is_array($product) 
        ? ($product['name_' . app()->getLocale()] ?? ($product['name_en'] ?? ($isAr ? 'تركيبة جديدة' : 'New Formulation'))) 
        : ($product ? ($product->{'name_' . app()->getLocale()} ?? ($product->name_en ?? ($isAr ? 'تركيبة جديدة' : 'New Formulation'))) : ($isAr ? 'تركيبة جديدة' : 'New Formulation'));

    $prodModel = ($product instanceof \App\Models\Product) ? $product : (isset($product->id) ? \App\Models\Product::find($product->id) : (isset($product['id']) ? \App\Models\Product::find($product['id']) : null));
    $heroOverlaysData = $prodModel ? $prodModel->getHeroOverlaysConfig() : [];
    $protocolDurationsData = $prodModel ? $prodModel->getProtocolDurationsConfig() : [];
    $buyBoxData = $prodModel ? $prodModel->getBuyBoxConfig() : [];
    $customBlocksData = $prodModel ? $prodModel->getCustomBlocksConfig() : [];
    $footerData = $prodModel ? $prodModel->getFooterConfig() : [];
@endphp

@pushOnce('styles')
<style>
    /* ==========================================================
       BLUE ZONE DUAL-PANE SECTION CUSTOMIZER & BUNDLE STUDIO
       ========================================================== */
    .bz-customizer-scope-btn.active {
        background-color: #ffffff;
        color: #0A4F78;
        box-shadow: 0 4px 12px -2px rgba(10, 79, 120, 0.25);
    }
    .dark .bz-customizer-scope-btn.active {
        background-color: #0A4F78;
        color: #ffffff;
        box-shadow: 0 4px 12px -2px rgba(0, 0, 0, 0.5);
    }

    /* Tactile Apple-Style Toggle Switch Pill */
    .bz-switch-pill {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.32rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
        cursor: pointer;
        user-select: none;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        border: 1.5px solid transparent;
        white-space: nowrap;
    }
    @media (max-width: 640px) {
        .bz-switch-pill {
            padding: 0.25rem 0.55rem;
            font-size: 0.68rem;
            gap: 0.35rem;
        }
        .bz-switch-pill .bz-switch-thumb {
            width: 1rem !important;
            height: 1rem !important;
            font-size: 8px !important;
        }
    }
    .bz-switch-pill input[type="checkbox"] {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
        pointer-events: none;
    }
    .bz-switch-pill .bz-switch-thumb {
        width: 1.15rem;
        height: 1.15rem;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 9px;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 1px 3px rgba(0,0,0,0.15);
    }

    /* Desktop Switch */
    .bz-switch-pill.desktop-switch.is-active {
        background-color: rgba(10, 79, 120, 0.12);
        border-color: rgba(10, 79, 120, 0.55);
        color: #0A4F78;
    }
    .dark .bz-switch-pill.desktop-switch.is-active {
        background-color: rgba(42, 143, 194, 0.18);
        border-color: rgba(42, 143, 194, 0.6);
        color: #2A8FC2;
    }
    .bz-switch-pill.desktop-switch.is-active .bz-switch-thumb {
        background-color: #0A4F78;
        color: #ffffff;
    }
    .dark .bz-switch-pill.desktop-switch.is-active .bz-switch-thumb {
        background-color: #2A8FC2;
        color: #031827;
    }

    /* Mobile Switch */
    .bz-switch-pill.mobile-switch.is-active {
        background-color: rgba(103, 179, 74, 0.12);
        border-color: rgba(103, 179, 74, 0.55);
        color: #4d8736;
    }
    .dark .bz-switch-pill.mobile-switch.is-active {
        background-color: rgba(103, 179, 74, 0.18);
        border-color: rgba(103, 179, 74, 0.6);
        color: #B8D98A;
    }
    .bz-switch-pill.mobile-switch.is-active .bz-switch-thumb {
        background-color: #67B34A;
        color: #ffffff;
    }

    /* Open by Default Switch */
    .bz-switch-pill.open-switch.is-active {
        background-color: rgba(139, 92, 246, 0.12);
        border-color: rgba(139, 92, 246, 0.55);
        color: #7c3aed;
    }
    .dark .bz-switch-pill.open-switch.is-active {
        background-color: rgba(139, 92, 246, 0.2);
        border-color: rgba(139, 92, 246, 0.6);
        color: #c4b5fd;
    }
    .bz-switch-pill.open-switch.is-active .bz-switch-thumb {
        background-color: #8b5cf6;
        color: #ffffff;
    }

    /* Inactive State Generic */
    .bz-switch-pill.is-inactive {
        background-color: rgba(148, 163, 184, 0.1);
        border-color: rgba(148, 163, 184, 0.3);
        color: #94a3b8;
    }
    .dark .bz-switch-pill.is-inactive {
        background-color: rgba(15, 23, 42, 0.6);
        border-color: rgba(51, 65, 85, 0.6);
        color: #64748b;
    }
    .bz-switch-pill.is-inactive .bz-switch-thumb {
        background-color: #cbd5e1;
        color: #64748b;
    }
    .dark .bz-switch-pill.is-inactive .bz-switch-thumb {
        background-color: #334155;
        color: #94a3b8;
    }

    /* Master Section Card */
    .bz-customizer-card {
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.2s ease, opacity 0.25s ease;
    }
    .bz-customizer-card:hover {
        box-shadow: 0 12px 30px -8px rgba(10, 79, 120, 0.12);
    }
    .bz-customizer-card.is-dimmed {
        opacity: 0.35 !important;
        filter: grayscale(80%);
    }

    /* Pulse animation */
    @keyframes bzPulseGreen {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.3; transform: scale(1.35); }
    }
    .bz-live-dot {
        animation: bzPulseGreen 2s infinite ease-in-out;
    }

    /* Complementary Product Selectable Card */
    .bz-bundle-product-card {
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
        user-select: none;
    }
    .bz-bundle-product-card.is-selected {
        border-color: #67B34A !important;
        background-color: rgba(103, 179, 74, 0.08) !important;
        box-shadow: 0 4px 15px -3px rgba(103, 179, 74, 0.25);
    }

    /* Live Preview Simulator Window */
    .bz-preview-device {
        border-radius: 2rem;
        background: #031827;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.1);
        overflow: hidden;
        transition: all 0.3s ease;
    }
    .bz-preview-device.is-mobile-mode {
        max-width: 380px;
        margin: 0 auto;
        border-radius: 2.5rem;
        border: 8px solid #062B49;
    }
</style>
@endPushOnce

<div class="space-y-6 pb-40">
    <!-- ==========================================================
         TOP EXECUTIVE BANNER
         ========================================================== -->
    <div class="p-5 sm:p-7 md:p-8 rounded-3xl bg-gradient-to-br from-[#02131F] via-[#062B49] to-[#0A4F78] text-white shadow-2xl relative overflow-hidden border border-white/10">
        <!-- Ambient Glowing Orbs -->
        <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full bg-[#67B34A]/25 blur-3xl pointer-events-none"></div>
        <div class="absolute right-1/3 -bottom-20 w-80 h-80 rounded-full bg-[#2A8FC2]/20 blur-3xl pointer-events-none"></div>
        
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-3 min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#67B34A]/25 text-[#B8D98A] font-mono text-[11px] font-black uppercase tracking-wider border border-[#67B34A]/30 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-[#67B34A] bz-live-dot"></span>
                        {{ $isAr ? 'الخطوة 6 من 7' : 'STEP 6 OF 7' }}
                    </span>
                    <span class="px-3 py-1 rounded-full bg-white/10 text-white font-mono text-[11px] font-bold border border-white/15 backdrop-blur-md">
                        <i class="fa-solid fa-layer-group text-[#2A8FC2] mr-1.5 ml-1.5"></i>
                        {{ $isAr ? 'استوديو استجابة الشاشات والأقسام' : 'RESPONSIVE VIEWPORT STUDIO' }}
                    </span>
                    <span class="px-3 py-1 rounded-full bg-pink-500/20 text-pink-300 font-mono text-[11px] font-bold border border-pink-500/30">
                        <i class="fa-solid fa-tag mr-1 ml-1"></i>
                        {{ $isAr ? 'باقات الخصم المنسق' : 'CONTROLLED BUNDLE DISCOUNT' }}
                    </span>
                </div>

                <div>
                    <h2 class="text-xl sm:text-2xl md:text-3xl font-black tracking-tight text-white flex items-center gap-2.5">
                        <span>{{ $isAr ? 'تخصيص هيكل ومظهر صفحة تفاصيل المنتج وباقات الخصم' : 'Product Details Page, Sections & Protocol Bundle Studio' }}</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-white/80 mt-1 max-w-2xl leading-relaxed font-normal">
                        {{ $isAr 
                            ? 'تحكم هندسي شامل في تفاصيل صفحة المنتج: تخصيص الظهور حسب نوع الشاشة (كمبيوتر 🖥️ أو هاتف 📱)، تحديد حالة الطي والتوسيع، تعديل العناوين والشارات، وتكوين باقة التكامل الحيوي بخصم منسق ومحدد.' 
                            : 'Granular control over public product page sections: toggle viewport visibility (Desktop 🖥️ vs Mobile 📱), control initial accordion expansion, override bilingual clinical titles & badges, and configure Synergistic Protocol Bundles with controlled discounts.' }}
                    </p>
                </div>
            </div>

            <!-- Global Action Presets Toolbar -->
            <div class="grid grid-cols-2 sm:flex sm:flex-row items-stretch sm:items-center gap-2 shrink-0 bg-white/10 p-1.5 sm:p-2 rounded-2xl border border-white/15 backdrop-blur-md shadow-lg">
                <button type="button" onclick="customizerApplyPreset('expand_cards')" 
                        class="px-3 sm:px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-[11px] sm:text-xs font-bold transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer border border-white/15 shadow-sm active:scale-95"
                        title="{{ $isAr ? 'توسيع جميع بطاقات التعديل' : 'Expand all section editing panels' }}">
                    <i class="fa-solid fa-angles-down text-[#67B34A]"></i>
                    <span>{{ $isAr ? 'توسيع البطاقات' : 'Expand All' }}</span>
                </button>
                <button type="button" onclick="customizerApplyPreset('collapse_cards')" 
                        class="px-3 sm:px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-[11px] sm:text-xs font-bold transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer border border-white/15 shadow-sm active:scale-95"
                        title="{{ $isAr ? 'طي جميع بطاقات التعديل' : 'Collapse all section editing panels' }}">
                    <i class="fa-solid fa-angles-up text-amber-400"></i>
                    <span>{{ $isAr ? 'طي البطاقات' : 'Collapse All' }}</span>
                </button>
                <button type="button" onclick="customizerApplyPreset('enable_all')" 
                        class="px-3.5 sm:px-4 py-2 rounded-xl bg-[#67B34A] hover:bg-[#5aa13f] text-white text-[11px] sm:text-xs font-black transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer shadow-md active:scale-95">
                    <i class="fa-solid fa-check-double"></i>
                    <span>{{ $isAr ? 'تفعيل الكل' : 'Enable All' }}</span>
                </button>
                <button type="button" onclick="customizerApplyPreset('disable_all')" 
                        class="px-3.5 sm:px-4 py-2 rounded-xl bg-rose-500/25 hover:bg-rose-500/35 text-rose-200 text-[11px] sm:text-xs font-black transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer border border-rose-500/30 shadow-md active:scale-95">
                    <i class="fa-solid fa-eye-slash"></i>
                    <span>{{ $isAr ? 'إخفاء الكل' : 'Hide All' }}</span>
                </button>
                <button type="button" onclick="triggerStickyPreviewSync()" 
                        class="px-3 sm:px-3.5 py-2 rounded-xl bg-[#2A8FC2] hover:bg-[#2277a3] text-white text-[11px] sm:text-xs font-black transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer shadow-md active:scale-95">
                    <i class="fa-solid fa-rotate"></i>
                    <span>{{ $isAr ? 'تحديث المعاينة' : 'Refresh Preview' }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ==========================================================
         DEVICE PREVIEW SCOPE FILTER & STATS BAR
         ========================================================== -->
    <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-slate-800 shadow-sm flex-wrap">
        <div class="flex items-center gap-3 flex-wrap">
            <span class="text-xs font-black text-slate-500 uppercase tracking-wider flex items-center gap-1.5 ml-1 mr-1">
                <i class="fa-solid fa-sliders text-[#0A4F78] dark:text-[#2A8FC2]"></i>
                <span>{{ $isAr ? 'نطاق تصفية الأجهزة:' : 'DEVICE PREVIEW SCOPE:' }}</span>
            </span>

            <div class="inline-flex rounded-xl p-1 bg-slate-100 dark:bg-[#031827] border border-slate-200 dark:border-slate-700 shadow-inner">
                <button type="button" onclick="filterCustomizerView('all', this)" 
                        class="bz-customizer-scope-btn active px-4 py-1.5 rounded-lg text-xs font-extrabold transition-all cursor-pointer flex items-center gap-1.5">
                    <i class="fa-solid fa-globe text-[11px]"></i>
                    <span>{{ $isAr ? 'جميع الأجهزة' : 'All Devices' }}</span>
                    <span class="px-1.5 py-0.2 rounded-full bg-[#0A4F78]/10 dark:bg-white/20 text-[10px] font-mono">8</span>
                </button>
                <button type="button" onclick="filterCustomizerView('desktop', this)" 
                        class="bz-customizer-scope-btn px-4 py-1.5 rounded-lg text-xs font-extrabold text-slate-600 dark:text-slate-400 hover:text-[#0A4F78] dark:hover:text-white transition-all cursor-pointer flex items-center gap-1.5">
                    <i class="fa-solid fa-display text-[11px]"></i>
                    <span>{{ $isAr ? 'سطح المكتب' : 'Desktop' }}</span>
                </button>
                <button type="button" onclick="filterCustomizerView('mobile', this)" 
                        class="bz-customizer-scope-btn px-4 py-1.5 rounded-lg text-xs font-extrabold text-slate-600 dark:text-slate-400 hover:text-[#0A4F78] dark:hover:text-white transition-all cursor-pointer flex items-center gap-1.5">
                    <i class="fa-solid fa-mobile-screen text-[11px]"></i>
                    <span>{{ $isAr ? 'الهواتف الذكية' : 'Mobile' }}</span>
                </button>
            </div>
        </div>

        <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400 flex items-center gap-2">
            <span class="w-5 h-5 rounded-full bg-[#2A8FC2]/15 text-[#2A8FC2] flex items-center justify-center text-[10px]">
                <i class="fa-solid fa-circle-info"></i>
            </span>
            <span>{{ $isAr ? 'الحقول الفارغة ترث تلقائياً النصوص والبادجات العامة للمتجر.' : 'Empty fields automatically inherit global defaults.' }}</span>
        </div>
    </div>

    <!-- ==========================================================
         DUAL-PANE SPLIT STUDIO: SECTION CARDS (LEFT) + LIVE PREVIEW (RIGHT)
         ========================================================== -->
    <div class="grid grid-cols-1 2xl:grid-cols-12 gap-6 items-start">
        
        <!-- ======================================================
             LEFT COLUMN: SECTION ACCORDION CARDS & BUNDLE BUILDER
             ====================================================== -->
        <div class="2xl:col-span-7 space-y-4" id="customizerSectionCardsContainer">
            @foreach($sections as $sKey => $sDef)
                @php
                    $sConf = $secData[$sKey] ?? [];
                    
                    $enDesktop = array_key_exists('enabled_desktop', $sConf) ? (bool) $sConf['enabled_desktop'] : true;
                    $enMobile = array_key_exists('enabled_mobile', $sConf) ? (bool) $sConf['enabled_mobile'] : true;
                    $defOpen = array_key_exists('default_open', $sConf) ? (bool) $sConf['default_open'] : ($sDef['default_open'] ?? false);
                    $hasCustom = !empty($sConf['custom_content_enabled']);
                    $contentScreenMode = $sConf['content_screen_mode'] ?? 'unified';
                    $contentEn = $sConf['custom_content_en'] ?? '';
                    $contentAr = $sConf['custom_content_ar'] ?? '';
                    $contentMobileEn = $sConf['custom_content_mobile_en'] ?? '';
                    $contentMobileAr = $sConf['custom_content_mobile_ar'] ?? '';

                    $titleEn = $sConf['title_en'] ?? ($sKey === 'protocol_durations' ? ($sConf['heading_en'] ?? '') : '');
                    $titleAr = $sConf['title_ar'] ?? ($sKey === 'protocol_durations' ? ($sConf['heading_ar'] ?? '') : '');
                    $subtitleEn = $sConf['subtitle_en'] ?? ($sKey === 'protocol_durations' ? ($sConf['subheading_en'] ?? '') : '');
                    $subtitleAr = $sConf['subtitle_ar'] ?? ($sKey === 'protocol_durations' ? ($sConf['subheading_ar'] ?? '') : '');
                    $badgeEn = $sConf['badge_en'] ?? '';
                    $badgeAr = $sConf['badge_ar'] ?? '';
                    $hasCustomTitle = trim((string) $titleEn) !== '' || trim((string) $titleAr) !== '';
                    $cardDisplayTitle = $isAr
                        ? (trim((string) $titleAr) !== '' ? $titleAr : (trim((string) $titleEn) !== '' ? $titleEn : $sDef['name_ar']))
                        : (trim((string) $titleEn) !== '' ? $titleEn : (trim((string) $titleAr) !== '' ? $titleAr : $sDef['name_en']));
                    $cardDisplaySubtitle = $isAr
                        ? (trim((string) $subtitleAr) !== '' ? $subtitleAr : (trim((string) $subtitleEn) !== '' ? $subtitleEn : $sDef['description_ar']))
                        : (trim((string) $subtitleEn) !== '' ? $subtitleEn : (trim((string) $subtitleAr) !== '' ? $subtitleAr : $sDef['description_en']));

                    // Protocol Bundle Data for section 'related'
                    $bundleConf = ($sKey === 'related') ? ($sConf['bundle'] ?? []) : [];
                    $bundleEnabled = !empty($bundleConf['enabled']);
                    $bundleDiscType = $bundleConf['discount_type'] ?? 'percentage';
                    $bundleDiscVal = (float) ($bundleConf['discount_value'] ?? 15.0);
                    $bundleBadgeEn = $bundleConf['badge_en'] ?? 'Optimal Synergistic Protocol';
                    $bundleBadgeAr = $bundleConf['badge_ar'] ?? 'البروتوكول التكاملي الموصى به';
                    $bundleProductIds = (array) ($bundleConf['product_ids'] ?? []);

                    // Determine whether to start expanded (first 2 sections open by default)
                    $isCardDrawerOpen = in_array($sKey, ['dossier', 'sec1', 'related']);
                @endphp

                <div class="bz-customizer-card rounded-3xl bg-white dark:bg-[#031827] border border-slate-200/90 dark:border-slate-800 shadow-sm relative overflow-hidden" 
                     id="card-sec-{{ $sKey }}" data-section-key="{{ $sKey }}"
                     style="border-inline-start: 6px solid {{ $sDef['color'] }};">
                    
                    <!-- Card Header Mini-Dashboard -->
                    <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100 dark:border-slate-800/80 cursor-pointer transition-colors hover:bg-slate-50/60 dark:hover:bg-[#062B49]/40 space-y-3.5"
                         onclick="toggleSectionCardDrawer('{{ $sKey }}')">
                        
                        <!-- Primary Row: Icon, Titles, Badges, and Expand Chevron -->
                        <div class="flex items-start justify-between gap-3 sm:gap-4">
                            <!-- Icon & Title Details -->
                            <div class="flex items-start gap-3 sm:gap-4 min-w-0 flex-1">
                                <div class="w-11 h-11 sm:w-13 sm:h-13 rounded-2xl flex items-center justify-center text-lg sm:text-xl shrink-0 shadow-md border-2 transition-transform duration-300" 
                                     style="background-color: {{ $sDef['color_light'] }}; border-color: {{ $sDef['color_border'] }}; color: {{ $sDef['color'] }};">
                                    <i class="fa-solid {{ $sDef['icon'] }}"></i>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <!-- Badges Line -->
                                    <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap mb-1.5">
                                        <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-black uppercase tracking-wider shadow-xs" 
                                              style="background-color: {{ $sDef['color_light'] }}; color: {{ $sDef['color'] }}; border: 1.5px solid {{ $sDef['color_border'] }};">
                                            {{ $sDef['tag'] }}
                                        </span>
                                        <span class="text-[10px] font-mono text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md font-extrabold border border-slate-200 dark:border-slate-700">
                                            #{{ $sDef['num'] }}
                                        </span>
                                        <span class="text-[10px] font-mono text-[#0A4F78] dark:text-[#2A8FC2] bg-[#0A4F78]/10 dark:bg-[#2A8FC2]/20 px-2 py-0.5 rounded-md font-black border border-[#0A4F78]/20">
                                            {{ $sKey }}
                                        </span>

                                        <span id="card-custom-title-pill-{{ $sKey }}"
                                              class="{{ $hasCustomTitle ? 'inline-flex' : 'hidden' }} items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 text-[10px] font-black tracking-wide">
                                            <i class="fa-solid fa-pen-nib text-[8px]"></i>
                                            <span>{{ $isAr ? 'عنوان مخصص' : 'Custom Title' }}</span>
                                        </span>

                                        @if($sKey === 'related' && $bundleEnabled)
                                            <span class="px-2.5 py-0.5 rounded-full bg-pink-500/15 text-pink-600 dark:text-pink-400 border border-pink-500/30 text-[10px] font-black tracking-wide flex items-center gap-1">
                                                <i class="fa-solid fa-sparkles text-[8px]"></i>
                                                {{ $isAr ? 'الباقة مفعلة' : 'Bundle Active' }}
                                            </span>
                                        @endif
                                    </div>

                                    <!-- Section Title (Live-Synced Custom Title or System Default) -->
                                    <h3 id="card-title-{{ $sKey }}"
                                        data-default-en="{{ $sDef['name_en'] }}"
                                        data-default-ar="{{ $sDef['name_ar'] }}"
                                        class="text-base sm:text-lg font-black text-[#031827] dark:text-[#F6F5EF] tracking-tight leading-snug break-words">
                                        {{ $cardDisplayTitle }}
                                    </h3>
                                    <div id="card-default-title-hint-{{ $sKey }}"
                                         class="{{ $hasCustomTitle ? 'block' : 'hidden' }} text-[10px] font-mono text-slate-400 dark:text-slate-500 mt-0.5">
                                        {{ $isAr ? 'القسم الافتراضي: ' . $sDef['name_ar'] : 'Default slot: ' . $sDef['name_en'] }}
                                    </div>
                                    <p id="card-subtitle-{{ $sKey }}"
                                       data-default-en="{{ $sDef['description_en'] }}"
                                       data-default-ar="{{ $sDef['description_ar'] }}"
                                       class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed hidden sm:block font-medium">
                                        {{ $cardDisplaySubtitle }}
                                    </p>
                                </div>
                            </div>

                            <!-- Expand / Collapse Drawer Chevron Button -->
                            <button type="button" 
                                    class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center transition-all cursor-pointer shrink-0 mt-0.5"
                                    onclick="event.stopPropagation(); toggleSectionCardDrawer('{{ $sKey }}')">
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300 {{ $isCardDrawerOpen ? 'rotate-180' : '' }}" 
                                   id="chevron-icon-{{ $sKey }}"></i>
                            </button>
                        </div>

                        <!-- Secondary Action Dock: Status Badge & Interactive Viewport Switches -->
                        <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5" 
                             onclick="event.stopPropagation()">
                            
                            <!-- Status Chip (Left) & Master Quick-Toggle -->
                            <div class="flex items-center gap-2 flex-wrap">
                                <input type="hidden" name="section_settings[{{ $sKey }}][present]" value="1">
                                <span class="bz-status-chip text-[10px] font-mono font-bold px-2.5 py-1 rounded-full {{ ($enDesktop && $enMobile) ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20' : (($enDesktop || $enMobile) ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20') }}"
                                      id="status-chip-{{ $sKey }}">
                                    @if($enDesktop && $enMobile)
                                        <i class="fa-solid fa-check text-[9px] mr-1 ml-1"></i> {{ $isAr ? 'مفعل على جميع الشاشات' : 'All Viewports' }}
                                    @elseif($enDesktop)
                                        <i class="fa-solid fa-display text-[9px] mr-1 ml-1"></i> {{ $isAr ? 'كمبيوتر فقط' : 'Desktop Only' }}
                                    @elseif($enMobile)
                                        <i class="fa-solid fa-mobile-screen text-[9px] mr-1 ml-1"></i> {{ $isAr ? 'موبايل فقط' : 'Mobile Only' }}
                                    @else
                                        <i class="fa-solid fa-eye-slash text-[9px] mr-1 ml-1"></i> {{ $isAr ? 'معطل بالكامل' : 'Hidden Everywhere' }}
                                    @endif
                                </span>

                                <button type="button" 
                                        onclick="event.stopPropagation(); toggleSectionMasterVisibility('{{ $sKey }}')"
                                        class="bz-master-toggle-btn px-2.5 py-1 rounded-full text-[10px] font-bold transition-all flex items-center gap-1.5 border shadow-xs cursor-pointer {{ ($enDesktop || $enMobile) ? 'bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 border-slate-200 hover:border-rose-300 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-rose-950/40 dark:hover:text-rose-400' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20' }}"
                                        id="master-toggle-btn-{{ $sKey }}"
                                        title="{{ $isAr ? 'إخفاء أو إظهار هذا القسم بنقرة واحدة' : 'Quick toggle section on/off everywhere' }}">
                                    <i class="fa-solid {{ ($enDesktop || $enMobile) ? 'fa-eye-slash text-slate-400 hover:text-rose-500' : 'fa-eye text-emerald-500' }}" id="master-toggle-icon-{{ $sKey }}"></i>
                                    <span id="master-toggle-text-{{ $sKey }}">{{ ($enDesktop || $enMobile) ? ($isAr ? 'إخفاء' : 'Hide') : ($isAr ? 'إظهار' : 'Show') }}</span>
                                </button>
                            </div>

                            <!-- Interactive Switches (Right) -->
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                                <!-- Desktop Visibility Toggle Switch -->
                                <label class="bz-switch-pill desktop-switch {{ $enDesktop ? 'is-active' : 'is-inactive' }}" 
                                       id="pill-desktop-{{ $sKey }}"
                                       title="{{ $isAr ? 'تفعيل أو إخفاء القسم على شاشات الكمبيوتر' : 'Toggle visibility on Desktop viewports' }}">
                                    <input type="hidden" name="section_settings[{{ $sKey }}][enabled_desktop]" value="0">
                                    <input type="checkbox" name="section_settings[{{ $sKey }}][enabled_desktop]" value="1" 
                                           class="customizer-desktop-toggle sr-only" 
                                           id="input-desktop-{{ $sKey }}"
                                           onchange="handleSwitchChange(this, 'desktop', '{{ $sKey }}')"
                                           {{ $enDesktop ? 'checked' : '' }}>
                                    <span class="bz-switch-thumb">
                                        <i class="fa-solid {{ $enDesktop ? 'fa-check' : 'fa-xmark' }}"></i>
                                    </span>
                                    <i class="fa-solid fa-display text-xs"></i>
                                    <span class="switch-label">{{ $isAr ? 'كمبيوتر' : 'Desktop' }}</span>
                                </label>

                                <!-- Mobile Visibility Toggle Switch -->
                                <label class="bz-switch-pill mobile-switch {{ $enMobile ? 'is-active' : 'is-inactive' }}" 
                                       id="pill-mobile-{{ $sKey }}"
                                       title="{{ $isAr ? 'تفعيل أو إخفاء القسم على شاشات الهواتف' : 'Toggle visibility on Mobile viewports' }}">
                                    <input type="hidden" name="section_settings[{{ $sKey }}][enabled_mobile]" value="0">
                                    <input type="checkbox" name="section_settings[{{ $sKey }}][enabled_mobile]" value="1" 
                                           class="customizer-mobile-toggle sr-only" 
                                           id="input-mobile-{{ $sKey }}"
                                           onchange="handleSwitchChange(this, 'mobile', '{{ $sKey }}')"
                                           {{ $enMobile ? 'checked' : '' }}>
                                    <span class="bz-switch-thumb">
                                        <i class="fa-solid {{ $enMobile ? 'fa-check' : 'fa-xmark' }}"></i>
                                    </span>
                                    <i class="fa-solid fa-mobile-screen text-xs"></i>
                                    <span class="switch-label">{{ $isAr ? 'موبايل' : 'Mobile' }}</span>
                                </label>

                                @if($sDef['has_open_state'])
                                    <!-- Default Open State Toggle Switch -->
                                    <label class="bz-switch-pill open-switch {{ $defOpen ? 'is-active' : 'is-inactive' }}" 
                                           id="pill-open-{{ $sKey }}"
                                           title="{{ $isAr ? 'فتح الأكورديون تلقائياً عند تحميل الصفحة' : 'Open accordion panel automatically upon page load' }}">
                                        <input type="hidden" name="section_settings[{{ $sKey }}][default_open]" value="0">
                                        <input type="checkbox" name="section_settings[{{ $sKey }}][default_open]" value="1" 
                                               class="customizer-open-toggle sr-only" 
                                               id="input-open-{{ $sKey }}"
                                               onchange="handleSwitchChange(this, 'open', '{{ $sKey }}')"
                                               {{ $defOpen ? 'checked' : '' }}>
                                        <span class="bz-switch-thumb">
                                            <i class="fa-solid {{ $defOpen ? 'fa-bolt' : 'fa-folder-closed' }}"></i>
                                        </span>
                                        <i class="fa-solid fa-folder-open text-xs"></i>
                                        <span class="switch-label">{{ $isAr ? 'مفتوح تلقائياً' : 'Open by Default' }}</span>
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Card Body Drawer -->
                    <div class="{{ $isCardDrawerOpen ? 'block' : 'hidden' }} p-5 sm:p-6 bg-slate-50/50 dark:bg-[#02131F]/50 border-t border-slate-100 dark:border-slate-800/80 space-y-5"
                         id="drawer-body-{{ $sKey }}">

                        @if(!empty($sDef['default_title_en']) || !empty($sDef['default_title_ar']))
                            <!-- Section Title Overrides: High-Contrast Executive Clinical Title Studio -->
                            <div class="space-y-3.5">
                                <div class="flex items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-800 pb-2.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-3 h-3 rounded-full bg-[#0A4F78] dark:bg-[#2A8FC2] shadow-xs"></span>
                                        <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white uppercase tracking-wider">
                                            {{ $isAr ? 'تخصيص عناوين القسم السريرية (Section Title Overrides)' : 'Section Clinical Titles (Bilingual Overrides)' }}
                                        </h4>
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                        {{ $isAr ? 'يتحكم بالعنوان الظاهر في رأس الأكورديون بالمتجر' : 'Controls storefront public section heading' }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <!-- Title EN -->
                                    <div class="space-y-3 bg-white dark:bg-[#031827] p-5 rounded-2xl border-2 border-slate-200 dark:border-slate-700/80 shadow-md hover:border-[#0A4F78]/50 transition-all">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#0A4F78]/10 dark:bg-[#2A8FC2]/20 text-[11px] font-mono text-[#0A4F78] dark:text-[#2A8FC2] font-black border border-[#0A4F78]/20">
                                                    🇬🇧 EN
                                                </span>
                                                <label class="block text-xs font-black text-slate-900 dark:text-white">
                                                    {{ $isAr ? 'عنوان القسم بالإنجليزية:' : 'English Section Title:' }}
                                                </label>
                                            </div>

                                            <button type="button" onclick="resetFieldToDefault('title_en', '{{ $sKey }}', '{{ addslashes($sDef['default_title_en']) }}')" 
                                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:text-[#0A4F78] dark:hover:text-[#2A8FC2] transition-all cursor-pointer flex items-center gap-1.5 border border-slate-200 dark:border-slate-700"
                                                    title="{{ $isAr ? 'استعادة النص الافتراضي' : 'Reset to default title' }}">
                                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                                <span>{{ $isAr ? 'استعادة الافتراضي' : 'Reset' }}</span>
                                            </button>
                                        </div>

                                        <div class="relative">
                                            <input type="text" name="section_settings[{{ $sKey }}][title_en]" 
                                                   id="input-title-en-{{ $sKey }}"
                                                   value="{{ $titleEn }}" 
                                                   placeholder="{{ $sDef['default_title_en'] }}" 
                                                   oninput="syncPreviewTitle('{{ $sKey }}', this.value, 'en')"
                                                   class="w-full px-4 py-3 text-sm font-bold text-slate-900 dark:text-white bg-slate-50/80 hover:bg-white focus:bg-white dark:bg-[#062B49] rounded-xl border-2 border-slate-300 dark:border-slate-600 focus:border-[#0A4F78] dark:focus:border-[#2A8FC2] focus:ring-4 focus:ring-[#0A4F78]/15 transition-all outline-none placeholder:text-slate-400 dark:placeholder:text-slate-500 shadow-inner">
                                        </div>

                                        <!-- Default Reference Box with high contrast -->
                                        <div class="p-2.5 rounded-xl bg-slate-100/90 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 flex items-start gap-2 text-xs">
                                            <span class="w-5 h-5 rounded-full bg-[#0A4F78]/15 dark:bg-[#2A8FC2]/20 text-[#0A4F78] dark:text-[#2A8FC2] flex items-center justify-center shrink-0 text-[10px] mt-0.5">
                                                <i class="fa-solid fa-font"></i>
                                            </span>
                                            <div class="min-w-0 flex-1 leading-snug">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-0.5">
                                                    {{ $isAr ? 'القيمة الافتراضية المعتمدة بالمتجر:' : 'Storefront Default Title:' }}
                                                </span>
                                                <span class="font-bold text-slate-900 dark:text-slate-100 select-all break-words">
                                                    {{ $sDef['default_title_en'] }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Title AR -->
                                    <div class="space-y-3 bg-white dark:bg-[#031827] p-5 rounded-2xl border-2 border-slate-200 dark:border-slate-700/80 shadow-md hover:border-[#67B34A]/50 transition-all">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#67B34A]/15 text-[11px] font-mono text-[#67B34A] font-black border border-[#67B34A]/25">
                                                    🇸🇦 AR
                                                </span>
                                                <label class="block text-xs font-black text-slate-900 dark:text-white">
                                                    {{ $isAr ? 'عنوان القسم بالعربية:' : 'Arabic Section Title:' }}
                                                </label>
                                            </div>

                                            <button type="button" onclick="resetFieldToDefault('title_ar', '{{ $sKey }}', '{{ addslashes($sDef['default_title_ar']) }}')" 
                                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:text-[#67B34A] transition-all cursor-pointer flex items-center gap-1.5 border border-slate-200 dark:border-slate-700"
                                                    title="{{ $isAr ? 'استعادة النص الافتراضي' : 'Reset to default title' }}">
                                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                                <span>{{ $isAr ? 'استعادة الافتراضي' : 'Reset' }}</span>
                                            </button>
                                        </div>

                                        <div class="relative">
                                            <input type="text" name="section_settings[{{ $sKey }}][title_ar]" 
                                                   id="input-title-ar-{{ $sKey }}"
                                                   value="{{ $titleAr }}" 
                                                   placeholder="{{ $sDef['default_title_ar'] }}" 
                                                   dir="rtl" 
                                                   oninput="syncPreviewTitle('{{ $sKey }}', this.value, 'ar')"
                                                   class="w-full px-4 py-3 text-sm font-bold text-slate-900 dark:text-white bg-slate-50/80 hover:bg-white focus:bg-white dark:bg-[#062B49] rounded-xl border-2 border-slate-300 dark:border-slate-600 focus:border-[#67B34A] focus:ring-4 focus:ring-[#67B34A]/15 transition-all outline-none placeholder:text-slate-400 dark:placeholder:text-slate-500 font-tajawal shadow-inner">
                                        </div>

                                        <!-- Default Reference Box with high contrast -->
                                        <div class="p-2.5 rounded-xl bg-slate-100/90 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 flex items-start gap-2 text-xs" dir="rtl">
                                            <span class="w-5 h-5 rounded-full bg-[#67B34A]/15 text-[#67B34A] flex items-center justify-center shrink-0 text-[10px] mt-0.5">
                                                <i class="fa-solid fa-font"></i>
                                            </span>
                                            <div class="min-w-0 flex-1 leading-snug">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-0.5">
                                                    {{ $isAr ? 'القيمة الافتراضية المعتمدة بالمتجر:' : 'Storefront Default Title:' }}
                                                </span>
                                                <span class="font-bold text-slate-900 dark:text-slate-100 select-all break-words font-tajawal">
                                                    {{ $sDef['default_title_ar'] }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if(!empty($sDef['default_badge_en']) || !empty($sDef['default_badge_ar']))
                            <!-- Eyebrow Badges: High Contrast Design -->
                            <div class="space-y-3 pt-2 border-t border-slate-200/80 dark:border-slate-800">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                                    <h5 class="text-xs font-black text-slate-800 dark:text-slate-200 uppercase tracking-wider">
                                        {{ $isAr ? 'الشارات التعريفية العلوية (Eyebrow Badges)' : 'Eyebrow Badges (Micro-Tags)' }}
                                    </h5>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <!-- Badge EN -->
                                    <div class="space-y-2 bg-white dark:bg-[#031827] p-4 rounded-2xl border-2 border-slate-200 dark:border-slate-700/80 shadow-sm">
                                        <div class="flex items-center justify-between">
                                            <label class="block text-xs font-black text-slate-800 dark:text-slate-200">
                                                <span class="inline-block px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono text-[#0A4F78] dark:text-[#2A8FC2] mr-1.5 ml-1.5 font-bold">EN BADGE</span>
                                                {{ $isAr ? 'الشارة العلوية (الإنجليزية):' : 'Eyebrow Badge (English):' }}
                                            </label>
                                            <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400">
                                                {{ $isAr ? 'افتراضي: ' : 'Default: ' }}<span class="font-bold text-slate-800 dark:text-slate-200">{{ $sDef['default_badge_en'] }}</span>
                                            </span>
                                        </div>
                                        <input type="text" name="section_settings[{{ $sKey }}][badge_en]" 
                                               value="{{ $badgeEn }}" 
                                               placeholder="{{ $sDef['default_badge_en'] }}" 
                                               class="w-full px-4 py-2.5 text-xs font-mono font-bold uppercase tracking-wider rounded-xl border-2 border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white focus:border-[#0A4F78] focus:ring-4 focus:ring-[#0A4F78]/15 transition-all outline-none shadow-inner">
                                    </div>

                                    <!-- Badge AR -->
                                    <div class="space-y-2 bg-white dark:bg-[#031827] p-4 rounded-2xl border-2 border-slate-200 dark:border-slate-700/80 shadow-sm">
                                        <div class="flex items-center justify-between">
                                            <label class="block text-xs font-black text-slate-800 dark:text-slate-200">
                                                <span class="inline-block px-2 py-0.5 rounded bg-[#67B34A]/10 text-[10px] font-mono text-[#67B34A] mr-1.5 ml-1.5 font-bold">AR BADGE</span>
                                                {{ $isAr ? 'الشارة العلوية (العربية):' : 'Eyebrow Badge (Arabic):' }}
                                            </label>
                                            <span class="text-[10px] font-tajawal text-slate-500 dark:text-slate-400">
                                                {{ $isAr ? 'افتراضي: ' : 'Default: ' }}<span class="font-bold text-slate-800 dark:text-slate-200">{{ $sDef['default_badge_ar'] }}</span>
                                            </span>
                                        </div>
                                        <input type="text" name="section_settings[{{ $sKey }}][badge_ar]" 
                                               value="{{ $badgeAr }}" 
                                               placeholder="{{ $sDef['default_badge_ar'] }}" 
                                               dir="rtl" 
                                               class="w-full px-4 py-2.5 text-xs font-tajawal font-bold rounded-xl border-2 border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white focus:border-[#67B34A] focus:ring-4 focus:ring-[#67B34A]/15 transition-all outline-none shadow-inner">
                                    </div>
                                </div>

                                <!-- Subtitle & Section Tag Overrides (EN / AR) -->
                                @php
                                    $secRawConf = $secData[$sKey] ?? [];
                                @endphp
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">
                                            {{ $isAr ? 'العنوان الفرعي للقسم (EN):' : 'Section Subtitle (EN):' }}
                                        </label>
                                        <input type="text" name="section_settings[{{ $sKey }}][subtitle_en]"
                                               value="{{ $secRawConf['subtitle_en'] ?? '' }}"
                                               placeholder="Optional section subtitle..."
                                               class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">
                                            {{ $isAr ? 'العنوان الفرعي للقسم (AR):' : 'Section Subtitle (AR):' }}
                                        </label>
                                        <input type="text" name="section_settings[{{ $sKey }}][subtitle_ar]"
                                               value="{{ $secRawConf['subtitle_ar'] ?? '' }}"
                                               dir="rtl"
                                               placeholder="عنوان فرعي اختياري للقسم..."
                                               class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
                                    </div>
                                    @if(in_array($sKey, ['sec1','sec2','sec3','sec4','sec5','sec6'], true))
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Section Tag (EN):</label>
                                            <input type="text" name="section_settings[{{ $sKey }}][section_tag_en]" value="{{ $secRawConf['section_tag_en'] ?? '' }}" placeholder="SECTION {{ $sDef['num'] }}" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-mono">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">وسم القسم (AR):</label>
                                            <input type="text" name="section_settings[{{ $sKey }}][section_tag_ar]" value="{{ $secRawConf['section_tag_ar'] ?? '' }}" dir="rtl" placeholder="القسم {{ $sDef['num'] }}" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
                                        </div>
                                    @endif
                                    @if($sKey === 'dossier')
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Expand All Button (EN):</label>
                                            <input type="text" name="section_settings[dossier][expand_all_en]" value="{{ $secRawConf['expand_all_en'] ?? '' }}" placeholder="Expand All" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">زر توسيع الكل (AR):</label>
                                            <input type="text" name="section_settings[dossier][expand_all_ar]" value="{{ $secRawConf['expand_all_ar'] ?? '' }}" dir="rtl" placeholder="توسيع الكل" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Collapse All Button (EN):</label>
                                            <input type="text" name="section_settings[dossier][collapse_all_en]" value="{{ $secRawConf['collapse_all_en'] ?? '' }}" placeholder="Collapse All" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">زر طي الكل (AR):</label>
                                            <input type="text" name="section_settings[dossier][collapse_all_ar]" value="{{ $secRawConf['collapse_all_ar'] ?? '' }}" dir="rtl" placeholder="طي الكل" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
                                        </div>
                                    @endif
                                </div>

                                @if(!empty($sDef['has_custom_content']))
                                    @php
                                        $ccEnabled = !empty($secRawConf['custom_content_enabled']);
                                    @endphp
                                    <div class="mt-3 p-4 rounded-2xl bg-white dark:bg-[#031827] border border-slate-200 dark:border-slate-700 space-y-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-black text-slate-800 dark:text-slate-200">
                                                <i class="fa-solid fa-code text-sky-500 mr-1"></i>
                                                {{ $isAr ? 'محتوى نصي مخصص بديل للقسم (Custom Rich Content Override)' : 'Bespoke Custom Rich Content Override' }}
                                            </span>
                                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                                                <input type="hidden" name="section_settings[{{ $sKey }}][custom_content_enabled]" value="0">
                                                <input type="checkbox" name="section_settings[{{ $sKey }}][custom_content_enabled]" value="1" {{ $ccEnabled ? 'checked' : '' }} class="w-4 h-4 rounded text-sky-600">
                                                <span>{{ $isAr ? 'تفعيل المحتوى البديل' : 'Enable Override' }}</span>
                                            </label>
                                        </div>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            <textarea name="section_settings[{{ $sKey }}][custom_content_en]" rows="2" placeholder="Custom HTML/Text content (EN)..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white">{{ $secRawConf['custom_content_en'] ?? '' }}</textarea>
                                            <textarea name="section_settings[{{ $sKey }}][custom_content_ar]" rows="2" dir="rtl" placeholder="محتوى نصي مخصص (AR)..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">{{ $secRawConf['custom_content_ar'] ?? '' }}</textarea>
                                            <textarea name="section_settings[{{ $sKey }}][custom_content_mobile_en]" rows="2" placeholder="Optional Mobile-only Content (EN)..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white">{{ $secRawConf['custom_content_mobile_en'] ?? '' }}</textarea>
                                            <textarea name="section_settings[{{ $sKey }}][custom_content_mobile_ar]" rows="2" dir="rtl" placeholder="محتوى مخصص للموبايل فقط اختياري (AR)..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">{{ $secRawConf['custom_content_mobile_ar'] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Specialized Section Studios --}}
                        @if($sKey === 'hero_overlays')
                            @include('admin.products.partials.customizer.hero_overlays')
                        @elseif($sKey === 'protocol_durations')
                            @include('admin.products.partials.customizer.protocol_durations')
                        @elseif($sKey === 'buy_box')
                            @include('admin.products.partials.customizer.buy_box')
                        @elseif($sKey === 'sec1')
                            @include('admin.products.partials.customizer.sec1_ingredients')
                        @elseif($sKey === 'sec2')
                            @include('admin.products.partials.customizer.sec2_biomarkers')
                        @elseif($sKey === 'sec3')
                            @include('admin.products.partials.customizer.sec3_protocol')
                        @elseif($sKey === 'sec4')
                            @include('admin.products.partials.customizer.sec4_mechanism')
                        @elseif($sKey === 'sec5')
                            @include('admin.products.partials.customizer.sec5_warnings')
                        @elseif($sKey === 'sec6')
                            @include('admin.products.partials.customizer.sec6_certifications')
                        @elseif($sKey === 'footer')
                            @include('admin.products.partials.customizer.footer')
                        @endif

                        <!-- ==========================================================
                             SPECIAL SECTION 08: SYNERGISTIC PROTOCOL BUNDLE BUILDER
                             ========================================================== -->
                        @if($sKey === 'related')
                            <div class="mt-6 pt-5 border-t border-slate-200/80 dark:border-slate-800">
                                <div class="p-6 rounded-2xl bg-gradient-to-br from-white via-slate-50 to-pink-50/30 dark:from-[#062B49] dark:via-[#031827] dark:to-pink-950/20 border-2 border-pink-500/25 shadow-md space-y-6">
                                    
                                    <!-- Bundle Master Header & Switch -->
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2.5 py-0.5 rounded-full bg-pink-500 text-white font-mono text-[10px] font-black uppercase tracking-wider">
                                                    {{ $isAr ? 'باقة الخصم التكاملي' : 'CONTROLLED DISCOUNT BUNDLE' }}
                                                </span>
                                                <span class="text-xs text-pink-600 dark:text-pink-400 font-bold">
                                                    {{ $isAr ? 'تحويل المنتجات التكميلية إلى بروتوكول بخصم تلقائي' : 'Combine with Complementary Formulations' }}
                                                </span>
                                            </div>
                                            <h4 class="text-base font-black text-slate-900 dark:text-white">
                                                {{ $isAr ? 'بناء باقة التكامل الحيوي الذكية (Synergistic Protocol Bundle)' : 'Synergistic Protocol Bundle & Multi-Product Discount' }}
                                            </h4>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-xl">
                                                {{ $isAr 
                                                    ? 'عند تفعيل هذه الميزة، تظهر باقة متكاملة في صفحة المنتج تتيح للعميل إضافة المنتجات التكميلية المحددة بضغطة زر واحدة مع خصم مخصص يتم حسابه تلقائياً في السلة.'
                                                    : 'When enabled, customers can add complementary formulations together as an optimal protocol with a single click, receiving an automated controlled discount in cart.' }}
                                            </p>
                                        </div>

                                        <!-- Master Bundle Toggle -->
                                        <label class="bz-switch-pill {{ $bundleEnabled ? 'is-active' : 'is-inactive' }} shrink-0" 
                                               id="pill-bundle-master"
                                               style="{{ $bundleEnabled ? 'background-color: rgba(236, 72, 153, 0.15); border-color: rgba(236, 72, 153, 0.6); color: #ec4899;' : '' }}">
                                            <input type="hidden" name="section_settings[related][bundle][enabled]" value="0">
                                            <input type="checkbox" name="section_settings[related][bundle][enabled]" value="1" 
                                                   id="input-bundle-master"
                                                   class="sr-only"
                                                   onchange="toggleBundleConfiguration(this)"
                                                   {{ $bundleEnabled ? 'checked' : '' }}>
                                            <span class="bz-switch-thumb" style="{{ $bundleEnabled ? 'background-color: #ec4899; color: #fff;' : '' }}">
                                                <i class="fa-solid {{ $bundleEnabled ? 'fa-check' : 'fa-xmark' }}"></i>
                                            </span>
                                            <i class="fa-solid fa-gift text-xs"></i>
                                            <span class="switch-label">{{ $isAr ? 'تفعيل باقة الخصم' : 'Enable Protocol Bundle' }}</span>
                                        </label>
                                    </div>

                                    <!-- Bundle Configuration Drawer -->
                                    <div id="bundleConfigDrawer" class="{{ $bundleEnabled ? 'block' : 'hidden' }} space-y-6 pt-4 border-t border-pink-500/15">
                                        
                                        <!-- Discount Type & Value Row -->
                                        <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-end">
                                            
                                            <!-- Discount Type (Percentage vs Fixed) -->
                                            <div class="md:col-span-5 space-y-2">
                                                <label class="block text-xs font-black text-slate-700 dark:text-slate-300">
                                                    <i class="fa-solid fa-percent text-pink-500 mr-1 ml-1"></i>
                                                    {{ $isAr ? 'نوع الخصم المطبق على الباقة:' : 'Bundle Discount Type:' }}
                                                </label>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <label class="flex items-center justify-center gap-2 p-2.5 rounded-xl border cursor-pointer font-bold text-xs transition-all {{ $bundleDiscType === 'percentage' ? 'bg-pink-500 text-white border-pink-600 shadow-md' : 'bg-white dark:bg-[#031827] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' }}"
                                                           id="btnDiscTypePercentage">
                                                        <input type="radio" name="section_settings[related][bundle][discount_type]" value="percentage" 
                                                               {{ $bundleDiscType === 'percentage' ? 'checked' : '' }} 
                                                               onchange="setBundleDiscountType('percentage')" 
                                                               class="sr-only">
                                                        <i class="fa-solid fa-percent"></i>
                                                        <span>{{ $isAr ? 'نسبة مئوية (%)' : 'Percentage (%)' }}</span>
                                                    </label>
                                                    <label class="flex items-center justify-center gap-2 p-2.5 rounded-xl border cursor-pointer font-bold text-xs transition-all {{ $bundleDiscType === 'fixed' ? 'bg-pink-500 text-white border-pink-600 shadow-md' : 'bg-white dark:bg-[#031827] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' }}"
                                                           id="btnDiscTypeFixed">
                                                        <input type="radio" name="section_settings[related][bundle][discount_type]" value="fixed" 
                                                               {{ $bundleDiscType === 'fixed' ? 'checked' : '' }} 
                                                               onchange="setBundleDiscountType('fixed')" 
                                                               class="sr-only">
                                                        <i class="fa-solid fa-coins"></i>
                                                        <span>{{ $isAr ? 'مبلغ ثابت (' . currency_symbol() . ')' : 'Fixed (' . currency_code() . ')' }}</span>
                                                    </label>
                                                </div>
                                            </div>

                                            <!-- Discount Value & Quick Presets -->
                                            <div class="md:col-span-7 space-y-2">
                                                <div class="flex items-center justify-between">
                                                    <label class="block text-xs font-black text-slate-700 dark:text-slate-300">
                                                        {{ $isAr ? 'قيمة الخصم:' : 'Discount Value:' }}
                                                    </label>
                                                    <div class="flex items-center gap-1">
                                                        <span class="text-[10px] text-slate-400 font-mono">{{ $isAr ? 'خيارات سريعة:' : 'Presets:' }}</span>
                                                        <button type="button" onclick="setDiscountPreset(10)" class="px-2 py-0.5 rounded bg-pink-100 dark:bg-pink-950/40 text-pink-700 dark:text-pink-300 text-[10px] font-mono font-bold hover:bg-pink-200 transition-colors">10%</button>
                                                        <button type="button" onclick="setDiscountPreset(15)" class="px-2 py-0.5 rounded bg-pink-100 dark:bg-pink-950/40 text-pink-700 dark:text-pink-300 text-[10px] font-mono font-bold hover:bg-pink-200 transition-colors">15%</button>
                                                        <button type="button" onclick="setDiscountPreset(20)" class="px-2 py-0.5 rounded bg-pink-100 dark:bg-pink-950/40 text-pink-700 dark:text-pink-300 text-[10px] font-mono font-bold hover:bg-pink-200 transition-colors">20%</button>
                                                    </div>
                                                </div>
                                                <div class="relative">
                                                    <input type="number" step="0.5" min="0" 
                                                           name="section_settings[related][bundle][discount_value]" 
                                                           id="inputBundleDiscountValue"
                                                           value="{{ $bundleDiscVal }}" 
                                                           oninput="recalculateBundleHUD()"
                                                           class="w-full px-4 py-2.5 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white focus:ring-2 focus:ring-pink-500/20 focus:border-pink-500">
                                                    <span class="absolute inset-y-0 end-4 flex items-center text-xs font-black text-pink-600 dark:text-pink-400 font-mono" id="bundleDiscountUnitLabel">
                                                        {{ $bundleDiscType === 'percentage' ? '%' : currency_symbol() }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Promotional Badges & Editable Bundle/Related Labels (EN & AR) -->
                                        @php
                                            $relRaw = $secData['related'] ?? [];
                                            $bRawEdit = $relRaw['bundle'] ?? [];
                                        @endphp
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div class="space-y-1.5">
                                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                                    <span class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-[10px] font-mono font-bold">EN</span>
                                                    {{ $isAr ? 'شارة العرض الترويجي (الإنجليزية):' : 'Promotional Bundle Badge (EN):' }}
                                                </label>
                                                <input type="text" name="section_settings[related][bundle][badge_en]" 
                                                       id="inputBundleBadgeEn"
                                                       value="{{ $bRawEdit['badge_en'] ?? '' }}" 
                                                       placeholder="Optimal Synergistic Protocol"
                                                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-mono">
                                            </div>
                                            <div class="space-y-1.5">
                                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                                    <span class="px-1.5 py-0.5 rounded bg-pink-100 text-pink-700 text-[10px] font-mono font-bold">AR</span>
                                                    {{ $isAr ? 'شارة العرض الترويجي (العربية):' : 'Promotional Bundle Badge (AR):' }}
                                                </label>
                                                <input type="text" name="section_settings[related][bundle][badge_ar]" 
                                                       id="inputBundleBadgeAr"
                                                       value="{{ $bRawEdit['badge_ar'] ?? '' }}" 
                                                       dir="rtl"
                                                       placeholder="البروتوكول التكاملي الموصى به"
                                                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal">
                                            </div>
                                            <input type="text" name="section_settings[related][bundle][synergy_pill_en]" value="{{ $bRawEdit['synergy_pill_en'] ?? '' }}" placeholder="Synergy Pill (EN): Clinically Validated Synergy" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white">
                                            <input type="text" name="section_settings[related][bundle][synergy_pill_ar]" value="{{ $bRawEdit['synergy_pill_ar'] ?? '' }}" dir="rtl" placeholder="شارة التكامل (AR): تكامل حيوي موثق سريرياً" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal">
                                            <input type="text" name="section_settings[related][bundle][title_en]" value="{{ $bRawEdit['title_en'] ?? '' }}" placeholder="Bundle Title (EN): Recommended Synergistic Protocol Bundle" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-bold">
                                            <input type="text" name="section_settings[related][bundle][title_ar]" value="{{ $bRawEdit['title_ar'] ?? '' }}" dir="rtl" placeholder="عنوان الباقة (AR): بروتوكول التكامل الحيوي الموصى به" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                                            <input type="text" name="section_settings[related][bundle][subtitle_en]" value="{{ $bRawEdit['subtitle_en'] ?? '' }}" placeholder="Bundle Subtitle (EN)..." class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white">
                                            <input type="text" name="section_settings[related][bundle][subtitle_ar]" value="{{ $bRawEdit['subtitle_ar'] ?? '' }}" dir="rtl" placeholder="وصف الباقة (AR)..." class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal">
                                            <input type="text" name="section_settings[related][bundle][cta_text_en]" value="{{ $bRawEdit['cta_text_en'] ?? '' }}" placeholder="Bundle CTA Button (EN): Add Complete Protocol to Cart" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white">
                                            <input type="text" name="section_settings[related][bundle][cta_text_ar]" value="{{ $bRawEdit['cta_text_ar'] ?? '' }}" dir="rtl" placeholder="نص زر الباقة (AR): إضافة البروتوكول التكاملي بالكامل للسلة" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal">
                                            <input type="text" name="section_settings[related][bundle][cta_subtext_en]" value="{{ $bRawEdit['cta_subtext_en'] ?? '' }}" placeholder="Bundle Subtext (EN): Controlled discount applied instantly" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white">
                                            <input type="text" name="section_settings[related][bundle][cta_subtext_ar]" value="{{ $bRawEdit['cta_subtext_ar'] ?? '' }}" dir="rtl" placeholder="نص التطمين (AR): تطبق نسبة الخصم تلقائياً عند الدفع" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal">
                                            <input type="text" name="section_settings[related][explore_all_en]" value="{{ $relRaw['explore_all_en'] ?? '' }}" placeholder="Explore All Link (EN): EXPLORE ALL" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white">
                                            <input type="text" name="section_settings[related][explore_all_ar]" value="{{ $relRaw['explore_all_ar'] ?? '' }}" dir="rtl" placeholder="رابط عرض المتجر (AR): عرض المتجر كاملاً" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal">
                                            <input type="text" name="section_settings[related][card_grade_label_en]" value="{{ $relRaw['card_grade_label_en'] ?? '' }}" placeholder="Card Grade Tag (EN): Clinical Grade" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white">
                                            <input type="text" name="section_settings[related][card_grade_label_ar]" value="{{ $relRaw['card_grade_label_ar'] ?? '' }}" dir="rtl" placeholder="وسم الجودة بالبطاقة (AR): نقاء سريري" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal">
                                            <input type="text" name="section_settings[related][card_cta_en]" value="{{ $relRaw['card_cta_en'] ?? '' }}" placeholder="Card CTA Button (EN): VIEW CLINICAL FILE" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white">
                                            <input type="text" name="section_settings[related][card_cta_ar]" value="{{ $relRaw['card_cta_ar'] ?? '' }}" dir="rtl" placeholder="زر بطاقة المنتج (AR): عرض ملف المستحضر" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white font-tajawal">
                                        </div>

                                        <!-- Complementary Products Multi-Selector -->
                                        <div class="space-y-3">
                                            <div class="flex items-center justify-between">
                                                <label class="block text-xs font-black text-slate-800 dark:text-slate-200">
                                                    <i class="fa-solid fa-cubes-stacked text-pink-500 mr-1 ml-1"></i>
                                                    {{ $isAr ? 'اختر المنتجات التكميلية المندرجة في الباقة:' : 'Select Complementary Products in this Protocol:' }}
                                                </label>
                                                <input type="text" id="bundleProductFilterInput" 
                                                       placeholder="{{ $isAr ? 'تصفية المنتجات...' : 'Filter products...' }}" 
                                                       oninput="filterBundleProductCards(this.value)"
                                                       class="px-3 py-1 text-xs rounded-lg border border-slate-200 dark:border-slate-700 dark:bg-[#031827] dark:text-white w-48">
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-72 overflow-y-auto p-2 bg-white/70 dark:bg-[#031827]/70 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-inner" id="bundleProductsPickerList">
                                                @forelse($allProductList as $compProd)
                                                    @php
                                                        $isSelected = in_array($compProd->id, $bundleProductIds);
                                                        $compPrice = (float) ($compProd->sale_price ?: $compProd->price);
                                                        $compName = $compProd->{'name_' . app()->getLocale()} ?? $compProd->name_en;
                                                    @endphp
                                                    <div class="bz-bundle-product-card flex items-center justify-between p-3 rounded-xl border border-slate-200 dark:border-slate-800 {{ $isSelected ? 'is-selected' : 'bg-white dark:bg-[#062B49]' }}"
                                                         id="bundle-item-card-{{ $compProd->id }}"
                                                         data-prod-id="{{ $compProd->id }}"
                                                         data-prod-name="{{ $compName }}"
                                                         data-prod-price="{{ $compPrice }}"
                                                         onclick="toggleBundleProductCard({{ $compProd->id }})">
                                                        
                                                        <div class="flex items-center gap-3">
                                                            <input type="checkbox" 
                                                                   name="section_settings[related][bundle][product_ids][]" 
                                                                   value="{{ $compProd->id }}" 
                                                                   id="bundle-prod-check-{{ $compProd->id }}"
                                                                   class="w-4 h-4 rounded text-pink-600 focus:ring-pink-500 cursor-pointer pointer-events-none"
                                                                   {{ $isSelected ? 'checked' : '' }}>
                                                            
                                                            <div class="w-10 h-10 rounded-lg overflow-hidden bg-slate-100 dark:bg-slate-800 border shrink-0">
                                                                <img src="{{ asset($compProd->image ?: 'image.jpg') }}" alt="" class="w-full h-full object-cover" onerror="this.onerror=null; this.src='{{ asset('image.jpg') }}';">
                                                            </div>
                                                            <div>
                                                                <div class="text-xs font-bold text-slate-800 dark:text-white line-clamp-1 prod-title">{{ $compName }}</div>
                                                                <div class="text-[10px] font-mono text-slate-400 prod-sku">{{ $compProd->sku }}</div>
                                                            </div>
                                                        </div>

                                                        <div class="text-end shrink-0 ps-2">
                                                            <div class="text-xs font-mono font-black text-pink-600 dark:text-pink-400">@currency($compPrice)</div>
                                                        </div>
                                                    </div>
                                                @empty
                                                    <div class="col-span-2 text-center p-6 text-xs text-slate-400">
                                                        {{ $isAr ? 'لا توجد منتجات أخرى نشطة في المتجر للربط.' : 'No other active products available in catalog.' }}
                                                    </div>
                                                @endforelse
                                            </div>
                                        </div>

                                        <!-- Live Dynamic Calculation HUD Card -->
                                        <div class="p-4 rounded-2xl text-white space-y-3 shadow-lg border border-sky-400/25"
                                             id="bundleLiveCalculationHUD"
                                             style="background: linear-gradient(135deg, #031827 0%, #0A4F78 100%); color: #FFFFFF;">
                                            <div class="flex items-center justify-between text-xs font-mono pb-2" style="border-bottom: 1px solid rgba(255, 255, 255, 0.14);">
                                                <span class="flex items-center gap-1.5 font-bold" style="color: #F9A8D4;">
                                                    <i class="fa-solid fa-calculator"></i>
                                                    {{ $isAr ? 'الحساب التلقائي لأسعار باقة البروتوكول:' : 'Protocol Bundle Pricing Breakdown:' }}
                                                </span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                                      id="bundleItemCountPill"
                                                      style="background: rgba(236, 72, 153, 0.28); color: #FDF2F8; border: 1px solid rgba(244, 114, 182, 0.45);">
                                                    1 + 0 items
                                                </span>
                                            </div>

                                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                                                <div class="p-2.5 rounded-xl" style="background: rgba(255, 255, 255, 0.09); border: 1px solid rgba(255, 255, 255, 0.14);">
                                                    <div class="text-[10px] uppercase font-mono font-bold" style="color: #CBD5E1;">{{ $isAr ? 'المنتج الحالي' : 'Primary Product' }}</div>
                                                    <div class="text-xs font-mono font-black mt-0.5" style="color: #FFFFFF;">{{ currency_symbol() }} <span id="hudPrimaryPrice">{{ number_format($currentProductPrice, 2) }}</span></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl" style="background: rgba(255, 255, 255, 0.09); border: 1px solid rgba(255, 255, 255, 0.14);">
                                                    <div class="text-[10px] uppercase font-mono font-bold" style="color: #CBD5E1;">{{ $isAr ? 'المجموع الأصلي' : 'Original Total' }}</div>
                                                    <div class="text-xs font-mono font-bold mt-0.5 line-through" style="color: #E2E8F0;">{{ currency_symbol() }} <span id="hudOriginalTotal">{{ number_format($currentProductPrice, 2) }}</span></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl" style="background: rgba(236, 72, 153, 0.22); border: 1px solid rgba(244, 114, 182, 0.5);">
                                                    <div class="text-[10px] uppercase font-mono font-bold" style="color: #FBCFE8;">{{ $isAr ? 'قيمة الخصم' : 'Savings' }}</div>
                                                    <div class="text-xs font-mono font-black mt-0.5" style="color: #FCE7F3;">-{{ currency_symbol() }} <span id="hudDiscountAmount">0.00</span></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl" style="background: rgba(16, 185, 129, 0.22); border: 1px solid rgba(52, 211, 153, 0.55);">
                                                    <div class="text-[10px] uppercase font-mono font-bold" style="color: #D1FAE5;">{{ $isAr ? 'السعر النهائي للباقة' : 'Bundle Price' }}</div>
                                                    <div class="text-sm font-mono font-black mt-0.5" style="color: #86EFAC;">{{ currency_symbol() }} <span id="hudFinalPrice">{{ number_format($currentProductPrice, 2) }}</span></div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                </div>
                            </div>
                        @endif

                        <!-- Section Drawer Footer Dock: Quick Close & Visibility Controls -->
                        <div class="mt-6 pt-4 border-t border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-slate-100/70 dark:bg-[#02131F]/90 p-3 sm:p-4 rounded-2xl">
                            <button type="button" 
                                    onclick="toggleSectionMasterVisibility('{{ $sKey }}')" 
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 cursor-pointer shadow-sm border {{ ($enDesktop || $enMobile) ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20 hover:bg-rose-500/20' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20 hover:bg-emerald-500/20' }}"
                                    id="drawer-toggle-btn-{{ $sKey }}">
                                <i class="fa-solid {{ ($enDesktop || $enMobile) ? 'fa-eye-slash' : 'fa-eye' }}" id="drawer-toggle-icon-{{ $sKey }}"></i>
                                <span id="drawer-toggle-text-{{ $sKey }}">{{ ($enDesktop || $enMobile) ? ($isAr ? 'إخفاء هذا القسم من المتجر' : 'Hide Section Everywhere') : ($isAr ? 'إظهار هذا القسم في المتجر' : 'Enable Section Everywhere') }}</span>
                            </button>

                            <button type="button" 
                                    onclick="toggleSectionCardDrawer('{{ $sKey }}')" 
                                    class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-bold transition-all flex items-center gap-2 cursor-pointer border border-slate-200 dark:border-slate-700 shadow-sm active:scale-95">
                                <i class="fa-solid fa-chevron-up text-xs text-slate-400"></i>
                                <span>{{ $isAr ? 'إغلاق نافذة التعديل' : 'Close Section Editor' }}</span>
                            </button>
                        </div>

                    </div>
                </div>
            @endforeach

            <!-- Modular Custom Blocks & FAQs Studio -->
            @include('admin.products.partials.customizer.custom_blocks')
        </div>

        <!-- ======================================================
             RIGHT COLUMN: STICKY LIVE INTERACTIVE STOREFRONT PREVIEW
             ====================================================== -->
        <div class="2xl:col-span-5 sticky top-24 space-y-4" id="customizerStickyPreviewStudio">
            <div class="rounded-3xl bg-white dark:bg-[#031827] border border-slate-200/90 dark:border-slate-800 shadow-xl overflow-hidden">
                
                <!-- Studio Header & Viewport Mode Switcher -->
                <div class="p-4 text-white flex items-center justify-between gap-2 flex-wrap border-b border-white/10"
                     style="background: linear-gradient(90deg, #031827 0%, #0A4F78 100%); color: #FFFFFF;">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#67B34A] bz-live-dot shrink-0"></span>
                        <h4 class="text-xs font-black tracking-wider uppercase truncate" style="color: #FFFFFF; margin: 0;">
                            {{ $isAr ? 'معاينة حية للمتجر' : 'Live Storefront Simulator' }}
                        </h4>
                        <span id="simSyncStatusBadge"
                              class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-mono font-bold"
                              style="background: rgba(103, 179, 74, 0.22); color: #B8D98A; border: 1px solid rgba(103, 179, 74, 0.4);">
                            <i class="fa-solid fa-bolt text-[8px]"></i>
                            <span id="simSyncStatusText">{{ $isAr ? 'مزامنة فورية' : 'Live' }}</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5 flex-wrap">
                        <!-- Preview Device Toggle -->
                        <div class="inline-flex rounded-lg p-0.5" style="background: rgba(0, 0, 0, 0.35); border: 1px solid rgba(255, 255, 255, 0.2);">
                            <button type="button" onclick="setStudioPreviewMode('desktop')" id="btnPreviewDesktop"
                                    class="px-2.5 py-1 rounded-md text-[10px] font-bold text-white bg-white/20 transition-all flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-display"></i>
                                <span>Desktop</span>
                            </button>
                            <button type="button" onclick="setStudioPreviewMode('mobile')" id="btnPreviewMobile"
                                    class="px-2.5 py-1 rounded-md text-[10px] font-bold text-white/80 hover:text-white transition-all flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-mobile-screen"></i>
                                <span>Mobile</span>
                            </button>
                        </div>

                        <!-- Expand / Collapse All Simulator Sections -->
                        <button type="button" onclick="toggleAllSimAccordions()" id="btnSimExpandAll"
                                class="px-2 py-1 rounded-lg text-[10px] font-bold text-white transition-all cursor-pointer flex items-center gap-1"
                                style="background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(255, 255, 255, 0.25);"
                                title="{{ $isAr ? 'توسيع أو طي جميع الأقسام في المعاينة' : 'Expand or collapse all sections in simulator' }}">
                            <i class="fa-solid fa-angles-down text-[9px]" id="iconSimExpandAll"></i>
                            <span id="labelSimExpandAll">{{ $isAr ? 'فتح الكل' : 'Open All' }}</span>
                        </button>

                        <!-- Language Switch -->
                        <button type="button" onclick="toggleStudioPreviewLang()" id="btnPreviewLang"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold text-white transition-all cursor-pointer"
                                style="background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(255, 255, 255, 0.25);">
                            {{ $isAr ? 'AR' : 'EN' }}
                        </button>
                    </div>
                </div>

                <!-- Simulator Screen Body -->
                <div class="p-4 sm:p-5 bg-slate-50 dark:bg-[#02131F] max-h-[750px] overflow-y-auto space-y-3.5" id="previewDeviceBody" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
                    
                    <!-- Simulated Hero Top Bar (Breadcrumbs & Back Button) -->
                    <div id="simHeroHeaderBar" class="hidden px-3 py-2 rounded-xl bg-white/80 dark:bg-[#062B49]/80 border border-slate-200/70 dark:border-slate-800 text-[9px] font-mono text-slate-500 dark:text-slate-400 flex items-center justify-between gap-2 flex-wrap"></div>

                    <!-- Simulated Product Header Capsule -->
                    <div class="p-4 rounded-2xl bg-white dark:bg-[#062B49] border border-slate-200/80 dark:border-slate-800 shadow-sm space-y-2.5">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden border shrink-0">
                                @php
                                    $simImg = is_array($product) ? ($product['image'] ?? null) : ($product->image ?? null);
                                @endphp
                                <img src="{{ $simImg ? asset($simImg) : asset('image.jpg') }}" alt="" class="w-full h-full object-cover" onerror="this.onerror=null; this.src='{{ asset('image.jpg') }}';">
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="text-[10px] font-mono text-[#0A4F78] dark:text-[#2A8FC2] font-black uppercase tracking-wider truncate" id="simProductCategory">
                                        {{ (is_array($product) ? ($product['category_name_en'] ?? null) : ($product->category->name_en ?? null)) ?: 'CELLULAR LONGEVITY' }}
                                    </div>
                                    <span class="text-[9px] font-mono text-slate-400 shrink-0" id="simProductSku">
                                        {{ is_array($product) ? ($product['sku'] ?? '') : ($product->sku ?? '') }}
                                    </span>
                                </div>
                                <div class="text-xs font-black text-slate-900 dark:text-white truncate" id="simProductName">
                                    {{ $currentProductName }}
                                </div>
                                <div class="text-xs font-mono font-bold text-[#67B34A]" id="simProductPrice">
                                    @currency($currentProductPrice)
                                </div>
                            </div>
                        </div>
                        <div id="simHeroBadgesBar" class="hidden pt-2 border-t border-slate-100 dark:border-slate-800/70 flex flex-wrap items-center gap-1.5"></div>
                    </div>

                    <!-- Simulated Accordion Sections List -->
                    <div class="space-y-2.5" id="simSectionsList">
                        @foreach($sections as $sKey => $sDef)
                            @php
                                $sConf = $secData[$sKey] ?? [];
                                $enDesktop = array_key_exists('enabled_desktop', $sConf) ? (bool) $sConf['enabled_desktop'] : true;
                                $enMobile = array_key_exists('enabled_mobile', $sConf) ? (bool) $sConf['enabled_mobile'] : true;
                                $defOpen = array_key_exists('default_open', $sConf) ? (bool) $sConf['default_open'] : ($sDef['default_open'] ?? false);
                                $defaultSimTitleEn = !empty($sDef['default_title_en']) ? $sDef['default_title_en'] : $sDef['name_en'];
                                $defaultSimTitleAr = !empty($sDef['default_title_ar']) ? $sDef['default_title_ar'] : $sDef['name_ar'];
                                $simTitleEnVal = !empty($sConf['title_en']) ? $sConf['title_en'] : ($sKey === 'protocol_durations' ? ($sConf['heading_en'] ?? '') : '');
                                $simTitleArVal = !empty($sConf['title_ar']) ? $sConf['title_ar'] : ($sKey === 'protocol_durations' ? ($sConf['heading_ar'] ?? '') : '');
                                $tTitle = app()->getLocale() === 'ar'
                                    ? (!empty($simTitleArVal) ? $simTitleArVal : (!empty($simTitleEnVal) ? $simTitleEnVal : $defaultSimTitleAr))
                                    : (!empty($simTitleEnVal) ? $simTitleEnVal : (!empty($simTitleArVal) ? $simTitleArVal : $defaultSimTitleEn));
                                $simDrawerOpen = $defOpen || in_array($sKey, ['buy_box', 'sec1'], true);
                            @endphp
                            <div class="sim-section-card rounded-xl bg-white dark:bg-[#062B49] border border-slate-200/70 dark:border-slate-800 overflow-hidden transition-all duration-200"
                                 id="sim-sec-{{ $sKey }}"
                                 data-section-key="{{ $sKey }}"
                                 data-desktop="{{ $enDesktop ? '1' : '0' }}"
                                 data-mobile="{{ $enMobile ? '1' : '0' }}"
                                 data-default-title-en="{{ $defaultSimTitleEn }}"
                                 data-default-title-ar="{{ $defaultSimTitleAr }}"
                                 data-default-badge-en="{{ $sDef['default_badge_en'] ?? '' }}"
                                 data-default-badge-ar="{{ $sDef['default_badge_ar'] ?? '' }}">
                                
                                <div class="p-3 flex items-center justify-between gap-2 cursor-pointer select-none"
                                     onclick="toggleSimAccordion('{{ $sKey }}')">
                                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                        <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] shrink-0" 
                                              style="background-color: {{ $sDef['color_light'] }}; color: {{ $sDef['color'] }};">
                                            <i class="fa-solid {{ $sDef['icon'] }}"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[9px] font-mono font-bold uppercase tracking-wider text-slate-400 dark:text-slate-400 truncate hidden" id="sim-badge-{{ $sKey }}"></div>
                                            <div class="text-xs font-black text-slate-900 dark:text-white truncate" id="sim-title-{{ $sKey }}">
                                                {{ $tTitle }}
                                            </div>
                                            <div class="text-[9px] text-slate-500 dark:text-slate-400 truncate hidden" id="sim-subtitle-{{ $sKey }}"></div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span id="sim-open-badge-{{ $sKey }}" class="{{ $defOpen ? 'inline-block' : 'hidden' }} text-[8px] font-mono px-1.5 py-0.5 rounded bg-violet-500/15 text-violet-600 dark:text-violet-300 font-bold">
                                            OPEN
                                        </span>
                                        <span class="sim-hidden-badge hidden text-[9px] font-mono px-1.5 py-0.5 rounded bg-rose-500/10 text-rose-500 font-bold">
                                            HIDDEN
                                        </span>
                                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $simDrawerOpen ? 'rotate-180' : '' }}" id="sim-chevron-{{ $sKey }}"></i>
                                    </div>
                                </div>

                                <div class="sim-drawer {{ $simDrawerOpen ? 'block' : 'hidden' }} px-3 pb-3 pt-2 border-t border-slate-100 dark:border-slate-800/60 text-[10px] text-slate-600 dark:text-slate-300 space-y-1.5" id="sim-drawer-{{ $sKey }}">
                                    <div class="text-[10px] leading-relaxed text-slate-600 dark:text-slate-300 space-y-2" id="sim-content-{{ $sKey }}">
                                        {{ $isAr ? $sDef['description_ar'] : $sDef['description_en'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Simulated Modular Custom Blocks (FAQs, Rich Text, Features Grid) -->
                    <div class="space-y-2.5" id="simCustomBlocksList"></div>

                    <div class="text-center pt-2 text-[10px] text-slate-400 font-mono">
                        <i class="fa-solid fa-bolt text-amber-500 mr-1 ml-1"></i>
                        {{ $isAr ? 'جميع التعديلات على اليسار تنعكس فورياً في هذه المعاينة.' : 'All edits on the left reflect instantaneously here.' }}
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>

<script>
    // ==========================================================
    // TACTILE PILL SWITCH CONTROLLER (Native OnChange Engine)
    // ==========================================================
    function handleSwitchChange(checkbox, type, secKey) {
        if (!checkbox) return;
        const pill = checkbox.closest('.bz-switch-pill');
        if (!pill) return;

        const isChecked = checkbox.checked;
        const thumbIcon = pill.querySelector('.bz-switch-thumb i');

        if (isChecked) {
            pill.classList.remove('is-inactive');
            pill.classList.add('is-active');
            if (thumbIcon) {
                if (type === 'desktop' || type === 'mobile') {
                    thumbIcon.className = 'fa-solid fa-check';
                } else if (type === 'open') {
                    thumbIcon.className = 'fa-solid fa-bolt';
                }
            }
        } else {
            pill.classList.remove('is-active');
            pill.classList.add('is-inactive');
            if (thumbIcon) {
                if (type === 'desktop' || type === 'mobile') {
                    thumbIcon.className = 'fa-solid fa-xmark';
                } else if (type === 'open') {
                    thumbIcon.className = 'fa-solid fa-folder-closed';
                }
            }
        }

        // Update Header Status Badge
        updateCardStatusChip(secKey);

        // If "Open by Default" toggle changed, reflect immediately in simulator drawer
        if (type === 'open') {
            const simDrawer = document.getElementById('sim-drawer-' + secKey);
            const simChevron = document.getElementById('sim-chevron-' + secKey);
            const simOpenBadge = document.getElementById('sim-open-badge-' + secKey);
            if (simDrawer) {
                simDrawer.classList.toggle('hidden', !isChecked);
                simDrawer.classList.toggle('block', isChecked);
            }
            if (simChevron) {
                simChevron.classList.toggle('rotate-180', isChecked);
            }
            if (simOpenBadge) {
                simOpenBadge.classList.toggle('hidden', !isChecked);
                simOpenBadge.classList.toggle('inline-block', isChecked);
            }
        }

        // Update Simulator Sync
        syncSimulatorCard(secKey);

        // Re-evaluate Active Device Scope Filtering if active
        reapplyCurrentScopeFilter();
    }

    // Update Header Status Chip & Visual Card Demarcation
    function updateCardStatusChip(secKey) {
        const card = document.getElementById('card-sec-' + secKey);
        const chip = document.getElementById('status-chip-' + secKey);
        if (!card || !chip) return;

        const isDesktop = card.querySelector('.customizer-desktop-toggle')?.checked;
        const isMobile = card.querySelector('.customizer-mobile-toggle')?.checked;
        const isAr = {{ $isAr ? 'true' : 'false' }};
        const isAnyEnabled = isDesktop || isMobile;

        chip.className = 'bz-status-chip text-[10px] font-mono font-bold px-2 py-0.5 rounded-full transition-all';
        if (isDesktop && isMobile) {
            chip.classList.add('bg-emerald-500/10', 'text-emerald-600', 'dark:text-emerald-400', 'border', 'border-emerald-500/20');
            chip.innerHTML = '<i class="fa-solid fa-check text-[9px] mr-1 ml-1"></i> ' + (isAr ? 'مفعل على جميع الشاشات' : 'All Viewports');
        } else if (isDesktop) {
            chip.classList.add('bg-sky-500/10', 'text-sky-600', 'dark:text-sky-400', 'border', 'border-sky-500/20');
            chip.innerHTML = '<i class="fa-solid fa-display text-[9px] mr-1 ml-1"></i> ' + (isAr ? 'كمبيوتر فقط' : 'Desktop Only');
        } else if (isMobile) {
            chip.classList.add('bg-amber-500/10', 'text-amber-600', 'dark:text-amber-400', 'border', 'border-amber-500/20');
            chip.innerHTML = '<i class="fa-solid fa-mobile-screen text-[9px] mr-1 ml-1"></i> ' + (isAr ? 'موبايل فقط' : 'Mobile Only');
        } else {
            chip.classList.add('bg-rose-500/10', 'text-rose-600', 'dark:text-rose-400', 'border', 'border-rose-500/20');
            chip.innerHTML = '<i class="fa-solid fa-eye-slash text-[9px] mr-1 ml-1"></i> ' + (isAr ? 'معطل بالكامل' : 'Hidden Everywhere');
        }

        // Tactile Visual Feedback on Card: Dim when completely hidden
        if (!isAnyEnabled) {
            card.classList.add('opacity-75', 'bg-slate-50/60', 'dark:bg-slate-900/40');
        } else {
            card.classList.remove('opacity-75', 'bg-slate-50/60', 'dark:bg-slate-900/40');
        }

        // Sync 1-Click Header Master Button
        const masterBtn = document.getElementById('master-toggle-btn-' + secKey);
        const masterIcon = document.getElementById('master-toggle-icon-' + secKey);
        const masterText = document.getElementById('master-toggle-text-' + secKey);
        if (masterBtn && masterIcon && masterText) {
            if (isAnyEnabled) {
                masterBtn.className = 'bz-master-toggle-btn px-2.5 py-1 rounded-full text-[10px] font-bold transition-all flex items-center gap-1.5 border shadow-xs cursor-pointer bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 border-slate-200 hover:border-rose-300 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-rose-950/40 dark:hover:text-rose-400';
                masterIcon.className = 'fa-solid fa-eye-slash text-slate-400 hover:text-rose-500';
                masterText.textContent = isAr ? 'إخفاء' : 'Hide';
            } else {
                masterBtn.className = 'bz-master-toggle-btn px-2.5 py-1 rounded-full text-[10px] font-bold transition-all flex items-center gap-1.5 border shadow-xs cursor-pointer bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20';
                masterIcon.className = 'fa-solid fa-eye text-emerald-500';
                masterText.textContent = isAr ? 'إظهار' : 'Show';
            }
        }

        // Sync 1-Click Drawer Footer Button
        const drawerBtn = document.getElementById('drawer-toggle-btn-' + secKey);
        const drawerIcon = document.getElementById('drawer-toggle-icon-' + secKey);
        const drawerText = document.getElementById('drawer-toggle-text-' + secKey);
        if (drawerBtn && drawerIcon && drawerText) {
            if (isAnyEnabled) {
                drawerBtn.className = 'px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 cursor-pointer shadow-sm border bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20 hover:bg-rose-500/20';
                drawerIcon.className = 'fa-solid fa-eye-slash';
                drawerText.textContent = isAr ? 'إخفاء هذا القسم من المتجر' : 'Hide Section Everywhere';
            } else {
                drawerBtn.className = 'px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 cursor-pointer shadow-sm border bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20 hover:bg-emerald-500/20';
                drawerIcon.className = 'fa-solid fa-eye';
                drawerText.textContent = isAr ? 'إظهار هذا القسم في المتجر' : 'Enable Section Everywhere';
            }
        }
    }

    // 1-Click Master Visibility Switcher
    function toggleSectionMasterVisibility(secKey) {
        const card = document.getElementById('card-sec-' + secKey);
        if (!card) return;

        const desktopInput = card.querySelector('.customizer-desktop-toggle');
        const mobileInput = card.querySelector('.customizer-mobile-toggle');
        if (!desktopInput || !mobileInput) return;

        const currentlyVisible = desktopInput.checked || mobileInput.checked;
        const targetState = !currentlyVisible;

        desktopInput.checked = targetState;
        mobileInput.checked = targetState;

        handleSwitchChange(desktopInput, 'desktop', secKey);
        handleSwitchChange(mobileInput, 'mobile', secKey);

        if (typeof triggerStickyPreviewSync === 'function') {
            triggerStickyPreviewSync();
        }
    }

    // Toggle Individual Section Card Drawer
    function toggleSectionCardDrawer(secKey) {
        const drawer = document.getElementById('drawer-body-' + secKey);
        const icon = document.getElementById('chevron-icon-' + secKey);
        if (!drawer) return;

        const isHidden = drawer.classList.contains('hidden');
        if (isHidden) {
            drawer.classList.remove('hidden');
            drawer.classList.add('block');
            if (icon) icon.classList.add('rotate-180');
        } else {
            drawer.classList.add('hidden');
            drawer.classList.remove('block');
            if (icon) icon.classList.remove('rotate-180');
        }
    }

    // ==========================================================
    // SCOPE FILTER (All Devices / Desktop / Mobile)
    // ==========================================================
    let currentCustomizerScope = 'all';

    function filterCustomizerView(scope, btn) {
        currentCustomizerScope = scope;
        document.querySelectorAll('.bz-customizer-scope-btn').forEach(b => {
            b.classList.remove('active');
            b.classList.add('text-slate-600', 'dark:text-slate-400');
        });
        if (btn) {
            btn.classList.add('active');
            btn.classList.remove('text-slate-600', 'dark:text-slate-400');
        }

        reapplyCurrentScopeFilter();
    }

    function reapplyCurrentScopeFilter() {
        const cards = document.querySelectorAll('.bz-customizer-card');
        cards.forEach(card => {
            if (currentCustomizerScope === 'all') {
                card.classList.remove('is-dimmed');
            } else if (currentCustomizerScope === 'desktop') {
                const isDesktop = card.querySelector('.customizer-desktop-toggle')?.checked;
                if (isDesktop) {
                    card.classList.remove('is-dimmed');
                } else {
                    card.classList.add('is-dimmed');
                }
            } else if (currentCustomizerScope === 'mobile') {
                const isMobile = card.querySelector('.customizer-mobile-toggle')?.checked;
                if (isMobile) {
                    card.classList.remove('is-dimmed');
                } else {
                    card.classList.add('is-dimmed');
                }
            }
        });
    }

    // ==========================================================
    // GLOBAL QUICK PRESETS
    // ==========================================================
    function customizerApplyPreset(preset) {
        if (preset === 'expand_cards') {
            document.querySelectorAll('[id^="drawer-body-"]').forEach(drawer => {
                drawer.classList.remove('hidden');
                drawer.classList.add('block');
            });
            document.querySelectorAll('[id^="chevron-icon-"]').forEach(icon => {
                icon.classList.add('rotate-180');
            });
        } else if (preset === 'collapse_cards') {
            document.querySelectorAll('[id^="drawer-body-"]').forEach(drawer => {
                drawer.classList.add('hidden');
                drawer.classList.remove('block');
            });
            document.querySelectorAll('[id^="chevron-icon-"]').forEach(icon => {
                icon.classList.remove('rotate-180');
            });
        } else if (preset === 'enable_all') {
            document.querySelectorAll('.customizer-desktop-toggle').forEach(el => {
                if (!el.checked) {
                    el.checked = true;
                    const secKey = el.closest('.bz-customizer-card')?.dataset.sectionKey;
                    handleSwitchChange(el, 'desktop', secKey);
                }
            });
            document.querySelectorAll('.customizer-mobile-toggle').forEach(el => {
                if (!el.checked) {
                    el.checked = true;
                    const secKey = el.closest('.bz-customizer-card')?.dataset.sectionKey;
                    handleSwitchChange(el, 'mobile', secKey);
                }
            });
        } else if (preset === 'disable_all') {
            document.querySelectorAll('.customizer-desktop-toggle').forEach(el => {
                if (el.checked) {
                    el.checked = false;
                    const secKey = el.closest('.bz-customizer-card')?.dataset.sectionKey;
                    handleSwitchChange(el, 'desktop', secKey);
                }
            });
            document.querySelectorAll('.customizer-mobile-toggle').forEach(el => {
                if (el.checked) {
                    el.checked = false;
                    const secKey = el.closest('.bz-customizer-card')?.dataset.sectionKey;
                    handleSwitchChange(el, 'mobile', secKey);
                }
            });
        }
    }

    // Reset Title/Badge to Default Value
    function resetFieldToDefault(fieldType, secKey, defaultValue) {
        // Empty override = storefront falls back to the system default title
        if (fieldType === 'title_en' || fieldType === 'title_ar') {
            const lang = fieldType === 'title_en' ? 'en' : 'ar';
            const input = document.getElementById('input-title-' + lang + '-' + secKey);
            if (input) {
                input.value = '';
                input.dispatchEvent(new Event('change', { bubbles: true }));
                syncPreviewTitle(secKey, '', lang);
            }
        }
    }

    // ==========================================================
    // SYNERGISTIC PROTOCOL BUNDLE CONTROLLER & DYNAMIC HUD
    // ==========================================================
    let currentDiscountType = '{{ $bundleDiscType }}';
    const primaryProductPrice = {{ $currentProductPrice }};

    function toggleBundleConfiguration(toggleInput) {
        const isChecked = toggleInput.checked;
        const pill = document.getElementById('pill-bundle-master');
        const drawer = document.getElementById('bundleConfigDrawer');
        const simBundleBox = document.getElementById('simBundlePreviewBox');

        if (isChecked) {
            pill.classList.remove('is-inactive');
            pill.classList.add('is-active');
            pill.style.backgroundColor = 'rgba(236, 72, 153, 0.15)';
            pill.style.borderColor = 'rgba(236, 72, 153, 0.6)';
            pill.style.color = '#ec4899';
            pill.querySelector('.bz-switch-thumb').style.backgroundColor = '#ec4899';
            pill.querySelector('.bz-switch-thumb').style.color = '#fff';
            pill.querySelector('.bz-switch-thumb i').className = 'fa-solid fa-check';
            if (drawer) drawer.classList.remove('hidden');
            if (simBundleBox) simBundleBox.classList.remove('hidden');
        } else {
            pill.classList.remove('is-active');
            pill.classList.add('is-inactive');
            pill.style.backgroundColor = '';
            pill.style.borderColor = '';
            pill.style.color = '';
            pill.querySelector('.bz-switch-thumb').style.backgroundColor = '';
            pill.querySelector('.bz-switch-thumb').style.color = '';
            pill.querySelector('.bz-switch-thumb i').className = 'fa-solid fa-xmark';
            if (drawer) drawer.classList.add('hidden');
            if (simBundleBox) simBundleBox.classList.add('hidden');
        }

        recalculateBundleHUD();
    }

    function setBundleDiscountType(type) {
        currentDiscountType = type;
        const btnPct = document.getElementById('btnDiscTypePercentage');
        const btnFix = document.getElementById('btnDiscTypeFixed');
        const unitLbl = document.getElementById('bundleDiscountUnitLabel');

        if (type === 'percentage') {
            btnPct.className = 'flex items-center justify-center gap-2 p-2.5 rounded-xl border cursor-pointer font-bold text-xs transition-all bg-pink-500 text-white border-pink-600 shadow-md';
            btnFix.className = 'flex items-center justify-center gap-2 p-2.5 rounded-xl border cursor-pointer font-bold text-xs transition-all bg-white dark:bg-[#031827] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700';
            if (unitLbl) unitLbl.textContent = '%';
        } else {
            btnFix.className = 'flex items-center justify-center gap-2 p-2.5 rounded-xl border cursor-pointer font-bold text-xs transition-all bg-pink-500 text-white border-pink-600 shadow-md';
            btnPct.className = 'flex items-center justify-center gap-2 p-2.5 rounded-xl border cursor-pointer font-bold text-xs transition-all bg-white dark:bg-[#031827] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700';
            if (unitLbl) unitLbl.textContent = @json(currency_symbol());
        }

        recalculateBundleHUD();
    }

    function setDiscountPreset(val) {
        const input = document.getElementById('inputBundleDiscountValue');
        if (input) {
            input.value = val;
            recalculateBundleHUD();
        }
    }

    function toggleBundleProductCard(prodId) {
        const check = document.getElementById('bundle-prod-check-' + prodId);
        const card = document.getElementById('bundle-item-card-' + prodId);
        if (!check || !card) return;

        check.checked = !check.checked;
        if (check.checked) {
            card.classList.add('is-selected');
        } else {
            card.classList.remove('is-selected');
        }

        recalculateBundleHUD();
    }

    function filterBundleProductCards(term) {
        const q = term.toLowerCase().trim();
        const cards = document.querySelectorAll('.bz-bundle-product-card');
        cards.forEach(card => {
            const title = card.querySelector('.prod-title')?.textContent.toLowerCase() || '';
            const sku = card.querySelector('.prod-sku')?.textContent.toLowerCase() || '';
            if (title.includes(q) || sku.includes(q)) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function recalculateBundleHUD() {
        const selectedChecks = document.querySelectorAll('input[name="section_settings[related][bundle][product_ids][]"]:checked');
        let compTotal = 0;
        let selectedCount = 0;

        selectedChecks.forEach(chk => {
            const card = chk.closest('.bz-bundle-product-card');
            if (card) {
                const pr = parseFloat(card.dataset.prodPrice) || 0;
                compTotal += pr;
                selectedCount++;
            }
        });

        const originalTotal = primaryProductPrice + compTotal;
        const discountInput = document.getElementById('inputBundleDiscountValue');
        const discountVal = parseFloat(discountInput?.value) || 0;

        let discountAmount = 0;
        if (currentDiscountType === 'percentage') {
            discountAmount = (originalTotal * discountVal) / 100.0;
        } else {
            discountAmount = Math.min(originalTotal, discountVal);
        }

        const finalPrice = Math.max(0, originalTotal - discountAmount);
        const pctSavings = originalTotal > 0 ? Math.round((discountAmount / originalTotal) * 100) : 0;

        // Update HUD Elements
        const hudOriginal = document.getElementById('hudOriginalTotal');
        const hudDiscount = document.getElementById('hudDiscountAmount');
        const hudFinal = document.getElementById('hudFinalPrice');
        const hudCount = document.getElementById('bundleItemCountPill');

        if (hudOriginal) hudOriginal.textContent = originalTotal.toFixed(2);
        if (hudDiscount) hudDiscount.textContent = discountAmount.toFixed(2);
        if (hudFinal) hudFinal.textContent = finalPrice.toFixed(2);
        if (hudCount) hudCount.textContent = `1 + ${selectedCount} items`;

        // Update Simulator mini badge
        const simSaveBadge = document.getElementById('simBundleSaveBadge');
        if (simSaveBadge) {
            simSaveBadge.textContent = currentDiscountType === 'percentage' 
                ? `SAVE ${discountVal}%` 
                : `SAVE ${@json(currency_symbol())} ${discountVal.toFixed(0)}`;
        }
    }

    // ==========================================================
    // STICKY SIMULATOR CONTROLLER & REAL-TIME REFLECTION ENGINE
    // ==========================================================
    let activeStudioMode = 'desktop';
    let activeStudioLang = '{{ app()->getLocale() }}';
    const bzAdminIsAr = {{ $isAr ? 'true' : 'false' }};
    let bzAllSimExpanded = false;
    let bzLivePreviewDebounce = null;

    @php
        $bzSectionMetaPayload = collect($sections)->map(function ($def, $k) {
            return [
                'key' => $k,
                'name_en' => $def['name_en'] ?? '',
                'name_ar' => $def['name_ar'] ?? '',
                'default_title_en' => !empty($def['default_title_en']) ? $def['default_title_en'] : ($def['name_en'] ?? ''),
                'default_title_ar' => !empty($def['default_title_ar']) ? $def['default_title_ar'] : ($def['name_ar'] ?? ''),
                'default_badge_en' => $def['default_badge_en'] ?? '',
                'default_badge_ar' => $def['default_badge_ar'] ?? '',
                'description_en' => $def['description_en'] ?? '',
                'description_ar' => $def['description_ar'] ?? '',
                'color' => $def['color'] ?? '#0A4F78',
                'color_light' => $def['color_light'] ?? 'rgba(10, 79, 120, 0.12)',
                'icon' => $def['icon'] ?? 'fa-layer-group',
                'num' => $def['num'] ?? '',
            ];
        })->toArray();

        $bzProductFallbacksPayload = [
            'name_en' => is_array($product) ? ($product['name_en'] ?? 'New Formulation') : ($product->name_en ?? 'New Formulation'),
            'name_ar' => is_array($product) ? ($product['name_ar'] ?? '') : ($product->name_ar ?? ''),
            'sku' => is_array($product) ? ($product['sku'] ?? '') : ($product->sku ?? ''),
            'price' => (float) (is_array($product) ? ($product['price'] ?? 68.0) : ($product->price ?? 68.0)),
            'sale_price' => is_array($product) ? ($product['sale_price'] ?? null) : ($product->sale_price ?? null),
            'package_size' => is_array($product) ? ($product['product_size'] ?? '60 Capsules') : ($product->product_size ?? '60 Capsules'),
            'usage_en' => is_array($product) ? ($product['usage_en'] ?? '') : ($product->usage_en ?? ''),
            'usage_ar' => is_array($product) ? ($product['usage_ar'] ?? '') : ($product->usage_ar ?? ''),
            'clinical_mechanism' => is_array($product) ? ($product['clinical_mechanism'] ?? '') : ($product->clinical_mechanism ?? ''),
            'warnings' => is_array($product) ? ($product['warnings'] ?? '') : ($product->warnings ?? ''),
            'contraindications' => is_array($product) ? ($product['contraindications'] ?? '') : ($product->contraindications ?? ''),
            'benefits_en' => is_array($product) ? ($product['benefits_en'] ?? []) : ($product->benefits_en ?? []),
            'benefits_ar' => is_array($product) ? ($product['benefits_ar'] ?? []) : ($product->benefits_ar ?? []),
            'ingredients' => is_array($product) ? ($product['ingredients'] ?? []) : ($product->ingredients ?? []),
            'currency_symbol' => currency_symbol(),
        ];
    @endphp
    const bzSectionMeta = @json($bzSectionMetaPayload);
    const bzProductFallbacks = @json($bzProductFallbacksPayload);

    function bzEscapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function bzSanitizePreviewHtml(html) {
        if (!html || typeof html !== 'string') return '';
        try {
            const parser = new DOMParser();
            const doc = parser.parseFromString('<div>' + html + '</div>', 'text/html');
            const root = doc.body.firstElementChild;
            if (!root) return bzEscapeHtml(html);
            const forbidden = ['script', 'iframe', 'style', 'object', 'embed', 'svg', 'math', 'form', 'input', 'textarea', 'button', 'meta', 'link'];
            forbidden.forEach(tag => {
                root.querySelectorAll(tag).forEach(el => el.remove());
            });
            root.querySelectorAll('*').forEach(el => {
                Array.from(el.attributes).forEach(attr => {
                    const n = attr.name.toLowerCase();
                    const v = (attr.value || '').trim().toLowerCase();
                    if (n.startsWith('on') || n === 'style') {
                        el.removeAttribute(attr.name);
                    } else if ((n === 'href' || n === 'src') && (v.startsWith('javascript:') || v.startsWith('data:') || v.startsWith('vbscript:'))) {
                        el.removeAttribute(attr.name);
                    }
                });
            });
            return root.innerHTML;
        } catch (e) {
            return bzEscapeHtml(html);
        }
    }

    function bzBuildSectionSettingsObject(form) {
        const root = {};
        if (!form) return root;
        const fields = form.querySelectorAll('[name^="section_settings["]');

        const setNested = (obj, path, value, isAppend) => {
            let curr = obj;
            for (let i = 0; i < path.length - 1; i++) {
                const key = path[i];
                const nextKey = path[i + 1];
                if (curr[key] === undefined || curr[key] === null || typeof curr[key] !== 'object') {
                    curr[key] = (nextKey === '' || /^\d+$/.test(nextKey)) ? [] : {};
                }
                curr = curr[key];
            }
            const last = path[path.length - 1];
            if (isAppend) {
                if (!Array.isArray(curr[last])) curr[last] = [];
                curr[last].push(value);
            } else {
                curr[last] = value;
            }
        };

        fields.forEach((el) => {
            if (el.disabled) return;
            const name = el.getAttribute('name');
            if (!name || !name.startsWith('section_settings[')) return;
            if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;

            const isAppend = name.endsWith('[]');
            const cleanName = isAppend ? name.slice(0, -2) : name;
            const matches = [...cleanName.matchAll(/\[([^\]]*)\]/g)].map(m => m[1]);
            if (matches.length === 0) return;

            setNested(root, matches, el.value, isAppend);
        });

        return root;
    }

    function bzCollectLiveSectionSettings() {
        const container = document.getElementById('customizerSectionCardsContainer');
        const form = container ? container.closest('form') : (document.getElementById('productEditForm') || document.getElementById('productCreationForm'));
        return bzBuildSectionSettingsObject(form);
    }

    function bzIsTruthyFlag(val, defaultVal = false) {
        if (val === undefined || val === null || val === '') return defaultVal;
        return val === true || val === 1 || val === '1' || val === 'true' || val === 'on';
    }

    function bzPickLang(obj, base, lang, fallbackEn = '', fallbackAr = '') {
        if (!obj || typeof obj !== 'object') {
            return lang === 'ar' ? (fallbackAr || fallbackEn) : (fallbackEn || fallbackAr);
        }
        const en = (obj[base + '_en'] ?? '').toString().trim();
        const ar = (obj[base + '_ar'] ?? '').toString().trim();
        if (lang === 'ar') {
            return ar || en || fallbackAr || fallbackEn;
        }
        return en || ar || fallbackEn || fallbackAr;
    }

    function bzCompactList(arr) {
        if (!arr) return [];
        if (Array.isArray(arr)) return arr.filter(x => x !== undefined && x !== null);
        if (typeof arr === 'object') return Object.values(arr).filter(x => x !== undefined && x !== null);
        return [];
    }

    function bzFormatPreviewCurrency(val) {
        const num = Number(val) || 0;
        if (window.BLUEZONE_CURRENCY && typeof window.BLUEZONE_CURRENCY.format === 'function') {
            return window.BLUEZONE_CURRENCY.format(num);
        }
        return (bzProductFallbacks.currency_symbol || '$') + ' ' + num.toFixed(2);
    }

    function bzGetLiveProductBasics() {
        const form = document.getElementById('customizerSectionCardsContainer')?.closest('form')
            || document.getElementById('productEditForm')
            || document.getElementById('productCreationForm');
        const q = (sel) => form?.querySelector(sel)?.value?.trim() || '';
        const price = parseFloat(q('input[name="price"]')) || bzProductFallbacks.price || 68.0;
        const saleRaw = parseFloat(q('input[name="sale_price"]'));
        const effectivePrice = (!isNaN(saleRaw) && saleRaw > 0 && saleRaw < price) ? saleRaw : price;
        return {
            name_en: q('input[name="name_en"]') || bzProductFallbacks.name_en,
            name_ar: q('input[name="name_ar"]') || bzProductFallbacks.name_ar || q('input[name="name_en"]') || bzProductFallbacks.name_en,
            sku: q('input[name="sku"]') || bzProductFallbacks.sku || 'BZ-SKU',
            price,
            sale_price: (!isNaN(saleRaw) && saleRaw > 0 && saleRaw < price) ? saleRaw : null,
            effectivePrice,
            package_size: q('input[name="product_size"]') || bzProductFallbacks.package_size,
            usage_en: q('textarea[name="usage_en"]') || bzProductFallbacks.usage_en,
            usage_ar: q('textarea[name="usage_ar"]') || bzProductFallbacks.usage_ar,
            clinical_mechanism: q('textarea[name="clinical_mechanism"]') || bzProductFallbacks.clinical_mechanism,
            warnings: q('textarea[name="warnings"]') || bzProductFallbacks.warnings,
            contraindications: q('textarea[name="contraindications"]') || bzProductFallbacks.contraindications,
        };
    }

    function syncAllLeftCardHeaders(data) {
        const secData = data || bzCollectLiveSectionSettings();
        Object.keys(bzSectionMeta).forEach((secKey) => {
            const meta = bzSectionMeta[secKey];
            const sConf = secData[secKey] || {};
            const titleEn = ((sConf.title_en ?? '') || (secKey === 'protocol_durations' ? (sConf.heading_en ?? '') : '')).toString().trim();
            const titleAr = ((sConf.title_ar ?? '') || (secKey === 'protocol_durations' ? (sConf.heading_ar ?? '') : '')).toString().trim();
            const subEn = ((sConf.subtitle_en ?? '') || (secKey === 'protocol_durations' ? (sConf.subheading_en ?? '') : '')).toString().trim();
            const subAr = ((sConf.subtitle_ar ?? '') || (secKey === 'protocol_durations' ? (sConf.subheading_ar ?? '') : '')).toString().trim();
            const hasCustomTitle = titleEn !== '' || titleAr !== '';

            const displayTitle = bzAdminIsAr
                ? (titleAr || titleEn || meta.name_ar)
                : (titleEn || titleAr || meta.name_en);
            const displaySub = bzAdminIsAr
                ? (subAr || subEn || meta.description_ar)
                : (subEn || subAr || meta.description_en);

            const titleEl = document.getElementById('card-title-' + secKey);
            const pillEl = document.getElementById('card-custom-title-pill-' + secKey);
            const hintEl = document.getElementById('card-default-title-hint-' + secKey);
            const subEl = document.getElementById('card-subtitle-' + secKey);

            if (titleEl) titleEl.textContent = displayTitle;
            if (pillEl) {
                pillEl.classList.toggle('hidden', !hasCustomTitle);
                pillEl.classList.toggle('inline-flex', hasCustomTitle);
            }
            if (hintEl) {
                hintEl.classList.toggle('hidden', !hasCustomTitle);
                hintEl.classList.toggle('block', hasCustomTitle);
            }
            if (subEl) subEl.textContent = displaySub;
        });
    }

    function bzRenderCustomContentBlock(sConf, lang, mode) {
        const isAr = lang === 'ar';
        const desktopHtml = isAr ? ((sConf.custom_content_ar || '') || (sConf.custom_content_en || '')) : ((sConf.custom_content_en || '') || (sConf.custom_content_ar || ''));
        const mobileHtml = isAr ? ((sConf.custom_content_mobile_ar || '') || (sConf.custom_content_mobile_en || '')) : ((sConf.custom_content_mobile_en || '') || (sConf.custom_content_mobile_ar || ''));
        const activeHtml = (mode === 'mobile' && mobileHtml.trim()) ? mobileHtml : (desktopHtml || mobileHtml);
        if (!activeHtml.trim()) {
            return `<div class="p-2 rounded-lg bg-amber-500/10 border border-amber-500/25 text-[9px] text-amber-700 dark:text-amber-300 font-mono">
                <i class="fa-solid fa-wand-magic-sparkles mr-1 ml-1"></i> ${isAr ? 'وضع المحتوى المخصص مفعل (اكتب محتوى ليظهر هنا)' : 'Custom Rich Content Enabled (enter content to preview)'}
            </div>`;
        }
        const safe = bzSanitizePreviewHtml(activeHtml);
        const scopeTag = (mode === 'mobile' && mobileHtml.trim())
            ? (isAr ? 'نسخة الموبايل' : 'MOBILE OVERRIDE')
            : (isAr ? 'محتوى مخصص نشط' : 'BESPOKE CONTENT LIVE');
        return `<div class="p-2.5 rounded-lg bg-amber-500/10 border border-amber-500/30 space-y-1.5">
            <div class="flex items-center justify-between text-[9px] font-mono font-bold text-amber-700 dark:text-amber-300 uppercase">
                <span><i class="fa-solid fa-wand-magic-sparkles mr-1 ml-1"></i> ${scopeTag}</span>
            </div>
            <div class="text-[10px] leading-relaxed text-slate-700 dark:text-slate-200 break-words">${safe}</div>
        </div>`;
    }

    function bzRenderSectionBodyHtml(secKey, data, lang, mode) {
        const isAr = lang === 'ar';
        const sConf = data[secKey] || {};
        const meta = bzSectionMeta[secKey] || {};
        const basics = bzGetLiveProductBasics();

        if (['dossier', 'sec1', 'sec2', 'sec3', 'sec4', 'sec5', 'sec6'].includes(secKey) && bzIsTruthyFlag(sConf.custom_content_enabled, false)) {
            return bzRenderCustomContentBlock(sConf, lang, mode);
        }

        if (secKey === 'hero_overlays') {
            const hh = data.hero_header || {};
            const wmEnabled = bzIsTruthyFlag(sConf.watermark_enabled, true);
            const wmText = bzPickLang(sConf, 'watermark', lang, 'A Sharper You', 'نسخة أكثر صفاءً');
            const badges = bzCompactList(sConf.badges).filter(b => (b.text_en || b.text_ar || '').trim() !== '');
            const backTxt = bzPickLang(hh, 'back_to_products', lang, 'BACK TO PRODUCTS', 'العودة لكتالوج المستحضرات');
            const revTxt = bzPickLang(hh, 'reviews_label', lang, 'Verified Clinical Reviews', 'تقييم سريري معتمد');
            const skuLbl = bzPickLang(hh, 'sku_label', lang, 'SKU:', 'رمز المنتج:');

            let html = `<div class="space-y-2">
                <div class="flex flex-wrap items-center gap-1.5 text-[9px] font-mono">
                    <span class="px-2 py-0.5 rounded bg-sky-500/10 text-sky-700 dark:text-sky-300 border border-sky-500/20"><i class="fa-solid fa-arrow-left mr-1"></i>${bzEscapeHtml(backTxt)}</span>
                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">${bzEscapeHtml(skuLbl)} ${bzEscapeHtml(basics.sku)}</span>
                    <span class="px-2 py-0.5 rounded bg-amber-500/10 text-amber-700 dark:text-amber-300">★ ${bzEscapeHtml(revTxt)}</span>
                </div>`;
            if (wmEnabled) {
                html += `<div class="px-2.5 py-1.5 rounded-lg bg-slate-100/80 dark:bg-[#031827] border border-dashed border-sky-500/30 text-center text-[10px] font-black tracking-widest uppercase text-slate-400 dark:text-slate-500">${bzEscapeHtml(wmText)}</div>`;
            }
            if (badges.length) {
                html += `<div class="flex flex-wrap gap-1.5">` + badges.map(b => {
                    const txt = bzPickLang(b, 'text', lang);
                    return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-700 dark:text-sky-300 text-[9px] font-bold border border-sky-500/25">
                        <i class="fa-solid ${bzEscapeHtml(b.icon || 'fa-circle-check')} text-[8px]"></i>
                        <span>${bzEscapeHtml(txt)}</span>
                        <span class="opacity-60 font-mono text-[8px]">(${bzEscapeHtml(b.position || 'top_right')})</span>
                    </span>`;
                }).join('') + `</div>`;
            } else {
                html += `<div class="text-[9px] text-slate-400 italic">${isAr ? 'لا توجد شارات عائمة مخصصة حالياً' : 'No custom floating badges configured'}</div>`;
            }
            html += `</div>`;
            return html;
        }

        if (secKey === 'protocol_durations') {
            const heading = bzPickLang(sConf, 'heading', lang, 'SELECT PROTOCOL DURATION:', 'اختر خطة البروتوكول العلاجي:');
            const sub = bzPickLang(sConf, 'subheading', lang, 'Controlled Protocol Pricing', 'تسعير بروتوكولي مدروس');
            const tiers = bzCompactList(sConf.tiers).filter(t => (t.title_en || t.title_ar || '').trim() !== '');
            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[9px] font-mono font-black uppercase text-teal-700 dark:text-teal-300">${bzEscapeHtml(heading)}</span>
                    <span class="text-[9px] text-slate-400">${bzEscapeHtml(sub)}</span>
                </div>`;
            if (tiers.length) {
                html += `<div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">` + tiers.map(t => {
                    const tTitle = bzPickLang(t, 'title', lang);
                    const mult = Math.max(1, parseInt(t.multiplier, 10) || 1);
                    const discVal = parseFloat(t.discount_value) || 0;
                    const baseTotal = basics.effectivePrice * mult;
                    const finalTotal = Math.max(0, t.discount_type === 'fixed' ? (baseTotal - discVal) : (baseTotal * (1 - Math.min(100, discVal) / 100)));
                    const badge = bzPickLang(t, 'badge', lang);
                    const rec = bzIsTruthyFlag(t.is_recommended, false);
                    return `<div class="p-2 rounded-lg border ${rec ? 'border-teal-500 bg-teal-500/10' : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#031827]'} space-y-0.5">
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-bold text-[10px] text-slate-800 dark:text-white truncate">${bzEscapeHtml(tTitle)}</span>
                            ${badge ? `<span class="px-1.5 py-0.5 rounded bg-teal-600 text-white text-[8px] font-mono font-bold shrink-0">${bzEscapeHtml(badge)}</span>` : ''}
                        </div>
                        <div class="flex items-center justify-between text-[9px] font-mono">
                            <span class="text-slate-500 dark:text-slate-400">×${mult}</span>
                            <span class="font-black text-teal-700 dark:text-teal-300">${bzEscapeHtml(bzFormatPreviewCurrency(finalTotal))}</span>
                        </div>
                    </div>`;
                }).join('') + `</div>`;
            } else {
                html += `<div class="text-[9px] text-slate-400 italic">${isAr ? 'يستخدم خطط المدة الافتراضية للمتجر' : 'Using default storefront duration tiers'}</div>`;
            }
            html += `</div>`;
            return html;
        }

        if (secKey === 'dossier') {
            const expandTxt = bzPickLang(sConf, 'expand_all', lang, 'Expand All', 'توسيع الكل');
            const collapseTxt = bzPickLang(sConf, 'collapse_all', lang, 'Collapse All', 'طي الكل');
            return `<div class="flex items-center justify-between gap-2 flex-wrap">
                <span class="text-[9px] text-slate-500 dark:text-slate-400">${bzEscapeHtml(isAr ? meta.description_ar : meta.description_en)}</span>
                <div class="flex items-center gap-1 text-[9px] font-bold">
                    <span class="px-2 py-0.5 rounded border border-sky-500/30 text-sky-700 dark:text-sky-300">${bzEscapeHtml(expandTxt)}</span>
                    <span class="px-2 py-0.5 rounded border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300">${bzEscapeHtml(collapseTxt)}</span>
                </div>
            </div>`;
        }

        if (secKey === 'sec1') {
            const tag = bzPickLang(sConf, 'section_tag', lang, 'SECTION 01', 'القسم 01');
            const countLbl = bzPickLang(sConf, 'pill_count_label', lang, 'Bio-Actives', 'مركبات نشطة');
            const purityTag = bzPickLang(sConf, 'purity_tag', lang, '99%+ PURE', 'نقاء 99%+');
            const intro = bzPickLang(sConf, 'intro', lang);
            const useCustom = bzIsTruthyFlag(sConf.use_custom_items, false);
            const customItems = bzCompactList(sConf.items).filter(i => (i.compound_en || i.compound_ar || '').trim() !== '');
            const items = (useCustom && customItems.length) ? customItems : bzCompactList(bzProductFallbacks.ingredients);
            const qBadges = bzCompactList(sConf.quality_badges).filter(b => (b.text_en || b.text_ar || '').trim() !== '');

            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between gap-1 text-[9px] font-mono">
                    <span class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-bold">${bzEscapeHtml(tag)}</span>
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold">${items.length} ${bzEscapeHtml(countLbl)} · ${bzEscapeHtml(purityTag)}</span>
                </div>`;
            if (intro) html += `<p class="text-[10px] text-slate-600 dark:text-slate-300 leading-snug">${bzEscapeHtml(intro)}</p>`;
            if (items.length) {
                html += `<div class="grid grid-cols-1 gap-1">` + items.slice(0, 4).map(it => {
                    const name = isAr ? (it.compound_ar || it.name_ar || it.compound_en || it.name_en || '') : (it.compound_en || it.name_en || it.compound_ar || it.name_ar || '');
                    const dose = it.potency || it.dose || '';
                    return `<div class="flex items-center justify-between px-2 py-1 rounded-lg bg-slate-50 dark:bg-[#031827] border border-slate-200/70 dark:border-slate-700/70">
                        <span class="font-bold text-slate-800 dark:text-slate-100 truncate">${bzEscapeHtml(name)}</span>
                        ${dose ? `<span class="font-mono text-[9px] text-emerald-600 dark:text-emerald-400 font-bold shrink-0">${bzEscapeHtml(dose)}</span>` : ''}
                    </div>`;
                }).join('') + (items.length > 4 ? `<div class="text-[9px] text-slate-400 font-mono">+${items.length - 4} more</div>` : '') + `</div>`;
            }
            if (qBadges.length) {
                html += `<div class="flex flex-wrap gap-1 pt-1 border-t border-slate-100 dark:border-slate-800">` + qBadges.map(qb =>
                    `<span class="px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-[9px] font-bold"><i class="fa-solid ${bzEscapeHtml(qb.icon || 'fa-check-double')} mr-0.5"></i> ${bzEscapeHtml(bzPickLang(qb, 'text', lang))}</span>`
                ).join('') + `</div>`;
            }
            html += `</div>`;
            return html;
        }

        if (secKey === 'sec2') {
            const tag = bzPickLang(sConf, 'section_tag', lang, 'SECTION 02', 'القسم 02');
            const countLbl = bzPickLang(sConf, 'pill_count_label', lang, 'Core Outcomes', 'محاور رئيسية');
            const intro = bzPickLang(sConf, 'intro', lang);
            const timelineHead = bzPickLang(sConf, 'timeline_heading', lang, 'Progressive Biological Timeline:', 'مراحل التراكم الحيوي:');
            const useCustomBen = bzIsTruthyFlag(sConf.use_custom_benefits, false);
            const customBens = bzCompactList(sConf.benefits).map(b => typeof b === 'string' ? b : bzPickLang(b, 'text', lang)).filter(Boolean);
            const fallbackBens = isAr ? bzCompactList(bzProductFallbacks.benefits_ar) : bzCompactList(bzProductFallbacks.benefits_en);
            const benefits = (useCustomBen && customBens.length) ? customBens : fallbackBens;
            const phases = bzCompactList(sConf.phases).filter(p => (p.title_en || p.title_ar || p.phase_label_en || p.phase_label_ar || '').trim() !== '');

            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between text-[9px] font-mono">
                    <span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-700 dark:text-amber-300 font-bold">${bzEscapeHtml(tag)}</span>
                    <span class="text-slate-500 dark:text-slate-400 font-bold">${benefits.length} ${bzEscapeHtml(countLbl)}</span>
                </div>`;
            if (intro) html += `<p class="text-[10px] text-slate-600 dark:text-slate-300">${bzEscapeHtml(intro)}</p>`;
            if (benefits.length) {
                html += `<ul class="space-y-1">` + benefits.slice(0, 4).map(b =>
                    `<li class="flex items-start gap-1.5 text-[10px] text-slate-700 dark:text-slate-200"><i class="fa-solid fa-check text-emerald-500 mt-0.5 text-[9px]"></i><span>${bzEscapeHtml(b)}</span></li>`
                ).join('') + `</ul>`;
            }
            if (phases.length) {
                html += `<div class="pt-1 border-t border-slate-100 dark:border-slate-800 space-y-1">
                    <div class="text-[9px] font-bold text-amber-700 dark:text-amber-300">${bzEscapeHtml(timelineHead)}</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1">` + phases.slice(0, 3).map(ph =>
                        `<div class="p-1.5 rounded bg-slate-50 dark:bg-[#031827] border border-slate-200/70 dark:border-slate-700/70">
                            <div class="text-[8px] font-mono font-bold text-amber-600 dark:text-amber-400 truncate">${bzEscapeHtml(bzPickLang(ph, 'phase_label', lang, ph.phase_label || ''))}</div>
                            <div class="text-[9px] font-bold text-slate-800 dark:text-white truncate">${bzEscapeHtml(bzPickLang(ph, 'title', lang))}</div>
                        </div>`
                    ).join('') + `</div></div>`;
            }
            html += `</div>`;
            return html;
        }

        if (secKey === 'sec3') {
            const tag = bzPickLang(sConf, 'section_tag', lang, 'SECTION 03', 'القسم 03');
            const doseBadge = bzPickLang(sConf, 'dose_badge', lang);
            const dirLabel = bzPickLang(sConf, 'directive_label', lang, 'Primary Administration Directive:', 'الإرشاد السريري المباشر:');
            const useCustomDir = bzIsTruthyFlag(sConf.use_custom_directive, false);
            const customDir = bzPickLang(sConf, 'primary_directive', lang);
            const dirText = (useCustomDir && customDir) ? customDir : (isAr ? (basics.usage_ar || basics.usage_en) : (basics.usage_en || basics.usage_ar));
            const cards = bzCompactList(sConf.cards).filter(c => (c.title_en || c.title_ar || '').trim() !== '');

            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between gap-1 text-[9px] font-mono">
                    <span class="px-1.5 py-0.5 rounded bg-sky-500/15 text-sky-700 dark:text-sky-300 font-bold">${bzEscapeHtml(tag)}</span>
                    ${doseBadge ? `<span class="px-1.5 py-0.5 rounded bg-sky-500/10 text-sky-700 dark:text-sky-300 font-bold truncate">${bzEscapeHtml(doseBadge)}</span>` : ''}
                </div>`;
            if (dirText) {
                html += `<div class="p-2 rounded-lg bg-sky-500/10 border border-sky-500/20 space-y-0.5">
                    <div class="text-[9px] font-bold text-sky-700 dark:text-sky-300">${bzEscapeHtml(dirLabel)}</div>
                    <div class="text-[10px] text-slate-700 dark:text-slate-200 line-clamp-2">${bzEscapeHtml(dirText)}</div>
                </div>`;
            }
            if (cards.length) {
                html += `<div class="grid grid-cols-2 gap-1">` + cards.slice(0, 4).map(c =>
                    `<div class="p-1.5 rounded bg-slate-50 dark:bg-[#031827] border border-slate-200/70 dark:border-slate-700/70">
                        <div class="text-[9px] font-bold text-slate-800 dark:text-white truncate"><i class="fa-solid ${bzEscapeHtml(c.icon || 'fa-circle-check')} text-sky-500 mr-1"></i>${bzEscapeHtml(bzPickLang(c, 'title', lang))}</div>
                    </div>`
                ).join('') + `</div>`;
            }
            html += `</div>`;
            return html;
        }

        if (secKey === 'sec4') {
            const tag = bzPickLang(sConf, 'section_tag', lang, 'SECTION 04', 'القسم 04');
            const pill = bzPickLang(sConf, 'pill_label', lang, 'Precision Pathways', 'مسارات حيوية دقيقة');
            const useCustomMech = bzIsTruthyFlag(sConf.use_custom_mechanism, false);
            const customMech = bzPickLang(sConf, 'mechanism', lang);
            const mech = (useCustomMech && customMech) ? customMech : basics.clinical_mechanism;
            const pathways = bzCompactList(sConf.pathways).filter(p => (p.title_en || p.title_ar || '').trim() !== '');
            const note = bzPickLang(sConf, 'research_note', lang);
            const diagram = (sConf.diagram_image || '').trim();

            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between text-[9px] font-mono">
                    <span class="px-1.5 py-0.5 rounded bg-purple-500/15 text-purple-700 dark:text-purple-300 font-bold">${bzEscapeHtml(tag)}</span>
                    <span class="px-1.5 py-0.5 rounded bg-purple-500/10 text-purple-700 dark:text-purple-300 font-bold">${bzEscapeHtml(pill)}</span>
                </div>`;
            if (mech) html += `<p class="text-[10px] text-slate-700 dark:text-slate-200 line-clamp-2">${bzEscapeHtml(mech)}</p>`;
            if (diagram) html += `<div class="text-[9px] font-mono text-purple-600 dark:text-purple-300 truncate"><i class="fa-solid fa-image mr-1"></i>${bzEscapeHtml(diagram)}</div>`;
            if (pathways.length) {
                html += `<div class="grid grid-cols-1 sm:grid-cols-2 gap-1">` + pathways.slice(0, 4).map(pw =>
                    `<div class="p-1.5 rounded bg-slate-50 dark:bg-[#031827] border border-purple-500/20">
                        <div class="text-[9px] font-bold text-slate-800 dark:text-white truncate">${bzEscapeHtml(bzPickLang(pw, 'title', lang))}</div>
                    </div>`
                ).join('') + `</div>`;
            }
            if (note) html += `<div class="p-1.5 rounded bg-purple-500/10 border border-purple-500/20 text-[9px] text-purple-800 dark:text-purple-200 line-clamp-2">${bzEscapeHtml(note)}</div>`;
            html += `</div>`;
            return html;
        }

        if (secKey === 'sec5') {
            const tag = bzPickLang(sConf, 'section_tag', lang, 'SECTION 05', 'القسم 05');
            const pill = bzPickLang(sConf, 'pill_label', lang, 'cGMP Verified', 'معايير أمان معتمدة');
            const warnTitle = bzPickLang(sConf, 'warning_box_title', lang, 'Medical Advisory & Precautions:', 'تنبيه سريري وإرشادات الحفظ:');
            const contraTitle = bzPickLang(sConf, 'contraindications_title', lang, 'Contraindications & Allergens:', 'موانع الاستعمال ومسببات الحساسية:');
            const useCustomSafe = bzIsTruthyFlag(sConf.use_custom_safety, false);
            const warnTxt = (useCustomSafe && bzPickLang(sConf, 'warnings', lang)) ? bzPickLang(sConf, 'warnings', lang) : basics.warnings;
            const contraTxt = (useCustomSafe && bzPickLang(sConf, 'contraindications', lang)) ? bzPickLang(sConf, 'contraindications', lang) : basics.contraindications;
            const pBadges = bzCompactList(sConf.purity_badges).filter(b => (b.text_en || b.text_ar || '').trim() !== '');

            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between text-[9px] font-mono">
                    <span class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-bold">${bzEscapeHtml(tag)}</span>
                    <span class="px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-bold">${bzEscapeHtml(pill)}</span>
                </div>`;
            if (warnTxt) {
                html += `<div class="p-2 rounded-lg bg-amber-500/10 border border-amber-500/25 space-y-0.5">
                    <div class="text-[9px] font-bold text-amber-700 dark:text-amber-300">${bzEscapeHtml(warnTitle)}</div>
                    <div class="text-[10px] text-slate-700 dark:text-slate-200 line-clamp-2">${bzEscapeHtml(warnTxt)}</div>
                </div>`;
            }
            if (contraTxt) {
                html += `<div class="p-2 rounded-lg bg-rose-500/10 border border-rose-500/25 space-y-0.5">
                    <div class="text-[9px] font-bold text-rose-700 dark:text-rose-300">${bzEscapeHtml(contraTitle)}</div>
                    <div class="text-[10px] text-slate-700 dark:text-slate-200 line-clamp-2">${bzEscapeHtml(contraTxt)}</div>
                </div>`;
            }
            if (pBadges.length) {
                html += `<div class="flex flex-wrap gap-1">` + pBadges.map(pb =>
                    `<span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#031827] border border-slate-200 dark:border-slate-700 text-[9px] font-bold text-slate-700 dark:text-slate-200">${bzEscapeHtml(bzPickLang(pb, 'text', lang))}</span>`
                ).join('') + `</div>`;
            }
            html += `</div>`;
            return html;
        }

        if (secKey === 'sec6') {
            const tag = bzPickLang(sConf, 'section_tag', lang, 'SECTION 06', 'القسم 06');
            const pill = bzPickLang(sConf, 'pill_label', lang, 'Technical Data', 'بيانات المنتج');
            const certs = bzCompactList(sConf.certificates).filter(c => (c.name_en || c.name_ar || '').trim() !== '');
            const sp = sConf.specs || {};
            const rows = [
                [bzPickLang(sp, 'supply_volume_label', lang, 'Supply Volume:', 'حجم العبوة:'), bzPickLang(sp, 'supply_volume', lang, basics.package_size, basics.package_size)],
                [bzPickLang(sp, 'sku_label', lang, 'Product SKU:', 'رمز المنتج:'), basics.sku],
                [bzPickLang(sp, 'facility_standards_label', lang, 'Facility:', 'جهة التصنيع:'), bzPickLang(sp, 'facility_standards', lang, 'cGMP & FDA Registered', 'منشأة معتمدة cGMP')],
                [bzPickLang(sp, 'delivery_matrix_label', lang, 'Matrix:', 'الكبسولة:'), bzPickLang(sp, 'delivery_matrix', lang, 'Enteric Veg Capsule', 'كبسولات نباتية')],
                [bzPickLang(sp, 'shelf_life_label', lang, 'Shelf Life:', 'الصلاحية:'), bzPickLang(sp, 'shelf_life', lang, '24 Months Unopened', '24 شهراً')],
            ];

            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between text-[9px] font-mono">
                    <span class="px-1.5 py-0.5 rounded bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 font-bold">${bzEscapeHtml(tag)}</span>
                    <span class="px-1.5 py-0.5 rounded bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 font-bold">${bzEscapeHtml(pill)}</span>
                </div>`;
            if (certs.length) {
                html += `<div class="flex flex-wrap gap-1">` + certs.map(c =>
                    `<span class="px-2 py-0.5 rounded bg-indigo-500/10 border border-indigo-500/20 text-[9px] font-bold text-indigo-700 dark:text-indigo-300"><i class="fa-solid ${bzEscapeHtml(c.icon || 'fa-award')} mr-0.5"></i> ${bzEscapeHtml(bzPickLang(c, 'name', lang))}${c.standard ? ' · ' + bzEscapeHtml(c.standard) : ''}</span>`
                ).join('') + `</div>`;
            }
            html += `<div class="grid grid-cols-1 gap-1">` + rows.map(([k, v]) =>
                `<div class="flex items-center justify-between gap-2 px-2 py-1 rounded bg-slate-50 dark:bg-[#031827] border border-slate-200/70 dark:border-slate-700/70 text-[9px]">
                    <span class="text-slate-500 dark:text-slate-400 truncate">${bzEscapeHtml(k)}</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100 truncate">${bzEscapeHtml(v)}</span>
                </div>`
            ).join('') + `</div></div>`;
            return html;
        }

        if (secKey === 'buy_box') {
            const stockTxt = bzPickLang(sConf, 'stock_status', lang, 'In Stock • Cold-Chain Ready', 'متوفر • جاهز للشحن المبرد');
            const saveBadge = bzPickLang(sConf, 'save_badge', lang);
            const qtyLbl = bzPickLang(sConf, 'qty_label', lang, 'Qty:', 'الكمية:');
            const addBtn = bzPickLang(sConf, 'btn_add_cart', lang, 'Add to Cart', 'إضافة إلى السلة');
            const showBuyNow = bzIsTruthyFlag(sConf.show_buy_now, false);
            const buyNowBtn = bzPickLang(sConf, 'btn_buy_now', lang, 'Instant Buy Now', 'شراء سريع الآن');
            const ctaSub = bzPickLang(sConf, 'cta_subtext', lang);
            const guarTitle = bzPickLang(sConf, 'guarantee_title', lang, 'Guarantee:', 'الضمان:');
            const guarTxt = bzPickLang(sConf, 'guarantee_text', lang, (sConf.guarantee_days || 30) + '-Day Refund', (sConf.guarantee_days || 30) + ' يوماً استرداد');
            const tBadges = bzCompactList(sConf.trust_badges).filter(b => (b.text_en || b.text_ar || '').trim() !== '');

            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <span class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400"><i class="fa-solid fa-circle-check mr-1"></i>${bzEscapeHtml(stockTxt)}</span>
                    ${saveBadge ? `<span class="px-1.5 py-0.5 rounded bg-rose-500/15 text-rose-600 dark:text-rose-300 text-[9px] font-mono font-bold">${bzEscapeHtml(saveBadge)}</span>` : ''}
                </div>
                <div class="flex items-center gap-1.5">
                    <span id="simCartBtnText" class="px-2.5 py-1.5 rounded-lg bg-[#0A4F78] text-white font-bold flex-1 text-center text-[10px] truncate">${bzEscapeHtml(addBtn)}</span>
                    <span class="px-2 py-1.5 rounded-lg bg-slate-100 dark:bg-[#031827] border border-slate-200 dark:border-slate-700 font-mono text-[9px] text-slate-700 dark:text-slate-200">${bzEscapeHtml(qtyLbl)} 1</span>
                </div>`;
            if (showBuyNow) {
                html += `<div class="px-2.5 py-1.5 rounded-lg bg-[#67B34A] text-white font-bold text-center text-[10px]">${bzEscapeHtml(buyNowBtn)}</div>`;
            }
            if (ctaSub) {
                html += `<div class="text-[9px] text-center text-slate-500 dark:text-slate-400">${bzEscapeHtml(ctaSub)}</div>`;
            }
            html += `<div class="flex items-center justify-between px-2 py-1 rounded bg-emerald-500/10 border border-emerald-500/20 text-[9px]">
                <span class="text-slate-600 dark:text-slate-300">${bzEscapeHtml(guarTitle)}</span>
                <span class="font-bold text-emerald-700 dark:text-emerald-300">${bzEscapeHtml(guarTxt)}</span>
            </div>`;
            if (tBadges.length) {
                html += `<div class="flex flex-wrap gap-1">` + tBadges.map(tb =>
                    `<span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#031827] text-[9px] font-bold text-slate-600 dark:text-slate-300"><i class="fa-solid ${bzEscapeHtml(tb.icon || 'fa-check-double')} text-emerald-500 mr-0.5"></i>${bzEscapeHtml(bzPickLang(tb, 'text', lang))}</span>`
                ).join('') + `</div>`;
            }
            html += `</div>`;
            return html;
        }

        if (secKey === 'related') {
            const b = sConf.bundle || {};
            const bEnabled = bzIsTruthyFlag(b.enabled, false);
            const exploreTxt = bzPickLang(sConf, 'explore_all', lang, 'EXPLORE ALL', 'عرض المتجر كاملاً');
            const gradeLbl = bzPickLang(sConf, 'card_grade_label', lang, 'Clinical Grade', 'نقاء سريري');
            const cardCta = bzPickLang(sConf, 'card_cta', lang, 'VIEW CLINICAL FILE', 'عرض ملف المستحضر');

            let html = `<div class="space-y-2">`;
            if (bEnabled) {
                const bBadge = bzPickLang(b, 'badge', lang, 'Optimal Synergistic Protocol', 'البروتوكول التكاملي الموصى به');
                const bTitle = bzPickLang(b, 'title', lang, 'Recommended Synergistic Bundle', 'بروتوكول التكامل الحيوي');
                const bCta = bzPickLang(b, 'cta_text', lang, 'Add Complete Protocol to Cart', 'إضافة البروتوكول بالكامل للسلة');
                const discVal = parseFloat(b.discount_value) || 0;
                const saveTxt = (b.discount_type === 'fixed')
                    ? `SAVE ${bzFormatPreviewCurrency(discVal)}`
                    : `SAVE ${discVal}%`;
                const selCount = document.querySelectorAll('input[name="section_settings[related][bundle][product_ids][]"]:checked').length;
                html += `<div class="p-2.5 rounded-lg bg-pink-500/10 border border-pink-500/30 space-y-1.5" id="simBundlePreviewBox">
                    <div class="flex items-center justify-between gap-1 text-[9px] font-bold text-pink-600 dark:text-pink-300">
                        <span id="simBundleBadgeText" class="truncate">${bzEscapeHtml(bBadge)}</span>
                        <span class="font-mono shrink-0" id="simBundleSaveBadge">${bzEscapeHtml(saveTxt)}</span>
                    </div>
                    <div class="text-[10px] font-black text-slate-800 dark:text-white">${bzEscapeHtml(bTitle)} <span class="font-mono text-[9px] text-pink-500">(1 + ${selCount})</span></div>
                    <div class="px-2 py-1 rounded bg-pink-600 text-white text-center text-[9px] font-bold">${bzEscapeHtml(bCta)}</div>
                </div>`;
            }
            html += `<div class="flex items-center justify-between text-[9px] text-slate-500 dark:text-slate-400">
                <span>${bzEscapeHtml(gradeLbl)} · ${bzEscapeHtml(cardCta)}</span>
                <span class="font-mono font-bold text-sky-600 dark:text-sky-400">${bzEscapeHtml(exploreTxt)} →</span>
            </div></div>`;
            return html;
        }

        if (secKey === 'footer') {
            const tagline = bzPickLang(sConf, 'tagline', lang, 'Science-backed longevity supplements.', 'تركيبات غذائية مدعومة بالأبحاث السريرية.');
            const ctaEnabled = bzIsTruthyFlag(sConf.cta_enabled, false);
            const ctaTitle = bzPickLang(sConf, 'cta_title', lang, 'Longevity Medical Consultation', 'استشارة صيدلانية متخصصة');
            const ctaBtn = bzPickLang(sConf, 'cta_btn_text', lang, 'Consult Pharmacist', 'تواصل مع الصيدلي');
            const showDisc = bzIsTruthyFlag(sConf.show_disclaimer, true);
            const discTxt = bzPickLang(sConf, 'disclaimer', lang, 'Dietary supplement. Consult your physician.', 'مكمل غذائي. يرجى استشارة الطبيب.');
            const theme = sConf.theme || 'default';

            let html = `<div class="space-y-2">
                <div class="flex items-center justify-between text-[9px] font-mono">
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#031827] text-slate-600 dark:text-slate-300">THEME: ${bzEscapeHtml(theme.toUpperCase())}</span>
                    <div class="flex items-center gap-1">
                        ${bzIsTruthyFlag(sConf.show_social_links, true) ? '<span class="px-1 py-0.5 rounded bg-sky-500/15 text-sky-600 dark:text-sky-300">Social</span>' : ''}
                        ${bzIsTruthyFlag(sConf.show_explore_links, true) ? '<span class="px-1 py-0.5 rounded bg-sky-500/15 text-sky-600 dark:text-sky-300">Explore</span>' : ''}
                        ${bzIsTruthyFlag(sConf.show_support_links, true) ? '<span class="px-1 py-0.5 rounded bg-sky-500/15 text-sky-600 dark:text-sky-300">Support</span>' : ''}
                    </div>
                </div>`;
            if (ctaEnabled) {
                html += `<div class="p-2 rounded-lg bg-emerald-500/10 border border-emerald-500/25 flex items-center justify-between gap-2">
                    <span class="text-[9px] font-bold text-emerald-800 dark:text-emerald-200 truncate">${bzEscapeHtml(ctaTitle)}</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-600 text-white text-[8px] font-bold shrink-0">${bzEscapeHtml(ctaBtn)}</span>
                </div>`;
            }
            html += `<p class="text-[9px] text-slate-600 dark:text-slate-300 line-clamp-2">${bzEscapeHtml(tagline)}</p>`;
            if (showDisc) {
                html += `<div class="p-1.5 rounded bg-amber-500/10 border border-amber-500/20 text-[8px] text-amber-800 dark:text-amber-200 line-clamp-2">${bzEscapeHtml(discTxt)}</div>`;
            }
            html += `</div>`;
            return html;
        }

        return bzEscapeHtml(isAr ? (meta.description_ar || '') : (meta.description_en || ''));
    }

    function syncCustomBlocksPreview(data, lang, mode) {
        const container = document.getElementById('simCustomBlocksList');
        if (!container) return;
        const blocks = bzCompactList(data.custom_blocks).filter(b => (b.title_en || b.title_ar || '').trim() !== '');
        if (!blocks.length) {
            container.innerHTML = '';
            return;
        }

        container.innerHTML = blocks.map((blk, idx) => {
            const enD = bzIsTruthyFlag(blk.enabled_desktop, true);
            const enM = bzIsTruthyFlag(blk.enabled_mobile, true);
            const visible = (mode === 'desktop') ? enD : enM;
            const title = bzPickLang(blk, 'title', lang, 'Custom Block #' + (idx + 1), 'قسم مخصص #' + (idx + 1));
            const sub = bzPickLang(blk, 'subtitle', lang);
            const type = (blk.type || 'faq').toLowerCase();
            const items = bzCompactList(blk.items);
            let body = '';

            if (type === 'rich_text') {
                const raw = lang === 'ar' ? (blk.content_ar || blk.content_en || '') : (blk.content_en || blk.content_ar || '');
                body = raw.trim()
                    ? `<div class="text-[10px] text-slate-600 dark:text-slate-300 break-words">${bzSanitizePreviewHtml(raw)}</div>`
                    : `<div class="text-[9px] text-slate-400 italic">${lang === 'ar' ? 'محتوى نصي فارغ' : 'Empty rich text block'}</div>`;
            } else if (type === 'features_grid') {
                body = items.length
                    ? `<div class="grid grid-cols-1 sm:grid-cols-2 gap-1">` + items.slice(0, 4).map(it =>
                        `<div class="p-1.5 rounded bg-slate-50 dark:bg-[#031827] border border-slate-200/70 dark:border-slate-700/70">
                            <div class="text-[9px] font-bold text-slate-800 dark:text-white truncate">${bzEscapeHtml(bzPickLang(it, 'title', lang))}</div>
                            <div class="text-[8px] text-slate-500 dark:text-slate-400 line-clamp-1">${bzEscapeHtml(bzPickLang(it, 'description', lang))}</div>
                        </div>`
                    ).join('') + `</div>`
                    : `<div class="text-[9px] text-slate-400 italic">${lang === 'ar' ? 'لا توجد بطاقات مضافة بعد' : 'No feature cards yet'}</div>`;
            } else {
                body = items.length
                    ? `<div class="space-y-1">` + items.slice(0, 4).map(it => {
                        const q = lang === 'ar' ? (it.question_ar || it.q_ar || it.question_en || it.q_en || '') : (it.question_en || it.q_en || it.question_ar || it.q_ar || '');
                        const a = lang === 'ar' ? (it.answer_ar || it.a_ar || it.answer_en || it.a_en || '') : (it.answer_en || it.a_en || it.answer_ar || it.a_ar || '');
                        return `<div class="p-1.5 rounded bg-slate-50 dark:bg-[#031827] border border-slate-200/70 dark:border-slate-700/70">
                            <div class="text-[9px] font-bold text-purple-700 dark:text-purple-300">${bzEscapeHtml(q)}</div>
                            ${a ? `<div class="text-[9px] text-slate-600 dark:text-slate-300 line-clamp-2">${bzEscapeHtml(a)}</div>` : ''}
                        </div>`;
                    }).join('') + `</div>`
                    : `<div class="text-[9px] text-slate-400 italic">${lang === 'ar' ? 'لا توجد أسئلة مضافة بعد' : 'No FAQ items yet'}</div>`;
            }

            return `<div class="rounded-xl bg-white dark:bg-[#062B49] border border-purple-500/30 overflow-hidden transition-all" style="opacity:${visible ? '1' : '0.4'};filter:${visible ? 'none' : 'grayscale(100%)'};">
                <div class="p-3 flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800/60">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-purple-500/15 text-purple-600 dark:text-purple-300 flex items-center justify-center text-[10px] shrink-0"><i class="fa-solid fa-cubes-stacked"></i></span>
                        <div class="min-w-0">
                            <div class="text-[8px] font-mono font-bold uppercase text-purple-600 dark:text-purple-300">${bzEscapeHtml(type)} BLOCK</div>
                            <div class="text-xs font-black text-slate-900 dark:text-white truncate">${bzEscapeHtml(title)}</div>
                            ${sub ? `<div class="text-[9px] text-slate-500 dark:text-slate-400 truncate">${bzEscapeHtml(sub)}</div>` : ''}
                        </div>
                    </div>
                    ${!visible ? '<span class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-rose-500/10 text-rose-500 font-bold">HIDDEN</span>' : ''}
                </div>
                <div class="p-3">${body}</div>
            </div>`;
        }).join('');
    }

    function setStudioPreviewMode(mode) {
        activeStudioMode = mode;
        const btnD = document.getElementById('btnPreviewDesktop');
        const btnM = document.getElementById('btnPreviewMobile');
        const simBody = document.getElementById('previewDeviceBody');

        if (mode === 'desktop') {
            if (btnD) btnD.className = 'px-2.5 py-1 rounded-md text-[10px] font-bold text-white bg-white/20 transition-all flex items-center gap-1 cursor-pointer';
            if (btnM) btnM.className = 'px-2.5 py-1 rounded-md text-[10px] font-bold text-white/80 hover:text-white transition-all flex items-center gap-1 cursor-pointer';
            simBody?.classList.remove('bz-preview-device', 'is-mobile-mode');
        } else {
            if (btnM) btnM.className = 'px-2.5 py-1 rounded-md text-[10px] font-bold text-white bg-white/20 transition-all flex items-center gap-1 cursor-pointer';
            if (btnD) btnD.className = 'px-2.5 py-1 rounded-md text-[10px] font-bold text-white/80 hover:text-white transition-all flex items-center gap-1 cursor-pointer';
            simBody?.classList.add('bz-preview-device', 'is-mobile-mode');
        }

        triggerStickyPreviewSync();
    }

    function toggleStudioPreviewLang() {
        activeStudioLang = activeStudioLang === 'en' ? 'ar' : 'en';
        const btn = document.getElementById('btnPreviewLang');
        if (btn) btn.textContent = activeStudioLang.toUpperCase();
        triggerStickyPreviewSync();
    }

    function toggleAllSimAccordions() {
        bzAllSimExpanded = !bzAllSimExpanded;
        document.querySelectorAll('#simSectionsList .sim-drawer').forEach(drawer => {
            drawer.classList.toggle('hidden', !bzAllSimExpanded);
            drawer.classList.toggle('block', bzAllSimExpanded);
        });
        document.querySelectorAll('#simSectionsList [id^="sim-chevron-"]').forEach(icon => {
            icon.classList.toggle('rotate-180', bzAllSimExpanded);
        });
        const iconEl = document.getElementById('iconSimExpandAll');
        const lblEl = document.getElementById('labelSimExpandAll');
        if (iconEl) iconEl.className = bzAllSimExpanded ? 'fa-solid fa-angles-up text-[9px]' : 'fa-solid fa-angles-down text-[9px]';
        if (lblEl) lblEl.textContent = bzAllSimExpanded ? (bzAdminIsAr ? 'طي الكل' : 'Close All') : (bzAdminIsAr ? 'فتح الكل' : 'Open All');
    }

    function syncSimulatorCard(secKey, liveData = null) {
        const simCard = document.getElementById('sim-sec-' + secKey);
        if (!simCard) return;

        const data = liveData || bzCollectLiveSectionSettings();
        const sConf = data[secKey] || {};
        const meta = bzSectionMeta[secKey] || {};

        const inputDesktop = document.getElementById('input-desktop-' + secKey);
        const inputMobile = document.getElementById('input-mobile-' + secKey);
        const isDesktop = inputDesktop ? inputDesktop.checked : bzIsTruthyFlag(sConf.enabled_desktop, true);
        const isMobile = inputMobile ? inputMobile.checked : bzIsTruthyFlag(sConf.enabled_mobile, true);

        simCard.dataset.desktop = isDesktop ? '1' : '0';
        simCard.dataset.mobile = isMobile ? '1' : '0';

        const isVisibleInCurrentMode = (activeStudioMode === 'desktop') ? isDesktop : isMobile;
        const hiddenBadge = simCard.querySelector('.sim-hidden-badge');

        if (isVisibleInCurrentMode) {
            simCard.style.opacity = '1';
            simCard.style.filter = 'none';
            if (hiddenBadge) hiddenBadge.classList.add('hidden');
        } else {
            simCard.style.opacity = '0.4';
            simCard.style.filter = 'grayscale(100%)';
            if (hiddenBadge) hiddenBadge.classList.remove('hidden');
        }

        const titleSource = secKey === 'protocol_durations'
            ? { title_en: sConf.title_en || sConf.heading_en || '', title_ar: sConf.title_ar || sConf.heading_ar || '', subtitle_en: sConf.subtitle_en || sConf.subheading_en || '', subtitle_ar: sConf.subtitle_ar || sConf.subheading_ar || '' }
            : sConf;
        const resolvedTitle = bzPickLang(titleSource, 'title', activeStudioLang, meta.default_title_en || meta.name_en || secKey, meta.default_title_ar || meta.name_ar || secKey);
        const resolvedBadge = bzPickLang(sConf, 'badge', activeStudioLang, meta.default_badge_en || '', meta.default_badge_ar || '');
        const resolvedSub = bzPickLang(titleSource, 'subtitle', activeStudioLang, '', '');

        const simTitle = document.getElementById('sim-title-' + secKey);
        const simBadge = document.getElementById('sim-badge-' + secKey);
        const simSub = document.getElementById('sim-subtitle-' + secKey);
        const simContent = document.getElementById('sim-content-' + secKey);

        if (simTitle) simTitle.textContent = resolvedTitle;
        if (simBadge) {
            simBadge.textContent = resolvedBadge;
            simBadge.classList.toggle('hidden', !resolvedBadge);
        }
        if (simSub) {
            simSub.textContent = resolvedSub;
            simSub.classList.toggle('hidden', !resolvedSub);
        }
        if (simContent) {
            simContent.innerHTML = bzRenderSectionBodyHtml(secKey, data, activeStudioLang, activeStudioMode);
        }
    }

    function syncPreviewTitle(secKey, title, lang) {
        const data = bzCollectLiveSectionSettings();
        syncAllLeftCardHeaders(data);
        syncSimulatorCard(secKey, data);
    }

    function syncAllPreviewTitles() {
        const data = bzCollectLiveSectionSettings();
        syncAllLeftCardHeaders(data);
    }

    function toggleSimAccordion(secKey) {
        const drawer = document.getElementById('sim-drawer-' + secKey);
        const icon = document.getElementById('sim-chevron-' + secKey);
        if (!drawer) return;

        const isHidden = drawer.classList.contains('hidden');
        if (isHidden) {
            drawer.classList.remove('hidden');
            drawer.classList.add('block');
            if (icon) icon.classList.add('rotate-180');
        } else {
            drawer.classList.add('hidden');
            drawer.classList.remove('block');
            if (icon) icon.classList.remove('rotate-180');
        }
    }

    function scheduleLivePreviewSync() {
        clearTimeout(bzLivePreviewDebounce);
        bzLivePreviewDebounce = setTimeout(() => {
            triggerStickyPreviewSync();
        }, 60);
    }

    window.bzRenderFullStorefrontPreviewHtml = function(lang, mode) {
        const targetLang = lang || activeStudioLang || 'en';
        const targetMode = mode || activeStudioMode || 'desktop';
        const data = bzCollectLiveSectionSettings();
        const isAr = targetLang === 'ar';

        const cardsHtml = Object.keys(bzSectionMeta).map((secKey) => {
            const meta = bzSectionMeta[secKey];
            const sConf = data[secKey] || {};
            const inputD = document.getElementById('input-desktop-' + secKey);
            const inputM = document.getElementById('input-mobile-' + secKey);
            const enD = inputD ? inputD.checked : bzIsTruthyFlag(sConf.enabled_desktop, true);
            const enM = inputM ? inputM.checked : bzIsTruthyFlag(sConf.enabled_mobile, true);
            const visible = targetMode === 'desktop' ? enD : enM;
            const titleSrc = secKey === 'protocol_durations'
                ? { title_en: sConf.title_en || sConf.heading_en || '', title_ar: sConf.title_ar || sConf.heading_ar || '', subtitle_en: sConf.subtitle_en || sConf.subheading_en || '', subtitle_ar: sConf.subtitle_ar || sConf.subheading_ar || '' }
                : sConf;
            const title = bzPickLang(titleSrc, 'title', targetLang, meta.default_title_en || meta.name_en, meta.default_title_ar || meta.name_ar);
            const badge = bzPickLang(sConf, 'badge', targetLang, meta.default_badge_en || '', meta.default_badge_ar || '');
            const sub = bzPickLang(titleSrc, 'subtitle', targetLang, '', '');
            const body = bzRenderSectionBodyHtml(secKey, data, targetLang, targetMode);

            return `<div class="rounded-xl bg-white dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 overflow-hidden" style="opacity:${visible ? '1' : '0.4'};filter:${visible ? 'none' : 'grayscale(100%)'};">
                <div class="p-3 flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] shrink-0" style="background-color:${meta.color_light};color:${meta.color};"><i class="fa-solid ${meta.icon}"></i></span>
                        <div class="min-w-0">
                            ${badge ? `<div class="text-[9px] font-mono font-bold uppercase text-slate-400 truncate">${bzEscapeHtml(badge)}</div>` : ''}
                            <div class="text-xs font-black text-slate-900 dark:text-white truncate">${bzEscapeHtml(title)}</div>
                            ${sub ? `<div class="text-[9px] text-slate-500 dark:text-slate-400 truncate">${bzEscapeHtml(sub)}</div>` : ''}
                        </div>
                    </div>
                    ${!visible ? `<span class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-rose-500/10 text-rose-500 font-bold">${isAr ? 'مخفي' : 'HIDDEN'}</span>` : ''}
                </div>
                <div class="p-3 text-[10px]">${body}</div>
            </div>`;
        }).join('');

        const blocks = bzCompactList(data.custom_blocks).filter(b => (b.title_en || b.title_ar || '').trim() !== '');
        const blocksHtml = blocks.map((blk, idx) => {
            const visible = targetMode === 'desktop' ? bzIsTruthyFlag(blk.enabled_desktop, true) : bzIsTruthyFlag(blk.enabled_mobile, true);
            const title = bzPickLang(blk, 'title', targetLang, 'Custom Block #' + (idx + 1), 'قسم مخصص #' + (idx + 1));
            const type = (blk.type || 'faq').toUpperCase();
            return `<div class="rounded-xl bg-white dark:bg-[#062B49] border border-purple-500/30 p-3" style="opacity:${visible ? '1' : '0.4'};">
                <div class="text-[9px] font-mono font-bold text-purple-600 dark:text-purple-300">${bzEscapeHtml(type)}</div>
                <div class="text-xs font-black text-slate-900 dark:text-white">${bzEscapeHtml(title)}</div>
            </div>`;
        }).join('');

        return `<div class="space-y-2.5" dir="${isAr ? 'rtl' : 'ltr'}">${cardsHtml}${blocksHtml}</div>`;
    };

    // ==========================================================
    // SECTION CONTENT & VISUAL ELEMENTS STUDIO CONTROLLER
    // ==========================================================
    const sectionBlueprints = {
        dossier: {
            en: `<div class="p-6 rounded-3xl bg-[#0A4F78]/5 dark:bg-[#062B49]/50 border border-[#0A4F78]/15 space-y-3">
  <div class="flex items-center gap-2">
    <span class="w-2.5 h-2.5 rounded-full bg-[#67B34A]"></span>
    <span class="text-xs font-mono font-bold uppercase tracking-wider text-[#0A4F78] dark:text-[#2A8FC2]">Master Monograph Overview</span>
  </div>
  <p class="text-xs sm:text-sm text-[#031827]/80 dark:text-[#F6F5EF]/80 font-medium leading-relaxed">
    Comprehensive pharmaceutical monograph and clinical protocol dossier for this advanced longevity formulation.
  </p>
</div>`,
            ar: `<div class="p-6 rounded-3xl bg-[#0A4F78]/5 dark:bg-[#062B49]/50 border border-[#0A4F78]/15 space-y-3" dir="rtl">
  <div class="flex items-center gap-2">
    <span class="w-2.5 h-2.5 rounded-full bg-[#67B34A]"></span>
    <span class="text-xs font-tajawal font-bold uppercase tracking-wider text-[#0A4F78] dark:text-[#2A8FC2]">نظرة عامة على الملف الطبي المعتمد</span>
  </div>
  <p class="text-xs sm:text-sm text-[#031827]/80 dark:text-[#F6F5EF]/80 font-medium leading-relaxed font-tajawal">
    الملف الدوائي والمواصفات السريرية المعتمدة لهذا المستحضر المتطور لدعم طول العمر والنشاط الخلوي.
  </p>
</div>`
        },
        sec1: {
            en: `<p class="text-xs sm:text-sm text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed font-medium mb-4">
  Every active bio-compound in this formulation is calibrated to therapeutic clinical thresholds using triple third-party HPLC verification, guaranteeing maximum cellular uptake and batch-to-batch consistency.
</p>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 hover:border-[#67B34A]/50 transition-colors">
    <div class="flex justify-between items-start gap-2">
      <span class="text-xs font-bold text-[#031827] dark:text-[#F6F5EF]">Active Bio-Compound Matrix</span>
      <span class="px-2.5 py-0.5 rounded-full bg-[#67B34A]/15 text-[#67B34A] text-[11px] font-mono font-black shrink-0">Standardized</span>
    </div>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-medium">Targeted cellular biological pathway and cellular energy support.</p>
    <div class="pt-2 border-t border-[#0A4F78]/10 flex items-center justify-between text-[10px] text-[#0A4F78] dark:text-[#2A8FC2] font-mono">
      <span><i class="fa-solid fa-seedling mr-1 text-[#67B34A]"></i> Botanical Bio-Active</span>
      <span>99%+ PURE</span>
    </div>
  </div>
</div>
<div class="mt-4 p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-white/5 border border-[#0A4F78]/10 flex flex-wrap gap-4 items-center justify-around text-xs font-bold text-[#0A4F78] dark:text-[#2A8FC2]">
  <span><i class="fa-solid fa-check-double text-[#67B34A] mr-1.5"></i> Triple HPLC Assayed</span>
  <span><i class="fa-solid fa-shield-virus text-[#67B34A] mr-1.5"></i> Heavy Metal Screened</span>
  <span><i class="fa-solid fa-dna text-[#67B34A] mr-1.5"></i> 100% Non-GMO & Vegan</span>
</div>`,
            ar: `<p class="text-xs sm:text-sm text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed font-medium mb-4 font-tajawal" dir="rtl">
  تخضع جميع المواد الفعالة في هذه التركيبة لمعايرة مخبرية دقيقة وفق دستور الأدوية العالمي، لضمان أعلى توافر حيوي وامتصاص خلوي دون أي شوائب اصطناعية.
</p>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" dir="rtl">
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 hover:border-[#67B34A]/50 transition-colors">
    <div class="flex justify-between items-start gap-2">
      <span class="text-xs font-bold text-[#031827] dark:text-[#F6F5EF] font-tajawal">مصفوفة المركبات النشطة المعتمدة</span>
      <span class="px-2.5 py-0.5 rounded-full bg-[#67B34A]/15 text-[#67B34A] text-[11px] font-mono font-black shrink-0">معياري</span>
    </div>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-medium font-tajawal">دعم الوظائف الحيوية الخلوية وتنشيط مسارات الطاقة الميتوكوندرية.</p>
    <div class="pt-2 border-t border-[#0A4F78]/10 flex items-center justify-between text-[10px] text-[#0A4F78] dark:text-[#2A8FC2] font-mono">
      <span><i class="fa-solid fa-seedling ml-1 text-[#67B34A]"></i> مستخلص نقي</span>
      <span>99%+ نقاء</span>
    </div>
  </div>
</div>
<div class="mt-4 p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-white/5 border border-[#0A4F78]/10 flex flex-wrap gap-4 items-center justify-around text-xs font-bold text-[#0A4F78] dark:text-[#2A8FC2]" dir="rtl">
  <span><i class="fa-solid fa-check-double text-[#67B34A] ml-1.5"></i> فحص HPLC ثلاثي</span>
  <span><i class="fa-solid fa-shield-virus text-[#67B34A] ml-1.5"></i> خالٍ من الملوثات</span>
  <span><i class="fa-solid fa-dna text-[#67B34A] ml-1.5"></i> نباتي غير معدل وراثياً</span>
</div>`
        },
        sec2: {
            en: `<div class="space-y-3 mb-5">
  <div class="flex items-start gap-3 p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/10">
    <span class="w-6 h-6 rounded-full bg-[#67B34A] text-white flex items-center justify-center shrink-0 text-xs font-bold mt-0.5">
      <i class="fa-solid fa-check"></i>
    </span>
    <span class="text-xs sm:text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 font-medium leading-relaxed">
      Sustained mitochondrial energy output and cellular ATP production without jitter or crash.
    </span>
  </div>
  <div class="flex items-start gap-3 p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/10">
    <span class="w-6 h-6 rounded-full bg-[#67B34A] text-white flex items-center justify-center shrink-0 text-xs font-bold mt-0.5">
      <i class="fa-solid fa-check"></i>
    </span>
    <span class="text-xs sm:text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 font-medium leading-relaxed">
      Supports cellular autophagy and youthful biomarker signaling.
    </span>
  </div>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
  <div class="p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1.5">
    <span class="text-xs font-extrabold text-[#67B34A] font-mono uppercase block">Phase 1 · Days 1–7</span>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white">Acute Cellular Perfusion</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">Immediate microcirculation and vitality enhancement.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1.5">
    <span class="text-xs font-extrabold text-[#2A8FC2] font-mono uppercase block">Phase 2 · Days 14–30</span>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white">Synaptic Consolidation</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">Enhanced metabolic balance and cellular resilience.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1.5">
    <span class="text-xs font-extrabold text-[#0A4F78] dark:text-[#67B34A] font-mono uppercase block">Phase 3 · Days 60+</span>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white">Deep Longevity Defense</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">Ongoing genomic stability and mitochondrial defense.</p>
  </div>
</div>`,
            ar: `<div class="space-y-3 mb-5" dir="rtl">
  <div class="flex items-start gap-3 p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/10">
    <span class="w-6 h-6 rounded-full bg-[#67B34A] text-white flex items-center justify-center shrink-0 text-xs font-bold mt-0.5">
      <i class="fa-solid fa-check"></i>
    </span>
    <span class="text-xs sm:text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 font-medium leading-relaxed font-tajawal">
      دعم مستدام لإنتاج الطاقة الميتوكوندرية وتوليد ATP دون أي إجهاد عصبي.
    </span>
  </div>
  <div class="flex items-start gap-3 p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/10">
    <span class="w-6 h-6 rounded-full bg-[#67B34A] text-white flex items-center justify-center shrink-0 text-xs font-bold mt-0.5">
      <i class="fa-solid fa-check"></i>
    </span>
    <span class="text-xs sm:text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 font-medium leading-relaxed font-tajawal">
      تحفيز الالتهام الذاتي الخلوي وتجديد المؤشرات الحيوية للشباب.
    </span>
  </div>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4" dir="rtl">
  <div class="p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1.5">
    <span class="text-xs font-extrabold text-[#67B34A] font-tajawal uppercase block">المرحلة 1 · اليوم 1 إلى 7</span>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white font-tajawal">الاستجابة الفورية</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-tajawal">تحسين تدفق الدورة الدموية الدقيقة وتعزيز النشاط.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1.5">
    <span class="text-xs font-extrabold text-[#2A8FC2] font-tajawal uppercase block">المرحلة 2 · اليوم 14 إلى 30</span>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white font-tajawal">استقرار المسارات</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-tajawal">توازن التمثيل الغذائي الخلوي ومقاومة الإجهاد.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1.5">
    <span class="text-xs font-extrabold text-[#0A4F78] dark:text-[#67B34A] font-tajawal uppercase block">المرحلة 3 · اليوم 60 فما فوق</span>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white font-tajawal">حماية طول العمر</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-tajawal">حماية مستمرة لجينوم الخلية وسلامة الميتوكوندريا.</p>
  </div>
</div>`
        },
        sec3: {
            en: `<div class="p-4 sm:p-6 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border-inline-start-4 border-primary space-y-2 mb-4">
  <span class="text-xs font-extrabold uppercase tracking-wider text-[#0A4F78] dark:text-[#2A8FC2] block">
    <i class="fa-solid fa-circle-info mr-1"></i> Primary Administration Directive:
  </span>
  <p class="text-xs sm:text-sm text-[#031827] dark:text-[#F6F5EF] font-medium leading-relaxed">
    Take 2 capsules each morning with 250ml of pure water, preferably alongside healthy fats such as cold-pressed extra virgin olive oil.
  </p>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
    <div class="w-10 h-10 rounded-full bg-[#67B34A]/15 text-[#67B34A] mx-auto flex items-center justify-center text-base"><i class="fa-solid fa-sun"></i></div>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white">1. Timing</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">Administer each morning to align with circadian rhythm.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
    <div class="w-10 h-10 rounded-full bg-[#2A8FC2]/15 text-[#2A8FC2] mx-auto flex items-center justify-center text-base"><i class="fa-solid fa-glass-water"></i></div>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white">2. Hydration</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">250ml pure mineral water aids rapid enteric dissolution.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
    <div class="w-10 h-10 rounded-full bg-amber-500/15 text-amber-500 mx-auto flex items-center justify-center text-base"><i class="fa-solid fa-bottle-droplet"></i></div>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white">3. Lipid Synergy</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">Consuming with healthy fats boosts bio-absorption.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
    <div class="w-10 h-10 rounded-full bg-purple-500/15 text-purple-500 mx-auto flex items-center justify-center text-base"><i class="fa-solid fa-repeat"></i></div>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white">4. Regularity</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">Engineered for safe, uninterrupted daily longevity support.</p>
  </div>
</div>`,
            ar: `<div class="p-4 sm:p-6 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border-inline-start-4 border-primary space-y-2 mb-4" dir="rtl">
  <span class="text-xs font-extrabold uppercase tracking-wider text-[#0A4F78] dark:text-[#2A8FC2] block font-tajawal">
    <i class="fa-solid fa-circle-info ml-1"></i> الإرشاد السريري المباشر:
  </span>
  <p class="text-xs sm:text-sm text-[#031827] dark:text-[#F6F5EF] font-medium leading-relaxed font-tajawal">
    تناول كبسولتين صباحاً مع 250 مل من الماء النقي، يفضل مع مصدر دهون صحية كزيت الزيتون البكر الممتاز لتعزيز الامتصاص.
  </p>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" dir="rtl">
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
    <div class="w-10 h-10 rounded-full bg-[#67B34A]/15 text-[#67B34A] mx-auto flex items-center justify-center text-base"><i class="fa-solid fa-sun"></i></div>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white font-tajawal">1. التوقيت</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-tajawal">يُفضل تناوله صباحاً ليتزامن مع إيقاع الساعة البيولوجية.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
    <div class="w-10 h-10 rounded-full bg-[#2A8FC2]/15 text-[#2A8FC2] mx-auto flex items-center justify-center text-base"><i class="fa-solid fa-glass-water"></i></div>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white font-tajawal">2. الترطيب</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-tajawal">250 مل ماء نقي لتسهيل ذوبان الكبسولة المعوية.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
    <div class="w-10 h-10 rounded-full bg-amber-500/15 text-amber-500 mx-auto flex items-center justify-center text-base"><i class="fa-solid fa-bottle-droplet"></i></div>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white font-tajawal">3. الدهون الصحية</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-tajawal">تناوله مع زيت الزيتون يضاعف الامتصاص الحيوي.</p>
  </div>
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
    <div class="w-10 h-10 rounded-full bg-purple-500/15 text-purple-500 mx-auto flex items-center justify-center text-base"><i class="fa-solid fa-repeat"></i></div>
    <h4 class="text-xs font-bold text-[#031827] dark:text-white font-tajawal">4. الاستمرارية</h4>
    <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-tajawal">مصمم للاستخدام اليومي المستمر دون أي اعتياد.</p>
  </div>
</div>`
        },
        sec4: {
            en: `<p class="text-xs sm:text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 leading-relaxed font-medium mb-4">
  Formulated to activate cellular bio-energetics, support endogenous NAD+ synthesis, and protect mitochondrial DNA from oxidative stress.
</p>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2">
    <span class="text-xs font-extrabold text-[#0A4F78] dark:text-[#2A8FC2] uppercase block">
      <i class="fa-solid fa-microchip mr-1 text-[#67B34A]"></i> Blood-Brain Barrier (BBB) Kinetics:
    </span>
    <p class="text-[11px] text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed">
      Phospholipid carriers enable efficient bioavailability and localized receptor binding.
    </p>
  </div>
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2">
    <span class="text-xs font-extrabold text-[#0A4F78] dark:text-[#2A8FC2] uppercase block">
      <i class="fa-solid fa-atom mr-1 text-purple-500"></i> Mitochondrial Redox Equilibrium:
    </span>
    <p class="text-[11px] text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed">
      Shields respiratory electron chain complexes against premature cellular senescence.
    </p>
  </div>
</div>`,
            ar: `<p class="text-xs sm:text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 leading-relaxed font-medium mb-4 font-tajawal" dir="rtl">
  مُصمم لتنشيط مسارات الطاقة الخلوية، تحفيز التخليق الحيوي لمركب NAD+، وحماية الميتوكوندريا من التلف التأكسدي.
</p>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4" dir="rtl">
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2">
    <span class="text-xs font-extrabold text-[#0A4F78] dark:text-[#2A8FC2] uppercase block font-tajawal">
      <i class="fa-solid fa-microchip ml-1 text-[#67B34A]"></i> نفاذية الحاجز الدموي الدماغي:
    </span>
    <p class="text-[11px] text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed font-tajawal">
      مركبات الفسفوليبيد تدعم الامتصاص السريع والنفاذ الخلوي بكفاءة عالية.
    </p>
  </div>
  <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2">
    <span class="text-xs font-extrabold text-[#0A4F78] dark:text-[#2A8FC2] uppercase block font-tajawal">
      <i class="fa-solid fa-atom ml-1 text-purple-500"></i> التوازن الميتوكوندري:
    </span>
    <p class="text-[11px] text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed font-tajawal">
      حماية متقدمة لسلسلة نقل الإلكترونات وحماية DNA الخلية من الشيخوخة المبكرة.
    </p>
  </div>
</div>`
        },
        sec5: {
            en: `<div class="p-4 sm:p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900 dark:text-amber-200 space-y-2 mb-4">
  <div class="flex items-center gap-2 text-xs font-bold text-amber-700 dark:text-amber-400 uppercase tracking-wider">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <span>Medical Advisory & Precautions:</span>
  </div>
  <p class="text-xs leading-relaxed">
    Keep out of reach of children. Store in a cool, dry environment below 25°C away from direct sunlight. Individuals on clinical supervision or pregnant/nursing mothers should consult their physician before use.
  </p>
</div>
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center text-xs font-bold">
  <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
    <i class="fa-solid fa-ban text-[#67B34A] text-base"></i>
    <span class="block text-[#031827] dark:text-white">Gluten-Free</span>
  </div>
  <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
    <i class="fa-solid fa-leaf text-[#67B34A] text-base"></i>
    <span class="block text-[#031827] dark:text-white">Soy-Free</span>
  </div>
  <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
    <i class="fa-solid fa-droplet-slash text-[#67B34A] text-base"></i>
    <span class="block text-[#031827] dark:text-white">100% Vegan</span>
  </div>
  <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
    <i class="fa-solid fa-flask text-[#67B34A] text-base"></i>
    <span class="block text-[#031827] dark:text-white">No Preservatives</span>
  </div>
</div>`,
            ar: `<div class="p-4 sm:p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900 dark:text-amber-200 space-y-2 mb-4" dir="rtl">
  <div class="flex items-center gap-2 text-xs font-bold text-amber-700 dark:text-amber-400 uppercase tracking-wider font-tajawal">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <span>تنبيه سريري وإرشادات الاستعمال:</span>
  </div>
  <p class="text-xs leading-relaxed font-tajawal">
    يُحفظ بعيداً عن متناول الأطفال في مكان جاف وبارد تحت 25 درجة مئوية بعيداً عن أشعة الشمس المباشرة. يُنصح باستشارة الطبيب المعالج لمن يتناولون أدوية موصوفة أو الحوامل والمرضعات.
  </p>
</div>
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center text-xs font-bold" dir="rtl">
  <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
    <i class="fa-solid fa-ban text-[#67B34A] text-base"></i>
    <span class="block text-[#031827] dark:text-white font-tajawal">خالٍ من الجلوتين</span>
  </div>
  <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
    <i class="fa-solid fa-leaf text-[#67B34A] text-base"></i>
    <span class="block text-[#031827] dark:text-white font-tajawal">خالٍ من الصويا</span>
  </div>
  <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
    <i class="fa-solid fa-droplet-slash text-[#67B34A] text-base"></i>
    <span class="block text-[#031827] dark:text-white font-tajawal">100% نباتي</span>
  </div>
  <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
    <i class="fa-solid fa-flask text-[#67B34A] text-base"></i>
    <span class="block text-[#031827] dark:text-white font-tajawal">دون مواد حافظة</span>
  </div>
</div>`
        },
        sec6: {
            en: `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs font-medium">
  <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
    <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">Supply Volume:</span>
    <span class="font-bold text-[#031827] dark:text-white">60 Veg Capsules</span>
  </div>
  <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
    <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">Facility Standards:</span>
    <span class="font-bold text-[#67B34A]">cGMP & ISO Assayed</span>
  </div>
  <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
    <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">Satisfaction Guarantee:</span>
    <span class="font-bold text-[#67B34A]">30-Day Clinical Refund</span>
  </div>
</div>`,
            ar: `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs font-medium" dir="rtl">
  <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
    <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70 font-tajawal">حجم العبوة:</span>
    <span class="font-bold text-[#031827] dark:text-white font-tajawal">60 كبسولة نباتية</span>
  </div>
  <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
    <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70 font-tajawal">معايير التصنيع:</span>
    <span class="font-bold text-[#67B34A]">cGMP & ISO</span>
  </div>
  <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
    <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70 font-tajawal">ضمان الرضا الطبي:</span>
    <span class="font-bold text-[#67B34A] font-tajawal">استرداد كامل خلال 30 يوماً</span>
  </div>
</div>`
        }
    };

    function toggleSectionContentStudio(checkbox, secKey) {
        if (!checkbox) return;
        const isChecked = checkbox.checked;
        const pill = document.getElementById('pill-custom-master-' + secKey);
        const drawer = document.getElementById('studio-drawer-' + secKey);
        const badge = document.getElementById('badge-custom-status-' + secKey);
        const isAr = {{ $isAr ? 'true' : 'false' }};

        if (isChecked) {
            pill.classList.remove('is-inactive');
            pill.classList.add('is-active');
            pill.style.backgroundColor = 'rgba(245, 158, 11, 0.15)';
            pill.style.borderColor = 'rgba(245, 158, 11, 0.6)';
            pill.style.color = '#f59e0b';
            pill.querySelector('.bz-switch-thumb').style.backgroundColor = '#f59e0b';
            pill.querySelector('.bz-switch-thumb').style.color = '#fff';
            pill.querySelector('.bz-switch-thumb i').className = 'fa-solid fa-wand-magic-sparkles';
            if (drawer) drawer.classList.remove('hidden');
            if (badge) {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-500 text-white font-mono text-[10px] font-black uppercase tracking-wider transition-all';
                badge.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> <span>' + (isAr ? 'عناصر مخصصة مفعلة' : 'BESPOKE ELEMENTS ACTIVE') + '</span>';
            }
        } else {
            pill.classList.remove('is-active');
            pill.classList.add('is-inactive');
            pill.style.backgroundColor = '';
            pill.style.borderColor = '';
            pill.style.color = '';
            pill.querySelector('.bz-switch-thumb').style.backgroundColor = '';
            pill.querySelector('.bz-switch-thumb').style.color = '';
            pill.querySelector('.bz-switch-thumb i').className = 'fa-solid fa-xmark';
            if (drawer) drawer.classList.add('hidden');
            if (badge) {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono text-[10px] font-black uppercase tracking-wider transition-all';
                badge.innerHTML = '<i class="fa-solid fa-cubes"></i> <span>' + (isAr ? 'القالب التلقائي الافتراضي' : 'STANDARD SYSTEM TEMPLATE') + '</span>';
            }
        }

        syncSimulatorCard(secKey);
    }

    function setSectionScreenMode(secKey, mode) {
        const lblUnified = document.getElementById('lbl-screen-unified-' + secKey);
        const lblPerScreen = document.getElementById('lbl-screen-perscreen-' + secKey);
        const wrapMobileEn = document.getElementById('wrapper-mobile-en-' + secKey);
        const wrapMobileAr = document.getElementById('wrapper-mobile-ar-' + secKey);

        if (mode === 'unified') {
            if (lblUnified) lblUnified.className = 'px-3 py-1 rounded-lg text-xs font-extrabold cursor-pointer transition-all flex items-center gap-1.5 bg-[#0A4F78] text-white shadow-xs';
            if (lblPerScreen) lblPerScreen.className = 'px-3 py-1 rounded-lg text-xs font-extrabold cursor-pointer transition-all flex items-center gap-1.5 text-slate-700 dark:text-slate-300 hover:text-slate-900';
            if (wrapMobileEn) wrapMobileEn.classList.add('hidden');
            if (wrapMobileAr) wrapMobileAr.classList.add('hidden');
        } else {
            if (lblPerScreen) lblPerScreen.className = 'px-3 py-1 rounded-lg text-xs font-extrabold cursor-pointer transition-all flex items-center gap-1.5 bg-[#0A4F78] text-white shadow-xs';
            if (lblUnified) lblUnified.className = 'px-3 py-1 rounded-lg text-xs font-extrabold cursor-pointer transition-all flex items-center gap-1.5 text-slate-700 dark:text-slate-300 hover:text-slate-900';
            if (wrapMobileEn) wrapMobileEn.classList.remove('hidden');
            if (wrapMobileAr) wrapMobileAr.classList.remove('hidden');
        }
    }

    let activeStudioLangs = {};
    function setStudioLangTab(secKey, lang) {
        activeStudioLangs[secKey] = lang;
        const btnEn = document.getElementById('tab-btn-en-' + secKey);
        const btnAr = document.getElementById('tab-btn-ar-' + secKey);
        const paneEn = document.getElementById('pane-lang-en-' + secKey);
        const paneAr = document.getElementById('pane-lang-ar-' + secKey);

        if (lang === 'en') {
            if (btnEn) btnEn.className = 'px-4 py-2 rounded-xl text-xs font-black transition-all flex items-center gap-2 cursor-pointer bg-[#0A4F78] text-white shadow-xs';
            if (btnAr) btnAr.className = 'px-4 py-2 rounded-xl text-xs font-black transition-all flex items-center gap-2 cursor-pointer bg-slate-100 dark:bg-[#062B49] text-slate-700 dark:text-slate-300 hover:text-[#67B34A]';
            if (paneEn) paneEn.classList.remove('hidden');
            if (paneAr) paneAr.classList.add('hidden');
        } else {
            if (btnAr) btnAr.className = 'px-4 py-2 rounded-xl text-xs font-black transition-all flex items-center gap-2 cursor-pointer bg-[#67B34A] text-white shadow-xs';
            if (btnEn) btnEn.className = 'px-4 py-2 rounded-xl text-xs font-black transition-all flex items-center gap-2 cursor-pointer bg-slate-100 dark:bg-[#062B49] text-slate-700 dark:text-slate-300 hover:text-[#0A4F78]';
            if (paneAr) paneAr.classList.remove('hidden');
            if (paneEn) paneEn.classList.add('hidden');
        }

        renderInCardPreviewContent(secKey);
    }

    function loadSectionBlueprint(secKey) {
        const bp = sectionBlueprints[secKey];
        if (!bp) return;

        const editorEn = document.getElementById('editor-en-' + secKey);
        const editorAr = document.getElementById('editor-ar-' + secKey);

        if (editorEn) editorEn.value = bp.en.trim();
        if (editorAr) editorAr.value = bp.ar.trim();

        // Make sure studio switch is ON
        const masterInput = document.getElementById('input-custom-master-' + secKey);
        if (masterInput && !masterInput.checked) {
            masterInput.checked = true;
            toggleSectionContentStudio(masterInput, secKey);
        }

        renderInCardPreviewContent(secKey);
        syncCustomContentToSimulator(secKey, 'en');
        syncCustomContentToSimulator(secKey, 'ar');
    }

    function insertStudioSnippet(secKey, type) {
        const activeLang = activeStudioLangs[secKey] || 'en';
        const editor = activeLang === 'ar' 
            ? document.getElementById('editor-ar-' + secKey) 
            : document.getElementById('editor-en-' + secKey);
        if (!editor) return;

        let snippet = '';
        if (type === 'card') {
            snippet = activeLang === 'ar'
                ? `\n<div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2" dir="rtl">\n  <h4 class="text-xs font-bold text-[#031827] dark:text-white font-tajawal">عنوان البطاقة</h4>\n  <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-tajawal">وصف الميزة أو العنصر هنا...</p>\n</div>\n`
                : `\n<div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2">\n  <h4 class="text-xs font-bold text-[#031827] dark:text-white">Feature Card Heading</h4>\n  <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">Detailed clinical benefit or parameter description...</p>\n</div>\n`;
        } else if (type === 'pill') {
            snippet = ` <span class="px-2.5 py-0.5 rounded-full bg-[#67B34A]/15 text-[#67B34A] text-[10px] font-mono font-bold">Standardized Purity</span> `;
        } else if (type === 'callout') {
            snippet = activeLang === 'ar'
                ? `\n<div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900 dark:text-amber-200 space-y-1" dir="rtl">\n  <span class="text-xs font-bold block font-tajawal"><i class="fa-solid fa-triangle-exclamation ml-1"></i> تنبيه هام:</span>\n  <p class="text-[11px] leading-relaxed font-tajawal">نص التحذير أو التوجيه هنا...</p>\n</div>\n`
                : `\n<div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900 dark:text-amber-200 space-y-1">\n  <span class="text-xs font-bold block"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Important Advisory:</span>\n  <p class="text-[11px] leading-relaxed">Enter cautionary directives or safety advisory text here...</p>\n</div>\n`;
        } else if (type === 'grid') {
            snippet = `\n<div class="grid grid-cols-1 md:grid-cols-2 gap-4">\n  <!-- Item 1 -->\n  <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15">Column 1</div>\n  <!-- Item 2 -->\n  <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15">Column 2</div>\n</div>\n`;
        }

        const start = editor.selectionStart || editor.value.length;
        const end = editor.selectionEnd || editor.value.length;
        editor.value = editor.value.substring(0, start) + snippet + editor.value.substring(end);
        editor.focus();

        renderInCardPreviewContent(secKey);
        syncCustomContentToSimulator(secKey, activeLang);
    }

    function toggleInCardPreview(secKey) {
        const box = document.getElementById('incard-preview-' + secKey);
        const btnText = document.getElementById('btn-text-preview-' + secKey);
        const isAr = {{ $isAr ? 'true' : 'false' }};
        if (!box) return;

        if (box.classList.contains('hidden')) {
            box.classList.remove('hidden');
            renderInCardPreviewContent(secKey);
            if (btnText) btnText.textContent = isAr ? 'إخفاء المعاينة' : 'Hide Preview';
        } else {
            box.classList.add('hidden');
            if (btnText) btnText.textContent = isAr ? 'معاينة العناصر' : 'Live Preview';
        }
    }

    function renderInCardPreviewContent(secKey) {
        const box = document.getElementById('incard-preview-' + secKey);
        if (!box || box.classList.contains('hidden')) return;

        const body = document.getElementById('incard-preview-body-' + secKey);
        if (!body) return;

        const activeLang = activeStudioLangs[secKey] || 'en';
        const editor = activeLang === 'ar'
            ? document.getElementById('editor-ar-' + secKey)
            : document.getElementById('editor-en-' + secKey);

        const content = editor?.value?.trim() || '';
        if (content) {
            body.innerHTML = content;
        } else {
            body.innerHTML = '<span class="text-slate-400 italic font-mono text-[11px]">' + (activeLang === 'ar' ? 'المحرر فارغ، اكتب محتوى أو اضغط "تحميل قالب القسم"' : 'Editor is empty. Type content or click "Load Blueprint".') + '</span>';
        }
    }

    function syncCustomContentToSimulator(secKey, lang) {
        syncSimulatorCard(secKey);
    }

    function syncAllSimulatorCards(liveData = null) {
        const data = liveData || bzCollectLiveSectionSettings();
        const simBody = document.getElementById('previewDeviceBody');
        if (simBody) {
            simBody.setAttribute('dir', activeStudioLang === 'ar' ? 'rtl' : 'ltr');
        }

        const basics = bzGetLiveProductBasics();
        const nameEl = document.getElementById('simProductName');
        const priceEl = document.getElementById('simProductPrice');
        const skuEl = document.getElementById('simProductSku');
        if (nameEl) nameEl.textContent = activeStudioLang === 'ar' ? basics.name_ar : basics.name_en;
        if (priceEl) priceEl.textContent = bzFormatPreviewCurrency(basics.effectivePrice);
        if (skuEl) skuEl.textContent = basics.sku;

        const hh = data.hero_header || {};
        const heroBar = document.getElementById('simHeroHeaderBar');
        if (heroBar) {
            const bcHome = bzPickLang(hh, 'breadcrumb_home', activeStudioLang, 'HOME', 'الرئيسية');
            const bcProd = bzPickLang(hh, 'breadcrumb_products', activeStudioLang, 'PRODUCTS', 'المتجر');
            const backLbl = bzPickLang(hh, 'back_to_products', activeStudioLang, 'BACK TO PRODUCTS', 'العودة للمتجر');
            const hasCustomHh = Object.values(hh).some(v => (v || '').toString().trim() !== '');
            heroBar.classList.toggle('hidden', !hasCustomHh);
            if (hasCustomHh) {
                heroBar.innerHTML = `<span>${bzEscapeHtml(bcHome)} / ${bzEscapeHtml(bcProd)}</span><span class="font-bold text-sky-600 dark:text-sky-400">${bzEscapeHtml(backLbl)}</span>`;
            }
        }

        const ho = data.hero_overlays || {};
        const badgesBar = document.getElementById('simHeroBadgesBar');
        if (badgesBar) {
            const badges = bzCompactList(ho.badges).filter(b => (b.text_en || b.text_ar || '').trim() !== '');
            badgesBar.classList.toggle('hidden', badges.length === 0);
            if (badges.length) {
                badgesBar.innerHTML = badges.slice(0, 4).map(b =>
                    `<span class="px-1.5 py-0.5 rounded-full bg-sky-500/15 text-sky-700 dark:text-sky-300 text-[9px] font-bold">${bzEscapeHtml(bzPickLang(b, 'text', activeStudioLang))}</span>`
                ).join('');
            }
        }

        syncAllLeftCardHeaders(data);

        document.querySelectorAll('.sim-section-card').forEach(simCard => {
            const secKey = simCard.id.replace('sim-sec-', '');
            syncSimulatorCard(secKey, data);
        });

        syncCustomBlocksPreview(data, activeStudioLang, activeStudioMode);
        recalculateBundleHUD();

        const syncText = document.getElementById('simSyncStatusText');
        if (syncText) {
            const t = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            syncText.textContent = (bzAdminIsAr ? 'محدّث ' : 'Synced ') + t;
        }
    }

    // ==========================================================
    // REPEATERS & DYNAMIC CONTROLS ENGINE
    // ==========================================================
    function triggerStickyPreviewSync() {
        const data = bzCollectLiveSectionSettings();
        syncAllSimulatorCards(data);
    }

    function handleSimpleSwitch(checkbox) {
        if (!checkbox) return;
        const pill = checkbox.closest('.bz-switch-pill');
        if (!pill) return;
        const thumbIcon = pill.querySelector('.bz-switch-thumb i');
        if (checkbox.checked) {
            pill.classList.remove('is-inactive');
            pill.classList.add('is-active');
            if (thumbIcon) thumbIcon.className = 'fa-solid fa-check';
        } else {
            pill.classList.remove('is-active');
            pill.classList.add('is-inactive');
            if (thumbIcon) thumbIcon.className = 'fa-solid fa-xmark';
        }
    }

    // Hero Overlays Dynamic Badges Repeater
    function addOverlayBadgeRow() {
        const container = document.getElementById('heroOverlayBadgesList');
        if (!container) return;
        const notice = document.getElementById('noBadgesNotice');
        if (notice) notice.remove();
        const nextIdx = container.querySelectorAll('.overlay-badge-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col md:flex-row items-stretch md:items-center gap-3 overlay-badge-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <input type="hidden" name="section_settings[hero_overlays][badges][${nextIdx}][id]" value="b_${nextIdx}">
            <input type="hidden" name="section_settings[hero_overlays][badges][${nextIdx}][icon]" value="fa-circle-check">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 flex-1">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Position:</label>
                    <select name="section_settings[hero_overlays][badges][${nextIdx}][position]" onchange="syncHeroOverlaysPreview()" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                        <option value="top_right">Top Right</option>
                        <option value="bottom_left">Bottom Left</option>
                        <option value="top_left">Top Left</option>
                        <option value="bottom_right">Bottom Right</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Style:</label>
                    <select name="section_settings[hero_overlays][badges][${nextIdx}][style]" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                        <option value="pill">Pill Badge</option>
                        <option value="pulse_dot">Pulse Dot Seal</option>
                        <option value="solid">Solid Tag</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Text (EN):</label>
                    <input type="text" name="section_settings[hero_overlays][badges][${nextIdx}][text_en]" value="" oninput="syncHeroOverlaysPreview()" placeholder="SUPPORTS MEMORY" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Text (AR):</label>
                    <input type="text" name="section_settings[hero_overlays][badges][${nextIdx}][text_ar]" value="" oninput="syncHeroOverlaysPreview()" dir="rtl" placeholder="يدعم الذاكرة" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                </div>
            </div>
            <button type="button" onclick="this.closest('.overlay-badge-row').remove(); syncHeroOverlaysPreview();" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end md:self-center transition-colors cursor-pointer" title="Remove">
                <i class="fa-solid fa-trash-can text-xs"></i>
            </button>
        `;
        container.appendChild(div);
        syncHeroOverlaysPreview();
    }

    // Protocol Duration Plans Repeater
    function addDurationTierRow() {
        const container = document.getElementById('durationTiersList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.duration-tier-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-[#062B49] border-2 border-slate-200 dark:border-slate-700 space-y-3 duration-tier-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <input type="hidden" name="section_settings[protocol_durations][tiers][${nextIdx}][id]" value="tier_${nextIdx}">
            <input type="hidden" name="section_settings[protocol_durations][tiers][${nextIdx}][discount_type]" value="percentage">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2.5">
                <div class="flex items-center gap-3">
                    <span class="px-2.5 py-0.5 rounded-full bg-teal-500/15 text-teal-700 dark:text-teal-300 font-mono text-[10px] font-black uppercase">Tier Plan</span>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" name="section_settings[protocol_durations][tiers][${nextIdx}][is_recommended]" value="1" onchange="syncProtocolDurationsPreview()" class="w-4 h-4 rounded text-teal-600 focus:ring-teal-500">
                        <span>Recommended Plan</span>
                    </label>
                </div>
                <button type="button" onclick="this.closest('.duration-tier-row').remove(); syncProtocolDurationsPreview();" class="text-rose-500 hover:text-rose-700 text-xs font-bold flex items-center gap-1 transition-colors cursor-pointer">
                    <i class="fa-solid fa-trash-can text-[10px]"></i> <span>Remove</span>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Plan Title (EN):</label>
                    <input type="text" name="section_settings[protocol_durations][tiers][${nextIdx}][title_en]" value="" oninput="syncProtocolDurationsPreview()" placeholder="60-Day Protocol" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Plan Title (AR):</label>
                    <input type="text" name="section_settings[protocol_durations][tiers][${nextIdx}][title_ar]" value="" oninput="syncProtocolDurationsPreview()" placeholder="بروتوكول 60 يوماً" dir="rtl" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Multiplier (Bottles):</label>
                    <input type="number" min="1" max="24" name="section_settings[protocol_durations][tiers][${nextIdx}][multiplier]" value="2" oninput="syncProtocolDurationsPreview()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Discount (%):</label>
                    <div class="relative">
                        <input type="number" step="0.5" min="0" max="100" name="section_settings[protocol_durations][tiers][${nextIdx}][discount_value]" value="10" oninput="syncProtocolDurationsPreview()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono font-bold">
                        <span class="absolute inset-y-0 end-3 flex items-center text-xs font-mono font-bold text-slate-400">%</span>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Badge Tag (EN):</label>
                    <input type="text" name="section_settings[protocol_durations][tiers][${nextIdx}][badge_en]" value="SAVE 10%" oninput="syncProtocolDurationsPreview()" placeholder="SAVE 10%" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Badge Tag (AR):</label>
                    <input type="text" name="section_settings[protocol_durations][tiers][${nextIdx}][badge_ar]" value="توفير 10%" oninput="syncProtocolDurationsPreview()" placeholder="توفير 10%" dir="rtl" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Serving Note (EN):</label>
                    <input type="text" name="section_settings[protocol_durations][tiers][${nextIdx}][serving_en]" value="" placeholder="60 Tablets (Serving: 1 Daily)" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Serving Note (AR):</label>
                    <input type="text" name="section_settings[protocol_durations][tiers][${nextIdx}][serving_ar]" value="" placeholder="60 قرصاً" dir="rtl" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal">
                </div>
            </div>
        `;
        container.appendChild(div);
        syncProtocolDurationsPreview();
    }

    // Trust Badges Repeater
    function addTrustBadgeRow() {
        const container = document.getElementById('trustBadgesList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.trust-badge-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-3.5 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 trust-badge-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <input type="hidden" name="section_settings[buy_box][trust_badges][${nextIdx}][icon]" value="fa-check-double">
            <div class="w-full sm:w-1/2">
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Text (EN):</label>
                <input type="text" name="section_settings[buy_box][trust_badges][${nextIdx}][text_en]" value="" oninput="syncBuyBoxPreview()" placeholder="Laboratory Assayed" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
            </div>
            <div class="w-full sm:w-1/2">
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Text (AR):</label>
                <input type="text" name="section_settings[buy_box][trust_badges][${nextIdx}][text_ar]" value="" oninput="syncBuyBoxPreview()" dir="rtl" placeholder="مفحوص مخبرياً" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
            </div>
            <button type="button" onclick="this.closest('.trust-badge-row').remove(); syncBuyBoxPreview();" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end sm:self-center transition-colors cursor-pointer" title="Remove">
                <i class="fa-solid fa-trash-can text-xs"></i>
            </button>
        `;
        container.appendChild(div);
        syncBuyBoxPreview();
    }

    // Active Ingredients Repeater
    function addIngredientRow() {
        const container = document.getElementById('sec1IngredientsList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.ingredient-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col lg:flex-row items-stretch lg:items-center gap-3 ingredient-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <div class="grid grid-cols-2 lg:grid-cols-6 gap-2 flex-1">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Compound (EN):</label>
                    <input type="text" name="section_settings[sec1][items][${nextIdx}][compound_en]" value="" placeholder="Compound Name" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">المادة (AR):</label>
                    <input type="text" name="section_settings[sec1][items][${nextIdx}][compound_ar]" value="" dir="rtl" placeholder="اسم المادة" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Potency:</label>
                    <input type="text" name="section_settings[sec1][items][${nextIdx}][potency]" value="" placeholder="100 mg" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Purity:</label>
                    <input type="text" name="section_settings[sec1][items][${nextIdx}][purity]" value="" placeholder="99% Pure" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Role (EN):</label>
                    <input type="text" name="section_settings[sec1][items][${nextIdx}][role_en]" value="" placeholder="Cellular action" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">الدور (AR):</label>
                    <input type="text" name="section_settings[sec1][items][${nextIdx}][role_ar]" value="" dir="rtl" placeholder="الأثر الحيوي" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal">
                </div>
            </div>
            <button type="button" onclick="this.closest('.ingredient-row').remove()" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end lg:self-center transition-colors cursor-pointer" title="Remove">
                <i class="fa-solid fa-trash-can text-xs"></i>
            </button>
        `;
        container.appendChild(div);
    }

    // Biomarkers Repeater
    function addBiomarkerRow() {
        const container = document.getElementById('sec2BiomarkersList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.biomarker-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col md:flex-row items-stretch md:items-center gap-3 biomarker-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-2 flex-1">
                <div class="sm:col-span-1">
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Value (النتيجة):</label>
                    <input type="text" name="section_settings[sec2][items][${nextIdx}][value]" value="+25%" placeholder="+25%" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono font-black text-amber-600 dark:text-amber-400">
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Metric (EN):</label>
                    <input type="text" name="section_settings[sec2][items][${nextIdx}][metric_en]" value="" placeholder="Target Metric" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">المؤشر (AR):</label>
                    <input type="text" name="section_settings[sec2][items][${nextIdx}][metric_ar]" value="" dir="rtl" placeholder="اسم المؤشر" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Detail (EN):</label>
                    <input type="text" name="section_settings[sec2][items][${nextIdx}][description_en]" value="" placeholder="Description" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white">
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">التفصيل (AR):</label>
                    <input type="text" name="section_settings[sec2][items][${nextIdx}][description_ar]" value="" dir="rtl" placeholder="التفاصيل" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal">
                </div>
            </div>
            <button type="button" onclick="this.closest('.biomarker-row').remove()" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end md:self-center transition-colors cursor-pointer" title="Remove">
                <i class="fa-solid fa-trash-can text-xs"></i>
            </button>
        `;
        container.appendChild(div);
    }

    // Protocol Step Repeater
    function addProtocolStepRow() {
        const container = document.getElementById('sec3ProtocolList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.protocol-step-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col md:flex-row items-stretch md:items-center gap-3 protocol-step-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <input type="hidden" name="section_settings[sec3][items][${nextIdx}][icon]" value="fa-clock">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 flex-1">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Step (EN):</label>
                    <input type="text" name="section_settings[sec3][items][${nextIdx}][step_en]" value="" placeholder="Step Title" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">الخطوة (AR):</label>
                    <input type="text" name="section_settings[sec3][items][${nextIdx}][step_ar]" value="" dir="rtl" placeholder="عنوان الخطوة" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Instruction (EN):</label>
                    <input type="text" name="section_settings[sec3][items][${nextIdx}][instruction_en]" value="" placeholder="Direction" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">التوجيه (AR):</label>
                    <input type="text" name="section_settings[sec3][items][${nextIdx}][instruction_ar]" value="" dir="rtl" placeholder="الإرشادات" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal">
                </div>
            </div>
            <button type="button" onclick="this.closest('.protocol-step-row').remove()" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end md:self-center transition-colors cursor-pointer" title="Remove">
                <i class="fa-solid fa-trash-can text-xs"></i>
            </button>
        `;
        container.appendChild(div);
    }

    // Protocol 4-Cards Repeater
    function addProtocolCardRow() {
        const container = document.getElementById('sec3CardsList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.protocol-card-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 space-y-3 protocol-card-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="px-2 py-0.5 rounded-md bg-sky-500/15 text-sky-600 font-mono text-[10px] font-black">
                    CARD #${nextIdx + 1}
                </span>
                <button type="button" onclick="this.closest('.protocol-card-row').remove()" class="w-7 h-7 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                </button>
            </div>
            <input type="hidden" name="section_settings[sec3][cards][${nextIdx}][icon]" value="fa-clock">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Title (EN):</label>
                    <input type="text" name="section_settings[sec3][cards][${nextIdx}][title_en]" value="" placeholder="Protocol Pillar" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">العنوان (AR):</label>
                    <input type="text" name="section_settings[sec3][cards][${nextIdx}][title_ar]" value="" dir="rtl" placeholder="عنوان الركيزة" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Description (EN):</label>
                    <textarea name="section_settings[sec3][cards][${nextIdx}][description_en]" rows="2" placeholder="Clinical instruction..." class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white"></textarea>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">الوصف (AR):</label>
                    <textarea name="section_settings[sec3][cards][${nextIdx}][description_ar]" rows="2" dir="rtl" placeholder="التوجيه السريري..." class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal"></textarea>
                </div>
            </div>
        `;
        container.appendChild(div);
    }

    // Key Benefits Bullet Repeater
    function addBenefitRow() {
        const container = document.getElementById('sec2BenefitsList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.benefit-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-3.5 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 benefit-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Benefit (EN):</label>
                    <input type="text" name="section_settings[sec2][benefits][${nextIdx}][text_en]" value="" placeholder="New clinical benefit..." class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-medium">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">الفائدة (AR):</label>
                    <input type="text" name="section_settings[sec2][benefits][${nextIdx}][text_ar]" value="" dir="rtl" placeholder="فائدة سريرية جديدة..." class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-medium">
                </div>
            </div>
            <button type="button" onclick="this.closest('.benefit-row').remove()" class="w-7 h-7 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end sm:self-center transition-colors cursor-pointer">
                <i class="fa-solid fa-trash-can text-xs"></i>
            </button>
        `;
        container.appendChild(div);
    }

    // Precision Pathways Repeater
    function addPathwayRow() {
        const container = document.getElementById('sec4PathwaysList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.pathway-card-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 space-y-3 pathway-card-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="px-2 py-0.5 rounded-md bg-purple-500/15 text-purple-600 font-mono text-[10px] font-black">
                    PATHWAY #${nextIdx + 1}
                </span>
                <button type="button" onclick="this.closest('.pathway-card-row').remove()" class="w-7 h-7 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                </button>
            </div>
            <input type="hidden" name="section_settings[sec4][pathways][${nextIdx}][icon]" value="fa-microchip">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Title (EN):</label>
                    <input type="text" name="section_settings[sec4][pathways][${nextIdx}][title_en]" value="" placeholder="Pathway Title" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">العنوان (AR):</label>
                    <input type="text" name="section_settings[sec4][pathways][${nextIdx}][title_ar]" value="" dir="rtl" placeholder="عنوان المسار" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Description (EN):</label>
                    <textarea name="section_settings[sec4][pathways][${nextIdx}][description_en]" rows="2" placeholder="Pathway mechanism description..." class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white"></textarea>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">الوصف (AR):</label>
                    <textarea name="section_settings[sec4][pathways][${nextIdx}][description_ar]" rows="2" dir="rtl" placeholder="شرح المسار الحيوي..." class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal"></textarea>
                </div>
            </div>
        `;
        container.appendChild(div);
    }

    // Quality Certificates Repeater
    function addCertificateRow() {
        const container = document.getElementById('sec6CertificatesList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.cert-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 cert-row';
        div.dataset.index = nextIdx;
        div.innerHTML = `
            <input type="hidden" name="section_settings[sec6][certificates][${nextIdx}][icon]" value="fa-award">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 flex-1">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Certificate Name (EN):</label>
                    <input type="text" name="section_settings[sec6][certificates][${nextIdx}][name_en]" value="" placeholder="Certified Standard" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">اسم الشهادة (AR):</label>
                    <input type="text" name="section_settings[sec6][certificates][${nextIdx}][name_ar]" value="" dir="rtl" placeholder="اسم الاعتماد" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Standard / Code:</label>
                    <input type="text" name="section_settings[sec6][certificates][${nextIdx}][standard]" value="" placeholder="ISO Code" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                </div>
            </div>
            <button type="button" onclick="this.closest('.cert-row').remove()" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end sm:self-center transition-colors cursor-pointer" title="Remove">
                <i class="fa-solid fa-trash-can text-xs"></i>
            </button>
        `;
        container.appendChild(div);
    }

    // Custom Modular Blocks Manager (supports faq, rich_text, features_grid)
    function addCustomBlockRow(type) {
        const container = document.getElementById('customBlocksContainer');
        if (!container) return;
        const notice = document.getElementById('noBlocksNotice');
        if (notice) notice.remove();
        const nextIdx = container.querySelectorAll('.custom-block-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-purple-500/30 space-y-4 custom-block-row';
        div.dataset.index = nextIdx;

        const defaultTitles = {
            faq: { en: 'Frequently Asked Questions', ar: 'الأسئلة الشائعة حول المستحضر' },
            rich_text: { en: 'Clinical Information Note', ar: 'معلومة طبية إضافية' },
            features_grid: { en: 'Key Formulation Highlights', ar: 'أبرز مميزات التركيبة' },
        };
        const dt = defaultTitles[type] || defaultTitles.faq;

        let bodyHtml = '';
        if (type === 'rich_text') {
            bodyHtml = `
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <textarea name="section_settings[custom_blocks][${nextIdx}][content_en]" rows="4" placeholder="Rich Content (EN)..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white"></textarea>
                    <textarea name="section_settings[custom_blocks][${nextIdx}][content_ar]" rows="4" dir="rtl" placeholder="المحتوى النصي (AR)..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal"></textarea>
                </div>
            `;
        } else if (type === 'features_grid') {
            bodyHtml = `
                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Feature Grid Items:</span>
                        <button type="button" onclick="addFeatureItemToBlock(${nextIdx})" class="text-xs font-bold text-emerald-600 hover:underline flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-plus text-[10px]"></i> <span>Add Feature</span>
                        </button>
                    </div>
                    <div class="space-y-3" id="featureItemsContainer-${nextIdx}"></div>
                </div>
            `;
        } else {
            bodyHtml = `
                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Question & Answer Items:</span>
                        <button type="button" onclick="addFaqItemToBlock(${nextIdx})" class="text-xs font-bold text-purple-600 dark:text-purple-400 hover:underline flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-plus text-[10px]"></i> <span>Add Question</span>
                        </button>
                    </div>
                    <div class="space-y-3" id="faqItemsContainer-${nextIdx}"></div>
                </div>
            `;
        }

        div.innerHTML = `
            <input type="hidden" name="section_settings[custom_blocks][${nextIdx}][id]" value="cb_${nextIdx}">
            <input type="hidden" name="section_settings[custom_blocks][${nextIdx}][type]" value="${type}">
            <div class="flex items-center justify-between flex-wrap gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300 font-mono text-[10px] font-black uppercase">${type.toUpperCase()} BLOCK</span>
                    <label class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-600 dark:text-slate-300"><input type="hidden" name="section_settings[custom_blocks][${nextIdx}][enabled_desktop]" value="0"><input type="checkbox" name="section_settings[custom_blocks][${nextIdx}][enabled_desktop]" value="1" checked class="w-3.5 h-3.5 rounded"> Desktop</label>
                    <label class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-600 dark:text-slate-300"><input type="hidden" name="section_settings[custom_blocks][${nextIdx}][enabled_mobile]" value="0"><input type="checkbox" name="section_settings[custom_blocks][${nextIdx}][enabled_mobile]" value="1" checked class="w-3.5 h-3.5 rounded"> Mobile</label>
                </div>
                <button type="button" onclick="this.closest('.custom-block-row').remove()" class="text-rose-500 hover:text-rose-700 text-xs font-bold flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-trash-can text-[10px]"></i> <span>Delete Block</span>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input type="text" name="section_settings[custom_blocks][${nextIdx}][title_en]" value="${dt.en}" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-bold">
                <input type="text" name="section_settings[custom_blocks][${nextIdx}][title_ar]" value="${dt.ar}" dir="rtl" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal font-bold">
                <input type="text" name="section_settings[custom_blocks][${nextIdx}][subtitle_en]" value="" placeholder="Optional subtitle (EN)" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white">
                <input type="text" name="section_settings[custom_blocks][${nextIdx}][subtitle_ar]" value="" dir="rtl" placeholder="عنوان فرعي اختياري (AR)" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
            </div>
            ${bodyHtml}
        `;
        container.appendChild(div);
        if (type === 'faq') addFaqItemToBlock(nextIdx);
        if (type === 'features_grid') addFeatureItemToBlock(nextIdx);
    }

    function addFeatureItemToBlock(blockIdx) {
        const container = document.getElementById(`featureItemsContainer-${blockIdx}`);
        if (!container) return;
        const nextItemIdx = container.querySelectorAll('.feature-item-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-3 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 space-y-2 feature-item-row';
        div.innerHTML = `
            <div class="flex items-center justify-between"><span class="text-[10px] font-mono text-slate-400 font-bold">Feature Item</span><button type="button" onclick="this.closest('.feature-item-row').remove()" class="text-rose-500 text-xs"><i class="fa-solid fa-times"></i></button></div>
            <input type="hidden" name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][icon]" value="fa-circle-check">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <input type="text" name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][title_en]" value="" placeholder="Feature Title (EN)" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                <input type="text" name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][title_ar]" value="" dir="rtl" placeholder="عنوان الميزة (AR)" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                <textarea name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][description_en]" rows="2" placeholder="Description (EN)" class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white"></textarea>
                <textarea name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][description_ar]" rows="2" dir="rtl" placeholder="الوصف (AR)" class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal"></textarea>
            </div>
        `;
        container.appendChild(div);
    }

    function addSec1QualityBadgeRow() {
        const container = document.getElementById('sec1QualityBadgesList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.quality-badge-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-3 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 quality-badge-row';
        div.innerHTML = `
            <input type="text" name="section_settings[sec1][quality_badges][${nextIdx}][icon]" value="fa-check-double" placeholder="fa-check-double" class="sm:w-36 px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
            <input type="text" name="section_settings[sec1][quality_badges][${nextIdx}][text_en]" value="" placeholder="Quality Standard (EN)" class="flex-1 px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
            <input type="text" name="section_settings[sec1][quality_badges][${nextIdx}][text_ar]" value="" dir="rtl" placeholder="معيار الجودة (AR)" class="flex-1 px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
            <button type="button" onclick="this.closest('.quality-badge-row').remove()" class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-600 flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-trash-can text-xs"></i></button>
        `;
        container.appendChild(div);
    }

    function addSec2PhaseRow() {
        const container = document.getElementById('sec2PhasesList');
        if (!container) return;
        const nextIdx = container.querySelectorAll('.phase-card-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 space-y-3 phase-card-row';
        div.innerHTML = `
            <div class="flex justify-end"><button type="button" onclick="this.closest('.phase-card-row').remove()" class="text-rose-500 hover:text-rose-700 text-xs font-bold cursor-pointer"><i class="fa-solid fa-trash-can"></i></button></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input type="text" name="section_settings[sec2][phases][${nextIdx}][phase_label_en]" value="" placeholder="Phase Label (EN)" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono font-bold">
                <input type="text" name="section_settings[sec2][phases][${nextIdx}][phase_label_ar]" value="" dir="rtl" placeholder="رمز المرحلة (AR)" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                <input type="text" name="section_settings[sec2][phases][${nextIdx}][title_en]" value="" placeholder="Phase Title (EN)" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                <input type="text" name="section_settings[sec2][phases][${nextIdx}][title_ar]" value="" dir="rtl" placeholder="عنوان المرحلة (AR)" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                <textarea name="section_settings[sec2][phases][${nextIdx}][description_en]" rows="2" placeholder="Description (EN)" class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white"></textarea>
                <textarea name="section_settings[sec2][phases][${nextIdx}][description_ar]" rows="2" dir="rtl" placeholder="الوصف (AR)" class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal"></textarea>
            </div>
        `;
        container.appendChild(div);
    }

    /**
     * Pack all section_settings[...] form controls into a single JSON hidden field
     * (`section_settings_json`) to eliminate PHP max_input_vars=1000 silent truncation.
     */
    window.bzPackSectionSettingsPayload = function(form, formData = null, disableRawInputs = false) {
        if (!form) return;
        const fields = form.querySelectorAll('[name^="section_settings["]');
        const root = bzBuildSectionSettingsObject(form);

        const jsonStr = JSON.stringify(root);
        const hiddenInput = form.querySelector('input[name="section_settings_json"]');
        if (hiddenInput) {
            hiddenInput.value = jsonStr;
        }

        if (formData) {
            for (const key of Array.from(formData.keys())) {
                if (key.startsWith('section_settings[')) {
                    formData.delete(key);
                }
            }
            formData.set('section_settings_json', jsonStr);
        }

        if (disableRawInputs) {
            fields.forEach((el) => {
                el.dataset.bzWasDisabled = el.disabled ? '1' : '0';
                el.disabled = true;
            });
            // Re-enable shortly after submit in case submission is cancelled/prevented
            setTimeout(() => {
                fields.forEach((el) => {
                    if (el.dataset.bzWasDisabled === '0') {
                        el.disabled = false;
                    }
                });
            }, 3000);
        }
    };

    function addFaqItemToBlock(blockIdx) {
        const container = document.getElementById(`faqItemsContainer-${blockIdx}`);
        if (!container) return;
        const nextItemIdx = container.querySelectorAll('.faq-item-row').length + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'p-3.5 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 space-y-2 faq-item-row';
        div.dataset.index = nextItemIdx;
        div.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-mono text-slate-400 font-bold">Q&A Item</span>
                <button type="button" onclick="this.closest('.faq-item-row').remove()" class="text-rose-500 hover:text-rose-700 text-xs">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <input type="text" name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][question_en]" value="" placeholder="Question (EN)" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                <input type="text" name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][question_ar]" value="" dir="rtl" placeholder="السؤال (AR)" class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <textarea name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][answer_en]" rows="2" placeholder="Answer (EN)" class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white"></textarea>
                <textarea name="section_settings[custom_blocks][${blockIdx}][items][${nextItemIdx}][answer_ar]" rows="2" dir="rtl" placeholder="الإجابة (AR)" class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal"></textarea>
            </div>
        `;
        container.appendChild(div);
    }

    function syncHeroOverlaysPreview() { scheduleLivePreviewSync(); }
    function syncProtocolDurationsPreview() { scheduleLivePreviewSync(); }
    function syncBuyBoxPreview() { scheduleLivePreviewSync(); }

    // Initialize HUD & Attach Automatic Live Listeners on load
    document.addEventListener('DOMContentLoaded', () => {
        triggerStickyPreviewSync();

        const container = document.getElementById('customizerSectionCardsContainer');
        const form = container?.closest('form') || document.getElementById('productEditForm') || document.getElementById('productCreationForm');

        if (form) {
            const onFormFieldChange = (e) => {
                const name = e.target?.getAttribute?.('name') || '';
                if (
                    name.startsWith('section_settings[') ||
                    ['name_en', 'name_ar', 'price', 'sale_price', 'sku', 'product_size', 'usage_en', 'usage_ar', 'clinical_mechanism', 'warnings', 'contraindications'].includes(name)
                ) {
                    scheduleLivePreviewSync();
                }
            };
            form.addEventListener('input', onFormFieldChange);
            form.addEventListener('change', onFormFieldChange);
        }

        if (container && typeof MutationObserver !== 'undefined') {
            const observer = new MutationObserver(() => {
                scheduleLivePreviewSync();
            });
            observer.observe(container, { childList: true, subtree: true });
        }
    });
</script>

{{-- BZ-OS Visual FontAwesome Clinical Icon Selector System --}}
@include('admin.products.partials.customizer.icon_picker_system')

