@extends('layouts.site')

@section('content')
    {{-- A photographic hero like the other governance pages: a published
         project's cover under the dark gradient (deep navy when no cover
         exists), breadcrumbs, and the statement's opening as the intro. --}}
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
                    ['label' => 'Code of Conduct'],
                ]" />

                <p class="kicker kicker--on-dark mt-7">Governance</p>
                <h1 class="mt-3 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">Code of Conduct</h1>
                @if (($content ?? null) !== null && filled($content->statement))
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ Str::limit(strip_tags($content->statement), 180) }}</p>
                @else
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">The ethical standards and business conduct expected of the board, management and employees of BORAK.</p>
                @endif
            </div>
        </div>
    </section>

    @if (($content ?? null) === null || ! $content->hasPublicContent())
        <section class="section">
            <div class="site-container">
                <x-ui.empty-state
                    title="The Code of Conduct is not published yet"
                    text="The Code of Conduct will be published here once approved."
                />
            </div>
        </section>
    @else
        @if (filled($content->statementHtml()))
            <section class="section">
                <div class="site-container">
                    <div class="company-section__header" data-reveal>
                        <div>
                            <p class="kicker">Code of Conduct</p>
                            <h2 class="company-section__title">Our commitment</h2>
                        </div>
                    </div>

                    <div class="coc-intro mt-5 max-w-3xl leading-relaxed text-ink-soft" data-reveal>
                        {!! $content->statementHtml() !!}
                    </div>
                </div>
            </section>
        @endif

        @if (! empty($content->topicsList()))
            <section class="section section--subtle">
                <div class="site-container">
                    <div class="company-section__header" data-reveal>
                        <div>
                            <p class="kicker">Guidelines</p>
                            <h2 class="company-section__title">Major Issues or Guidelines Contained in the Code of Conduct</h2>
                        </div>
                    </div>

                    <ol class="mt-2">
                        @foreach ($content->topicsList() as $topic)
                            <li class="flex gap-5 border-t border-line py-6 first:border-t-0 first:pt-0 md:gap-8" style="--reveal-delay: {{ $loop->index * 60 }}ms" data-reveal>
                                <span class="font-serif text-3xl leading-none text-brand-600 md:text-4xl">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <h3 class="font-serif text-xl leading-snug md:text-2xl">{{ $topic['title'] }}</h3>
                                    @if (filled($topic['summary']))
                                        <p class="mt-2 max-w-2xl leading-relaxed text-ink-soft">{{ $topic['summary'] }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        @if ($content->document !== null)
            <section class="section">
                <div class="site-container">
                    <div class="company-section__header" data-reveal>
                        <div>
                            <p class="kicker">Document</p>
                            <h2 class="company-section__title">Read the full code</h2>
                        </div>
                        <p class="company-section__intro">The board-approved Code of Conduct, as a document to download.</p>
                    </div>

                    <div data-reveal>
                        @include('investors.partials.document-list', ['documents' => collect([$content->document])])
                    </div>
                </div>
            </section>
        @endif
    @endif

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('governance.index') }}">Back to Governance</a>
        </div>
    </section>
@endsection
