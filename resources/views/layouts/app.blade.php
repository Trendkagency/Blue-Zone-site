<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('app.brand_name') . ' — ' . __('app.brand_tagline') }}</title>
    <meta name="description" content="{{ $description ?? __('shop.catalog_subtitle') }}">

    <!-- Dynamic Typography Engine -->
    @include('partials.fonts')

    <!-- Favicon -->
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    <!-- Vite CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Enterprise Searchable Select Component (BZ-Select) -->
    <link rel="stylesheet" href="{{ asset('css/bz-select.css') }}?v={{ file_exists(public_path('css/bz-select.css')) ? filemtime(public_path('css/bz-select.css')) : time() }}">

    <!-- Script to prevent flash of wrong theme (Default: Light) -->
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('bluezone_theme') || localStorage.getItem('bz_theme');
                if (savedTheme === 'dark') {
                    document.documentElement.classList.add('dark');
                    document.documentElement.style.colorScheme = 'dark';
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.style.colorScheme = 'light';
                }
            } catch(e) {}
        })();
    </script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="{{ $bodyClass ?? '' }}">
    {{ $slot }}

    <!-- Enterprise Searchable Select Component (BZ-Select) -->
    <script src="{{ asset('js/bz-select.js') }}?v={{ file_exists(public_path('js/bz-select.js')) ? filemtime(public_path('js/bz-select.js')) : time() }}"></script>

    <!-- Theme Engine (Zero-Lag View Transitions) -->
    <script defer src="{{ asset('js/theme.js') }}?v={{ file_exists(public_path('js/theme.js')) ? filemtime(public_path('js/theme.js')) : time() }}"></script>

    @stack('scripts')
</body>
</html>
