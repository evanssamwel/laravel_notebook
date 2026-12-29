@extends('layouts.app')

@section('content')
    <section class="account-page">
        <header class="account-header">
            <div>
                <p class="diary-eyebrow">ACCOUNT &amp; PRIVACY</p>
                <h1>{{ $user->name }}</h1>
                <p class="diary-intro">Manage your profile, password, and offline backups in one quiet place.</p>
            </div>
            <div class="account-header-actions">
                <a href="{{ route('notebook.index') }}" class="diary-secondary-button">← Back to journals</a>
                <a href="{{ route('account.export-zip') }}" class="diary-primary-button">
                    <i class="ti-zip"></i> Download full ZIP archive
                </a>
            </div>
        </header>

        <div class="account-stats-grid">
            <div class="account-stat-card">
                <span class="insight-stat-label">Journals</span>
                <strong class="insight-stat-value">{{ $stats['journals'] }}</strong>
                <span class="insight-stat-sub">{{ $stats['locked_journals'] }} passcode-locked</span>
            </div>
            <div class="account-stat-card">
                <span class="insight-stat-label">Entries</span>
                <strong class="insight-stat-value">{{ $stats['entries'] }}</strong>
                <span class="insight-stat-sub">{{ number_format($stats['words']) }} words written</span>
            </div>
            <div class="account-stat-card">
                <span class="insight-stat-label">Pinned Photos</span>
                <strong class="insight-stat-value">{{ $stats['photos'] }}</strong>
                <span class="insight-stat-sub">Polaroid memories</span>
            </div>
            <div class="account-stat-card">
                <span class="insight-stat-label">Voice Memos</span>
                <strong class="insight-stat-value">{{ $stats['voice_memos'] }}</strong>
                <span class="insight-stat-sub">Encrypted &amp; private</span>
            </div>
        </div>

        <div class="account-forms-grid">
            <div class="account-card">
                <p class="diary-eyebrow">PROFILE</p>
                <h2>Personal details</h2>

                @if (session('profile_status'))
                    <p class="account-success" role="status">{{ session('profile_status') }}</p>
                @endif

                <form method="POST" action="{{ route('account.profile.update') }}" class="diary-form">
                    @csrf
                    @method('PATCH')

                    <div class="diary-field">
                        <label for="name">Display name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            maxlength="255"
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
                            value="{{ old('email', $user->email) }}"
                            required
                            maxlength="255"
                            class="@error('email') is-invalid @enderror"
                        >
                        @error('email')
                            <p class="diary-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="diary-primary-button">Save profile</button>
                </form>
            </div>

            <div class="account-card">
                <p class="diary-eyebrow">SECURITY</p>
                <h2>Change password</h2>

                @if (session('password_status'))
                    <p class="account-success" role="status">{{ session('password_status') }}</p>
                @endif

                <form method="POST" action="{{ route('account.password.update') }}" class="diary-form">
                    @csrf
                    @method('PATCH')

                    <div class="diary-field">
                        <label for="current_password">Current password</label>
                        <input
                            id="current_password"
                            type="password"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            class="@error('current_password') is-invalid @enderror"
                        >
                        @error('current_password')
                            <p class="diary-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="diary-field">
                        <label for="password">New password</label>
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
                        <label for="password_confirmation">Confirm new password</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                        >
                    </div>

                    <button type="submit" class="diary-primary-button">Update password</button>
                </form>
            </div>
        </div>
    </section>
@endsection
