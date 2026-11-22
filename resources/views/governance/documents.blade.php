@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Governance', 'url' => route('governance.index')],
                ['label' => $title],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">Governance</p>
                <h1 class="company-hero__title">{{ $title }}</h1>
                <p class="company-hero__intro">{{ $intro }}</p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="site-container">
            @if ($documents->isEmpty())
                <x-ui.empty-state :title="$emptyTitle" :text="$emptyText" />
            @else
                @include('investors.partials.document-list', ['documents' => $documents])
            @endif
        </div>
    </section>

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('governance.index') }}">Back to Governance</a>
        </div>
    </section>
@endsection
