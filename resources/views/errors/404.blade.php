@extends('layouts.site')

@section('content')
    <div class="site-container error-page">
        <p class="error-page__code">404</p>

        <h1 class="error-page__title">Page not found</h1>

        <p class="error-page__text">The page you are looking for does not exist or has been moved.</p>

        <div class="error-page__actions">
            <a href="{{ url('/') }}" class="projects-era__btn projects-era__btn--primary">
                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                <span class="projects-era__btn-label">
                    <span>Go to homepage</span>
                    <span aria-hidden="true">Go to homepage</span>
                </span>
            </a>
        </div>
    </div>
@endsection