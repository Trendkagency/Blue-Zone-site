{{-- Demo login cards (skill trendk-demo): one click per demo account, no password. --}}
@php($demoCards = \App\Support\Demo\Demo::loginCards())

<div class="tk-demo-login"
     style="--demo-brand: {{ \App\Support\Demo\Demo::brandColor() }}; --demo-brand-dark: {{ \App\Support\Demo\Demo::brandColorDark() }};">
    <p class="tk-demo-login__lead">{{ __('demo.choose_account') }}</p>

    <div class="tk-demo-login__list">
        @foreach ($demoCards as $card)
            <form method="POST" action="{{ route('admin.demo-login') }}">
                @csrf
                <input type="hidden" name="email" value="{{ $card['email'] }}">
                <button type="submit" class="tk-demo-login__card">
                    <span class="tk-demo-login__avatar" aria-hidden="true">{{ mb_substr($card['role'], 0, 1) }}</span>
                    <span class="tk-demo-login__text">
                        <span class="tk-demo-login__name">{{ $card['name'] }}</span>
                        <span class="tk-demo-login__role">{{ $card['role'] }}</span>
                        @if ($card['description'])
                            <span class="tk-demo-login__description">{{ $card['description'] }}</span>
                        @endif
                    </span>
                    <span class="tk-demo-login__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right-to-bracket"></i></span>
                </button>
            </form>
        @endforeach
    </div>

    <p class="tk-demo-login__note">{{ __('demo.note') }}</p>

    <button type="button" class="tk-demo-login__staff" onclick="bzToggleStaffLogin(true)">
        {{ __('demo.staff_sign_in') }}
    </button>
</div>

<script>
    function bzToggleStaffLogin(show) {
        var form = document.getElementById('staffLoginForm');
        var cards = document.querySelector('.tk-demo-login');
        if (!form) return;
        var open = (typeof show === 'boolean') ? show : form.style.display === 'none';
        form.style.display = open ? '' : 'none';
        if (cards) cards.style.display = open ? 'none' : '';
    }
</script>
