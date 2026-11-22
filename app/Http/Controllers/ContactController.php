<?php

namespace App\Http\Controllers;

use App\Support\Settings\SettingsService;
use Illuminate\View\View;

/**
 * Contact page (Phase 2): verified settings and office data, plus the
 * enquiry form. Submissions are stored in the Enquiries inbox first and
 * emailed to the sales address second — never the other way round.
 */
class ContactController extends Controller
{
    public function __invoke(SettingsService $settings): View
    {
        return view('pages.contact', [
            'settings' => $settings,
            'offices' => $settings->offices(),
            'enquiryProject' => null,
            'seo' => [
                'title' => 'Contact — '.$settings->companyName(),
                'description' => $settings->seoDescription(),
                'canonical' => route('contact'),
                'og_type' => 'website',
            ],
        ]);
    }
}
