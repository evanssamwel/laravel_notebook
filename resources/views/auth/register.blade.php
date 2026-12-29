@extends('layouts.app')

@section('content')
    <section class="diary-auth-page">
        <div class="diary-auth-card">
            <p class="diary-eyebrow">BEGIN YOUR JOURNAL</p>
            <h1>Create your private space</h1>
            <p class="diary-auth-subtitle">Your entries stay private and encrypted on your server.</p>

            <form method="POST" action="{{ route('register') }}" class="diary-form">
                @csrf

                <div class="diary-field">
                    <label for="name">Name</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autocomplete="name"
                        autofocus
                        class="@error('name') is-invalid @enderror"
                    >
                    @error('name')
                        <p class="diary-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="diary-field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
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
                        autocomplete="new-password"
                        class="@error('password') is-invalid @enderror"
                    >
                    @error('password')
                        <p class="diary-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="diary-field">
                    <label for="password-confirm">Confirm password</label>
                    <input
                        id="password-confirm"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="diary-primary-button diary-full-width">Create account</button>
            </form>

            <p class="diary-auth-footer">
                Already have an account? <a href="{{ route('login') }}">Sign in</a>
            </p>
        </div>
    </section>
@endsection
