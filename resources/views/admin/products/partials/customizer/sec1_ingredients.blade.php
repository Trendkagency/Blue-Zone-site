@php
    $sec1Conf = $secData['sec1'] ?? [];
    $useCustomItems = array_key_exists('use_custom_items', $sec1Conf)
        ? (bool) $sec1Conf['use_custom_items']
        : !empty($sec1Conf['items']);
    $sec1Items = is_array($sec1Conf['items'] ?? null) ? $sec1Conf['items'] : [];
    $sec1QualityBadges = is_array($sec1Conf['quality_badges'] ?? null) ? $sec1Conf['quality_badges'] : [];
@endphp

<div class="space-y-5">
    <!-- Section 01 Editable Texts, Intro & Labels -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-emerald-500/25 shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Header Count Suffix (EN):</label>
                <input type="text" name="section_settings[sec1][pill_count_label_en]" value="{{ $sec1Conf['pill_count_label_en'] ?? '' }}" placeholder="Bio-Actives" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">وصف عداد المركبات (AR):</label>
                <input type="text" name="section_settings[sec1][pill_count_label_ar]" value="{{ $sec1Conf['pill_count_label_ar'] ?? '' }}" dir="rtl" placeholder="مركبات نشطة" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Card Purity Tag (EN):</label>
                <input type="text" name="section_settings[sec1][purity_tag_en]" value="{{ $sec1Conf['purity_tag_en'] ?? '' }}" placeholder="99%+ PURE" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">شارة النقاء على البطاقة (AR):</label>
                <input type="text" name="section_settings[sec1][purity_tag_ar]" value="{{ $sec1Conf['purity_tag_ar'] ?? '' }}" dir="rtl" placeholder="نقاء 99%+" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Section Intro Paragraph (EN):</label>
                <textarea name="section_settings[sec1][intro_en]" rows="2" placeholder="Every active bio-compound in this formulation is calibrated..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white">{{ $sec1Conf['intro_en'] ?? '' }}</textarea>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">الفقرة التعريفية للقسم (AR):</label>
                <textarea name="section_settings[sec1][intro_ar]" rows="2" dir="rtl" placeholder="تخضع جميع المواد الفعالة في هذه التركيبة لمعايرة مخبرية دقيقة..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">{{ $sec1Conf['intro_ar'] ?? '' }}</textarea>
            </div>
        </div>
    </div>

    <!-- Active Ingredients Matrix (Explicit Override vs Step 5 Source of Truth) -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-emerald-500/30 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-sm font-black">
                    <i class="fa-solid fa-flask-vial"></i>
                </span>
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                        {{ $isAr ? 'جدول المكونات الفعالة والجرعات المعيارية (Active Ingredients Matrix)' : 'Active Ingredients Matrix & Potencies' }}
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $isAr ? 'افتراضياً يتم القراءة من مكونات الخطوة 5 (Step 5). فعّل التخصيص فقط إذا أردت عرض جدول مختلف في صفحة المنتج.' : 'By default, inherits directly from Step 5 Clinical Ingredients. Enable override only for bespoke storefront matrix.' }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-xs font-bold text-emerald-700 dark:text-emerald-300 cursor-pointer">
                    <input type="hidden" name="section_settings[sec1][use_custom_items]" value="0">
                    <input type="checkbox" id="sec1UseCustomItemsCheckbox" name="section_settings[sec1][use_custom_items]" value="1" {{ $useCustomItems ? 'checked' : '' }} class="w-4 h-4 rounded text-emerald-600">
                    <span>{{ $isAr ? 'تخصيص مختلف عن Step 5' : 'Override Step 5' }}</span>
                </label>
                <button type="button" onclick="addSec1CompoundRow()" 
                        class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition-all flex items-center gap-1.5 shadow-sm active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-plus text-[10px]"></i>
                    <span>{{ $isAr ? 'إضافة مادة فعالة' : 'Add Compound' }}</span>
                </button>
            </div>
        </div>

        <input type="hidden" name="section_settings[sec1][items_present]" value="1">
        <div class="space-y-3" id="sec1IngredientsList">
            @forelse($sec1Items as $idx => $it)
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col lg:flex-row items-stretch lg:items-center gap-3 ingredient-row" data-index="{{ $idx }}">
                    <div class="grid grid-cols-2 lg:grid-cols-6 gap-2 flex-1">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Compound (EN):</label>
                            <input type="text" name="section_settings[sec1][items][{{ $idx }}][compound_en]" value="{{ $it['compound_en'] ?? '' }}" placeholder="e.g. Ginkgo Biloba" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">المادة (AR):</label>
                            <input type="text" name="section_settings[sec1][items][{{ $idx }}][compound_ar]" value="{{ $it['compound_ar'] ?? '' }}" dir="rtl" placeholder="مثال: خلاصة الجنكة" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Potency:</label>
                            <input type="text" name="section_settings[sec1][items][{{ $idx }}][potency]" value="{{ $it['potency'] ?? '' }}" placeholder="120 mg" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Purity:</label>
                            <input type="text" name="section_settings[sec1][items][{{ $idx }}][purity]" value="{{ $it['purity'] ?? '' }}" placeholder="99.5% Pure" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Role (EN):</label>
                            <input type="text" name="section_settings[sec1][items][{{ $idx }}][role_en]" value="{{ $it['role_en'] ?? '' }}" placeholder="Cellular energy" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">الدور الحيوي (AR):</label>
                            <input type="text" name="section_settings[sec1][items][{{ $idx }}][role_ar]" value="{{ $it['role_ar'] ?? '' }}" dir="rtl" placeholder="تنشيط الطاقة الخلوية" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal">
                        </div>
                    </div>
                    <button type="button" onclick="bzRemoveRepeaterRow(this, '.ingredient-row', 'sec1IngredientsList')" class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end lg:self-center transition-colors cursor-pointer" title="{{ $isAr ? 'حذف المادة' : 'Remove' }}">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            @empty
                <div id="sec1IngredientsEmptyNotice" class="p-4 rounded-xl bg-slate-50 dark:bg-[#062B49]/40 border border-dashed border-slate-300 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400 text-center">
                    {{ $isAr ? 'يتم العرض تلقائياً من مكونات الخطوة 5 (Step 5). اضغط «إضافة مادة فعالة» وفعّل «تخصيص مختلف» عند الحاجة.' : 'Automatically syncing from Step 5 Clinical Ingredients. Click "Add Compound" and enable Override only if needed.' }}
                </div>
            @endforelse
        </div>
    </div>

    <!-- Quality Standards Badges Strip (Editable replacement for hardcoded sec1 badges) -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-emerald-500/25 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                    {{ $isAr ? 'شريط شارات الجودة المخبرية أسفل المكونات (Quality Standards Strip)' : 'Quality Standards Badges Strip' }}
                </h4>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'تعديل الشارات الأربع أسفل المكونات (HPLC، خالٍ من السموم، نباتي، تعبئة نيتروجين)' : 'Customize the quality assurance badges beneath the ingredients grid' }}
                </p>
            </div>
            <button type="button" onclick="addSec1QualityBadgeRow()" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>{{ $isAr ? 'إضافة شارة جودة' : 'Add Quality Badge' }}</span>
            </button>
        </div>
        <input type="hidden" name="section_settings[sec1][quality_badges_present]" value="1">
        <div class="space-y-2.5" id="sec1QualityBadgesList">
            @foreach($sec1QualityBadges as $qIdx => $qb)
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 quality-badge-row">
                    <input type="text" name="section_settings[sec1][quality_badges][{{ $qIdx }}][icon]" value="{{ $qb['icon'] ?? 'fa-check-double' }}" placeholder="fa-check-double" class="sm:w-36 px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono">
                    <input type="text" name="section_settings[sec1][quality_badges][{{ $qIdx }}][text_en]" value="{{ $qb['text_en'] ?? '' }}" placeholder="Triple HPLC Assayed" class="flex-1 px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                    <input type="text" name="section_settings[sec1][quality_badges][{{ $qIdx }}][text_ar]" value="{{ $qb['text_ar'] ?? '' }}" dir="rtl" placeholder="فحص HPLC ثلاثي" class="flex-1 px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                    <button type="button" onclick="bzRemoveRepeaterRow(this, '.quality-badge-row', 'sec1QualityBadgesList')" class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-600 flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-trash-can text-xs"></i></button>
                </div>
            @endforeach
        </div>
    </div>
</div>
