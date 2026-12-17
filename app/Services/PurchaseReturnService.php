<?php

namespace App\Services;

use App\Enums\PurchaseReturnStatus;
use App\Enums\RawMaterialBatchStatus;
use App\Enums\RawMaterialMovementType;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\RawMaterialBatch;
use App\Models\RawMaterialMovement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Singleton Service orchestrating Purchase Order Returns (RTV / Return to Vendor)
 * with strict approval governance, batch/inventory deduction, and Debit Note issuance.
 */
class PurchaseReturnService
{
    private static ?self $instance = null;

    private function __construct() {}

    private function __clone() {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Build returnable line items for a PO, accounting for already approved and pending returns,
     * along with linked batches for each item.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getReturnableItemsForPo(PurchaseOrder $po, ?int $excludeReturnId = null): array
    {
        $po->loadMissing(['items.product', 'items.rawMaterial', 'goodsReceipts']);

        $pendingByPoItem = PurchaseReturnItem::query()
            ->selectRaw('purchase_order_item_id, SUM(return_qty) as pending_qty')
            ->whereHas('purchaseReturn', function ($q) use ($po, $excludeReturnId) {
                $q->where('purchase_order_id', $po->id)
                    ->where('status', PurchaseReturnStatus::PendingApproval->value);
                if ($excludeReturnId !== null) {
                    $q->where('id', '!=', $excludeReturnId);
                }
            })
            ->groupBy('purchase_order_item_id')
            ->pluck('pending_qty', 'purchase_order_item_id');

        $grnIds = $po->goodsReceipts->pluck('id')->all();

        $productBatchesByProduct = ! empty($grnIds)
            ? ProductBatch::whereIn('goods_receipt_id', $grnIds)
                ->where('current_qty', '>', 0)
                ->orderBy('expiry_date', 'asc')
                ->get()
                ->groupBy('product_id')
            : collect();

        $rawBatchesByMaterial = RawMaterialBatch::where('purchase_order_id', $po->id)
            ->where('current_qty', '>', 0)
            ->orderByRaw("CASE WHEN status = 'rejected' THEN 0 WHEN status = 'quarantine' THEN 1 ELSE 2 END")
            ->orderBy('expiry_date', 'asc')
            ->get()
            ->groupBy('raw_material_id');

        $rows = [];
        foreach ($po->items as $poItem) {
            $received = (float) $poItem->received_qty;
            if ($received <= 0) {
                continue;
            }

            $approvedReturned = (float) ($poItem->returned_qty ?? 0);
            $pendingReturned = (float) ($pendingByPoItem[$poItem->id] ?? 0);
            $maxReturnable = round(max(0.0, $received - $approvedReturned - $pendingReturned), 4);
            $unitCost = (float) (($poItem->landed_unit_cost && $poItem->landed_unit_cost > 0)
                ? $poItem->landed_unit_cost
                : $poItem->unit_price);

            $isProduct = $poItem->item_type === 'product';
            $batches = $isProduct
                ? ($productBatchesByProduct->get($poItem->product_id) ?? collect())
                : ($rawBatchesByMaterial->get($poItem->raw_material_id) ?? collect());

            $rows[] = [
                'po_item' => $poItem,
                'item_type' => $poItem->item_type,
                'item_name' => $poItem->item_name,
                'item_sku' => $poItem->item_sku,
                'ordered_qty' => (float) $poItem->ordered_qty,
                'received_qty' => $received,
                'approved_returned_qty' => $approvedReturned,
                'pending_return_qty' => $pendingReturned,
                'max_returnable_qty' => $maxReturnable,
                'unit_cost' => round($unitCost, 4),
                'batches' => $batches,
            ];
        }

        return $rows;
    }

    /**
     * Create a new PO Return (Draft or immediately Pending Approval).
     * Never deducts inventory or issues a Debit Note before Approval.
     *
     * @param  array<string, mixed>  $data
     */
    public function createReturn(PurchaseOrder $po, array $data, User $actor, bool $submitImmediately = false): PurchaseReturn
    {
        return DB::transaction(function () use ($po, $data, $actor, $submitImmediately) {
            $built = $this->validateAndBuildItems($po, $data['items'] ?? [], null);

            $taxRate = round(min(100.0, max(0.0, (float) ($data['tax_rate'] ?? 0))), 2);
            $subtotal = $built['subtotal'];
            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $status = $submitImmediately
                ? PurchaseReturnStatus::PendingApproval
                : PurchaseReturnStatus::Draft;

            $return = PurchaseReturn::create([
                'return_number' => PurchaseReturn::generateReturnNumber(),
                'purchase_order_id' => $po->id,
                'purchase_invoice_id' => ! empty($data['purchase_invoice_id']) ? (int) $data['purchase_invoice_id'] : null,
                'supplier_id' => $po->supplier_id,
                'location_id' => $data['location_id'] ?? $po->destination_location_id,
                'return_date' => $data['return_date'] ?? now()->toDateString(),
                'status' => $status,
                'reason' => trim((string) ($data['reason'] ?? '')),
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $po->currency ?? CurrencyService::code(),
                'created_by' => $actor->id,
                'submitted_by' => $submitImmediately ? $actor->id : null,
                'submitted_at' => $submitImmediately ? now() : null,
            ]);

            foreach ($built['items'] as $itemPayload) {
                $return->items()->create($itemPayload);
            }

            return $return->load(['items', 'purchaseOrder', 'supplier']);
        });
    }

    /**
     * Update an editable PO Return (Draft or Rejected) and optionally submit/resubmit for approval.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateReturn(PurchaseReturn $return, array $data, User $actor, bool $submitImmediately = false): PurchaseReturn
    {
        if (! $return->isEditable()) {
            throw new DomainException('Only Draft or Rejected PO Returns can be edited.');
        }

        return DB::transaction(function () use ($return, $data, $actor, $submitImmediately) {
            $locked = PurchaseReturn::with('purchaseOrder')->where('id', $return->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isEditable()) {
                throw new DomainException('This PO Return is no longer editable.');
            }

            $po = $locked->purchaseOrder;
            $built = $this->validateAndBuildItems($po, $data['items'] ?? [], $locked->id);

            $taxRate = round(min(100.0, max(0.0, (float) ($data['tax_rate'] ?? 0))), 2);
            $subtotal = $built['subtotal'];
            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $targetStatus = $submitImmediately
                ? PurchaseReturnStatus::PendingApproval
                : PurchaseReturnStatus::Draft;

            if ($locked->status !== $targetStatus) {
                $locked->status->validateTransitionTo($targetStatus);
            }

            $locked->fill([
                'purchase_invoice_id' => ! empty($data['purchase_invoice_id']) ? (int) $data['purchase_invoice_id'] : null,
                'location_id' => $data['location_id'] ?? $locked->location_id ?? $po->destination_location_id,
                'return_date' => $data['return_date'] ?? $locked->return_date?->toDateString() ?? now()->toDateString(),
                'status' => $targetStatus,
                'reason' => trim((string) ($data['reason'] ?? $locked->reason)),
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
            ]);

            if ($submitImmediately) {
                $locked->submitted_by = $actor->id;
                $locked->submitted_at = now();
                $locked->rejection_reason = null;
            }

            $locked->save();
            $locked->items()->delete();
            foreach ($built['items'] as $itemPayload) {
                $locked->items()->create($itemPayload);
            }

            return $locked->load(['items', 'purchaseOrder', 'supplier']);
        });
    }

    /**
     * Submit a Draft or Rejected PO Return for Approval.
     */
    public function submitForApproval(PurchaseReturn $return, User $actor): PurchaseReturn
    {
        return DB::transaction(function () use ($return, $actor) {
            $locked = PurchaseReturn::with(['items', 'purchaseOrder'])->where('id', $return->id)->lockForUpdate()->firstOrFail();
            $locked->status->validateTransitionTo(PurchaseReturnStatus::PendingApproval);

            if ($locked->items->isEmpty()) {
                throw new DomainException('Cannot submit a PO Return without line items.');
            }

            // Re-verify returnable quantities before entering Pending Approval
            $returnableMap = collect($this->getReturnableItemsForPo($locked->purchaseOrder, $locked->id))
                ->keyBy(fn ($r) => $r['po_item']->id);

            foreach ($locked->items as $item) {
                $row = $returnableMap->get($item->purchase_order_item_id);
                $maxAllowed = (float) ($row['max_returnable_qty'] ?? 0);
                if ((float) $item->return_qty > $maxAllowed + 0.0001) {
                    throw new DomainException("Return quantity for [{$item->item_name}] exceeds remaining returnable quantity ({$maxAllowed}).");
                }
            }

            $locked->status = PurchaseReturnStatus::PendingApproval;
            $locked->submitted_by = $actor->id;
            $locked->submitted_at = now();
            $locked->rejection_reason = null;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Approve a Pending PO Return atomically:
     * 1. Enforces Separation of Duties & state transition.
     * 2. Updates PurchaseOrderItem::returned_qty.
     * 3. Deducts Product/RawMaterial batches & inventory with audit movements.
     * 4. Issues sequential Supplier Debit Note (DN-YYYY-XXXX).
     */
    public function approve(PurchaseReturn $return, User $approver): PurchaseReturn
    {
        return DB::transaction(function () use ($return, $approver) {
            $locked = PurchaseReturn::with([
                'items.purchaseOrderItem',
                'items.product',
                'items.rawMaterial',
                'purchaseOrder.goodsReceipts',
                'supplier',
            ])->where('id', $return->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canBeApprovedBy($approver)) {
                throw new DomainException(app()->getLocale() === 'ar'
                    ? 'فصل المهام: لا يمكن لمنشئ مرتجع أمر الشراء اعتماد طلبه بنفسه.'
                    : 'Separation of duties: The creator of a PO Return cannot approve their own return request.');
            }

            $locked->status->validateTransitionTo(PurchaseReturnStatus::Approved);

            $debitNoteNumber = PurchaseReturn::generateDebitNoteNumber();
            $po = $locked->purchaseOrder;
            $locationId = (string) ($locked->location_id ?: $po?->destination_location_id ?: 'central_wh');
            $grnIds = $po ? $po->goodsReceipts->pluck('id')->all() : [];

            foreach ($locked->items as $item) {
                $poItem = PurchaseOrderItem::where('id', $item->purchase_order_item_id)->lockForUpdate()->firstOrFail();
                $returnQty = round((float) $item->return_qty, 4);
                $remainingReturnable = round(max(0.0, (float) $poItem->received_qty - (float) ($poItem->returned_qty ?? 0)), 4);

                if ($returnQty > $remainingReturnable + 0.0001) {
                    throw new DomainException("Cannot approve return: [{$item->item_name}] return qty ({$returnQty}) exceeds remaining received qty ({$remainingReturnable}).");
                }

                // 1. Record returned_qty on PO Item (preserving historical received_qty)
                $poItem->returned_qty = round((float) ($poItem->returned_qty ?? 0) + $returnQty, 4);
                $poItem->save();

                // 2. Deduct physical stock & batches
                if ($item->item_type === 'product' && $item->product_id) {
                    $product = Product::find($item->product_id);
                    $qtyInt = (int) round($returnQty);

                    if ($qtyInt > 0 && $product) {
                        $this->deductProductBatch($item, $grnIds, $qtyInt);

                        InventoryService::adjustStock(
                            $product,
                            $locationId,
                            -$qtyInt,
                            'Return to Supplier',
                            "PO Return {$locked->return_number} / {$debitNoteNumber} (PO: {$po?->po_number})",
                            $approver->name,
                            $locked->supplier?->name_en ?? 'Supplier',
                            false,
                            ['unit_cost' => (float) $item->unit_cost]
                        );
                    }
                } elseif ($item->item_type === 'raw_material' && $item->raw_material_id) {
                    $this->deductRawMaterialBatch($locked, $item, $po, $approver, $returnQty, $debitNoteNumber);
                }
            }

            $locked->status = PurchaseReturnStatus::Approved;
            $locked->debit_note_number = $debitNoteNumber;
            $locked->approved_by = $approver->id;
            $locked->approved_at = now();
            $locked->rejection_reason = null;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Reject a Pending PO Return with a mandatory reason (zero inventory/financial mutation).
     */
    public function reject(PurchaseReturn $return, User $reviewer, string $reason): PurchaseReturn
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($return, $reviewer, $cleanReason) {
            $locked = PurchaseReturn::where('id', $return->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canBeApprovedBy($reviewer)) {
                throw new DomainException(app()->getLocale() === 'ar'
                    ? 'غير مصرح لك برفض أو مراجعة هذا المرتجع.'
                    : 'You are not authorized to review or reject this PO Return.');
            }

            $locked->status->validateTransitionTo(PurchaseReturnStatus::Rejected);

            $locked->status = PurchaseReturnStatus::Rejected;
            $locked->rejected_by = $reviewer->id;
            $locked->rejected_at = now();
            $locked->rejection_reason = $cleanReason;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Cancel a non-approved PO Return.
     */
    public function cancel(PurchaseReturn $return, User $actor): PurchaseReturn
    {
        return DB::transaction(function () use ($return) {
            $locked = PurchaseReturn::where('id', $return->id)->lockForUpdate()->firstOrFail();
            $locked->status->validateTransitionTo(PurchaseReturnStatus::Cancelled);

            $locked->status = PurchaseReturnStatus::Cancelled;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Validate requested return items against the PO's remaining returnable quantities.
     *
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array{subtotal: float, items: array<int, array<string, mixed>>}
     */
    protected function validateAndBuildItems(PurchaseOrder $po, array $rawItems, ?int $excludeReturnId): array
    {
        $returnableMap = collect($this->getReturnableItemsForPo($po, $excludeReturnId))
            ->keyBy(fn ($r) => $r['po_item']->id);

        $subtotal = 0.0;
        $itemsPayload = [];

        foreach ($rawItems as $raw) {
            $poItemId = (int) ($raw['purchase_order_item_id'] ?? 0);
            $returnQty = round(max(0.0, (float) ($raw['return_qty'] ?? 0)), 4);

            if ($poItemId <= 0 || $returnQty <= 0) {
                continue;
            }

            $entry = $returnableMap->get($poItemId);
            if (! $entry) {
                throw new DomainException("Item #{$poItemId} does not belong to PO {$po->po_number} or has not been received yet.");
            }

            $maxAllowed = (float) $entry['max_returnable_qty'];
            if ($returnQty > $maxAllowed + 0.0001) {
                throw new DomainException("Return quantity ({$returnQty}) for [{$entry['item_name']}] exceeds available returnable quantity ({$maxAllowed}).");
            }

            /** @var PurchaseOrderItem $poItem */
            $poItem = $entry['po_item'];
            $unitCost = isset($raw['unit_cost']) && (float) $raw['unit_cost'] >= 0
                ? round((float) $raw['unit_cost'], 4)
                : (float) $entry['unit_cost'];

            $lineTotal = round($returnQty * $unitCost, 2);
            $subtotal = round($subtotal + $lineTotal, 2);

            $condition = array_key_exists($raw['condition'] ?? '', PurchaseReturnItem::CONDITIONS)
                ? $raw['condition']
                : 'damaged';

            $itemsPayload[] = [
                'purchase_order_item_id' => $poItem->id,
                'item_type' => $poItem->item_type,
                'product_id' => $poItem->product_id,
                'raw_material_id' => $poItem->raw_material_id,
                'product_batch_id' => $poItem->item_type === 'product' && ! empty($raw['product_batch_id']) ? (int) $raw['product_batch_id'] : null,
                'raw_material_batch_id' => $poItem->item_type === 'raw_material' && ! empty($raw['raw_material_batch_id']) ? (int) $raw['raw_material_batch_id'] : null,
                'return_qty' => $returnQty,
                'unit_cost' => $unitCost,
                'line_total' => $lineTotal,
                'condition' => $condition,
                'notes' => ! empty($raw['notes']) ? trim((string) $raw['notes']) : null,
            ];
        }

        if (empty($itemsPayload)) {
            throw new DomainException(app()->getLocale() === 'ar'
                ? 'يرجى إدخال كمية مرتجع أكبر من صفر لبند واحد على الأقل.'
                : 'Please specify a return quantity greater than zero for at least one received item.');
        }

        return [
            'subtotal' => $subtotal,
            'items' => $itemsPayload,
        ];
    }

    /**
     * Deduct returned quantity from linked ProductBatch (or latest GRN batch for the PO).
     *
     * @param  array<int, int>  $grnIds
     */
    protected function deductProductBatch(PurchaseReturnItem $item, array $grnIds, int $qtyInt): void
    {
        $batch = null;
        if ($item->product_batch_id) {
            $batch = ProductBatch::where('id', $item->product_batch_id)->lockForUpdate()->first();
        } elseif (! empty($grnIds)) {
            $batch = ProductBatch::whereIn('goods_receipt_id', $grnIds)
                ->where('product_id', $item->product_id)
                ->where('current_qty', '>', 0)
                ->orderBy('expiry_date', 'asc')
                ->lockForUpdate()
                ->first();
        }

        if (! $batch) {
            return;
        }

        $deduct = min($qtyInt, max(0, (int) $batch->current_qty));
        if ($deduct <= 0) {
            return;
        }

        $remaining = $deduct;
        $quarantineTake = min($remaining, max(0, (int) $batch->quarantine_qty));
        $batch->quarantine_qty = max(0, (int) $batch->quarantine_qty - $quarantineTake);
        $remaining -= $quarantineTake;

        if ($remaining > 0) {
            $availTake = min($remaining, max(0, (int) $batch->available_qty));
            $batch->available_qty = max(0, (int) $batch->available_qty - $availTake);
        }

        $batch->current_qty = max(0, (int) $batch->current_qty - $deduct);
        if ($batch->current_qty === 0) {
            $batch->status = 'depleted';
        }
        $batch->save();
    }

    /**
     * Deduct returned quantity from RawMaterialBatch (quarantine/rejected first, then available),
     * enforce mathematical invariant, and log immutable RawMaterialMovement.
     */
    protected function deductRawMaterialBatch(
        PurchaseReturn $return,
        PurchaseReturnItem $item,
        ?PurchaseOrder $po,
        User $approver,
        float $returnQty,
        string $debitNoteNumber
    ): void {
        $batch = null;
        if ($item->raw_material_batch_id) {
            $batch = RawMaterialBatch::where('id', $item->raw_material_batch_id)->lockForUpdate()->first();
        } elseif ($po) {
            $batch = RawMaterialBatch::where('purchase_order_id', $po->id)
                ->where('raw_material_id', $item->raw_material_id)
                ->where('current_qty', '>', 0)
                ->orderByRaw("CASE WHEN status = 'rejected' THEN 0 WHEN status = 'quarantine' THEN 1 ELSE 2 END")
                ->orderBy('expiry_date', 'asc')
                ->lockForUpdate()
                ->first();
        }

        if (! $batch) {
            return;
        }

        $prevQty = (float) $batch->current_qty;
        if ($prevQty + 0.0001 < $returnQty) {
            throw new DomainException("Insufficient raw material batch stock on [{$batch->batch_number}]. Available: {$prevQty}, Requested Return: {$returnQty}.");
        }

        $remaining = $returnQty;

        // Deduct from quarantine_qty first (covers QC-rejected & quarantine batches)
        $quarantineTake = min($remaining, (float) $batch->quarantine_qty);
        if ($quarantineTake > 0) {
            $batch->quarantine_qty = round(max(0.0, (float) $batch->quarantine_qty - $quarantineTake), 4);
            $remaining = round(max(0.0, $remaining - $quarantineTake), 4);
        }

        // Then deduct from available_qty
        if ($remaining > 0) {
            $availTake = min($remaining, (float) $batch->available_qty);
            $batch->available_qty = round(max(0.0, (float) $batch->available_qty - $availTake), 4);
            $remaining = round(max(0.0, $remaining - $availTake), 4);
        }

        // Finally, if still remaining (rare reserved case), deduct from reserved_qty
        if ($remaining > 0) {
            $batch->reserved_qty = round(max(0.0, (float) $batch->reserved_qty - $remaining), 4);
        }

        $batch->current_qty = round(max(0.0, $prevQty - $returnQty), 4);

        if ($batch->current_qty <= 0.0001) {
            $batch->current_qty = 0.0000;
            $batch->available_qty = 0.0000;
            $batch->quarantine_qty = 0.0000;
            $batch->reserved_qty = 0.0000;
            $batch->status = RawMaterialBatchStatus::Exhausted;
        }

        $batch->save();
        $batch->assertInvariant();

        RawMaterialMovement::create([
            'raw_material_batch_id' => $batch->id,
            'movement_type' => RawMaterialMovementType::ReturnToVendor,
            'from_location' => $batch->location_id . ($batch->storage_bin ? " ({$batch->storage_bin})" : ''),
            'to_location' => 'Supplier: ' . ($return->supplier?->name_en ?? 'Vendor'),
            'quantity' => $returnQty,
            'previous_qty' => $prevQty,
            'new_qty' => $batch->current_qty,
            'user_id' => $approver->id,
            'reference_type' => 'RTV',
            'reference_id' => $return->return_number,
            'note' => "Approved PO Return ({$return->return_number} / {$debitNoteNumber}) for PO {$po?->po_number}. Reason: {$return->reason}",
            'ip_address' => request()?->ip(),
        ]);
    }
}
