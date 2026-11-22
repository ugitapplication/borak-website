<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Person;
use App\Support\Seo\SeoService;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __invoke(SeoService $seo): View
    {
        $profile = CompanyProfile::query()
            ->published()
            ->with('ogImage')
            ->firstOrFail();

        $leadership = Person::query()
            ->published()
            ->ordered()
            ->with('photo')
            ->limit(6)
            ->get();

        $organization = $seo->organization();
        unset($organization['@context']);
        $organization['foundingDate'] = $profile->founded_on?->toDateString();
        $organization['address'] = $profile->registered_address ?: $profile->head_office;
        $organization = array_filter($organization, static fn (mixed $value): bool => filled($value));

        $seoData = [
            'title' => $profile->seoTitle(),
            'description' => $profile->seoDescription(),
            'canonical' => $profile->canonicalUrl(),
            'og_type' => 'website',
            'og_image' => $profile->ogImageUrl(),
            'og_image_alt' => $profile->ogImage?->displayAlt(),
            'structured_data' => $seo->withOrganization([
                array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'AboutPage',
                    'name' => $profile->seoTitle(),
                    'url' => $profile->canonicalUrl(),
                    'description' => $profile->seoDescription(),
                    'mainEntity' => $organization,
                ], static fn (mixed $value): bool => filled($value)),
                $seo->breadcrumbs([
                    ['name' => 'Company', 'item' => url('/company')],
                ]),
            ]),
        ];

        return view('company.index', [
            'profile' => $profile,
            'leadership' => $leadership,
            'seo' => $seoData,
        ]);
    }
}
