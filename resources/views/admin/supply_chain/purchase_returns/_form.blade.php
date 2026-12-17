@php
    $isEdit = isset($purchaseReturn) && $purchaseReturn !== null;
    $isAr = app()->getLocale() === 'ar';
    $currency = $isEdit ? ($purchaseReturn->currency ?? currency_code()) : ($selectedPo?->currency ?? currency_code());
    $existingByPoItem = $isEdit ? $purchaseReturn->items->keyBy('purchase_order_item_id') : collect();
    $catalogLookup = $catalogLookup ?? [];
    $highlightItemKey = request()->query('highlight_item', '');
    $inspectorItemsPayload = collect($returnableItems)->map(fn ($entry, $idx) => array_merge($entry['details'], ['row_index' => $idx]))->values()->all();
@endphp

<!-- 1. PO / Product Lookup & Return Header -->
<div class="card p-5 bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-[#15456E] rounded-2xl shadow-sm space-y-5">
    <div class="flex items-center justify-between flex-wrap gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-500/20 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-rotate-left text-sm"></i>
            </div>
            <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white m-0">
                    {{ $isAr ? 'بيانات مرتجع أمر الشراء والتحقق المسبق (RTV)' : 'PO Return Header & Pre-Return Availability Lookup' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                    {{ $isAr ? 'تحقق من تفاصيل المنتج ورصيد المخزون الفعلي والتشغيلات قبل إنشاء المرتجع — لن يُخصم المخزون إلا بعد الموافقة الرسمية.' : 'Verify full item specs, live warehouse stock, and batch availability before creating — no inventory is deducted until formally approved.' }}
                </p>
            </div>
        </div>
        @if($isEdit)
            <span class="badge {{ $purchaseReturn->status->badgeClass() }} text-xs font-bold">
                {{ $purchaseReturn->status->label($isAr ? 'ar' : 'en') }}
            </span>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="{{ $isEdit ? 'lg:col-span-2' : 'lg:col-span-2' }}">
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'أمر الشراء المستلم (PO)' : 'Source Purchase Order (PO)' }} <span class="text-rose-500">*</span>
            </label>
            @if($isEdit)
                <input type="hidden" name="purchase_order_id" value="{{ $selectedPo->id }}">
                <div class="form-control text-xs font-mono font-bold bg-slate-100 dark:bg-[#031827] text-slate-700 dark:text-slate-200 rounded-xl">
                    {{ $selectedPo->po_number }} — {{ $selectedPo->supplier?->name }}
                </div>
            @else
                <select name="purchase_order_id" id="poSelect" class="form-select text-xs w-full rounded-xl" onchange="if(this.value){ window.location.href='{{ route('admin.purchase-returns.create') }}?po_id=' + encodeURIComponent(this.value); }" required>
                    <option value="">{{ $isAr ? '-- اختر أمر شراء مستلم جزئياً أو كلياً --' : '-- Select a Received / Partially Received PO --' }}</option>
                    @foreach($eligibleOrders as $eo)
                        <option value="{{ $eo->id }}" {{ (string) ($selectedPo?->id ?? '') === (string) $eo->id ? 'selected' : '' }}>
                            {{ $eo->po_number }} — {{ $eo->supplier?->name ?? 'Vendor' }} ({{ $eo->status->label($isAr ? 'ar' : 'en') }})
                        </option>
                    @endforeach
                </select>
            @endif
        </div>

        @if(!$isEdit)
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    <i class="fa-solid fa-magnifying-glass text-primary mr-1 ml-1"></i>
                    {{ $isAr ? 'أو ابحث واختر بالمنتج / الخامة لعرض تفاصيلها وتوفرها أولاً' : 'Or Search & Select by Product / Raw Material First' }}
                </label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" id="catalogFilterInput" oninput="filterRtvCatalog()" placeholder="{{ $isAr ? 'ابحث بالاسم أو SKU أو INCI...' : 'Filter by name, SKU, or INCI...' }}" class="form-control text-xs sm:w-44 rounded-xl">
                    <select id="catalogLookupSelect" onchange="renderCatalogPreview(this.value)" class="form-select text-xs flex-1 rounded-xl">
                        <option value="">{{ $isAr ? '-- اختر منتجاً أو خامة لمعاينة التفاصيل والتوفر --' : '-- Select a Product / Raw Material to preview details & stock --' }}</option>
                        @foreach($catalogLookup as $catItem)
                            @php
                                $catAvail = (float) ($catItem['availability']['total_available_all_wh'] ?? 0);
                                $catOrdersCount = count($catItem['orders'] ?? []);
                                $typeTag = $catItem['item_type'] === 'product' ? ($isAr ? 'منتج' : 'Product') : ($isAr ? 'خامة' : 'Raw Mat');
                            @endphp
                            <option value="{{ $catItem['key'] }}" {{ $highlightItemKey === $catItem['key'] ? 'selected' : '' }}>
                                [{{ $typeTag }}] {{ $catItem['name'] }} ({{ $catItem['sku'] }}) — {{ $isAr ? 'متاح' : 'Avail' }}: {{ rtrim(rtrim(number_format($catAvail, 2), '0'), '.') }} • {{ $catOrdersCount }} PO
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'تاريخ المرتجع' : 'Return Date' }} <span class="text-rose-500">*</span>
            </label>
            <input type="date" name="return_date" value="{{ old('return_date', $isEdit ? $purchaseReturn->return_date?->toDateString() : now()->toDateString()) }}" class="form-control text-xs w-full font-mono rounded-xl" required>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'فاتورة المشتريات المرتبطة (اختياري)' : 'Linked Vendor Bill (Optional)' }}
            </label>
            <select name="purchase_invoice_id" class="form-select text-xs w-full rounded-xl">
                <option value="">{{ $isAr ? '-- بدون ربط مباشر بفاتورة --' : '-- No Specific Bill Linked --' }}</option>
                @php $selectedInvId = old('purchase_invoice_id', $isEdit ? $purchaseReturn->purchase_invoice_id : ''); @endphp
                @foreach($linkedInvoices as $inv)
                    <option value="{{ $inv->id }}" {{ (string) $selectedInvId === (string) $inv->id ? 'selected' : '' }}>
                        {{ $inv->invoice_number }} ({{ number_format((float) $inv->grand_total, 2) }} {{ $currency }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'سبب المرتجع الرئيسي' : 'Primary Return Reason' }} <span class="text-rose-500">*</span>
            </label>
            <input type="text" name="reason" value="{{ old('reason', $isEdit ? $purchaseReturn->reason : '') }}" placeholder="{{ $isAr ? 'مثال: تلف أثناء الشحن، رفض معمل الجودة، اختلاف المواصفات...' : 'e.g. Damaged shipment, QC rejection, wrong specifications...' }}" class="form-control text-xs w-full rounded-xl" required>
        </div>

        <div class="md:col-span-2 lg:col-span-4">
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'ملاحظات إضافية للمعتمد والمورد' : 'Additional Notes for Approver & Supplier' }}
            </label>
            <input type="text" name="notes" value="{{ old('notes', $isEdit ? $purchaseReturn->notes : '') }}" placeholder="{{ $isAr ? 'رقم بوليصة الإرجاع أو تفاصيل التسليم...' : 'Carrier RMA reference or pickup details...' }}" class="form-control text-xs w-full rounded-xl">
        </div>
    </div>

    <!-- Pre-Return Product/Raw Material Lookup Preview (Rendered via JS on product selection) -->
    @if(!$isEdit)
        <div id="catalogPreviewPanel" class="hidden rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-sky-50/50 dark:bg-[#031827] p-4 space-y-4"></div>
    @endif
