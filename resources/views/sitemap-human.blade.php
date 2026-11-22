@extends('layouts.site')

@section('content')
    <div class="container container--wide page--sitemap">
        <header class="page__header">
            <h1>Sitemap</h1>
            <p class="page__excerpt">Every public page of the BORAK website.</p>
        </header>

        <div class="grid gap-10 md:grid-cols-2">
            <section aria-labelledby="sitemap-main-heading">
                <h2 id="sitemap-main-heading" class="text-lg font-semibold">Main pages</h2>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a href="{{ url('/') }}" class="text-accent hover:underline">Home</a></li>
                    <li><a href="{{ route('projects.index') }}" class="text-accent hover:underline">Projects</a></li>
                    @foreach ($projects as $project)
                        <li><a href="{{ $project->publicUrl() }}" class="text-accent hover:underline">{{ $project->name }}</a></li>
                    @endforeach
                    @if ($companyProfile)
                        <li><a href="{{ route('company.index') }}" class="text-accent hover:underline">Company</a></li>
                    @endif
                    <li><a href="{{ route('company.leadership') }}" class="text-accent hover:underline">Leadership</a></li>
                    @foreach ($companySubpages as $subpage)
                        <li><a href="{{ $subpage->canonicalUrl() }}" class="text-accent hover:underline">{{ $subpage->title }}</a></li>
                    @endforeach
                    <li><a href="{{ route('contact') }}" class="text-accent hover:underline">Contact</a></li>
                    @foreach ($pages as $page)
                        <li><a href="{{ url('/'.$page->slug) }}" class="text-accent hover:underline">{{ $page->title }}</a></li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="sitemap-corporate-heading">
                <h2 id="sitemap-corporate-heading" class="text-lg font-semibold">Investors &amp; governance</h2>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a href="{{ route('investors.index') }}" class="text-accent hover:underline">Investor Relations</a></li>
                    <li><a href="{{ route('investors.financials') }}" class="text-accent hover:underline">Financial Results</a></li>
                    <li><a href="{{ route('investors.annual-reports') }}" class="text-accent hover:underline">Annual Reports</a></li>
                    <li><a href="{{ route('investors.agm') }}" class="text-accent hover:underline">Annual General Meetings</a></li>
                    <li><a href="{{ route('investors.dividends') }}" class="text-accent hover:underline">Dividends</a></li>
                    <li><a href="{{ route('investors.shareholding') }}" class="text-accent hover:underline">Shareholding</a></li>
                    <li><a href="{{ route('investors.ipo') }}" class="text-accent hover:underline">IPO</a></li>
                    <li><a href="{{ route('investors.disclosures') }}" class="text-accent hover:underline">Disclosures &amp; Notices</a></li>
                    <li><a href="{{ route('investors.contact') }}" class="text-accent hover:underline">Investor Relations Contact</a></li>
                    @foreach ($investorDocuments as $document)
                        <li><a href="{{ $document->downloadUrl() }}" class="text-accent hover:underline">{{ $document->title }}</a></li>
                    @endforeach
                    <li><a href="{{ route('governance.index') }}" class="text-accent hover:underline">Governance</a></li>
                    <li><a href="{{ route('governance.committees') }}" class="text-accent hover:underline">Board Committees</a></li>
                    @foreach ($committees as $committee)
                        <li><a href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}" class="text-accent hover:underline">{{ $committee->name }}</a></li>
                    @endforeach
                    <li><a href="{{ route('governance.policies') }}" class="text-accent hover:underline">Policies</a></li>
                    <li><a href="{{ route('governance.compliance') }}" class="text-accent hover:underline">Compliance</a></li>
                </ul>
            </section>
        </div>
    </div>
@endsection
