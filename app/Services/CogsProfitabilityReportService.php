<?php

namespace App\Services;

use App\Enums\WorkOrderStatus;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Generates the COGS & Product Profitability accounting report.
 *
 * Periodic COGS Formula:
 *   COGS = Inventory Opening Balance Value + Manufactured Value - Inventory Closing Balance Value
 */
class CogsProfitabilityReportService
{
    private const TRANSFER_MOVEMENT_TYPES = [
        'stock transfer',
        'transfer',
    ];

    private const NON_WO_INFLOW_TYPES = [
        'stock in',
        'in',
        'received',
        'cancelled order',
        'return',
        'purchase receipt',
    ];

    private const ADJUSTMENT_OUTFLOW_TYPES = [
        'damaged',
        'expired',
        'issue',
        'stock out',
        'out',
        'scrap',
    ];

    private const SALES_MOVEMENT_TYPES = [
        'sales issue',
        'online order',
        'sale',
        'pos sale',
    ];

    /**
     * Build the full COGS & Product Profitability report dataset.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function generate(Carbon $from, Carbon $to, array $filters = []): array
    {
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }

        $fromStart = $from->copy()->startOfDay();
        $toEnd = $to->copy()->endOfDay();
        $openingCutoff = $fromStart->copy()->subDay()->endOfDay();

        $categoryId = $filters['category_id'] ?? 'all';
        $channel = $filters['channel'] ?? 'all';
        $search = trim((string) ($filters['search'] ?? ''));
        $onlyActive = (bool) ($filters['only_active'] ?? false);

        // 1. Load catalog products (include soft-deleted products so historical periods stay balanced)
        $products = $this->loadProducts($categoryId, $search);
        $productIds = $products->pluck('id')->all();

        if (empty($productIds)) {
            return $this->emptyResult($fromStart, $toEnd, $filters);
        }

        // 2. Aggregate Sales & Units Sold (Net Sales Excl. VAT + Proportional Order Discount)
        $salesByProduct = $this->aggregateSales($productIds, $fromStart, $toEnd, $channel);

        // 3. Aggregate Manufactured Value from completed Work Orders
        $manufacturedByProduct = $this->aggregateManufacturing($productIds, $fromStart, $toEnd);

        // 4. Current inventory balances, batch layers & historical movements for Opening/Closing valuation
        $currentStockData = $this->loadCurrentInventoryAndCosts($productIds);
        $movements = $this->loadMovementsSinceCutoff($productIds, $openingCutoff->toDateString());
        $historicalCosts = $this->loadHistoricalCostLookup($productIds, $openingCutoff, $toEnd);
        $reconciliationByProduct = $this->aggregatePeriodReconciliation($productIds, $fromStart->toDateString(), $toEnd->toDateString(), $currentStockData);

        // 5. Compute per-product rows
        $rawRows = [];
        $todayEnd = now()->endOfDay();
        $closingIsCurrent = $toEnd->gte($todayEnd->copy()->startOfDay());

        foreach ($products as $product) {
            $pid = (int) $product->id;
            $salesData = $salesByProduct[$pid] ?? ['units_sold' => 0, 'sales' => 0.0, 'perpetual_cogs' => 0.0];
            $mfgData = $manufacturedByProduct[$pid] ?? ['manufactured_value' => 0.0, 'manufactured_qty' => 0];
            $stockMeta = $currentStockData[$pid] ?? ['qty' => 0, 'value' => 0.0, 'unit_cost' => (float) ($product->cost_price ?? 0), 'batch_qty' => 0, 'batch_value' => 0.0];
            $recon = $reconciliationByProduct[$pid] ?? ['non_wo_inflow_qty' => 0, 'non_wo_inflow_val' => 0.0, 'adj_outflow_qty' => 0, 'adj_outflow_val' => 0.0];

            $unitsSold = (int) $salesData['units_sold'];
            $sales = round((float) $salesData['sales'], 2);
            $manufacturedValue = round((float) $mfgData['manufactured_value'], 2);

            $opening = $this->evaluateInventoryAtDate(
                $pid,
                $openingCutoff,
                $stockMeta,
                $movements[$pid] ?? collect(),
                $historicalCosts['opening'][$pid] ?? $stockMeta['unit_cost'],
                false
            );

            $closing = $this->evaluateInventoryAtDate(
                $pid,
                $toEnd,
                $stockMeta,
                $movements[$pid] ?? collect(),
                $historicalCosts['closing'][$pid] ?? $stockMeta['unit_cost'],
                $closingIsCurrent
            );

            $openingValue = round($opening['value'], 2);
            $closingValue = round($closing['value'], 2);

            // Corrected Periodic COGS Formula: Opening + Manufactured - Closing
            $cogs = round($openingValue + $manufacturedValue - $closingValue, 2);
            $unitCogs = $unitsSold > 0 ? round($cogs / $unitsSold, 2) : 0.0;
            $grossProfit = round($sales - $cogs, 2);
            $grossMarginPct = $sales > 0 ? round(($grossProfit / $sales) * 100, 2) : 0.0;

            $hasActivity = $unitsSold !== 0
                || $sales != 0.0
                || $openingValue != 0.0
                || $manufacturedValue != 0.0
                || $closingValue != 0.0;

            // Hide soft-deleted products that had zero activity during the selected period
            if ($product->trashed() && ! $hasActivity) {
                continue;
            }

            if ($onlyActive && ! $hasActivity) {
                continue;
            }

            $perpetualCogs = round((float) $salesData['perpetual_cogs'], 2);
            $cogsVariance = round($cogs - $perpetualCogs, 2);

            $rawRows[] = [
                'product_id' => $pid,
                'sku' => $product->sku,
                'name_en' => $product->name_en,
                'name_ar' => $product->name_ar ?: $product->name_en,
                'category_en' => $product->category?->name_en ?? 'Uncategorized',
                'category_ar' => $product->category?->name_ar ?? 'غير مصنف',
                'is_trashed' => $product->trashed(),
                'units_sold' => $unitsSold,
                'sales' => $sales,
                'opening_qty' => $opening['qty'],
                'opening_value' => $openingValue,
                'manufactured_qty' => (int) $mfgData['manufactured_qty'],
                'manufactured_value' => $manufacturedValue,
                'closing_qty' => $closing['qty'],
                'closing_value' => $closingValue,
                'cogs' => $cogs,
                'cogs_cont_pct' => 0.0, // Filled after Total COGS is summed
                'unit_cogs' => $unitCogs,
                'gross_profit' => $grossProfit,
                'gross_margin_pct' => $grossMarginPct,
                'perpetual_cogs' => $perpetualCogs,
                'cogs_variance' => $cogsVariance,
                'non_wo_inflow_qty' => $recon['non_wo_inflow_qty'],
                'non_wo_inflow_val' => round($recon['non_wo_inflow_val'], 2),
                'adj_outflow_qty' => $recon['adj_outflow_qty'],
                'adj_outflow_val' => round($recon['adj_outflow_val'], 2),
            ];
        }

        // 6. Compute totals & COGS Contribution %
        $totals = $this->calculateTotals($rawRows);
        $totalCogs = $totals['cogs'];

        foreach ($rawRows as &$row) {
            $row['cogs_cont_pct'] = abs($totalCogs) > 0.0001
                ? round(($row['cogs'] / $totalCogs) * 100, 2)
                : 0.0;
        }
        unset($row);

        // Sort highest Sales / activity first, preserving product order cleanly
        usort($rawRows, static function (array $a, array $b): int {
            return ($b['sales'] <=> $a['sales']) ?: ($b['cogs'] <=> $a['cogs']) ?: strcmp($a['name_en'], $b['name_en']);
        });

        return [
            'period' => [
                'from' => $fromStart->toDateString(),
                'to' => $toEnd->toDateString(),
                'opening_date' => $openingCutoff->toDateString(),
                'closing_date' => $toEnd->toDateString(),
                'days' => (int) $fromStart->diffInDays($toEnd) + 1,
            ],
            'rows' => $rawRows,
            'totals' => $totals,
            'reconciliation' => $this->buildReconciliationSummary($rawRows, $totals),
        ];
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
     * Aggregate Net Sales (excluding VAT, shipping, and cancelled/returned orders)
     * with proportional allocation of any order-level additional discount.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, array{units_sold: int, sales: float, perpetual_cogs: float}>
     */
    private function aggregateSales(array $productIds, Carbon $from, Carbon $to, string $channel): array
    {
        $orderQuery = Order::with(['items.productBatch:id,unit_cost', 'items.product' => fn ($q) => $q->withTrashed()->select('id', 'cost_price')])
            ->whereRaw("LOWER(COALESCE(status, 'pending')) NOT IN ('cancelled', 'returned')")
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString());

