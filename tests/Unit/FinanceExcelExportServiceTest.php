<?php

namespace Tests\Unit;

use App\Models\CollectionEntry;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\PaymentEntry;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Services\Finance\FinanceExcelExportService;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class FinanceExcelExportServiceTest extends TestCase
{
    private function loadWorkbookFromResponse(StreamedResponse $response): Spreadsheet
    {
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $binary = (string) ob_get_clean();

        $this->assertNotEmpty($binary);
        $tmp = tempnam(sys_get_temp_dir(), 'bz_fin_xlsx_');
        file_put_contents($tmp, $binary);
        try {
            return IOFactory::load($tmp);
        } finally {
            @unlink($tmp);
        }
    }

    private function makeAccount(int $id, string $code, string $nameEn, string $nameAr, string $type, float $initial, float $current): FinancialAccount
    {
        $acc = new FinancialAccount([
            'code' => $code,
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'type' => $type,
            'bank_name' => $type === 'cash' ? 'Cash in Vault' : 'Commercial Bank',
            'account_number' => 'ACC-' . $id . '000',
            'iban' => $type === 'bank' ? 'EG0010000000000' . $id : null,
            'currency' => 'EGP',
            'initial_balance' => $initial,
            'current_balance' => $current,
            'is_active' => true,
        ]);
        $acc->id = $id;

        return $acc;
    }

    public function test_dashboard_export_builds_three_formatted_sheets_with_rtl_support(): void
    {
        $acc = $this->makeAccount(1, 'ACC-CASH', 'Central Vault', 'الخزينة المركزية', 'cash', 10000, 35000);
        $analytics = [
            'accounts' => collect([$acc]),
            'totalTreasuryBalance' => 35000.0,
            'totalSalesInvoiced' => 50000.0,
            'totalReceivables' => 12000.0,
            'totalPurchasesInvoiced' => 20000.0,
            'totalPayables' => 5000.0,
            'totalExpenses' => 4500.0,
            'netCashflow' => 18500.0,
            'chartDays' => ['15 Dec', '16 Dec', '17 Dec'],
            'chartIncome' => [5000.0, 2000.0, 3000.0],
            'chartExpense' => [1000.0, 500.0, 800.0],
            'recentTransactions' => collect(),
            'expensesByCategory' => collect(),
            'unpaidOrdersCount' => 2,
            'unpaidBillsCount' => 1,
        ];

        $service = FinanceExcelExportService::getInstance();
        $wbAr = $this->loadWorkbookFromResponse($service->exportDashboard($analytics, true));
        $this->assertSame(3, $wbAr->getSheetCount());
        $this->assertTrue($wbAr->getSheet(0)->getRightToLeft());
        $this->assertTrue($wbAr->getSheet(1)->getRightToLeft());

        // Sheet 2 should have live net & cumulative formulas
        $sheet2 = $wbAr->getSheet(1);
        $this->assertStringStartsWith('=B', (string) $sheet2->getCell('D5')->getValue());
        $this->assertStringStartsWith('=SUM(', (string) $sheet2->getCell('B8')->getValue());

        $wbEn = $this->loadWorkbookFromResponse($service->exportDashboard($analytics, false));
        $this->assertFalse($wbEn->getSheet(0)->getRightToLeft());
    }

    public function test_sales_and_purchase_invoices_exports_include_sum_and_due_formulas(): void
    {
        $service = FinanceExcelExportService::getInstance();

        $order = new Order([
            'order_number' => 'BZ-10500',
            'invoice_number' => 'INV-10500',
            'channel' => 'online',
            'customer_name' => 'Dr. Mona',
            'customer_email' => 'mona@clinic.test',
            'payment_method' => 'bank_transfer',
            'payment_status' => 'Partially Paid',
            'subtotal' => 1000,
            'discount' => 100,
            'shipping' => 50,
            'tax' => 90,
            'total' => 1040,
        ]);
        $order->date = Carbon::parse('2026-12-17');
        $order->paid_amount = 400;

        $wbSales = $this->loadWorkbookFromResponse($service->exportSalesInvoices(collect([$order]), ['payment_status' => 'Partially Paid'], false));
        $s = $wbSales->getActiveSheet();
        $this->assertSame('=MAX(0,M8-N8)', $s->getCell('O8')->getValue());
        $this->assertSame('=SUM(M8:M8)', $s->getCell('M9')->getValue());

        $supplier = new Supplier(['name_en' => 'BioActives GmbH', 'name_ar' => 'بايو أكتيفز']);
        $bill = new PurchaseInvoice([
            'invoice_number' => 'PINV-2026-009',
            'subtotal' => 2000,
            'tax_amount' => 280,
            'grand_total' => 2280,
            'paid_amount' => 1000,
            'payment_status' => 'partially_paid',
            'status' => 'approved',
        ]);
        $bill->invoice_date = Carbon::parse('2026-12-10');
        $bill->due_date = Carbon::parse('2027-01-10');
        $bill->setRelation('supplier', $supplier);

        $wbPurch = $this->loadWorkbookFromResponse($service->exportPurchaseInvoices(collect([$bill]), [], false));
        $p = $wbPurch->getActiveSheet();
        $this->assertSame('=MAX(0,K8-L8)', $p->getCell('M8')->getValue());
        $this->assertSame('=SUM(K8:K8)', $p->getCell('K9')->getValue());
    }

    public function test_collections_payments_vouchers_and_expenses_exports_generate_valid_xlsx(): void
    {
        $service = FinanceExcelExportService::getInstance();
        $acc = $this->makeAccount(1, 'ACC-ALRAJHI', 'Main Bank', 'البنك الرئيسي', 'bank', 50000, 60000);

        $col = new CollectionEntry([
            'collection_number' => 'COL-2026-001',
            'category' => 'sales',
            'source_type' => 'customer',
            'customer_source' => 'Clinic Alpha',
            'amount_excl_vat' => 500,
            'vat_rate' => 14,
            'vat_amount' => 70,
            'gross_amount' => 570,
            'payment_method' => 'bank_transfer',
            'status' => 'posted',
        ]);
        $col->entry_date = Carbon::parse('2026-12-17');
        $col->setRelation('financialAccount', $acc);

        $wbCol = $this->loadWorkbookFromResponse($service->exportCollectionEntries(collect([$col]), [], false));
        $this->assertSame('=SUM(L8:L8)', $wbCol->getActiveSheet()->getCell('L9')->getValue());

        $pay = new PaymentEntry([
            'payment_number' => 'PAY-2026-001',
            'category' => 'purchase',
            'payee_type' => 'supplier',
            'payee_name' => 'Supplier X',
            'amount_excl_vat' => 1000,
            'vat_rate' => 14,
            'vat_amount' => 140,
            'gross_amount' => 1140,
            'payment_method' => 'bank_transfer',
            'status' => 'posted',
        ]);
        $pay->entry_date = Carbon::parse('2026-12-17');
        $pay->setRelation('financialAccount', $acc);

        $wbPay = $this->loadWorkbookFromResponse($service->exportPaymentEntries(collect([$pay]), [], false));
        $this->assertSame('=SUM(L8:L8)', $wbPay->getActiveSheet()->getCell('L9')->getValue());

        $tx = new FinancialTransaction([
            'transaction_number' => 'TXN-2026-00010',
            'receipt_voucher_number' => 'RCP-2026-00010',
            'type' => 'customer_payment',
            'direction' => 'credit',
            'amount' => 570,
            'balance_after' => 60570,
            'payment_method' => 'bank_transfer',
        ]);
        $tx->transaction_date = Carbon::parse('2026-12-17');
        $tx->setRelation('account', $acc);

        $wbCustPay = $this->loadWorkbookFromResponse($service->exportCustomerPayments(collect([$tx]), [], false));
        $this->assertSame('=SUM(I8:I8)', $wbCustPay->getActiveSheet()->getCell('I9')->getValue());

        $wbSupPay = $this->loadWorkbookFromResponse($service->exportSupplierPayments(collect([$tx]), [], true));
        $this->assertTrue($wbSupPay->getActiveSheet()->getRightToLeft());

        $cat = new ExpenseCategory(['name_en' => 'Logistics', 'name_ar' => 'لوجستيات']);
        $exp = new Expense([
            'expense_number' => 'EXP-2026-001',
            'title_en' => 'Cold Chain Shipping',
            'title_ar' => 'شحن مبرد',
            'amount' => 300,
            'tax_amount' => 42,
            'total_amount' => 342,
            'payment_method' => 'cash',
            'status' => 'approved',
        ]);
        $exp->expense_date = Carbon::parse('2026-12-17');
        $exp->setRelation('category', $cat);
        $exp->setRelation('account', $acc);

        $wbExp = $this->loadWorkbookFromResponse($service->exportExpenses(collect([$exp]), [], false));
        $this->assertSame(2, $wbExp->getSheetCount());
        $this->assertSame('=SUM(L8:L8)', $wbExp->getSheet(0)->getCell('L9')->getValue());
    }

    public function test_four_cash_and_bank_accounts_individual_and_consolidated_workbooks(): void
    {
        $service = FinanceExcelExportService::getInstance();

        $accounts = collect([
            $this->makeAccount(1, 'ACC-CASH', 'Central HQ Petty Cash Vault', 'خزينة المقر الرئيسي', 'cash', 35000, 35000),
            $this->makeAccount(2, 'ACC-MADA', 'Corporate Online Payment Gateway', 'بوابة الدفع الإلكتروني', 'gateway', 100000, 125400),
            $this->makeAccount(3, 'ACC-SNB', 'Treasury & Capital Reserve Account', 'حساب الاحتياطي ورأس المال', 'bank', 850000, 850000),
            $this->makeAccount(4, 'ACC-ALRAJHI', 'CIB / Al Rajhi Main Operations Bank', 'بنك العمليات الرئيسي', 'bank', 400000, 442758.18),
        ]);

        $txIn = new FinancialTransaction([
            'transaction_number' => 'TXN-2026-00101',
            'type' => 'customer_payment',
            'direction' => 'credit',
            'amount' => 5000,
            'payment_method' => 'bank_transfer',
            'notes' => 'Invoice Settlement',
        ]);
        $txIn->transaction_date = Carbon::parse('2026-12-15');

        $txOut = new FinancialTransaction([
            'transaction_number' => 'TXN-2026-00102',
            'type' => 'expense',
            'direction' => 'debit',
            'amount' => 1200,
            'payment_method' => 'bank_transfer',
            'notes' => 'Courier Fee',
        ]);
        $txOut->transaction_date = Carbon::parse('2026-12-16');

        // 1. Single Account Statement with Opening Balance + Running Balance formulas
        $wbSingle = $this->loadWorkbookFromResponse(
            $service->exportAccountStatement($accounts[3], collect([$txIn, $txOut]), 400000.0, [], false)
        );
        $sheet = $wbSingle->getActiveSheet();
        $this->assertSame(400000.0, (float) $sheet->getCell('I8')->getValue());
        $this->assertSame('=I8+G9-H9', $sheet->getCell('I9')->getValue());
        $this->assertSame('=I9+G10-H10', $sheet->getCell('I10')->getValue());
        $this->assertSame('=SUM(G9:G10)', $sheet->getCell('G11')->getValue());
        $this->assertSame('=SUM(H9:H10)', $sheet->getCell('H11')->getValue());
        $this->assertSame('=I10', $sheet->getCell('I11')->getValue());

        // 2. Consolidated 4-Account Treasury Workbook (1 Summary + 4 Account Statement Sheets = 5 Sheets)
        $ledgers = [
            1 => ['transactions' => collect(), 'opening_balance' => 35000.0, 'total_credits' => 0.0, 'total_debits' => 0.0],
            2 => ['transactions' => collect([$txIn]), 'opening_balance' => 100000.0, 'total_credits' => 5000.0, 'total_debits' => 0.0],
            3 => ['transactions' => collect(), 'opening_balance' => 850000.0, 'total_credits' => 0.0, 'total_debits' => 0.0],
            4 => ['transactions' => collect([$txIn, $txOut]), 'opening_balance' => 400000.0, 'total_credits' => 5000.0, 'total_debits' => 1200.0],
        ];

        $wbAll = $this->loadWorkbookFromResponse($service->exportAllAccountsWorkbook($accounts, $ledgers, [], true));
        $this->assertSame(5, $wbAll->getSheetCount());
        $this->assertTrue($wbAll->getSheet(0)->getRightToLeft());
        $this->assertSame('=SUM(L8:L11)', $wbAll->getSheet(0)->getCell('L12')->getValue());
    }
}
