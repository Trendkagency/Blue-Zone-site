@php
    $isEdit = isset($quotation) && $quotation !== null;
    $isAr = app()->getLocale() === 'ar';
    $quoteCurrSymbol = currency_symbol($isEdit ? ($quotation->currency ?? null) : null);
    $quoteCurrCode = $isEdit ? ($quotation->currency ?? currency_code()) : currency_code();
    $systemConfiguredVatRate = isset($configuredTaxRate)
        ? (float) $configuredTaxRate
        : (float) \App\Models\Setting::get('tax_percentage', 15.0);
    $defaultTaxEnabled = isset($taxEnabledDefault)
        ? (bool) $taxEnabledDefault
        : \App\Services\TaxService::isTaxEnabled();

    $initialVatEnabled = old('vat_enabled') !== null
        ? (bool) ((int) old('vat_enabled'))
        : ($isEdit ? ($quotation->vat_enabled !== false && ((float) ($quotation->vat_rate ?? 0) > 0 || (float) ($quotation->tax ?? 0) > 0 || $quotation->vat_enabled === true)) : ($defaultTaxEnabled && $systemConfiguredVatRate > 0));

    $initialVatMode = old('vat_mode', $isEdit ? ($quotation->vat_mode ?? \App\Models\Quotation::VAT_MODE_AFTER_DISCOUNT) : \App\Models\Quotation::VAT_MODE_AFTER_DISCOUNT);
    if (!in_array($initialVatMode, ['after_discount', 'before_discount', 'on_total'], true)) {
        $initialVatMode = 'after_discount';
    }

    $initialVatRate = old('vat_rate') !== null
        ? (float) old('vat_rate')
        : ($isEdit
            ? ($quotation->effectiveVatRate() > 0 ? $quotation->effectiveVatRate() : $systemConfiguredVatRate)
            : $systemConfiguredVatRate);

    $initialExtraType = old('extra_discount_type', $isEdit ? ($quotation->extra_discount_type ?? 'fixed') : 'fixed');
    $initialExtraValue = (float) old('extra_discount_value', $isEdit ? ($quotation->extra_discount_value ?? 0) : 0);

    $productPriceMap = $products->pluck('price', 'id')->map(fn ($p) => (float) $p)->all();

    $existingItems = old('items');
    if ($existingItems === null && $isEdit && $quotation->items->isNotEmpty()) {
        $existingItems = $quotation->items->map(fn ($it) => [
            'quotation_item_id' => $it->id,
            'use_current_price' => 0,
            'product_id' => $it->product_id,
            'item_name' => $it->item_name,
            'item_type' => $it->item_type ?? 'product',
            'quantity' => (int) $it->quantity,
            'unit_price' => (float) $it->unit_price,
            'discount_type' => $it->discount_type ?? 'fixed',
            'discount' => (float) (($it->discount_value ?? 0) > 0 ? $it->discount_value : $it->discount),
            'disc_2' => (float) ($it->disc_2 ?? 0),
        ])->toArray();
    }
    if (empty($existingItems)) {
        $existingItems = [[
            'quotation_item_id' => '',
            'use_current_price' => 0,
            'product_id' => '',
            'item_name' => '',
            'item_type' => 'product',
            'quantity' => 1,
            'unit_price' => 0,
            'discount_type' => 'fixed',
            'discount' => 0,
            'disc_2' => 0,
        ]];
    }

    $hasOutdatedProductPrices = false;
    if ($isEdit) {
        foreach ($existingItems as $chkItem) {
            $pid = $chkItem['product_id'] ?? null;
            if ($pid && isset($productPriceMap[$pid])) {
                if (abs((float) ($chkItem['unit_price'] ?? 0) - (float) $productPriceMap[$pid]) >= 0.01) {
                    $hasOutdatedProductPrices = true;
                    break;
                }
            }
        }
    }
@endphp

<!-- 1. Header Information & Client Details Card -->
<div class="card p-4 sm:p-6 bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-[#0E4A7A] rounded-2xl shadow-sm">
    <div class="flex items-center justify-between flex-wrap gap-3 pb-4 mb-5 border-b border-slate-100 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-200/80 dark:border-sky-500/20 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-file-invoice text-sm"></i>
            </div>
            <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white m-0">
                    {{ $isAr ? 'معلومات العرض والعميل' : 'Quotation & Customer Details' }}
                </h3>
                <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">
                    {{ $isAr ? 'مرجع العرض:' : 'Reference:' }}
                    <strong class="text-slate-800 dark:text-slate-200">{{ $isEdit ? $quotation->quotation_number : $nextQuoteNumber }}</strong>
                </span>
            </div>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold font-mono bg-slate-100 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
            <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
            {{ $isAr ? 'الحالة:' : 'Status:' }} {{ $isEdit ? $quotation->status : ($isAr ? 'مسودة مبدئية' : 'Draft') }}
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'اختيار عميل مسجل' : 'Existing Customer' }}
            </label>
            <select name="customer_id" id="clientSelect" class="form-select text-xs sm:text-sm w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl" onchange="autofillCustomerData(this)">
                <option value="">{{ $isAr ? '-- عميل جديد / إدخال يدوي --' : '-- Guest / Manual Entry --' }}</option>
                @php $selectedCustomerId = old('customer_id', $isEdit ? $quotation->customer_id : ''); @endphp
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" data-name="{{ $c->name }}" data-email="{{ $c->email }}" data-phone="{{ $c->phone }}" {{ (string) $selectedCustomerId === (string) $c->id ? 'selected' : '' }}>
                        {{ $c->name }} ({{ $c->phone ?: $c->email }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'اسم العميل / المستلم' : 'Client Full Name' }} <span class="text-rose-500">*</span>
            </label>
            <input type="text" name="customer_name" id="clientName" value="{{ old('customer_name', $isEdit ? $quotation->customer_name : '') }}" class="form-control text-xs sm:text-sm w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl" required>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'رقم الجوال' : 'Phone Number' }}
            </label>
            <input type="text" name="customer_phone" id="clientPhone" dir="ltr" value="{{ old('customer_phone', $isEdit ? $quotation->customer_phone : '') }}" class="form-control text-xs sm:text-sm w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl font-mono">
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'البريد الإلكتروني' : 'Email Address' }}
            </label>
            <input type="email" name="customer_email" id="clientEmail" dir="ltr" value="{{ old('customer_email', $isEdit ? $quotation->customer_email : '') }}" class="form-control text-xs sm:text-sm w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl">
        </div>

        <div class="sm:col-span-2 lg:col-span-2">
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'الشركة / المركز الطبي' : 'Company / Clinic Account' }}
            </label>
            <input type="text" name="company_name" value="{{ old('company_name', $isEdit ? $quotation->company_name : '') }}" placeholder="{{ $isAr ? 'مثال: عيادات أدفانسد كير' : 'e.g. Advanced Longevity Clinic' }}" class="form-control text-xs sm:text-sm w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl">
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'تاريخ الإصدار' : 'Issue Date' }} <span class="text-rose-500">*</span>
            </label>
            <input type="date" name="date" value="{{ old('date', $isEdit ? $quotation->date?->toDateString() : now()->toDateString()) }}" class="form-control text-xs sm:text-sm w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl font-mono" required>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'صالح حتى تاريخ' : 'Valid Until' }}
            </label>
            <input type="date" name="valid_until" value="{{ old('valid_until', $isEdit ? $quotation->valid_until?->toDateString() : now()->addDays(30)->toDateString()) }}" class="form-control text-xs sm:text-sm w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl font-mono">
        </div>
    </div>
