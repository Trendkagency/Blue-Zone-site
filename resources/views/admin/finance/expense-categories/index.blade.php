@php
    $isAr = app()->getLocale() === 'ar';
    $presetColors = ['#0A4F78', '#2A8FC2', '#67B34A', '#EF4444', '#E08E45', '#7C3AED', '#0284C7', '#0D9488', '#D97706', '#64748B'];
@endphp

<x-layouts.admin
    :pageTitle="__('finance.expense_categories')"
    :pageSubtitle="__('finance.expense_categories_subtitle')"
    :breadcrumbs="[
        __('finance.finance') => route('admin.finance.dashboard'),
        __('finance.expenses') => route('admin.finance.expenses.index'),
        __('finance.expense_categories') => route('admin.finance.expense-categories.index')
    ]"
>
    <x-slot name="actions">
        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('admin.finance.expenses.index') }}" class="btn btn-secondary font-bold shadow-sm px-4 py-2.5 rounded-xl flex items-center gap-2">
                <i class="fa-solid fa-receipt text-purple-600 dark:text-purple-400"></i>
                <span>{{ __('finance.expenses') }}</span>
            </a>
            <form action="{{ route('admin.finance.expense-categories.seed-defaults') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="btn btn-secondary font-bold shadow-sm px-4 py-2.5 rounded-xl flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-wand-magic-sparkles text-amber-500 dark:text-amber-400"></i>
                    <span>{{ __('finance.load_default_categories') }}</span>
                </button>
            </form>
            <a href="{{ route('admin.finance.expense-categories.export', request()->query()) }}" class="btn btn-secondary font-bold shadow-sm px-4 py-2.5 rounded-xl flex items-center gap-2">
                <i class="fa-solid fa-file-excel text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ $isAr ? 'تصدير إكسل' : 'Export Excel' }}</span>
            </a>
            <button
                type="button"
                onclick="window.openExpenseCategoryModal && window.openExpenseCategoryModal()"
                class="btn btn-primary font-bold shadow-lg shadow-blue-500/20 px-5 py-2.5 rounded-xl flex items-center gap-2 transition-all hover:scale-[1.02] cursor-pointer"
            >
                <i class="fa-solid fa-plus-circle text-base"></i>
                <span>{{ __('finance.new_expense_category') }}</span>
            </button>
        </div>
    </x-slot>

    <script>
        window.openExpenseCategoryModal = function(categoryData = null) {
            window.dispatchEvent(new CustomEvent('open-expense-category-modal', { detail: categoryData }));
        };
    </script>

    @if(session('status'))
        <div class="p-4 mb-6 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm flex items-center gap-3 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-600 dark:text-emerald-400 text-lg"></i>
            <span class="font-bold">{{ session('status') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 mb-6 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm flex items-center gap-3 shadow-xs">
            <i class="fa-solid fa-circle-exclamation text-rose-600 dark:text-rose-400 text-lg"></i>
            <span class="font-bold">{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 mb-6 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm shadow-xs">
            <ul class="list-disc list-inside space-y-1 font-bold">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="space-y-6" x-data="expenseCategoryManager()" @open-expense-category-modal.window="openModal($event.detail)">
        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Total Categories -->
            <div class="card p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">
                            {{ $isAr ? 'إجمالي التصنيفات' : 'Total Categories' }}
                        </span>
                        <div class="text-2xl font-black text-slate-900 dark:text-white mt-1 font-mono">
                            {{ $totalCategories }}
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-blue-500/10 dark:bg-blue-500/20 border border-blue-500/20 flex items-center justify-center text-blue-600 dark:text-blue-400 text-xl">
                        <i class="fa-solid fa-tags"></i>
                    </div>
                </div>
            </div>

            <!-- 2. Active Categories -->
            <div class="card p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">
                            {{ $isAr ? 'التصنيفات النشطة' : 'Active Categories' }}
                        </span>
                        <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1 font-mono">
                            {{ $activeCategories }}
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 dark:bg-emerald-500/20 border border-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-xl">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
            </div>

            <!-- 3. Top Spending Category -->
            <div class="card p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">
                            {{ __('finance.top_spending_category') }}
                        </span>
                        <div class="text-base font-black text-amber-600 dark:text-amber-400 mt-1 truncate">
                            {{ $topCategory ? $topCategory->localized_name : '—' }}
                        </div>
                        @if($topCategory)
                            <div class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ number_format((float) $topCategory->total_spent, 2) }} {{ currency_symbol() }}
                            </div>
                        @endif
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 dark:bg-amber-500/20 border border-amber-500/20 flex items-center justify-center text-amber-500 dark:text-amber-400 text-xl shrink-0">
                        <i class="fa-solid fa-chart-pie"></i>
                    </div>
                </div>
            </div>

            <!-- 4. Total Categorized Spend -->
            <div class="card p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm transition-all hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">
                            {{ __('finance.total_categorized_spend') }}
                        </span>
                        <div class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1 font-mono">
                            {{ number_format($totalCategorizedSpend, 2) }} <span class="text-xs font-sans text-slate-400">{{ currency_symbol() }}</span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-rose-500/10 dark:bg-rose-500/20 border border-rose-500/20 flex items-center justify-center text-rose-500 dark:text-rose-400 text-xl">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="card p-4 sm:p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm">
            <form method="GET" action="{{ route('admin.finance.expense-categories.index') }}" class="flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[220px] relative">
                    <i class="fa-solid fa-magnifying-glass absolute {{ $isAr ? 'right-3.5' : 'left-3.5' }} top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="{{ $isAr ? 'ابحث بالكود أو الاسم (عربي / إنجليزي)...' : 'Search by code or name (EN / AR)...' }}"
                        class="form-control text-xs w-full rounded-xl {{ $isAr ? 'pr-9 pl-3' : 'pl-9 pr-3' }} py-2.5 bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white"
                    >
                </div>

                <select
                    name="status"
                    class="form-select text-xs rounded-xl py-2.5 px-3 bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white min-w-[150px]"
                >
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>{{ $isAr ? 'جميع الحالات' : 'All Statuses' }}</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>{{ __('finance.category_active') }}</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>{{ __('finance.category_inactive') }}</option>
                </select>

                <button type="submit" class="btn btn-secondary text-xs font-bold px-4 py-2.5 rounded-xl flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-filter"></i>
                    <span>{{ __('finance.filter') }}</span>
                </button>

                @if($search !== '' || $status !== 'all')
                    <a href="{{ route('admin.finance.expense-categories.index') }}" class="btn btn-ghost text-xs font-bold px-3 py-2.5 rounded-xl text-slate-500 dark:text-slate-400">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>{{ $isAr ? 'إعادة ضبط' : 'Reset' }}</span>
                    </a>
                @endif
            </form>
        </div>

        <!-- Categories Table -->
        <div class="card border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-700/80 bg-slate-50 dark:bg-slate-900/40 text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            <th class="px-5 py-3.5 text-start">{{ __('finance.category_code') }}</th>
                            <th class="px-5 py-3.5 text-start">{{ __('finance.category_name_en') }}</th>
                            <th class="px-5 py-3.5 text-start">{{ __('finance.category_name_ar') }}</th>
                            <th class="px-5 py-3.5 text-center">{{ __('finance.linked_expenses') }}</th>
                            <th class="px-5 py-3.5 text-end">{{ __('finance.total_spent') }}</th>
                            <th class="px-5 py-3.5 text-center">{{ __('finance.status') }}</th>
                            <th class="px-5 py-3.5 text-end">{{ __('finance.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($categories as $category)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg text-xs font-mono font-bold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $category->color ?: '#0A4F78' }};"></span>
                                        {{ $category->code }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-slate-900 dark:text-white">
                                    {{ $category->name_en }}
                                </td>
                                <td class="px-5 py-3.5 font-bold text-slate-700 dark:text-slate-200" dir="rtl">
                                    {{ $category->name_ar }}
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <a
                                        href="{{ route('admin.finance.expenses.index', ['category_id' => $category->id]) }}"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition-colors"
                                        title="{{ __('finance.view_expenses') }}"
                                    >
                                        <i class="fa-solid fa-receipt text-[10px]"></i>
                                        <span class="font-mono">{{ $category->expenses_count }}</span>
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 text-end whitespace-nowrap font-mono font-black text-slate-900 dark:text-white">
                                    {{ number_format((float) ($category->total_spent ?? 0), 2) }}
                                    <span class="text-[11px] font-sans font-normal text-slate-400">{{ currency_symbol() }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <form action="{{ route('admin.finance.expense-categories.toggle-status', $category) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border transition-all cursor-pointer {{ $category->is_active
                                                ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/60 hover:bg-emerald-100'
                                                : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
                                            title="{{ $isAr ? 'اضغط للتبديل بين نشط ومعطل' : 'Click to toggle active/inactive' }}"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full {{ $category->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            <span>{{ $category->is_active ? __('finance.category_active') : __('finance.category_inactive') }}</span>
                                        </button>
                                    </form>
                                </td>
                                <td class="px-5 py-3.5 text-end whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="openModal({
                                                id: {{ $category->id }},
                                                code: @js($category->code),
                                                name_en: @js($category->name_en),
                                                name_ar: @js($category->name_ar),
                                                color: @js($category->color ?: '#0A4F78'),
                                                is_active: {{ $category->is_active ? 'true' : 'false' }},
                                                update_url: @js(route('admin.finance.expense-categories.update', $category))
                                            })"
                                            class="w-8 h-8 rounded-lg inline-flex items-center justify-center border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-sky-400 hover:border-blue-300 dark:hover:border-sky-500 transition-colors cursor-pointer"
                                            title="{{ __('finance.edit_expense_category') }}"
                                        >
                                            <i class="fa-solid fa-pen-to-square text-xs"></i>
                                        </button>

                                        @if($category->expenses_count > 0)
                                            <button
                                                type="button"
                                                disabled
                                                class="w-8 h-8 rounded-lg inline-flex items-center justify-center border border-slate-200 dark:border-slate-800 text-slate-300 dark:text-slate-600 cursor-not-allowed"
                                                title="{{ __('finance.expense_category_delete_blocked') }}"
                                            >
                                                <i class="fa-solid fa-lock text-xs"></i>
                                            </button>
                                        @else
                                            <form
                                                action="{{ route('admin.finance.expense-categories.destroy', $category) }}"
                                                method="POST"
                                                class="inline"
                                                onsubmit="return confirm(@js($isAr ? 'هل أنت متأكد من حذف هذا التصنيف؟' : 'Are you sure you want to delete this expense category?'))"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="w-8 h-8 rounded-lg inline-flex items-center justify-center border border-rose-200 dark:border-rose-900/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition-colors cursor-pointer"
                                                    title="{{ $isAr ? 'حذف' : 'Delete' }}"
                                                >
                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-14 px-6 text-center">
                                    <div class="max-w-md mx-auto space-y-4">
                                        <div class="w-14 h-14 rounded-2xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-sky-400 flex items-center justify-center text-2xl mx-auto">
                                            <i class="fa-solid fa-tags"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-black text-base text-slate-900 dark:text-white">
                                                {{ $isAr ? 'لا توجد تصنيفات مصروفات حتى الآن' : 'No expense categories yet' }}
                                            </h4>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                                {{ $isAr
                                                    ? 'ابدأ بتحميل التصنيفات التشغيلية الافتراضية بضغطة زر أو أضف تصنيفك الأول ليظهر فوراً عند تسجيل أي مصروف.'
                                                    : 'Load the standard operating categories in one click or create your first custom category to use when recording expenses.' }}
                                            </p>
                                        </div>
                                        <div class="flex items-center justify-center gap-2.5 flex-wrap pt-1">
                                            <form action="{{ route('admin.finance.expense-categories.seed-defaults') }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="btn btn-secondary text-xs font-bold px-4 py-2.5 rounded-xl flex items-center gap-2 cursor-pointer">
                                                    <i class="fa-solid fa-wand-magic-sparkles text-amber-500"></i>
                                                    <span>{{ __('finance.load_default_categories') }}</span>
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                @click="openModal()"
                                                class="btn btn-primary text-xs font-bold px-4 py-2.5 rounded-xl flex items-center gap-2 cursor-pointer"
                                            >
                                                <i class="fa-solid fa-plus-circle"></i>
                                                <span>{{ __('finance.new_expense_category') }}</span>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($categories->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/30">
                    {{ $categories->links() }}
                </div>
            @endif
        </div>

        <!-- Create / Edit Category Modal (Light & Dark Mode) -->
        <div
            data-bz-modal
            x-show="isOpen"
            x-cloak
            class="fixed inset-0 z-[100000] flex items-center justify-center p-4"
            style="display: none;"
            @keydown.escape.window="closeModal()"
        >
            <div class="fixed inset-0 bg-slate-950/50 backdrop-blur-[2px]" @click="closeModal()"></div>

            <div class="relative w-full max-w-lg rounded-3xl bg-white dark:bg-[#081B2E] border border-slate-200 dark:border-slate-700/80 shadow-2xl overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700/70 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl flex items-center justify-center text-white text-base shadow-sm" :style="'background-color: ' + form.color">
                            <i class="fa-solid fa-tag"></i>
                        </div>
                        <div>
                            <h3 class="font-black text-base text-slate-900 dark:text-white" x-text="isEditing ? @js(__('finance.edit_expense_category')) : @js(__('finance.new_expense_category'))"></h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $isAr ? 'سيظهر التصنيف النشط فوراً في شاشة تسجيل المصروفات.' : 'Active categories appear dynamically when recording new expenses.' }}
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="closeModal()" class="w-8 h-8 rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form :action="formAction" method="POST" class="p-6 space-y-4">
                    @csrf
                    <template x-if="isEditing">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                {{ __('finance.category_name_en') }} <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="name_en"
                                x-model="form.name_en"
                                required
                                placeholder="e.g. Office Rent & Utilities"
                                class="form-control text-xs w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white py-2.5"
                            >
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                {{ __('finance.category_name_ar') }}
                            </label>
                            <input
                                type="text"
                                name="name_ar"
                                x-model="form.name_ar"
                                dir="rtl"
                                placeholder="مثال: إيجارات ومرافق المكتب"
                                class="form-control text-xs w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white py-2.5"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('finance.category_code') }}
                        </label>
                        <input
                            type="text"
                            name="code"
                            x-model="form.code"
                            placeholder="{{ __('finance.category_code_hint') }}"
                            class="form-control text-xs font-mono uppercase w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white py-2.5"
                        >
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('finance.category_color') }}
                        </label>
                        <div class="flex items-center gap-2 flex-wrap">
                            @foreach($presetColors as $hex)
                                <button
                                    type="button"
                                    @click="form.color = '{{ $hex }}'"
                                    class="w-7 h-7 rounded-full border-2 transition-transform hover:scale-110 cursor-pointer"
                                    :class="form.color.toUpperCase() === '{{ strtoupper($hex) }}' ? 'border-slate-900 dark:border-white scale-110 ring-2 ring-blue-400/50' : 'border-transparent'"
                                    style="background-color: {{ $hex }};"
                                    title="{{ $hex }}"
                                ></button>
                            @endforeach
                            <input
                                type="color"
                                name="color"
                                x-model="form.color"
                                class="w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent cursor-pointer"
                            >
                        </div>
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60">
                        <div>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block">
                                {{ $isAr ? 'تفعيل التصنيف في قوائم الاختيار' : 'Active in Expense Dropdowns' }}
                            </span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $isAr ? 'التصنيفات المعطّلة لا تظهر للمصروفات الجديدة مع بقاء السجلات القديمة.' : 'Inactive categories are hidden from new expenses while preserving historical entries.' }}
                            </span>
                        </div>
                        <input type="hidden" name="is_active" value="0">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            x-model="form.is_active"
                            class="w-5 h-5 rounded accent-blue-600 cursor-pointer"
                        >
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-700/80 flex items-center justify-end gap-2">
                        <button type="button" @click="closeModal()" class="btn btn-sm btn-ghost text-slate-600 dark:text-slate-400 rounded-xl px-4 cursor-pointer">
                            {{ __('finance.cancel') }}
                        </button>
                        <button type="submit" class="btn btn-sm btn-primary font-bold rounded-xl px-6 shadow-md shadow-blue-500/20 cursor-pointer">
                            <i class="fa-solid fa-floppy-disk mr-1.5 ml-1.5"></i>
                            <span x-text="isEditing ? @js($isAr ? 'حفظ التعديلات' : 'Save Changes') : @js(__('finance.save'))"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function expenseCategoryManager() {
            return {
                isOpen: false,
                isEditing: false,
                formAction: @js(route('admin.finance.expense-categories.store')),
                form: {
                    id: null,
                    code: '',
                    name_en: '',
                    name_ar: '',
                    color: '#0A4F78',
                    is_active: true,
                },
                openModal(data = null) {
                    if (data && data.id) {
                        this.isEditing = true;
                        this.formAction = data.update_url;
                        this.form = {
                            id: data.id,
                            code: data.code || '',
                            name_en: data.name_en || '',
                            name_ar: data.name_ar || '',
                            color: data.color || '#0A4F78',
                            is_active: Boolean(data.is_active),
                        };
                    } else {
                        this.isEditing = false;
                        this.formAction = @js(route('admin.finance.expense-categories.store'));
                        this.form = {
                            id: null,
                            code: '',
                            name_en: '',
                            name_ar: '',
                            color: '#0A4F78',
                            is_active: true,
                        };
                    }
                    this.isOpen = true;
                },
                closeModal() {
                    this.isOpen = false;
                },
            };
        }
    </script>
</x-layouts.admin>