        if (! empty($channel) && $channel !== 'all') {
            $orderQuery->where('channel', $channel);
        }

        $orders = $orderQuery->get();
        $productLookup = array_flip($productIds);
        $aggregated = [];

        foreach ($orders as $order) {
            $itemsTotalSum = (float) $order->items->sum(function ($item) {
                $lineTotal = (float) $item->total;
                if ($lineTotal <= 0 && (int) $item->quantity > 0) {
                    $lineTotal = max(0.0, ((float) $item->unit_price * (int) $item->quantity) - (float) ($item->discount ?? 0));
                }

                return $lineTotal;
            });

            $orderDiscount = max(0.0, (float) ($order->discount ?? 0));
            $orderNetFactor = $itemsTotalSum > 0
                ? max(0.0, ($itemsTotalSum - $orderDiscount) / $itemsTotalSum)
                : 1.0;

            foreach ($order->items as $item) {
                $pid = (int) ($item->product_id ?? 0);
                if (! isset($productLookup[$pid])) {
                    continue;
                }

                $qty = (int) $item->quantity;
                $lineTotal = (float) $item->total;
                if ($lineTotal <= 0 && $qty > 0) {
                    $lineTotal = max(0.0, ((float) $item->unit_price * $qty) - (float) ($item->discount ?? 0));
                }

                $netLineSales = $lineTotal * $orderNetFactor;
                $batchUnitCost = (float) ($item->productBatch?->unit_cost ?? $item->product?->cost_price ?? 0);

                if (! isset($aggregated[$pid])) {
                    $aggregated[$pid] = ['units_sold' => 0, 'sales' => 0.0, 'perpetual_cogs' => 0.0];
                }

                $aggregated[$pid]['units_sold'] += $qty;
                $aggregated[$pid]['sales'] += $netLineSales;
                $aggregated[$pid]['perpetual_cogs'] += ($qty * $batchUnitCost);
            }
        }

