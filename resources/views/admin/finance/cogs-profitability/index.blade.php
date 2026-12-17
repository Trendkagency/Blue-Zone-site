@php
    $isAr = app()->getLocale() === 'ar';
    $pageTitle = $isAr ? 'تقرير تكلفة البضاعة المباعة وربحية المنتجات' : 'COGS & Product Profitability';
    $pageSubtitle = $isAr
        ? 'تحليل محاسبي لتكلفة المبيعات، مخزون أول وآخر المدة، قيمة التصنيع، ومجمل الربح لكل منتج'
        : 'Periodic Cost of Goods Sold, Inventory Valuation Rollforward, Manufacturing Value & Gross Margin Analysis';
    $rows = $report['rows'];
    $totals = $report['totals'];
    $recon = $report['reconciliation'];
    $period = $report['period'];
@endphp

<x-layouts.admin
    :pageTitle="$pageTitle"
    :pageSubtitle="$pageSubtitle"
    :breadcrumbs="[
        ($isAr ? 'المالية' : 'Finance') => route('admin.finance.dashboard'),
        $pageTitle => route('admin.finance.cogs-profitability'),
    ]"
>
    @push('styles')
    <style>
        .cogs-sheet-table th,
        .cogs-sheet-table td {
            white-space: nowrap;
            padding: 0.65rem 0.85rem;
            font-size: 0.8125rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
        }
        .cogs-sheet-banner {
            background-color: #1F4E78;
            color: #FFFFFF;
        }
        .cogs-sheet-header th {
            background-color: #D9E1F2;
            color: #0F172A;
            font-weight: 800;
            border-bottom: 2px solid #94A3B8;
        }
        .dark .cogs-sheet-header th {
            background-color: #0F3558;
            color: #E2E8F0;
            border-bottom-color: #334155;
        }
        .cogs-sheet-total td {
            background-color: #D9E1F2;
            color: #0F172A;
            font-weight: 800;
            border-top: 2px solid #64748B;
            border-bottom: 3px double #1F4E78;
        }
        .dark .cogs-sheet-total td {
            background-color: #0F3558;
            color: #F8FAFC;
            border-top-color: #475569;
            border-bottom-color: #38BDF8;
        }
        .cogs-print-only {
            display: none;
        }
        @media print {
            @page {
                size: A4 landscape;
                margin: 9mm 9mm 11mm 9mm;
            }

            html,
            body {
                background: #FFFFFF !important;
                color: #0F172A !important;
                font-size: 9pt !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* Hide screen-only chrome & duplicate page title */
            .no-print,
            .page-header,
            .admin-sidebar,
            .admin-sidebar-backdrop,
            .admin-header {
                display: none !important;
            }

            /* Reveal print-only executive header & sign-off footer */
            .cogs-print-only {
                display: block !important;
            }
            .cogs-print-header {
                display: flex !important;
                align-items: flex-start !important;
                justify-content: space-between !important;
                gap: 12px !important;
                padding-bottom: 8px !important;
                margin-bottom: 10px !important;
                border-bottom: 2px solid #1F4E78 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            /* Neutralize Dark Mode & Card Shadows for crisp light-paper ink */
            .card,
            .dark .card {
                background: #FFFFFF !important;
                color: #0F172A !important;
                box-shadow: none !important;
                border: 1px solid #CBD5E1 !important;
                border-radius: 6px !important;
            }

            .cogs-table-card,
            .cogs-table-scroll,
            .overflow-x-auto,
            .overflow-hidden {
                overflow: visible !important;
                max-width: 100% !important;
            }

            /* Force KPI strip to 5 horizontal columns */
            .cogs-kpi-grid {
                display: grid !important;
                grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
                gap: 6px !important;
                margin-bottom: 10px !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .cogs-kpi-grid .card {
                padding: 7px 9px !important;
                background: #F8FAFC !important;
                border-color: #CBD5E1 !important;
            }
            .cogs-kpi-grid .text-xl {
                font-size: 11.5pt !important;
                line-height: 1.2 !important;
                margin-top: 3px !important;
            }
            .cogs-kpi-grid .text-\[11px\] {
                font-size: 7pt !important;
                line-height: 1.25 !important;
            }

            /* Table Banner */
            .cogs-table-card {
                margin-bottom: 10px !important;
            }
            .cogs-sheet-banner {
                background-color: #1F4E78 !important;
                color: #FFFFFF !important;
                padding: 6px 10px !important;
                border-radius: 5px 5px 0 0 !important;
            }
            .cogs-sheet-banner span {
                color: #FFFFFF !important;
                opacity: 1 !important;
            }

            /* Primary & Audit Tables: Fit all 11 columns cleanly on A4 Landscape */
            .cogs-sheet-table {
                width: 100% !important;
                border-collapse: collapse !important;
                table-layout: auto !important;
            }
            .cogs-sheet-table thead {
                display: table-header-group !important;
            }
            /* Prevent Grand Total row from repeating on every printed page */
            .cogs-sheet-table tfoot {
                display: table-row-group !important;
            }
            .cogs-sheet-table tr {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .cogs-sheet-table th {
                white-space: normal !important;
                line-height: 1.2 !important;
                font-size: 7.2pt !important;
                padding: 5px 4px !important;
                vertical-align: bottom !important;
                border: 1px solid #94A3B8 !important;
            }
            .cogs-sheet-table td {
                font-size: 7.8pt !important;
                padding: 4.5px 4px !important;
                border-bottom: 1px solid #CBD5E1 !important;
                border-left: 1px solid #E2E8F0 !important;
                border-right: 1px solid #E2E8F0 !important;
                font-variant-numeric: tabular-nums !important;
            }
            .cogs-sheet-table th:first-child,
            .cogs-sheet-table td:first-child {
                white-space: normal !important;
                word-break: break-word !important;
                min-width: 135px !important;
                max-width: 195px !important;
            }
            .cogs-sheet-table td:not(:first-child) {
                white-space: nowrap !important;
            }

            /* Override Dark Mode Table Header & Total Colors */
            .cogs-sheet-header th,
            .dark .cogs-sheet-header th {
                background-color: #D9E1F2 !important;
                color: #0F172A !important;
                border-bottom: 2px solid #1F4E78 !important;
            }
            .cogs-sheet-total td,
            .dark .cogs-sheet-total td {
                background-color: #D9E1F2 !important;
                color: #0F172A !important;
                font-weight: 800 !important;
                border-top: 2px solid #475569 !important;
                border-bottom: 3px double #1F4E78 !important;
            }
            .cogs-sheet-table tbody tr:nth-child(even) td {
                background-color: #F8FAFC !important;
            }

            /* High-contrast light-mode ink overrides for Dark Mode users */
            .dark .cogs-report-root .text-slate-900,
            .dark .cogs-report-root .dark\:text-white,
            .dark .cogs-report-root .dark\:text-slate-200 {
                color: #0F172A !important;
            }
            .dark .cogs-report-root .text-slate-700,
            .dark .cogs-report-root .dark\:text-slate-300 {
                color: #334155 !important;
            }
            .dark .cogs-report-root .text-slate-500,
            .dark .cogs-report-root .text-slate-400,
            .dark .cogs-report-root .dark\:text-slate-400 {
                color: #475569 !important;
            }
            .dark .cogs-report-root .text-emerald-600,
            .dark .cogs-report-root .dark\:text-emerald-400 {
                color: #047857 !important;
            }
            .dark .cogs-report-root .text-rose-600,
            .dark .cogs-report-root .text-rose-500,
            .dark .cogs-report-root .dark\:text-rose-400 {
                color: #BE123C !important;
            }
            .dark .cogs-report-root .text-amber-600,
            .dark .cogs-report-root .text-amber-500,
            .dark .cogs-report-root .dark\:text-amber-400 {
                color: #B45309 !important;
            }
            .dark .cogs-report-root .text-sky-600,
            .dark .cogs-report-root .dark\:text-sky-400 {
                color: #0369A1 !important;
            }

            .cogs-table-footer {
                background: #F8FAFC !important;
                border-top: 1px solid #CBD5E1 !important;
                padding: 5px 10px !important;
                font-size: 7.5pt !important;
                color: #334155 !important;
            }

            /* Accounting Reconciliation & Audit Panel */
            .cogs-recon-card {
                padding: 10px 12px !important;
            }
            .cogs-recon-summary {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .cogs-recon-grid {
                display: grid !important;
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 6px !important;
            }
            .cogs-recon-grid > div {
                padding: 6px 8px !important;
                background: #F8FAFC !important;
                border-color: #CBD5E1 !important;
                border-radius: 5px !important;
            }
            .cogs-recon-notice {
                background: #FFFBEB !important;
                border-color: #F59E0B !important;
                color: #92400E !important;
                padding: 6px 9px !important;
                font-size: 7.5pt !important;
                margin-top: 7px !important;
            }

            /* Print-only Accounting Sign-Off Block */
            .cogs-print-footer {
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                gap: 24px !important;
                margin-top: 14px !important;
                padding-top: 10px !important;
                border-top: 1px solid #CBD5E1 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
        }
    </style>
    @endpush

    <div class="cogs-report-root">
        {{-- Print-Only Official Financial Statement Header --}}
        <div class="cogs-print-only cogs-print-header">
            <div>
                <div style="font-size: 8pt; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #1F4E78;">
                    BLUE ZONE &mdash; BZ-OS FINANCE
                </div>
                <div style="font-size: 14pt; font-weight: 900; color: var(--color-text-primary); margin-top: 2px;">
                    {{ $pageTitle }}
                </div>
                <div style="font-size: 7.8pt; color: var(--color-text-secondary); margin-top: 2px;">
                    {{ $pageSubtitle }}
                </div>
            </div>
            <div style="text-align: {{ $isAr ? 'left' : 'right' }}; font-size: 7.8pt; color: var(--color-text-secondary); line-height: 1.5; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">
                <div><strong>{{ $isAr ? 'الفترة:' : 'Period:' }}</strong> {{ $period['from'] }} &rarr; {{ $period['to'] }} ({{ $period['days'] }} {{ $isAr ? 'يوم' : 'days' }})</div>
                <div><strong>{{ $isAr ? 'العملة والأساس:' : 'Currency & Basis:' }}</strong> {{ $currencyCode }} | {{ $isAr ? 'صافي المبيعات بدون الضريبة' : 'Net Sales Excl. VAT' }}</div>
                <div>
                    <strong>{{ $isAr ? 'القناة:' : 'Channel:' }}</strong>
                    {{ $filters['channel'] === 'all' ? ($isAr ? 'كل القنوات' : 'All Channels') : ($filters['channel'] === 'online' ? ($isAr ? 'أونلاين' : 'Online Only') : 'POS / Offline') }}
                    @if(!empty($filters['search']))
                        | <strong>{{ $isAr ? 'بحث:' : 'Filter:' }}</strong> {{ $filters['search'] }}
                    @endif
                </div>
                <div><strong>{{ $isAr ? 'تاريخ الطباعة:' : 'Printed:' }}</strong> {{ now()->format('Y-m-d H:i') }} &middot; {{ auth()->user()?->name ?? 'System' }}</div>
            </div>
        </div>

    {{-- Top Command Banner --}}
    <div class="card no-print mb-6 p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-gradient-to-r from-[#0A4F78]/10 via-sky-500/5 to-emerald-500/10">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-[#1F4E78] text-white flex items-center justify-center text-xl shadow-md">
                    <i class="fa-solid fa-calculator"></i>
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
                <a href="{{ route('admin.finance.cogs-profitability.export', request()->query()) }}"
                   class="btn btn-primary text-xs font-bold px-4 py-2.5 inline-flex items-center gap-2"
                   style="background: linear-gradient(135deg, #1F4E78, #10B981); border: none;">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>{{ $isAr ? 'تصدير Excel بالمعادلات (.xlsx)' : 'Export Excel (.xlsx with Formulas)' }}</span>
                </a>
                <button type="button" onclick="window.print()" class="btn btn-secondary text-xs font-bold px-4 py-2.5 inline-flex items-center gap-2">
                    <i class="fa-solid fa-print text-sky-500"></i>
                    <span>{{ $isAr ? 'طباعة التقرير' : 'Print Report' }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card no-print mb-6 p-4 sm:p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
        <form action="{{ route('admin.finance.cogs-profitability') }}" method="GET" id="cogsFilterForm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                        {{ $isAr ? 'الفترة الجاهزة' : 'Quick Period' }}
                    </label>
                    <select name="range" id="cogsRangeSelect" class="form-select text-sm w-full" onchange="clearCustomDatesAndSubmit()">
                        <option value="this_month" {{ $filters['range'] === 'this_month' ? 'selected' : '' }}>{{ $isAr ? 'هذا الشهر' : 'This Month' }}</option>
                        <option value="last_month" {{ $filters['range'] === 'last_month' ? 'selected' : '' }}>{{ $isAr ? 'الشهر الماضي' : 'Last Month' }}</option>
                        <option value="last_7_days" {{ $filters['range'] === 'last_7_days' ? 'selected' : '' }}>{{ $isAr ? 'آخر 7 أيام' : 'Last 7 Days' }}</option>
                        <option value="last_30_days" {{ $filters['range'] === 'last_30_days' ? 'selected' : '' }}>{{ $isAr ? 'آخر 30 يوم' : 'Last 30 Days' }}</option>
                        <option value="this_quarter" {{ $filters['range'] === 'this_quarter' ? 'selected' : '' }}>{{ $isAr ? 'هذا الربع' : 'This Quarter' }}</option>
                        <option value="year_to_date" {{ $filters['range'] === 'year_to_date' ? 'selected' : '' }}>{{ $isAr ? 'من بداية السنة' : 'Year to Date' }}</option>
                        <option value="custom" {{ $filters['range'] === 'custom' ? 'selected' : '' }}>{{ $isAr ? 'فترة مخصصة' : 'Custom Range' }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                        {{ $isAr ? 'الفترة من (Period from)' : 'Period from' }}
                    </label>
                    <input type="date" name="from" id="cogsFromInput" value="{{ $filters['from'] }}" class="form-input text-sm w-full font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                        {{ $isAr ? 'إلى (to)' : 'Period to' }}
                    </label>
                    <input type="date" name="to" id="cogsToInput" value="{{ $filters['to'] }}" class="form-input text-sm w-full font-mono">
                </div>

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

                <div class="flex items-center gap-2">
                    <button type="submit" class="btn btn-primary text-xs font-bold px-4 py-2.5 flex-1">
                        <i class="fa-solid fa-filter mr-1 ml-1"></i>
                        {{ $isAr ? 'تطبيق' : 'Apply' }}
                    </button>
                    <a href="{{ route('admin.finance.cogs-profitability') }}" class="btn btn-secondary text-xs font-bold px-3 py-2.5" title="{{ $isAr ? 'إعادة ضبط' : 'Reset' }}">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-4">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-slate-700 dark:text-slate-300 font-semibold">
                        <input type="checkbox" name="only_active" value="1" {{ $filters['only_active'] ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-sky-600">
                        <span>{{ $isAr ? 'عرض المنتجات التي لها حركة مبيعات أو مخزون فقط' : 'Hide zero-activity products' }}</span>
                    </label>

                    <div class="inline-flex items-center gap-2">
                        <span class="text-slate-500 dark:text-slate-400">{{ $isAr ? 'قناة المبيعات:' : 'Sales Channel:' }}</span>
                        <select name="channel" class="form-select text-xs py-1 px-2" onchange="this.form.submit()">
                            <option value="all" {{ $filters['channel'] === 'all' ? 'selected' : '' }}>{{ $isAr ? 'كل القنوات (الأدق محاسبياً)' : 'All Channels (Full Reconciliation)' }}</option>
                            <option value="online" {{ $filters['channel'] === 'online' ? 'selected' : '' }}>{{ $isAr ? 'أونلاين فقط' : 'Online Only' }}</option>
                            <option value="offline" {{ $filters['channel'] === 'offline' ? 'selected' : '' }}>POS / Offline</option>
                        </select>
                    </div>
                </div>

                <div class="text-slate-500 dark:text-slate-400 font-mono">
                    {{ $isAr ? 'العملة:' : 'Currency:' }} <strong class="text-slate-800 dark:text-slate-200">{{ $currencyCode }}</strong>
                    | {{ $isAr ? 'الأساس:' : 'Basis:' }} {{ $isAr ? 'صافي المبيعات بدون الضريبة' : 'Net Sales Excl. VAT' }}
                </div>
            </div>
        </form>
    </div>

    {{-- Single-Channel Notice --}}
    @if($filters['channel'] !== 'all')
        <div class="cogs-recon-notice mb-5 p-3.5 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300 flex items-center gap-2.5">
            <i class="fa-solid fa-triangle-exclamation text-amber-500 text-sm"></i>
            <span>
                {{ $isAr
                    ? 'تنبيه محاسبي: أنت تعرض مبيعات قناة واحدة فقط، بينما أرصدة المخزون والتصنيع تشمل كافة المستودعات. للحصول على تطابق محاسبي كامل لمعادلة COGS اختر "كل القنوات".'
                    : 'Accounting Notice: You are filtering Sales by a single channel while Inventory & Manufacturing balances are company-wide. Select "All Channels" for full COGS reconciliation.' }}
            </span>
        </div>
    @endif

    {{-- KPI Summary Cards --}}
    <div class="cogs-kpi-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'صافي المبيعات (بدون ضريبة)' : 'Net Sales (Excl. VAT)' }}
            </div>
            <div class="text-xl font-black text-slate-900 dark:text-white font-mono mt-1.5">
                {{ number_format($totals['sales'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencySymbol }}</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                {{ number_format($totals['units_sold']) }} {{ $isAr ? 'وحدة مباعة' : 'units sold' }}
            </div>
        </div>

        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'قيمة التصنيع خلال الفترة' : 'Manufactured Value' }}
            </div>
            <div class="text-xl font-black text-sky-600 dark:text-sky-400 font-mono mt-1.5">
                {{ number_format($totals['manufactured_value'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencySymbol }}</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                {{ $isAr ? 'أول المدة:' : 'Open:' }} {{ number_format($totals['opening_value'], 2) }}
            </div>
        </div>

        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'تكلفة البضاعة المباعة (COGS)' : 'Total COGS' }}
            </div>
            <div class="text-xl font-black text-amber-600 dark:text-amber-400 font-mono mt-1.5">
                {{ number_format($totals['cogs'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencySymbol }}</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                {{ $isAr ? 'تكلفة الوحدة المرجحة:' : 'Weighted Unit COGS:' }} {{ number_format($totals['unit_cogs'], 2) }}
            </div>
        </div>

        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'مجمل الربح (Gross Profit)' : 'Total Gross Profit' }}
            </div>
            <div class="text-xl font-black {{ $totals['gross_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} font-mono mt-1.5">
                {{ number_format($totals['gross_profit'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencySymbol }}</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                {{ $isAr ? 'آخر المدة:' : 'Close:' }} {{ number_format($totals['closing_value'], 2) }}
            </div>
        </div>

        <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'هامش مجمل الربح %' : 'Blended Gross Margin %' }}
            </div>
            <div class="text-xl font-black {{ $totals['gross_margin_pct'] >= 30 ? 'text-emerald-600 dark:text-emerald-400' : ($totals['gross_margin_pct'] >= 0 ? 'text-amber-500' : 'text-rose-500') }} font-mono mt-1.5">
                {{ number_format($totals['gross_margin_pct'], 2) }}%
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                {{ count($rows) }} {{ $isAr ? 'منتج بالتقرير' : 'products included' }}
            </div>
        </div>
    </div>

    {{-- Primary Sheet Table: Exact 11 Columns Matching Template --}}
    <div class="card cogs-table-card mb-6 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden bg-white dark:bg-[#062B49] shadow-sm">
        <div class="cogs-sheet-banner px-5 py-3 flex flex-wrap items-center justify-between gap-2">
            <span class="font-extrabold text-sm tracking-wide">COGS &amp; Product Profitability</span>
            <span class="text-xs font-mono opacity-90">
                Period from {{ $period['from'] }} to {{ $period['to'] }} ({{ $period['days'] }} {{ $isAr ? 'يوم' : 'days' }})
            </span>
        </div>

        <div class="overflow-x-auto cogs-table-scroll">
            <table class="w-full text-left border-collapse cogs-sheet-table">
                <thead>
                    <tr class="cogs-sheet-header">
                        <th class="{{ $isAr ? 'text-right' : 'text-left' }}">Product</th>
                        <th class="text-right">Units Sold</th>
                        <th class="text-right">Sales</th>
                        <th class="text-right">Inventory Opening Balance Value</th>
                        <th class="text-right">Manufactured Value</th>
                        <th class="text-right">Inventory Closing Balance Value</th>
                        <th class="text-right">COGS</th>
                        <th class="text-right">COGS Cont.%</th>
                        <th class="text-right">Unit COGS</th>
                        <th class="text-right">Gross Profit</th>
                        <th class="text-right">Gross Margin %</th>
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
                            <td class="text-right font-mono text-slate-800 dark:text-slate-200">{{ number_format($row['units_sold']) }}</td>
                            <td class="text-right font-mono font-semibold text-slate-900 dark:text-white">{{ number_format($row['sales'], 2) }}</td>
                            <td class="text-right font-mono text-slate-700 dark:text-slate-300" title="Qty: {{ number_format($row['opening_qty']) }}">{{ number_format($row['opening_value'], 2) }}</td>
                            <td class="text-right font-mono text-sky-600 dark:text-sky-400" title="Produced: {{ number_format($row['manufactured_qty']) }}">{{ number_format($row['manufactured_value'], 2) }}</td>
                            <td class="text-right font-mono text-slate-700 dark:text-slate-300" title="Qty: {{ number_format($row['closing_qty']) }}">{{ number_format($row['closing_value'], 2) }}</td>
                            <td class="text-right font-mono font-bold text-amber-600 dark:text-amber-400">{{ number_format($row['cogs'], 2) }}</td>
                            <td class="text-right font-mono text-slate-600 dark:text-slate-300">{{ number_format($row['cogs_cont_pct'], 2) }}%</td>
                            <td class="text-right font-mono text-slate-700 dark:text-slate-300">{{ number_format($row['unit_cogs'], 2) }}</td>
                            <td class="text-right font-mono font-bold {{ $row['gross_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ number_format($row['gross_profit'], 2) }}
                            </td>
                            <td class="text-right font-mono font-bold">
                                <span class="px-2 py-0.5 rounded-full text-xs {{ $row['gross_margin_pct'] >= 30 ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : ($row['gross_margin_pct'] >= 0 ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400') }}">
                                    {{ number_format($row['gross_margin_pct'], 2) }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-10 text-slate-500 dark:text-slate-400">
                                {{ $isAr ? 'لا توجد منتجات أو حركات مطابقة للفلاتر المحددة.' : 'No products or activity matched the selected filters.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="cogs-sheet-total">
                        <td class="{{ $isAr ? 'text-right' : 'text-left' }}">Total</td>
                        <td class="text-right font-mono">{{ number_format($totals['units_sold']) }}</td>
                        <td class="text-right font-mono">{{ number_format($totals['sales'], 2) }}</td>
                        <td class="text-right font-mono">{{ number_format($totals['opening_value'], 2) }}</td>
                        <td class="text-right font-mono">{{ number_format($totals['manufactured_value'], 2) }}</td>
                        <td class="text-right font-mono">{{ number_format($totals['closing_value'], 2) }}</td>
                        <td class="text-right font-mono">{{ number_format($totals['cogs'], 2) }}</td>
                        <td class="text-right font-mono">{{ number_format($totals['cogs_cont_pct'], 2) }}%</td>
                        <td class="text-right font-mono" title="{{ $isAr ? 'المتوسط المرجح = إجمالي التكلفة / إجمالي الوحدات المباعة' : 'Weighted Average = Total COGS / Total Units Sold' }}">
                            {{ number_format($totals['unit_cogs'], 2) }}
                        </td>
                        <td class="text-right font-mono">{{ number_format($totals['gross_profit'], 2) }}</td>
                        <td class="text-right font-mono">{{ number_format($totals['gross_margin_pct'], 2) }}%</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="cogs-table-footer px-5 py-3 bg-slate-50 dark:bg-slate-900/40 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-400">
            <div class="font-mono font-bold">
                Period from <span class="text-slate-900 dark:text-white">{{ $period['from'] }}</span> to <span class="text-slate-900 dark:text-white">{{ $period['to'] }}</span>
            </div>
            <div class="font-mono text-[11px]">
                COGS = Opening + Manufactured &minus; Closing &nbsp;|&nbsp; Total Unit COGS = Total COGS &divide; Total Units Sold
            </div>
        </div>
    </div>

    {{-- Accounting Reconciliation & Audit Panel --}}
    <div class="card cogs-recon-card border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] p-5">
        <div class="cogs-recon-summary">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-black text-slate-900 dark:text-white m-0 flex items-center gap-2">
                    <i class="fa-solid fa-scale-balanced text-sky-500"></i>
                    <span>{{ $isAr ? 'المطابقة المحاسبية وكشف الفجوات (Reconciliation & Variance Check)' : 'Accounting Reconciliation & Variance Audit' }}</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0 mt-1">
                    {{ $isAr
                        ? 'مقارنة COGS الدوري (من أرصدة أول وآخر المدة والتصنيع) مع COGS المستمر (من تكلفة التشغيلات المباعة) ورصد أي تسويات أو مشتريات خارج أوامر التصنيع.'
                        : 'Cross-checks Periodic COGS against Perpetual FEFO Batch Costing and surfaces non-manufacturing stock inflows or write-offs.' }}
                </p>
            </div>
            <button type="button" onclick="document.getElementById('reconDetailsTable').classList.toggle('hidden')"
                    class="btn btn-secondary text-xs font-bold px-3.5 py-2 no-print">
                <i class="fa-solid fa-magnifying-glass-chart mr-1 ml-1"></i>
                {{ $isAr ? 'عرض/إخفاء تفاصيل المطابقة لكل منتج' : 'Toggle Per-Product Audit Trail' }}
            </button>
        </div>

        <div class="cogs-recon-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'COGS الدوري (التقرير)' : 'Periodic COGS (Report)' }}</div>
                <div class="text-base font-black font-mono text-slate-900 dark:text-white mt-1">{{ number_format($recon['periodic_cogs'], 2) }} {{ $currencySymbol }}</div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'COGS المستمر (تكلفة التشغيلات)' : 'Perpetual Batch COGS' }}</div>
                <div class="text-base font-black font-mono text-sky-600 dark:text-sky-400 mt-1">{{ number_format($recon['perpetual_cogs'], 2) }} {{ $currencySymbol }}</div>
            </div>

            <div class="p-3.5 rounded-xl {{ $recon['has_material_variance'] ? 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800' : 'bg-emerald-50 dark:bg-emerald-900/15 border-emerald-200 dark:border-emerald-800' }} border">
                <div class="text-slate-600 dark:text-slate-300 font-semibold">{{ $isAr ? 'فرق التقييم / الفاقد (Variance)' : 'COGS Variance' }}</div>
                <div class="text-base font-black font-mono {{ $recon['has_material_variance'] ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }} mt-1">
                    {{ number_format($recon['variance'], 2) }} {{ $currencySymbol }}
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'حركات خارج أوامر التصنيع' : 'Non-WO Inflows / Write-Offs' }}</div>
                <div class="text-xs font-mono text-slate-800 dark:text-slate-200 mt-1.5">
                    +{{ number_format($recon['non_wo_inflow_qty']) }} ({{ number_format($recon['non_wo_inflow_val'], 2) }})
                    / -{{ number_format($recon['adj_outflow_qty']) }} ({{ number_format($recon['adj_outflow_val'], 2) }})
                </div>
            </div>
        </div>

        @if($recon['has_non_wo_inflows'] || $recon['has_adj_outflows'])
            <div class="cogs-recon-notice mt-3 p-3 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300 flex items-start gap-2.5">
                <i class="fa-solid fa-circle-info mt-0.5 text-amber-500"></i>
                <div>
                    {{ $isAr
                        ? 'تم رصد حركات مخزنية غير ناتجة عن أوامر التصنيع أو المبيعات خلال هذه الفترة (مثل إضافة مخزون يدوية/مشتريات جاهزة أو تسويات/توالف). تم فصلها في جدول المراجعة أدناه لتفسير أي فرق بين COGS الدوري وتكلفة الوحدات المباعة.'
                        : 'Non-manufacturing inflows (manual stock-ins / purchased finished goods / cancelled restocks) or non-sale write-offs (damaged/expired adjustments) occurred during this period and are itemized in the Audit Trail below.' }}
                </div>
            </div>
        @endif
        </div>

        <div id="reconDetailsTable" class="hidden mt-4 overflow-x-auto border-t border-slate-200 dark:border-slate-800 pt-4">
            <table class="w-full text-xs border-collapse cogs-sheet-table">
                <thead>
                    <tr class="bg-slate-100 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300">
                        <th class="{{ $isAr ? 'text-right' : 'text-left' }}">Product</th>
                        <th class="text-right">Open Qty</th>
                        <th class="text-right">Produced Qty</th>
                        <th class="text-right">Non-WO In Qty</th>
                        <th class="text-right">Sold Qty</th>
                        <th class="text-right">Adj/Write-Off Qty</th>
                        <th class="text-right">Close Qty</th>
                        <th class="text-right">Periodic COGS</th>
                        <th class="text-right">Perpetual COGS</th>
                        <th class="text-right">Variance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30">
                            <td class="{{ $isAr ? 'text-right' : 'text-left' }} font-semibold text-slate-900 dark:text-white">{{ $isAr ? $row['name_ar'] : $row['name_en'] }}</td>
                            <td class="text-right font-mono">{{ number_format($row['opening_qty']) }}</td>
                            <td class="text-right font-mono text-sky-600 dark:text-sky-400">{{ number_format($row['manufactured_qty']) }}</td>
                            <td class="text-right font-mono text-emerald-600 dark:text-emerald-400">+{{ number_format($row['non_wo_inflow_qty']) }}</td>
                            <td class="text-right font-mono">{{ number_format($row['units_sold']) }}</td>
                            <td class="text-right font-mono text-rose-500">-{{ number_format($row['adj_outflow_qty']) }}</td>
                            <td class="text-right font-mono">{{ number_format($row['closing_qty']) }}</td>
                            <td class="text-right font-mono font-bold">{{ number_format($row['cogs'], 2) }}</td>
                            <td class="text-right font-mono">{{ number_format($row['perpetual_cogs'], 2) }}</td>
                            <td class="text-right font-mono {{ abs($row['cogs_variance']) >= 1 ? 'text-amber-500 font-bold' : 'text-slate-400' }}">{{ number_format($row['cogs_variance'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

        {{-- Print-Only Accounting Sign-Off Footer --}}
        <div class="cogs-print-only cogs-print-footer">
            <div>
                <div style="font-size: 7.5pt; font-weight: 700; color: var(--color-text-secondary); text-transform: uppercase;">
                    {{ $isAr ? 'إعداد (Prepared By)' : 'Prepared By' }}
                </div>
                <div style="margin-top: 22px; border-top: 1px solid #94A3B8; padding-top: 3px; font-size: 7.5pt; color: var(--color-text-secondary);">
                    {{ auth()->user()?->name ?? '' }}
                </div>
            </div>
            <div>
                <div style="font-size: 7.5pt; font-weight: 700; color: var(--color-text-secondary); text-transform: uppercase;">
                    {{ $isAr ? 'مراجعة المدير المالي (Reviewed By)' : 'Reviewed By (Finance Manager)' }}
                </div>
                <div style="margin-top: 22px; border-top: 1px solid #94A3B8; padding-top: 3px; font-size: 7.5pt; color: #64748B;">
                    {{ $isAr ? 'التوقيع والتاريخ' : 'Signature & Date' }}
                </div>
            </div>
            <div>
                <div style="font-size: 7.5pt; font-weight: 700; color: var(--color-text-secondary); text-transform: uppercase;">
                    {{ $isAr ? 'اعتماد الإدارة (Approved By)' : 'Approved By (CFO / Director)' }}
                </div>
                <div style="margin-top: 22px; border-top: 1px solid #94A3B8; padding-top: 3px; font-size: 7.5pt; color: #64748B;">
                    {{ $isAr ? 'التوقيع والتاريخ' : 'Signature & Date' }}
                </div>
            </div>
        </div>
    </div>

    <script>
        function clearCustomDatesAndSubmit() {
            const range = document.getElementById('cogsRangeSelect').value;
            if (range !== 'custom') {
                document.getElementById('cogsFromInput').value = '';
                document.getElementById('cogsToInput').value = '';
                document.getElementById('cogsFilterForm').submit();
            }
        }
    </script>
</x-layouts.admin>
