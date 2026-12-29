@extends('layouts.app')

@section('content')
    <section class="diary-auth-page">
        <div class="diary-auth-card">
            <p class="diary-eyebrow">WELCOME BACK</p>
            <h1>Sign in to your journals</h1>
            <p class="diary-auth-subtitle">Pick up right where you left off.</p>

            <form method="POST" action="{{ route('login') }}" class="diary-form">
                @csrf

                <div class="diary-field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        autofocus
                        class="@error('email') is-invalid @enderror"
                    >
                    @error('email')
                        <p class="diary-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="diary-field">
                    <label for="password">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="@error('password') is-invalid @enderror"
                    >
                    @error('password')
                        <p class="diary-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <label class="diary-checkbox">
                    <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span>Keep me signed in</span>
                </label>

                <button type="submit" class="diary-primary-button diary-full-width">Sign in</button>
            </form>

            <p class="diary-auth-footer">
                New here? <a href="{{ route('register') }}">Create an account</a>
            </p>
        </div>
    </section>
@endsection
