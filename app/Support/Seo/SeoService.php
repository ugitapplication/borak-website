<?php

namespace App\Support\Seo;

use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Media\MediaUrlResolver;
use App\Support\Settings\SettingsService;

/**
 * Single home for public SEO: meta titles/descriptions, canonical URLs,
 * Open Graph images and every JSON-LD type the site emits.
 *
 * Previously each public controller built its own `structured_data` arrays
 * (PublicProjectController had breadcrumb + residence helpers,
 * InvestorController had its own breadcrumbs helper, GovernanceController
 * repeated CollectionPage + breadcrumbs per action). All of that now goes
 * through here, so a schema change is one edit and every page type stays
 * consistent.
 *
 * Rules this service enforces:
 * - No invented content. Descriptions come from the CMS field, the record
 *   excerpt, or the site tagline — never from a hard-coded sentence about
 *   the company. A page with no description anywhere honestly falls back
 *   to the site tagline; the remaining gaps are listed in
 *   `docs/CONTENT_PACK.md` for the editor to fill, not invented here.
 * - The FAQPage schema is emitted only by the `faq` block view, and by
 *   the contact page through `contact()` — that page has no faq block,
 *   so FAQ schema is never emitted twice for the same page.
 * - An `Event` (AGM) schema is only emitted when a meeting has a verified
 *   date. InvestorDocument has no meeting-date field (only year /
 *   period label / published_at, and published_at is the publication
 *   date, not the meeting date), so no controller emits Event today.
 *   See `docs/CONTENT_PACK.md` — the AGM date is a content gap.
 * - There is no Article model until Phase 5, so no Article schema exists
 *   yet either.
 */
