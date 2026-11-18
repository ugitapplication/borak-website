@extends('layouts.site')

@section('content')
    @php
        $settings = app(\App\Support\Settings\SettingsService::class);
    @endphp

    <div class="container">
        <article class="page">
            <header class="page__header">
                <h1>{{ $settings->companyName() }}</h1>

                @if (filled($settings->tagline()))
                    <p class="page__excerpt">{{ $settings->tagline() }}</p>
                @endif
            </header>

            <div class="page__content">
                <p>Homepage content will appear here once it is published.</p>
            </div>
        </article>
    </div>

    @include('projects.partials.featured', ['featuredProjects' => $featuredProjects ?? collect()])
@endsection
