@extends('layouts.app')

@section('content')
    <div class="diary-dashboard">
        <div class="diary-workspace">
            <div
                id="notebook-app"
                data-today-label="{{ now()->format('l, F j, Y') }}"
                data-today-iso="{{ now()->toDateString() }}"
            ></div>
        </div>
    </div>
@endsection
