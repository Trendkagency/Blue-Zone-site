<?php

namespace App\Services;

use App\Enums\PurchaseReturnStatus;
use App\Models\FinancialTransaction;
use App\Models\PaymentEntry;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use Carbon\Carbon;

/**
 * Accounts Payable (AP) & Supplier Statement Accounting Engine.
 *
 * The mirror of AccountsReceivableStatementService, applied to the supplier side.
 * Guarantees zero double-counting across:
 *   1. Purchase Invoices / Vendor Bills (PurchaseInvoice.grand_total — Credit)
 *   2. Purchase Returns / Debit Notes (approved PurchaseReturn.total_amount — Debit)
 *   3. Supplier Payments recorded on a bill (FinancialTransaction type=supplier_payment — Debit)
 *   4. Un-mirrored Payment Entries (PaymentEntry with no FinancialTransaction mirror — Debit)
 *   5. Implicit Direct Bill Settlements (paid_amount without a separate voucher — Debit)
 *
 * Accounting identity (payable convention):
 *   Closing Balance = Opening Balance + Period Credit - Period Debit
 *   Running Balance[i] = Running Balance[i-1] + Credit[i] - Debit[i]
 *
 * Credit increases what we owe the supplier; debit reduces it.
 */
class AccountsPayableStatementService
{
    /**
     * Generate the full Accounts Payable & Supplier Statement dataset.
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

        $supplierFilter = (string) ($filters['supplier_id'] ?? 'all');
        $typeFilter = (string) ($filters['type'] ?? 'all');
        $search = trim((string) ($filters['search'] ?? ''));

        $selectedSupplier = null;
        if ($supplierFilter !== 'all' && ctype_digit($supplierFilter)) {
            $selectedSupplier = Supplier::withTrashed()->find((int) $supplierFilter);
        }

        // 1. Build unified, deduplicated AP ledger up to $toStr
        $ledgerBuild = $this->buildUnifiedLedger($toStr, $supplierFilter);
        $allEntries = $ledgerBuild['entries'];
        $reconciliationMeta = $ledgerBuild['meta'];

        // 2. Opening balance (strictly before $fromStr) & period entries
        $openingBalance = 0.0;
        $openingDebit = 0.0;
        $openingCredit = 0.0;
        $periodEntries = [];
        $supplierSummaryMap = [];

        foreach ($allEntries as $entry) {
            $sKey = $entry['supplier_key'];
            if (! isset($supplierSummaryMap[$sKey])) {
                $supplierSummaryMap[$sKey] = [
                    'supplier_key' => $sKey,
                    'supplier_id' => $entry['supplier_id'],
                    'supplier_name' => $entry['supplier_name'],
                    'supplier_code' => $entry['supplier_code'],
                    'supplier_phone' => $entry['supplier_phone'],
                    'supplier_email' => $entry['supplier_email'],
                    'is_unregistered' => $entry['supplier_id'] === null,
                    'opening_balance' => 0.0,
                    'period_debit' => 0.0,
                    'period_credit' => 0.0,
                    'closing_balance' => 0.0,
                    'bill_count' => 0,
                    'payment_count' => 0,
                ];
            }

            if ($entry['date'] < $fromStr) {
                $openingDebit += $entry['debit'];
                $openingCredit += $entry['credit'];
                $openingBalance += ($entry['credit'] - $entry['debit']);
                $supplierSummaryMap[$sKey]['opening_balance'] += ($entry['credit'] - $entry['debit']);
            } else {
                $supplierSummaryMap[$sKey]['period_debit'] += $entry['debit'];
                $supplierSummaryMap[$sKey]['period_credit'] += $entry['credit'];
                if ($entry['type_code'] === 'bill') {
                    $supplierSummaryMap[$sKey]['bill_count']++;
                } elseif (in_array($entry['type_code'], ['payment', 'payment_entry', 'direct_payment'], true)) {
                    $supplierSummaryMap[$sKey]['payment_count']++;
                }

                $periodEntries[] = $entry;
            }
        }

        $openingBalance = round($openingBalance, 2);

        // 3. Deterministic ordering: date ASC -> type priority -> source id -> document no
        usort($periodEntries, static function (array $a, array $b): int {
            return strcmp($a['date'], $b['date'])
                ?: ($a['sort_priority'] <=> $b['sort_priority'])
                ?: ($a['source_id'] <=> $b['source_id'])
                ?: strcmp($a['document_no'], $b['document_no']);
        });

        // 4. Display filtering (type / search) without touching the accounting totals
        $filteredPeriodEntries = array_values(array_filter($periodEntries, static function (array $row) use ($typeFilter, $search): bool {
            if ($typeFilter !== 'all' && $row['type_code'] !== $typeFilter) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(
                    $row['document_no'] . ' ' . $row['supplier_name'] . ' ' . $row['type_en'] . ' ' . $row['type_ar'] . ' ' . ($row['notes'] ?? '')
                );
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        }));

        // 5. Running balance (credit raises the payable, debit lowers it)
        $isFilteredSubset = ($typeFilter !== 'all' || $search !== '');
        $running = $isFilteredSubset ? 0.0 : $openingBalance;
        $periodDebit = 0.0;
        $periodCredit = 0.0;
        $rows = [];

        foreach ($filteredPeriodEntries as $entry) {
            $debit = round((float) $entry['debit'], 2);
            $credit = round((float) $entry['credit'], 2);
            $running = round($running + $credit - $debit, 2);

            $periodDebit += $debit;
            $periodCredit += $credit;

            $entry['debit'] = $debit;
            $entry['credit'] = $credit;
            $entry['running_balance'] = $running;
            $rows[] = $entry;
        }

        $periodDebit = round($periodDebit, 2);
        $periodCredit = round($periodCredit, 2);

        // True accounting totals regardless of display filters
        $truePeriodDebit = round(array_sum(array_column($periodEntries, 'debit')), 2);
        $truePeriodCredit = round(array_sum(array_column($periodEntries, 'credit')), 2);
        $closingBalance = round($openingBalance + $truePeriodCredit - $truePeriodDebit, 2);

        // 6. Finalize per-supplier summary
        $supplierSummaries = [];
        foreach ($supplierSummaryMap as $summary) {
            $summary['opening_balance'] = round($summary['opening_balance'], 2);
            $summary['period_debit'] = round($summary['period_debit'], 2);
            $summary['period_credit'] = round($summary['period_credit'], 2);
            $summary['closing_balance'] = round(
                $summary['opening_balance'] + $summary['period_credit'] - $summary['period_debit'],
                2
            );
            $supplierSummaries[] = $summary;
        }

        usort($supplierSummaries, static function (array $a, array $b): int {
            return ($b['closing_balance'] <=> $a['closing_balance'])
                ?: ($b['period_credit'] <=> $a['period_credit'])
                ?: strcmp((string) $a['supplier_name'], (string) $b['supplier_name']);
        });

        // 7. FIFO AP aging as of $toStr
        $aging = $this->computeFifoAging($allEntries, $toDate);

        // 8. Reconciliation integrity check
        $agingNetTotal = round(
            $aging['bucket_0_30'] + $aging['bucket_31_60'] + $aging['bucket_61_90'] + $aging['bucket_90_plus'] - $aging['unapplied_debit'],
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
            'supplier' => [
                'filter' => $supplierFilter,
                'is_all' => $supplierFilter === 'all',
                'id' => $selectedSupplier?->id,
                'name' => $selectedSupplier
                    ? $this->supplierDisplayName($selectedSupplier)
                    : (app()->getLocale() === 'ar' ? 'جميع الموردين' : 'All Suppliers'),
                'code' => $selectedSupplier?->code,
                'email' => $selectedSupplier?->email,
                'phone' => $selectedSupplier?->phone,
                'address' => $selectedSupplier?->address,
                'city' => $selectedSupplier?->city,
            ],
            'totals' => [
                'opening_balance' => $openingBalance,
                'opening_debit' => round($openingDebit, 2),
                'opening_credit' => round($openingCredit, 2),
                'period_debit' => $isFilteredSubset ? $periodDebit : $truePeriodDebit,
                'period_credit' => $isFilteredSubset ? $periodCredit : $truePeriodCredit,
                'closing_balance' => $closingBalance,
                'transaction_count' => count($rows),
                'supplier_count' => count($supplierSummaries),
                'is_filtered_subset' => $isFilteredSubset,
            ],
            'rows' => $rows,
            'supplier_summaries' => $supplierSummaries,
            'aging' => $aging,
            'reconciliation' => [
                'is_balanced' => abs($ledgerVariance) < 0.01 && abs($agingVariance) < 0.01,
                'ledger_variance' => $ledgerVariance,
                'aging_variance' => $agingVariance,
                'explicit_payment_count' => $reconciliationMeta['explicit_payment_count'],
                'explicit_payment_total' => round($reconciliationMeta['explicit_payment_total'], 2),
                'payment_entry_count' => $reconciliationMeta['payment_entry_count'],
                'payment_entry_total' => round($reconciliationMeta['payment_entry_total'], 2),
                'implicit_paid_count' => $reconciliationMeta['implicit_paid_count'],
                'implicit_paid_total' => round($reconciliationMeta['implicit_paid_total'], 2),
                'debit_note_count' => $reconciliationMeta['debit_note_count'],
                'debit_note_total' => round($reconciliationMeta['debit_note_total'], 2),
                'deduplicated_payment_entries' => $reconciliationMeta['deduplicated_payment_entries'],
            ],
            'generated_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Build the deduplicated supplier AP ledger up to $toStr.
     *
     * @return array{entries: array<int, array<string, mixed>>, meta: array<string, int|float>}
     */
    private function buildUnifiedLedger(string $toStr, string $supplierFilter): array
    {
        $entries = [];
        $meta = [
            'explicit_payment_count' => 0,
            'explicit_payment_total' => 0.0,
            'payment_entry_count' => 0,
            'payment_entry_total' => 0.0,
            'implicit_paid_count' => 0,
            'implicit_paid_total' => 0.0,
            'debit_note_count' => 0,
            'debit_note_total' => 0.0,
            'deduplicated_payment_entries' => 0,
        ];

        // 1. Vendor bills (Credit — the payable is born here)
        $billQuery = PurchaseInvoice::query()
            ->with(['supplier' => fn ($q) => $q->withTrashed()])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'cancelled');
            })
            ->whereDate('invoice_date', '<=', $toStr);

        $this->applySupplierFilter($billQuery, $supplierFilter);
        $bills = $billQuery->orderBy('invoice_date')->orderBy('id')->get();

        $billLookup = [];
        foreach ($bills as $bill) {
            $billLookup[(int) $bill->id] = $bill;
            $total = round((float) $bill->grand_total, 2);
            if ($total <= 0) {
                continue;
            }

            $sMeta = $this->resolveSupplierMeta($bill->supplier_id, $bill->supplier);
            $docNo = $bill->invoice_number ?: ('BILL-' . $bill->id);
            $dateStr = $bill->invoice_date
                ? $bill->invoice_date->toDateString()
                : ($bill->created_at?->toDateString() ?? $toStr);

            $entries[] = [
                'date' => $dateStr,
                'document_no' => $docNo,
                'type_code' => 'bill',
                'type_en' => 'Purchase Invoice',
                'type_ar' => 'فاتورة مشتريات',
                'supplier_key' => $sMeta['key'],
                'supplier_id' => $sMeta['id'],
                'supplier_name' => $sMeta['name'],
                'supplier_code' => $sMeta['code'],
                'supplier_phone' => $sMeta['phone'],
                'supplier_email' => $sMeta['email'],
                'debit' => 0.0,
                'credit' => $total,
                'payment_method' => null,
                'purchase_invoice_id' => (int) $bill->id,
                'source_id' => (int) $bill->id,
                'sort_priority' => 10,
                'notes' => $bill->notes,
            ];
        }

        // 2. Approved purchase returns / debit notes (Debit — reduces the payable)
        $returnQuery = PurchaseReturn::query()
            ->with(['supplier' => fn ($q) => $q->withTrashed()])
            ->where('status', PurchaseReturnStatus::Approved->value)
            ->whereDate('return_date', '<=', $toStr);

        $this->applySupplierFilter($returnQuery, $supplierFilter);
        $returns = $returnQuery->orderBy('return_date')->orderBy('id')->get();

        foreach ($returns as $return) {
            $amount = round((float) $return->total_amount, 2);
            if ($amount <= 0) {
                continue;
            }

            $sMeta = $this->resolveSupplierMeta($return->supplier_id, $return->supplier);
            $dateStr = $return->return_date
                ? $return->return_date->toDateString()
                : ($return->created_at?->toDateString() ?? $toStr);

            $entries[] = [
                'date' => $dateStr,
                'document_no' => $return->debit_note_number ?: ($return->return_number ?: ('PR-' . $return->id)),
                'type_code' => 'debit_note',
                'type_en' => 'Purchase Return / Debit Note',
                'type_ar' => 'مرتجع مشتريات / إشعار مدين',
                'supplier_key' => $sMeta['key'],
                'supplier_id' => $sMeta['id'],
                'supplier_name' => $sMeta['name'],
                'supplier_code' => $sMeta['code'],
                'supplier_phone' => $sMeta['phone'],
                'supplier_email' => $sMeta['email'],
                'debit' => $amount,
                'credit' => 0.0,
                'payment_method' => null,
                'purchase_invoice_id' => $return->purchase_invoice_id ? (int) $return->purchase_invoice_id : null,
                'source_id' => (int) $return->id,
                'sort_priority' => 30,
                'notes' => $return->notes ?: $return->reason,
            ];

            $meta['debit_note_count']++;
            $meta['debit_note_total'] += $amount;
        }

        // 3. Supplier payments recorded on the bill (Debit)
        $txQuery = FinancialTransaction::query()
            ->with([
                'supplier' => fn ($q) => $q->withTrashed(),
                'purchaseInvoice' => fn ($q) => $q->withTrashed(),
            ])
            ->where('type', 'supplier_payment')
            ->where('direction', 'debit')
            ->whereDate('transaction_date', '<=', $toStr);

        $this->applySupplierFilter($txQuery, $supplierFilter);
        $transactions = $txQuery->orderBy('transaction_date')->orderBy('id')->get();

        $voucheredByInvoiceId = [];
        $mirroredPaymentNumbers = [];

        foreach ($transactions as $tx) {
            $amount = round((float) $tx->amount, 2);
            if ($amount <= 0) {
                continue;
            }

            $resolvedSupplierId = $tx->supplier_id ?? $tx->purchaseInvoice?->supplier_id;
            $sMeta = $this->resolveSupplierMeta($resolvedSupplierId, $tx->supplier);
            $dateStr = $tx->transaction_date
                ? $tx->transaction_date->toDateString()
                : ($tx->created_at?->toDateString() ?? $toStr);
            $docNo = $tx->receipt_voucher_number ?: ($tx->reference_number ?: $tx->transaction_number);

            if (! empty($tx->reference_number)) {
                $mirroredPaymentNumbers[$tx->reference_number] = true;
            }
            if (! empty($tx->receipt_voucher_number)) {
                $mirroredPaymentNumbers[$tx->receipt_voucher_number] = true;
            }
            if ($tx->purchase_invoice_id) {
                $voucheredByInvoiceId[(int) $tx->purchase_invoice_id] =
                    ($voucheredByInvoiceId[(int) $tx->purchase_invoice_id] ?? 0.0) + $amount;
            }

            $entries[] = [
                'date' => $dateStr,
                'document_no' => $docNo,
                'type_code' => 'payment',
                'type_en' => 'Supplier Payment',
                'type_ar' => 'سداد مورد',
                'supplier_key' => $sMeta['key'],
                'supplier_id' => $sMeta['id'],
                'supplier_name' => $sMeta['name'],
                'supplier_code' => $sMeta['code'],
                'supplier_phone' => $sMeta['phone'],
                'supplier_email' => $sMeta['email'],
                'debit' => $amount,
                'credit' => 0.0,
                'payment_method' => $tx->payment_method,
                'purchase_invoice_id' => $tx->purchase_invoice_id ? (int) $tx->purchase_invoice_id : null,
                'source_id' => (int) $tx->id,
                'sort_priority' => 20,
                'notes' => $tx->notes,
            ];

            $meta['explicit_payment_count']++;
            $meta['explicit_payment_total'] += $amount;
        }

        // 4. Payment entries that never produced a FinancialTransaction mirror (Debit)
        $entryQuery = PaymentEntry::query()
            ->whereIn('status', ['posted', 'pending_clearance'])
            ->whereDate('entry_date', '<=', $toStr);

        $this->applySupplierFilter($entryQuery, $supplierFilter);
        $paymentEntries = $entryQuery->orderBy('entry_date')->orderBy('id')->get();

        foreach ($paymentEntries as $paymentEntry) {
            if (! empty($paymentEntry->payment_number) && isset($mirroredPaymentNumbers[$paymentEntry->payment_number])) {
                $meta['deduplicated_payment_entries']++;
                continue;
            }

            $amount = round((float) $paymentEntry->gross_amount, 2);
            if ($amount <= 0) {
                continue;
            }

            $supplier = $paymentEntry->supplier_id ? Supplier::withTrashed()->find($paymentEntry->supplier_id) : null;
            $sMeta = $this->resolveSupplierMeta($paymentEntry->supplier_id, $supplier);
            if ($sMeta['id'] === null && ! empty($paymentEntry->payee_name)) {
                $sMeta['name'] = (string) $paymentEntry->payee_name;
            }

            $dateStr = $paymentEntry->entry_date
                ? $paymentEntry->entry_date->toDateString()
                : ($paymentEntry->created_at?->toDateString() ?? $toStr);

            if ($paymentEntry->purchase_invoice_id) {
                $voucheredByInvoiceId[(int) $paymentEntry->purchase_invoice_id] =
                    ($voucheredByInvoiceId[(int) $paymentEntry->purchase_invoice_id] ?? 0.0) + $amount;
            }

            $entries[] = [
                'date' => $dateStr,
                'document_no' => $paymentEntry->payment_number ?: ('PAY-' . $paymentEntry->id),
                'type_code' => 'payment_entry',
                'type_en' => 'Payment Voucher',
                'type_ar' => 'سند صرف',
                'supplier_key' => $sMeta['key'],
                'supplier_id' => $sMeta['id'],
                'supplier_name' => $sMeta['name'],
                'supplier_code' => $sMeta['code'],
                'supplier_phone' => $sMeta['phone'],
                'supplier_email' => $sMeta['email'],
                'debit' => $amount,
                'credit' => 0.0,
                'payment_method' => $paymentEntry->payment_method,
                'purchase_invoice_id' => $paymentEntry->purchase_invoice_id ? (int) $paymentEntry->purchase_invoice_id : null,
                'source_id' => (int) $paymentEntry->id,
                'sort_priority' => 22,
                'notes' => $paymentEntry->notes ?: $paymentEntry->description,
            ];

            $meta['payment_entry_count']++;
            $meta['payment_entry_total'] += $amount;
        }

        // 5. Bills settled without a separate voucher (paid_amount with no payment rows)
        foreach ($bills as $bill) {
            $paidAmount = round((float) $bill->paid_amount, 2);
            if ($paidAmount <= 0) {
                continue;
            }

            $alreadyVouchered = round((float) ($voucheredByInvoiceId[(int) $bill->id] ?? 0.0), 2);
            $unvoucheredPaid = round($paidAmount - $alreadyVouchered, 2);
            if ($unvoucheredPaid < 0.01) {
                continue;
            }

            $sMeta = $this->resolveSupplierMeta($bill->supplier_id, $bill->supplier);
            $docNo = $bill->invoice_number ?: ('BILL-' . $bill->id);
            $dateStr = $bill->invoice_date
                ? $bill->invoice_date->toDateString()
                : ($bill->created_at?->toDateString() ?? $toStr);

            $entries[] = [
                'date' => $dateStr,
                'document_no' => 'PAY-' . $docNo,
                'type_code' => 'direct_payment',
                'type_en' => 'Direct Bill Settlement',
                'type_ar' => 'سداد مباشر للفاتورة',
                'supplier_key' => $sMeta['key'],
                'supplier_id' => $sMeta['id'],
                'supplier_name' => $sMeta['name'],
                'supplier_code' => $sMeta['code'],
                'supplier_phone' => $sMeta['phone'],
                'supplier_email' => $sMeta['email'],
                'debit' => $unvoucheredPaid,
                'credit' => 0.0,
                'payment_method' => 'settlement',
                'purchase_invoice_id' => (int) $bill->id,
                'source_id' => (int) $bill->id,
                'sort_priority' => 25,
                'notes' => 'Auto-settled Bill #' . $docNo,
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
     * FIFO AP aging: bills are aged and cleared by the supplier's payments, oldest first.
     *
     * @param  array<int, array<string, mixed>>  $allEntries
     * @return array{bucket_0_30: float, bucket_31_60: float, bucket_61_90: float, bucket_90_plus: float, unapplied_debit: float, total_outstanding: float}
     */
    private function computeFifoAging(array $allEntries, Carbon $asOfDate): array
    {
        $bySupplier = [];
        foreach ($allEntries as $entry) {
            $sKey = $entry['supplier_key'];
            if (! isset($bySupplier[$sKey])) {
                $bySupplier[$sKey] = ['bills' => [], 'debits_total' => 0.0];
            }

            if ($entry['credit'] > 0) {
                $bySupplier[$sKey]['bills'][] = [
                    'date' => $entry['date'],
                    'amount' => (float) $entry['credit'],
                ];
            }
            if ($entry['debit'] > 0) {
                $bySupplier[$sKey]['debits_total'] += (float) $entry['debit'];
            }
        }

        $b0_30 = 0.0;
        $b31_60 = 0.0;
        $b61_90 = 0.0;
        $b90_plus = 0.0;
        $unappliedDebit = 0.0;

        foreach ($bySupplier as $group) {
            usort($group['bills'], static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
            $remainingDebit = round($group['debits_total'], 2);

            foreach ($group['bills'] as $bill) {
                $billAmount = round($bill['amount'], 2);
                if ($remainingDebit > 0) {
                    $applied = min($billAmount, $remainingDebit);
                    $billAmount = round($billAmount - $applied, 2);
                    $remainingDebit = round($remainingDebit - $applied, 2);
                }

                if ($billAmount < 0.01) {
                    continue;
                }

                $ageDays = max(0, (int) Carbon::parse($bill['date'])->startOfDay()->diffInDays($asOfDate->copy()->startOfDay(), false));
                if ($ageDays <= 30) {
                    $b0_30 += $billAmount;
                } elseif ($ageDays <= 60) {
                    $b31_60 += $billAmount;
                } elseif ($ageDays <= 90) {
                    $b61_90 += $billAmount;
                } else {
                    $b90_plus += $billAmount;
                }
            }

            if ($remainingDebit >= 0.01) {
                $unappliedDebit += $remainingDebit;
            }
        }

        $b0_30 = round($b0_30, 2);
        $b31_60 = round($b31_60, 2);
        $b61_90 = round($b61_90, 2);
        $b90_plus = round($b90_plus, 2);
        $unappliedDebit = round($unappliedDebit, 2);

        return [
            'bucket_0_30' => $b0_30,
            'bucket_31_60' => $b31_60,
            'bucket_61_90' => $b61_90,
            'bucket_90_plus' => $b90_plus,
            'unapplied_debit' => $unappliedDebit,
            'total_outstanding' => round($b0_30 + $b31_60 + $b61_90 + $b90_plus - $unappliedDebit, 2),
        ];
    }

    private function applySupplierFilter(mixed $query, string $supplierFilter): void
    {
        if ($supplierFilter !== 'all' && ctype_digit($supplierFilter)) {
            $query->where('supplier_id', (int) $supplierFilter);
        }
    }

    private function supplierDisplayName(Supplier $supplier): string
    {
        $isAr = app()->getLocale() === 'ar';
        $name = $isAr
            ? ($supplier->name_ar ?: $supplier->name_en)
            : ($supplier->name_en ?: $supplier->name_ar);

        return (string) ($name ?: ('Supplier #' . $supplier->id));
    }

    /**
     * @return array{key: string, id: ?int, name: string, code: ?string, phone: ?string, email: ?string}
     */
    private function resolveSupplierMeta(?int $supplierId, ?Supplier $supplier): array
    {
        if ($supplierId) {
            return [
                'key' => 'S:' . $supplierId,
                'id' => $supplierId,
                'name' => $supplier ? $this->supplierDisplayName($supplier) : ('Supplier #' . $supplierId),
                'code' => $supplier?->code,
                'phone' => $supplier?->phone,
                'email' => $supplier?->email,
            ];
        }

        return [
            'key' => 'S:unknown',
            'id' => null,
            'name' => 'Unregistered Supplier',
            'code' => null,
            'phone' => null,
            'email' => null,
        ];
    }
}
