@extends('layouts.site')

@section('content')
    <div class="inv-page">
        {{-- ERA hero for every category: the featured project cover under
             a dark gradient when one exists, deep navy when it does not.
             Breadcrumbs, kicker, Gloock title, intro. --}}
        <section class="inv-hero">
            @if (($heroImage ?? null) !== null)
                <div class="absolute inset-0" aria-hidden="true">
                    <x-ui.image
                        :media="$heroImage"
                        :alt="''"
                        sizes="100vw"
                        :placeholder="false"
                        class="h-full w-full object-cover"
                    />
                    <div class="absolute inset-0 bg-gradient-to-r from-era-navy/95 via-era-navy/60 to-era-navy/20"></div>
                    <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-era-navy/80 to-transparent"></div>
                </div>
            @endif

            <div class="site-container relative">
                <div class="inv-hero__content max-w-3xl" data-reveal>
                    <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[
                        ['label' => 'Home', 'url' => url('/')],
                        ['label' => 'Investor Relations', 'url' => route('investors.index')],
                        ['label' => $title],
                    ]" />

                    <p class="kicker kicker--on-dark mt-7">Investor Relations</p>
                    <h1 class="inv-hero__title">{{ $title }}</h1>
                    <p class="inv-hero__intro">{{ $intro }}</p>
                </div>
            </div>
        </section>

        <section class="section inv-arch">
            <div class="site-container">
                @if (filled($notice))
                    <div class="inv-status" data-reveal>
                        <p class="inv-status__title">Status</p>
                        <p class="inv-status__text">{{ $notice }}</p>
                    </div>
                @endif

                <div class="mt-10">
                    @if ($documents->isEmpty())
                        @if ($hasActiveFilters ?? false)
                            <x-ui.empty-state :title="'No documents match your filters'" :text="'Try a different title or type, or clear the filters to see everything.'" />
                            <p class="mt-4 text-center"><a class="inv-back" href="{{ request()->url() }}">Clear search and filters</a></p>
                        @else
                            <x-ui.empty-state :title="$emptyTitle" :text="$emptyText" />
                        @endif
                    @elseif ($meetingTable ?? false)
                        @include('investors.partials.meeting-table', ['documents' => $documents])
                    @elseif ($documentLibrary ?? false)
                        @include('investors.partials.document-library', ['yearGroups' => $yearGroups, 'groupTitle' => $groupTitle ?? 'Fiscal year'])
                    @else
                        @include('investors.partials.document-list', ['documents' => $documents])
                    @endif
                </div>
            </div>
        </section>

        <section class="section section--tight">
            <div class="site-container">
                <a class="inv-back" href="{{ route('investors.index') }}">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 8H3" /><path d="m7 4-4 4 4 4" /></svg>
                    Back to Investor Relations
                </a>
            </div>
        </section>
    </div>
@endsection

