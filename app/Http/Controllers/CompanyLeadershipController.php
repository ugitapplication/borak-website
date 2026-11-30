<?php

namespace App\Http\Controllers;

use App\Models\LeadershipGroup;
use App\Models\Person;
use App\Support\Seo\SeoService;
use Illuminate\Support\Collection;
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

        $orderedGroups = LeadershipGroup::query()
            ->ordered()
            ->get()
            ->map(function (LeadershipGroup $group) use ($people): array {
                return [
                    'group' => $group,
                    'people' => $people
                        ->filter(fn (Person $person): bool => $person->effectiveGroup()?->getKey() === $group->getKey())
                        ->values(),
                ];
            })
            ->filter(fn (array $group): bool => $group['people']->isNotEmpty())
            ->values();

        // People with no group and no board group to fall back to still
        // belong somewhere visible, under a plain heading.
        $ungrouped = $people
            ->filter(fn (Person $person): bool => $person->effectiveGroup() === null)
            ->values();

        if ($ungrouped->isNotEmpty()) {
            $orderedGroups->push([
                'group' => null,
                'people' => $ungrouped,
            ]);
        }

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

        return view('company.leadership', [
            'groups' => $orderedGroups,
            'seo' => $seoData,
        ]);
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
                    ], static fn (mixed $value): bool => filled($value)),
                ])
                ->all(),
        ];
    }
}
