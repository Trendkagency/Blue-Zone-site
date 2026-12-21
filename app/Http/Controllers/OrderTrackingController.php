<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    /**
     * Publicly track and verify an order or invoice.
     *
     * The identifier is an unguessable per-order token, never the sequential id:
     * a numeric id would let anyone walk the whole customer database.
     */
    public function track(Request $request, string $identifier): View
    {
        try {
            $order = Order::with(['items', 'customer'])->where('public_token', $identifier)->first();
        } catch (QueryException $e) {
            // A public page must never answer 500. This fires when the deployment is
            // missing the public_token migration, so the token lookup cannot run.
            Log::critical('Order tracking lookup failed - run pending migrations.', ['error' => $e->getMessage()]);
            abort(404, app()->getLocale() === 'ar' ? 'لم يتم العثور على الطلب أو الفاتورة.' : 'Order or invoice not found.');
        }

        if (! $order) {
            abort(404, app()->getLocale() === 'ar' ? 'لم يتم العثور على الطلب أو الفاتورة.' : 'Order or invoice not found.');
        }

        // Site corporate info
        $siteInfo = [
            'brand_name' => 'BLUE ZONE™ Bioceuticals Inc.',
            'tax_number' => '31004829100003',
            'commercial_record' => 'CR-1010842910',
            'clinical_license' => 'MOH-CERT-2026-BZ884',
            'phone' => '+966 11 482 9100',
            'email' => 'care@bluezone.com',
            'website' => 'www.bluezone.com',
        ];

        return view('public.orders.verify', [
            'order' => $order,
            'orderNumber' => $order->order_number,
            'invoiceNumber' => $order->invoice_number ?? $order->order_number,
            'publicToken' => $order->public_token,
            'verificationUrl' => route('orders.track', $order->public_token),
            'siteInfo' => $siteInfo,
        ]);
    }

    /**
     * Download or view the printable tax invoice for a tracked order.
     */
    public function downloadInvoice(Request $request, string $identifier)
    {
        try {
            $order = Order::with(['items', 'customer'])->where('public_token', $identifier)->first();
        } catch (QueryException $e) {
            Log::critical('Invoice lookup failed - run pending migrations.', ['error' => $e->getMessage()]);
            abort(404);
        }

        if (! $order) {
            abort(404);
        }

        $siteInfo = [
            'brand_name' => 'BLUE ZONE™ Bioceuticals Inc.',
            'tax_number' => '31004829100003',
            'commercial_record' => 'CR-1010842910',
            'clinical_license' => 'MOH-CERT-2026-BZ884',
            'phone' => '+966 11 482 9100',
            'email' => 'care@bluezone.com',
            'website' => 'www.bluezone.com',
        ];

        return view('admin.invoices.print', [
            'order' => $order,
            'publicToken' => $order->public_token,
            'siteInfo' => $siteInfo,
        ]);
    }
}
