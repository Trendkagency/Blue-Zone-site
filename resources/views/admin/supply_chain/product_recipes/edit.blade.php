@php
    $isAr = app()->getLocale() === 'ar';
    $currSym = currency_symbol();
    $initialItems = old('items');
    if ($initialItems === null) {
        $initialItems = $product->recipeItems->map(fn ($ri) => [
            'raw_material_id' => $ri->raw_material_id,
            'quantity_per_unit' => (float) $ri->quantity_per_unit,
            'loss_percentage' => (float) ($ri->loss_percentage ?? 0),
            'is_critical' => (bool) $ri->is_critical,
            'instructions' => $ri->instructions ?? '',
        ])->toArray();
    }
    if (empty($initialItems)) {
        $initialItems = [[
            'raw_material_id' => '',
            'quantity_per_unit' => 1,
            'loss_percentage' => 0,
            'is_critical' => true,
            'instructions' => '',
        ]];
    }
@endphp

<x-layouts.admin
    :pageTitle="($isAr ? 'تركيبة الخامات للمنتج: ' : 'Product Recipe (BOM): ') . ($isAr ? ($product->name_ar ?: $product->name_en) : $product->name_en)"
    :pageSubtitle="$isAr ? 'أضف المواد الخام المطلوبة لإنتاج وحدة واحدة من هذا المنتج مع نسبة الفاقد وحساب التكلفة التلقائي.' : 'Define raw materials, quantity per unit, and waste loss % required to manufacture 1 unit of this product.'"
    :breadcrumbs="[
        ($isAr ? 'التصنيع والجودة' : 'Manufacturing & Quality') => route('admin.raw-materials.index'),
        ($isAr ? 'تركيبات المنتجات (BOM)' : 'Product Recipes (BOM)') => route('admin.product-recipes.index'),
        $product->sku => route('admin.product-recipes.edit', $product),
    ]"
