@php
    $isAr = app()->getLocale() === 'ar';
    $currencySym = currency_symbol();
    $existingItems = collect($recipeItems ?? [])->map(function ($item) {
        return [
            'raw_material_id' => (int) ($item->raw_material_id ?? $item['raw_material_id'] ?? 0),
            'quantity_per_unit' => (float) ($item->quantity_per_unit ?? $item->quantity ?? $item['quantity_per_unit'] ?? 1),
            'loss_percentage' => (float) ($item->loss_percentage ?? $item['loss_percentage'] ?? 0),
            'is_critical' => (bool) ($item->is_critical ?? $item['is_critical'] ?? true),
        ];
    })->filter(fn ($i) => $i['raw_material_id'] > 0)->values();

    if (old('recipe_items_submitted')) {
        $existingItems = collect(old('recipe_items', []))->map(function ($item) {
            return [
                'raw_material_id' => (int) ($item['raw_material_id'] ?? 0),
                'quantity_per_unit' => (float) ($item['quantity_per_unit'] ?? 1),
                'loss_percentage' => (float) ($item['loss_percentage'] ?? 0),
                'is_critical' => !empty($item['is_critical']),
            ];
        })->filter(fn ($i) => $i['raw_material_id'] > 0)->values();
    }

    $rawMaterialCatalog = collect($rawMaterials ?? [])->map(function ($rm) use ($isAr) {
        $name = $isAr ? ($rm->name_ar ?: $rm->name_en) : ($rm->name_en ?: $rm->name_ar);
        $rawUnit = $rm->unit_of_measure ?? $rm->uom ?? 'unit';
        $unitLabel = $rawUnit instanceof \BackedEnum ? (string) $rawUnit->value : (string) $rawUnit;
        return [
            'id' => (int) $rm->id,
            'code' => (string) ($rm->code ?? ''),
            'name' => (string) $name,
            'unit' => $unitLabel,
            'cost' => (float) ($rm->standard_cost ?? 0),
        ];
    })->values();
@endphp

<div style="margin-top: 1.5rem; background: var(--color-bg-subtle, #f8fafc); border: 1px solid var(--color-border); border-radius: var(--radius-lg, 16px); padding: 1.5rem;">
    <input type="hidden" name="recipe_items_submitted" value="1">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
        <div>
            <div style="font-weight: 800; font-size: 1rem; color: var(--color-primary); display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-flask-vial text-indigo-600"></i>
                <span>{{ $isAr ? 'تركيبة المواد الخام (ربط المنتج بالخامات - BOM)' : 'Product Raw Materials (BOM Recipe Builder)' }}</span>
                <span class="badge" id="bomBuilderCountBadge" style="background: #eef2ff; color: #4338ca; font-size: 0.72rem; font-weight: 800; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                    {{ $existingItems->count() }} {{ $isAr ? 'مكون' : 'items' }}
                </span>
            </div>
            <p class="text-xs text-muted" style="margin: 0.25rem 0 0 0;">
                {{ $isAr ? 'أضف المواد الخام المطلوبة لإنتاج وحدة واحدة من هذا المنتج ليتم احتساب التكلفة وخصم المخزون تلقائياً عند التصنيع' : 'Link raw materials required to manufacture 1 unit of this product for automatic BOM costing and production stock deduction' }}
            </p>
        </div>

        <button type="button" onclick="bomBuilderAddRow()" class="btn btn-sm btn-primary" style="border-radius: 10px; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
            <i class="fa-solid fa-plus"></i>
            <span>{{ $isAr ? 'إضافة مادة خام' : 'Add Raw Material' }}</span>
        </button>
    </div>

    <div style="overflow-x: auto; background: var(--color-bg-surface, #fff); border: 1px solid var(--color-border); border-radius: 12px;">
        <table style="width: 100%; border-collapse: collapse; min-width: 680px;">
            <thead>
                <tr style="background: var(--color-bg-subtle, #f1f5f9); border-bottom: 1px solid var(--color-border); text-align: {{ $isAr ? 'right' : 'left' }};">
                    <th style="padding: 0.75rem 1rem; font-size: 0.75rem; font-weight: 800; color: var(--color-text-muted);">{{ $isAr ? 'المادة الخام' : 'Raw Material' }}</th>
                    <th style="padding: 0.75rem 0.75rem; font-size: 0.75rem; font-weight: 800; color: var(--color-text-muted); width: 150px;">{{ $isAr ? 'الكمية / وحدة' : 'Qty / Unit' }}</th>
                    <th style="padding: 0.75rem 0.75rem; font-size: 0.75rem; font-weight: 800; color: var(--color-text-muted); width: 120px;">{{ $isAr ? 'نسبة الهالك %' : 'Loss %' }}</th>
                    <th style="padding: 0.75rem 0.75rem; font-size: 0.75rem; font-weight: 800; color: var(--color-text-muted); width: 90px; text-align: center;">{{ $isAr ? 'أساسي' : 'Critical' }}</th>
                    <th style="padding: 0.75rem 0.75rem; font-size: 0.75rem; font-weight: 800; color: var(--color-text-muted); width: 140px;">{{ $isAr ? 'التكلفة' : 'Line Cost' }}</th>
                    <th style="padding: 0.75rem 0.75rem; width: 56px;"></th>
                </tr>
            </thead>
            <tbody id="bomBuilderTableBody"></tbody>
        </table>

        <div id="bomBuilderEmptyState" style="padding: 1.75rem 1rem; text-align: center; color: var(--color-text-muted); display: {{ $existingItems->isEmpty() ? 'block' : 'none' }};">
            <i class="fa-solid fa-layer-group" style="font-size: 1.5rem; opacity: 0.45; margin-bottom: 0.4rem; display: block;"></i>
            <div style="font-size: 0.85rem; font-weight: 600;">
                {{ $isAr ? 'لا توجد مواد خام مرتبطة بهذا المنتج بعد.' : 'No raw materials linked to this product yet.' }}
            </div>
            <button type="button" onclick="bomBuilderAddRow()" class="btn btn-sm btn-outline" style="margin-top: 0.65rem; border-radius: 8px; font-size: 0.78rem; font-weight: 700;">
                <i class="fa-solid fa-plus"></i> {{ $isAr ? 'ربط أول مادة خام الآن' : 'Link First Raw Material' }}
            </button>
        </div>
    </div>

    <div style="margin-top: 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding: 0.85rem 1rem; background: var(--color-bg-surface, #fff); border: 1px solid var(--color-border); border-radius: 12px;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <span class="text-xs font-bold text-muted">{{ $isAr ? 'إجمالي تكلفة المواد الخام للوحدة:' : 'Total Raw Materials Cost / Unit:' }}</span>
            <span id="bomBuilderTotalCost" style="font-family: monospace; font-weight: 900; font-size: 1.05rem; color: #059669;">
                0.0000 {{ $currencySym }}
            </span>
        </div>

        <button type="button" onclick="bomBuilderApplyToCostPrice()" class="btn btn-sm btn-outline" style="border-color: #10b981; color: #059669; border-radius: 10px; font-size: 0.78rem; font-weight: 800;">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
            <span>{{ $isAr ? 'اعتماد تكلفة الخامات كـ Cost Price' : 'Apply BOM Cost to Unit Cost' }}</span>
        </button>
    </div>
