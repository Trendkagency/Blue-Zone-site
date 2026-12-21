<?php

namespace Tests\Feature;

use App\Enums\PurchaseReturnStatus;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\PaymentEntry;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AccountsPayableStatementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsPayableStatementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrator'],
            ['slug' => 'super-admin', 'permissions' => ['*'], 'is_system' => true]
        );

        return User::firstOrCreate(
            ['email' => 'ap.tester@bluezone.com'],
            ['name' => 'AP Finance Tester', 'password' => bcrypt('password'), 'role_id' => $role->id, 'status' => 'active']
        );
    }

    private function createBankAccount(): FinancialAccount
    {
        return FinancialAccount::create([
            'code' => 'BANK-AP-01',
            'name_en' => 'AP Bank Account',
            'name_ar' => 'الحساب البنكي للموردين',
            'type' => 'bank',
            'currency' => 'EGP',
            'current_balance' => 10000,
            'is_active' => true,
        ]);
    }

    private function createSupplier(): Supplier
    {
        return Supplier::create([
            'code' => 'SUP-TEST-01',
            'name_en' => 'Nile Raw Materials',
            'name_ar' => 'النيل للمواد الخام',
            'email' => 'nile@example.com',
            'phone' => '01000000002',
            'payment_terms' => 'NET30',
            'is_active' => true,
        ]);
    }

    public function test_supplier_statement_calculates_opening_running_closing_aging_and_deduplicates_payments(): void
    {
        $account = $this->createBankAccount();
        $supplier = $this->createSupplier();
        $admin = $this->createAdminUser();

        $purchaseOrder = PurchaseOrder::create([
            'po_number' => 'PO-AP-0001',
            'supplier_id' => $supplier->id,
            'order_date' => '2026-11-01',
            'destination_location_id' => 'central_wh',
            'status' => 'received',
            'subtotal' => 300,
            'tax_amount' => 0,
            'grand_total' => 300,
            'created_by' => $admin->id,
        ]);

        // 1. Pre-period bill (Nov 1): 1,000 EGP
        PurchaseInvoice::create([
            'invoice_number' => 'PINV-OLD-001',
            'supplier_id' => $supplier->id,
            'invoice_date' => '2026-11-01',
            'due_date' => '2026-12-01',
            'subtotal' => 1000,
            'tax_amount' => 0,
            'grand_total' => 1000,
            'paid_amount' => 400,
            'payment_status' => 'partially_paid',
            'status' => 'approved',
        ]);

        // Pre-period payment: 400 EGP -> Opening Balance before Dec 1 = 600 EGP payable
        FinancialTransaction::create([
            'transaction_number' => 'TXN-AP-00001',
            'type' => 'supplier_payment',
            'direction' => 'debit',
            'financial_account_id' => $account->id,
            'supplier_id' => $supplier->id,
            'amount' => 400,
            'balance_after' => 9600,
            'payment_method' => 'bank_transfer',
            'transaction_date' => '2026-11-10',
            'reference_number' => 'PV-2026-0001',
            'receipt_voucher_number' => 'PV-2026-0001',
        ]);

        // Mirrored PaymentEntry with the same payment number -> MUST BE DEDUPLICATED (not counted twice)
        PaymentEntry::create([
            'payment_number' => 'PV-2026-0001',
            'entry_date' => '2026-11-10',
            'category' => PaymentEntry::CATEGORY_PURCHASE,
            'payee_type' => 'supplier',
            'supplier_id' => $supplier->id,
            'payee_name' => $supplier->name_en,
            'amount_excl_vat' => 400,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'gross_amount' => 400,
            'financial_account_id' => $account->id,
            'payment_method' => 'bank_transfer',
            'status' => 'posted',
        ]);

        // 2. Period bill (Dec 5): 2,000 EGP, unpaid
        PurchaseInvoice::create([
            'invoice_number' => 'PINV-DEC-001',
            'supplier_id' => $supplier->id,
            'invoice_date' => '2026-12-05',
            'due_date' => '2027-01-05',
            'subtotal' => 2000,
            'tax_amount' => 0,
            'grand_total' => 2000,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'status' => 'approved',
        ]);

        // 3. Period bill marked paid WITHOUT a payment voucher (Dec 7): 500 EGP -> auto-settled
        PurchaseInvoice::create([
            'invoice_number' => 'PINV-DEC-002',
            'supplier_id' => $supplier->id,
            'invoice_date' => '2026-12-07',
            'due_date' => '2027-01-07',
            'subtotal' => 500,
            'tax_amount' => 0,
            'grand_total' => 500,
            'paid_amount' => 500,
            'payment_status' => 'paid',
            'status' => 'approved',
        ]);

        // 4. Approved purchase return / debit note (Dec 8): 300 EGP -> Debit
        PurchaseReturn::create([
            'return_number' => 'PR-2026-0001',
            'debit_note_number' => 'DN-2026-0001',
            'purchase_order_id' => $purchaseOrder->id,
            'supplier_id' => $supplier->id,
            'return_date' => '2026-12-08',
            'status' => PurchaseReturnStatus::Approved->value,
            'reason' => 'Damaged goods',
            'subtotal' => 300,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total_amount' => 300,
        ]);

        // 5. Cancelled bill (Dec 9): 999 EGP -> MUST BE EXCLUDED COMPLETELY
        PurchaseInvoice::create([
            'invoice_number' => 'PINV-DEC-003',
            'supplier_id' => $supplier->id,
            'invoice_date' => '2026-12-09',
            'due_date' => '2027-01-09',
            'subtotal' => 999,
            'tax_amount' => 0,
            'grand_total' => 999,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'status' => 'cancelled',
        ]);

        // 6. Period supplier payment (Dec 10): 700 EGP
        FinancialTransaction::create([
            'transaction_number' => 'TXN-AP-00002',
            'type' => 'supplier_payment',
            'direction' => 'debit',
            'financial_account_id' => $account->id,
            'supplier_id' => $supplier->id,
            'amount' => 700,
            'balance_after' => 8900,
            'payment_method' => 'cash',
            'transaction_date' => '2026-12-10',
            'receipt_voucher_number' => 'VCH-2026-0002',
        ]);

        // 7. Draft (not approved) return -> MUST BE EXCLUDED
        PurchaseReturn::create([
            'return_number' => 'PR-2026-0002',
            'purchase_order_id' => $purchaseOrder->id,
            'supplier_id' => $supplier->id,
            'return_date' => '2026-12-11',
            'status' => PurchaseReturnStatus::Draft->value,
            'reason' => 'Pending inspection',
            'subtotal' => 800,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total_amount' => 800,
        ]);

        $service = app(AccountsPayableStatementService::class);
        $report = $service->generate(
            Carbon::parse('2026-12-01'),
            Carbon::parse('2026-12-15'),
            ['supplier_id' => (string) $supplier->id]
        );

        // Opening = 1000 billed - 400 paid = 600
        $this->assertEquals(600.0, $report['totals']['opening_balance']);

        // Period Credit = 2000 + 500 = 2500
        $this->assertEquals(2500.0, $report['totals']['period_credit']);

        // Period Debit = 500 (auto-settled bill) + 300 (debit note) + 700 (payment) = 1500
        $this->assertEquals(1500.0, $report['totals']['period_debit']);

        // Closing = 600 + 2500 - 1500 = 1600
        $this->assertEquals(1600.0, $report['totals']['closing_balance']);

        // Last row running balance === Closing Balance
        $lastRow = end($report['rows']);
        $this->assertEquals(1600.0, $lastRow['running_balance']);

        // Reconciliation & FIFO aging agree
        $this->assertTrue($report['reconciliation']['is_balanced']);
        $this->assertEquals(1, $report['reconciliation']['deduplicated_payment_entries']);
        $this->assertEquals(1, $report['reconciliation']['implicit_paid_count']);
        $this->assertEquals(1600.0, $report['aging']['total_outstanding']);
    }

    public function test_ap_statement_web_page_and_excel_export_work_for_all_suppliers(): void
    {
        $admin = $this->createAdminUser();
        $supplier = $this->createSupplier();

        PurchaseInvoice::create([
            'invoice_number' => 'PINV-WEB-001',
            'supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => 450,
            'tax_amount' => 0,
            'grand_total' => 450,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.finance.ap-statement'));
        $response->assertOk();
        $response->assertSee('Account Payable');
        $response->assertSee('Nile Raw Materials');
        $response->assertSee('PINV-WEB-001');

        $exportResponse = $this->actingAs($admin)->get(route('admin.finance.ap-statement.export'));
        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('Content-Type')
        );
    }
}
