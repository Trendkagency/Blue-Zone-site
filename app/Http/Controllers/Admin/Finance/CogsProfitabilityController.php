<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CogsProfitabilityReportService;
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

class CogsProfitabilityController extends Controller
{
    public function __construct(protected CogsProfitabilityReportService $reportService)
    {
    }

    /**
     * Display the COGS & Product Profitability accounting report.
     */
    public function index(Request $request): View
    {
        $this->authorizeAccess($request);

        $params = $this->resolveParams($request);
        $report = $this->reportService->generate($params['from'], $params['to'], $params['filters']);

        return view('admin.finance.cogs-profitability.index', [
            'report' => $report,
            'filters' => $params['filters'],
            'categories' => Category::orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'currencyCode' => CurrencyService::code(),
            'currencySymbol' => CurrencyService::symbol(),
        ]);
    }

    /**
     * Stream an Excel (.xlsx) workbook with live Excel formulas matching the board layout.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAccess($request);

        $params = $this->resolveParams($request);
        $report = $this->reportService->generate($params['from'], $params['to'], $params['filters']);
        $isAr = app()->getLocale() === 'ar';

        $spreadsheet = new Spreadsheet();
        $mainSheet = $spreadsheet->getActiveSheet();
        $this->buildMainExcelSheet($mainSheet, $report, $isAr);

        $auditSheet = $spreadsheet->createSheet();
        $this->buildAuditExcelSheet($auditSheet, $report, $isAr);

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'cogs_product_profitability_' . $report['period']['from'] . '_to_' . $report['period']['to'] . '.xlsx';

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
            abort(403, __('admin.permission_denied', ['default' => 'Access Denied: You lack permission to view this financial report.']));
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
                'category_id' => $request->query('category_id', 'all'),
                'channel' => $request->query('channel', 'all'),
                'search' => trim((string) $request->query('search', '')),
                'only_active' => filter_var($request->query('only_active', false), FILTER_VALIDATE_BOOLEAN),
            ],
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePresetRange(string $range): array
    {
        $now = now();

        return match ($range) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'last_7_days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'last_30_days' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth()],
            'this_quarter' => [$now->copy()->firstOfQuarter(), $now->copy()->lastOfQuarter()],
            'year_to_date' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
        };
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function buildMainExcelSheet(Worksheet $sheet, array $report, bool $isAr): void
    {
        $sheet->setTitle('COGS & Profitability');

        // Title Banner (Row 1)
        $sheet->setCellValue('A1', 'COGS & Product Profitability');
        $sheet->mergeCells('A1:K1');
        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        // Column Headers (Row 2)
        $headers = [
            'Product',
            'Units Sold',
            'Sales',
            'Inventory Opening Balance Value',
            'Manufactured Value',
            'Inventory Closing Balance Value',
            'COGS',
            'COGS Cont.%',
            'Unit COGS',
            'Gross Profit',
            'Gross Margin %',
        ];
        $sheet->fromArray([$headers], null, 'A2');
        $sheet->getStyle('A2:K2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD9E1F2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF94A3B8']]],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $rows = $report['rows'];
        $startRow = 3;
        $count = count($rows);
        $lastRow = max($startRow, $startRow + $count - 1);
        $totalRow = $startRow + max(1, $count);

        if ($count === 0) {
            $sheet->setCellValue("A{$startRow}", $isAr ? 'لا توجد بيانات للفترة المحددة' : 'No records for selected period');
            $sheet->fromArray([[0, 0, 0, 0, 0]], null, "B{$startRow}");
            $this->applyRowFormulas($sheet, $startRow, $totalRow);
        } else {
            foreach ($rows as $idx => $r) {
                $rowNum = $startRow + $idx;
                $label = $isAr ? $r['name_ar'] : $r['name_en'];
                $sheet->setCellValue("A{$rowNum}", $label);
                $sheet->setCellValue("B{$rowNum}", (int) $r['units_sold']);
                $sheet->setCellValue("C{$rowNum}", (float) $r['sales']);
                $sheet->setCellValue("D{$rowNum}", (float) $r['opening_value']);
                $sheet->setCellValue("E{$rowNum}", (float) $r['manufactured_value']);
                $sheet->setCellValue("F{$rowNum}", (float) $r['closing_value']);
                $this->applyRowFormulas($sheet, $rowNum, $totalRow);
            }
        }

        // Total Row
        $sheet->setCellValue("A{$totalRow}", 'Total');
        $sheet->setCellValue("B{$totalRow}", "=SUM(B{$startRow}:B{$lastRow})");
        $sheet->setCellValue("C{$totalRow}", "=SUM(C{$startRow}:C{$lastRow})");
        $sheet->setCellValue("D{$totalRow}", "=SUM(D{$startRow}:D{$lastRow})");
        $sheet->setCellValue("E{$totalRow}", "=SUM(E{$startRow}:E{$lastRow})");
        $sheet->setCellValue("F{$totalRow}", "=SUM(F{$startRow}:F{$lastRow})");
        $sheet->setCellValue("G{$totalRow}", "=D{$totalRow}+E{$totalRow}-F{$totalRow}");
        $sheet->setCellValue("H{$totalRow}", "=IFERROR(SUM(H{$startRow}:H{$lastRow}),0)");
        $sheet->setCellValue("I{$totalRow}", "=IFERROR(G{$totalRow}/B{$totalRow},0)");
        $sheet->setCellValue("J{$totalRow}", "=C{$totalRow}-G{$totalRow}");
        $sheet->setCellValue("K{$totalRow}", "=IFERROR(J{$totalRow}/C{$totalRow},0)");

        $sheet->getStyle("A{$totalRow}:K{$totalRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD9E1F2']],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF64748B']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['argb' => 'FF1F4E78']],
            ],
        ]);

        // Number Formatting
        $sheet->getStyle("B{$startRow}:B{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("C{$startRow}:G{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("I{$startRow}:J{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("H{$startRow}:H{$totalRow}")->getNumberFormat()->setFormatCode('0.00%');
        $sheet->getStyle("K{$startRow}:K{$totalRow}")->getNumberFormat()->setFormatCode('0.00%');

        // Period Footer matching template
        $footerRow = $totalRow + 2;
        $sheet->setCellValue("A{$footerRow}", 'Period from');
        $sheet->setCellValue("B{$footerRow}", $report['period']['from']);
        $sheet->setCellValue("C{$footerRow}", 'to');
        $sheet->setCellValue("D{$footerRow}", $report['period']['to']);
        $sheet->getStyle("A{$footerRow}:D{$footerRow}")->getFont()->setBold(true);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function applyRowFormulas(Worksheet $sheet, int $rowNum, int $totalRow): void
    {
        $sheet->setCellValue("G{$rowNum}", "=D{$rowNum}+E{$rowNum}-F{$rowNum}");
        $sheet->setCellValue("H{$rowNum}", "=IFERROR(G{$rowNum}/\$G\${$totalRow},0)");
        $sheet->setCellValue("I{$rowNum}", "=IFERROR(G{$rowNum}/B{$rowNum},0)");
        $sheet->setCellValue("J{$rowNum}", "=C{$rowNum}-G{$rowNum}");
        $sheet->setCellValue("K{$rowNum}", "=IFERROR(J{$rowNum}/C{$rowNum},0)");
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function buildAuditExcelSheet(Worksheet $sheet, array $report, bool $isAr): void
    {
        $sheet->setTitle('Audit & Reconciliation');

        $headers = [
            'SKU',
            'Product',
            'Opening Qty',
            'Manufactured Qty',
            'Non-WO Inflows Qty',
            'Non-WO Inflows Value',
            'Sold Qty',
            'Write-offs / Adj Out Qty',
            'Write-offs / Adj Out Value',
            'Closing Qty',
            'Periodic COGS',
            'Perpetual Batch COGS',
            'Variance (Periodic - Perpetual)',
        ];
        $sheet->fromArray([$headers], null, 'A1');
        $sheet->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0A4F78']],
        ]);

        $data = [];
        foreach ($report['rows'] as $r) {
            $data[] = [
                $r['sku'],
                $isAr ? $r['name_ar'] : $r['name_en'],
                $r['opening_qty'],
                $r['manufactured_qty'],
                $r['non_wo_inflow_qty'],
                $r['non_wo_inflow_val'],
                $r['units_sold'],
                $r['adj_outflow_qty'],
                $r['adj_outflow_val'],
                $r['closing_qty'],
                $r['cogs'],
                $r['perpetual_cogs'],
                $r['cogs_variance'],
            ];
        }

        if (! empty($data)) {
            $sheet->fromArray($data, null, 'A2');
        }

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
