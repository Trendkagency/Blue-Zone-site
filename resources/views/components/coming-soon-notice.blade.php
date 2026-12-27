@php($comingSoon = \App\Services\ComingSoonService::getInstance())

@if ($comingSoon->isEnabled() && $comingSoon->canSeeStorefront(auth('web')->user()))
    <div role="status"
        style="position: fixed; bottom: 1rem; left: 50%; transform: translateX(-50%); z-index: 9990; display: flex; gap: 0.75rem; align-items: center; width: max-content; max-width: calc(100vw - 2rem); padding: 0.7rem 1.1rem; border-radius: 0.75rem; background: #031827; color: #F6F5EF; font-size: 0.875rem; box-shadow: 0 0 0 1px rgba(246, 245, 239, 0.25);">
        <span>{{ __('coming_soon.staff_notice') }}</span>
        <a href="{{ route('admin.settings.coming-soon.edit') }}" style="color: #B8D98A; font-weight: 700; text-decoration: underline;">{{ __('coming_soon.staff_notice_link') }}</a>
    </div>
@endif
