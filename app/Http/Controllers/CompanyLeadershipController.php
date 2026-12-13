<?php

namespace App\Http\Controllers;

use App\Models\Committee;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Models\Project;
use App\Models\Redirect;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CompanyLeadershipController extends Controller
{
    public function __invoke(SeoService $seo): View
    {
        $people = Person::query()
            ->published()
            ->ordered()
            ->with(['photo', 'groups'])
            ->get();

        $boardGroup = LeadershipGroup::board();

        $board = $boardGroup !== null
            ? $this->membersOf($people, $boardGroup)
            : collect();

        $executiveGroups = LeadershipGroup::query()
            ->ordered()
            ->where('is_board', false)
            ->get()
            ->map(function (LeadershipGroup $group) use ($people): array {
                return [
                    'group' => $group,
                    'members' => $this->membersOf($people, $group),
                ];
            })
            ->filter(fn (array $group): bool => $group['members']->isNotEmpty())
            ->values();

        $collection = $seo->collectionPage(
            'Leadership',
            'Board and executive leadership of BORAK.',
            url('/company/leadership'),
        );
        $collection['mainEntity'] = $this->itemList($people);

        $seoData = [
            'title' => 'Leadership',
            'description' => 'Board and executive leadership of BORAK.',
            'canonical' => url('/company/leadership'),
            'og_type' => 'website',
            'structured_data' => $seo->withOrganization([
                $collection,
                $seo->breadcrumbs([
                    ['name' => 'Company', 'item' => url('/company')],
                    ['name' => 'Leadership', 'item' => url('/company/leadership')],
                ]),
            ]),
        ];

        $heroImage = $this->heroImage();

        return view('company.leadership', [
            'board' => $board,
            'boardGroup' => $boardGroup,
            'executiveGroups' => $executiveGroups,
            'heroImage' => $heroImage,
            // The header overlays the hero only when a project cover can carry it.
            'heroOverlay' => $heroImage !== null,
            'seo' => $seoData,
        ]);
    }

    /**
     * @param  Collection<int, Person>  $people
     * @return Collection<int, array{person: Person, designation: string}>
     */
    private function membersOf(Collection $people, LeadershipGroup $group): Collection
    {
        return $people
            ->filter(fn (Person $person): bool => $person->groups->contains('id', $group->getKey()))
            ->map(function (Person $person) use ($group): array {
                $membership = $person->groups->firstWhere('id', $group->getKey());

                return [
                    'person' => $person,
                    'designation' => $person->designationForGroup($membership),
                    'order' => (int) ($membership->pivot->display_order ?? 0),
                ];
            })
            ->sortBy(fn (array $row): string => sprintf(
                '%05d-%05d-%010d',
                $row['order'],
                $row['person']->display_order,
                $row['person']->getKey(),
            ))
            ->values();
    }

    /**
     * Mirrors PublicProjectController::heroImage. Null when no published
     * project carries a public cover; the page then falls back to the
     * compact gradient hero.
     */
    private function heroImage(): ?Media
    {
        $project = Project::query()
            ->published()
            ->with('coverReference.media')
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->limit(12)
            ->get()
            ->first(fn (Project $candidate): bool => $candidate->coverReference?->media instanceof Media
                && $candidate->coverReference->media->isPublic()
                && $candidate->coverReference->media->isImage());

        return $project?->coverReference?->media;
    }

    public function show(string $slug, Request $request, SeoService $seo, SettingsService $settings): View|RedirectResponse
    {
        $person = Person::query()
            ->published()
            ->where('slug', $slug)
            ->with(['photo', 'groups', 'messageDocument'])
            ->first();

        // A retired address redirects instead of 404ing. The Redirect row
        // is only honoured here: the global middleware defers to this
        // route (it matches every slug). The person lookup runs first, so
        // a stale row can never hijack an address a published person holds.
        if ($person === null) {
            return $this->redirectForRetiredSlug($slug, $request);
        }

        $memberships = $person->groups;
        $committees = $this->personCommittees($person);

        $previous = null;
        $next = null;

        if (($primaryGroup = $person->primaryGroup()) !== null) {
            $peers = Person::query()
                ->published()
                ->ofType($primaryGroup)
                ->ordered()
                ->get();
            $position = $peers->search(fn (Person $peer): bool => $peer->is($person));

            if ($position !== false) {
                $previous = $peers->get($position - 1);
                $next = $peers->get($position + 1);
            }
        }

        $title = $person->name.' — '.$person->position_title;
        $description = filled($person->bio)
            ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $person->bio)) ?? ''), 160)
            : 'Board and executive leadership of BORAK.';

        $personSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $person->name,
            'jobTitle' => $person->position_title,
            'image' => $person->photoUrl('medium', absolute: true),
            'url' => $person->publicUrl(),
            'memberOf' => [
                '@type' => 'Organization',
                'name' => $settings->companyName(),
                'url' => url('/'),
            ],
        ], static fn (mixed $value): bool => filled($value));

        $seoData = [
            'title' => $title,
            'description' => $description,
            'canonical' => $person->publicUrl(),
            'og_type' => 'profile',
            'og_image' => $person->photoUrl('medium', absolute: true),
            'og_image_alt' => $person->photoAltText(),
            'structured_data' => $seo->withOrganization([
                $personSchema,
                $seo->breadcrumbs([
                    ['name' => 'Company', 'item' => url('/company')],
                    ['name' => 'Leadership', 'item' => url('/company/leadership')],
                    ['name' => $person->name, 'item' => $person->publicUrl()],
                ]),
            ]),
        ];

        return view('company.leadership-show', [
            'person' => $person,
            'memberships' => $memberships,
            'committees' => $committees,
            'previous' => $previous,
            'next' => $next,
            'seo' => $seoData,
        ]);
    }

    /**
     * Mirrors the global HandleRedirects middleware for the one case it
     * cannot serve: this route matches every slug, so the middleware
     * defers to it.
     */
    private function redirectForRetiredSlug(string $slug, Request $request): RedirectResponse
    {
        try {
            $redirect = Redirect::query()
                ->active()
                ->where('source_path', '/company/leadership/'.$slug)
                ->first();
        } catch (QueryException) {
            // The redirects table may not exist in environments where
            // its migration has not been applied; fall through to 404.
            abort(404);
        }

        if (! $redirect instanceof Redirect) {
            abort(404);
        }

        $redirect->recordHit();

        if ($redirect->isGone()) {
            abort(410);
        }

        $target = $redirect->resolveTarget($request);

        if ($target === null) {
            abort(404);
        }

        return redirect()
            ->to($target, $redirect->status_code->value)
            ->header('Cache-Control', 'public, max-age=300');
    }

    /**
     * Pivot memberships plus committees they chair. The role always comes
     * from the pivot row the admin set; a chair without a pivot row shows
     * with no role rather than an invented one.
     *
     * @return Collection<int, array{committee: Committee, role: string|null}>
     */
    private function personCommittees(Person $person): Collection
    {
        $byId = [];

        // No ->ordered() here: its unqualified display_order is ambiguous
        // across the pivot join.
        $memberCommittees = $person->committees()
            ->published()
            ->with('type')
            ->get();

        foreach ($memberCommittees as $committee) {
            $byId[$committee->getKey()] = [
                'committee' => $committee,
                'role' => filled($committee->pivot->role) ? (string) $committee->pivot->role : 'Member',
            ];
        }

        $chairedCommittees = Committee::query()
            ->published()
            ->ordered()
            ->with('type')
            ->where('chair_person_id', $person->getKey())
            ->get();

        foreach ($chairedCommittees as $committee) {
            if (! isset($byId[$committee->getKey()])) {
                $byId[$committee->getKey()] = [
                    'committee' => $committee,
                    'role' => null,
                ];
            }
        }

        return collect(array_values($byId))
            ->sortBy(fn (array $row): string => sprintf(
                '%05d-%010d',
                $row['committee']->display_order,
                $row['committee']->getKey(),
            ))
            ->values();
    }

    /**
     * @param  Collection<int, Person>  $people
     * @return array<string, mixed>
     */
    private function itemList(Collection $people): array
    {
        return [
            '@type' => 'ItemList',
            'itemListElement' => $people
                ->values()
                ->map(fn (Person $person, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'item' => array_filter([
                        '@type' => 'Person',
                        'name' => $person->name,
                        'jobTitle' => $person->position_title,
                        'image' => $person->photoUrl('medium'),
                        'url' => $person->slug !== null
                            ? route('company.leadership.show', ['slug' => $person->slug])
                            : null,
                    ], static fn (mixed $value): bool => filled($value)),
                ])
                ->all(),
        ];
    }
}
