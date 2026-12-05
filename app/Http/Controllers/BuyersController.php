<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Project;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
use Illuminate\View\View;

/**
 * Buyers page (ERA roadmap, final item): a fixed page for buyers
 * considering a Borak home or commercial space. Layout and copy live
 * in code — only the enquiry inbox, the contact channels, the project
 * list and the hero photograph are dynamic. The project explorer lists
 * published CMS projects; prices are never shown because Borak sells
 * on "enquire for price" — the payment calculator is input-driven, so
 * a visitor enters the price per sq ft the sales team quoted them.
 * Nothing here claims a price, a payment term, a timeline or a
 * testimonial Borak has not verified: "since 1991" is the company's
 * own established history, everything else is plain process copy.
 */
class BuyersController extends Controller
{
    /**
     * The hero photograph: the Media Library record titled
     * "Buyers — Hero", so the admin can swap the photograph by
     * uploading a new image and giving it that title — no code change.
     * Until such a record exists the bundled photograph at
     * public/images/buyers-hero.jpg renders instead.
     */
    public const HERO_MEDIA_TITLE = 'Buyers — Hero';

    public function __invoke(SettingsService $settings, SeoService $seo): View
    {
        $heroImage = $this->heroImage();
        $contact = $settings->contact();

        $projects = Project::query()
            ->published()
            ->ordered()
            ->with(['category', 'coverReference.media'])
            ->get();

        $categories = $projects
            ->map(fn (Project $project) => $project->category)
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        $seoData = $seo->simple(
            'For Buyers',
            'Find your address among Borak’s published projects in Dhaka — plan your payments, walk the site before you sign, and talk to the sales team.',
            route('buyers.index'),
            'website',
            [['name' => 'Buyers', 'item' => route('buyers.index')]],
        )->toArray();

        return view('buyers.index', [
            'heroImage' => $heroImage,
            'heroOverlay' => true,
            'contact' => $contact,
            'whatsappUrl' => $settings->whatsappUrl('Hello '.$settings->companyName().', I would like to buy a home.'),
            'projects' => $projects,
            'categories' => $categories,
            'promiseItems' => self::promiseItems(),
            'buildStandardItems' => self::buildStandardItems(),
            'journeySteps' => self::journeySteps(),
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
     * What a buyer can count on — written to match the promises the
     * Landowners page already makes in public, nothing more.
     *
     * @return array<int, array{title: string, text: string}>
     */
    private static function promiseItems(): array
    {
        return [
            [
                'title' => 'Visit before you decide',
                'text' => 'Walk the site and see the documents before anything is signed. Ask for the list of buildings we have handed over — and go and look at them.',
            ],
            [
                'title' => 'Price in writing',
                'text' => 'Pricing is confirmed by the sales team, in writing, for your project. No price on this page is a quote — the calculator works from the figure you were given.',
            ],
            [
                'title' => 'Handover date in the agreement',
                'text' => 'Your handover date is a term of the agreement, not a hope. We would rather tell you a later date than break a promise.',
            ],
            [
                'title' => 'Ask us anything',
                'text' => 'The sales team answers before you sign — about the project, the papers, the payment plan, or buying from abroad. A question costs nothing.',
            ],
        ];
    }

    /**
     * How a Borak building is put together — only the three facts the
     * site already states in public: the BNBC line from the homepage
     * hero hotspot, and the RMC plants from the company profile.
     *
     * @return array<int, array{title: string, text: string}>
     */
    private static function buildStandardItems(): array
    {
        return [
            [
                'title' => 'Designed to the Bangladesh National Building Code',
                'text' => 'Super structures engineered to the Bangladesh National Building Code, with high thermal and sound insulation — architecture that ages beautifully over time.',
            ],
            [
                'title' => 'Concrete from our own plants',
                'text' => 'Borak runs its own ready-mix concrete units, so the concrete in your building is mixed and checked by our own team, not bought in blind.',
            ],
            [
                'title' => 'Built by one team, end to end',
                'text' => 'Design, approval, construction and handover are handled by Borak’s own team, so nothing is passed between strangers and no one can blame someone else.',
            ],
        ];
    }

    /**
     * The road from first visit to your keys — steps only, no figures
     * and no timelines: no booking percentage, no allotment days, no
     * defect-care months are promised here.
     *
     * @return array<int, array{title: string, text: string}>
     */
    private static function journeySteps(): array
    {
        return [
            [
                'title' => 'Visit',
                'text' => 'Walk the site with the sales team and see the project — and the papers — in person.',
            ],
            [
                'title' => 'Booking',
                'text' => 'Reserve your unit. The booking amount and the allotment letter are confirmed in writing for your project.',
            ],
            [
                'title' => 'Agreement',
                'text' => 'Sign the deed of agreement. Your price per square foot and your handover date are terms of it.',
            ],
            [
                'title' => 'Instalments',
                'text' => 'Pay as agreed — monthly or by milestone — with a written record of every payment.',
            ],
            [
                'title' => 'Handover',
                'text' => 'Take your keys on the agreed date, after a final walk of your home with our team.',
            ],
            [
                'title' => 'Registration & care',
                'text' => 'Registration is handled with our team, and a named contact stays with you after you move in.',
            ],
        ];
    }

    /**
     * The questions every buyer asks before booking — answered
     * honestly, without the policy numbers the prototype asserted.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    private static function faqs(): array
    {
        return [
            [
                'question' => 'How much does an apartment cost?',
                'answer' => 'Pricing is confirmed by the sales team for your project — ask for it in writing. Nothing on this page is a price: the calculator works from the price per square foot you were quoted.',
            ],
            [
                'question' => 'Is the price fixed once I book?',
                'answer' => 'Your price per square foot and your handover date are terms of the deed of agreement you sign. Ask the sales team to show you exactly what the agreement says before you sign it.',
            ],
            [
                'question' => 'What will registration cost?',
                'answer' => 'Registration fees, stamp duty and other government charges are paid at registration at the prevailing rates. The sales team gives you a written estimate before you book.',
            ],
            [
                'question' => 'Can I get a home loan?',
                'answer' => 'Most banks and financial institutions in Bangladesh finance Borak projects. The sales team helps with the documents, the valuation and the tripartite agreement.',
            ],
            [
                'question' => 'I live abroad. How do I buy?',
                'answer' => 'Talk to the sales team about a video tour of the project, paying by remittance, and signing through a power of attorney attested at a Bangladesh embassy or consulate.',
            ],
            [
                'question' => 'What does the payment calculator show?',
                'answer' => 'It works out a total, a down payment and a monthly figure from the numbers you enter — the size, the price per square foot you were quoted, and the months you choose. It is an estimate from your inputs, not a Borak quote.',
            ],
        ];
    }
}
