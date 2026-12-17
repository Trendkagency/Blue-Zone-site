@php $isAr = app()->getLocale() === 'ar'; @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $purchaseReturn->debit_note_number ?: $purchaseReturn->return_number }} — Blue Zone</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        body { font-family: 'Cairo', system-ui, -apple-system, sans-serif; background: #F1F5F9; color: #0F172A; margin: 0; padding: 1.5rem; }
        .no-print { max-width: 860px; margin: 0 auto 1rem auto; display: flex; justify-content: space-between; align-items: center; background: #FFFFFF; padding: 0.75rem 1.25rem; border-radius: 0.75rem; border: 1px solid #E2E8F0; }
        .sheet { max-width: 860px; margin: 0 auto; background: #FFFFFF; padding: 2.25rem; border-radius: 0.75rem; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08); }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #062B49; padding-bottom: 1.25rem; margin-bottom: 1.5rem; }
        .brand { font-size: 1.5rem; font-weight: 900; color: #062B49; }
        .badge { display: inline-block; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 800; background: #E0F2FE; color: #0A4F78; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.5rem; }
        .box { border: 1px solid #E2E8F0; border-radius: 0.65rem; padding: 0.9rem 1rem; font-size: 0.82rem; line-height: 1.6; }
        .box h4 { margin: 0 0 0.4rem 0; font-size: 0.72rem; text-transform: uppercase; color: #64748B; letter-spacing: 0.05em; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; font-size: 0.82rem; }
        th { background: #062B49; color: #FFFFFF; padding: 0.6rem 0.75rem; text-align: start; font-weight: 700; }
        td { padding: 0.6rem 0.75rem; border-bottom: 1px solid #E2E8F0; }
        .totals { width: 320px; margin-inline-start: auto; }
        .totals td { border: none; padding: 0.35rem 0.5rem; }
        .totals tr.grand td { border-top: 2px solid #062B49; font-weight: 900; font-size: 1rem; color: #062B49; padding-top: 0.6rem; }
        .sigs { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 2rem; margin-top: 3rem; padding-top: 1.5rem; border-top: 1px dashed #CBD5E1; text-align: center; font-size: 0.75rem; color: #64748B; }
        .sig-line { height: 1px; background: #94A3B8; margin: 2.25rem 0.5rem 0.4rem 0.5rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 0.9rem; border-radius: 0.5rem; font-size: 0.8rem; font-weight: 700; text-decoration: none; border: 1px solid #CBD5E1; cursor: pointer; background: #FFFFFF; color: #0F172A; }
        .btn-primary { background: #0A4F78; color: #FFFFFF; border-color: #0A4F78; }
        @media print {
            body { background: #FFFFFF; padding: 0; }
            .no-print { display: none; }
            .sheet { box-shadow: none; padding: 0.5rem; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <strong>{{ $isAr ? 'معاينة طباعة إشعار المرتجع والخصم' : 'RTV & Supplier Debit Note Print Preview' }}</strong>
        <div style="display:flex; gap:0.5rem;">
            <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-print"></i> {{ $isAr ? 'طباعة / PDF' : 'Print / PDF' }}</button>
            <a href="{{ route('admin.purchase-returns.show', $purchaseReturn) }}" class="btn">{{ $isAr ? 'عودة' : 'Back' }}</a>
        </div>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <div class="brand"><span style="color:#2A8FC2;">BLUE</span> ZONE</div>
                <div style="font-size:0.78rem; color:#475569; margin-top:0.25rem;">
                    {{ $isAr ? 'مستند مرتجع مشتريات وإشعار خصم مورد' : 'Return to Vendor (RTV) & Supplier Debit Note' }}
                </div>
            </div>
            <div style="text-align: end;">
                <span class="badge">{{ $purchaseReturn->status->label($isAr ? 'ar' : 'en') }}</span>
                <div style="font-size:1.1rem; font-weight:900; margin-top:0.4rem; font-family:monospace;">{{ $purchaseReturn->return_number }}</div>
                @if($purchaseReturn->debit_note_number)
                    <div style="font-size:0.85rem; font-weight:800; color:#059669; font-family:monospace;">
                        {{ $isAr ? 'إشعار خصم:' : 'Debit Note:' }} {{ $purchaseReturn->debit_note_number }}
                    </div>
                @endif
                <div style="font-size:0.78rem; color:#64748B; margin-top:0.25rem;">
                    {{ $isAr ? 'التاريخ:' : 'Date:' }} {{ $purchaseReturn->return_date?->format('Y-m-d') }}
                </div>
            </div>
        </div>

        <div class="grid">
            <div class="box">
                <h4>{{ $isAr ? 'بيانات المورد' : 'Supplier Information' }}</h4>
                <div style="font-weight:800; font-size:0.95rem;">{{ $purchaseReturn->supplier?->name }}</div>
                <div>{{ $isAr ? 'كود المورد:' : 'Code:' }} {{ $purchaseReturn->supplier?->code ?? '—' }}</div>
                <div>{{ $purchaseReturn->supplier?->email ?? '' }} {{ $purchaseReturn->supplier?->phone ? '• ' . $purchaseReturn->supplier->phone : '' }}</div>
            </div>
            <div class="box">
                <h4>{{ $isAr ? 'مرجع أمر الشراء والموافقة' : 'PO & Approval Reference' }}</h4>
                <div><strong>{{ $isAr ? 'أمر الشراء:' : 'PO #:' }}</strong> <span style="font-family:monospace;">{{ $purchaseReturn->purchaseOrder?->po_number }}</span></div>
                @if($purchaseReturn->purchaseInvoice)
                    <div><strong>{{ $isAr ? 'فاتورة المشتريات:' : 'Vendor Bill:' }}</strong> <span style="font-family:monospace;">{{ $purchaseReturn->purchaseInvoice->invoice_number }}</span></div>
                @endif
                <div><strong>{{ $isAr ? 'السبب:' : 'Reason:' }}</strong> {{ $purchaseReturn->reason }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:40px; text-align:center;">#</th>
                    <th>{{ $isAr ? 'الصنف' : 'Item Description' }}</th>
                    <th>{{ $isAr ? 'التشغيلة' : 'Batch' }}</th>
                    <th>{{ $isAr ? 'الحالة' : 'Condition' }}</th>
                    <th style="text-align:center;">{{ $isAr ? 'الكمية' : 'Qty' }}</th>
                    <th style="text-align:end;">{{ $isAr ? 'تكلفة الوحدة' : 'Unit Cost' }}</th>
                    <th style="text-align:end;">{{ $isAr ? 'الإجمالي' : 'Total' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchaseReturn->items as $idx => $it)
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $it->item_name }}</strong>
                            <div style="font-size:0.72rem; color:#64748B; font-family:monospace;">{{ $it->item_sku }}</div>
                        </td>
                        <td style="font-family:monospace;">{{ $it->productBatch?->batch_number ?? $it->rawMaterialBatch?->batch_number ?? '—' }}</td>
                        <td>{{ $it->condition_label }}</td>
                        <td style="text-align:center; font-family:monospace; font-weight:700;">{{ rtrim(rtrim(number_format((float) $it->return_qty, 4), '0'), '.') }}</td>
                        <td style="text-align:end; font-family:monospace;">{{ number_format((float) $it->unit_cost, 2) }}</td>
                        <td style="text-align:end; font-family:monospace; font-weight:700;">{{ number_format((float) $it->line_total, 2) }} {{ $purchaseReturn->currency }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>{{ $isAr ? 'المجموع الفرعي:' : 'Subtotal:' }}</td>
                <td style="text-align:end; font-family:monospace;">{{ number_format((float) $purchaseReturn->subtotal, 2) }} {{ $purchaseReturn->currency }}</td>
            </tr>
            <tr>
                <td>{{ $isAr ? 'ضريبة القيمة المضافة' : 'VAT' }} ({{ rtrim(rtrim(number_format((float) $purchaseReturn->tax_rate, 2), '0'), '.') }}%):</td>
                <td style="text-align:end; font-family:monospace;">{{ number_format((float) $purchaseReturn->tax_amount, 2) }} {{ $purchaseReturn->currency }}</td>
            </tr>
            <tr class="grand">
                <td>{{ $isAr ? 'إجمالي إشعار الخصم:' : 'Total Debit Note:' }}</td>
                <td style="text-align:end; font-family:monospace;">{{ number_format((float) $purchaseReturn->total_amount, 2) }} {{ $purchaseReturn->currency }}</td>
            </tr>
        </table>

        <div class="sigs">
            <div>
                <div class="sig-line"></div>
                <div>{{ $isAr ? 'مُعد المرتجع' : 'Prepared By' }} ({{ $purchaseReturn->creator?->name ?? '—' }})</div>
            </div>
            <div>
                <div class="sig-line"></div>
                <div>{{ $isAr ? 'المعتمد المالي / الإداري' : 'Approved By' }} ({{ $purchaseReturn->approver?->name ?? 'Pending' }})</div>
            </div>
            <div>
                <div class="sig-line"></div>
                <div>{{ $isAr ? 'توقيع استلام المورد' : 'Supplier Receipt Signature' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
