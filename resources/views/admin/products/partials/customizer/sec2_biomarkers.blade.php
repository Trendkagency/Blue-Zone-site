@php
    $sec2Conf = $secData['sec2'] ?? [];
    $useCustomBenefits = array_key_exists('use_custom_benefits', $sec2Conf)
        ? (bool) $sec2Conf['use_custom_benefits']
        : !empty($sec2Conf['benefits']);
    $sec2Items = is_array($sec2Conf['items'] ?? null) ? $sec2Conf['items'] : [];
    $sec2Benefits = is_array($sec2Conf['benefits'] ?? null) ? $sec2Conf['benefits'] : [];
    $sec2Phases = is_array($sec2Conf['phases'] ?? null) ? $sec2Conf['phases'] : [];
@endphp

<div class="space-y-6">
    <!-- 0. SECTION 02 LABELS, INTRO & TIMELINE HEADING -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-amber-500/25 shadow-sm space-y-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Header Count Suffix (EN):</label>
                <input type="text" name="section_settings[sec2][pill_count_label_en]" value="{{ $sec2Conf['pill_count_label_en'] ?? '' }}" placeholder="Core Outcomes" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">وصف عداد الفوائد (AR):</label>
                <input type="text" name="section_settings[sec2][pill_count_label_ar]" value="{{ $sec2Conf['pill_count_label_ar'] ?? '' }}" dir="rtl" placeholder="محاور رئيسية" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Timeline Heading (EN):</label>
                <input type="text" name="section_settings[sec2][timeline_heading_en]" value="{{ $sec2Conf['timeline_heading_en'] ?? '' }}" placeholder="Progressive Biological Timeline:" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-bold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">عنوان مراحل التراكم الحيوي (AR):</label>
                <input type="text" name="section_settings[sec2][timeline_heading_ar]" value="{{ $sec2Conf['timeline_heading_ar'] ?? '' }}" dir="rtl" placeholder="مراحل التراكم الحيوي واستجابة الجسم:" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal font-bold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Section Intro (EN):</label>
                <textarea name="section_settings[sec2][intro_en]" rows="2" placeholder="Optional introductory paragraph above benefits..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white">{{ $sec2Conf['intro_en'] ?? '' }}</textarea>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">مقدمة القسم (AR):</label>
                <textarea name="section_settings[sec2][intro_ar]" rows="2" dir="rtl" placeholder="فقرة تمهيدية اختيارية أعلى الفوائد..." class="w-full p-2.5 text-xs rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-[#062B49] text-slate-900 dark:text-white font-tajawal">{{ $sec2Conf['intro_ar'] ?? '' }}</textarea>
            </div>
        </div>
    </div>

    <!-- 1. CLINICAL BENEFITS BULLET LIST -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-amber-500/30 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-sm font-black">
                    <i class="fa-solid fa-list-check"></i>
                </span>
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                        {{ $isAr ? 'قائمة الفوائد السريرية والنتائج المباشرة (Key Clinical Benefits)' : 'Key Clinical Benefits List' }}
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $isAr ? 'افتراضياً يتم القراءة من فوائد الخطوة 5 (Step 5). فعّل التخصيص لعرض قائمة مختلفة.' : 'Inherits from Step 5 Benefits by default. Enable override only for bespoke storefront bullets.' }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs font-bold text-amber-700 dark:text-amber-300 cursor-pointer">
                    <input type="hidden" name="section_settings[sec2][use_custom_benefits]" value="0">
                    <input type="checkbox" id="sec2UseCustomBenefitsCheckbox" name="section_settings[sec2][use_custom_benefits]" value="1" {{ $useCustomBenefits ? 'checked' : '' }} class="w-4 h-4 rounded text-amber-600">
                    <span>{{ $isAr ? 'تخصيص مختلف عن Step 5' : 'Override Step 5' }}</span>
                </label>
                <button type="button" onclick="addBenefitRow()" 
                        class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition-all flex items-center gap-1.5 shadow-sm active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-plus text-[10px]"></i>
                    <span>{{ $isAr ? 'إضافة فائدة' : 'Add Benefit' }}</span>
                </button>
            </div>
        </div>

        <input type="hidden" name="section_settings[sec2][benefits_present]" value="1">
        <div class="space-y-3" id="sec2BenefitsList">
            @forelse($sec2Benefits as $idx => $ben)
                @php
                    $benEn = is_array($ben) ? ($ben['text_en'] ?? '') : (string)$ben;
                    $benAr = is_array($ben) ? ($ben['text_ar'] ?? '') : '';
                @endphp
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 benefit-row" data-index="{{ $idx }}">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Benefit (EN):</label>
                            <input type="text" name="section_settings[sec2][benefits][{{ $idx }}][text_en]" value="{{ $benEn }}" placeholder="Accelerates neural pathway conductivity..." class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-medium">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">الفائدة (AR):</label>
                            <input type="text" name="section_settings[sec2][benefits][{{ $idx }}][text_ar]" value="{{ $benAr }}" dir="rtl" placeholder="تسريع التوصيل العصبي وشحذ اليقظة..." class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-medium">
                        </div>
                    </div>
                    <button type="button" onclick="bzRemoveRepeaterRow(this, '.benefit-row', 'sec2BenefitsList')" class="w-7 h-7 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 flex items-center justify-center shrink-0 self-end sm:self-center transition-colors cursor-pointer" title="{{ $isAr ? 'حذف الفائدة' : 'Remove' }}">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            @empty
                <div id="sec2BenefitsEmptyNotice" class="p-4 rounded-xl bg-slate-50 dark:bg-[#062B49]/40 border border-dashed border-slate-300 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400 text-center">
                    {{ $isAr ? 'يتم العرض تلقائياً من فوائد الخطوة 5 (Step 5). أضف فائدة وفعّل التخصيص عند الحاجة.' : 'Inherits automatically from Step 5 Benefits. Add custom items & enable Override only when needed.' }}
                </div>
            @endforelse
        </div>
    </div>

    <!-- 2. 3-PHASE PROGRESSIVE BIOLOGICAL TIMELINE -->
    <div class="p-5 rounded-2xl bg-white dark:bg-[#031827] border-2 border-amber-500/30 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-sm font-black">
                    <i class="fa-solid fa-timeline"></i>
                </span>
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white">
                        {{ $isAr ? 'مراحل التراكم الحيوي واستجابة الجسم (3-Phase Biological Timeline)' : 'Progressive Biological Timeline (Phases)' }}
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $isAr ? 'اتركها فارغة للمراحل الافتراضية أو أضف مراحل مخصصة باللغتين' : 'Leave blank for default 3 phases or add custom bilingual phases' }}
                    </p>
                </div>
            </div>
            <button type="button" onclick="addSec2PhaseRow()" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>{{ $isAr ? 'إضافة مرحلة' : 'Add Phase' }}</span>
            </button>
        </div>

        <input type="hidden" name="section_settings[sec2][phases_present]" value="1">
        <div class="space-y-4" id="sec2PhasesList">
            @foreach($sec2Phases as $idx => $ph)
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-[#062B49] border border-slate-200 dark:border-slate-700 space-y-3 phase-card-row" data-index="{{ $idx }}">
                    <div class="flex justify-end">
                        <button type="button" onclick="bzRemoveRepeaterRow(this, '.phase-card-row', 'sec2PhasesList')" class="text-rose-500 hover:text-rose-700 text-xs font-bold cursor-pointer"><i class="fa-solid fa-trash-can"></i></button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Phase Label (EN):</label>
                            <input type="text" name="section_settings[sec2][phases][{{ $idx }}][phase_label_en]" value="{{ $ph['phase_label_en'] ?? ($ph['phase_label'] ?? '') }}" placeholder="Phase 1 · Days 1–7" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-mono font-bold text-amber-600 dark:text-amber-400">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">رمز المرحلة (AR):</label>
                            <input type="text" name="section_settings[sec2][phases][{{ $idx }}][phase_label_ar]" value="{{ $ph['phase_label_ar'] ?? ($ph['phase_label'] ?? '') }}" dir="rtl" placeholder="المرحلة 1 · اليوم 1 إلى 7" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold text-amber-600 dark:text-amber-400">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Title (EN):</label>
                            <input type="text" name="section_settings[sec2][phases][{{ $idx }}][title_en]" value="{{ $ph['title_en'] ?? '' }}" placeholder="Acute Perfusion & Alertness" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">العنوان (AR):</label>
                            <input type="text" name="section_settings[sec2][phases][{{ $idx }}][title_ar]" value="{{ $ph['title_ar'] ?? '' }}" dir="rtl" placeholder="الاستجابة الخلوية الفورية" class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Description (EN):</label>
                            <textarea name="section_settings[sec2][phases][{{ $idx }}][description_en]" rows="2" placeholder="Immediate microcirculation enhancement..." class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white">{{ $ph['description_en'] ?? '' }}</textarea>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">الوصف (AR):</label>
                            <textarea name="section_settings[sec2][phases][{{ $idx }}][description_ar]" rows="2" dir="rtl" placeholder="تحسين تدفق الدم الدماغي، رفع مستوى اليقظة..." class="w-full p-2 text-xs rounded-lg border border-slate-300 dark:border-slate-600 dark:bg-[#031827] dark:text-white font-tajawal">{{ $ph['description_ar'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
