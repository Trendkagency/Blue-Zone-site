<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('app.brand_name') . ' — ' . __('app.brand_tagline') }}</title>
    <meta name="description" content="{{ $description ?? __('shop.catalog_subtitle') }}">

    @if(request()->routeIs('customer.home') || request()->is('/'))
    <!-- Preload Hero LCP Image (Mobile and Desktop Responsive) on Homepage Only -->
    <link rel="preload" as="image" href="{{ asset('assets/images/hero/hero-01.webp') }}" imagesrcset="{{ asset('assets/images/hero/hero-01-mobile.webp') }} 768w, {{ asset('assets/images/hero/hero-01.webp') }} 1920w" imagesizes="100vw" type="image/webp" fetchpriority="high">
    @endif

    <!-- Immediate Theme Initialization to Prevent Flash of Wrong Theme (Default: Light) -->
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

    <!-- FontAwesome 6 Local Asset -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">

    @if(request()->routeIs('customer.home') || request()->is('/'))
    <link rel="stylesheet" href="{{ asset('css/map-loader.css') }}?v={{ file_exists(public_path('css/map-loader.css')) ? filemtime(public_path('css/map-loader.css')) : time() }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/bz-select.css') }}?v={{ file_exists(public_path('css/bz-select.css')) ? filemtime(public_path('css/bz-select.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/bz-form-info.css') }}?v={{ file_exists(public_path('css/bz-form-info.css')) ? filemtime(public_path('css/bz-form-info.css')) : time() }}">

    <!-- Vite Dedicated Split CSS & JS (Admin vs Storefront — Zero Bloat) -->
    @if(request()->is('admin*'))
        @vite(['resources/css/admin.css', 'resources/js/app.js'])
    @else
        @vite(['resources/css/storefront.css', 'resources/js/app.js'])
    @endif

    <!-- Global Dynamic Typography Engine -->
    @include('partials.fonts')

    @if(request()->routeIs('customer.home') || request()->is('/'))
    <!-- Swiper CSS (Homepage Only) -->
    <link rel="stylesheet" href="{{ asset('vendor/swiper/swiper-bundle.min.css') }}">
    @endif
    <!-- Global Cloak for Reactive Components -->
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="bg-[#F6F5EF] text-[#031827] dark:bg-[#031827] dark:text-[#F6F5EF] antialiased selection:bg-[#0A4F78] selection:text-white {{ $bodyClass ?? '' }}">
    {{ $slot }}

    <!-- Global Dynamic Currency & Cart Stub Engine (Unified — Zero Duplication) -->
    @php $bzCurrencyJsConfig = \App\Services\CurrencyService::jsConfig(); @endphp
    <script>
        window.BLUEZONE_CURRENCY_CONFIG = @json($bzCurrencyJsConfig);
        window.BLUEZONE_CURRENCY = {
            config: window.BLUEZONE_CURRENCY_CONFIG,
            code: window.BLUEZONE_CURRENCY_CONFIG.code,
            symbol: window.BLUEZONE_CURRENCY_CONFIG.symbol,
            position: window.BLUEZONE_CURRENCY_CONFIG.position,
            decimals: window.BLUEZONE_CURRENCY_CONFIG.decimals || 2,
            format: function(amount) {
                var num = (amount === null || amount === undefined || isNaN(amount)) ? 0 : parseFloat(amount);
                var formatted = num.toLocaleString(undefined, {
                    minimumFractionDigits: this.decimals,
                    maximumFractionDigits: this.decimals
                });
                if (this.position === 'before') {
                    var separator = (this.symbol && this.symbol.length > 1 && !/^[\$\€\£\¥]$/.test(this.symbol)) ? ' ' : '';
                    return this.symbol + separator + formatted;
                }
                return formatted + ' ' + this.symbol;
            }
        };

        window.BLUEZONE_CART_ROUTES = {
            items: "{{ route('customer.cart.items') }}",
            add: "{{ route('customer.cart.add') }}",
            update: "{{ route('customer.cart.update') }}",
            remove: "{{ route('customer.cart.remove') }}",
            clear: "{{ route('customer.cart.clear') }}",
            products: "{{ route('customer.products') }}"
        };

        window.BLUEZONE_CART = window.BLUEZONE_CART || {
            _queue: [],
            add: function() { this._queue.push(['add', Array.from(arguments)]); },
            addItem: function() { this._queue.push(['addItem', Array.from(arguments)]); },
            open: function() { this._queue.push(['open', Array.from(arguments)]); },
            close: function() { this._queue.push(['close', Array.from(arguments)]); }
        };
    </script>

    <!-- Global Request Lazy Loading & Progress Engine -->
    <script src="{{ asset('js/request-loader.js') }}?v={{ file_exists(public_path('js/request-loader.js')) ? filemtime(public_path('js/request-loader.js')) : time() }}"></script>

    <!-- Toast & Theme Engines (Deferred) -->
    <script defer src="{{ asset('js/toast.js') }}"></script>
    <script defer src="{{ asset('js/theme.js') }}?v={{ file_exists(public_path('js/theme.js')) ? filemtime(public_path('js/theme.js')) : time() }}"></script>

    @if(!request()->is('admin*'))
    <!-- Storefront Core Modules (Deferred) -->
    <script defer src="{{ asset('js/cart.js') }}?v={{ file_exists(public_path('js/cart.js')) ? filemtime(public_path('js/cart.js')) : 1 }}"></script>
    <script defer src="{{ asset('js/wishlist.js') }}?v={{ file_exists(public_path('js/wishlist.js')) ? filemtime(public_path('js/wishlist.js')) : 1 }}"></script>
    <script defer src="{{ asset('js/search.js') }}"></script>
    <script defer src="{{ asset('js/app.js') }}"></script>

    @if(request()->routeIs('customer.home') || request()->is('/'))
    <!-- Storefront Homepage Sliders & Map Intro (Homepage Only) -->
    <script defer src="{{ asset('js/hero-slider.js') }}"></script>
    <script defer src="{{ asset('js/map.js') }}"></script>
    <script defer src="{{ asset('js/product-slider.js') }}"></script>
    <script defer src="{{ asset('vendor/swiper/swiper-bundle.min.js') }}"></script>
    @endif

    @if(request()->routeIs('customer.home') || request()->is('/') || request()->routeIs('customer.products*') || request()->routeIs('customer.shop*'))
    <script defer src="{{ asset('js/products.js') }}?v={{ file_exists(public_path('js/products.js')) ? filemtime(public_path('js/products.js')) : 1 }}"></script>
    @endif
    @endif

    <x-toast />

    <!-- Enterprise Searchable Select Component (BZ-Select) -->
    <script defer src="{{ asset('js/bz-select.js') }}?v={{ file_exists(public_path('js/bz-select.js')) ? filemtime(public_path('js/bz-select.js')) : time() }}"></script>

    <!-- Global Professional Form Info & Guidance Engine -->
    <script defer src="{{ asset('js/bz-form-info.js') }}?v={{ file_exists(public_path('js/bz-form-info.js')) ? filemtime(public_path('js/bz-form-info.js')) : time() }}"></script>

    @stack('scripts')
</body>
</html>
