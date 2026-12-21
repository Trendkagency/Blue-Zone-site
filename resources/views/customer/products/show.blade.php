@php
    $isRtl = app()->getLocale() === 'ar';
    $isObj = is_object($product);

    $pSlug = $isObj ? ($product->slug ?? 'blue-mind') : ($product['slug'] ?? 'blue-mind');
    $pId = $isObj ? ($product->id ?? 1) : ($product['id'] ?? 1);
    
    $pNameEn = $isObj ? ($product->name_en ?? $product->name ?? 'BLUE MIND') : ($product['name_en'] ?? $product['name'] ?? 'BLUE MIND');
    $pNameAr = $isObj ? ($product->name_ar ?? $pNameEn) : ($product['name_ar'] ?? $pNameEn);
    $pName = $isRtl && !empty($pNameAr) ? $pNameAr : $pNameEn;
        
    $pTagline = $isObj
        ? ($isRtl && !empty($product->tagline_ar) ? $product->tagline_ar : ($product->tagline_en ?? 'SYNAPTIC PLASTICITY & NEURAL LONGEVITY'))
        : ($isRtl && !empty($product['tagline_ar']) ? $product['tagline_ar'] : ($product['tagline_en'] ?? 'SYNAPTIC PLASTICITY & NEURAL LONGEVITY'));

    $pCategory = $isObj 
        ? (($product->relationLoaded('category') && $product->category)
            ? ($isRtl && !empty($product->category->name_ar) ? $product->category->name_ar : ($product->category->name ?? 'COGNITIVE'))
            : 'COGNITIVE')
        : ($isRtl && !empty($product['category_ar']) ? $product['category_ar'] : ($product['category_en'] ?? 'COGNITIVE'));

    $rawImageVal = $isObj ? ($product->primary_image_url ?? $product->image) : ($product['image'] ?? null);
    $pImage = \App\Models\Product::normalizeUrl($rawImageVal);

    $gallerySource = $isObj 
        ? ($product->gallery_urls ?? $product->images ?? []) 
        : ($product['gallery_urls'] ?? $product['images'] ?? []);
    if (!is_array($gallerySource)) $gallerySource = [];

    $pImages = [];
    if (!empty($pImage)) {
        $pImages[] = $pImage;
    }
    foreach ($gallerySource as $gItem) {
        $normG = \App\Models\Product::normalizeUrl($gItem);
        if (!empty($normG) && !in_array($normG, $pImages, true)) {
            $pImages[] = $normG;
        }
    }
    if (empty($pImages)) {
        $pImages = [$pImage];
    }

    $pShortDesc = $isObj 
        ? ($isRtl && !empty($product->short_description_ar) ? $product->short_description_ar : ($product->short_description_en ?? $product->short_description ?? 'Precision clinical formulation inspired by Blue Zone longevity research.'))
        : ($isRtl && !empty($product['short_description_ar']) ? $product['short_description_ar'] : ($product['short_description_en'] ?? 'Precision clinical formulation inspired by Blue Zone longevity research.'));

    $pDescription = $isObj 
        ? ($isRtl && !empty($product->description_ar) ? $product->description_ar : ($product->description_en ?? $product->description ?? ''))
        : ($isRtl && !empty($product['description_ar']) ? $product['description_ar'] : ($product['description_en'] ?? ''));

    if (empty($pDescription)) {
        $pDescription = $pShortDesc;
    }

    $pPrice = $isObj ? ($product->price ?? 79) : ($product['price'] ?? 79);
    $pSalePrice = $isObj ? ($product->sale_price ?? null) : ($product['sale_price'] ?? null);
    $hasSale = $pSalePrice !== null && $pPrice !== null && (float) $pSalePrice < (float) $pPrice;
    $displayPrice = $hasSale ? $pSalePrice : $pPrice;
    $discountPercentage = $hasSale ? round((((float) $pPrice - (float) $pSalePrice) / (float) $pPrice) * 100) : 0;

    $pSku = $isObj ? ($product->sku ?? 'BZ-' . strtoupper(substr($pSlug, 0, 3)) . '-001') : ($product['sku'] ?? 'BZ-MND-001');
    $pRating = $isObj ? ($product->rating ?? 4.95) : ($product['rating'] ?? 4.95);
    $pReviewsCount = $isObj ? ($product->reviews_count ?? 340) : ($product['reviews_count'] ?? 340);
    $pStock = $isObj ? ($product->stock_online ?? 95) : ($product['stock_online'] ?? 95);

    // Product Details Dynamic Section Settings (resolved with product-level overrides & device responsiveness)
    $getSecConf = function (string $key) use ($product, $isObj) {
        if ($isObj && method_exists($product, 'getSectionConfig')) {
            return $product->getSectionConfig($key);
        }
        $dummy = new \App\Models\Product();
        if (is_array($product) && isset($product['section_settings'])) {
            $dummy->section_settings = $product['section_settings'];
        }
        return $dummy->getSectionConfig($key);
    };

    $secDossier = $getSecConf('dossier');
    $sec1 = $getSecConf('sec1');
    $sec2 = $getSecConf('sec2');
    $sec3 = $getSecConf('sec3');
    $sec4 = $getSecConf('sec4');
    $sec5 = $getSecConf('sec5');
    $sec6 = $getSecConf('sec6');

    // Dynamic Product Buttons Customizer Settings
    $secBuyBox = $getSecConf('buy_box');
    $secRelated = $getSecConf('related');
    $bundleData = $isObj ? $product->getSynergisticBundle() : null;

    // Modular Engine Configurations
    $heroHeader = $isObj && method_exists($product, 'getHeroHeaderConfig')
        ? $product->getHeroHeaderConfig()
        : (new \App\Models\Product())->getHeroHeaderConfig();

    $dossierOrder = $isObj && method_exists($product, 'getDossierSectionOrder')
        ? $product->getDossierSectionOrder()
        : \App\Services\Product\ProductSectionSettingsService::DEFAULT_DOSSIER_ORDER;

    $heroOverlays = $isObj && method_exists($product, 'getHeroOverlaysConfig') 
        ? $product->getHeroOverlaysConfig() 
        : (new \App\Models\Product())->getHeroOverlaysConfig();

    $buyBoxConf = $isObj && method_exists($product, 'getBuyBoxConfig') 
        ? $product->getBuyBoxConfig() 
        : (new \App\Models\Product())->getBuyBoxConfig();

    $protocolDurations = $isObj && method_exists($product, 'getProtocolDurationsConfig') 
        ? $product->getProtocolDurationsConfig() 
        : (new \App\Models\Product())->getProtocolDurationsConfig();

    $customBlocks = $isObj && method_exists($product, 'getCustomBlocksConfig') 
        ? $product->getCustomBlocksConfig() 
        : [];

    $buyBtnText = $buyBoxConf['btn_add_cart'];
    $buyBtnIcon = \App\Models\Setting::get('btn_buy_now_icon', 'fa-cart-shopping');
    $buyBtnSubtext = $buyBoxConf['cta_subtext'];
    $stockStatusText = $buyBoxConf['stock_status'];
    $saveBadgeText = $buyBoxConf['save_badge'];
    $guaranteeDays = $buyBoxConf['guarantee_days'];
    $guaranteeText = $buyBoxConf['guarantee_text'];
    $guaranteeTitle = $buyBoxConf['guarantee_title'];
    $trustBadges = $buyBoxConf['trust_badges'];
    $bundleBtnText = !empty($bundleData['cta_text'])
        ? $bundleData['cta_text']
        : \App\Models\Setting::get('btn_bundle_buy_text_' . ($isRtl ? 'ar' : 'en'), ($isRtl ? 'إضافة البروتوكول التكاملي بالكامل للسلة' : 'Add Complete Protocol to Cart'));

    $pdSettings = [
        'dossier_enabled' => $secDossier['is_visible'],
        'dossier_badge' => $secDossier['badge'],
        'dossier_title' => $secDossier['title'],
        
        'sec1_enabled' => $sec1['is_visible'],
        'sec1_badge' => $sec1['badge'],
        'sec1_title' => $sec1['title'],

        'sec2_enabled' => $sec2['is_visible'],
        'sec2_badge' => $sec2['badge'],
        'sec2_title' => $sec2['title'],

        'sec3_enabled' => $sec3['is_visible'],
        'sec3_badge' => $sec3['badge'],
        'sec3_title' => $sec3['title'],

        'sec4_enabled' => $sec4['is_visible'],
        'sec4_badge' => $sec4['badge'],
        'sec4_title' => $sec4['title'],

        'sec5_enabled' => $sec5['is_visible'],
        'sec5_badge' => $sec5['badge'],
        'sec5_title' => $sec5['title'],

        'sec6_enabled' => $sec6['is_visible'],
        'sec6_badge' => $sec6['badge'],
        'sec6_title' => $sec6['title'],

        'related_enabled' => $secRelated['is_visible'],
        'related_badge' => $secRelated['badge'],
        'related_title' => $secRelated['title'],
    ];

    // Dynamic resolution helper
    $getVal = function ($fieldEn, $fieldAr = null) use ($product, $isRtl, $isObj) {
        if ($isRtl && $fieldAr) {
            $arVal = $isObj ? ($product->{$fieldAr} ?? null) : ($product[$fieldAr] ?? null);
            if (!empty($arVal)) return $arVal;
        }
        $enVal = $isObj ? ($product->{$fieldEn} ?? null) : ($product[$fieldEn] ?? null);
        if (!empty($enVal)) return $enVal;
        if ($fieldAr) {
            $fallbackAr = $isObj ? ($product->{$fieldAr} ?? null) : ($product[$fieldAr] ?? null);
            if (!empty($fallbackAr)) return $fallbackAr;
        }
        return null;
    };

    // Ingredients Resolution
    $rawIngredients = $isObj ? ($product->ingredients ?? []) : ($product['ingredients'] ?? []);
    if (is_string($rawIngredients)) {
        $rawIngredients = json_decode($rawIngredients, true) ?: [];
    }

    $defaultIngredientsBySlug = [
        'blue-mind' => [
            ['name_en' => 'Ginkgo Biloba Extract (50:1 Standardized)', 'name_ar' => 'مستخلص الجنكة بيلوبا المعياري (50:1)', 'dose' => '120 mg', 'role' => 'Cerebral perfusion & microvascular blood flow', 'origin' => 'Mediterranean Leaf'],
            ['name_en' => 'Phosphatidylserine Matrix', 'name_ar' => 'مصفوفة فوسفاتيديل سيرين النشطة', 'dose' => '150 mg', 'role' => 'Neuronal synaptic membrane fluidity & acetylcholine', 'origin' => 'Sunflower Lecithin'],
            ['name_en' => 'Phosphatidylcholine Complex', 'name_ar' => 'مركب فوسفاتيديل كولين النقي', 'dose' => '100 mg', 'role' => 'Neurotransmitter precursor & memory retention', 'origin' => 'Bio-Identical'],
            ['name_en' => 'Kaneka Ubiquinol (CoQ10)', 'name_ar' => 'يوبيكوينول كانيكا المنقى (CoQ10)', 'dose' => '100 mg', 'role' => 'Cellular mitochondrial respiratory chain defense', 'origin' => 'Bio-Fermented Yeast'],
            ['name_en' => 'Setria® L-Glutathione', 'name_ar' => 'إل-جلوتاثيون نقي (Setria®)', 'dose' => '50 mg', 'role' => 'Master neural intracellular antioxidant', 'origin' => 'Fermented Bio-Active'],
        ],
        'blue-cell' => [
            ['name_en' => 'Pharmaceutical β-NMN (99.8% Pure)', 'name_ar' => 'بيتا-NMN دوائي فائق النقاء (99.8%)', 'dose' => '300 mg', 'role' => 'Direct intracellular NAD+ biosynthetic precursor', 'origin' => 'Enzymatic Bio-Synthesis'],
            ['name_en' => 'Micronized Trans-Resveratrol', 'name_ar' => 'ترانس-ريسفيراترول ميكروني مجزأ', 'dose' => '200 mg', 'role' => 'Allosteric activator of longevity sirtuins SIRT1', 'origin' => 'Japanese Knotweed'],
            ['name_en' => 'Apigenin Botanical Complex', 'name_ar' => 'مركب الأبيجينين النباتي المركز', 'dose' => '50 mg', 'role' => 'CD38 enzymatic inhibitor preserving cellular NAD+', 'origin' => 'Chamomile Flower'],
            ['name_en' => 'PQQ (Pyrroloquinoline Quinone)', 'name_ar' => 'بيرولوكينولين كينون (PQQ)', 'dose' => '20 mg', 'role' => 'Stimulates de-novo mitochondrial biogenesis', 'origin' => 'Organic Ferment'],
        ],
        'blue-sleep' => [
            ['name_en' => 'Standardized Tart Cherry (Anthocyanins)', 'name_ar' => 'مستخلص الكرز الحامض المعياري', 'dose' => '400 mg', 'role' => 'Natural circadian melatonin peptide balance', 'origin' => 'Montmorency Cherry'],
            ['name_en' => 'Magnesium Bisglycinate Chelate', 'name_ar' => 'مغنيسيوم بيسجليسينات مخلبي', 'dose' => '250 mg', 'role' => 'GABAergic receptor relaxation & muscle recovery', 'origin' => 'Fully Chelated'],
            ['name_en' => 'L-Theanine Bio-Pure', 'name_ar' => 'إل-ثيانين نقي بيولوجياً', 'dose' => '200 mg', 'role' => 'Promotes alpha-brainwave architecture', 'origin' => 'Green Tea Extract'],
            ['name_en' => 'Valerian Root Supercritical Extract', 'name_ar' => 'مستخلص جذر الناردين عالي النقاوة', 'dose' => '150 mg', 'role' => 'Enhances slow-wave delta restorative sleep', 'origin' => 'European Botanical'],
        ],
        'blue-defense' => [
            ['name_en' => 'Elderberry Extract (Sambucus Nigra)', 'name_ar' => 'مستخلص الخلسان الأسود المركز', 'dose' => '500 mg', 'role' => 'Mucosal barrier defense & viral shielding', 'origin' => 'Wild European Berry'],
            ['name_en' => 'Liposomal Vitamin C', 'name_ar' => 'فيتامين سي الجسيمي فائق الامتصاص', 'dose' => '500 mg', 'role' => 'Phagocyte stimulation & collagen protection', 'origin' => 'Liposomal Matrix'],
            ['name_en' => 'Zinc Picolinate Bio-Chelate', 'name_ar' => 'زنك بيكولينات عالي التوافر الحيوي', 'dose' => '25 mg', 'role' => 'T-lymphocyte activation & thymus support', 'origin' => 'Chelated Mineral'],
            ['name_en' => 'Optimum Vitamin D3 (Cholecalciferol)', 'name_ar' => 'فيتامين D3 بالصورة الفعالة', 'dose' => '2500 IU', 'role' => 'Innate antimicrobial peptide modulation', 'origin' => 'Wild Lanolin'],
        ],
    ];

    if (!empty($sec1['use_custom_items']) && !empty($sec1['items']) && is_array($sec1['items'])) {
        $ingredientsList = array_map(function ($it) use ($isRtl) {
            return [
                'name_en' => $it['compound_en'] ?? '',
                'name_ar' => $it['compound_ar'] ?? '',
                'name' => $isRtl ? ($it['compound_ar'] ?? $it['compound_en'] ?? '') : ($it['compound_en'] ?? ''),
                'dose' => $it['potency'] ?? 'Standardized',
                'role' => $isRtl ? ($it['role_ar'] ?? $it['role_en'] ?? '') : ($it['role_en'] ?? $it['role_ar'] ?? ''),
                'origin' => $it['purity'] ?? '99%+ Pure',
            ];
        }, $sec1['items']);
    } else {
        $ingredientsList = !empty($rawIngredients) 
            ? $rawIngredients 
            : ($defaultIngredientsBySlug[$pSlug] ?? $defaultIngredientsBySlug['blue-mind']);
    }

    // Benefits Resolution
    $rawBenefits = $isObj ? ($product->benefits_en ?? []) : ($product['benefits_en'] ?? []);
    if ($isRtl) {
        $arBenefits = $isObj ? ($product->benefits_ar ?? []) : ($product['benefits_ar'] ?? []);
        if (!empty($arBenefits)) $rawBenefits = $arBenefits;
    }
    if (is_string($rawBenefits)) {
        $rawBenefits = json_decode($rawBenefits, true) ?: [$rawBenefits];
    }

    $defaultBenefits = $isRtl ? [
        'تعزيز سرعة الاستجابة الإدراكية والتركيز الذهني العميق دون هبوط أو توتر عصبي',
        'حماية الميتوكوندريا العصبية والأوعية الدماغية الدقيقة من الإجهاد التأكسدي والالتهابات الخلوية',
        'دعم عامل التغذية العصبية BDNF وتحفيز مرونة المشابك المسؤولة عن الذاكرة طويلة المدى',
        'توفير طاقة خلوية مستدامة لأكثر من 8 ساعات متواصلة عبر تحسين تدفق الأكسجين'
    ] : [
        'Sustained mental sharpness & deep focus without central nervous system jitters or crashes',
        'Shields neuronal mitochondria & cerebral microvessels from oxidative decay and cellular stress',
        'Supports BDNF (Brain-Derived Neurotrophic Factor) and synaptic plasticity for learning recall',
        'Optimizes cellular ATP and oxygen perfusion across blood-brain neural networks for 8+ hours'
    ];

    $benefitsList = !empty($rawBenefits) ? $rawBenefits : $defaultBenefits;

    $activeBenefits = [];
    if (!empty($sec2['use_custom_benefits']) && !empty($sec2['benefits']) && is_array($sec2['benefits'])) {
        foreach ($sec2['benefits'] as $b) {
            $bVal = is_array($b) ? ($isRtl ? ($b['text_ar'] ?? $b['text_en'] ?? '') : ($b['text_en'] ?? $b['text_ar'] ?? '')) : (string) $b;
            if (!empty($bVal)) {
                $activeBenefits[] = $bVal;
            }
        }
    }
    if (empty($activeBenefits)) {
        $activeBenefits = $benefitsList;
    }

    // Usage & Protocol Resolution
    $usageText = $getVal('usage_en', 'usage_ar') ?: ($isRtl 
        ? 'تناول كبسولتين صباحاً مع 250 مل من الماء النقي، يفضل مع مصدر دهون صحية كزيت الزيتون البكر الممتاز لتعزيز الامتصاص الحيوي للمركبات النشطة.' 
        : 'Take 2 capsules every morning with 250ml of pure mineral water, preferably alongside a healthy fat source such as cold-pressed extra virgin olive oil to maximize phospholipid bioavailability.');
    $resolvedDirectiveText = (!empty($sec3['use_custom_directive']) && !empty($sec3['primary_directive']))
        ? $sec3['primary_directive']
        : $usageText;

    $dosageText = $getVal('dosage_en', 'dosage_ar') ?: ($isRtl ? 'كبسولتان نباتيتان يومياً' : '2 Vegetable Capsules Daily');
    $packageSize = $getVal('product_size', 'package_size_ar') ?: ($isRtl ? '60 كبسولة نباتية معوية (تكفي 30 يوماً)' : '60 Enteric Vegetable Capsules (30-Day Supply)');

    // Science & Cellular Mechanism Resolution
    $clinicalMechanism = (!empty($sec4['use_custom_mechanism']) && !empty($sec4['mechanism'])) 
        ? $sec4['mechanism']
        : ($getVal('science_en', 'science_ar') 
            ?: ($isObj ? $product->clinical_mechanism : ($product['professional_info']['clinical_mechanism'] ?? null)));

    if (empty($clinicalMechanism)) {
        $clinicalMechanism = $isRtl
            ? 'يعمل المستحضر عبر آلية دوائية ثلاثية: تحفيز تكوين الأستيل كولين العصبي، الحفاظ على سلامة الغشاء الفسفوليبيدي للخلية العصبية، وتحييد الجذور الحرة داخل الميتوكوندريا لحماية الطاقة الخلوية.'
            : 'Formulated to target the core bio-energetic pathways: activates presynaptic acetylcholine synthesis, stabilizes neuronal phospholipid membrane bilayer fluidity, and quenches reactive oxygen species within mitochondrial complexes.';
    }

    // Warnings & Contraindications Resolution
    $warningsText = (!empty($sec5['use_custom_safety']) && !empty($sec5['warnings']))
        ? $sec5['warnings']
        : ($isObj ? ($product->warnings ?? null) : ($product['professional_info']['warnings'] ?? null));

    $contraindicationsText = (!empty($sec5['use_custom_safety']) && !empty($sec5['contraindications']))
        ? $sec5['contraindications']
        : ($isObj ? ($product->contraindications ?? null) : ($product['professional_info']['contraindications'] ?? null));

    if (empty($warningsText)) {
        $warningsText = $isRtl 
            ? 'يُحفظ بعيداً عن متناول الأطفال في مكان جاف وبارد تحت 25 درجة مئوية بعيداً عن أشعة الشمس المباشرة. يُنصح باستشارة الطبيب المعالج لمن يتناولون مسيلات الدم أو الحوامل والمرضعات.'
            : 'Keep out of reach of children. Store in a cool, dry, dark environment below 25°C. Individuals on anticoagulants (blood thinners) or under specialized clinical supervision should consult their physician prior to use.';
    }

    // 09. Storefront Footer & Regulatory Trust Studio Config
    $secFooter = ($product instanceof \App\Models\Product) 
        ? $product->getFooterConfig() 
        : (isset($product->id) ? \App\Models\Product::find($product->id)?->getFooterConfig() : []);
    if (empty($secFooter)) {
        $secFooter = ['is_visible' => true, 'responsive_class' => ''];
    }
