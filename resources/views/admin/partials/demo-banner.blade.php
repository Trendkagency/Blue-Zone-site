{{-- Demo banner (skill trendk-demo): shown on every signed-in page while DEMO_MODE is on. --}}
@if(\App\Support\Demo\Demo::enabled() && auth()->check())
    @php($bzDemoDaysLeft = \App\Support\Demo\Demo::daysLeft())
    <div class="tk-demo-banner" role="status">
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
        </span>
    </div>
@endif
