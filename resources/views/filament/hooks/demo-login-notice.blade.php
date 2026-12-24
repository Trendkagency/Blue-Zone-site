{{-- Demo branch: what the visitor is looking at, before the Filament sign-in form. --}}
@php($bzDemoDaysLeft = \App\Support\Demo\Demo::daysLeft())
<div class="tk-demo-banner tk-demo-banner--login" role="status">
    <i class="fa-solid fa-flask tk-demo-banner__icon" aria-hidden="true"></i>
    <span>
        {{ __('demo.banner_title') }}
        @if($bzDemoDaysLeft === null)
            · {{ __('demo.banner_no_real') }}
        @elseif($bzDemoDaysLeft === 0)
            · {{ __('demo.banner_tonight') }}
        @else
            · {{ trans_choice('demo.banner_days', $bzDemoDaysLeft, ['days' => $bzDemoDaysLeft]) }}
        @endif
        · <a href="{{ url('/login') }}" style="text-decoration: underline;">{{ __('demo.staff_sign_in') }}</a>
    </span>
</div>
