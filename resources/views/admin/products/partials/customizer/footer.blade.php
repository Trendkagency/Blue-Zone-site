@php
    $fData = $footerData ?? [];
    $isAr = app()->getLocale() === 'ar';

    $taglineEn = $fData['tagline_en'] ?? '';
    $taglineAr = $fData['tagline_ar'] ?? '';

    $disclaimerEn = $fData['disclaimer_en'] ?? '';
    $disclaimerAr = $fData['disclaimer_ar'] ?? '';
    $showDisclaimer = !empty($fData['show_disclaimer']);

    $ctaEnabled = !empty($fData['cta_enabled']);
    $ctaBadgeEn = $fData['cta_badge_en'] ?? '';
    $ctaBadgeAr = $fData['cta_badge_ar'] ?? '';
    $ctaTitleEn = $fData['cta_title_en'] ?? '';
    $ctaTitleAr = $fData['cta_title_ar'] ?? '';
    $ctaDescEn = $fData['cta_desc_en'] ?? '';
    $ctaDescAr = $fData['cta_desc_ar'] ?? '';
    $ctaBtnTextEn = $fData['cta_btn_text_en'] ?? '';
    $ctaBtnTextAr = $fData['cta_btn_text_ar'] ?? '';
    $ctaBtnUrl = $fData['cta_btn_url'] ?? '';

    $showSocialLinks = !empty($fData['show_social_links']);
    $showExploreLinks = !empty($fData['show_explore_links']);
    $showSupportLinks = !empty($fData['show_support_links']);
    $showMapReplay = !empty($fData['show_map_replay']);
    $theme = $fData['theme'] ?? 'default';
@endphp

