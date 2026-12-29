@extends('layouts.app')

@section('content')
    <section class="diary-landing">
        <div class="diary-landing-card">
            <div class="welcome-mark"><i class="ti-book"></i></div>
            <p class="diary-eyebrow">PRIVATE · ENCRYPTED · CALM</p>
            <h1>{{ config('app.name', 'Notebook') }}</h1>
            <p class="diary-landing-copy">
                A quiet, lined-paper diary for everyday reflections. Write freely with custom paper tones,
                mood &amp; tag tracking, instant search, encrypted storage, and one-click backups.
            </p>
            <div class="diary-landing-actions">
                @auth
                    <a href="{{ route('notebook.index') }}" class="diary-primary-button">Open your journals</a>
                @else
                    <a href="{{ route('register') }}" class="diary-primary-button">Start writing</a>
                    <a href="{{ route('login') }}" class="diary-secondary-button">Sign in</a>
                @endauth
            </div>
        </div>
    </section>
@endsection
