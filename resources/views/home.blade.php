@extends('layouts.app')

@section('content')
    <div class="diary-dashboard">
        <header class="diary-heading">
            <div>
                <p class="diary-eyebrow">YOUR PRIVATE JOURNAL</p>
                <h1>A little space for your life</h1>
                <p class="diary-intro">Keep the moments, thoughts, and small details you want to remember.</p>
            </div>
            <div class="diary-today">
                <span>Today</span>
                <time>{{ now()->format('l, F j, Y') }}</time>
            </div>
        </header>

        <div class="diary-workspace">
            <div id="notebook-app"></div>
        </div>
    </div>
@endsection
