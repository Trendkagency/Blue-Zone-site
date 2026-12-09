<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Location;
use App\Services\CurrencyService;
use App\Services\InventoryReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryReportController extends Controller
{
    public function __construct(protected InventoryReportService $reportService)
    {
    }

    /**
     * Display the Multi-Warehouse Inventory Valuation Report.
     */
    public function index(Request $request): View
    {
        $this->authorizeAccess($request);

        $filters = $this->resolveFilters($request);
        $report = $this->reportService->generate($filters);

        return view('admin.finance.inventory-report.index', [
            'report' => $report,
            'filters' => $filters,
            'categories' => Category::orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'allLocations' => Location::orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'is_active']),
            'currencyCode' => CurrencyService::code(),
            'currencySymbol' => CurrencyService::symbol(),
        ]);
    }

    /**
     * Export the Multi-Warehouse Inventory Report as .xlsx with live Excel formulas.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAccess($request);

        $filters = $this->resolveFilters($request);
        $report = $this->reportService->generate($filters);
        $currencyCode = CurrencyService::code();
        $isAr = app()->getLocale() === 'ar';

        $spreadsheet = new Spreadsheet();
        $mainSheet = $spreadsheet->getActiveSheet();
        $this->buildMainSheet($mainSheet, $report, $currencyCode, $isAr);

        $auditSheet = $spreadsheet->createSheet();
        $this->buildAuditSheet($auditSheet, $report, $currencyCode, $isAr);

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'inventory_report_' . now()->format('Y-m-d_His') . '.xlsx';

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
            || $user->hasPermission('inventory.view')
            || $user->hasPermission('inventory')
            || $user->hasPermission('reports.view')
            || $user->hasPermission('reports');

        if (! $allowed) {
            abort(403, __('admin.permission_denied', ['default' => 'Access Denied: You lack permission to view Inventory Report.']));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveFilters(Request $request): array
    {
        return [
            'category_id' => $request->query('category_id', 'all'),
            'location_ids' => array_values(array_filter((array) $request->query('location_ids', []))),
            'search' => trim((string) $request->query('search', '')),
            'only_in_stock' => filter_var($request->query('only_in_stock', false), FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function buildMainSheet(Worksheet $sheet, array $report, string $currencyCode, bool $isAr): void
    {
        $sheet->setTitle('Inventory Report');
        $warehouses = $report['warehouses'];
        $rows = $report['rows'];

        // Columns: A = Product, then 2 cols per warehouse (Qty, Value), then Total Qty, Total Value
        $totalColIndex = 1 + (count($warehouses) * 2) + 2;
        $lastColLetter = Coordinate::stringFromColumnIndex($totalColIndex);

        // Title Banner (Row 1)
        $sheet->setCellValue('A1', 'Inventory Report');
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        // Headers (Row 2)
        $headers = ['Product'];
        $qtyCols = [];
        $valCols = [];
        $colIdx = 2;

        foreach ($warehouses as $wh) {
            $whLabel = $isAr ? $wh['name_ar'] : $wh['name_en'];
            $headers[] = $whLabel;
            $headers[] = "Value ({$currencyCode})";
            $qtyCols[] = Coordinate::stringFromColumnIndex($colIdx);
            $valCols[] = Coordinate::stringFromColumnIndex($colIdx + 1);
            $colIdx += 2;
        }

        $totalQtyCol = Coordinate::stringFromColumnIndex($colIdx);
        $totalValCol = Coordinate::stringFromColumnIndex($colIdx + 1);
        $headers[] = 'Total Qty';
        $headers[] = "Total Value ({$currencyCode})";

        $sheet->fromArray([$headers], null, 'A2');
        $sheet->getStyle("A2:{$lastColLetter}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD9E1F2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF94A3B8']]],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $startRow = 3;
        $count = count($rows);
        $lastRow = max($startRow, $startRow + $count - 1);
        $totalRow = $startRow + max(1, $count);

        if ($count === 0) {
            $sheet->setCellValue("A{$startRow}", $isAr ? 'لا توجد منتجات' : 'No products matched');
            for ($c = 2; $c <= $colIdx - 1; $c++) {
                $letter = Coordinate::stringFromColumnIndex($c);
                $sheet->setCellValue("{$letter}{$startRow}", 0);
            }
            $this->applyRowTotalFormulas($sheet, $startRow, $qtyCols, $valCols, $totalQtyCol, $totalValCol);
        } else {
            foreach ($rows as $idx => $r) {
                $rowNum = $startRow + $idx;
                $sheet->setCellValue("A{$rowNum}", $isAr ? $r['name_ar'] : $r['name_en']);

                $c = 2;
                foreach ($warehouses as $wh) {
                    $cellData = $r['warehouses'][$wh['id']] ?? ['qty' => 0, 'value' => 0.0];
                    $qLetter = Coordinate::stringFromColumnIndex($c);
                    $vLetter = Coordinate::stringFromColumnIndex($c + 1);
                    $sheet->setCellValue("{$qLetter}{$rowNum}", (int) $cellData['qty']);
                    $sheet->setCellValue("{$vLetter}{$rowNum}", (float) $cellData['value']);
                    $c += 2;
                }

                $this->applyRowTotalFormulas($sheet, $rowNum, $qtyCols, $valCols, $totalQtyCol, $totalValCol);
            }
        }

        // Bottom Total Row (Sum across all quantity and value columns)
        $sheet->setCellValue("A{$totalRow}", 'Total');
        for ($c = 2; $c <= $totalColIndex; $c++) {
            $letter = Coordinate::stringFromColumnIndex($c);
            $sheet->setCellValue("{$letter}{$totalRow}", "=SUM({$letter}{$startRow}:{$letter}{$lastRow})");
        }

        $sheet->getStyle("A{$totalRow}:{$lastColLetter}{$totalRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD9E1F2']],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF64748B']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['argb' => 'FF1F4E78']],
            ],
        ]);

        // Number Formats
        foreach ($qtyCols as $qCol) {
            $sheet->getStyle("{$qCol}{$startRow}:{$qCol}{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $sheet->getStyle("{$totalQtyCol}{$startRow}:{$totalQtyCol}{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');

        foreach ($valCols as $vCol) {
            $sheet->getStyle("{$vCol}{$startRow}:{$vCol}{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->getStyle("{$totalValCol}{$startRow}:{$totalValCol}{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');

        for ($c = 1; $c <= $totalColIndex; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }
    }

    /**
     * @param  array<int, string>  $qtyCols
     * @param  array<int, string>  $valCols
     */
    private function applyRowTotalFormulas(
        Worksheet $sheet,
        int $rowNum,
        array $qtyCols,
        array $valCols,
        string $totalQtyCol,
        string $totalValCol
    ): void {
        if (! empty($qtyCols)) {
            $qSum = implode('+', array_map(fn ($col) => "{$col}{$rowNum}", $qtyCols));
            $vSum = implode('+', array_map(fn ($col) => "{$col}{$rowNum}", $valCols));
            $sheet->setCellValue("{$totalQtyCol}{$rowNum}", "={$qSum}");
            $sheet->setCellValue("{$totalValCol}{$rowNum}", "={$vSum}");
        } else {
            $sheet->setCellValue("{$totalQtyCol}{$rowNum}", 0);
            $sheet->setCellValue("{$totalValCol}{$rowNum}", 0);
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function buildAuditSheet(Worksheet $sheet, array $report, string $currencyCode, bool $isAr): void
    {
        $sheet->setTitle('Batch & Audit');
        $warehouses = $report['warehouses'];

        $headers = [
            'SKU',
            'Product',
            'Warehouse',
            'Physical Owned Qty',
            'Available Qty',
            'Reserved Qty',
            'Batch Sum Qty',
            'Quarantine Qty',
            'Expired Qty',
            "Unit Cost ({$currencyCode})",
            "Total Value ({$currencyCode})",
            'Valuation Source',
            'Ledger Synced?',
        ];
        $sheet->fromArray([$headers], null, 'A1');
        $sheet->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0A4F78']],
        ]);

        $data = [];
        foreach ($report['rows'] as $row) {
            foreach ($warehouses as $wh) {
                $cell = $row['warehouses'][$wh['id']];
                if ($cell['qty'] === 0 && $cell['batch_qty'] === 0) {
                    continue;
                }
                $data[] = [
                    $row['sku'],
                    $isAr ? $row['name_ar'] : $row['name_en'],
                    $isAr ? $wh['name_ar'] : $wh['name_en'],
                    $cell['qty'],
                    $cell['available_qty'],
                    $cell['reserved_qty'],
                    $cell['batch_qty'],
                    $cell['quarantine_qty'],
                    $cell['expired_qty'],
                    $cell['unit_cost'],
                    $cell['value'],
                    $cell['valuation_source'],
                    $cell['batch_mismatch'] ? 'MISMATCH' : 'SYNCED',
                ];
            }
        }

        if (! empty($data)) {
            $sheet->fromArray($data, null, 'A2');
        }

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
