<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Support\Collection;

/**
 * Generates the Multi-Warehouse Inventory Valuation Report.
 *
 * Uses physical owned stock (`current_stock`) valued via active FEFO/FIFO ProductBatch
 * layers (with fallback to InventoryItem / Product weighted average unit_cost) so totals
 * reconcile identically with the COGS Closing Inventory Balance and Balance Sheet Asset.
 */
class InventoryReportService
{
    /**
     * Build multi-warehouse inventory report dataset.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function generate(array $filters = []): array
    {
        $categoryId = $filters['category_id'] ?? 'all';
        $search = trim((string) ($filters['search'] ?? ''));
        $onlyInStock = (bool) ($filters['only_in_stock'] ?? false);
        $selectedLocationIds = array_values(array_filter((array) ($filters['location_ids'] ?? [])));

        $warehouses = $this->resolveWarehouses($selectedLocationIds);
        $warehouseIds = $warehouses->pluck('id')->all();

        $products = $this->loadProducts($categoryId, $search);
        $productIds = $products->pluck('id')->all();

        if (empty($productIds) || empty($warehouseIds)) {
            return $this->emptyResult($warehouses);
        }

        $itemsMap = $this->loadInventoryItemsMap($productIds, $warehouseIds);
        $batchesMap = $this->loadProductBatchesMap($productIds, $warehouseIds);

        $rows = [];
        $warehouseTotals = [];
        foreach ($warehouseIds as $whId) {
            $warehouseTotals[$whId] = [
                'qty' => 0,
                'available_qty' => 0,
                'reserved_qty' => 0,
                'value' => 0.0,
            ];
        }

        $grandQty = 0;
        $grandAvailableQty = 0;
        $grandReservedQty = 0;
        $grandValue = 0.0;
        $batchAnomalyCount = 0;

        foreach ($products as $product) {
            $pid = (int) $product->id;
            $rowWarehouses = [];
            $rowTotalQty = 0;
            $rowTotalAvailable = 0;
            $rowTotalReserved = 0;
            $rowTotalValue = 0.0;
            $rowBatchDelta = 0;

            foreach ($warehouseIds as $whId) {
                $item = $itemsMap[$pid][$whId] ?? null;
                $batchMeta = $batchesMap[$pid][$whId] ?? ['qty' => 0, 'quarantine_qty' => 0, 'expired_qty' => 0, 'value' => 0.0];

                $qty = (int) ($item?->current_stock ?? 0);
                $availQty = (int) ($item?->available_stock ?? $qty);
                $resQty = (int) ($item?->reserved_stock ?? 0);
                $unitCost = (float) ($item?->unit_cost ?? $product->cost_price ?? 0);

                // Prefer exact batch cost layers when batches cover the warehouse's physical stock
                if ($qty > 0 && $batchMeta['qty'] === $qty && $batchMeta['value'] > 0) {
                    $value = round((float) $batchMeta['value'], 2);
                    $valuationSource = 'batch_layers';
                } else {
                    $value = round($qty * $unitCost, 2);
                    $valuationSource = 'weighted_cost';
                }

                $batchMismatch = $qty !== $batchMeta['qty'];
                if ($batchMismatch && ($qty > 0 || $batchMeta['qty'] > 0)) {
                    $batchAnomalyCount++;
                    $rowBatchDelta += ($qty - $batchMeta['qty']);
                }

                $rowWarehouses[$whId] = [
                    'qty' => $qty,
                    'available_qty' => $availQty,
                    'reserved_qty' => $resQty,
                    'unit_cost' => round($qty > 0 ? ($value / $qty) : $unitCost, 4),
                    'value' => $value,
                    'batch_qty' => $batchMeta['qty'],
                    'quarantine_qty' => $batchMeta['quarantine_qty'],
                    'expired_qty' => $batchMeta['expired_qty'],
                    'valuation_source' => $valuationSource,
                    'batch_mismatch' => $batchMismatch && ($qty > 0 || $batchMeta['qty'] > 0),
                ];

                $rowTotalQty += $qty;
                $rowTotalAvailable += $availQty;
                $rowTotalReserved += $resQty;
                $rowTotalValue += $value;

                $warehouseTotals[$whId]['qty'] += $qty;
                $warehouseTotals[$whId]['available_qty'] += $availQty;
                $warehouseTotals[$whId]['reserved_qty'] += $resQty;
                $warehouseTotals[$whId]['value'] += $value;
            }

            if ($product->trashed() && $rowTotalQty === 0) {
                continue;
            }

            if ($onlyInStock && $rowTotalQty <= 0) {
                continue;
            }

            $rowTotalValue = round($rowTotalValue, 2);

            $rows[] = [
                'product_id' => $pid,
                'sku' => $product->sku,
                'name_en' => $product->name_en,
                'name_ar' => $product->name_ar ?: $product->name_en,
                'category_en' => $product->category?->name_en ?? 'Uncategorized',
                'category_ar' => $product->category?->name_ar ?? 'غير مصنف',
                'is_trashed' => $product->trashed(),
                'warehouses' => $rowWarehouses,
                'total_qty' => $rowTotalQty,
                'total_available_qty' => $rowTotalAvailable,
                'total_reserved_qty' => $rowTotalReserved,
                'total_value' => $rowTotalValue,
                'avg_unit_cost' => $rowTotalQty > 0 ? round($rowTotalValue / $rowTotalQty, 2) : round((float) ($product->cost_price ?? 0), 2),
                'batch_delta' => $rowBatchDelta,
            ];

            $grandQty += $rowTotalQty;
            $grandAvailableQty += $rowTotalAvailable;
            $grandReservedQty += $rowTotalReserved;
            $grandValue += $rowTotalValue;
        }

        foreach ($warehouseTotals as &$whTotal) {
            $whTotal['value'] = round($whTotal['value'], 2);
        }
        unset($whTotal);

        return [
            'generated_at' => now()->toDateTimeString(),
            'warehouses' => $warehouses->map(fn (Location $loc) => [
                'id' => $loc->id,
                'code' => $loc->code,
                'name_en' => $loc->name_en,
                'name_ar' => $loc->name_ar ?: $loc->name_en,
                'type' => $loc->type,
                'is_active' => (bool) $loc->is_active,
            ])->values()->all(),
            'rows' => $rows,
            'totals' => [
                'warehouses' => $warehouseTotals,
                'total_qty' => $grandQty,
                'total_available_qty' => $grandAvailableQty,
                'total_reserved_qty' => $grandReservedQty,
                'total_value' => round($grandValue, 2),
            ],
            'audit' => [
                'warehouse_count' => $warehouses->count(),
                'product_count' => count($rows),
                'batch_anomaly_count' => $batchAnomalyCount,
                'is_fully_reconciled' => $batchAnomalyCount === 0,
            ],
        ];
    }

    /**
     * Include all active warehouses plus any inactive warehouse holding stock > 0
     * so Balance Sheet inventory can never be under-reported.
     *
     * @param  array<int, string>  $selectedLocationIds
     * @return Collection<int, Location>
     */
    private function resolveWarehouses(array $selectedLocationIds): Collection
    {
        $stockedInactiveIds = InventoryItem::query()
            ->where('current_stock', '>', 0)
            ->distinct()
            ->pluck('location_id')
            ->all();

        $query = Location::query()
            ->where(function ($q) use ($stockedInactiveIds) {
                $q->where('is_active', true);
                if (! empty($stockedInactiveIds)) {
                    $q->orWhereIn('id', $stockedInactiveIds);
                }
            })
            ->orderByRaw("CASE id WHEN 'online' THEN 1 WHEN 'central_wh' THEN 2 WHEN 'offline' THEN 3 ELSE 4 END")
            ->orderBy('name_en');

        if (! empty($selectedLocationIds)) {
            $query->whereIn('id', $selectedLocationIds);
        }

        return $query->get();
    }

