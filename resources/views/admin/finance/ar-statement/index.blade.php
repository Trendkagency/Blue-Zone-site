@php
    $isAr = app()->getLocale() === 'ar';
    $pageTitle = $isAr ? 'الذمم المدينة وكشف حساب العملاء (AR Statement)' : 'Accounts Receivable & Customer Statement';
    $pageSubtitle = $isAr
        ? 'كشف حساب تفصيلي للعملاء يشمل رصيد أول المدة، كافة الفواتير والتحصيلات، الرصيد المتحرك، وأعمار الديون'
        : 'Detailed customer statement with opening balance, every invoice & payment transaction, running balance & FIFO aging';
    $rows = $report['rows'];
    $totals = $report['totals'];
    $customer = $report['customer'];
    $period = $report['period'];
    $aging = $report['aging'];
    $recon = $report['reconciliation'];
    $customerSummaries = $report['customer_summaries'];
@endphp

<x-layouts.admin
    :pageTitle="$pageTitle"
    :pageSubtitle="$pageSubtitle"
    :breadcrumbs="[
        ($isAr ? 'المالية' : 'Finance') => route('admin.finance.dashboard'),
        $pageTitle => route('admin.finance.ar-statement'),
    ]"
>
    @push('styles')
    <style>
        .ar-sheet-table th,
        .ar-sheet-table td {
            padding: 0.6rem 0.75rem;
            font-size: 0.8125rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
        }
        .ar-sheet-banner {
            background-color: #1F4E78;
            color: #FFFFFF;
        }
        .ar-sheet-header th {
            background-color: #D9E1F2;
            color: #0F172A;
            font-weight: 800;
            border-bottom: 2px solid #94A3B8;
            white-space: nowrap;
        }
        .dark .ar-sheet-header th {
            background-color: #0F3558;
            color: #E2E8F0;
            border-bottom-color: #334155;
        }
        .ar-sheet-opening td {
            background-color: #F1F5F9;
            color: #1E293B;
            font-weight: 700;
            font-style: italic;
        }
        .dark .ar-sheet-opening td {
            background-color: rgba(15, 53, 88, 0.45);
            color: #E2E8F0;
        }
        .ar-sheet-total td {
            background-color: #D9E1F2;
            color: #0F172A;
            font-weight: 800;
            border-top: 2px solid #64748B;
            border-bottom: 3px double #1F4E78;
        }
        .dark .ar-sheet-total td {
            background-color: #0F3558;
            color: #F8FAFC;
            border-top-color: #475569;
            border-bottom-color: #38BDF8;
        }
        .ar-print-only {
            display: none;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 9mm 9mm 11mm 9mm;
            }

            html,
            body {
                background: #FFFFFF !important;
                color: #0F172A !important;
                font-size: 8.8pt !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print,
            .page-header,
            .admin-sidebar,
            .admin-sidebar-backdrop,
            .admin-header {
                display: none !important;
            }

            .ar-print-only {
                display: block !important;
            }

            .ar-print-letterhead {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 14px !important;
                padding-bottom: 10px !important;
                margin-bottom: 10px !important;
                border-bottom: 2.5px solid #1F4E78 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            .ar-print-meta-box {
                display: grid !important;
                grid-template-columns: 1.25fr 1fr !important;
                gap: 10px !important;
                margin-bottom: 10px !important;
                padding: 8px 10px !important;
                background: #F8FAFC !important;
                border: 1px solid #CBD5E1 !important;
                border-radius: 6px !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            .card,
            .dark .card {
                background: #FFFFFF !important;
                color: #0F172A !important;
                box-shadow: none !important;
                border: 1px solid #CBD5E1 !important;
                border-radius: 6px !important;
            }

            .ar-table-card,
            .ar-table-scroll,
            .overflow-x-auto,
            .overflow-hidden {
                overflow: visible !important;
                max-width: 100% !important;
            }

            .ar-kpi-grid {
                display: grid !important;
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 6px !important;
                margin-bottom: 9px !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .ar-kpi-grid .card {
                padding: 6px 8px !important;
                background: #F8FAFC !important;
            }
            .ar-kpi-grid .text-xl {
                font-size: 10.5pt !important;
                line-height: 1.2 !important;
                margin-top: 2px !important;
            }
            .ar-kpi-grid .text-\[11px\] {
                font-size: 6.8pt !important;
            }

            .ar-aging-card {
                padding: 7px 9px !important;
                margin-bottom: 9px !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .ar-aging-grid {
                display: grid !important;
                grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
                gap: 5px !important;
            }
            .ar-aging-grid > div {
                padding: 5px 6px !important;
                background: #F8FAFC !important;
                border-color: #CBD5E1 !important;
                border-radius: 4px !important;
            }

            .ar-sheet-banner {
                background-color: #1F4E78 !important;
                color: #FFFFFF !important;
                padding: 6px 10px !important;
                border-radius: 5px 5px 0 0 !important;
            }
            .ar-sheet-banner span {
                color: #FFFFFF !important;
                opacity: 1 !important;
            }

            .ar-sheet-table {
                width: 100% !important;
                border-collapse: collapse !important;
                table-layout: auto !important;
            }
            .ar-sheet-table thead {
                display: table-header-group !important;
            }
            .ar-sheet-table tfoot {
                display: table-row-group !important;
            }
            .ar-sheet-table tr {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .ar-sheet-table th {
                white-space: normal !important;
                font-size: 7.4pt !important;
                padding: 5px 4px !important;
                border: 1px solid #94A3B8 !important;
            }
            .ar-sheet-table td {
                font-size: 7.8pt !important;
                padding: 4.5px 4px !important;
                border-bottom: 1px solid #CBD5E1 !important;
                border-left: 1px solid #E2E8F0 !important;
                border-right: 1px solid #E2E8F0 !important;
                font-variant-numeric: tabular-nums !important;
            }
            .ar-sheet-table td.num-cell {
                white-space: nowrap !important;
            }

            .ar-sheet-header th,
            .dark .ar-sheet-header th {
                background-color: #D9E1F2 !important;
                color: #0F172A !important;
                border-bottom: 2px solid #1F4E78 !important;
            }
            .ar-sheet-opening td,
            .dark .ar-sheet-opening td {
                background-color: #F1F5F9 !important;
                color: #0F172A !important;
            }
            .ar-sheet-total td,
            .dark .ar-sheet-total td {
                background-color: #D9E1F2 !important;
                color: #0F172A !important;
                font-weight: 800 !important;
                border-top: 2px solid #475569 !important;
                border-bottom: 3px double #1F4E78 !important;
            }
            .ar-sheet-table tbody tr:nth-child(even) td {
                background-color: #F8FAFC !important;
            }

            /* Dark mode ink overrides */
            .dark .ar-report-root .text-slate-900,
            .dark .ar-report-root .dark\:text-white,
            .dark .ar-report-root .dark\:text-slate-200 {
                color: #0F172A !important;
            }
            .dark .ar-report-root .text-slate-700,
            .dark .ar-report-root .dark\:text-slate-300 {
                color: #334155 !important;
            }
            .dark .ar-report-root .text-slate-500,
            .dark .ar-report-root .text-slate-400,
            .dark .ar-report-root .dark\:text-slate-400 {
                color: #475569 !important;
            }
            .dark .ar-report-root .text-emerald-600,
            .dark .ar-report-root .dark\:text-emerald-400 {
                color: #047857 !important;
            }
            .dark .ar-report-root .text-rose-600,
            .dark .ar-report-root .text-rose-500,
            .dark .ar-report-root .dark\:text-rose-400 {
                color: #BE123C !important;
            }
            .dark .ar-report-root .text-amber-600,
            .dark .ar-report-root .text-amber-500,
            .dark .ar-report-root .dark\:text-amber-400 {
                color: #B45309 !important;
            }
            .dark .ar-report-root .text-sky-600,
            .dark .ar-report-root .dark\:text-sky-400 {
                color: #0369A1 !important;
            }

            .ar-recon-card {
                padding: 8px 10px !important;
                margin-top: 8px !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            .ar-print-footer {
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                gap: 20px !important;
                margin-top: 16px !important;
                padding-top: 10px !important;
                border-top: 1px solid #CBD5E1 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
        }
    </style>
    @endpush

    <div class="ar-report-root">
        {{-- Print-Only Official Statement Letterhead WITH Company Logo --}}
        <div class="ar-print-only ar-print-letterhead">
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
                        {{ $isAr ? 'كشف حساب العملاء والذمم المدينة' : 'ACCOUNTS RECEIVABLE & CUSTOMER STATEMENT' }}
                    </div>
                </div>
            </div>
            <div style="text-align: {{ $isAr ? 'left' : 'right' }}; font-size: 7.8pt; color: var(--color-text-secondary); line-height: 1.5; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">
                <div><strong>{{ $isAr ? 'تاريخ الإصدار:' : 'Statement Date:' }}</strong> {{ now()->format('Y-m-d H:i') }}</div>
                <div><strong>{{ $isAr ? 'العملة:' : 'Currency:' }}</strong> {{ $currencyCode }}</div>
                <div><strong>{{ $isAr ? 'أعده:' : 'Prepared By:' }}</strong> {{ auth()->user()?->name ?? 'Finance Dept.' }}</div>
            </div>
        </div>

        {{-- Print-Only Customer & Period Summary Box --}}
        <div class="ar-print-only ar-print-meta-box">
            <div style="font-size: 8.2pt; line-height: 1.55;">
                <div style="font-size: 7pt; font-weight: 800; text-transform: uppercase; color: #1F4E78; letter-spacing: 0.06em;">
                    {{ $isAr ? 'بيانات العميل / الحساب' : 'Statement For' }}
                </div>
                <div style="font-size: 10.5pt; font-weight: 900; color: var(--color-text-primary);">
                    {{ $customer['name'] }}
                </div>
                @if($customer['phone'] || $customer['email'])
                    <div style="color: var(--color-text-secondary); font-size: 7.8pt;">
                        {{ $customer['phone'] }} {{ $customer['phone'] && $customer['email'] ? '·' : '' }} {{ $customer['email'] }}
                    </div>
                @endif
                @if($customer['address'] || $customer['city'])
                    <div style="color: var(--color-text-secondary); font-size: 7.8pt;">
                        {{ trim(($customer['address'] ?? '') . ' ' . ($customer['city'] ?? '')) }}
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
                        <i class="fa-solid fa-file-invoice-dollar"></i>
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
                    <a href="{{ route('admin.finance.ar-statement.export', request()->query()) }}"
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
            <form action="{{ route('admin.finance.ar-statement') }}" method="GET" id="arStatementFilterForm">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ $isAr ? 'العميل (يمكن اختيار الكل)' : 'Customer (Can Select All)' }}
                        </label>
                        <select name="customer_id" class="form-select text-sm w-full" onchange="this.form.submit()">
                            <option value="all" {{ $filters['customer_id'] === 'all' ? 'selected' : '' }}>
                                {{ $isAr ? '— جميع العملاء (All Customers) —' : '— All Customers (Consolidated AR) —' }}
                            </option>
                            <option value="guest" {{ $filters['customer_id'] === 'guest' ? 'selected' : '' }}>
                                {{ $isAr ? 'عملاء بدون حساب مسجل (Walk-in / Guest)' : 'Walk-in / Guest Customers Only' }}
                            </option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ (string) $filters['customer_id'] === (string) $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}{{ $c->phone ? ' (' . $c->phone . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ $isAr ? 'الفترة الجاهزة' : 'Quick Period' }}
                        </label>
                        <select name="range" id="arRangeSelect" class="form-select text-sm w-full" onchange="clearArCustomDatesAndSubmit()">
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
                        <input type="date" name="from" id="arFromInput" value="{{ $filters['from'] }}" class="form-input text-sm w-full font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ $isAr ? 'إلى تاريخ (To Date)' : 'To Date' }}
                        </label>
                        <input type="date" name="to" id="arToInput" value="{{ $filters['to'] }}" class="form-input text-sm w-full font-mono">
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn btn-primary text-xs font-bold px-4 py-2.5 flex-1">
                            <i class="fa-solid fa-filter mr-1 ml-1"></i>
                            {{ $isAr ? 'تطبيق' : 'Apply' }}
                        </button>
                        <a href="{{ route('admin.finance.ar-statement') }}" class="btn btn-secondary text-xs font-bold px-3 py-2.5" title="{{ $isAr ? 'إعادة ضبط' : 'Reset' }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    </div>
                </div>

                <div class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-3 gap-3 items-center text-xs">
                    <div class="inline-flex items-center gap-2">
                        <span class="text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $isAr ? 'نوع الحركة:' : 'Transaction Type:' }}</span>
                        <select name="type" class="form-select text-xs py-1 px-2 flex-1" onchange="this.form.submit()">
                            <option value="all" {{ $filters['type'] === 'all' ? 'selected' : '' }}>{{ $isAr ? 'جميع الحركات' : 'All Transactions' }}</option>
                            <option value="invoice" {{ $filters['type'] === 'invoice' ? 'selected' : '' }}>{{ $isAr ? 'فواتير المبيعات (Debit)' : 'Sales Invoices (Debit)' }}</option>
                            <option value="payment" {{ $filters['type'] === 'payment' ? 'selected' : '' }}>{{ $isAr ? 'سداد العملاء (Credit)' : 'Customer Payments (Credit)' }}</option>
                            <option value="collection" {{ $filters['type'] === 'collection' ? 'selected' : '' }}>{{ $isAr ? 'سندات التحصيل (Credit)' : 'Collection Receipts (Credit)' }}</option>
                            <option value="direct_payment" {{ $filters['type'] === 'direct_payment' ? 'selected' : '' }}>{{ $isAr ? 'سداد فوري للفواتير' : 'Direct Order Payments' }}</option>
                            <option value="credit_note" {{ $filters['type'] === 'credit_note' ? 'selected' : '' }}>{{ $isAr ? 'مرتجعات / إشعارات دائنة' : 'Sales Returns / Credit Notes' }}</option>
                        </select>
                    </div>

                    <div>
                        <input type="text" name="search" value="{{ $filters['search'] }}"
                               placeholder="{{ $isAr ? 'بحث برقم المستند أو العميل...' : 'Search Document No. or Customer...' }}"
                               class="form-input text-xs w-full py-1.5">
                    </div>

                    <div class="text-slate-500 dark:text-slate-400 font-mono {{ $isAr ? 'sm:text-left' : 'sm:text-right' }}">
                        {{ $isAr ? 'العملة:' : 'Currency:' }} <strong class="text-slate-800 dark:text-slate-200">{{ $currencyCode }}</strong>
                        | {{ $isAr ? 'الأساس: إجمالي الفاتورة شامل الضريبة' : 'Basis: Gross Invoice Incl. VAT' }}
                    </div>
                </div>
            </form>
        </div>

        {{-- KPI Summary Strip --}}
        <div class="ar-kpi-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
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
                    {{ $isAr ? 'إجمالي المدين (الفواتير)' : 'Period Debit (Invoiced)' }}
                </div>
                <div class="text-xl font-black text-sky-600 dark:text-sky-400 font-mono mt-1.5">
                    {{ number_format($totals['period_debit'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencyCode }}</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                    {{ $period['from'] }} &rarr; {{ $period['to'] }}
                </div>
            </div>

            <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'إجمالي الدائن (التحصيلات والمرتجعات)' : 'Period Credit (Collected)' }}
                </div>
                <div class="text-xl font-black text-emerald-600 dark:text-emerald-400 font-mono mt-1.5">
                    {{ number_format($totals['period_credit'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencyCode }}</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 font-mono">
                    {{ number_format($totals['transaction_count']) }} {{ $isAr ? 'حركة بالفترة' : 'transactions' }}
                </div>
            </div>

            <div class="card p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'الرصيد الختامي (Closing AR)' : 'Closing Balance' }}
                </div>
                <div class="text-xl font-black {{ $totals['closing_balance'] > 0 ? 'text-amber-600 dark:text-amber-400' : ($totals['closing_balance'] < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white') }} font-mono mt-1.5">
                    {{ number_format($totals['closing_balance'], 2) }} <span class="text-xs font-sans text-slate-400">{{ $currencyCode }}</span>
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    @if($totals['closing_balance'] > 0)
                        {{ $isAr ? 'مستحق التحصيل (مدين)' : 'Net Receivable Due' }}
                    @elseif($totals['closing_balance'] < 0)
                        {{ $isAr ? 'رصيد دائن / دفعة مقدمة للعميل' : 'Customer Credit / Advance' }}
                    @else
                        {{ $isAr ? 'الحساب مسدد بالكامل' : 'Settled in Full' }}
                    @endif
                </div>
            </div>
        </div>

        {{-- AR Aging Analysis Bar (FIFO as of To Date) --}}
        <div class="card ar-aging-card mb-5 p-4 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="text-xs font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-sky-500"></i>
                    <span>{{ $isAr ? 'تحليل أعمار الديون (AR Aging — FIFO)' : 'Accounts Receivable Aging Summary (FIFO)' }}</span>
                </div>
                <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                    {{ $isAr ? 'حتى تاريخ:' : 'As of' }} {{ $period['to'] }}
                </div>
            </div>
            <div class="ar-aging-grid grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs">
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
                    <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">{{ $isAr ? 'دفعات مقدمة / دائن' : 'Unapplied Credit' }}</div>
                    <div class="text-sm font-black font-mono text-slate-800 dark:text-slate-200 mt-0.5">{{ number_format($aging['unapplied_credit'], 2) }}</div>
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

        {{-- Primary 7-Column AR & Customer Statement Table --}}
        <div class="card ar-table-card mb-6 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden bg-white dark:bg-[#062B49] shadow-sm">
            <div class="ar-sheet-banner px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                <span class="font-extrabold text-sm tracking-wide">
                    ACCOUNTS RECEIVABLE &amp; Customer Statement &mdash; {{ $customer['name'] }}
                </span>
                <span class="text-xs font-mono opacity-95">
                    {{ $period['from'] }} &rarr; {{ $period['to'] }} ({{ $period['days'] }} {{ $isAr ? 'يوم' : 'days' }})
                </span>
            </div>

            <div class="overflow-x-auto ar-table-scroll">
                <table class="w-full text-left border-collapse ar-sheet-table">
                    <thead>
                        <tr class="ar-sheet-header">
                            <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'التاريخ' : 'Date' }}</th>
                            <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'رقم المستند' : 'Document No.' }}</th>
                            <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'نوع الحركة' : 'Type' }}</th>
                            <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'العميل' : 'Customer' }}</th>
                            <th class="text-right">{{ $isAr ? 'مدين (Debit)' : 'Debit' }}</th>
                            <th class="text-right">{{ $isAr ? 'دائن (Credit)' : 'Credit' }}</th>
                            <th class="text-right">{{ $isAr ? 'الرصيد المتحرك' : 'Running Balance' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @if(! $totals['is_filtered_subset'])
                            <tr class="ar-sheet-opening">
                                <td class="font-mono num-cell">{{ $period['from'] }}</td>
                                <td class="font-mono">OPENING</td>
                                <td>{{ $isAr ? 'رصيد أول المدة' : 'Opening Balance' }}</td>
                                <td>{{ $customer['name'] }}</td>
                                <td class="text-right font-mono num-cell">{{ $totals['opening_balance'] > 0 ? number_format($totals['opening_balance'], 2) : '0.00' }}</td>
                                <td class="text-right font-mono num-cell">{{ $totals['opening_balance'] < 0 ? number_format(abs($totals['opening_balance']), 2) : '0.00' }}</td>
                                <td class="text-right font-mono num-cell font-black">{{ number_format($totals['opening_balance'], 2) }}</td>
                            </tr>
                        @endif

                        @forelse($rows as $row)
                            @php
                                $badgeClass = match ($row['type_code']) {
                                    'invoice' => 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-500/20',
                                    'credit_note' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-500/20',
                                    'direct_payment' => 'bg-teal-500/10 text-teal-700 dark:text-teal-300 border-teal-500/20',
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
                                <td class="font-semibold text-slate-800 dark:text-slate-200">{{ $row['customer_name'] }}</td>
                                <td class="text-right font-mono num-cell {{ $row['debit'] > 0 ? 'font-bold text-slate-900 dark:text-white' : 'text-slate-400' }}">
                                    {{ number_format($row['debit'], 2) }}
                                </td>
                                <td class="text-right font-mono num-cell {{ $row['credit'] > 0 ? 'font-bold text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                    {{ number_format($row['credit'], 2) }}
                                </td>
                                <td class="text-right font-mono num-cell font-bold {{ $row['running_balance'] > 0 ? 'text-amber-600 dark:text-amber-400' : ($row['running_balance'] < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-800 dark:text-slate-200') }}">
                                    {{ number_format($row['running_balance'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-slate-500 dark:text-slate-400">
                                    {{ $isAr ? 'لا توجد حركات فواتير أو تحصيلات خلال الفترة المحددة.' : 'No invoices or payments recorded during the selected period.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="ar-sheet-total">
                            <td colspan="4" class="{{ $isAr ? 'text-right' : 'text-left' }}">
                                {{ $isAr ? 'إجمالي حركات الفترة والرصيد الختامي (Closing Balance)' : 'Period Totals & Closing Balance' }}
                            </td>
                            <td class="text-right font-mono num-cell">{{ number_format($totals['period_debit'], 2) }}</td>
                            <td class="text-right font-mono num-cell">{{ number_format($totals['period_credit'], 2) }}</td>
                            <td class="text-right font-mono num-cell">
                                {{ number_format($totals['is_filtered_subset'] ? ($totals['period_debit'] - $totals['period_credit']) : $totals['closing_balance'], 2) }} {{ $currencyCode }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="px-5 py-2.5 bg-slate-50 dark:bg-slate-900/40 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono text-slate-600 dark:text-slate-400">
                <div>
                    Running Balance = Previous Balance + Debit &minus; Credit
                </div>
                <div>
                    Closing ({{ number_format($totals['closing_balance'], 2) }}) = Opening ({{ number_format($totals['opening_balance'], 2) }}) + Debit ({{ number_format($totals['period_debit'], 2) }}) &minus; Credit ({{ number_format($totals['period_credit'], 2) }})
                </div>
            </div>
        </div>

        {{-- Per-Customer AR Summary (Shown when All Customers is selected) --}}
        @if($customer['is_all'] && count($customerSummaries) > 0)
            <div class="card mb-6 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] p-5">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white m-0 flex items-center gap-2">
                            <i class="fa-solid fa-users-viewfinder text-sky-500"></i>
                            <span>{{ $isAr ? 'ملخص أرصدة العملاء (Per-Customer AR Summary)' : 'Per-Customer AR Balance Summary' }}</span>
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0 mt-0.5">
                            {{ count($customerSummaries) }} {{ $isAr ? 'عميل له حركة أو رصيد' : 'customers with activity or balance' }}
                        </p>
                    </div>
                    <button type="button" onclick="document.getElementById('perCustomerSummaryWrap').classList.toggle('hidden')"
                            class="btn btn-secondary text-xs font-bold px-3.5 py-2 no-print">
                        <i class="fa-solid fa-table-list mr-1 ml-1"></i>
                        {{ $isAr ? 'عرض / إخفاء ملخص العملاء' : 'Toggle Customer Summary' }}
                    </button>
                </div>

                <div id="perCustomerSummaryWrap" class="overflow-x-auto ar-table-scroll">
                    <table class="w-full text-xs border-collapse ar-sheet-table">
                        <thead>
                            <tr class="ar-sheet-header">
                                <th class="{{ $isAr ? 'text-right' : 'text-left' }}">{{ $isAr ? 'العميل' : 'Customer' }}</th>
                                <th class="text-right">{{ $isAr ? 'رصيد أول المدة' : 'Opening Balance' }}</th>
                                <th class="text-right">{{ $isAr ? 'مدين الفترة' : 'Period Debit' }}</th>
                                <th class="text-right">{{ $isAr ? 'دائن الفترة' : 'Period Credit' }}</th>
                                <th class="text-right">{{ $isAr ? 'الرصيد الختامي' : 'Closing Balance' }}</th>
                                <th class="text-center no-print">{{ $isAr ? 'كشف حساب' : 'Statement' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($customerSummaries as $cs)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30">
                                    <td class="font-bold text-slate-900 dark:text-white">
                                        {{ $cs['customer_name'] }}
                                        @if($cs['is_guest'])
                                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-normal">Guest</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-mono num-cell">{{ number_format($cs['opening_balance'], 2) }}</td>
                                    <td class="text-right font-mono num-cell text-sky-600 dark:text-sky-400">{{ number_format($cs['period_debit'], 2) }}</td>
                                    <td class="text-right font-mono num-cell text-emerald-600 dark:text-emerald-400">{{ number_format($cs['period_credit'], 2) }}</td>
                                    <td class="text-right font-mono num-cell font-black {{ $cs['closing_balance'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ number_format($cs['closing_balance'], 2) }} {{ $currencyCode }}
                                    </td>
                                    <td class="text-center no-print">
                                        @if($cs['customer_id'])
                                            <a href="{{ route('admin.finance.ar-statement', array_merge(request()->query(), ['customer_id' => $cs['customer_id']])) }}"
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
        <div class="card ar-recon-card border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <h3 class="text-sm font-black text-slate-900 dark:text-white m-0 flex items-center gap-2">
                    <i class="fa-solid fa-shield-check {{ $recon['is_balanced'] ? 'text-emerald-500' : 'text-amber-500' }}"></i>
                    <span>{{ $isAr ? 'المطابقة المحاسبية وسلامة كشف الحساب (AR Reconciliation)' : 'AR Ledger Integrity & Reconciliation Audit' }}</span>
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
                    <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'سندات تحصيل غير مكررة' : 'Un-mirrored Collections' }}</div>
                    <div class="font-black font-mono text-slate-900 dark:text-white mt-1">{{ number_format($recon['collection_entry_total'], 2) }} ({{ $recon['collection_entry_count'] }})</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                    <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'سداد فوري (فواتير Paid)' : 'Direct Settled Paid Orders' }}</div>
                    <div class="font-black font-mono text-teal-600 dark:text-teal-400 mt-1">{{ number_format($recon['implicit_paid_total'], 2) }} ({{ $recon['implicit_paid_count'] }})</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800">
                    <div class="text-slate-500 dark:text-slate-400 font-semibold">{{ $isAr ? 'مرتجعات وإشعارات دائنة' : 'Sales Returns / Credit Notes' }}</div>
                    <div class="font-black font-mono text-rose-600 dark:text-rose-400 mt-1">{{ number_format($recon['credit_note_total'], 2) }} ({{ $recon['credit_note_count'] }})</div>
                </div>
            </div>
        </div>

        {{-- Print-Only Official Sign-Off Footer --}}
        <div class="ar-print-only ar-print-footer">
            <div>
                <div style="font-size: 7.5pt; font-weight: 700; color: var(--color-text-secondary); text-transform: uppercase;">
                    {{ $isAr ? 'إعداد المحاسب (Prepared By)' : 'Prepared By (Accounts Receivable)' }}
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
                    {{ $isAr ? 'مطابقة واستلام العميل (Customer Confirmation)' : 'Customer Balance Confirmation' }}
                </div>
                <div style="margin-top: 24px; border-top: 1px solid #94A3B8; padding-top: 3px; font-size: 7.5pt; color: #64748B;">
                    {{ $isAr ? 'الاسم والتوقيع والتاريخ' : 'Name, Signature & Date' }}
                </div>
            </div>
        </div>
    </div>

    <script>
        function clearArCustomDatesAndSubmit() {
            const range = document.getElementById('arRangeSelect').value;
            if (range !== 'custom') {
                document.getElementById('arFromInput').value = '';
                document.getElementById('arToInput').value = '';
                document.getElementById('arStatementFilterForm').submit();
            }
        }
    </script>
</x-layouts.admin>
