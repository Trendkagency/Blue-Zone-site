<?php

namespace App\Http\Middleware;

use App\Services\ComingSoonService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShowComingSoon
{
    /**
     * Storefront routes that stay open, so existing customers can pay and see their order.
     *
     * @var array<int, string>
     */
    private const OPEN_ROUTES = [
        'customer.order-pay',
        'customer.order-pay.process',
        'customer.checkout.confirmation',
        'customer.auth.logout',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $comingSoon = ComingSoonService::getInstance();

        if (
            ! $comingSoon->isEnabled()
            || $request->routeIs(...self::OPEN_ROUTES)
            || $comingSoon->canSeeStorefront($request->user('web'))
        ) {
            return $next($request);
        }

        $response = match (true) {
            $request->expectsJson() => response()->json(['message' => __('coming_soon.closed')], 503),
            ! $request->isMethodSafe() => abort(503, __('coming_soon.closed')),
            $request->routeIs('customer.home') => response()->view('coming-soon', $comingSoon->pageData()),
            default => redirect()->route('customer.home'),
        };

        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
