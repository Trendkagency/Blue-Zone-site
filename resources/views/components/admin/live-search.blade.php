@props([
    'name' => 'search',
    'value' => null,
    'placeholder' => null,
    'target' => null,
    'icon' => true,
])

@php
    $isAr = app()->getLocale() === 'ar';
    $placeholder = $placeholder ?? ($isAr ? 'اكتب للبحث الفوري...' : 'Type to search...');
    $value = $value ?? request($name);
@endphp

{{-- Real-time search field. Behaviour lives in the admin layout script:
     typing debounces, re-requests the current GET form and swaps the element
     matched by data-live-target (default: [data-live-results]). --}}
<div {{ $attributes->merge(['class' => 'bz-live-search relative']) }}>
    @if($icon)
        <svg class="search-icon" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"
            aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
    @endif

    <input type="text" name="{{ $name }}" value="{{ $value }}" autocomplete="off" spellcheck="false"
        class="form-control search-input text-sm w-full" placeholder="{{ $placeholder }}" data-live-search
        @if($target) data-live-target="{{ $target }}" @endif
        aria-label="{{ $placeholder }}">

    <span class="bz-live-search-spinner" aria-hidden="true"></span>
</div>
