@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        Start a new journal

                        <a href="{{ url()->previous() }}" class="btn btn-outline-primary float-right btn-sm">
                            Go Back
                        </a>
                    </div>

                    <div class="card-body">
                        <form action="{{ route('notebook.store') }}" method="POST">
                            @csrf

                            <div class="form-group">
                                <label for="title">Journal name</label>
                                <input type="text" class="form-control @error('title') is-invalid @endif" name="title"
                                    id="title" required placeholder="For example, Daily diary or Travel journal">

                                @error('title')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <button class="btn btn-primary float-right" type="submit">Create journal</button>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
