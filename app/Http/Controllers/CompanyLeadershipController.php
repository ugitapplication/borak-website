<?php

namespace App\Http\Controllers;

use App\Enums\LeadershipType;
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
            ->with('photo')
            ->get();

        $grouped = $people
            ->groupBy(fn (Person $person): string => $person->leadership_type instanceof LeadershipType
                ? $person->leadership_type->value
                : LeadershipType::Board->value);

        $orderedGroups = collect(LeadershipType::cases())
            ->map(fn (LeadershipType $type): array => [
                'type' => $type,
                'people' => $grouped->get($type->value, collect()),
            ])
            ->filter(fn (array $group): bool => $group['people']->isNotEmpty())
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
