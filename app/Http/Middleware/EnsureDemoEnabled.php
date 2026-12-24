<?php

namespace App\Http\Middleware;

use App\Support\Demo\Demo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The demo routes exist in the route table on the demo branch, but answer 404 whenever
 * DEMO_MODE is off, so the product never exposes them. Runs before `signed`, so a request
 * to a demo route with the demo off is a plain 404 rather than a signature error.
 */
class EnsureDemoEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Demo::enabled(), 404);

        return $next($request);
    }
}