</div>

<!-- 2. PO Trust Context + Returnable Line Items + Live Item Inspector -->
@if($selectedPo)
    @php
        $destLocName = $selectedPo->destinationLocation?->name ?? ($selectedPo->destination_location_id ?: 'central_wh');
        $grnList = $selectedPo->goodsReceipts->pluck('grn_number')->filter()->values();
    @endphp
    <div class="card p-5 bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-[#15456E] rounded-2xl shadow-sm space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white m-0">
                    {{ $isAr ? 'البنود المستلمة والتوفر الفعلي بالمخزون' : 'Received Line Items & Live Stock Verification' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                    {{ $isAr ? 'الحد الأقصى للإرجاع يُحسب تلقائياً كالأقل بين (المتبقي في أمر الشراء) و(الرصيد الفعلي المتاح في المخزن/التشغيلة). اضغط على أي صنف لمعاينة كافة تفاصيله.' : 'Return cap automatically equals the lesser of (PO Remaining) and (Actual Physical Stock / Selected Batch). Click any row to inspect full details.' }}
                </p>
            </div>
            <span class="badge badge-sky font-mono text-xs">{{ $selectedPo->po_number }} • {{ $selectedPo->supplier?->name }}</span>
        </div>

        <!-- PO Context Trust Strip -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#031827] border border-slate-200/80 dark:border-[#15456E]">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $isAr ? 'المورد' : 'Supplier' }}</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white mt-0.5 truncate">{{ $selectedPo->supplier?->name ?? '—' }}</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#031827] border border-slate-200/80 dark:border-[#15456E]">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $isAr ? 'مخزن الاستلام والخصم' : 'Destination Warehouse' }}</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white mt-0.5 truncate">{{ $destLocName }}</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#031827] border border-slate-200/80 dark:border-[#15456E]">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $isAr ? 'إيصالات الاستلام (GRN)' : 'Goods Receipts (GRN)' }}</div>
                <div class="text-xs font-mono font-bold text-slate-900 dark:text-white mt-0.5 truncate">
                    {{ $grnList->isNotEmpty() ? $grnList->implode(', ') : ($isAr ? 'استلام مباشر' : 'Direct Receipt') }}
                </div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#031827] border border-slate-200/80 dark:border-[#15456E]">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $isAr ? 'تاريخ الأمر والعملة' : 'PO Date & Currency' }}</div>
                <div class="text-xs font-mono font-bold text-slate-900 dark:text-white mt-0.5">
                    {{ $selectedPo->order_date?->format('Y-m-d') ?? '—' }} • {{ $currency }}
                </div>
            </div>
        </div>

        @if(empty($returnableItems))
            <div class="p-6 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs text-center">
                <i class="fa-solid fa-circle-info text-lg mb-1 block"></i>
                {{ $isAr ? 'لا توجد بنود مستلمة متاحة للإرجاع في أمر الشراء هذا حالياً.' : 'No received items are currently available to return on this PO.' }}
            </div>
        @else
            <div class="table-responsive rounded-xl border border-slate-200/80 dark:border-[#15456E]">
                <table class="table text-xs w-full mb-0" id="poReturnItemsTable">
                    <thead>
                        <tr>
                            <th class="min-w-[230px]">{{ $isAr ? 'الصنف والتفاصيل' : 'Item & Specs' }}</th>
                            <th class="text-center">{{ $isAr ? 'مستلم' : 'Received' }}</th>
                            <th class="text-center">{{ $isAr ? 'مرتجع/معلق' : 'Ret / Pend' }}</th>
                            <th class="text-center min-w-[140px]">{{ $isAr ? 'الحد الآمن (المتاح فعلياً)' : 'Safe Cap (Live Stock)' }}</th>
                            <th class="min-w-[185px]">{{ $isAr ? 'التشغيلة (Batch)' : 'Batch / Lot' }}</th>
                            <th class="min-w-[140px]">{{ $isAr ? 'حالة البضاعة' : 'Condition' }}</th>
                            <th class="text-center min-w-[105px]">{{ $isAr ? 'كمية المرتجع' : 'Return Qty' }}</th>
                            <th class="text-end min-w-[105px]">{{ $isAr ? 'تكلفة الوحدة' : 'Unit Cost' }}</th>
                            <th class="text-end min-w-[115px]">{{ $isAr ? 'الإجمالي' : 'Line Total' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($returnableItems as $idx => $entry)
                            @php
                                $poItem = $entry['po_item'];
                                $savedItem = $existingByPoItem->get($poItem->id);
                                $oldQty = old("items.{$idx}.return_qty", $savedItem ? (float) $savedItem->return_qty : 0);
                                $oldCost = old("items.{$idx}.unit_cost", $savedItem ? (float) $savedItem->unit_cost : (float) $entry['unit_cost']);
                                $oldCond = old("items.{$idx}.condition", $savedItem ? $savedItem->condition : 'damaged');
                                $oldProdBatch = old("items.{$idx}.product_batch_id", $savedItem?->product_batch_id);
                                $oldRawBatch = old("items.{$idx}.raw_material_batch_id", $savedItem?->raw_material_batch_id);
                                $maxRet = (float) $entry['max_returnable_qty'];
                                $poRem = (float) $entry['po_remaining_qty'];
                                $physStock = (float) $entry['physical_returnable_stock'];
                                $discrepancy = (float) $entry['stock_discrepancy'];
                            @endphp
                            <tr class="rtv-row cursor-pointer transition-colors {{ $maxRet <= 0 ? 'opacity-60' : '' }}" data-row-idx="{{ $idx }}" onclick="inspectRtvRow({{ $idx }})">
                                <td>
                                    <input type="hidden" name="items[{{ $idx }}][purchase_order_item_id]" value="{{ $poItem->id }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-slate-900 dark:text-white">{{ $entry['item_name'] }}</div>
                                            <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400">
                                                {{ $entry['item_sku'] }} • {{ $entry['item_type'] === 'product' ? ($isAr ? 'منتج' : 'Product') : ($isAr ? 'خامة أولية' : 'Raw Material') }}
                                            </div>
                                        </div>
                                        <button type="button" onclick="event.stopPropagation(); inspectRtvRow({{ $idx }}); document.getElementById('itemInspectorPanel')?.scrollIntoView({behavior:'smooth', block:'nearest'});" class="shrink-0 px-2 py-1 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/30 text-[10px] font-bold hover:bg-sky-100 dark:hover:bg-sky-500/25">
                                            <i class="fa-solid fa-eye mr-0.5 ml-0.5"></i> {{ $isAr ? 'التفاصيل' : 'Inspect' }}
                                        </button>
                                    </div>
                                </td>
                                <td class="text-center font-mono font-bold">{{ rtrim(rtrim(number_format($entry['received_qty'], 4), '0'), '.') }}</td>
                                <td class="text-center font-mono text-amber-600 dark:text-amber-400">
                                    {{ rtrim(rtrim(number_format($entry['approved_returned_qty'] + $entry['pending_return_qty'], 4), '0'), '.') }}
                                </td>
                                <td class="text-center">
                                    <div class="font-mono font-black text-sm {{ $maxRet > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}" id="rtvRowCap_{{ $idx }}">
                                        {{ rtrim(rtrim(number_format($maxRet, 4), '0'), '.') }}
                                    </div>
                                    <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400">
                                        {{ $isAr ? 'مخزون فعلي' : 'Physical' }}: {{ rtrim(rtrim(number_format($physStock, 4), '0'), '.') }}
                                    </div>
                                    @if($discrepancy > 0)
                                        <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 text-[9px] font-bold" title="{{ $isAr ? 'كمية من هذا الطلب تم بيعها أو استهلاكها بالفعل' : 'Part of this PO was already sold/consumed' }}">
                                            {{ $isAr ? "متبقي PO: " . rtrim(rtrim(number_format($poRem, 4), '0'), '.') . " (مُستهلك/مباع " . rtrim(rtrim(number_format($discrepancy, 4), '0'), '.') . ")" : "PO Rem: " . rtrim(rtrim(number_format($poRem, 4), '0'), '.') . " (-" . rtrim(rtrim(number_format($discrepancy, 4), '0'), '.') . " used)" }}
                                        </span>
                                    @endif
                                </td>
                                <td onclick="event.stopPropagation()">
                                    @if($entry['item_type'] === 'product')
                                        <select name="items[{{ $idx }}][product_batch_id]" class="form-select text-xs w-full rounded-lg rtv-batch-select" onchange="onRtvBatchChange(this, {{ $idx }})" {{ $maxRet <= 0 ? 'disabled' : '' }}>
                                            <option value="" data-batch-cap="{{ $maxRet }}">{{ $isAr ? 'تلقائي (FEFO)' : 'Auto (FEFO)' }}</option>
                                            @foreach($entry['batches'] as $batch)
                                                @php $bRet = max(0, (int)$batch->available_qty + (int)$batch->quarantine_qty); @endphp
                                                <option value="{{ $batch->id }}" data-batch-id="{{ $batch->id }}" data-batch-cap="{{ min($poRem, $bRet) }}" {{ (string) $oldProdBatch === (string) $batch->id ? 'selected' : '' }}>
                                                    {{ $batch->batch_number }} ({{ $isAr ? 'متاح' : 'Avail' }}: {{ $bRet }}{{ $batch->expiry_date ? ' | ' . $batch->expiry_date->format('Y-m-d') : '' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        <select name="items[{{ $idx }}][raw_material_batch_id]" class="form-select text-xs w-full rounded-lg rtv-batch-select" onchange="onRtvBatchChange(this, {{ $idx }})" {{ $maxRet <= 0 ? 'disabled' : '' }}>
                                            <option value="" data-batch-cap="{{ $maxRet }}">{{ $isAr ? 'تلقائي (مرفوض/حجر أولاً)' : 'Auto (Rejected/Quarantine First)' }}</option>
                                            @foreach($entry['batches'] as $batch)
                                                @php $bRet = round(max(0.0, (float)$batch->available_qty + (float)$batch->quarantine_qty), 4); @endphp
                                                <option value="{{ $batch->id }}" data-batch-id="{{ $batch->id }}" data-batch-cap="{{ min($poRem, $bRet) }}" {{ (string) $oldRawBatch === (string) $batch->id ? 'selected' : '' }}>
                                                    {{ $batch->batch_number }} [{{ $batch->status->value ?? $batch->status }}] ({{ rtrim(rtrim(number_format($bRet, 2), '0'), '.') }}{{ $batch->expiry_date ? ' | ' . $batch->expiry_date->format('Y-m-d') : '' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                </td>
                                <td onclick="event.stopPropagation()">
                                    <select name="items[{{ $idx }}][condition]" class="form-select text-xs w-full rounded-lg" {{ $maxRet <= 0 ? 'disabled' : '' }}>
                                        @foreach(\App\Models\PurchaseReturnItem::CONDITIONS as $cKey => $cLabels)
                                            <option value="{{ $cKey }}" {{ $oldCond === $cKey ? 'selected' : '' }}>
                                                {{ $cLabels[$isAr ? 'ar' : 'en'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-center" onclick="event.stopPropagation()">
                                    <input type="number" step="{{ $entry['item_type'] === 'product' ? '1' : '0.01' }}" min="0" max="{{ $maxRet }}" data-base-cap="{{ $maxRet }}" name="items[{{ $idx }}][return_qty]" value="{{ $oldQty }}" oninput="enforceAndRecalcRow(this, {{ $idx }})" class="form-control text-xs text-center font-mono font-bold rounded-lg rtv-qty-input" {{ $maxRet <= 0 ? 'readonly' : '' }}>
                                </td>
                                <td class="text-end" onclick="event.stopPropagation()">
                                    <input type="number" step="0.01" min="0" name="items[{{ $idx }}][unit_cost]" value="{{ number_format((float) $oldCost, 2, '.', '') }}" oninput="recalcRtvTotals()" class="form-control text-xs text-end font-mono rounded-lg rtv-cost-input" {{ $maxRet <= 0 ? 'readonly' : '' }}>
                                </td>
                                <td class="text-end font-mono font-black text-slate-900 dark:text-white">
                                    <span dir="ltr" class="rtv-line-total">0.00 {{ $currency }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Live Interactive Item & Availability Inspector Panel -->
            <div id="itemInspectorPanel" class="rounded-2xl border border-slate-200 dark:border-[#15456E] bg-slate-50/80 dark:bg-[#031827] p-4 sm:p-5 space-y-4"></div>

            <!-- Totals Box -->
            <div class="flex justify-end pt-2">
                <div class="w-full sm:w-96 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-4 space-y-2.5 text-xs">
                    <div class="flex justify-between items-center text-slate-600 dark:text-slate-400">
                        <span>{{ $isAr ? 'المجموع الفرعي للمرتجع:' : 'Return Subtotal:' }}</span>
                        <span dir="ltr" class="font-mono font-bold text-slate-900 dark:text-white" id="rtvSubtotal">0.00 {{ $currency }}</span>
                    </div>
                    <div class="flex justify-between items-center gap-2 text-slate-600 dark:text-slate-400">
                        <span>{{ $isAr ? 'نسبة ضريبة القيمة المضافة (%):' : 'VAT Rate (%):' }}</span>
                        <input type="number" step="0.01" min="0" max="100" name="tax_rate" id="rtvTaxRate" value="{{ old('tax_rate', number_format((float) $defaultTaxRate, 2, '.', '')) }}" oninput="recalcRtvTotals()" class="form-control text-xs text-end w-24 py-1 px-2 font-mono font-bold rounded-lg">
                    </div>
                    <div class="flex justify-between items-center text-slate-600 dark:text-slate-400">
                        <span>{{ $isAr ? 'ضريبة المرتجع:' : 'Return VAT:' }}</span>
                        <span dir="ltr" class="font-mono font-bold text-slate-900 dark:text-white" id="rtvTaxAmount">0.00 {{ $currency }}</span>
                    </div>
                    <div class="flex justify-between items-center text-sm font-black border-t border-slate-200 dark:border-slate-700 pt-2.5 text-slate-900 dark:text-white">
                        <span>{{ $isAr ? 'إجمالي إشعار الخصم المتوقع:' : 'Estimated Debit Note Total:' }}</span>
                        <span dir="ltr" class="font-mono text-base text-primary" id="rtvGrandTotal">0.00 {{ $currency }}</span>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Action Buttons -->
    @if(!empty($returnableItems))
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-1 pb-4">
            <a href="{{ $isEdit ? route('admin.purchase-returns.show', $purchaseReturn) : route('admin.purchase-returns.index') }}" class="btn btn-secondary text-xs sm:text-sm font-semibold rounded-xl px-5 py-2.5 justify-center">
                {{ $isAr ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit" name="submit_action" value="draft" class="btn btn-outline text-xs sm:text-sm font-bold rounded-xl px-5 py-2.5 justify-center">
                <i class="fa-solid fa-floppy-disk mr-1.5 ml-1.5"></i>
                {{ $isAr ? 'حفظ كمسودة' : 'Save as Draft' }}
            </button>
            <button type="submit" name="submit_action" value="submit" class="btn btn-primary text-xs sm:text-sm font-bold shadow-md rounded-xl px-6 py-2.5 justify-center">
                <i class="fa-solid fa-paper-plane mr-1.5 ml-1.5"></i>
                {{ $isEdit ? ($isAr ? 'حفظ وإعادة الرفع للموافقة' : 'Save & Resubmit for Approval') : ($isAr ? 'إنشاء ورفع للموافقة (Approval)' : 'Create & Submit for Approval') }}
            </button>
        </div>
    @endif
@endif

<script>
    const rtvCurrency = @json($currency);
    const rtvIsAr = @json($isAr);
    const rtvCreateUrl = @json(route('admin.purchase-returns.create'));
    const rtvCatalogData = @json($catalogLookup);
    const rtvInspectorItems = @json($inspectorItemsPayload);
    const rtvHighlightKey = @json($highlightItemKey);
    let activeInspectorRowIdx = 0;

    function escHtml(v) {
        if (v === null || v === undefined) return '';
        return String(v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtNum(n) {
        const val = Number(n || 0);
        return Number.isInteger(val) ? String(val) : String(parseFloat(val.toFixed(4)));
    }

    function batchStatusBadge(status) {
        const s = String(status || '').toLowerCase();
        if (s === 'approved') return '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">Approved</span>';
        if (s === 'quarantine') return '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">Quarantine</span>';
        if (s === 'rejected') return '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300">Rejected</span>';
        return `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300">${escHtml(status)}</span>`;
    }

    function renderSpecsHeader(specs, itemType) {
        const isProd = itemType === 'product';
        const thumb = specs.image_url
            ? `<img src="${escHtml(specs.image_url)}" alt="${escHtml(specs.name_en)}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">`
            : `<div class="w-12 h-12 rounded-xl bg-sky-100 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/30 flex items-center justify-center shrink-0"><i class="fa-solid ${isProd ? 'fa-box-open' : 'fa-flask-vial'} text-lg"></i></div>`;

        const metaChips = [
            specs.sku ? `SKU: <strong class="font-mono">${escHtml(specs.sku)}</strong>` : '',
            specs.code ? `Code: <strong class="font-mono">${escHtml(specs.code)}</strong>` : '',
            specs.barcode ? `Barcode: <strong class="font-mono">${escHtml(specs.barcode)}</strong>` : '',
            specs.category ? `${rtvIsAr ? 'التصنيف' : 'Category'}: <strong>${escHtml(specs.category)}</strong>` : '',
            specs.uom ? `${rtvIsAr ? 'الوحدة' : 'UOM'}: <strong>${escHtml(specs.uom)}</strong>` : '',
            specs.inci_name ? `INCI: <strong>${escHtml(specs.inci_name)}</strong>` : '',
            specs.cas_number ? `CAS: <strong class="font-mono">${escHtml(specs.cas_number)}</strong>` : '',
            specs.storage_condition ? `${rtvIsAr ? 'التخزين' : 'Storage'}: <strong>${escHtml(specs.storage_condition)}</strong>` : '',
            specs.requires_coa ? `<span class="text-emerald-600 dark:text-emerald-400 font-bold"><i class="fa-solid fa-certificate"></i> COA Required</span>` : ''
        ].filter(Boolean).map(c => `<span class="px-2 py-0.5 rounded-lg bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E] text-[11px] text-slate-700 dark:text-slate-200">${c}</span>`).join('');

        return `
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    ${thumb}
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase ${isProd ? 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-300' : 'bg-teal-100 text-teal-800 dark:bg-teal-500/20 dark:text-teal-300'}">
                                ${isProd ? (rtvIsAr ? 'منتج تام' : 'Product') : (rtvIsAr ? 'خامة أولية' : 'Raw Material')}
                            </span>
                            <h4 class="text-sm font-black text-slate-900 dark:text-white m-0">${escHtml(rtvIsAr ? specs.name_ar : specs.name_en)}</h4>
                        </div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(rtvIsAr ? specs.name_en : specs.name_ar)}</div>
                        <div class="flex flex-wrap gap-1.5 mt-2">${metaChips}</div>
                    </div>
                </div>
            </div>
        `;
    }

    function renderWarehouseTable(availability) {
        const rows = (availability?.warehouses || []).map(w => `
            <tr class="${w.is_destination ? 'bg-sky-50/70 dark:bg-sky-500/10' : ''}">
                <td class="font-bold text-slate-900 dark:text-white">
                    ${escHtml(w.location_name)}
                    ${w.is_destination ? `<span class="ml-1 mr-1 px-1.5 py-0.5 rounded bg-sky-100 dark:bg-sky-500/25 text-sky-800 dark:text-sky-300 text-[9px] font-bold">${rtvIsAr ? 'مخزن الاستلام' : 'PO Dest'}</span>` : ''}
                </td>
                <td class="text-center font-mono font-bold text-emerald-600 dark:text-emerald-400">${fmtNum(w.available_qty)}</td>
                <td class="text-center font-mono text-amber-600 dark:text-amber-400">${fmtNum(w.quarantine_qty)}</td>
                <td class="text-center font-mono text-slate-500 dark:text-slate-400">${fmtNum(w.reserved_qty)}</td>
                <td class="text-center font-mono font-bold text-slate-900 dark:text-white">${fmtNum(w.current_qty)}</td>
            </tr>
        `).join('');

        return `
            <div class="rounded-xl border border-slate-200 dark:border-[#15456E] bg-white dark:bg-[#062B49] overflow-hidden">
                <div class="px-3 py-2 border-b border-slate-100 dark:border-[#15456E] flex items-center justify-between">
                    <span class="text-[11px] font-black text-slate-800 dark:text-white">
                        <i class="fa-solid fa-warehouse text-primary mr-1 ml-1"></i>
                        ${rtvIsAr ? 'توفر المخزون الفعلي حسب المخزن' : 'Live Inventory Across Warehouses'}
                    </span>
                    <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400">
                        ${rtvIsAr ? 'الإجمالي المتاح' : 'Total Avail'}: <strong class="text-emerald-600 dark:text-emerald-400">${fmtNum(availability?.total_available_all_wh)}</strong>
                    </span>
                </div>
                <table class="table text-[11px] w-full mb-0">
                    <thead>
                        <tr>
                            <th>${rtvIsAr ? 'المخزن' : 'Location'}</th>
                            <th class="text-center">${rtvIsAr ? 'متاح' : 'Available'}</th>
                            <th class="text-center">${rtvIsAr ? 'حجر/مرفوض' : 'Quarantine'}</th>
                            <th class="text-center">${rtvIsAr ? 'محجوز' : 'Reserved'}</th>
                            <th class="text-center">${rtvIsAr ? 'الإجمالي' : 'Current'}</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows || `<tr><td colspan="5" class="text-center text-slate-400 py-3">${rtvIsAr ? 'لا توجد أرصدة مخزنية مسجلة' : 'No warehouse inventory records found'}</td></tr>`}
                    </tbody>
                </table>
            </div>
        `;
    }

    function filterRtvCatalog() {
        const q = (document.getElementById('catalogFilterInput')?.value || '').trim().toLowerCase();
        const select = document.getElementById('catalogLookupSelect');
        if (!select) return;
        Array.from(select.options).forEach((opt, i) => {
            if (i === 0) return;
            opt.hidden = q !== '' && !opt.text.toLowerCase().includes(q);
        });
    }

    function renderCatalogPreview(key) {
        const panel = document.getElementById('catalogPreviewPanel');
        if (!panel) return;
        const item = rtvCatalogData.find(c => c.key === key);
        if (!item) {
            panel.classList.add('hidden');
            panel.innerHTML = '';
            return;
        }

        const poCards = (item.orders || []).map(o => `
            <div class="p-3 rounded-xl bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono font-black text-xs text-primary">${escHtml(o.po_number)}</span>
                        <span class="text-xs font-bold text-slate-900 dark:text-white">• ${escHtml(o.supplier_name)}</span>
                        <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400">(${escHtml(o.order_date || '—')})</span>
                    </div>
                    <div class="flex flex-wrap gap-3 text-[11px] text-slate-600 dark:text-slate-300">
                        <span>${rtvIsAr ? 'المخزن' : 'Warehouse'}: <strong>${escHtml(o.location_name)}</strong></span>
                        <span>${rtvIsAr ? 'مستلم' : 'Received'}: <strong class="font-mono">${fmtNum(o.received_qty)}</strong></span>
                        <span>${rtvIsAr ? 'مرتجع/معلق' : 'Ret/Pend'}: <strong class="font-mono text-amber-600 dark:text-amber-400">${fmtNum(o.approved_returned_qty + o.pending_return_qty)}</strong></span>
                        <span>${rtvIsAr ? 'الرصيد الفعلي' : 'Physical Stock'}: <strong class="font-mono">${fmtNum(o.physical_returnable_stock)}</strong></span>
                        <span>${rtvIsAr ? 'الحد الآمن للإرجاع' : 'Safe Return Cap'}: <strong class="font-mono ${o.effective_max_returnable > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'}">${fmtNum(o.effective_max_returnable)}</strong></span>
                    </div>
                </div>
                <a href="${rtvCreateUrl}?po_id=${encodeURIComponent(o.po_id)}&highlight_item=${encodeURIComponent(item.key)}" class="btn btn-primary btn-sm text-xs font-bold rounded-xl shrink-0 justify-center">
                    <i class="fa-solid fa-arrow-up-right-from-square mr-1 ml-1"></i>
                    ${rtvIsAr ? 'تحميل أمر الشراء للمرتجع' : 'Load This PO & Inspect Batches'}
                </a>
            </div>
        `).join('');

        panel.innerHTML = `
            ${renderSpecsHeader(item.specs, item.item_type)}
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                ${renderWarehouseTable(item.availability)}
                <div class="space-y-2">
                    <div class="text-[11px] font-black text-slate-800 dark:text-white">
                        <i class="fa-solid fa-file-invoice text-amber-500 mr-1 ml-1"></i>
                        ${rtvIsAr ? 'أوامر الشراء المستلمة المؤهلة للإرجاع لهذا الصنف' : 'Eligible Received POs for This Item'}
                    </div>
                    ${poCards}
                </div>
            </div>
        `;
        panel.classList.remove('hidden');
    }

    function inspectRtvRow(idx) {
        const item = rtvInspectorItems[idx];
        const panel = document.getElementById('itemInspectorPanel');
        if (!item || !panel) return;
        activeInspectorRowIdx = idx;

        document.querySelectorAll('#poReturnItemsTable tbody tr.rtv-row').forEach(r => {
            const isActive = parseInt(r.dataset.rowIdx, 10) === idx;
            r.classList.toggle('bg-sky-50/70', isActive);
            r.classList.toggle('dark:bg-sky-500/10', isActive);
        });

        const rowEl = document.querySelector(`#poReturnItemsTable tbody tr[data-row-idx="${idx}"]`);
        const batchSelect = rowEl?.querySelector('.rtv-batch-select');
        const selectedOpt = batchSelect?.options[batchSelect.selectedIndex];
        const selectedBatchId = selectedOpt?.dataset?.batchId ? parseInt(selectedOpt.dataset.batchId, 10) : null;

        const poCtx = item.po_context;
        const avail = item.availability;
        const discrepancyBanner = avail.stock_discrepancy > 0
            ? `<div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 text-amber-800 dark:text-amber-300 text-[11px] flex items-start gap-2">
                    <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>
                    <span>${rtvIsAr
                        ? `تنبيه الثقة: المتبقي في أمر الشراء هو <strong>${fmtNum(poCtx.po_remaining_qty)}</strong>، ولكن الرصيد الفعلي المتبقّي من هذا الاستلام بالمخزن هو <strong>${fmtNum(avail.physical_returnable_stock)}</strong> فقط (تم صرف/بيع <strong>${fmtNum(avail.stock_discrepancy)}</strong>)، لذلك تم تقييد الحد الآمن عند <strong>${fmtNum(avail.effective_max_returnable)}</strong>.`
                        : `Stock Trust Guard: PO remaining is <strong>${fmtNum(poCtx.po_remaining_qty)}</strong>, while actual stock remaining from this receipt is <strong>${fmtNum(avail.physical_returnable_stock)}</strong> (<strong>${fmtNum(avail.stock_discrepancy)}</strong> already sold/consumed). Safe return cap is locked at <strong>${fmtNum(avail.effective_max_returnable)}</strong>.`
                    }</span>
               </div>`
            : '';

        const batchRows = (item.batches || []).map(b => {
            const isSelected = selectedBatchId === b.id;
            const cap = Math.min(poCtx.po_remaining_qty, b.returnable_qty);
            return `
                <tr class="${isSelected ? 'bg-sky-50 dark:bg-sky-500/15' : ''}">
                    <td class="font-mono font-bold text-slate-900 dark:text-white">
                        ${escHtml(b.batch_number)}
                        ${b.supplier_lot && b.supplier_lot !== b.batch_number ? `<div class="text-[9px] text-slate-400">Lot: ${escHtml(b.supplier_lot)}</div>` : ''}
                    </td>
                    <td>${escHtml(b.location_name)}${b.storage_bin ? ` <span class="font-mono text-[10px] text-slate-400">(${escHtml(b.storage_bin)})</span>` : ''}</td>
                    <td>${batchStatusBadge(b.status)}</td>
                    <td class="font-mono">${escHtml(b.expiry_date || '—')}</td>
                    <td class="text-center font-mono font-bold text-emerald-600 dark:text-emerald-400">${fmtNum(b.available_qty)}</td>
                    <td class="text-center font-mono text-amber-600 dark:text-amber-400">${fmtNum(b.quarantine_qty)}</td>
                    <td class="text-center font-mono font-black text-slate-900 dark:text-white">${fmtNum(b.returnable_qty)}</td>
                    <td class="text-end">
                        <button type="button" onclick="selectBatchFromInspector(${idx}, ${b.id})" class="px-2 py-1 rounded-lg text-[10px] font-bold ${isSelected ? 'bg-primary text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-sky-100 dark:hover:bg-sky-500/20'}">
                            ${isSelected ? (rtvIsAr ? 'محددة' : 'Selected') : (rtvIsAr ? `اختيار (${fmtNum(cap)})` : `Use (${fmtNum(cap)})`)}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        const historyRows = (item.return_history || []).map(h => `
            <tr>
                <td class="font-mono font-bold text-primary">${escHtml(h.return_number)}</td>
                <td class="font-mono">${escHtml(h.return_date || '—')}</td>
                <td>${escHtml(h.status_label || h.status)}</td>
                <td class="text-center font-mono font-bold">${fmtNum(h.return_qty)}</td>
                <td class="font-mono text-emerald-600 dark:text-emerald-400">${escHtml(h.debit_note_number || '—')}</td>
            </tr>
        `).join('');

        panel.innerHTML = `
            <div class="flex items-center justify-between flex-wrap gap-2 pb-2 border-b border-slate-200 dark:border-[#15456E]">
                <span class="text-xs font-black text-slate-900 dark:text-white">
                    <i class="fa-solid fa-shield-check text-emerald-500 mr-1 ml-1"></i>
                    ${rtvIsAr ? 'لوحة فحص تفاصيل الصنف والتوفر الفعلي قبل الاعتماد' : 'Pre-Return Item Details & Live Stock Verification'}
                </span>
                <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                    ${rtvIsAr ? 'سعر PO' : 'PO Unit'}: <strong>${Number(poCtx.po_unit_price).toFixed(2)} ${escHtml(rtvCurrency)}</strong> •
                    ${rtvIsAr ? 'التكلفة المحملة' : 'Landed Cost'}: <strong class="text-primary">${Number(poCtx.landed_unit_cost).toFixed(2)} ${escHtml(rtvCurrency)}</strong>
                </span>
            </div>

            ${renderSpecsHeader(item.specs, item.item_type)}
            ${discrepancyBanner}

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs">
                <div class="p-2.5 rounded-xl bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E]">
                    <div class="text-[10px] text-slate-500 dark:text-slate-400">${rtvIsAr ? 'المطلوب / المستلم' : 'Ordered / Received'}</div>
                    <div class="font-mono font-bold text-slate-900 dark:text-white mt-0.5">${fmtNum(poCtx.ordered_qty)} / ${fmtNum(poCtx.received_qty)}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E]">
                    <div class="text-[10px] text-slate-500 dark:text-slate-400">${rtvIsAr ? 'مرتجع معتمد / معلق' : 'Returned / Pending'}</div>
                    <div class="font-mono font-bold text-amber-600 dark:text-amber-400 mt-0.5">${fmtNum(poCtx.approved_returned_qty)} / ${fmtNum(poCtx.pending_return_qty)}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E]">
                    <div class="text-[10px] text-slate-500 dark:text-slate-400">${rtvIsAr ? 'المتبقي وفق PO' : 'PO Remaining'}</div>
                    <div class="font-mono font-bold text-slate-900 dark:text-white mt-0.5">${fmtNum(poCtx.po_remaining_qty)}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-white dark:bg-[#062B49] border border-slate-200 dark:border-[#15456E]">
                    <div class="text-[10px] text-slate-500 dark:text-slate-400">${rtvIsAr ? 'الرصيد الفعلي بالمخزن' : 'Physical Stock Left'}</div>
                    <div class="font-mono font-bold text-sky-600 dark:text-sky-400 mt-0.5">${fmtNum(avail.physical_returnable_stock)}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30">
                    <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300">${rtvIsAr ? 'الحد الآمن للإرجاع' : 'Effective Max Cap'}</div>
                    <div class="font-mono font-black text-emerald-700 dark:text-emerald-300 mt-0.5">${fmtNum(avail.effective_max_returnable)}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                ${renderWarehouseTable(avail)}

                <div class="rounded-xl border border-slate-200 dark:border-[#15456E] bg-white dark:bg-[#062B49] overflow-hidden">
                    <div class="px-3 py-2 border-b border-slate-100 dark:border-[#15456E] flex items-center justify-between">
                        <span class="text-[11px] font-black text-slate-800 dark:text-white">
                            <i class="fa-solid fa-barcode text-indigo-500 mr-1 ml-1"></i>
                            ${rtvIsAr ? 'سجل المرتجعات السابقة لهذا البند' : 'Return History on This PO Item'}
                        </span>
                    </div>
                    <table class="table text-[11px] w-full mb-0">
                        <thead>
                            <tr>
                                <th>RTV #</th>
                                <th>${rtvIsAr ? 'التاريخ' : 'Date'}</th>
                                <th>${rtvIsAr ? 'الحالة' : 'Status'}</th>
                                <th class="text-center">${rtvIsAr ? 'الكمية' : 'Qty'}</th>
                                <th>Debit Note</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${historyRows || `<tr><td colspan="5" class="text-center text-slate-400 py-3">${rtvIsAr ? 'لا توجد مرتجعات سابقة لهذا البند' : 'No prior returns recorded for this PO item'}</td></tr>`}
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 dark:border-[#15456E] bg-white dark:bg-[#062B49] overflow-hidden">
                <div class="px-3 py-2 border-b border-slate-100 dark:border-[#15456E]">
                    <span class="text-[11px] font-black text-slate-800 dark:text-white">
                        <i class="fa-solid fa-layer-group text-amber-500 mr-1 ml-1"></i>
                        ${rtvIsAr ? 'التشغيلات (Batches / Lots) المرتبطة بأمر الشراء وتواريخ الصلاحية' : 'PO-Linked Batches / Lots, Expiry & Physical Quantities'}
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table text-[11px] w-full mb-0">
                        <thead>
                            <tr>
                                <th>Batch #</th>
                                <th>${rtvIsAr ? 'المخزن / الرف' : 'Location / Bin'}</th>
                                <th>${rtvIsAr ? 'الحالة' : 'Status'}</th>
                                <th>${rtvIsAr ? 'الصلاحية' : 'Expiry'}</th>
                                <th class="text-center">${rtvIsAr ? 'متاح' : 'Avail'}</th>
                                <th class="text-center">${rtvIsAr ? 'حجر' : 'Quar'}</th>
                                <th class="text-center">${rtvIsAr ? 'قابل للإرجاع' : 'Returnable'}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            ${batchRows || `<tr><td colspan="8" class="text-center text-slate-400 py-3">${rtvIsAr ? 'لا توجد تشغيلات نشطة برصيد > 0 مرتبطة بأمر الشراء هذا' : 'No active batches with remaining stock linked to this PO'}</td></tr>`}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    }

    function selectBatchFromInspector(idx, batchId) {
        const row = document.querySelector(`#poReturnItemsTable tbody tr[data-row-idx="${idx}"]`);
        const sel = row?.querySelector('.rtv-batch-select');
        if (!sel) return;
        sel.value = String(batchId);
        onRtvBatchChange(sel, idx);
    }

    function onRtvBatchChange(selectEl, idx) {
        const row = document.querySelector(`#poReturnItemsTable tbody tr[data-row-idx="${idx}"]`);
        const qtyInput = row?.querySelector('.rtv-qty-input');
        const capLabel = document.getElementById(`rtvRowCap_${idx}`);
        const opt = selectEl.options[selectEl.selectedIndex];
        const newCap = parseFloat(opt?.dataset?.batchCap ?? qtyInput?.dataset?.baseCap ?? '0') || 0;

        if (qtyInput) {
            qtyInput.max = String(newCap);
            if ((parseFloat(qtyInput.value) || 0) > newCap) {
                qtyInput.value = fmtNum(newCap);
            }
        }
        if (capLabel) {
            capLabel.innerText = fmtNum(newCap);
        }
        inspectRtvRow(idx);
        recalcRtvTotals();
    }

    function enforceAndRecalcRow(inputEl, idx) {
        const maxVal = parseFloat(inputEl.max || '0') || 0;
        const curVal = parseFloat(inputEl.value || '0');
        if (!Number.isNaN(curVal) && curVal > maxVal) {
            inputEl.value = fmtNum(maxVal);
        }
        recalcRtvTotals();
    }

    function recalcRtvTotals() {
        let subtotal = 0;
        document.querySelectorAll('#poReturnItemsTable tbody tr.rtv-row').forEach(row => {
            const qty = Math.max(0, parseFloat(row.querySelector('.rtv-qty-input')?.value) || 0);
            const cost = Math.max(0, parseFloat(row.querySelector('.rtv-cost-input')?.value) || 0);
            const line = Math.round(qty * cost * 100) / 100;
            subtotal += line;
            const el = row.querySelector('.rtv-line-total');
            if (el) el.innerText = line.toFixed(2) + ' ' + rtvCurrency;
        });

        subtotal = Math.round(subtotal * 100) / 100;
        const rate = Math.min(100, Math.max(0, parseFloat(document.getElementById('rtvTaxRate')?.value) || 0));
        const tax = Math.round(subtotal * (rate / 100) * 100) / 100;
        const total = Math.round((subtotal + tax) * 100) / 100;

        const subEl = document.getElementById('rtvSubtotal');
        const taxEl = document.getElementById('rtvTaxAmount');
        const totEl = document.getElementById('rtvGrandTotal');
        if (subEl) subEl.innerText = subtotal.toFixed(2) + ' ' + rtvCurrency;
        if (taxEl) taxEl.innerText = tax.toFixed(2) + ' ' + rtvCurrency;
        if (totEl) totEl.innerText = total.toFixed(2) + ' ' + rtvCurrency;
    }

    document.addEventListener('DOMContentLoaded', () => {
        recalcRtvTotals();

        const catalogSelect = document.getElementById('catalogLookupSelect');
        if (catalogSelect && rtvHighlightKey) {
            renderCatalogPreview(rtvHighlightKey);
        }

        if (rtvInspectorItems.length > 0) {
            const matchIdx = rtvHighlightKey
                ? Math.max(0, rtvInspectorItems.findIndex(it => it.item_key === rtvHighlightKey))
                : 0;
            inspectRtvRow(matchIdx);
        }
    });
</script>