</div>

<script>
(function() {
    const bomMaterials = @json($rawMaterialCatalog);
    const bomInitialRows = @json($existingItems);
    const bomIsAr = @json($isAr);
    const bomCurrency = @json($currencySym);
    let bomRowIndex = 0;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function findMaterial(id) {
        const numId = parseInt(id, 10);
        return bomMaterials.find(m => m.id === numId) || null;
    }

    function buildOptionsHtml(selectedId) {
        const placeholder = bomIsAr ? '-- اختر المادة الخام --' : '-- Select Raw Material --';
        let html = `<option value="">${placeholder}</option>`;
        bomMaterials.forEach(rm => {
            const sel = parseInt(selectedId, 10) === rm.id ? 'selected' : '';
            const label = `${escapeHtml(rm.name)} (${escapeHtml(rm.code)}) — ${rm.cost.toFixed(4)} ${escapeHtml(bomCurrency)}/${escapeHtml(rm.unit)}`;
            html += `<option value="${rm.id}" ${sel}>${label}</option>`;
        });
        return html;
    }

    window.bomBuilderAddRow = function(initial = null) {
        const tbody = document.getElementById('bomBuilderTableBody');
        if (!tbody) return;

        const idx = bomRowIndex++;
        const selectedId = initial?.raw_material_id || '';
        const qty = initial?.quantity_per_unit ?? 1;
        const loss = initial?.loss_percentage ?? 0;
        const isCritical = initial ? !!initial.is_critical : true;

        const tr = document.createElement('tr');
        tr.dataset.rowIdx = idx;
        tr.style.borderBottom = '1px solid var(--color-border)';
        tr.innerHTML = `
            <td style="padding: 0.65rem 0.75rem;">
                <select name="recipe_items[${idx}][raw_material_id]" class="form-control text-xs font-bold" style="min-width: 220px;" onchange="bomBuilderRecalc()">
                    ${buildOptionsHtml(selectedId)}
                </select>
            </td>
            <td style="padding: 0.65rem 0.5rem;">
                <input type="number" name="recipe_items[${idx}][quantity_per_unit]" step="0.0001" min="0.0001" value="${qty}" class="form-control text-xs font-mono font-bold" oninput="bomBuilderRecalc()">
            </td>
            <td style="padding: 0.65rem 0.5rem;">
                <input type="number" name="recipe_items[${idx}][loss_percentage]" step="0.1" min="0" max="99.99" value="${loss}" class="form-control text-xs font-mono" oninput="bomBuilderRecalc()">
            </td>
            <td style="padding: 0.65rem 0.5rem; text-align: center;">
                <input type="checkbox" name="recipe_items[${idx}][is_critical]" value="1" ${isCritical ? 'checked' : ''} style="width: 16px; height: 16px; cursor: pointer;">
            </td>
            <td style="padding: 0.65rem 0.75rem;">
                <span class="bom-line-cost" style="font-family: monospace; font-weight: 800; font-size: 0.82rem; color: var(--color-primary);">0.0000 ${escapeHtml(bomCurrency)}</span>
            </td>
            <td style="padding: 0.65rem 0.5rem; text-align: center;">
                <button type="button" onclick="bomBuilderRemoveRow(this)" class="btn btn-sm btn-ghost" style="color: #dc2626;" title="${bomIsAr ? 'حذف' : 'Remove'}">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        bomBuilderRecalc();
    };

    window.bomBuilderRemoveRow = function(btn) {
        const tbody = document.getElementById('bomBuilderTableBody');
        const tr = btn.closest('tr');
        if (tr) tr.remove();
        bomBuilderRecalc();
        if (tbody) {
            tbody.dispatchEvent(new Event('input', { bubbles: true }));
        }
    };

    window.bomBuilderRecalc = function() {
        const tbody = document.getElementById('bomBuilderTableBody');
        const emptyEl = document.getElementById('bomBuilderEmptyState');
        const badgeEl = document.getElementById('bomBuilderCountBadge');
        const totalEl = document.getElementById('bomBuilderTotalCost');
        if (!tbody) return;

        const rows = Array.from(tbody.querySelectorAll('tr'));
        let totalCost = 0;
        let activeCount = 0;

        rows.forEach(tr => {
            const select = tr.querySelector('select[name*="[raw_material_id]"]');
            const qtyInput = tr.querySelector('input[name*="[quantity_per_unit]"]');
            const lossInput = tr.querySelector('input[name*="[loss_percentage]"]');
            const lineCostEl = tr.querySelector('.bom-line-cost');

            const rm = findMaterial(select?.value);
            const qty = Math.max(0, parseFloat(qtyInput?.value) || 0);
            const loss = Math.min(99.99, Math.max(0, parseFloat(lossInput?.value) || 0));

            let lineCost = 0;
            if (rm && qty > 0) {
                activeCount++;
                lineCost = qty * (1 + (loss / 100)) * rm.cost;
                totalCost += lineCost;
            }
            if (lineCostEl) {
                lineCostEl.textContent = lineCost.toFixed(4) + ' ' + bomCurrency;
            }
        });

        if (emptyEl) {
            emptyEl.style.display = rows.length === 0 ? 'block' : 'none';
        }
        if (badgeEl) {
            badgeEl.textContent = activeCount + ' ' + (bomIsAr ? 'مكون' : 'items');
        }
        if (totalEl) {
            totalEl.textContent = totalCost.toFixed(4) + ' ' + bomCurrency;
        }

        const editMatCostEl = document.getElementById('displayBomMaterialCost');
        if (editMatCostEl) {
            editMatCostEl.innerText = totalCost.toFixed(4) + ' ' + bomCurrency;
        }
        if (typeof window.setBomMaterialCostBase === 'function') {
            window.setBomMaterialCostBase(totalCost);
        } else if (typeof window.recalcTotalBomCost === 'function') {
            window.recalcTotalBomCost();
        }
    };

    window.bomBuilderApplyToCostPrice = function() {
        if (typeof window.applyBomCostToCostPrice === 'function') {
            window.applyBomCostToCostPrice();
            return;
        }
        const totalText = document.getElementById('bomBuilderTotalCost')?.textContent || '0';
        const total = parseFloat(totalText) || 0;
        const costInput = document.getElementById('inputCostPrice') || document.querySelector('input[name="cost_price"]');
        if (costInput) {
            costInput.value = total.toFixed(2);
            costInput.dispatchEvent(new Event('input', { bubbles: true }));
            costInput.dispatchEvent(new Event('change', { bubbles: true }));
            if (typeof window.recalculateTaxAndMargin === 'function') {
                window.recalculateTaxAndMargin();
            }
            const origBorder = costInput.style.borderColor;
            const origShadow = costInput.style.boxShadow;
            costInput.style.borderColor = '#10b981';
            costInput.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.25)';
            setTimeout(() => {
                costInput.style.borderColor = origBorder;
                costInput.style.boxShadow = origShadow;
            }, 1500);
            if (typeof window.showFloatingToast === 'function') {
                window.showFloatingToast(
                    bomIsAr ? 'تم اعتماد التكلفة' : 'Cost Price Updated',
                    (bomIsAr ? 'تم تحديث تكلفة الوحدة إلى ' : 'Unit Cost set to ') + total.toFixed(2) + ' ' + bomCurrency
                );
            }
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        if (Array.isArray(bomInitialRows) && bomInitialRows.length > 0) {
            bomInitialRows.forEach(item => window.bomBuilderAddRow(item));
        } else {
            bomBuilderRecalc();
        }
    });
})();
</script>
