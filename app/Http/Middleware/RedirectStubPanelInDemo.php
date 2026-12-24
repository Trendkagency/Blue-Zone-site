<?php

namespace App\Http\Middleware;

use App\Support\Demo\Demo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Demo branch: the Filament panel is a stub with an empty dashboard, so while DEMO_MODE is on its
 * URLs send the visitor to the real admin instead. With the demo off this does nothing at all.
 */
class RedirectStubPanelInDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Demo::enabled()) {
            return redirect(Demo::home());
        }

        return $next($request);
    }
}
