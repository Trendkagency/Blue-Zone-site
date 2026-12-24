<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Demo\Demo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Demo brand settings (skill trendk-demo). The values are stored outside the database so a
 * reset cannot take them away; the seeder re-applies them on every reset.
 */
class DemoSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        abort_unless(Demo::enabled(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'name_ar' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:80'],
            'tagline_ar' => ['nullable', 'string', 'max:80'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_dark' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        Demo::storeBrand($data);

        return redirect()->route('admin.settings.index', ['tab' => 'demo'])
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم حفظ هوية الديمو، وهتفضل زي ما هي بعد كل تصفير للبيانات.'
                : 'Demo identity saved. It survives every data reset.');
    }
}
