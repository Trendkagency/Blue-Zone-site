<?php

namespace App\Services;

use App\Models\CollectionEntry;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Accounts Receivable (AR) & Customer Statement Accounting Engine.
 *
 * Guarantees zero double-counting across:
 *   1. Sales Invoices (Order.total — Debit)
 *   2. Sales Returns / Credit Notes (Returned Orders — Credit)
 *   3. Explicit Customer Payments (FinancialTransaction type=customer_payment — Credit)
 *   4. Un-mirrored Customer Collection Entries (CollectionEntry — Credit)
 *   5. Implicit Direct Payments on Paid Online/POS Orders without a separate voucher (Credit)
 *
 * Accounting Identity:
 *   Closing Balance = Opening Balance + Period Debit - Period Credit
 *   Running Balance[i] = Running Balance[i-1] + Debit[i] - Credit[i]
 */
class AccountsReceivableStatementService
{
    private const CUSTOMER_COLLECTION_CATEGORIES = [
        CollectionEntry::CATEGORY_SALES,
        CollectionEntry::CATEGORY_ONLINE_SALES_AUTO,
    ];

    /**
     * Generate the full Accounts Receivable & Customer Statement dataset.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function generate(Carbon $from, Carbon $to, array $filters = []): array
    {
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }

        $fromDate = $from->copy()->startOfDay();
        $toDate = $to->copy()->endOfDay();
        $fromStr = $fromDate->toDateString();
        $toStr = $toDate->toDateString();

        $customerFilter = (string) ($filters['customer_id'] ?? 'all');
        $typeFilter = (string) ($filters['type'] ?? 'all');
        $search = trim((string) ($filters['search'] ?? ''));

        $selectedCustomer = null;
        if ($customerFilter !== 'all' && $customerFilter !== 'guest' && ctype_digit($customerFilter)) {
            $selectedCustomer = Customer::withTrashed()->find((int) $customerFilter);
        }

        // 1. Build unified, deduplicated AR ledger up to $toStr
        $ledgerBuild = $this->buildUnifiedLedger($toStr, $customerFilter);
        $allEntries = $ledgerBuild['entries'];
        $reconciliationMeta = $ledgerBuild['meta'];

        // 2. Compute Opening Balance (strictly before $fromStr) & collect Period Entries ($fromStr .. $toStr)
        $openingBalance = 0.0;
        $openingDebit = 0.0;
        $openingCredit = 0.0;
        $periodEntries = [];
        $customerSummaryMap = [];

        foreach ($allEntries as $entry) {
            $cKey = $entry['customer_key'];
            if (! isset($customerSummaryMap[$cKey])) {
                $customerSummaryMap[$cKey] = [
                    'customer_key' => $cKey,
                    'customer_id' => $entry['customer_id'],
                    'customer_name' => $entry['customer_name'],
                    'customer_phone' => $entry['customer_phone'],
                    'customer_email' => $entry['customer_email'],
                    'is_guest' => $entry['customer_id'] === null,
                    'opening_balance' => 0.0,
                    'period_debit' => 0.0,
                    'period_credit' => 0.0,
                    'closing_balance' => 0.0,
                    'invoice_count' => 0,
                    'payment_count' => 0,
                ];
            }

            if ($entry['date'] < $fromStr) {
                $openingDebit += $entry['debit'];
                $openingCredit += $entry['credit'];
                $openingBalance += ($entry['debit'] - $entry['credit']);
                $customerSummaryMap[$cKey]['opening_balance'] += ($entry['debit'] - $entry['credit']);
            } else {
                $customerSummaryMap[$cKey]['period_debit'] += $entry['debit'];
                $customerSummaryMap[$cKey]['period_credit'] += $entry['credit'];
                if ($entry['type_code'] === 'invoice') {
                    $customerSummaryMap[$cKey]['invoice_count']++;
                } elseif (in_array($entry['type_code'], ['payment', 'collection', 'direct_payment'], true)) {
                    $customerSummaryMap[$cKey]['payment_count']++;
                }

                $periodEntries[] = $entry;
            }
        }

        $openingBalance = round($openingBalance, 2);

        // 3. Sort Period Entries deterministically: Date ASC -> Type Priority ASC -> Source ID ASC
        usort($periodEntries, static function (array $a, array $b): int {
            return strcmp($a['date'], $b['date'])
                ?: ($a['sort_priority'] <=> $b['sort_priority'])
                ?: ($a['source_id'] <=> $b['source_id'])
                ?: strcmp($a['document_no'], $b['document_no']);
        });

        // 4. Optional display filtering (type / document search) while preserving accounting totals
        $filteredPeriodEntries = array_values(array_filter($periodEntries, static function (array $row) use ($typeFilter, $search): bool {
            if ($typeFilter !== 'all' && $row['type_code'] !== $typeFilter) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(
                    $row['document_no'] . ' ' . $row['customer_name'] . ' ' . $row['type_en'] . ' ' . $row['type_ar'] . ' ' . ($row['notes'] ?? '')
                );
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        }));

        // 5. Compute Running Balance across transactions
        $isFilteredSubset = ($typeFilter !== 'all' || $search !== '');
        $running = $isFilteredSubset ? 0.0 : $openingBalance;
        $periodDebit = 0.0;
        $periodCredit = 0.0;
        $rows = [];

        foreach ($filteredPeriodEntries as $entry) {
            $debit = round((float) $entry['debit'], 2);
            $credit = round((float) $entry['credit'], 2);
            $running = round($running + $debit - $credit, 2);

            $periodDebit += $debit;
            $periodCredit += $credit;

            $entry['debit'] = $debit;
            $entry['credit'] = $credit;
            $entry['running_balance'] = $running;
            $rows[] = $entry;
        }

        $periodDebit = round($periodDebit, 2);
        $periodCredit = round($periodCredit, 2);

        // Unfiltered true accounting closing balance
        $truePeriodDebit = round(array_sum(array_column($periodEntries, 'debit')), 2);
        $truePeriodCredit = round(array_sum(array_column($periodEntries, 'credit')), 2);
        $closingBalance = round($openingBalance + $truePeriodDebit - $truePeriodCredit, 2);

        // 6. Finalize Per-Customer Summary
        $customerSummaries = [];
        foreach ($customerSummaryMap as $summary) {
            $summary['opening_balance'] = round($summary['opening_balance'], 2);
            $summary['period_debit'] = round($summary['period_debit'], 2);
            $summary['period_credit'] = round($summary['period_credit'], 2);
            $summary['closing_balance'] = round(
                $summary['opening_balance'] + $summary['period_debit'] - $summary['period_credit'],
                2
            );
            $customerSummaries[] = $summary;
        }

        usort($customerSummaries, static function (array $a, array $b): int {
            return ($b['closing_balance'] <=> $a['closing_balance'])
                ?: ($b['period_debit'] <=> $a['period_debit'])
                ?: strcmp($a['customer_name'], $b['customer_name']);
        });

        // 7. Compute IFRS/GAAP FIFO AR Aging as of $toStr
        $aging = $this->computeFifoAging($allEntries, $toDate);

        // 8. Reconciliation Integrity Check
        $agingNetTotal = round(
            $aging['bucket_0_30'] + $aging['bucket_31_60'] + $aging['bucket_61_90'] + $aging['bucket_90_plus'] - $aging['unapplied_credit'],
            2
        );
        $agingVariance = round($closingBalance - $agingNetTotal, 2);

        $lastRunningBalance = $isFilteredSubset
            ? $closingBalance
            : (count($rows) > 0 ? $rows[count($rows) - 1]['running_balance'] : $openingBalance);
        $ledgerVariance = round($closingBalance - $lastRunningBalance, 2);

        return [
            'period' => [
                'from' => $fromStr,
                'to' => $toStr,
                'days' => (int) $fromDate->diffInDays($toDate) + 1,
            ],
            'customer' => [
                'filter' => $customerFilter,
                'is_all' => $customerFilter === 'all',
                'is_guest_only' => $customerFilter === 'guest',
                'id' => $selectedCustomer?->id,
                'name' => $selectedCustomer?->name ?? ($customerFilter === 'guest' ? 'Walk-in / Guest Customers' : 'All Customers'),
                'email' => $selectedCustomer?->email,
                'phone' => $selectedCustomer?->phone,
                'address' => $selectedCustomer?->address,
                'city' => $selectedCustomer?->city,
            ],
            'totals' => [
                'opening_balance' => $openingBalance,
                'opening_debit' => round($openingDebit, 2),
                'opening_credit' => round($openingCredit, 2),
                'period_debit' => $isFilteredSubset ? $periodDebit : $truePeriodDebit,
                'period_credit' => $isFilteredSubset ? $periodCredit : $truePeriodCredit,
                'closing_balance' => $closingBalance,
                'transaction_count' => count($rows),
                'customer_count' => count($customerSummaries),
                'is_filtered_subset' => $isFilteredSubset,
            ],
            'rows' => $rows,
            'customer_summaries' => $customerSummaries,
            'aging' => $aging,
            'reconciliation' => [
                'is_balanced' => abs($ledgerVariance) < 0.01 && abs($agingVariance) < 0.01,
                'ledger_variance' => $ledgerVariance,
                'aging_variance' => $agingVariance,
                'explicit_payment_count' => $reconciliationMeta['explicit_payment_count'],
                'explicit_payment_total' => round($reconciliationMeta['explicit_payment_total'], 2),
                'collection_entry_count' => $reconciliationMeta['collection_entry_count'],
                'collection_entry_total' => round($reconciliationMeta['collection_entry_total'], 2),
                'implicit_paid_count' => $reconciliationMeta['implicit_paid_count'],
                'implicit_paid_total' => round($reconciliationMeta['implicit_paid_total'], 2),
                'credit_note_count' => $reconciliationMeta['credit_note_count'],
                'credit_note_total' => round($reconciliationMeta['credit_note_total'], 2),
                'deduplicated_collections' => $reconciliationMeta['deduplicated_collections'],
            ],
            'generated_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Build the deduplicated customer AR ledger up to $toStr.
     *
     * @return array{entries: array<int, array<string, mixed>>, meta: array<string, int|float>}
     */
    private function buildUnifiedLedger(string $toStr, string $customerFilter): array
    {
        $entries = [];
        $meta = [
            'explicit_payment_count' => 0,
            'explicit_payment_total' => 0.0,
            'collection_entry_count' => 0,
            'collection_entry_total' => 0.0,
            'implicit_paid_count' => 0,
            'implicit_paid_total' => 0.0,
            'credit_note_count' => 0,
            'credit_note_total' => 0.0,
            'deduplicated_collections' => 0,
        ];

        // 1. Load non-cancelled Orders up to $toStr
        $orderQuery = Order::query()
            ->with(['customer' => fn ($q) => $q->withTrashed()->select('id', 'name', 'phone', 'email')])
            ->whereRaw("LOWER(COALESCE(status, 'pending')) != 'cancelled'")
            ->whereDate('date', '<=', $toStr);

        $this->applyCustomerFilter($orderQuery, $customerFilter);
        $orders = $orderQuery->orderBy('date')->orderBy('id')->get();

        $orderLookup = [];
        foreach ($orders as $order) {
            $orderLookup[(int) $order->id] = $order;
            $grossTotal = round((float) $order->total, 2);
            if ($grossTotal <= 0) {
                continue;
            }

            $cMeta = $this->resolveCustomerMeta($order->customer_id, $order->customer, $order->customer_name, $order->customer_phone, $order->customer_email);
            $docNo = $order->invoice_number ?: $order->order_number;
            $dateStr = $order->date ? $order->date->toDateString() : ($order->created_at?->toDateString() ?? $toStr);

            // A. Sales Invoice (Debit)
            $entries[] = [
                'date' => $dateStr,
                'document_no' => $docNo,
                'type_code' => 'invoice',
                'type_en' => 'Sales Invoice',
                'type_ar' => 'فاتورة مبيعات',
                'customer_key' => $cMeta['key'],
                'customer_id' => $cMeta['id'],
                'customer_name' => $cMeta['name'],
                'customer_phone' => $cMeta['phone'],
                'customer_email' => $cMeta['email'],
                'debit' => $grossTotal,
                'credit' => 0.0,
                'payment_method' => $order->payment_method,
                'channel' => $order->channel,
                'order_id' => (int) $order->id,
                'source_id' => (int) $order->id,
                'sort_priority' => 10,
                'notes' => $order->notes,
            ];

            // B. Sales Return / Credit Note (Credit) if status is Returned
            if (strtolower((string) $order->status) === 'returned') {
                $entries[] = [
                    'date' => $dateStr,
                    'document_no' => 'CN-' . $docNo,
                    'type_code' => 'credit_note',
                    'type_en' => 'Sales Return / Credit Note',
                    'type_ar' => 'مرتجع مبيعات / إشعار دائن',
                    'customer_key' => $cMeta['key'],
                    'customer_id' => $cMeta['id'],
                    'customer_name' => $cMeta['name'],
                    'customer_phone' => $cMeta['phone'],
                    'customer_email' => $cMeta['email'],
                    'debit' => 0.0,
                    'credit' => $grossTotal,
                    'payment_method' => $order->payment_method,
                    'channel' => $order->channel,
                    'order_id' => (int) $order->id,
                    'source_id' => (int) $order->id,
                    'sort_priority' => 30,
                    'notes' => 'Returned Order #' . $order->order_number,
                ];

                $meta['credit_note_count']++;
                $meta['credit_note_total'] += $grossTotal;
            }
        }

        // Preload non-customer CollectionEntry numbers so FinancialTransaction mirrors of non-customer inflows are excluded
        $nonCustomerCollectionNumbers = CollectionEntry::query()
            ->where(function ($q) {
                $q->whereNotIn('category', self::CUSTOMER_COLLECTION_CATEGORIES)
                    ->orWhere(function ($sq) {
                        $sq->whereNotNull('source_type')
                            ->where('source_type', '!=', 'customer');
                    });
            })
            ->pluck('collection_number')
            ->filter()
            ->flip()
            ->all();

        // 2. Load Explicit Customer Payments from FinancialTransaction (Credit)
        $txQuery = FinancialTransaction::query()
            ->with([
                'customer' => fn ($q) => $q->withTrashed()->select('id', 'name', 'phone', 'email'),
                'order' => fn ($q) => $q->withTrashed()->select('id', 'order_number', 'invoice_number', 'customer_id', 'customer_name', 'customer_phone', 'customer_email', 'status'),
            ])
            ->where('type', 'customer_payment')
            ->where('direction', 'credit')
            ->whereDate('transaction_date', '<=', $toStr)
            ->where(function ($q) {
                $q->whereNotNull('customer_id')->orWhereNotNull('order_id');
            });

        $this->applyCustomerFilter($txQuery, $customerFilter);
        $transactions = $txQuery->orderBy('transaction_date')->orderBy('id')->get();

        $voucheredByOrderId = [];
        $ftReferenceNumbers = [];

        foreach ($transactions as $tx) {
            if (! empty($tx->reference_number) && isset($nonCustomerCollectionNumbers[$tx->reference_number])) {
                continue;
            }

            // Skip payments tied to a cancelled order
            if ($tx->order && strtolower((string) $tx->order->status) === 'cancelled') {
                continue;
            }

            $amount = round((float) $tx->amount, 2);
            if ($amount <= 0) {
                continue;
            }

            $resolvedCustomerId = $tx->customer_id ?? $tx->order?->customer_id;
            $cMeta = $this->resolveCustomerMeta(
                $resolvedCustomerId,
                $tx->customer,
                $tx->order?->customer_name,
                $tx->order?->customer_phone,
                $tx->order?->customer_email
            );

            $dateStr = $tx->transaction_date ? $tx->transaction_date->toDateString() : ($tx->created_at?->toDateString() ?? $toStr);
            $docNo = $tx->receipt_voucher_number ?: ($tx->reference_number ?: $tx->transaction_number);

            if (! empty($tx->reference_number)) {
                $ftReferenceNumbers[$tx->reference_number] = true;
            }
            if (! empty($tx->receipt_voucher_number)) {
                $ftReferenceNumbers[$tx->receipt_voucher_number] = true;
            }
            if ($tx->order_id) {
                $voucheredByOrderId[(int) $tx->order_id] = ($voucheredByOrderId[(int) $tx->order_id] ?? 0.0) + $amount;
            }

            $entries[] = [
                'date' => $dateStr,
                'document_no' => $docNo,
                'type_code' => 'payment',
                'type_en' => 'Customer Payment',
                'type_ar' => 'سداد عميل',
                'customer_key' => $cMeta['key'],
                'customer_id' => $cMeta['id'],
                'customer_name' => $cMeta['name'],
                'customer_phone' => $cMeta['phone'],
                'customer_email' => $cMeta['email'],
                'debit' => 0.0,
                'credit' => $amount,
                'payment_method' => $tx->payment_method,
                'channel' => null,
                'order_id' => $tx->order_id ? (int) $tx->order_id : null,
                'source_id' => (int) $tx->id,
                'sort_priority' => 20,
                'notes' => $tx->notes,
            ];

            $meta['explicit_payment_count']++;
            $meta['explicit_payment_total'] += $amount;
        }

        // 3. Load Un-mirrored Customer Collection Entries (Credit) with strict deduplication
        $colQuery = CollectionEntry::query()
            ->with([
                'customer' => fn ($q) => $q->withTrashed()->select('id', 'name', 'phone', 'email'),
                'order' => fn ($q) => $q->withTrashed()->select('id', 'order_number', 'invoice_number', 'customer_id', 'customer_name', 'customer_phone', 'customer_email', 'status'),
            ])
            ->where('status', 'posted')
            ->whereIn('category', self::CUSTOMER_COLLECTION_CATEGORIES)
            ->where(function ($q) {
                $q->whereNull('source_type')->orWhere('source_type', 'customer');
            })
            ->whereDate('entry_date', '<=', $toStr);

        $this->applyCustomerFilter($colQuery, $customerFilter);
        $collections = $colQuery->orderBy('entry_date')->orderBy('id')->get();

        foreach ($collections as $col) {
            // Skip if mirrored into FinancialTransaction
            if (! empty($col->collection_number) && isset($ftReferenceNumbers[$col->collection_number])) {
                $meta['deduplicated_collections']++;
                continue;
            }

            if ($col->order && strtolower((string) $col->order->status) === 'cancelled') {
                continue;
            }

            $gross = round((float) $col->gross_amount, 2);
            if ($gross <= 0) {
                continue;
            }

            // If linked to an order that already has vouchered payments, only count un-vouchered remainder
            $effectiveAmount = $gross;
            if ($col->order_id) {
                $already = $voucheredByOrderId[(int) $col->order_id] ?? 0.0;
                $orderTotal = $orderLookup[(int) $col->order_id]?->total ?? $gross;
                $remainingCap = max(0.0, round((float) $orderTotal - $already, 2));
                if ($remainingCap < 0.01) {
                    $meta['deduplicated_collections']++;
                    continue;
                }
                $effectiveAmount = min($gross, $remainingCap);
                $voucheredByOrderId[(int) $col->order_id] = $already + $effectiveAmount;
            }

            $resolvedCustomerId = $col->customer_id ?? $col->order?->customer_id;
            $cMeta = $this->resolveCustomerMeta(
                $resolvedCustomerId,
                $col->customer,
                $col->customer_source ?: $col->order?->customer_name,
                $col->order?->customer_phone,
                $col->order?->customer_email
            );

            $dateStr = $col->entry_date ? $col->entry_date->toDateString() : ($col->created_at?->toDateString() ?? $toStr);

            $entries[] = [
                'date' => $dateStr,
                'document_no' => $col->collection_number ?: ('COL-' . $col->id),
                'type_code' => 'collection',
                'type_en' => 'Collection Receipt',
                'type_ar' => 'سند تحصيل',
                'customer_key' => $cMeta['key'],
                'customer_id' => $cMeta['id'],
                'customer_name' => $cMeta['name'],
                'customer_phone' => $cMeta['phone'],
                'customer_email' => $cMeta['email'],
                'debit' => 0.0,
                'credit' => $effectiveAmount,
                'payment_method' => $col->payment_method,
                'channel' => null,
                'order_id' => $col->order_id ? (int) $col->order_id : null,
                'source_id' => (int) $col->id,
                'sort_priority' => 22,
                'notes' => $col->notes ?: $col->description,
            ];

            $meta['collection_entry_count']++;
            $meta['collection_entry_total'] += $effectiveAmount;
        }

        // 4. Implicit Direct Payments for Paid Online/POS Orders without separate payment vouchers
        foreach ($orders as $order) {
            if (strtolower((string) $order->status) === 'returned') {
                continue;
            }

            $isMarkedPaid = in_array(strtolower((string) $order->payment_status), ['paid', 'completed'], true);
            if (! $isMarkedPaid) {
                continue;
            }

            $grossTotal = round((float) $order->total, 2);
            $alreadyVouchered = round((float) ($voucheredByOrderId[(int) $order->id] ?? 0.0), 2);
            $unvoucheredPaid = round($grossTotal - $alreadyVouchered, 2);

            if ($unvoucheredPaid < 0.01) {
                continue;
            }

            $cMeta = $this->resolveCustomerMeta($order->customer_id, $order->customer, $order->customer_name, $order->customer_phone, $order->customer_email);
            $docNo = $order->invoice_number ?: $order->order_number;
            $dateStr = $order->date ? $order->date->toDateString() : ($order->created_at?->toDateString() ?? $toStr);

            $entries[] = [
                'date' => $dateStr,
                'document_no' => 'PAY-' . $docNo,
                'type_code' => 'direct_payment',
                'type_en' => 'Direct Order Payment',
                'type_ar' => 'سداد فوري للفاتورة',
                'customer_key' => $cMeta['key'],
                'customer_id' => $cMeta['id'],
                'customer_name' => $cMeta['name'],
                'customer_phone' => $cMeta['phone'],
                'customer_email' => $cMeta['email'],
                'debit' => 0.0,
                'credit' => $unvoucheredPaid,
                'payment_method' => $order->payment_method ?: 'online',
                'channel' => $order->channel,
                'order_id' => (int) $order->id,
                'source_id' => (int) $order->id,
                'sort_priority' => 25,
                'notes' => 'Auto-settled Paid Order #' . $order->order_number,
            ];

            $meta['implicit_paid_count']++;
            $meta['implicit_paid_total'] += $unvoucheredPaid;
        }

        return [
            'entries' => $entries,
            'meta' => $meta,
        ];
    }

