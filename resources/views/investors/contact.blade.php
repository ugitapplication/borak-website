@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Investor Relations', 'url' => route('investors.index')],
                ['label' => 'Contact'],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">Investor Relations</p>
                <h1 class="company-hero__title">Contact Investor Relations</h1>
                <p class="company-hero__intro">
                    How to reach BORAK investor relations.
                </p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="site-container">
            <x-ui.empty-state
                title="Investor relations contact details are not published yet"
                text="Verified contact details for investor relations will be published here once they are supplied by the Company Secretary."
            />
        </div>
    </section>

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('contact') }}">Contact the company</a>
        </div>
    </section>
@endsection
