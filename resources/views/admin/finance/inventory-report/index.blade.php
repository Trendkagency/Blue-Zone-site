@php
    $isAr = app()->getLocale() === 'ar';
    $pageTitle = $isAr ? 'تقرير المخزون وتقييم المستودعات (Inventory Report)' : 'Inventory Valuation Report';
    $pageSubtitle = $isAr
        ? 'جرد وتقييم المخزون الفعلي المملوك لكل مستودع بالكميات والقيم المالية ومتوسط التكلفة'
        : 'Multi-warehouse physical stock & financial asset valuation synchronized with COGS Closing Balance';
    $warehouses = $report['warehouses'];
    $rows = $report['rows'];
    $totals = $report['totals'];
    $audit = $report['audit'];
@endphp

<x-layouts.admin
    :pageTitle="$pageTitle"
    :pageSubtitle="$pageSubtitle"
    :breadcrumbs="[
        ($isAr ? 'المالية' : 'Finance') => route('admin.finance.dashboard'),
        $pageTitle => route('admin.finance.inventory-report'),
    ]"
>
    <style>
        .inv-sheet-table th,
        .inv-sheet-table td {
            white-space: nowrap;
            padding: 0.65rem 0.85rem;
            font-size: 0.8125rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
        }
        .inv-sheet-banner {
            background-color: #1F4E78;
            color: #FFFFFF;
        }
        .inv-sheet-header th {
            background-color: #D9E1F2;
            color: #0F172A;
            font-weight: 800;
            border-bottom: 2px solid #94A3B8;
        }
        .dark .inv-sheet-header th {
            background-color: #0F3558;
            color: #E2E8F0;
            border-bottom-color: #334155;
        }
        .inv-sheet-total td {
            background-color: #D9E1F2;
            color: #0F172A;
            font-weight: 800;
            border-top: 2px solid #64748B;
            border-bottom: 3px double #1F4E78;
        }
        .dark .inv-sheet-total td {
            background-color: #0F3558;
            color: #F8FAFC;
            border-top-color: #475569;
            border-bottom-color: #38BDF8;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #FFFFFF !important; color: #000000 !important; }
            .card { box-shadow: none !important; border-color: #CBD5E1 !important; }
        }
    </style>

    {{-- Top Command Banner --}}
    <div class="card no-print mb-6 p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-gradient-to-r from-[#1F4E78]/10 via-sky-500/5 to-emerald-500/10">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-[#1F4E78] text-white flex items-center justify-center text-xl shadow-md">
                    <i class="fa-solid fa-warehouse"></i>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white m-0">
                        {{ $pageTitle }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0 mt-1">
                        {{ $pageSubtitle }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.finance.cogs-profitability') }}"
                   class="btn btn-secondary text-xs font-bold px-3.5 py-2.5 inline-flex items-center gap-2">
                    <i class="fa-solid fa-calculator text-cyan-500"></i>
                    <span>{{ $isAr ? 'تقرير COGS والربحية' : 'COGS & Profitability' }}</span>
                </a>
                <a href="{{ route('admin.finance.inventory-report.export', request()->query()) }}"
                   class="btn btn-primary text-xs font-bold px-4 py-2.5 inline-flex items-center gap-2"
                   style="background: linear-gradient(135deg, #1F4E78, #10B981); border: none;">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>{{ $isAr ? 'تصدير Excel (.xlsx)' : 'Export Excel (.xlsx)' }}</span>
                </a>
                <button type="button" onclick="window.print()" class="btn btn-secondary text-xs font-bold px-4 py-2.5 inline-flex items-center gap-2">
                    <i class="fa-solid fa-print text-sky-500"></i>
                    <span>{{ $isAr ? 'طباعة' : 'Print' }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card no-print mb-6 p-4 sm:p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
        <form action="{{ route('admin.finance.inventory-report') }}" method="GET">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                        {{ $isAr ? 'التصنيف' : 'Category' }}
                    </label>
                    <select name="category_id" class="form-select text-sm w-full">
                        <option value="all">{{ $isAr ? 'جميع التصنيفات' : 'All Categories' }}</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) $filters['category_id'] === (string) $cat->id ? 'selected' : '' }}>
                                {{ $isAr ? ($cat->name_ar ?: $cat->name_en) : $cat->name_en }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                        {{ $isAr ? 'بحث بالمنتج / SKU' : 'Product / SKU' }}
                    </label>
                    <input type="text" name="search" value="{{ $filters['search'] }}"
                           placeholder="{{ $isAr ? 'اسم المنتج أو SKU...' : 'Name or SKU...' }}"
                           class="form-input text-sm w-full">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                        {{ $isAr ? 'المستودع (اختياري)' : 'Filter Warehouse (Optional)' }}
                    </label>
                    <select name="location_ids[]" class="form-select text-sm w-full">
                        <option value="">{{ $isAr ? 'كل المستودعات النشطة والمخزنة' : 'All Active & Stocked Warehouses' }}</option>
                        @foreach($allLocations as $loc)
                            <option value="{{ $loc->id }}" {{ in_array($loc->id, $filters['location_ids'], true) ? 'selected' : '' }}>
                                {{ $isAr ? ($loc->name_ar ?: $loc->name_en) : $loc->name_en }}{{ !$loc->is_active ? ' (Inactive)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="btn btn-primary text-xs font-bold px-4 py-2.5 flex-1">
                        <i class="fa-solid fa-filter mr-1 ml-1"></i>
                        {{ $isAr ? 'تطبيق' : 'Apply' }}
                    </button>
                    <a href="{{ route('admin.finance.inventory-report') }}" class="btn btn-secondary text-xs font-bold px-3 py-2.5" title="{{ $isAr ? 'إعادة ضبط' : 'Reset' }}">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs">
                <label class="inline-flex items-center gap-2 cursor-pointer text-slate-700 dark:text-slate-300 font-semibold">
                    <input type="checkbox" name="only_in_stock" value="1" {{ $filters['only_in_stock'] ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-sky-600">
                    <span>{{ $isAr ? 'إخفاء المنتجات ذات الرصيد الصفري' : 'Hide zero-stock products' }}</span>
                </label>

                <div class="text-slate-500 dark:text-slate-400 font-mono">
                    {{ $isAr ? 'العملة:' : 'Currency:' }} <strong class="text-slate-800 dark:text-slate-200">{{ $currencyCode }}</strong>
                    | {{ $isAr ? 'أساس التقييم:' : 'Valuation:' }} {{ $isAr ? 'المخزون الفعلي المملوك × تكلفة التشغيلات/المتوسط المرجح' : 'Physical Owned Stock × Batch Cost Layers / WAC' }}
                </div>
            </div>
        </form>
    </div>

    {{-- Executive KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'إجمالي قيمة المخزون (أصل الميزانية)' : 'Total Inventory Asset Value' }}
            </div>
            <div class="text-xl font-black text-emerald-600 dark:text-emerald-400 font-mono mt-1.5">
                {{ number_format($totals['total_value'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencyCode }}</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                {{ $isAr ? 'يطابق رصيد آخر المدة في COGS' : 'Matches COGS Closing Balance today' }}
            </div>
        </div>

        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'إجمالي الوحدات المملوكة' : 'Total Physical Units' }}
            </div>
            <div class="text-xl font-black text-slate-900 dark:text-white font-mono mt-1.5">
                {{ number_format($totals['total_qty']) }}
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                {{ $isAr ? 'متاح:' : 'Avail:' }} {{ number_format($totals['total_available_qty']) }}
                | {{ $isAr ? 'محجوز:' : 'Reserved:' }} {{ number_format($totals['total_reserved_qty']) }}
            </div>
        </div>

        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'المستودعات والمنتجات المشمولة' : 'Warehouses & Products' }}
            </div>
            <div class="text-xl font-black text-sky-600 dark:text-sky-400 font-mono mt-1.5">
                {{ $audit['warehouse_count'] }} <span class="text-xs font-sans text-slate-400">{{ $isAr ? 'مستودع' : 'warehouses' }}</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                {{ $audit['product_count'] }} {{ $isAr ? 'منتج في التقرير' : 'products listed' }}
            </div>
        </div>

        <div class="card p-4 border {{ $audit['is_fully_reconciled'] ? 'border-emerald-200 dark:border-emerald-800 bg-emerald-50/40 dark:bg-emerald-900/10' : 'border-amber-200 dark:border-amber-800 bg-amber-50/50 dark:bg-amber-900/15' }} rounded-2xl">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'مطابقة التشغيلات مع الأرصدة' : 'Batch Ledger Integrity' }}
            </div>
            <div class="text-lg font-black {{ $audit['is_fully_reconciled'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }} mt-1.5 flex items-center gap-2">
                <i class="fa-solid {{ $audit['is_fully_reconciled'] ? 'fa-circle-check' : 'fa-triangle-exclamation' }}"></i>
                <span>
                    {{ $audit['is_fully_reconciled']
                        ? ($isAr ? 'متطابق 100%' : '100% Reconciled')
                        : ($audit['batch_anomaly_count'] . ($isAr ? ' تنبيه مطابقة' : ' Batch Mismatch(es)')) }}
                </span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                {{ $isAr ? 'فحص التطابق بين InventoryItem و ProductBatch' : 'InventoryItem vs ProductBatch layer check' }}
            </div>
        </div>
    </div>

    {{-- Main Multi-Warehouse Inventory Report Table --}}
    <div class="card mb-6 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden bg-white dark:bg-[#062B49] shadow-sm">
        <div class="inv-sheet-banner px-5 py-3 flex flex-wrap items-center justify-between gap-2">
            <span class="font-extrabold text-sm tracking-wide">Inventory Report</span>
            <span class="text-xs font-mono opacity-90">
                As of {{ $report['generated_at'] }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse inv-sheet-table">
                <thead>
                    <tr class="inv-sheet-header">
                        <th class="{{ $isAr ? 'text-right' : 'text-left' }} sticky left-0 z-10">Product</th>
                        @foreach($warehouses as $wh)
                            <th class="text-right" title="{{ $wh['code'] }} ({{ $wh['is_active'] ? 'Active' : 'Inactive with stock' }})">
                                <div>{{ $isAr ? $wh['name_ar'] : $wh['name_en'] }}</div>
                                <div class="text-[10px] font-normal opacity-75">{{ $isAr ? 'المخزون الفعلي / المتاح' : 'Stock Qty' }}</div>
                            </th>
                            <th class="text-right">Value ({{ $currencyCode }})</th>
                        @endforeach
                        <th class="text-right">Total Qty</th>
                        <th class="text-right">Total Value ({{ $currencyCode }})</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="{{ $isAr ? 'text-right' : 'text-left' }}">
                                <div class="font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                    <span>{{ $isAr ? $row['name_ar'] : $row['name_en'] }}</span>
                                    @if($row['is_trashed'])
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-rose-500/10 text-rose-500 font-semibold">Archived</span>
                                    @endif
                                </div>
                                <div class="text-[11px] font-mono text-slate-400">
                                    {{ $row['sku'] }} &middot; {{ $isAr ? $row['category_ar'] : $row['category_en'] }}
                                </div>
                            </td>

                            @foreach($warehouses as $wh)
                                @php $cell = $row['warehouses'][$wh['id']]; @endphp
                                <td class="text-right font-mono {{ $cell['qty'] > 0 ? 'text-slate-900 dark:text-white font-semibold' : 'text-slate-400' }}"
                                    title="Owned: {{ $cell['qty'] }} | Available: {{ $cell['available_qty'] }} | Reserved: {{ $cell['reserved_qty'] }} | Batch Sum: {{ $cell['batch_qty'] }}">
                                    <div>
                                        {{ number_format($cell['qty']) }}
                                        @if($cell['batch_mismatch'])
                                            <i class="fa-solid fa-triangle-exclamation text-amber-500 text-[10px]" title="Batch sum ({{ $cell['batch_qty'] }}) != Item stock ({{ $cell['qty'] }})"></i>
                                        @endif
                                    </div>
                                    @if($cell['reserved_qty'] > 0)
                                        <div class="text-[10px] text-sky-500">
                                            {{ $isAr ? 'متاح:' : 'Avail:' }} {{ number_format($cell['available_qty']) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-right font-mono {{ $cell['value'] > 0 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-slate-400' }}"
                                    title="Unit Cost: {{ number_format($cell['unit_cost'], 2) }} ({{ $cell['valuation_source'] }})">
                                    {{ number_format($cell['value'], 2) }} {{ $currencyCode }}
                                </td>
                            @endforeach

                            <td class="text-right font-mono font-bold text-slate-900 dark:text-white bg-slate-50/60 dark:bg-slate-800/30">
                                {{ number_format($row['total_qty']) }}
                            </td>
                            <td class="text-right font-mono font-bold text-emerald-600 dark:text-emerald-400 bg-slate-50/60 dark:bg-slate-800/30">
                                {{ number_format($row['total_value'], 2) }} {{ $currencyCode }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 3 + (count($warehouses) * 2) }}" class="text-center py-10 text-slate-500 dark:text-slate-400">
                                {{ $isAr ? 'لا توجد منتجات أو أرصدة مطابقة.' : 'No products or stock balances matched.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="inv-sheet-total">
                        <td class="{{ $isAr ? 'text-right' : 'text-left' }}">Total</td>
                        @foreach($warehouses as $wh)
                            @php $whTotal = $totals['warehouses'][$wh['id']]; @endphp
                            <td class="text-right font-mono">{{ number_format($whTotal['qty']) }}</td>
                            <td class="text-right font-mono">{{ number_format($whTotal['value'], 2) }} {{ $currencyCode }}</td>
                        @endforeach
                        <td class="text-right font-mono">{{ number_format($totals['total_qty']) }}</td>
                        <td class="text-right font-mono">{{ number_format($totals['total_value'], 2) }} {{ $currencyCode }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</x-layouts.admin>
