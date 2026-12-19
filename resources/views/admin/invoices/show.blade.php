@php
    $tpl = $invoiceTemplate ?? \App\Services\InvoiceTemplateService::getTemplate();
    
    $isModel = $order instanceof \Illuminate\Database\Eloquent\Model;
    $ordNum = $isModel ? $order->order_number : ($order['order_number'] ?? 'ORD-000');
    $invNum = $isModel ? ($order->invoice_number ?? $ordNum) : ($order['invoice_number'] ?? $ordNum);
    $orderKey = $isModel ? ($order->id ?? $ordNum) : ($order['order_number'] ?? 1);

    $rawDate = $isModel ? ($order->invoice_date ?? $order->date) : ($order['invoice_date'] ?? ($order['date'] ?? now()));
    $invDate = $rawDate instanceof \Carbon\Carbon ? $rawDate->format('Y-m-d') : (is_string($rawDate) ? substr($rawDate, 0, 10) : date('Y-m-d'));

    $dueDate = $isModel && !empty($order->due_date) 
        ? ($order->due_date instanceof \Carbon\Carbon ? $order->due_date->format('Y-m-d') : substr($order->due_date, 0, 10))
        : \Carbon\Carbon::parse($invDate)->addDays(30)->format('Y-m-d');
    
    $custName = $isModel 
        ? ($order->customer_name ?? ($order->customer?->name ?? 'Dr. Khalid Al-Mansoor Medical Complex')) 
        : ($order['customer_name'] ?? 'Dr. Khalid Al-Mansoor Medical Complex');
        
    $custPhone = $isModel 
        ? ($order->customer_phone ?? ($order->customer?->phone ?? '+966 50 123 4567')) 
        : ($order['customer_phone'] ?? '+966 50 123 4567');
        
    $custEmail = $isModel 
        ? ($order->customer_email ?? ($order->customer?->email ?? 'procurement@almansoor-clinic.com')) 
        : ($order['customer_email'] ?? 'procurement@almansoor-clinic.com');
        
    $rawAddr = $isModel ? $order->shipping_address : ($order['shipping_address'] ?? null);
    if (is_array($rawAddr)) {
        $custAddress = implode(', ', array_filter([$rawAddr['street'] ?? '', $rawAddr['city'] ?? '', $rawAddr['country'] ?? '']));
    } elseif (is_string($rawAddr) && !empty($rawAddr)) {
        $custAddress = $rawAddr;
    } else {
        $custAddress = 'King Fahd Road, Al Olaya District, Riyadh, KSA';
    }

    $items = $isModel ? $order->items : ($order['items'] ?? []);
    
    $activeTaxRate = \App\Services\TaxService::getTaxRate();
    $activeTaxFactor = $activeTaxRate / 100;
    $activeCurrency = \App\Services\CurrencyService::code();
    $discountCalc = \App\Services\DiscountCalculationService::getInstance();

    // Financials Pre-Calculation
    $subtotal = (float) ($isModel ? ($order->subtotal ?? 0) : ($order['subtotal'] ?? 0));
    $discount = (float) ($isModel ? ($order->discount ?? 0) : ($order['discount'] ?? 0));
    $tax = (float) ($isModel ? ($order->tax ?? 0) : ($order['tax'] ?? 0));
    $total = (float) ($isModel ? ($order->total ?? 0) : ($order['total'] ?? 0));

    $effectiveNetBase = max(0.0, $subtotal - $discount);
    $invoiceVatMultiplier = ($isModel && $order->tax !== null && $effectiveNetBase > 0)
        ? round($tax / $effectiveNetBase, 4)
        : \App\Services\TaxService::getMultiplier();

    $calcSubtotal = 0;
    $calcTax = 0;
    $calcTotal = 0;

    if (count($items) > 0) {
        foreach ($items as $it) {
            $isObj = is_object($it);
            $q = (float) ($isObj ? $it->quantity : ($it['quantity'] ?? 1));
            $p = (float) ($isObj ? ($it->unit_price ?? $it->price) : ($it['unit_price'] ?? ($it['price'] ?? 0)));
            $d1 = (float) ($isObj ? ($it->disc_1 ?? 0) : ($it['disc_1'] ?? 0));
            $d2 = (float) ($isObj ? ($it->disc_2 ?? 0) : ($it['disc_2'] ?? 0));
            $flatDisc = (float) ($isObj ? ($it->discount ?? 0) : ($it['discount'] ?? 0));
            $lineCalc = $discountCalc->calculateLine($q, $p, $d1, $d2, $flatDisc);
            $lineExc = $lineCalc['net'];
            $lineTax = round($lineExc * $invoiceVatMultiplier, 2);
            $calcSubtotal += $lineExc;
            $calcTax += $lineTax;
            $calcTotal += round($lineExc + $lineTax, 2);
        }
    }

    $shipping = (float) ($isModel ? ($order->shipping ?? 0) : ($order['shipping'] ?? 0));
    $finalSubtotal = $calcSubtotal > 0 ? $calcSubtotal : $subtotal;
    $netBeforeVat = max(0, $finalSubtotal - $discount);
    if ($calcSubtotal > 0) {
        $finalTax = $discount > 0.0001 ? round($netBeforeVat * $invoiceVatMultiplier, 2) : round($calcTax, 2);
        $finalTotal = $discount > 0.0001 ? round($netBeforeVat + $finalTax + $shipping, 2) : round($calcTotal + $shipping, 2);
    } else {
        $finalTax = $tax;
        $finalTotal = $total > 0 ? $total : max(0, $netBeforeVat + $finalTax + $shipping);
    }
    $extraDiscPct = ($finalSubtotal > 0 && $discount > 0) ? round(($discount / $finalSubtotal) * 100, 1) : 0;

    // Payments
    $payMethod = strtolower($isModel ? ($order->payment_method ?? 'bank_transfer') : ($order['payment_method'] ?? 'bank_transfer'));
    $payStatus = strtolower($isModel ? ($order->payment_status ?? 'partially_paid') : ($order['payment_status'] ?? 'partially_paid'));
    
    $paidAmount = $isModel 
        ? (float) ($order->paid_amount ?? ($payStatus === 'paid' ? $finalTotal : 3000.00)) 
        : (float) ($order['paid_amount'] ?? ($payStatus === 'paid' ? $finalTotal : 3000.00));
        
    $finalDue = max(0, $finalTotal - $paidAmount);
    $dueBalance = $isModel 
        ? (float) ($order->due_balance ?? $finalDue) 
        : (float) ($order['due_balance'] ?? $finalDue);

    $isCash = in_array($payMethod, ['cash', 'نقداً'], true);
    $isBank = in_array($payMethod, ['bank_transfer', 'wire', 'تحويل بنكي'], true);
    $isCheque = in_array($payMethod, ['cheque', 'check', 'شيك'], true);
    $isPartial = $payStatus === 'partially_paid' || ($paidAmount > 0 && $finalDue > 0);

    $bankRef = $isModel 
        ? ($order->payment_transaction_id ?? ($order->payment_payload['reference'] ?? 'WIRE-SNB-9940128')) 
        : ($order['payment_transaction_id'] ?? ($order['bank_reference'] ?? 'WIRE-SNB-9940128'));

    $verificationKey = is_array($order) ? ($order['public_token'] ?? $ordNum) : ($order->public_token ?? $ordNum);
    $verificationUrl = route('orders.verify', ['order' => $verificationKey]);

    $sectionsOrder = $tpl['sections_order'] ?? [
        'header_company_client',
        'title_banner',
        'items_table',
        'totals_and_payments',
        'signatures_stamp',
        'footer_notes',
    ];

    $cols = $tpl['columns'] ?? [];
    $isColVisible = function(string $key) use ($cols): bool {
        if (!isset($cols[$key])) return true;
        return !empty($cols[$key]['visible']);
    };
    $visibleColsCount = count(array_filter($cols, fn($c) => !empty($c['visible']))) ?: 11;
@endphp

<x-layouts.admin 
    :pageTitle="(app()->getLocale() === 'ar' ? 'الفاتورة الضريبية الرسمية: ' : 'Official Tax Invoice: ') . $invNum" 
    :pageSubtitle="app()->getLocale() === 'ar' ? 'معاينة النموذج المعتمد للفاتورة مع إمكانية التحرير اللحظي وإعادة الترتيب التفاعلي ثلاثي الأبعاد.' : 'Official certified tax invoice layout with real-time 3D interactive studio and drag-and-drop customization.'"
    :breadcrumbs="[
        (app()->getLocale() === 'ar' ? 'الفواتير' : 'Invoices') => route('admin.invoices.index'), 
        $invNum => route('admin.invoices.show', $orderKey)
    ]"