@endphp

<x-layouts.customer :title="$pName . ' — ' . __('app.brand_name')" :description="$pShortDesc" :showFooter="!empty($secFooter['is_visible'])" :footerConfig="$secFooter">
    <!-- Inline Scoped CSS for Ultra-Smooth Collapsible Accordion Grid Animations -->
    @push('styles')
    <style>
        .bz-collapsible-grid {
            display: grid;
            grid-template-rows: 0fr;
            transition: grid-template-rows 0.38s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s ease;
            opacity: 0;
        }
        .bz-collapsible-item.is-open .bz-collapsible-grid {
            grid-template-rows: 1fr;
            opacity: 1;
        }
        .bz-collapsible-inner {
            overflow: hidden;
        }
        .bz-chevron-icon {
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .bz-collapsible-item.is-open .bz-chevron-icon {
            transform: rotate(180deg);
        }
        .bz-collapsible-item.is-open {
            border-color: rgba(103, 179, 74, 0.45);
            box-shadow: 0 12px 30px -10px rgba(10, 79, 120, 0.08);
        }
        .filter-tab-pill.active {
            background: #0A4F78;
            color: #ffffff;
            border-color: #0A4F78;
        }
        .dark .filter-tab-pill.active {
            background: #2A8FC2;
            color: #031827;
            border-color: #2A8FC2;
        }
        @keyframes bzPulseGlow {
            0%, 100% { opacity: 0.6; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.15); }
        }
        .bz-pulse-dot {
            animation: bzPulseGlow 2.5s infinite ease-in-out;
        }
    </style>
    @endpush

    <div class="py-10 sm:py-16 bg-[#F6F5EF] dark:bg-[#031827] min-h-screen transition-colors">
      <div id="product-detail-container" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
        
        <!-- Top Back Navigation & Breadcrumb -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-4 border-b border-[#0A4F78]/15">
          <a href="{{ route('customer.products') }}" class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-widest text-[#0A4F78] dark:text-[#2A8FC2] hover:text-[#67B34A] transition-colors">
            <i class="fa-solid fa-arrow-left rtl:rotate-180 mr-1.5 ml-1.5"></i> {{ $heroHeader['back_to_products'] }}
          </a>
          <div class="text-[11px] font-bold uppercase tracking-widest text-[#031827]/60 dark:text-[#F6F5EF]/60">
            <a href="{{ route('customer.home') }}" class="hover:text-[#0A4F78] dark:hover:text-[#2A8FC2]">{{ $heroHeader['breadcrumb_home'] }}</a> / 
            <a href="{{ route('customer.products') }}" class="hover:text-[#0A4F78] dark:hover:text-[#2A8FC2]">{{ $heroHeader['breadcrumb_products'] }}</a> / 
            <span class="text-[#0A4F78] dark:text-[#2A8FC2]">{{ $pName }}</span>
          </div>
        </div>

        <!-- 1. PRODUCT HERO & BUY BOX -->
        @if($secBuyBox['is_visible'])
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start {{ $secBuyBox['responsive_class'] }}">
          
          <!-- Image Gallery Container -->
          <div class="lg:col-span-6 space-y-4">
            <div class="aspect-square rounded-3xl overflow-hidden border border-[#0A4F78]/20 shadow-2xl relative bg-[#031827] group">
              <img 
                id="product-main-img"
                src="{{ $pImage }}" 
                alt="{{ $pName }}" 
                width="600"
                height="600"
                fetchpriority="high"
                decoding="async"
                onerror="this.onerror=null; this.src='/assets/products/{{ $pSlug }}.jpg'; this.onerror=function(){this.src='/assets/products/blue-mind.jpg';};" 
                class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-700 ease-out" 
              />
              <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#031827]/50 via-transparent to-transparent"></div>
              <div class="pointer-events-none absolute inset-0 ring-1 ring-inset ring-white/10 rounded-3xl"></div>
              
              <!-- Category Badge -->
              <span class="absolute top-4 left-4 rtl:left-auto rtl:right-4 z-20 text-[11px] font-black uppercase tracking-widest px-3 py-1.5 rounded-full bg-white/95 dark:bg-[#031827]/95 text-[#0A4F78] dark:text-[#2A8FC2] backdrop-blur-md shadow-md border border-white/40 dark:border-[#2A8FC2]/40">
                {{ $pCategory }}
              </span>

              <!-- Dynamic Floating Badges & Overlays (Refined Glassmorphic Margins) -->
              @if(!empty($heroOverlays['is_visible']) && !empty($heroOverlays['badges']))
                @php
                  $groupedBadges = collect($heroOverlays['badges'])->groupBy('position');
                @endphp

                <!-- Top Right Badges (Constrained Stack in Outer Corner, Never Obstructing Bottle) -->
                @if(!empty($groupedBadges['top_right']))
                  <div class="absolute top-4 right-4 rtl:right-auto rtl:left-4 z-20 flex flex-col items-end rtl:items-start gap-1.5 max-w-[48%] pointer-events-auto {{ $heroOverlays['responsive_class'] ?? '' }}">
                    @foreach($groupedBadges['top_right'] as $bdg)
                      @php
                        $bText = $isRtl && !empty($bdg['text_ar']) ? $bdg['text_ar'] : ($bdg['text_en'] ?? '');
                        $bFull = $isRtl && !empty($bdg['full_ar']) ? $bdg['full_ar'] : ($bdg['full_en'] ?? $bText);
                      @endphp
                      @if(!empty($bText))
                        <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#031827]/80 dark:bg-[#031827]/90 backdrop-blur-md border border-white/20 text-[10px] text-white font-mono shadow-md hover:bg-[#031827]/95 transition-all max-w-full" title="{{ $bFull }}">
                          @if(!empty($bdg['icon']))
                            <i class="fa-solid {{ $bdg['icon'] }} text-[#67B34A] text-xs shrink-0"></i>
                          @endif
                          <span class="truncate max-w-[150px] sm:max-w-[200px]">{{ $bText }}</span>
                        </div>
                      @endif
                    @endforeach
                  </div>
                @endif

                <!-- Top Left Badges (Stacked below Category Badge) -->
                @if(!empty($groupedBadges['top_left']))
                  <div class="absolute top-14 left-4 rtl:left-auto rtl:right-4 z-20 flex flex-col items-start rtl:items-end gap-1.5 max-w-[48%] pointer-events-auto {{ $heroOverlays['responsive_class'] ?? '' }}">
                    @foreach($groupedBadges['top_left'] as $bdg)
                      @php
                        $bText = $isRtl && !empty($bdg['text_ar']) ? $bdg['text_ar'] : ($bdg['text_en'] ?? '');
                        $bFull = $isRtl && !empty($bdg['full_ar']) ? $bdg['full_ar'] : ($bdg['full_en'] ?? $bText);
                      @endphp
                      @if(!empty($bText))
                        <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#031827]/80 dark:bg-[#031827]/90 backdrop-blur-md border border-white/20 text-[10px] text-white font-mono shadow-md hover:bg-[#031827]/95 transition-all max-w-full" title="{{ $bFull }}">
                          @if(($bdg['style'] ?? 'pill') === 'pulse_dot')
                            <span class="w-2 h-2 rounded-full bg-[#67B34A] bz-pulse-dot shrink-0"></span>
                          @elseif(!empty($bdg['icon']))
                            <i class="fa-solid {{ $bdg['icon'] }} text-[#67B34A] text-xs shrink-0"></i>
                          @endif
                          <span class="truncate max-w-[150px] sm:max-w-[200px]">{{ $bText }}</span>
                        </div>
                      @endif
                    @endforeach
                  </div>
                @endif

                <!-- Bottom Left Badges (e.g. HPLC TRIPLE-ASSAYED) -->
                @if(!empty($groupedBadges['bottom_left']))
                  <div class="absolute bottom-4 left-4 rtl:left-auto rtl:right-4 z-20 flex flex-col items-start rtl:items-end gap-1.5 max-w-[48%] pointer-events-auto {{ $heroOverlays['responsive_class'] ?? '' }}">
                    @foreach($groupedBadges['bottom_left'] as $bdg)
                      @php
                        $bText = $isRtl && !empty($bdg['text_ar']) ? $bdg['text_ar'] : ($bdg['text_en'] ?? '');
                        $bFull = $isRtl && !empty($bdg['full_ar']) ? $bdg['full_ar'] : ($bdg['full_en'] ?? $bText);
                      @endphp
                      @if(!empty($bText))
                        <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#031827]/85 backdrop-blur-md border border-white/20 text-[10px] sm:text-[11px] text-white font-mono shadow-md" title="{{ $bFull }}">
                          @if(($bdg['style'] ?? 'pill') === 'pulse_dot')
                            <span class="w-2 h-2 rounded-full bg-[#67B34A] bz-pulse-dot shrink-0"></span>
                          @elseif(!empty($bdg['icon']))
                            <i class="fa-solid {{ $bdg['icon'] }} text-[#67B34A] shrink-0"></i>
                          @endif
                          <span class="truncate">{{ $bText }}</span>
                        </div>
                      @endif
                    @endforeach
                  </div>
                @endif

                <!-- Bottom Right Badges + Watermark -->
                @if(!empty($groupedBadges['bottom_right']))
                  <div class="absolute bottom-10 right-4 rtl:right-auto rtl:left-4 z-20 flex flex-col items-end rtl:items-start gap-1.5 max-w-[48%] pointer-events-auto {{ $heroOverlays['responsive_class'] ?? '' }}">
                    @foreach($groupedBadges['bottom_right'] as $bdg)
                      @php
                        $bText = $isRtl && !empty($bdg['text_ar']) ? $bdg['text_ar'] : ($bdg['text_en'] ?? '');
                        $bFull = $isRtl && !empty($bdg['full_ar']) ? $bdg['full_ar'] : ($bdg['full_en'] ?? $bText);
                      @endphp
                      @if(!empty($bText))
                        <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#031827]/85 backdrop-blur-md border border-white/20 text-[10px] sm:text-[11px] text-white font-mono shadow-md" title="{{ $bFull }}">
                          @if(($bdg['style'] ?? 'pill') === 'pulse_dot')
                            <span class="w-2 h-2 rounded-full bg-[#67B34A] bz-pulse-dot shrink-0"></span>
                          @elseif(!empty($bdg['icon']))
                            <i class="fa-solid {{ $bdg['icon'] }} text-[#67B34A] shrink-0"></i>
                          @endif
                          <span class="truncate">{{ $bText }}</span>
                        </div>
                      @endif
                    @endforeach
                  </div>
                @endif

                <!-- Bottom Right Watermark -->
                @if(!empty($heroOverlays['watermark_enabled']) && !empty($heroOverlays['watermark']))
                  <div class="absolute bottom-4 right-4 rtl:right-auto rtl:left-4 z-10 text-[10px] sm:text-[11px] font-bold text-white/40 tracking-widest font-mono pointer-events-none uppercase {{ $heroOverlays['responsive_class'] ?? '' }}">
                    {{ $heroOverlays['watermark'] }}
                  </div>
                @endif
              @elseif(!empty($heroOverlays['is_visible']) && empty($heroOverlays['badges_customized']))
                <!-- Fallback Live Verification Pill only when Hero Overlays has never been customized -->
                <div class="absolute bottom-4 left-4 rtl:left-auto rtl:right-4 z-20 flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#031827]/85 backdrop-blur-md border border-white/20 text-[10px] sm:text-[11px] text-white font-mono {{ $heroOverlays['responsive_class'] ?? '' }}">
                  <span class="w-2 h-2 rounded-full bg-[#67B34A] bz-pulse-dot"></span>
                  <span>HPLC TRIPLE-ASSAYED</span>
                </div>
              @endif
              @if(!empty($heroOverlays['is_visible']) && empty($heroOverlays['badges']) && !empty($heroOverlays['watermark_enabled']) && !empty($heroOverlays['watermark']))
                <div class="absolute bottom-4 right-4 rtl:right-auto rtl:left-4 z-10 text-[10px] sm:text-[11px] font-bold text-white/40 tracking-widest font-mono pointer-events-none uppercase {{ $heroOverlays['responsive_class'] ?? '' }}">
                  {{ $heroOverlays['watermark'] }}
                </div>
              @endif
            </div>

            <!-- Clinical Highlights Rail Beneath Primary Image -->
            @if(!empty($heroOverlays['is_visible']) && !empty($heroOverlays['badges']))
              <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none pt-1 {{ $heroOverlays['responsive_class'] ?? '' }}">
                @foreach($heroOverlays['badges'] as $bdg)
                  @php
                    $bText = $isRtl && !empty($bdg['text_ar']) ? $bdg['text_ar'] : ($bdg['text_en'] ?? '');
                    $bFull = $isRtl && !empty($bdg['full_ar']) ? $bdg['full_ar'] : ($bdg['full_en'] ?? $bText);
                  @endphp
                  @if(!empty($bText))
                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-[#062B49] border border-slate-200/90 dark:border-[#0A4F78]/30 text-xs font-bold text-[#031827] dark:text-white shrink-0 shadow-xs hover:border-[#67B34A] transition-colors" title="{{ $bFull }}">
                      <i class="fa-solid {{ $bdg['icon'] ?? 'fa-circle-check' }} text-[#67B34A] text-xs"></i>
                      <span class="truncate max-w-[240px]">{{ $bText }}</span>
                    </div>
                  @endif
                @endforeach
              </div>
            @endif

            <!-- Thumbnail Carousel if Multiple Images -->
            @if(count($pImages) > 1)
              <div class="flex gap-3 overflow-x-auto pb-2 scrollbar-none" id="product-thumbnails-container">
                @foreach($pImages as $idx => $tImg)
                  <button type="button" onclick="switchMainImage('{{ $tImg }}', this)" 
                    class="w-20 h-20 rounded-xl overflow-hidden border-2 transition-all shrink-0 cursor-pointer {{ $idx === 0 ? 'border-[#67B34A] ring-2 ring-[#67B34A]/30' : 'border-[#0A4F78]/20 opacity-70 hover:opacity-100' }}">
                    <img src="{{ $tImg }}" 
                         alt="{{ $pName }} thumbnail {{ $idx + 1 }}" 
                         width="80"
                         height="80"
                         loading="lazy"
                         decoding="async"
                         class="w-full h-full object-cover" 
                         onerror="this.onerror=null; this.closest('button').style.display='none';" />
                  </button>
                @endforeach
              </div>
            @endif
          </div>

          <!-- Product Buy Box Details -->
          <div class="lg:col-span-6 space-y-6">
            <div class="space-y-2">
              <div class="flex items-center gap-2.5 flex-wrap">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#67B34A]/15 text-[#67B34A] font-bold text-xs">
                  <i class="fa-solid fa-star text-amber-400"></i>
                  <span>{{ number_format($pRating, 2) }}</span>
                </div>
                <span class="text-xs text-[#031827]/60 dark:text-[#F6F5EF]/60 font-medium">
                  ({{ $pReviewsCount }}+ {{ $heroHeader['reviews_label'] }})
                </span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#0A4F78]/10 text-[#0A4F78] dark:bg-[#2A8FC2]/10 dark:text-[#2A8FC2] font-mono font-bold">
                  {{ $heroHeader['sku_label'] }} {{ $pSku }}
                </span>
              </div>

              <h1 class="text-3xl sm:text-5xl font-black text-[#031827] dark:text-[#F6F5EF] tracking-tight">
                {{ $pName }}
              </h1>
              
              <p class="text-xs uppercase font-extrabold tracking-widest text-[#0A4F78] dark:text-[#2A8FC2]">
                {{ $pTagline }}
              </p>
            </div>

            @php
              $firstTier = (!empty($protocolDurations['tiers'])) ? $protocolDurations['tiers'][0] : null;
              $initialShowDiscount = $hasSale || (!empty($firstTier) && $firstTier['discount_amount'] > 0);
              $initialOriginalPrice = $hasSale ? $pPrice : ($firstTier['raw_total'] ?? $displayPrice);
              $initialBadgeText = $saveBadgeText ?: (!empty($firstTier['display_badge']) ? $firstTier['display_badge'] : '');
            @endphp
            <!-- Price & Stock Status -->
            <div class="flex items-center gap-3.5 flex-wrap">
              <div class="text-3xl sm:text-4xl font-black text-[#0A4F78] dark:text-[#2A8FC2]" id="detail-display-price">
                @currency($displayPrice)
              </div>
              <div class="text-xl line-through text-[#031827]/40 dark:text-[#F6F5EF]/40 font-mono {{ $initialShowDiscount ? '' : 'hidden' }}" id="detail-strikethrough-price">
                @currency($initialOriginalPrice)
              </div>
              <span id="detail-savings-badge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#02131F]/90 dark:bg-[#062B49]/95 text-white border border-emerald-500/30 shadow-md {{ $initialShowDiscount ? '' : 'hidden' }}">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="detail-savings-badge-text" class="font-mono text-emerald-400 dark:text-[#B8D98A] font-black text-xs tracking-tight">
                  {{ $initialBadgeText }}
                </span>
              </span>
              <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1 rounded-full {{ $pStock > 10 ? 'bg-[#67B34A]/15 text-[#67B34A]' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }}">
                <span class="w-2 h-2 rounded-full {{ $pStock > 10 ? 'bg-[#67B34A]' : 'bg-amber-500' }}"></span>
                <span>{{ $stockStatusText }}</span>
              </span>
            </div>

            <p class="text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 leading-relaxed font-medium">
              {{ $pDescription }}
            </p>

            <!-- Dynamic Protocol Duration Tiers -->
            @if(!empty($protocolDurations['is_visible']) && !empty($protocolDurations['tiers']))
            <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/15 space-y-3 shadow-sm {{ $protocolDurations['responsive_class'] ?? '' }}">
              <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase tracking-wider text-[#031827] dark:text-[#F6F5EF] flex items-center gap-1.5">
                  <i class="fa-solid fa-layer-group text-primary"></i> 
                  <span>{{ $protocolDurations['heading'] }}</span>
                </span>
                <span class="text-[10px] font-mono text-[#67B34A] font-bold">
                  {{ $protocolDurations['subheading'] }}
                </span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="protocol-tiers-container">
                @foreach($protocolDurations['tiers'] as $tIdx => $tier)
                  @php
                    $isFirst = ($tIdx === 0);
                  @endphp
                  <button type="button" 
                    onclick="selectProtocolTier({{ json_encode($tier) }}, this)" 
                    data-tier-id="{{ $tier['id'] }}"
                    data-tier-multiplier="{{ $tier['multiplier'] }}"
                    data-tier-price="{{ $tier['final_price'] }}"
                    data-tier-regular="{{ $tier['raw_total'] }}"
                    data-tier-savings="{{ $tier['total_savings'] }}"
                    data-tier-title-en="{{ $tier['title_en'] }}"
                    data-tier-title-ar="{{ $tier['title_ar'] }}"
                    class="protocol-variant-btn p-3.5 rounded-2xl border-2 text-left rtl:text-right transition-all cursor-pointer relative overflow-hidden shadow-sm {{ $isFirst ? 'border-[#67B34A] bg-[#67B34A]/5' : 'border-[#0A4F78]/20 bg-white/50 dark:bg-white/5 hover:border-[#2A8FC2]' }}">
                    
                    @if(!empty($tier['display_badge']))
                      <span class="absolute top-0 right-0 rtl:right-auto rtl:left-0 text-[10px] font-mono font-black uppercase tracking-wider bg-[#02131F] dark:bg-[#0A4F78] text-emerald-400 dark:text-[#B8D98A] border-b border-l rtl:border-l-0 rtl:border-r border-emerald-500/30 px-2.5 py-0.5 rounded-bl-xl rtl:rounded-bl-none rtl:rounded-br-xl shadow-xs">
                        {{ $tier['display_badge'] }}
                      </span>
                    @endif

                    <div class="flex justify-between items-center mb-1 {{ !empty($tier['display_badge']) ? 'mt-1' : '' }}">
                      <span class="text-xs font-black text-[#031827] dark:text-white">{{ $tier['display_title'] }}</span>
                      <span class="text-xs font-bold text-[#67B34A] bg-[#67B34A]/10 px-1.5 py-0.5 rounded-md font-mono">{{ $tier['multiplier'] }}x</span>
                    </div>

                    @if(!empty($tier['display_serving']))
                      <span class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 block truncate">{{ $tier['display_serving'] }}</span>
                    @endif

                    <div class="mt-2 text-xs font-black font-mono text-[#0A4F78] dark:text-[#2A8FC2]">
                      @currency($tier['final_price'])
                      @if($tier['discount_amount'] > 0)
                        <span class="text-[10px] line-through opacity-50 ml-1 mr-1">@currency($tier['raw_total'])</span>
                      @endif
                    </div>
                  </button>
                @endforeach
              </div>
            </div>
            @endif

            <!-- Quantity & Actions -->
            <div class="space-y-4 pt-2 border-t border-[#0A4F78]/20">
              @php
                $bbRawSettings = ($isObj && is_array($product->section_settings)) ? ($product->section_settings['buy_box'] ?? []) : [];
                $bbTitleEn = trim((string) ($bbRawSettings['title_en'] ?? ''));
                $bbTitleAr = trim((string) ($bbRawSettings['title_ar'] ?? ''));
                $bbCustomTitle = $isRtl ? ($bbTitleAr ?: $bbTitleEn) : ($bbTitleEn ?: $bbTitleAr);
              @endphp
              @if($bbCustomTitle !== '')
                <h2 class="text-lg sm:text-xl font-black text-[#031827] dark:text-[#F6F5EF] tracking-tight pt-2">
                  {{ $bbCustomTitle }}
                </h2>
              @endif
              <div class="flex items-center gap-4">
                <span class="text-xs font-bold uppercase tracking-wider text-[#031827] dark:text-[#F6F5EF]">
                  {{ $buyBoxConf['qty_label'] }}
                </span>
                <div class="flex items-center border border-[#0A4F78]/30 rounded-xl overflow-hidden bg-white dark:bg-[#031827]">
                  <button type="button" onclick="updateQty(-1)" class="px-3.5 py-2.5 cursor-pointer font-bold hover:bg-[#0A4F78]/10 text-[#031827] dark:text-white transition-colors">
                    <i class="fa-solid fa-minus text-xs"></i>
                  </button>
                  <span id="detail-qty-val" class="px-4 text-xs font-bold text-[#031827] dark:text-white font-mono">1</span>
                  <button type="button" onclick="updateQty(1)" class="px-3.5 py-2.5 cursor-pointer font-bold hover:bg-[#0A4F78]/10 text-[#031827] dark:text-white transition-colors">
                    <i class="fa-solid fa-plus text-xs"></i>
                  </button>
                </div>
              </div>

              <div class="space-y-2">
                <div class="flex gap-4">
                  <button type="button" onclick="addSelectedProtocolToCart()" 
                    class="flex-1 py-4 px-6 rounded-2xl bg-[#0A4F78] hover:bg-[#062B49] text-white text-xs uppercase font-extrabold tracking-widest shadow-xl cursor-pointer transition-all active:scale-95 flex items-center justify-center gap-3">
                    <i class="fa-solid {{ $buyBtnIcon ?: 'fa-cart-shopping' }}"></i>
                    <span>{{ $buyBtnText }}</span>
                  </button>

                  <button type="button" onclick="BLUEZONE_WISHLIST.toggle('{{ $pSlug }}')" aria-label="Wishlist" 
                    class="p-4 rounded-2xl border-2 border-[#0A4F78]/30 dark:border-[#2A8FC2]/40 text-[#0A4F78] dark:text-[#2A8FC2] hover:bg-[#0A4F78]/10 font-bold cursor-pointer transition-all">
                    <i class="fa-regular fa-heart text-lg"></i>
                  </button>
                </div>

                @if(!empty($buyBoxConf['show_buy_now']) && !empty($buyBoxConf['btn_buy_now']))
                  <button type="button" onclick="buyNowSelectedProtocol()"
                    class="w-full py-3.5 px-6 rounded-2xl bg-[#67B34A] hover:bg-[#589c3f] text-[#031827] text-xs uppercase font-black tracking-widest shadow-md cursor-pointer transition-all active:scale-95 flex items-center justify-center gap-2.5 dark:text-slate-50">
                    <i class="fa-solid fa-bolt"></i>
                    <span>{{ $buyBoxConf['btn_buy_now'] }}</span>
                  </button>
                @endif

                @if(!empty($buyBtnSubtext))
                  <div class="text-[11px] font-mono text-[#67B34A] flex items-center justify-center gap-1.5 pt-0.5">
                    <i class="fa-solid fa-circle-check text-[10px]"></i>
                    <span>{{ $buyBtnSubtext }}</span>
                  </div>
                @endif
              </div>
            </div>

            <!-- Dynamic Clinical Features & Trust Badges -->
            @if(!empty($trustBadges))
            <div class="grid grid-cols-2 gap-3 pt-3 border-t border-[#0A4F78]/15 text-xs font-bold text-[#031827]/75 dark:text-[#F6F5EF]/75">
              @foreach($trustBadges as $tb)
                @php
                  $tbText = $isRtl && !empty($tb['text_ar']) ? $tb['text_ar'] : ($tb['text_en'] ?? '');
                @endphp
                @if(!empty($tbText))
                  <div class="flex items-center gap-2">
                    <i class="fa-solid {{ $tb['icon'] ?? 'fa-circle-check' }} text-[#67B34A]"></i> 
                    <span>{{ $tbText }}</span>
                  </div>
                @endif
              @endforeach
            </div>
            @endif

          </div>
        </div>
        @endif

        <!-- ========================================================================= -->
        <!-- 2. PROFESSIONAL COLLAPSIBLE PRODUCT DETAILS ACCORDION STUDIO              -->
        <!-- ========================================================================= -->
        @if($secDossier['is_visible'])
        <div class="space-y-6 pt-6 {{ $secDossier['responsive_class'] }}" id="clinical-specifications-dossier">
          
          <!-- Dossier Section Header & Interactive Controls -->
          <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 pb-4 border-b border-[#0A4F78]/20">
            <div>
              <span class="text-[11px] font-extrabold uppercase tracking-[0.28em] text-[#0A4F78] dark:text-[#2A8FC2] block mb-1">
                {{ $pdSettings['dossier_badge'] }}
              </span>
              <h2 class="text-2xl sm:text-4xl font-black text-[#031827] dark:text-[#F6F5EF] tracking-tight">
                {{ $pdSettings['dossier_title'] }}
              </h2>
              @if(!empty($secDossier['subtitle']))
                <p class="text-xs sm:text-sm text-[#031827]/70 dark:text-[#F6F5EF]/70 mt-1.5 max-w-2xl">
                  {{ $secDossier['subtitle'] }}
                </p>
              @endif
            </div>

            <!-- Accordion Global Actions -->
            <div class="flex items-center gap-2">
              <button type="button" onclick="expandAllProductDetails()" 
                class="px-3.5 py-2 rounded-xl text-xs font-bold border border-[#0A4F78]/20 dark:border-white/20 hover:bg-[#0A4F78]/10 text-[#0A4F78] dark:text-[#2A8FC2] transition-colors flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-angles-down"></i>
                <span>{{ $secDossier['expand_all'] }}</span>
              </button>
              <button type="button" onclick="collapseAllProductDetails()" 
                class="px-3.5 py-2 rounded-xl text-xs font-bold border border-[#0A4F78]/20 dark:border-white/20 hover:bg-[#0A4F78]/10 text-[#031827]/70 dark:text-[#F6F5EF]/70 transition-colors flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-angles-up"></i>
                <span>{{ $secDossier['collapse_all'] }}</span>
              </button>
            </div>
          </div>

          @if(!empty($secDossier['custom_content_enabled']) && (!empty($secDossier['custom_content']) || !empty($secDossier['custom_content_mobile'])))
            <div class="prose dark:prose-invert max-w-none text-xs sm:text-sm leading-relaxed py-2 text-[#031827] dark:text-[#F6F5EF]">
              @if(!empty($secDossier['custom_content_mobile']) && !empty($secDossier['custom_content']))
                <div class="hidden md:block">
                  {!! $secDossier['custom_content'] !!}
                </div>
                <div class="block md:hidden">
                  {!! $secDossier['custom_content_mobile'] !!}
                </div>
              @else
                {!! $secDossier['custom_content'] ?: $secDossier['custom_content_mobile'] !!}
              @endif
            </div>
          @endif

          <!-- Quick Navigation Jump Filter Pills -->
          @php
            $pillMetaMap = [
              'sec1' => ['id' => 'accordion-ingredients', 'conf' => $sec1, 'icon' => 'fa-flask-vial text-[#67B34A]', 'fallback' => $isRtl ? 'المكونات الفعالة' : 'Active Compounds'],
              'sec2' => ['id' => 'accordion-benefits', 'conf' => $sec2, 'icon' => 'fa-bolt text-amber-500', 'fallback' => $isRtl ? 'الفوائد السريرية' : 'Clinical Benefits'],
              'sec3' => ['id' => 'accordion-usage', 'conf' => $sec3, 'icon' => 'fa-calendar-check text-[#2A8FC2]', 'fallback' => $isRtl ? 'بروتوكول الاستخدام' : 'Usage Protocol'],
              'sec4' => ['id' => 'accordion-science', 'conf' => $sec4, 'icon' => 'fa-dna text-purple-500', 'fallback' => $isRtl ? 'الآلية العلمية' : 'Cellular Science'],
              'sec5' => ['id' => 'accordion-safety', 'conf' => $sec5, 'icon' => 'fa-shield-halved text-emerald-600', 'fallback' => $isRtl ? 'السلامة والتحذيرات' : 'Safety & Warnings'],
              'sec6' => ['id' => 'accordion-specs', 'conf' => $sec6, 'icon' => 'fa-certificate text-indigo-500', 'fallback' => $isRtl ? 'المواصفات والضمان' : 'Monograph & Specs'],
            ];
          @endphp
          <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none text-xs font-bold">
            @foreach($dossierOrder as $pillKey)
              @if(isset($pillMetaMap[$pillKey]) && !empty($pillMetaMap[$pillKey]['conf']['is_visible']))
                @php $pm = $pillMetaMap[$pillKey]; @endphp
                <button type="button" onclick="openAndScrollToAccordion('{{ $pm['id'] }}', this)" 
                  class="filter-tab-pill px-4 py-2 rounded-full border border-[#0A4F78]/20 text-[#031827] dark:text-[#F6F5EF] hover:border-[#0A4F78] transition-all shrink-0 flex items-center gap-2 cursor-pointer {{ $pm['conf']['responsive_class'] }}">
                  <i class="fa-solid {{ $pm['icon'] }}"></i>
                  <span>{{ $pm['conf']['title'] ?: $pm['fallback'] }}</span>
                </button>
              @endif
            @endforeach
          </div>

          <!-- THE 6 COLLAPSIBLE ACCORDION ITEMS (Dynamic Order) -->
          <div class="space-y-4">
            @foreach($dossierOrder as $secKey)

            @if($secKey === 'sec1' && $sec1['is_visible'])
            <!-- 1. ACCORDION: ACTIVE BIO-COMPOUNDS & INGREDIENTS -->
            <div id="accordion-ingredients" class="bz-collapsible-item {{ $sec1['default_open'] ? 'is-open' : '' }} {{ $sec1['responsive_class'] }} rounded-3xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/20 transition-all duration-300 overflow-hidden">
              <button type="button" onclick="toggleProductDetailItem('accordion-ingredients')" 
                class="w-full p-5 sm:p-7 flex justify-between items-center text-left rtl:text-right cursor-pointer select-none group">
                <div class="flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-[#67B34A]/15 text-[#67B34A] flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-flask-vial"></i>
                  </div>
                  <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                      <span class="text-[10px] font-mono uppercase px-2 py-0.5 rounded bg-[#67B34A]/15 text-[#67B34A] font-extrabold">{{ $sec1['section_tag'] }}</span>
                      <span class="text-[11px] font-bold text-[#031827]/60 dark:text-[#F6F5EF]/60 uppercase tracking-widest">{{ $sec1['badge'] }}</span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-[#031827] dark:text-[#F6F5EF]">
                      {{ $sec1['title'] }}
                    </h3>
                    @if(!empty($sec1['subtitle']))
                      <p class="text-xs text-[#031827]/65 dark:text-[#F6F5EF]/65 mt-0.5">{{ $sec1['subtitle'] }}</p>
                    @endif
                  </div>
                </div>

                <div class="flex items-center gap-3">
                  <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-[#0A4F78]/10 text-[#0A4F78] dark:bg-[#2A8FC2]/15 dark:text-[#2A8FC2] text-xs font-bold font-mono">
                    {{ count($ingredientsList) }} {{ $sec1['pill_count_label'] }}
                  </span>
                  <span class="bz-chevron-icon w-8 h-8 rounded-full bg-[#0A4F78]/5 dark:bg-white/5 flex items-center justify-center text-sm text-[#0A4F78] dark:text-[#2A8FC2]">
                    <i class="fa-solid fa-chevron-down"></i>
                  </span>
                </div>
              </button>

              <div class="bz-collapsible-grid">
                <div class="bz-collapsible-inner p-5 sm:p-8 pt-0 border-t border-[#0A4F78]/10 dark:border-[#0A4F78]/20 space-y-6">
                  @if($sec1['custom_content_enabled'] && (!empty($sec1['custom_content']) || !empty($sec1['custom_content_mobile'])))
                    <div class="prose dark:prose-invert max-w-none text-xs sm:text-sm leading-relaxed pt-6 text-[#031827] dark:text-[#F6F5EF]">
                      @if(!empty($sec1['custom_content_mobile']) && !empty($sec1['custom_content']))
                        <div class="hidden md:block">
                          {!! $sec1['custom_content'] !!}
                        </div>
                        <div class="block md:hidden">
                          {!! $sec1['custom_content_mobile'] !!}
                        </div>
                      @else
                        {!! $sec1['custom_content'] ?: $sec1['custom_content_mobile'] !!}
                      @endif
                    </div>
                  @else
                    <p class="text-xs sm:text-sm text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed font-medium">
                      {{ $sec1['intro'] ?: ($isRtl 
                          ? 'تخضع جميع المواد الفعالة في هذه التركيبة لمعايرة مخبرية دقيقة وفق دستور الأدوية العالمي، لضمان أعلى توافر حيوي وامتصاص خلوي دون أي شوائب اصطناعية.'
                          : 'Every active bio-compound in this formulation is calibrated to therapeutic clinical thresholds using triple third-party HPLC verification, guaranteeing maximum cellular uptake and batch-to-batch consistency.') }}
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                      @foreach($ingredientsList as $ing)
                        @php
                          $ingName = $isRtl ? ($ing['name_ar'] ?? $ing['name_en'] ?? $ing['name'] ?? '') : ($ing['name_en'] ?? $ing['name'] ?? '');
                          $ingDose = $ing['dose'] ?? $ing['dosage'] ?? $ing['amount'] ?? 'Standardized';
                          $ingRole = $ing['role'] ?? ($isRtl ? 'دعم الوظائف الحيوية الخلوية' : 'Targeted cellular biological pathway');
                          $ingOrigin = $ing['origin'] ?? ($isRtl ? 'مستخلص طبيعي' : 'Botanical Bio-Active');
                        @endphp
                        <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 relative overflow-hidden group/ing hover:border-[#67B34A]/50 transition-colors">
                          <div class="flex justify-between items-start gap-2">
                            <span class="text-xs font-bold text-[#031827] dark:text-[#F6F5EF] leading-snug">
                              {{ $ingName }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#67B34A]/15 text-[#67B34A] text-[11px] font-mono font-black shrink-0">
                              {{ $ingDose }}
                            </span>
                          </div>
                          <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed font-medium">
                            {{ $ingRole }}
                          </p>
                          <div class="pt-2 border-t border-[#0A4F78]/10 flex items-center justify-between text-[10px] text-[#0A4F78] dark:text-[#2A8FC2] font-mono">
                            <span><i class="fa-solid fa-seedling mr-1 ml-1 text-[#67B34A]"></i> {{ $ingOrigin }}</span>
                            <span>{{ $sec1['purity_tag'] }}</span>
                          </div>
                        </div>
                      @endforeach
                    </div>

                    <!-- Quality Standards Badges -->
                    @php
                      $sec1QualityBadges = !empty($sec1['quality_badges_customized'])
                        ? ($sec1['quality_badges'] ?? [])
                        : (!empty($sec1['quality_badges']) ? $sec1['quality_badges'] : [
                            ['icon' => 'fa-check-double', 'text_en' => 'Triple HPLC Assayed', 'text_ar' => 'فحص HPLC ثلاثي'],
                            ['icon' => 'fa-shield-virus', 'text_en' => 'Heavy Metal Screened', 'text_ar' => 'خالٍ من الملوثات والسموم'],
                            ['icon' => 'fa-dna', 'text_en' => '100% Non-GMO & Vegan', 'text_ar' => 'نباتي غير معدل وراثياً'],
                            ['icon' => 'fa-snowflake', 'text_en' => 'Nitrogen Flushed', 'text_ar' => 'معبأ بتقنية حفظ النيتروجين'],
                          ]);
                    @endphp
                    @if(!empty($sec1QualityBadges))
                    <div class="p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-white/5 border border-[#0A4F78]/10 flex flex-wrap gap-4 items-center justify-around text-xs font-bold text-[#0A4F78] dark:text-[#2A8FC2]">
                      @foreach($sec1QualityBadges as $qb)
                        @php $qbText = $isRtl ? ($qb['text_ar'] ?? $qb['text_en'] ?? '') : ($qb['text_en'] ?? $qb['text_ar'] ?? ''); @endphp
                        @if(!empty($qbText))
                          <span><i class="fa-solid {{ $qb['icon'] ?? 'fa-check-double' }} text-[#67B34A] mr-1.5 ml-1.5"></i> {{ $qbText }}</span>
                        @endif
                      @endforeach
                    </div>
                    @endif
                  @endif
                </div>
              </div>
            </div>
            @endif

            @if($secKey === 'sec2' && $sec2['is_visible'])
            <!-- 2. ACCORDION: CLINICAL BENEFITS & TIMELINE -->
            <div id="accordion-benefits" class="bz-collapsible-item {{ $sec2['default_open'] ? 'is-open' : '' }} {{ $sec2['responsive_class'] }} rounded-3xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/20 transition-all duration-300 overflow-hidden">
              <button type="button" onclick="toggleProductDetailItem('accordion-benefits')" 
                class="w-full p-5 sm:p-7 flex justify-between items-center text-left rtl:text-right cursor-pointer select-none group">
                <div class="flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-bolt"></i>
                  </div>
                  <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                      <span class="text-[10px] font-mono uppercase px-2 py-0.5 rounded bg-amber-500/15 text-amber-600 dark:text-amber-400 font-extrabold">{{ $sec2['section_tag'] }}</span>
                      <span class="text-[11px] font-bold text-[#031827]/60 dark:text-[#F6F5EF]/60 uppercase tracking-widest">{{ $sec2['badge'] }}</span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-[#031827] dark:text-[#F6F5EF]">
                      {{ $sec2['title'] }}
                    </h3>
                    @if(!empty($sec2['subtitle']))
                      <p class="text-xs text-[#031827]/65 dark:text-[#F6F5EF]/65 mt-0.5">{{ $sec2['subtitle'] }}</p>
                    @endif
                  </div>
                </div>

                <div class="flex items-center gap-3">
                  <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 text-xs font-bold font-mono">
                    {{ count($activeBenefits) }} {{ $sec2['pill_count_label'] }}
                  </span>
                  <span class="bz-chevron-icon w-8 h-8 rounded-full bg-[#0A4F78]/5 dark:bg-white/5 flex items-center justify-center text-sm text-[#0A4F78] dark:text-[#2A8FC2]">
                    <i class="fa-solid fa-chevron-down"></i>
                  </span>
                </div>
              </button>

              <div class="bz-collapsible-grid">
                <div class="bz-collapsible-inner p-5 sm:p-8 pt-0 border-t border-[#0A4F78]/10 dark:border-[#0A4F78]/20 space-y-6">
                  @if($sec2['custom_content_enabled'] && (!empty($sec2['custom_content']) || !empty($sec2['custom_content_mobile'])))
                    <div class="prose dark:prose-invert max-w-none text-xs sm:text-sm leading-relaxed pt-6 text-[#031827] dark:text-[#F6F5EF]">
                      @if(!empty($sec2['custom_content_mobile']) && !empty($sec2['custom_content']))
                        <div class="hidden md:block">
                          {!! $sec2['custom_content'] !!}
                        </div>
                        <div class="block md:hidden">
                          {!! $sec2['custom_content_mobile'] !!}
                        </div>
                      @else
                        {!! $sec2['custom_content'] ?: $sec2['custom_content_mobile'] !!}
                      @endif
                    </div>
                  @else
                    @php
                      $activePhases = !empty($sec2['phases_customized'])
                        ? ($sec2['phases'] ?? [])
                        : (!empty($sec2['phases']) && is_array($sec2['phases']) ? $sec2['phases'] : [
                          [
                            'phase_label_en' => 'Phase 1 · Days 1–7',
                            'phase_label_ar' => 'المرحلة 1 · اليوم 1 إلى 7',
                            'title_en' => 'Acute Perfusion & Alertness',
                            'title_ar' => 'الاستجابة الخلوية الفورية',
                            'description_en' => 'Immediate microcirculation enhancement and neural stamina without nervous system crash.',
                            'description_ar' => 'تحسين تدفق الدم الدماغي، رفع مستوى اليقظة، وتحييد بوادر الإجهاد الذهني اليومي.'
                          ],
                          [
                            'phase_label_en' => 'Phase 2 · Days 14–30',
                            'phase_label_ar' => 'المرحلة 2 · اليوم 14 إلى 30',
                            'title_en' => 'Synaptic Consolidation',
                            'title_ar' => 'تجدد المشابك العصبية',
                            'description_en' => 'Elevated BDNF growth signaling and sustained neurotransmitter balance for cognitive resilience.',
                            'description_ar' => 'تحفيز إشارات BDNF، استقرار غشاء الخلايا الفسفوليبيدي، وزيادة كفاءة الذاكرة العاملة.'
                          ],
                          [
                            'phase_label_en' => 'Phase 3 · Days 60+',
                            'phase_label_ar' => 'المرحلة 3 · اليوم 60 فما فوق',
                            'title_en' => 'Deep Cellular Longevity',
                            'title_ar' => 'حماية طول العمر الخلوي',
                            'description_en' => 'Mitochondrial resilience and ongoing genomic stability supporting lifelong cognitive health.',
                            'description_ar' => 'حماية شاملة للميتوكوندريا، ودعم صحة الأوعية الدموية ومرونة الأداء الدماغي الممتد.'
                          ],
                        ]);
                    @endphp

                    @if(!empty($sec2['intro']))
                      <p class="text-xs sm:text-sm text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed font-medium">
                        {{ $sec2['intro'] }}
                      </p>
                    @endif

                    @if(!empty($sec2['items']) && is_array($sec2['items']))
                      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($sec2['items'] as $bm)
                          @php
                            $bmTitle = $isRtl ? ($bm['title_ar'] ?? $bm['title_en'] ?? '') : ($bm['title_en'] ?? $bm['title_ar'] ?? '');
                            $bmDesc = $isRtl ? ($bm['description_ar'] ?? $bm['description_en'] ?? '') : ($bm['description_en'] ?? $bm['description_ar'] ?? '');
                          @endphp
                          @if(!empty($bmTitle))
                            <div class="p-4 rounded-2xl bg-amber-500/5 dark:bg-[#031827] border border-amber-500/20 space-y-1.5">
                              <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-[#031827] dark:text-white flex items-center gap-2">
                                  <i class="fa-solid {{ $bm['icon'] ?? 'fa-heart-pulse' }} text-amber-500"></i>
                                  <span>{{ $bmTitle }}</span>
                                </span>
                                @if(!empty($bm['metric']))
                                  <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 text-[10px] font-mono font-black">{{ $bm['metric'] }}</span>
                                @endif
                              </div>
                              @if(!empty($bmDesc))
                                <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">{{ $bmDesc }}</p>
                              @endif
                            </div>
                          @endif
                        @endforeach
                      </div>
                    @endif

                    <!-- Bullet list of clinical outcomes -->
                    <div class="space-y-3">
                      @foreach($activeBenefits as $benefit)
                        <div class="flex items-start gap-3 p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/10">
                          <span class="w-6 h-6 rounded-full bg-[#67B34A] text-white flex items-center justify-center shrink-0 text-xs font-bold mt-0.5">
                            <i class="fa-solid fa-check"></i>
                          </span>
                          <span class="text-xs sm:text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 font-medium leading-relaxed">
                            {{ $benefit }}
                          </span>
                        </div>
                      @endforeach
                    </div>

                    <!-- 3-Phase Cumulative Timeline -->
                    @if(!empty($activePhases))
                    <div class="space-y-3 pt-2">
                      <span class="text-xs font-extrabold uppercase tracking-widest text-[#0A4F78] dark:text-[#2A8FC2] block">
                        {{ $sec2['timeline_heading'] }}
                      </span>
                      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach($activePhases as $phIdx => $phase)
                          @php
                            $phLabel = $isRtl
                              ? ($phase['phase_label_ar'] ?? $phase['phase_label'] ?? $phase['phase_label_en'] ?? ('المرحلة ' . ($phIdx + 1)))
                              : ($phase['phase_label_en'] ?? $phase['phase_label'] ?? $phase['phase_label_ar'] ?? ('Phase ' . ($phIdx + 1)));
                            $phTitle = $isRtl ? ($phase['title_ar'] ?? $phase['title_en'] ?? '') : ($phase['title_en'] ?? $phase['title_ar'] ?? '');
                            $phDesc = $isRtl ? ($phase['description_ar'] ?? $phase['description_en'] ?? '') : ($phase['description_en'] ?? $phase['description_ar'] ?? '');
                            $phColors = ['text-[#67B34A]', 'text-[#2A8FC2]', 'text-[#0A4F78] dark:text-[#67B34A]'];
                            $colorClass = $phColors[$phIdx % 3];
                          @endphp
                          <div class="p-4 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1.5">
                            <span class="text-xs font-extrabold {{ $colorClass }} font-mono uppercase block">{{ $phLabel }}</span>
                            <h4 class="text-xs font-bold text-[#031827] dark:text-white">{{ $phTitle }}</h4>
                            <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">
                              {{ $phDesc }}
                            </p>
                          </div>
                        @endforeach
                      </div>
                    </div>
                    @endif
                  @endif
                </div>
              </div>
            </div>
            @endif

            @if($secKey === 'sec3' && $sec3['is_visible'])
            <!-- 3. ACCORDION: PROTOCOL & USAGE INSTRUCTIONS -->
            <div id="accordion-usage" class="bz-collapsible-item {{ $sec3['default_open'] ? 'is-open' : '' }} {{ $sec3['responsive_class'] }} rounded-3xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/20 transition-all duration-300 overflow-hidden">
              <button type="button" onclick="toggleProductDetailItem('accordion-usage')" 
                class="w-full p-5 sm:p-7 flex justify-between items-center text-left rtl:text-right cursor-pointer select-none group">
                <div class="flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-[#2A8FC2]/15 text-[#2A8FC2] flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-calendar-check"></i>
                  </div>
                  <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                      <span class="text-[10px] font-mono uppercase px-2 py-0.5 rounded bg-[#2A8FC2]/15 text-[#2A8FC2] font-extrabold">{{ $sec3['section_tag'] }}</span>
                      <span class="text-[11px] font-bold text-[#031827]/60 dark:text-[#F6F5EF]/60 uppercase tracking-widest">{{ $sec3['badge'] }}</span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-[#031827] dark:text-[#F6F5EF]">
                      {{ $sec3['title'] }}
                    </h3>
                    @if(!empty($sec3['subtitle']))
                      <p class="text-xs text-[#031827]/65 dark:text-[#F6F5EF]/65 mt-0.5">{{ $sec3['subtitle'] }}</p>
                    @endif
                  </div>
                </div>

                <div class="flex items-center gap-3">
                  <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-[#2A8FC2]/10 text-[#2A8FC2] text-xs font-bold font-mono">
                    {{ $sec3['dose_badge'] ?: $dosageText }}
                  </span>
                  <span class="bz-chevron-icon w-8 h-8 rounded-full bg-[#0A4F78]/5 dark:bg-white/5 flex items-center justify-center text-sm text-[#0A4F78] dark:text-[#2A8FC2]">
                    <i class="fa-solid fa-chevron-down"></i>
                  </span>
                </div>
              </button>

              <div class="bz-collapsible-grid">
                <div class="bz-collapsible-inner p-5 sm:p-8 pt-0 border-t border-[#0A4F78]/10 dark:border-[#0A4F78]/20 space-y-6">
                  @if($sec3['custom_content_enabled'] && (!empty($sec3['custom_content']) || !empty($sec3['custom_content_mobile'])))
                    <div class="prose dark:prose-invert max-w-none text-xs sm:text-sm leading-relaxed pt-6 text-[#031827] dark:text-[#F6F5EF]">
                      @if(!empty($sec3['custom_content_mobile']) && !empty($sec3['custom_content']))
                        <div class="hidden md:block">
                          {!! $sec3['custom_content'] !!}
                        </div>
                        <div class="block md:hidden">
                          {!! $sec3['custom_content_mobile'] !!}
                        </div>
                      @else
                        {!! $sec3['custom_content'] ?: $sec3['custom_content_mobile'] !!}
                      @endif
                    </div>
                  @else
                    <div class="p-4 sm:p-6 rounded-2xl bg-[#0A4F78]/5 dark:bg-[#031827] border-inline-start-4 border-primary space-y-2">
                      <span class="text-xs font-extrabold uppercase tracking-wider text-[#0A4F78] dark:text-[#2A8FC2] block">
                        <i class="fa-solid fa-circle-info mr-1 ml-1"></i> {{ $sec3['directive_label'] }}
                      </span>
                      <p class="text-xs sm:text-sm text-[#031827] dark:text-[#F6F5EF] font-medium leading-relaxed">
                        {{ $resolvedDirectiveText }}
                      </p>
                    </div>

                    <!-- Visual Protocol Cards -->
                    @php
                      $activeProtocolCards = !empty($sec3['cards_customized'])
                        ? ($sec3['cards'] ?? [])
                        : (!empty($sec3['cards']) && is_array($sec3['cards']) ? $sec3['cards'] : [
                          ['icon' => 'fa-sun', 'title_en' => '1. Timing', 'title_ar' => '1. التوقيت اليومي', 'description_en' => 'Administer each morning to harmonize with your natural circadian cortisol curve.', 'description_ar' => 'يُفضل تناوله صباحاً ليتزامن مع إيقاع الساعة البيولوجية للجسم.'],
                          ['icon' => 'fa-glass-water', 'title_en' => '2. Hydration', 'title_ar' => '2. السائل الناقل', 'description_en' => '250ml mineralized water facilitates rapid gastro-resistant dissolution.', 'description_ar' => '250 مل من الماء النقي لتسريع ذوبان الكبسولة المعوية النباتية.'],
                          ['icon' => 'fa-bottle-droplet', 'title_en' => '3. Lipid Synergy', 'title_ar' => '3. تعزيز الامتصاص', 'description_en' => 'Ingesting with healthy fats boosts lipophilic flavonoid bioavailability by up to 300%.', 'description_ar' => 'تناوله مع زيت الزيتون البكر الممتاز يضاعف امتصاص مضادات الأكسدة.'],
                          ['icon' => 'fa-repeat', 'title_en' => '4. Regularity', 'title_ar' => '4. الاستمرارية', 'description_en' => 'Zero tolerance buildup or dependency. Engineered for uninterrupted daily longevity.', 'description_ar' => 'لا يسبب الإدمان أو الاعتمادية، ومصمم للاستخدام اليومي المستمر بأمان.'],
                        ]);
                      $cardColorThemes = [
                        0 => ['bg' => 'bg-[#67B34A]/15', 'text' => 'text-[#67B34A]'],
                        1 => ['bg' => 'bg-[#2A8FC2]/15', 'text' => 'text-[#2A8FC2]'],
                        2 => ['bg' => 'bg-amber-500/15', 'text' => 'text-amber-500'],
                        3 => ['bg' => 'bg-purple-500/15', 'text' => 'text-purple-500'],
                      ];
                    @endphp
                    @if(!empty($activeProtocolCards))
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                      @foreach($activeProtocolCards as $cIdx => $card)
                        @php
                          $cIcon = $card['icon'] ?? 'fa-circle-check';
                          $cTitle = $isRtl ? ($card['title_ar'] ?? $card['title_en'] ?? '') : ($card['title_en'] ?? $card['title_ar'] ?? '');
                          $cDesc = $isRtl ? ($card['description_ar'] ?? $card['description_en'] ?? '') : ($card['description_en'] ?? $card['description_ar'] ?? '');
                          $cColors = $cardColorThemes[$cIdx % 4];
                        @endphp
                        <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2 text-center">
                          <div class="w-10 h-10 rounded-full {{ $cColors['bg'] }} {{ $cColors['text'] }} mx-auto flex items-center justify-center text-base">
                            <i class="fa-solid {{ $cIcon }}"></i>
                          </div>
                          <h4 class="text-xs font-bold text-[#031827] dark:text-white">{{ $cTitle }}</h4>
                          <p class="text-[11px] text-[#031827]/70 dark:text-[#F6F5EF]/70 leading-relaxed">
                            {{ $cDesc }}
                          </p>
                        </div>
                      @endforeach
                    </div>
                    @endif
                  @endif
                </div>
              </div>
            </div>
            @endif

            @if($secKey === 'sec4' && $sec4['is_visible'])
            <!-- 4. ACCORDION: CELLULAR SCIENCE & PHARMACOKINETICS -->
            <div id="accordion-science" class="bz-collapsible-item {{ $sec4['default_open'] ? 'is-open' : '' }} {{ $sec4['responsive_class'] }} rounded-3xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/20 transition-all duration-300 overflow-hidden">
              <button type="button" onclick="toggleProductDetailItem('accordion-science')" 
                class="w-full p-5 sm:p-7 flex justify-between items-center text-left rtl:text-right cursor-pointer select-none group">
                <div class="flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-purple-500/15 text-purple-500 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-dna"></i>
                  </div>
                  <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                      <span class="text-[10px] font-mono uppercase px-2 py-0.5 rounded bg-purple-500/15 text-purple-600 dark:text-purple-400 font-extrabold">{{ $sec4['section_tag'] }}</span>
                      <span class="text-[11px] font-bold text-[#031827]/60 dark:text-[#F6F5EF]/60 uppercase tracking-widest">{{ $sec4['badge'] }}</span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-[#031827] dark:text-[#F6F5EF]">
                      {{ $sec4['title'] }}
                    </h3>
                    @if(!empty($sec4['subtitle']))
                      <p class="text-xs text-[#031827]/65 dark:text-[#F6F5EF]/65 mt-0.5">{{ $sec4['subtitle'] }}</p>
                    @endif
                  </div>
                </div>

                <div class="flex items-center gap-3">
                  <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-purple-500/10 text-purple-600 dark:text-purple-400 text-xs font-bold font-mono">
                    {{ $sec4['pill_label'] }}
                  </span>
                  <span class="bz-chevron-icon w-8 h-8 rounded-full bg-[#0A4F78]/5 dark:bg-white/5 flex items-center justify-center text-sm text-[#0A4F78] dark:text-[#2A8FC2]">
                    <i class="fa-solid fa-chevron-down"></i>
                  </span>
                </div>
              </button>

              <div class="bz-collapsible-grid">
                <div class="bz-collapsible-inner p-5 sm:p-8 pt-0 border-t border-[#0A4F78]/10 dark:border-[#0A4F78]/20 space-y-6">
                  @if($sec4['custom_content_enabled'] && (!empty($sec4['custom_content']) || !empty($sec4['custom_content_mobile'])))
                    <div class="prose dark:prose-invert max-w-none text-xs sm:text-sm leading-relaxed pt-6 text-[#031827] dark:text-[#F6F5EF]">
                      @if(!empty($sec4['custom_content_mobile']) && !empty($sec4['custom_content']))
                        <div class="hidden md:block">
                          {!! $sec4['custom_content'] !!}
                        </div>
                        <div class="block md:hidden">
                          {!! $sec4['custom_content_mobile'] !!}
                        </div>
                      @else
                        {!! $sec4['custom_content'] ?: $sec4['custom_content_mobile'] !!}
                      @endif
                    </div>
                  @else
                    <div class="space-y-4">
                      <p class="text-xs sm:text-sm text-[#031827]/85 dark:text-[#F6F5EF]/85 leading-relaxed font-medium">
                        {{ $clinicalMechanism }}
                      </p>

                      @if(!empty($sec4['diagram_image']))
                        <div class="rounded-2xl overflow-hidden border border-[#0A4F78]/15 bg-[#F6F5EF] dark:bg-[#031827] p-3">
                          <img src="{{ \App\Models\Product::normalizeUrl($sec4['diagram_image']) }}" alt="{{ $sec4['title'] }}" loading="lazy" decoding="async" class="w-full max-h-96 object-contain rounded-xl mx-auto">
                        </div>
                      @endif

                      @php
                        $activePathways = !empty($sec4['pathways_customized'])
                          ? ($sec4['pathways'] ?? [])
                          : (!empty($sec4['pathways']) && is_array($sec4['pathways']) ? $sec4['pathways'] : [
                            [
                              'icon' => 'fa-microchip',
                              'title_en' => 'Blood-Brain Barrier (BBB) Kinetics:',
                              'title_ar' => 'نفاذية الحاجز الدموي الدماغي (BBB):',
                              'description_en' => 'Phospholipid-conjugated carriers enable efficient transport across the blood-brain barrier for localized neuronal receptor binding.',
                              'description_ar' => 'مركبات الفسفوليبيد المرفقة تمكن الجزيئات الحيوية من عبور الحاجز الدموي الدماغي بكفاءة، مما يوفر تركيزاً نشطاً داخل المشابك العصبية دون فقدان هضمي.'
                            ],
                            [
                              'icon' => 'fa-atom',
                              'title_en' => 'Mitochondrial Redox Equilibrium:',
                              'title_ar' => 'حماية ميتوكوندريا الخلية والتنفس الهوائي:',
                              'description_en' => 'Sustains electron transport chain integrity (Complexes I & III), shielding mitochondrial DNA from premature senescence.',
                              'description_ar' => 'يحمي الإنزيم المساعد CoQ10 وسلسلة مضادات الأكسدة المعقدة من تسرب الإلكترونات والإجهاد التأكسدي، مما يعزز عمر الخلية وقدرتها الإنتاجية.'
                            ]
                          ]);
                      @endphp
                      @if(!empty($activePathways))
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        @foreach($activePathways as $pwIdx => $pw)
                          @php
                            $pwIcon = $pw['icon'] ?? 'fa-atom';
                            $pwTitle = $isRtl ? ($pw['title_ar'] ?? $pw['title_en'] ?? '') : ($pw['title_en'] ?? $pw['title_ar'] ?? '');
                            $pwDesc = $isRtl ? ($pw['description_ar'] ?? $pw['description_en'] ?? '') : ($pw['description_en'] ?? $pw['description_ar'] ?? '');
                            $iconColor = ($pwIdx % 2 === 0) ? 'text-[#67B34A]' : 'text-purple-500';
                          @endphp
                          <div class="p-4 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-2">
                            <span class="text-xs font-extrabold text-[#0A4F78] dark:text-[#2A8FC2] uppercase block">
                              <i class="fa-solid {{ $pwIcon }} mr-1 ml-1 {{ $iconColor }}"></i> {{ $pwTitle }}
                            </span>
                            <p class="text-[11px] text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed">
                              {{ $pwDesc }}
                            </p>
                          </div>
                        @endforeach
                      </div>
                      @endif

                      @php
                        $defaultNote = $isRtl 
                          ? 'مبني على أبحاث طول العمر المستوحاة من دراسات المعمرين في المناطق الزرقاء الخمس المنشورة في كبرى الدوريات الطبية.' 
                          : 'Validated against empirical longevity data from centenarian cohort studies published in peer-reviewed journals of cellular pharmacology.';
                        $researchNote = $sec4['research_note'] ?: $defaultNote;
                      @endphp
                      <div class="p-4 rounded-xl bg-purple-500/10 border border-purple-500/20 text-xs text-[#031827] dark:text-[#F6F5EF] flex items-center gap-3">
                        <span class="w-8 h-8 rounded-lg bg-purple-500 text-white flex items-center justify-center shrink-0 font-bold">
                          <i class="fa-solid fa-book-bookmark"></i>
                        </span>
                        <span>
                          {{ $researchNote }}
                        </span>
                      </div>
                    </div>
                  @endif
                </div>
              </div>
            </div>
            @endif

            @if($secKey === 'sec5' && $sec5['is_visible'])
            <!-- 5. ACCORDION: SAFETY, WARNINGS & QUALITY CONTROLS -->
            <div id="accordion-safety" class="bz-collapsible-item {{ $sec5['default_open'] ? 'is-open' : '' }} {{ $sec5['responsive_class'] }} rounded-3xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/20 transition-all duration-300 overflow-hidden">
              <button type="button" onclick="toggleProductDetailItem('accordion-safety')" 
                class="w-full p-5 sm:p-7 flex justify-between items-center text-left rtl:text-right cursor-pointer select-none group">
                <div class="flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-shield-halved"></i>
                  </div>
                  <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                      <span class="text-[10px] font-mono uppercase px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-extrabold">{{ $sec5['section_tag'] }}</span>
                      <span class="text-[11px] font-bold text-[#031827]/60 dark:text-[#F6F5EF]/60 uppercase tracking-widest">{{ $sec5['badge'] }}</span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-[#031827] dark:text-[#F6F5EF]">
                      {{ $sec5['title'] }}
                    </h3>
                    @if(!empty($sec5['subtitle']))
                      <p class="text-xs text-[#031827]/65 dark:text-[#F6F5EF]/65 mt-0.5">{{ $sec5['subtitle'] }}</p>
                    @endif
                  </div>
                </div>

                <div class="flex items-center gap-3">
                  <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-xs font-bold font-mono">
                    {{ $sec5['pill_label'] }}
                  </span>
                  <span class="bz-chevron-icon w-8 h-8 rounded-full bg-[#0A4F78]/5 dark:bg-white/5 flex items-center justify-center text-sm text-[#0A4F78] dark:text-[#2A8FC2]">
                    <i class="fa-solid fa-chevron-down"></i>
                  </span>
                </div>
              </button>

              <div class="bz-collapsible-grid">
                <div class="bz-collapsible-inner p-5 sm:p-8 pt-0 border-t border-[#0A4F78]/10 dark:border-[#0A4F78]/20 space-y-6">
                  @if($sec5['custom_content_enabled'] && (!empty($sec5['custom_content']) || !empty($sec5['custom_content_mobile'])))
                    <div class="prose dark:prose-invert max-w-none text-xs sm:text-sm leading-relaxed pt-6 text-[#031827] dark:text-[#F6F5EF]">
                      @if(!empty($sec5['custom_content_mobile']) && !empty($sec5['custom_content']))
                        <div class="hidden md:block">
                          {!! $sec5['custom_content'] !!}
                        </div>
                        <div class="block md:hidden">
                          {!! $sec5['custom_content_mobile'] !!}
                        </div>
                      @else
                        {!! $sec5['custom_content'] ?: $sec5['custom_content_mobile'] !!}
                      @endif
                    </div>
                  @else
                    <!-- Amber Medical Warning Box -->
                    <div class="p-4 sm:p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900 dark:text-amber-200 space-y-2">
                      <div class="flex items-center gap-2 text-xs font-bold text-amber-700 dark:text-amber-400 uppercase tracking-wider">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>{{ $sec5['warning_box_title'] }}</span>
                      </div>
                      <p class="text-xs leading-relaxed">
                        {{ $warningsText }}
                      </p>
                    </div>

                    @if(!empty($contraindicationsText))
                    <!-- Rose Contraindications & Allergens Box -->
                    <div class="p-4 sm:p-5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-900 dark:text-rose-200 space-y-2">
                      <div class="flex items-center gap-2 text-xs font-bold text-rose-700 dark:text-rose-400 uppercase tracking-wider">
                        <i class="fa-solid fa-ban"></i>
                        <span>{{ $sec5['contraindications_title'] }}</span>
                      </div>
                      <p class="text-xs leading-relaxed">
                        {{ $contraindicationsText }}
                      </p>
                    </div>
                    @endif

                    <!-- Allergen & Purity Grid -->
                    @php
                      $activePurityBadges = !empty($sec5['purity_badges_customized'])
                        ? ($sec5['purity_badges'] ?? [])
                        : (!empty($sec5['purity_badges']) && is_array($sec5['purity_badges']) ? $sec5['purity_badges'] : [
                          ['icon' => 'fa-ban', 'text_en' => 'Gluten-Free', 'text_ar' => 'خالٍ من الجلوتين'],
                          ['icon' => 'fa-leaf', 'text_en' => 'Soy-Free', 'text_ar' => 'خالٍ من الصويا'],
                          ['icon' => 'fa-droplet-slash', 'text_en' => '100% Vegan', 'text_ar' => 'خالٍ من المشتقات الحيوانية'],
                          ['icon' => 'fa-flask', 'text_en' => 'No Preservatives', 'text_ar' => 'دون مواد حافظة'],
                        ]);
                    @endphp
                    @if(!empty($activePurityBadges))
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center text-xs font-bold">
                      @foreach($activePurityBadges as $pb)
                        @php
                          $pbIcon = $pb['icon'] ?? 'fa-circle-check';
                          $pbText = $isRtl ? ($pb['text_ar'] ?? $pb['text_en'] ?? '') : ($pb['text_en'] ?? $pb['text_ar'] ?? '');
                        @endphp
                        <div class="p-3 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 space-y-1">
                          <i class="fa-solid {{ $pbIcon }} text-[#67B34A] text-base"></i>
                          <span class="block text-[#031827] dark:text-white">{{ $pbText }}</span>
                        </div>
                      @endforeach
                    </div>
                    @endif
                  @endif
                </div>
              </div>
            </div>
            @endif

            @if($secKey === 'sec6' && $sec6['is_visible'])
            <!-- 6. ACCORDION: CLINICAL MONOGRAPH & SUPPLY SPECIFICATIONS -->
            <div id="accordion-specs" class="bz-collapsible-item {{ $sec6['default_open'] ? 'is-open' : '' }} {{ $sec6['responsive_class'] }} rounded-3xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/20 transition-all duration-300 overflow-hidden">
              <button type="button" onclick="toggleProductDetailItem('accordion-specs')" 
                class="w-full p-5 sm:p-7 flex justify-between items-center text-left rtl:text-right cursor-pointer select-none group">
                <div class="flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-indigo-500/15 text-indigo-500 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-certificate"></i>
                  </div>
                  <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                      <span class="text-[10px] font-mono uppercase px-2 py-0.5 rounded bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 font-extrabold">{{ $sec6['section_tag'] }}</span>
                      <span class="text-[11px] font-bold text-[#031827]/60 dark:text-[#F6F5EF]/60 uppercase tracking-widest">{{ $sec6['badge'] }}</span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-[#031827] dark:text-[#F6F5EF]">
                      {{ $sec6['title'] }}
                    </h3>
                    @if(!empty($sec6['subtitle']))
                      <p class="text-xs text-[#031827]/65 dark:text-[#F6F5EF]/65 mt-0.5">{{ $sec6['subtitle'] }}</p>
                    @endif
                  </div>
                </div>

                <div class="flex items-center gap-3">
                  <span class="hidden sm:inline-block px-3 py-1 rounded-full bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 text-xs font-bold font-mono">
                    {{ $sec6['pill_label'] }}
                  </span>
                  <span class="bz-chevron-icon w-8 h-8 rounded-full bg-[#0A4F78]/5 dark:bg-white/5 flex items-center justify-center text-sm text-[#0A4F78] dark:text-[#2A8FC2]">
                    <i class="fa-solid fa-chevron-down"></i>
                  </span>
                </div>
              </button>

              <div class="bz-collapsible-grid">
                <div class="bz-collapsible-inner p-5 sm:p-8 pt-0 border-t border-[#0A4F78]/10 dark:border-[#0A4F78]/20 space-y-6">
                  @if($sec6['custom_content_enabled'] && (!empty($sec6['custom_content']) || !empty($sec6['custom_content_mobile'])))
                    <div class="prose dark:prose-invert max-w-none text-xs sm:text-sm leading-relaxed pt-6 text-[#031827] dark:text-[#F6F5EF]">
                      @if(!empty($sec6['custom_content_mobile']) && !empty($sec6['custom_content']))
                        <div class="hidden md:block">
                          {!! $sec6['custom_content'] !!}
                        </div>
                        <div class="block md:hidden">
                          {!! $sec6['custom_content_mobile'] !!}
                        </div>
                      @else
                        {!! $sec6['custom_content'] ?: $sec6['custom_content_mobile'] !!}
                      @endif
                    </div>
                  @else
                    @if(!empty($sec6['certificates']) && is_array($sec6['certificates']))
                      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                        @foreach($sec6['certificates'] as $cert)
                          @php
                            $cName = $isRtl ? ($cert['name_ar'] ?? $cert['name_en'] ?? '') : ($cert['name_en'] ?? $cert['name_ar'] ?? '');
                            $cStd = $cert['standard'] ?? '';
                            $cIcon = $cert['icon'] ?? 'fa-award';
                          @endphp
                          <div class="p-3.5 rounded-2xl bg-indigo-500/10 dark:bg-indigo-500/5 border border-indigo-500/20 flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 text-sm">
                              <i class="fa-solid {{ $cIcon }}"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                              <span class="text-xs font-bold text-[#031827] dark:text-[#F6F5EF] block truncate">{{ $cName }}</span>
                              @if($cStd)
                                <span class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 block">{{ $cStd }}</span>
                              @endif
                            </div>
                          </div>
                        @endforeach
                      </div>
                    @endif

                    @php
                      $sec6Specs = $sec6['specs'] ?? [];
                      $specSupply = ($isRtl ? ($sec6Specs['supply_volume_ar'] ?? '') : ($sec6Specs['supply_volume_en'] ?? '')) ?: $packageSize;
                      $specFacility = ($isRtl ? ($sec6Specs['facility_standards_ar'] ?? '') : ($sec6Specs['facility_standards_en'] ?? '')) ?: 'cGMP & FDA Registered';
                      $specMatrix = ($isRtl ? ($sec6Specs['delivery_matrix_ar'] ?? '') : ($sec6Specs['delivery_matrix_en'] ?? '')) ?: ($isRtl ? 'كبسولات نباتية معوية' : 'Enteric Veg Capsule');
                      $specShelf = ($isRtl ? ($sec6Specs['shelf_life_ar'] ?? '') : ($sec6Specs['shelf_life_en'] ?? '')) ?: ($isRtl ? '24 شهراً في العبوة المغلقة' : '24 Months Unopened');

                      $lblSupply = ($isRtl ? ($sec6Specs['supply_volume_label_ar'] ?? '') : ($sec6Specs['supply_volume_label_en'] ?? '')) ?: ($isRtl ? 'حجم العبوة والجرعات:' : 'Supply Volume:');
                      $lblSku = ($isRtl ? ($sec6Specs['sku_label_ar'] ?? '') : ($sec6Specs['sku_label_en'] ?? '')) ?: ($isRtl ? 'رمز المنتج SKU:' : 'Product SKU:');
                      $lblFacility = ($isRtl ? ($sec6Specs['facility_standards_label_ar'] ?? '') : ($sec6Specs['facility_standards_label_en'] ?? '')) ?: ($isRtl ? 'جهة التصنيع المعتمدة:' : 'Facility Standards:');
                      $lblMatrix = ($isRtl ? ($sec6Specs['delivery_matrix_label_ar'] ?? '') : ($sec6Specs['delivery_matrix_label_en'] ?? '')) ?: ($isRtl ? 'صيغة الكبسولة:' : 'Delivery Matrix:');
                      $lblShelf = ($isRtl ? ($sec6Specs['shelf_life_label_ar'] ?? '') : ($sec6Specs['shelf_life_label_en'] ?? '')) ?: ($isRtl ? 'العمر التخزيني:' : 'Shelf Life Stability:');
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs font-medium">
                      <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
                        <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">{{ $lblSupply }}</span>
                        <span class="font-bold text-[#031827] dark:text-white">{{ $specSupply }}</span>
                      </div>
                      <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
                        <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">{{ $lblSku }}</span>
                        <span class="font-bold text-[#0A4F78] dark:text-[#2A8FC2] font-mono">{{ $pSku }}</span>
                      </div>
                      <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
                        <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">{{ $lblFacility }}</span>
                        <span class="font-bold text-[#67B34A]">{{ $specFacility }}</span>
                      </div>
                      <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
                        <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">{{ $lblMatrix }}</span>
                        <span class="font-bold text-[#031827] dark:text-white">{{ $specMatrix }}</span>
                      </div>
                      <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
                        <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">{{ $lblShelf }}</span>
                        <span class="font-bold text-[#031827] dark:text-white">{{ $specShelf }}</span>
                      </div>
                      <div class="p-3.5 rounded-xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/15 flex justify-between items-center">
                        <span class="text-[#031827]/70 dark:text-[#F6F5EF]/70">{{ $guaranteeTitle }}</span>
                        <span class="font-bold text-[#67B34A]">{{ $guaranteeText }}</span>
                      </div>
                    </div>
                  @endif
                </div>
              </div>
            </div>
            @endif

            @endforeach
          </div>
        </div>
        @endif

        <!-- ========================================================================= -->
        <!-- CUSTOM MODULAR BLOCKS (FAQs, Rich Content, Features Grid)                 -->
        <!-- ========================================================================= -->
        @if(!empty($customBlocks))
          @php $bzSanitizer = \App\Services\Product\ProductSectionSettingsService::getInstance(); @endphp
          <div class="space-y-8 pt-4">
            @foreach($customBlocks as $cb)
              @php
                $cbDesktop = !isset($cb['enabled_desktop']) || (bool) $cb['enabled_desktop'];
                $cbMobile = !isset($cb['enabled_mobile']) || (bool) $cb['enabled_mobile'];
                $cbVisible = $cbDesktop || $cbMobile;
                $cbResp = '';
                if (!$cbDesktop && !$cbMobile) { $cbVisible = false; }
                elseif ($cbDesktop && !$cbMobile) { $cbResp = 'hidden md:block'; }
                elseif (!$cbDesktop && $cbMobile) { $cbResp = 'block md:hidden'; }
                $cbTitle = $isRtl && !empty($cb['title_ar']) ? $cb['title_ar'] : ($cb['title_en'] ?? ($cb['title_ar'] ?? ''));
                $cbSubtitle = $isRtl && !empty($cb['subtitle_ar']) ? $cb['subtitle_ar'] : ($cb['subtitle_en'] ?? ($cb['subtitle_ar'] ?? ''));
                $cbType = $cb['type'] ?? 'faq';
                $cbIcon = match($cbType) {
                    'faq' => 'fa-circle-question',
                    'features_grid' => 'fa-grid-2',
                    default => 'fa-layer-group',
                };
              @endphp
              @if($cbVisible && !empty($cbTitle))
                <div class="rounded-3xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/20 p-6 sm:p-8 space-y-4 shadow-sm {{ $cbResp }}">
                  <div class="flex items-center gap-3 pb-3 border-b border-[#0A4F78]/15">
                    <span class="w-10 h-10 rounded-2xl bg-[#0A4F78]/10 text-[#0A4F78] dark:bg-[#2A8FC2]/15 dark:text-[#2A8FC2] flex items-center justify-center text-lg shrink-0">
                      <i class="fa-solid {{ $cbIcon }}"></i>
                    </span>
                    <div>
                      <h3 class="text-xl sm:text-2xl font-black text-[#031827] dark:text-[#F6F5EF] tracking-tight">
                        {{ $cbTitle }}
                      </h3>
                      @if(!empty($cbSubtitle))
                        <p class="text-xs text-[#031827]/65 dark:text-[#F6F5EF]/65 mt-0.5">{{ $cbSubtitle }}</p>
                      @endif
                    </div>
                  </div>

                  @if($cbType === 'faq' && !empty($cb['items']))
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                      @foreach($cb['items'] as $faq)
                        @php
                          $faqQEn = $faq['question_en'] ?? $faq['q_en'] ?? '';
                          $faqQAr = $faq['question_ar'] ?? $faq['q_ar'] ?? '';
                          $faqAEn = $faq['answer_en'] ?? $faq['a_en'] ?? '';
                          $faqAAr = $faq['answer_ar'] ?? $faq['a_ar'] ?? '';
                          $faqQ = $isRtl && !empty($faqQAr) ? $faqQAr : ($faqQEn ?: $faqQAr);
                          $faqA = $isRtl && !empty($faqAAr) ? $faqAAr : ($faqAEn ?: $faqAAr);
                        @endphp
                        @if(!empty($faqQ))
                          <div class="p-4 sm:p-5 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/10 space-y-2">
                            <h4 class="text-xs sm:text-sm font-bold text-[#0A4F78] dark:text-[#2A8FC2] flex items-center gap-2">
                              <i class="fa-solid fa-circle-dot text-[10px] text-[#67B34A]"></i>
                              <span>{{ $faqQ }}</span>
                            </h4>
                            <p class="text-xs text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed">
                              {{ $faqA }}
                            </p>
                          </div>
                        @endif
                      @endforeach
                    </div>
                  @elseif($cbType === 'features_grid' && !empty($cb['items']))
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                      @foreach($cb['items'] as $feat)
                        @php
                          $fTitle = $isRtl && !empty($feat['title_ar']) ? $feat['title_ar'] : ($feat['title_en'] ?? ($feat['title_ar'] ?? ''));
                          $fDesc = $isRtl && !empty($feat['description_ar']) ? $feat['description_ar'] : ($feat['description_en'] ?? ($feat['description_ar'] ?? ''));
                          $fIcon = $feat['icon'] ?? 'fa-circle-check';
                        @endphp
                        @if(!empty($fTitle) || !empty($fDesc))
                          <div class="p-4 sm:p-5 rounded-2xl bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/10 space-y-2">
                            <div class="flex items-center gap-2.5">
                              <span class="w-8 h-8 rounded-xl bg-[#67B34A]/15 text-[#67B34A] flex items-center justify-center text-sm shrink-0">
                                <i class="fa-solid {{ $fIcon }}"></i>
                              </span>
                              <h4 class="text-xs sm:text-sm font-bold text-[#031827] dark:text-white">{{ $fTitle }}</h4>
                            </div>
                            @if(!empty($fDesc))
                              <p class="text-xs text-[#031827]/75 dark:text-[#F6F5EF]/75 leading-relaxed">{{ $fDesc }}</p>
                            @endif
                          </div>
                        @endif
                      @endforeach
                    </div>
                  @elseif(!empty($cb['content_en']) || !empty($cb['content_ar']))
                    @php
                      $rawRich = $isRtl && !empty($cb['content_ar']) ? $cb['content_ar'] : ($cb['content_en'] ?? '');
                      $safeRich = $bzSanitizer->sanitizeRichHtml($rawRich);
                    @endphp
                    <div class="prose dark:prose-invert max-w-none text-xs sm:text-sm leading-relaxed text-[#031827]/85 dark:text-[#F6F5EF]/85">
                      {!! $safeRich !!}
                    </div>
                  @endif
                </div>
              @endif
            @endforeach
          </div>
        @endif

        <!-- ========================================================================= -->
        <!-- 3. COMPLEMENTARY PROTOCOL FORMULATIONS (RELATED PRODUCTS & BUNDLE)        -->
        <!-- ========================================================================= -->
        @if($secRelated['is_visible'])
          <div class="space-y-10 pt-10 border-t border-[#0A4F78]/20 {{ $secRelated['responsive_class'] }}">

            @if($bundleData && !empty($bundleData['enabled']) && !empty($bundleData['items']) && count($bundleData['items']) > 0)
              <!-- ==========================================================
                   SYNERGISTIC LONGEVITY PROTOCOL BUNDLE (CONTROLLED DISCOUNT)
                   ========================================================== -->
              <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#02131F] via-[#062B49] to-[#0A4F78] border-2 border-pink-500/30 p-6 sm:p-8 text-white shadow-2xl">
                <!-- Glowing Ambient Accent Orbs -->
                <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-pink-500/15 blur-3xl pointer-events-none"></div>
                <div class="absolute -left-20 -bottom-20 w-80 h-80 rounded-full bg-[#67B34A]/20 blur-3xl pointer-events-none"></div>

                <div class="relative z-10 space-y-6">
                  
                  <!-- Bundle Header -->
                  <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-white/10 pb-5">
                    <div class="space-y-1.5">
                      <div class="flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-pink-500 text-white font-mono text-xs font-black uppercase tracking-wider shadow-sm">
                          <i class="fa-solid fa-sparkles text-[10px]"></i>
                          {{ $bundleData['badge'] }}
                        </span>
                        <span class="px-3 py-1 rounded-full bg-white/10 text-white font-mono text-xs font-bold border border-white/15">
                          <i class="fa-solid fa-link text-[#2A8FC2] mr-1 ml-1"></i>
                          {{ $bundleData['synergy_pill'] }}
                        </span>
                      </div>
                      <h3 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                        {{ $bundleData['title'] }}
                      </h3>
                      <p class="text-xs sm:text-sm text-white/80 max-w-2xl leading-relaxed">
                        {{ $bundleData['subtitle'] }}
                      </p>
                    </div>

                    <div class="text-start md:text-end shrink-0">
                      <span class="inline-block px-3 py-1.5 rounded-xl bg-emerald-500/20 text-[#B8D98A] font-mono text-xs font-black border border-emerald-500/30">
                        <i class="fa-solid fa-badge-percent mr-1 ml-1"></i>
                        {{ $isRtl ? "وفر {$bundleData['savings_percentage']}% مع الباقة" : "Save {$bundleData['savings_percentage']}% with Protocol" }}
                      </span>
                    </div>
                  </div>

                  <!-- Visual Bundle Flow: Primary Product + Complementary Products = Total Box -->
                  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                    
                    <!-- Products Flow Column (lg:col-span-8) -->
                    <div class="lg:col-span-8 flex flex-col sm:flex-row items-center gap-4 flex-wrap">
                      
                      <!-- 1. Primary Product Card (Locked) -->
                      <div class="w-full sm:w-44 p-4 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-md flex flex-col items-center text-center space-y-2 relative shadow-lg">
                        <span class="absolute top-2.5 start-2.5 px-2 py-0.5 rounded-md bg-[#67B34A] text-white text-[9px] font-mono font-black uppercase">
                          {{ $bundleData['primary_tag'] }}
                        </span>
                        <div class="w-20 h-20 rounded-xl overflow-hidden bg-white/5 border border-white/10 mt-3">
                          <img src="{{ $pImage }}" alt="{{ $pName }}" width="80" height="80" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        </div>
                        <div class="w-full">
                          <div class="text-xs font-black text-white line-clamp-1" title="{{ $pName }}">{{ $pName }}</div>
                          <div class="text-xs font-mono font-bold text-[#67B34A] mt-0.5">
                            @currency($pSalePrice ?: $pPrice)
                          </div>
                        </div>
                      </div>

                      <!-- Plus Separator -->
                      <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center text-white text-xs font-bold border border-white/20 shrink-0 shadow-sm">
                        <i class="fa-solid fa-plus"></i>
                      </div>

                      <!-- 2. Complementary Products List -->
                      @foreach($bundleData['items'] as $bIdx => $bProd)
                        @php
                          $bName = $isRtl && !empty($bProd->name_ar) ? $bProd->name_ar : ($bProd->name_en ?? '');
                          $bImg = \App\Models\Product::normalizeUrl($bProd->primary_image_url ?? $bProd->image);
                          $bPrice = (float) ($bProd->sale_price ?: $bProd->price);
                        @endphp
                        <label class="w-full sm:w-44 p-4 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/15 backdrop-blur-md flex flex-col items-center text-center space-y-2 relative shadow-lg cursor-pointer transition-all bz-bundle-store-item"
                               data-prod-id="{{ $bProd->id }}"
                               data-prod-price="{{ $bPrice }}"
                               data-prod-name-en="{{ $bProd->name_en }}"
                               data-prod-name-ar="{{ $bProd->name_ar }}"
                               data-prod-slug="{{ $bProd->slug }}"
                               data-prod-image="{{ $bImg }}">
                          
                          <input type="checkbox" checked 
                                 class="absolute top-2.5 start-2.5 w-4 h-4 rounded text-pink-600 focus:ring-0 cursor-pointer bz-bundle-checkbox"
                                 onchange="recalculateStorefrontBundle()">

                          <div class="w-20 h-20 rounded-xl overflow-hidden bg-white/5 border border-white/10 mt-3">
                            <img src="{{ $bImg }}" alt="{{ $bName }}" width="80" height="80" loading="lazy" decoding="async" class="w-full h-full object-cover" onerror="this.onerror=null; this.src='{{ asset('image.jpg') }}';">
                          </div>
                          <div class="w-full">
                            <div class="text-xs font-black text-white line-clamp-1" title="{{ $bName }}">{{ $bName }}</div>
                            <div class="text-xs font-mono font-bold text-pink-300 mt-0.5">
                              @currency($bPrice)
                            </div>
                          </div>
                        </label>

                        @if(!$loop->last)
                          <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center text-white text-xs font-bold border border-white/20 shrink-0 shadow-sm">
                            <i class="fa-solid fa-plus"></i>
                          </div>
                        @endif
                      @endforeach

                    </div>

                    <!-- Equal & Bundle Summary Action Card (lg:col-span-4) -->
                    <div class="lg:col-span-4 p-5 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-xl space-y-4 shadow-xl">
                      <div class="space-y-2 border-b border-white/10 pb-3">
                        <div class="flex items-center justify-between text-xs text-white/70 font-mono">
                          <span>{{ $bundleData['original_total_label'] }}</span>
                          <span class="line-through" id="storefrontBundleOriginal">@currency($bundleData['total_original'])</span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-pink-300 font-mono font-bold">
                          <span>{{ $bundleData['discount_label'] }}</span>
                          <span id="storefrontBundleDiscount">-@currency($bundleData['discount_amount'])</span>
                        </div>
                        <div class="flex items-center justify-between text-base font-black text-white pt-1">
                          <span>{{ $bundleData['final_price_label'] }}</span>
                          <span class="text-xl font-mono text-[#67B34A]" id="storefrontBundleFinal">@currency($bundleData['final_price'])</span>
                        </div>
                      </div>

                      <!-- 1-Click Buy Protocol Button -->
                      <button type="button" 
                              id="btnBuyStorefrontBundle"
                              onclick="addCompleteBundleToCart()" 
                              class="w-full py-3.5 px-5 rounded-xl bg-gradient-to-r from-pink-500 via-rose-500 to-pink-600 hover:from-pink-600 hover:to-rose-600 text-white text-xs font-black uppercase tracking-wider shadow-lg transition-all active:scale-95 flex items-center justify-center gap-2 cursor-pointer border border-white/20">
                        <i class="fa-solid fa-cart-plus text-sm" id="bundleBtnIcon"></i>
                        <span id="bundleBtnText">{{ $bundleBtnText }}</span>
                      </button>

                      <div class="text-[11px] text-center text-white/60 font-mono">
                        <i class="fa-solid fa-shield-halved text-[#67B34A] mr-1 ml-1"></i>
                        {{ $bundleData['cta_subtext'] }}
                      </div>
                    </div>

                  </div>

                </div>
              </div>

              <script>
                // Storefront Dynamic Bundle Engine
                const bzBundlePrimary = {
                  id: {{ (int) $pId }},
                  price: {{ (float) ($pSalePrice ?: $pPrice) }},
                  name_en: @json($pNameEn),
                  name_ar: @json($pNameAr),
                  slug: @json($pSlug),
                  image: @json($pImage),
                };
                const bzBundleDiscountType = @json($bundleData['discount_type']);
                const bzBundleDiscountValue = {{ (float) $bundleData['discount_value'] }};

                function recalculateStorefrontBundle() {
                  const items = document.querySelectorAll('.bz-bundle-store-item');
                  let compTotal = 0;
                  let selectedCount = 0;

                  items.forEach(item => {
                    const chk = item.querySelector('.bz-bundle-checkbox');
                    if (chk && chk.checked) {
                      compTotal += parseFloat(item.dataset.prodPrice) || 0;
                      selectedCount++;
                      item.style.opacity = '1';
                    } else {
                      item.style.opacity = '0.4';
                    }
                  });

                  const originalTotal = bzBundlePrimary.price + compTotal;
                  let discountAmount = 0;
                  if (bzBundleDiscountType === 'percentage') {
                    discountAmount = (originalTotal * bzBundleDiscountValue) / 100.0;
                  } else {
                    discountAmount = Math.min(originalTotal, bzBundleDiscountValue);
                  }

                  const finalPrice = Math.max(0, originalTotal - discountAmount);

                  const origEl = document.getElementById('storefrontBundleOriginal');
                  const discEl = document.getElementById('storefrontBundleDiscount');
                  const finalEl = document.getElementById('storefrontBundleFinal');

                  const fmtBundlePrice = (window.BLUEZONE_CURRENCY && typeof window.BLUEZONE_CURRENCY.format === 'function')
                    ? (v) => window.BLUEZONE_CURRENCY.format(v)
                    : (v) => @json(currency_symbol()) + ' ' + parseFloat(v || 0).toFixed(2);
                  if (origEl) origEl.textContent = fmtBundlePrice(originalTotal);
                  if (discEl) discEl.textContent = '-' + fmtBundlePrice(discountAmount);
                  if (finalEl) finalEl.textContent = fmtBundlePrice(finalPrice);
                }

                async function addCompleteBundleToCart() {
                  const btn = document.getElementById('btnBuyStorefrontBundle');
                  const icon = document.getElementById('bundleBtnIcon');
                  const text = document.getElementById('bundleBtnText');
                  const isAr = {{ $isRtl ? 'true' : 'false' }};

                  if (icon) icon.className = 'fa-solid fa-spinner fa-spin text-sm';
                  if (text) text.textContent = isAr ? 'جاري إضافة البروتوكول...' : 'Adding Protocol...';

                  try {
                    const checkedItems = document.querySelectorAll('.bz-bundle-store-item .bz-bundle-checkbox:checked');
                    
                    // Calculate discount factor
                    let compTotal = 0;
                    checkedItems.forEach(chk => {
                      const item = chk.closest('.bz-bundle-store-item');
                      compTotal += parseFloat(item.dataset.prodPrice) || 0;
                    });
                    const originalTotal = bzBundlePrimary.price + compTotal;
                    let discountAmount = (bzBundleDiscountType === 'percentage')
                      ? (originalTotal * bzBundleDiscountValue) / 100.0
                      : Math.min(originalTotal, bzBundleDiscountValue);
                    const discountRatio = originalTotal > 0 ? (1 - (discountAmount / originalTotal)) : 1;

                    // Build payload
                    const payloadItems = [
                      {
                        product_id: bzBundlePrimary.id,
                        name_en: bzBundlePrimary.name_en,
                        name_ar: bzBundlePrimary.name_ar,
                        price: bzBundlePrimary.price,
                        discounted_price: Math.round(bzBundlePrimary.price * discountRatio * 100) / 100,
                        slug: bzBundlePrimary.slug,
                        image: bzBundlePrimary.image,
                        quantity: 1,
                      }
                    ];

                    checkedItems.forEach(chk => {
                      const item = chk.closest('.bz-bundle-store-item');
                      const basePrice = parseFloat(item.dataset.prodPrice) || 0;
                      payloadItems.push({
                        product_id: parseInt(item.dataset.prodId),
                        name_en: item.dataset.prodNameEn,
                        name_ar: item.dataset.prodNameAr,
                        price: basePrice,
                        discounted_price: Math.round(basePrice * discountRatio * 100) / 100,
                        slug: item.dataset.prodSlug,
                        image: item.dataset.prodImage,
                        quantity: 1,
                      });
                    });

                    const response = await fetch('{{ route("customer.cart.add-bundle") }}', {
                      method: 'POST',
                      headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                      },
                      body: JSON.stringify({ items: payloadItems }),
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                      throw new Error(data.message || (isAr ? 'تعذر إضافة الباقة إلى السلة.' : 'Failed to add bundle.'));
                    }

                    // Success feedback
                    if (icon) icon.className = 'fa-solid fa-check text-sm';
                    if (text) text.textContent = isAr ? 'تمت إضافة البروتوكول بنجاح!' : 'Protocol Added to Cart!';

                    if (window.toast) {
                      window.toast.success(data.message);
                    }

                    // Refresh the cart from the server, then open the drawer with fresh data.
                    // cart.js exposes the server sync as fetchCart/sync; opening the drawer
                    // before the sync completes would render the stale (empty) cart.
                    if (window.BLUEZONE_CART) {
                      const refresh = window.BLUEZONE_CART.fetchCart || window.BLUEZONE_CART.sync;
                      if (typeof refresh === 'function') {
                        try {
                          await refresh.call(window.BLUEZONE_CART);
                        } catch (refreshError) {
                          console.warn('Cart refresh failed:', refreshError);
                        }
                      }
                      if (typeof window.BLUEZONE_CART.open === 'function') {
                        window.BLUEZONE_CART.open();
                      }
                    }

                    setTimeout(() => {
                      if (icon) icon.className = 'fa-solid fa-cart-plus text-sm';
                      if (text) text.textContent = @json($bundleBtnText);
                    }, 3000);

                  } catch (err) {
                    console.error('Add bundle error:', err);
                    if (icon) icon.className = 'fa-solid fa-triangle-exclamation text-sm';
                    if (text) text.textContent = isAr ? 'فشلت الإضافة' : 'Error adding';
                    if (window.toast) {
                      window.toast.error(err.message);
                    }
                  }
                }
              </script>
            @endif

            @if(isset($relatedProducts) && count($relatedProducts) > 0)
            <div class="flex justify-between items-end">
              <div>
                <span class="text-[11px] font-extrabold uppercase tracking-[0.3em] text-[#0A4F78] dark:text-[#2A8FC2] block mb-1">
                  {{ $pdSettings['related_badge'] }}
                </span>
                <h3 class="text-2xl sm:text-3xl font-black text-[#031827] dark:text-[#F6F5EF]">
                  {{ $pdSettings['related_title'] }}
                </h3>
                @if(!empty($secRelated['subtitle']))
                  <p class="text-xs sm:text-sm text-[#031827]/70 dark:text-[#F6F5EF]/70 mt-1">{{ $secRelated['subtitle'] }}</p>
                @endif
              </div>
              <a href="{{ route('customer.products') }}" class="text-xs font-extrabold uppercase tracking-widest text-[#0A4F78] dark:text-[#2A8FC2] hover:text-[#67B34A] transition-colors">
                {{ $secRelated['explore_all'] }} <i class="fa-solid fa-arrow-right rtl:rotate-180 mr-1 ml-1"></i>
              </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
              @foreach($relatedProducts as $relProduct)
                @php
                  $relIsObj = is_object($relProduct);
                  $relSlug = $relIsObj ? ($relProduct->slug ?? '') : ($relProduct['slug'] ?? '');
                  $relName = $relIsObj 
                      ? ($isRtl && !empty($relProduct->name_ar) ? $relProduct->name_ar : ($relProduct->name_en ?? $relProduct->name ?? ''))
                      : ($isRtl && !empty($relProduct['name_ar']) ? $relProduct['name_ar'] : ($relProduct['name_en'] ?? $relProduct['name'] ?? ''));
                  $relImg = $relIsObj 
                      ? ($relProduct->primary_image_url ?? asset('assets/products/blue-cell.webp'))
                      : asset($relProduct['image'] ?? 'assets/products/blue-cell.webp');
                  $relPrice = $relIsObj ? ($relProduct->sale_price ?: ($relProduct->price ?? 79)) : ($relProduct['sale_price'] ?? $relProduct['price'] ?? 79);
                  $relRating = $relIsObj ? ($relProduct->rating ?? 4.9) : ($relProduct['rating'] ?? 4.9);
                  $relCategory = $relIsObj 
                      ? (($relProduct->relationLoaded('category') && $relProduct->category)
                          ? ($isRtl && !empty($relProduct->category->name_ar) ? $relProduct->category->name_ar : ($relProduct->category->name ?? 'LONGEVITY'))
                          : 'LONGEVITY')
                      : ($isRtl && !empty($relProduct['category_ar']) ? $relProduct['category_ar'] : ($relProduct['category_en'] ?? 'LONGEVITY'));
                @endphp
                <div class="rounded-3xl bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-[#0A4F78]/30 overflow-hidden shadow-lg hover:shadow-2xl hover:-translate-y-2 transition-all duration-300 flex flex-col justify-between group hover:border-[#67B34A]/50">
                  <div>
                    <!-- Product Image Container (Object-Contain with Subtle Fluent Frame) -->
                    <a href="{{ route('customer.product.show', $relSlug) }}" class="block aspect-[4/3] sm:aspect-square relative overflow-hidden bg-slate-50/80 dark:bg-[#02131F]/90 p-5 sm:p-6 flex items-center justify-center">
                      <img src="{{ $relImg }}" alt="{{ $relName }}" 
                        width="400"
                        height="400"
                        loading="lazy"
                        decoding="async"
                        onerror="this.onerror=null; this.src='{{ asset('assets/products/blue-cell.webp') }}';"
                        class="w-full h-full object-contain group-hover:scale-108 transition-transform duration-500 drop-shadow-md" />
                      <span class="absolute top-4 left-4 rtl:left-auto rtl:right-4 text-[10px] font-black uppercase tracking-widest px-3 py-1 rounded-full bg-white/95 dark:bg-[#031827]/95 text-[#0A4F78] dark:text-[#2A8FC2] backdrop-blur-md border border-slate-200/60 dark:border-white/10 shadow-sm">
                        {{ $relCategory }}
                      </span>
                    </a>

                    <div class="p-5 sm:p-6 space-y-3">
                      <div class="flex items-center gap-1 text-amber-400 text-xs">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star-half-stroke"></i>
                        <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 ml-1 rtl:mr-1">{{ number_format((float) $relRating, 1) }}</span>
                      </div>

                      <h4 class="text-base sm:text-lg font-black text-[#031827] dark:text-[#F6F5EF] leading-snug line-clamp-2">
                        <a href="{{ route('customer.product.show', $relSlug) }}" class="hover:text-[#67B34A] transition-colors">
                          {{ $relName }}
                        </a>
                      </h4>

                      <div class="flex items-baseline gap-2">
                        <span class="text-xl sm:text-2xl font-black text-[#0A4F78] dark:text-[#2A8FC2]">
                          @currency($relPrice)
                        </span>
                        <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                          {{ $secRelated['card_grade_label'] }}
                        </span>
                      </div>
                    </div>
                  </div>

                  <div class="p-5 sm:p-6 pt-0 space-y-2">
                    <a href="{{ route('customer.product.show', $relSlug) }}" class="block w-full py-3 text-center text-xs font-black uppercase tracking-wider rounded-xl bg-slate-100 dark:bg-[#031827] hover:bg-[#0A4F78] dark:hover:bg-[#67B34A] text-[#0A4F78] dark:text-white hover:text-white dark:hover:text-[#031827] border border-slate-200 dark:border-[#0A4F78]/40 transition-all shadow-xs flex items-center justify-center gap-2">
                      <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                      <span>{{ $secRelated['card_cta'] }}</span>
                    </a>
                  </div>
                </div>
              @endforeach
            </div>
            @endif
          </div>
        @endif

      </div>
    </div>

    <!-- Product Detail Script with Real-Time Protocol Duration Pricing Sync -->
    <script>
      let currentDetailQty = 1;
      let selectedProtocolTier = @json((!empty($protocolDurations['is_visible']) && !empty($protocolDurations['tiers'])) ? $protocolDurations['tiers'][0] : null);

      function syncBuyBoxPrices() {
        const baseUnitPrice = selectedProtocolTier ? parseFloat(selectedProtocolTier.final_price) : parseFloat({{ (float) $displayPrice }});
        const baseRawPrice = selectedProtocolTier
          ? parseFloat(selectedProtocolTier.regular_total || selectedProtocolTier.raw_total)
          : parseFloat({{ (float) $pPrice }});
        
        const totalFinalPrice = baseUnitPrice * currentDetailQty;
        const totalRawPrice = baseRawPrice * currentDetailQty;
        const totalSavings = Math.max(0, totalRawPrice - totalFinalPrice);

        const priceEl = document.getElementById('detail-display-price');
        const strikethroughEl = document.getElementById('detail-strikethrough-price');
        const badgeEl = document.getElementById('detail-savings-badge');
        const badgeTextEl = document.getElementById('detail-savings-badge-text');

        const formatter = (window.BLUEZONE_CART && typeof window.BLUEZONE_CART.formatCurrency === 'function')
          ? window.BLUEZONE_CART.formatCurrency
          : (window.BLUEZONE_CURRENCY && typeof window.BLUEZONE_CURRENCY.format === 'function')
            ? window.BLUEZONE_CURRENCY.format
            : (val => parseFloat(val || 0).toFixed(2) + ' ' + @json(currency_symbol()));

        if (priceEl) {
          priceEl.textContent = formatter(totalFinalPrice);
        }

        if (totalSavings > 0.009) {
          if (strikethroughEl) {
            strikethroughEl.textContent = formatter(totalRawPrice);
            strikethroughEl.classList.remove('hidden');
          }
          if (badgeEl) {
            badgeEl.classList.remove('hidden');
          }
          if (badgeTextEl) {
            if (selectedProtocolTier && selectedProtocolTier.display_badge) {
              badgeTextEl.textContent = selectedProtocolTier.display_badge;
            } else {
              const pct = Math.round((totalSavings / totalRawPrice) * 100);
              const isAr = {{ $isRtl ? 'true' : 'false' }};
              badgeTextEl.textContent = isAr 
                ? `وفر ${formatter(totalSavings)} (${pct}% خصم)`
                : `SAVE ${pct}% (${formatter(totalSavings)} OFF)`;
            }
          }
        } else {
          if (strikethroughEl) strikethroughEl.classList.add('hidden');
          if (badgeEl) badgeEl.classList.add('hidden');
        }
      }

      function updateQty(delta) {
        currentDetailQty = Math.max(1, currentDetailQty + delta);
        const qtyEl = document.getElementById('detail-qty-val');
        if (qtyEl) qtyEl.textContent = currentDetailQty;
        syncBuyBoxPrices();
      }

      function switchMainImage(src, btn) {
        const mainImg = document.getElementById('product-main-img');
        if (mainImg) {
          mainImg.style.opacity = '0.3';
          setTimeout(() => {
            mainImg.src = src;
            mainImg.style.opacity = '1';
          }, 150);
        }
        document.querySelectorAll('#product-thumbnails-container button').forEach(b => {
          b.classList.remove('border-[#67B34A]', 'ring-2', 'ring-[#67B34A]/30');
        });
        if (btn) {
          btn.classList.add('border-[#67B34A]', 'ring-2', 'ring-[#67B34A]/30');
        }
      }

      function selectProtocolTier(tier, btn) {
        document.querySelectorAll('.protocol-variant-btn').forEach(b => {
          b.classList.remove('border-[#67B34A]', 'bg-[#67B34A]/5');
          b.classList.add('border-[#0A4F78]/20');
        });
        if (btn) {
          btn.classList.remove('border-[#0A4F78]/20');
          btn.classList.add('border-[#67B34A]', 'bg-[#67B34A]/5');
        }

        selectedProtocolTier = tier;
        syncBuyBoxPrices();
      }

      function buildSelectedProtocolPayload() {
        const pSlug = @json($pSlug);
        const tier = selectedProtocolTier;

        const baseUnitPrice = tier ? parseFloat(tier.final_price) : parseFloat({{ (float) $displayPrice }});
        const baseRawPrice = tier ? parseFloat(tier.regular_total || tier.raw_total) : parseFloat({{ (float) $pPrice }});
        const unitSavings = Math.max(0, baseRawPrice - baseUnitPrice);

        return {
          id: {{ (int) ($pId ?? 0) }} || pSlug,
          slug: pSlug,
          name: @json($pNameEn),
          name_en: @json($pNameEn),
          name_ar: @json($pNameAr),
          image: @json($pImage ?: '/assets/logo/logo-main.png'),
          quantity: currentDetailQty,
          tier_id: tier ? tier.id : null,
          tier_multiplier: tier ? (tier.multiplier || 1) : 1,
          price: baseUnitPrice,
          original_price: baseRawPrice,
          savings: unitSavings,
          tier_badge: tier ? (tier.display_badge || '') : @json($saveBadgeText),
          tier_title_en: tier ? (tier.title_en || tier.display_title || '') : null,
          tier_title_ar: tier ? (tier.title_ar || tier.display_title || '') : null,
        };
      }

      function addSelectedProtocolToCart() {
        const payload = buildSelectedProtocolPayload();
        BLUEZONE_CART.add(payload.slug, currentDetailQty, payload);
      }

      async function buyNowSelectedProtocol() {
        const payload = buildSelectedProtocolPayload();
        if (window.BLUEZONE_CART && typeof window.BLUEZONE_CART.add === 'function') {
          await window.BLUEZONE_CART.add(payload.slug, currentDetailQty, payload);
        }
        window.location.href = @json(\Illuminate\Support\Facades\Route::has('customer.checkout') ? route('customer.checkout') : url('/checkout'));
      }

      // Initial Buy Box sync on page load
      document.addEventListener('DOMContentLoaded', () => {
        syncBuyBoxPrices();
      });

      // ==========================================
      // ACCORDION COLLAPSE CONTROLLER
      // ==========================================
      function toggleProductDetailItem(accordionId) {
        const item = document.getElementById(accordionId);
        if (!item) return;
        item.classList.toggle('is-open');
      }

      function expandAllProductDetails() {
        document.querySelectorAll('.bz-collapsible-item').forEach(item => {
          item.classList.add('is-open');
        });
      }

      function collapseAllProductDetails() {
        document.querySelectorAll('.bz-collapsible-item').forEach(item => {
          item.classList.remove('is-open');
        });
      }

      function openAndScrollToAccordion(accordionId, triggerEl) {
        const item = document.getElementById(accordionId);
        if (!item) return;

        // Open item if closed
        item.classList.add('is-open');

        // Smooth scroll to the element
        const yOffset = -100; 
        const y = item.getBoundingClientRect().top + window.pageYOffset + yOffset;
        window.scrollTo({ top: y, behavior: 'smooth' });

        // Highlight tab pill
        document.querySelectorAll('.filter-tab-pill').forEach(pill => {
          pill.classList.remove('active');
        });
        if (triggerEl) {
          triggerEl.classList.add('active');
        }
      }
    </script>
</x-layouts.customer>
