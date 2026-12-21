<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Payment\PaymentService;
use App\Services\Payment\StripeGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class OrderPaymentController extends Controller
{
    /**
     * Display the payment screen for an order.
     *
     * A returning Checkout Session is confirmed against Stripe itself. A
     * `session_id` in the query string is a hint, never proof of payment.
     */
    public function show(string $orderNumber, Request $request): View|RedirectResponse
    {
        $order = Order::with(['items', 'customer'])->where('order_number', $orderNumber)->first();

        if (! $order) {
            abort(404, app()->getLocale() === 'ar' ? 'الطلب غير موجود' : 'Order not found');
        }

        if ($request->filled('session_id') && strtolower((string) $order->payment_status) !== 'paid') {
            $this->confirmStripeCheckoutSession($order, (string) $request->input('session_id'));
            $order->refresh();
        }

        return view('customer.orders.pay', [
            'order' => $order,
            'isPaid' => strtolower((string) $order->payment_status) === 'paid',
            'stripeKey' => Setting::get('payment_stripe_public_key', config('payment.gateways.stripe.public_key', '')),
        ]);
    }

    /**
     * Send the customer to the gateway's own hosted checkout page.
     *
     * Card details are never collected by this application: the order becomes
     * Paid only through the signed webhook that follows a real gateway payment.
     */
    public function process(string $orderNumber, Request $request): RedirectResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        if (strtolower((string) $order->payment_status) === 'paid') {
            return redirect()->route('customer.order-pay', $orderNumber)
                ->with('status', app()->getLocale() === 'ar' ? 'الطلب مدفوع بالفعل.' : 'Order has already been paid.');
        }

        $gateway = PaymentService::gateway('stripe');

        if (! $gateway instanceof StripeGateway || ! $gateway->isEnabled()) {
            return redirect()->route('customer.order-pay', $orderNumber)
                ->with('error', app()->getLocale() === 'ar'
                    ? 'الدفع الإلكتروني غير متاح حالياً. تواصل معنا لإتمام الطلب.'
                    : 'Online payment is not available right now. Please contact us to complete the order.');
        }

        $session = $gateway->createCheckoutSession($order);

        if (empty($session['success']) || empty($session['url'])) {
            Log::warning('Order payment could not start a gateway session', [
                'order_number' => $order->order_number,
                'error' => $session['error'] ?? 'unknown',
            ]);

            return redirect()->route('customer.order-pay', $orderNumber)
                ->with('error', app()->getLocale() === 'ar'
                    ? 'تعذّر بدء عملية الدفع. جرّب مرة أخرى أو تواصل معنا.'
                    : 'Could not start the payment. Please try again or contact us.');
        }

        return redirect()->away($session['url']);
    }

    /**
     * Ask Stripe whether a Checkout Session was really paid, and for which order.
     */
    protected function confirmStripeCheckoutSession(Order $order, string $sessionId): bool
    {
        $gateway = PaymentService::gateway('stripe');

        if (! $gateway instanceof StripeGateway) {
            return false;
        }

        $session = $gateway->retrieveCheckoutSession($sessionId);

        if (! $session || ($session['payment_status'] ?? null) !== 'paid') {
            return false;
        }

        $reference = $session['client_reference_id'] ?? ($session['metadata']['order_number'] ?? null);

        if ($reference !== $order->order_number) {
            Log::warning('Stripe session does not belong to this order', [
                'order_number' => $order->order_number,
            ]);

            return false;
        }

        $order->update([
            'payment_status' => 'Paid',
            'payment_method' => 'card',
            'payment_gateway' => 'stripe',
            'payment_transaction_id' => $session['id'] ?? $sessionId,
            'status' => strtolower((string) $order->status) === 'pending' ? 'Processing' : $order->status,
            'payment_payload' => array_merge($order->payment_payload ?? [], [
                'checkout_session' => $session,
                'verified_at' => now()->toIso8601String(),
            ]),
        ]);

        return true;
    }
}