        return $aggregated;
    }

    /**
     * Aggregate completed manufacturing Work Order cost during the selected period.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, array{manufactured_value: float, manufactured_qty: int}>
     */
    private function aggregateManufacturing(array $productIds, Carbon $from, Carbon $to): array
    {
        $workOrders = WorkOrder::query()
            ->whereIn('product_id', $productIds)
            ->where('status', WorkOrderStatus::Completed->value)
            ->whereRaw('COALESCE(completed_at, updated_at) BETWEEN ? AND ?', [
                $from->toDateTimeString(),
                $to->toDateTimeString(),
            ])
            ->get(['product_id', 'produced_qty', 'total_material_cost', 'total_landed_cost', 'unit_cost']);

        $result = [];
        foreach ($workOrders as $wo) {
            $pid = (int) $wo->product_id;
            $val = (float) $wo->total_material_cost + (float) $wo->total_landed_cost;
            if ($val <= 0 && (int) $wo->produced_qty > 0 && (float) $wo->unit_cost > 0) {
                $val = (float) $wo->produced_qty * (float) $wo->unit_cost;
            }

            if (! isset($result[$pid])) {
                $result[$pid] = ['manufactured_value' => 0.0, 'manufactured_qty' => 0];
            }

            $result[$pid]['manufactured_value'] += $val;
            $result[$pid]['manufactured_qty'] += (int) $wo->produced_qty;
        }

        return $result;
    }

    /**
     * Load live stock quantities, item valuation, and active ProductBatch cost layers.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, array{qty: int, value: float, unit_cost: float, batch_qty: int, batch_value: float}>
     */
    private function loadCurrentInventoryAndCosts(array $productIds): array
    {
        $items = InventoryItem::query()
            ->whereIn('product_id', $productIds)
            ->get(['product_id', 'current_stock', 'unit_cost']);

        $batches = ProductBatch::query()
            ->whereIn('product_id', $productIds)
            ->where('current_qty', '>', 0)
            ->get(['product_id', 'current_qty', 'unit_cost']);

        $products = Product::withTrashed()
            ->whereIn('id', $productIds)
            ->pluck('cost_price', 'id');

        $data = [];
        foreach ($productIds as $pid) {
            $fallbackCost = (float) ($products[$pid] ?? 0);
            $data[$pid] = [
                'qty' => 0,
                'value' => 0.0,
                'unit_cost' => $fallbackCost,
                'batch_qty' => 0,
                'batch_value' => 0.0,
            ];
        }

        foreach ($items as $item) {
            $pid = (int) $item->product_id;
            $qty = (int) $item->current_stock;
            $cost = $item->unit_cost !== null ? (float) $item->unit_cost : $data[$pid]['unit_cost'];
            $data[$pid]['qty'] += $qty;
            $data[$pid]['value'] += ($qty * $cost);
            if ($data[$pid]['unit_cost'] <= 0 && $cost > 0) {
                $data[$pid]['unit_cost'] = $cost;
            }
        }

        foreach ($batches as $batch) {
            $pid = (int) $batch->product_id;
            $qty = (int) $batch->current_qty;
            $cost = $batch->unit_cost !== null ? (float) $batch->unit_cost : $data[$pid]['unit_cost'];
            $data[$pid]['batch_qty'] += $qty;
            $data[$pid]['batch_value'] += ($qty * $cost);
        }

        foreach ($data as $pid => &$meta) {
            if ($meta['qty'] > 0 && $meta['value'] > 0) {
                $meta['unit_cost'] = $meta['value'] / $meta['qty'];
            }
        }
        unset($meta);

        return $data;
    }

    /**
     * Load inventory movements strictly after the opening cutoff date for fast in-memory rollback.
     *
     * @param  array<int, int>  $productIds
     * @return Collection<int, Collection<int, InventoryMovement>>
     */
    private function loadMovementsSinceCutoff(array $productIds, string $openingCutoffDate): Collection
    {
        return InventoryMovement::query()
            ->whereIn('product_id', $productIds)
            ->whereDate('date', '>', $openingCutoffDate)
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'product_id', 'movement_type', 'quantity', 'previous_qty', 'new_qty', 'unit_cost', 'total_value', 'date'])
            ->groupBy('product_id');
    }

    /**
     * Resolve point-in-time unit costs on or before the opening and closing dates.
     *
     * @param  array<int, int>  $productIds
     * @return array{opening: array<int, float>, closing: array<int, float>}
     */
    private function loadHistoricalCostLookup(array $productIds, Carbon $openingCutoff, Carbon $toEnd): array
    {
        return [
            'opening' => $this->resolveUnitCostsAsOf($productIds, $openingCutoff),
            'closing' => $this->resolveUnitCostsAsOf($productIds, $toEnd),
        ];
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, float>
     */
    private function resolveUnitCostsAsOf(array $productIds, Carbon $asOf): array
    {
        $asOfDate = $asOf->toDateString();
        $asOfDateTime = $asOf->toDateTimeString();
        $costs = [];

        // 1. Prefer explicit cost recorded on InventoryMovement <= asOf
        $movCosts = InventoryMovement::query()
            ->whereIn('product_id', $productIds)
            ->whereDate('date', '<=', $asOfDate)
            ->whereNotNull('unit_cost')
            ->where('unit_cost', '>', 0)
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get(['product_id', 'unit_cost'])
            ->unique('product_id');

        foreach ($movCosts as $mc) {
            $costs[(int) $mc->product_id] = (float) $mc->unit_cost;
        }

        // 2. Fallback to latest completed WorkOrder <= asOf
        $woCosts = WorkOrder::query()
            ->whereIn('product_id', $productIds)
            ->where('status', WorkOrderStatus::Completed->value)
            ->whereRaw('COALESCE(completed_at, updated_at) <= ?', [$asOfDateTime])
            ->where('unit_cost', '>', 0)
            ->orderByRaw('COALESCE(completed_at, updated_at) DESC')
            ->orderBy('id', 'desc')
            ->get(['product_id', 'unit_cost'])
            ->unique('product_id');

        foreach ($woCosts as $wc) {
            $pid = (int) $wc->product_id;
            if (! isset($costs[$pid])) {
                $costs[$pid] = (float) $wc->unit_cost;
            }
        }

        // 3. Fallback to latest ProductBatch created/manufactured <= asOf
        $batchCosts = ProductBatch::query()
            ->whereIn('product_id', $productIds)
            ->whereRaw('COALESCE(manufacture_date, DATE(created_at)) <= ?', [$asOfDate])
            ->where('unit_cost', '>', 0)
            ->orderByRaw('COALESCE(manufacture_date, DATE(created_at)) DESC')
            ->orderBy('id', 'desc')
            ->get(['product_id', 'unit_cost'])
            ->unique('product_id');

        foreach ($batchCosts as $bc) {
            $pid = (int) $bc->product_id;
            if (! isset($costs[$pid])) {
                $costs[$pid] = (float) $bc->unit_cost;
            }
        }

        return $costs;
    }

    /**
     * Evaluate inventory quantity and value as of the end of $asOf by rolling back movements after $asOf.
     *
     * @param  array{qty: int, value: float, unit_cost: float, batch_qty: int, batch_value: float}  $stockMeta
     * @param  Collection<int, InventoryMovement>  $productMovements
     * @return array{qty: int, value: float}
     */
    private function evaluateInventoryAtDate(
        int $productId,
        Carbon $asOf,
        array $stockMeta,
        Collection $productMovements,
        float $asOfUnitCost,
        bool $useCurrentLayers
    ): array {
        if ($useCurrentLayers) {
            $qty = (int) $stockMeta['qty'];
            // Prefer exact batch cost layers when batches match current live inventory
            if ($stockMeta['batch_qty'] === $qty && $stockMeta['batch_value'] > 0) {
                return ['qty' => $qty, 'value' => (float) $stockMeta['batch_value']];
            }

            return ['qty' => $qty, 'value' => (float) $stockMeta['value']];
        }

        $asOfDate = $asOf->toDateString();
        $deltaAfter = 0;

        foreach ($productMovements as $movement) {
            $movDate = $movement->date instanceof Carbon
                ? $movement->date->toDateString()
                : substr((string) $movement->date, 0, 10);

            if ($movDate <= $asOfDate) {
                continue;
            }

            if ($this->isTransferMovement((string) $movement->movement_type)) {
                continue;
            }

            $deltaAfter += $this->extractSignedDelta($movement);
        }

        $qtyAtDate = max(0, (int) $stockMeta['qty'] - $deltaAfter);
        $unitCost = $asOfUnitCost > 0 ? $asOfUnitCost : (float) $stockMeta['unit_cost'];

        return [
            'qty' => $qtyAtDate,
            'value' => $qtyAtDate * $unitCost,
        ];
    }

    /**
     * Track non-manufacturing inflows & non-sale write-offs inside the period for full accounting reconciliation.
     *
     * @param  array<int, int>  $productIds
     * @param  array<int, array{qty: int, value: float, unit_cost: float, batch_qty: int, batch_value: float}>  $stockData
     * @return array<int, array{non_wo_inflow_qty: int, non_wo_inflow_val: float, adj_outflow_qty: int, adj_outflow_val: float}>
     */
    private function aggregatePeriodReconciliation(array $productIds, string $fromDate, string $toDate, array $stockData): array
    {
        $movements = InventoryMovement::query()
            ->whereIn('product_id', $productIds)
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->get(['product_id', 'movement_type', 'quantity', 'previous_qty', 'new_qty', 'unit_cost', 'total_value']);

        $recon = [];

        foreach ($movements as $m) {
            $pid = (int) $m->product_id;
            $typeNorm = strtolower(trim((string) $m->movement_type));

            if ($this->isTransferMovement($typeNorm) || $typeNorm === 'production_receipt') {
                continue;
            }

            if (in_array($typeNorm, self::SALES_MOVEMENT_TYPES, true)) {
                continue;
            }

            $delta = $this->extractSignedDelta($m);
            if ($delta === 0) {
                continue;
            }

            $fallbackCost = (float) ($stockData[$pid]['unit_cost'] ?? 0);
            $unitCost = $m->unit_cost !== null ? (float) $m->unit_cost : $fallbackCost;
            $absValue = $m->total_value !== null ? abs((float) $m->total_value) : abs($delta) * $unitCost;

            if (! isset($recon[$pid])) {
                $recon[$pid] = [
                    'non_wo_inflow_qty' => 0,
                    'non_wo_inflow_val' => 0.0,
                    'adj_outflow_qty' => 0,
                    'adj_outflow_val' => 0.0,
                ];
            }

            if ($delta > 0 || in_array($typeNorm, self::NON_WO_INFLOW_TYPES, true)) {
                if ($delta > 0) {
                    $recon[$pid]['non_wo_inflow_qty'] += $delta;
                    $recon[$pid]['non_wo_inflow_val'] += $absValue;
                }
            }

            if ($delta < 0 || in_array($typeNorm, self::ADJUSTMENT_OUTFLOW_TYPES, true)) {
                if ($delta < 0) {
                    $recon[$pid]['adj_outflow_qty'] += abs($delta);
                    $recon[$pid]['adj_outflow_val'] += $absValue;
                }
            }
        }

        return $recon;
    }

    private function isTransferMovement(string $movementType): bool
    {
        return in_array(strtolower(trim($movementType)), self::TRANSFER_MOVEMENT_TYPES, true);
    }

    private function extractSignedDelta(InventoryMovement $movement): int
    {
        if ($movement->previous_qty !== null && $movement->new_qty !== null) {
            return (int) $movement->new_qty - (int) $movement->previous_qty;
        }

        return (int) $movement->quantity;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function calculateTotals(array $rows): array
    {
        $unitsSold = 0;
        $sales = 0.0;
        $openingValue = 0.0;
        $manufacturedValue = 0.0;
        $closingValue = 0.0;
        $perpetualCogs = 0.0;
        $nonWoInflowQty = 0;
        $nonWoInflowVal = 0.0;
        $adjOutflowQty = 0;
        $adjOutflowVal = 0.0;

        foreach ($rows as $row) {
            $unitsSold += (int) $row['units_sold'];
            $sales += (float) $row['sales'];
            $openingValue += (float) $row['opening_value'];
            $manufacturedValue += (float) $row['manufactured_value'];
            $closingValue += (float) $row['closing_value'];
            $perpetualCogs += (float) $row['perpetual_cogs'];
            $nonWoInflowQty += (int) $row['non_wo_inflow_qty'];
            $nonWoInflowVal += (float) $row['non_wo_inflow_val'];
            $adjOutflowQty += (int) $row['adj_outflow_qty'];
            $adjOutflowVal += (float) $row['adj_outflow_val'];
        }

        $sales = round($sales, 2);
        $openingValue = round($openingValue, 2);
        $manufacturedValue = round($manufacturedValue, 2);
        $closingValue = round($closingValue, 2);
        $cogs = round($openingValue + $manufacturedValue - $closingValue, 2);
        $perpetualCogs = round($perpetualCogs, 2);

        // Weighted Average Unit COGS in the Total row (never sum individual Unit COGS)
        $unitCogs = $unitsSold > 0 ? round($cogs / $unitsSold, 2) : 0.0;
        $grossProfit = round($sales - $cogs, 2);
        $grossMarginPct = $sales > 0 ? round(($grossProfit / $sales) * 100, 2) : 0.0;

        return [
            'units_sold' => $unitsSold,
            'sales' => $sales,
            'opening_value' => $openingValue,
            'manufactured_value' => $manufacturedValue,
            'closing_value' => $closingValue,
            'cogs' => $cogs,
            'cogs_cont_pct' => abs($cogs) > 0.0001 ? 100.0 : 0.0,
            'unit_cogs' => $unitCogs,
            'gross_profit' => $grossProfit,
            'gross_margin_pct' => $grossMarginPct,
            'perpetual_cogs' => $perpetualCogs,
            'cogs_variance' => round($cogs - $perpetualCogs, 2),
            'non_wo_inflow_qty' => $nonWoInflowQty,
            'non_wo_inflow_val' => round($nonWoInflowVal, 2),
            'adj_outflow_qty' => $adjOutflowQty,
            'adj_outflow_val' => round($adjOutflowVal, 2),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $totals
     * @return array<string, mixed>
     */
    private function buildReconciliationSummary(array $rows, array $totals): array
    {
        $hasNonWoInflows = $totals['non_wo_inflow_qty'] > 0;
        $hasAdjOutflows = $totals['adj_outflow_qty'] > 0;
        $variance = (float) $totals['cogs_variance'];

        return [
            'has_non_wo_inflows' => $hasNonWoInflows,
            'non_wo_inflow_qty' => $totals['non_wo_inflow_qty'],
            'non_wo_inflow_val' => $totals['non_wo_inflow_val'],
            'has_adj_outflows' => $hasAdjOutflows,
            'adj_outflow_qty' => $totals['adj_outflow_qty'],
            'adj_outflow_val' => $totals['adj_outflow_val'],
            'perpetual_cogs' => $totals['perpetual_cogs'],
            'periodic_cogs' => $totals['cogs'],
            'variance' => $variance,
            'has_material_variance' => abs($variance) >= 1.0,
            'flagged_products_count' => collect($rows)->filter(fn ($r) => $r['non_wo_inflow_qty'] > 0 || $r['adj_outflow_qty'] > 0)->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function emptyResult(Carbon $from, Carbon $to, array $filters): array
    {
        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'opening_date' => $from->copy()->subDay()->toDateString(),
                'closing_date' => $to->toDateString(),
                'days' => (int) $from->diffInDays($to) + 1,
            ],
            'rows' => [],
            'totals' => $this->calculateTotals([]),
            'reconciliation' => $this->buildReconciliationSummary([], $this->calculateTotals([])),
        ];
    }
}