>
    <x-slot name="actions">
        <div class="flex items-center gap-2 flex-wrap">
            <!-- Copy Customer Payment URL -->
            <button type="button" class="btn btn-secondary font-bold" onclick="copyInvoicePaymentUrl('{{ $orderKey }}', this)" title="{{ app()->getLocale() === 'ar' ? 'نسخ رابط الدفع المعتمد للعميل (Stripe)' : 'Generate & Copy Stripe Customer Payment URL' }}">
                <i class="fa-solid fa-link text-indigo-500 mr-1.5 ml-1.5"></i>
                <span class="btn-copy-label">{{ app()->getLocale() === 'ar' ? 'نسخ رابط الدفع' : 'Copy Payment Link' }}</span>
            </button>

            <!-- 3D Studio Mode Toggle -->
            <button type="button" id="btn-toggle-studio" class="btn btn-secondary font-bold" onclick="toggleStudioMode()">
                <i class="fa-solid fa-cube text-purple-500 mr-1.5 ml-1.5"></i>
                <span id="txt-studio-toggle">{{ app()->getLocale() === 'ar' ? 'استوديو التحرير 3D' : '3D Live Studio' }}</span>
            </button>

            <!-- 3D Tilt Effect Toggle -->
            <button type="button" id="btn-toggle-tilt" class="btn btn-secondary font-bold" onclick="toggleTiltEffect()" title="Toggle Realistic 3D Tilt Physics">
                <i class="fa-solid fa-layer-group text-sky-500 mr-1.5 ml-1.5"></i>
                <span>{{ app()->getLocale() === 'ar' ? 'تأثير 3D' : '3D Tilt' }}</span>
            </button>

            <!-- Save Real-time Changes -->
            <button type="button" id="btn-save-invoice" class="btn btn-primary font-bold shadow-md" onclick="saveRealtimeInvoice()">
                <i class="fa-solid fa-floppy-disk mr-1.5 ml-1.5"></i>
                <span>{{ app()->getLocale() === 'ar' ? 'حفظ التعديلات' : 'Save Changes' }}</span>
            </button>

            <!-- Print Actions -->
            <a href="{{ route('admin.invoices.print', $orderKey) }}" target="_blank" class="btn btn-secondary font-bold" title="Open Clean Print in New Tab">
                <i class="fa-solid fa-arrow-up-right-from-square mr-1.5 ml-1.5 text-sky-600"></i>
                <span>{{ app()->getLocale() === 'ar' ? 'صفحة الطباعة' : 'Print Window' }}</span>
            </a>
            <button type="button" class="btn btn-secondary font-bold" onclick="window.print()">
                <i class="fa-solid fa-print mr-1.5 ml-1.5"></i>
                <span>{{ app()->getLocale() === 'ar' ? 'طباعة فورية' : 'Quick Print' }}</span>
            </button>
        </div>
    </x-slot>

    <!-- Embedded High-End Styles for Current Invoice Format & 3D Interactive Studio -->
    @push('styles')
    <style>
        :root {
            --inv-border: {{ $tpl['styling']['border_color'] ?? '#0f172a' }};
            --inv-th-bg: {{ $tpl['styling']['header_bg'] ?? '#d4dfe8' }};
            --inv-font: {{ $tpl['styling']['font_family'] ?? "'Tajawal', 'Outfit', sans-serif" }};
        }

        /* Responsive Viewport Wrapper */
        .invoice-page-viewport {
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            display: flex;
            justify-content: center;
            padding: 0.25rem 0 1rem 0;
        }

        /* 3D Scene Wrapper */
        .invoice-3d-scene {
            perspective: 1600px;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            gap: 1.5rem;
            padding: 0.5rem 0 2rem 0;
            position: relative;
        }

        @media screen and (max-width: 1400px) {
            .invoice-3d-scene {
                flex-direction: column;
                align-items: center;
                gap: 1.25rem;
            }
            .studio-floating-panel {
                width: 100% !important;
                max-width: 840px !important;
                position: static !important;
            }
        }

        /* Realistic Printable Canvas */
        .invoice-3d-canvas {
            width: 840px !important;
            min-width: 840px !important;
            max-width: 840px !important;
            flex-shrink: 0 !important;
            background: #ffffff;
            color: #0f172a;
            direction: rtl;
            text-align: right;
            padding: 0.85rem 1.15rem;
            border: 2px solid var(--inv-border);
            border-radius: 4px;
            box-shadow: 0 20px 45px -10px rgba(15, 23, 42, 0.16), 0 0 0 1px rgba(0, 0, 0, 0.05);
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.2s cubic-bezier(0.2, 0, 0, 1), box-shadow 0.3s ease;
            font-family: var(--inv-font);
        }

        .invoice-3d-canvas.is-tilting {
            box-shadow: 0 35px 70px -15px rgba(15, 23, 42, 0.28), 0 0 0 1px rgba(0, 0, 0, 0.08);
        }

        /* 3D Specular Sheen Overlay */
        .canvas-sheen {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(circle at 50% 0%, rgba(255, 255, 255, 0.4) 0%, rgba(255, 255, 255, 0) 70%);
            opacity: 0;
            transition: opacity 0.3s ease;
            border-radius: inherit;
        }
        .invoice-3d-canvas.is-tilting .canvas-sheen {
            opacity: 1;
        }

        /* Draggable Section Item */
        .inv-drag-block {
            position: relative;
            transition: all 0.25s ease;
            border-radius: 4px;
        }
        .studio-active .inv-drag-block {
            margin-bottom: 0.65rem;
            border: 1.5px dashed rgba(99, 102, 241, 0.4);
            padding: 0.4rem;
            background: rgba(248, 250, 252, 0.6);
        }
        .studio-active .inv-drag-block:hover {
            border-color: #6366f1;
            background: rgba(238, 242, 255, 0.7);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.12);
        }
        .inv-drag-handle {
            display: none;
            position: absolute;
            top: -12px;
            right: 12px;
            background: #6366f1;
            color: #ffffff;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            cursor: grab;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.35);
            z-index: 50;
            user-select: none;
        }
        .studio-active .inv-drag-handle {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .inv-drag-block.dragging {
            opacity: 0.4;
            transform: scale(0.98);
        }
        .inv-drag-block.drag-over {
            border: 2px solid #10b981 !important;
            background: rgba(16, 185, 129, 0.08) !important;
        }

        /* Real-Time In-Place Editable Fields */
        .live-edit-field {
            cursor: pointer;
            position: relative;
            transition: all 0.2s ease;
            outline: none;
        }
        .studio-active .live-edit-field {
            background: rgba(14, 165, 233, 0.08);
            border-bottom: 1.5px dashed #0284c7;
            padding: 0 0.15rem;
            border-radius: 2px;
        }
        .studio-active .live-edit-field:hover, .studio-active .live-edit-field:focus {
            background: rgba(14, 165, 233, 0.18);
            border-bottom-color: #0369a1;
            box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.2);
        }

        /* Header Grid: Right (Company Info) | Center (Name+Logo) | Left (Customer+QR) */
        .inv-header-grid {
            display: grid;
            grid-template-columns: 36% 22% 42%;
            gap: 0.6rem;
            align-items: start;
            padding-bottom: 0.25rem;
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }
        .company-meta-box {
            font-size: 0.74rem;
            line-height: 1.45;
            min-width: 0;
            overflow: hidden;
        }
        .meta-line {
            display: flex;
            align-items: baseline;
            gap: 0.25rem;
            margin-bottom: 0.12rem;
            white-space: nowrap;
        }
        .meta-line.meta-wrap {
            white-space: normal;
            line-height: 1.3;
            word-break: break-word;
        }
        .meta-label {
            font-weight: 800;
            color: #1e293b;
            flex-shrink: 0;
            font-size: 0.74rem;
        }
        .meta-dots {
            flex: 1;
            border-bottom: 1px dotted #94a3b8;
            height: 0.85em;
            margin: 0 0.15rem;
        }
        .meta-value {
            font-weight: 700;
            color: #0f172a;
            font-size: 0.74rem;
            min-width: 0;
        }

        /* Center Column (Logo & Name) */
        .company-center-col {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 0;
        }
        .company-center-col h1 {
            font-size: 1.08rem;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -0.01em;
            margin-bottom: 0.2rem;
            line-height: 1.2;
            word-break: break-word;
        }
        .company-logo-img {
            max-height: 46px;
            max-width: 130px;
            object-fit: contain;
            margin: 0 auto;
            display: block;
        }

        /* Left Column (Customer & QR) - Fully Responsive & Contained */
        .client-qr-box {
            display: flex;
            gap: 0.5rem;
            align-items: flex-start;
            justify-content: space-between;
            direction: rtl;
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
            overflow: hidden;
        }
        .qr-wrapper {
            flex-shrink: 0;
            width: 68px;
            height: 68px;
            max-width: 68px;
            max-height: 68px;
            aspect-ratio: 1 / 1;
            border: 1px solid #cbd5e1;
            padding: 2px;
            background: #ffffff;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
        }
        .qr-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .client-info-fields {
            flex: 1 1 0%;
            min-width: 0; /* CRITICAL: allows flex child to shrink properly */
            font-size: 0.74rem;
            line-height: 1.35;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .client-meta-line {
            display: flex;
            align-items: baseline;
            gap: 0.25rem;
            margin-bottom: 0.12rem;
            font-size: 0.74rem;
            min-width: 0;
        }
        .client-meta-line .meta-label {
            font-weight: 800;
            color: #1e293b;
            flex-shrink: 0;
            font-size: 0.73rem;
            white-space: nowrap;
        }
        .client-meta-line .meta-value {
            font-weight: 700;
            color: #0f172a;
            font-size: 0.73rem;
            word-break: break-word;
            overflow-wrap: break-word;
            min-width: 0;
        }
            font-size: 0.73rem;
            word-break: break-word;
        }

        /* Big Title Banner */
        .invoice-main-title {
            text-align: center;
            font-size: 1.38rem;
            font-weight: 900;
            color: #0f172a;
            margin: 0.35rem 0 0.35rem 0;
            letter-spacing: -0.01em;
            line-height: 1.15;
        }

        /* Spreadsheet-Styled 11-Columns Line Items Table */
        .sheet-table-wrap {
            width: 100%;
            margin-bottom: 0.45rem;
        }
        .sheet-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.72rem;
            border: 1.5px solid var(--inv-border);
            table-layout: fixed;
        }
        .sheet-table th, .sheet-table td {
            border: 1px solid var(--inv-border);
            padding: 0.28rem 0.25rem;
            vertical-align: middle;
            overflow: hidden;
        }
        .sheet-table th {
            background-color: var(--inv-th-bg);
            color: #0f172a;
            font-weight: 900;
            text-align: center;
            line-height: 1.15;
            padding: 0.32rem 0.2rem;
        }
        .th-ar { 
            display: block; 
            font-size: 0.65rem; 
            font-weight: 800;
            white-space: normal; 
            overflow-wrap: break-word;
            line-height: 1.25;
        }
        .th-en { 
            display: block; 
            font-size: 0.54rem; 
            font-weight: 700; 
            color: #334155; 
            direction: ltr; 
            white-space: normal;
            overflow-wrap: break-word;
            line-height: 1.2;
        }
        .sheet-table td.cell-code {
            white-space: nowrap;
            text-align: center;
            font-family: monospace, monospace;
            font-weight: 700;
            font-size: 0.72rem;
            letter-spacing: -0.01em;
            padding: 0.28rem 0.2rem;
        }
        .sheet-table td.cell-num {
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            text-align: center;
            font-size: 0.72rem;
            padding: 0.28rem 0.2rem;
        }

        /* Bottom Section: Totals & Payments */
        .inv-bottom-section {
            display: grid;
            grid-template-columns: 50% 50%;
            gap: 0.75rem;
            align-items: start;
            margin-top: 0.35rem;
            width: 100%;
        }
        .totals-box-table, .payment-box-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.74rem;
            border: 1px solid var(--inv-border);
            table-layout: fixed;
        }
        .totals-box-table th, .totals-box-table td,
        .payment-box-table th, .payment-box-table td {
            border: 1px solid var(--inv-border);
            padding: 0.28rem 0.45rem;
            vertical-align: middle;
        }
        .totals-box-table th, .payment-box-table th {
            background-color: var(--inv-th-bg);
            font-weight: 900;
            text-align: center;
            padding: 0.32rem 0.45rem;
        }
        .payment-methods-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.3rem 0.5rem;
            align-items: center;
            font-size: 0.68rem;
            font-weight: 800;
        }
        .chk-item {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            white-space: nowrap;
            font-size: 0.68rem;
        }
        .chk-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 13px;
            height: 13px;
            border: 1.5px solid #0f172a;
            border-radius: 2px;
            font-size: 9px;
            font-weight: 900;
            line-height: 1;
            background: #fff;
            flex-shrink: 0;
        }

        /* Signatures Section */
        .signatures-grid {
            margin-top: 0.5rem;
            padding-top: 0.25rem;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 0.65rem;
            text-align: center;
            font-size: 0.73rem;
        }
        .sig-item {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .sig-line {
            border-bottom: 1.5px dashed #64748b;
            width: 85%;
            margin: 0 auto;
        }
        .stamp-box {
            width: 54px;
            height: 54px;
            border: 1.5px dashed #94a3b8;
            border-radius: 50%;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            font-size: 0.6rem;
            font-weight: 800;
            text-transform: uppercase;
        }

        /* Footer Notes */
        .inv-footer-notes {
            margin-top: 0.45rem;
            padding-top: 0.35rem;
            border-top: 1px solid #cbd5e1;
            text-align: center;
            font-size: 0.67rem;
            color: #64748b;
            line-height: 1.35;
        }

        /* Floating 3D Interactive Control Sidebar */
        .studio-floating-panel {
            display: none;
            width: 320px;
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12), 0 1px 3px rgba(0,0,0,0.05);
            border-radius: 14px;
            padding: 1.25rem;
            position: sticky;
            top: 1rem;
            font-size: 0.82rem;
            z-index: 40;
            direction: rtl;
        }
        .studio-active .studio-floating-panel {
            display: block;
            animation: fadeInRight 0.3s ease forwards;
        }
        @keyframes fadeInRight {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* Clean Print Mode */
        @media print {
            @page {
                size: A4 portrait;
                margin: 5mm 7mm;
            }
            body, html {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            .sidebar, .top-header, .no-print-bar, .studio-floating-panel, .inv-drag-handle, .admin-page-header, .btn {
                display: none !important;
            }
            .invoice-3d-scene {
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
                perspective: none !important;
            }
            .invoice-3d-canvas {
                border: 1.5px solid #000000 !important;
                box-shadow: none !important;
                max-width: 100% !important;
                width: 100% !important;
                padding: 0.35rem 0.45rem !important;
                transform: none !important;
                page-break-inside: avoid !important;
            }
            .studio-active .inv-drag-block {
                border: none !important;
                padding: 0 !important;
                margin-bottom: 0 !important;
                background: transparent !important;
            }
            .inv-header-grid {
                grid-template-columns: 36% 22% 42% !important;
                gap: 0.35rem !important;
                width: 100% !important;
            }
            .client-qr-box {
                display: flex !important;
                flex-direction: row !important;
                align-items: flex-start !important;
                justify-content: space-between !important;
                gap: 0.35rem !important;
                width: 100% !important;
                min-width: 0 !important;
                overflow: hidden !important;
            }
            .client-info-fields {
                flex: 1 1 0% !important;
                min-width: 0 !important;
                word-break: break-word !important;
            }
            .qr-wrapper {
                width: 16mm !important;
                height: 16mm !important;
                min-width: 16mm !important;
                min-height: 16mm !important;
                max-width: 16mm !important;
                max-height: 16mm !important;
                flex-shrink: 0 !important;
                page-break-inside: avoid !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                border: 1px solid #000000 !important;
                padding: 1px !important;
                background: #ffffff !important;
            }
            .qr-wrapper img {
                width: 100% !important;
                height: 100% !important;
                object-fit: contain !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
    @endpush

    <!-- 3D Scene Viewport: Invoice Canvas + Floating Real-Time Studio -->
    <div class="invoice-3d-scene" id="invoiceScene">

        <!-- Responsive Viewport Wrapper to prevent any horizontal squishing -->
        <div class="invoice-page-viewport">
            <!-- Official High-End Invoice Canvas -->
            <div class="invoice-3d-canvas" id="invoiceCanvas">
                <div class="canvas-sheen" id="canvasSheen"></div>

                <div id="invoiceBlocksContainer">
                @foreach($sectionsOrder as $secKey)
                    @if($secKey === 'header_company_client' || $secKey === 'header_company')
                        <!-- SECTION: Top Header Grid -->
                        <div class="inv-drag-block" draggable="false" data-section-id="header_company_client">
                            <span class="inv-drag-handle">
                                <i class="fa-solid fa-grip-vertical"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'رأس الفاتورة' : 'Header' }}</span>
                            </span>

                            <div class="inv-header-grid">
                                <!-- Right: Company Corporate & Tax Details -->
                                <div class="company-meta-box">
                                    <div class="meta-line meta-wrap">
                                        <span class="meta-label">العنوان:</span>
                                        <span class="meta-value live-edit-field" contenteditable="false" data-field="address_ar">{{ $tpl['address_ar'] }}</span>
                                    </div>
                                    <div class="meta-line">
                                        <span class="meta-label">هاتف:</span>
                                        <span class="meta-dots"></span>
                                        <span class="meta-value font-mono"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="phone">{{ $tpl['phone'] }}</span></bdi></span>
                                    </div>
                                    <div class="meta-line">
                                        <span class="meta-label">البريد الإلكتروني:</span>
                                        <span class="meta-dots"></span>
                                        <span class="meta-value font-mono"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="email">{{ $tpl['email'] }}</span></bdi></span>
                                    </div>
                                    <div class="meta-line">
                                        <span class="meta-label">الرقم الضريبي (.VAT No):</span>
                                        <span class="meta-dots"></span>
                                        <span class="meta-value font-mono font-bold"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="vat_number">{{ $siteInfo['tax_number'] ?? ($tpl['vat_number'] ?? '31004829100003') }}</span></bdi></span>
                                    </div>
                                    <div class="meta-line">
                                        <span class="meta-label">السجل التجاري:</span>
                                        <span class="meta-dots"></span>
                                        <span class="meta-value font-mono font-bold"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="cr_number">{{ $siteInfo['commercial_record'] ?? ($tpl['cr_number'] ?? 'CR-1010842910') }}</span></bdi></span>
                                    </div>
                                </div>

                                <!-- Center: Company Name & Logo -->
                                <div class="company-center-col">
                                    <h1 class="live-edit-field" contenteditable="false" data-field="company_name_en">{{ $tpl['company_name_en'] }}</h1>
                                    <img src="{{ asset('assets/logo/logo-main.png') }}" 
                                         alt="Blue Zone Logo" 
                                         class="company-logo-img" 
                                         onerror="this.onerror=null; this.src='{{ asset('bluezone logo.png') }}';">
                                </div>

                                <!-- Left: Client Info & QR Code -->
                                <div class="client-qr-box">
                                    <div class="client-info-fields">
                                        <div class="client-meta-line">
                                            <span class="meta-label">اسم العميل:</span>
                                            <span class="meta-value font-bold live-edit-field" contenteditable="false" data-field="customer_name" id="disp-cust-name">{{ $custName }}</span>
                                        </div>
                                        <div class="client-meta-line">
                                            <span class="meta-label">رقم العميل:</span>
                                            <span class="meta-value font-mono"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="customer_phone" id="disp-cust-phone">{{ $custPhone }}</span></bdi></span>
                                        </div>
                                        <div class="client-meta-line">
                                            <span class="meta-label">العنوان:</span>
                                            <span class="meta-value live-edit-field" contenteditable="false" data-field="shipping_address" id="disp-cust-addr" style="font-size: 0.72rem;">{{ $custAddress }}</span>
                                        </div>
                                        <div class="client-meta-line" style="margin-top: 0.15rem;">
                                            <span class="meta-label">تاريخ الفاتورة:</span>
                                            <span class="meta-value font-mono"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="date" id="disp-inv-date">{{ $invDate }}</span></bdi></span>
                                        </div>
                                        <div class="client-meta-line">
                                            <span class="meta-label">رقم الفاتورة:</span>
                                            <span class="meta-value font-mono font-bold"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="invoice_number" id="disp-inv-num">{{ $invNum }}</span></bdi></span>
                                        </div>
                                    </div>
                                    <div class="qr-wrapper" title="Scan for Official Verification">
                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ urlencode($verificationUrl) }}" alt="QR Code" loading="eager">
                                    </div>
                                </div>
                            </div>
                        </div>

                    @elseif($secKey === 'title_banner')
                        <!-- SECTION: Big Invoice Title -->
                        <div class="inv-drag-block" draggable="false" data-section-id="title_banner">
                            <span class="inv-drag-handle">
                                <i class="fa-solid fa-grip-vertical"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'عنوان الفاتورة' : 'Title Banner' }}</span>
                            </span>

                            <div class="invoice-main-title">
                                <span class="live-edit-field" contenteditable="false" data-field="title_ar">{{ $tpl['title_ar'] ?? 'فاتورة مبيعات' }}</span>
                                <span style="display: block; font-size: 0.74rem; font-weight: 700; color: var(--color-text-secondary); letter-spacing: 0.04em; margin-top: 0.1rem;">
                                    فاتورة ضريبية رسمية &bull; TAX INVOICE
                                </span>
                            </div>
                        </div>

                    @elseif($secKey === 'items_table')
                        <!-- SECTION: 11-Columns Line Items Table -->
                        <div class="inv-drag-block" draggable="false" data-section-id="items_table">
                            <span class="inv-drag-handle">
                                <i class="fa-solid fa-grip-vertical"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'جدول الأصناف (11 عمود)' : 'Line Items (11 Cols)' }}</span>
                            </span>

                            <div class="sheet-table-wrap">
                                <table class="sheet-table">
                                    <thead>
                                        <tr>
                                            @if($isColVisible('row_number'))
                                                <th style="width: {{ $cols['row_number']['width'] ?? '3.5%' }};">
                                                    <span class="th-ar">{{ $cols['row_number']['label_ar'] ?? 'م' }}</span>
                                                    <span class="th-en">{{ $cols['row_number']['label_en'] ?? 'N' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('item_code'))
                                                <th style="width: {{ $cols['item_code']['width'] ?? '11%' }};">
                                                    <span class="th-ar">{{ $cols['item_code']['label_ar'] ?? 'كود الصنف' }}</span>
                                                    <span class="th-en">{{ $cols['item_code']['label_en'] ?? 'Item Code' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('item_description'))
                                                <th style="width: {{ $cols['item_description']['width'] ?? '23%' }};">
                                                    <span class="th-ar">{{ $cols['item_description']['label_ar'] ?? 'اسم الصنف' }}</span>
                                                    <span class="th-en">{{ $cols['item_description']['label_en'] ?? 'Item Description' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('quantity'))
                                                <th style="width: {{ $cols['quantity']['width'] ?? '6%' }};">
                                                    <span class="th-ar">{{ $cols['quantity']['label_ar'] ?? 'الكمية' }}</span>
                                                    <span class="th-en">{{ $cols['quantity']['label_en'] ?? 'Qty' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('batch_expiry'))
                                                <th style="width: {{ $cols['batch_expiry']['width'] ?? '13%' }};">
                                                    <span class="th-ar">{{ $cols['batch_expiry']['label_ar'] ?? 'تاريخ الصلاحية / التشغيلة' }}</span>
                                                    <span class="th-en">{{ $cols['batch_expiry']['label_en'] ?? 'Expiry Date / Batch No.' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('unit_price'))
                                                <th style="width: {{ $cols['unit_price']['width'] ?? '7.5%' }};">
                                                    <span class="th-ar">{{ $cols['unit_price']['label_ar'] ?? 'سعر الوحدة' }}</span>
                                                    <span class="th-en">{{ $cols['unit_price']['label_en'] ?? 'Price' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('disc_1'))
                                                <th style="width: {{ $cols['disc_1']['width'] ?? '5%' }};">
                                                    <span class="th-ar">{{ $cols['disc_1']['label_ar'] ?? 'خصم 1' }}</span>
                                                    <span class="th-en">{{ $cols['disc_1']['label_en'] ?? 'Disc. 1' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('disc_2'))
                                                <th style="width: {{ $cols['disc_2']['width'] ?? '5%' }};">
                                                    <span class="th-ar">{{ $cols['disc_2']['label_ar'] ?? 'خصم 2' }}</span>
                                                    <span class="th-en">{{ $cols['disc_2']['label_en'] ?? 'Disc. 2' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('total_exc_vat'))
                                                <th style="width: {{ $cols['total_exc_vat']['width'] ?? '9.5%' }};">
                                                    <span class="th-ar">{{ $cols['total_exc_vat']['label_ar'] ?? 'بدون الضريبة' }}</span>
                                                    <span class="th-en">{{ $cols['total_exc_vat']['label_en'] ?? 'Total Exc. VAT' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('vat_amount'))
                                                <th style="width: {{ $cols['vat_amount']['width'] ?? '7.5%' }};">
                                                    <span class="th-ar">{{ $cols['vat_amount']['label_ar'] ?? 'الضريبة' }}</span>
                                                    <span class="th-en">{{ $cols['vat_amount']['label_en'] ?? 'VAT' }}</span>
                                                </th>
                                            @endif
                                            @if($isColVisible('total_inc_vat'))
                                                <th style="width: {{ $cols['total_inc_vat']['width'] ?? '9%' }};">
                                                    <span class="th-ar">{{ $cols['total_inc_vat']['label_ar'] ?? 'شامل الضريبة' }}</span>
                                                    <span class="th-en">{{ $cols['total_inc_vat']['label_en'] ?? 'Total Inc.' }}</span>
                                                </th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php 
                                             $rowCount = 0; 
                                             $calcSubtotal = 0;
                                             $calcTax = 0;
                                             $calcTotal = 0;
                                         @endphp
                                         @forelse($items as $idx => $item)
                                             @php
                                                 $rowCount++;
                                                 $isItemObj = is_object($item);
                                                 $sku = $isItemObj ? ($item->sku ?? ($item->product?->sku ?? 'BZ-' . $rowCount)) : ($item['sku'] ?? 'BZ-' . $rowCount);
                                                 $name = $isItemObj 
                                                     ? ($item->product_name_ar ?? ($item->product?->name_ar ?? ($item->product_name_en ?? ($item->product?->name_en ?? 'صنف حيوي'))))
                                                     : ($item['name_ar'] ?? ($item['name_en'] ?? ($item['product_name_ar'] ?? ($item['product_name_en'] ?? 'صنف حيوي'))));
                                                 
                                                 $qty = (float) ($isItemObj ? $item->quantity : ($item['quantity'] ?? 1));
                                                 $unitPrice = (float) ($isItemObj ? ($item->unit_price ?? $item->price) : ($item['unit_price'] ?? ($item['price'] ?? 0)));
                                                 
                                                 $rawDisc1 = (float) ($isItemObj ? ($item->disc_1 ?? 0) : ($item['disc_1'] ?? 0));
                                                 $rawDisc2 = (float) ($isItemObj ? ($item->disc_2 ?? 0) : ($item['disc_2'] ?? 0));
                                                 $rawFlatDiscount = (float) ($isItemObj ? ($item->discount ?? 0) : ($item['discount'] ?? 0));
                                                 $lineCalc = $discountCalc->calculateLine($qty, $unitPrice, $rawDisc1, $rawDisc2, $rawFlatDiscount);
                                                 $disc1 = $lineCalc['disc_1'];
                                                 $disc2 = $lineCalc['disc_2'];
                                                 
                                                 $linkedBatch = $isItemObj ? ($item->productBatch ?? $item->rawMaterialBatch) : null;
                                                 if ($isItemObj && !$linkedBatch && !empty($item->product_id) && (empty($item->batch_number) || empty($item->expiry_date))) {
                                                     $linkedBatch = \App\Models\ProductBatch::where('product_id', $item->product_id)
                                                         ->where('status', 'approved')
                                                         ->where(function ($q) {
                                                             $q->whereNull('expiry_date')
                                                               ->orWhereDate('expiry_date', '>', now()->toDateString());
                                                         })
                                                         ->orderByRaw('CASE WHEN available_qty > 0 THEN 0 ELSE 1 END')
                                                         ->orderBy('expiry_date', 'asc')
                                                         ->first();
                                                 }

                                                 $batch = $isItemObj ? ($item->batch_number ?: ($linkedBatch?->batch_number ?? '—')) : ($item['batch_number'] ?? '—');
                                                 // Safe expiry resolver: validate before using
                                                 $safeDate = function ($val) {
                                                     if ($val instanceof \Carbon\Carbon) return $val->format('Y-m-d');
                                                     if (is_string($val) && preg_match('/^\d{4}-\d{2}-\d{2}/', $val)) return substr($val, 0, 10);
                                                     return null;
                                                 };
                                                 $isRealBatch = fn($v) => is_string($v) && (bool) preg_match('/^[A-Z0-9\-\/]{3,}$/i', $v);
                                                 if ($isItemObj && !$isRealBatch($batch)) {
                                                     $batch = $linkedBatch?->batch_number ?? '—';
                                                 }
                                                 $rawExpiry = $isItemObj ? ($item->getRawOriginal('expiry_date') ?? '') : ($item['expiry_date'] ?? '');
                                                 $expiry = $safeDate($rawExpiry)
                                                     ?? $safeDate($linkedBatch?->getRawOriginal('expiry_date'))
                                                     ?? '—';
                                                 $expColor = '#0f172a';
                                                 if ($expiry instanceof \Carbon\Carbon) {
                                                     $daysRem = (int) now()->startOfDay()->diffInDays($expiry->copy()->startOfDay(), false);
                                                     $expColor = $daysRem <= 0 ? '#be123c' : ($daysRem <= 90 ? '#b45309' : '#065f46');
                                                     $expiry = $expiry->format('Y-m-d');
                                                 } elseif (is_string($expiry) && preg_match('/^\d{4}-\d{2}-\d{2}/', $expiry)) {
                                                     $daysRem = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($expiry)->startOfDay(), false);
                                                     $expColor = $daysRem <= 0 ? '#be123c' : ($daysRem <= 90 ? '#b45309' : '#065f46');
                                                 }
                                                 $batchExpiryText = ($batch !== '—' || $expiry !== '—') ? ('Exp: ' . $expiry . ' / ' . $batch) : '—';
 
                                                 $lineExcVat = $lineCalc['net'];
                                                 $lineVat = round($lineExcVat * $invoiceVatMultiplier, 2);
                                                 $lineIncVat = round($lineExcVat + $lineVat, 2);
 
                                                 $calcSubtotal += $lineExcVat;
                                                 $calcTax += $lineVat;
                                                 $calcTotal += $lineIncVat;
                                             @endphp
                                             <tr>
                                                 @if($isColVisible('row_number'))
                                                     <td class="text-center font-mono">{{ $rowCount }}</td>
                                                 @endif
                                                 @if($isColVisible('item_code'))
                                                     <td class="cell-code">{{ $sku }}</td>
                                                 @endif
                                                 @if($isColVisible('item_description'))
                                                     <td class="text-start font-bold" style="font-size: 0.72rem; line-height: 1.35; padding: 0.28rem 0.35rem;">{{ $name }}</td>
                                                 @endif
                                                 @if($isColVisible('quantity'))
                                                     <td class="text-center font-mono font-bold cell-num">{{ $qty }}</td>
                                                 @endif
                                                 @if($isColVisible('batch_expiry'))
                                                     <td class="text-center font-mono" style="font-size: 0.66rem; line-height: 1.25; white-space: normal; overflow-wrap: anywhere; font-weight: 700; color: {{ $expColor }};">{{ $batchExpiryText }}</td>
                                                 @endif
                                                 @if($isColVisible('unit_price'))
                                                     <td class="text-center font-mono cell-num">{{ number_format($unitPrice, 2) }}</td>
                                                 @endif
                                                 @if($isColVisible('disc_1'))
                                                     <td class="text-center font-mono cell-num">{{ $disc1 > 0 ? $disc1 . '%' : '0%' }}</td>
                                                 @endif
                                                 @if($isColVisible('disc_2'))
                                                     <td class="text-center font-mono cell-num">{{ $disc2 > 0 ? $disc2 . '%' : '0%' }}</td>
                                                 @endif
                                                 @if($isColVisible('total_exc_vat'))
                                                     <td class="text-center font-mono cell-num">{{ number_format($lineExcVat, 2) }}</td>
                                                 @endif
                                                 @if($isColVisible('vat_amount'))
                                                     <td class="text-center font-mono cell-num">{{ number_format($lineVat, 2) }}</td>
                                                 @endif
                                                 @if($isColVisible('total_inc_vat'))
                                                     <td class="text-center font-mono font-bold cell-num">{{ number_format($lineIncVat, 2) }}</td>
                                                 @endif
                                             </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $visibleColsCount }}" class="text-center" style="padding: 1rem; color: #64748b;">لا توجد أصناف مدرجة في الفاتورة.</td>
                                            </tr>
                                        @endforelse

                                        @for($i = $rowCount; $i < 4; $i++)
                                            <tr>
                                                @if($isColVisible('row_number'))
                                                    <td class="text-center font-mono text-slate-300">{{ $i + 1 }}</td>
                                                @endif
                                                @if($isColVisible('item_code')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('item_description')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('quantity')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('batch_expiry')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('unit_price')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('disc_1')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('disc_2')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('total_exc_vat')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('vat_amount')) <td>&nbsp;</td> @endif
                                                @if($isColVisible('total_inc_vat')) <td>&nbsp;</td> @endif
                                            </tr>
                                        @endfor
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    @elseif($secKey === 'totals_and_payments')
                        <!-- SECTION: Financial Totals & Payments Settlement -->
                        <div class="inv-drag-block" draggable="false" data-section-id="totals_and_payments">
                            <span class="inv-drag-handle">
                                <i class="fa-solid fa-grip-vertical"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'الملخص المالي والسداد' : 'Totals & Payments' }}</span>
                            </span>

                            <div class="inv-bottom-section">
                                <!-- Right: Totals Box Table -->
                                <div>
                                    <table class="totals-box-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 55%;">البيان</th>
                                                <th style="width: 45%;">القيمة</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="font-bold">{{ $tpl['totals_box']['label_subtotal_ar'] }}</td>
                                                <td class="text-center font-mono font-bold" id="disp-calc-subtotal" style="white-space: nowrap;">{{ currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) }} {{ number_format($finalSubtotal, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <td>{{ $tpl['totals_box']['label_extra_disc_pct_ar'] }}</td>
                                                <td class="text-center font-mono">{{ $extraDiscPct > 0 ? $extraDiscPct . '%' : '0%' }}</td>
                                            </tr>
                                            <tr>
                                                <td>{{ $tpl['totals_box']['label_extra_disc_val_ar'] }}</td>
                                                <td class="text-center font-mono" id="disp-calc-discount" style="white-space: nowrap;">{{ currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) }} {{ number_format($discount, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold">{{ $tpl['totals_box']['label_net_before_vat_ar'] }}</td>
                                                <td class="text-center font-mono font-bold" id="disp-calc-net" style="white-space: nowrap;">{{ currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) }} {{ number_format(max(0, $finalSubtotal - $discount), 2) }}</td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold">{{ $tpl['totals_box']['label_vat_ar'] }}</td>
                                                <td class="text-center font-mono font-bold" id="disp-calc-tax" style="white-space: nowrap;">{{ currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) }} {{ number_format($finalTax, 2) }}</td>
                                            </tr>
                                            <tr style="background-color: var(--inv-th-bg);">
                                                <td class="font-bold" style="font-size: 0.82rem;">{{ $tpl['totals_box']['label_grand_total_ar'] }}</td>
                                                <td class="text-center font-mono font-bold" id="disp-calc-grand-total" style="font-size: 0.88rem; white-space: nowrap;">
                                                    {{ currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) }} {{ number_format($finalTotal, 2) }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Left: Payment Settlement Table -->
                                <div>
                                    <table class="payment-box-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 38%;">البيان</th>
                                                <th style="width: 62%;">القيمة</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="font-bold" style="vertical-align: middle;">طريقة الدفع:</td>
                                                <td style="padding: 0.35rem 0.45rem;">
                                                    <div class="payment-methods-grid">
                                                        <span class="chk-item">
                                                            <span class="chk-box" id="chk-cash">{{ $isCash ? '✓' : '' }}</span>
                                                            <span>نقداً Cash</span>
                                                        </span>
                                                        <span class="chk-item">
                                                            <span class="chk-box" id="chk-bank">{{ $isBank ? '✓' : '' }}</span>
                                                            <span>تحويل بنكي Bank</span>
                                                        </span>
                                                        <span class="chk-item">
                                                            <span class="chk-box" id="chk-partial">{{ $isPartial ? '✓' : '' }}</span>
                                                            <span>دفع جزئي Partial</span>
                                                        </span>
                                                        <span class="chk-item">
                                                            <span class="chk-box" id="chk-cheque">{{ $isCheque ? '✓' : '' }}</span>
                                                            <span>شيك Cheque</span>
                                                        </span>
                                                        <span class="chk-item">
                                                            <span class="chk-box" id="chk-stripe">{{ in_array($payMethod, ['stripe', 'card']) ? '✓' : '' }}</span>
                                                            <span>بطاقة/Stripe</span>
                                                        </span>
                                                    </div>
                                                    <div style="margin-top: 0.35rem; display: flex; justify-content: flex-end;">
                                                        <button type="button" 
                                                                onclick="copyInvoicePaymentUrl('{{ $orderKey }}', this)" 
                                                                class="btn btn-outline btn-xs font-bold" 
                                                                style="font-size: 0.68rem; padding: 0.15rem 0.5rem; border-color: #6366f1; color: #4338ca; background: #eef2ff; border-radius: 6px;">
                                                            <i class="fa-solid fa-link mr-1 ml-1 text-indigo-500"></i>
                                                            <span class="btn-copy-label">{{ app()->getLocale() === 'ar' ? 'نسخ رابط الدفع المعتمد' : 'Copy Payment URL' }}</span>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold">المبلغ المدفوع:</td>
                                                <td class="font-mono font-bold" id="disp-paid-amount" style="white-space: nowrap;">{{ currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) }} {{ number_format($paidAmount, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold">المبلغ المتبقي:</td>
                                                <td class="font-mono font-bold" id="disp-due-balance" style="white-space: nowrap; color: {{ $finalDue > 0 ? '#b91c1c' : '#047857' }};">
                                                    {{ currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) }} {{ number_format($finalDue, 2) }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold">تاريخ الاستحقاق:</td>
                                                <td class="font-mono"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="due_date" id="disp-due-date">{{ $finalDue > 0 ? $dueDate : 'مسدد بالكامل' }}</span></bdi></td>
                                            </tr>
                                            <tr>
                                                <td class="font-bold">مرجع التحويل:</td>
                                                <td class="font-mono"><bdi dir="ltr"><span class="live-edit-field" contenteditable="false" data-field="payment_transaction_id" id="disp-bank-ref">{{ $bankRef ?: '—' }}</span></bdi></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    @elseif($secKey === 'signatures_stamp')
                        <!-- SECTION: Signatures & Official Stamp -->
                        <div class="inv-drag-block" draggable="false" data-section-id="signatures_stamp">
                            <span class="inv-drag-handle">
                                <i class="fa-solid fa-grip-vertical"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'التوقيعات والختم' : 'Signatures & Seal' }}</span>
                            </span>

                            <div class="signatures-grid">
                                <div class="sig-item">
                                    <span class="font-bold">{{ $tpl['signatures']['receiver_label_ar'] ?? 'المستلم' }}:</span>
                                    <div class="sig-line"></div>
                                </div>
                                <div class="sig-item">
                                    <span class="font-bold">{{ $tpl['signatures']['signature_label_ar'] ?? 'التوقيع' }}:</span>
                                    <div class="sig-line"></div>
                                </div>
                                <div class="sig-item">
                                    <span class="font-bold">{{ $tpl['signatures']['stamp_label_ar'] ?? 'الختم' }}:</span>
                                    <div class="stamp-box">
                                        Official Seal
                                    </div>
                                </div>
                            </div>
                        </div>

                    @elseif($secKey === 'footer_notes')
                        <!-- SECTION: Footer Notes & SFDA Compliance -->
                        @if(!empty($tpl['footer']['enabled']))
                            <div class="inv-drag-block" draggable="false" data-section-id="footer_notes">
                                <span class="inv-drag-handle">
                                    <i class="fa-solid fa-grip-vertical"></i>
                                    <span>{{ app()->getLocale() === 'ar' ? 'الشروط والملاحظات' : 'Footer Terms' }}</span>
                                </span>

                                <div class="inv-footer-notes">
                                    <p class="live-edit-field" contenteditable="false" data-field="terms_ar">{{ $tpl['footer']['terms_ar'] }}</p>
                                    <p style="font-size: 0.65rem; margin-top: 0.15rem; font-family: 'Outfit', sans-serif; direction: ltr;">
                                        {{ $tpl['footer']['terms_en'] }} &bull; ZATCA Tax Compliance &bull; SFDA Serialized
                                    </p>
                                </div>
                            </div>
                        @endif
                    @endif
                @endforeach
            </div>
        </div>
        </div>

        <!-- Floating 3D Interactive Control Sidebar (Active in Studio Mode) -->
        <aside class="studio-floating-panel" id="studioPanel">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid rgba(0,0,0,0.08); padding-bottom: 0.75rem;">
                <div style="font-weight: 900; font-size: 0.95rem; color: var(--color-text-primary); display: flex; align-items: center; gap: 0.4rem;">
                    <i class="fa-solid fa-sliders text-purple-600"></i>
                    <span>{{ app()->getLocale() === 'ar' ? 'لوحة التحرير اللحظي 3D' : 'Real-time Studio' }}</span>
                </div>
                <span class="badge" style="background: #6366f1; color: #fff; font-size: 0.65rem; padding: 0.2rem 0.5rem; border-radius: 999px;">Live Sync</span>
            </div>

            <!-- In-Place Edit Switch -->
            <div style="margin-bottom: 1rem; padding: 0.65rem; background: rgba(99, 102, 241, 0.06); border-radius: 8px; border: 1px solid rgba(99, 102, 241, 0.15);">
                <label style="display: flex; align-items: center; justify-content: space-between; cursor: pointer; font-weight: 700;">
                    <span>{{ app()->getLocale() === 'ar' ? 'تفعيل التحرير المباشر فوق الفاتورة' : 'Direct In-Place Editing' }}</span>
                    <input type="checkbox" id="chk-inplace-edit" onchange="toggleInPlaceEditing(this.checked)" style="width: 16px; height: 16px; accent-color: #6366f1;">
                </label>
                <p style="font-size: 0.7rem; color: #64748b; margin-top: 0.25rem;">
                    {{ app()->getLocale() === 'ar' ? 'يمكنك النقر على أي نص مباشرة داخل الفاتورة وتعديله فورياً.' : 'Click any highlighted text on invoice canvas to edit directly.' }}
                </p>
            </div>

            <!-- Quick Form Controls (Instantly reflected on Invoice) -->
            <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.25rem;">
                <div>
                    <label style="font-size: 0.75rem; font-weight: 800; color: var(--color-text-secondary); display: block; margin-bottom: 0.2rem;">اسم العميل / المركز:</label>
                    <input type="text" id="inp-cust-name" value="{{ $custName }}" oninput="updateFieldLive('customer_name', this.value)" class="form-control text-xs font-bold" style="width: 100%; padding: 0.4rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>

                <div>
                    <label style="font-size: 0.75rem; font-weight: 800; color: var(--color-text-secondary); display: block; margin-bottom: 0.2rem;">رقم هاتف العميل:</label>
                    <input type="text" id="inp-cust-phone" value="{{ $custPhone }}" oninput="updateFieldLive('customer_phone', this.value)" class="form-control text-xs font-mono" dir="ltr" style="width: 100%; padding: 0.4rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>

                <div>
                    <label style="font-size: 0.75rem; font-weight: 800; color: var(--color-text-secondary); display: block; margin-bottom: 0.2rem;">عنوان العميل والفرع:</label>
                    <input type="text" id="inp-cust-addr" value="{{ $custAddress }}" oninput="updateFieldLive('shipping_address', this.value)" class="form-control text-xs" style="width: 100%; padding: 0.4rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label style="font-size: 0.75rem; font-weight: 800; color: var(--color-text-secondary); display: block; margin-bottom: 0.2rem;">رقم الفاتورة:</label>
                        <input type="text" id="inp-inv-num" value="{{ $invNum }}" oninput="updateFieldLive('invoice_number', this.value)" class="form-control text-xs font-mono font-bold" style="width: 100%; padding: 0.4rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                    </div>
                    <div>
                        <label style="font-size: 0.75rem; font-weight: 800; color: var(--color-text-secondary); display: block; margin-bottom: 0.2rem;">تاريخ الفاتورة:</label>
                        <input type="date" id="inp-inv-date" value="{{ $invDate }}" oninput="updateFieldLive('date', this.value)" class="form-control text-xs font-mono" style="width: 100%; padding: 0.35rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label style="font-size: 0.75rem; font-weight: 800; color: var(--color-text-secondary); display: block; margin-bottom: 0.2rem;">الخصم الإضافي ({{ currency_code() }}):</label>
                        <input type="number" step="0.01" id="inp-discount" value="{{ $discount }}" oninput="updateFinancialsLive()" class="form-control text-xs font-mono font-bold" style="width: 100%; padding: 0.4rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                    </div>
                    <div>
                        <label style="font-size: 0.75rem; font-weight: 800; color: var(--color-text-secondary); display: block; margin-bottom: 0.2rem;">المبلغ المدفوع ({{ currency_code() }}):</label>
                        <input type="number" step="0.01" id="inp-paid" value="{{ $paidAmount }}" oninput="updateFinancialsLive()" class="form-control text-xs font-mono font-bold" style="width: 100%; padding: 0.4rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                    </div>
                </div>

                <div>
                    <label style="font-size: 0.75rem; font-weight: 800; color: var(--color-text-secondary); display: block; margin-bottom: 0.2rem;">طريقة الدفع الحالية:</label>
                    <select id="inp-pay-method" onchange="updatePaymentMethodLive(this.value)" class="form-control text-xs font-bold" style="width: 100%; padding: 0.4rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                        <option value="bank_transfer" {{ $payMethod === 'bank_transfer' ? 'selected' : '' }}>تحويل بنكي Bank</option>
                        <option value="cash" {{ $payMethod === 'cash' ? 'selected' : '' }}>نقداً Cash</option>
                        <option value="cheque" {{ $payMethod === 'cheque' ? 'selected' : '' }}>شيك Cheque</option>
                        <option value="partial" {{ $isPartial ? 'selected' : '' }}>دفع جزئي Partial</option>
                        <option value="stripe" {{ in_array($payMethod, ['stripe', 'card']) ? 'selected' : '' }}>بطاقة ائتمانية / مدى (Stripe Online)</option>
                    </select>
                    <button type="button" 
                            id="btnSidebarCopyPayUrl" 
                            onclick="copyInvoicePaymentUrl('{{ $orderKey }}', this)" 
                            class="btn btn-outline btn-xs font-bold w-full" 
                            style="margin-top: 0.4rem; border-color: #6366f1; color: #4338ca; background: #eef2ff; border-radius: 6px; padding: 0.35rem 0.6rem;">
                        <i class="fa-solid fa-link mr-1 ml-1 text-indigo-500"></i>
                        <span class="btn-copy-label">{{ app()->getLocale() === 'ar' ? 'نسخ رابط الدفع المعتمد للعميل (Stripe)' : 'Copy Payment URL (Stripe)' }}</span>
                    </button>
                </div>
            </div>

            <!-- Drag and Drop Ordering Helper -->
            <div style="border-top: 1px solid rgba(0,0,0,0.08); padding-top: 0.75rem; margin-bottom: 1rem;">
                <div style="font-weight: 800; font-size: 0.78rem; color: var(--color-text-primary); margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-up-down-left-right text-indigo-500 mr-1 ml-1"></i>
                    {{ app()->getLocale() === 'ar' ? 'ترتيب أقسام الفاتورة (سحب وإفلات)' : 'Drag & Drop Section Order' }}
                </div>
                <p style="font-size: 0.68rem; color: #64748b;">
                    {{ app()->getLocale() === 'ar' ? 'امسك أي قسم من علامة (⠿) واسحبه لأعلى أو لأسفل، وسيتم تحديث الفاتورة فورياً.' : 'Drag any section block by its handle up or down to reorder visually.' }}
                </p>
            </div>

            <!-- Save & Reset Action Buttons -->
            <div style="display: flex; gap: 0.5rem; flex-direction: column;">
                <button type="button" class="btn btn-primary btn-sm font-bold w-full" onclick="saveRealtimeInvoice()">
                    <i class="fa-solid fa-check mr-1 ml-1"></i>
                    <span>{{ app()->getLocale() === 'ar' ? 'حفظ وتثبيت التعديلات' : 'Commit Changes' }}</span>
                </button>
                <button type="button" class="btn btn-secondary btn-sm font-bold w-full" onclick="resetSectionsOrder()">
                    <i class="fa-solid fa-rotate-left mr-1 ml-1"></i>
                    <span>{{ app()->getLocale() === 'ar' ? 'استعادة الترتيب القياسي' : 'Reset Layout' }}</span>
                </button>
            </div>
        </aside>

    </div>

    <!-- Interactive JavaScript Engine for Real-time 3D, In-Place Editing, and Drag & Drop -->
    <script>
        const updateUrl = "{{ route('admin.invoices.update', $orderKey) }}";
        const csrfToken = "{{ csrf_token() }}";
        
        let subtotalBase = {{ (float)$finalSubtotal }};
        const invoiceTaxFactor = {{ (float) $activeTaxFactor }};
        const invoiceCurrency = "{{ $activeCurrency }}";
        let isStudioActive = false;
        let isTiltActive = false;
        let draggedBlock = null;

        // 1. Toggle 3D Studio Mode
        function toggleStudioMode() {
            isStudioActive = !isStudioActive;
            const scene = document.getElementById('invoiceScene');
            const btnTxt = document.getElementById('txt-studio-toggle');
            const blocks = document.querySelectorAll('.inv-drag-block');

            if (isStudioActive) {
                scene.classList.add('studio-active');
                btnTxt.innerText = "{{ app()->getLocale() === 'ar' ? 'إغلاق الاستوديو' : 'Exit Studio' }}";
                blocks.forEach(b => b.setAttribute('draggable', 'true'));
                initDragAndDrop();
            } else {
                scene.classList.remove('studio-active');
                btnTxt.innerText = "{{ app()->getLocale() === 'ar' ? 'استوديو التحرير 3D' : '3D Live Studio' }}";
                blocks.forEach(b => b.setAttribute('draggable', 'false'));
                toggleInPlaceEditing(false);
                document.getElementById('chk-inplace-edit').checked = false;
            }
        }

        // 2. Toggle Realistic 3D Tilt Physics
        function toggleTiltEffect() {
            isTiltActive = !isTiltActive;
            const canvas = document.getElementById('invoiceCanvas');
            const btn = document.getElementById('btn-toggle-tilt');

            if (isTiltActive) {
                canvas.classList.add('is-tilting');
                btn.classList.add('btn-primary');
                btn.classList.remove('btn-secondary');
                attachTiltListeners();
            } else {
                canvas.classList.remove('is-tilting');
                canvas.style.transform = 'none';
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-secondary');
                removeTiltListeners();
            }
        }

        function handleMouseMoveTilt(e) {
            if (!isTiltActive) return;
            const canvas = document.getElementById('invoiceCanvas');
            const rect = canvas.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            
            const rotateX = ((y - centerY) / centerY) * -5; // max 5 deg tilt
            const rotateY = ((x - centerX) / centerX) * 5;
            
            canvas.style.transform = `perspective(1600px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.008, 1.008, 1.008)`;

            const sheen = document.getElementById('canvasSheen');
            if (sheen) {
                sheen.style.background = `radial-gradient(circle at ${(x / rect.width) * 100}% ${(y / rect.height) * 100}%, rgba(255,255,255,0.4) 0%, rgba(255,255,255,0) 65%)`;
            }
        }

        function handleMouseLeaveTilt() {
            if (!isTiltActive) return;
            const canvas = document.getElementById('invoiceCanvas');
            canvas.style.transform = 'perspective(1600px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
        }

        function attachTiltListeners() {
            const canvas = document.getElementById('invoiceCanvas');
            canvas.addEventListener('mousemove', handleMouseMoveTilt);
            canvas.addEventListener('mouseleave', handleMouseLeaveTilt);
        }

        function removeTiltListeners() {
            const canvas = document.getElementById('invoiceCanvas');
            canvas.removeEventListener('mousemove', handleMouseMoveTilt);
            canvas.removeEventListener('mouseleave', handleMouseLeaveTilt);
        }

        // 3. Native HTML5 Drag and Drop Reordering
        function initDragAndDrop() {
            const container = document.getElementById('invoiceBlocksContainer');
            const blocks = container.querySelectorAll('.inv-drag-block');

            blocks.forEach(block => {
                block.addEventListener('dragstart', (e) => {
                    draggedBlock = block;
                    block.classList.add('dragging');
                    e.dataTransfer.effectAllowed = 'move';
                });

                block.addEventListener('dragend', () => {
                    draggedBlock = null;
                    block.classList.remove('dragging');
                    blocks.forEach(b => b.classList.remove('drag-over'));
                });

                block.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                    if (draggedBlock && draggedBlock !== block) {
                        block.classList.add('drag-over');
                    }
                });

                block.addEventListener('dragleave', () => {
                    block.classList.remove('drag-over');
                });

                block.addEventListener('drop', (e) => {
                    e.preventDefault();
                    block.classList.remove('drag-over');
                    if (draggedBlock && draggedBlock !== block) {
                        const allBlocks = [...container.querySelectorAll('.inv-drag-block')];
                        const fromIdx = allBlocks.indexOf(draggedBlock);
                        const toIdx = allBlocks.indexOf(block);

                        if (fromIdx < toIdx) {
                            block.after(draggedBlock);
                        } else {
                            block.before(draggedBlock);
                        }
                    }
                });
            });
        }

        // 4. In-Place Direct Editing on Canvas
        function toggleInPlaceEditing(enable) {
            const editableFields = document.querySelectorAll('.live-edit-field');
            editableFields.forEach(el => {
                el.contentEditable = enable ? 'true' : 'false';
                if (enable) {
                    el.onblur = function() {
                        const fieldName = el.getAttribute('data-field');
                        const val = el.innerText.trim();
                        syncFieldToInput(fieldName, val);
                    };
                } else {
                    el.onblur = null;
                }
            });
        }

        function syncFieldToInput(field, val) {
            if (field === 'customer_name') document.getElementById('inp-cust-name').value = val;
            if (field === 'customer_phone') document.getElementById('inp-cust-phone').value = val;
            if (field === 'shipping_address') document.getElementById('inp-cust-addr').value = val;
            if (field === 'invoice_number') document.getElementById('inp-inv-num').value = val;
            if (field === 'date') document.getElementById('inp-inv-date').value = val;
        }

        // 5. Update Field in Real Time from Sidebar inputs
        function updateFieldLive(field, value) {
            if (field === 'customer_name') {
                document.getElementById('disp-cust-name').innerText = value;
            } else if (field === 'customer_phone') {
                document.getElementById('disp-cust-phone').innerText = value;
            } else if (field === 'shipping_address') {
                document.getElementById('disp-cust-addr').innerText = value;
            } else if (field === 'invoice_number') {
                document.getElementById('disp-inv-num').innerText = value;
            } else if (field === 'date') {
                document.getElementById('disp-inv-date').innerText = value;
            }
        }

        // 6. Dynamic Financials Calculation in Real Time
        function updateFinancialsLive() {
            const discountInp = parseFloat(document.getElementById('inp-discount').value) || 0;
            const paidInp = parseFloat(document.getElementById('inp-paid').value) || 0;

            const netBeforeVat = Math.max(0, subtotalBase - discountInp);
            const vatAmount = netBeforeVat * {{ json_encode(\App\Services\TaxService::getMultiplier()) }};
            const grandTotal = netBeforeVat + vatAmount;
            const dueBalance = Math.max(0, grandTotal - paidInp);

            document.getElementById('disp-calc-discount').innerText = @json(currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) . ' ') + discountInp.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('disp-calc-net').innerText = @json(currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) . ' ') + netBeforeVat.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('disp-calc-tax').innerText = @json(currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) . ' ') + vatAmount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('disp-calc-grand-total').innerText = @json(currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) . ' ') + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            
            document.getElementById('disp-paid-amount').innerText = @json(currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) . ' ') + paidInp.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            
            const dueEl = document.getElementById('disp-due-balance');
            dueEl.innerText = @json(currency_symbol($isModel ? ($order->currency ?? null) : ($order['currency'] ?? null)) . ' ') + dueBalance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            dueEl.style.color = dueBalance > 0 ? '#b91c1c' : '#047857';

            if (dueBalance <= 0) {
                document.getElementById('disp-due-date').innerText = 'مسدد بالكامل';
            }
        }

        // 7. Update Payment Method Checkboxes in Real Time
        function updatePaymentMethodLive(method) {
            document.getElementById('chk-partial').innerText = method === 'partial' ? '✓' : '';
            document.getElementById('chk-cheque').innerText = method === 'cheque' ? '✓' : '';
            document.getElementById('chk-bank').innerText = method === 'bank_transfer' ? '✓' : '';
            document.getElementById('chk-cash').innerText = method === 'cash' ? '✓' : '';
        }

        // 8. Commit & Persist Changes via AJAX
        function saveRealtimeInvoice() {
            const saveBtn = document.getElementById('btn-save-invoice');
            const originalHtml = saveBtn.innerHTML;
            saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1 ml-1"></i> <span>جارٍ الحفظ...</span>';
            saveBtn.disabled = true;

            // Collect current ordered sections
            const container = document.getElementById('invoiceBlocksContainer');
            const orderedSections = [...container.querySelectorAll('.inv-drag-block')].map(b => b.getAttribute('data-section-id'));

            const payload = {
                _token: csrfToken,
                customer_name: document.getElementById('inp-cust-name').value,
                customer_phone: document.getElementById('inp-cust-phone').value,
                shipping_address: document.getElementById('inp-cust-addr').value,
                invoice_number: document.getElementById('inp-inv-num').value,
                date: document.getElementById('inp-inv-date').value,
                discount: parseFloat(document.getElementById('inp-discount').value) || 0,
                payment_method: document.getElementById('inp-pay-method').value,
                sections_order: orderedSections,
            };

            fetch(updateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            })
            .then(res => res.json())
            .then(data => {
                saveBtn.innerHTML = '<i class="fa-solid fa-check mr-1 ml-1 text-emerald-300"></i> <span>تم الحفظ!</span>';
                setTimeout(() => {
                    saveBtn.innerHTML = originalHtml;
                    saveBtn.disabled = false;
                }, 2000);
            })
            .catch(err => {
                console.error('Error saving invoice details:', err);
                saveBtn.innerHTML = originalHtml;
                saveBtn.disabled = false;
                alert('حدث خطأ أثناء حفظ التعديلات.');
            });
        }

        // 9. Reset Sections Order
        function resetSectionsOrder() {
            const defaultOrder = [
                'header_company_client',
                'title_banner',
                'items_table',
                'totals_and_payments',
                'signatures_stamp',
                'footer_notes',
            ];
            const container = document.getElementById('invoiceBlocksContainer');
            defaultOrder.forEach(secId => {
                const el = container.querySelector(`[data-section-id="${secId}"]`);
                if (el) container.appendChild(el);
            });
        }
    </script>
</x-layouts.admin>
