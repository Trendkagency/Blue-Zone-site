@php $isAr = app()->getLocale() === 'ar'; @endphp
<x-layouts.admin
    :pageTitle="$isAr ? 'إنشاء مرتجع أمر شراء (PO Return)' : 'Create Purchase Order Return'"
    :pageSubtitle="$isAr ? 'تجهيز طلب إرجاع للمورد ورفعه لدورة الاعتماد قبل خصم المخزون.' : 'Prepare a Return-to-Vendor request for formal approval before inventory deduction.'"
    :breadcrumbs="[
        ($isAr ? 'مرتجعات أوامر الشراء' : 'PO Returns') => route('admin.purchase-returns.index'),
        ($isAr ? 'إنشاء مرتجع جديد' : 'New Return') => '#'
    ]"
>
    <x-slot name="actions">
        <a href="{{ route('admin.purchase-returns.index') }}" class="btn btn-secondary btn-sm font-bold">
            <i class="fa-solid fa-arrow-left rtl:rotate-180 mr-1 ml-1"></i>
            {{ $isAr ? 'الرجوع للقائمة' : 'Back to Returns' }}
        </a>
    </x-slot>

    <div class="w-full max-w-[1440px] mx-auto space-y-5">
        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 text-rose-800 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div class="flex items-center gap-2"><i class="fa-solid fa-circle-exclamation text-rose-500"></i><span>{{ $err }}</span></div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.purchase-returns.store') }}" method="POST" class="space-y-5">
            @csrf
            @include('admin.supply_chain.purchase_returns._form')
        </form>
    </div>
</x-layouts.admin>