</div>

<!-- 2. Dynamic Line Items Builder Card -->
<div class="card p-4 sm:p-6 bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-[#0E4A7A] rounded-2xl shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 mb-4 border-b border-slate-100 dark:border-slate-800">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-500 border border-indigo-200/80 dark:border-indigo-500/20 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-list-check text-sm"></i>
            </div>
            <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white m-0">
                    {{ $isAr ? 'بنود المنتجات والخدمات المسعرة' : 'Quotation Line Items' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0 mt-0.5">
                    {{ $isAr ? 'اختر التركيبات الصيدلانية أو الخدمات السريرية مع الكميات والخصومات (مبلغ أو نسبة %).' : 'Select products or services with quantities and per-item fixed or percentage (%) discounts.' }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap self-start sm:self-auto shrink-0">
            @if($isEdit && $hasOutdatedProductPrices)
                <button type="button" id="btnSyncCatalogPrices" onclick="syncAllCatalogPrices()" class="btn btn-outline btn-sm text-xs font-bold rounded-xl px-3 py-2 border-amber-400 text-amber-700 dark:text-amber-300 dark:border-amber-500/60 hover:bg-amber-50 dark:hover:bg-amber-950/40">
                    <i class="fa-solid fa-arrows-rotate mr-1 ml-1"></i>
                    {{ $isAr ? 'تحديث للأسعار الحالية' : 'Sync Current Prices' }}
                </button>
            @endif
            <button type="button" onclick="addNewLineItem()" class="btn btn-secondary btn-sm text-xs font-bold text-primary rounded-xl px-3.5 py-2">
                <i class="fa-solid fa-plus mr-1 ml-1"></i>
                {{ $isAr ? 'إضافة بند آخر' : 'Add Item' }}
            </button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200/80 dark:border-[#0E4A7A]/70">
        <table class="table w-full text-start bz-quote-table" id="quoteItemsTable">
            <thead class="bg-slate-50 dark:bg-[#041E34] border-b border-slate-200/80 dark:border-[#0E4A7A] text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                <tr>
                    <th class="py-3 px-3 text-start min-w-[230px]">{{ $isAr ? 'المنتج أو الخدمة' : 'Product / Service' }}</th>
                    <th class="py-3 px-2.5 text-start min-w-[110px]">{{ $isAr ? 'النوع' : 'Type' }}</th>
                    <th class="py-3 px-2 text-center min-w-[82px]">{{ $isAr ? 'الكمية' : 'Qty' }}</th>
                    <th class="py-3 px-2.5 text-end min-w-[115px]">{{ $isAr ? 'سعر الوحدة' : 'Unit Price' }}</th>
                    <th class="py-3 px-2.5 text-end min-w-[175px]">{{ $isAr ? 'خصم 1 (مبلغ / %)' : 'Disc. 1 (Amt / %)' }}</th>
                    <th class="py-3 px-2 text-center min-w-[90px]">{{ $isAr ? 'خصم 2 (%)' : 'Disc. 2 (%)' }}</th>
                    <th class="py-3 px-3 text-end min-w-[120px]">{{ $isAr ? 'المجموع' : 'Line Total' }}</th>
                    <th class="py-3 px-2 text-center w-10"></th>
                </tr>
            </thead>
            <tbody id="lineItemsContainer" class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                @foreach($existingItems as $idx => $rowItem)
                    @php
                        $rowQty = (int) ($rowItem['quantity'] ?? 1);
                        $rowPrice = (float) ($rowItem['unit_price'] ?? 0);
                        $rowProductId = $rowItem['product_id'] ?? '';
                        $isProductLocked = !empty($rowProductId);
                        $rowCatalogPrice = ($isProductLocked && isset($productPriceMap[$rowProductId])) ? (float) $productPriceMap[$rowProductId] : null;
                        $isPriceDiff = $isEdit && $isProductLocked && $rowCatalogPrice !== null && abs($rowPrice - $rowCatalogPrice) >= 0.01;
                        $rowDiscType = ($rowItem['discount_type'] ?? 'fixed') === 'percentage' ? 'percentage' : 'fixed';
                        $rowDiscVal = (float) ($rowItem['discount'] ?? 0);
                        $rowDisc2 = min(100, max(0, (float) ($rowItem['disc_2'] ?? 0)));
                        $rowGross = $rowQty * $rowPrice;
                        $rowDisc1Amt = $rowDiscType === 'percentage'
                            ? round($rowGross * (min(100, $rowDiscVal) / 100), 2)
                            : min($rowDiscVal, $rowGross);
                        $rowAfterDisc1 = max(0, $rowGross - $rowDisc1Amt);
                        $rowDisc2Amt = $rowDisc2 > 0 ? round($rowAfterDisc1 * ($rowDisc2 / 100), 2) : 0;
                        $rowDiscAmt = round($rowDisc1Amt + $rowDisc2Amt, 2);
                        $rowTotal = max(0, round($rowAfterDisc1 - $rowDisc2Amt, 2));
                    @endphp
                    <tr class="line-item-row hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors" data-index="{{ $idx }}">
                        <td class="py-2.5 px-3">
                            <input type="hidden" name="items[{{ $idx }}][quotation_item_id]" value="{{ $rowItem['quotation_item_id'] ?? '' }}" class="item-qid-input">
                            <input type="hidden" name="items[{{ $idx }}][use_current_price]" value="{{ !empty($rowItem['use_current_price']) ? '1' : '0' }}" class="item-use-current-price-input">
                            <select name="items[{{ $idx }}][product_id]" class="form-select text-xs w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg product-dropdown" onchange="onProductSelect(this)">
                                <option value="">{{ $isAr ? '-- اختر منتجاً أو خدمة --' : '-- Choose Product/Service --' }}</option>
                                @foreach($products as $prod)
                                    <option value="{{ $prod->id }}" data-name="{{ $prod->name_en }}" data-price="{{ $prod->price }}" data-type="{{ $prod->type ?? 'product' }}" data-sku="{{ $prod->sku }}" {{ (string) $rowProductId === (string) $prod->id ? 'selected' : '' }}>
                                        {{ $isAr ? ($prod->name_ar ?? $prod->name_en) : $prod->name_en }} ({{ $prod->sku }}) - @currency($prod->price)
                                    </option>
                                @endforeach
                            </select>
                            <input type="text" name="items[{{ $idx }}][item_name]" value="{{ $rowItem['item_name'] ?? '' }}" class="form-control text-xs w-full mt-1.5 bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg item-name-input" placeholder="{{ $isAr ? 'اسم البند في العرض...' : 'Item description in quotation...' }}" required>
                        </td>
                        <td class="py-2.5 px-2.5">
                            <select name="items[{{ $idx }}][item_type]" class="form-select text-xs w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg item-type-select">
                                <option value="product" {{ ($rowItem['item_type'] ?? 'product') === 'product' ? 'selected' : '' }}>{{ $isAr ? 'منتج' : 'Product' }}</option>
                                <option value="service" {{ ($rowItem['item_type'] ?? 'product') === 'service' ? 'selected' : '' }}>{{ $isAr ? 'خدمة' : 'Service' }}</option>
                            </select>
                        </td>
                        <td class="py-2.5 px-2 text-center">
                            <input type="number" name="items[{{ $idx }}][quantity]" min="1" value="{{ $rowQty }}" class="form-control text-xs text-center w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono font-bold item-qty-input" oninput="recalcRow(this)" required>
                        </td>
                        <td class="py-2.5 px-2.5 text-end">
                            <div class="relative flex items-center">
                                <input type="number" step="0.01" name="items[{{ $idx }}][unit_price]" min="0" value="{{ number_format($rowPrice, 2, '.', '') }}"
                                    class="form-control text-xs text-end w-full rounded-lg font-mono font-bold item-price-input {{ $isProductLocked ? 'bg-slate-100 dark:bg-[#031827] border-slate-200 dark:border-[#15456E] text-slate-700 dark:text-slate-200 cursor-not-allowed ps-7' : 'bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white' }}"
                                    {{ $isProductLocked ? 'readonly' : '' }}
                                    title="{{ $isProductLocked ? ($isAr ? 'سعر المنتج مقفول وفق السعر الرسمي للكتالوج — استخدم خصم 1 أو خصم 2 للتعديل' : 'Locked to official catalog price — use Disc. 1 or Disc. 2') : ($isAr ? 'أدخل سعر الخدمة اليدوي' : 'Enter manual service unit price') }}"
                                    oninput="recalcRow(this)" required>
                                <span class="item-price-lock-icon absolute start-2.5 text-[10px] text-slate-400 dark:text-sky-400/80 pointer-events-none {{ $isProductLocked ? '' : 'hidden' }}" title="{{ $isAr ? 'سعر مقفول من الكتالوج' : 'Locked catalog price' }}">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                            </div>
                            <div class="item-price-diff-hint text-[10px] font-mono text-amber-600 dark:text-amber-400 mt-0.5 {{ $isPriceDiff ? '' : 'hidden' }}">
                                @if($isPriceDiff)
                                    {{ $isAr ? 'الحالي:' : 'Now:' }} {{ number_format($rowCatalogPrice, 2) }} {{ $quoteCurrSymbol }}
                                @endif
                            </div>
                        </td>
                        <td class="py-2.5 px-2.5 text-end">
                            <input type="hidden" name="items[{{ $idx }}][discount_type]" value="{{ $rowDiscType }}" class="item-discount-type-input">
                            <div class="flex items-center justify-end gap-1">
                                <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-100/80 dark:bg-[#041E34] p-0.5 shrink-0">
                                    <button type="button" onclick="setItemDiscountType(this, 'fixed')" class="item-disc-btn-fixed px-1.5 py-1 text-[10px] font-bold rounded-md transition {{ $rowDiscType === 'fixed' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400' }}">
                                        {{ $quoteCurrCode }}
                                    </button>
                                    <button type="button" onclick="setItemDiscountType(this, 'percentage')" class="item-disc-btn-pct px-1.5 py-1 text-[10px] font-bold rounded-md transition {{ $rowDiscType === 'percentage' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400' }}">
                                        %
                                    </button>
                                </div>
                                <input type="number" step="0.01" name="items[{{ $idx }}][discount]" min="0" value="{{ number_format($rowDiscVal, 2, '.', '') }}" class="form-control text-xs text-end w-20 bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono item-discount-input" oninput="recalcRow(this)">
                            </div>
                            <div dir="ltr" class="item-discount-hint text-[10px] font-mono text-rose-500 mt-0.5 {{ ($rowDiscType === 'percentage' && $rowDiscAmt > 0) ? '' : 'hidden' }}">
                                -{{ number_format($rowDiscAmt, 2) }} {{ $quoteCurrSymbol }}
                            </div>
                        </td>
                        <td class="py-2.5 px-2 text-center">
                            <input type="number" step="0.01" name="items[{{ $idx }}][disc_2]" min="0" max="100" value="{{ number_format($rowDisc2, 2, '.', '') }}" class="form-control text-xs text-center w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono item-disc2-input" oninput="recalcRow(this)">
                        </td>
                        <td class="py-2.5 px-3 text-end font-mono font-black text-sm text-slate-900 dark:text-white">
                            <span dir="ltr" class="line-total-display inline-block tabular-nums">{{ number_format($rowTotal, 2) }} {{ $quoteCurrSymbol }}</span>
                        </td>
                        <td class="py-2.5 px-2 text-center">
                            <button type="button" onclick="removeLineItem(this)" class="text-rose-500 hover:text-rose-700 p-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30 transition text-sm" title="Remove">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Grand Summary Box with Simple Real-Time Total Discount -->
    <div class="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row items-stretch lg:items-start justify-between gap-4">
        <div>
            <button type="button" onclick="addNewLineItem()" class="btn btn-secondary btn-sm text-xs font-bold text-primary rounded-xl px-3.5 py-2">
                <i class="fa-solid fa-plus mr-1 ml-1"></i>
                {{ $isAr ? 'إضافة بند جديد' : 'Add Another Item' }}
            </button>
        </div>

        <div class="w-full sm:w-[27rem] max-w-full lg:ms-auto space-y-2.5 bg-slate-50/90 dark:bg-slate-900/50 p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-slate-800 text-xs shadow-xs overflow-hidden">
            <div class="flex justify-between items-center text-slate-600 dark:text-slate-400">
                <span>{{ $isAr ? 'المجموع الفرعي:' : 'Subtotal:' }}</span>
                <span dir="ltr" class="font-bold font-mono tabular-nums text-slate-900 dark:text-white" id="summarySubtotal">0.00 {{ $quoteCurrSymbol }}</span>
            </div>

            <div class="flex justify-between items-center text-slate-600 dark:text-slate-400" id="lineDiscountSummaryRow" style="display: none;">
                <span>{{ $isAr ? 'خصومات البنود:' : 'Item Discounts:' }}</span>
                <span dir="ltr" class="font-bold font-mono tabular-nums text-rose-500" id="summaryLineDiscount">-0.00 {{ $quoteCurrSymbol }}</span>
            </div>

            <!-- Simple Quotation Total Discount Control -->
            <div class="pt-2 border-t border-dashed border-slate-200 dark:border-slate-700/80 space-y-2">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <span class="font-semibold text-slate-700 dark:text-slate-300 min-w-0">
                        {{ $isAr ? 'خصم إضافي على العرض:' : 'Quotation Discount:' }}
                    </span>
                    <div class="flex items-center gap-1.5 flex-wrap justify-end min-w-0">
                        <input type="hidden" name="extra_discount_type" id="extraDiscountTypeInput" value="{{ $initialExtraType }}">
                        <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#041E34] p-0.5 shrink-0">
                            <button type="button" id="btnDiscTypeFixed" onclick="setExtraDiscountType('fixed')" class="px-2 py-1 text-[10px] font-bold rounded-md transition {{ $initialExtraType === 'fixed' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400' }}">
                                {{ $quoteCurrCode }}
                            </button>
                            <button type="button" id="btnDiscTypePct" onclick="setExtraDiscountType('percentage')" class="px-2 py-1 text-[10px] font-bold rounded-md transition {{ $initialExtraType === 'percentage' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400' }}">
                                %
                            </button>
                        </div>
                        <input type="number" step="0.01" min="0" name="extra_discount_value" id="extraDiscountValueInput" value="{{ $initialExtraValue > 0 ? number_format($initialExtraValue, 2, '.', '') : '0.00' }}" oninput="recalcGrandTotals()" class="form-control text-xs text-end w-20 sm:w-24 min-w-0 py-1 px-2 bg-white dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono font-bold">
                        <button type="button" id="btnRemoveExtraDiscount" onclick="removeExtraDiscount()" title="{{ $isAr ? 'إزالة الخصم فوراً' : 'Remove discount' }}" class="w-6 h-6 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800/50 items-center justify-center transition {{ $initialExtraValue > 0 ? 'inline-flex' : 'hidden' }}">
                            <i class="fa-solid fa-xmark text-[11px]"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex justify-between items-center text-slate-600 dark:text-slate-400 pt-1">
                <span>{{ $isAr ? 'إجمالي الخصم:' : 'Discount Total:' }}</span>
                <span dir="ltr" class="font-bold font-mono tabular-nums text-rose-600 dark:text-rose-400" id="summaryDiscount">-0.00 {{ $quoteCurrSymbol }}</span>
            </div>

            <!-- Optional Configurable VAT Control Panel -->
            <div class="pt-2.5 mt-1 border-t border-dashed border-slate-200 dark:border-slate-700/80 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="vatEnabledToggle" class="inline-flex items-center gap-2 cursor-pointer select-none font-bold text-slate-700 dark:text-slate-200">
                        <input type="hidden" name="vat_enabled" value="0">
                        <input type="checkbox" name="vat_enabled" id="vatEnabledToggle" value="1" {{ $initialVatEnabled ? 'checked' : '' }} onchange="onVatToggleChange()" class="w-4 h-4 rounded accent-sky-600 cursor-pointer">
                        <span>{{ $isAr ? 'تفعيل ضريبة القيمة المضافة (VAT)' : 'Enable VAT' }}</span>
                    </label>
                    <div id="vatRateControlWrap" class="flex items-center gap-1 {{ $initialVatEnabled ? '' : 'opacity-45 pointer-events-none' }}">
                        <input type="number" step="0.01" min="0" max="100" name="vat_rate" id="vatRateInput" value="{{ number_format($initialVatRate, 2, '.', '') }}" oninput="recalcGrandTotals()" class="form-control text-xs text-end w-20 py-1 px-2 bg-white dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono font-bold">
                        <span class="font-bold text-slate-500 dark:text-slate-400">%</span>
                    </div>
                </div>

                <div id="vatModeControlWrap" class="space-y-1.5 {{ $initialVatEnabled ? '' : 'hidden' }}">
                    <input type="hidden" name="vat_mode" id="vatModeInput" value="{{ $initialVatMode }}">
                    <div class="grid grid-cols-3 gap-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#041E34] p-1">
                        <button type="button" id="btnVatModeAfter" onclick="setVatMode('after_discount')" class="px-2 py-1.5 text-[10px] font-bold rounded-lg transition text-center {{ $initialVatMode === 'after_discount' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            {{ $isAr ? 'بعد الخصم' : 'After Disc.' }}
                        </button>
                        <button type="button" id="btnVatModeBefore" onclick="setVatMode('before_discount')" class="px-2 py-1.5 text-[10px] font-bold rounded-lg transition text-center {{ $initialVatMode === 'before_discount' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            {{ $isAr ? 'قبل الخصم' : 'Before Disc.' }}
                        </button>
                        <button type="button" id="btnVatModeOnTotal" onclick="setVatMode('on_total')" class="px-2 py-1.5 text-[10px] font-bold rounded-lg transition text-center {{ $initialVatMode === 'on_total' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            {{ $isAr ? 'على الإجمالي' : 'On Net Total' }}
                        </button>
                    </div>
                    <p id="vatModeHelpText" class="text-[10px] leading-snug text-slate-500 dark:text-slate-400 m-0"></p>
                </div>

                <div class="flex justify-between items-center text-slate-600 dark:text-slate-400 pt-0.5">
                    <span id="summaryTaxLabel">{{ $isAr ? 'ضريبة القيمة المضافة:' : 'VAT:' }}</span>
                    <span dir="ltr" class="font-bold font-mono tabular-nums text-slate-900 dark:text-white" id="summaryTax">0.00 {{ $quoteCurrSymbol }}</span>
                </div>
            </div>

            <div class="flex justify-between items-center text-sm font-black border-t border-slate-200 dark:border-slate-700 pt-2.5 text-slate-900 dark:text-white">
                <span>{{ $isAr ? 'الإجمالي النهائي:' : 'Grand Total:' }}</span>
                <span dir="ltr" class="text-base text-primary font-mono tabular-nums" id="summaryGrandTotal">0.00 {{ $quoteCurrSymbol }}</span>
            </div>
        </div>
    </div>
</div>

<!-- 3. Terms & Clinical Conditions Card -->
<div class="card p-4 sm:p-6 bg-white dark:bg-[#062B49] border border-slate-200/90 dark:border-[#0E4A7A] rounded-2xl shadow-sm">
    <div class="flex items-center gap-3 pb-3 mb-4 border-b border-slate-100 dark:border-slate-800">
        <div class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-500 border border-amber-200/80 dark:border-amber-500/20 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-signature text-sm"></i>
        </div>
        <h3 class="text-base font-black text-slate-900 dark:text-white m-0">
            {{ $isAr ? 'الشروط التعاقدية والملاحظات' : 'Terms, Conditions & Notes' }}
        </h3>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'شروط وأحكام العرض (تظهر في العرض المطبوع)' : 'Terms & Conditions (Visible to Client)' }}
            </label>
            <textarea name="terms_conditions" rows="3" class="form-control text-xs w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl">{{ old('terms_conditions', $isEdit ? ($quotation->terms_conditions ?? '') : ("1. الأسعار سارية لمدة 30 يوماً من تاريخ الإصدار.\n2. تشمل الأسعار ضريبة القيمة المضافة " . \App\Services\TaxService::formatRate() . "%.\n3. التسليم مجاني للمراكز والعيادات في مدينة الرياض.")) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                {{ $isAr ? 'ملاحظات داخلية لفريق المبيعات' : 'Internal Sales Notes' }}
            </label>
            <textarea name="notes" rows="3" placeholder="{{ $isAr ? 'ملاحظات خاصة بمتابعة الصفقة أو مواعيد الزيارات...' : 'Internal negotiation context...' }}" class="form-control text-xs w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-xl">{{ old('notes', $isEdit ? ($quotation->notes ?? '') : '') }}</textarea>
        </div>
    </div>
</div>

<!-- Form Submit Buttons -->
<div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-1 pb-4">
    <a href="{{ $isEdit ? route('admin.sales.quotations.show', $quotation->id) : route('admin.sales.quotations.index') }}" class="btn btn-neutral text-xs sm:text-sm font-semibold rounded-xl px-5 py-2.5 text-center justify-center">
        {{ $isAr ? 'إلغاء' : 'Cancel' }}
    </a>
    <button type="submit" class="btn btn-primary text-xs sm:text-sm font-bold shadow-md rounded-xl px-6 py-2.5 justify-center">
        <i class="fa-solid fa-file-circle-check mr-1.5 ml-1.5"></i>
        {{ $isEdit ? ($isAr ? 'حفظ التعديلات' : 'Save Quotation Changes') : ($isAr ? 'حفظ وإصدار عرض السعر' : 'Save & Issue Quotation') }}
    </button>
</div>

@pushOnce('styles')
<style>
    .bz-quote-table td {
        vertical-align: middle;
    }
    @media (max-width: 1023px) {
        .bz-quote-table {
            min-width: 100% !important;
        }
        .bz-quote-table thead {
            display: none;
        }
        .bz-quote-table tbody,
        .bz-quote-table tr.line-item-row {
            display: block;
            width: 100%;
        }
        .bz-quote-table tr.line-item-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
            padding: 0.9rem;
            border-bottom: 2px solid rgba(148, 163, 184, 0.25);
        }
        .bz-quote-table tr.line-item-row td {
            display: block;
            padding: 0;
            border: 0;
            width: 100%;
            text-align: start !important;
        }
        .bz-quote-table tr.line-item-row td:nth-child(1),
        .bz-quote-table tr.line-item-row td:nth-child(5) {
            grid-column: span 2 / span 2;
        }
        .bz-quote-table tr.line-item-row td:nth-child(7) {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 0.35rem;
        }
        .bz-quote-table tr.line-item-row td:nth-child(7)::before {
            content: "{{ $isAr ? 'المجموع:' : 'Total:' }}";
            font-size: 0.7rem;
            font-weight: 700;
            color: #64748b;
        }
        .bz-quote-table tr.line-item-row td:nth-child(8) {
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }
    }
</style>
@endPushOnce

<script>
    let rowIndex = {{ count($existingItems) }};
    const quoteCurrencyCode = @json($quoteCurrCode);
    const quoteCurrencySymbol = @json($quoteCurrSymbol);
    const systemConfiguredVatRate = {{ json_encode((float) $systemConfiguredVatRate) }};
    const isArabicLocale = {{ $isAr ? 'true' : 'false' }};

    const vatModeDescriptions = {
        after_discount: isArabicLocale
            ? 'أفضل ممارسة: تُحسب الضريبة على الصافي بعد طرح خصم البنود وخصم العرض الإضافي.'
            : 'Best Practice: VAT is calculated on net after all item & quotation discounts.',
        before_discount: isArabicLocale
            ? 'تُحسب الضريبة على إجمالي المجموع الفرعي قبل أي خصومات، ثم تُطرح الخصومات.'
            : 'VAT is calculated on original gross subtotal before discounts are subtracted.',
        on_total: isArabicLocale
            ? 'تُحسب الضريبة على صافي البنود بعد (خصم 1 و 2)، ثم يُخصم خصم العرض من الإجمالي بعد الضريبة.'
            : 'VAT applies to net items total (after Disc. 1 & 2), then quotation discount deducts from post-VAT total.'
    };

    function autofillCustomerData(select) {
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return;
        document.getElementById('clientName').value = opt.getAttribute('data-name') || '';
        document.getElementById('clientEmail').value = opt.getAttribute('data-email') || '';
        document.getElementById('clientPhone').value = opt.getAttribute('data-phone') || '';
    }

    function setRowPriceLockState(row, locked) {
        const priceInput = row.querySelector('.item-price-input');
        const lockIcon = row.querySelector('.item-price-lock-icon');
        if (!priceInput) return;

        if (locked) {
            priceInput.readOnly = true;
            priceInput.classList.remove('bg-slate-50', 'dark:bg-[#041E34]', 'border-slate-200', 'dark:border-[#0E4A7A]', 'text-slate-900', 'dark:text-white');
            priceInput.classList.add('bg-slate-100', 'dark:bg-[#031827]', 'border-slate-200', 'dark:border-[#15456E]', 'text-slate-700', 'dark:text-slate-200', 'cursor-not-allowed', 'ps-7');
            priceInput.title = isArabicLocale
                ? 'سعر المنتج مقفول وفق السعر الرسمي للكتالوج — استخدم خصم 1 أو خصم 2 للتعديل'
                : 'Locked to official catalog price — use Disc. 1 or Disc. 2';
            if (lockIcon) lockIcon.classList.remove('hidden');
        } else {
            priceInput.readOnly = false;
            priceInput.classList.remove('bg-slate-100', 'dark:bg-[#031827]', 'dark:border-[#15456E]', 'text-slate-700', 'dark:text-slate-200', 'cursor-not-allowed', 'ps-7');
            priceInput.classList.add('bg-slate-50', 'dark:bg-[#041E34]', 'border-slate-200', 'dark:border-[#0E4A7A]', 'text-slate-900', 'dark:text-white');
            priceInput.title = isArabicLocale ? 'أدخل سعر الخدمة اليدوي' : 'Enter manual service unit price';
            if (lockIcon) lockIcon.classList.add('hidden');
        }
    }

    function onProductSelect(select) {
        const opt = select.options[select.selectedIndex];
        const row = select.closest('.line-item-row');
        if (!row) return;

        const nameInput = row.querySelector('.item-name-input');
        const priceInput = row.querySelector('.item-price-input');
        const typeSelect = row.querySelector('.item-type-select');
        const qidInput = row.querySelector('.item-qid-input');
        const useCurrentInput = row.querySelector('.item-use-current-price-input');
        const diffHint = row.querySelector('.item-price-diff-hint');

        if (!opt || !opt.value) {
            setRowPriceLockState(row, false);
            if (qidInput) qidInput.value = '';
            if (useCurrentInput) useCurrentInput.value = '0';
            if (diffHint) {
                diffHint.innerText = '';
                diffHint.classList.add('hidden');
            }
            recalcRow(priceInput);
            return;
        }

        if (nameInput) nameInput.value = opt.getAttribute('data-name') || '';
        if (priceInput) priceInput.value = parseFloat(opt.getAttribute('data-price') || 0).toFixed(2);
        if (typeSelect) typeSelect.value = opt.getAttribute('data-type') || 'product';
        if (useCurrentInput) useCurrentInput.value = '1';
        if (diffHint) {
            diffHint.innerText = '';
            diffHint.classList.add('hidden');
        }

        setRowPriceLockState(row, true);
        recalcRow(priceInput);
    }

    function syncAllCatalogPrices() {
        document.querySelectorAll('.line-item-row').forEach(row => {
            const select = row.querySelector('.product-dropdown');
            const priceInput = row.querySelector('.item-price-input');
            const useCurrentInput = row.querySelector('.item-use-current-price-input');
            const diffHint = row.querySelector('.item-price-diff-hint');
            if (!select || !select.value || !priceInput) return;

            const opt = select.options[select.selectedIndex];
            if (!opt) return;

            const catalogPrice = parseFloat(opt.getAttribute('data-price') || 0);
            priceInput.value = catalogPrice.toFixed(2);
            if (useCurrentInput) useCurrentInput.value = '1';
            if (diffHint) {
                diffHint.innerText = '';
                diffHint.classList.add('hidden');
            }
            setRowPriceLockState(row, true);
            recalcRow(priceInput);
        });

        const syncBtn = document.getElementById('btnSyncCatalogPrices');
        if (syncBtn) syncBtn.classList.add('hidden');
    }

    function setItemDiscountType(btn, type) {
        const row = btn.closest('.line-item-row');
        if (!row) return;

        const typeInput = row.querySelector('.item-discount-type-input');
        const btnFixed = row.querySelector('.item-disc-btn-fixed');
        const btnPct = row.querySelector('.item-disc-btn-pct');

        if (typeInput) typeInput.value = type;

        const activeCls = 'px-1.5 py-1 text-[10px] font-bold rounded-md transition bg-sky-600 text-white shadow-xs';
        const idleCls = 'px-1.5 py-1 text-[10px] font-bold rounded-md transition text-slate-500 hover:text-slate-800 dark:text-slate-400';

        if (type === 'percentage') {
            if (btnPct) btnPct.className = 'item-disc-btn-pct ' + activeCls;
            if (btnFixed) btnFixed.className = 'item-disc-btn-fixed ' + idleCls;
        } else {
            if (btnFixed) btnFixed.className = 'item-disc-btn-fixed ' + activeCls;
            if (btnPct) btnPct.className = 'item-disc-btn-pct ' + idleCls;
        }

        recalcRow(btn);
    }

    function computeRowNumbers(row) {
        const qty = parseFloat(row.querySelector('.item-qty-input')?.value) || 0;
        const price = parseFloat(row.querySelector('.item-price-input')?.value) || 0;
        const lineGross = Math.max(0, qty * price);

        const discType = row.querySelector('.item-discount-type-input')?.value || 'fixed';
        let discVal = Math.max(0, parseFloat(row.querySelector('.item-discount-input')?.value) || 0);
        let disc2Pct = Math.min(100, Math.max(0, parseFloat(row.querySelector('.item-disc2-input')?.value) || 0));

        let disc1Amount = 0;
        if (discType === 'percentage') {
            if (discVal > 100) discVal = 100;
            disc1Amount = Math.round(lineGross * (discVal / 100) * 100) / 100;
        } else {
            disc1Amount = Math.round(Math.min(discVal, lineGross) * 100) / 100;
        }

        const afterDisc1 = Math.max(0, Math.round((lineGross - disc1Amount) * 100) / 100);
        const disc2Amount = disc2Pct > 0 ? Math.round(afterDisc1 * (disc2Pct / 100) * 100) / 100 : 0;
        const discAmount = Math.round((disc1Amount + disc2Amount) * 100) / 100;
        const lineTotal = Math.max(0, Math.round((afterDisc1 - disc2Amount) * 100) / 100);
        return { lineGross, discType, discAmount, lineTotal };
    }

    function recalcRow(el) {
        const row = el.closest('.line-item-row');
        if (!row) return;

        const { discType, discAmount, lineTotal } = computeRowNumbers(row);
        const totalEl = row.querySelector('.line-total-display');
        if (totalEl) totalEl.innerText = lineTotal.toFixed(2) + ' ' + quoteCurrencySymbol;

        const hintEl = row.querySelector('.item-discount-hint');
        if (hintEl) {
            if (discType === 'percentage' && discAmount > 0) {
                hintEl.innerText = '-' + discAmount.toFixed(2) + ' ' + quoteCurrencySymbol;
                hintEl.classList.remove('hidden');
            } else {
                hintEl.classList.add('hidden');
            }
        }

        recalcGrandTotals();
    }

    function setExtraDiscountType(type) {
        document.getElementById('extraDiscountTypeInput').value = type;
        const btnFixed = document.getElementById('btnDiscTypeFixed');
        const btnPct = document.getElementById('btnDiscTypePct');

        if (type === 'percentage') {
            btnPct.className = 'px-2 py-1 text-[10px] font-bold rounded-md transition bg-sky-600 text-white shadow-xs';
            btnFixed.className = 'px-2 py-1 text-[10px] font-bold rounded-md transition text-slate-500 hover:text-slate-800 dark:text-slate-400';
        } else {
            btnFixed.className = 'px-2 py-1 text-[10px] font-bold rounded-md transition bg-sky-600 text-white shadow-xs';
            btnPct.className = 'px-2 py-1 text-[10px] font-bold rounded-md transition text-slate-500 hover:text-slate-800 dark:text-slate-400';
        }
        recalcGrandTotals();
    }

    function removeExtraDiscount() {
        const valInput = document.getElementById('extraDiscountValueInput');
        if (valInput) valInput.value = '0.00';
        recalcGrandTotals();
    }

    function onVatToggleChange() {
        const toggle = document.getElementById('vatEnabledToggle');
        const rateWrap = document.getElementById('vatRateControlWrap');
        const modeWrap = document.getElementById('vatModeControlWrap');
        const rateInput = document.getElementById('vatRateInput');
        const enabled = !!(toggle && toggle.checked);

        if (rateWrap) {
            rateWrap.classList.toggle('opacity-45', !enabled);
            rateWrap.classList.toggle('pointer-events-none', !enabled);
        }
        if (modeWrap) {
            modeWrap.classList.toggle('hidden', !enabled);
        }
        if (enabled && rateInput && (parseFloat(rateInput.value) || 0) <= 0 && systemConfiguredVatRate > 0) {
            rateInput.value = systemConfiguredVatRate.toFixed(2);
        }

        recalcGrandTotals();
    }

    function setVatMode(mode) {
        const input = document.getElementById('vatModeInput');
        if (input) input.value = mode;

        const activeCls = 'px-2 py-1.5 text-[10px] font-bold rounded-lg transition text-center bg-sky-600 text-white shadow-xs';
        const idleCls = 'px-2 py-1.5 text-[10px] font-bold rounded-lg transition text-center text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800';

        const btnAfter = document.getElementById('btnVatModeAfter');
        const btnBefore = document.getElementById('btnVatModeBefore');
        const btnOnTotal = document.getElementById('btnVatModeOnTotal');

        if (btnAfter) btnAfter.className = mode === 'after_discount' ? activeCls : idleCls;
        if (btnBefore) btnBefore.className = mode === 'before_discount' ? activeCls : idleCls;
        if (btnOnTotal) btnOnTotal.className = mode === 'on_total' ? activeCls : idleCls;

        const helpEl = document.getElementById('vatModeHelpText');
        if (helpEl) helpEl.innerText = vatModeDescriptions[mode] || vatModeDescriptions.after_discount;

        recalcGrandTotals();
    }

    function formatVatRateDisplay(rate) {
        const s = (Math.round(rate * 100) / 100).toFixed(2).replace(/\.?0+$/, '');
        return s === '' ? '0' : s;
    }

    function recalcGrandTotals() {
        let subtotal = 0;
        let lineDiscountTotal = 0;

        document.querySelectorAll('.line-item-row').forEach(row => {
            const { lineGross, discAmount } = computeRowNumbers(row);
            subtotal += lineGross;
            lineDiscountTotal += discAmount;
        });

        subtotal = Math.round(Math.max(0, subtotal) * 100) / 100;
        lineDiscountTotal = Math.round(Math.min(subtotal, Math.max(0, lineDiscountTotal)) * 100) / 100;
        const netAfterLines = Math.round(Math.max(0, subtotal - lineDiscountTotal) * 100) / 100;

        const extraType = document.getElementById('extraDiscountTypeInput')?.value || 'fixed';
        let extraVal = Math.max(0, parseFloat(document.getElementById('extraDiscountValueInput')?.value) || 0);
        if (extraType === 'percentage' && extraVal > 100) extraVal = 100;

        const vatEnabled = !!document.getElementById('vatEnabledToggle')?.checked;
        const vatMode = document.getElementById('vatModeInput')?.value || 'after_discount';
        const vatRate = vatEnabled
            ? Math.round(Math.min(100, Math.max(0, parseFloat(document.getElementById('vatRateInput')?.value) || 0)) * 100) / 100
            : 0;

        let extraAmount = 0;
        let totalDiscount = 0;
        let tax = 0;
        let grandTotal = 0;

        if (!vatEnabled || vatRate <= 0) {
            extraAmount = extraType === 'percentage'
                ? Math.round(netAfterLines * (extraVal / 100) * 100) / 100
                : Math.round(Math.min(extraVal, netAfterLines) * 100) / 100;
            totalDiscount = Math.round((lineDiscountTotal + extraAmount) * 100) / 100;
            tax = 0;
            grandTotal = Math.round(Math.max(0, netAfterLines - extraAmount) * 100) / 100;
        } else if (vatMode === 'on_total') {
            tax = Math.round(netAfterLines * (vatRate / 100) * 100) / 100;
            const totalWithVat = Math.round((netAfterLines + tax) * 100) / 100;
            extraAmount = extraType === 'percentage'
                ? Math.round(totalWithVat * (extraVal / 100) * 100) / 100
                : Math.round(Math.min(extraVal, totalWithVat) * 100) / 100;
            totalDiscount = Math.round((lineDiscountTotal + extraAmount) * 100) / 100;
            grandTotal = Math.round(Math.max(0, totalWithVat - extraAmount) * 100) / 100;
        } else if (vatMode === 'before_discount') {
            extraAmount = extraType === 'percentage'
                ? Math.round(netAfterLines * (extraVal / 100) * 100) / 100
                : Math.round(Math.min(extraVal, netAfterLines) * 100) / 100;
            totalDiscount = Math.round((lineDiscountTotal + extraAmount) * 100) / 100;
            tax = Math.round(subtotal * (vatRate / 100) * 100) / 100;
            grandTotal = Math.round((Math.max(0, subtotal - totalDiscount) + tax) * 100) / 100;
        } else {
            // Default: after_discount
            extraAmount = extraType === 'percentage'
                ? Math.round(netAfterLines * (extraVal / 100) * 100) / 100
                : Math.round(Math.min(extraVal, netAfterLines) * 100) / 100;
            totalDiscount = Math.round((lineDiscountTotal + extraAmount) * 100) / 100;
            const taxable = Math.round(Math.max(0, subtotal - totalDiscount) * 100) / 100;
            tax = Math.round(taxable * (vatRate / 100) * 100) / 100;
            grandTotal = Math.round((taxable + tax) * 100) / 100;
        }

        const lineDiscRow = document.getElementById('lineDiscountSummaryRow');
        if (lineDiscRow) {
            lineDiscRow.style.display = lineDiscountTotal > 0 ? 'flex' : 'none';
            document.getElementById('summaryLineDiscount').innerText = '-' + lineDiscountTotal.toFixed(2) + ' ' + quoteCurrencySymbol;
        }

        const removeBtn = document.getElementById('btnRemoveExtraDiscount');
        if (removeBtn) {
            removeBtn.classList.toggle('hidden', extraVal <= 0);
            removeBtn.classList.toggle('inline-flex', extraVal > 0);
        }

        const taxLabelEl = document.getElementById('summaryTaxLabel');
        if (taxLabelEl) {
            if (!vatEnabled) {
                taxLabelEl.innerText = isArabicLocale ? 'ضريبة القيمة المضافة (معطّلة):' : 'VAT (Disabled):';
            } else {
                const rateStr = formatVatRateDisplay(vatRate);
                taxLabelEl.innerText = isArabicLocale
                    ? `ضريبة القيمة المضافة (${rateStr}%):`
                    : `VAT (${rateStr}%):`;
            }
        }

        document.getElementById('summarySubtotal').innerText = subtotal.toFixed(2) + ' ' + quoteCurrencySymbol;
        document.getElementById('summaryDiscount').innerText = '-' + totalDiscount.toFixed(2) + ' ' + quoteCurrencySymbol;
        document.getElementById('summaryTax').innerText = tax.toFixed(2) + ' ' + quoteCurrencySymbol;
        document.getElementById('summaryGrandTotal').innerText = grandTotal.toFixed(2) + ' ' + quoteCurrencySymbol;
    }

    function addNewLineItem() {
        const container = document.getElementById('lineItemsContainer');
        const newRow = document.createElement('tr');
        newRow.className = 'line-item-row hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors';
        newRow.setAttribute('data-index', rowIndex);

        newRow.innerHTML = `
            <td class="py-2.5 px-3">
                <input type="hidden" name="items[${rowIndex}][quotation_item_id]" value="" class="item-qid-input">
                <input type="hidden" name="items[${rowIndex}][use_current_price]" value="1" class="item-use-current-price-input">
                <select name="items[${rowIndex}][product_id]" class="form-select text-xs w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg product-dropdown" onchange="onProductSelect(this)">
                    <option value="">{{ $isAr ? '-- اختر منتجاً أو خدمة --' : '-- Choose Product/Service --' }}</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}" data-name="{{ $prod->name_en }}" data-price="{{ $prod->price }}" data-type="{{ $prod->type ?? 'product' }}" data-sku="{{ $prod->sku }}">
                            {{ $isAr ? ($prod->name_ar ?? $prod->name_en) : $prod->name_en }} ({{ $prod->sku }}) - @currency($prod->price)
                        </option>
                    @endforeach
                </select>
                <input type="text" name="items[${rowIndex}][item_name]" class="form-control text-xs w-full mt-1.5 bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg item-name-input" placeholder="{{ $isAr ? 'اسم البند في العرض...' : 'Item description in quotation...' }}" required>
            </td>
            <td class="py-2.5 px-2.5">
                <select name="items[${rowIndex}][item_type]" class="form-select text-xs w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg item-type-select">
                    <option value="product">{{ $isAr ? 'منتج' : 'Product' }}</option>
                    <option value="service">{{ $isAr ? 'خدمة' : 'Service' }}</option>
                </select>
            </td>
            <td class="py-2.5 px-2 text-center">
                <input type="number" name="items[${rowIndex}][quantity]" min="1" value="1" class="form-control text-xs text-center w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono font-bold item-qty-input" oninput="recalcRow(this)" required>
            </td>
            <td class="py-2.5 px-2.5 text-end">
                <div class="relative flex items-center">
                    <input type="number" step="0.01" name="items[${rowIndex}][unit_price]" min="0" value="0.00" class="form-control text-xs text-end w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono font-bold item-price-input" oninput="recalcRow(this)" required>
                    <span class="item-price-lock-icon absolute start-2.5 text-[10px] text-slate-400 dark:text-sky-400/80 pointer-events-none hidden" title="{{ $isAr ? 'سعر مقفول من الكتالوج' : 'Locked catalog price' }}">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                </div>
                <div class="item-price-diff-hint text-[10px] font-mono text-amber-600 dark:text-amber-400 mt-0.5 hidden"></div>
            </td>
            <td class="py-2.5 px-2.5 text-end">
                <input type="hidden" name="items[${rowIndex}][discount_type]" value="fixed" class="item-discount-type-input">
                <div class="flex items-center justify-end gap-1">
                    <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-100/80 dark:bg-[#041E34] p-0.5 shrink-0">
                        <button type="button" onclick="setItemDiscountType(this, 'fixed')" class="item-disc-btn-fixed px-1.5 py-1 text-[10px] font-bold rounded-md transition bg-sky-600 text-white shadow-xs">
                            ${quoteCurrencyCode}
                        </button>
                        <button type="button" onclick="setItemDiscountType(this, 'percentage')" class="item-disc-btn-pct px-1.5 py-1 text-[10px] font-bold rounded-md transition text-slate-500 hover:text-slate-800 dark:text-slate-400">
                            %
                        </button>
                    </div>
                    <input type="number" step="0.01" name="items[${rowIndex}][discount]" min="0" value="0.00" class="form-control text-xs text-end w-20 bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono item-discount-input" oninput="recalcRow(this)">
                </div>
                <div dir="ltr" class="item-discount-hint text-[10px] font-mono text-rose-500 mt-0.5 hidden"></div>
            </td>
            <td class="py-2.5 px-2 text-center">
                <input type="number" step="0.01" name="items[${rowIndex}][disc_2]" min="0" max="100" value="0.00" class="form-control text-xs text-center w-full bg-slate-50 dark:bg-[#041E34] border-slate-200 dark:border-[#0E4A7A] text-slate-900 dark:text-white rounded-lg font-mono item-disc2-input" oninput="recalcRow(this)">
            </td>
            <td class="py-2.5 px-3 text-end font-mono font-black text-sm text-slate-900 dark:text-white">
                <span dir="ltr" class="line-total-display inline-block tabular-nums">0.00 ${quoteCurrencySymbol}</span>
            </td>
            <td class="py-2.5 px-2 text-center">
                <button type="button" onclick="removeLineItem(this)" class="text-rose-500 hover:text-rose-700 p-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30 transition text-sm" title="Remove">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </td>
        `;

        container.appendChild(newRow);
        rowIndex++;
    }

    function removeLineItem(btn) {
        const rows = document.querySelectorAll('.line-item-row');
        if (rows.length <= 1) {
            alert('{{ $isAr ? 'يجب الإبقاء على بند واحد على الأقل في عرض السعر.' : 'At least one line item is required.' }}');
            return;
        }
        btn.closest('.line-item-row').remove();
        recalcGrandTotals();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const initialMode = document.getElementById('vatModeInput')?.value || 'after_discount';
        const helpEl = document.getElementById('vatModeHelpText');
        if (helpEl) helpEl.innerText = vatModeDescriptions[initialMode] || vatModeDescriptions.after_discount;
        recalcGrandTotals();
    });
</script>
