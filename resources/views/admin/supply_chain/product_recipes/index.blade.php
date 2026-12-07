@php $isAr = app()->getLocale() === 'ar'; @endphp
<x-layouts.admin
    :pageTitle="$isAr ? 'تركيبات المنتجات (ربط المنتج بالخامات)' : 'Product Recipes & BOM'"
    :pageSubtitle="$isAr ? 'اربط كل منتج نهائي بالمواد الخام والكميات المطلوبة لتفعيل التصنيع وحساب التكلفة تلقائياً.' : 'Link finished products to their raw materials, quantities per unit, and waste loss % for BOM costing & Work Orders.'"
    :breadcrumbs="[
        ($isAr ? 'التصنيع والجودة' : 'Manufacturing & Quality') => route('admin.raw-materials.index'),
        ($isAr ? 'تركيبات المنتجات (BOM)' : 'Product Recipes (BOM)') => route('admin.product-recipes.index'),
    ]"
>
    <x-slot name="actions">
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.raw-materials.index') }}" class="btn btn-outline btn-sm text-xs font-bold rounded-xl">
                <i class="fa-solid fa-flask mr-1 ml-1 text-emerald-500"></i>
                {{ $isAr ? 'كتالوج الخامات' : 'Raw Materials' }}
            </a>
            <a href="{{ route('admin.work-orders.index') }}" class="btn btn-primary btn-sm text-xs font-bold rounded-xl">
                <i class="fa-solid fa-industry mr-1 ml-1"></i>
                {{ $isAr ? 'أوامر الإنتاج' : 'Work Orders' }}
            </a>
        </div>
    </x-slot>

    <div class="space-y-5">
        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
                <span class="text-[11px] font-bold text-slate-500 uppercase block">{{ $isAr ? 'إجمالي المنتجات' : 'Total Products' }}</span>
                <div class="text-2xl font-black text-slate-900 dark:text-white mt-1 font-mono">{{ $stats['total_products'] }}</div>
            </div>
            <div class="card p-4 border border-emerald-200 dark:border-emerald-800/50 rounded-2xl bg-white dark:bg-[#062B49]">
                <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 uppercase block">{{ $isAr ? 'منتجات مربوطة بالخامات' : 'Linked with BOM' }}</span>
                <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1 font-mono">{{ $stats['linked_products'] }}</div>
            </div>
            <div class="card p-4 border border-amber-200 dark:border-amber-800/50 rounded-2xl bg-white dark:bg-[#062B49]">
                <span class="text-[11px] font-bold text-amber-600 dark:text-amber-400 uppercase block">{{ $isAr ? 'منتجات بدون تركيبة خامات' : 'Missing Recipe' }}</span>
                <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1 font-mono">{{ $stats['unlinked_products'] }}</div>
            </div>
            <div class="card p-4 border border-sky-200 dark:border-sky-800/50 rounded-2xl bg-white dark:bg-[#062B49]">
                <span class="text-[11px] font-bold text-sky-600 dark:text-sky-400 uppercase block">{{ $isAr ? 'الخامات الأولية المتاحة' : 'Active Raw Materials' }}</span>
                <div class="text-2xl font-black text-sky-600 dark:text-sky-400 mt-1 font-mono">{{ $stats['active_raw_materials'] }}</div>
            </div>
        </div>

        <!-- Search & Filter -->
        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <form method="GET" action="{{ route('admin.product-recipes.index') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ $isAr ? 'ابحث باسم المنتج أو كود SKU...' : 'Search by product name or SKU...' }}" class="form-control text-xs flex-1 rounded-xl">
                <select name="filter" class="form-select text-xs sm:w-52 rounded-xl">
                    <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>{{ $isAr ? 'جميع المنتجات' : 'All Products' }}</option>
                    <option value="linked" {{ $filter === 'linked' ? 'selected' : '' }}>{{ $isAr ? 'مربوطة بالخامات فقط' : 'Linked with BOM Only' }}</option>
                    <option value="unlinked" {{ $filter === 'unlinked' ? 'selected' : '' }}>{{ $isAr ? 'بدون تركيبة خامات' : 'Missing BOM Only' }}</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm text-xs font-bold rounded-xl px-4">
                    <i class="fa-solid fa-magnifying-glass mr-1 ml-1"></i> {{ $isAr ? 'بحث' : 'Filter' }}
                </button>
            </form>
        </div>

        <!-- Products Recipe Table -->
        <div class="card overflow-hidden border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm">
            <div class="overflow-x-auto">
                <table class="table w-full text-start">
                    <thead class="bg-slate-50 dark:bg-[#041E34] text-[11px] uppercase text-slate-500 font-bold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="py-3 px-4">{{ $isAr ? 'المنتج / SKU' : 'Product / SKU' }}</th>
                            <th class="py-3 px-3 text-center">{{ $isAr ? 'عدد الخامات' : 'Components' }}</th>
                            <th class="py-3 px-4">{{ $isAr ? 'مكونات التركيبة' : 'Linked Raw Materials' }}</th>
                            <th class="py-3 px-3 text-end">{{ $isAr ? 'تكلفة الخامات (BOM)' : 'BOM Material Cost' }}</th>
                            <th class="py-3 px-3 text-center">{{ $isAr ? 'نمط التكلفة' : 'Cost Mode' }}</th>
                            <th class="py-3 px-4 text-end">{{ $isAr ? 'الإجراء' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($products as $prod)
                            @php $bomCost = $prod->calculateBomMaterialCost(); @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/20">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $isAr ? ($prod->name_ar ?: $prod->name_en) : $prod->name_en }}</div>
                                    <div class="text-[11px] font-mono text-slate-400">{{ $prod->sku }}</div>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if($prod->recipe_items_count > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                            {{ $prod->recipe_items_count }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">
                                            0
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if($prod->recipeItems->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($prod->recipeItems->take(4) as $ri)
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px]">
                                                    {{ $isAr ? ($ri->rawMaterial?->name_ar ?: $ri->rawMaterial?->name_en) : $ri->rawMaterial?->name_en }}
                                                    <span class="font-mono text-slate-400">({{ rtrim(rtrim(number_format((float)$ri->quantity_per_unit, 4), '0'), '.') }})</span>
                                                </span>
                                            @endforeach
                                            @if($prod->recipeItems->count() > 4)
                                                <span class="text-[11px] text-slate-400 font-bold">+{{ $prod->recipeItems->count() - 4 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400 italic">{{ $isAr ? 'لم يتم ربط خامات بعد' : 'No raw materials linked yet' }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-end font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                    <span dir="ltr">{{ number_format($bomCost, 4) }} {{ currency_symbol() }}</span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ ($prod->cost_calculation_mode ?? 'manual_locked') === 'auto_bom' ? 'bg-sky-100 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                        {{ ($prod->cost_calculation_mode ?? 'manual_locked') === 'auto_bom' ? ($isAr ? 'تلقائي BOM' : 'Auto BOM') : ($isAr ? 'يدوي' : 'Manual') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-end">
                                    <a href="{{ route('admin.product-recipes.edit', $prod) }}" class="btn btn-primary btn-sm text-[11px] font-bold rounded-xl px-3 py-1.5">
                                        <i class="fa-solid fa-sliders mr-1 ml-1"></i>
                                        {{ $isAr ? 'ربط / تعديل الخامات' : 'Manage Recipe' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    {{ $isAr ? 'لا توجد منتجات مطابقة للبحث.' : 'No products found.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($products->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
