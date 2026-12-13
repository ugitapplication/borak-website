<?php

namespace App\Http\Controllers;

use App\Enums\EnquiryPurpose;
use App\Models\Media;
use App\Support\Pages\ContactFaqs;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Contact page: everything on it comes from the verified site settings
 * — channels, offices, hours — plus the enquiry form, whose submissions
 * are stored in the Enquiries inbox first and emailed to the sales
 * address second, never the other way round. The `purpose` query
 * parameter preselects what the visitor came to do.
 */
class ContactController extends Controller
{
    public function __invoke(Request $request, SettingsService $settings, SeoService $seo): View
    {
        $faqs = ContactFaqs::items($settings);

        // The hero carries the admin-picked Contact photo first, then the
        // brand's head-office photograph (the Borak Mehnur image the About
        // page opens with), then deep navy.
        $heroImage = $settings->contactHeroMedia() ?? Media::query()
            ->where('title', 'About — Borak Mehnur')
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();

        return view('pages.contact', [
            'settings' => $settings,
            'offices' => $settings->offices(),
            'heroImage' => $heroImage,
            // With the photograph in place the header overlays the hero;
            // without it the solid header stays.
            'heroOverlay' => $heroImage !== null,
            'faqs' => $faqs,
            'whatsappUrl' => $settings->whatsappUrl('Hello '.$settings->companyName().', I have an enquiry.'),
            'enquiryProject' => null,
            'selectedPurpose' => EnquiryPurpose::fromInput($request->query('purpose'), EnquiryPurpose::Enquire)?->value,
            'seo' => $seo->contact($faqs)->toArray(),
        ]);
    }
}
