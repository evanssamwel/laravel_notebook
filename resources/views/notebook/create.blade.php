@extends('layouts.app')

@section('content')
    <section class="diary-auth-page">
        <div class="diary-auth-card">
            <p class="diary-eyebrow">NEW JOURNAL</p>
            <h1>Start a new journal</h1>
            <p class="diary-auth-subtitle">Give it a name that feels right—you can rename or customize it anytime.</p>

            <form action="{{ route('notebook.store') }}" method="POST" class="diary-form">
                @csrf

                <div class="diary-field">
                    <label for="title">Journal name</label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        value="{{ old('title') }}"
                        required
                        autofocus
                        placeholder="For example, Daily diary or Travel journal"
                        class="@error('title') is-invalid @enderror"
                    >
                    @error('title')
                        <p class="diary-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="diary-form-actions">
                    <a href="{{ route('notebook.index') }}" class="diary-secondary-button">Back to journals</a>
                    <button type="submit" class="diary-primary-button">Create journal</button>
                </div>
            </form>
        </div>
    </section>
@endsection
