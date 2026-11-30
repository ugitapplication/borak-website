<?php

namespace App\Http\Controllers;

use App\Models\Committee;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Models\Project;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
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
            ->with(['photo', 'group'])
            ->get();

        $boardGroup = LeadershipGroup::board();

        // The board first: people in the flagged board group, plus people
        // with no group at all when no board group exists — they read as
        // board (see Person::effectiveGroup), so they never vanish.
        $board = $people
            ->filter(fn (Person $person): bool => $this->isBoardPerson($person, $boardGroup))
            ->values();

        // Executives second: every other group in sort order, empty groups
        // skipped. Board and management are never mixed in one list.
        $executiveGroups = LeadershipGroup::query()
            ->ordered()
            ->where('is_board', false)
            ->get()
            ->map(function (LeadershipGroup $group) use ($people): array {
                return [
                    'group' => $group,
                    'people' => $people
                        ->filter(fn (Person $person): bool => $person->leadership_group_id === $group->getKey())
                        ->values(),
                ];
            })
            ->filter(fn (array $group): bool => $group['people']->isNotEmpty())
            ->values();

        $committees = Committee::query()
            ->published()
            ->ordered()
            ->with(['chair', 'type'])
            ->get();

        $collection = $seo->collectionPage(
            'Board of Directors',
            'Board and executive leadership of BORAK.',
            url('/company/leadership'),
        );
        $collection['mainEntity'] = $this->itemList($people);

        $seoData = [
            'title' => 'Board of Directors',
            'description' => 'Board and executive leadership of BORAK.',
            'canonical' => url('/company/leadership'),
            'og_type' => 'website',
            'structured_data' => $seo->withOrganization([
                $collection,
                $seo->breadcrumbs([
                    ['name' => 'Company', 'item' => url('/company')],
                    ['name' => 'Board of Directors', 'item' => url('/company/leadership')],
                ]),
            ]),
        ];

        $heroImage = $this->heroImage();

        return view('company.leadership', [
            'board' => $board,
            'boardGroup' => $boardGroup,
            'executiveGroups' => $executiveGroups,
            'committees' => $committees,
            'chairTypes' => $this->chairTypes($committees),
            'boardCounts' => $this->boardCounts($board),
            'heroImage' => $heroImage,
            // The header overlays the hero whenever a published project
            // cover can carry it; the compact gradient hero keeps the
            // solid header.
            'heroOverlay' => $heroImage !== null,
            'seo' => $seoData,
        ]);
    }

    /**
     * The hero photograph: the cover of the first featured published
     * project (or the first published one with a cover). Mirrors
     * PublicProjectController::heroImage — null when no published
     * project carries a public cover, and the page falls back to the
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

    public function show(string $slug, SeoService $seo, SettingsService $settings): View
    {
        $person = Person::query()
            ->published()
            ->where('slug', $slug)
            ->with(['photo', 'group', 'messageDocument'])
            ->firstOrFail();

        $committees = $this->personCommittees($person);

        $title = $person->name.' — '.$person->position_title;
        // Biographies are RichEditor HTML now — strip tags first so raw
        // markup never leaks into the meta description.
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
                    ['name' => 'Board of Directors', 'item' => url('/company/leadership')],
                    ['name' => $person->name, 'item' => $person->publicUrl()],
                ]),
            ]),
        ];

        return view('company.leadership-show', [
            'person' => $person,
            'committees' => $committees,
            'chairTypes' => $this->chairTypes($committees->map(fn (array $row): Committee => $row['committee'])),
            'seo' => $seoData,
        ]);
    }

    private function isBoardPerson(Person $person, ?LeadershipGroup $boardGroup): bool
    {
        if ($person->leadership_group_id === null) {
            return true;
        }

        return $boardGroup !== null && $person->leadership_group_id === $boardGroup->getKey();
    }

    /**
     * Board composition, counted from the published board only. A
     * category with no one in it is left out — the strip never claims
     * an independent or nominated director the data does not support.
     *
     * @param  Collection<int, Person>  $board
     * @return array{total: int, independent: int, nominated: int}
     */
    private function boardCounts(Collection $board): array
    {
        return [
            'total' => $board->count(),
            'independent' => $board->filter(
                fn (Person $person): bool => str_contains(mb_strtolower($person->position_title), 'independent'),
            )->count(),
            'nominated' => $board->filter(
                fn (Person $person): bool => str_contains(mb_strtolower($person->position_title), 'nominated'),
            )->count(),
        ];
    }

    /**
     * Person id → committee type name for every published committee
     * chair, so the card grid can render governance tags without a
     * query per person. Draft committees never confer a tag.
     *
     * @param  Collection<int, Committee>  $committees
     * @return array<int, string>
     */
    private function chairTypes(Collection $committees): array
    {
        $map = [];

        foreach ($committees as $committee) {
            if ($committee->chair_person_id === null) {
                continue;
            }

            $map[(int) $committee->chair_person_id] ??= $committee->typeLabel();
        }

        return $map;
    }

    /**
     * The committees a person belongs to: pivot memberships plus
     * committees they chair (the chair is a separate foreign key, not a
     * pivot row). A chair who is also a pivot member appears once, as
     * Chair. Ordered by the committee's display order.
     *
     * @return Collection<int, array{committee: Committee, role: string}>
     */
    private function personCommittees(Person $person): Collection
    {
        $byId = [];

        // The relation already orders by pivot display order; the final
        // sort below (display order, then id) keeps member and chaired
        // committees in one stable sequence. No ->ordered() here: its
        // unqualified display_order is ambiguous across the pivot join.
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
            $byId[$committee->getKey()] = [
                'committee' => $committee,
                'role' => 'Chairperson',
            ];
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