    /**
     * Compute FIFO AR Aging buckets (0-30, 31-60, 61-90, 90+ days) as of $asOfDate.
     *
     * @param  array<int, array<string, mixed>>  $allEntries
     * @return array{bucket_0_30: float, bucket_31_60: float, bucket_61_90: float, bucket_90_plus: float, unapplied_credit: float, total_outstanding: float}
     */
    private function computeFifoAging(array $allEntries, Carbon $asOfDate): array
    {
        $byCustomer = [];
        foreach ($allEntries as $entry) {
            $cKey = $entry['customer_key'];
            if (! isset($byCustomer[$cKey])) {
                $byCustomer[$cKey] = ['debits' => [], 'credits_total' => 0.0];
            }

            if ($entry['debit'] > 0) {
                $byCustomer[$cKey]['debits'][] = [
                    'date' => $entry['date'],
                    'amount' => (float) $entry['debit'],
                ];
            }
            if ($entry['credit'] > 0) {
                $byCustomer[$cKey]['credits_total'] += (float) $entry['credit'];
            }
        }

        $b0_30 = 0.0;
        $b31_60 = 0.0;
        $b61_90 = 0.0;
        $b90_plus = 0.0;
        $unappliedCredit = 0.0;

        foreach ($byCustomer as $group) {
            usort($group['debits'], static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
            $remainingCredit = round($group['credits_total'], 2);

            foreach ($group['debits'] as $inv) {
                $invAmt = round($inv['amount'], 2);
                if ($remainingCredit > 0) {
                    $applied = min($invAmt, $remainingCredit);
                    $invAmt = round($invAmt - $applied, 2);
                    $remainingCredit = round($remainingCredit - $applied, 2);
                }

                if ($invAmt < 0.01) {
                    continue;
                }

                $ageDays = max(0, (int) Carbon::parse($inv['date'])->startOfDay()->diffInDays($asOfDate->copy()->startOfDay(), false));
                if ($ageDays <= 30) {
                    $b0_30 += $invAmt;
                } elseif ($ageDays <= 60) {
                    $b31_60 += $invAmt;
                } elseif ($ageDays <= 90) {
                    $b61_90 += $invAmt;
                } else {
                    $b90_plus += $invAmt;
                }
            }

            if ($remainingCredit >= 0.01) {
                $unappliedCredit += $remainingCredit;
            }
        }

        $b0_30 = round($b0_30, 2);
        $b31_60 = round($b31_60, 2);
        $b61_90 = round($b61_90, 2);
        $b90_plus = round($b90_plus, 2);
        $unappliedCredit = round($unappliedCredit, 2);

        return [
            'bucket_0_30' => $b0_30,
            'bucket_31_60' => $b31_60,
            'bucket_61_90' => $b61_90,
            'bucket_90_plus' => $b90_plus,
            'unapplied_credit' => $unappliedCredit,
            'total_outstanding' => round($b0_30 + $b31_60 + $b61_90 + $b90_plus - $unappliedCredit, 2),
        ];
    }

    private function applyCustomerFilter(mixed $query, string $customerFilter): void
    {
        if ($customerFilter === 'guest') {
            $query->whereNull('customer_id');
        } elseif ($customerFilter !== 'all' && ctype_digit($customerFilter)) {
            $query->where('customer_id', (int) $customerFilter);
        }
    }

    /**
     * @return array{key: string, id: ?int, name: string, phone: ?string, email: ?string}
     */
    private function resolveCustomerMeta(?int $customerId, ?Customer $customer, ?string $fallbackName, ?string $fallbackPhone, ?string $fallbackEmail): array
    {
        if ($customerId) {
            return [
                'key' => 'C:' . $customerId,
                'id' => $customerId,
                'name' => $customer?->name ?: ($fallbackName ?: ('Customer #' . $customerId)),
                'phone' => $customer?->phone ?: $fallbackPhone,
                'email' => $customer?->email ?: $fallbackEmail,
            ];
        }

        $cleanName = trim((string) ($fallbackName ?: 'Walk-in Guest'));

        return [
            'key' => 'G:' . mb_strtolower($cleanName),
            'id' => null,
            'name' => $cleanName,
            'phone' => $fallbackPhone,
            'email' => $fallbackEmail,
        ];
    }
}
