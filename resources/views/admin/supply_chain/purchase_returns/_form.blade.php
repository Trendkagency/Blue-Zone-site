@php
    $isEdit = isset($purchaseReturn) && $purchaseReturn !== null;
    $isAr = app()->getLocale() === 'ar';
    $currency = $isEdit ? ($purchaseReturn->currency ?? currency_code()) : ($selectedPo?->currency ?? currency_code());
    $existingByPoItem = $isEdit ? $purchaseReturn->items->keyBy('purchase_order_item_id') : collect();
@endphp

<!-- 1. PO Selection & Return Header -->
<div class="card p-5 bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-[#15456E] rounded-2xl shadow-sm space-y-5">
    <div class="flex items-center justify-between flex-wrap gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-500/20 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-rotate-left text-sm"></i>
            </div>
            <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white m-0">
                    {{ $isAr ? 'بيانات مرتجع أمر الشراء (RTV)' : 'PO Return Header & Reference' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                    {{ $isAr ? 'لن يتم خصم أي مخزون أو إصدار إشعار خصم إلا بعد موافقة المعتمد رسمياً.' : 'No inventory deduction or Debit Note is issued until formally approved.' }}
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
        <div class="lg:col-span-2">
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

        <div class="md:col-span-2 lg:col-span-2">
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'سبب المرتجع الرئيسي' : 'Primary Return Reason' }} <span class="text-rose-500">*</span>
            </label>
            <input type="text" name="reason" value="{{ old('reason', $isEdit ? $purchaseReturn->reason : '') }}" placeholder="{{ $isAr ? 'مثال: تلف أثناء الشحن، رفض معمل الجودة، اختلاف المواصفات...' : 'e.g. Damaged shipment, QC rejection, wrong specifications...' }}" class="form-control text-xs w-full rounded-xl" required>
        </div>

        <div class="md:col-span-2 lg:col-span-2">
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'ملاحظات إضافية للمعتمد والمورد' : 'Additional Notes for Approver & Supplier' }}
            </label>
            <input type="text" name="notes" value="{{ old('notes', $isEdit ? $purchaseReturn->notes : '') }}" placeholder="{{ $isAr ? 'رقم بوليصة الإرجاع أو تفاصيل التسليم...' : 'Carrier RMA reference or pickup details...' }}" class="form-control text-xs w-full rounded-xl">
        </div>
    </div>
</div>

<!-- 2. Returnable Line Items -->
@if($selectedPo)
    <div class="card p-5 bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-[#15456E] rounded-2xl shadow-sm space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white m-0">
                    {{ $isAr ? 'البنود المستلمة والقابلة للإرجاع' : 'Received & Returnable Line Items' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0">
                    {{ $isAr ? 'أدخل الكمية المراد إرجاعها لكل بند (بحد أقصى الكمية المتبقية القابلة للإرجاع).' : 'Enter return quantity for one or more items (capped at remaining returnable qty).' }}
                </p>
            </div>
            <span class="badge badge-sky font-mono text-xs">{{ $selectedPo->po_number }} • {{ $selectedPo->supplier?->name }}</span>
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
                            <th class="min-w-[200px]">{{ $isAr ? 'الصنف' : 'Item' }}</th>
                            <th class="text-center">{{ $isAr ? 'مستلم' : 'Received' }}</th>
                            <th class="text-center">{{ $isAr ? 'مرتجع/معلق' : 'Ret / Pend' }}</th>
                            <th class="text-center">{{ $isAr ? 'المتاح للإرجاع' : 'Max Returnable' }}</th>
                            <th class="min-w-[160px]">{{ $isAr ? 'التشغيلة (Batch)' : 'Batch / Lot' }}</th>
                            <th class="min-w-[140px]">{{ $isAr ? 'حالة البضاعة' : 'Condition' }}</th>
                            <th class="text-center min-w-[100px]">{{ $isAr ? 'كمية المرتجع' : 'Return Qty' }}</th>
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
                            @endphp
                            <tr class="rtv-row {{ $maxRet <= 0 ? 'opacity-50' : '' }}">
                                <td>
                                    <input type="hidden" name="items[{{ $idx }}][purchase_order_item_id]" value="{{ $poItem->id }}">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $entry['item_name'] }}</div>
                                    <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400">
                                        {{ $entry['item_sku'] }} • {{ $entry['item_type'] === 'product' ? ($isAr ? 'منتج' : 'Product') : ($isAr ? 'خامة أولية' : 'Raw Material') }}
                                    </div>
                                </td>
                                <td class="text-center font-mono font-bold">{{ rtrim(rtrim(number_format($entry['received_qty'], 4), '0'), '.') }}</td>
                                <td class="text-center font-mono text-amber-600 dark:text-amber-400">
                                    {{ rtrim(rtrim(number_format($entry['approved_returned_qty'] + $entry['pending_return_qty'], 4), '0'), '.') }}
                                </td>
                                <td class="text-center font-mono font-black text-emerald-600 dark:text-emerald-400">
                                    {{ rtrim(rtrim(number_format($maxRet, 4), '0'), '.') }}
                                </td>
                                <td>
                                    @if($entry['item_type'] === 'product')
                                        <select name="items[{{ $idx }}][product_batch_id]" class="form-select text-xs w-full rounded-lg" {{ $maxRet <= 0 ? 'disabled' : '' }}>
                                            <option value="">{{ $isAr ? 'تلقائي (FEFO)' : 'Auto (FEFO)' }}</option>
                                            @foreach($entry['batches'] as $batch)
                                                <option value="{{ $batch->id }}" {{ (string) $oldProdBatch === (string) $batch->id ? 'selected' : '' }}>
                                                    {{ $batch->batch_number }} ({{ $isAr ? 'متاح' : 'Qty' }}: {{ $batch->current_qty }})
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        <select name="items[{{ $idx }}][raw_material_batch_id]" class="form-select text-xs w-full rounded-lg" {{ $maxRet <= 0 ? 'disabled' : '' }}>
                                            <option value="">{{ $isAr ? 'تلقائي (مرفوض/حجر أولاً)' : 'Auto (Rejected/Quarantine First)' }}</option>
                                            @foreach($entry['batches'] as $batch)
                                                <option value="{{ $batch->id }}" {{ (string) $oldRawBatch === (string) $batch->id ? 'selected' : '' }}>
                                                    {{ $batch->batch_number }} [{{ $batch->status->value ?? $batch->status }}] ({{ rtrim(rtrim(number_format((float) $batch->current_qty, 2), '0'), '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                </td>
                                <td>
                                    <select name="items[{{ $idx }}][condition]" class="form-select text-xs w-full rounded-lg" {{ $maxRet <= 0 ? 'disabled' : '' }}>
                                        @foreach(\App\Models\PurchaseReturnItem::CONDITIONS as $cKey => $cLabels)
                                            <option value="{{ $cKey }}" {{ $oldCond === $cKey ? 'selected' : '' }}>
                                                {{ $cLabels[$isAr ? 'ar' : 'en'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-center">
                                    <input type="number" step="{{ $entry['item_type'] === 'product' ? '1' : '0.01' }}" min="0" max="{{ $maxRet }}" name="items[{{ $idx }}][return_qty]" value="{{ $oldQty }}" oninput="recalcRtvTotals()" class="form-control text-xs text-center font-mono font-bold rounded-lg rtv-qty-input" {{ $maxRet <= 0 ? 'readonly' : '' }}>
                                </td>
                                <td class="text-end">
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

            <!-- Totals Box -->
            <div class="flex justify-end pt-3">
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

    document.addEventListener('DOMContentLoaded', recalcRtvTotals);
</script>
