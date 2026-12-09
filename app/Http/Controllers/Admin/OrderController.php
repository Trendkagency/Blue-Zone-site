<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\View\ViewModels\OrderViewModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Display live orders list with filtering.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $isTrashed = $status === 'trashed';
        $channel = $request->query('channel');
        $search = $request->query('search');

        $query = Order::with(['items', 'customer'])->latest();

        if ($isTrashed) {
            $query->onlyTrashed();
        } elseif ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($channel && $channel !== 'all') {
            $query->where('channel', $channel);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('invoice_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        $trashedCount = Order::onlyTrashed()->count();
        $activeCount = Order::count();
        $totalInDb = Order::withTrashed()->count();

        $orders = $query->paginate(15)->withQueryString();

        if ($totalInDb === 0) {
            $orders = collect(OrderViewModel::all());
        }

        return view('admin.orders.index', [
            'orders' => $orders,
            'selectedStatus' => $status,
            'selectedChannel' => $channel,
            'search' => $search,
            'trashedCount' => $trashedCount,
            'activeCount' => $activeCount,
            'isTrashed' => $isTrashed,
            'currentPage' => is_a($orders, \Illuminate\Pagination\LengthAwarePaginator::class) ? $orders->currentPage() : 1,
            'totalPages' => is_a($orders, \Illuminate\Pagination\LengthAwarePaginator::class) ? $orders->lastPage() : 1,
            'totalCount' => is_a($orders, \Illuminate\Pagination\LengthAwarePaginator::class) ? $orders->total() : count($orders),
        ]);
    }

    /**
     * Show single order details.
     */
    public function show(string $id): View
    {
        $order = is_numeric($id) 
            ? Order::with(['items', 'customer'])->find($id) 
            : Order::with(['items', 'customer'])->where('order_number', $id)->first();

        if (!$order) {
            $fallback = OrderViewModel::find($id);
            if ($fallback) {
                $order = $fallback;
            } else {
                abort(404);
            }
        }

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    /**
     * Update order status with inventory rollback if cancelled.
     */
    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string'],
        ]);

        /** @var Order $order */
        $order = is_numeric($id) 
            ? Order::with('items')->findOrFail($id) 
            : Order::with('items')->where('order_number', $id)->firstOrFail();

        $oldStatus = strtolower($order->status);
        $newStatus = strtolower($validated['status']);

        if ($oldStatus !== $newStatus) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($order, $oldStatus, $newStatus) {
                $order->update(['status' => $newStatus]);

                $wasInactive = $this->isInactiveOrderStatus($oldStatus);
                $isNowInactive = $this->isInactiveOrderStatus($newStatus);

                // Transitioning from active -> Cancelled/Returned restores inventory & batches once
                if (! $wasInactive && $isNowInactive) {
                    $movementType = $newStatus === 'returned' ? 'Return' : 'Cancelled Order';
                    $reasonLabel = $newStatus === 'returned'
                        ? "Automatic inventory restock due to order return #{$order->order_number}"
                        : "Automatic inventory restock due to order cancellation #{$order->order_number}";

                    $this->restoreOrderInventory($order, $movementType, $reasonLabel);
                } elseif ($wasInactive && ! $isNowInactive) {
                    // Reactivating a cancelled/returned order re-deducts stock
                    $this->deductOrderInventory($order, "Order #{$order->order_number} reactivated to {$newStatus}");
                }
            });
        }

        return back()->with('success', __('admin.order_status_updated', ['default' => 'Order status updated to :status successfully.', 'status' => $newStatus]));
    }

    public function destroy(int $id): RedirectResponse
    {
        $order = Order::with('items')->findOrFail($id);
        $orderNumber = $order->order_number;

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $orderNumber) {
            if (! $this->isInactiveOrderStatus((string) $order->status)) {
                $this->restoreOrderInventory($order, 'Cancelled Order', "Inventory restocked due to deleting order #{$orderNumber}");
            }
            $order->delete();
        });

        return redirect()->route('admin.orders.index')
            ->with('success', app()->getLocale() === 'ar'
                ? "تم نقل الطلب [{$orderNumber}] إلى سلة المحذوفات بنجاح."
                : "Order [{$orderNumber}] moved to trash successfully.");
    }

    public function restore(int $id): RedirectResponse
    {
        $order = Order::onlyTrashed()->with('items')->findOrFail($id);
        $orderNumber = $order->order_number;

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $orderNumber) {
            $order->restore();
            if (! $this->isInactiveOrderStatus((string) $order->status)) {
                $this->deductOrderInventory($order, "Order #{$orderNumber} restored from trash");
            }
        });

        return redirect()->route('admin.orders.index', ['status' => 'trashed'])
            ->with('success', app()->getLocale() === 'ar'
                ? "تم استعادة الطلب [{$orderNumber}] بنجاح!"
                : "Order [{$orderNumber}] restored successfully!");
    }

    private function isInactiveOrderStatus(string $status): bool
    {
        return in_array(strtolower(trim($status)), ['cancelled', 'returned'], true);
    }

    private function restoreOrderInventory(Order $order, string $movementType, string $reason): void
    {
        $order->loadMissing('items');
        $defaultLoc = $order->channel === 'offline' ? 'offline' : 'online';

        foreach ($order->items as $item) {
            if (! $item->product_id || (int) $item->quantity <= 0) {
                continue;
            }

            $product = \App\Models\Product::find($item->product_id);
            if (! $product) {
                continue;
            }

            $batchRestored = false;
            $batchLoc = $defaultLoc;
            $unitCost = (float) ($product->cost_price ?? 0);

            if ($item->product_batch_id) {
                $linkedBatch = \App\Models\ProductBatch::find($item->product_batch_id);
                if ($linkedBatch) {
                    $linkedBatch->restoreQuantity((int) $item->quantity);
                    $batchLoc = $linkedBatch->location_id ?: $defaultLoc;
                    $unitCost = (float) ($linkedBatch->unit_cost ?? $unitCost);
                    $batchRestored = true;
                }
            }

            \App\Services\InventoryService::adjustStock(
                product: $product,
                locationId: $batchLoc,
                quantityDelta: (int) $item->quantity,
                movementType: $movementType,
                reason: $reason,
                userName: auth()->user()?->name ?? 'System Admin',
                sourceOrTarget: "Order #{$order->order_number}",
                syncBatch: ! $batchRestored,
                batchMeta: ['unit_cost' => $unitCost, 'update_product_cost' => false]
            );
        }
    }

    private function deductOrderInventory(Order $order, string $reason): void
    {
        $order->loadMissing('items');
        $defaultLoc = $order->channel === 'offline' ? 'offline' : 'online';

        foreach ($order->items as $item) {
            if (! $item->product_id || (int) $item->quantity <= 0) {
                continue;
            }

            $product = \App\Models\Product::find($item->product_id);
            if (! $product) {
                continue;
            }

            $qty = (int) $item->quantity;
            $targetLoc = $defaultLoc;
            $unitCost = (float) ($product->cost_price ?? 0);
            $batchDeducted = false;

            if ($item->product_batch_id) {
                $linkedBatch = \App\Models\ProductBatch::find($item->product_batch_id);
                if ($linkedBatch && (int) $linkedBatch->available_qty >= $qty) {
                    $linkedBatch->deductQuantity($qty, $reason);
                    $targetLoc = $linkedBatch->location_id ?: $defaultLoc;
                    $unitCost = (float) ($linkedBatch->unit_cost ?? $unitCost);
                    $batchDeducted = true;
                }
            }

            \App\Services\InventoryService::adjustStock(
                product: $product,
                locationId: $targetLoc,
                quantityDelta: -$qty,
                movementType: 'Sales Issue',
                reason: $reason,
                userName: auth()->user()?->name ?? 'System Admin',
                sourceOrTarget: "Order #{$order->order_number}",
                syncBatch: ! $batchDeducted,
                batchMeta: ['unit_cost' => $unitCost]
            );
        }
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $order = Order::withTrashed()->findOrFail($id);
        $orderNumber = $order->order_number;
        $order->items()->delete();
        $order->forceDelete();

        return redirect()->route('admin.orders.index', ['status' => 'trashed'])
            ->with('success', app()->getLocale() === 'ar'
                ? "تم حذف الطلب [{$orderNumber}] وسجلاته نهائياً!"
                : "Order [{$orderNumber}] permanently erased!");
    }

    /**
     * Generate / fetch customer payment link (Stripe Checkout Session or portal).
     */
    public function generatePaymentUrl(string $id): \Illuminate\Http\JsonResponse
    {
        $order = is_numeric($id) 
            ? Order::find($id) 
            : Order::where('order_number', $id)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => app()->getLocale() === 'ar' ? 'الطلب غير موجود في قاعدة البيانات.' : 'Order not found in database.',
            ], 404);
        }

        $gateway = new \App\Services\Payment\StripeGateway();
        $session = $gateway->createCheckoutSession($order);
        $paymentUrl = $session['url'] ?? url('/pay/order/' . $order->order_number);

        return response()->json([
            'success' => true,
            'payment_url' => $paymentUrl,
            'order_number' => $order->order_number,
            'amount' => (float) $order->total,
            'status' => $order->payment_status,
            'message' => app()->getLocale() === 'ar' 
                ? 'تم إنشاء وتجهيز رابط الدفع بنجاح! يمكنك الآن إرساله للعميل.' 
                : 'Payment URL generated and ready to share with customer!',
        ]);
    }

    /**
     * Render specialized Avery / Thermal Shipping & Package Label.
     */
    public function averyLabel(string $id): View
    {
        $order = is_numeric($id) 
            ? Order::with(['items', 'customer'])->find($id) 
            : Order::with(['items', 'customer'])->where('order_number', $id)->orWhere('invoice_number', $id)->first();

        if (!$order) {
            $fallback = OrderViewModel::find($id);
            if ($fallback) {
                $order = $fallback;
            } else {
                abort(404);
            }
        }

        $orderNumber = is_array($order) ? ($order['order_number'] ?? $id) : ($order->order_number ?? $id);

        return view('admin.orders.avery-label', [
            'order' => $order,
            'orderNumber' => $orderNumber,
        ]);
    }
}

