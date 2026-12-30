<?php

namespace App\Services;

use App\Enums\PurchaseReturnStatus;
use App\Enums\RawMaterialBatchStatus;
use App\Enums\RawMaterialMovementType;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\RawMaterial;
use App\Models\RawMaterialBatch;
use App\Models\RawMaterialMovement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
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
            self::$instance = new self;
        }

        return self::$instance;
    }

    /**
     * Build returnable line items for a PO, accounting for already approved and pending returns,
     * real physical warehouse/batch availability, linked batches, and full item inspection details.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getReturnableItemsForPo(PurchaseOrder $po, ?int $excludeReturnId = null): array
    {
        $po->loadMissing([
            'supplier',
            'destinationLocation',
            'items.product.category',
            'items.product.inventoryItems.location',
            'items.rawMaterial.defaultSupplier',
            'goodsReceipts',
        ]);

        $destLocationId = Location::resolveDefaultId($po->destination_location_id ?: null);
        $destLocationName = $po->destinationLocation?->name
            ?? Location::find($destLocationId)?->name
            ?? $destLocationId;

        $returnItemsQuery = PurchaseReturnItem::query()
            ->with('purchaseReturn:id,return_number,debit_note_number,status,return_date')
            ->whereHas('purchaseReturn', function ($q) use ($po, $excludeReturnId) {
                $q->where('purchase_order_id', $po->id)
                    ->where('status', '!=', PurchaseReturnStatus::Cancelled->value);
                if ($excludeReturnId !== null) {
                    $q->where('id', '!=', $excludeReturnId);
                }
            })
            ->orderByDesc('id')
            ->get();

        $pendingByPoItem = $returnItemsQuery
            ->filter(fn (PurchaseReturnItem $ri) => $ri->purchaseReturn?->status === PurchaseReturnStatus::PendingApproval)
            ->groupBy('purchase_order_item_id')
            ->map(fn (Collection $grp) => (float) $grp->sum('return_qty'));

        $historyByPoItem = $returnItemsQuery->groupBy('purchase_order_item_id');

        $grnIds = $po->goodsReceipts->pluck('id')->all();
        $grnNumbers = $po->goodsReceipts->pluck('grn_number')->filter()->values()->all();

        $productIds = $po->items->where('item_type', 'product')->pluck('product_id')->filter()->unique()->values()->all();
        $rawIds = $po->items->where('item_type', 'raw_material')->pluck('raw_material_id')->filter()->unique()->values()->all();

        $grnProductBatchesByProduct = (! empty($grnIds) && ! empty($productIds))
            ? ProductBatch::with('location')
                ->whereIn('goods_receipt_id', $grnIds)
                ->whereIn('product_id', $productIds)
                ->where('current_qty', '>', 0)
                ->orderBy('expiry_date', 'asc')
                ->get()
                ->groupBy('product_id')
            : collect();

        $hadGrnBatchesByProduct = (! empty($grnIds) && ! empty($productIds))
            ? ProductBatch::withTrashed()
                ->whereIn('goods_receipt_id', $grnIds)
                ->whereIn('product_id', $productIds)
                ->distinct()
                ->pluck('product_id')
                ->flip()
            : collect();

        $allProductBatchesByProduct = ! empty($productIds)
            ? ProductBatch::with('location')
                ->whereIn('product_id', $productIds)
                ->where('current_qty', '>', 0)
                ->orderBy('expiry_date', 'asc')
                ->get()
                ->groupBy('product_id')
            : collect();

        $poRawBatchesByMaterial = ! empty($rawIds)
            ? RawMaterialBatch::with('location')
                ->where('purchase_order_id', $po->id)
                ->whereIn('raw_material_id', $rawIds)
                ->where('current_qty', '>', 0)
                ->orderByRaw("CASE WHEN status = 'rejected' THEN 0 WHEN status = 'quarantine' THEN 1 ELSE 2 END")
                ->orderBy('expiry_date', 'asc')
                ->get()
                ->groupBy('raw_material_id')
            : collect();

        $allRawBatchesByMaterial = ! empty($rawIds)
            ? RawMaterialBatch::with('location')
                ->whereIn('raw_material_id', $rawIds)
                ->where('current_qty', '>', 0)
                ->get()
                ->groupBy('raw_material_id')
            : collect();

        $rows = [];
        foreach ($po->items as $poItem) {
            $received = (float) $poItem->received_qty;
            if ($received <= 0) {
                continue;
            }

            $approvedReturned = (float) ($poItem->returned_qty ?? 0);
            $pendingReturned = (float) ($pendingByPoItem[$poItem->id] ?? 0);
            $poRemaining = round(max(0.0, $received - $approvedReturned - $pendingReturned), 4);
            $unitCost = (float) (($poItem->landed_unit_cost && $poItem->landed_unit_cost > 0)
                ? $poItem->landed_unit_cost
                : $poItem->unit_price);

            $isProduct = $poItem->item_type === 'product';
            $warehouses = [];

            if ($isProduct) {
                $product = $poItem->product;
                $grnBatches = $grnProductBatchesByProduct->get($poItem->product_id) ?? collect();
                $hadGrnBatch = $hadGrnBatchesByProduct->has($poItem->product_id);
                $allProdBatches = $allProductBatchesByProduct->get($poItem->product_id) ?? collect();
                $batches = $grnBatches->isNotEmpty() || $hadGrnBatch
                    ? $grnBatches
                    : $allProdBatches->where('location_id', $destLocationId)->values();

                $invItems = $product?->inventoryItems ?? collect();
                $destInv = $invItems->firstWhere('location_id', $destLocationId);
                $batchReturnableSum = (float) $batches->sum(fn ($b) => max(0, (int) $b->available_qty + (int) $b->quarantine_qty));
                $batchQuarantineSum = (float) $batches->sum(fn ($b) => max(0, (int) $b->quarantine_qty));

                if ($hadGrnBatch) {
                    $physicalStock = $destInv
                        ? min($batchReturnableSum, (float) max(0, (int) $destInv->available_stock + (int) $batchQuarantineSum))
                        : $batchReturnableSum;
                } else {
                    $physicalStock = $destInv
                        ? (float) max(0, (int) $destInv->available_stock + (int) $batchQuarantineSum)
                        : $batchReturnableSum;
                }

                $physicalStock = round(max(0.0, $physicalStock), 4);

                foreach ($invItems as $inv) {
                    $locName = app()->getLocale() === 'ar'
                        ? ($inv->location_name_ar ?: $inv->location?->name ?: $inv->location_id)
                        : ($inv->location_name_en ?: $inv->location?->name ?: $inv->location_id);

                    $warehouses[] = [
                        'location_id' => (string) $inv->location_id,
                        'location_name' => $locName,
                        'is_destination' => (string) $inv->location_id === $destLocationId,
                        'current_qty' => (float) $inv->current_stock,
                        'available_qty' => (float) $inv->available_stock,
                        'reserved_qty' => (float) $inv->reserved_stock,
                        'quarantine_qty' => (float) $allProdBatches->where('location_id', $inv->location_id)->sum('quarantine_qty'),
                    ];
                }

                $totalAvailAllWh = (float) $invItems->sum('available_stock');
                $totalReservedAllWh = (float) $invItems->sum('reserved_stock');
                $totalQuarantineAllWh = (float) $allProdBatches->sum('quarantine_qty');
                $totalCurrentAllWh = (float) $invItems->sum('current_stock');

                $specs = [
                    'name_en' => $product?->name_en ?? $poItem->item_name,
                    'name_ar' => $product?->name_ar ?: ($product?->name_en ?? $poItem->item_name),
                    'sku' => $product?->sku ?? $poItem->item_sku,
                    'barcode' => $product?->barcode,
                    'code' => null,
                    'category' => $product?->category?->name ?? ($product?->subcategory_en ?? null),
                    'brand' => $product?->brand,
                    'uom' => app()->getLocale() === 'ar' ? 'وحدة' : 'Units',
                    'image_url' => $product?->primary_image_url,
                    'inci_name' => null,
                    'cas_number' => null,
                    'storage_condition' => null,
                    'requires_coa' => false,
                    'catalog_price' => $product ? (float) $product->price : null,
                    'standard_cost' => $product ? (float) $product->cost_price : null,
                ];
            } else {
                $rm = $poItem->rawMaterial;
                $batches = $poRawBatchesByMaterial->get($poItem->raw_material_id) ?? collect();
                $allRmBatches = $allRawBatchesByMaterial->get($poItem->raw_material_id) ?? collect();

                $physicalStock = round((float) $batches->sum(
                    fn ($b) => max(0.0, (float) $b->available_qty + (float) $b->quarantine_qty)
                ), 4);

                foreach ($allRmBatches->groupBy('location_id') as $locId => $locBatches) {
                    $firstBatch = $locBatches->first();
                    $warehouses[] = [
                        'location_id' => (string) $locId,
                        'location_name' => $firstBatch?->location?->name ?? (string) $locId,
                        'is_destination' => (string) $locId === $destLocationId,
                        'current_qty' => round((float) $locBatches->sum('current_qty'), 4),
                        'available_qty' => round((float) $locBatches->sum('available_qty'), 4),
                        'reserved_qty' => round((float) $locBatches->sum('reserved_qty'), 4),
                        'quarantine_qty' => round((float) $locBatches->sum('quarantine_qty'), 4),
                    ];
                }

                $totalAvailAllWh = round((float) $allRmBatches->sum('available_qty'), 4);
                $totalReservedAllWh = round((float) $allRmBatches->sum('reserved_qty'), 4);
                $totalQuarantineAllWh = round((float) $allRmBatches->sum('quarantine_qty'), 4);
                $totalCurrentAllWh = round((float) $allRmBatches->sum('current_qty'), 4);

                $uomValue = $rm?->uom?->value ?? $rm?->unit_of_measure ?? 'unit';
                $specs = [
                    'name_en' => $rm?->name_en ?? $poItem->item_name,
                    'name_ar' => $rm?->name_ar ?: ($rm?->name_en ?? $poItem->item_name),
                    'sku' => $rm?->sku ?: ($rm?->code ?? $poItem->item_sku),
                    'barcode' => null,
                    'code' => $rm?->code,
                    'category' => $rm?->category,
                    'brand' => $rm?->defaultSupplier?->name,
                    'uom' => $uomValue,
                    'image_url' => null,
                    'inci_name' => $rm?->inci_name,
                    'cas_number' => $rm?->cas_number,
                    'storage_condition' => $rm?->storage_condition,
                    'requires_coa' => (bool) ($rm?->requires_coa ?? false),
                    'catalog_price' => null,
                    'standard_cost' => $rm ? (float) $rm->standard_cost : null,
                ];
            }

            $effectiveMaxReturnable = round(min($poRemaining, $physicalStock), 4);
            $stockDiscrepancy = round(max(0.0, $poRemaining - $physicalStock), 4);

            $serializedBatches = $batches->map(fn ($b) => $this->serializeBatch($b, $isProduct))->values()->all();
            $returnHistory = ($historyByPoItem->get($poItem->id) ?? collect())
                ->map(fn (PurchaseReturnItem $ri) => [
                    'return_id' => $ri->purchaseReturn?->id,
                    'return_number' => $ri->purchaseReturn?->return_number,
                    'debit_note_number' => $ri->purchaseReturn?->debit_note_number,
                    'status' => $ri->purchaseReturn?->status?->value,
                    'status_label' => $ri->purchaseReturn?->status?->label(app()->getLocale() === 'ar' ? 'ar' : 'en'),
                    'return_qty' => (float) $ri->return_qty,
                    'return_date' => $ri->purchaseReturn?->return_date?->format('Y-m-d'),
                ])
                ->values()
                ->all();

            $rows[] = [
                'po_item' => $poItem,
                'item_type' => $poItem->item_type,
                'item_id' => $isProduct ? $poItem->product_id : $poItem->raw_material_id,
                'item_name' => $poItem->item_name,
                'item_sku' => $poItem->item_sku,
                'ordered_qty' => (float) $poItem->ordered_qty,
                'received_qty' => $received,
                'approved_returned_qty' => $approvedReturned,
                'pending_return_qty' => $pendingReturned,
                'po_remaining_qty' => $poRemaining,
                'physical_returnable_stock' => $physicalStock,
                'max_returnable_qty' => $effectiveMaxReturnable,
                'stock_discrepancy' => $stockDiscrepancy,
                'unit_cost' => round($unitCost, 4),
                'batches' => $batches,
                'details' => [
                    'po_item_id' => $poItem->id,
                    'item_type' => $poItem->item_type,
                    'item_key' => $poItem->item_type.':'.($isProduct ? $poItem->product_id : $poItem->raw_material_id),
                    'specs' => $specs,
                    'po_context' => [
                        'po_number' => $po->po_number,
                        'supplier_name' => $po->supplier?->name ?? 'Vendor',
                        'destination_location_id' => $destLocationId,
                        'destination_location_name' => $destLocationName,
                        'grn_numbers' => $grnNumbers,
                        'ordered_qty' => (float) $poItem->ordered_qty,
                        'received_qty' => $received,
                        'approved_returned_qty' => $approvedReturned,
                        'pending_return_qty' => $pendingReturned,
                        'po_remaining_qty' => $poRemaining,
                        'po_unit_price' => round((float) $poItem->unit_price, 4),
                        'landed_unit_cost' => round($unitCost, 4),
                    ],
                    'availability' => [
                        'physical_returnable_stock' => $physicalStock,
                        'effective_max_returnable' => $effectiveMaxReturnable,
                        'stock_discrepancy' => $stockDiscrepancy,
                        'total_current_all_wh' => $totalCurrentAllWh,
                        'total_available_all_wh' => $totalAvailAllWh,
                        'total_quarantine_all_wh' => $totalQuarantineAllWh,
                        'total_reserved_all_wh' => $totalReservedAllWh,
                        'warehouses' => $warehouses,
                    ],
                    'batches' => $serializedBatches,
                    'return_history' => $returnHistory,
                ],
            ];
        }

        return $rows;
    }

    /**
     * Build a catalog of all Products & Raw Materials present on eligible POs,
     * with full specs, cross-warehouse availability, and matching PO options for quick lookup.
     *
     * @param  Collection<int, PurchaseOrder>  $eligibleOrders
     * @return array<int, array<string, mixed>>
     */
    public function getReturnableCatalogLookup(Collection $eligibleOrders): array
    {
        $catalog = [];

        foreach ($eligibleOrders as $po) {
            $rows = $this->getReturnableItemsForPo($po);
            foreach ($rows as $row) {
                $details = $row['details'];
                $key = $details['item_key'];

                if (! isset($catalog[$key])) {
                    $catalog[$key] = [
                        'key' => $key,
                        'item_type' => $row['item_type'],
                        'item_id' => $row['item_id'],
                        'name' => $row['item_name'],
                        'sku' => $row['item_sku'],
                        'specs' => $details['specs'],
                        'availability' => $details['availability'],
                        'orders' => [],
                    ];
                }

                $catalog[$key]['orders'][] = [
                    'po_id' => $po->id,
                    'po_number' => $po->po_number,
                    'order_date' => $po->order_date?->format('Y-m-d'),
                    'supplier_name' => $details['po_context']['supplier_name'],
                    'location_name' => $details['po_context']['destination_location_name'],
                    'grn_numbers' => $details['po_context']['grn_numbers'],
                    'received_qty' => $row['received_qty'],
                    'approved_returned_qty' => $row['approved_returned_qty'],
                    'pending_return_qty' => $row['pending_return_qty'],
                    'po_remaining_qty' => $row['po_remaining_qty'],
                    'physical_returnable_stock' => $row['physical_returnable_stock'],
                    'effective_max_returnable' => $row['max_returnable_qty'],
                    'stock_discrepancy' => $row['stock_discrepancy'],
                    'unit_cost' => $row['unit_cost'],
                    'batches_count' => count($details['batches']),
                ];
            }
        }

        return array_values($catalog);
    }

    /**
     * Normalize a ProductBatch or RawMaterialBatch for UI inspection and JSON embedding.
     *
     * @return array<string, mixed>
     */
    protected function serializeBatch(ProductBatch|RawMaterialBatch $batch, bool $isProduct): array
    {
        $statusVal = $batch->status instanceof \BackedEnum ? $batch->status->value : (string) $batch->status;
        $returnable = round(max(0.0, (float) $batch->available_qty + (float) $batch->quarantine_qty), 4);

        return [
            'id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'supplier_lot' => $batch->supplier_lot,
            'location_id' => $batch->location_id,
            'location_name' => $batch->location?->name ?? (string) $batch->location_id,
            'storage_bin' => $batch->storage_bin,
            'initial_qty' => (float) $batch->initial_qty,
            'current_qty' => (float) $batch->current_qty,
            'available_qty' => (float) $batch->available_qty,
            'quarantine_qty' => (float) $batch->quarantine_qty,
            'reserved_qty' => (float) $batch->reserved_qty,
            'returnable_qty' => $returnable,
            'unit_cost' => (float) $batch->unit_cost,
            'manufacture_date' => $batch->manufacture_date?->format('Y-m-d'),
            'expiry_date' => $batch->expiry_date?->format('Y-m-d'),
            'retest_date' => ! $isProduct ? $batch->retest_date?->format('Y-m-d') : null,
            'status' => $statusVal,
        ];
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
            $locationId = Location::resolveDefaultId($locked->location_id ?: $po?->destination_location_id ?: null);
            $grnIds = $po ? $po->goodsReceipts->pluck('id')->all() : [];
            $returnableMap = $po
                ? collect($this->getReturnableItemsForPo($po, $locked->id))->keyBy(fn ($r) => $r['po_item']->id)
                : collect();

            foreach ($locked->items as $item) {
                $poItem = PurchaseOrderItem::where('id', $item->purchase_order_item_id)->lockForUpdate()->firstOrFail();
                $returnQty = round((float) $item->return_qty, 4);
                $remainingReturnable = round(max(0.0, (float) $poItem->received_qty - (float) ($poItem->returned_qty ?? 0)), 4);

                if ($returnQty > $remainingReturnable + 0.0001) {
                    throw new DomainException("Cannot approve return: [{$item->item_name}] return qty ({$returnQty}) exceeds remaining received qty ({$remainingReturnable}).");
                }

                $entry = $returnableMap->get($poItem->id);
                $physicalAvail = $entry !== null ? (float) $entry['physical_returnable_stock'] : 0.0;
                if ($entry !== null && $returnQty > $physicalAvail + 0.0001) {
                    throw new DomainException(app()->getLocale() === 'ar'
                        ? "لا يمكن الاعتماد: الرصيد الفعلي المتاح في المخزن/التشغيلة للصنف [{$item->item_name}] هو ({$physicalAvail}) ولا يكفي لإرجاع ({$returnQty})."
                        : "Cannot approve return: Actual physical stock available for [{$item->item_name}] is ({$physicalAvail}), insufficient for returning ({$returnQty}).");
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
                $poRemaining = (float) ($entry['po_remaining_qty'] ?? $maxAllowed);
                $physicalStock = (float) ($entry['physical_returnable_stock'] ?? $maxAllowed);
                if ($physicalStock < $poRemaining) {
                    throw new DomainException(app()->getLocale() === 'ar'
                        ? "الكمية المطلوبة ({$returnQty}) للصنف [{$entry['item_name']}] تتجاوز الرصيد الفعلي المتاح في المخزن/التشغيلة ({$physicalStock}) رغم أن المتبقي في أمر الشراء ({$poRemaining})."
                        : "Return quantity ({$returnQty}) for [{$entry['item_name']}] exceeds actual available warehouse/batch stock ({$physicalStock}), even though PO remaining is ({$poRemaining}).");
                }
                throw new DomainException(app()->getLocale() === 'ar'
                    ? "الكمية المطلوبة ({$returnQty}) للصنف [{$entry['item_name']}] تتجاوز الحد الأقصى المتاح للإرجاع ({$maxAllowed})."
                    : "Return quantity ({$returnQty}) for [{$entry['item_name']}] exceeds available returnable quantity ({$maxAllowed}).");
            }

            /** @var PurchaseOrderItem $poItem */
            $poItem = $entry['po_item'];
            $selectedBatchId = $poItem->item_type === 'product'
                ? (! empty($raw['product_batch_id']) ? (int) $raw['product_batch_id'] : null)
                : (! empty($raw['raw_material_batch_id']) ? (int) $raw['raw_material_batch_id'] : null);

            if ($selectedBatchId !== null) {
                $batch = $entry['batches']->firstWhere('id', $selectedBatchId);
                if (! $batch) {
                    throw new DomainException(app()->getLocale() === 'ar'
                        ? "التشغيلة المحددة للصنف [{$entry['item_name']}] غير مرتبطة بأمر الشراء أو غير متاحة."
                        : "Selected batch for [{$entry['item_name']}] does not belong to this PO or has no stock.");
                }
                $batchMax = round(max(0.0, (float) $batch->available_qty + (float) $batch->quarantine_qty), 4);
                if ($returnQty > $batchMax + 0.0001) {
                    throw new DomainException(app()->getLocale() === 'ar'
                        ? "الكمية المطلوبة ({$returnQty}) تتجاوز المتاح في التشغيلة [{$batch->batch_number}] ({$batchMax})."
                        : "Return quantity ({$returnQty}) exceeds available stock on batch [{$batch->batch_number}] ({$batchMax}).");
                }
            }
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
     * Deduct returned quantity from linked ProductBatch (or across GRN batches for the PO when Auto).
     *
     * @param  array<int, int>  $grnIds
     */
    protected function deductProductBatch(PurchaseReturnItem $item, array $grnIds, int $qtyInt): void
    {
        if ($item->product_batch_id) {
            $batches = ProductBatch::where('id', $item->product_batch_id)->lockForUpdate()->get();
        } elseif (! empty($grnIds)) {
            $batches = ProductBatch::whereIn('goods_receipt_id', $grnIds)
                ->where('product_id', $item->product_id)
                ->where('current_qty', '>', 0)
                ->orderBy('expiry_date', 'asc')
                ->lockForUpdate()
                ->get();
        } else {
            return;
        }

        if ($batches->isEmpty()) {
            return;
        }

        $totalAvailable = (int) $batches->sum('current_qty');
        if ($totalAvailable < $qtyInt) {
            $firstBatchNo = $batches->first()?->batch_number ?? 'AUTO';
            throw new DomainException(app()->getLocale() === 'ar'
                ? "رصيد تشغيلة المنتج [{$firstBatchNo}] ({$totalAvailable}) لم يعد كافياً لاعتماد إرجاع ({$qtyInt})."
                : "Insufficient product batch stock on [{$firstBatchNo}]. Available: {$totalAvailable}, Requested Return: {$qtyInt}.");
        }

        $remainingToDeduct = $qtyInt;

        foreach ($batches as $batch) {
            if ($remainingToDeduct <= 0) {
                break;
            }

            $deduct = min($remainingToDeduct, max(0, (int) $batch->current_qty));
            if ($deduct <= 0) {
                continue;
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

            $remainingToDeduct -= $deduct;
        }
    }

    /**
     * Deduct returned quantity from RawMaterialBatch (quarantine/rejected first, then available),
     * supporting multi-batch deduction when Batch is Auto, enforce mathematical invariant,
     * and log immutable RawMaterialMovement per deducted batch.
     */
    protected function deductRawMaterialBatch(
        PurchaseReturn $return,
        PurchaseReturnItem $item,
        ?PurchaseOrder $po,
        User $approver,
        float $returnQty,
        string $debitNoteNumber
    ): void {
        if ($item->raw_material_batch_id) {
            $batches = RawMaterialBatch::where('id', $item->raw_material_batch_id)->lockForUpdate()->get();
        } elseif ($po) {
            $batches = RawMaterialBatch::where('purchase_order_id', $po->id)
                ->where('raw_material_id', $item->raw_material_id)
                ->where('current_qty', '>', 0)
                ->orderByRaw("CASE WHEN status = 'rejected' THEN 0 WHEN status = 'quarantine' THEN 1 ELSE 2 END")
                ->orderBy('expiry_date', 'asc')
                ->lockForUpdate()
                ->get();
        } else {
            return;
        }

        if ($batches->isEmpty()) {
            return;
        }

        $totalAvailable = round((float) $batches->sum('current_qty'), 4);
        if ($totalAvailable + 0.0001 < $returnQty) {
            $firstBatchNo = $batches->first()?->batch_number ?? 'AUTO';
            throw new DomainException("Insufficient raw material batch stock on [{$firstBatchNo}]. Available: {$totalAvailable}, Requested Return: {$returnQty}.");
        }

        $remainingToDeduct = $returnQty;

        foreach ($batches as $batch) {
            if ($remainingToDeduct <= 0.0001) {
                break;
            }

            $prevQty = (float) $batch->current_qty;
            $take = round(min($remainingToDeduct, max(0.0, $prevQty)), 4);
            if ($take <= 0.0001) {
                continue;
            }

            $remaining = $take;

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

            $batch->current_qty = round(max(0.0, $prevQty - $take), 4);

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
                'from_location' => $batch->location_id.($batch->storage_bin ? " ({$batch->storage_bin})" : ''),
                'to_location' => 'Supplier: '.($return->supplier?->name_en ?? 'Vendor'),
                'quantity' => $take,
                'previous_qty' => $prevQty,
                'new_qty' => $batch->current_qty,
                'user_id' => $approver->id,
                'reference_type' => 'RTV',
                'reference_id' => $return->return_number,
                'note' => "Approved PO Return ({$return->return_number} / {$debitNoteNumber}) for PO {$po?->po_number}. Reason: {$return->reason}",
                'ip_address' => request()?->ip(),
            ]);

            $remainingToDeduct = round(max(0.0, $remainingToDeduct - $take), 4);
        }
    }
}
