<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateComingSoonRequest;
use App\Services\ComingSoonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ComingSoonController extends Controller
{
    public function edit(): View
    {
        $comingSoon = ComingSoonService::getInstance();

        return view('admin.settings.coming-soon', [
            'enabled' => $comingSoon->isEnabled(),
            'titleEn' => $comingSoon->savedText('title', 'en'),
            'titleAr' => $comingSoon->savedText('title', 'ar'),
            'messageEn' => $comingSoon->savedText('message', 'en'),
            'messageAr' => $comingSoon->savedText('message', 'ar'),
            'launchAt' => $comingSoon->launchAt(),
            'timezone' => $comingSoon->siteTimezone(),
        ]);
    }

    public function update(UpdateComingSoonRequest $request): RedirectResponse
    {
        ComingSoonService::getInstance()->save([
            'enabled' => $request->boolean('enabled'),
            'title_en' => $request->validated('title_en'),
            'title_ar' => $request->validated('title_ar'),
            'message_en' => $request->validated('message_en'),
            'message_ar' => $request->validated('message_ar'),
            'launch_at' => $request->validated('launch_at'),
        ]);

        return redirect()
            ->route('admin.settings.coming-soon.edit')
            ->with('success', __($request->boolean('enabled') ? 'coming_soon.admin.saved_on' : 'coming_soon.admin.saved_off'));
    }

    /**
     * Show the public page to staff even while the switch is off.
     */
    public function preview(): View
    {
        return view('coming-soon', ComingSoonService::getInstance()->pageData());
    }
}
