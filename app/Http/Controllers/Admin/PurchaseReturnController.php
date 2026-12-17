<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Services\PurchaseReturnService;
use App\Services\TaxService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseReturnController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PurchaseReturn::class);

        $query = PurchaseReturn::with(['purchaseOrder', 'supplier', 'creator', 'approver', 'rejector'])
            ->withCount('items');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                    ->orWhere('debit_note_number', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('purchaseOrder', fn ($pq) => $pq->where('po_number', 'like', "%{$search}%"))
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name_en', 'like', "%{$search}%")->orWhere('name_ar', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($supplierId = $request->query('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        $perPage = min(100, max(10, (int) $request->query('per_page', 15)));
        $returns = $query->latest('id')->paginate($perPage)->withQueryString();

        $kpis = [
            'total' => PurchaseReturn::count(),
            'pending_approval' => PurchaseReturn::where('status', PurchaseReturnStatus::PendingApproval->value)->count(),
            'approved' => PurchaseReturn::where('status', PurchaseReturnStatus::Approved->value)->count(),
            'rejected' => PurchaseReturn::where('status', PurchaseReturnStatus::Rejected->value)->count(),
            'approved_value' => (float) PurchaseReturn::where('status', PurchaseReturnStatus::Approved->value)->sum('total_amount'),
        ];

        $statuses = PurchaseReturnStatus::cases();
        $suppliers = Supplier::where('is_active', true)->orderBy('name_en')->get();

        return view('admin.supply_chain.purchase_returns.index', compact('returns', 'kpis', 'statuses', 'suppliers'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', PurchaseReturn::class);

        $eligibleOrders = PurchaseOrder::with([
            'supplier',
            'destinationLocation',
            'goodsReceipts',
            'items.product.category',
            'items.product.inventoryItems.location',
            'items.rawMaterial.defaultSupplier',
        ])
            ->whereIn('status', [PurchaseOrderStatus::PartiallyReceived->value, PurchaseOrderStatus::Received->value])
            ->whereHas('items', fn ($q) => $q->where('received_qty', '>', 0))
            ->orderBy('po_number', 'desc')
            ->get();

        $service = PurchaseReturnService::getInstance();
        $catalogLookup = $service->getReturnableCatalogLookup($eligibleOrders);

        $selectedPo = null;
        $returnableItems = [];
        $linkedInvoices = collect();

        $poId = $request->query('po_id') ?? old('purchase_order_id');
        if ($poId) {
            $selectedPo = $eligibleOrders->firstWhere('id', (int) $poId)
                ?? PurchaseOrder::with([
                    'supplier',
                    'destinationLocation',
                    'goodsReceipts',
                    'purchaseInvoices',
                    'items.product.category',
                    'items.product.inventoryItems.location',
                    'items.rawMaterial.defaultSupplier',
                ])->find($poId);

            if ($selectedPo) {
                $returnableItems = $service->getReturnableItemsForPo($selectedPo);
                $linkedInvoices = $selectedPo->purchaseInvoices()->latest('id')->get();
            }
        }

        $defaultTaxRate = TaxService::getTaxRate();

        return view('admin.supply_chain.purchase_returns.create', compact(
            'eligibleOrders',
            'catalogLookup',
            'selectedPo',
            'returnableItems',
            'linkedInvoices',
            'defaultTaxRate'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PurchaseReturn::class);

        $validated = $request->validate([
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'purchase_invoice_id' => 'nullable|exists:purchase_invoices,id',
            'return_date' => 'required|date',
            'reason' => 'required|string|min:3|max:500',
            'notes' => 'nullable|string|max:2000',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'submit_action' => 'nullable|string|in:draft,submit',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|integer|exists:purchase_order_items,id',
            'items.*.return_qty' => 'nullable|numeric|min:0',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
            'items.*.product_batch_id' => 'nullable|integer|exists:product_batches,id',
            'items.*.raw_material_batch_id' => 'nullable|integer|exists:raw_material_batches,id',
            'items.*.condition' => 'nullable|string|in:damaged,defective,qc_rejected,expired,wrong_item,excess',
            'items.*.notes' => 'nullable|string|max:500',
        ]);

        $po = PurchaseOrder::with('items')->findOrFail($validated['purchase_order_id']);
        $submitNow = ($validated['submit_action'] ?? 'submit') === 'submit';

        try {
            $return = PurchaseReturnService::getInstance()->createReturn($po, $validated, auth()->user(), $submitNow);

            return redirect()->route('admin.purchase-returns.show', $return)
                ->with('success', $submitNow
                    ? (app()->getLocale() === 'ar'
                        ? "تم إنشاء مرتجع أمر الشراء ({$return->return_number}) ورفعه للموافقة بنجاح."
                        : "PO Return {$return->return_number} created and submitted for approval.")
                    : (app()->getLocale() === 'ar'
                        ? "تم حفظ مرتجع أمر الشراء ({$return->return_number}) كمسودة."
                        : "PO Return {$return->return_number} saved as Draft."));
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['return_error' => $e->getMessage()]);
        }
    }

    public function show(PurchaseReturn $purchaseReturn): View
    {
        $this->authorize('view', $purchaseReturn);

        $purchaseReturn->load([
            'purchaseOrder.supplier',
            'purchaseOrder.destinationLocation',
            'purchaseInvoice',
            'supplier',
            'location',
            'creator',
            'submitter',
            'approver',
            'rejector',
            'items.purchaseOrderItem',
            'items.product',
            'items.rawMaterial',
            'items.productBatch',
            'items.rawMaterialBatch',
        ]);

        $canApprove = $purchaseReturn->canBeApprovedBy(auth()->user());

        return view('admin.supply_chain.purchase_returns.show', compact('purchaseReturn', 'canApprove'));
    }

    public function edit(PurchaseReturn $purchaseReturn): View|RedirectResponse
    {
        if (! $purchaseReturn->isEditable()) {
            return redirect()->route('admin.purchase-returns.show', $purchaseReturn)
                ->withErrors(['return_error' => app()->getLocale() === 'ar'
                    ? 'لا يمكن تعديل هذا المرتجع في حالته الحالية.'
                    : 'This PO Return cannot be edited in its current status.']);
        }

        $this->authorize('update', $purchaseReturn);

        $purchaseReturn->load([
            'items',
            'purchaseOrder.supplier',
            'purchaseOrder.destinationLocation',
            'purchaseOrder.goodsReceipts',
            'purchaseOrder.purchaseInvoices',
        ]);
        $selectedPo = $purchaseReturn->purchaseOrder;
        $returnableItems = PurchaseReturnService::getInstance()->getReturnableItemsForPo($selectedPo, $purchaseReturn->id);
        $linkedInvoices = $selectedPo->purchaseInvoices()->latest('id')->get();
        $defaultTaxRate = (float) $purchaseReturn->tax_rate;
        $catalogLookup = [];

        return view('admin.supply_chain.purchase_returns.edit', compact(
            'purchaseReturn',
            'selectedPo',
            'returnableItems',
            'linkedInvoices',
            'defaultTaxRate',
            'catalogLookup'
        ));
    }

    public function update(Request $request, PurchaseReturn $purchaseReturn): RedirectResponse
    {
        $this->authorize('update', $purchaseReturn);

        $validated = $request->validate([
            'purchase_invoice_id' => 'nullable|exists:purchase_invoices,id',
            'return_date' => 'required|date',
            'reason' => 'required|string|min:3|max:500',
            'notes' => 'nullable|string|max:2000',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'submit_action' => 'nullable|string|in:draft,submit',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|integer|exists:purchase_order_items,id',
            'items.*.return_qty' => 'nullable|numeric|min:0',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
            'items.*.product_batch_id' => 'nullable|integer|exists:product_batches,id',
            'items.*.raw_material_batch_id' => 'nullable|integer|exists:raw_material_batches,id',
            'items.*.condition' => 'nullable|string|in:damaged,defective,qc_rejected,expired,wrong_item,excess',
            'items.*.notes' => 'nullable|string|max:500',
        ]);

        $submitNow = ($validated['submit_action'] ?? 'draft') === 'submit';

        try {
            $updated = PurchaseReturnService::getInstance()->updateReturn($purchaseReturn, $validated, auth()->user(), $submitNow);

            return redirect()->route('admin.purchase-returns.show', $updated)
                ->with('success', $submitNow
                    ? (app()->getLocale() === 'ar'
                        ? "تم تحديث المرتجع ({$updated->return_number}) وإعادة رفعه للموافقة."
                        : "PO Return {$updated->return_number} updated and resubmitted for approval.")
                    : (app()->getLocale() === 'ar'
                        ? "تم حفظ تعديلات المرتجع ({$updated->return_number}) كمسودة."
                        : "PO Return {$updated->return_number} changes saved."));
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['return_error' => $e->getMessage()]);
        }
    }

    public function submit(PurchaseReturn $purchaseReturn): RedirectResponse
    {
        $this->authorize('update', $purchaseReturn);

        try {
            PurchaseReturnService::getInstance()->submitForApproval($purchaseReturn, auth()->user());

            return back()->with('success', app()->getLocale() === 'ar'
                ? 'تم رفع مرتجع أمر الشراء للاعتماد بنجاح.'
                : 'PO Return submitted for approval.');
        } catch (DomainException $e) {
            return back()->withErrors(['return_error' => $e->getMessage()]);
        }
    }

    public function approve(PurchaseReturn $purchaseReturn): RedirectResponse
    {
        try {
            $approved = PurchaseReturnService::getInstance()->approve($purchaseReturn, auth()->user());

            return back()->with('success', app()->getLocale() === 'ar'
                ? "تم اعتماد المرتجع ({$approved->return_number}) وخصم المخزون وإصدار إشعار الخصم رقم ({$approved->debit_note_number})."
                : "PO Return {$approved->return_number} approved. Stock deducted and Debit Note {$approved->debit_note_number} issued.");
        } catch (DomainException $e) {
            return back()->withErrors(['return_error' => $e->getMessage()]);
        }
    }

    public function reject(Request $request, PurchaseReturn $purchaseReturn): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|min:3|max:1000',
        ]);

        try {
            PurchaseReturnService::getInstance()->reject($purchaseReturn, auth()->user(), $validated['rejection_reason']);

            return back()->with('success', app()->getLocale() === 'ar'
                ? 'تم رفض مرتجع أمر الشراء وإرساله للمراجعة مع السبب.'
                : 'PO Return rejected and returned to creator with reason.');
        } catch (DomainException $e) {
            return back()->withErrors(['return_error' => $e->getMessage()]);
        }
    }

    public function cancel(PurchaseReturn $purchaseReturn): RedirectResponse
    {
        $this->authorize('view', $purchaseReturn);

        try {
            PurchaseReturnService::getInstance()->cancel($purchaseReturn, auth()->user());

            return back()->with('success', app()->getLocale() === 'ar'
                ? 'تم إلغاء مرتجع أمر الشراء.'
                : 'PO Return cancelled.');
        } catch (DomainException $e) {
            return back()->withErrors(['return_error' => $e->getMessage()]);
        }
    }

    public function print(PurchaseReturn $purchaseReturn): View
    {
        $this->authorize('view', $purchaseReturn);

        $purchaseReturn->load([
            'purchaseOrder.supplier.country',
            'purchaseInvoice',
            'supplier.country',
            'location',
            'creator',
            'approver',
            'items.product',
            'items.rawMaterial',
            'items.productBatch',
            'items.rawMaterialBatch',
        ]);

        return view('admin.supply_chain.purchase_returns.print', compact('purchaseReturn'));
    }
}
