<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Setting;
use App\Services\CurrencyService;
use App\Services\DiscountCalculationService;
use App\Services\FifoAllocationEngine;
use App\Services\TaxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuotationController extends Controller
{
    /**
     * Display listing of commercial quotations.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = $request->query('search');

        $query = Quotation::with(['customer', 'creator'])->latest('id');

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        $quotations = $query->paginate(15)->withQueryString();

        // Quotations KPIs
        $allQuotes = Quotation::all();
        $totalQuotes = $allQuotes->count();
        $pipelineValue = (float) $allQuotes->whereIn('status', ['Draft', 'Sent', 'Approved'])->sum('total');
        $approvedCount = $allQuotes->where('status', 'Approved')->count();
        $convertedCount = $allQuotes->where('status', 'Converted')->count();
        $conversionRate = $totalQuotes > 0 ? round(($convertedCount / $totalQuotes) * 100, 1) : 0;

        return view('admin.sales.quotations.index', [
            'quotations' => $quotations,
            'totalQuotes' => $totalQuotes,
            'pipelineValue' => $pipelineValue,
            'approvedCount' => $approvedCount,
            'convertedCount' => $convertedCount,
            'conversionRate' => $conversionRate,
            'selectedStatus' => $status,
            'search' => $search,
            'currentPage' => $quotations->currentPage(),
            'totalPages' => $quotations->lastPage(),
        ]);
    }

    /**
     * Show form to create a new quotation.
     */
    public function create(): View
    {
        $customers = Customer::orderBy('name')->get();
        $products = Product::active()->orderBy('name_en')->get();
        $nextQuoteNumber = Quotation::generateNumber();

        return view('admin.sales.quotations.create', [
            'customers' => $customers,
            'products' => $products,
            'nextQuoteNumber' => $nextQuoteNumber,
            'taxRate' => TaxService::getTaxRate(),
            'configuredTaxRate' => (float) Setting::get('tax_percentage', 15.0),
            'taxEnabledDefault' => TaxService::isTaxEnabled(),
            'currencyCode' => CurrencyService::code(),
        ]);
    }

    /**
     * Validate create/update quotation payload.
     *
     * @return array<string, mixed>
     */
    protected function validateQuotationRequest(Request $request): array
    {
        return $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_email' => 'nullable|email|max:255',
            'customer_phone' => 'nullable|string|max:50',
            'company_name' => 'nullable|string|max:255',
            'date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:date',
            'extra_discount_type' => 'nullable|string|in:fixed,percentage',
            'extra_discount_value' => 'nullable|numeric|min:0',
            'extra_discount' => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:500',
            'vat_enabled' => 'nullable|boolean',
            'vat_mode' => 'nullable|string|in:after_discount,before_discount,on_total',
            'vat_rate' => 'nullable|numeric|min:0|max:100',
            'terms_conditions' => 'nullable|string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.quotation_item_id' => 'nullable|integer',
            'items.*.use_current_price' => 'nullable|boolean',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.item_type' => 'nullable|string|in:product,service',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.disc_1' => 'nullable|numeric|min:0|max:100',
            'items.*.disc_2' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_type' => 'nullable|string|in:fixed,percentage',
            'items.*.discount' => 'nullable|numeric|min:0',
        ]);
    }

    /**
     * Compute quotation totals, line items, extra quotation discount, and VAT.
     *
     * @param array<string, mixed> $validated
     * @return array{attributes: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    protected function buildQuotationData(array $validated, ?Quotation $existingQuotation = null): array
    {
        $subtotal = 0.0;
        $lineDiscountTotal = 0.0;
        $itemsData = [];

        $existingItemsById = $existingQuotation
            ? $existingQuotation->items->keyBy('id')
            : collect();

        $vatEnabled = array_key_exists('vat_enabled', $validated) && $validated['vat_enabled'] !== null
            ? (bool) $validated['vat_enabled']
            : TaxService::isTaxEnabled();

        $vatMode = in_array($validated['vat_mode'] ?? '', [
            Quotation::VAT_MODE_AFTER_DISCOUNT,
            Quotation::VAT_MODE_BEFORE_DISCOUNT,
            Quotation::VAT_MODE_ON_TOTAL,
        ], true)
            ? $validated['vat_mode']
            : Quotation::VAT_MODE_AFTER_DISCOUNT;

        $vatRate = $vatEnabled
            ? (array_key_exists('vat_rate', $validated) && $validated['vat_rate'] !== null
                ? round(min(100.0, max(0.0, (float) $validated['vat_rate'])), 2)
                : TaxService::getTaxRate())
            : 0.0;

        $discountCalc = DiscountCalculationService::getInstance();

        foreach ($validated['items'] as $raw) {
            $qty = (int) $raw['quantity'];
            $product = !empty($raw['product_id']) ? Product::find($raw['product_id']) : null;

            // Enforce locked official catalog price for product items; preserve snapshot on edit unless explicitly refreshed
            if ($product !== null) {
                $existingRow = !empty($raw['quotation_item_id'])
                    ? $existingItemsById->get((int) $raw['quotation_item_id'])
                    : null;
                $forceCurrent = !empty($raw['use_current_price']);

                if ($existingRow && (int) $existingRow->product_id === (int) $product->id && !$forceCurrent) {
                    $price = round((float) $existingRow->unit_price, 2);
                } else {
                    $price = round((float) $product->price, 2);
                }
            } else {
                $price = round(max(0.0, (float) ($raw['unit_price'] ?? 0)), 2);
            }

            $lineGross = round($qty * $price, 2);

            $disc1Input = (float) ($raw['disc_1'] ?? 0);
            $disc2Input = min(100.0, max(0.0, (float) ($raw['disc_2'] ?? 0)));
            $itemDiscType = ($raw['discount_type'] ?? 'fixed') === 'percentage' ? 'percentage' : 'fixed';
            $rawDiscInput = max(0.0, (float) ($raw['discount'] ?? 0));

            if ($disc1Input > 0) {
                $line = $discountCalc->calculateLine($qty, $price, $disc1Input, $disc2Input, 0.0);
                $itemDiscType = 'percentage';
                $itemDiscVal = $line['disc_1'];
            } elseif ($itemDiscType === 'percentage') {
                $pct = min(100.0, $rawDiscInput);
                $line = $discountCalc->calculateLine($qty, $price, $pct, $disc2Input, 0.0);
                $itemDiscVal = $pct;
            } else {
                $lineFirst = $discountCalc->calculateLine($qty, $price, 0.0, 0.0, $rawDiscInput);
                if ($disc2Input > 0) {
                    $afterFirst = $lineFirst['net'];
                    $disc2Amt = round($afterFirst * ($disc2Input / 100), 2);
                    $lineNet = max(0.0, round($afterFirst - $disc2Amt, 2));
                    $line = [
                        'gross' => $lineFirst['gross'],
                        'disc_1' => $lineFirst['disc_1'],
                        'disc_2' => round($disc2Input, 2),
                        'discount' => round(max(0.0, $lineFirst['gross'] - $lineNet), 2),
                        'net' => $lineNet,
                    ];
                } else {
                    $line = $lineFirst;
                }
                $itemDiscVal = $lineFirst['discount'];
            }

            $itemDiscount = $line['discount'];
            $lineSub = $line['net'];

            $subtotal += $lineGross;
            $lineDiscountTotal += $itemDiscount;

            $itemsData[] = [
                'product_id' => $product?->id,
                'item_type' => $raw['item_type'] ?? ($product?->type ?? 'product'),
                'item_name' => $raw['item_name'],
                'sku' => $product?->sku ?? 'CUSTOM-SKU',
                'quantity' => $qty,
                'unit_price' => $price,
                'disc_1' => $line['disc_1'],
                'disc_2' => $line['disc_2'],
                'discount_type' => $itemDiscType,
                'discount_value' => round($itemDiscVal, 2),
                'discount' => $itemDiscount,
                'tax_rate' => $vatEnabled ? $vatRate : 0.00,
                'total' => $lineSub,
            ];
        }

        $extraDiscountType = ($validated['extra_discount_type'] ?? 'fixed') === 'percentage' ? 'percentage' : 'fixed';
        $extraDiscountValue = max(0.0, (float) ($validated['extra_discount_value'] ?? ($validated['extra_discount'] ?? 0)));

        $totals = $discountCalc->calculateQuotationTotals(
            $subtotal,
            $lineDiscountTotal,
            $extraDiscountType,
            $extraDiscountValue,
            $vatEnabled,
            $vatMode,
            $vatRate
        );

        return [
            'attributes' => [
                'customer_id' => $validated['customer_id'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'company_name' => $validated['company_name'] ?? null,
                'date' => $validated['date'],
                'valid_until' => $validated['valid_until'] ?? now()->addDays(30)->toDateString(),
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['total_discount'],
                'extra_discount' => $totals['extra_discount_amount'],
                'extra_discount_type' => $totals['extra_discount_type'],
                'extra_discount_value' => $totals['extra_discount_value'],
                'extra_discount_amount' => $totals['extra_discount_amount'],
                'discount_reason' => $validated['discount_reason'] ?? null,
                'vat_enabled' => $totals['vat_enabled'],
                'vat_mode' => $totals['vat_mode'],
                'vat_rate' => $totals['vat_rate'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
                'terms_conditions' => $validated['terms_conditions'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ],
            'items' => $itemsData,
        ];
    }

    /**
     * Store new quotation.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateQuotationRequest($request);

        DB::beginTransaction();
        try {
            $built = $this->buildQuotationData($validated);

            $quotation = Quotation::create(array_merge($built['attributes'], [
                'quotation_number' => Quotation::generateNumber(),
                'status' => 'Draft',
                'currency' => $validated['currency'] ?? \App\Services\CurrencyService::code(),
                'created_by' => auth()->id(),
            ]));

            foreach ($built['items'] as $item) {
                $quotation->items()->create($item);
            }

            DB::commit();

            return redirect()->route('admin.sales.quotations.show', $quotation->id)
                ->with('status', app()->getLocale() === 'ar'
                    ? "تم إنشاء عرض السعر رقم {$quotation->quotation_number} بنجاح."
                    : "Quotation {$quotation->quotation_number} generated successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['quote_error' => $e->getMessage()]);
        }
    }

    /**
     * Show quotation edit form.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $quotation = Quotation::with(['items.product', 'customer'])->findOrFail($id);

        if ($quotation->status === 'Converted') {
            return redirect()->route('admin.sales.quotations.show', $quotation->id)
                ->withErrors(['quote_error' => app()->getLocale() === 'ar'
                    ? 'لا يمكن تعديل عرض سعر تم تحويله إلى أمر بيع.'
                    : 'Converted quotations cannot be edited.']);
        }

        $customers = Customer::orderBy('name')->get(['id', 'name', 'email', 'phone']);
        $products = Product::active()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'price', 'sku', 'type']);

        return view('admin.sales.quotations.edit', [
            'quotation' => $quotation,
            'customers' => $customers,
            'products' => $products,
            'configuredTaxRate' => (float) Setting::get('tax_percentage', 15.0),
            'taxEnabledDefault' => TaxService::isTaxEnabled(),
        ]);
    }

    /**
     * Update existing quotation.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $quotation = Quotation::with('items')->findOrFail($id);

        if ($quotation->status === 'Converted') {
            return redirect()->route('admin.sales.quotations.show', $quotation->id)
                ->withErrors(['quote_error' => app()->getLocale() === 'ar'
                    ? 'لا يمكن تعديل عرض سعر تم تحويله إلى أمر بيع.'
                    : 'Converted quotations cannot be edited.']);
        }

        $validated = $this->validateQuotationRequest($request);

        DB::beginTransaction();
        try {
            $built = $this->buildQuotationData($validated, $quotation);
            $quotation->update($built['attributes']);
            $quotation->items()->delete();

            foreach ($built['items'] as $item) {
                $quotation->items()->create($item);
            }

            DB::commit();

            return redirect()->route('admin.sales.quotations.show', $quotation->id)
                ->with('status', app()->getLocale() === 'ar'
                    ? "تم تحديث عرض السعر رقم {$quotation->quotation_number} بنجاح."
                    : "Quotation {$quotation->quotation_number} updated successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['quote_error' => $e->getMessage()]);
        }
    }

    /**
     * Show quotation detail sheet.
     */
    public function show(int $id): View
    {
        $quotation = Quotation::with(['items.product', 'customer', 'creator', 'convertedOrder'])->findOrFail($id);

        return view('admin.sales.quotations.show', [
            'quotation' => $quotation,
        ]);
    }

    /**
     * Branded printable quotation document.
     */
    public function print(int $id): View
    {
        $quotation = Quotation::with(['items.product', 'customer'])->findOrFail($id);

        return view('admin.sales.quotations.print', [
            'quotation' => $quotation,
        ]);
    }

    /**
     * Convert Quotation into a confirmed Sales Order (One-Click).
     */
    public function convert(int $id): RedirectResponse
    {
        $quotation = Quotation::with(['items.product', 'customer'])->findOrFail($id);

        if ($quotation->status === 'Converted' && $quotation->converted_order_id) {
            return redirect()->route('admin.orders.show', $quotation->converted_order_id)
                ->with('status', app()->getLocale() === 'ar' ? 'عرض السعر تم تحويله مسبقاً لهذا الطلب.' : 'This quotation was already converted.');
        }

        DB::beginTransaction();
        try {
            $discountCalc = DiscountCalculationService::getInstance();
            $computedItems = [];
            $itemsNetSubtotal = 0.0;
            $sumItemDiscounts = 0.0;

            foreach ($quotation->items as $qItem) {
                $qty = (int) $qItem->quantity;
                $unitPrice = (float) $qItem->unit_price;
                $itemDisc1 = (float) ($qItem->disc_1 ?? 0);
                if ($itemDisc1 <= 0 && ($qItem->discount_type ?? 'fixed') === 'percentage' && (float) ($qItem->discount_value ?? 0) > 0) {
                    $itemDisc1 = (float) $qItem->discount_value;
                }
                $line = $discountCalc->calculateLine(
                    $qty,
                    $unitPrice,
                    $itemDisc1,
                    (float) ($qItem->disc_2 ?? 0),
                    (float) ($qItem->discount ?? 0)
                );
                if (($qItem->discount_type ?? 'fixed') === 'fixed' && (float) ($qItem->discount ?? 0) > 0 && (float) ($qItem->disc_2 ?? 0) > 0) {
                    $gross = round($qty * $unitPrice, 2);
                    $line['discount'] = round(min($gross, (float) $qItem->discount), 2);
                    $line['net'] = round(max(0.0, $gross - $line['discount']), 2);
                }

                $itemsNetSubtotal += $line['net'];
                $sumItemDiscounts += $line['discount'];
                $computedItems[] = ['qItem' => $qItem, 'line' => $line];
            }

            $orderSubtotal = count($computedItems) > 0 ? round($itemsNetSubtotal, 2) : (float) $quotation->subtotal;
            $extraDiscount = (float) ($quotation->extra_discount_amount ?? 0);
            if ($extraDiscount <= 0) {
                $extraDiscount = (float) ($quotation->extra_discount ?? 0);
            }
            if ($extraDiscount <= 0 && (float) $quotation->discount > $sumItemDiscounts) {
                // Preserve any header-only commercial discount not already accounted for in line items
                $extraDiscount = round((float) $quotation->discount - $sumItemDiscounts, 2);
            }

            $orderYear = now()->format('Y');
            $orderCount = Order::whereYear('created_at', $orderYear)->count() + 1;
            $orderNumber = sprintf('ORD-%s-%05d', $orderYear, $orderCount);

            $vatAuditSummary = $quotation->vat_enabled === false
                ? 'VAT: Exempt'
                : sprintf('VAT: %s%% (%s)', TaxService::formatRate($quotation->effectiveVatRate()), $quotation->vat_mode ?? Quotation::VAT_MODE_AFTER_DISCOUNT);

            $order = Order::create([
                'order_number' => $orderNumber,
                'invoice_number' => 'INV-' . strtoupper(bin2hex(random_bytes(3))),
                'channel' => 'quotation',
                'customer_name' => $quotation->customer_name,
                'customer_email' => $quotation->customer_email,
                'customer_phone' => $quotation->customer_phone,
                'customer_id' => $quotation->customer_id,
                'date' => now()->toDateString(),
                'status' => 'Confirmed',
                'payment_method' => 'Bank Transfer / Invoice',
                'payment_status' => 'Pending',
                'subtotal' => $orderSubtotal,
                'discount' => $extraDiscount,
                'shipping' => 0.00,
                'tax' => $quotation->tax,
                'total' => $quotation->total,
                'notes' => "Converted from Quotation #{$quotation->quotation_number} [{$vatAuditSummary}]. Notes: " . ($quotation->notes ?? 'None'),
            ]);

            foreach ($computedItems as $entry) {
                $qItem = $entry['qItem'];
                $line = $entry['line'];
                $product = $qItem->product;
                $nameEn = $product?->name_en ?? $qItem->item_name;
                $nameAr = $product?->name_ar ?? $qItem->item_name;
                $sku = $qItem->sku ?? ($product?->sku ?? 'CUSTOM-SKU');
                $unitPrice = (float) $qItem->unit_price;
                $total = $line['net'];
                $image = $product?->primary_image_url ?? $product?->image ?? 'assets/products/blue-mind.jpg';

                $qty = (int) $qItem->quantity;
                $allocations = [];
                $allocatedBatchId = null;
                $allocatedBatchNumber = null;
                $allocatedExpiryDate = null;

                if ($product) {
                    $candidateHubs = array_values(array_unique(array_merge(
                        ['central_wh', 'online'],
                        \App\Models\Location::where('is_active', true)->pluck('id')->all()
                    )));

                    foreach ($candidateHubs as $hub) {
                        try {
                            $allocations = FifoAllocationEngine::getInstance()->allocateProduct($product, $qty, $hub);
                            if (!empty($allocations)) {
                                $primaryAlloc = $allocations[0];
                                $allocatedBatchId = $primaryAlloc['batch_id'] ?? null;
                                $allocatedBatchNumber = $primaryAlloc['batch_number'] ?? null;
                                $allocatedExpiryDate = $primaryAlloc['expiry_date'] ?: null;
                                break;
                            }
                        } catch (\Throwable $e) {
                            \Log::warning("Quotation->Order FEFO allocation check on [{$hub}] skipped: " . $e->getMessage());
                        }
                    }
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'item_type' => 'product',
                    'product_id' => $product?->id,
                    'product_batch_id' => $allocatedBatchId,
                    'batch_number' => $allocatedBatchNumber,
                    'expiry_date' => $allocatedExpiryDate,
                    'product_name_en' => $nameEn,
                    'product_name_ar' => $nameAr,
                    'variant_en' => 'Standard Pack',
                    'variant_ar' => 'العبوة القياسية',
                    'sku' => $sku,
                    'unit_price' => $unitPrice,
                    'disc_1' => $line['disc_1'],
                    'disc_2' => $line['disc_2'],
                    'discount' => $line['discount'],
                    'quantity' => $qty,
                    'total' => $total,
                    'image' => $image,
                ]);

                if (!empty($allocations)) {
                    FifoAllocationEngine::getInstance()->commitProductDeduction(
                        $allocations,
                        "Sales Order #{$order->order_number}",
                        auth()->user()?->name ?? 'System',
                        $order
                    );
                } elseif ($product && $qty > 0) {
                    $fallbackItem = \App\Models\InventoryItem::where('product_id', $product->id)
                        ->orderByDesc('current_stock')
                        ->first();
                    if ($fallbackItem && (int) $fallbackItem->current_stock > 0) {
                        \App\Services\InventoryService::adjustStock(
                            product: $product,
                            locationId: (string) $fallbackItem->location_id,
                            quantityDelta: -$qty,
                            movementType: 'Sales Issue',
                            reason: "Sales Order #{$order->order_number} (from Quotation #{$quotation->quotation_number})",
                            userName: auth()->user()?->name ?? 'System',
                            sourceOrTarget: "Order #{$order->id}",
                            syncBatch: true,
                            batchMeta: ['unit_cost' => (float) ($fallbackItem->unit_cost ?? $product->cost_price ?? 0)]
                        );
                    }
                }
            }

            $quotation->status = 'Converted';
            $quotation->converted_order_id = $order->id;
            $quotation->save();

            DB::commit();

            return redirect()->route('admin.orders.show', $order->id)
                ->with('status', app()->getLocale() === 'ar'
                    ? "تم تحويل عرض السعر ({$quotation->quotation_number}) بنجاح إلى أمر بيع رسمي رقم ({$order->order_number})!"
                    : "Quotation #{$quotation->quotation_number} converted successfully into Sales Order #{$order->order_number}!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['convert_error' => $e->getMessage()]);
        }
    }

    /**
     * Update quotation status.
     */
    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:Draft,Sent,Approved,Rejected,Expired',
        ]);

        $quotation = Quotation::findOrFail($id);
        $quotation->status = $validated['status'];
        $quotation->save();

        return back()->with('status', app()->getLocale() === 'ar'
            ? "تم تحديث حالة عرض السعر إلى ({$validated['status']}) بنجاح."
            : "Quotation status updated to ({$validated['status']}) successfully.");
    }
}
