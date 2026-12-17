<x-layouts.admin 
    :pageTitle="__('production.wo_number') . ': ' . ($workOrder->order_number ?? $workOrder->wo_number)" 
    :pageSubtitle="__('production.target_product') . ': ' . (app()->getLocale() === 'ar' && !empty($workOrder->product?->name_ar) ? $workOrder->product->name_ar : $workOrder->product?->name_en) . ' | ' . __('production.batch_number') . ': ' . ($workOrder->target_finished_lot ?? $workOrder->product_batch_number)"
    :breadcrumbs="[__('production.title') => route('admin.work-orders.index'), ($workOrder->order_number ?? $workOrder->wo_number) => '#']"
>
    <x-slot name="actions">
        <div class="flex items-center gap-2 flex-wrap" x-data="{ dispenseOpen: false, completeOpen: false, cancelOpen: false }">
            <a href="{{ route('admin.work-orders.index') }}" class="btn btn-secondary font-bold text-xs shadow-sm inline-flex items-center gap-1.5 px-3 py-2">
                <i class="fa-solid fa-arrow-left rtl:rotate-180"></i>
                <span>{{ app()->getLocale() === 'ar' ? 'العودة لأوامر الإنتاج' : 'Back to Work Orders' }}</span>
            </a>

            <!-- Stage: Draft -> Schedule & Reserve -->
            @if($workOrder->status === \App\Enums\WorkOrderStatus::Draft)
                <form method="POST" action="{{ route('admin.work-orders.schedule', $workOrder) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary font-bold text-sm bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm">
                        <i class="fa-solid fa-calendar-check mr-1.5 ml-1.5"></i> {{ __('production.actions.schedule') }}
                    </button>
                </form>
            @endif

            <!-- Stage: Scheduled -> Begin Dispensing -->
            @if($workOrder->status === \App\Enums\WorkOrderStatus::Scheduled)
                <form method="POST" action="{{ route('admin.work-orders.dispensing', $workOrder) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary font-bold text-sm bg-sky-600 hover:bg-sky-700 text-white shadow-sm">
                        <i class="fa-solid fa-scale-balanced mr-1.5 ml-1.5"></i> {{ __('production.begin_dispensing') }}
                    </button>
                </form>
            @endif

            <!-- Stage: Dispensing Actions -->
            @if($workOrder->status === \App\Enums\WorkOrderStatus::Dispensing)
                <button type="button" @click="dispenseOpen = true" class="btn btn-primary font-bold text-sm bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm">
                    <i class="fa-solid fa-barcode mr-1.5 ml-1.5"></i> {{ __('production.dispense_material') }}
                </button>

                <form method="POST" action="{{ route('admin.work-orders.start-production', $workOrder) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary font-bold text-sm">
                        <i class="fa-solid fa-gears mr-1.5 ml-1.5 text-amber-500"></i> {{ __('production.begin_compounding') }}
                    </button>
                </form>

                <button type="button" @click="completeOpen = true" class="btn btn-primary font-bold text-sm bg-purple-600 hover:bg-purple-700 text-white shadow-sm">
                    <i class="fa-solid fa-flag-checkered mr-1.5 ml-1.5"></i> {{ __('production.complete_wo') }}
                </button>
            @endif

            <!-- Stage: InProduction Actions -->
            @if($workOrder->status === \App\Enums\WorkOrderStatus::InProduction)
                <form method="POST" action="{{ route('admin.work-orders.qc-review', $workOrder) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary font-bold text-sm">
                        <i class="fa-solid fa-microscope mr-1.5 ml-1.5 text-indigo-500"></i> {{ __('production.submit_qc') }}
                    </button>
                </form>

                <button type="button" @click="completeOpen = true" class="btn btn-primary font-bold text-sm bg-purple-600 hover:bg-purple-700 text-white shadow-sm">
                    <i class="fa-solid fa-flag-checkered mr-1.5 ml-1.5"></i> {{ __('production.complete_wo') }}
                </button>
            @endif

            <!-- Stage: QcReview Actions -->
            @if($workOrder->status === \App\Enums\WorkOrderStatus::QcReview)
                <button type="button" @click="completeOpen = true" class="btn btn-primary font-bold text-sm bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm">
                    <i class="fa-solid fa-certificate mr-1.5 ml-1.5"></i> {{ __('production.complete_wo') }}
                </button>
            @endif

            <!-- Cancel Button for uncompleted orders -->
            @if(!in_array($workOrder->status, [\App\Enums\WorkOrderStatus::Completed, \App\Enums\WorkOrderStatus::Cancelled]))
                <button type="button" @click="cancelOpen = true" class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30">
                    <i class="fa-solid fa-ban mr-1 ml-1"></i> {{ __('production.cancel_wo') }}
                </button>
            @endif

            <!-- Dispense Modal -->
            <div x-cloak x-show="dispenseOpen" data-bz-modal @click.self="dispenseOpen = false" @keydown.escape.window="dispenseOpen = false" class="fixed inset-0 z-[100000] overflow-y-auto flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm" style="display: none;">
                <div class="card max-w-lg w-full p-6 shadow-2xl space-y-4 border border-gray-100 dark:border-gray-800" @click.away="dispenseOpen = false">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
                        <h3 class="text-base font-bold text-slate-800 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-scale-balanced text-emerald-600"></i>
                            {{ app()->getLocale() === 'ar' ? 'صرف مادة أولية معقمة إلى غرفة الخلط' : 'Cleanroom Gravimetric Dispense' }}
                        </h3>
                        <button type="button" @click="dispenseOpen = false" class="text-gray-400 hover:text-gray-600">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.work-orders.dispense', $workOrder) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() === 'ar' ? 'تشغيلة المادة الأولية المعتمدة' : 'Approved Raw Material Batch' }} <span class="text-rose-500">*</span></label>
                            <select name="raw_material_batch_id" required class="form-select text-xs font-mono">
                                <option value="">{{ app()->getLocale() === 'ar' ? '-- اختر تشغيلة المادة الأولية المعتمدة --' : '-- Select Approved Batch --' }}</option>
                                @foreach($batches as $b)
                                    <option value="{{ $b->id }}">
                                        {{ app()->getLocale() === 'ar' && !empty($b->rawMaterial?->name_ar) ? $b->rawMaterial->name_ar : ($b->rawMaterial?->name_en ?? $b->rawMaterial?->name) }}
                                        — [{{ $b->batch_number }} | Exp: {{ $b->expiry_date?->format('Y-m-d') }} | On-hand: {{ number_format($b->current_qty, 4) }} {{ $b->rawMaterial?->uom?->value ?? '' }}]
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label font-bold text-xs">{{ __('production.quantity') }} <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.0001" min="0.0001" name="quantity" required class="form-control text-xs font-mono font-bold" placeholder="0.0000">
                        </div>
                        <div>
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() === 'ar' ? 'الباركود الممسوح ضوئياً (التحقق الإلزامي)' : 'Scanned Barcode / Verification' }} <span class="text-rose-500">*</span></label>
                            <input type="text" name="scanned_barcode" required class="form-control text-xs font-mono" placeholder="Scan batch barcode label...">
                        </div>
                        <div>
                            <label class="form-label font-bold text-xs">{{ __('production.notes') }}</label>
                            <input type="text" name="notes" class="form-control text-xs" placeholder="Balance scale calibration ID #...">
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <button type="button" @click="dispenseOpen = false" class="btn btn-secondary btn-sm">{{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}</button>
                            <button type="submit" class="btn btn-primary btn-sm font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm">
                                <i class="fa-solid fa-check mr-1 ml-1"></i> {{ app()->getLocale() === 'ar' ? 'تأكيد الصرف وخصم المخزون' : 'Confirm Dispense' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Complete Modal -->
            <div x-cloak x-show="completeOpen" data-bz-modal @click.self="completeOpen = false" @keydown.escape.window="completeOpen = false" class="fixed inset-0 z-[100000] overflow-y-auto flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm" style="display: none;">
                <div class="card max-w-md w-full p-6 shadow-2xl space-y-4 border border-gray-100 dark:border-gray-800" @click.away="completeOpen = false">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
                        <h3 class="text-base font-bold text-slate-800 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-flag-checkered text-purple-600"></i>
                            {{ app()->getLocale() === 'ar' ? 'إنهاء أمر التشغيل وإيداع المخزون التام' : 'Complete Work Order & Yield Stock' }}
                        </h3>
                        <button type="button" @click="completeOpen = false" class="text-gray-400 hover:text-gray-600">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.work-orders.complete', $workOrder) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="form-label font-bold text-xs">{{ __('production.actual_quantity') }} ({{ app()->getLocale() === 'ar' ? 'العبوات التامة' : 'Finished Units' }}) <span class="text-rose-500">*</span></label>
                                <input type="number" name="actual_quantity" value="{{ $workOrder->planned_qty ?? $workOrder->target_quantity }}" min="1" required class="form-control text-sm font-mono font-bold">
                            </div>
                            <div>
                                <label class="form-label font-bold text-xs">{{ __('production.scrap_quantity') }} ({{ app()->getLocale() === 'ar' ? 'التالف' : 'Scrap Units' }})</label>
                                <input type="number" name="scrap_quantity" value="0" min="0" class="form-control text-sm font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() === 'ar' ? 'تاريخ التصنيع (Mfg)' : 'Manufacture Date' }}</label>
                                <input type="date" name="manufacture_date" value="{{ now()->toDateString() }}" class="form-control text-sm font-mono">
                            </div>
                            <div>
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() === 'ar' ? 'تاريخ انتهاء الصلاحية (Expiry)' : 'Expiry Date' }}</label>
                                <input type="date" name="expiry_date" value="{{ $workOrder->product ? $workOrder->product->calculateDefaultExpiryDate(now()) : now()->addMonths(24)->toDateString() }}" class="form-control text-sm font-mono font-bold">
                            </div>
                        </div>
                        <div>
                            <label class="form-label font-bold text-xs">{{ __('production.notes') }}</label>
                            <textarea name="notes" rows="2" class="form-control text-xs" placeholder="{{ app()->getLocale() === 'ar' ? 'ملاحظات فحص الجودة التام ومطابقة العبوات والتعبئة...' : 'Final packaging yield, packaging line reconciliation...' }}"></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <button type="button" @click="completeOpen = false" class="btn btn-secondary btn-sm">{{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}</button>
                            <button type="submit" class="btn btn-primary btn-sm font-bold bg-purple-600 hover:bg-purple-700 text-white shadow-sm">
                                <i class="fa-solid fa-check mr-1 ml-1"></i> {{ __('production.actions.complete') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Cancel Confirmation Modal -->
            <div x-cloak x-show="cancelOpen" data-bz-modal @click.self="cancelOpen = false" @keydown.escape.window="cancelOpen = false" class="fixed inset-0 z-[100000] overflow-y-auto flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm" style="display: none;">
                <div class="card max-w-md w-full p-6 shadow-2xl space-y-4 border border-rose-100 dark:border-rose-900" @click.away="cancelOpen = false">
                    <div class="flex items-center gap-3 text-rose-600">
                        <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                        <h3 class="text-base font-bold text-slate-800 dark:text-white">
                            {{ __('production.cancel_wo') }}
                        </h3>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-gray-400">
                        {{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من إلغاء أمر التشغيل هذا؟ سيتم تحرير أي مواد أولية تم حجزها وإعادتها فوراً إلى الرصيد المتاح بالمستودع.' : 'Are you sure you want to cancel this Work Order? Any reserved raw material batches will be automatically unlocked and returned to available inventory.' }}
                    </p>
                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                        <button type="button" @click="cancelOpen = false" class="btn btn-secondary btn-sm">{{ app()->getLocale() === 'ar' ? 'تراجع' : 'Back' }}</button>
                        <form method="POST" action="{{ route('admin.work-orders.cancel', $workOrder) }}">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm font-bold">
                                {{ __('production.cancel_wo') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <!-- Work Order Status Pipeline Ribbon -->
    <div class="card p-5 mb-6 border shadow-sm border-gray-100 dark:border-gray-800">
        <div class="flex items-center justify-between flex-wrap gap-4 border-b border-gray-100 dark:border-gray-800 pb-4 mb-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 flex items-center justify-center text-xl shadow-inner">
                    <i class="fa-solid fa-industry"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h4 class="text-lg font-black text-slate-800 dark:text-white font-mono">{{ $workOrder->order_number ?? $workOrder->wo_number }}</h4>
                        <span class="badge {{ $workOrder->status->badgeClass() }} text-xs">
                            {{ $workOrder->status->label() }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ __('production.batch_number') }}: <span class="font-mono font-bold text-purple-600 dark:text-purple-400">{{ $workOrder->target_finished_lot ?? $workOrder->product_batch_number }}</span> |
                        {{ __('production.scheduled_date') }}: <span class="font-mono">{{ ($workOrder->scheduled_start ?? $workOrder->scheduled_date)?->format('Y-m-d') }}</span>
                    </p>
                </div>
            </div>

            <!-- Quick Metrics -->
            <div class="flex items-center gap-3 text-xs flex-wrap">
                <div class="bg-gray-50 dark:bg-slate-800/50 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 text-center min-w-[90px]">
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">{{ __('production.target_quantity') }}</span>
                    <span class="font-mono font-bold text-slate-800 dark:text-white text-sm">{{ number_format($workOrder->planned_qty ?? $workOrder->target_quantity) }}</span>
                </div>
                <div class="bg-gray-50 dark:bg-slate-800/50 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 text-center min-w-[90px]">
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">{{ __('production.actual_quantity') }}</span>
                    <span class="font-mono font-bold text-emerald-600 text-sm">{{ number_format($workOrder->produced_qty ?? $workOrder->actual_quantity ?? 0) }}</span>
                </div>
                <div class="bg-gray-50 dark:bg-slate-800/50 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 text-center min-w-[110px]">
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">{{ app()->getLocale() === 'ar' ? 'تكلفة الخامات' : 'Raw Materials' }}</span>
                    <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400 text-sm">{{ number_format($workOrder->total_material_cost ?? 0, 2) }} <span class="text-[9px]">{{ currency_symbol() }}</span></span>
                </div>
                <div class="bg-gray-50 dark:bg-slate-800/50 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 text-center min-w-[110px]">
                    <span class="text-gray-400 block text-[10px] uppercase font-bold">{{ app()->getLocale() === 'ar' ? 'مصاريف Landed Cost' : 'Landed Overheads' }}</span>
                    <span class="font-mono font-bold text-amber-600 dark:text-amber-400 text-sm">{{ number_format($workOrder->total_landed_cost ?? 0, 2) }} <span class="text-[9px]">{{ currency_symbol() }}</span></span>
                </div>
                <div class="bg-emerald-50 dark:bg-emerald-950/40 p-2.5 rounded-lg border border-emerald-200 dark:border-emerald-800 text-center min-w-[120px]">
                    <span class="text-emerald-700 dark:text-emerald-400 block text-[10px] uppercase font-extrabold">{{ __('production.unit_cost') }}</span>
                    <span class="font-mono font-black text-emerald-600 dark:text-emerald-300 text-sm">{{ number_format($workOrder->unit_cost ?? 0, 4) }} <span class="text-[9px]">{{ currency_symbol() }}/u</span></span>
                </div>
            </div>
        </div>

        <!-- Manufacturing Stages Visual Progress Bar -->
        @php
            $stages = [
                ['key' => 'draft', 'label' => app()->getLocale() === 'ar' ? 'المسودة' : 'Draft', 'icon' => 'fa-file-lines'],
                ['key' => 'scheduled', 'label' => app()->getLocale() === 'ar' ? 'مجدول ومحجوز' : 'Scheduled & Reserved', 'icon' => 'fa-calendar-check'],
                ['key' => 'dispensing', 'label' => app()->getLocale() === 'ar' ? 'صرف المواد' : 'Dispensing', 'icon' => 'fa-scale-balanced'],
                ['key' => 'in_production', 'label' => app()->getLocale() === 'ar' ? 'خط التصنيع' : 'In Production', 'icon' => 'fa-gears'],
                ['key' => 'qc_review', 'label' => app()->getLocale() === 'ar' ? 'فحص الجودة' : 'QC Review', 'icon' => 'fa-microscope'],
                ['key' => 'completed', 'label' => app()->getLocale() === 'ar' ? 'مكتمل ومودع' : 'Completed', 'icon' => 'fa-circle-check'],
            ];

            $orderOfStages = ['draft' => 1, 'scheduled' => 2, 'dispensing' => 3, 'in_production' => 4, 'qc_review' => 5, 'completed' => 6, 'cancelled' => 0];
            $currentStepIndex = $orderOfStages[$workOrder->status->value] ?? 1;
        @endphp

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 pt-2">
            @foreach($stages as $idx => $st)
                @php
                    $stepNum = $idx + 1;
                    $isPassed = $workOrder->status->value !== 'cancelled' && $currentStepIndex > $stepNum;
                    $isCurrent = $workOrder->status->value === $st['key'];
                @endphp
                <div class="p-2.5 rounded-lg border text-center transition-all {{ $isCurrent ? 'bg-indigo-50 dark:bg-indigo-950/40 border-indigo-300 dark:border-indigo-700 font-bold text-indigo-700 dark:text-indigo-300' : ($isPassed ? 'bg-emerald-50/40 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400' : 'bg-gray-50/50 dark:bg-slate-800/30 border-gray-100 dark:border-gray-800 text-gray-400') }}">
                    <div class="text-sm mb-1">
                        @if($isPassed)
                            <i class="fa-solid fa-check text-emerald-600"></i>
                        @else
                            <i class="fa-solid {{ $st['icon'] }}"></i>
                        @endif
                    </div>
                    <div class="text-[11px] leading-tight">{{ $st['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div>

    @if(isset($finishedBatches) && $finishedBatches->isNotEmpty())
        <!-- Finished Product Batch & Expiry Output Card -->
        <div class="card p-5 mb-6 border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/40 dark:bg-emerald-950/20 shadow-sm">
            <div class="flex items-center justify-between flex-wrap gap-3 mb-3">
                <h4 class="text-sm font-bold text-emerald-800 dark:text-emerald-300 flex items-center gap-2">
                    <i class="fa-solid fa-calendar-check"></i>
                    {{ app()->getLocale() === 'ar' ? 'تشغيلة المنتج التام وتاريخ الصلاحية المعتمد' : 'Released Finished Product Batch & Expiry Date' }}
                </h4>
                <a href="{{ route('admin.product-batches.index', ['product_id' => $workOrder->product_id]) }}" class="btn btn-xs btn-secondary font-bold">
                    {{ app()->getLocale() === 'ar' ? 'إدارة تشغيلات المنتجات' : 'Manage Product Batches' }}
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach($finishedBatches as $fb)
                    <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800 flex flex-col gap-1 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-black text-slate-900 dark:text-white">{{ $fb->batch_number }}</span>
                            <span class="badge badge-emerald">{{ ucfirst($fb->status) }}</span>
                        </div>
                        <div class="text-gray-500">
                            {{ app()->getLocale() === 'ar' ? 'الإنتاج:' : 'Mfg:' }} <strong class="font-mono">{{ $fb->manufacture_date?->format('Y-m-d') ?? '—' }}</strong>
                            &nbsp;|&nbsp;
                            {{ app()->getLocale() === 'ar' ? 'الانتهاء:' : 'Exp:' }} <strong class="font-mono text-emerald-700 dark:text-emerald-400">{{ $fb->expiry_date?->format('Y-m-d') ?? '—' }}</strong>
                        </div>
                        <div class="text-gray-500">
                            {{ app()->getLocale() === 'ar' ? 'المتاح / المبدئي:' : 'Available / Initial:' }} <strong class="font-mono">{{ $fb->available_qty }} / {{ $fb->initial_qty }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Product & Formulation Recipe (BOM) Requirements Section -->
    <div class="card p-5 mb-6 border border-gray-100 dark:border-gray-800 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
            <div>
                <h4 class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-flask text-indigo-600"></i>
                    {{ __('production.bom_preview') }}
                </h4>
                <p class="text-xs text-gray-400 mt-0.5">
                    {{ app()->getLocale() === 'ar' ? 'المكونات المطلوبة من واقع تركيبة المنتج القياسية لحجم هذه التشغيلة' : 'Formulation BOM dosages scaled to target batch yield.' }}
                </p>
            </div>
            <div class="text-xs font-mono font-semibold text-gray-500">
                {{ app()->getLocale() === 'ar' ? 'المستودع المستهدف:' : 'Destination Warehouse:' }}
                <span class="text-slate-800 dark:text-white font-bold">{{ $workOrder->location?->name_en ?? $workOrder->location_id }}</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table text-xs">
                <thead>
                    <tr>
                        <th>{{ app()->getLocale() === 'ar' ? 'المادة الأولية' : 'Raw Material' }}</th>
                        <th>{{ app()->getLocale() === 'ar' ? 'الرمز الكودي' : 'Code' }}</th>
                        <th style="text-align: right;">{{ app()->getLocale() === 'ar' ? 'الجرعة / وحدة' : 'Dosage / Unit' }}</th>
                        <th style="text-align: right;">{{ app()->getLocale() === 'ar' ? 'نسبة الفاقد' : 'Scrap %' }}</th>
                        <th style="text-align: right;">{{ app()->getLocale() === 'ar' ? 'الاحتياج الإجمالي' : 'Total Required' }}</th>
                        <th style="text-align: right;">{{ app()->getLocale() === 'ar' ? 'تم صرفه فعلياً' : 'Total Dispensed' }}</th>
                        <th style="text-align: center;">{{ app()->getLocale() === 'ar' ? 'حالة الاستيفاء' : 'Fulfillment Status' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $plannedUnits = $workOrder->planned_qty ?? $workOrder->target_quantity;
                    @endphp
                    @forelse($workOrder->product?->recipeItems ?? [] as $ri)
                        @php
                            $dosage = (float) $ri->quantity_per_unit;
                            $scrap = (float) $ri->loss_percentage;
                            $totalReq = ($dosage * $plannedUnits) * (1 + ($scrap / 100));
                            $uom = $ri->rawMaterial?->uom?->value ?? ($ri->rawMaterial?->unit_of_measure?->value ?? '');
                            $dispensedQty = (float) $workOrder->consumptions
                                ->filter(fn($c) => $c->batch?->raw_material_id === $ri->raw_material_id)
                                ->sum('quantity');
                            $isComplete = $dispensedQty >= ($totalReq * 0.999);
                        @endphp
                        <tr>
                            <td class="font-bold text-slate-800 dark:text-white">
                                <a href="{{ route('admin.raw-materials.show', $ri->rawMaterial) }}" class="text-sky-600 hover:underline">
                                    {{ app()->getLocale() === 'ar' && !empty($ri->rawMaterial?->name_ar) ? $ri->rawMaterial->name_ar : ($ri->rawMaterial?->name_en ?? $ri->rawMaterial?->name) }}
                                </a>
                            </td>
                            <td class="font-mono text-gray-500">{{ $ri->rawMaterial?->code ?? $ri->rawMaterial?->sku }}</td>
                            <td class="font-mono" style="text-align: right;">{{ number_format($dosage, 6) }} {{ $uom }}</td>
                            <td class="font-mono text-gray-500" style="text-align: right;">{{ $scrap }}%</td>
                            <td class="font-mono font-bold text-indigo-600" style="text-align: right;">{{ number_format($totalReq, 4) }} {{ $uom }}</td>
                            <td class="font-mono font-bold text-emerald-600" style="text-align: right;">{{ number_format($dispensedQty, 4) }} {{ $uom }}</td>
                            <td style="text-align: center;">
                                @if($isComplete)
                                    <span class="badge badge-emerald text-[11px]">{{ app()->getLocale() === 'ar' ? 'مكتمل الصرف' : 'Fully Dispensed' }}</span>
                                @elseif($dispensedQty > 0)
                                    <span class="badge badge-warning text-[11px]">{{ app()->getLocale() === 'ar' ? 'صرف جزئي' : 'Partially Dispensed' }}</span>
                                @else
                                    <span class="badge badge-neutral text-[11px]">{{ app()->getLocale() === 'ar' ? 'بانتظار الصرف' : 'Awaiting Dispense' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-gray-400">
                                {{ __('production.errors.no_recipe') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Manufacturing Landed Costs Breakdown Card -->
    <div class="card p-5 mb-6 border border-amber-200/70 dark:border-amber-900/50 shadow-sm bg-gradient-to-br from-amber-50/20 to-white dark:from-slate-900 dark:to-slate-900">
        <h4 class="text-sm font-bold text-slate-800 dark:text-white border-b border-amber-200/50 dark:border-amber-900/40 pb-3 mb-4 flex items-center justify-between">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-coins text-amber-500"></i> 
                {{ app()->getLocale() === 'ar' ? 'تفاصيل تكاليف التصنيع الإضافية (Landed Cost & Overhead Breakdown)' : 'Manufacturing Landed Costs & Overhead Breakdown' }}
            </span>
            <span class="badge text-xs font-mono font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300">
                {{ app()->getLocale() === 'ar' ? 'الإجمالي: ' : 'Total: ' }}{{ number_format($workOrder->total_landed_cost ?? 0, 2) }} {{ currency_symbol() }}
            </span>
        </h4>

        @if(!empty($workOrder->landed_costs) && is_array($workOrder->landed_costs) && count($workOrder->landed_costs) > 0)
            <div class="table-responsive">
                <table class="table text-xs">
                    <thead>
                        <tr class="text-amber-950 dark:text-amber-200">
                            <th>#</th>
                            <th>{{ app()->getLocale() === 'ar' ? 'بند التكلفة' : 'Cost Category' }}</th>
                            <th style="text-align: right;">{{ app()->getLocale() === 'ar' ? 'المبلغ الإجمالي' : 'Total Amount' }}</th>
                            <th style="text-align: right;">{{ app()->getLocale() === 'ar' ? 'نصيب القطعة الواحدة' : 'Per Finished Unit' }}</th>
                            <th>{{ app()->getLocale() === 'ar' ? 'البيان والملاحظات' : 'Notes / Description' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $prodCount = max(1, (int) ($workOrder->produced_qty ?: ($workOrder->planned_qty ?: 1)));
                        @endphp
                        @foreach($workOrder->landed_costs as $lIdx => $lc)
                            @php
                                $lcAmount = (float) ($lc['amount'] ?? 0);
                            @endphp
                            <tr>
                                <td class="font-mono text-gray-400">{{ $lIdx + 1 }}</td>
                                <td class="font-bold text-slate-800 dark:text-white flex items-center gap-2">
                                    <i class="fa-solid fa-tag text-amber-500 text-[10px]"></i>
                                    {{ $lc['category'] ?? 'Overhead' }}
                                </td>
                                <td class="font-mono font-bold text-amber-600 dark:text-amber-400" style="text-align: right;">
                                    {{ number_format($lcAmount, 2) }} {{ currency_symbol() }}
                                </td>
                                <td class="font-mono font-bold text-emerald-600 dark:text-emerald-400" style="text-align: right;">
                                    {{ number_format($lcAmount / $prodCount, 4) }} {{ currency_symbol() }}
                                </td>
                                <td class="text-gray-500">{{ $lc['note'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 text-center text-xs text-gray-500">
                <i class="fa-solid fa-info-circle text-amber-500 mr-1.5 ml-1.5"></i>
                {{ app()->getLocale() === 'ar' ? 'لم يتم إدراج تكاليف Landed Cost إضافية لهذا الأمر، وتم احتساب تكلفة الإنتاج بناءً على تكلفة الخامات المباشرة فقط.' : 'No additional landed cost entries recorded for this work order; unit cost is derived purely from direct raw material consumption.' }}
            </div>
        @endif
    </div>

    <!-- BOM Genealogy & Consumptions Table (Immutable) -->
    <div class="card p-5 mb-6 border border-gray-100 dark:border-gray-800 shadow-sm">
        <h4 class="text-sm font-bold text-slate-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-4 flex items-center justify-between">
            <span>
                <i class="fa-solid fa-dna text-emerald-600 mr-2 ml-2"></i> 
                {{ __('production.genealogy_ledger') }}
            </span>
            <span class="badge badge-emerald text-xs font-mono font-bold">
                {{ $workOrder->consumptions->count() }} {{ app()->getLocale() === 'ar' ? 'عمليات صرف موثقة' : 'Immutable Records' }}
            </span>
        </h4>

        <div class="table-responsive">
            <table class="table text-xs">
                <thead>
                    <tr>
                        <th>{{ app()->getLocale() === 'ar' ? 'المادة الأولية' : 'Raw Material' }}</th>
                        <th>{{ __('batches.batch_number') }}</th>
                        <th>{{ __('batches.supplier_lot') }}</th>
                        <th style="text-align: right;">{{ __('production.quantity') }}</th>
                        <th>{{ app()->getLocale() === 'ar' ? 'الباركود الممسوح' : 'Scanned Barcode' }}</th>
                        <th>{{ __('production.operator') }}</th>
                        <th>{{ app()->getLocale() === 'ar' ? 'تاريخ ووقت الصرف' : 'Timestamp' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($workOrder->consumptions as $c)
                        <tr>
                            <td class="font-bold text-slate-800 dark:text-white">
                                <a href="{{ route('admin.raw-materials.show', $c->batch?->rawMaterial) }}" class="text-sky-600 hover:underline">
                                    {{ app()->getLocale() === 'ar' && !empty($c->batch?->rawMaterial?->name_ar) ? $c->batch->rawMaterial->name_ar : ($c->batch?->rawMaterial?->name_en ?? $c->batch?->rawMaterial?->name) }}
                                </a>
                                <span class="block text-[11px] text-gray-400 font-mono">{{ $c->batch?->rawMaterial?->code ?? $c->batch?->rawMaterial?->sku }}</span>
                            </td>
                            <td class="font-mono font-bold text-purple-600">
                                <a href="{{ route('admin.batches.show', $c->batch) }}" class="hover:underline">
                                    {{ $c->batch?->batch_number }}
                                </a>
                            </td>
                            <td class="font-mono text-gray-500">{{ $c->batch?->supplier_lot ?? '—' }}</td>
                            <td class="font-mono font-bold text-emerald-600" style="text-align: right;">
                                {{ number_format($c->quantity, 4) }} {{ $c->batch?->rawMaterial?->uom?->value ?? '' }}
                            </td>
                            <td class="font-mono text-gray-500">{{ $c->scanned_barcode ?? 'VERIFIED' }}</td>
                            <td>{{ $c->operator?->name ?? 'Cleanroom Tech' }}</td>
                            <td class="font-mono text-gray-400">{{ $c->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-gray-400">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم صرف أي مواد لهذا الأمر بعد. استخدم زر "صرف مادة أولية معقمة" أعلاه لتوثيق الصرف من واقع الباركود.' : 'No materials dispensed yet. Click "Dispense Material" above to log cleanroom batch addition.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
