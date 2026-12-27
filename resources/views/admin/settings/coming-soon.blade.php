<x-layouts.admin
    :pageTitle="__('coming_soon.admin.page_title')"
    :pageSubtitle="__('coming_soon.admin.page_subtitle')"
    :breadcrumbs="[__('admin.menu.settings') => route('admin.settings.index'), __('coming_soon.admin.menu') => route('admin.settings.coming-soon.edit')]"
>
    <x-slot name="actions">
        <a href="{{ route('admin.settings.coming-soon.preview') }}" target="_blank" rel="noopener" class="btn btn-outline">
            <i class="fa-solid fa-eye mr-1.5 ml-1.5"></i> {{ __('coming_soon.admin.preview') }}
        </a>
        <button type="submit" form="comingSoonForm" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk mr-1.5 ml-1.5"></i> {{ __('coming_soon.admin.save') }}
        </button>
    </x-slot>

    <form method="POST" action="{{ route('admin.settings.coming-soon.update') }}" id="comingSoonForm" style="display: grid; gap: 1.5rem;">
        @csrf
        @method('PUT')

        <div class="card" style="padding: 2rem;">
            <p style="display: flex; align-items: center; gap: 0.6rem; margin: 0 0 1rem; font-size: 1.125rem; font-weight: 800; color: var(--color-text-primary);">
                <i class="fa-solid {{ $enabled ? 'fa-hourglass-half' : 'fa-store' }}" style="color: var(--color-success);" aria-hidden="true"></i>
                {{ $enabled ? __('coming_soon.admin.status_on') : __('coming_soon.admin.status_off') }}
            </p>
            <x-forms.toggle
                name="enabled"
                :label="__('coming_soon.admin.enabled')"
                :description="__('coming_soon.admin.enabled_help')"
                :checked="$errors->any() ? old('enabled') : $enabled"
            />
        </div>

        <div class="card" style="padding: 2rem;">
            <h3 style="font-size: 1.125rem; font-weight: 800; margin: 0 0 0.25rem;">{{ __('coming_soon.admin.text_section') }}</h3>
            <p style="font-size: 0.875rem; color: var(--color-text-muted); margin: 0 0 1.25rem;">{{ __('coming_soon.admin.text_help') }}</p>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 22rem), 1fr)); gap: 1.25rem;">
                <x-forms.input name="title_en" dir="ltr" maxlength="80" :label="__('coming_soon.admin.title_en')" :value="old('title_en', $titleEn)" :placeholder="__('coming_soon.title', [], 'en')" :error="$errors->first('title_en')" />
                <x-forms.input name="title_ar" dir="rtl" maxlength="80" :label="__('coming_soon.admin.title_ar')" :value="old('title_ar', $titleAr)" :placeholder="__('coming_soon.title', [], 'ar')" :error="$errors->first('title_ar')" />
                <x-forms.textarea name="message_en" dir="ltr" maxlength="300" :label="__('coming_soon.admin.message_en')" :value="$messageEn" :placeholder="__('coming_soon.message', [], 'en')" :error="$errors->first('message_en')" />
                <x-forms.textarea name="message_ar" dir="rtl" maxlength="300" :label="__('coming_soon.admin.message_ar')" :value="$messageAr" :placeholder="__('coming_soon.message', [], 'ar')" :error="$errors->first('message_ar')" />
            </div>
        </div>

        <div class="card" style="padding: 2rem;">
            <h3 style="font-size: 1.125rem; font-weight: 800; margin: 0 0 1.25rem;">{{ __('coming_soon.admin.date_section') }}</h3>
            <div style="max-width: 32rem;">
                <x-forms.input
                    name="launch_at"
                    type="datetime-local"
                    :label="__('coming_soon.admin.launch_at')"
                    :value="old('launch_at', $launchAt?->format('Y-m-d\TH:i'))"
                    :hint="$launchAt?->isPast() ? __('coming_soon.admin.launch_passed') : __('coming_soon.admin.launch_help', ['timezone' => $timezone])"
                    :error="$errors->first('launch_at')"
                />
            </div>
        </div>
    </form>
</x-layouts.admin>
