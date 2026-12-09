<?php

namespace Tests\Feature;

use App\Models\CollectionEntry;
use App\Models\Customer;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountsReceivableStatementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsReceivableStatementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrator'],
            ['slug' => 'super-admin', 'permissions' => ['*'], 'is_system' => true]
        );

        return User::firstOrCreate(
            ['email' => 'ar.tester@bluezone.com'],
            ['name' => 'AR Finance Tester', 'password' => bcrypt('password'), 'role_id' => $role->id, 'status' => 'active']
        );
    }

    private function createBankAccount(): FinancialAccount
    {
        return FinancialAccount::create([
            'code' => 'BANK-MAIN-01',
            'name_en' => 'Main Bank Account',
            'name_ar' => 'الحساب البنكي الرئيسي',
            'type' => 'bank',
            'currency' => 'EGP',
            'current_balance' => 10000,
            'is_active' => true,
        ]);
    }

    public function test_customer_statement_calculates_opening_running_closing_aging_and_deduplicates_payments(): void
    {
        $account = $this->createBankAccount();
        $customer = Customer::create([
            'name' => 'Al-Shifa Pharmacy',
            'email' => 'shifa@example.com',
            'phone' => '01000000001',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);

        // 1. Pre-period invoice (45 days before Dec 15 -> 31-60 aging bucket): 1,000 EGP
        $oldOrder = Order::create([
            'order_number' => 'ORD-OLD-001',
            'invoice_number' => 'INV-OLD-001',
            'channel' => 'offline',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'date' => '2026-11-01',
            'status' => 'Delivered',
            'payment_status' => 'Pending',
            'subtotal' => 1000,
            'tax' => 0,
            'total' => 1000,
        ]);

        // Pre-period partial payment: 400 EGP -> Opening Balance before Dec 1 = 600 EGP
        FinancialTransaction::create([
            'transaction_number' => 'TXN-2026-00001',
            'type' => 'customer_payment',
            'direction' => 'credit',
            'financial_account_id' => $account->id,
            'order_id' => $oldOrder->id,
            'customer_id' => $customer->id,
            'amount' => 400,
            'balance_after' => 10400,
            'payment_method' => 'bank_transfer',
            'transaction_date' => '2026-11-10',
            'reference_number' => 'COL-2026-0001',
            'receipt_voucher_number' => 'RCP-2026-0001',
        ]);

        // Mirrored CollectionEntry with same collection_number -> MUST BE DEDUPLICATED (not double counted!)
        CollectionEntry::create([
            'collection_number' => 'COL-2026-0001',
            'entry_date' => '2026-11-10',
            'category' => CollectionEntry::CATEGORY_SALES,
            'source_type' => 'customer',
            'customer_id' => $customer->id,
            'order_id' => $oldOrder->id,
            'amount_excl_vat' => 400,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'gross_amount' => 400,
            'financial_account_id' => $account->id,
            'payment_method' => 'bank_transfer',
            'status' => 'posted',
        ]);

        // 2. Period Invoice (Dec 5): 2,000 EGP (unpaid)
        Order::create([
            'order_number' => 'ORD-DEC-001',
            'invoice_number' => 'INV-DEC-001',
            'channel' => 'offline',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'date' => '2026-12-05',
            'status' => 'Delivered',
            'payment_status' => 'Pending',
            'subtotal' => 2000,
            'tax' => 0,
            'total' => 2000,
        ]);

        // 3. Period Paid Online Order WITHOUT separate voucher (Dec 7): 500 EGP -> auto-settled (Debit 500 + Credit 500)
        Order::create([
            'order_number' => 'ORD-DEC-002',
            'invoice_number' => 'INV-DEC-002',
            'channel' => 'online',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'date' => '2026-12-07',
            'status' => 'Delivered',
            'payment_status' => 'Paid',
            'subtotal' => 500,
            'tax' => 0,
            'total' => 500,
        ]);

        // 4. Period Returned Order (Dec 8): 300 EGP -> Debit 300 + Credit Note 300 (net 0)
        Order::create([
            'order_number' => 'ORD-DEC-003',
            'invoice_number' => 'INV-DEC-003',
            'channel' => 'offline',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'date' => '2026-12-08',
            'status' => 'Returned',
            'payment_status' => 'Pending',
            'subtotal' => 300,
            'tax' => 0,
            'total' => 300,
        ]);

        // 5. Cancelled Order (Dec 9): 999 EGP -> MUST BE EXCLUDED COMPLETELY
        Order::create([
            'order_number' => 'ORD-DEC-004',
            'invoice_number' => 'INV-DEC-004',
            'channel' => 'offline',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'date' => '2026-12-09',
            'status' => 'Cancelled',
            'payment_status' => 'Pending',
            'subtotal' => 999,
            'tax' => 0,
            'total' => 999,
        ]);

        // 6. Period Payment (Dec 10): 700 EGP
        FinancialTransaction::create([
            'transaction_number' => 'TXN-2026-00002',
            'type' => 'customer_payment',
            'direction' => 'credit',
            'financial_account_id' => $account->id,
            'customer_id' => $customer->id,
            'amount' => 700,
            'balance_after' => 11100,
            'payment_method' => 'cash',
            'transaction_date' => '2026-12-10',
            'receipt_voucher_number' => 'RCP-2026-0002',
        ]);

        // 7. Non-customer equity collection -> MUST BE EXCLUDED from AR
        CollectionEntry::create([
            'collection_number' => 'COL-2026-EQ01',
            'entry_date' => '2026-12-11',
            'category' => CollectionEntry::CATEGORY_EQUITIES,
            'source_type' => 'other',
            'amount_excl_vat' => 5000,
            'vat_rate' => 0,
            'vat_amount' => 0,
            'gross_amount' => 5000,
            'payment_method' => 'bank_transfer',
            'status' => 'posted',
        ]);

        $service = app(AccountsReceivableStatementService::class);
        $report = $service->generate(
            Carbon::parse('2026-12-01'),
            Carbon::parse('2026-12-15'),
            ['customer_id' => (string) $customer->id]
        );

        // Opening = 1000 - 400 = 600
        $this->assertEquals(600.0, $report['totals']['opening_balance']);

        // Period Debit = 2000 + 500 + 300 = 2800
        $this->assertEquals(2800.0, $report['totals']['period_debit']);

        // Period Credit = 500 (auto-settled Paid) + 300 (Credit Note) + 700 (Payment) = 1500
        $this->assertEquals(1500.0, $report['totals']['period_credit']);

        // Closing = 600 + 2800 - 1500 = 1900
        $this->assertEquals(1900.0, $report['totals']['closing_balance']);

        // Last row running balance === Closing Balance
        $lastRow = end($report['rows']);
        $this->assertEquals(1900.0, $lastRow['running_balance']);

        // Reconciliation & FIFO Aging match 100%
        $this->assertTrue($report['reconciliation']['is_balanced']);
        $this->assertEquals(1, $report['reconciliation']['deduplicated_collections']);
        $this->assertEquals(1, $report['reconciliation']['implicit_paid_count']);
        $this->assertEquals(1900.0, $report['aging']['total_outstanding']);
    }

    public function test_ar_statement_web_page_and_excel_export_work_for_all_customers(): void
    {
        $admin = $this->createAdminUser();

        Order::create([
            'order_number' => 'ORD-GUEST-001',
            'invoice_number' => 'INV-GUEST-001',
            'channel' => 'offline',
            'customer_id' => null,
            'customer_name' => 'Walk-in Clinic',
            'date' => now()->toDateString(),
            'status' => 'Confirmed',
            'payment_status' => 'Pending',
            'subtotal' => 450,
            'tax' => 0,
            'total' => 450,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.finance.ar-statement'));
        $response->assertOk();
        $response->assertSee('Accounts Receivable');
        $response->assertSee('Walk-in Clinic');
        $response->assertSee('INV-GUEST-001');

        $exportResponse = $this->actingAs($admin)->get(route('admin.finance.ar-statement.export'));
        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('Content-Type')
        );
    }
}
