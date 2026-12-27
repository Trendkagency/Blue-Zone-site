<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            \App\Http\Middleware\SetLocaleMiddleware::class,
            \App\Http\Middleware\SecurityAndPerformanceHeaders::class,
        ]);

        // Only gateway webhooks are exempt: they are signed by the provider.
        // Everything else, including the MR endpoints, must carry a CSRF token.
        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin/filament*')) {
                return route('filament.admin.auth.login');
            }

            // Medical reps are staff: the customer login rejects them.
            if ($request->is('admin/*', 'admin', 'mr/*', 'mr')) {
                return route('admin.login');
            }

            return route('customer.auth.login');
        });

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'permission' => \App\Http\Middleware\EnsureUserHasPermission::class,
            'auth.customer' => \App\Http\Middleware\AuthenticateCustomer::class,
            'coming.soon' => \App\Http\Middleware\ShowComingSoon::class,
            'mr.manager' => \App\Http\Middleware\EnsureCanManageMr::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\DomainException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => ['error' => [$e->getMessage()]],
                ], 422);
            }

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        });
    })->create();