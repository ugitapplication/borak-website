@extends('layouts.site')

@section('content')
    <div class="site-container error-page">
        <p class="error-page__code">410</p>

        <h1 class="error-page__title">Content retired</h1>

        <p class="error-page__text">This page has been permanently removed and is no longer available.</p>

        <div class="error-page__actions">
            <a href="{{ url('/') }}" class="btn btn--primary">Go to homepage</a>
        </div>
    </div>
@endsection