<div class="space-y-6">
    <!-- Hidden flag ensuring footer settings payload is recognized -->
    <input type="hidden" name="section_settings[footer][footer_present]" value="1">

    <!-- 1. Brand Mission & Custom Tagline Studio -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-slate-200 dark:border-slate-700/80 shadow-sm space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
            <span class="w-8 h-8 rounded-xl bg-sky-500/10 text-sky-600 flex items-center justify-center text-sm font-black">
                <i class="fa-solid fa-quote-left"></i>
            </span>
            <div>
                <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                    {{ $isAr ? 'رسالة العلامة التجارية في الفوتر (Custom Brand Mission Tagline)' : 'Custom Brand Mission & Footer Tagline' }}
                </h4>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'تخصيص النص التعريفي أسفل شعار بلو زون بصفحة المنتج، أو تركه فارغاً للاعتماد على النص الافتراضي' : 'Override default longevity mission text on this product page or leave empty for default' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-[10px] font-mono">EN</span>
                    Brand Tagline / Mission (EN):
                </label>
                <textarea name="section_settings[footer][tagline_en]" 
                          rows="3"
                          placeholder="BLUE ZONE formulates science-backed dietary supplements inspired by the lifestyle, diet, and biological resilience of the world’s longest-lived communities."
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">{{ $taglineEn }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-sky-500/15 text-sky-600 text-[10px] font-mono">AR</span>
                    رسالة العلامة التجارية (AR):
                </label>
                <textarea name="section_settings[footer][tagline_ar]" 
                          rows="3"
                          dir="rtl"
                          placeholder="تبتكر بلو زون تركيبات غذائية مدعومة بالأبحاث السريرية مستوحاة من نمط الحياة والمرونة البيولوجية لأطول المجتمعات عمراً في العالم."
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">{{ $taglineAr }}</textarea>
            </div>
        </div>
    </div>

    <!-- 2. Clinical Consultation & Support CTA Banner Strip -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-slate-200 dark:border-slate-700/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-sm font-black">
                    <i class="fa-solid fa-user-doctor"></i>
                </span>
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                        {{ $isAr ? 'شريط الاستشارة الصيدلانية والدعم السريري (Consultation CTA Banner)' : 'Clinical Consultation & Support CTA Banner' }}
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $isAr ? 'شريط ترويجي عريض أعلى الفوتر يدعو العميل للتواصل مع الفريق الطبي والصيادلة' : 'Prominent action banner above footer connecting patients with pharmacists' }}
                    </p>
                </div>
            </div>

            <!-- Master CTA Toggle Switch -->
            <label class="relative inline-flex items-center cursor-pointer">
                <input type="hidden" name="section_settings[footer][cta_enabled]" value="0">
                <input type="checkbox" name="section_settings[footer][cta_enabled]" value="1" {{ $ctaEnabled ? 'checked' : '' }} class="sr-only peer">
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-emerald-600"></div>
                <span class="ms-2 text-xs font-black text-slate-700 dark:text-slate-300">{{ $isAr ? 'تفعيل الشريط' : 'Enable CTA' }}</span>
            </label>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    CTA Eyebrow Badge (EN):
                </label>
                <input type="text" name="section_settings[footer][cta_badge_en]" 
                       value="{{ $ctaBadgeEn }}" 
                       placeholder="VERIFIED CLINICAL CONSULTATION"
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    شارة شريط الاستشارة (AR):
                </label>
                <input type="text" name="section_settings[footer][cta_badge_ar]" 
                       value="{{ $ctaBadgeAr }}" 
                       dir="rtl"
                       placeholder="استشارة طبية وصيدلانية معتمدة"
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    CTA Title (EN):
                </label>
                <input type="text" name="section_settings[footer][cta_title_en]" 
                       value="{{ $ctaTitleEn }}" 
                       placeholder="Longevity Medical Consultation & Protocol Guidance"
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    عنوان شريط الاستشارة (AR):
                </label>
                <input type="text" name="section_settings[footer][cta_title_ar]" 
                       value="{{ $ctaTitleAr }}" 
                       dir="rtl"
                       placeholder="استشارة صيدلانية متخصصة وتوجيه البروتوكول العلاجي"
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    CTA Description (EN):
                </label>
                <textarea name="section_settings[footer][cta_desc_en]" 
                          rows="2"
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">{{ $ctaDescEn }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    تفاصيل شريط الاستشارة (AR):
                </label>
                <textarea name="section_settings[footer][cta_desc_ar]" 
                          rows="2"
                          dir="rtl"
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">{{ $ctaDescAr }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    CTA Button Text (EN):
                </label>
                <input type="text" name="section_settings[footer][cta_btn_text_en]" 
                       value="{{ $ctaBtnTextEn }}" 
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    نص زر التحويل (AR):
                </label>
                <input type="text" name="section_settings[footer][cta_btn_text_ar]" 
                       value="{{ $ctaBtnTextAr }}" 
                       dir="rtl"
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    <i class="fa-solid fa-link text-emerald-600 mr-1"></i> CTA Action Destination URL:
                </label>
                <input type="text" name="section_settings[footer][cta_btn_url]" 
                       value="{{ $ctaBtnUrl }}" 
                       placeholder="/contact or https://wa.me/..."
                       class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-mono shadow-inner">
            </div>
        </div>
    </div>

    <!-- 3. Pharmacovigilance & Regulatory Medical Disclaimer Studio -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-slate-200 dark:border-slate-700/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-sm font-black">
                    <i class="fa-solid fa-scale-balanced"></i>
                </span>
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                        {{ $isAr ? 'إخلاء المسؤولية الطبية والتنظيمية (Regulatory Disclaimer)' : 'Medical & Regulatory Disclaimer' }}
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $isAr ? 'شريط التحذير التنظيمي المعتمد في أسفل الفوتر (مطلوب للامتثال لهيئات الغذاء والدواء)' : 'Required regulatory statement for pharmaceutical and dietary supplement compliance' }}
                    </p>
                </div>
            </div>

            <label class="relative inline-flex items-center cursor-pointer">
                <input type="hidden" name="section_settings[footer][show_disclaimer]" value="0">
                <input type="checkbox" name="section_settings[footer][show_disclaimer]" value="1" {{ $showDisclaimer ? 'checked' : '' }} class="sr-only peer">
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-amber-600"></div>
                <span class="ms-2 text-xs font-black text-slate-700 dark:text-slate-300">{{ $isAr ? 'إظهار التنبيه' : 'Show' }}</span>
            </label>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Medical Disclaimer (EN):
                </label>
                <textarea name="section_settings[footer][disclaimer_en]" 
                          rows="3"
                          placeholder="These statements have not been evaluated by the SFDA or FDA. This product is not intended to diagnose, treat, cure, or prevent any disease. Consult your physician prior to protocol commencement."
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">{{ $disclaimerEn }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    إخلاء المسؤولية الطبية (AR):
                </label>
                <textarea name="section_settings[footer][disclaimer_ar]" 
                          rows="3"
                          dir="rtl"
                          placeholder="المعلومات الواردة لا تغني عن استشارة الطبيب المعالج أو الصيدلي السريري. هذا المستحضر مكمل غذائي وليس دواءً لعلاج أو تشخيص الأمراض بمفرده. يرجى قراءة النشرة الداخلية والالتزام بالجرعات الموصى بها."
                          class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white shadow-inner">{{ $disclaimerAr }}</textarea>
            </div>
        </div>
    </div>

    <!-- 4. Granular Component Toggles & Theme Studio -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-slate-200 dark:border-slate-700/80 shadow-sm space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
            <span class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center text-sm font-black">
                <i class="fa-solid fa-sliders"></i>
            </span>
            <div>
                <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                    {{ $isAr ? 'عناصر التذييل الفرعية ونمط العرض (Components & Styling)' : 'Footer Component Controls & Styling Theme' }}
                </h4>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'التحكم الدقيق بظهور أعمدة الروابط، قنوات التواصل، زر إعادة خريطة العالم ونمط الخلفية' : 'Fine-grained toggles for social icons, navigation columns, and world map replay' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-[#062B49]/30 cursor-pointer hover:bg-slate-100 dark:hover:bg-[#062B49] transition-colors duration-150">
                <input type="hidden" name="section_settings[footer][show_social_links]" value="0">
                <input type="checkbox" name="section_settings[footer][show_social_links]" value="1" {{ $showSocialLinks ? 'checked' : '' }} class="w-4 h-4 rounded text-[#0A4F78] dark:text-[#38BDF8]">
                <div class="text-xs">
                    <span class="font-bold text-slate-800 dark:text-slate-200 block">{{ $isAr ? 'قنوات التواصل' : 'Social Channels' }}</span>
                    <span class="text-[10px] text-slate-500">{{ $isAr ? 'أيقونات السوشيال ميديا' : 'Admin social icons' }}</span>
                </div>
            </label>

            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-[#062B49]/30 cursor-pointer hover:bg-slate-100 dark:hover:bg-[#062B49] transition-colors duration-150">
                <input type="hidden" name="section_settings[footer][show_explore_links]" value="0">
                <input type="checkbox" name="section_settings[footer][show_explore_links]" value="1" {{ $showExploreLinks ? 'checked' : '' }} class="w-4 h-4 rounded text-[#0A4F78] dark:text-[#38BDF8]">
                <div class="text-xs">
                    <span class="font-bold text-slate-800 dark:text-slate-200 block">{{ $isAr ? 'روابط الاستكشاف' : 'Explore Links' }}</span>
                    <span class="text-[10px] text-slate-500">{{ $isAr ? 'عمود استكشف الموقع' : 'Catalog & Journal' }}</span>
                </div>
            </label>

            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-[#062B49]/30 cursor-pointer hover:bg-slate-100 dark:hover:bg-[#062B49] transition-colors duration-150">
                <input type="hidden" name="section_settings[footer][show_support_links]" value="0">
                <input type="checkbox" name="section_settings[footer][show_support_links]" value="1" {{ $showSupportLinks ? 'checked' : '' }} class="w-4 h-4 rounded text-[#0A4F78] dark:text-[#38BDF8]">
                <div class="text-xs">
                    <span class="font-bold text-slate-800 dark:text-slate-200 block">{{ $isAr ? 'الدعم والشروط' : 'Support & Legal' }}</span>
                    <span class="text-[10px] text-slate-500">{{ $isAr ? 'سياسة الخصوصية والشروط' : 'Privacy & Policies' }}</span>
                </div>
            </label>

            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-[#062B49]/30 cursor-pointer hover:bg-slate-100 dark:hover:bg-[#062B49] transition-colors duration-150">
                <input type="hidden" name="section_settings[footer][show_map_replay]" value="0">
                <input type="checkbox" name="section_settings[footer][show_map_replay]" value="1" {{ $showMapReplay ? 'checked' : '' }} class="w-4 h-4 rounded text-[#0A4F78] dark:text-[#38BDF8]">
                <div class="text-xs">
                    <span class="font-bold text-slate-800 dark:text-slate-200 block">{{ $isAr ? 'زر خريطة العالم' : 'World Map Replay' }}</span>
                    <span class="text-[10px] text-slate-500">{{ $isAr ? 'إعادة عرض المقدمة' : 'Replay interactive map' }}</span>
                </div>
            </label>
        </div>

        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                <i class="fa-solid fa-palette text-purple-600 mr-1"></i> {{ $isAr ? 'نمط خلفية الفوتر لهذا المستحضر:' : 'Footer Background Theme for this Product:' }}
            </label>
            <div class="flex items-center gap-2">
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="radio" name="section_settings[footer][theme]" value="default" {{ $theme === 'default' ? 'checked' : '' }} class="text-[#0A4F78] dark:text-[#38BDF8]">
                    <span>{{ $isAr ? 'الافتراضي (حسب الوضع)' : 'Default (Adaptive)' }}</span>
                </label>
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="radio" name="section_settings[footer][theme]" value="dark" {{ $theme === 'dark' ? 'checked' : '' }} class="text-[#0A4F78] dark:text-[#38BDF8]">
                    <span>{{ $isAr ? 'داكن دائم (Dark Navy)' : 'Deep Longevity Navy' }}</span>
                </label>
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="radio" name="section_settings[footer][theme]" value="light" {{ $theme === 'light' ? 'checked' : '' }} class="text-[#0A4F78] dark:text-[#38BDF8]">
                    <span>{{ $isAr ? 'فاتح دائم (Alabaster)' : 'Clean Alabaster' }}</span>
                </label>
            </div>
        </div>
    </div>

    <!-- Section Drawer Footer Bar with Quick Actions -->
    <div class="mt-8 pt-4 border-t border-slate-200/80 dark:border-slate-700/80 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70 dark:bg-slate-900/60 p-4 rounded-xl">
        <div class="flex items-center gap-2">
            <button type="button"
                    onclick="event.stopPropagation(); toggleSectionMasterVisibility('footer')"
                    id="drawerFooterToggleBtn-footer"
                    class="px-3.5 py-2 rounded-xl text-xs font-black flex items-center gap-2 border shadow-xs bg-rose-50 text-rose-700 border-rose-300 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800">
                <i class="fa-solid fa-eye-slash"></i>
                <span>{{ $isAr ? 'إخفاء الفوتر من المتجر بالكامل' : 'Hide Footer Everywhere' }}</span>
            </button>
        </div>

        <button type="button"
                onclick="event.stopPropagation(); toggleSectionCardDrawer('footer')"
                class="px-5 py-2 rounded-xl text-xs font-black bg-[#0A4F78] hover:bg-[#073856] text-white shadow-sm hover:shadow flex items-center gap-2 cursor-pointer">
            <i class="fa-solid fa-check"></i>
            <span>{{ $isAr ? 'إغلاق محرر الفوتر' : 'Close Footer Editor' }}</span>
        </button>
    </div>
</div>
