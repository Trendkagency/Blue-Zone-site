@php
    $sec5Conf = $secData['sec5'] ?? [];
    $warningsEn = $sec5Conf['warnings_en'] ?? '';
    $warningsAr = $sec5Conf['warnings_ar'] ?? '';
    $contraEn = $sec5Conf['contraindications_en'] ?? '';
    $contraAr = $sec5Conf['contraindications_ar'] ?? '';
    $useCustomSafety = array_key_exists('use_custom_safety', $sec5Conf)
        ? (bool) $sec5Conf['use_custom_safety']
        : ($warningsEn !== '' || $warningsAr !== '' || $contraEn !== '' || $contraAr !== '');

    $sec5PurityBadges = is_array($sec5Conf['purity_badges'] ?? null) ? $sec5Conf['purity_badges'] : [];
@endphp

<div class="space-y-6">
    <!-- 1. WARNINGS & DIRECTIVES -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-emerald-500/30 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-sm font-black">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                        {{ $isAr ? 'إرشادات السلامة الصيدلانية، التحذيرات وموانع الاستعمال' : 'Safety Profile, Warnings & Contraindications' }}
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $isAr ? 'افتراضياً يقرأ من تحذيرات وموانع Step 5. فعّل التخصيص إذا أردت عرض نص مختلف.' : 'Inherits Step 5 Warnings & Contraindications by default. Enable override for custom text.' }}
                    </p>
                </div>
            </div>
            <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-xs font-bold text-emerald-700 dark:text-emerald-300 cursor-pointer shrink-0">
                <input type="hidden" name="section_settings[sec5][use_custom_safety]" value="0">
                <input type="checkbox" name="section_settings[sec5][use_custom_safety]" value="1" {{ $useCustomSafety ? 'checked' : '' }} class="w-4 h-4 rounded text-emerald-600">
                <span>{{ $isAr ? 'تخصيص مختلف عن Step 5' : 'Override Step 5' }}</span>
            </label>
        </div>

        <!-- Editable Box & Pill Labels -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Header Pill Badge (EN):</label>
                <input type="text" name="section_settings[sec5][pill_label_en]" value="{{ $sec5Conf['pill_label_en'] ?? '' }}" placeholder="cGMP Verified" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">شارة الرأس الجانبية (AR):</label>
                <input type="text" name="section_settings[sec5][pill_label_ar]" value="{{ $sec5Conf['pill_label_ar'] ?? '' }}" dir="rtl" placeholder="معايير أمان معتمدة" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Warning Box Title (EN):</label>
                <input type="text" name="section_settings[sec5][warning_box_title_en]" value="{{ $sec5Conf['warning_box_title_en'] ?? '' }}" placeholder="Medical Advisory & Precautions:" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-bold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">عنوان صندوق التحذير (AR):</label>
                <input type="text" name="section_settings[sec5][warning_box_title_ar]" value="{{ $sec5Conf['warning_box_title_ar'] ?? '' }}" dir="rtl" placeholder="تنبيه سريري وإرشادات الحفظ:" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal font-bold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Contraindications Box Title (EN):</label>
                <input type="text" name="section_settings[sec5][contraindications_title_en]" value="{{ $sec5Conf['contraindications_title_en'] ?? '' }}" placeholder="Contraindications & Allergens:" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-bold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">عنوان صندوق موانع الاستعمال (AR):</label>
                <input type="text" name="section_settings[sec5][contraindications_title_ar]" value="{{ $sec5Conf['contraindications_title_ar'] ?? '' }}" dir="rtl" placeholder="موانع الاستعمال ومسببات الحساسية:" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal font-bold">
            </div>
        </div>
        <input type="hidden" name="section_settings[sec5][purity_badges_present]" value="1">

        <!-- Warnings Row -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-[10px] font-mono">EN</span>
                    Safety Warnings & Precautions (EN):
                </label>
                <textarea name="section_settings[sec5][warnings_en]" 
                          rows="3" 
                          placeholder="Do not exceed recommended dose. Consult physician if pregnant or nursing..."
                          class="w-full p-3 text-xs text-slate-900 dark:text-white bg-slate-50 dark:bg-[#062B49] rounded-xl border border-slate-300 dark:border-slate-600 outline-none focus:ring-2 focus:ring-emerald-500/30 transition-all shadow-inner leading-relaxed">{{ $warningsEn }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 text-[10px] font-mono">AR</span>
                    التحذيرات وإرشادات السلامة (AR):
                </label>
                <textarea name="section_settings[sec5][warnings_ar]" 
                          rows="3" 
                          dir="rtl" 
                          placeholder="لا تتجاوز الجرعة الموصى بها. يرجى استشارة الطبيب في حالات الحمل أو الرضاعة..."
                          class="w-full p-3 text-xs text-slate-900 dark:text-white bg-slate-50 dark:bg-[#062B49] rounded-xl border border-slate-300 dark:border-slate-600 outline-none focus:ring-2 focus:ring-emerald-500/30 transition-all font-tajawal shadow-inner leading-relaxed">{{ $warningsAr }}</textarea>
            </div>
        </div>

        <!-- Contraindications Row -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-[10px] font-mono">EN</span>
                    Contraindications & Allergens (EN):
                </label>
                <textarea name="section_settings[sec5][contraindications_en]" 
                          rows="3" 
                          placeholder="Not recommended for individuals with sensitivity to active bio-compounds..."
                          class="w-full p-3 text-xs text-slate-900 dark:text-white bg-slate-50 dark:bg-[#062B49] rounded-xl border border-slate-300 dark:border-slate-600 outline-none focus:ring-2 focus:ring-emerald-500/30 transition-all shadow-inner leading-relaxed">{{ $contraEn }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 text-[10px] font-mono">AR</span>
                    موانع الاستعمال ومسببات الحساسية (AR):
                </label>
                <textarea name="section_settings[sec5][contraindications_ar]" 
                          rows="3" 
                          dir="rtl" 
                          placeholder="لا ينصح به للأشخاص الذين يعانون من حساسية مفرطة لأي من المكونات النشطة..."
                          class="w-full p-3 text-xs text-slate-900 dark:text-white bg-slate-50 dark:bg-[#062B49] rounded-xl border border-slate-300 dark:border-slate-600 outline-none focus:ring-2 focus:ring-emerald-500/30 transition-all font-tajawal shadow-inner leading-relaxed">{{ $contraAr }}</textarea>
            </div>
        </div>
    </div>

    <!-- 2. PURITY & ALLERGEN BADGES GRID (4 BADGES) -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-emerald-500/30 shadow-sm space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
            <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-sm font-black">
                <i class="fa-solid fa-leaf"></i>
            </span>
            <div>
                <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                    {{ $isAr ? 'شارات النقاء والتحقق من الحساسية (Purity & Allergen Badges)' : 'Purity & Allergen Verification Badges' }}
                </h4>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'البطاقات الأربعة المعروضة بأسفل قسم السلامة (خالٍ من الجلوتين، الصويا، نباتي، إلخ)' : '4 verification badges displayed at bottom: Gluten-Free, Soy-Free, 100% Vegan, No Preservatives' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($sec5PurityBadges as $idx => $badge)
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 space-y-2">
                    <input type="hidden" name="section_settings[sec5][purity_badges][{{ $idx }}][icon]" value="{{ $badge['icon'] ?? ($idx === 0 ? 'fa-ban' : ($idx === 1 ? 'fa-leaf' : ($idx === 2 ? 'fa-droplet-slash' : 'fa-flask'))) }}">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Text (EN):</label>
                        <input type="text" name="section_settings[sec5][purity_badges][{{ $idx }}][text_en]" 
                               value="{{ $badge['text_en'] ?? '' }}" 
                               placeholder="Gluten-Free"
                               class="w-full px-2.5 py-1 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5">النص (AR):</label>
                        <input type="text" name="section_settings[sec5][purity_badges][{{ $idx }}][text_ar]" 
                               value="{{ $badge['text_ar'] ?? '' }}" 
                               dir="rtl"
                               placeholder="خالٍ من الجلوتين"
                               class="w-full px-2.5 py-1 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
