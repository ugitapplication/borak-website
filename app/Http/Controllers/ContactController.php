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
 * Contact page: the site's conversion destination. Everything on it
 * comes from the verified site settings — channels, offices, hours —
 * plus the enquiry form, whose submissions are stored in the Enquiries
 * inbox first and emailed to the sales address second, never the other
 * way round. The `purpose` query parameter preselects what the visitor
 * came to do (a project page's site-visit link lands here ready).
 */
class ContactController extends Controller
{
    public function __invoke(Request $request, SettingsService $settings, SeoService $seo): View
    {
        $faqs = ContactFaqs::items($settings);

        // The hero carries the admin-picked Contact photo first. When
        // none is picked it falls back to the brand's head-office
        // photograph — the same Borak Mehnur image the About page opens
        // with. When that is not in the library either, the hero falls
        // back to deep navy.
        $heroImage = $settings->contactHeroMedia() ?? Media::query()
            ->where('title', 'About — Borak Mehnur')
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();

        return view('pages.contact', [
            'settings' => $settings,
            'offices' => $settings->offices(),
            'heroImage' => $heroImage,
            // With the photograph in place the page opens like the
            // About page: the header overlays the hero and the utility
            // strip steps aside. Without it the solid header stays.
            'heroOverlay' => $heroImage !== null,
            'faqs' => $faqs,
            'whatsappUrl' => $settings->whatsappUrl('Hello '.$settings->companyName().', I have an enquiry.'),
            'enquiryProject' => null,
            'selectedPurpose' => EnquiryPurpose::fromInput($request->query('purpose'), EnquiryPurpose::Enquire)?->value,
            'seo' => $seo->contact($faqs)->toArray(),
        ]);
    }
}
