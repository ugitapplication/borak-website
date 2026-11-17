@extends('layouts.site')

@section('content')
    <div class="container">
        <article class="page">
            <header class="page__header">
                <h1>{{ config('site.name', config('app.name')) }}</h1>

                @if (filled(config('site.tagline')))
                    <p class="page__excerpt">{{ config('site.tagline') }}</p>
                @endif
            </header>

            <div class="page__content">
                <p>Homepage content will appear here once it is published.</p>
            </div>
        </article>
    </div>

    @include('projects.partials.featured', ['featuredProjects' => $featuredProjects ?? collect()])
@endsection
