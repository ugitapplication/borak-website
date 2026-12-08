@if ($featuredProjects->isNotEmpty())
    <section aria-labelledby="featured-projects-heading" class="border-t border-line bg-surface-subtle">
        <div class="container container--wide">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 id="featured-projects-heading" class="text-2xl font-semibold tracking-tight">Featured projects</h2>
                    <p class="mt-2 text-muted">{{ app(\App\Support\Settings\SettingsService::class)->tagline() }}</p>
                </div>

                <a
                    href="{{ route('projects.index') }}"
                    class="text-sm font-medium text-accent transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                    View all projects
                </a>
            </div>

            <div class="mt-8 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3 lg:gap-y-12">
                @foreach ($featuredProjects as $project)
                    @include('projects.partials.card', ['project' => $project])
                @endforeach
            </div>
        </div>
    </section>
@endif