>
    <x-slot name="actions">
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-outline btn-sm text-xs font-bold rounded-xl">
                <i class="fa-solid fa-pills mr-1 ml-1 text-sky-500"></i>
                {{ $isAr ? 'صفحة تعديل المنتج' : 'Product Settings' }}
            </a>
            <a href="{{ route('admin.product-recipes.index') }}" class="btn btn-secondary btn-sm text-xs font-bold rounded-xl">
                <i class="fa-solid fa-arrow-left rtl:rotate-180 mr-1 ml-1"></i>
                {{ $isAr ? 'كل التركيبات' : 'All Recipes' }}
            </a>
        </div>
    </x-slot>

    <div class="w-full max-w-[1400px] mx-auto space-y-5">
        @if(session('status'))
            <div class="alert alert-success rounded-xl shadow-xs flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-500"></i>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div><i class="fa-solid fa-circle-exclamation mr-1 ml-1"></i> {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.product-recipes.update', $product) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <!-- Product & Cost Mode Card -->
            <div class="card p-4 sm:p-6 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <span class="text-[11px] font-mono font-bold text-sky-600 dark:text-sky-400">SKU: {{ $product->sku }}</span>
                        <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">
                            {{ $isAr ? ($product->name_ar ?: $product->name_en) : $product->name_en }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0 mt-1">
                            {{ $isAr ? 'الكمية المحددة في الجدول أدناه تُخصم تلقائياً لكل (1 وحدة) عند تنفيذ أوامر الإنتاج.' : 'Quantities below represent raw material consumption per 1 finished unit during Work Orders.' }}
                        </p>
                    </div>

                    <div class="w-full md:w-80">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            {{ $isAr ? 'طريقة تحديث تكلفة المنتج:' : 'Product Cost Sync Mode:' }}
                        </label>
                        <select name="cost_calculation_mode" class="form-select text-xs w-full rounded-xl">
                            <option value="auto_bom" {{ old('cost_calculation_mode', $product->cost_calculation_mode ?? 'auto_bom') === 'auto_bom' ? 'selected' : '' }}>
                                ⚡ {{ $isAr ? 'تحديث تكلفة المنتج تلقائياً من الخامات (Auto BOM)' : 'Auto Sync Product Cost from BOM' }}
                            </option>
                            <option value="manual_locked" {{ old('cost_calculation_mode', $product->cost_calculation_mode) === 'manual_locked' ? 'selected' : '' }}>
                                🔒 {{ $isAr ? 'إبقاء تكلفة المنتج يدوية (Manual Locked)' : 'Keep Manual Cost Locked' }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Recipe Items Table Card -->
            <div class="card p-4 sm:p-6 border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-[#062B49] shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 mb-4 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h4 class="text-base font-black text-slate-900 dark:text-white m-0">
                            <i class="fa-solid fa-flask-vial text-emerald-500 mr-1.5 ml-1.5"></i>
                            {{ $isAr ? 'المواد الخام المكونة للمنتج' : 'Raw Material Components' }}
                        </h4>
                    </div>
                    <button type="button" onclick="addRecipeRow()" class="btn btn-secondary btn-sm text-xs font-bold rounded-xl px-3.5 py-2 self-start sm:self-auto">
                        <i class="fa-solid fa-plus mr-1 ml-1"></i>
                        {{ $isAr ? 'إضافة مادة خام' : 'Add Raw Material' }}
                    </button>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                    <table class="table w-full text-start" id="recipeTable">
                        <thead class="bg-slate-50 dark:bg-[#041E34] text-[11px] uppercase text-slate-500 font-bold border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="py-3 px-3 min-w-[240px]">{{ $isAr ? 'المادة الخام' : 'Raw Material' }}</th>
                                <th class="py-3 px-2.5 text-center min-w-[130px]">{{ $isAr ? 'الكمية للوحدة' : 'Qty / Unit' }}</th>
                                <th class="py-3 px-2.5 text-center min-w-[100px]">{{ $isAr ? 'الفاقد (%)' : 'Loss (%)' }}</th>
                                <th class="py-3 px-2.5 text-center min-w-[90px]">{{ $isAr ? 'مكون أساسي' : 'Critical' }}</th>
                                <th class="py-3 px-2.5 min-w-[170px]">{{ $isAr ? 'ملاحظات التحضير' : 'Instructions' }}</th>
                                <th class="py-3 px-3 text-end min-w-[120px]">{{ $isAr ? 'التكلفة للوحدة' : 'Unit Cost' }}</th>
                                <th class="py-3 px-2 text-center w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="recipeBody" class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                            @foreach($initialItems as $idx => $item)
                                <tr class="recipe-row">
                                    <td class="py-2.5 px-3">
                                        <select name="items[{{ $idx }}][raw_material_id]" onchange="recalcRecipe()" required class="form-select text-xs w-full rounded-xl rm-select">
                                            <option value="">{{ $isAr ? '-- اختر المادة الخام --' : '-- Select Raw Material --' }}</option>
                                            @foreach($rawMaterials as $rm)
                                                @php $uomLabel = $rm->unit_of_measure?->value ?? ($rm->uom ?? 'unit'); @endphp
                                                <option value="{{ $rm->id }}" data-cost="{{ (float) ($rm->standard_cost ?? 0) }}" data-uom="{{ $uomLabel }}" {{ (string) ($item['raw_material_id'] ?? '') === (string) $rm->id ? 'selected' : '' }}>
                                                    {{ $isAr ? ($rm->name_ar ?: $rm->name_en) : $rm->name_en }} ({{ $rm->code }}) — {{ number_format((float)($rm->standard_cost ?? 0), 2) }} {{ $currSym }} / {{ $uomLabel }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-2.5 px-2.5">
                                        <input type="number" step="0.000001" min="0.000001" name="items[{{ $idx }}][quantity_per_unit]" value="{{ $item['quantity_per_unit'] ?? 1 }}" oninput="recalcRecipe()" required class="form-control text-xs text-center font-mono font-bold rounded-xl rm-qty">
                                    </td>
                                    <td class="py-2.5 px-2.5">
                                        <input type="number" step="0.01" min="0" max="100" name="items[{{ $idx }}][loss_percentage]" value="{{ $item['loss_percentage'] ?? 0 }}" oninput="recalcRecipe()" class="form-control text-xs text-center font-mono rounded-xl rm-loss">
                                    </td>
                                    <td class="py-2.5 px-2.5 text-center">
                                        <input type="checkbox" name="items[{{ $idx }}][is_critical]" value="1" {{ !empty($item['is_critical']) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    </td>
                                    <td class="py-2.5 px-2.5">
                                        <input type="text" name="items[{{ $idx }}][instructions]" value="{{ $item['instructions'] ?? '' }}" placeholder="{{ $isAr ? 'ملاحظات الخلط / الحرارة...' : 'Mixing / stage note...' }}" class="form-control text-xs rounded-xl">
                                    </td>
                                    <td class="py-2.5 px-3 text-end font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                        <span dir="ltr" class="rm-row-cost">0.0000 {{ $currSym }}</span>
                                    </td>
                                    <td class="py-2.5 px-2 text-center">
                                        <button type="button" onclick="removeRecipeRow(this)" class="text-rose-500 hover:text-rose-700 p-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Summary Footer -->
                <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $isAr ? 'مصاريف التعبئة والتشغيل الحالية:' : 'Current Packaging & Labor Overheads:' }}
                        <strong dir="ltr" class="font-mono text-slate-800 dark:text-slate-200">{{ number_format((float)($product->packaging_overhead_cost ?? 0) + (float)($product->labor_overhead_cost ?? 0), 4) }} {{ $currSym }}</strong>
                    </div>
                    <div class="rounded-2xl bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 px-5 py-3 flex items-center justify-between gap-6">
                        <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">{{ $isAr ? 'إجمالي تكلفة الخامات للوحدة:' : 'Total BOM Material Cost / Unit:' }}</span>
                        <span dir="ltr" id="displayTotalRecipeCost" class="font-mono font-black text-lg text-emerald-600 dark:text-emerald-400">0.0000 {{ $currSym }}</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pb-4">
                <a href="{{ route('admin.product-recipes.index') }}" class="btn btn-neutral text-xs font-bold rounded-xl px-5 py-2.5 text-center">
                    {{ $isAr ? 'إلغاء' : 'Cancel' }}
                </a>
                <button type="submit" class="btn btn-primary text-xs font-bold rounded-xl px-6 py-2.5 shadow-md">
                    <i class="fa-solid fa-floppy-disk mr-1.5 ml-1.5"></i>
                    {{ $isAr ? 'حفظ تركيبة الخامات ومزامنة التكلفة' : 'Save Recipe & Sync Cost' }}
                </button>
            </div>
        </form>
    </div>

    <script>
        let recipeRowIdx = {{ count($initialItems) }};
        const recipeCurrSym = @json($currSym);

        function addRecipeRow() {
            const tbody = document.getElementById('recipeBody');
            const tr = document.createElement('tr');
            tr.className = 'recipe-row';
            tr.innerHTML = `
                <td class="py-2.5 px-3">
                    <select name="items[${recipeRowIdx}][raw_material_id]" onchange="recalcRecipe()" required class="form-select text-xs w-full rounded-xl rm-select">
                        <option value="">{{ $isAr ? '-- اختر المادة الخام --' : '-- Select Raw Material --' }}</option>
                        @foreach($rawMaterials as $rm)
                            @php $uomLabel = $rm->unit_of_measure?->value ?? ($rm->uom ?? 'unit'); @endphp
                            <option value="{{ $rm->id }}" data-cost="{{ (float) ($rm->standard_cost ?? 0) }}" data-uom="{{ $uomLabel }}">
                                {{ $isAr ? ($rm->name_ar ?: $rm->name_en) : $rm->name_en }} ({{ $rm->code }}) — {{ number_format((float)($rm->standard_cost ?? 0), 2) }} {{ $currSym }} / {{ $uomLabel }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td class="py-2.5 px-2.5">
                    <input type="number" step="0.000001" min="0.000001" name="items[${recipeRowIdx}][quantity_per_unit]" value="1" oninput="recalcRecipe()" required class="form-control text-xs text-center font-mono font-bold rounded-xl rm-qty">
                </td>
                <td class="py-2.5 px-2.5">
                    <input type="number" step="0.01" min="0" max="100" name="items[${recipeRowIdx}][loss_percentage]" value="0" oninput="recalcRecipe()" class="form-control text-xs text-center font-mono rounded-xl rm-loss">
                </td>
                <td class="py-2.5 px-2.5 text-center">
                    <input type="checkbox" name="items[${recipeRowIdx}][is_critical]" value="1" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                </td>
                <td class="py-2.5 px-2.5">
                    <input type="text" name="items[${recipeRowIdx}][instructions]" placeholder="{{ $isAr ? 'ملاحظات الخلط / الحرارة...' : 'Mixing / stage note...' }}" class="form-control text-xs rounded-xl">
                </td>
                <td class="py-2.5 px-3 text-end font-mono font-bold text-emerald-600 dark:text-emerald-400">
                    <span dir="ltr" class="rm-row-cost">0.0000 ${recipeCurrSym}</span>
                </td>
                <td class="py-2.5 px-2 text-center">
                    <button type="button" onclick="removeRecipeRow(this)" class="text-rose-500 hover:text-rose-700 p-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
            recipeRowIdx++;
            recalcRecipe();
        }

        function removeRecipeRow(btn) {
            const rows = document.querySelectorAll('#recipeBody tr.recipe-row');
            if (rows.length <= 1) {
                btn.closest('tr').querySelector('.rm-select').value = '';
                btn.closest('tr').querySelector('.rm-qty').value = '1';
                btn.closest('tr').querySelector('.rm-loss').value = '0';
                recalcRecipe();
                return;
            }
            btn.closest('tr').remove();
            recalcRecipe();
        }

        function recalcRecipe() {
            let totalCost = 0;
            document.querySelectorAll('#recipeBody tr.recipe-row').forEach(row => {
                const sel = row.querySelector('.rm-select');
                const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
                const unitCost = parseFloat(opt?.getAttribute('data-cost') || '0') || 0;
                const qty = parseFloat(row.querySelector('.rm-qty')?.value || '0') || 0;
                const loss = parseFloat(row.querySelector('.rm-loss')?.value || '0') || 0;

                const rowCost = qty * (1 + (loss / 100)) * unitCost;
                totalCost += rowCost;

                const costEl = row.querySelector('.rm-row-cost');
                if (costEl) costEl.innerText = rowCost.toFixed(4) + ' ' + recipeCurrSym;
            });

            const totalEl = document.getElementById('displayTotalRecipeCost');
            if (totalEl) totalEl.innerText = totalCost.toFixed(4) + ' ' + recipeCurrSym;
        }

        document.addEventListener('DOMContentLoaded', recalcRecipe);
    </script>
</x-layouts.admin>
