<x-layouts.admin 
    :pageTitle="app()->getLocale() === 'ar' ? 'إنشاء عرض سعر جديد' : 'Create New Quotation'" 
    :pageTitle="app()->getLocale() === 'ar' ? 'إنشاء عرض سعر جديد' : 'Create New Quotation'" 
    :pageSubtitle="app()->getLocale() === 'ar' ? 'إعداد عرض تسعير مخصص للعملاء أو العيادات مع احتساب ضريبة القيمة المضافة والشروط التعاقدية.' : 'Prepare customized longevity formulation & protocol pricing with real-time VAT and terms.'"
    :breadcrumbs="[
        (app()->getLocale() === 'ar' ? 'المبيعات' : 'Sales') => route('admin.sales.orders.index'),
        (app()->getLocale() === 'ar' ? 'عروض الأسعار' : 'Quotations') => route('admin.sales.quotations.index'),
        (app()->getLocale() === 'ar' ? 'إنشاء عرض جديد' : 'New Quote') => route('admin.sales.quotations.create')
    ]"
>
    <x-slot name="actions">
        <a href="{{ route('admin.sales.quotations.index') }}" class="btn btn-secondary font-semibold text-xs sm:text-sm">
            <i class="fa-solid fa-arrow-left rtl:rotate-180 mr-1.5 ml-1.5"></i>
            {{ app()->getLocale() === 'ar' ? 'الرجوع للقائمة' : 'Back to Quotations' }}
        </a>
    </x-slot>

    <div class="w-full max-w-[1440px] mx-auto space-y-5 px-1 sm:px-2">
        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 text-rose-800 dark:text-rose-300 text-sm space-y-1">
                @foreach($errors->all() as $err)
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-rose-500"></i>
                        <span>{{ $err }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.sales.quotations.store') }}" method="POST" id="quotationForm" class="space-y-6">
            @csrf
            @include('admin.sales.quotations._form')
        </form>
    </div>
</x-layouts.admin>
