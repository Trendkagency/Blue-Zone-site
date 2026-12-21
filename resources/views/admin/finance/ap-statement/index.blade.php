@php
    $isAr = app()->getLocale() === 'ar';
    $pageTitle = $isAr ? 'الذمم الدائنة وكشف حساب الموردين (AP Statement)' : 'Account Payable & Supplier Statement';
    $pageSubtitle = $isAr
        ? 'كشف حساب تفصيلي للموردين يشمل رصيد أول المدة، كل فاتورة مشتريات وسداد، الرصيد المتحرك، وأعمار المستحقات'
        : 'Detailed supplier statement with opening balance, every bill & payment transaction, running balance & FIFO aging';
    $rows = $report['rows'];
    $totals = $report['totals'];
    $supplier = $report['supplier'];
    $period = $report['period'];
    $aging = $report['aging'];
    $recon = $report['reconciliation'];
    $supplierSummaries = $report['supplier_summaries'];
@endphp

<x-layouts.admin
    :pageTitle="$pageTitle"
    :pageSubtitle="$pageSubtitle"
    :breadcrumbs="[
        ($isAr ? 'المالية' : 'Finance') => route('admin.finance.dashboard'),
        $pageTitle => route('admin.finance.ap-statement'),
    ]"
>
    @push('styles')
    <style>
        .ap-sheet-table th,
        .ap-sheet-table td {
            padding: 0.6rem 0.75rem;
            font-size: 0.8125rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
        }
        .ap-sheet-banner {
            background-color: #1F4E78;
            color: #FFFFFF;
        }
        .ap-sheet-header th {
            background-color: #D9E1F2;
            color: #0F172A;
            font-weight: 800;
            border-bottom: 2px solid #94A3B8;
            white-space: nowrap;
        }
        .dark .ap-sheet-header th {
            background-color: #0F3558;
            color: #E2E8F0;
            border-bottom-color: #334155;
        }
        .ap-sheet-opening td {
            background-color: #F1F5F9;
            color: #1E293B;
            font-weight: 700;
            font-style: italic;
        }
        .dark .ap-sheet-opening td {
            background-color: rgba(15, 53, 88, 0.45);
            color: #E2E8F0;
        }
        .ap-sheet-total td {
            background-color: #D9E1F2;
            color: #0F172A;
            font-weight: 800;
            border-top: 2px solid #64748B;
            border-bottom: 3px double #1F4E78;
        }
        .dark .ap-sheet-total td {
            background-color: #0F3558;
            color: #F8FAFC;
            border-top-color: #475569;
            border-bottom-color: #38BDF8;
        }
        .ap-print-only {
            display: none;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm 8mm 10mm 8mm;
            }

            html,
            body {
                background: #FFFFFF !important;
                background-image: none !important;
                color: #0F172A !important;
                font-size: 9pt !important;
                line-height: 1.35 !important;
                margin: 0 !important;
                padding: 0 !important;
                width: auto !important;
                height: auto !important;
                overflow: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* Application chrome never prints */
            .no-print,
            .page-header,
            .admin-sidebar,
            .admin-sidebar-backdrop,
            .admin-header,
            .admin-mobile-toggle,
            .modal-backdrop,
            #adminSidebarBackdrop {
                display: none !important;
            }

            /* Shell collapses to a single full-width column */
            .admin-layout,
            .admin-layout.sidebar-collapsed,
            .dark .admin-layout,
            .admin-main,
            .admin-layout.sidebar-collapsed .admin-main,
            .admin-content-body {
                display: block !important;
                float: none !important;
                margin: 0 !important;
                margin-inline-start: 0 !important;
                margin-inline-end: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                min-height: auto !important;
                height: auto !important;
                max-height: none !important;
                overflow: visible !important;
                background: #FFFFFF !important;
                background-color: #FFFFFF !important;
                background-image: none !important;
                min-height: 0 !important;
            }

            .ap-report-root,
            .ap-report-root > div {
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .ap-print-only {
                display: block !important;
            }

            /* Official letterhead */
            .ap-print-letterhead {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 12px !important;
                padding: 0 0 6px 0 !important;
                margin: 0 0 6px 0 !important;
                border-bottom: 2px solid #1F4E78 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .ap-print-letterhead img {
                height: 40px !important;
                max-width: 170px !important;
                width: auto !important;
                object-fit: contain !important;
                display: block !important;
            }

            .ap-print-meta-box {
                display: grid !important;
                grid-template-columns: 1.35fr 1fr !important;
                gap: 8px !important;
                margin: 0 0 6px 0 !important;
                padding: 6px 8px !important;
                background: #F8FAFC !important;
                border: 1px solid #CBD5E1 !important;
                border-radius: 4px !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            /* Cards become flat, full-width print blocks */
            .ap-report-root .card {
                background: #FFFFFF !important;
                color: #0F172A !important;
                box-shadow: none !important;
                border: 1px solid #CBD5E1 !important;
                border-radius: 4px !important;
                padding: 6px 8px !important;
                margin: 0 0 6px 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            .ap-table-card {
                padding: 0 !important;
                border: 1px solid #94A3B8 !important;
                overflow: visible !important;
            }

            .ap-table-scroll,
            .overflow-x-auto,
            .overflow-hidden {
                overflow: hidden !important;
                max-width: 100% !important;
                width: 100% !important;
            }

            /* KPI strip */
            .ap-kpi-grid {
                display: grid !important;
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 4px !important;
                margin: 0 0 6px 0 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .ap-kpi-grid .card {
                padding: 5px 7px !important;
                margin: 0 !important;
            }
            .ap-kpi-grid .text-xl {
                font-size: 10.5pt !important;
                line-height: 1.15 !important;
                margin-top: 2px !important;
            }
            .ap-kpi-grid .text-\[11px\] {
                font-size: 6.9pt !important;
                line-height: 1.25 !important;
            }

            /* Aging strip */
            .ap-aging-card {
                padding: 5px 8px !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .ap-aging-grid {
                display: grid !important;
                grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
                gap: 4px !important;
            }
            .ap-aging-grid > div {
                padding: 4px 5px !important;
                background: #F8FAFC !important;
                border-color: #CBD5E1 !important;
                border-radius: 3px !important;
            }
            .ap-aging-grid .text-sm {
                font-size: 9pt !important;
            }
            .ap-aging-grid .text-\[10px\] {
                font-size: 6.6pt !important;
            }

            /* Statement table */
            .ap-sheet-banner {
                background-color: #1F4E78 !important;
                color: #FFFFFF !important;
                padding: 5px 8px !important;
                border-radius: 0 !important;
            }
            .ap-sheet-banner span {
                color: #FFFFFF !important;
                opacity: 1 !important;
                font-size: 9pt !important;
            }

            .ap-sheet-table {
                width: 100% !important;
                border-collapse: collapse !important;
                table-layout: auto !important;
            }
            .ap-sheet-main {
                table-layout: fixed !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .ap-sheet-table thead {
                display: table-header-group !important;
            }
            .ap-sheet-table tfoot {
                display: table-row-group !important;
            }
            .ap-sheet-table tr {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .ap-sheet-table th,
            .ap-sheet-table td {
                box-sizing: border-box !important;
            }
            .ap-sheet-table th {
                white-space: normal !important;
                font-size: 7.6pt !important;
                line-height: 1.2 !important;
                padding: 4px 3px !important;
                border: 1px solid #94A3B8 !important;
                text-align: inherit !important;
            }
            .ap-sheet-table td {
                font-size: 8pt !important;
                line-height: 1.25 !important;
                padding: 3.5px 3px !important;
                border-bottom: 1px solid #E2E8F0 !important;
                border-left: 1px solid #E2E8F0 !important;
                border-right: 1px solid #E2E8F0 !important;
                font-variant-numeric: tabular-nums !important;
                vertical-align: middle !important;
                overflow-wrap: anywhere !important;
            }
            .ap-sheet-table td.num-cell {
                white-space: nowrap !important;
                text-align: right !important;
            }
            .ap-sheet-table td .inline-flex {
                padding: 0 4px !important;
                font-size: 6.9pt !important;
                border-radius: 6px !important;
                white-space: normal !important;
                line-height: 1.25 !important;
                text-align: center !important;
            }

            /* Column proportions for the 7-column statement */
            .ap-sheet-main th:nth-child(1),
            .ap-sheet-main td:nth-child(1) { width: 11% !important; }
            .ap-sheet-main th:nth-child(2),
            .ap-sheet-main td:nth-child(2) { width: 15% !important; }
            .ap-sheet-main th:nth-child(3),
            .ap-sheet-main td:nth-child(3) { width: 17% !important; }
            .ap-sheet-main th:nth-child(4),
            .ap-sheet-main td:nth-child(4) { width: 22% !important; }
            .ap-sheet-main th:nth-child(5),
            .ap-sheet-main td:nth-child(5) { width: 11.5% !important; }
            .ap-sheet-main th:nth-child(6),
            .ap-sheet-main td:nth-child(6) { width: 11.5% !important; }
            .ap-sheet-main th:nth-child(7),
            .ap-sheet-main td:nth-child(7) { width: 12% !important; }

            .ap-sheet-header th,
            .dark .ap-sheet-header th {
                background-color: #D9E1F2 !important;
                color: #0F172A !important;
                border-bottom: 2px solid #1F4E78 !important;
            }
            .ap-sheet-opening td,
            .dark .ap-sheet-opening td {
                background-color: #F1F5F9 !important;
                color: #0F172A !important;
            }
            .ap-sheet-total td,
            .dark .ap-sheet-total td {
                background-color: #D9E1F2 !important;
                color: #0F172A !important;
                font-weight: 800 !important;
                border-top: 2px solid #475569 !important;
                border-bottom: 3px double #1F4E78 !important;
            }
            .ap-sheet-table tbody tr:nth-child(even) td {
                background-color: #F8FAFC !important;
            }

            /* Dark-mode ink becomes document ink on paper */
            .dark .ap-report-root .text-slate-900,
            .dark .ap-report-root .dark\:text-white,
            .dark .ap-report-root .dark\:text-slate-200 {
                color: #0F172A !important;
            }
            .dark .ap-report-root .text-slate-700,
            .dark .ap-report-root .dark\:text-slate-300 {
                color: #334155 !important;
            }
            .dark .ap-report-root .text-slate-500,
            .dark .ap-report-root .text-slate-400,
            .dark .ap-report-root .dark\:text-slate-400 {
                color: #475569 !important;
            }
            .dark .ap-report-root .text-emerald-600,
            .dark .ap-report-root .dark\:text-emerald-400 {
                color: #047857 !important;
            }
            .dark .ap-report-root .text-rose-600,
            .dark .ap-report-root .text-rose-500,
            .dark .ap-report-root .dark\:text-rose-400 {
                color: #BE123C !important;
            }
            .dark .ap-report-root .text-amber-600,
            .dark .ap-report-root .text-amber-500,
            .dark .ap-report-root .dark\:text-amber-400 {
                color: #B45309 !important;
            }
            .dark .ap-report-root .text-sky-600,
            .dark .ap-report-root .dark\:text-sky-400 {
                color: #0369A1 !important;
            }

            /* Sign-off footer stays with the statement */
            .ap-print-footer {
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                gap: 16px !important;
                margin: 10px 0 0 0 !important;
                padding: 8px 0 0 0 !important;
                border-top: 1px solid #CBD5E1 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
        }
    </style>
    @endpush

    <div class="ap-report-root">
        {{-- Print-Only Official Statement Letterhead WITH Company Logo --}}
        <div class="ap-print-only ap-print-letterhead">
            <div style="display: flex; align-items: center; gap: 12px;">
                <img src="{{ asset('assets/logo/logo-main.png') }}"
                     alt="Blue Zone Pharmaceuticals"
                     style="height: 46px; width: auto; object-fit: contain;"
                     onerror="this.onerror=null; this.src='{{ asset('assets/logo/logo-light.png') }}';">
                <div>
                    <div style="font-size: 13pt; font-weight: 900; color: #1F4E78; letter-spacing: 0.02em;">
                        Blue Zone Pharmaceuticals
                    </div>
                    <div style="font-size: 8pt; color: var(--color-text-secondary); font-weight: 600;">
                        {{ $isAr ? 'كشف حساب الموردين والذمم الدائنة' : 'ACCOUNT PAYABLE & SUPPLIER STATEMENT' }}
                    </div>
                </div>
            </div>
            <div style="text-align: {{ $isAr ? 'left' : 'right' }}; font-size: 7.8pt; color: var(--color-text-secondary); line-height: 1.5; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">
                <div><strong>{{ $isAr ? 'تاريخ الإصدار:' : 'Statement Date:' }}</strong> {{ now()->format('Y-m-d H:i') }}</div>
                <div><strong>{{ $isAr ? 'العملة:' : 'Currency:' }}</strong> {{ $currencyCode }}</div>
                <div><strong>{{ $isAr ? 'أعده:' : 'Prepared By:' }}</strong> {{ auth()->user()?->name ?? 'Finance Dept.' }}</div>
            </div>
        </div>

        {{-- Print-Only Supplier & Period Summary Box --}}
        <div class="ap-print-only ap-print-meta-box">
            <div style="font-size: 8.2pt; line-height: 1.55;">
                <div style="font-size: 7pt; font-weight: 800; text-transform: uppercase; color: #1F4E78; letter-spacing: 0.06em;">
                    {{ $isAr ? 'بيانات المورد / الحساب' : 'Statement For' }}
                </div>
                <div style="font-size: 10.5pt; font-weight: 900; color: var(--color-text-primary);">
                    {{ $supplier['name'] }}
                </div>
                @if($supplier['code'])
                    <div style="color: var(--color-text-secondary); font-size: 7.8pt;">{{ $supplier['code'] }}</div>
                @endif
                @if($supplier['phone'] || $supplier['email'])
                    <div style="color: var(--color-text-secondary); font-size: 7.8pt;">
                        {{ $supplier['phone'] }} {{ $supplier['phone'] && $supplier['email'] ? '·' : '' }} {{ $supplier['email'] }}
                    </div>
                @endif
                @if($supplier['address'] || $supplier['city'])
                    <div style="color: var(--color-text-secondary); font-size: 7.8pt;">
                        {{ trim(($supplier['address'] ?? '') . ' ' . ($supplier['city'] ?? '')) }}
                    </div>
                @endif
            </div>
            <div style="font-size: 8pt; line-height: 1.6; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; text-align: {{ $isAr ? 'left' : 'right' }};">
                <div><strong>{{ $isAr ? 'الفترة من:' : 'From Date:' }}</strong> {{ $period['from'] }} &nbsp;|&nbsp; <strong>{{ $isAr ? 'إلى:' : 'To Date:' }}</strong> {{ $period['to'] }}</div>
                <div><strong>{{ $isAr ? 'رصيد أول المدة:' : 'Opening Balance:' }}</strong> {{ number_format($totals['opening_balance'], 2) }} {{ $currencyCode }}</div>
                <div style="font-size: 9pt; color: #1F4E78;"><strong>{{ $isAr ? 'الرصيد الختامي:' : 'Closing Balance:' }}</strong> {{ number_format($totals['closing_balance'], 2) }} {{ $currencyCode }}</div>
            </div>
        </div>

        {{-- Top Command Banner (Screen Only) --}}
        <div class="card no-print mb-6 p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-gradient-to-r from-[#1F4E78]/10 via-sky-500/5 to-emerald-500/10">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-xl bg-[#1F4E78] text-white flex items-center justify-center text-xl shadow-md">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                    <div>
                        <h2 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white m-0">
                            {{ $pageTitle }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0 mt-1">
                            Blue Zone Pharmaceuticals &middot; {{ $pageSubtitle }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('admin.finance.ap-statement.export', request()->query()) }}"
                       class="btn btn-primary text-xs font-bold px-4 py-2.5 inline-flex items-center gap-2"
                       style="background: linear-gradient(135deg, #1F4E78, #10B981); border: none;">
                        <i class="fa-solid fa-file-excel"></i>
                        <span>{{ $isAr ? 'تصدير Excel بالمعادلات (.xlsx)' : 'Export Excel (.xlsx with Formulas)' }}</span>
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-secondary text-xs font-bold px-4 py-2.5 inline-flex items-center gap-2">
                        <i class="fa-solid fa-print text-sky-500"></i>
                        <span>{{ $isAr ? 'طباعة كشف الحساب باللوجو' : 'Print Statement (with Logo)' }}</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Filter Toolbar (Screen Only) --}}
        <div class="card no-print mb-6 p-4 sm:p-5 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <form action="{{ route('admin.finance.ap-statement') }}" method="GET" id="apStatementFilterForm">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div class="lg:col-span-1">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ $isAr ? 'اسم الشركة' : 'Company Name' }}
                        </label>
                        <input type="text" value="Blue Zone Pharmaceuticals" class="form-input text-sm w-full bg-slate-100 dark:bg-slate-800/60" readonly>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ $isAr ? 'المورد (يمكن اختيار الكل)' : 'Supplier (Can Select All)' }}
                        </label>
                        <select name="supplier_id" class="form-select text-sm w-full" onchange="this.form.submit()">
                            <option value="all" {{ $filters['supplier_id'] === 'all' ? 'selected' : '' }}>
                                {{ $isAr ? '— جميع الموردين (All Suppliers) —' : '— All Suppliers (Consolidated AP) —' }}
                            </option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ (string) $filters['supplier_id'] === (string) $s->id ? 'selected' : '' }}>
                                    {{ $isAr ? ($s->name_ar ?: $s->name_en) : ($s->name_en ?: $s->name_ar) }}{{ $s->code ? ' (' . $s->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ $isAr ? 'الفترة الجاهزة' : 'Quick Period' }}
                        </label>
                        <select name="range" id="apRangeSelect" class="form-select text-sm w-full" onchange="clearApCustomDatesAndSubmit()">
                            <option value="this_month" {{ $filters['range'] === 'this_month' ? 'selected' : '' }}>{{ $isAr ? 'هذا الشهر' : 'This Month' }}</option>
                            <option value="last_month" {{ $filters['range'] === 'last_month' ? 'selected' : '' }}>{{ $isAr ? 'الشهر الماضي' : 'Last Month' }}</option>
                            <option value="last_7_days" {{ $filters['range'] === 'last_7_days' ? 'selected' : '' }}>{{ $isAr ? 'آخر 7 أيام' : 'Last 7 Days' }}</option>
                            <option value="last_30_days" {{ $filters['range'] === 'last_30_days' ? 'selected' : '' }}>{{ $isAr ? 'آخر 30 يوم' : 'Last 30 Days' }}</option>
                            <option value="this_quarter" {{ $filters['range'] === 'this_quarter' ? 'selected' : '' }}>{{ $isAr ? 'هذا الربع' : 'This Quarter' }}</option>
                            <option value="year_to_date" {{ $filters['range'] === 'year_to_date' ? 'selected' : '' }}>{{ $isAr ? 'من بداية السنة' : 'Year to Date' }}</option>
                            <option value="all_time" {{ $filters['range'] === 'all_time' ? 'selected' : '' }}>{{ $isAr ? 'كل الفترات' : 'All Time' }}</option>
                            <option value="custom" {{ $filters['range'] === 'custom' ? 'selected' : '' }}>{{ $isAr ? 'فترة مخصصة' : 'Custom Range' }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ $isAr ? 'من تاريخ (From Date)' : 'From Date' }}
                        </label>
                        <input type="date" name="from" id="apFromInput" value="{{ $filters['from'] }}" class="form-input text-sm w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ $isAr ? 'إلى تاريخ (To Date)' : 'To Date' }}
                        </label>
                        <input type="date" name="to" id="apToInput" value="{{ $filters['to'] }}" class="form-input text-sm w-full font-mono">
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn btn-primary text-xs font-bold px-4 py-2.5">
                        <i class="fa-solid fa-filter mr-1 ml-1"></i>
                        {{ $isAr ? 'تطبيق' : 'Apply' }}
                    </button>
                    <a href="{{ route('admin.finance.ap-statement') }}" class="btn btn-secondary text-xs font-bold px-3 py-2.5" title="{{ $isAr ? 'إعادة ضبط' : 'Reset' }}">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>

                <div class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-3 gap-3 items-center text-xs">
                    <div class="inline-flex items-center gap-2">
                        <span class="text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $isAr ? 'نوع الحركة:' : 'Transaction Type:' }}</span>
                        <select name="type" class="form-select text-xs py-1 px-2 flex-1" onchange="this.form.submit()">
                            <option value="all" {{ $filters['type'] === 'all' ? 'selected' : '' }}>{{ $isAr ? 'جميع الحركات' : 'All Transactions' }}</option>
                            <option value="bill" {{ $filters['type'] === 'bill' ? 'selected' : '' }}>{{ $isAr ? 'فواتير المشتريات (Credit)' : 'Purchase Invoices (Credit)' }}</option>
                            <option value="payment" {{ $filters['type'] === 'payment' ? 'selected' : '' }}>{{ $isAr ? 'سداد الموردين (Debit)' : 'Supplier Payments (Debit)' }}</option>
                            <option value="payment_entry" {{ $filters['type'] === 'payment_entry' ? 'selected' : '' }}>{{ $isAr ? 'سندات الصرف (Debit)' : 'Payment Vouchers (Debit)' }}</option>
                            <option value="direct_payment" {{ $filters['type'] === 'direct_payment' ? 'selected' : '' }}>{{ $isAr ? 'سداد مباشر للفواتير' : 'Direct Bill Settlements' }}</option>
                            <option value="debit_note" {{ $filters['type'] === 'debit_note' ? 'selected' : '' }}>{{ $isAr ? 'مرتجعات / إشعارات مدينة' : 'Purchase Returns / Debit Notes' }}</option>
                        </select>
                    </div>

                    <div>
                        <input type="text" name="search" value="{{ $filters['search'] }}"
                               placeholder="{{ $isAr ? 'بحث برقم المستند أو المورد...' : 'Search Document No. or Supplier...' }}"
                               class="form-input text-xs w-full py-1.5">
                    </div>

                    <div class="text-slate-500 dark:text-slate-400 font-mono {{ $isAr ? 'sm:text-left' : 'sm:text-right' }}">
                        {{ $isAr ? 'العملة:' : 'Currency:' }} <strong class="text-slate-800 dark:text-slate-200">{{ $currencyCode }}</strong>
                        | {{ $isAr ? 'الأساس: إجمالي الفاتورة شامل الضريبة' : 'Basis: Gross Bill Incl. VAT' }}
                    </div>
                </div>
            </form>
        </div>

        {{-- KPI Summary Strip --}}
        <div class="ap-kpi-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'رصيد أول المدة (Opening)' : 'Opening Balance' }}
                </div>
                <div class="text-xl font-black text-slate-900 dark:text-white font-mono mt-1.5">
                    {{ number_format($totals['opening_balance'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencyCode }}</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                    {{ $isAr ? 'قبل' : 'Before' }} {{ $period['from'] }}
                </div>
            </div>

            <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'إجمالي الدائن (المشتريات)' : 'Period Credit (Billed)' }}
                </div>
                <div class="text-xl font-black text-sky-600 dark:text-sky-400 font-mono mt-1.5">
                    {{ number_format($totals['period_credit'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencyCode }}</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                    {{ $period['from'] }} &rarr; {{ $period['to'] }}
                </div>
            </div>

            <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'إجمالي المدين (المدفوع والمرتجعات)' : 'Period Debit (Paid & Returned)' }}
                </div>
                <div class="text-xl font-black text-emerald-600 dark:text-emerald-400 font-mono mt-1.5">
                    {{ number_format($totals['period_debit'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencyCode }}</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                    {{ number_format($totals['transaction_count']) }} {{ $isAr ? 'حركة بالفترة' : 'transactions' }}
                </div>
            </div>

            <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'الرصيد الختامي (Closing AP)' : 'Closing Balance' }}
                </div>
                <div class="text-xl font-black {{ $totals['closing_balance'] > 0 ? 'text-amber-600 dark:text-amber-400' : ($totals['closing_balance'] < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white') }} font-mono mt-1.5">
                    {{ number_format($totals['closing_balance'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencyCode }}</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    @if($totals['closing_balance'] > 0)
                        {{ $isAr ? 'مستحق للموردين (دائن)' : 'Net Payable Due' }}
                    @elseif($totals['closing_balance'] < 0)
                        {{ $isAr ? 'رصيد مدين / دفعة مقدمة للمورد' : 'Supplier Debit / Advance' }}
                    @else
                        {{ $isAr ? 'الحساب مسدد بالكامل' : 'Settled in Full' }}
                    @endif
                </div>
            </div>
        </div>

        {{-- AP Aging Analysis Bar (FIFO as of To Date) --}}
        <div class="card ap-aging-card mb-5 p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="text-xs font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-sky-500"></i>
                    <span>{{ $isAr ? 'تحليل أعمار المستحقات (AP Aging — FIFO)' : 'Accounts Payable Aging Summary (FIFO)' }}</span>
                </div>
                <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'حتى تاريخ:' : 'As of' }} {{ $period['to'] }}
                </div>
            </div>
            <div class="ap-aging-grid grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs">
                <div class="p-2.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-900/15 border border-emerald-200 dark:border-emerald-800/60">
                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">{{ $isAr ? '0 – 30 يوم (جاري)' : '0–30 Days (Current)' }}</div>
                    <div class="text-sm font-black font-mono text-emerald-600 dark:text-emerald-400 mt-0.5">{{ number_format($aging['bucket_0_30'], 2) }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-sky-50/60 dark:bg-sky-900/15 border border-sky-200 dark:border-sky-800/60">
                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">{{ $isAr ? '31 – 60 يوم' : '31–60 Days' }}</div>
                    <div class="text-sm font-black font-mono text-sky-600 dark:text-sky-400 mt-0.5">{{ number_format($aging['bucket_31_60'], 2) }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-900/15 border border-amber-200 dark:border-amber-800/60">
                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">{{ $isAr ? '61 – 90 يوم' : '61–90 Days' }}</div>
                    <div class="text-sm font-black font-mono text-amber-600 dark:text-amber-400 mt-0.5">{{ number_format($aging['bucket_61_90'], 2) }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-rose-50/60 dark:bg-rose-900/15 border border-rose-200 dark:border-rose-800/60">
                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">{{ $isAr ? '+90 يوم (متأخر)' : '90+ Days (Overdue)' }}</div>
                    <div class="text-sm font-black font-mono text-rose-600 dark:text-rose-400 mt-0.5">{{ number_format($aging['bucket_90_plus'], 2) }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">{{ $isAr ? 'دفعات مقدمة / مدين' : 'Unapplied Debit' }}</div>
                    <div class="text-sm font-black font-mono text-slate-800 dark:text-slate-200 mt-0.5">{{ number_format($aging['unapplied_debit'], 2) }}</div>
                </div>
            </div>
        </div>

        @if($totals['is_filtered_subset'])
            <div class="mb-4 p-3 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300 flex items-center gap-2 no-print">
                <i class="fa-solid fa-circle-info text-amber-500"></i>
                <span>
                    {{ $isAr
                        ? 'ملاحظة: أنت تقوم بتصفية جزء من الحركات (بنوع الحركة أو البحث)، لذلك الرصيد المتحرك في الجدول يعكس الحركات المعروضة فقط، بينما الكروت العلوية تعرض الرصيد المحاسبي الكامل.'
                        : 'Notice: You are viewing a filtered subset of transactions (by type or search). The table running balance reflects the displayed subset, while Closing Balance KPI reflects the full ledger.' }}
                </span>
            </div>
        @endif

        {{-- Primary 7-Column AP & Supplier Statement Table --}}
        <div class="card ap-table-card mb-6 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden bg-white dark:bg-[#062B49] shadow-sm">
            <div class="ap-sheet-banner px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                <span class="font-extrabold text-sm tracking-wide">
                    ACCOUNT PAYABLE &amp; SUPPLIER STATEMENT &mdash; {{ $supplier['name'] }}
                </span>
                <span class="text-xs font-mono opacity-95">
                    {{ $period['from'] }} &rarr; {{ $period['to'] }} ({{ $period['days'] }} {{ $isAr ? 'يوم' : 'days' }})
                </span>
            </div>

            <div class="overflow-x-auto ap-table-scroll">
                <table class="w-full text-left border-collapse ap-sheet-table ap-sheet-main">
                    <thead>
                        <tr class="ap-sheet-header">
                            <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'التاريخ' : 'Date' }}</th>
                            <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'رقم المستند' : 'Document No.' }}</th>
                            <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'نوع الحركة' : 'Type' }}</th>
                            <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'المورد' : 'Supplier' }}</th>
                            <th class="text-right">{{ $isAr ? 'مدين (Debit)' : 'Debit' }}</th>
                            <th class="text-right">{{ $isAr ? 'دائن (Credit)' : 'Credit' }}</th>
                            <th class="text-right">{{ $isAr ? 'الرصيد المتحرك' : 'Running Balance' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @if(! $totals['is_filtered_subset'])
                            <tr class="ap-sheet-opening">
                                <td class="font-mono num-cell">{{ $period['from'] }}</td>
                                <td class="font-mono">OPENING</td>
                                <td>{{ $isAr ? 'رصيد أول المدة' : 'Opening Balance' }}</td>
                                <td>{{ $supplier['name'] }}</td>
                                <td class="text-right font-mono num-cell">{{ $totals['opening_balance'] < 0 ? number_format(abs($totals['opening_balance']), 2) : '0.00' }}</td>
                                <td class="text-right font-mono num-cell">{{ $totals['opening_balance'] > 0 ? number_format($totals['opening_balance'], 2) : '0.00' }}</td>
                                <td class="text-right font-mono num-cell font-black">{{ number_format($totals['opening_balance'], 2) }}</td>
                            </tr>
                        @endif

                        @forelse($rows as $row)
                            @php
                                $badgeClass = match ($row['type_code']) {
                                    'bill' => 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-500/20',
                                    'debit_note' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-500/20',
                                    'direct_payment' => 'bg-teal-500/10 text-teal-700 dark:text-teal-300 border-teal-500/20',
                                    'payment_entry' => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/20',
                                    default => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/20',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="font-mono num-cell text-slate-700 dark:text-slate-300">{{ $row['date'] }}</td>
                                <td class="font-mono font-semibold text-slate-900 dark:text-white">{{ $row['document_no'] }}</td>
                                <td>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
                                        {{ $isAr ? $row['type_ar'] : $row['type_en'] }}
                                    </span>
                                </td>
                                <td class="font-semibold text-slate-800 dark:text-slate-200">{{ $row['supplier_name'] }}</td>
                                <td class="text-right font-mono num-cell {{ $row['debit'] > 0 ? 'font-bold text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                    {{ number_format($row['debit'], 2) }}
                                </td>
                                <td class="text-right font-mono num-cell {{ $row['credit'] > 0 ? 'font-bold text-slate-900 dark:text-white' : 'text-slate-400' }}">
                                    {{ number_format($row['credit'], 2) }}
                                </td>
                                <td class="text-right font-mono num-cell font-bold {{ $row['running_balance'] > 0 ? 'text-amber-600 dark:text-amber-400' : ($row['running_balance'] < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-800 dark:text-slate-200') }}">
                                    {{ number_format($row['running_balance'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-slate-500 dark:text-slate-400">
                                    {{ $isAr ? 'لا توجد فواتير مشتريات أو سداد خلال الفترة المحددة.' : 'No purchase invoices or payments recorded during the selected period.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="ap-sheet-total">
                            <td colspan="4" class="{{ $isAr ? 'text-right' : 'text-left' }}">
                                {{ $isAr ? 'إجمالي حركات الفترة والرصيد الختامي (Closing Balance)' : 'Period Totals & Closing Balance' }}
                            </td>
                            <td class="text-right font-mono num-cell">{{ number_format($totals['period_debit'], 2) }}</td>
                            <td class="text-right font-mono num-cell">{{ number_format($totals['period_credit'], 2) }}</td>
                            <td class="text-right font-mono num-cell">
                                {{ number_format($totals['is_filtered_subset'] ? ($totals['period_credit'] - $totals['period_debit']) : $totals['closing_balance'], 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="px-5 py-2.5 bg-slate-50 dark:bg-slate-900/40 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono text-slate-600 dark:text-slate-400">
                <div>
                    Running Balance = Previous Balance + Credit &minus; Debit
                </div>
                <div>
                    Closing ({{ number_format($totals['closing_balance'], 2) }}) = Opening ({{ number_format($totals['opening_balance'], 2) }}) + Credit ({{ number_format($totals['period_credit'], 2) }}) &minus; Debit ({{ number_format($totals['period_debit'], 2) }})
                </div>
            </div>
        </div>

        {{-- Per-Supplier AP Summary (Shown when All Suppliers is selected) --}}
        @if($supplier['is_all'] && count($supplierSummaries) > 0)
            <div class="card no-print mb-6 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] p-5">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white m-0 flex items-center gap-2">
                            <i class="fa-solid fa-truck-field text-sky-500"></i>
                            <span>{{ $isAr ? 'ملخص أرصدة الموردين (Per-Supplier AP Summary)' : 'Per-Supplier AP Balance Summary' }}</span>
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0 mt-0.5">
                            {{ count($supplierSummaries) }} {{ $isAr ? 'مورد له حركة أو رصيد' : 'suppliers with activity or balance' }}
                        </p>
                    </div>
                    <button type="button" onclick="document.getElementById('perSupplierSummaryWrap').classList.toggle('hidden')"
                            class="btn btn-secondary text-xs font-bold px-3.5 py-2 no-print">
                        <i class="fa-solid fa-table-list mr-1 ml-1"></i>
                        {{ $isAr ? 'عرض / إخفاء ملخص الموردين' : 'Toggle Supplier Summary' }}
                    </button>
                </div>

                <div id="perSupplierSummaryWrap" class="overflow-x-auto ap-table-scroll">
                    <table class="w-full text-xs border-collapse ap-sheet-table">
                        <thead>
                            <tr class="ap-sheet-header">
                                <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'المورد' : 'Supplier' }}</th>
                                <th class="text-right">{{ $isAr ? 'رصيد أول المدة' : 'Opening Balance' }}</th>
                                <th class="text-right">{{ $isAr ? 'دائن الفترة' : 'Period Credit' }}</th>
                                <th class="text-right">{{ $isAr ? 'مدين الفترة' : 'Period Debit' }}</th>
                                <th class="text-right">{{ $isAr ? 'الرصيد الختامي' : 'Closing Balance' }}</th>
                                <th class="text-center no-print">{{ $isAr ? 'كشف حساب' : 'Statement' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($supplierSummaries as $cs)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30">
                                    <td class="font-bold text-slate-900 dark:text-white">
                                        {{ $cs['supplier_name'] }}
                                        @if($cs['supplier_code'])
                                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-normal">{{ $cs['supplier_code'] }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-mono num-cell">{{ number_format($cs['opening_balance'], 2) }}</td>
                                    <td class="text-right font-mono num-cell text-sky-600 dark:text-sky-400">{{ number_format($cs['period_credit'], 2) }}</td>
                                    <td class="text-right font-mono num-cell text-emerald-600 dark:text-emerald-400">{{ number_format($cs['period_debit'], 2) }}</td>
                                    <td class="text-right font-mono num-cell font-black {{ $cs['closing_balance'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ number_format($cs['closing_balance'], 2) }} {{ $currencyCode }}
                                    </td>
                                    <td class="text-center no-print">
                                        @if($cs['supplier_id'])
                                            <a href="{{ route('admin.finance.ap-statement', array_merge(request()->query(), ['supplier_id' => $cs['supplier_id']])) }}"
                                               class="text-sky-600 dark:text-sky-400 hover:underline font-bold">
                                                {{ $isAr ? 'فتح الكشف' : 'View' }} &rarr;
                                            </a>
                                        @else
                                            <span class="text-slate-400">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Accounting Reconciliation & Audit Panel --}}
        <div class="card ap-recon-card no-print border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <h3 class="text-sm font-black text-slate-900 dark:text-white m-0 flex items-center gap-2">
                    <i class="fa-solid fa-shield-check {{ $recon['is_balanced'] ? 'text-emerald-500' : 'text-amber-500' }}"></i>
                    <span>{{ $isAr ? 'المطابقة المحاسبية وسلامة كشف الحساب (AP Reconciliation)' : 'AP Ledger Integrity & Reconciliation Audit' }}</span>
                </h3>
                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold {{ $recon['is_balanced'] ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400' }}">
                    {{ $recon['is_balanced'] ? ($isAr ? 'متطابق 100% — بدون فجوات' : '100% Balanced — Zero Variance') : ($isAr ? 'تنبيه مطابقة' : 'Variance Detected') }}
                </span>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                    <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'سندات سداد مسجلة (FT)' : 'Explicit Payments (FT)' }}</div>
                    <div class="font-black font-mono text-slate-900 dark:text-white mt-1">{{ number_format($recon['explicit_payment_total'], 2) }} ({{ $recon['explicit_payment_count'] }})</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                    <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'سندات صرف غير مكررة' : 'Un-mirrored Payment Vouchers' }}</div>
                    <div class="font-black font-mono text-slate-900 dark:text-white mt-1">{{ number_format($recon['payment_entry_total'], 2) }} ({{ $recon['payment_entry_count'] }})</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                    <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'سداد مباشر (فواتير مدفوعة)' : 'Direct Settled Bills' }}</div>
                    <div class="font-black font-mono text-teal-600 dark:text-teal-400 mt-1">{{ number_format($recon['implicit_paid_total'], 2) }} ({{ $recon['implicit_paid_count'] }})</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                    <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'مرتجعات وإشعارات مدينة' : 'Purchase Returns / Debit Notes' }}</div>
                    <div class="font-black font-mono text-rose-600 dark:text-rose-400 mt-1">{{ number_format($recon['debit_note_total'], 2) }} ({{ $recon['debit_note_count'] }})</div>
                </div>
            </div>
        </div>

        {{-- Print-Only Official Sign-Off Footer --}}
        <div class="ap-print-only ap-print-footer">
            <div>
                <div style="font-size: 7.5pt; font-weight: 700; color: var(--color-text-secondary); text-transform: uppercase;">
                    {{ $isAr ? 'إعداد المحاسب (Prepared By)' : 'Prepared By (Accounts Payable)' }}
                </div>
                <div style="margin-top: 24px; border-top: 1px solid #94A3B8; padding-top: 3px; font-size: 7.5pt; color: var(--color-text-secondary);">
                    {{ auth()->user()?->name ?? '' }}
                </div>
            </div>
            <div>
                <div style="font-size: 7.5pt; font-weight: 700; color: var(--color-text-secondary); text-transform: uppercase;">
                    {{ $isAr ? 'اعتماد المدير المالي (Finance Manager)' : 'Approved By (Finance Manager)' }}
                </div>
                <div style="margin-top: 24px; border-top: 1px solid #94A3B8; padding-top: 3px; font-size: 7.5pt; color: #64748B;">
                    {{ $isAr ? 'التوقيع والختم' : 'Signature & Stamp' }}
                </div>
            </div>
            <div>
                <div style="font-size: 7.5pt; font-weight: 700; color: var(--color-text-secondary); text-transform: uppercase;">
                    {{ $isAr ? 'مطابقة واستلام المورد (Supplier Confirmation)' : 'Supplier Balance Confirmation' }}
                </div>
                <div style="margin-top: 24px; border-top: 1px solid #94A3B8; padding-top: 3px; font-size: 7.5pt; color: #64748B;">
                    {{ $isAr ? 'الاسم والتوقيع والتاريخ' : 'Name, Signature & Date' }}
                </div>
            </div>
        </div>
    </div>

    <script>
        function clearApCustomDatesAndSubmit() {
            const range = document.getElementById('apRangeSelect').value;
            if (range !== 'custom') {
                document.getElementById('apFromInput').value = '';
                document.getElementById('apToInput').value = '';
                document.getElementById('apStatementFilterForm').submit();
            }
        }
    </script>
</x-layouts.admin>