final class SeoService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly MediaUrlResolver $mediaUrls,
    ) {}

    // ------------------------------------------------------------------
    // Page / project / collection entry points
    // ------------------------------------------------------------------

    public function forPage(Page $page): SeoData
    {
        $ogImage = $this->pageOgImage($page);

        return new SeoData(
            title: $page->seoTitle(),
            description: $page->seoDescription() ?? $this->settings->seoDescription(),
            canonical: $page->canonicalUrl(),
            ogType: $page->isHomepage() ? 'website' : 'article',
            ogImage: $ogImage['url'] ?? null,
            ogImageAlt: $ogImage['alt'] ?? null,
            structuredData: $this->withOrganization([
                $this->breadcrumbs([
                    ['name' => $page->seoTitle(), 'item' => $page->canonicalUrl()],
                ]),
            ]),
        );
    }

    /**
     * Homepage fallback view (no published CMS home page). The title and
     * description come from site settings, which the admin controls.
     */
    public function forHomepageFallback(): SeoData
    {
        return new SeoData(
            title: $this->settings->seoTitle(),
            description: $this->settings->seoDescription(),
            canonical: url('/'),
            ogType: 'website',
            structuredData: $this->withOrganization([
                $this->breadcrumbs([]),
            ]),
        );
    }

    public function forProject(Project $project, ?Media $cover = null): SeoData
    {
        $ogImage = $cover instanceof Media
            ? $this->mediaUrls->absoluteUrl($cover)
            : null;

        return new SeoData(
            title: $project->seoTitle().' — '.$this->settings->companyName(),
            description: $project->seoDescription() ?? $this->settings->seoDescription(),
            canonical: $project->canonicalUrl(),
            ogType: 'article',
            ogImage: $ogImage,
            ogImageAlt: $cover?->displayAlt() ?? $project->name,
            structuredData: $this->withOrganization([
                $this->projectBreadcrumbs($project),
                $this->residence($project, $ogImage),
            ]),
        );
    }

    /**
     * @param  iterable<int, Project>|null  $projects  The projects on the rendered page, listed as an ItemList for search engines.
     */
    public function forProjectList(?ProjectCategory $category = null, ?iterable $projects = null): SeoData
    {
        $schemas = [
            $this->collectionPage(
                $category?->name ?? 'Projects',
                filled($category?->description) ? (string) $category->description : $this->settings->tagline(),
                $category instanceof ProjectCategory
                    ? route('projects.index', ['category' => $category->slug])
                    : route('projects.index'),
            ),
            $this->breadcrumbs($category instanceof ProjectCategory
                ? [['name' => 'Projects', 'item' => route('projects.index')], ['name' => $category->name, 'item' => route('projects.index', ['category' => $category->slug])]]
                : [['name' => 'Projects', 'item' => route('projects.index')]]),
        ];

        if ($projects !== null) {
            $items = [];
            $position = 1;

            foreach ($projects as $project) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => $project->name,
                    'url' => $project->publicUrl(),
                ];
            }

            if ($items !== []) {
                $schemas[] = [
                    '@context' => 'https://schema.org',
                    '@type' => 'ItemList',
                    'itemListElement' => $items,
                ];
            }
        }

        return new SeoData(
            title: ($category?->name ?? 'Projects').' — '.$this->settings->companyName(),
            description: filled($category?->description)
                ? (string) $category->description
                : $this->settings->tagline(),
            canonical: $category instanceof ProjectCategory
                ? route('projects.index', ['category' => $category->slug])
                : route('projects.index'),
            ogType: 'website',
            structuredData: $this->withOrganization($schemas),
        );
    }

    /**
     * Generic hub / listing / contact-style page. The caller supplies the
     * title and description from CMS content or from a plain, non-factual
     * label — never an invented company fact.
     *
     * @param  array<int, array{name: string, item: string}>  $trail  Crumbs after Home.
     */
    public function simple(
        string $title,
        ?string $description,
        string $canonical,
        string $ogType = 'website',
        array $trail = [],
        ?string $robots = null,
    ): SeoData {
        return new SeoData(
            title: $title,
            description: $description ?? $this->settings->seoDescription(),
            canonical: $canonical,
            ogType: $ogType,
            robots: $robots,
            structuredData: $this->withOrganization([
                $this->collectionPage($title, $description, $canonical),
                $this->breadcrumbs($trail),
            ]),
        );
    }

    /**
     * The contact page: a ContactPage plus the business itself as a
     * RealEstateAgent — address, geo, phone, email and social profiles,
     * all read from the site settings, so the structured data can never
     * drift from the details the page and footer show. The FAQ schema
     * joins when the page renders its questions.
     *
     * @param  array<int, array{question: string, answer: string}>  $faqs
     */
    public function contact(array $faqs = []): SeoData
    {
        $title = 'Contact — '.$this->settings->companyName();
        $description = $this->contactDescription();

        $schemas = [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'ContactPage',
                'name' => $title,
                'url' => route('contact'),
                'description' => $description,
            ], static fn (mixed $value): bool => filled($value)),
            $this->realEstateAgent(),
            $this->breadcrumbs([['name' => 'Contact', 'item' => route('contact')]]),
        ];

        if ($faqs !== []) {
            $schemas[] = $this->faqPage($faqs);
        }

        return new SeoData(
            title: $title,
            description: $description,
            canonical: route('contact'),
            ogType: 'website',
            structuredData: $this->withOrganization($schemas),
        );
    }

    /**
     * The meta description for the contact page, assembled only from
     * verified settings: how to reach the company, never a claim about
     * it. Falls back to the site's SEO description when no channel is
     * filled in yet.
     */
    private function contactDescription(): ?string
    {
        $contact = $this->settings->contact();

        $channels = array_filter([
            $contact['phone'] !== null ? 'call '.$contact['phone'] : null,
            $contact['email'] !== null ? 'email '.$contact['email'] : null,
            $contact['address'] !== null ? 'visit '.$contact['address'] : null,
        ]);

        if ($channels === []) {
            return $this->settings->seoDescription();
        }

        return 'Contact '.$this->settings->companyName().' — '.implode(', ', $channels).'.';
    }

    /**
     * The business as a local real-estate agent, from the same settings
     * the contact page renders. The geo coordinates come from the
     * primary office; without them the agent is still named, reachable
     * and addressed — no coordinate is ever guessed.
     *
     * @return array<string, mixed>
     */
    private function realEstateAgent(): array
    {
        $office = $this->settings->primaryOffice();
        $contact = $this->settings->contact();

        $agent = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateAgent',
            'name' => $this->settings->companyName(),
            'url' => url('/'),
            'logo' => $this->settings->logoUrl(),
            'telephone' => $contact['phone'],
            'email' => $contact['email'],
        ], static fn (mixed $value): bool => filled($value));

        $street = $office['address'] ?? $contact['address'];

        if (filled($street)) {
            $agent['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => $street,
            ];
        }

        if ($office !== null && ($office['latitude'] ?? null) !== null && ($office['longitude'] ?? null) !== null) {
            $agent['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => $office['latitude'],
                'longitude' => $office['longitude'],
            ];
        }

        if (filled($contact['phone']) || filled($contact['email'])) {
            $agent['contactPoint'] = array_filter([
                '@type' => 'ContactPoint',
                'contactType' => 'sales',
                'telephone' => $contact['phone'],
                'email' => $contact['email'],
            ], static fn (mixed $value): bool => filled($value));
        }

        $sameAs = array_column($this->settings->socialLinks(), 'url');

        if ($sameAs !== []) {
            $agent['sameAs'] = $sameAs;
        }

        return $agent;
    }

    /**
     * Single-entity page (committee detail, compliance) — a WebPage with
     * breadcrumbs instead of a CollectionPage.
     *
     * @param  array<int, array{name: string, item: string}>  $trail  Crumbs after Home.
     */
    public function webPage(
        string $title,
        ?string $description,
        string $canonical,
        array $trail = [],
        string $ogType = 'website',
    ): SeoData {
        $webPage = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $title,
            'url' => $canonical,
            'description' => $description,
        ], static fn (mixed $value): bool => filled($value));

        return new SeoData(
            title: $title,
            description: $description ?? $this->settings->seoDescription(),
            canonical: $canonical,
            ogType: $ogType,
            structuredData: $this->withOrganization([
                $webPage,
                $this->breadcrumbs($trail),
            ]),
        );
    }

    /**
     * Search results are never indexed: they are a query, not content.
     */
    public function forSearch(string $query): SeoData
    {
        return $this->simple(
            'Search'.($query !== '' ? ' — '.$query : '').' — '.$this->settings->companyName(),
            $this->settings->seoDescription(),
            route('search.index', $query !== '' ? ['q' => $query] : []),
            'website',
            [['name' => 'Search', 'item' => route('search.index')]],
            'noindex, follow',
        );
    }

    // ------------------------------------------------------------------
    // JSON-LD builders
    // ------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function organization(): array
    {
        $organization = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $this->settings->companyName(),
            'url' => url('/'),
            'description' => $this->settings->companyDescription() ?? $this->settings->tagline(),
            'logo' => $this->settings->logoUrl(),
            'telephone' => $this->settings->primaryPhone(),
            'email' => $this->settings->primaryEmail(),
        ], static fn (mixed $value): bool => filled($value));

        $sameAs = array_column($this->settings->socialLinks(), 'url');

        if ($sameAs !== []) {
            $organization['sameAs'] = $sameAs;
        }

        return $organization;
    }

    /**
     * @param  array<int, array{name: string, item: string}>  $trail  Crumbs after Home.
     * @return array<string, mixed>
     */
    public function breadcrumbs(array $trail): array
    {
        $items = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => url('/'),
            ],
        ];

        foreach ($trail as $index => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 2,
                'name' => $crumb['name'],
                'item' => $crumb['item'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function collectionPage(string $name, ?string $description, string $url): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
            'url' => $url,
            'description' => $description,
        ], static fn (mixed $value): bool => filled($value));
    }

    /**
     * Only properties backed by actual project data are emitted.
     *
     * @return array<string, mixed>
     */
    public function residence(Project $project, ?string $image): array
    {
        $address = array_filter([
            'streetAddress' => $project->address,
            'addressLocality' => $project->city,
            'addressRegion' => $project->area,
            'postalCode' => $project->postal_code,
        ], static fn (?string $value): bool => filled($value));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Residence',
            'name' => $project->name,
            'url' => $project->publicUrl(),
            'description' => $project->seoDescription(),
            'image' => $image,
            'address' => $address === [] ? null : ['@type' => 'PostalAddress'] + $address,
        ], static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * FAQPage builder for reuse. The `faq` block view emits its own
     * FAQPage schema at render time; callers must not add a second one
     * for the same page.
     *
     * @param  array<int, array{question: string, answer: string}>  $items
     * @return array<string, mixed>
     */
    public function faqPage(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($items)
                ->map(fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => (string) ($item['question'] ?? ''),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        // Answers may be rich text (Contact FAQs are
                        // edited in a RichEditor); schema text is plain.
                        'text' => trim(strip_tags((string) ($item['answer'] ?? ''))),
                    ],
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Event builder for a verified meeting (e.g. an AGM). Callers must only
     * pass a real, verified meeting date — never `published_at` (that is
     * the document's publication date) and never a guessed date. No
     * controller calls this yet: no AGM item carries a verified date.
     *
     * @return array<string, mixed>
     */
    public function event(string $name, string $startDate, string $url, ?string $description = null): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $name,
            'startDate' => $startDate,
            'url' => $url,
            'description' => $description,
            'eventStatus' => 'https://schema.org/EventScheduled',
        ], static fn (mixed $value): bool => filled($value));
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * @param  array<int, array<string, mixed>>  $schemas
     * @return array<int, array<string, mixed>>
     */
    public function withOrganization(array $schemas): array
    {
        return [$this->organization(), ...$schemas];
    }

    /**
     * @return array<string, mixed>
     */
    private function projectBreadcrumbs(Project $project): array
    {
        $trail = [['name' => 'Projects', 'item' => route('projects.index')]];

        if ($project->category instanceof ProjectCategory) {
            $trail[] = [
                'name' => $project->category->name,
                'item' => route('projects.index', ['category' => $project->category->slug]),
            ];
        }

        $trail[] = ['name' => $project->name, 'item' => $project->publicUrl()];

        return $this->breadcrumbs($trail);
    }

    /**
     * OG image for a CMS page: the explicit `og_image_id` first, then the
     * first hero block's background image (the P0.17 deferred item).
     * Only live, public images are used.
     *
     * @return array{url: string, alt: ?string}|null
     */
    private function pageOgImage(Page $page): ?array
    {
        $explicit = $page->ogImage;

        if ($explicit instanceof Media && $explicit->isPublic() && $explicit->isImage()) {
            return [
                'url' => $this->mediaUrls->absoluteUrl($explicit, 'medium'),
                'alt' => $explicit->displayAlt(),
            ];
        }

        $hero = $page->blocks()
            ->where('block_type', 'hero')
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->first();

        $mediaId = $hero !== null ? (int) ($hero->config['background_media_id'] ?? 0) : 0;

        if ($mediaId <= 0) {
            return null;
        }

        $background = Media::query()
            ->whereKey($mediaId)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();

        if (! $background instanceof Media) {
            return null;
        }

        return [
            'url' => $this->mediaUrls->absoluteUrl($background, 'medium'),
            'alt' => $background->displayAlt(),
        ];
    }
}
