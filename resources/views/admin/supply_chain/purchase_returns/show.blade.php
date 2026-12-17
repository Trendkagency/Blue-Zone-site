@php
    $isAr = app()->getLocale() === 'ar';
    $status = $purchaseReturn->status;
    $statusVal = $status->value;
    $isRejected = $status === \App\Enums\PurchaseReturnStatus::Rejected;
    $isCancelled = $status === \App\Enums\PurchaseReturnStatus::Cancelled;
    $isApproved = $status === \App\Enums\PurchaseReturnStatus::Approved;
    $isPending = $status === \App\Enums\PurchaseReturnStatus::PendingApproval;
@endphp
<x-layouts.admin
    :pageTitle="($isAr ? 'مرتجع أمر الشراء: ' : 'PO Return: ') . $purchaseReturn->return_number"
    :pageSubtitle="($isAr ? 'أمر الشراء: ' : 'PO: ') . ($purchaseReturn->purchaseOrder?->po_number ?? '—') . ' • ' . ($purchaseReturn->supplier?->name ?? 'Vendor')"
    :breadcrumbs="[
        ($isAr ? 'مرتجعات أوامر الشراء' : 'PO Returns') => route('admin.purchase-returns.index'),
        $purchaseReturn->return_number => '#'
    ]"
>
    <x-slot name="actions">
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.purchase-returns.index') }}" class="btn btn-secondary btn-sm font-bold">
                <i class="fa-solid fa-arrow-left rtl:rotate-180 mr-1 ml-1"></i>
                {{ $isAr ? 'العودة للقائمة' : 'Back to Returns' }}
            </a>

            <a href="{{ route('admin.purchase-returns.print', $purchaseReturn) }}" target="_blank" class="btn btn-secondary btn-sm font-bold">
                <i class="fa-solid fa-print mr-1 ml-1"></i>
                {{ $isAr ? 'طباعة إشعار المرتجع / الخصم' : 'Print RTV / Debit Note' }}
            </a>

            @if($purchaseReturn->isEditable())
                <a href="{{ route('admin.purchase-returns.edit', $purchaseReturn) }}" class="btn btn-outline btn-sm font-bold">
                    <i class="fa-solid fa-pen-to-square mr-1 ml-1"></i>
                    {{ $isAr ? 'تعديل' : 'Edit' }}
                </a>

                <form method="POST" action="{{ route('admin.purchase-returns.submit', $purchaseReturn) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm font-bold shadow-sm">
                        <i class="fa-solid fa-paper-plane mr-1 ml-1"></i>
                        {{ $isRejected ? ($isAr ? 'إعادة الرفع للموافقة' : 'Resubmit for Approval') : ($isAr ? 'رفع للموافقة (Approval)' : 'Submit for Approval') }}
                    </button>
                </form>
            @endif

            @if($isPending && $canApprove)
                <form method="POST" action="{{ route('admin.purchase-returns.approve', $purchaseReturn) }}" onsubmit="return confirm('{{ $isAr ? 'هل أنت متأكد من اعتماد مرتجع أمر الشراء؟ سيتم خصم الكميات من المخزون والباتشات وإصدار إشعار خصم رسمي (Debit Note) فوراً.' : 'Approve this PO Return? Stock & batches will be deducted and an official Supplier Debit Note will be issued immediately.' }}')">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm font-bold shadow-sm">
                        <i class="fa-solid fa-stamp mr-1 ml-1"></i>
                        {{ $isAr ? 'اعتماد المرتجع وتنفيذ الخصم' : 'Approve & Execute Return' }}
                    </button>
                </form>

                <button type="button" onclick="openModal('rejectReturnModal')" class="btn btn-danger btn-sm font-bold shadow-sm">
                    <i class="fa-solid fa-xmark mr-1 ml-1"></i>
                    {{ $isAr ? 'رفض المرتجع' : 'Reject' }}
                </button>
            @endif

            @if(! $isApproved && ! $isCancelled)
                <form method="POST" action="{{ route('admin.purchase-returns.cancel', $purchaseReturn) }}" onsubmit="return confirm('{{ $isAr ? 'هل أنت متأكد من إلغاء طلب المرتجع؟' : 'Cancel this PO Return request?' }}')">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm font-bold text-rose-600 dark:text-rose-400">
                        <i class="fa-solid fa-ban mr-1 ml-1"></i>
                        {{ $isAr ? 'إلغاء الطلب' : 'Cancel' }}
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    @if($errors->any())
        <div class="p-4 mb-5 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 text-rose-800 dark:text-rose-300 text-xs space-y-1">
            @foreach($errors->all() as $err)
                <div class="flex items-center gap-2"><i class="fa-solid fa-circle-exclamation text-rose-500"></i><span>{{ $err }}</span></div>
            @endforeach
        </div>
    @endif

    <!-- Status Banners -->
    @if($isApproved && $purchaseReturn->debit_note_number)
        <div class="p-4 mb-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/35 border border-emerald-200 dark:border-emerald-700/60 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-file-invoice-dollar text-lg"></i>
                </div>
                <div>
                    <div class="text-sm font-black text-emerald-900 dark:text-emerald-200">
                        {{ $isAr ? 'تم اعتماد المرتجع وإصدار إشعار الخصم الرسمي للمورد' : 'PO Return Approved & Supplier Debit Note Issued' }}
                    </div>
                    <div class="text-xs text-emerald-700 dark:text-emerald-300">
                        {{ $isAr ? 'رقم إشعار الخصم (Debit Note):' : 'Debit Note #:' }}
                        <strong class="font-mono">{{ $purchaseReturn->debit_note_number }}</strong>
                        • {{ $isAr ? 'تم خصم المخزون وتحديث كميات المرتجع على أمر الشراء.' : 'Inventory & PO returned quantities updated atomically.' }}
                    </div>
                </div>
            </div>
            <a href="{{ route('admin.purchase-returns.print', $purchaseReturn) }}" target="_blank" class="btn btn-success btn-sm font-bold">
                <i class="fa-solid fa-print mr-1 ml-1"></i> {{ $isAr ? 'طباعة إشعار الخصم' : 'Print Debit Note' }}
            </a>
        </div>
    @endif

    @if($isRejected)
        <div class="p-4 mb-5 rounded-2xl bg-rose-50 dark:bg-rose-950/35 border border-rose-200 dark:border-rose-700/60 flex items-start gap-3">
            <i class="fa-solid fa-circle-xmark text-rose-600 dark:text-rose-400 text-xl mt-0.5"></i>
            <div class="space-y-1">
                <div class="text-sm font-black text-rose-900 dark:text-rose-200">
                    {{ $isAr ? 'تم رفض المرتجع — يرجى المراجعة والتعديل ثم إعادة الرفع للاعتماد' : 'PO Return Rejected — Review, Edit & Resubmit for Approval' }}
                </div>
                <div class="text-xs text-rose-800 dark:text-rose-300">
                    <strong>{{ $isAr ? 'سبب الرفض:' : 'Rejection Reason:' }}</strong> {{ $purchaseReturn->rejection_reason }}
                </div>
                <div class="text-[11px] text-rose-600 dark:text-rose-400">
                    {{ $isAr ? 'بواسطة:' : 'Reviewed By:' }} {{ $purchaseReturn->rejector?->name ?? 'Approver' }}
                    • {{ $purchaseReturn->rejected_at?->format('Y-m-d H:i') }}
                </div>
            </div>
        </div>
    @endif

    @if($isPending && ! $canApprove)
        <div class="p-4 mb-5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-700/60 flex items-center gap-3 text-xs text-amber-800 dark:text-amber-300">
            <i class="fa-solid fa-shield-halved text-lg text-amber-600 dark:text-amber-400"></i>
            <span>
                {{ $isAr
                    ? 'هذا المرتجع بانتظار موافقة معتمد مخوّل (تطبيقاً لقاعدة فصل المهام Separation of Duties، لا يمكن لمنشئ الطلب اعتماده بنفسه).'
                    : 'This PO Return is awaiting approval from an authorized approver (Separation of Duties: creators cannot self-approve).' }}
            </span>
        </div>
    @endif

    <!-- Workflow Stepper -->
    <div class="card p-5 mb-6 border border-slate-200/80 dark:border-[#15456E] rounded-2xl">
        @php
            $stepOrderMap = ['draft' => 1, 'pending_approval' => 2, 'approved' => 3, 'rejected' => 2, 'cancelled' => 1];
            $curOrder = $stepOrderMap[$statusVal] ?? 1;
            $stepperItems = [
                ['key' => 'draft', 'order' => 1, 'icon' => 'fa-file-pen', 'label' => $isAr ? 'مسودة الطلب' : 'Draft Request'],
                ['key' => 'pending_approval', 'order' => 2, 'icon' => 'fa-hourglass-half', 'label' => $isAr ? 'بانتظار الموافقة (Approval)' : 'Pending Approval'],
                ['key' => 'approved', 'order' => 3, 'icon' => 'fa-stamp', 'label' => $isAr ? 'معتمد + خصم مخزون + Debit Note' : 'Approved & Executed'],
            ];
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @foreach($stepperItems as $st)
                @php
                    $isCur = $statusVal === $st['key'];
                    $isDone = $st['order'] < $curOrder || $isApproved;
                @endphp
                <div class="flex items-center gap-3 p-3 rounded-xl border {{ $isCur ? 'bg-sky-50 dark:bg-sky-950/40 border-sky-300 dark:border-sky-700' : ($isDone ? 'bg-emerald-50/60 dark:bg-emerald-950/25 border-emerald-200 dark:border-emerald-800' : 'bg-slate-50/60 dark:bg-slate-900/30 border-slate-200/70 dark:border-slate-800 opacity-65') }}">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold {{ $isDone ? 'bg-emerald-600 text-white' : ($isCur ? 'bg-sky-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-500') }}">
                        <i class="fa-solid {{ $isDone ? 'fa-check' : $st['icon'] }}"></i>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold uppercase text-slate-400">Step {{ $st['order'] }}</div>
                        <div class="text-xs font-bold text-slate-800 dark:text-white">{{ $st['label'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Summary Info Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
        <div class="card p-5 border border-slate-200/80 dark:border-[#15456E] rounded-2xl space-y-2 text-xs">
            <h4 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 pb-2">
                <i class="fa-solid fa-clipboard-list text-sky-500 mr-1 ml-1"></i> {{ $isAr ? 'بيانات أمر الشراء والمورد' : 'Source PO & Supplier' }}
            </h4>
            <div>
                <span class="text-slate-400 block">{{ $isAr ? 'أمر الشراء:' : 'Purchase Order:' }}</span>
                <a href="{{ route('admin.purchase-orders.show', $purchaseReturn->purchaseOrder) }}" class="font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline">
                    {{ $purchaseReturn->purchaseOrder?->po_number }}
                </a>
            </div>
            <div>
                <span class="text-slate-400 block">{{ $isAr ? 'المورد:' : 'Supplier:' }}</span>
                <span class="font-bold text-slate-900 dark:text-white">{{ $purchaseReturn->supplier?->name }}</span>
            </div>
            <div>
                <span class="text-slate-400 block">{{ $isAr ? 'المستودع:' : 'Warehouse:' }}</span>
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $purchaseReturn->location?->name_en ?? $purchaseReturn->location_id ?? '—' }}</span>
            </div>
            @if($purchaseReturn->purchaseInvoice)
                <div>
                    <span class="text-slate-400 block">{{ $isAr ? 'فاتورة المشتريات المرتبطة:' : 'Linked Vendor Bill:' }}</span>
                    <a href="{{ route('admin.finance.purchase-invoices.show', $purchaseReturn->purchaseInvoice->id) }}" class="font-mono font-bold text-emerald-600 dark:text-emerald-400 hover:underline">
                        {{ $purchaseReturn->purchaseInvoice->invoice_number }}
                    </a>
                </div>
            @endif
        </div>

        <div class="card p-5 border border-slate-200/80 dark:border-[#15456E] rounded-2xl space-y-2 text-xs">
            <h4 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 pb-2">
                <i class="fa-solid fa-circle-info text-amber-500 mr-1 ml-1"></i> {{ $isAr ? 'سبب وتفاصيل المرتجع' : 'Return Reason & Details' }}
            </h4>
            <div>
                <span class="text-slate-400 block">{{ $isAr ? 'تاريخ المرتجع:' : 'Return Date:' }}</span>
                <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $purchaseReturn->return_date?->format('Y-m-d') }}</span>
            </div>
            <div>
                <span class="text-slate-400 block">{{ $isAr ? 'السبب:' : 'Reason:' }}</span>
                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $purchaseReturn->reason }}</span>
            </div>
            @if($purchaseReturn->notes)
                <div>
                    <span class="text-slate-400 block">{{ $isAr ? 'ملاحظات:' : 'Notes:' }}</span>
                    <span class="text-slate-600 dark:text-slate-300">{{ $purchaseReturn->notes }}</span>
                </div>
            @endif
        </div>

        <div class="card p-5 border border-slate-200/80 dark:border-[#15456E] rounded-2xl space-y-2 text-xs">
            <h4 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 pb-2">
                <i class="fa-solid fa-shield-halved text-purple-500 mr-1 ml-1"></i> {{ $isAr ? 'الحوكمة وسجل الاعتماد' : 'Governance & Approval Audit' }}
            </h4>
            <div>
                <span class="text-slate-400 block">{{ $isAr ? 'المُنشئ:' : 'Created By:' }}</span>
                <span class="font-bold text-slate-900 dark:text-white">{{ $purchaseReturn->creator?->name ?? 'System' }}</span>
                <span class="text-[10px] text-slate-400 block">{{ $purchaseReturn->created_at?->format('Y-m-d H:i') }}</span>
            </div>
            @if($purchaseReturn->approver)
                <div>
                    <span class="text-slate-400 block">{{ $isAr ? 'تم الاعتماد بواسطة:' : 'Approved By:' }}</span>
                    <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $purchaseReturn->approver->name }}</span>
                    <span class="text-[10px] text-emerald-500 block">{{ $purchaseReturn->approved_at?->format('Y-m-d H:i') }}</span>
                </div>
            @elseif($purchaseReturn->submitter)
                <div>
                    <span class="text-slate-400 block">{{ $isAr ? 'رُفع للموافقة بواسطة:' : 'Submitted By:' }}</span>
                    <span class="font-semibold text-amber-600 dark:text-amber-400">{{ $purchaseReturn->submitter->name }}</span>
                    <span class="text-[10px] text-slate-400 block">{{ $purchaseReturn->submitted_at?->format('Y-m-d H:i') }}</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Line Items Table -->
    <div class="card border border-slate-200/80 dark:border-[#15456E] rounded-2xl overflow-hidden mb-6">
        <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <h4 class="text-sm font-black text-slate-900 dark:text-white m-0">
                <i class="fa-solid fa-boxes-stacked text-sky-500 mr-1.5 ml-1.5"></i>
                {{ $isAr ? 'بنود المرتجع التفصيلية' : 'Returned Line Items' }}
            </h4>
            <span class="badge badge-sky text-xs font-mono">{{ $purchaseReturn->items->count() }} {{ $isAr ? 'بند' : 'Items' }}</span>
        </div>

        <div class="table-responsive">
            <table class="table text-xs w-full mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ $isAr ? 'الصنف' : 'Item' }}</th>
                        <th>{{ $isAr ? 'التشغيلة (Batch)' : 'Batch' }}</th>
                        <th>{{ $isAr ? 'حالة البضاعة' : 'Condition' }}</th>
                        <th class="text-center">{{ $isAr ? 'كمية المرتجع' : 'Return Qty' }}</th>
                        <th class="text-end">{{ $isAr ? 'تكلفة الوحدة' : 'Unit Cost' }}</th>
                        <th class="text-end">{{ $isAr ? 'الإجمالي' : 'Line Total' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchaseReturn->items as $idx => $it)
                        <tr>
                            <td class="font-mono text-slate-400">{{ $idx + 1 }}</td>
                            <td>
                                <div class="font-bold text-slate-900 dark:text-white">{{ $it->item_name }}</div>
                                <div class="text-[10px] font-mono text-slate-400">{{ $it->item_sku }}</div>
                            </td>
                            <td class="font-mono">
                                {{ $it->productBatch?->batch_number ?? $it->rawMaterialBatch?->batch_number ?? ($isAr ? 'تلقائي' : 'Auto') }}
                            </td>
                            <td>
                                <span class="badge badge-warning text-[10px]">{{ $it->condition_label }}</span>
                            </td>
                            <td class="text-center font-mono font-black text-rose-600 dark:text-rose-400">
                                {{ rtrim(rtrim(number_format((float) $it->return_qty, 4), '0'), '.') }}
                            </td>
                            <td class="text-end font-mono">{{ number_format((float) $it->unit_cost, 2) }} {{ $purchaseReturn->currency }}</td>
                            <td class="text-end font-mono font-bold text-slate-900 dark:text-white">{{ number_format((float) $it->line_total, 2) }} {{ $purchaseReturn->currency }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Totals -->
        <div class="p-5 bg-slate-50/70 dark:bg-slate-900/30 border-t border-slate-200 dark:border-slate-800 flex justify-end">
            <div class="w-full sm:w-80 space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500 dark:text-slate-400">{{ $isAr ? 'المجموع الفرعي:' : 'Subtotal:' }}</span>
                    <span dir="ltr" class="font-mono font-bold text-slate-900 dark:text-white">{{ number_format((float) $purchaseReturn->subtotal, 2) }} {{ $purchaseReturn->currency }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 dark:text-slate-400">{{ $isAr ? 'ضريبة القيمة المضافة' : 'VAT' }} ({{ rtrim(rtrim(number_format((float) $purchaseReturn->tax_rate, 2), '0'), '.') }}%):</span>
                    <span dir="ltr" class="font-mono font-bold text-slate-900 dark:text-white">{{ number_format((float) $purchaseReturn->tax_amount, 2) }} {{ $purchaseReturn->currency }}</span>
                </div>
                <div class="flex justify-between text-sm font-black border-t border-slate-200 dark:border-slate-700 pt-2">
                    <span class="text-slate-900 dark:text-white">{{ $isAr ? 'إجمالي إشعار الخصم:' : 'Total Debit Note:' }}</span>
                    <span dir="ltr" class="font-mono text-base text-emerald-600 dark:text-emerald-400">{{ number_format((float) $purchaseReturn->total_amount, 2) }} {{ $purchaseReturn->currency }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    @if($isPending && $canApprove)
        <div id="rejectReturnModal" class="modal-backdrop" style="display: none;" onclick="if(event.target === this) closeModal('rejectReturnModal')">
            <div class="modal-dialog" style="max-width: 480px;">
                <form method="POST" action="{{ route('admin.purchase-returns.reject', $purchaseReturn) }}">
                    @csrf
                    <div class="modal-header">
                        <h4 class="modal-title font-bold text-base text-rose-600 dark:text-rose-400 m-0">
                            <i class="fa-solid fa-circle-xmark mr-1.5 ml-1.5"></i>
                            {{ $isAr ? 'رفض مرتجع أمر الشراء' : 'Reject PO Return' }}
                        </h4>
                        <button type="button" onclick="closeModal('rejectReturnModal')" class="btn btn-ghost btn-sm">&times;</button>
                    </div>
                    <div class="modal-body space-y-3">
                        <p class="text-xs text-slate-600 dark:text-slate-300 m-0">
                            {{ $isAr ? 'يرجى توضيح سبب الرفض ليتم إشعار منشئ الطلب وتعديله قبل إعادة الرفع للاعتماد.' : 'Please state the reason for rejection so the creator can revise and resubmit.' }}
                        </p>
                        <div>
                            <label class="block text-xs font-bold mb-1.5">{{ $isAr ? 'سبب الرفض' : 'Rejection Reason' }} <span class="text-rose-500">*</span></label>
                            <textarea name="rejection_reason" rows="3" required minlength="3" maxlength="1000" class="form-control text-xs w-full rounded-xl" placeholder="{{ $isAr ? 'اكتب سبب الرفض بالتفصيل...' : 'Enter rejection reason...' }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer flex justify-end gap-2">
                        <button type="button" onclick="closeModal('rejectReturnModal')" class="btn btn-cancel btn-sm">{{ $isAr ? 'إلغاء' : 'Cancel' }}</button>
                        <button type="submit" class="btn btn-danger-action btn-sm">
                            <i class="fa-solid fa-xmark mr-1 ml-1"></i> {{ $isAr ? 'تأكيد الرفض' : 'Confirm Rejection' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-layouts.admin>
