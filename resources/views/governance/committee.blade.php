@extends('layouts.site')

@section('content')
    <section class="relative overflow-hidden bg-surface-dark text-on-dark">
        @if (($heroImage ?? null) !== null)
            <div class="absolute inset-0" aria-hidden="true">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="max-w-3xl {{ ($heroImage ?? null) !== null ? 'pt-32 pb-14 md:pt-40 md:pb-20' : 'py-14 md:py-20' }}" data-reveal>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[
                    ['label' => 'Home', 'url' => url('/')],
                    ['label' => 'Governance', 'url' => route('governance.index')],
                    ['label' => 'Committees', 'url' => route('governance.committees')],
                    ['label' => $committee->name],
                ]" />

                @if ($committee->showsTypeLabel())
                    <p class="kicker kicker--on-dark mt-7">{{ $committee->typeLabel() }}</p>
                @endif
                <h1 class="mt-3 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">{{ $committee->name }}</h1>
                {{-- A stored "<p></p>" is not an introduction: the section only
                    renders when the charter carries visible text. --}}
                @if (trim(strip_tags((string) $committee->charter)) !== '')
                    <div class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{!! $committee->charterHtml() !!}</div>
                @endif
            </div>
        </div>
    </section>

    @if ($chair)
        <section class="section">
            <div class="site-container">
                <div class="company-section__header" data-reveal>
                    <div>
                        {{-- The admin-entered chair heading when set,
                             otherwise the generic "Chair of the committee"
                             label. --}}
                        <h2 class="company-section__title">{{ $committee->chairHeading() }}</h2>
                    </div>
                </div>

                <div class="leadership-grid" data-reveal>
                    @include('company.partials.person-card', ['person' => $chair, 'role' => $chairRole ?? $chair->position_title])
                </div>
            </div>
        </section>
    @endif

    <section class="section{{ $chair ? ' section--subtle' : '' }}">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Members</p>
                    {{-- The admin-entered members heading when set,
                         otherwise the committee name followed by "Members". --}}
                    <h2 class="company-section__title">{{ $committee->membersHeading() }}</h2>
                </div>
            </div>

            @if ($members->isEmpty())
                <x-ui.empty-state
                    :title="$committee->name.' members are not published yet'"
                    text="Verified members of this committee will appear here once their leadership records are published."
                />
            @else
                <div class="leadership-grid" data-reveal style="--reveal-delay: 120ms">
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
