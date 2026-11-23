<?php

namespace App\Http\Controllers;

use App\Enums\EnquiryPurpose;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Contact page (Phase 2): verified settings and office data, plus the
 * enquiry form. Submissions are stored in the Enquiries inbox first and
 * emailed to the sales address second — never the other way round.
 */
class ContactController extends Controller
{
    public function __invoke(Request $request, SettingsService $settings, SeoService $seo): View
    {
        return view('pages.contact', [
            'settings' => $settings,
            'offices' => $settings->offices(),
            'enquiryProject' => null,
            'selectedPurpose' => EnquiryPurpose::fromInput($request->query('purpose'), EnquiryPurpose::Enquire)?->value,
            'seo' => $seo->simple(
                'Contact — '.$settings->companyName(),
                $settings->seoDescription(),
                route('contact'),
                'website',
                [['name' => 'Contact', 'item' => route('contact')]],
            )->toArray(),
        ]);
    }
}
