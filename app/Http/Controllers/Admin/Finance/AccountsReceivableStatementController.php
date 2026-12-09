<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\AccountsReceivableStatementService;
use App\Services\CurrencyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountsReceivableStatementController extends Controller
{
    public function __construct(protected AccountsReceivableStatementService $statementService)
    {
    }

    /**
     * Display the Accounts Receivable & Customer Statement report.
     */
    public function index(Request $request): View
    {
        $this->authorizeAccess($request);

        $params = $this->resolveParams($request);
        $report = $this->statementService->generate($params['from'], $params['to'], $params['filters']);

        return view('admin.finance.ar-statement.index', [
            'report' => $report,
            'filters' => $params['filters'],
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone', 'email']),
            'currencyCode' => CurrencyService::code(),
            'currencySymbol' => CurrencyService::symbol(),
        ]);
    }

    /**
     * Export the AR & Customer Statement as an Excel (.xlsx) workbook with live formulas.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAccess($request);

        $params = $this->resolveParams($request);
        $report = $this->statementService->generate($params['from'], $params['to'], $params['filters']);
        $isAr = app()->getLocale() === 'ar';

        $spreadsheet = new Spreadsheet();
        $mainSheet = $spreadsheet->getActiveSheet();
        $this->buildStatementSheet($mainSheet, $report, $isAr);

        $summarySheet = $spreadsheet->createSheet();
        $this->buildSummaryAndAgingSheet($summarySheet, $report, $isAr);

        $spreadsheet->setActiveSheetIndex(0);

        $custSlug = $report['customer']['is_all']
            ? 'all_customers'
            : ($report['customer']['is_guest_only'] ? 'guest_customers' : 'customer_' . $report['customer']['id']);
        $filename = "ar_customer_statement_{$custSlug}_{$report['period']['from']}_to_{$report['period']['to']}.xlsx";

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function authorizeAccess(Request $request): void
    {
        $user = $request->user('web') ?? $request->user();
        if (! $user) {
            abort(403);
        }

        $allowed = $user->isSuperAdmin()
            || $user->isAdmin()
            || $user->hasPermission('finance.view')
            || $user->hasPermission('finance')
            || $user->hasPermission('reports.view')
            || $user->hasPermission('reports');

        if (! $allowed) {
            abort(403, __('admin.permission_denied', ['default' => 'Access Denied: You lack permission to view this financial statement.']));
        }
    }

    /**
     * @return array{from: Carbon, to: Carbon, filters: array<string, mixed>}
     */
    private function resolveParams(Request $request): array
    {
        $range = (string) $request->query('range', 'this_month');
        $rawFrom = $request->query('from');
        $rawTo = $request->query('to');

        if (! empty($rawFrom) || ! empty($rawTo)) {
            $range = 'custom';
            $from = ! empty($rawFrom) ? Carbon::parse((string) $rawFrom)->startOfDay() : now()->startOfMonth();
            $to = ! empty($rawTo) ? Carbon::parse((string) $rawTo)->endOfDay() : now()->endOfDay();
        } else {
            [$from, $to] = $this->resolvePresetRange($range);
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [
            'from' => $from,
            'to' => $to,
            'filters' => [
                'range' => $range,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'customer_id' => (string) $request->query('customer_id', 'all'),
                'type' => (string) $request->query('type', 'all'),
                'search' => trim((string) $request->query('search', '')),
            ],
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePresetRange(string $range): array
    {
        return match ($range) {
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'last_7_days' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'last_30_days' => [now()->subDays(29)->startOfDay(), now()->endOfDay()],
            'this_quarter' => [now()->firstOfQuarter()->startOfDay(), now()->endOfDay()],
            'year_to_date' => [now()->startOfYear(), now()->endOfDay()],
            'all_time' => [Carbon::create(2020, 1, 1)->startOfDay(), now()->endOfDay()],
            default => [now()->startOfMonth(), now()->endOfDay()],
        };
    }

    /**
     * Build Sheet 1: Exact 7-Column AR & Customer Statement with Live Running Balance Formulas.
     *
     * @param  array<string, mixed>  $report
     */
    private function buildStatementSheet(Worksheet $sheet, array $report, bool $isAr): void
    {
        $sheet->setTitle('AR Customer Statement');
        if ($isAr) {
            $sheet->setRightToLeft(true);
        }

        $currency = CurrencyService::code();
        $totals = $report['totals'];
        $rows = $report['rows'];

        // Row 1: Top Navy Title Banner
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', 'ACCOUNTS RECEIVABLE & Customer Statement');
        $sheet->getStyle('A1:G1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Rows 2-5: Statement Metadata Block (Company Name, Customer, Dates, Opening/Closing)
        $sheet->setCellValue('A2', 'Company Name');
        $sheet->setCellValue('B2', 'Blue Zone Pharmaceuticals');
        $sheet->setCellValue('E2', 'Currency');
        $sheet->setCellValue('F2', $currency);

        $sheet->setCellValue('A3', 'Customer');
        $sheet->setCellValue('B3', $report['customer']['name']);
        $sheet->setCellValue('E3', 'Opening Balance');
        $sheet->setCellValue('F3', $totals['opening_balance']);

        $sheet->setCellValue('A4', 'From Date');
        $sheet->setCellValue('B4', $report['period']['from']);
        $sheet->setCellValue('C4', 'To Date');
        $sheet->setCellValue('D4', $report['period']['to']);
        $sheet->setCellValue('E4', 'Closing Balance');

        $sheet->getStyle('A2:A4')->getFont()->setBold(true);
        $sheet->getStyle('C4')->getFont()->setBold(true);
        $sheet->getStyle('E2:E4')->getFont()->setBold(true);
        $sheet->getStyle('B2:B3')->getFont()->setBold(true);
        $sheet->getStyle('F3:F4')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('F4')->getFont()->setBold(true);

        // Row 6: Table Headers (Exact 7 Columns)
        $headerRow = 6;
        $headers = [
            'A' => 'Date',
            'B' => 'Document No.',
            'C' => 'Type',
            'D' => 'Customer',
            'E' => "Debit ({$currency})",
            'F' => "Credit ({$currency})",
            'G' => "Running Balance ({$currency})",
        ];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }
        $sheet->getStyle("A{$headerRow}:G{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']],
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '1F4E78']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        // Row 7: Opening Balance Row (=E7-F7)
        $openRow = 7;
        $openDebit = $totals['opening_balance'] > 0 ? $totals['opening_balance'] : 0.0;
        $openCredit = $totals['opening_balance'] < 0 ? abs($totals['opening_balance']) : 0.0;

        $sheet->setCellValue("A{$openRow}", $report['period']['from']);
        $sheet->setCellValue("B{$openRow}", 'OPENING');
        $sheet->setCellValue("C{$openRow}", 'Opening Balance');
        $sheet->setCellValue("D{$openRow}", $report['customer']['name']);
        $sheet->setCellValue("E{$openRow}", $openDebit);
        $sheet->setCellValue("F{$openRow}", $openCredit);
        $sheet->setCellValue("G{$openRow}", "=E{$openRow}-F{$openRow}");

        $sheet->getStyle("A{$openRow}:G{$openRow}")->applyFromArray([
            'font' => ['bold' => true, 'italic' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle("E{$openRow}:G{$openRow}")->getNumberFormat()->setFormatCode('#,##0.00');

        // Rows 8+: Ledger Transactions with Live Formula (=G{prev}+E{r}-F{r})
        $r = $openRow + 1;
        foreach ($rows as $row) {
            $prev = $r - 1;
            $sheet->setCellValue("A{$r}", $row['date']);
            $sheet->setCellValue("B{$r}", $row['document_no']);
            $sheet->setCellValue("C{$r}", $isAr ? $row['type_ar'] : $row['type_en']);
            $sheet->setCellValue("D{$r}", $row['customer_name']);
            $sheet->setCellValue("E{$r}", $row['debit']);
            $sheet->setCellValue("F{$r}", $row['credit']);
            $sheet->setCellValue("G{$r}", "=G{$prev}+E{$r}-F{$r}");

            $sheet->getStyle("A{$r}:G{$r}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);
            $sheet->getStyle("E{$r}:G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("E{$r}:G{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $r++;
        }

        $lastDataRow = $r - 1;
        $firstTxRow = $openRow + 1;

        // Totals / Closing Balance Row
        $totalRow = $r;
        $sheet->setCellValue("A{$totalRow}", '');
        $sheet->setCellValue("B{$totalRow}", 'TOTAL / CLOSING');
        $sheet->setCellValue("C{$totalRow}", 'Period Totals & Closing Balance');
        $sheet->setCellValue("D{$totalRow}", '');
        $sheet->setCellValue("E{$totalRow}", $lastDataRow >= $firstTxRow ? "=SUM(E{$firstTxRow}:E{$lastDataRow})" : 0);
        $sheet->setCellValue("F{$totalRow}", $lastDataRow >= $firstTxRow ? "=SUM(F{$firstTxRow}:F{$lastDataRow})" : 0);
        $sheet->setCellValue("G{$totalRow}", "=G{$lastDataRow}");

        // Link top metadata Closing Balance cell (F4) directly to final Closing Balance cell
        $sheet->setCellValue('F4', "=G{$totalRow}");

        $sheet->getStyle("A{$totalRow}:G{$totalRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '475569']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '1F4E78']],
            ],
        ]);
        $sheet->getStyle("E{$totalRow}:G{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("E{$totalRow}:G{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Column Widths
        $widths = ['A' => 14, 'B' => 22, 'C' => 26, 'D' => 28, 'E' => 18, 'F' => 18, 'G' => 22];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
    }

    /**
     * Build Sheet 2: Per-Customer AR Summary & IFRS FIFO Aging Buckets.
     *
     * @param  array<string, mixed>  $report
     */
    private function buildSummaryAndAgingSheet(Worksheet $sheet, array $report, bool $isAr): void
    {
        $sheet->setTitle('Customer Summary & Aging');
        if ($isAr) {
            $sheet->setRightToLeft(true);
        }

        $currency = CurrencyService::code();
        $aging = $report['aging'];

        // Aging Summary Banner
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', "AR Aging Analysis (As of {$report['period']['to']}) — {$currency}");
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $agingHeaders = ['0–30 Days (Current)', '31–60 Days', '61–90 Days', '90+ Days (Overdue)', 'Unapplied Credit', 'Net Outstanding'];
        foreach ($agingHeaders as $idx => $lbl) {
            $col = chr(65 + $idx);
            $sheet->setCellValue("{$col}2", $lbl);
        }
        $sheet->getStyle('A2:F2')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
        ]);

        $sheet->setCellValue('A3', $aging['bucket_0_30']);
        $sheet->setCellValue('B3', $aging['bucket_31_60']);
        $sheet->setCellValue('C3', $aging['bucket_61_90']);
        $sheet->setCellValue('D3', $aging['bucket_90_plus']);
        $sheet->setCellValue('E3', $aging['unapplied_credit']);
        $sheet->setCellValue('F3', '=SUM(A3:D3)-E3');
        $sheet->getStyle('A3:F3')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('F3')->getFont()->setBold(true);

        // Per-Customer Summary Table
        $sheet->mergeCells('A5:G5');
        $sheet->setCellValue('A5', 'Per-Customer Accounts Receivable Summary');
        $sheet->getStyle('A5:G5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
        ]);

        $cols = ['Customer', 'Opening Balance', 'Period Debit', 'Period Credit', 'Closing Balance', 'Invoices', 'Payments'];
        foreach ($cols as $idx => $lbl) {
            $col = chr(65 + $idx);
            $sheet->setCellValue("{$col}6", $lbl);
        }
        $sheet->getStyle('A6:G6')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
        ]);

        $r = 7;
        foreach ($report['customer_summaries'] as $cs) {
            $sheet->setCellValue("A{$r}", $cs['customer_name']);
            $sheet->setCellValue("B{$r}", $cs['opening_balance']);
            $sheet->setCellValue("C{$r}", $cs['period_debit']);
            $sheet->setCellValue("D{$r}", $cs['period_credit']);
            $sheet->setCellValue("E{$r}", "=B{$r}+C{$r}-D{$r}");
            $sheet->setCellValue("F{$r}", $cs['invoice_count']);
            $sheet->setCellValue("G{$r}", $cs['payment_count']);
            $sheet->getStyle("B{$r}:E{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $r++;
        }

        if ($r > 7) {
            $last = $r - 1;
            $sheet->setCellValue("A{$r}", 'Total');
            $sheet->setCellValue("B{$r}", "=SUM(B7:B{$last})");
            $sheet->setCellValue("C{$r}", "=SUM(C7:C{$last})");
            $sheet->setCellValue("D{$r}", "=SUM(D7:D{$last})");
            $sheet->setCellValue("E{$r}", "=SUM(E7:E{$last})");
            $sheet->setCellValue("F{$r}", "=SUM(F7:F{$last})");
            $sheet->setCellValue("G{$r}", "=SUM(G7:G{$last})");
            $sheet->getStyle("A{$r}:G{$r}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
            ]);
            $sheet->getStyle("B{$r}:E{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        }

        foreach (['A' => 28, 'B' => 18, 'C' => 18, 'D' => 18, 'E' => 18, 'F' => 16, 'G' => 16] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
    }
}
