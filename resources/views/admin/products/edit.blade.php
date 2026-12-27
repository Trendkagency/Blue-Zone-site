<x-layouts.admin 
    :pageTitle="__('admin.products.edit_title', ['name' => $product['name_' . app()->getLocale()] ?? $product['name_en']])" 
    :pageSubtitle="__('admin.products.edit_subtitle')"
    :breadcrumbs="[__('admin.menu.products') => route('admin.products.index'), ($product['name_' . app()->getLocale()] ?? $product['name_en']) => route('admin.products.edit', $product['id'])]"
>
    <!-- Interactive Validation Error Inspector -->
    @include('admin.products.partials.validation_inspector')

    <!-- Multi-Step Wizard Navigation Indicator -->
    <div class="product-wizard-steps" style="display: flex; gap: 0.75rem; overflow-x: auto; padding-bottom: 1rem; margin-bottom: 2rem; border-bottom: 1px solid var(--color-border);">
        <div class="wizard-step active" data-step="1" onclick="goToStep(1)">
            <div class="step-num">1</div>
            <div class="step-info">
                <span class="step-title">{{ __('admin.products.tabs.core') }}</span>
                <span class="step-sub">{{ app()->getLocale() == 'ar' ? 'الرمز والتصنيف' : 'SKU & Category' }}</span>
            </div>
        </div>

        <div class="wizard-step" data-step="2" onclick="goToStep(2)">
            <div class="step-num">2</div>
            <div class="step-info">
                <span class="step-title">{{ __('admin.products.tabs.content') }}</span>
                <span class="step-sub">{{ app()->getLocale() == 'ar' ? 'المحتوى ثنائي اللغة' : 'EN & AR Content' }}</span>
            </div>
        </div>

        <div class="wizard-step" data-step="3" onclick="goToStep(3)">
            <div class="step-num">3</div>
            <div class="step-info">
                <span class="step-title">{{ __('admin.products.tabs.pricing') }}</span>
                <span class="step-sub">{{ app()->getLocale() == 'ar' ? 'الأسعار والضرائب' : 'Pricing & Taxes' }}</span>
            </div>
        </div>

        <div class="wizard-step" data-step="4" onclick="goToStep(4)">
            <div class="step-num">4</div>
            <div class="step-info">
                <span class="step-title">{{ __('admin.products.tabs.media') }}</span>
                <span class="step-sub">{{ app()->getLocale() == 'ar' ? 'الصور والوسائط' : 'Assets & Media' }}</span>
            </div>
        </div>

        <div class="wizard-step" data-step="5" onclick="goToStep(5)">
            <div class="step-num">5</div>
            <div class="step-info">
                <span class="step-title">{{ __('admin.products.tabs.clinical') }}</span>
                <span class="step-sub">{{ app()->getLocale() == 'ar' ? 'الأبحاث والجرعات' : 'Clinical Data' }}</span>
            </div>
        </div>

        <div class="wizard-step" data-step="6" onclick="goToStep(6)">
            <div class="step-num">6</div>
            <div class="step-info">
                <span class="step-title">{{ app()->getLocale() == 'ar' ? 'تخصيص الأقسام' : 'Page & Sections' }}</span>
                <span class="step-sub">{{ app()->getLocale() == 'ar' ? 'إعدادات الشاشات' : 'Screen Controls' }}</span>
            </div>
        </div>

        <div class="wizard-step" data-step="7" onclick="goToStep(7)">
            <div class="step-num">7</div>
            <div class="step-info">
                <span class="step-title">{{ __('admin.products.tabs.inventory') }}</span>
                <span class="step-sub">{{ app()->getLocale() == 'ar' ? 'المخزون والمراجعة' : 'Stock & Review' }}</span>
            </div>
        </div>
    </div>

    <!-- Main Edit Form -->
    <form method="POST" action="{{ route('admin.products.update', $product['id']) }}" id="productEditForm" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="section_settings_json" id="sectionSettingsJsonPayload" value="">

        <!-- Top Actions Bar -->
        <x-slot name="actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                {{ __('app.actions.cancel') }}
            </a>
            <button type="button" class="btn btn-outline-primary" onclick="openLiveProductPreview()" style="font-weight: 700;">
                <i class="fa-solid fa-eye mr-1.5 ml-1.5"></i> {{ app()->getLocale() === 'ar' ? 'معاينة المنتج الحية' : 'Live Product Preview' }}
            </button>
            <button type="button" class="btn btn-secondary" id="btnPrevStep" onclick="navigateStep(-1)" style="display: none;">
                <i class="fa-solid fa-arrow-left mr-1.5 ml-1.5"></i> {{ app()->getLocale() === 'ar' ? 'الخطوة السابقة' : 'Previous Step' }}
            </button>
            <button type="button" class="btn btn-primary" id="btnNextStep" onclick="navigateStep(1)">
                {{ app()->getLocale() === 'ar' ? 'الخطوة التالية' : 'Next Step' }} <i class="fa-solid fa-arrow-right mr-1.5 ml-1.5"></i>
            </button>
            <button type="submit" class="btn btn-primary" id="btnSubmitForm" style="display: none;">
                <i class="fa-solid fa-floppy-disk mr-1.5 ml-1.5"></i> {{ __('app.actions.save') }}
            </button>
        </x-slot>

        <!-- STEP 1: Core Identifiers & Biological Classification -->
        <div class="wizard-step-pane" id="step-pane-1" style="display: block;">
            <div class="card" style="padding: 2.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem;">
                    <div>
                        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0 0 0.25rem 0;">
                            {{ __('admin.products.sections.core_info') }}
                        </h3>
                        <p class="text-xs text-muted" style="margin: 0;">
                            {{ app()->getLocale() === 'ar' ? 'الخطوة 1 من 7: تحديد المعرفات الأساسية والنظام الحيوي' : 'Step 1 of 7: SKU, Barcode, category classification, and demographic target' }}
                        </p>
                    </div>
                    <span class="badge badge-accent">{{ app()->getLocale() === 'ar' ? 'خطوة 1 / 7' : 'Step 1 / 7' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                    <div>
                        <x-forms.input 
                            name="sku" 
                            :label="__('admin.products.fields.sku')" 
                            :value="old('sku', $product['sku'])" 
                            required 
                        />
                    </div>
                    <div>
                        <x-forms.input 
                            name="barcode" 
                            :label="__('admin.products.fields.barcode')" 
                            :value="old('barcode', $product['barcode'])" 
                        />
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-top: 1rem;">
                    <div>
                        <x-forms.select 
                            name="category_id" 
                            :label="__('admin.products.fields.primary_system')" 
                            :options="collect($categories)->mapWithKeys(function($c) {
                                return [$c['id'] => (app()->getLocale() === 'ar' && !empty($c['name_ar']) ? $c['name_ar'] : $c['name_en'])];
                            })->toArray()" 
                            :selected="old('category_id', $product['category_id'])"
                            required 
                        />
                    </div>
                    <div>
                        <x-forms.input 
                            name="subcategory_en" 
                            :label="__('admin.products.fields.subcategory') . ' (EN)'" 
                            :value="old('subcategory_en', $product['subcategory_en'] ?? 'Nootropics')" 
                        />
                    </div>
                    <div>
                        <x-forms.input 
                            name="subcategory_ar" 
                            :label="(__('admin.products.fields.subcategory') ?: 'التصنيف الفرعي') . ' (AR)'" 
                            :value="old('subcategory_ar', $product['subcategory_ar'] ?? '')" 
                            dir="rtl"
                        />
                    </div>
                    <div>
                        <x-forms.input 
                            name="brand" 
                            :label="__('admin.products.fields.brand')" 
                            :value="old('brand', $product['brand'] ?? 'Blue Zone Bioceuticals')" 
                            required 
                        />
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                    <div>
                        <x-forms.input 
                            name="target_gender" 
                            :label="__('admin.products.fields.target_demographic')" 
                            :value="old('target_gender', $product['target_gender'] ?? 'Unisex')" 
                        />
                    </div>
                    <div>
                        <x-forms.input 
                            name="age_group" 
                            :label="__('admin.products.fields.age_cohort')" 
                            :value="old('age_group', $product['age_group'] ?? '18+')" 
                        />
                    </div>
                    <div>
                        <x-forms.input 
                            name="product_size" 
                            :label="__('admin.products.fields.dosage_form')" 
                            :value="old('product_size', $product['product_size'] ?? '60 Vegetable Capsules')" 
                        />
                    </div>
                </div>

                <div style="margin-top: 1.5rem; border-top: 1px solid var(--color-border); padding-top: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                        <label for="slug" class="form-label" style="margin-bottom: 0; display: flex; align-items: center; gap: 0.5rem; font-weight: 700;">
                            <span>{{ __('admin.products.fields.slug') ?? 'URL Slug' }}</span>
                            <span class="badge" style="font-size: 0.72rem; padding: 0.2rem 0.6rem; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; border-radius: 9999px; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <i class="fa-solid fa-lock text-red-500"></i>
                                {{ app()->getLocale() === 'ar' ? 'رابط دائم مقفل ومحمي' : 'Permanent URL Locked' }}
                            </span>
                        </label>
                        <div style="font-family: monospace; font-size: 0.78rem; color: var(--color-primary); background: rgba(59, 130, 246, 0.08); padding: 0.25rem 0.65rem; border-radius: 6px; border: 1px solid rgba(59, 130, 246, 0.15); display: flex; align-items: center; gap: 0.5rem;">
                            <span class="text-muted">{{ url('/products') }}/</span><strong>{{ $product['slug'] }}</strong>
                            <a href="{{ route('customer.product.show', $product['slug']) }}" target="_blank" class="text-sky-600 hover:text-sky-800" title="View live product page">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                        </div>
                    </div>
                    
                    <div style="position: relative;">
                        <input 
                            type="text" 
                            name="slug" 
                            id="slug" 
                            value="{{ old('slug', $product['slug']) }}" 
                            readonly 
                            tabindex="-1"
                            class="form-control" 
                            style="background: var(--color-bg-subtle); cursor: not-allowed; color: var(--color-text-secondary); font-family: monospace; font-weight: 600; border-color: #cbd5e1; padding-left: 2.5rem;"
                        >
                        <div style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none;">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                    </div>

                    <span class="form-hint" style="display: flex; align-items: center; gap: 0.4rem; margin-top: 0.5rem; font-size: 0.78rem; color: var(--color-text-muted);">
                        <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                        {{ app()->getLocale() === 'ar' 
                            ? 'تم إقفال الرابط الدائم (Slug) لمنع أي تعديل أو تغيير يدوي، لحماية أرشفة محركات البحث (Google SEO) وضمان عدم كسر روابط الطلبات والفواتير السابقة.' 
                            : 'This URL Slug is permanently locked against changes to protect Google search indexing, customer bookmarks, and previous order receipts.' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- STEP 2: Multi-Lingual Content (EN/AR) -->
        <div class="wizard-step-pane" id="step-pane-2" style="display: none;">
            <div class="card" style="padding: 2.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem;">
                    <div>
                        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0 0 0.25rem 0;">
                            {{ __('admin.products.sections.bilingual_desc') }}
                        </h3>
                        <p class="text-xs text-muted" style="margin: 0;">
                            {{ app()->getLocale() === 'ar' ? 'الخطوة 2 من 7: الأوصاف والمسميات باللغتين العربية والإنجليزية' : 'Step 2 of 7: Commercial and scientific storytelling in Arabic & English' }}
                        </p>
                    </div>
                    <span class="badge badge-accent">{{ app()->getLocale() === 'ar' ? 'خطوة 2 / 7' : 'Step 2 / 7' }}</span>
                </div>

                <!-- Arabic Section -->
                <div style="background: var(--color-bg-subtle); padding: 1.75rem; border-radius: var(--radius-lg); border: 1px solid var(--color-border); margin-bottom: 2rem;" dir="rtl">
                    <h4 style="font-size: 1.1rem; font-weight: 800; color: var(--color-primary); margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-language text-sky-500"></i>
                        <span>{{ __('admin.products.sections.arabic_content') }}</span>
                    </h4>

                    <x-forms.input 
                        name="name_ar" 
                        :label="__('admin.products.fields.name_ar')" 
                        :value="old('name_ar', $product['name_ar'])" 
                        required 
                    />

                    <div style="margin-top: 1rem;">
                        <x-forms.input 
                            name="tagline_ar" 
                            :label="__('admin.products.fields.tagline_ar')" 
                            :value="old('tagline_ar', $product['tagline_ar'])" 
                        />
                    </div>

                    <div style="margin-top: 1rem;">
                        <x-forms.textarea 
                            name="description_ar" 
                            :label="__('admin.products.fields.description_ar')" 
                            rows="4" 
                        >{{ old('description_ar', $product['description_ar'] ?? $product['short_description_ar'] ?? '') }}</x-forms.textarea>
                    </div>

                    <div style="margin-top: 1rem;">
                        <x-forms.textarea 
                            name="usage_ar" 
                            :label="__('admin.products.fields.usage_ar')" 
                            rows="2" 
                        >{{ old('usage_ar', $product['usage_ar']) }}</x-forms.textarea>
                    </div>
                </div>

                <!-- English Section -->
                <div style="background: var(--color-bg-subtle); padding: 1.75rem; border-radius: var(--radius-lg); border: 1px solid var(--color-border);" dir="ltr">
                    <h4 style="font-size: 1.1rem; font-weight: 800; color: var(--color-primary); margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-globe text-primary"></i>
                        <span>{{ __('admin.products.sections.english_content') }}</span>
                    </h4>

                    <x-forms.input 
                        name="name_en" 
                        :label="__('admin.products.fields.name_en')" 
                        :value="old('name_en', $product['name_en'])" 
                        required 
                    />
                    <div style="margin-top: 0.35rem; display: flex; align-items: center; justify-content: space-between; font-size: 0.75rem; color: #64748b; font-family: monospace; background: var(--color-bg-subtle); padding: 0.35rem 0.65rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                        <span style="display: flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-link text-emerald-600"></i>
                            <span class="text-slate-400">{{ url('/products') }}/</span><strong class="text-emerald-700 font-bold">{{ $product['slug'] }}</strong>
                        </span>
                        <a href="{{ route('customer.product.show', $product['slug']) }}" target="_blank" class="text-sky-600 hover:text-sky-800 flex items-center gap-1 font-sans text-xs">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            <span>{{ app()->getLocale() === 'ar' ? 'معاينة في المتجر' : 'Live Storefront' }}</span>
                        </a>
                    </div>

                    <div style="margin-top: 1rem;">
                        <x-forms.input 
                            name="tagline_en" 
                            :label="__('admin.products.fields.tagline_en')" 
                            :value="old('tagline_en', $product['tagline_en'])" 
                        />
                    </div>

                    <div style="margin-top: 1rem;">
                        <x-forms.textarea 
                            name="description_en" 
                            :label="__('admin.products.fields.description_en')" 
                            rows="4" 
                        >{{ old('description_en', $product['description_en'] ?? $product['short_description_en'] ?? '') }}</x-forms.textarea>
                    </div>

                    <div style="margin-top: 1rem;">
                        <x-forms.textarea 
                            name="usage_en" 
                            :label="__('admin.products.fields.usage_en')" 
                            rows="2" 
                        >{{ old('usage_en', $product['usage_en']) }}</x-forms.textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 3: Pricing, Margins & Taxes -->
        <div class="wizard-step-pane" id="step-pane-3" style="display: none;">
            <div class="card" style="padding: 2.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem;">
                    <div>
                        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0 0 0.25rem 0;">
                            {{ __('admin.products.sections.pricing_structure') }}
                        </h3>
                        <p class="text-xs text-muted" style="margin: 0;">
                            {{ app()->getLocale() === 'ar' ? 'الخطوة 3 من 7: تكلفة الإنتاج، سعر البيع النهائي، واحتساب الضرائب وهوامش الربح' : 'Step 3 of 7: Cost margins, retail pricing, and real-time VAT calculation' }}
                        </p>
                    </div>
                    <span class="badge badge-accent">{{ app()->getLocale() === 'ar' ? 'خطوة 3 / 7' : 'Step 3 / 7' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem;">
                    <div>
                        <x-forms.input 
                            name="cost_price" 
                            id="inputCostPrice"
                            type="number" 
                            step="0.01" 
                            min="0"
                            :label="__('admin.products.fields.cost_price')" 
                            :value="old('cost_price', $product['cost_price'])" 
                            required 
                            oninput="recalculateTaxAndMargin()"
                        />
                    </div>
                    <div>
                        <x-forms.input 
                            name="price" 
                            id="inputRetailPrice"
                            type="number" 
                            step="0.01" 
                            min="0.01"
                            :label="__('admin.products.fields.retail_price')" 
                            :value="old('price', $product['price'])" 
                            required 
                            oninput="recalculateTaxAndMargin()"
                        />
                    </div>
                </div>

                <!-- BOM Raw Material Cost Rollup & Overhead Engine Card -->
                <div style="margin-top: 1.5rem; background: linear-gradient(135deg, rgba(16, 185, 129, 0.04), rgba(6, 182, 212, 0.04)); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: var(--radius-lg, 16px); padding: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <div style="font-weight: 800; font-size: 1rem; color: var(--color-primary); display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fa-solid fa-calculator text-emerald-600"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'حساب تكلفة المواد الخام والمصاريف الإضافية (BOM Cost Rollup)' : 'Raw Material BOM Cost Rollup & Overheads' }}</span>
                                <span class="badge {{ ($product['cost_calculation_mode'] ?? 'manual_locked') === 'auto_bom' ? 'badge-emerald' : 'badge-secondary' }}" id="costModeBadge">
                                    {{ ($product['cost_calculation_mode'] ?? 'manual_locked') === 'auto_bom' ? 'Auto Dynamic Rollup' : 'Manual Cost Locked' }}
                                </span>
                            </div>
                            <p class="text-xs text-muted" style="margin: 0.25rem 0 0 0;">
                                {{ app()->getLocale() === 'ar' ? 'يتم احتساب تكلفة المواد الخام من جدول التركيبة وإضافتها لسعر المنتج تلقائياً مع إمكانية القفل أو التحكم اليدوي' : 'Calculate base costs dynamically from recipe raw materials plus packaging & labor overheads, with full user control' }}
                            </p>
                        </div>

                        <!-- Calculation Mode Selector -->
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <label class="text-xs font-bold text-muted">{{ app()->getLocale() === 'ar' ? 'وضع الاحتساب:' : 'Costing Mode:' }}</label>
                            <select name="cost_calculation_mode" id="selectCostCalculationMode" onchange="handleCostModeChange(this.value)" class="form-select form-select-sm text-xs rounded-xl font-bold">
                                <option value="manual_locked" {{ ($product['cost_calculation_mode'] ?? 'manual_locked') === 'manual_locked' ? 'selected' : '' }}>
                                    🔒 {{ app()->getLocale() === 'ar' ? 'تكلفة ثابتة يدوية (Manual Locked)' : 'Manual Cost Locked' }}
                                </option>
                                <option value="auto_bom" {{ ($product['cost_calculation_mode'] ?? 'manual_locked') === 'auto_bom' ? 'selected' : '' }}>
                                    ⚡ {{ app()->getLocale() === 'ar' ? 'تحديث تلقائي من المواد الخام (Auto BOM Rollup)' : 'Auto Rollup from BOM' }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Breakdown Metrics -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: end;">
                        <!-- Raw Material Recipe Cost -->
                        <div class="card p-3 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-xl">
                            <span class="text-xs text-muted font-bold block mb-1">
                                🧪 {{ app()->getLocale() === 'ar' ? 'تكلفة المواد الخام المباشرة' : 'Raw Materials Cost (BOM)' }}
                            </span>
                            <div class="font-mono font-black text-lg text-emerald-600" id="displayBomMaterialCost">
                                {{ number_format($product['bom_material_cost'] ?? 0, 4) }} {{ currency_symbol() }}
                            </div>
                            <span class="text-[11px] text-muted block mt-0.5">
                                {{ $recipeItems->count() }} {{ app()->getLocale() === 'ar' ? 'مواد خام مدخلة' : 'recipe components' }}
                            </span>
                            <a href="{{ route('admin.product-recipes.edit', $product['id']) }}" class="inline-flex items-center gap-1 mt-2 text-[11px] font-bold text-sky-600 dark:text-sky-400 hover:underline">
                                <i class="fa-solid fa-diagram-project"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'إدارة / ربط الخامات بالمنتج' : 'Manage BOM Raw Materials' }}</span>
                            </a>
                        </div>

                        <!-- Packaging Overhead -->
                        <div>
                            <label class="form-label text-xs font-bold block mb-1">
                                📦 {{ app()->getLocale() === 'ar' ? 'تكلفة التعبئة والتغليف (لكل وحدة)' : 'Packaging Overhead (' . currency_code() . ')' }}
                            </label>
                            <input 
                                type="number" 
                                name="packaging_overhead_cost" 
                                id="inputPackagingCost" 
                                step="0.0001" 
                                min="0" 
                                value="{{ old('packaging_overhead_cost', $product['packaging_overhead_cost'] ?? 0) }}" 
                                oninput="recalcTotalBomCost()"
                                class="form-control text-xs font-mono font-bold rounded-xl"
                            >
                        </div>

                        <!-- Labor Overhead -->
                        <div>
                            <label class="form-label text-xs font-bold block mb-1">
                                ⚙️ {{ app()->getLocale() === 'ar' ? 'مصاريف التشغيل والعمالة (لكل وحدة)' : 'Labor & Overhead (' . currency_code() . ')' }}
                            </label>
                            <input 
                                type="number" 
                                name="labor_overhead_cost" 
                                id="inputLaborCost" 
                                step="0.0001" 
                                min="0" 
                                value="{{ old('labor_overhead_cost', $product['labor_overhead_cost'] ?? 0) }}" 
                                oninput="recalcTotalBomCost()"
                                class="form-control text-xs font-mono font-bold rounded-xl"
                            >
                        </div>

                        <!-- Total Calculated BOM Cost & Apply Action -->
                        <div class="card p-3 border border-emerald-300 dark:border-emerald-700 bg-emerald-50/50 dark:bg-emerald-950/20 rounded-xl flex items-center justify-between">
                            <div>
                                <span class="text-xs text-emerald-700 dark:text-emerald-300 font-bold block mb-0.5">
                                    {{ app()->getLocale() === 'ar' ? 'إجمالي التكلفة المحسوبة' : 'Total Calculated Cost' }}
                                </span>
                                <div class="font-mono font-black text-xl text-emerald-600" id="displayTotalBomCost">
                                    {{ number_format($product['bom_total_cost'] ?? 0, 4) }} {{ currency_symbol() }}
                                </div>
                            </div>
                            <button type="button" onclick="applyBomCostToCostPrice()" class="btn btn-sm btn-outline border-emerald-500 text-emerald-600 hover:bg-emerald-600 hover:text-white rounded-xl text-xs font-bold shadow-sm">
                                <i class="fa-solid fa-arrow-up mr-1 ml-1"></i> {{ app()->getLocale() === 'ar' ? 'تطبيق التكلفة' : 'Apply to Cost' }}
                            </button>
                        </div>
                    </div>

                    @include('admin.products.partials.bom_recipe_builder', [
                        'rawMaterials' => $rawMaterials ?? collect(),
                        'recipeItems' => $recipeItems ?? collect(),
                    ])
                </div>

                <!-- Dynamic Promotional Discount Module -->
                <div style="margin-top: 1.5rem; background: var(--color-bg-subtle, #f8fafc); border: 1px solid var(--color-border); border-radius: var(--radius-lg, 16px); padding: 1.5rem; transition: all 0.3s ease;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <div style="font-weight: 800; font-size: 1rem; color: var(--color-primary); display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fa-solid fa-tags text-rose-500"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'العرض الترويجي والخصم الخاص' : 'Promotional Campaign & Discount' }}</span>
                                <span class="badge" id="discountLiveBadge" style="display: none; font-size: 0.72rem; padding: 0.2rem 0.65rem; background: linear-gradient(135deg, #dc2626, #f43f5e); color: white; border-radius: 9999px; font-weight: 800; box-shadow: 0 4px 10px rgba(220, 38, 38, 0.25);">
                                    -0% OFF
                                </span>
                            </div>
                            <p class="text-xs text-muted" style="margin: 0.25rem 0 0 0;">
                                {{ app()->getLocale() === 'ar' ? 'تفعيل خصم مباشر على التركيبة يظهر كشارة وشطب للسعر القديم في كافة بطاقات وأقسام المتجر' : 'Enable a special promotional discount synced across all product cards with dynamic discount badges' }}
                            </p>
                        </div>

                        <!-- Toggle Switch -->
                        <label style="display: inline-flex; align-items: center; gap: 0.75rem; cursor: pointer;">
                            <span class="text-xs font-bold" id="discountToggleLabel" style="color: var(--color-text-muted);">
                                {{ old('sale_price', $product['sale_price']) ? (app()->getLocale() === 'ar' ? 'الخصم مفعل' : 'Discount Active') : (app()->getLocale() === 'ar' ? 'الخصم معطل' : 'Discount Disabled') }}
                            </span>
                            <div style="position: relative; width: 48px; height: 26px;">
                                <input type="checkbox" id="toggleDiscountEnabled" onchange="handleDiscountToggle(this.checked)" style="opacity: 0; width: 0; height: 0;" {{ old('sale_price', $product['sale_price']) ? 'checked' : '' }}>
                                <div id="discountToggleTrack" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: {{ old('sale_price', $product['sale_price']) ? '#10b981' : '#cbd5e1' }}; transition: .3s; border-radius: 34px;">
                                    <div id="discountToggleThumb" style="position: absolute; height: 20px; width: 20px; left: {{ old('sale_price', $product['sale_price']) ? '25px' : '3px' }}; bottom: 3px; background-color: var(--color-bg-surface); transition: .3s; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2);"></div>
                                </div>
                            </div>
                        </label>
                    </div>

                    <!-- Discount Configuration Fields (Shown when toggle is ON) -->
                    <div id="discountControlsContainer" style="display: {{ old('sale_price', $product['sale_price']) ? 'block' : 'none' }}; border-top: 1px dashed var(--color-border); padding-top: 1.25rem;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; align-items: end;">
                            
                            <!-- Mode Selector (Percentage vs Fixed) -->
                            <div>
                                <label class="form-label" style="font-size: 0.8rem; font-weight: 700; margin-bottom: 0.5rem; display: block;">
                                    {{ app()->getLocale() === 'ar' ? 'نوع الخصم' : 'Discount Calculation Mode' }}
                                </label>
                                <div style="display: flex; background: var(--color-bg-surface, #fff); border: 1px solid var(--color-border); border-radius: var(--radius-md, 8px); padding: 3px; gap: 4px;">
                                    <button type="button" id="btnDiscountModePct" onclick="setDiscountMode('percentage')" class="btn btn-sm" style="flex: 1; border: none; font-size: 0.78rem; font-weight: 700; border-radius: 6px; padding: 0.4rem; background: var(--color-primary-bg); color: #fff;">
                                        <i class="fa-solid fa-percent" style="margin-right: 0.25rem;"></i> {{ app()->getLocale() === 'ar' ? 'نسبة مئوية (%)' : 'Percentage (%)' }}
                                    </button>
                                    <button type="button" id="btnDiscountModeFixed" onclick="setDiscountMode('fixed')" class="btn btn-sm btn-ghost" style="flex: 1; border: none; font-size: 0.78rem; font-weight: 700; border-radius: 6px; padding: 0.4rem; color: var(--color-text-muted);">
                                        <i class="fa-solid fa-dollar-sign" style="margin-right: 0.25rem;"></i> {{ app()->getLocale() === 'ar' ? 'مبلغ ثابت' : 'Fixed Amount' }}
                                    </button>
                                </div>
                            </div>

                            <!-- Discount Rate / Value Input -->
                            <div>
                                <label class="form-label" id="labelDiscountRate" style="font-size: 0.8rem; font-weight: 700; margin-bottom: 0.5rem; display: block;">
                                    {{ app()->getLocale() === 'ar' ? 'قيمة نسبة الخصم (%)' : 'Discount Percentage (%)' }}
                                </label>
                                <div style="position: relative;">
                                    <input 
                                        type="number" 
                                        id="inputDiscountRate" 
                                        step="0.5" 
                                        min="1" 
                                        max="95" 
                                        placeholder="e.g. 20" 
                                        class="form-control" 
                                        style="font-family: monospace; font-weight: 700; font-size: 0.95rem; padding-left: 2.25rem;"
                                        oninput="onDiscountRateInput(this.value)"
                                    >
                                    <span id="discountRateSymbol" style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); font-weight: 800; color: #94a3b8; font-size: 0.9rem;">%</span>
                                </div>
                            </div>

                            <!-- Resulting Sale Price Input (Bidirectional) -->
                            <div>
                                <label class="form-label" style="font-size: 0.8rem; font-weight: 700; margin-bottom: 0.5rem; display: block;">
                                    <span>{{ __('admin.products.fields.sale_price') }}</span>
                                    <span class="text-xs text-muted" style="font-weight: normal;">({{ app()->getLocale() === 'ar' ? 'السعر النهائي بعد الخصم' : 'Final Price to Customer' }})</span>
                                </label>
                                <div style="position: relative;">
                                    <input 
                                        type="number" 
                                        name="sale_price" 
                                        id="inputSalePrice" 
                                        step="0.01" 
                                        min="0" 
                                        placeholder="0.00" 
                                        value="{{ old('sale_price', $product['sale_price']) }}" 
                                        class="form-control" 
                                        style="font-family: monospace; font-weight: 800; color: #16a34a; font-size: 1.05rem; padding-left: 2.25rem;"
                                        oninput="onSalePriceInput(this.value)"
                                    >
                                    <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); font-weight: 800; color: #16a34a; font-size: 0.95rem;">$</span>
                                </div>
                            </div>

                        </div>

                        <!-- Savings Feedback Bar -->
                        <div id="savingsFeedbackBar" style="display: none; margin-top: 1rem; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 0.65rem 1rem; color: #065f46; font-size: 0.82rem; font-weight: 600; align-items: center; justify-content: space-between;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                <span id="savingsFeedbackText">Customer saves $0.00 (0% OFF)</span>
                            </div>
                            <span class="badge" style="background: #10b981; color: white; font-size: 0.7rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px;">
                                ACTIVE PROMO
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Live Dynamic Tax & Margin Calculator Breakdown Card -->
                <div style="margin-top: 2rem; background: var(--color-bg-subtle); padding: 1.5rem 2rem; border-radius: var(--radius-lg); border: 1px solid var(--color-border);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h4 style="font-size: 1.05rem; font-weight: 800; color: var(--color-primary); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fa-solid fa-chart-pie text-primary"></i>
                            <span>{{ app()->getLocale() === 'ar' ? 'التحليل المالي المباشر والضرائب (ZATCA Engine)' : 'Live Tax Breakdown & Margin Analysis' }}</span>
                        </h4>
                        <span class="badge badge-success text-xs font-mono" id="badgeTaxRate">
                            VAT {{ $taxInfo['tax_rate'] }}%
                        </span>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem;">
                        <div class="stat-card" style="background: var(--color-bg-surface); padding: 1rem; border-radius: var(--radius-md);">
                            <div class="text-xs text-muted" style="margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'تكلفة الإنتاج' : 'Unit Cost' }}</div>
                            <div class="font-bold font-mono text-lg" id="displayCostPrice">@currency($taxInfo['cost_price'])</div>
                        </div>

                        <div class="stat-card" style="background: var(--color-bg-surface); padding: 1rem; border-radius: var(--radius-md);">
                            <div class="text-xs text-muted" style="margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'السعر الأساسي' : 'Net Base Price' }}</div>
                            <div class="font-bold font-mono text-lg text-primary" id="displayNetPrice">@currency($taxInfo['net_price'])</div>
                        </div>

                        <div class="stat-card" style="background: var(--color-bg-surface); padding: 1rem; border-radius: var(--radius-md);">
                            <div class="text-xs text-muted" style="margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'ضريبة القيمة المضافة' : 'VAT Tax Amount' }}</div>
                            <div class="font-bold font-mono text-lg text-warning" id="displayTaxAmount">@currency($taxInfo['tax_amount'])</div>
                        </div>

                        <div class="stat-card" style="background: var(--color-bg-surface); padding: 1rem; border-radius: var(--radius-md);">
                            <div class="text-xs text-muted" style="margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'السعر الإجمالي للعميل' : 'Gross Consumer Price' }}</div>
                            <div class="font-bold font-mono text-lg text-success" id="displayGrossPrice">@currency($taxInfo['gross_price'])</div>
                        </div>

                        <div class="stat-card" style="background: var(--color-bg-surface); padding: 1rem; border-radius: var(--radius-md);">
                            <div class="text-xs text-muted" style="margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'هامش الربح الصافي' : 'Net Margin' }}</div>
                            <div class="font-bold font-mono text-lg text-success" id="displayProfitMargin">
                                @currency($taxInfo['profit_margin']) ({{ $taxInfo['profit_margin_percentage'] }}%)
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 4: Media & Packaging Assets -->
        <div class="wizard-step-pane" id="step-pane-4" style="display: none;">
            <div class="card" style="padding: 2.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem;">
                    <div>
                        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0 0 0.25rem 0;">
                            {{ __('admin.products.sections.media_upload') }}
                        </h3>
                        <p class="text-xs text-muted" style="margin: 0;">
                            {{ app()->getLocale() === 'ar' ? 'الخطوة 4 من 7: الصورة الرئيسية ومعرض التغليف والشهادات الحيوية' : 'Step 4 of 7: Primary formulation render, gallery packaging assets, and clinical documents' }}
                        </p>
                    </div>
                    <span class="badge badge-accent">{{ app()->getLocale() === 'ar' ? 'خطوة 4 / 7' : 'Step 4 / 7' }}</span>
                </div>

                <div class="space-y-8">
                    <!-- SECTION 1: PRIMARY FORMULATION HERO RENDER -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50/80 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200 dark:border-slate-800">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-[#0A4F78]/10 text-[#0A4F78] dark:bg-[#2A8FC2]/20 dark:text-[#2A8FC2] flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-camera"></i>
                                </span>
                                <div>
                                    <h4 class="text-sm font-black text-slate-900 dark:text-white">
                                        {{ app()->getLocale() === 'ar' ? 'الصورة الرئيسية للمنتج (Primary Hero Render)' : 'Primary Product Hero Image' }}
                                    </h4>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ app()->getLocale() === 'ar' ? 'تظهر في واجهة المتجر، الكتالوج، والسلايدر الرئيسي' : 'Appears across storefront catalog, search, and carousel cards' }}
                                    </p>
                                </div>
                            </div>
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 font-bold">
                                {{ app()->getLocale() === 'ar' ? 'عالية الدقة' : 'High Resolution' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                            <!-- Left: Live Visual Preview Card -->
                            <div class="lg:col-span-4 flex flex-col items-center">
                                <div class="w-full max-w-[240px] aspect-square rounded-2xl overflow-hidden bg-gradient-to-br from-[#031827] via-[#062B49] to-[#0A4F78] border border-white/20 shadow-xl relative flex items-center justify-center p-3 group cursor-pointer" onclick="openHeroImageInStudio()" title="{{ app()->getLocale() === 'ar' ? 'انقر لفحص الصورة بدقة عالية' : 'Click to inspect in high resolution' }}">
                                    @php
                                        $primaryPreview = !empty($product['image']) ? \App\Models\Product::normalizeUrl($product['image']) : '/assets/products/blue-mind.jpg';
                                    @endphp
                                    <img src="{{ $primaryPreview }}" 
                                         id="primaryHeroLiveImg" 
                                         alt="Primary Hero Preview" 
                                         class="w-full h-full object-contain filter drop-shadow-lg transition-transform duration-500 group-hover:scale-105"
                                         onerror="this.onerror=null; this.src='/assets/products/blue-mind.jpg';">
                                    <span class="absolute top-2 start-2 px-2 py-0.5 rounded-md bg-black/60 text-white text-[9px] font-mono font-bold tracking-wider uppercase backdrop-blur-xs flex items-center gap-1">
                                        <i class="fa-solid fa-magnifying-glass-plus text-sky-400"></i>
                                        <span>{{ app()->getLocale() === 'ar' ? 'فحص عالي الدقة' : 'Studio Inspect' }}</span>
                                    </span>
                                </div>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-2 text-center" id="primaryFileDetails">
                                    {{ !empty($product['image']) ? basename($product['image']) : 'Default formulation asset' }}
                                </span>
                            </div>

                            <!-- Right: Dropzone & Fallback Input -->
                            <div class="lg:col-span-8 space-y-4">
                                <div class="relative border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-[#2A8FC2] dark:hover:border-[#2A8FC2] bg-white dark:bg-slate-950/60 rounded-2xl p-6 text-center cursor-pointer transition-all group"
                                     onclick="document.getElementById('primary_image_file').click()"
                                     ondragover="event.preventDefault(); this.classList.add('border-[#2A8FC2]')"
                                     ondragleave="this.classList.remove('border-[#2A8FC2]')"
                                     ondrop="handlePrimaryDrop(event)">
                                    <input type="file" 
                                           name="primary_image" 
                                           id="primary_image_file" 
                                           accept="image/jpeg,image/png,image/webp,image/gif" 
                                           class="sr-only" 
                                           onchange="previewPrimaryProductImage(this)">
                                    
                                    <div class="w-12 h-12 rounded-2xl bg-[#0A4F78]/10 text-[#0A4F78] dark:bg-[#2A8FC2]/20 dark:text-[#2A8FC2] flex items-center justify-center mx-auto mb-3 text-xl group-hover:scale-110 transition-transform">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                    </div>
                                    <div class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-1">
                                        {{ app()->getLocale() === 'ar' ? 'انقر لاختيار صورة رئيسية جديدة أو اسحب وأفلت الملف هنا' : 'Click to select a new hero image or drag and drop here' }}
                                    </div>
                                    <p class="text-xs text-slate-400">
                                        {{ app()->getLocale() === 'ar' ? 'يدعم صيغ WebP, PNG, JPG حتى 10 ميغابايت' : 'Supports WebP, PNG, JPG up to 10MB' }}
                                    </p>
                                    <button type="button" class="mt-3 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#0A4F78] hover:bg-[#2A8FC2] text-white transition-all shadow-xs inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-folder-open text-[11px]"></i>
                                        {{ app()->getLocale() === 'ar' ? 'استعراض من الجهاز' : 'Browse Local Files' }}
                                    </button>
                                </div>

                                <!-- Hidden input preserving primary image path without exposing raw URLs -->
                                <input type="hidden" name="image" id="inputMainImage" value="{{ old('image', $product['image']) }}">
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: GALLERY & PACKAGING SHOTS STUDIO -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50/80 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200 dark:border-slate-800">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:bg-purple-500/20 dark:text-purple-300 flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-images"></i>
                                </span>
                                <div>
                                    <h4 class="text-sm font-black text-slate-900 dark:text-white">
                                        {{ app()->getLocale() === 'ar' ? 'معرض صور العبوة والزوايا الإضافية (Product Gallery)' : 'Product Gallery & Multi-Angle Packaging Shots' }}
                                    </h4>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ app()->getLocale() === 'ar' ? 'صور العبوة، ملصق الحقائق الغذائية، الشهادات والمكونات' : 'Packaging sides, supplement facts, seals, and angles' }}
                                    </p>
                                </div>
                            </div>
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300 font-bold" id="galleryCountBadge">
                                {{ (!empty($product['images']) && is_array($product['images'])) ? count($product['images']) : 0 }} {{ app()->getLocale() === 'ar' ? 'صور مسجلة' : 'Saved Photos' }}
                            </span>
                        </div>

                        <!-- 2A: Existing Saved Gallery Images (with 1-Click Remove) -->
                        @php
                            $savedGallery = (!empty($product['images']) && is_array($product['images'])) 
                                ? array_map(fn($img) => \App\Models\Product::normalizeUrl($img), $product['images']) 
                                : [];
                        @endphp

                        @if(!empty($savedGallery))
                            <div class="mb-5">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                    {{ app()->getLocale() === 'ar' ? 'الصور الحالية المحفوظة في المعرض (انقر على سلة المهملات لحذف أي صورة):' : 'Current Saved Gallery Photos (Click trash to remove any photo):' }}
                                </label>
                                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3" id="existingGalleryGrid">
                                    @foreach($savedGallery as $gIdx => $gUrl)
                                        <div class="relative group rounded-xl overflow-hidden aspect-square bg-[#031827] border border-slate-200 dark:border-slate-800 p-1.5 shadow-sm transition-all cursor-pointer" id="saved-gallery-card-{{ $gIdx }}" onclick="openSavedGalleryImage('{{ $gUrl }}')">
                                            <img src="{{ $gUrl }}" alt="Gallery #{{ $gIdx + 1 }}" class="w-full h-full object-contain rounded-lg transition-transform duration-300 group-hover:scale-105" onerror="this.onerror=null; this.src='/assets/products/blue-mind.jpg';">
                                            
                                            <!-- Remove Action Overlay -->
                                            <div class="absolute top-1.5 end-1.5 flex items-center gap-1 z-10" id="card-actions-{{ $gIdx }}">
                                                <button type="button" 
                                                        onclick="event.stopPropagation(); markGalleryImageForRemoval('{{ $gUrl }}', 'saved-gallery-card-{{ $gIdx }}', {{ $gIdx }})"
                                                        class="w-7 h-7 rounded-lg bg-rose-600/90 hover:bg-rose-700 text-white flex items-center justify-center text-xs shadow-md transition-transform hover:scale-110 cursor-pointer"
                                                        title="{{ app()->getLocale() === 'ar' ? 'حذف من المعرض' : 'Delete from gallery' }}"
                                                        id="btn-remove-{{ $gIdx }}">
                                                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                                                </button>
                                            </div>
                                            
                                            <!-- Index indicator -->
                                            <span class="absolute bottom-1.5 start-1.5 px-1.5 py-0.5 rounded bg-black/60 text-white font-mono text-[9px]">
                                                #{{ $gIdx + 1 }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                                <div id="removedGalleryInputsContainer"></div>
                            </div>
                        @endif

                        <!-- 2B: Multi-File Drag & Drop Upload Zone for New Gallery Photos -->
                        <div class="space-y-3">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ app()->getLocale() === 'ar' ? 'إضافة صور جديدة للمعرض:' : 'Add New Gallery Photos:' }}
                            </label>

                            <div class="relative border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-purple-500 dark:hover:border-purple-400 bg-white dark:bg-slate-950/60 rounded-2xl p-6 text-center cursor-pointer transition-all group"
                                 onclick="document.getElementById('gallery_files_input').click()"
                                 ondragover="event.preventDefault(); this.classList.add('border-purple-500')"
                                 ondragleave="this.classList.remove('border-purple-500')"
                                 ondrop="handleGalleryDrop(event)">
                                <input type="file" 
                                       name="gallery[]" 
                                       id="gallery_files_input" 
                                       multiple 
                                       accept="image/jpeg,image/png,image/webp,image/gif" 
                                       class="sr-only" 
                                       onchange="previewNewGalleryFiles(this)">
                                
                                <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-600 dark:bg-purple-500/20 dark:text-purple-300 flex items-center justify-center mx-auto mb-3 text-xl group-hover:scale-110 transition-transform">
                                    <i class="fa-solid fa-photo-film"></i>
                                </div>
                                <div class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-1">
                                    {{ app()->getLocale() === 'ar' ? 'انقر لاختيار صور متعددة للمعرض أو اسحب وأفلت الملفات هنا' : 'Click to select multiple gallery photos or drag & drop here' }}
                                </div>
                                <p class="text-xs text-slate-400">
                                    {{ app()->getLocale() === 'ar' ? 'يمكنك اختيار عدة ملفات دفعة واحدة (WebP, PNG, JPG حتى 10 ميغابايت لكل صورة)' : 'You can select multiple files at once (WebP, PNG, JPG up to 10MB each)' }}
                                </p>
                                <button type="button" class="mt-3 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-purple-600 hover:bg-purple-700 text-white transition-all shadow-xs inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-images text-[11px]"></i>
                                    {{ app()->getLocale() === 'ar' ? 'اختيار صور المعرض' : 'Select Gallery Photos' }}
                                </button>
                            </div>

                            <!-- Live Previews of Newly Selected Gallery Photos -->
                            <div id="newGalleryPreviewSection" class="hidden mt-4 p-4 rounded-xl bg-purple-500/5 border border-purple-500/20">
                                <div class="flex items-center justify-between mb-3 text-xs font-bold text-slate-800 dark:text-slate-200">
                                    <span class="flex items-center gap-1.5">
                                        <i class="fa-solid fa-circle-check text-emerald-500"></i>
                                        <span id="newGalleryCountText">0 new images ready to upload</span>
                                    </span>
                                    <button type="button" onclick="clearNewGalleryFiles()" class="text-xs text-rose-500 hover:underline">
                                        {{ app()->getLocale() === 'ar' ? 'إلغاء التحديد' : 'Clear selection' }}
                                    </button>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3" id="newGalleryPreviewsGrid"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 5: Our Science & Clinical Dossier -->
        <div class="wizard-step-pane" id="step-pane-5" style="display: none;">
            <div class="card" style="padding: 2.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem;">
                    <div>
                        <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0 0 0.25rem 0; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fa-solid fa-flask-vial text-primary"></i>
                            <span>{{ app()->getLocale() === 'ar' ? 'قسم أبحاث العلوم وطول العمر (Our Science & Clinical Data)' : 'Our Science & Clinical Research Dossier' }}</span>
                        </h3>
                        <p class="text-xs text-muted" style="margin: 0;">
                            {{ app()->getLocale() === 'ar' 
                               ? 'تحكم كامل ثنائي اللغة بمعلومات قسم أبحاث العلوم المعروضة في الصفحة الرئيسية وصفحة تفاصيل علوم المنتج' 
                               : 'Comprehensive bilingual control over the Our Science section on the homepage and the product science details page.' }}
                        </p>
                    </div>
                    <span class="badge badge-accent">{{ app()->getLocale() === 'ar' ? 'خطوة 5 / 7' : 'Step 5 / 7' }}</span>
                </div>

                <!-- 1. Scientific Dossier / Research Foundation (Bilingual) -->
                <div style="margin-bottom: 1.75rem;">
                    <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.75rem; color: var(--color-text-emphasis); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-dna" style="color: #67B34A;"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'أبحاث طول العمر والأساس العلمي (Scientific Longevity Foundation)' : 'Scientific Longevity Foundation & Research Dossier' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <x-forms.textarea 
                            name="science_en" 
                            :label="__('admin.products.fields.science_en')" 
                            rows="4" 
                            :value="old('science_en', $product['science_en'] ?? '')"
                            placeholder="e.g. Extensive pharmacological breakdown of the cellular pathway, human clinical trials, and mitochondrial bioenergetics..." 
                            hint="Feeds directly into the Our Science section on the homepage and /our-science/{slug} page."
                        />

                        <x-forms.textarea 
                            name="science_ar" 
                            :label="__('admin.products.fields.science_ar')" 
                            rows="4" 
                            :value="old('science_ar', $product['science_ar'] ?? '')"
                            placeholder="مثال: تفصيل سريري للمسارات الحيوية، التجارب البشرية المنشورة، وميكانيكية عمل المركبات على المستوى الخلوي..." 
                            hint="يتم عرضه مباشرة في قسم Our Science بالصفحة الرئيسية وصفحة تفاصيل علوم المنتج."
                        />
                    </div>
                </div>

                <!-- 2. Cellular Mechanism & Molecular Purity -->
                <div style="margin-bottom: 1.75rem; border-top: 1px dashed var(--color-border); padding-top: 1.5rem;">
                    <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.75rem; color: var(--color-text-emphasis); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-atom" style="color: #2A8FC2;"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'الآلية الحيوية والنقاء الجزيئي (Bioactive Mechanisms & Purity)' : 'Pharmacological Mechanisms & Bioactive Purity Assays' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <x-forms.textarea 
                            name="clinical_mechanism" 
                            :label="__('admin.products.fields.clinical_mechanism')" 
                            rows="3" 
                            :value="old('clinical_mechanism', $product['clinical_mechanism'] ?? '')"
                            placeholder="e.g. Upregulates acetylcholine synthesis and stimulates brain-derived neurotrophic factor (BDNF)..." 
                        />

                        <x-forms.textarea 
                            name="formula_details" 
                            :label="__('admin.products.fields.formula_details')" 
                            rows="3" 
                            :value="old('formula_details', $product['formula_details'] ?? '')"
                            placeholder="e.g. 99.4% HPLC verified bioactive purity, solvent-free supercritical CO2 extraction..." 
                        />
                    </div>
                </div>

                <!-- 3. Clinical Benefits & Measured Biomarkers (Bilingual list) -->
                <div style="margin-bottom: 1.75rem; border-top: 1px dashed var(--color-border); padding-top: 1.5rem;">
                    <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.75rem; color: var(--color-text-emphasis); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-chart-line" style="color: #10B981;"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'الفوائد الإكلينيكية والمؤشرات الحيوية (Clinical Benefits & Biomarkers)' : 'Clinical Benefits & Measured Biomarkers' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <x-forms.textarea 
                            name="benefits_en" 
                            :label="__('admin.products.fields.benefits_en')" 
                            rows="4" 
                            :value="old('benefits_en', $product['benefits_en'] ?? '')"
                            placeholder="Enter each benefit or trial metric on a new line:&#10;+38% NAD+ elevation in 14 days&#10;Sustained mental stamina for 8+ hours&#10;Supports neurogenesis and BDNF signaling" 
                            hint="Enter one clinical benefit per line. Will be displayed as verified biomarker pills."
                        />

                        <x-forms.textarea 
                            name="benefits_ar" 
                            :label="__('admin.products.fields.benefits_ar')" 
                            rows="4" 
                            :value="old('benefits_ar', $product['benefits_ar'] ?? '')"
                            placeholder="أدخل كل فائدة سريرية في سطر مستقل:&#10;+38% ارتفاع في مستويات NAD+ خلال 14 يوماً&#10;طاقة ذهنية متواصلة لأكثر من 8 ساعات دون هبوط&#10;يدعم تجدد الخلايا العصبية وإشارات BDNF" 
                            hint="أدخل كل فائدة في سطر مستقل لتظهر في بطاقات الأبحاث السريرية."
                        />
                    </div>
                </div>

                <!-- 4. Standardized Active Compounds (Dynamic Repeater) -->
                <div style="margin-bottom: 1.75rem; border-top: 1px dashed var(--color-border); padding-top: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <div style="font-weight: 700; font-size: 0.95rem; color: var(--color-text-emphasis); display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fa-solid fa-flask-vial" style="color: #8B5CF6;"></i>
                            <span>{{ __('admin.products.fields.ingredients') }}</span>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" id="btnAddIngredient" onclick="addIngredientRow('', '', '', true)" style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; padding: 0.35rem 0.75rem;">
                            <i class="fa-solid fa-plus"></i> {{ __('admin.products.fields.add_ingredient') }}
                        </button>
                    </div>

                    <div style="overflow-x: auto; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-bg-subtle);">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;" id="ingredientsTable">
                            <thead>
                                <tr style="border-bottom: 1px solid var(--color-border); background: rgba(0,0,0,0.02); text-align: start;">
                                    <th style="padding: 0.75rem 1rem; font-weight: 700; width: 35%;">{{ __('admin.products.fields.ingredient_name_en') }}</th>
                                    <th style="padding: 0.75rem 1rem; font-weight: 700; width: 35%;">{{ __('admin.products.fields.ingredient_name_ar') }}</th>
                                    <th style="padding: 0.75rem 1rem; font-weight: 700; width: 20%;">{{ __('admin.products.fields.ingredient_dose') }}</th>
                                    <th style="padding: 0.75rem 1rem; text-align: center; width: 10%;">{{ app()->getLocale() === 'ar' ? 'إجراء' : 'Action' }}</th>
                                </tr>
                            </thead>
                            <tbody id="ingredientsContainer">
                                <!-- Dynamic rows inserted here by script -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 5. Contraindications & Warnings -->
                <div style="border-top: 1px dashed var(--color-border); padding-top: 1.5rem;">
                    <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.75rem; color: var(--color-text-emphasis); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-shield-halved" style="color: #F59E0B;"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'إرشادات السلامة وموانع الاستخدام' : 'Clinical Safety Guidelines & Storage' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <x-forms.textarea 
                            name="contraindications" 
                            :label="__('admin.products.fields.contraindications')" 
                            rows="3" 
                            :value="old('contraindications', $product['contraindications'] ?? '')"
                            placeholder="e.g. Not recommended for pregnant or lactating individuals without physician consult..." 
                        />

                        <x-forms.textarea 
                            name="warnings" 
                            :label="__('admin.products.fields.warnings')" 
                            rows="3" 
                            :value="old('warnings', $product['warnings'] ?? '')"
                            placeholder="e.g. Store in a cool dry place away from direct sunlight. Keep out of reach of children." 
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 6: Page & Section Customizer (Screen & Layout Settings) -->
        <div class="wizard-step-pane" id="step-pane-6" style="display: none;">
            @include('admin.products.partials.section_customizer_step')
        </div>

        <!-- STEP 7: Inventory & Controls & Summary Review -->
        <div class="wizard-step-pane" id="step-pane-7" style="display: none;">
            <div style="display: flex; flex-direction: column; gap: 2rem;">
                <!-- Audited Live Inventory Multi-Warehouse Control Hub -->
                <div class="card" style="padding: 2.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0 0 0.25rem 0; display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fa-solid fa-boxes-stacked text-primary"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'الرقابة على المخزون والأرصدة الحية' : 'Audited Inventory & Multi-Hub Balances' }}</span>
                            </h3>
                            <p class="text-xs text-muted" style="margin: 0;">
                                {{ app()->getLocale() === 'ar' ? 'الخطوة 7 من 7: الرصيد الفعلي المعتمد عبر المستودعات وضوابط التنبيهات' : 'Step 7 of 7: Live multi-location inventory ledger and replenishment controls' }}
                            </p>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.6rem;">
                            <a href="{{ route('admin.inventory.history', ['product_id' => $product['id']]) }}" target="_blank" class="btn btn-secondary btn-sm" style="font-weight: 700;">
                                <i class="fa-solid fa-clock-rotate-left mr-1 ml-1 text-primary"></i> {{ app()->getLocale() === 'ar' ? 'سجل حركات التركيبة' : 'Stock Audit Trail' }}
                            </a>
                            <button type="button" class="btn btn-primary btn-sm" onclick="openProductStockInModal()" style="font-weight: 800;">
                                <i class="fa-solid fa-plus-circle mr-1 ml-1"></i> {{ app()->getLocale() === 'ar' ? 'توريد / إضافة كميات' : 'Add Stock / Intake' }}
                            </button>
                        </div>
                    </div>

                    <!-- Regulatory & Audit Notification Banner -->
                    <div class="alert alert-info" style="margin-bottom: 1.5rem; display: flex; align-items: flex-start; gap: 0.85rem; border-radius: var(--radius-md); background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(14, 165, 233, 0.25);">
                        <i class="fa-solid fa-shield-halved text-info" style="font-size: 1.25rem; margin-top: 0.15rem;"></i>
                        <div style="font-size: 0.8125rem; line-height: 1.5;">
                            <strong style="color: var(--color-primary); display: block; margin-bottom: 0.15rem;">
                                {{ app()->getLocale() === 'ar' ? 'حماية سلامة وسجل تدقيق المخزون (Audited Ledger Integrity):' : 'Audited Inventory Ledger Protection:' }}
                            </strong>
                            <span>
                                {{ app()->getLocale() === 'ar' 
                                    ? 'لحماية دقة السجلات المحاسبية والرقابية، تتم إضافة وتعديل الكميات حصرياً عبر أوامر التوريد والتسويات الموثقة لتسجيل السبب والمستخدم وتاريخ الحركة في سجل التدقيق المركزي.' 
                                    : 'To maintain supply chain integrity and financial audit trails, stock quantities are modified exclusively through auditable stock intakes and adjustment vouchers.' }}
                            </span>
                        </div>
                    </div>

                    <!-- Multi-Hub Live Stock Cards Grid -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.75rem;">
                        
                        <!-- 1. Online Fulfillment Hub -->
                        <div class="card" style="padding: 1.25rem; border: 1px solid rgba(37, 99, 235, 0.2); background: linear-gradient(135deg, rgba(37, 99, 235, 0.03), rgba(255,255,255,0.9)); position: relative; border-radius: var(--radius-lg);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <span class="text-xs font-bold text-muted" style="text-transform: uppercase;">
                                    🌐 {{ app()->getLocale() === 'ar' ? 'مستودع المتجر الإلكتروني' : 'Online Store Hub' }}
                                </span>
                                <span class="badge badge-primary font-mono text-xs" id="badgeOnlineStatus">Online</span>
                            </div>
                            <div class="font-black text-2xl font-mono text-primary" style="margin: 0.35rem 0;" id="liveStockOnlineDisplay">
                                {{ number_format($inventoryBreakdown['online'] ?? $product['stock_online']) }}
                                <span class="text-xs text-muted font-normal">{{ app()->getLocale() === 'ar' ? 'وحدة' : 'units' }}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.75rem; padding-top: 0.5rem; border-top: 1px dashed var(--color-border);">
                                <span class="text-xs text-muted">{{ app()->getLocale() === 'ar' ? 'مخصص للطلبات أونلاين' : 'E-comm buffer' }}</span>
                                <button type="button" class="btn btn-xs btn-outline" onclick="openProductStockInModal('online')" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">
                                    + {{ app()->getLocale() === 'ar' ? 'توريد' : 'Intake' }}
                                </button>
                            </div>
                        </div>

                        <!-- 2. Central Warehouse Buffer -->
                        <div class="card" style="padding: 1.25rem; border: 1px solid rgba(139, 92, 246, 0.2); background: linear-gradient(135deg, rgba(139, 92, 246, 0.03), rgba(255,255,255,0.9)); position: relative; border-radius: var(--radius-lg);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <span class="text-xs font-bold text-muted" style="text-transform: uppercase;">
                                    🏭 {{ app()->getLocale() === 'ar' ? 'المستودع المركزي الرئيسي' : 'Central Depot Buffer' }}
                                </span>
                                <span class="badge badge-accent font-mono text-xs">Depot</span>
                            </div>
                            <div class="font-black text-2xl font-mono text-accent" style="margin: 0.35rem 0;" id="liveStockCentralDisplay">
                                {{ number_format($inventoryBreakdown['central'] ?? 0) }}
                                <span class="text-xs text-muted font-normal">{{ app()->getLocale() === 'ar' ? 'وحدة' : 'units' }}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.75rem; padding-top: 0.5rem; border-top: 1px dashed var(--color-border);">
                                <span class="text-xs text-muted">{{ app()->getLocale() === 'ar' ? 'المخزون الاحتياطي' : 'Reserve storage' }}</span>
                                <button type="button" class="btn btn-xs btn-outline" onclick="openProductStockInModal('central_wh')" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">
                                    + {{ app()->getLocale() === 'ar' ? 'توريد' : 'Intake' }}
                                </button>
                            </div>
                        </div>

                        <!-- 3. Total Physical Stock & Valuation -->
                        <div class="card" style="padding: 1.25rem; border: 1px solid rgba(15, 23, 42, 0.15); background: var(--color-bg-subtle); border-radius: var(--radius-lg);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <span class="text-xs font-bold text-muted" style="text-transform: uppercase;">
                                    📦 {{ app()->getLocale() === 'ar' ? 'إجمالي الرصيد الفعلي' : 'Total Audited Inventory' }}
                                </span>
                                <span class="badge badge-neutral font-mono text-xs">{{ app()->getLocale() === 'ar' ? 'شامل' : 'Global' }}</span>
                            </div>
                            <div class="font-black text-2xl font-mono" style="margin: 0.35rem 0; color: var(--color-text-emphasis);" id="liveStockTotalDisplay">
                                {{ number_format($inventoryBreakdown['total'] ?? $product['stock_online']) }}
                                <span class="text-xs text-muted font-normal">{{ app()->getLocale() === 'ar' ? 'وحدة' : 'units' }}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.75rem; padding-top: 0.5rem; border-top: 1px dashed var(--color-border); font-size: 0.75rem;" class="text-muted">
                                <span>{{ app()->getLocale() === 'ar' ? 'القيمة التقديرية:' : 'Asset Valuation:' }}</span>
                                <strong class="font-mono text-primary" id="liveStockValuationDisplay">
                                    @currency($inventoryBreakdown['valuation'] ?? ($product['stock_online'] * $product['price']))
                                </strong>
                            </div>
                        </div>

                    </div>

                    <!-- Hidden input preserving values for client review step without manual overwriting -->
                    <input type="hidden" name="stock_online" id="stock_online" value="{{ $product['stock_online'] }}">

                    <!-- Threshold & Controls Section -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem; border-top: 1px solid var(--color-border); padding-top: 1.5rem;">
                        <x-forms.input 
                            name="low_stock_threshold" 
                            type="number" 
                            min="1"
                            :label="__('admin.products.fields.low_stock_threshold')" 
                            :value="old('low_stock_threshold', $product['low_stock_threshold'])" 
                            required 
                            hint="يطلق إشعاراً عاجلاً للمدراء ومسؤولي الإمداد عند انخفاض الرصيد عن هذا الحد."
                        />

                        <x-forms.input 
                            name="shelf_life_months" 
                            type="number" 
                            min="1"
                            max="120"
                            label="Standard Shelf Life (Months) / الصلاحية (شهور)" 
                            :value="old('shelf_life_months', $product['shelf_life_months'] ?? 24)" 
                            required 
                            hint="مدة الصلاحية الافتراضية لحساب تاريخ انتهاء كل تشغيلة جديدة (تاريخ الإنتاج + الصلاحية)."
                        />

                        <x-forms.select 
                            name="status" 
                            label="Publication Status" 
                            :options="[
                                'active' => app()->getLocale() == 'ar' ? 'نشط في الكتالوج' : 'Active (Published)',
                                'draft' => app()->getLocale() == 'ar' ? 'مسودة سريرية' : 'Draft Protocol',
                                'inactive' => app()->getLocale() == 'ar' ? 'معطل / غير متاح' : 'Inactive',
                            ]" 
                            :selected="old('status', $product['status'] ?? 'active')"
                            required 
                        />
                    </div>

                    <!-- Finished Product Batches & FIFO / FEFO Management -->
                    <div style="border-top: 1px solid var(--color-border); padding-top: 1.5rem; margin-top: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                            <div>
                                <h4 style="font-size: 1.05rem; font-weight: 800; margin: 0 0 0.25rem 0; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fa-solid fa-layer-group text-sky-500"></i>
                                    <span>{{ app()->getLocale() === 'ar' ? 'تشغيلات المنتج وجدولة الصرف (FIFO / FEFO Batches)' : 'Batches & FEFO Outbound Priority' }}</span>
                                </h4>
                                <p class="text-xs text-muted" style="margin: 0;">
                                    {{ app()->getLocale() === 'ar' ? 'نظام الصرف الذكي يعتمد ترتيب الصلاحية (الأقرب انتهاءً يصرف أولاً) مع حظر التشغيلات المنتهية تلقائياً' : 'Automated FEFO prioritizes oldest unexpired batches for checkout & sales orders' }}
                                </p>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span class="badge badge-primary font-mono text-xs">
                                    {{ $batches->count() }} {{ app()->getLocale() === 'ar' ? 'تشغيلة مسجلة' : 'Batches Total' }}
                                </span>
                                <button type="button" class="btn btn-xs btn-primary font-bold" onclick="openProductStockInModal('online')" style="padding: 0.25rem 0.65rem;">
                                    + {{ app()->getLocale() === 'ar' ? 'تسجيل تشغيلة بصلاحية' : 'Register Batch / Expiry' }}
                                </button>
                                <a href="{{ route('admin.product-batches.index', ['product_id' => $product['id']]) }}" class="btn btn-xs btn-outline font-bold" style="padding: 0.25rem 0.65rem;">
                                    <i class="fa-solid fa-up-right-from-square"></i>
                                </a>
                            </div>
                        </div>

                        @if($batches->isNotEmpty())
                            <div class="table-responsive overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                                <table class="table w-full text-xs">
                                    <thead>
                                        <tr class="bg-slate-50 dark:bg-slate-900 text-slate-500 uppercase font-bold text-[11px]">
                                            <th class="w-12 text-center">FEFO</th>
                                            <th>Batch Number</th>
                                            <th>Location</th>
                                            <th class="text-center">Manufacture</th>
                                            <th class="text-center">Expiry Date</th>
                                            <th class="text-center">Available / Initial</th>
                                            <th class="text-start">Unit Cost</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-center">Edit</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-mono">
                                        @foreach($batches as $bIndex => $b)
                                            @php
                                                $badge = $b->expiry_badge;
                                                $isNextOut = ($bIndex === 0 && $b->available_qty > 0 && $b->status === 'approved');
                                            @endphp
                                            <tr class="{{ $isNextOut ? 'bg-sky-50/40 dark:bg-sky-950/20 font-bold' : '' }}">
                                                <td class="text-center">
                                                    @if($isNextOut)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black bg-sky-500 text-white">#1 OUT</span>
                                                    @elseif($b->available_qty > 0 && $b->status === 'approved')
                                                        <span class="text-slate-400 text-[11px]">#{{ $bIndex + 1 }}</span>
                                                    @else
                                                        <span class="text-slate-300 text-[10px]">—</span>
                                                    @endif
                                                </td>
                                                <td class="font-bold text-slate-900 dark:text-white">
                                                    {{ $b->batch_number }}
                                                    @if($b->supplier_lot)
                                                        <span class="text-[10px] text-muted block font-normal">Lot: {{ $b->supplier_lot }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge badge-secondary text-[11px]">{{ $b->location_id }}</span>
                                                </td>
                                                <td class="text-center text-slate-500">
                                                    {{ $b->manufacture_date?->format('Y-m-d') ?? '—' }}
                                                </td>
                                                <td class="text-center">
                                                    <span id="batchExpDisplay_{{ $b->id }}" class="font-bold {{ $badge['color'] === 'rose' ? 'text-rose-600' : ($badge['color'] === 'orange' ? 'text-orange-600' : ($badge['color'] === 'amber' ? 'text-amber-600' : 'text-emerald-600')) }}">
                                                        {{ $b->expiry_date?->format('Y-m-d') }}
                                                    </span>
                                                    <span class="text-[10px] text-muted block">{{ $badge['label_' . (app()->getLocale() === 'ar' ? 'ar' : 'en')] }}</span>
                                                </td>
                                                <td class="text-center font-bold">
                                                    <span class="{{ $b->available_qty > 0 ? 'text-emerald-600' : 'text-slate-400' }}">{{ $b->available_qty }}</span>
                                                    <span class="text-slate-400 text-[11px]">/ {{ $b->initial_qty }}</span>
                                                </td>
                                                <td class="text-start text-slate-700 dark:text-slate-300">
                                                    @currency($b->unit_cost)
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge badge-{{ $b->status === 'approved' ? 'emerald' : ($b->status === 'quarantine' ? 'amber' : 'rose') }} text-[11px]">
                                                        {{ ucfirst($b->status) }}
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    @php
                                                        $batchPayload = [
                                                            'id' => $b->id,
                                                            'batch_number' => $b->batch_number,
                                                            'manufacture_date' => $b->manufacture_date?->format('Y-m-d'),
                                                            'expiry_date' => $b->expiry_date?->format('Y-m-d'),
                                                            'status' => $b->status,
                                                        ];
                                                    @endphp
                                                    <button type="button"
                                                        onclick='openBatchExpiryEditor(@json($batchPayload))'
                                                        class="btn btn-xs btn-ghost text-sky-600 font-bold"
                                                        title="{{ app()->getLocale() === 'ar' ? 'تعديل تاريخ الصلاحية' : 'Edit Expiry Date' }}">
                                                        <i class="fa-solid fa-calendar-pen"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="card p-4 text-center border border-dashed border-slate-300 dark:border-slate-700 rounded-xl bg-slate-50/50 dark:bg-slate-900/50">
                                <i class="fa-solid fa-boxes-packing text-slate-400 text-2xl mb-1 block"></i>
                                <span class="text-xs font-bold text-slate-600 dark:text-slate-400 block">
                                    {{ app()->getLocale() === 'ar' ? 'لا توجد تشغيلات مسجلة لهذا المنتج بعد' : 'No physical batches recorded yet for this product' }}
                                </span>
                                <span class="text-[11px] text-muted block mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? 'يتم توليد التشغيلات تلقائياً عند اعتماد أوامر التصنيع (Work Orders) أو فواتير الشراء وتوريد البضاعة.' : 'Batches are automatically registered upon completing manufacturing work orders or vendor goods receipts.' }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1.5rem; border-top: 1px dashed var(--color-border); padding-top: 1rem;">
                        <x-forms.toggle 
                            name="is_featured" 
                            :label="__('admin.products.fields.is_featured')" 
                            :checked="old('is_featured', $product['is_featured'] ?? false)" 
                        />

                        <x-forms.toggle 
                            name="is_best_seller" 
                            :label="__('admin.products.fields.is_best_seller')" 
                            :checked="old('is_best_seller', $product['is_best_seller'] ?? false)" 
                        />

                        <x-forms.toggle 
                            name="is_new" 
                            :label="app()->getLocale() === 'ar' ? 'شارة منتج جديد (New Arrival)' : 'New Arrival Badge'" 
                            :checked="old('is_new', $product['is_new'] ?? false)" 
                        />

                        <x-forms.toggle 
                            name="enable_backorders" 
                            :label="__('admin.products.fields.enable_backorders')" 
                            :checked="old('enable_backorders', $product['enable_backorders'] ?? false)" 
                        />
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-top: 1rem;">
                        <x-forms.input
                            name="rating"
                            type="number"
                            step="0.05"
                            min="0"
                            max="5"
                            :label="app()->getLocale() === 'ar' ? 'التقييم الظاهر (0 - 5)' : 'Display Rating (0 - 5)'"
                            :value="old('rating', $product['rating'] ?? '4.95')"
                        />
                        <x-forms.input
                            name="reviews_count"
                            type="number"
                            min="0"
                            :label="app()->getLocale() === 'ar' ? 'عدد التقييمات السريرية' : 'Clinical Reviews Count'"
                            :value="old('reviews_count', $product['reviews_count'] ?? 340)"
                        />
                    </div>
                </div>

                <!-- Landing Page Display & Showcase Configuration Card -->
                <div class="card" style="padding: 2rem; border: 1.5px solid rgba(10, 79, 120, 0.25); background: linear-gradient(135deg, rgba(10, 79, 120, 0.03), var(--color-bg)); border-radius: var(--radius-lg); position: relative; overflow: hidden;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div style="width: 2.5rem; height: 2.5rem; border-radius: var(--radius-md); background: rgba(10, 79, 120, 0.1); color: var(--color-primary); display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
                                <i class="fa-solid fa-house-chimney-window"></i>
                            </div>
                            <div>
                                <h4 style="font-size: 1.1rem; font-weight: 800; margin: 0; color: var(--color-text-emphasis);">
                                    {{ app()->getLocale() === 'ar' ? 'إعدادات الظهور في الصفحة الرئيسية (Landing Page Placement)' : 'Landing Page Showcase Configuration' }}
                                </h4>
                                <p class="text-xs text-muted" style="margin: 0.15rem 0 0 0;">
                                    {{ app()->getLocale() === 'ar' ? 'تحكّم في إظهار أو إخفاء هذا المستحضر بالصفحة الرئيسية وترتيب ظهوره وشاراته المميزة' : 'Control whether this formulation is visible in the landing page products section, display priority, and custom badge' }}
                                </p>
                            </div>
                        </div>
                        <span class="badge {{ !empty($product['show_on_landing']) ? 'badge-success' : 'badge-neutral' }} text-xs font-bold" id="landingVisibilityBadge">
                            <i class="fa-solid {{ !empty($product['show_on_landing']) ? 'fa-eye' : 'fa-eye-slash' }} mr-1 ml-1"></i>
                            {{ !empty($product['show_on_landing']) ? (app()->getLocale() === 'ar' ? 'معروض بالواجهة' : 'Visible on Landing') : (app()->getLocale() === 'ar' ? 'مخفي من الواجهة' : 'Hidden from Landing') }}
                        </span>
                    </div>

                    <!-- Master Switch for this Product -->
                    <div style="background: var(--color-bg-subtle); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                        <div>
                            <strong style="font-size: 0.95rem; color: var(--color-text-emphasis); display: block; margin-bottom: 0.25rem;">
                                {{ app()->getLocale() === 'ar' ? 'عرض هذا المنتج في الصفحة الرئيسية (Landing Page Products Section)' : 'Display this formulation in the Landing Page Products section' }}
                            </strong>
                            <p class="text-xs text-muted" style="margin: 0;">
                                {{ app()->getLocale() === 'ar' ? 'عند التفعيل، سيتم إدراج المستحضر في قسم المنتجات بالصفحة الرئيسية للموقع بناءً على الترتيب المحدد' : 'When enabled, this formulation is included in the landing page formulations showcase.' }}
                            </p>
                        </div>
                        <div style="flex-shrink: 0;">
                            <x-forms.toggle 
                                name="show_on_landing" 
                                :label="app()->getLocale() === 'ar' ? 'إظهار في الصفحة الرئيسية' : 'Show on Landing'" 
                                :checked="old('show_on_landing', $product['show_on_landing'] ?? true)" 
                            />
                        </div>
                    </div>

                    <!-- Priority & Custom Badges (Fully Responsive) -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <x-forms.input 
                                name="landing_order" 
                                type="number" 
                                min="0"
                                :label="app()->getLocale() === 'ar' ? 'ترتيب الظهور في الواجهة' : 'Landing Display Priority (Order)'" 
                                :value="old('landing_order', $product['landing_order'] ?? 0)" 
                                hint="الأرقام الأقل تظهر أولاً (0 = الأولوية الأولى)."
                            />
                        </div>
                        <div>
                            <x-forms.input 
                                name="landing_badge_en" 
                                :label="app()->getLocale() === 'ar' ? 'شارة مخصصة بالإنجليزية (EN)' : 'Custom Landing Badge (EN)'" 
                                :value="old('landing_badge_en', $product['landing_badge_en'] ?? '')" 
                                placeholder="e.g. Flagship Cellular Bioactive"
                                hint="تظهر كشارة عائمة أعلى صورة المنتج في الواجهة."
                            />
                        </div>
                        <div>
                            <x-forms.input 
                                name="landing_badge_ar" 
                                :label="app()->getLocale() === 'ar' ? 'شارة مخصصة بالعربية (AR)' : 'Custom Landing Badge (AR)'" 
                                :value="old('landing_badge_ar', $product['landing_badge_ar'] ?? '')" 
                                placeholder="مثال: التركيبة الخلوية الرائدة"
                                hint="تظهر كشارة عائمة أعلى صورة المنتج في الواجهة."
                            />
                        </div>
                    </div>

                    <!-- Link to Hero Carousel Manager -->
                    <div style="margin-top: 1.25rem; padding: 1rem 1.25rem; border-radius: var(--radius-md); background: rgba(10, 79, 120, 0.06); border: 1px dashed rgba(10, 79, 120, 0.25); display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <i class="fa-solid fa-images text-lg text-primary"></i>
                            <div>
                                <strong style="font-size: 0.85rem; color: var(--color-text-emphasis); display: block;">
                                    {{ app()->getLocale() === 'ar' ? 'سلايدر الواجهة الرئيسي وبطاقات العرض العائمة' : 'Hero Carousel & Floating Showcase Cards' }}
                                </strong>
                                <span class="text-xs text-muted">
                                    {{ app()->getLocale() === 'ar' ? 'يمكنك ربط هذا المنتج بأي شريحة في السلايدر العلوي للواجهة مع بطاقته العائمة' : 'You can feature this formulation in the top hero slider with a custom floating card' }}
                                </span>
                            </div>
                        </div>
                        <a href="{{ route('admin.hero-slides.index') }}" class="btn btn-secondary btn-sm font-bold">
                            <i class="fa-solid fa-sliders mr-1 ml-1 text-sky-500"></i>
                            {{ app()->getLocale() === 'ar' ? 'إدارة شرائح السلايدر ➔' : 'Manage Hero Carousel ➔' }}
                        </a>
                    </div>
                </div>

                <!-- Final Verification & Review Card -->
                <div class="card" style="padding: 2.25rem; background: var(--color-bg-subtle); border: 1px solid var(--color-primary);">
                    <h4 style="font-size: 1.15rem; font-weight: 800; color: var(--color-primary); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fa-solid fa-clipboard-check text-primary"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'ملخص مراجعة تعديل التركيبة الحيوية' : 'Formulation Update Final Verification' }}</span>
                    </h4>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; font-size: 0.875rem;">
                        <div>
                            <span class="text-muted">{{ __('admin.products.fields.sku') }}:</span>
                            <div class="font-bold font-mono" id="reviewSKU">{{ $product['sku'] }}</div>
                        </div>
                        <div>
                            <span class="text-muted">{{ __('admin.products.fields.name_ar') }}:</span>
                            <div class="font-bold" id="reviewNameAR">{{ $product['name_ar'] }}</div>
                        </div>
                        <div>
                            <span class="text-muted">{{ __('admin.products.fields.retail_price') }}:</span>
                            <div class="font-bold font-mono text-primary" id="reviewPrice">@currency($product['price'])</div>
                        </div>
                        <div>
                            <span class="text-muted">{{ app()->getLocale() === 'ar' ? 'إجمالي المخزون الأولي' : 'Total Initial Units' }}:</span>
                            <div class="font-bold font-mono text-success" id="reviewStock">{{ $product['stock_online'] }} Units</div>
                        </div>
                    </div>

                    <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 1rem;">
                        <button type="submit" class="btn btn-primary btn-lg" style="font-size: 1rem; padding: 0.85rem 2rem;">
                            <i class="fa-solid fa-floppy-disk mr-1.5 ml-1.5"></i> {{ app()->getLocale() === 'ar' ? 'حفظ وتحديث التركيبة' : 'Save & Update Formulation' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Persistent Floating Real-Time Action Bar --}}
    @include('admin.products.partials.floating_wizard_bar', ['mode' => 'edit', 'productId' => $product['id'], 'formId' => 'productEditForm'])

    @push('styles')
    <style>
        .wizard-step {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.25rem;
            background: var(--color-bg-surface);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .wizard-step:hover {
            border-color: var(--color-primary);
            background: var(--color-bg-subtle);
        }
        .wizard-step.active {
            border-color: var(--color-primary);
            background: rgba(30, 58, 138, 0.08);
            box-shadow: 0 0 0 2px rgba(30, 58, 138, 0.2);
        }
        .wizard-step.completed .step-num {
            background: var(--color-success);
            color: #fff;
        }
        .step-num {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: var(--color-bg-subtle);
            border: 1px solid var(--color-border);
            color: var(--color-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.8125rem;
        }
        .wizard-step.active .step-num {
            background: var(--color-primary);
            color: #fff;
        }
        .step-info {
            display: flex;
            flex-direction: column;
        }
        .step-title {
            font-weight: 700;
            font-size: 0.875rem;
            color: var(--color-text-main);
        }
        .step-sub {
            font-size: 0.7rem;
            color: var(--color-text-muted);
        }
        .input-error-highlight {
            border-color: var(--color-danger) !important;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2) !important;
        }
    </style>
    @endpush

    <script>
        let currentStep = 1;
        const totalSteps = 7;
        const taxRate = {{ (float) $taxInfo['tax_rate'] }};
        const pricesIncludeTax = {{ $taxInfo['is_inclusive'] ? 'true' : 'false' }};

        function goToStep(step) {
            if (step > currentStep) {
                // Validate intermediate steps before jumping forward
                for (let s = currentStep; s < step; s++) {
                    if (!validateStep(s)) {
                        return;
                    }
                }
            }
            setStep(step);
        }

        function navigateStep(direction) {
            if (direction > 0) {
                if (!validateStep(currentStep)) {
                    return;
                }
            }

            const nextStep = currentStep + direction;
            if (nextStep >= 1 && nextStep <= totalSteps) {
                setStep(nextStep);
            }
        }

        function setStep(step) {
            currentStep = step;

            // Toggle panes
            for (let i = 1; i <= totalSteps; i++) {
                const pane = document.getElementById('step-pane-' + i);
                if (pane) {
                    pane.style.display = (i === step) ? 'block' : 'none';
                }

                // Update wizard indicators
                const stepEl = document.querySelector(`.wizard-step[data-step="${i}"]`);
                if (stepEl) {
                    stepEl.classList.remove('active');
                    if (i < step) {
                        stepEl.classList.add('completed');
                    } else if (i === step) {
                        stepEl.classList.add('active');
                    }
                }
            }

            // Update action buttons
            const btnPrev = document.getElementById('btnPrevStep');
            const btnNext = document.getElementById('btnNextStep');
            const btnSubmit = document.getElementById('btnSubmitForm');

            if (btnPrev) btnPrev.style.display = (step > 1) ? 'inline-flex' : 'none';
            if (btnNext) btnNext.style.display = (step < totalSteps) ? 'inline-flex' : 'none';
            if (btnSubmit) btnSubmit.style.display = (step === totalSteps) ? 'inline-flex' : 'none';

            // If Step 7, update review summary
            if (step === 7) {
                updateReviewSummary();
            }

            // Scroll smoothly to top of form
            window.scrollTo({ top: 120, behavior: 'smooth' });
        }

        function validateStep(step) {
            const pane = document.getElementById('step-pane-' + step);
            if (!pane) return true;

            const requiredInputs = pane.querySelectorAll('input[required], select[required], textarea[required]');
            let isValid = true;
            let firstInvalid = null;
            const clientErrors = {};
            const isAr = "{{ app()->getLocale() }}" === 'ar';

            requiredInputs.forEach(input => {
                input.classList.remove('input-error-highlight');
                if (!input.value || input.value.trim() === '') {
                    isValid = false;
                    input.classList.add('input-error-highlight');
                    if (!firstInvalid) firstInvalid = input;

                    const fieldKey = input.name || input.id || 'field';
                    const cleanKey = fieldKey.replace('[]', '');
                    const labelEl = input.closest('div')?.querySelector('label');
                    const labelText = labelEl ? labelEl.textContent.trim().replace(/\s*\*/g, '') : cleanKey;
                    clientErrors[cleanKey] = isAr 
                        ? `حقل «${labelText}» مطلوب وإلزامي في هذه الخطوة.` 
                        : `The ${labelText} field is mandatory for this step.`;
                }
            });

            if (!isValid) {
                const msg = isAr 
                    ? 'يرجى استكمال جميع الحقول الإلزامية المطلوبة في هذه الخطوة قبل المتابعة.' 
                    : 'Please fill out all mandatory fields in this step before proceeding.';
                const title = isAr ? 'بيانات غير مكتملة' : 'Incomplete Step Data';

                if (window.toast) {
                    window.toast.error(msg, title);
                } else {
                    alert(msg);
                }

                if (typeof window.renderValidationErrors === 'function') {
                    window.renderValidationErrors(clientErrors);
                }
                const floatingBtn = document.getElementById('floatingBtnValidationErrors');
                if (floatingBtn) floatingBtn.style.display = 'inline-flex';

                if (firstInvalid) {
                    firstInvalid.focus();
                }
                return false;
            }

            return true;
        }

        function getNumericInput(names) {
            for (const name of names) {
                const el = document.getElementById(name) || document.querySelector(`input[name="${name}"]`);
                if (el && el.value !== '' && el.value !== undefined && !isNaN(el.value)) {
                    return parseFloat(el.value) || 0;
                }
            }
            return 0;
        }

        let discountMode = 'percentage';

        function handleDiscountToggle(enabled) {
            const container = document.getElementById('discountControlsContainer');
            const track = document.getElementById('discountToggleTrack');
            const thumb = document.getElementById('discountToggleThumb');
            const label = document.getElementById('discountToggleLabel');
            const saleInput = document.getElementById('inputSalePrice');
            const isAr = "{{ app()->getLocale() }}" === 'ar';

            if (enabled) {
                container.style.display = 'block';
                track.style.backgroundColor = '#10b981';
                thumb.style.left = '25px';
                label.textContent = isAr ? 'الخصم مفعل' : 'Discount Active';
                label.style.color = '#10b981';
                if (!saleInput.value || parseFloat(saleInput.value) <= 0) {
                    document.getElementById('inputDiscountRate').value = '15';
                    onDiscountRateInput(15);
                } else {
                    syncDiscountRateFromSalePrice();
                }
            } else {
                container.style.display = 'none';
                track.style.backgroundColor = '#cbd5e1';
                thumb.style.left = '3px';
                label.textContent = isAr ? 'الخصم معطل' : 'Discount Disabled';
                label.style.color = 'var(--color-text-muted)';
                saleInput.value = '';
                document.getElementById('inputDiscountRate').value = '';
                document.getElementById('discountLiveBadge').style.display = 'none';
                document.getElementById('savingsFeedbackBar').style.display = 'none';
                recalculateTaxAndMargin();
            }
        }

        const systemCurrencySymbol = "{{ \App\Services\CurrencyService::symbol() }}";

        function setDiscountMode(mode) {
            discountMode = mode;
            const btnPct = document.getElementById('btnDiscountModePct');
            const btnFixed = document.getElementById('btnDiscountModeFixed');
            const label = document.getElementById('labelDiscountRate');
            const symbol = document.getElementById('discountRateSymbol');
            const isAr = "{{ app()->getLocale() }}" === 'ar';

            if (mode === 'percentage') {
                btnPct.style.background = 'var(--color-primary)';
                btnPct.style.color = '#fff';
                btnFixed.style.background = 'transparent';
                btnFixed.style.color = 'var(--color-text-muted)';
                label.textContent = isAr ? 'قيمة نسبة الخصم (%)' : 'Discount Percentage (%)';
                symbol.textContent = '%';
            } else {
                btnFixed.style.background = 'var(--color-primary)';
                btnFixed.style.color = '#fff';
                btnPct.style.background = 'transparent';
                btnPct.style.color = 'var(--color-text-muted)';
                label.textContent = isAr ? `مبلغ الخصم المالي المباشر (${systemCurrencySymbol})` : `Discount Amount (${systemCurrencySymbol})`;
                symbol.textContent = systemCurrencySymbol;
            }

            syncDiscountRateFromSalePrice();
        }

        function onDiscountRateInput(val) {
            const retail = parseFloat(document.getElementById('inputRetailPrice')?.value) || 0;
            const saleInput = document.getElementById('inputSalePrice');
            const rate = parseFloat(val) || 0;

            if (retail <= 0 || rate <= 0) {
                updateSavingsFeedback(0, 0);
                return;
            }

            let calculatedSale = 0;
            if (discountMode === 'percentage') {
                const clampedPct = Math.min(99, Math.max(0, rate));
                calculatedSale = retail * (1 - (clampedPct / 100));
            } else {
                const clampedFixed = Math.min(retail - 0.01, Math.max(0, rate));
                calculatedSale = Math.max(0.01, retail - clampedFixed);
            }

            if (saleInput) {
                saleInput.value = calculatedSale.toFixed(2);
            }

            const savings = Math.max(0, retail - calculatedSale);
            const pct = retail > 0 ? Math.round((savings / retail) * 100) : 0;
            updateSavingsFeedback(savings, pct);
            recalculateTaxAndMargin();
        }

        function onSalePriceInput(val) {
            const retail = parseFloat(document.getElementById('inputRetailPrice')?.value) || 0;
            const sale = parseFloat(val) || 0;

            if (retail <= 0 || sale <= 0 || sale >= retail) {
                document.getElementById('inputDiscountRate').value = '';
                updateSavingsFeedback(0, 0);
                recalculateTaxAndMargin();
                return;
            }

            const savings = retail - sale;
            const pct = Math.round((savings / retail) * 100);

            const rateInput = document.getElementById('inputDiscountRate');
            if (rateInput) {
                rateInput.value = discountMode === 'percentage' ? pct : savings.toFixed(2);
            }

            updateSavingsFeedback(savings, pct);
            recalculateTaxAndMargin();
        }

        function syncDiscountRateFromSalePrice() {
            const saleInput = document.getElementById('inputSalePrice');
            if (saleInput && saleInput.value) {
                onSalePriceInput(saleInput.value);
            }
        }

        function updateSavingsFeedback(savings, pct) {
            const bar = document.getElementById('savingsFeedbackBar');
            const text = document.getElementById('savingsFeedbackText');
            const badge = document.getElementById('discountLiveBadge');
            const isAr = "{{ app()->getLocale() }}" === 'ar';

            if (savings > 0 && pct > 0) {
                if (bar) bar.style.display = 'flex';
                if (badge) {
                    badge.style.display = 'inline-flex';
                    badge.textContent = isAr ? `خصم ${pct}%` : `-${pct}% OFF`;
                }
                if (text) {
                    text.textContent = isAr 
                        ? `يوفر العميل ${savings.toFixed(2)} ${systemCurrencySymbol} (${pct}% خصم ترويجي)`
                        : `Customer saves ${systemCurrencySymbol} ${savings.toFixed(2)} (${pct}% promotional discount)`;
                }
            } else {
                if (bar) bar.style.display = 'none';
                if (badge) badge.style.display = 'none';
            }
        }

        let bomMaterialCostBase = {{ (float) ($product['bom_material_cost'] ?? 0) }};

        window.setBomMaterialCostBase = function(val) {
            bomMaterialCostBase = parseFloat(val) || 0;
            recalcTotalBomCost();
        };

        function recalcTotalBomCost() {
            const pkg = parseFloat(document.getElementById('inputPackagingCost')?.value) || 0;
            const labor = parseFloat(document.getElementById('inputLaborCost')?.value) || 0;
            const total = bomMaterialCostBase + pkg + labor;
            
            const displayEl = document.getElementById('displayTotalBomCost');
            if (displayEl) {
                displayEl.innerText = total.toFixed(4) + ' ' + @json(currency_symbol());
            }

            const mode = document.getElementById('selectCostCalculationMode')?.value;
            if (mode === 'auto_bom') {
                const costInput = document.getElementById('inputCostPrice');
                if (costInput) {
                    costInput.value = total.toFixed(2);
                    recalculateTaxAndMargin();
                }
            }
        }

        function handleCostModeChange(mode) {
            const badge = document.getElementById('costModeBadge');
            if (badge) {
                if (mode === 'auto_bom') {
                    badge.className = 'badge badge-emerald';
                    badge.innerText = 'Auto Dynamic Rollup';
                    recalcTotalBomCost();
                } else {
                    badge.className = 'badge badge-secondary';
                    badge.innerText = 'Manual Cost Locked';
                }
            }
        }

        function applyBomCostToCostPrice() {
            const pkg = parseFloat(document.getElementById('inputPackagingCost')?.value) || 0;
            const labor = parseFloat(document.getElementById('inputLaborCost')?.value) || 0;
            const total = bomMaterialCostBase + pkg + labor;

            const costInput = document.getElementById('inputCostPrice') || document.querySelector('input[name="cost_price"]');
            if (costInput) {
                costInput.value = total.toFixed(2);
                costInput.dispatchEvent(new Event('input', { bubbles: true }));
                costInput.dispatchEvent(new Event('change', { bubbles: true }));
                recalculateTaxAndMargin();

                const origBorder = costInput.style.borderColor;
                const origShadow = costInput.style.boxShadow;
                costInput.style.borderColor = '#10b981';
                costInput.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.25)';
                setTimeout(() => {
                    costInput.style.borderColor = origBorder;
                    costInput.style.boxShadow = origShadow;
                }, 1500);

                if (typeof window.showFloatingToast === 'function') {
                    const isAr = @json(app()->getLocale() === 'ar');
                    window.showFloatingToast(
                        isAr ? 'تم اعتماد التكلفة' : 'Cost Price Updated',
                        (isAr ? 'تم تحديث تكلفة الوحدة إلى ' : 'Unit Cost set to ') + total.toFixed(2) + ' ' + @json(currency_symbol())
                    );
                }
            }
        }

        function recalculateTaxAndMargin() {
            const cost = getNumericInput(['inputCostPrice', 'cost_price']);
            const retail = getNumericInput(['inputRetailPrice', 'price']);
            const sale = getNumericInput(['inputSalePrice', 'sale_price']);

            const effective = (sale > 0 && sale < retail) ? sale : retail;

            let netPrice, taxAmount, grossPrice;

            if (pricesIncludeTax) {
                netPrice = (taxRate > 0) ? (effective / (1 + (taxRate / 100))) : effective;
                taxAmount = effective - netPrice;
                grossPrice = effective;
            } else {
                netPrice = effective;
                taxAmount = effective * (taxRate / 100);
                grossPrice = netPrice + taxAmount;
            }

            const margin = netPrice - cost;
            const marginPct = (netPrice > 0) ? ((margin / netPrice) * 100).toFixed(1) : '0.0';

            const formatC = (val) => (window.BLUEZONE_CURRENCY ? window.BLUEZONE_CURRENCY.format(val) : ('$' + Number(val).toFixed(2)));

            const elCost = document.getElementById('displayCostPrice');
            const elNet = document.getElementById('displayNetPrice');
            const elTax = document.getElementById('displayTaxAmount');
            const elGross = document.getElementById('displayGrossPrice');
            const elMargin = document.getElementById('displayProfitMargin');

            if (elCost) elCost.innerText = formatC(cost);
            if (elNet) elNet.innerText = formatC(netPrice);
            if (elTax) elTax.innerText = formatC(taxAmount);
            if (elGross) elGross.innerText = formatC(grossPrice);
            if (elMargin) {
                const sign = margin >= 0 ? '+' : '';
                elMargin.innerText = `${formatC(margin)} (${sign}${marginPct}%)`;
                if (margin > 0) {
                    elMargin.style.color = 'var(--color-success, #10b981)';
                } else if (margin < 0) {
                    elMargin.style.color = 'var(--color-danger, #ef4444)';
                } else {
                    elMargin.style.color = 'var(--color-text-main, #0A4F78)';
                }
            }

            // Sync with Live Preview if active
            updateLivePreviewData();
        }

        function updateReviewSummary() {
            const sku = document.querySelector('input[name="sku"]')?.value || 'N/A';
            const nameAr = document.querySelector('input[name="name_ar"]')?.value || document.querySelector('input[name="name_en"]')?.value || 'N/A';
            const price = parseFloat(document.querySelector('input[name="price"]')?.value) || 0;
            const stockOnline = parseInt(document.querySelector('input[name="stock_online"]')?.value) || 0;

            const rSKU = document.getElementById('reviewSKU');
            const rName = document.getElementById('reviewNameAR');
            const rPrice = document.getElementById('reviewPrice');
            const rStock = document.getElementById('reviewStock');

            if (rSKU) rSKU.innerText = sku;
            if (rName) rName.innerText = nameAr;
            if (rPrice) rPrice.innerText = window.BLUEZONE_CURRENCY ? window.BLUEZONE_CURRENCY.format(price) : '$' + price.toFixed(2);
            if (rStock) rStock.innerText = stockOnline + ' Units';
        }

        // Dynamic Active Compounds Repeater
        let ingredientCount = 0;
        function addIngredientRow(nameEn = '', nameAr = '', dose = '', shouldFocus = false) {
            const tbody = document.getElementById('ingredientsContainer');
            if (!tbody) return;
            const tr = document.createElement('tr');
            tr.style.borderBottom = '1px solid var(--color-border)';
            tr.id = `ingredient-row-${ingredientCount}`;
            tr.innerHTML = `
                <td style="padding: 0.5rem 0.75rem;">
                    <input type="text" name="ingredients[${ingredientCount}][name_en]" value="${escapeHtml(nameEn)}" class="form-input" placeholder="e.g. Beta-NMN (99.8%)" style="font-size: 0.85rem; padding: 0.4rem 0.6rem; width: 100%;">
                </td>
                <td style="padding: 0.5rem 0.75rem;">
                    <input type="text" name="ingredients[${ingredientCount}][name_ar]" value="${escapeHtml(nameAr)}" class="form-input" placeholder="مثال: بيتا-NMN فائق النقاء" style="font-size: 0.85rem; padding: 0.4rem 0.6rem; width: 100%;">
                </td>
                <td style="padding: 0.5rem 0.75rem;">
                    <input type="text" name="ingredients[${ingredientCount}][dose]" value="${escapeHtml(dose)}" class="form-input" placeholder="e.g. 500 mg" style="font-size: 0.85rem; padding: 0.4rem 0.6rem; width: 100%;">
                </td>
                <td style="padding: 0.5rem 0.75rem; text-align: center;">
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeIngredientRow(${ingredientCount})" style="padding: 0.35rem 0.6rem; font-size: 0.75rem;" title="{{ __('admin.products.fields.remove_ingredient') }}">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
            ingredientCount++;
            if (shouldFocus) {
                tr.querySelector('input[type="text"]')?.focus();
                tbody.dispatchEvent(new Event('input', { bubbles: true }));
                if (typeof scheduleLivePreviewSync === 'function') scheduleLivePreviewSync();
            }
        }

        function removeIngredientRow(id) {
            const tbody = document.getElementById('ingredientsContainer');
            const row = document.getElementById(`ingredient-row-${id}`);
            if (row) row.remove();
            if (tbody) tbody.dispatchEvent(new Event('input', { bubbles: true }));
            if (typeof scheduleLivePreviewSync === 'function') scheduleLivePreviewSync();
        }

        function escapeHtml(text) {
            if (!text) return '';
            return String(text).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#039;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        // Live Interactive Product Preview Modal
        let activePrevLang = '{{ app()->getLocale() }}';
        let activePrevViewport = 'desktop';

        function openLiveProductPreview() {
            updateLivePreviewData();
            document.getElementById('liveProductPreviewModal').style.display = 'flex';
        }

        function closeLiveProductPreview() {
            document.getElementById('liveProductPreviewModal').style.display = 'none';
        }

        function switchPreviewLang(lang) {
            activePrevLang = lang;
            const btnEn = document.getElementById('prevLangEnBtn');
            const btnAr = document.getElementById('prevLangArBtn');
            if (lang === 'ar') {
                btnAr.className = 'btn btn-xs btn-primary';
                btnEn.className = 'btn btn-xs btn-ghost';
            } else {
                btnEn.className = 'btn btn-xs btn-primary';
                btnAr.className = 'btn btn-xs btn-ghost';
            }
            updateLivePreviewData();
        }

        function switchPreviewViewport(mode) {
            activePrevViewport = mode;
            const btnD = document.getElementById('prevViewDesktopBtn');
            const btnM = document.getElementById('prevViewMobileBtn');
            if (btnD && btnM) {
                if (mode === 'mobile') {
                    btnM.className = 'btn btn-xs btn-primary';
                    btnD.className = 'btn btn-xs btn-ghost';
                } else {
                    btnD.className = 'btn btn-xs btn-primary';
                    btnM.className = 'btn btn-xs btn-ghost';
                }
            }
            updateLivePreviewData();
        }

        function updateLivePreviewData() {
            const isAr = activePrevLang === 'ar';
            const nameEn = document.querySelector('input[name="name_en"]')?.value || 'BLUE FORMULATION';
            const nameAr = document.querySelector('input[name="name_ar"]')?.value || nameEn;
            const sku = document.querySelector('input[name="sku"]')?.value || 'BZ-SKU-001';
            const taglineEn = document.querySelector('input[name="tagline_en"]')?.value || 'Clinical Longevity Support';
            const taglineAr = document.querySelector('input[name="tagline_ar"]')?.value || taglineEn;
            const descEn = document.querySelector('textarea[name="short_description_en"]')?.value || document.querySelector('textarea[name="description_en"]')?.value || 'Bioceutical formulation engineered for optimal longevity and cellular energy.';
            const descAr = document.querySelector('textarea[name="short_description_ar"]')?.value || document.querySelector('textarea[name="description_ar"]')?.value || descEn;
            const regularPrice = parseFloat(document.querySelector('input[name="price"]')?.value) || 68.00;
            const salePriceVal = parseFloat(document.querySelector('input[name="sale_price"]')?.value);
            const price = (!isNaN(salePriceVal) && salePriceVal > 0 && salePriceVal < regularPrice) ? salePriceVal : regularPrice;
            const stockOnline = parseInt(document.querySelector('input[name="stock_online"]')?.value) || 50;

            const title = isAr ? nameAr : nameEn;
            const tagline = isAr ? taglineAr : taglineEn;
            const desc = isAr ? descAr : descEn;

            const formatC = (val) => (window.BLUEZONE_CURRENCY ? window.BLUEZONE_CURRENCY.format(val) : ('$' + Number(val).toFixed(2)));

            // Update Card Elements
            document.getElementById('prevCardTitle').innerText = title;
            document.getElementById('prevCardSku').innerText = sku;
            document.getElementById('prevCardPrice').innerText = formatC(price);
            document.getElementById('prevCardStock').innerText = stockOnline + (isAr ? ' وحدة' : ' units');

            // Update Dossier Elements
            document.getElementById('prevDossierTitle').innerText = title;
            document.getElementById('prevDossierTagline').innerText = tagline;
            document.getElementById('prevDossierPrice').innerHTML = formatC(price) + ' <span class="text-xs text-muted" style="font-weight: normal;">' + (isAr ? '(شامل ' + {{ \App\Services\TaxService::formatRate() }} + '% ضريبة)' : '(incl. ' + {{ \App\Services\TaxService::formatRate() }} + '% VAT)') + '</span>';
            document.getElementById('prevDossierDesc').innerText = desc;

            // Existing image URL
            const existingImg = @json($product['image'] ?? 'assets/products/blue-mind.jpg');
            if (existingImg) {
                const fullUrl = existingImg.startsWith('http') ? existingImg : ('/' + existingImg.replace(/^\//, ''));
                document.getElementById('prevCardImg').src = fullUrl;
                document.getElementById('prevDossierImg').src = fullUrl;
            }

            // Live Storefront Sections Preview (Step 6 Studio Changes)
            const liveSecBox = document.getElementById('prevLiveSectionsContainer');
            if (liveSecBox && typeof window.bzRenderFullStorefrontPreviewHtml === 'function') {
                liveSecBox.setAttribute('dir', isAr ? 'rtl' : 'ltr');
                liveSecBox.style.maxWidth = activePrevViewport === 'mobile' ? '400px' : '100%';
                liveSecBox.style.margin = activePrevViewport === 'mobile' ? '0 auto' : '0';
                liveSecBox.innerHTML = window.bzRenderFullStorefrontPreviewHtml(activePrevLang, activePrevViewport);
            }
        }

        // Stock Intake Modal Functions
        window.openProductStockInModal = function(preselectedLoc = 'online') {
            const modal = document.getElementById('productStockInModal');
            if (modal) {
                if (preselectedLoc) {
                    const locSelect = document.getElementById('stockInLocation');
                    if (locSelect) locSelect.value = preselectedLoc;
                }
                modal.style.display = 'flex';
            }
        };

        window.closeProductStockInModal = function() {
            const modal = document.getElementById('productStockInModal');
            if (modal) modal.style.display = 'none';
            const form = document.getElementById('productStockInForm');
            if (form) form.reset();
            const alertBox = document.getElementById('stockInAlertMsg');
            if (alertBox) {
                alertBox.style.display = 'none';
                alertBox.innerText = '';
            }
        };

        window.setStockInQty = function(qty) {
            const input = document.getElementById('stockInQuantity');
            if (input) {
                input.value = qty;
            }
        };

        window.submitProductStockIn = async function(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitStockIn');
            const spinner = document.getElementById('stockInSpinner');
            const alertBox = document.getElementById('stockInAlertMsg');
            
            const productId = document.getElementById('stockInProductId').value;
            const locationId = document.getElementById('stockInLocation').value;
            const movementType = document.getElementById('stockInType').value;
            const quantity = parseInt(document.getElementById('stockInQuantity').value);
            const referenceNumber = document.getElementById('stockInReference').value;
            const batchNumber = document.getElementById('stockInBatchNumber')?.value || '';
            const expiryDate = document.getElementById('stockInExpiryDate')?.value || '';
            const reason = document.getElementById('stockInReason').value;

            if (!quantity || quantity <= 0) {
                alert('{{ app()->getLocale() === 'ar' ? 'يرجى إدخال كمية صحيحة أكبر من الصفر' : 'Please enter a valid quantity greater than zero' }}');
                return;
            }

            if (!reason.trim()) {
                alert('{{ app()->getLocale() === 'ar' ? 'يرجى توضيح سبب الحركة أو البيان لضمان تدقيق السجل' : 'Please provide a reason or note for this movement' }}');
                return;
            }

            btn.disabled = true;
            if (spinner) spinner.style.display = 'inline-block';
            if (alertBox) alertBox.style.display = 'none';

            try {
                const response = await fetch('{{ route('admin.inventory.adjustments.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        location_id: locationId,
                        movement_type: movementType,
                        quantity: quantity,
                        reference_number: referenceNumber,
                        batch_number: batchNumber || null,
                        expiry_date: expiryDate || null,
                        reason: reason
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    if (data.stock_online !== undefined) {
                        const elOnline = document.getElementById('liveStockOnlineDisplay');
                        if (elOnline) elOnline.innerText = data.stock_online;
                        const hiddenOnline = document.getElementById('stock_online');
                        if (hiddenOnline) hiddenOnline.value = data.stock_online;
                    }
                    if (data.stock_central !== undefined) {
                        const elCentral = document.getElementById('liveStockCentralDisplay');
                        if (elCentral) elCentral.innerText = data.stock_central;
                    }
                    if (data.total_stock !== undefined) {
                        const elTotal = document.getElementById('liveStockTotalDisplay');
                        if (elTotal) elTotal.innerText = data.total_stock;
                        
                        const cost = parseFloat(document.getElementById('cost_price')?.value) || 0;
                        const elValuation = document.getElementById('liveStockValuationDisplay');
                        if (elValuation && cost > 0) {
                            const totalVal = data.total_stock * cost;
                            const formatC = (val) => (window.BLUEZONE_CURRENCY ? window.BLUEZONE_CURRENCY.format(val) : ('$' + Number(val).toFixed(2)));
                            elValuation.innerText = formatC(totalVal);
                        }
                    }

                    if (typeof updateReviewSummary === 'function') updateReviewSummary();
                    if (typeof updateLivePreviewData === 'function') updateLivePreviewData();

                    closeProductStockInModal();
                    showStockInToast(data.message || '{{ app()->getLocale() === 'ar' ? 'تم تسجيل حركة المخزون بنجاح!' : 'Inventory movement recorded successfully!' }}');
                } else {
                    if (alertBox) {
                        alertBox.innerText = data.message || '{{ app()->getLocale() === 'ar' ? 'حدث خطأ أثناء تسجيل الحركة' : 'Error recording inventory adjustment' }}';
                        alertBox.style.display = 'block';
                    } else {
                        alert(data.message || 'Error recording inventory adjustment');
                    }
                }
            } catch (err) {
                console.error('Stock adjustment error:', err);
                if (alertBox) {
                    alertBox.innerText = err.message || 'Network error occurred';
                    alertBox.style.display = 'block';
                }
            } finally {
                btn.disabled = false;
                if (spinner) spinner.style.display = 'none';
            }
        };

        function showStockInToast(msg) {
            const toast = document.createElement('div');
            toast.style.position = 'fixed';
            toast.style.bottom = '2rem';
            toast.style.left = '50%';
            toast.style.transform = 'translateX(-50%)';
            toast.style.background = 'var(--color-primary, #0A1128)';
            toast.style.color = '#fff';
            toast.style.padding = '0.85rem 1.75rem';
            toast.style.borderRadius = '30px';
            toast.style.boxShadow = '0 12px 35px rgba(0,0,0,0.25)';
            toast.style.zIndex = '99999';
            toast.style.display = 'flex';
            toast.style.alignItems = 'center';
            toast.style.gap = '0.65rem';
            toast.style.fontWeight = '700';
            toast.style.fontSize = '0.92rem';
            toast.innerHTML = `<i class="fa-solid fa-circle-check" style="color: #10b981; font-size: 1.1rem;"></i> <span>${msg}</span>`;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(-50%) translateY(15px)';
                setTimeout(() => toast.remove(), 500);
            }, 3500);
        }

        // Media Studio Image Handlers
        function previewPrimaryProductImage(input) {
            const file = input.files && input.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                const dataUrl = e.target.result;
                const heroImg = document.getElementById('primaryHeroLiveImg');
                const cardImg = document.getElementById('prevCardImg');
                const dossierImg = document.getElementById('prevDossierImg');
                const detailsBox = document.getElementById('primaryFileDetails');
                const nameLabel = document.getElementById('primaryFileName');

                if (heroImg) heroImg.src = dataUrl;
                if (cardImg) cardImg.src = dataUrl;
                if (dossierImg) dossierImg.src = dataUrl;
                if (detailsBox) detailsBox.classList.remove('hidden');
                if (nameLabel) nameLabel.textContent = `${file.name} (${(file.size / (1024 * 1024)).toFixed(2)} MB)`;
            };
            reader.readAsDataURL(file);
        }

        function handlePrimaryDrop(e) {
            e.preventDefault();
            const zone = e.currentTarget;
            if (zone) zone.classList.remove('border-sky-500');
            const files = e.dataTransfer.files;
            if (files && files.length > 0) {
                const input = document.getElementById('primary_image_file');
                if (input) {
                    input.files = files;
                    previewPrimaryProductImage(input);
                }
            }
        }

        function syncPrimaryFromTextInput(url) {
            url = (url || '').trim();
            if (!url) return;
            const heroImg = document.getElementById('primaryHeroLiveImg');
            const cardImg = document.getElementById('prevCardImg');
            const dossierImg = document.getElementById('prevDossierImg');
            if (heroImg) heroImg.src = url;
            if (cardImg) cardImg.src = url;
            if (dossierImg) dossierImg.src = url;
        }

        function markGalleryImageForRemoval(url, cardId, idx) {
            const container = document.getElementById('removedGalleryInputsContainer');
            const card = document.getElementById(cardId);
            const actions = document.getElementById(`card-actions-${idx}`);
            if (!container || !card) return;

            let existingInput = container.querySelector(`input[value="${CSS.escape(url)}"]`);
            if (!existingInput) {
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'removed_gallery_images[]';
                hiddenInput.value = url;
                hiddenInput.dataset.cardId = cardId;
                container.appendChild(hiddenInput);

                card.style.opacity = '0.35';
                card.style.filter = 'grayscale(100%)';
                card.style.borderColor = '#ef4444';

                if (actions) {
                    actions.innerHTML = `
                        <button type="button" 
                                onclick="event.stopPropagation(); unmarkGalleryImageRemoval('${url}', '${cardId}', ${idx})" 
                                class="w-6 h-6 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white flex items-center justify-center text-[10px] shadow cursor-pointer" 
                                title="{{ app()->getLocale() === 'ar' ? 'تراجع عن الحذف' : 'Undo deletion' }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </button>
                        <button type="button" 
                                onclick="event.stopPropagation(); deleteGalleryImageImmediately('${url}', '${cardId}')" 
                                class="w-6 h-6 rounded-lg bg-rose-700 hover:bg-rose-800 text-white flex items-center justify-center text-[10px] shadow cursor-pointer" 
                                title="{{ app()->getLocale() === 'ar' ? 'حذف فوري نهائي الآن من القرص' : 'Delete permanently now from disk' }}">
                            <i class="fa-solid fa-trash-arrow-up"></i>
                        </button>
                    `;
                }
            }
        }

        function unmarkGalleryImageRemoval(url, cardId, idx) {
            const container = document.getElementById('removedGalleryInputsContainer');
            const card = document.getElementById(cardId);
            const actions = document.getElementById(`card-actions-${idx}`);
            if (container) {
                const input = container.querySelector(`input[value="${CSS.escape(url)}"]`);
                if (input) input.remove();
            }
            if (card) {
                card.style.opacity = '1';
                card.style.filter = 'none';
                card.style.borderColor = '';
                if (actions) {
                    actions.innerHTML = `
                        <button type="button" 
                                onclick="event.stopPropagation(); markGalleryImageForRemoval('${url}', '${cardId}', ${idx})" 
                                class="w-7 h-7 rounded-lg bg-rose-600/90 hover:bg-rose-700 text-white flex items-center justify-center text-xs shadow-md transition-transform hover:scale-110 cursor-pointer"
                                title="{{ app()->getLocale() === 'ar' ? 'حذف من المعرض' : 'Delete from gallery' }}"
                                id="btn-remove-${idx}">
                            <i class="fa-solid fa-trash-can text-[11px]"></i>
                        </button>
                    `;
                }
            }
        }

        async function deleteGalleryImageImmediately(url, cardId) {
            const isAr = {{ app()->getLocale() === 'ar' ? 'true' : 'false' }};
            if (!confirm(isAr ? 'هل أنت متأكد من رغبتك في حذف هذه الصورة نهائياً من المعرض وقرص التخزين؟' : 'Are you sure you want to permanently delete this photo from gallery and storage?')) {
                return;
            }

            const card = document.getElementById(cardId);
            const prodId = {{ (int) $product['id'] }};

            try {
                const response = await fetch(`/admin/products/${prodId}/delete-gallery-image`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ image_url: url }),
                });

                const data = await response.json();
                if (data.success) {
                    if (card) {
                        card.style.transition = 'all 0.35s ease';
                        card.style.transform = 'scale(0.8)';
                        card.style.opacity = '0';
                        setTimeout(() => card.remove(), 350);
                    }
                    const countBadge = document.getElementById('galleryCountBadge');
                    if (countBadge && data.count !== undefined) {
                        countBadge.textContent = `${data.count} ${isAr ? 'صور مسجلة' : 'Saved Photos'}`;
                    }
                    if (typeof bzSavedGalleryList !== 'undefined') {
                        bzSavedGalleryList = bzSavedGalleryList.filter(u => u !== url);
                    }
                    if (typeof showFloatingToast === 'function') {
                        showFloatingToast(
                            isAr ? 'تم حذف الصورة نهائياً' : 'Photo Deleted',
                            data.message || (isAr ? 'تم حذف الصورة من المعرض وقرص التخزين.' : 'Image deleted.')
                        );
                    }
                } else {
                    alert(data.message || 'Error deleting gallery image.');
                }
            } catch (err) {
                console.error(err);
                alert('Network error while deleting image.');
            }
        }

        let bzSavedGalleryList = @json($savedGallery);

        window.openSavedGalleryImage = function(url) {
            if (typeof window.openImageStudio === 'function') {
                window.openImageStudio(url, bzSavedGalleryList);
            }
        };
        var openSavedGalleryImage = window.openSavedGalleryImage;

        window.openHeroImageInStudio = function() {
            const heroImg = document.getElementById('primaryHeroLiveImg');
            const heroUrl = heroImg ? heroImg.src : '';
            if (heroUrl && typeof window.openImageStudio === 'function') {
                window.openImageStudio(heroUrl, [heroUrl]);
            }
        };
        var openHeroImageInStudio = window.openHeroImageInStudio;

        let bzEditGalleryDT = new DataTransfer();
        let bzEditGalleryDataUrls = [];

        function previewNewGalleryFiles(input) {
            if (input && input.files) {
                Array.from(input.files).forEach(file => {
                    const exists = Array.from(bzEditGalleryDT.files).some(f => f.name === file.name && f.size === file.size);
                    if (!exists) {
                        bzEditGalleryDT.items.add(file);
                    }
                });
            }
            syncEditGalleryUI();
        }

        function handleGalleryDrop(e) {
            e.preventDefault();
            const zone = e.currentTarget;
            if (zone) zone.classList.remove('border-purple-500');
            const files = e.dataTransfer.files;
            if (files && files.length > 0) {
                Array.from(files).forEach(file => {
                    const exists = Array.from(bzEditGalleryDT.files).some(f => f.name === file.name && f.size === file.size);
                    if (!exists) {
                        bzEditGalleryDT.items.add(file);
                    }
                });
                syncEditGalleryUI();
            }
        }

        function removeIndividualGalleryFile(fileIdx) {
            const nextDT = new DataTransfer();
            const files = bzEditGalleryDT.files;
            for (let i = 0; i < files.length; i++) {
                if (i !== fileIdx) {
                    nextDT.items.add(files[i]);
                }
            }
            bzEditGalleryDT = nextDT;
            syncEditGalleryUI();
        }

        function clearNewGalleryFiles() {
            bzEditGalleryDT = new DataTransfer();
            syncEditGalleryUI();
        }

        function syncEditGalleryUI() {
            const input = document.getElementById('gallery_files_input');
            if (input) input.files = bzEditGalleryDT.files;

            const files = bzEditGalleryDT.files;
            const previewSection = document.getElementById('newGalleryPreviewSection');
            const grid = document.getElementById('newGalleryPreviewsGrid');
            const countText = document.getElementById('newGalleryCountText');

            if (!files || files.length === 0) {
                if (previewSection) previewSection.classList.add('hidden');
                if (grid) grid.innerHTML = '';
                bzEditGalleryDataUrls = [];
                return;
            }

            if (previewSection) previewSection.classList.remove('hidden');
            if (countText) {
                const isAr = "{{ app()->getLocale() }}" === 'ar';
                countText.innerText = isAr 
                    ? `${files.length} صور جديدة محددة وجاهزة للرفع` 
                    : `${files.length} new photos ready to upload`;
            }

            if (grid) {
                grid.innerHTML = '';
                bzEditGalleryDataUrls = [];

                Array.from(files).forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const dataUrl = e.target.result;
                        bzEditGalleryDataUrls[index] = dataUrl;

                        const col = document.createElement('div');
                        col.className = 'relative group rounded-xl overflow-hidden border border-purple-500/30 bg-white dark:bg-slate-900 shadow-sm aspect-square cursor-pointer transition-transform hover:scale-[1.02]';
                        col.innerHTML = `
                            <img src="${dataUrl}" class="w-full h-full object-cover rounded-xl" alt="${file.name}">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent flex flex-col justify-end p-2 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
                                <span class="text-[10px] text-white font-mono truncate">${file.name}</span>
                                <span class="text-[9px] text-purple-300">${(file.size / 1024).toFixed(0)} KB</span>
                            </div>
                            <!-- 1-Click Remove (X) Button -->
                            <button type="button" 
                                    onclick="event.stopPropagation(); removeIndividualGalleryFile(${index})" 
                                    class="absolute top-1.5 end-1.5 w-6 h-6 rounded-lg bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-[10px] shadow transition-transform hover:scale-110 cursor-pointer"
                                    title="{{ app()->getLocale() === 'ar' ? 'إلغاء هذه الصورة' : 'Remove this photo' }}">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                            <!-- Index Badge -->
                            <span class="absolute bottom-1.5 start-1.5 px-1.5 py-0.5 rounded bg-black/60 text-white font-mono text-[9px]">
                                #${index + 1}
                            </span>
                        `;
                        const img = col.querySelector('img');
                        if (img) {
                            img.addEventListener('click', () => {
                                if (typeof window.openImageStudio === 'function') {
                                    window.openImageStudio(dataUrl, bzEditGalleryDataUrls);
                                }
                            });
                        }
                        grid.appendChild(col);
                    };
                    reader.readAsDataURL(file);
                });
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            ['cost_price', 'price', 'sale_price', 'inputCostPrice', 'inputRetailPrice', 'inputSalePrice'].forEach(name => {
                const el = document.getElementById(name) || document.querySelector(`input[name="${name}"]`);
                if (el) {
                    el.addEventListener('input', recalculateTaxAndMargin);
                    el.addEventListener('change', recalculateTaxAndMargin);
                    el.addEventListener('keyup', recalculateTaxAndMargin);
                    el.addEventListener('paste', () => setTimeout(recalculateTaxAndMargin, 50));
                }
            });

            recalculateTaxAndMargin();
            syncDiscountRateFromSalePrice();

            const initialIngredients = @json(old('ingredients', $product['ingredients'] ?? []));
            if (Array.isArray(initialIngredients) && initialIngredients.length > 0) {
                initialIngredients.forEach(item => {
                    if (item) {
                        addIngredientRow(item.name_en || '', item.name_ar || '', item.dose || '');
                    }
                });
            } else {
                addIngredientRow('', '', '');
                addIngredientRow('', '', '');
            }
            const ingTbody = document.getElementById('ingredientsContainer');
            if (ingTbody) ingTbody.dataset.bzHydrated = '1';
            if (typeof scheduleLivePreviewSync === 'function') scheduleLivePreviewSync();

            // Sync Primary Image Input Preview
            const primaryInput = document.getElementById('primary_image_file') || document.querySelector('input[name="primary_image"]');
            if (primaryInput) {
                primaryInput.addEventListener('change', function(e) {
                    previewPrimaryProductImage(e.target);
                });
            }
        });
    </script>

    <!-- Stock In / Quick Adjustment Modal -->
    <div id="productStockInModal" class="pos-modal-backdrop" style="display: none; z-index: 10000; position: fixed; inset: 0; background: rgba(10, 17, 40, 0.7); backdrop-filter: blur(5px); align-items: center; justify-content: center; padding: 1rem;">
        <div class="card" style="max-width: 560px; width: 95%; max-height: 90vh; overflow-y: auto; padding: 1.75rem; border-radius: var(--radius-lg); background: var(--color-bg-surface); box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border: 1px solid var(--color-border);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
                <div style="display: flex; align-items: center; gap: 0.6rem;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(16, 185, 129, 0.1); display: flex; align-items: center; justify-content: center; color: var(--color-success);">
                        <i class="fa-solid fa-boxes-stacked" style="font-size: 1.1rem;"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800;">
                            {{ app()->getLocale() === 'ar' ? 'إدخال وتوريد كميات مخزنية' : 'Quick Stock Intake & Adjustment' }}
                        </h3>
                        <p class="text-xs text-muted" style="margin: 0;">
                            {{ $product['name_' . app()->getLocale()] ?? $product['name_en'] }} (SKU: {{ $product['sku'] }})
                        </p>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-ghost" onclick="closeProductStockInModal()" style="font-size: 1.1rem;">✕</button>
            </div>

            <div id="stockInAlertMsg" class="alert alert-danger" style="display: none; margin-bottom: 1rem; padding: 0.6rem 0.9rem; font-size: 0.85rem; border-radius: var(--radius-md); background: #fee2e2; color: #991b1b; border: 1px solid #f87171;"></div>

            <form id="productStockInForm" onsubmit="submitProductStockIn(event)" style="display: flex; flex-direction: column; gap: 1.1rem;">
                <input type="hidden" id="stockInProductId" value="{{ $product['id'] }}">

                <!-- Destination Location -->
                <div>
                    <label class="font-bold text-xs" style="display: block; margin-bottom: 0.35rem;">
                        <i class="fa-solid fa-warehouse text-primary" style="margin-inline-end: 0.3rem;"></i>
                        {{ app()->getLocale() === 'ar' ? 'المستودع / الوجهة المستهدفة *' : 'Target Hub / Location *' }}
                    </label>
                    <select id="stockInLocation" class="form-control" style="width: 100%; font-size: 0.9rem; padding: 0.55rem 0.75rem;" required>
                        <option value="online">{{ app()->getLocale() === 'ar' ? 'مستودع المتجر الإلكتروني (Online Hub)' : 'E-Commerce Online Hub' }}</option>
                        <option value="offline">{{ app()->getLocale() === 'ar' ? 'مستودع المعرض ونقطة البيع (POS Warehouse)' : 'POS Warehouse' }}</option>
                        <option value="central_wh">{{ app()->getLocale() === 'ar' ? 'المستودع المركزي الرئيسي (Central Warehouse Buffer)' : 'Central Warehouse Buffer' }}</option>
                    </select>
                </div>

                <!-- Movement Type -->
                <div>
                    <label class="font-bold text-xs" style="display: block; margin-bottom: 0.35rem;">
                        <i class="fa-solid fa-tag text-primary" style="margin-inline-end: 0.3rem;"></i>
                        {{ app()->getLocale() === 'ar' ? 'نوع الحركة المحاسبية *' : 'Movement Ledger Type *' }}
                    </label>
                    <select id="stockInType" class="form-control" style="width: 100%; font-size: 0.9rem; padding: 0.55rem 0.75rem;" required>
                        <option value="Stock In" selected>{{ app()->getLocale() === 'ar' ? 'إدخال مخزون جديد / توريد (Stock In)' : 'Stock In / Direct Intake (+)' }}</option>
                        <option value="Return">{{ app()->getLocale() === 'ar' ? 'مرتجع عميل (Customer Return)' : 'Customer Return (+)' }}</option>
                        <option value="Manual Adjustment">{{ app()->getLocale() === 'ar' ? 'تسوية جردية دورية (Manual Adjustment)' : 'Manual Adjustment (+)' }}</option>
                        <option value="Damaged">{{ app()->getLocale() === 'ar' ? 'إهلاك بضاعة تالفة (Damaged Write-off)' : 'Damaged Write-off (-)' }}</option>
                        <option value="Expired">{{ app()->getLocale() === 'ar' ? 'بضاعة منتهية الصلاحية (Expired Write-off)' : 'Expired Write-off (-)' }}</option>
                    </select>
                </div>

                <!-- Quantity with Quick Pills -->
                <div>
                    <label class="font-bold text-xs" style="display: block; margin-bottom: 0.35rem;">
                        <i class="fa-solid fa-cubes text-primary" style="margin-inline-end: 0.3rem;"></i>
                        {{ app()->getLocale() === 'ar' ? 'الكمية المراد إدخالها (بالوحدات) *' : 'Quantity to Add/Adjust (Units) *' }}
                    </label>
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <input type="number" id="stockInQuantity" class="form-control font-black" style="font-size: 1.15rem; width: 140px; text-align: center;" min="1" step="1" value="50" required>
                        <!-- Quick Add Buttons -->
                        <div style="display: flex; gap: 0.3rem; flex-wrap: wrap;">
                            <button type="button" class="btn btn-xs btn-ghost" onclick="setStockInQty(10)" style="border: 1px solid var(--color-border); font-weight: 700;">+10</button>
                            <button type="button" class="btn btn-xs btn-ghost" onclick="setStockInQty(25)" style="border: 1px solid var(--color-border); font-weight: 700;">+25</button>
                            <button type="button" class="btn btn-xs btn-ghost" onclick="setStockInQty(50)" style="border: 1px solid var(--color-border); font-weight: 700;">+50</button>
                            <button type="button" class="btn btn-xs btn-ghost" onclick="setStockInQty(100)" style="border: 1px solid var(--color-border); font-weight: 700;">+100</button>
                            <button type="button" class="btn btn-xs btn-ghost" onclick="setStockInQty(500)" style="border: 1px solid var(--color-border); font-weight: 700;">+500</button>
                        </div>
                    </div>
                </div>

                <!-- Reference / PO Number -->
                <div>
                    <label class="font-bold text-xs" style="display: block; margin-bottom: 0.35rem;">
                        <i class="fa-solid fa-receipt text-primary" style="margin-inline-end: 0.3rem;"></i>
                        {{ app()->getLocale() === 'ar' ? 'رقم أمر الشراء / الفاتورة / المرجع (اختياري)' : 'PO / Reference # (Optional)' }}
                    </label>
                    <input type="text" id="stockInReference" class="form-control text-xs" placeholder="e.g. PO-2026-09-001" style="width: 100%;">
                </div>

                <!-- Batch & Expiry Tracking -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div>
                        <label class="font-bold text-xs" style="display: block; margin-bottom: 0.35rem;">
                            <i class="fa-solid fa-barcode text-primary" style="margin-inline-end: 0.3rem;"></i>
                            {{ app()->getLocale() === 'ar' ? 'رقم التشغيلة (تلقائي لو فارغ)' : 'Batch # (auto if blank)' }}
                        </label>
                        <input type="text" id="stockInBatchNumber" class="form-control text-xs font-mono" placeholder="LOT-FG-{{ date('Ym') }}-XXXX" style="width: 100%;">
                    </div>
                    <div>
                        <label class="font-bold text-xs" style="display: block; margin-bottom: 0.35rem;">
                            <i class="fa-solid fa-calendar-xmark text-primary" style="margin-inline-end: 0.3rem;"></i>
                            {{ app()->getLocale() === 'ar' ? 'تاريخ انتهاء الصلاحية *' : 'Expiry Date' }}
                        </label>
                        <input type="date" id="stockInExpiryDate" class="form-control text-xs font-mono" value="{{ $productModel ? \Carbon\Carbon::parse($productModel->calculateDefaultExpiryDate(now()))->format('Y-m-d') : now()->addMonths((int)($product['shelf_life_months'] ?? 24))->format('Y-m-d') }}" style="width: 100%;">
                    </div>
                </div>

                <!-- Note / Reason -->
                <div>
                    <label class="font-bold text-xs" style="display: block; margin-bottom: 0.35rem;">
                        <i class="fa-solid fa-comment-dots text-primary" style="margin-inline-end: 0.3rem;"></i>
                        {{ app()->getLocale() === 'ar' ? 'بيان وسبب الحركة (إلزامي للتدقيق المالي) *' : 'Audit Note / Reason (Mandatory for ledger) *' }}
                    </label>
                    <input type="text" id="stockInReason" class="form-control text-xs" placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: توريد دفعة تشغيلية جديدة من المصنع' : 'e.g. Received new shipment batch from laboratory' }}" value="{{ app()->getLocale() === 'ar' ? 'توريد كميات جديدة للمنتج' : 'Procured new product inventory batch' }}" required style="width: 100%;">
                </div>

                <!-- Audit Notice -->
                <div style="background: rgba(30, 58, 138, 0.05); border: 1px dashed var(--color-primary); padding: 0.75rem 1rem; border-radius: var(--radius-md); display: flex; gap: 0.6rem; align-items: center;">
                    <i class="fa-solid fa-shield-halved text-primary" style="font-size: 1.1rem; flex-shrink: 0;"></i>
                    <p class="text-xs text-muted" style="margin: 0; line-height: 1.4;">
                        {{ app()->getLocale() === 'ar' ? 'يتم قيد هذه العملية فوراً في سجل حركات المخزون المركزي Inventory Movement Ledger باسم المستخدم وتاريخ اللحظة.' : 'This intake will immediately generate an unalterable movement entry in the central audit ledger.' }}
                    </p>
                </div>

                <!-- Modal Actions -->
                <div style="display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 0.5rem; border-top: 1px solid var(--color-border); padding-top: 1rem;">
                    <button type="button" class="btn btn-sm btn-ghost" onclick="closeProductStockInModal()">
                        {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
                    </button>
                    <button type="submit" id="btnSubmitStockIn" class="btn btn-sm btn-primary font-bold" style="padding: 0.55rem 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span id="stockInSpinner" style="display: none;"><i class="fa-solid fa-spinner fa-spin"></i></span>
                        <i class="fa-solid fa-check"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'تأكيد وإيداع المخزون' : 'Confirm & Post Intake' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Live Product Interactive Preview Modal -->
    <div id="liveProductPreviewModal" class="pos-modal-backdrop" style="display: none; z-index: 10000; position: fixed; inset: 0; background: rgba(3, 24, 39, 0.78); backdrop-filter: blur(6px); align-items: center; justify-content: center; padding: 1rem;">
        <div class="card" style="max-width: 960px; width: 95%; max-height: 92vh; overflow-y: auto; padding: 1.5rem; border-radius: var(--radius-lg); background: var(--color-bg-surface); color: var(--color-text-primary); box-shadow: 0 25px 50px -12px rgba(0,0,0,0.45); border: 1px solid var(--color-border);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-wand-magic-sparkles text-primary" style="font-size: 1.15rem;"></i>
                    <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--color-text-primary);">
                        {{ app()->getLocale() === 'ar' ? 'معاينة حية لبطاقة وأقسام صفحة المنتج' : 'Live Product Card & Storefront Sections Preview' }}
                    </h3>
                </div>
                <!-- Viewport & EN / AR Toggles -->
                <div style="display: flex; gap: 0.45rem; align-items: center; flex-wrap: wrap;">
                    <div style="display: flex; background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: 20px; padding: 2px;">
                        <button type="button" class="btn btn-xs btn-primary" id="prevViewDesktopBtn" onclick="switchPreviewViewport('desktop')" style="border-radius: 18px; font-weight: bold; padding: 0.2rem 0.6rem;">
                            <i class="fa-solid fa-display"></i> Desktop
                        </button>
                        <button type="button" class="btn btn-xs btn-ghost" id="prevViewMobileBtn" onclick="switchPreviewViewport('mobile')" style="border-radius: 18px; font-weight: bold; padding: 0.2rem 0.6rem;">
                            <i class="fa-solid fa-mobile-screen"></i> Mobile
                        </button>
                    </div>
                    <div style="display: flex; background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: 20px; padding: 2px;">
                        <button type="button" class="btn btn-xs {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-ghost' }}" id="prevLangEnBtn" onclick="switchPreviewLang('en')" style="border-radius: 18px; font-weight: bold; padding: 0.2rem 0.6rem;">EN</button>
                        <button type="button" class="btn btn-xs {{ app()->getLocale() === 'ar' ? 'btn-primary' : 'btn-ghost' }}" id="prevLangArBtn" onclick="switchPreviewLang('ar')" style="border-radius: 18px; font-weight: bold; padding: 0.2rem 0.6rem;">العربية</button>
                    </div>
                    @if(!empty($product['slug']))
                        <a href="{{ route('customer.product.show', $product['slug']) }}" target="_blank" class="btn btn-xs btn-outline" style="border-radius: 18px; font-weight: bold;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> {{ app()->getLocale() === 'ar' ? 'الصفحة المنشورة' : 'Public Page' }}
                        </a>
                    @endif
                    <button type="button" class="btn btn-sm btn-ghost" onclick="closeLiveProductPreview()">✕</button>
                </div>
            </div>

            <!-- Preview Card (Warehouse & E-commerce dual view) -->
            <div style="display: flex; flex-direction: column; gap: 1.25rem;" id="livePreviewContainer">
                
                <!-- Warehouse POS Card Preview -->
                <div style="background: var(--color-bg-subtle); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                    <div class="text-xs font-bold text-muted" style="margin-bottom: 0.75rem; text-transform: uppercase;">
                        {{ app()->getLocale() === 'ar' ? 'مظهر المنتج في شاشة الكاشير ونقطة البيع (POS Card):' : 'Warehouse POS Counter Card Appearance:' }}
                    </div>

                    <div class="card" style="max-width: 220px; margin: 0 auto; padding: 1rem; text-align: center; border-radius: var(--radius-lg); border: 2px solid var(--color-primary); box-shadow: 0 10px 25px rgba(10,17,40,0.08); background: var(--color-bg-card);">
                        <div style="width: 80px; height: 80px; margin: 0 auto 0.5rem auto;">
                            <img id="prevCardImg" src="{{ asset($product['image'] ?? 'assets/products/blue-mind.jpg') }}" alt="Preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: var(--radius-md); background: var(--color-bg-subtle);" onerror="this.onerror=null; this.src='{{ asset('image.jpg') }}';">
                        </div>
                        <div class="font-bold text-xs" id="prevCardTitle" style="margin-bottom: 0.25rem; height: 32px; overflow: hidden; color: var(--color-text-primary);">
                            {{ $product['name_' . app()->getLocale()] ?? $product['name_en'] }}
                        </div>
                        <div class="text-xs text-muted" id="prevCardSku" style="font-family: monospace; font-size: 0.7rem; margin-bottom: 0.4rem;">
                            {{ $product['sku'] ?? 'BZ-SKU' }}
                        </div>
                        <div class="font-black text-sm text-primary" id="prevCardPrice" style="font-weight: 800; border-top: 1px solid var(--color-border); padding-top: 0.4rem;">
                            @currency($product['price'] ?? 68)
                        </div>
                        <div class="text-xs text-muted" style="margin-top: 0.25rem; font-size: 0.68rem;">
                            {{ app()->getLocale() === 'ar' ? 'رصيد المتجر: ' : 'Store Stock: ' }} <strong id="prevCardStock" style="color: var(--color-success);">{{ $product['stock_online'] ?? 50 }} units</strong>
                        </div>
                    </div>
                </div>

                <!-- Storefront Product Dossier Preview -->
                <div style="background: var(--color-bg-card); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                    <div class="text-xs font-bold text-muted" style="margin-bottom: 0.75rem; text-transform: uppercase;">
                        {{ app()->getLocale() === 'ar' ? 'مظهر تفاصيل المنتج في المتجر والكتالوج (Storefront Dossier):' : 'Storefront Clinical Details Appearance:' }}
                    </div>

                    <div style="display: grid; grid-template-columns: 110px 1fr; gap: 1rem; align-items: start;">
                        <img id="prevDossierImg" src="{{ asset($product['image'] ?? 'assets/products/blue-mind.jpg') }}" alt="Preview" style="width: 110px; height: 110px; object-fit: cover; border-radius: var(--radius-md); border: 1px solid var(--color-border);" onerror="this.onerror=null; this.src='{{ asset('image.jpg') }}';">
                        <div>
                            <div style="display: flex; gap: 0.35rem; margin-bottom: 0.35rem; flex-wrap: wrap;" id="prevBadges">
                                <span class="badge badge-accent" id="prevCategoryBadge">{{ $product['category_name_en'] ?? 'Cellular Longevity' }}</span>
                                @if(!empty($product['is_featured']))
                                    <span class="badge badge-success" id="prevFeaturedBadge">Featured</span>
                                @endif
                            </div>
                            <h4 id="prevDossierTitle" style="margin: 0 0 0.25rem 0; font-size: 1.05rem; font-weight: 800; color: var(--color-primary);">{{ $product['name_' . app()->getLocale()] ?? $product['name_en'] }}</h4>
                            <p id="prevDossierTagline" class="text-xs text-muted" style="margin: 0 0 0.4rem 0; font-style: italic;">{{ $product['tagline_' . app()->getLocale()] ?? ($product['tagline_en'] ?? '') }}</p>
                            <div class="font-black text-lg text-primary" id="prevDossierPrice">@currency($product['price'] ?? 68) <span class="text-xs text-muted" style="font-weight: normal;">(incl. {{ \App\Services\TaxService::formatRate() }}% VAT)</span></div>
                        </div>
                    </div>

                    <!-- Short Description -->
                    <div style="margin-top: 1rem; border-top: 1px dashed var(--color-border); padding-top: 0.75rem;">
                        <div class="text-xs font-bold text-muted" style="margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'الوصف السريع:' : 'Short Description:' }}</div>
                        <p id="prevDossierDesc" class="text-xs text-muted" style="margin: 0; line-height: 1.5;">{{ $product['short_description_' . app()->getLocale()] ?? ($product['short_description_en'] ?? 'Clinical bioceutical formulation engineered for optimal cellular bio-energetics...') }}</p>
                    </div>
                </div>

                <!-- Live Storefront Sections & Studio Changes Preview -->
                <div style="background: var(--color-bg-subtle); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                    <div class="text-xs font-bold text-muted" style="margin-bottom: 0.75rem; text-transform: uppercase; display: flex; align-items: center; justify-content: space-between;">
                        <span><i class="fa-solid fa-layer-group text-primary"></i> {{ app()->getLocale() === 'ar' ? 'معاينة حية لجميع أقسام صفحة المنتج والتعديلات الحالية:' : 'Live Storefront Sections & Current Studio Edits:' }}</span>
                        <span class="badge badge-success" style="font-size: 0.65rem;">{{ app()->getLocale() === 'ar' ? 'مباشر قبل الحفظ' : 'Live Unsaved Preview' }}</span>
                    </div>
                    <div id="prevLiveSectionsContainer"></div>
                </div>
            </div>

            <div style="margin-top: 1.25rem; text-align: center;">
                <button type="button" class="btn btn-sm btn-primary" onclick="closeLiveProductPreview()" style="width: 100%;">
                    {{ app()->getLocale() === 'ar' ? 'إغلاق المعاينة ومتابعة التعديل' : 'Close Preview & Continue Editing' }}
                </button>
            </div>
        </div>
    </div>

    <!-- Batch Expiry Quick-Edit Modal -->
    <div id="batchExpiryEditorModal" class="pos-modal-backdrop" style="display: none; z-index: 10010; position: fixed; inset: 0; background: rgba(10, 17, 40, 0.7); backdrop-filter: blur(5px); align-items: center; justify-content: center; padding: 1rem;">
        <div class="card" style="max-width: 440px; width: 95%; padding: 1.5rem; border-radius: var(--radius-lg); background: var(--color-surface, #fff); color: var(--color-text-main, #0f172a); border: 1px solid var(--color-border);">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem; margin-bottom: 1rem;">
                <h4 style="margin: 0; font-size: 1rem; font-weight: 800;">
                    <i class="fa-solid fa-calendar-pen text-sky-500"></i>
                    <span id="batchEditTitle">Edit Batch Expiry</span>
                </h4>
                <button type="button" class="btn btn-sm btn-ghost" onclick="document.getElementById('batchExpiryEditorModal').style.display='none'">✕</button>
            </div>
            <input type="hidden" id="editBatchId">
            <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                <div>
                    <label class="font-bold text-xs" style="display: block; margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'تاريخ التصنيع' : 'Manufacture Date' }}</label>
                    <input type="date" id="editBatchMfgDate" class="form-control text-xs font-mono" style="width: 100%;">
                </div>
                <div>
                    <label class="font-bold text-xs" style="display: block; margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'تاريخ الصلاحية *' : 'Expiry Date *' }}</label>
                    <input type="date" id="editBatchExpDate" class="form-control text-xs font-mono" style="width: 100%;" required>
                </div>
                <div>
                    <label class="font-bold text-xs" style="display: block; margin-bottom: 0.25rem;">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</label>
                    <select id="editBatchStatus" class="form-control text-xs" style="width: 100%;">
                        <option value="approved">Approved</option>
                        <option value="quarantine">Quarantine</option>
                        <option value="expired">Expired</option>
                    </select>
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 1.25rem; border-top: 1px solid var(--color-border); padding-top: 0.85rem;">
                <button type="button" class="btn btn-sm btn-ghost" onclick="document.getElementById('batchExpiryEditorModal').style.display='none'">{{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}</button>
                <button type="button" id="btnSaveBatchExpiry" onclick="submitBatchExpiryEdit()" class="btn btn-sm btn-primary font-bold">{{ app()->getLocale() === 'ar' ? 'حفظ التعديل' : 'Save Expiry' }}</button>
            </div>
        </div>
    </div>

    <script>
        window.openBatchExpiryEditor = function(b) {
            document.getElementById('editBatchId').value = b.id;
            document.getElementById('batchEditTitle').innerText = b.batch_number;
            document.getElementById('editBatchMfgDate').value = b.manufacture_date || '';
            document.getElementById('editBatchExpDate').value = b.expiry_date || '';
            document.getElementById('editBatchStatus').value = b.status || 'approved';
            document.getElementById('batchExpiryEditorModal').style.display = 'flex';
        };
        window.submitBatchExpiryEdit = async function() {
            const id = document.getElementById('editBatchId').value;
            const mfg = document.getElementById('editBatchMfgDate').value;
            const exp = document.getElementById('editBatchExpDate').value;
            const status = document.getElementById('editBatchStatus').value;
            if (!exp) return;
            const btn = document.getElementById('btnSaveBatchExpiry');
            btn.disabled = true;
            try {
                const res = await fetch('/admin/product-batches/' + id, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ manufacture_date: mfg || null, expiry_date: exp, status: status })
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    const disp = document.getElementById('batchExpDisplay_' + id);
                    if (disp) disp.innerText = json.batch.expiry_date;
                    document.getElementById('batchExpiryEditorModal').style.display = 'none';
                    if (typeof showStockInToast === 'function') showStockInToast(json.message);
                } else {
                    alert(json.message || 'Error updating batch expiry');
                }
            } finally {
                btn.disabled = false;
            }
        };
    </script>

    <!-- Product Image Specification Studio / Lightbox -->
    <x-products.image-lightbox />
</x-layouts.admin>