    /**
     * @return Collection<int, Product>
     */
    private function loadProducts(mixed $categoryId, string $search): Collection
    {
        $query = Product::withTrashed()->with('category')->orderBy('id');

        if (! empty($categoryId) && $categoryId !== 'all') {
            $query->where('category_id', (int) $categoryId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name_en', 'like', "%{$search}%")
                    ->orWhere('name_ar', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        return $query->get();
    }

    /**
     * @param  array<int, int>  $productIds
     * @param  array<int, string>  $warehouseIds
     * @return array<int, array<string, InventoryItem>>
     */
    private function loadInventoryItemsMap(array $productIds, array $warehouseIds): array
    {
        $items = InventoryItem::query()
            ->whereIn('product_id', $productIds)
            ->whereIn('location_id', $warehouseIds)
            ->get();

        $map = [];
        foreach ($items as $item) {
            $map[(int) $item->product_id][(string) $item->location_id] = $item;
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $productIds
     * @param  array<int, string>  $warehouseIds
     * @return array<int, array<string, array{qty: int, quarantine_qty: int, expired_qty: int, value: float}>>
     */
    private function loadProductBatchesMap(array $productIds, array $warehouseIds): array
    {
        $batches = ProductBatch::query()
            ->whereIn('product_id', $productIds)
            ->whereIn('location_id', $warehouseIds)
            ->where('current_qty', '>', 0)
            ->get(['product_id', 'location_id', 'current_qty', 'quarantine_qty', 'unit_cost', 'status', 'expiry_date']);

        $today = now()->toDateString();
        $map = [];

        foreach ($batches as $batch) {
            $pid = (int) $batch->product_id;
            $loc = (string) $batch->location_id;

            if (! isset($map[$pid][$loc])) {
                $map[$pid][$loc] = ['qty' => 0, 'quarantine_qty' => 0, 'expired_qty' => 0, 'value' => 0.0];
            }

            $qty = (int) $batch->current_qty;
            $cost = (float) ($batch->unit_cost ?? 0);

            $map[$pid][$loc]['qty'] += $qty;
            $map[$pid][$loc]['quarantine_qty'] += (int) $batch->quarantine_qty;
            $map[$pid][$loc]['value'] += ($qty * $cost);

            $exp = $batch->expiry_date ? $batch->expiry_date->toDateString() : null;
            if ($batch->status === 'expired' || ($exp !== null && $exp <= $today)) {
                $map[$pid][$loc]['expired_qty'] += $qty;
            }
        }

        return $map;
    }

    /**
     * @param  Collection<int, Location>  $warehouses
     * @return array<string, mixed>
     */
    private function emptyResult(Collection $warehouses): array
    {
        $whTotals = [];
        foreach ($warehouses as $w) {
            $whTotals[$w->id] = ['qty' => 0, 'available_qty' => 0, 'reserved_qty' => 0, 'value' => 0.0];
        }

        return [
            'generated_at' => now()->toDateTimeString(),
            'warehouses' => $warehouses->map(fn (Location $loc) => [
                'id' => $loc->id,
                'code' => $loc->code,
                'name_en' => $loc->name_en,
                'name_ar' => $loc->name_ar ?: $loc->name_en,
                'type' => $loc->type,
                'is_active' => (bool) $loc->is_active,
            ])->values()->all(),
            'rows' => [],
            'totals' => [
                'warehouses' => $whTotals,
                'total_qty' => 0,
                'total_available_qty' => 0,
                'total_reserved_qty' => 0,
                'total_value' => 0.0,
            ],
            'audit' => [
                'warehouse_count' => $warehouses->count(),
                'product_count' => 0,
                'batch_anomaly_count' => 0,
                'is_fully_reconciled' => true,
            ],
        ];
    }
}
