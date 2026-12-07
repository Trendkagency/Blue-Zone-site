<x-layouts.admin 
    :pageTitle="(app()->getLocale() === 'ar' ? 'تعديل عرض السعر: ' : 'Edit Quotation: ') . $quotation->quotation_number" 
    :pageSubtitle="app()->getLocale() === 'ar' ? 'تعديل البنود أو الخصم الإضافي وإعادة احتساب الضريبة تلقائياً.' : 'Update quotation items, total discount, and real-time VAT.'"
    :breadcrumbs="[
        (app()->getLocale() === 'ar' ? 'المبيعات' : 'Sales') => route('admin.sales.orders.index'),
        (app()->getLocale() === 'ar' ? 'عروض الأسعار' : 'Quotations') => route('admin.sales.quotations.index'),
        $quotation->quotation_number => route('admin.sales.quotations.show', $quotation->id),
        (app()->getLocale() === 'ar' ? 'تعديل' : 'Edit') => route('admin.sales.quotations.edit', $quotation->id)
    ]"
>
    <x-slot name="actions">
        <a href="{{ route('admin.sales.quotations.show', $quotation->id) }}" class="btn btn-secondary font-semibold text-xs sm:text-sm">
            <i class="fa-solid fa-arrow-left rtl:rotate-180 mr-1.5 ml-1.5"></i>
            {{ app()->getLocale() === 'ar' ? 'العودة للعرض' : 'Back to Quotation' }}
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

        <form action="{{ route('admin.sales.quotations.update', $quotation->id) }}" method="POST" id="quotationForm" class="space-y-6">
            @csrf
            @method('PUT')
            @include('admin.sales.quotations._form', ['quotation' => $quotation])
        </form>
    </div>
</x-layouts.admin>
