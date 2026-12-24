<?php

namespace App\Http\Controllers\Demo;

use App\Support\Demo\Demo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * One-click demo login (skill trendk-demo): the login cards post an email here.
 * Only configured demo accounts can be entered this way, and never with a password.
 */
class DemoLoginController
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(Demo::enabled(), 404);

        $user = Demo::user((string) $request->input('email'));

        abort_unless($user !== null, 403);

        $guard = Demo::guard();

        // switching accounts: drop the previous session first
        Auth::guard($guard)->logout();
        $request->session()->invalidate();

        Auth::guard($guard)->login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }
}
