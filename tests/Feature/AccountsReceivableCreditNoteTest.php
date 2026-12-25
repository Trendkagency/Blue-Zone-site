<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Services\AccountsReceivableStatementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * QA: the AR customer statement's "Sales Returns / Credit Notes" filter.
 *
 * In this application a sales return is an order whose status is Returned;
 * there is no separate credit-note table. These tests pin the behaviour the
 * filter depends on, so the entry, the filter and the balance cannot drift
 * apart without a failing test.
 */
class AccountsReceivableCreditNoteTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): Customer
    {
        return Customer::create([
            'name' => 'QA Returns Customer',
            'email' => 'qa.returns@example.test',
            'phone' => '01000000001',
            'status' => 'active',
        ]);
    }

    private function order(Customer $customer, string $status, float $total, string $suffix = '1'): Order
    {
        return Order::create([
            'order_number' => 'QA-ORD-' . $suffix,
            'invoice_number' => 'QA-INV-' . $suffix,
            'channel' => 'offline',
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => $status,
            'payment_status' => 'Pending',
            'subtotal' => $total,
            'total' => $total,
        ]);
    }

    public function test_a_returned_order_credits_the_full_invoice_and_nets_to_zero(): void
    {
        $customer = $this->customer();
        $this->order($customer, 'Returned', 210.45);

        $report = app(AccountsReceivableStatementService::class)
            ->generate(now()->subMonth(), now()->addDay(), ['customer_id' => (string) $customer->id]);

        $creditNotes = array_values(array_filter($report['rows'], fn ($row) => $row['type_code'] === 'credit_note'));

        $this->assertCount(1, $creditNotes, 'A returned order must produce exactly one credit-note line.');
        $this->assertSame('CN-QA-INV-1', $creditNotes[0]['document_no']);
        $this->assertEquals(210.45, $creditNotes[0]['credit']);
        $this->assertEquals(0.0, $creditNotes[0]['debit']);

        // Invoice debit 210.45 less the credit note of the same amount.
        $this->assertEquals(0.0, (float) $report['totals']['closing_balance']);
    }

    public function test_the_credit_note_filter_returns_only_the_returns(): void
    {
        $customer = $this->customer();
        $this->order($customer, 'Delivered', 500.00, '1');
        $this->order($customer, 'Returned', 120.00, '2');

        $service = app(AccountsReceivableStatementService::class);

        $all = $service->generate(now()->subMonth(), now()->addDay(), ['customer_id' => (string) $customer->id]);
        $filtered = $service->generate(now()->subMonth(), now()->addDay(), [
            'customer_id' => (string) $customer->id,
            'type' => 'credit_note',
        ]);

        $this->assertCount(3, $all['rows'], 'Two invoices plus one credit note.');
        $this->assertCount(1, $filtered['rows'], 'The filter must show the credit note and nothing else.');
        $this->assertSame('credit_note', $filtered['rows'][0]['type_code']);
        $this->assertEquals(120.00, $filtered['rows'][0]['credit']);

        // The filter narrows the display only; the true balance still counts everything.
        $this->assertEquals(500.00, (float) $all['totals']['closing_balance']);
        $this->assertEquals(500.00, (float) $filtered['totals']['closing_balance']);
        $this->assertTrue($filtered['totals']['is_filtered_subset']);
    }

    public function test_the_return_status_is_matched_regardless_of_case(): void
    {
        $customer = $this->customer();
        $this->order($customer, 'RETURNED', 75.10);

        $report = app(AccountsReceivableStatementService::class)
            ->generate(now()->subMonth(), now()->addDay(), ['customer_id' => (string) $customer->id]);

        $types = array_column($report['rows'], 'type_code');
        $this->assertContains('credit_note', $types, 'Status matching must not depend on capitalisation.');
        $this->assertEquals(0.0, (float) $report['totals']['closing_balance']);
    }

    public function test_a_cancelled_order_never_reaches_the_statement(): void
    {
        $customer = $this->customer();
        $this->order($customer, 'Cancelled', 300.00);

        $report = app(AccountsReceivableStatementService::class)
            ->generate(now()->subMonth(), now()->addDay(), ['customer_id' => (string) $customer->id]);

        $this->assertCount(0, $report['rows']);
        $this->assertEquals(0.0, (float) $report['totals']['closing_balance']);
    }
}
