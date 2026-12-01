@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Governance', 'url' => route('governance.index')],
                ['label' => 'Committees', 'url' => route('governance.committees')],
                ['label' => $committee->name],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">{{ $committee->typeLabel() }}</p>
                <h1 class="company-hero__title">{{ $committee->name }}</h1>
                @if (filled($committee->charter))
                    <p class="company-hero__intro">{{ $committee->charter }}</p>
                @endif
            </div>
        </div>
    </section>

    @if ($chair)
        <section class="section">
            <div class="site-container">
                <div class="company-section__header">
                    <div>
                        <h2 class="company-section__title">Chair of the committee</h2>
                    </div>
                </div>

                <div class="leadership-grid">
                    @include('company.partials.person-card', ['person' => $chair, 'role' => $chairRole ?? $chair->position_title])
                </div>
            </div>
        </section>
    @endif

    <section class="section{{ $chair ? ' section--subtle' : '' }}">
        <div class="site-container">
            <div class="company-section__header">
                <div>
                    <p class="kicker">Members</p>
                    {{-- The heading names this committee — "Audit Committee
                         Members", "Nomination & Remuneration Committee
                         Members" — instead of the generic "Committee
                         members" every committee shared. The name is the
                         admin-entered committee name, so no new field is
                         needed; renaming the committee renames the heading. --}}
                    <h2 class="company-section__title">{{ $committee->name }} Members</h2>
                </div>
            </div>

            @if ($members->isEmpty())
                <x-ui.empty-state
                    :title="$committee->name.' members are not published yet'"
                    text="Verified members of this committee will appear here once their leadership records are published."
                />
            @else
                <div class="leadership-grid">
                    @foreach ($members as $member)
                        @include('company.partials.person-card', ['person' => $member, 'role' => filled($member->pivot->role) ? $member->pivot->role : 'Member'])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('governance.committees') }}">All committees</a>
        </div>
    </section>
@endsection
