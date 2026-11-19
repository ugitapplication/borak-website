<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Person;
use App\Support\Settings\SettingsService;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __invoke(): View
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

        $settings = app(SettingsService::class);

        $organization = array_filter([
            '@type' => 'Organization',
            'name' => $settings->companyName(),
            'url' => url('/'),
            'description' => $settings->companyDescription() ?? $settings->tagline(),
            'foundingDate' => $profile->founded_on?->toDateString(),
            'address' => $profile->registered_address ?: $profile->head_office,
        ], static fn (mixed $value): bool => filled($value));

        $seo = [
            'title' => $profile->seoTitle(),
            'description' => $profile->seoDescription(),
            'canonical' => $profile->canonicalUrl(),
            'og_type' => 'website',
            'og_image' => $profile->ogImageUrl(),
            'og_image_alt' => $profile->ogImage?->alt_text,
            'structured_data' => [
                array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'AboutPage',
                    'name' => $profile->seoTitle(),
                    'url' => $profile->canonicalUrl(),
                    'description' => $profile->seoDescription(),
                    'mainEntity' => $organization,
                ], static fn (mixed $value): bool => filled($value)),
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'Home',
                            'item' => url('/'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => 'Company',
                            'item' => url('/company'),
                        ],
                    ],
                ],
            ],
        ];

        return view('company.index', [
            'profile' => $profile,
            'leadership' => $leadership,
            'seo' => $seo,
        ]);
    }
}
