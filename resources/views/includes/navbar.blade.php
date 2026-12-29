<nav class="diary-navbar">
    <div class="diary-navbar-inner">
        <a class="diary-brand" href="{{ auth()->check() ? route('notebook.index') : url('/') }}">
            <span class="diary-brand-icon"><i class="ti-book"></i></span>
            <span>{{ config('app.name', 'Notebook') }}</span>
        </a>

        <div class="diary-nav-actions">
            <button
                type="button"
                id="theme-toggle-btn"
                class="diary-theme-toggle"
                aria-label="Toggle evening desk theme"
                title="Switch between Day and Evening desk"
            >
                <span class="theme-icon-day" aria-hidden="true">🌙</span>
                <span class="theme-icon-evening" aria-hidden="true">☀️</span>
                <span class="theme-label-day">Evening</span>
                <span class="theme-label-evening">Daylight</span>
            </button>

            @guest
                <a class="diary-nav-link" href="{{ route('login') }}">Sign in</a>
                <a class="diary-nav-button" href="{{ route('register') }}">Create account</a>
            @else
                <a class="diary-nav-user diary-nav-user-link" href="{{ route('account.show') }}" title="Account & Privacy settings">
                    <i class="ti-user" aria-hidden="true"></i>
                    {{ Auth::user()->name }}
                </a>
                <form method="POST" action="{{ route('logout') }}" class="diary-logout-form">
                    @csrf
                    <button type="submit" class="diary-nav-link diary-logout-button">Sign out</button>
                </form>
            @endguest
        </div>
    </div>
</nav>
