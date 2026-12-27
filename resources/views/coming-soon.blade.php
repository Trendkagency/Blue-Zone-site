@php
    $isAr = app()->getLocale() === 'ar';
    $headlineWords = preg_split('/\s+/u', $headline, -1, PREG_SPLIT_NO_EMPTY);
    $headlineLength = mb_strlen($headline);
    $longestWord = max(array_map('mb_strlen', $headlineWords) ?: [0]);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}" data-light="{{ $opening['light'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.brand_name') }} | {{ $headline }}</title>
    <meta name="description" content="{{ $message }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $headline }}">
    <meta property="og:description" content="{{ $message }}">
    <meta property="og:image" content="{{ asset('assets/images/okinawa.jpg') }}">
    <meta property="og:url" content="{{ route('customer.home') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" as="image" href="{{ $opening['image'] }}" fetchpriority="high">
    @vite(['resources/css/coming-soon.css', 'resources/js/coming-soon.js'])
    @include('partials.fonts')
</head>
<body>
    <div class="sky" aria-hidden="true">
        <span class="sky-day"></span>
        <span class="sky-dawn"></span>
        <span class="sky-dusk"></span>
        <span class="sky-night"></span>
    </div>

    <div class="page">
        <header class="top">
            <span class="logo">
                <img class="logo-on-light" src="{{ asset('assets/logo/logo-light.webp') }}" width="466" height="201" alt="{{ __('app.brand_name') }}">
                <img class="logo-on-dark" src="{{ asset('assets/logo/logo-dark.webp') }}" width="466" height="201" alt="" aria-hidden="true">
            </span>
            <a class="language" href="{{ route('locale.switch', $isAr ? 'en' : 'ar') }}" lang="{{ $isAr ? 'en' : 'ar' }}">{{ $isAr ? 'English' : 'العربية' }}</a>
        </header>

        <main class="scene">
            <div class="words">
                <h1 @class(['is-long' => $headlineLength > 34, 'is-short' => $headlineLength <= 14 && $longestWord <= 7])>
                    @foreach ($headlineWords as $word)
                        <span class="word"><span style="--order: {{ $loop->index }}">{{ $word }}</span></span>
                    @endforeach
                </h1>
                <p class="message">{{ $message }}</p>
                @if ($launchAt)
                    <p class="opening" data-opening="{{ $launchAt->utc()->toIso8601ZuluString() }}" data-template="{{ __('coming_soon.opens_in') }}" data-passed="{{ __('coming_soon.opens_very_soon') }}">
                        {{ $launchAt->isPast() ? __('coming_soon.opens_very_soon') : __('coming_soon.opens_on', ['date' => $launchAt->locale(app()->getLocale())->isoFormat('D MMMM YYYY')]) }}
                    </p>
                @endif
            </div>

            <figure class="window">
                {{-- The three panes are traced from the leaf in the Blue Zone logo. --}}
                <svg viewBox="20 30 750 736" aria-hidden="true" focusable="false">
                    <defs>
                        <path id="pane-left" d="M48 715C20 560 35 350 110 220 175 110 270 50 370 45V385Z" />
                        <path id="pane-top" d="M432 45H755V372H432Z" />
                        <path id="pane-bottom" d="M415 432H752C750 490 735 530 708 575 640 690 500 756 98 742Z" />
                        <radialGradient id="glow">
                            <stop offset="35%" stop-color="#ffd87a" stop-opacity="0.75" />
                            <stop offset="100%" stop-color="#ffd87a" stop-opacity="0" />
                        </radialGradient>
                        <clipPath id="clip-left"><use href="#pane-left" /></clipPath>
                        <clipPath id="clip-top"><use href="#pane-top" /></clipPath>
                        <clipPath id="clip-bottom"><use href="#pane-bottom" /></clipPath>
                        <clipPath id="leaf">
                            <use href="#pane-left" />
                            <use href="#pane-top" />
                            <use href="#pane-bottom" />
                        </clipPath>
                    </defs>
                    {{-- One turn a day: the sun is on the left at 6 am, on top at noon, and the moon is opposite. --}}
                    <g class="wheel" style="--hour: {{ round($opening['hour'], 3) }}">
                        <circle class="sun-glow" cx="-5" cy="420" r="150" fill="url(#glow)" />
                        <circle class="sun" cx="-5" cy="420" r="64" />
                        <circle class="moon" cx="795" cy="420" r="46" />
                    </g>
                    <g clip-path="url(#leaf)">
                        <g class="view"><g class="photos">
                            <image data-photo href="{{ $opening['image'] }}" x="-110" y="20" width="1010" height="756" preserveAspectRatio="xMidYMid slice" />
                        </g></g>
                        <rect class="nightfall" x="0" y="0" width="800" height="800" />
                    </g>
                    <g clip-path="url(#clip-left)"><path class="shutter shutter-left" pathLength="1" fill-rule="evenodd" d="M48 715C20 560 35 350 110 220 175 110 270 50 370 45V385ZM122 272V520L172 472V225ZM240 155 245 397 293 350V133Z" /></g>
                    <g clip-path="url(#clip-top)"><path class="shutter shutter-top" pathLength="1" d="M432 45H502V298H755V372H432ZM555 45H620V170H755V248H555ZM680 45H755V122H680Z" /></g>
                    <g clip-path="url(#clip-bottom)"><path class="shutter shutter-bottom" pathLength="1" d="M415 432H752L745 497 395 668C500 668 620 620 708 565 640 690 500 756 98 742L600 500 450 497 240 605Z" /></g>
                </svg>
                <figcaption>
                    <span data-now data-template="{{ __('coming_soon.now_in') }}">{{ __('coming_soon.now_in', ['time' => $opening['time'], 'place' => $opening['place']]) }}</span>
                    <button type="button" class="tour" data-tour data-pause="{{ __('coming_soon.tour_pause') }}" data-play="{{ __('coming_soon.tour_play') }}" hidden></button>
                </figcaption>
            </figure>
        </main>

        <div class="places" role="group" aria-label="{{ __('coming_soon.choose_place') }}">
            @foreach ($places as $place)
                <button type="button" data-place="{{ $place['key'] }}" data-timezone="{{ $place['timezone'] }}" data-image="{{ $place['image'] }}" data-name="{{ $place['place'] }}" aria-pressed="{{ $place['key'] === $opening['key'] ? 'true' : 'false' }}">
                    <span class="place-name">{{ $place['name'] }}</span>
                    <span class="place-time" data-time>{{ $place['time'] }}</span>
                </button>
            @endforeach
        </div>

        <footer class="contact">
            @if ($contact['email'])
                <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
            @endif
            @if ($contact['phone'])
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phone']) }}" dir="ltr">{{ $contact['phone'] }}</a>
            @endif
            @if ($contact['whatsapp'])
                <a href="https://wa.me/{{ $contact['whatsapp'] }}" rel="noopener">{{ __('coming_soon.whatsapp') }}</a>
            @endif
            @foreach ($socialLinks as $key => $social)
                @if (! ($key === 'whatsapp' && $contact['whatsapp']) && preg_match('#^https?://#i', $social['url']))
                    <a href="{{ $social['url'] }}" rel="noopener">{{ $social['name'] }}</a>
                @endif
            @endforeach
        </footer>
    </div>
</body>
</html>
