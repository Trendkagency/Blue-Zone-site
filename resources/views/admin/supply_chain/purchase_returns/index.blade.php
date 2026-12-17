@php
    $isAr = app()->getLocale() === 'ar';
    $activeStatus = request('status');
@endphp
<x-layouts.admin
    :pageTitle="$isAr ? 'مرتجعات أوامر الشراء (PO Returns / RTV)' : 'Purchase Order Returns (RTV)'"
    :pageSubtitle="$isAr ? 'إدارة طلبات إرجاع البضاعة للموردين مع دورة الموافقات وإصدار إشعارات الخصم (Debit Notes).' : 'Manage Return-to-Vendor (RTV) requests with formal approval governance and Supplier Debit Notes.'"
    :breadcrumbs="[
        ($isAr ? 'المشتريات' : 'Purchases') => route('admin.purchase-orders.index'),
        ($isAr ? 'مرتجعات أوامر الشراء' : 'PO Returns') => '#'
    ]"
>
    <x-slot name="actions">
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.purchase-orders.index') }}" class="btn btn-secondary btn-sm font-bold">
                <i class="fa-solid fa-clipboard-list mr-1 ml-1"></i>
                {{ $isAr ? 'أوامر الشراء' : 'Purchase Orders' }}
            </a>
            <a href="{{ route('admin.purchase-returns.create') }}" class="btn btn-primary btn-sm font-bold shadow-sm">
                <i class="fa-solid fa-rotate-left mr-1 ml-1"></i>
                {{ $isAr ? 'إنشاء مرتجع PO جديد' : 'New PO Return' }}
            </a>
        </div>
    </x-slot>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('admin.purchase-returns.index') }}" class="card p-4 border border-slate-200/80 dark:border-[#15456E] rounded-2xl hover:border-sky-400 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ $isAr ? 'إجمالي المرتجعات' : 'Total PO Returns' }}</span>
                <span class="w-9 h-9 rounded-xl bg-sky-100 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center"><i class="fa-solid fa-rotate-left"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900 dark:text-white font-mono">{{ $kpis['total'] }}</div>
        </a>

        <a href="{{ route('admin.purchase-returns.index', ['status' => 'pending_approval']) }}" class="card p-4 border {{ $activeStatus === 'pending_approval' ? 'border-amber-400 ring-2 ring-amber-400/25' : 'border-slate-200/80 dark:border-[#15456E]' }} rounded-2xl hover:border-amber-400 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-amber-700 dark:text-amber-300">{{ $isAr ? 'بانتظار الموافقة (Approval)' : 'Pending Approval' }}</span>
                <span class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center"><i class="fa-solid fa-hourglass-half"></i></span>
            </div>
            <div class="text-2xl font-black text-amber-600 dark:text-amber-400 font-mono">{{ $kpis['pending_approval'] }}</div>
        </a>

        <a href="{{ route('admin.purchase-returns.index', ['status' => 'approved']) }}" class="card p-4 border {{ $activeStatus === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-400/25' : 'border-slate-200/80 dark:border-[#15456E]' }} rounded-2xl hover:border-emerald-400 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ $isAr ? 'مرتجعات معتمدة ومنفّذة' : 'Approved Returns' }}</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center"><i class="fa-solid fa-circle-check"></i></span>
            </div>
            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono">{{ $kpis['approved'] }}</div>
        </a>

        <div class="card p-4 border border-slate-200/80 dark:border-[#15456E] rounded-2xl">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ $isAr ? 'قيمة إشعارات الخصم المعتمدة' : 'Approved Debit Notes' }}</span>
                <span class="w-9 h-9 rounded-xl bg-indigo-100 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center"><i class="fa-solid fa-file-invoice-dollar"></i></span>
            </div>
            <div class="text-xl font-black text-slate-900 dark:text-white font-mono">@currency($kpis['approved_value'])</div>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="card p-4 mb-5 border border-slate-200/80 dark:border-[#15456E] rounded-2xl">
        <form method="GET" action="{{ route('admin.purchase-returns.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-4">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ $isAr ? 'بحث' : 'Search' }}</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ $isAr ? 'رقم المرتجع، إشعار الخصم، رقم الـ PO أو المورد...' : 'RTV #, Debit Note #, PO #, or Supplier...' }}" class="form-control text-xs w-full rounded-xl">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ $isAr ? 'الحالة' : 'Status' }}</label>
                <select name="status" class="form-select text-xs w-full rounded-xl">
                    <option value="">{{ $isAr ? 'جميع الحالات' : 'All Statuses' }}</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ $activeStatus === $st->value ? 'selected' : '' }}>
                            {{ $st->label($isAr ? 'ar' : 'en') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ $isAr ? 'المورد' : 'Supplier' }}</label>
                <select name="supplier_id" class="form-select text-xs w-full rounded-xl">
                    <option value="">{{ $isAr ? 'جميع الموردين' : 'All Suppliers' }}</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ (string) request('supplier_id') === (string) $sup->id ? 'selected' : '' }}>
                            {{ $sup->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-1 font-bold rounded-xl">{{ $isAr ? 'تصفية' : 'Filter' }}</button>
                @if(request()->hasAny(['search', 'status', 'supplier_id']))
                    <a href="{{ route('admin.purchase-returns.index') }}" class="btn btn-secondary btn-sm rounded-xl" title="{{ $isAr ? 'إعادة ضبط' : 'Reset' }}">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="card border border-slate-200/80 dark:border-[#15456E] rounded-2xl overflow-hidden">
        <div class="table-responsive">
            <table class="table text-xs w-full mb-0">
                <thead>
                    <tr>
                        <th>{{ $isAr ? 'رقم المرتجع' : 'Return #' }}</th>
                        <th>{{ $isAr ? 'أمر الشراء (PO)' : 'Purchase Order' }}</th>
                        <th>{{ $isAr ? 'المورد' : 'Supplier' }}</th>
                        <th>{{ $isAr ? 'تاريخ المرتجع' : 'Return Date' }}</th>
                        <th class="text-center">{{ $isAr ? 'البنود' : 'Items' }}</th>
                        <th class="text-end">{{ $isAr ? 'القيمة الإجمالية' : 'Total Amount' }}</th>
                        <th>{{ $isAr ? 'إشعار الخصم' : 'Debit Note' }}</th>
                        <th>{{ $isAr ? 'الحالة' : 'Status' }}</th>
                        <th class="text-center">{{ $isAr ? 'إجراء' : 'Action' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returns as $ret)
                        <tr>
                            <td class="font-mono font-bold">
                                <a href="{{ route('admin.purchase-returns.show', $ret) }}" class="text-sky-600 dark:text-sky-400 hover:underline">
                                    {{ $ret->return_number }}
                                </a>
                            </td>
                            <td class="font-mono">
                                @if($ret->purchaseOrder)
                                    <a href="{{ route('admin.purchase-orders.show', $ret->purchaseOrder) }}" class="font-bold text-slate-700 dark:text-slate-200 hover:text-sky-600 dark:hover:text-sky-400 hover:underline">
                                        {{ $ret->purchaseOrder->po_number }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="font-semibold text-slate-800 dark:text-slate-200">{{ $ret->supplier?->name ?? '—' }}</td>
                            <td class="font-mono">{{ $ret->return_date?->format('Y-m-d') }}</td>
                            <td class="text-center font-mono font-bold">{{ $ret->items_count }}</td>
                            <td class="text-end font-mono font-bold text-slate-900 dark:text-white">
                                <span dir="ltr">{{ number_format((float) $ret->total_amount, 2) }} {{ $ret->currency }}</span>
                            </td>
                            <td class="font-mono">
                                @if($ret->debit_note_number)
                                    <span class="badge badge-success text-[10px] font-mono">{{ $ret->debit_note_number }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $ret->status->badgeClass() }} text-[11px] font-bold">
                                    {{ $ret->status->label($isAr ? 'ar' : 'en') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.purchase-returns.show', $ret) }}" class="btn {{ $ret->status === \App\Enums\PurchaseReturnStatus::PendingApproval ? 'btn-primary' : 'btn-secondary' }} btn-sm text-[11px] py-1 px-2.5 font-bold">
                                        <i class="fa-solid {{ $ret->status === \App\Enums\PurchaseReturnStatus::PendingApproval ? 'fa-stamp' : 'fa-eye' }}"></i>
                                        <span>{{ $ret->status === \App\Enums\PurchaseReturnStatus::PendingApproval ? ($isAr ? 'مراجعة واعتماد' : 'Review') : ($isAr ? 'عرض' : 'View') }}</span>
                                    </a>
                                    <a href="{{ route('admin.purchase-returns.print', $ret) }}" target="_blank" class="btn btn-ghost btn-sm p-1.5" title="{{ $isAr ? 'طباعة' : 'Print' }}">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-500 dark:text-slate-400">
                                <i class="fa-solid fa-rotate-left text-3xl opacity-30 mb-2 block"></i>
                                {{ $isAr ? 'لا توجد مرتجعات أوامر شراء مطابقة حالياً.' : 'No Purchase Order Returns found.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($returns->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $returns->links() }}
            </div>
        @endif
    </div>
</x-layouts.admin>
