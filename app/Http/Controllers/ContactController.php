<?php

namespace App\Http\Controllers;

use App\Support\Settings\SettingsService;
use Illuminate\View\View;

/**
 * Temporary contact page for the backend-first stage. It exposes verified
 * settings and office data only; enquiry submission belongs to a later phase.
 */
class ContactController extends Controller
{
    public function __invoke(SettingsService $settings): View
    {
        return view('pages.contact', [
            'settings' => $settings,
            'offices' => $settings->offices(),
            'seo' => [
                'title' => 'Contact — '.$settings->companyName(),
                'description' => $settings->seoDescription(),
                'canonical' => route('contact'),
                'og_type' => 'website',
            ],
        ]);
    }
}
