<?php

namespace App\Services\Finance;

use App\Models\FinancialAccount;
use App\Services\CurrencyService;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Singleton Service generating professionally formatted Excel (.xlsx) workbooks
 * across all Blue Zone Finance & Treasury modules using PhpSpreadsheet.
 */
class FinanceExcelExportService
{
    private static ?self $instance = null;

    private const COLOR_NAVY = '0A4F78';

    private const COLOR_NAVY_DARK = '0F3554';

    private const COLOR_SKY_BG = 'E0F2FE';

    private const COLOR_ZEBRA = 'F8FAFC';

    private const COLOR_TOTAL_BG = 'E2EDF6';

    private const COLOR_KPI_LABEL_BG = 'F1F5F9';

    private const COLOR_BORDER = 'CBD5E1';

    private const COLOR_TEXT_DARK = '0F172A';

    private const COLOR_TEXT_MUTED = '475569';

    private const COLOR_GREEN_FG = '047857';

    private const COLOR_GREEN_BG = 'ECFDF5';

    private const COLOR_AMBER_FG = 'B45309';

    private const COLOR_AMBER_BG = 'FFFBEB';

    private const COLOR_ROSE_FG = 'BE123C';

    private const COLOR_ROSE_BG = 'FFF1F2';

    private const MONEY_FORMAT = '#,##0.00';

    private const PERCENT_FORMAT = '0.00"%"';

    private function __construct() {}

    private function __clone() {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self;
        }

