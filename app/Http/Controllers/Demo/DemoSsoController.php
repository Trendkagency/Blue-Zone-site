<?php

namespace App\Http\Controllers\Demo;

use App\Support\Demo\Demo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Demo SSO link (skill trendk-demo): GET /demo/sso?email=…&to=…&expires=…&signature=…
 * Signed and expiring, demo users only, same-site redirect only.
 */
class DemoSsoController
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(Demo::enabled(), 404);

        $user = Demo::user((string) $request->query('email'));

        abort_unless($user !== null, 403);

        $guard = Demo::guard();

        // switching accounts: drop the previous session first
        Auth::guard($guard)->logout();
        $request->session()->invalidate();

        Auth::guard($guard)->login($user, remember: true);
        $request->session()->regenerate();

        $to = Demo::safePath($request->query('to'));

        return redirect()->to($to ? url($to) : Demo::home());
    }
}
