@php $isAr = app()->getLocale() === 'ar'; @endphp
<x-layouts.admin
    :pageTitle="($isAr ? 'تعديل مرتجع أمر الشراء: ' : 'Edit PO Return: ') . $purchaseReturn->return_number"
    :pageSubtitle="$isAr ? 'تعديل الكميات أو السبب وإعادة الرفع للموافقة.' : 'Revise quantities or details and resubmit for approval.'"
    :breadcrumbs="[
        ($isAr ? 'مرتجعات أوامر الشراء' : 'PO Returns') => route('admin.purchase-returns.index'),
        $purchaseReturn->return_number => route('admin.purchase-returns.show', $purchaseReturn),
        ($isAr ? 'تعديل' : 'Edit') => '#'
    ]"
>
    <x-slot name="actions">
        <a href="{{ route('admin.purchase-returns.show', $purchaseReturn) }}" class="btn btn-secondary btn-sm font-bold">
            <i class="fa-solid fa-arrow-left rtl:rotate-180 mr-1 ml-1"></i>
            {{ $isAr ? 'العودة للمرتجع' : 'Back to Return' }}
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

        <form action="{{ route('admin.purchase-returns.update', $purchaseReturn) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')
            @include('admin.supply_chain.purchase_returns._form', ['purchaseReturn' => $purchaseReturn])
        </form>
    </div>
</x-layouts.admin>
