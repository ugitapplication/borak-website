<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
use Illuminate\View\View;

/**
 * Landowners page (Phase 5): a fixed page for landowners considering a
 * joint venture with Borak. Layout and copy live in code — only the
 * enquiry inbox, the contact channels and the hero photograph are
 * dynamic. Benchmark: Concord's /landowners page (same Dhaka JV
 * market), with the four-step process from Edge Construction and the
 * honest FAQ style of Purple Holding. No numbers are claimed here
 * that Borak has not verified: "since 1991" is the company's own
 * established history, everything else is plain process copy.
 */
class LandownerController extends Controller
{
    /**
     * The hero photograph: the Media Library record titled
     * "Landowners — Hero", so the admin can swap the photograph by
     * uploading a new image and giving it that title — no code change.
     * Until such a record exists the bundled land photograph at
     * public/images/landowners-hero.jpg renders instead.
     */
    public const HERO_MEDIA_TITLE = 'Landowners — Hero';

    public function __invoke(SettingsService $settings, SeoService $seo): View
    {
        $heroImage = $this->heroImage();
        $contact = $settings->contact();

        $seoData = $seo->simple(
            'For Landowners',
            'Partner with BORAK on a land joint venture in Dhaka — a free feasibility study, a written agreement, and your share handed over registered and documented.',
            route('landowners.index'),
            'website',
            [['name' => 'Landowners', 'item' => route('landowners.index')]],
        )->toArray();

        return view('landowners.index', [
            'heroImage' => $heroImage,
            'heroOverlay' => true,
            'contact' => $contact,
            'whatsappUrl' => $settings->whatsappUrl('Hello '.$settings->companyName().', I own land and would like to discuss a joint venture.'),
            'trustItems' => self::trustItems(),
            'steps' => self::steps(),
            'faqs' => self::faqs(),
            'seo' => $seoData,
        ]);
    }

    private function heroImage(): ?Media
    {
        return Media::query()
            ->where('title', self::HERO_MEDIA_TITLE)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    /**
     * Why a landowner should partner with Borak — Concord's trust
     * pitch, rewritten for Borak with nothing invented.
     *
     * @return array<int, array{title: string, text: string}>
     */
    private static function trustItems(): array
    {
        return [
            [
                'title' => 'A record you can check',
                'text' => 'Borak has been developing homes and workplaces in Dhaka since 1991, and the buildings it has handed over stand across the city. Ask us for the list — and go and look at them before you decide anything.',
            ],
            [
                'title' => 'One team, end to end',
                'text' => 'Design, RAJUK approval, construction and handover are handled by Borak’s own team, so nothing is passed between strangers and no one can blame someone else.',
            ],
            [
                'title' => 'Your share, in writing',
                'text' => 'The share ratio, signing money, schedule and the floors and units that are yours are written into the agreement before anything is signed. No verbal promises.',
            ],
            [
                'title' => 'Built to last',
                'text' => 'Quality and safety are not negotiable. Our engineering, design and construction teams build to the same standard on every project — whether it is ours or yours.',
            ],
        ];
    }

    /**
     * The four steps from first call to handover (Edge's process,
     * in Borak's words).
     *
     * @return array<int, array{title: string, text: string}>
     */
    private static function steps(): array
    {
        return [
            [
                'title' => 'Share your land details',
                'text' => 'Send the plot size, location and ownership papers. A first conversation costs nothing and commits you to nothing.',
            ],
            [
                'title' => 'Free feasibility study',
                'text' => 'We survey the plot and model what can legally and profitably be built on it — setback, floor area, cost and sales — then show you the numbers.',
            ],
            [
                'title' => 'Proposal & agreement',
                'text' => 'You receive a written proposal — share ratio, schedule and specification — and we refine it together before signing.',
            ],
            [
                'title' => 'Build & handover',
                'text' => 'Construction runs under our own engineers, and your share is handed over on the agreed date, registered and fully documented.',
            ],
        ];
    }

    /**
     * The questions every landowner asks before saying yes — answered
     * honestly, before they have to ask (Purple Holding's approach).
     *
     * @return array<int, array{question: string, answer: string}>
     */
    private static function faqs(): array
    {
        return [
            [
                'question' => 'What is a land joint venture?',
                'answer' => 'You keep the land. Borak builds on it at its own cost, and the finished apartments are divided between you and Borak in an agreed ratio. You pay nothing for construction and receive apartments rather than a lump sum.',
            ],
            [
                'question' => 'How is the share ratio decided?',
                'answer' => 'It follows from the plot: its size, its road frontage, and what RAJUK will approve. We show you the arithmetic and the floor area it represents before you agree to anything — the ratio is never a number we ask you to take on trust.',
            ],
            [
                'question' => 'Who handles RAJUK approval?',
                'answer' => 'Our team manages the drawings, submission and follow-up with RAJUK, and copies of every document are sent to you as they are issued.',
            ],
            [
                'question' => 'What if the building is delayed — or never finished?',
                'answer' => 'The handover date is a term of the agreement, not a hope, and it carries a stated consequence if it slips. And you hold the land throughout: we cannot sell what is not ours.',
            ],
            [
                'question' => 'What documents do I need?',
                'answer' => 'Your ownership papers — the deed, mutation and survey records — plus the plot’s location and size. If a paper is missing, tell us: we will say plainly what can be done about it.',
            ],
            [
                'question' => 'Do you only take large plots?',
                'answer' => 'There is no fixed minimum. Tell us the size and location, and the feasibility study will show what is possible on your plot.',
            ],
        ];
    }
}