        return self::$instance;
    }

    /**
     * 1. Executive Finance Dashboard (3-Sheet Workbook).
     *
     * @param  array<string, mixed>  $analytics
     */
    public function exportDashboard(array $analytics, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $currency = CurrencyService::code();

        // Sheet 1: Executive Summary & Treasury Accounts
        $sheet1 = $spreadsheet->getActiveSheet();
        $this->configureSheet($sheet1, $isAr ? 'الملخص التنفيذي' : 'Executive Summary', $isAr);

        $row = $this->renderBanner(
            $sheet1,
            7,
            $isAr ? 'التقرير التنفيذي للوحة المالية والخزينة' : 'Executive Finance & Treasury Dashboard Report',
            [
                ($isAr ? 'العملة' : 'Currency') => $currency,
                ($isAr ? 'الحسابات النشطة' : 'Active Accounts') => (string) count($analytics['accounts'] ?? []),
                ($isAr ? 'فواتير عملاء غير مسددة' : 'Unpaid Sales Orders') => (string) ($analytics['unpaidOrdersCount'] ?? 0),
                ($isAr ? 'فواتير موردين غير مسددة' : 'Unpaid Vendor Bills') => (string) ($analytics['unpaidBillsCount'] ?? 0),
            ],
            $isAr
        );

        $row = $this->renderKpiStrip($sheet1, $row + 1, [
            ['label' => $isAr ? 'إجمالي سيولة الخزينة' : 'Total Treasury Balance', 'value' => (float) ($analytics['totalTreasuryBalance'] ?? 0), 'money' => true, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'إجمالي المبيعات المفوترة' : 'Total Sales Invoiced', 'value' => (float) ($analytics['totalSalesInvoiced'] ?? 0), 'money' => true, 'color' => self::COLOR_GREEN_FG],
            ['label' => $isAr ? 'ذمم العملاء المدينة (AR)' : 'Accounts Receivable (AR)', 'value' => (float) ($analytics['totalReceivables'] ?? 0), 'money' => true, 'color' => self::COLOR_AMBER_FG],
            ['label' => $isAr ? 'ذمم الموردين الدائنة (AP)' : 'Accounts Payable (AP)', 'value' => (float) ($analytics['totalPayables'] ?? 0), 'money' => true, 'color' => self::COLOR_ROSE_FG],
        ], 7);

        $row = $this->renderKpiStrip($sheet1, $row + 1, [
            ['label' => $isAr ? 'إجمالي المشتريات المفوترة' : 'Total Purchases Invoiced', 'value' => (float) ($analytics['totalPurchasesInvoiced'] ?? 0), 'money' => true, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'إجمالي المصروفات التشغيلية' : 'Total Operating Expenses', 'value' => (float) ($analytics['totalExpenses'] ?? 0), 'money' => true, 'color' => self::COLOR_ROSE_FG],
            ['label' => $isAr ? 'صافي التدفق النقدي التشغيلي' : 'Net Operating Cashflow', 'value' => (float) ($analytics['netCashflow'] ?? 0), 'money' => true, 'color' => ((float) ($analytics['netCashflow'] ?? 0)) >= 0 ? self::COLOR_GREEN_FG : self::COLOR_ROSE_FG],
        ], 7);

        $headerRow = $row + 1;
        $headers1 = $isAr
            ? ['كود الحساب', 'اسم الحساب', 'النوع', 'البنك / الجهة', 'رقم الحساب / IBAN', "الرصيد الافتتاحي ({$currency})", "الرصيد الحالي ({$currency})"]
            : ['Account Code', 'Account Name', 'Type', 'Bank / Institution', 'Account # / IBAN', "Initial Balance ({$currency})", "Current Balance ({$currency})"];
        $this->renderTableHeader($sheet1, $headerRow, $headers1);

        $accounts = collect($analytics['accounts'] ?? []);
        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($accounts->isEmpty()) {
            $curRow = $this->renderEmptyNoticeRow($sheet1, $curRow, 7, $isAr);
            $lastData = $curRow;
        } else {
            foreach ($accounts as $acc) {
                $sheet1->fromArray([
                    $acc->code,
                    $isAr ? ($acc->name_ar ?: $acc->name_en) : ($acc->name_en ?: $acc->name_ar),
                    $this->translateAccountType((string) $acc->type, $isAr),
                    $acc->bank_name ?: ($acc->type === 'cash' ? ($isAr ? 'خزينة نقدية' : 'Cash in Vault') : ($isAr ? 'بوابة دفع' : 'Payment Network')),
                    trim(($acc->account_number ?? '').($acc->iban ? ' / '.$acc->iban : ''), ' /') ?: '—',
                    (float) $acc->initial_balance,
                    (float) $acc->current_balance,
                ], null, "A{$curRow}");
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet1, $headerRow, $firstData, $lastData, 7, [6, 7], [], [1, 3]);
            $this->renderTotalsRow($sheet1, $curRow, 7, $isAr ? 'إجمالي الأرصدة' : 'Total Treasury Balances', [6, 7], $firstData, $lastData);
        }
        $this->autoSizeColumns($sheet1, 7);

        // Sheet 2: 30-Day Daily Cash Flow
        $sheet2 = $spreadsheet->createSheet();
        $this->configureSheet($sheet2, $isAr ? 'التدفق النقدي 30 يوماً' : '30-Day Cash Flow', $isAr);
        $r2 = $this->renderBanner(
            $sheet2,
            5,
            $isAr ? 'تحليل التدفق النقدي اليومي (آخر 30 يوماً)' : '30-Day Daily Cash Flow Trend',
            [($isAr ? 'العملة' : 'Currency') => $currency],
            $isAr
        );
        $h2 = $r2 + 1;
        $this->renderTableHeader($sheet2, $h2, $isAr
            ? ['التاريخ / اليوم', "التدفق الداخل ({$currency})", "التدفق الخارج ({$currency})", "صافي اليوم ({$currency})", "الصافي التراكمي ({$currency})"]
            : ['Day', "Cash Inflow ({$currency})", "Cash Outflow ({$currency})", "Net Daily Flow ({$currency})", "Cumulative Net ({$currency})"]);

        $days = $analytics['chartDays'] ?? [];
        $income = $analytics['chartIncome'] ?? [];
        $expense = $analytics['chartExpense'] ?? [];
        $c2 = $h2 + 1;
        $f2 = $c2;
        foreach ($days as $idx => $dayLabel) {
            $inVal = (float) ($income[$idx] ?? 0);
            $outVal = (float) ($expense[$idx] ?? 0);
            $sheet2->setCellValue("A{$c2}", $dayLabel);
            $sheet2->setCellValue("B{$c2}", $inVal);
            $sheet2->setCellValue("C{$c2}", $outVal);
            $sheet2->setCellValue("D{$c2}", "=B{$c2}-C{$c2}");
            $sheet2->setCellValue("E{$c2}", $c2 === $f2 ? "=D{$c2}" : '=E'.($c2 - 1)."+D{$c2}");
            $c2++;
        }
        if ($c2 > $f2) {
            $l2 = $c2 - 1;
            $this->styleDataArea($sheet2, $h2, $f2, $l2, 5, [2, 3, 4, 5], [], [1]);
            $this->renderTotalsRow($sheet2, $c2, 5, $isAr ? 'إجمالي 30 يوماً' : '30-Day Total', [2, 3, 4], $f2, $l2, [5 => "=E{$l2}"]);
        } else {
            $this->renderEmptyNoticeRow($sheet2, $c2, 5, $isAr);
        }
        $this->autoSizeColumns($sheet2, 5);

        // Sheet 3: Expenses by Category & Recent Transactions
        $sheet3 = $spreadsheet->createSheet();
        $this->configureSheet($sheet3, $isAr ? 'المصروفات وآخر الحركات' : 'Expenses & Recent Tx', $isAr);
        $r3 = $this->renderBanner(
            $sheet3,
            7,
            $isAr ? 'توزيع المصروفات وآخر الحركات المالية' : 'Expense Breakdown & Recent Financial Transactions',
            [($isAr ? 'العملة' : 'Currency') => $currency],
            $isAr
        );

        $h3a = $r3 + 1;
        $this->renderTableHeader($sheet3, $h3a, $isAr
            ? ['فئة المصروف', "الإجمالي ({$currency})", 'النسبة %', '', '', '', '']
            : ['Expense Category', "Total Amount ({$currency})", 'Share %', '', '', '', '']);
        $expCats = collect($analytics['expensesByCategory'] ?? []);
        $c3 = $h3a + 1;
        $f3a = $c3;
        if ($expCats->isEmpty()) {
            $c3 = $this->renderEmptyNoticeRow($sheet3, $c3, 3, $isAr) + 1;
        } else {
            $totRowCat = $f3a + $expCats->count();
            foreach ($expCats as $catRow) {
                $catName = $isAr
                    ? ($catRow->category?->name_ar ?: $catRow->category?->name_en ?: 'غير مصنف')
                    : ($catRow->category?->name_en ?: $catRow->category?->name_ar ?: 'Uncategorized');
                $sheet3->setCellValue("A{$c3}", $catName);
                $sheet3->setCellValue("B{$c3}", (float) $catRow->total);
                $sheet3->setCellValue("C{$c3}", "=IF(\$B\${$totRowCat}=0,0,(B{$c3}/\$B\${$totRowCat})*100)");
                $c3++;
            }
            $l3a = $c3 - 1;
            $this->styleDataArea($sheet3, $h3a, $f3a, $l3a, 3, [2], [3], [], false);
            $this->renderTotalsRow($sheet3, $c3, 3, $isAr ? 'إجمالي المصروفات' : 'Total Expenses', [2], $f3a, $l3a, [3 => 100]);
            $sheet3->getStyle("C{$c3}")->getNumberFormat()->setFormatCode(self::PERCENT_FORMAT);
            $c3 += 2;
        }

        $h3b = $c3 + 1;
        $this->renderTableHeader($sheet3, $h3b, $isAr
            ? ['التاريخ', 'رقم الحركة', 'النوع', 'الاتجاه', 'الحساب', 'الطرف / البيان', "المبلغ ({$currency})"]
            : ['Date', 'Transaction #', 'Type', 'Direction', 'Account', 'Counterparty / Notes', "Amount ({$currency})"]);
        $recentTx = collect($analytics['recentTransactions'] ?? []);
        $c3b = $h3b + 1;
        $f3b = $c3b;
        if ($recentTx->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet3, $c3b, 7, $isAr);
        } else {
            foreach ($recentTx as $tx) {
                $sheet3->fromArray([
                    $tx->transaction_date ? $tx->transaction_date->format('Y-m-d') : '—',
                    $tx->transaction_number,
                    ucwords(str_replace('_', ' ', (string) $tx->type)),
                    $tx->direction === 'credit' ? ($isAr ? 'دائن (+)' : 'Credit (+)') : ($isAr ? 'مدين (-)' : 'Debit (-)'),
                    $tx->account?->localized_name ?? '—',
                    $this->resolveTransactionCounterparty($tx, $isAr),
                    (float) $tx->amount,
                ], null, "A{$c3b}");
                $this->styleStatusCell($sheet3, "D{$c3b}", (string) $tx->direction);
                $c3b++;
            }
            $l3b = $c3b - 1;
            $this->styleDataArea($sheet3, $h3b, $f3b, $l3b, 7, [7], [], [1, 2, 4], false);
        }
        $this->autoSizeColumns($sheet3, 7);

        $spreadsheet->setActiveSheetIndex(0);

        return $this->stream($spreadsheet, 'finance_executive_dashboard_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 2. Sales Invoices Export.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportSalesInvoices(Collection $orders, array $filters, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $currency = CurrencyService::code();
        $this->configureSheet($sheet, $isAr ? 'فواتير المبيعات' : 'Sales Invoices', $isAr);

        $colCount = 15;
        $row = $this->renderBanner(
            $sheet,
            $colCount,
            $isAr ? 'تقرير فواتير المبيعات وتحصيل العملاء' : 'Commercial Sales Invoices & Payment Reconciliation',
            $this->buildFilterMeta($filters, $orders->count(), $currency, $isAr),
            $isAr
        );

        $totalInvoiced = (float) $orders->sum('total');
        $totalPaid = (float) $orders->sum(fn ($o) => $this->resolveOrderPaidAmount($o));
        $totalDue = max(0.0, round($totalInvoiced - $totalPaid, 2));

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'عدد الفواتير' : 'Total Invoices', 'value' => $orders->count(), 'money' => false, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'إجمالي المبيعات' : 'Total Invoiced', 'value' => $totalInvoiced, 'money' => true, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'إجمالي المحصّل' : 'Total Collected', 'value' => $totalPaid, 'money' => true, 'color' => self::COLOR_GREEN_FG],
            ['label' => $isAr ? 'إجمالي المتبقي المستحق' : 'Total Balance Due', 'value' => $totalDue, 'money' => true, 'color' => $totalDue > 0 ? self::COLOR_ROSE_FG : self::COLOR_GREEN_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['رقم الفاتورة', 'رقم الطلب', 'التاريخ', 'القناة', 'العميل', 'التواصل', 'طريقة الدفع', 'حالة السداد', "المجموع الفرعي ({$currency})", "الخصم ({$currency})", "الشحن ({$currency})", "الضريبة ({$currency})", "الإجمالي ({$currency})", "المدفوع ({$currency})", "المتبقي ({$currency})"]
            : ['Invoice #', 'Order #', 'Date', 'Channel', 'Customer Name', 'Contact', 'Payment Method', 'Payment Status', "Subtotal ({$currency})", "Discount ({$currency})", "Shipping ({$currency})", "Tax / VAT ({$currency})", "Grand Total ({$currency})", "Paid Amount ({$currency})", "Balance Due ({$currency})"]);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($orders->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet, $curRow, $colCount, $isAr);
        } else {
            foreach ($orders as $order) {
                $invNum = $order->invoice_number ?: ('INV-'.str_replace(['BZ-', 'ORD-'], '', (string) $order->order_number));
                $paid = $this->resolveOrderPaidAmount($order);
                $dateStr = $order->date
                    ? (is_string($order->date) ? $order->date : $order->date->format('Y-m-d'))
                    : ($order->created_at?->format('Y-m-d') ?? '—');

                $sheet->fromArray([
                    $invNum,
                    $order->order_number ?? '—',
                    $dateStr,
                    ucfirst((string) ($order->channel ?? 'online')),
                    $order->customer_name ?: ($order->customer?->name ?? '—'),
                    trim(($order->customer_phone ?? '').($order->customer_email ? ' / '.$order->customer_email : ''), ' /') ?: '—',
                    strtoupper(str_replace('_', ' ', (string) ($order->payment_method ?? '—'))),
                    (string) ($order->payment_status ?? 'Pending'),
                    (float) ($order->subtotal ?? 0),
                    (float) ($order->discount ?? 0),
                    (float) ($order->shipping ?? 0),
                    (float) ($order->tax ?? 0),
                    (float) ($order->total ?? 0),
                    $paid,
                ], null, "A{$curRow}");
                $sheet->setCellValue("O{$curRow}", "=MAX(0,M{$curRow}-N{$curRow})");
                $this->styleStatusCell($sheet, "H{$curRow}", (string) ($order->payment_status ?? ''));
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet, $headerRow, $firstData, $lastData, $colCount, [9, 10, 11, 12, 13, 14, 15], [], [1, 2, 3, 4, 7, 8]);
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي الكلي' : 'Grand Totals', [9, 10, 11, 12, 13, 14, 15], $firstData, $lastData);
        }
        $this->autoSizeColumns($sheet, $colCount);

        return $this->stream($spreadsheet, 'sales_invoices_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 3. Purchase Invoices (Vendor Bills) Export.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportPurchaseInvoices(Collection $invoices, array $filters, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $currency = CurrencyService::code();
        $this->configureSheet($sheet, $isAr ? 'فواتير المشتريات' : 'Purchase Invoices', $isAr);

        $colCount = 14;
        $row = $this->renderBanner(
            $sheet,
            $colCount,
            $isAr ? 'تقرير فواتير المشتريات ومستحقات الموردين' : 'Vendor Bills & Purchase Invoices Register',
            $this->buildFilterMeta($filters, $invoices->count(), $currency, $isAr),
            $isAr
        );

        $totalBilled = (float) $invoices->sum('grand_total');
        $totalPaid = (float) $invoices->sum('paid_amount');
        $totalDue = max(0.0, round($totalBilled - $totalPaid, 2));

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'عدد الفواتير' : 'Vendor Bills Count', 'value' => $invoices->count(), 'money' => false, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'إجمالي المشتريات' : 'Total Billed', 'value' => $totalBilled, 'money' => true, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'إجمالي المسدد للموردين' : 'Total Paid to Vendors', 'value' => $totalPaid, 'money' => true, 'color' => self::COLOR_GREEN_FG],
            ['label' => $isAr ? 'المستحق للموردين (AP)' : 'Total Payable Due', 'value' => $totalDue, 'money' => true, 'color' => $totalDue > 0 ? self::COLOR_ROSE_FG : self::COLOR_GREEN_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['رقم الفاتورة', 'رقم أمر الشراء', 'المرجع', 'المورد', 'تاريخ الفاتورة', 'تاريخ الاستحقاق', 'حالة الفاتورة', 'حالة السداد', "المجموع الفرعي ({$currency})", "الضريبة ({$currency})", "الإجمالي ({$currency})", "المسدد ({$currency})", "المتبقي ({$currency})", 'ملاحظات']
            : ['Invoice #', 'PO #', 'Reference #', 'Supplier', 'Invoice Date', 'Due Date', 'Status', 'Payment Status', "Subtotal ({$currency})", "VAT Amount ({$currency})", "Grand Total ({$currency})", "Paid Amount ({$currency})", "Balance Due ({$currency})", 'Notes']);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($invoices->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet, $curRow, $colCount, $isAr);
        } else {
            foreach ($invoices as $inv) {
                $supplierName = $isAr
                    ? ($inv->supplier?->name_ar ?: $inv->supplier?->name_en ?: '—')
                    : ($inv->supplier?->name_en ?: $inv->supplier?->name_ar ?: '—');

                $sheet->fromArray([
                    $inv->invoice_number,
                    $inv->purchaseOrder?->po_number ?? '—',
                    $inv->reference_number ?? '—',
                    $supplierName,
                    $inv->invoice_date?->format('Y-m-d') ?? '—',
                    $inv->due_date?->format('Y-m-d') ?? '—',
                    ucfirst((string) ($inv->status ?? 'approved')),
                    ucwords(str_replace('_', ' ', (string) ($inv->payment_status ?? 'unpaid'))),
                    (float) ($inv->subtotal ?? 0),
                    (float) ($inv->tax_amount ?? 0),
                    (float) ($inv->grand_total ?? 0),
                    (float) ($inv->paid_amount ?? 0),
                ], null, "A{$curRow}");
                $sheet->setCellValue("M{$curRow}", "=MAX(0,K{$curRow}-L{$curRow})");
                $sheet->setCellValue("N{$curRow}", $inv->notes ?? '');
                $this->styleStatusCell($sheet, "H{$curRow}", (string) ($inv->payment_status ?? ''));
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet, $headerRow, $firstData, $lastData, $colCount, [9, 10, 11, 12, 13], [], [1, 2, 3, 5, 6, 7, 8]);
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي الكلي' : 'Grand Totals', [9, 10, 11, 12, 13], $firstData, $lastData);
        }
        $this->autoSizeColumns($sheet, $colCount);

        return $this->stream($spreadsheet, 'purchase_invoices_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 4. Collection Entries Export (Upgraded from CSV to formatted Excel .xlsx).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCollectionEntries(Collection $records, array $filters, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $currency = CurrencyService::code();
        $this->configureSheet($sheet, $isAr ? 'قيود التحصيل' : 'Collection Entries', $isAr);

        $colCount = 19;
        $row = $this->renderBanner(
            $sheet,
            $colCount,
            $isAr ? 'سجل قيود التحصيل والإيرادات (Collection Entry)' : 'Collection Entries & Inflow Ledger',
            $this->buildFilterMeta($filters, $records->count(), $currency, $isAr),
            $isAr
        );

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'عدد القيود' : 'Total Entries', 'value' => $records->count(), 'money' => false, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'الصافي قبل الضريبة' : 'Amount Excl. VAT', 'value' => (float) $records->sum('amount_excl_vat'), 'money' => true, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'إجمالي الضريبة (VAT)' : 'Total VAT', 'value' => (float) $records->sum('vat_amount'), 'money' => true, 'color' => self::COLOR_AMBER_FG],
            ['label' => $isAr ? 'الإجمالي الشامل المحصّل' : 'Gross Collections Total', 'value' => (float) $records->sum('gross_amount'), 'money' => true, 'color' => self::COLOR_GREEN_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['رقم القيد', 'التاريخ', 'الفئة', 'نوع المصدر', 'كود العميل', 'العميل / المصدر', 'رقم الطلب', 'البيان', "قبل الضريبة ({$currency})", 'نسبة الضريبة %', "الضريبة ({$currency})", "الإجمالي ({$currency})", 'الحساب المودع فيه', 'طريقة الدفع', 'رقم الشيك', 'بنك الشيك', 'تاريخ الشيك', 'الحالة', 'ملاحظات']
            : ['Collection #', 'Entry Date', 'Category', 'Source Type', 'Customer Code', 'Customer / Source', 'Linked Order #', 'Description', "Excl. VAT ({$currency})", 'VAT %', "VAT Amount ({$currency})", "Gross Total ({$currency})", 'Deposit Account', 'Payment Method', 'Cheque #', 'Cheque Bank', 'Cheque Due', 'Status', 'Notes']);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($records->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet, $curRow, $colCount, $isAr);
        } else {
            foreach ($records as $rec) {
                $sheet->fromArray([
                    $rec->collection_number,
                    $rec->entry_date ? $rec->entry_date->format('Y-m-d') : '—',
                    ucwords(str_replace('_', ' ', (string) ($rec->category ?? '—'))),
                    ucfirst((string) ($rec->source_type ?? '—')),
                    $rec->customer_code ?? '—',
                    $rec->customer_source ?: ($rec->customer?->name ?? '—'),
                    $rec->order?->order_number ?? '—',
                    $rec->description ?? '',
                    (float) ($rec->amount_excl_vat ?? 0),
                    (float) ($rec->vat_rate ?? 0),
                    (float) ($rec->vat_amount ?? 0),
                    (float) ($rec->gross_amount ?? 0),
                    $rec->financialAccount?->localized_name ?? '—',
                    ucwords(str_replace('_', ' ', (string) ($rec->payment_method ?? '—'))),
                    $rec->cheque_number ?? '—',
                    $rec->cheque_bank ?? '—',
                    $rec->cheque_due_date ? $rec->cheque_due_date->format('Y-m-d') : '—',
                    ucfirst((string) ($rec->status ?? 'posted')),
                    $rec->notes ?? '',
                ], null, "A{$curRow}");
                $this->styleStatusCell($sheet, "R{$curRow}", (string) ($rec->status ?? ''));
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet, $headerRow, $firstData, $lastData, $colCount, [9, 11, 12], [10], [1, 2, 3, 4, 5, 7, 14, 15, 17, 18]);
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي الكلي' : 'Grand Totals', [9, 11, 12], $firstData, $lastData);
        }
        $this->autoSizeColumns($sheet, $colCount);

        return $this->stream($spreadsheet, 'collection_entries_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 5. Customer Payments Export.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCustomerPayments(Collection $payments, array $filters, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $currency = CurrencyService::code();
        $this->configureSheet($sheet, $isAr ? 'مدفوعات العملاء' : 'Customer Payments', $isAr);

        $colCount = 11;
        $row = $this->renderBanner(
            $sheet,
            $colCount,
            $isAr ? 'سجل مدفوعات وتحصيلات العملاء' : 'Customer Payments & Receipt Vouchers Register',
            $this->buildFilterMeta($filters, $payments->count(), $currency, $isAr),
            $isAr
        );

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'عدد سندات القبض' : 'Total Receipts', 'value' => $payments->count(), 'money' => false, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'إجمالي المحصّل من العملاء' : 'Total Collected', 'value' => (float) $payments->sum('amount'), 'money' => true, 'color' => self::COLOR_GREEN_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['رقم الحركة', 'رقم سند القبض', 'التاريخ', 'العميل', 'رقم الطلب / الفاتورة', 'الحساب المودع فيه', 'طريقة الدفع', 'الرقم المرجعي', "المبلغ المحصّل ({$currency})", "رصيد الحساب بعد الحركة ({$currency})", 'ملاحظات']
            : ['Transaction #', 'Receipt Voucher #', 'Date', 'Customer', 'Order / Invoice #', 'Deposit Account', 'Payment Method', 'Reference #', "Amount Collected ({$currency})", "Account Balance After ({$currency})", 'Notes']);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($payments->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet, $curRow, $colCount, $isAr);
        } else {
            foreach ($payments as $pay) {
                $sheet->fromArray([
                    $pay->transaction_number,
                    $pay->receipt_voucher_number ?? '—',
                    $pay->transaction_date ? $pay->transaction_date->format('Y-m-d') : '—',
                    $pay->customer?->name ?: ($pay->order?->customer_name ?? '—'),
                    $pay->order?->invoice_number ?: ($pay->order?->order_number ?? '—'),
                    $pay->account?->localized_name ?? '—',
                    ucwords(str_replace('_', ' ', (string) ($pay->payment_method ?? '—'))),
                    $pay->reference_number ?? '—',
                    (float) ($pay->amount ?? 0),
                    (float) ($pay->balance_after ?? 0),
                    $pay->notes ?? '',
                ], null, "A{$curRow}");
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet, $headerRow, $firstData, $lastData, $colCount, [9, 10], [], [1, 2, 3, 5, 7, 8]);
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي المحصّل' : 'Total Collected', [9], $firstData, $lastData);
        }
        $this->autoSizeColumns($sheet, $colCount);

        return $this->stream($spreadsheet, 'customer_payments_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 6. Payment Entries Export (Upgraded from CSV to formatted Excel .xlsx).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportPaymentEntries(Collection $records, array $filters, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $currency = CurrencyService::code();
        $this->configureSheet($sheet, $isAr ? 'قيود الصرف' : 'Payment Entries', $isAr);

        $colCount = 19;
        $row = $this->renderBanner(
            $sheet,
            $colCount,
            $isAr ? 'سجل قيود الصرف والمدفوعات (Payment Entry)' : 'Payment Entries & Disbursement Ledger',
            $this->buildFilterMeta($filters, $records->count(), $currency, $isAr),
            $isAr
        );

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'عدد القيود' : 'Total Entries', 'value' => $records->count(), 'money' => false, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'الصافي قبل الضريبة' : 'Amount Excl. VAT', 'value' => (float) $records->sum('amount_excl_vat'), 'money' => true, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'إجمالي الضريبة (VAT)' : 'Total VAT', 'value' => (float) $records->sum('vat_amount'), 'money' => true, 'color' => self::COLOR_AMBER_FG],
            ['label' => $isAr ? 'إجمالي المدفوعات المصروفة' : 'Gross Disbursements', 'value' => (float) $records->sum('gross_amount'), 'money' => true, 'color' => self::COLOR_ROSE_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['رقم الصرف', 'التاريخ', 'الفئة', 'نوع المستفيد', 'كود المورد', 'اسم المستفيد', 'رقم فاتورة الشراء', 'البيان', "قبل الضريبة ({$currency})", 'نسبة الضريبة %', "الضريبة ({$currency})", "الإجمالي ({$currency})", 'طريقة الدفع', 'الحساب المسحوب منه', 'رقم الشيك', 'بنك الشيك', 'تاريخ الشيك', 'الحالة', 'ملاحظات']
            : ['Payment #', 'Entry Date', 'Category', 'Payee Type', 'Supplier Code', 'Payee Name', 'Linked Bill #', 'Description', "Excl. VAT ({$currency})", 'VAT %', "VAT Amount ({$currency})", "Gross Total ({$currency})", 'Payment Method', 'Source Account', 'Cheque #', 'Cheque Bank', 'Cheque Due', 'Status', 'Notes']);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($records->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet, $curRow, $colCount, $isAr);
        } else {
            foreach ($records as $rec) {
                $sheet->fromArray([
                    $rec->payment_number,
                    $rec->entry_date ? $rec->entry_date->format('Y-m-d') : '—',
                    ucwords(str_replace('_', ' ', (string) ($rec->category ?? '—'))),
                    ucfirst((string) ($rec->payee_type ?? '—')),
                    $rec->supplier_code ?? '—',
                    $rec->payee_name ?: ($rec->supplier?->name ?? '—'),
                    $rec->purchaseInvoice?->invoice_number ?? '—',
                    $rec->description ?? '',
                    (float) ($rec->amount_excl_vat ?? 0),
                    (float) ($rec->vat_rate ?? 0),
                    (float) ($rec->vat_amount ?? 0),
                    (float) ($rec->gross_amount ?? 0),
                    ucwords(str_replace('_', ' ', (string) ($rec->payment_method ?? '—'))),
                    $rec->financialAccount?->localized_name ?? '—',
                    $rec->cheque_number ?? '—',
                    $rec->cheque_bank ?? '—',
                    $rec->cheque_due_date ? $rec->cheque_due_date->format('Y-m-d') : '—',
                    ucfirst((string) ($rec->status ?? 'posted')),
                    $rec->notes ?? '',
                ], null, "A{$curRow}");
                $this->styleStatusCell($sheet, "R{$curRow}", (string) ($rec->status ?? ''));
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet, $headerRow, $firstData, $lastData, $colCount, [9, 11, 12], [10], [1, 2, 3, 4, 5, 7, 13, 15, 17, 18]);
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي الكلي' : 'Grand Totals', [9, 11, 12], $firstData, $lastData);
        }
        $this->autoSizeColumns($sheet, $colCount);

        return $this->stream($spreadsheet, 'payment_entries_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 7. Supplier Payments Export.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportSupplierPayments(Collection $payments, array $filters, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $currency = CurrencyService::code();
        $this->configureSheet($sheet, $isAr ? 'مدفوعات الموردين' : 'Supplier Payments', $isAr);

        $colCount = 11;
        $row = $this->renderBanner(
            $sheet,
            $colCount,
            $isAr ? 'سجل مدفوعات وسندات صرف الموردين' : 'Supplier Disbursements & Payment Vouchers Register',
            $this->buildFilterMeta($filters, $payments->count(), $currency, $isAr),
            $isAr
        );

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'عدد سندات الصرف' : 'Total Vouchers', 'value' => $payments->count(), 'money' => false, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'إجمالي المسدد للموردين' : 'Total Disbursed', 'value' => (float) $payments->sum('amount'), 'money' => true, 'color' => self::COLOR_ROSE_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['رقم الحركة', 'رقم سند الصرف', 'التاريخ', 'المورد', 'رقم فاتورة الشراء', 'الحساب المسحوب منه', 'طريقة الدفع', 'الرقم المرجعي', "المبلغ المسدد ({$currency})", "رصيد الحساب بعد الحركة ({$currency})", 'ملاحظات']
            : ['Transaction #', 'Voucher #', 'Date', 'Supplier', 'Purchase Invoice #', 'Source Account', 'Payment Method', 'Reference #', "Amount Disbursed ({$currency})", "Account Balance After ({$currency})", 'Notes']);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($payments->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet, $curRow, $colCount, $isAr);
        } else {
            foreach ($payments as $pay) {
                $supplierName = $isAr
                    ? ($pay->supplier?->name_ar ?: $pay->supplier?->name_en ?: '—')
                    : ($pay->supplier?->name_en ?: $pay->supplier?->name_ar ?: '—');

                $sheet->fromArray([
                    $pay->transaction_number,
                    $pay->receipt_voucher_number ?? '—',
                    $pay->transaction_date ? $pay->transaction_date->format('Y-m-d') : '—',
                    $supplierName,
                    $pay->purchaseInvoice?->invoice_number ?? '—',
                    $pay->account?->localized_name ?? '—',
                    ucwords(str_replace('_', ' ', (string) ($pay->payment_method ?? '—'))),
                    $pay->reference_number ?? '—',
                    (float) ($pay->amount ?? 0),
                    (float) ($pay->balance_after ?? 0),
                    $pay->notes ?? '',
                ], null, "A{$curRow}");
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet, $headerRow, $firstData, $lastData, $colCount, [9, 10], [], [1, 2, 3, 5, 7, 8]);
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي المسدد' : 'Total Disbursed', [9], $firstData, $lastData);
        }
        $this->autoSizeColumns($sheet, $colCount);

        return $this->stream($spreadsheet, 'supplier_payments_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 8. Operational Expenses Export (2 Sheets: Ledger + Category Summary).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportExpenses(Collection $expenses, array $filters, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $currency = CurrencyService::code();
        $this->configureSheet($sheet, $isAr ? 'سجل المصروفات' : 'Expenses Ledger', $isAr);

        $colCount = 14;
        $row = $this->renderBanner(
            $sheet,
            $colCount,
            $isAr ? 'تقرير المصروفات التشغيلية والضرائب' : 'Operational Expenses & VAT Ledger',
            $this->buildFilterMeta($filters, $expenses->count(), $currency, $isAr),
            $isAr
        );

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'عدد المصروفات' : 'Expenses Count', 'value' => $expenses->count(), 'money' => false, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'الصافي قبل الضريبة' : 'Net Amount', 'value' => (float) $expenses->sum('amount'), 'money' => true, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'إجمالي الضريبة (VAT)' : 'Total VAT', 'value' => (float) $expenses->sum('tax_amount'), 'money' => true, 'color' => self::COLOR_AMBER_FG],
            ['label' => $isAr ? 'إجمالي المصروفات' : 'Grand Total Expenses', 'value' => (float) $expenses->sum('total_amount'), 'money' => true, 'color' => self::COLOR_ROSE_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['رقم المصروف', 'التاريخ', 'الفئة', 'البند / العنوان', 'المستفيد', 'الحساب المسحوب منه', 'طريقة الدفع', 'المرجع', 'الحالة', "المبلغ الصافي ({$currency})", "الضريبة ({$currency})", "الإجمالي ({$currency})", 'سُجّل بواسطة', 'ملاحظات']
            : ['Expense #', 'Date', 'Category', 'Title', 'Beneficiary', 'Account', 'Payment Method', 'Reference #', 'Status', "Net Amount ({$currency})", "VAT Amount ({$currency})", "Total Amount ({$currency})", 'Recorded By', 'Notes']);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($expenses->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet, $curRow, $colCount, $isAr);
        } else {
            foreach ($expenses as $exp) {
                $catName = $isAr
                    ? ($exp->category?->name_ar ?: $exp->category?->name_en ?: '—')
                    : ($exp->category?->name_en ?: $exp->category?->name_ar ?: '—');
                $title = $isAr ? ($exp->title_ar ?: $exp->title_en) : ($exp->title_en ?: $exp->title_ar);

                $sheet->fromArray([
                    $exp->expense_number,
                    $exp->expense_date ? $exp->expense_date->format('Y-m-d') : '—',
                    $catName,
                    $title,
                    $exp->beneficiary_name ?? '—',
                    $exp->account?->localized_name ?? '—',
                    ucwords(str_replace('_', ' ', (string) ($exp->payment_method ?? '—'))),
                    $exp->reference_number ?? '—',
                    ucfirst((string) ($exp->status ?? 'approved')),
                    (float) ($exp->amount ?? 0),
                    (float) ($exp->tax_amount ?? 0),
                    (float) ($exp->total_amount ?? 0),
                    $exp->creator?->name ?? '—',
                    $exp->notes ?? '',
                ], null, "A{$curRow}");
                $this->styleStatusCell($sheet, "I{$curRow}", (string) ($exp->status ?? ''));
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet, $headerRow, $firstData, $lastData, $colCount, [10, 11, 12], [], [1, 2, 7, 8, 9]);
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي الكلي' : 'Grand Totals', [10, 11, 12], $firstData, $lastData);
        }
        $this->autoSizeColumns($sheet, $colCount);

        // Sheet 2: Category Summary
        $sheet2 = $spreadsheet->createSheet();
        $this->configureSheet($sheet2, $isAr ? 'ملخص حسب الفئة' : 'By Category', $isAr);
        $r2 = $this->renderBanner(
            $sheet2,
            6,
            $isAr ? 'ملخص المصروفات التشغيلية حسب الفئة' : 'Expenses Breakdown by Category',
            [($isAr ? 'العملة' : 'Currency') => $currency, ($isAr ? 'إجمالي السجلات' : 'Total Records') => (string) $expenses->count()],
            $isAr
        );
        $h2 = $r2 + 1;
        $this->renderTableHeader($sheet2, $h2, $isAr
            ? ['الفئة', 'عدد الحركات', "الصافي ({$currency})", "الضريبة ({$currency})", "الإجمالي ({$currency})", 'النسبة %']
            : ['Category', 'Count', "Net ({$currency})", "VAT ({$currency})", "Total ({$currency})", 'Share %']);

        $grouped = $expenses->groupBy(fn ($e) => $isAr
            ? ($e->category?->name_ar ?: $e->category?->name_en ?: 'غير مصنف')
            : ($e->category?->name_en ?: $e->category?->name_ar ?: 'Uncategorized'));

        $c2 = $h2 + 1;
        $f2 = $c2;
        if ($grouped->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet2, $c2, 6, $isAr);
        } else {
            $totRow = $f2 + $grouped->count();
            foreach ($grouped as $catName => $items) {
                $sheet2->setCellValue("A{$c2}", $catName);
                $sheet2->setCellValue("B{$c2}", $items->count());
                $sheet2->setCellValue("C{$c2}", (float) $items->sum('amount'));
                $sheet2->setCellValue("D{$c2}", (float) $items->sum('tax_amount'));
                $sheet2->setCellValue("E{$c2}", (float) $items->sum('total_amount'));
                $sheet2->setCellValue("F{$c2}", "=IF(\$E\${$totRow}=0,0,(E{$c2}/\$E\${$totRow})*100)");
                $c2++;
            }
            $l2 = $c2 - 1;
            $this->styleDataArea($sheet2, $h2, $f2, $l2, 6, [3, 4, 5], [6], [2]);
            $this->renderTotalsRow($sheet2, $c2, 6, $isAr ? 'الإجمالي' : 'Total', [2, 3, 4, 5], $f2, $l2, [6 => 100]);
            $sheet2->getStyle("B{$c2}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet2->getStyle("F{$c2}")->getNumberFormat()->setFormatCode(self::PERCENT_FORMAT);
        }
        $this->autoSizeColumns($sheet2, 6);

        $spreadsheet->setActiveSheetIndex(0);

        return $this->stream($spreadsheet, 'expenses_report_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 8.b Expense Categories Catalog & Spend Summary Export.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportExpenseCategories(Collection $categories, array $filters, bool $isAr): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $currency = CurrencyService::code();
        $this->configureSheet($sheet, $isAr ? 'تصنيفات المصروفات' : 'Expense Categories', $isAr);

        $colCount = 8;
        $row = $this->renderBanner(
            $sheet,
            $colCount,
            $isAr ? 'تقرير تصنيفات المصروفات التشغيلية' : 'Expense Categories & Spend Summary',
            $this->buildFilterMeta($filters, $categories->count(), $currency, $isAr),
            $isAr
        );

        $activeCount = $categories->filter(fn ($c) => (bool) $c->is_active)->count();
        $totalRecords = (int) $categories->sum(fn ($c) => (int) ($c->expenses_count ?? 0));
        $totalSpent = (float) $categories->sum(fn ($c) => (float) ($c->total_spent ?? 0));

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'إجمالي التصنيفات' : 'Total Categories', 'value' => $categories->count(), 'money' => false, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'التصنيفات النشطة' : 'Active Categories', 'value' => $activeCount, 'money' => false, 'color' => self::COLOR_GREEN_FG],
            ['label' => $isAr ? 'عدد المصروفات المرتبطة' : 'Linked Expenses', 'value' => $totalRecords, 'money' => false, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'إجمالي الإنفاق المصنّف' : 'Total Categorized Spend', 'value' => $totalSpent, 'money' => true, 'color' => self::COLOR_ROSE_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['الكود', 'الاسم (إنجليزي)', 'الاسم (عربي)', 'اللون', 'الحالة', 'عدد المصروفات', "إجمالي الإنفاق ({$currency})", 'النسبة %']
            : ['Code', 'Name (EN)', 'Name (AR)', 'Color', 'Status', 'Expenses Count', "Total Spent ({$currency})", 'Share %']);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($categories->isEmpty()) {
            $this->renderEmptyNoticeRow($sheet, $curRow, $colCount, $isAr);
        } else {
            $totRow = $firstData + $categories->count();
            foreach ($categories as $cat) {
                $statusLabel = $cat->is_active
                    ? ($isAr ? 'نشط' : 'Active')
                    : ($isAr ? 'معطّل' : 'Inactive');

                $sheet->fromArray([
                    (string) ($cat->code ?? '—'),
                    (string) ($cat->name_en ?? '—'),
                    (string) ($cat->name_ar ?? '—'),
                    (string) ($cat->color ?? '#0A4F78'),
                    $statusLabel,
                    (int) ($cat->expenses_count ?? 0),
                    (float) ($cat->total_spent ?? 0),
                    "=IF(\$G\${$totRow}=0,0,(G{$curRow}/\$G\${$totRow})*100)",
                ], null, "A{$curRow}");
                $this->styleStatusCell($sheet, "E{$curRow}", $cat->is_active ? 'active' : 'cancelled');
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($sheet, $headerRow, $firstData, $lastData, $colCount, [7], [8], [1, 4, 5, 6]);
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي الكلي' : 'Grand Totals', [6, 7], $firstData, $lastData, [8 => 100]);
            $sheet->getStyle("F{$curRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("H{$curRow}")->getNumberFormat()->setFormatCode(self::PERCENT_FORMAT);
        }
        $this->autoSizeColumns($sheet, $colCount);

        $spreadsheet->setActiveSheetIndex(0);

        return $this->stream($spreadsheet, 'expense_categories_report_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 9. Single Cash / Bank Account Statement Export (for any of the 4 accounts or newly added ones).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportAccountStatement(
        FinancialAccount $account,
        Collection $transactions,
        float $openingBalance,
        array $filters,
        bool $isAr
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $this->buildAccountStatementSheet($sheet, $account, $transactions, $openingBalance, $filters, $isAr, []);

        $safeCode = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($account->code ?: ('ACC_'.$account->id)));

        return $this->stream($spreadsheet, 'account_statement_'.strtolower($safeCode).'_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * 10. Consolidated Multi-Sheet Corporate Treasury Workbook
     * (Sheet 1: Treasury Summary + 1 dedicated statement sheet per account).
     *
     * @param  array<int, array{transactions: Collection, opening_balance: float, total_credits: float, total_debits: float}>  $accountLedgers
     * @param  array<string, mixed>  $filters
     */
    public function exportAllAccountsWorkbook(
        Collection $accounts,
        array $accountLedgers,
        array $filters,
        bool $isAr
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet;
        $currency = CurrencyService::code();
        $usedTitles = [];

        // Sheet 1: Consolidated Treasury Overview
        $summarySheet = $spreadsheet->getActiveSheet();
        $usedTitles[] = $this->configureSheet($summarySheet, $isAr ? 'ملخص الخزينة' : 'Treasury Summary', $isAr, $usedTitles);

        $colCount = 13;
        $row = $this->renderBanner(
            $summarySheet,
            $colCount,
            $isAr ? 'التقرير الشامل للخزينة والحسابات البنكية' : 'Consolidated Corporate Cash & Bank Treasury Workbook',
            $this->buildFilterMeta($filters, $accounts->count(), $currency, $isAr),
            $isAr
        );

        $activeAccounts = $accounts->where('is_active', true);
        $totalLiquidity = (float) $activeAccounts->sum('current_balance');
        $banksTotal = (float) $activeAccounts->where('type', 'bank')->sum('current_balance');
        $cashTotal = (float) $activeAccounts->where('type', 'cash')->sum('current_balance');
        $gatewayTotal = (float) $activeAccounts->where('type', 'gateway')->sum('current_balance');

        $row = $this->renderKpiStrip($summarySheet, $row + 1, [
            ['label' => $isAr ? 'إجمالي سيولة الخزينة' : 'Total Treasury Liquidity', 'value' => $totalLiquidity, 'money' => true, 'color' => self::COLOR_NAVY],
            ['label' => $isAr ? 'البنوك التجارية' : 'Commercial Banks', 'value' => $banksTotal, 'money' => true, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'الخزائن والنقدية' : 'Vaults & Petty Cash', 'value' => $cashTotal, 'money' => true, 'color' => self::COLOR_AMBER_FG],
            ['label' => $isAr ? 'بوابات الدفع / POS' : 'Gateways / POS', 'value' => $gatewayTotal, 'money' => true, 'color' => self::COLOR_GREEN_FG],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($summarySheet, $headerRow, $isAr
            ? ['كود الحساب', 'اسم الحساب', 'النوع', 'البنك / الجهة', 'رقم الحساب', 'IBAN', 'العملة', 'عدد الحركات', "الرصيد الافتتاحي ({$currency})", 'إجمالي الوارد (+)', 'إجمالي المنصرف (-)', "الرصيد الحالي ({$currency})", 'الحالة']
            : ['Code', 'Account Name', 'Type', 'Bank / Institution', 'Account Number', 'IBAN', 'Currency', 'Entries', "Initial Balance ({$currency})", 'Total Credits (+)', 'Total Debits (-)', "Current Balance ({$currency})", 'Status']);

        $curRow = $headerRow + 1;
        $firstData = $curRow;
        if ($accounts->isEmpty()) {
            $this->renderEmptyNoticeRow($summarySheet, $curRow, $colCount, $isAr);
        } else {
            foreach ($accounts as $acc) {
                $ledger = $accountLedgers[$acc->id] ?? ['transactions' => collect(), 'opening_balance' => (float) $acc->initial_balance, 'total_credits' => 0.0, 'total_debits' => 0.0];
                $summarySheet->fromArray([
                    $acc->code,
                    $isAr ? ($acc->name_ar ?: $acc->name_en) : ($acc->name_en ?: $acc->name_ar),
                    $this->translateAccountType((string) $acc->type, $isAr),
                    $acc->bank_name ?: ($acc->type === 'cash' ? ($isAr ? 'خزينة نقدية' : 'Cash in Vault') : ($isAr ? 'بوابة دفع' : 'Payment Network')),
                    $acc->account_number ?? '—',
                    $acc->iban ?? '—',
                    $acc->currency ?: $currency,
                    $ledger['transactions']->count(),
                    (float) $acc->initial_balance,
                    (float) $ledger['total_credits'],
                    (float) $ledger['total_debits'],
                    (float) $acc->current_balance,
                    $acc->is_active ? ($isAr ? 'نشط' : 'Active') : ($isAr ? 'غير نشط' : 'Inactive'),
                ], null, "A{$curRow}");
                $this->styleStatusCell($summarySheet, "M{$curRow}", $acc->is_active ? 'active' : 'inactive');
                $curRow++;
            }
            $lastData = $curRow - 1;
            $this->styleDataArea($summarySheet, $headerRow, $firstData, $lastData, $colCount, [9, 10, 11, 12], [], [1, 3, 5, 7, 8, 13]);
            $this->renderTotalsRow($summarySheet, $curRow, $colCount, $isAr ? 'إجمالي الخزينة' : 'Consolidated Treasury Total', [8, 9, 10, 11, 12], $firstData, $lastData);
            $summarySheet->getStyle("H{$curRow}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $this->autoSizeColumns($summarySheet, $colCount);

        // Sheets 2..N: One dedicated Account Statement Sheet for every account (all 4 accounts + any future ones)
        foreach ($accounts as $acc) {
            $accSheet = $spreadsheet->createSheet();
            $ledger = $accountLedgers[$acc->id] ?? ['transactions' => collect(), 'opening_balance' => (float) $acc->initial_balance];
            $usedTitles[] = $this->buildAccountStatementSheet(
                $accSheet,
                $acc,
                $ledger['transactions'],
                (float) $ledger['opening_balance'],
                $filters,
                $isAr,
                $usedTitles
            );
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $this->stream($spreadsheet, 'corporate_treasury_all_accounts_'.date('Y_m_d_His').'.xlsx');
    }

    /**
     * Reusable builder for a single Account Ledger / Bank Statement worksheet
     * with Opening Balance row, chronological entries, and live Running Balance formulas.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $usedTitles
     */
    protected function buildAccountStatementSheet(
        Worksheet $sheet,
        FinancialAccount $account,
        Collection $transactions,
        float $openingBalance,
        array $filters,
        bool $isAr,
        array $usedTitles
    ): string {
        $currency = $account->currency ?: CurrencyService::code();
        $accName = $isAr ? ($account->name_ar ?: $account->name_en) : ($account->name_en ?: $account->name_ar);
        $sheetLabel = trim(($account->code ? $account->code.' ' : '').$accName);
        $assignedTitle = $this->configureSheet($sheet, $sheetLabel, $isAr, $usedTitles);

        $colCount = 9;
        $meta = [
            ($isAr ? 'كود الحساب' : 'Code') => (string) $account->code,
            ($isAr ? 'النوع' : 'Type') => $this->translateAccountType((string) $account->type, $isAr),
            ($isAr ? 'البنك / الجهة' : 'Institution') => (string) ($account->bank_name ?: ($account->type === 'cash' ? 'Cash in Vault' : 'Payment Network')),
        ];
        if ($account->account_number) {
            $meta[$isAr ? 'رقم الحساب' : 'Account #'] = (string) $account->account_number;
        }
        if ($account->iban) {
            $meta['IBAN'] = (string) $account->iban;
        }
        $meta[$isAr ? 'العملة' : 'Currency'] = $currency;
        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $meta[$isAr ? 'الفترة' : 'Period'] = ($filters['date_from'] ?: '...').' → '.($filters['date_to'] ?: '...');
        }

        $row = $this->renderBanner(
            $sheet,
            $colCount,
            ($isAr ? 'كشف حساب: ' : 'Account Statement: ').$accName,
            $meta,
            $isAr
        );

        $totalInflow = (float) $transactions->where('direction', 'credit')->sum('amount');
        $totalOutflow = (float) $transactions->where('direction', 'debit')->sum('amount');
        $closingBalance = round($openingBalance + $totalInflow - $totalOutflow, 2);

        $row = $this->renderKpiStrip($sheet, $row + 1, [
            ['label' => $isAr ? 'الرصيد الافتتاحي' : 'Opening Balance', 'value' => $openingBalance, 'money' => true, 'color' => self::COLOR_NAVY_DARK],
            ['label' => $isAr ? 'إجمالي الوارد (+)' : 'Total Inflow (Credits)', 'value' => $totalInflow, 'money' => true, 'color' => self::COLOR_GREEN_FG],
            ['label' => $isAr ? 'إجمالي المنصرف (-)' : 'Total Outflow (Debits)', 'value' => $totalOutflow, 'money' => true, 'color' => self::COLOR_ROSE_FG],
            ['label' => $isAr ? 'الرصيد الختامي' : 'Closing Balance', 'value' => $closingBalance, 'money' => true, 'color' => self::COLOR_NAVY],
        ], $colCount);

        $headerRow = $row + 1;
        $this->renderTableHeader($sheet, $headerRow, $isAr
            ? ['التاريخ', 'رقم الحركة', 'سند / مرجع', 'نوع العملية', 'الطرف المقابل / البيان', 'طريقة الدفع', "وارد (+) ({$currency})", "منصرف (-) ({$currency})", "الرصيد التراكمي ({$currency})"]
            : ['Date', 'Transaction #', 'Voucher / Ref #', 'Transaction Type', 'Counterparty / Description', 'Payment Method', "Credit In (+) ({$currency})", "Debit Out (-) ({$currency})", "Running Balance ({$currency})"]);

        // Row 1 inside table: Opening Balance anchor row
        $openRow = $headerRow + 1;
        $sheet->fromArray([
            $filters['date_from'] ?? ($isAr ? 'افتتاحي' : 'Opening'),
            '—',
            '—',
            $isAr ? 'رصيد افتتاحي' : 'Opening Balance',
            $isAr ? 'الرصيد المرحّل لبداية الفترة' : 'Balance brought forward',
            '—',
            0.0,
            0.0,
            $openingBalance,
        ], null, "A{$openRow}");
        $sheet->getStyle("A{$openRow}:I{$openRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::COLOR_NAVY_DARK]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF6FC']],
        ]);

        $curRow = $openRow + 1;
        $firstTxRow = $curRow;
        foreach ($transactions as $tx) {
            $isCredit = $tx->direction === 'credit';
            $refStr = trim(($tx->receipt_voucher_number ?? '').($tx->reference_number ? ' / '.$tx->reference_number : ''), ' /') ?: '—';

            $sheet->fromArray([
                $tx->transaction_date ? $tx->transaction_date->format('Y-m-d') : '—',
                $tx->transaction_number,
                $refStr,
                ucwords(str_replace('_', ' ', (string) $tx->type)),
                $this->resolveTransactionCounterparty($tx, $isAr),
                ucwords(str_replace('_', ' ', (string) ($tx->payment_method ?? '—'))),
                $isCredit ? (float) $tx->amount : 0.0,
                ! $isCredit ? (float) $tx->amount : 0.0,
            ], null, "A{$curRow}");

            $prevRow = $curRow - 1;
            $sheet->setCellValue("I{$curRow}", "=I{$prevRow}+G{$curRow}-H{$curRow}");

            if ($isCredit) {
                $sheet->getStyle("G{$curRow}")->getFont()->getColor()->setRGB(self::COLOR_GREEN_FG);
                $sheet->getStyle("G{$curRow}")->getFont()->setBold(true);
            } else {
                $sheet->getStyle("H{$curRow}")->getFont()->getColor()->setRGB(self::COLOR_ROSE_FG);
                $sheet->getStyle("H{$curRow}")->getFont()->setBold(true);
            }
            $curRow++;
        }

        $lastDataRow = $curRow - 1;
        $this->styleDataArea($sheet, $headerRow, $openRow, $lastDataRow, $colCount, [7, 8, 9], [], [1, 2, 3, 4, 6]);

        if ($transactions->isEmpty()) {
            $noticeRow = $curRow;
            $this->renderEmptyNoticeRow($sheet, $noticeRow, $colCount, $isAr);
            $curRow++;
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي والرصيد الختامي' : 'Period Totals & Closing Balance', [], $openRow, $openRow, [
                7 => 0.0,
                8 => 0.0,
                9 => "=I{$openRow}",
            ]);
        } else {
            $this->renderTotalsRow($sheet, $curRow, $colCount, $isAr ? 'الإجمالي والرصيد الختامي' : 'Period Totals & Closing Balance', [7, 8], $firstTxRow, $lastDataRow, [
                9 => "=I{$lastDataRow}",
            ]);
        }
        $sheet->getStyle("G{$curRow}:I{$curRow}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);

        $this->autoSizeColumns($sheet, $colCount);

        return $assignedTitle;
    }

    // =========================================================================
    // SHARED STYLING & LAYOUT PRIMITIVES
    // =========================================================================

    /**
     * @param  array<int, string>  $usedTitles
     */
    protected function configureSheet(Worksheet $sheet, string $rawTitle, bool $isAr, array $usedTitles = []): string
    {
        $title = $this->sanitizeSheetTitle($rawTitle, $usedTitles);
        $sheet->setTitle($title);
        $sheet->setRightToLeft($isAr);
        $sheet->setShowGridlines(true);

        $sheet->getParent()->getDefaultStyle()->getFont()
            ->setName($isAr ? 'Arial' : 'Calibri')
            ->setSize(10);

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.35)->setRight(0.35);

        return $title;
    }

    /**
     * @param  array<int, string>  $usedTitles
     */
    protected function sanitizeSheetTitle(string $raw, array $usedTitles): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]:]+/u', '-', trim($raw)) ?? 'Sheet';
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? 'Sheet';
        $clean = trim($clean, " '");
        if ($clean === '') {
            $clean = 'Sheet';
        }
        $base = mb_substr($clean, 0, 31, 'UTF-8');
        $candidate = $base;
        $n = 2;
        while (in_array(mb_strtolower($candidate, 'UTF-8'), array_map(fn ($t) => mb_strtolower($t, 'UTF-8'), $usedTitles), true)) {
            $suffix = " ({$n})";
            $candidate = mb_substr($base, 0, 31 - mb_strlen($suffix, 'UTF-8'), 'UTF-8').$suffix;
            $n++;
        }

        return $candidate;
    }

    /**
     * @param  array<string, string>  $metaPairs
     */
    protected function renderBanner(Worksheet $sheet, int $colCount, string $title, array $metaPairs, bool $isAr): int
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', ($isAr ? 'بلو زون (BLUE ZONE) — ' : 'BLUE ZONE — ').$title);
        $sheet->getRowDimension(1)->setRowHeight(34);
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_NAVY]],
            'alignment' => [
                'horizontal' => $isAr ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
        ]);

        $parts = [($isAr ? 'تاريخ التصدير: ' : 'Generated: ').now()->format('Y-m-d H:i')];
        foreach ($metaPairs as $k => $v) {
            if ($v !== '') {
                $parts[] = "{$k}: {$v}";
            }
        }

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', implode('   |   ', $parts));
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['size' => 9.5, 'bold' => true, 'color' => ['rgb' => self::COLOR_NAVY_DARK]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SKY_BG]],
            'alignment' => [
                'horizontal' => $isAr ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
            'borders' => [
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_NAVY]],
            ],
        ]);

        return 3;
    }

    /**
     * @param  array<int, array{label: string, value: int|float|string, money?: bool, color?: string}>  $kpis
     */
    protected function renderKpiStrip(Worksheet $sheet, int $startRow, array $kpis, int $colCount): int
    {
        $count = count($kpis);
        if ($count === 0) {
            return $startRow;
        }

        $span = max(1, (int) floor($colCount / $count));
        $labelRow = $startRow;
        $valRow = $startRow + 1;
        $sheet->getRowDimension($labelRow)->setRowHeight(19);
        $sheet->getRowDimension($valRow)->setRowHeight(25);

        $colIdx = 1;
        foreach ($kpis as $i => $kpi) {
            $endColIdx = ($i === $count - 1) ? $colCount : min($colCount, $colIdx + $span - 1);
            $cStart = Coordinate::stringFromColumnIndex($colIdx);
            $cEnd = Coordinate::stringFromColumnIndex($endColIdx);

            if ($endColIdx > $colIdx) {
                $sheet->mergeCells("{$cStart}{$labelRow}:{$cEnd}{$labelRow}");
                $sheet->mergeCells("{$cStart}{$valRow}:{$cEnd}{$valRow}");
            }

            $sheet->setCellValue("{$cStart}{$labelRow}", $kpi['label']);
            $sheet->setCellValue("{$cStart}{$valRow}", $kpi['value']);

            $sheet->getStyle("{$cStart}{$labelRow}:{$cEnd}{$labelRow}")->applyFromArray([
                'font' => ['size' => 9, 'bold' => true, 'color' => ['rgb' => self::COLOR_TEXT_MUTED]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_KPI_LABEL_BG]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                ],
            ]);

            $sheet->getStyle("{$cStart}{$valRow}:{$cEnd}{$valRow}")->applyFromArray([
                'font' => ['size' => 12, 'bold' => true, 'color' => ['rgb' => $kpi['color'] ?? self::COLOR_NAVY]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                ],
            ]);

            if (! empty($kpi['money'])) {
                $sheet->getStyle("{$cStart}{$valRow}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            } elseif (is_int($kpi['value'])) {
                $sheet->getStyle("{$cStart}{$valRow}")->getNumberFormat()->setFormatCode('#,##0');
            }

            $colIdx = $endColIdx + 1;
            if ($colIdx > $colCount) {
                break;
            }
        }

        return $valRow + 1;
    }

    /**
     * @param  array<int, string>  $headers
     */
    protected function renderTableHeader(Worksheet $sheet, int $row, array $headers): void
    {
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->fromArray($headers, null, "A{$row}");
        $sheet->getRowDimension($row)->setRowHeight(28);

        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_NAVY_DARK]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_NAVY]],
            ],
        ]);
    }

    /**
     * @param  array<int, int>  $moneyCols
     * @param  array<int, int>  $percentCols
     * @param  array<int, int>  $centerCols
     */
    protected function styleDataArea(
        Worksheet $sheet,
        int $headerRow,
        int $firstDataRow,
        int $lastDataRow,
        int $colCount,
        array $moneyCols = [],
        array $percentCols = [],
        array $centerCols = [],
        bool $enableFreezeAndFilter = true
    ): void {
        if ($lastDataRow < $firstDataRow) {
            return;
        }

        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $sheet->getStyle("A{$firstDataRow}:{$lastCol}{$lastDataRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        for ($r = $firstDataRow; $r <= $lastDataRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(21);
            if (($r - $firstDataRow) % 2 === 1) {
                $fillType = $sheet->getStyle("A{$r}")->getFill()->getFillType();
                if ($fillType === Fill::FILL_NONE) {
                    $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB(self::COLOR_ZEBRA);
                }
            }
        }

        foreach ($moneyCols as $ci) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        foreach ($percentCols as $ci) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getNumberFormat()->setFormatCode(self::PERCENT_FORMAT);
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach ($centerCols as $ci) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        if ($enableFreezeAndFilter) {
            $sheet->freezePane("A{$firstDataRow}");
            $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$lastDataRow}");
            $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
        }
    }

    /**
     * @param  array<int, int>  $sumCols
     * @param  array<int, mixed>  $extraValues
     */
    protected function renderTotalsRow(
        Worksheet $sheet,
        int $row,
        int $colCount,
        string $label,
        array $sumCols,
        int $firstDataRow,
        int $lastDataRow,
        array $extraValues = []
    ): void {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->setCellValue("A{$row}", $label);
        $sheet->getRowDimension($row)->setRowHeight(25);

        foreach ($sumCols as $ci) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $formula = ($lastDataRow >= $firstDataRow) ? "=SUM({$col}{$firstDataRow}:{$col}{$lastDataRow})" : 0;
            $sheet->setCellValue("{$col}{$row}", $formula);
            $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        foreach ($extraValues as $ci => $val) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $sheet->setCellValue("{$col}{$row}", $val);
            $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => self::COLOR_TEXT_DARK]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_TOTAL_BG]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_NAVY]],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::COLOR_NAVY]],
                'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
            ],
        ]);
    }

    protected function renderEmptyNoticeRow(Worksheet $sheet, int $row, int $colCount, bool $isAr): int
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
        $sheet->setCellValue("A{$row}", $isAr ? 'لا توجد سجلات مطابقة للفلاتر الحالية.' : 'No records matching the current filters.');
        $sheet->getRowDimension($row)->setRowHeight(26);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => self::COLOR_TEXT_MUTED]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
        ]);

        return $row;
    }

    protected function styleStatusCell(Worksheet $sheet, string $coord, string $rawStatus): void
    {
        $s = strtolower(trim($rawStatus));
        $fg = self::COLOR_TEXT_DARK;
        $bg = null;

        if (in_array($s, ['paid', 'posted', 'approved', 'cleared', 'credit', 'active', 'completed'], true)) {
            $fg = self::COLOR_GREEN_FG;
            $bg = self::COLOR_GREEN_BG;
        } elseif (in_array($s, ['pending', 'partially paid', 'partially_paid', 'draft', 'cheque', 'pending_approval'], true)) {
            $fg = self::COLOR_AMBER_FG;
            $bg = self::COLOR_AMBER_BG;
        } elseif (in_array($s, ['unpaid', 'cancelled', 'rejected', 'debit', 'overdue', 'inactive', 'void'], true)) {
            $fg = self::COLOR_ROSE_FG;
            $bg = self::COLOR_ROSE_BG;
        }

        if ($bg !== null) {
            $sheet->getStyle($coord)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $fg]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
            ]);
        }
    }

    protected function autoSizeColumns(Worksheet $sheet, int $colCount, int $maxWidth = 42): void
    {
        $highestRow = $sheet->getHighestRow();
        for ($ci = 1; $ci <= $colCount; $ci++) {
            $col = Coordinate::stringFromColumnIndex($ci);
            $maxLen = 12;
            for ($r = 3; $r <= $highestRow; $r++) {
                // Skip merged banner/KPI rows when estimating column width
                $cell = $sheet->getCell("{$col}{$r}");
                if ($cell->isInMergeRange()) {
                    continue;
                }
                $val = $cell->getValue();
                if ($val === null || (is_string($val) && str_starts_with($val, '='))) {
                    $len = 16;
                } else {
                    $len = mb_strlen((string) $val, 'UTF-8') + 4;
                }
                if ($len > $maxLen) {
                    $maxLen = $len;
                }
            }
            $sheet->getColumnDimension($col)->setWidth(min($maxWidth, max(12, $maxLen)));
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    protected function buildFilterMeta(array $filters, int $recordCount, string $currency, bool $isAr): array
    {
        $meta = [
            ($isAr ? 'العملة' : 'Currency') => $currency,
            ($isAr ? 'عدد السجلات' : 'Records') => (string) $recordCount,
        ];

        $active = [];
        foreach ($filters as $k => $v) {
            if ($v !== null && $v !== '' && $v !== 'all') {
                $active[] = "{$k}={$v}";
            }
        }
        $meta[$isAr ? 'الفلاتر' : 'Filters'] = empty($active)
            ? ($isAr ? 'الكل (بدون تصفية)' : 'All Records')
            : implode(', ', $active);

        return $meta;
    }

    protected function translateAccountType(string $type, bool $isAr): string
    {
        return match ($type) {
            'bank' => $isAr ? 'حساب بنكي' : 'Bank Account',
            'cash' => $isAr ? 'خزينة نقدية' : 'Petty Cash Vault',
            'gateway' => $isAr ? 'بوابة دفع إلكتروني' : 'Payment Gateway',
            default => ucfirst($type),
        };
    }

    protected function resolveOrderPaidAmount(object $order): float
    {
        if (method_exists($order, 'relationLoaded') && $order->relationLoaded('financialPayments')) {
            $sum = (float) $order->financialPayments->where('direction', 'credit')->sum('amount');
            if ($sum > 0) {
                return $sum;
            }
        }
        if (method_exists($order, 'getAttributes')) {
            $attrs = $order->getAttributes();
            if (array_key_exists('paid_amount', $attrs) && (float) $attrs['paid_amount'] > 0) {
                return (float) $attrs['paid_amount'];
            }
        }
        if (strtolower((string) ($order->payment_status ?? '')) === 'paid') {
            return (float) ($order->total ?? 0);
        }

        return 0.0;
    }

    protected function resolveTransactionCounterparty(object $tx, bool $isAr): string
    {
        $parts = [];
        if ($tx->customer) {
            $parts[] = $tx->customer->name;
        } elseif ($tx->supplier) {
            $parts[] = $isAr ? ($tx->supplier->name_ar ?: $tx->supplier->name_en) : ($tx->supplier->name_en ?: $tx->supplier->name_ar);
        } elseif ($tx->expense) {
            $parts[] = $tx->expense->localized_title;
        } elseif ($tx->destinationAccount) {
            $parts[] = ($isAr ? 'إلى: ' : 'To: ').$tx->destinationAccount->localized_name;
        }

        if (! empty($tx->notes)) {
            $parts[] = (string) $tx->notes;
        }

        return implode(' — ', array_filter($parts)) ?: '—';
    }

    protected function stream(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
