<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\PurchaseReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Services\Finance\FinanceExcelExportService;
use App\Services\FinanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseInvoiceController extends Controller
{
    public function __construct(protected FinanceService $financeService) {}

    /**
     * List all vendor bills and purchase invoices.
     */
    public function index(Request $request): View
    {
        $status = $request->query('payment_status', 'all');
        $supplierId = $request->query('supplier_id', 'all');
        $search = $request->query('search');

        $query = PurchaseInvoice::with(['supplier', 'purchaseOrder', 'items', 'payments'])->latest('id');

        if ($status && $status !== 'all') {
            $query->where('payment_status', $status);
        }

        if ($supplierId && $supplierId !== 'all') {
            $query->where('supplier_id', $supplierId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($sq) use ($search) {
                        $sq->where('name_en', 'like', "%{$search}%")
                            ->orWhere('name_ar', 'like', "%{$search}%");
                    });
            });
        }

        $invoices = $query->paginate(15)->withQueryString();

        $suppliers = Supplier::where('is_active', true)->orderBy('name_en')->get();
        $accounts = FinancialAccount::where('is_active', true)->get();

        $allBills = PurchaseInvoice::all();
        $totalBilled = (float) $allBills->sum('grand_total');
        $totalPaid = (float) $allBills->sum('paid_amount');
        $totalDue = max(0, $totalBilled - $totalPaid);

        return view('admin.finance.purchase-invoices.index', [
            'invoices' => $invoices,
            'suppliers' => $suppliers,
            'accounts' => $accounts,
            'totalBilled' => $totalBilled,
            'totalPaid' => $totalPaid,
            'totalDue' => $totalDue,
            'selectedPayment' => $status,
            'selectedSupplier' => $supplierId,
            'search' => $search,
        ]);
    }

    /**
     * Export filtered purchase invoices as formatted Excel (.xlsx).
     */
    public function export(Request $request): StreamedResponse
    {
        $status = $request->query('payment_status', 'all');
        $supplierId = $request->query('supplier_id', 'all');
        $search = $request->query('search');

        $query = PurchaseInvoice::with(['supplier', 'purchaseOrder', 'items', 'payments'])->latest('id');

        if ($status && $status !== 'all') {
            $query->where('payment_status', $status);
        }

        if ($supplierId && $supplierId !== 'all') {
            $query->where('supplier_id', $supplierId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($sq) use ($search) {
                        $sq->where('name_en', 'like', "%{$search}%")
                            ->orWhere('name_ar', 'like', "%{$search}%");
                    });
            });
        }

        return FinanceExcelExportService::getInstance()->exportPurchaseInvoices(
            $query->get(),
            ['payment_status' => $status, 'supplier_id' => $supplierId, 'search' => $search],
            app()->getLocale() === 'ar'
        );
    }

    /**
     * Show form to create a new purchase invoice.
     */
    public function create(Request $request): View
    {
        $poId = $request->query('purchase_order_id');
        $po = $poId ? PurchaseOrder::with(['supplier', 'items.rawMaterial'])->find($poId) : null;

        $suppliers = Supplier::where('is_active', true)->orderBy('name_en')->get();
        $purchaseOrders = PurchaseOrder::latest('id')->limit(50)->get();
        $rawMaterials = RawMaterial::where('is_active', true)->orderBy('name_en')->get();
        $products = Product::where('status', 'active')->orderBy('name_en')->get();

        return view('admin.finance.purchase-invoices.create', [
            'po' => $po,
            'suppliers' => $suppliers,
            'purchaseOrders' => $purchaseOrders,
            'rawMaterials' => $rawMaterials,
            'products' => $products,
        ]);
    }

    /**
     * Store new purchase invoice.
     */
    public function store(Request $request): RedirectResponse
    {
        // Enforce automatic today issue date if not passed or empty
        if (! $request->filled('invoice_date')) {
            $request->merge(['invoice_date' => now()->toDateString()]);
        }

        // Default due date to 30 days from invoice date if not passed or empty
        if (! $request->filled('due_date')) {
            $baseDate = $request->input('invoice_date', now()->toDateString());
            $request->merge(['due_date' => Carbon::parse($baseDate)->addDays(30)->toDateString()]);
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',
            'location_id' => 'nullable|string|exists:locations,id',
            'invoice_number' => 'nullable|string|max:60|unique:purchase_invoices,invoice_number',
            'invoice_date' => 'required|date',
            'due_date' => 'nullable|date',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'grand_total' => 'required|numeric|min:0.01',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_type' => 'nullable|in:product,raw_material',
            'items.*.item_name' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.raw_material_id' => 'nullable|exists:raw_materials,id',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.expiry_date' => 'required|date|after:today',
        ]);

        $po = ! empty($validated['purchase_order_id']) ? PurchaseOrder::find($validated['purchase_order_id']) : null;

        $invoice = $this->financeService->createPurchaseInvoice($validated, $po);

        return redirect()->route('admin.finance.purchase-invoices.show', $invoice->id)
            ->with('status', __('finance.success_created'));
    }

    /**
     * Show vendor bill dossier.
     */
    public function show(int $id): View
    {
        $invoice = PurchaseInvoice::with(['supplier', 'purchaseOrder', 'items.rawMaterial', 'items.product', 'items.productBatch', 'items.rawMaterialBatch', 'payments.account'])
            ->findOrFail($id);

        $accounts = FinancialAccount::where('is_active', true)->get();

        $approvedReturns = PurchaseReturn::where('status', PurchaseReturnStatus::Approved->value)
            ->where(function ($q) use ($invoice) {
                $q->where('purchase_invoice_id', $invoice->id);
                if ($invoice->purchase_order_id) {
                    $q->orWhere(function ($pq) use ($invoice) {
                        $pq->where('purchase_order_id', $invoice->purchase_order_id)
                            ->whereNull('purchase_invoice_id');
                    });
                }
            })
            ->latest('id')
            ->get();

        return view('admin.finance.purchase-invoices.show', [
            'invoice' => $invoice,
            'accounts' => $accounts,
            'approvedReturns' => $approvedReturns,
        ]);
    }

    /**
     * Print vendor purchase invoice.
     */
    public function print(int $id): View
    {
        $invoice = PurchaseInvoice::with(['supplier', 'purchaseOrder', 'items.rawMaterial', 'items.product', 'items.productBatch', 'items.rawMaterialBatch', 'payments.account'])
            ->findOrFail($id);

        $siteInfo = [
            'brand_name' => 'Blue Zone Pharmaceuticals',
            'tax_number' => '100293847500003',
            'commercial_record' => 'CR-1010884920',
            'phone' => '+971 4 800 2583',
            'email' => 'procurement@bluezonepharma.com',
            'website' => 'www.bluezonepharma.com',
        ];

        return view('admin.finance.purchase-invoices.print', [
            'invoice' => $invoice,
            'siteInfo' => $siteInfo,
        ]);
    }

    /**
     * Record supplier payment against bill.
     */
    public function pay(Request $request, int $id): RedirectResponse
    {
        $invoice = PurchaseInvoice::findOrFail($id);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:'.($invoice->due_balance + 0.01),
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'payment_method' => 'required|string|max:50',
            'payment_date' => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $account = FinancialAccount::findOrFail($validated['financial_account_id']);

        try {
            $this->financeService->recordSupplierPayment($invoice, (float) $validated['amount'], $account, $validated);
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('status', __('finance.success_payment'));
    }

    /**
     * Update or backfill real batch number and expiry date for an existing invoice line item.
     */
    public function updateItemBatchExpiry(Request $request, int $id, int $itemId): RedirectResponse
    {
        $invoice = PurchaseInvoice::findOrFail($id);
        $item = $invoice->items()->with(['rawMaterialBatch', 'productBatch'])->findOrFail($itemId);

        $validated = $request->validate([
            'batch_number' => 'nullable|string|max:100',
            'expiry_date' => 'required|date|after:today',
        ]);

        DB::transaction(function () use ($item, $validated) {
            $batchNumber = isset($validated['batch_number']) && trim($validated['batch_number']) !== ''
                ? trim($validated['batch_number'])
                : $item->batch_number;

            $item->update([
                'batch_number' => $batchNumber,
                'expiry_date' => $validated['expiry_date'],
            ]);

            if ($item->rawMaterialBatch) {
                $item->rawMaterialBatch->update([
                    'supplier_lot' => $batchNumber ?? $item->rawMaterialBatch->supplier_lot,
                    'expiry_date' => $validated['expiry_date'],
                ]);
            }

            if ($item->productBatch) {
                $item->productBatch->update([
                    'supplier_lot' => $batchNumber ?? $item->productBatch->supplier_lot,
                    'expiry_date' => $validated['expiry_date'],
                ]);
            }
        });

        return redirect()->back()->with('status', 'Batch & Expiry Date updated and synced to inventory.');
    }
}
