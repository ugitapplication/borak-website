<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\Types\ArchitectureBlock;
use App\Support\Blocks\Types\DoorsBlock;
use Illuminate\Database\Seeder;

/**
 * Seeds the launch homepage through the existing Page CMS and block renderer.
 *
 * Blocks are only added when the homepage has none, so re-running the seeder
 * after editors have composed the page never overwrites their work. Copy is
 * limited to facts already verified in the project brief; no statistics,
 * awards, projects or leadership records are invented.
 */
class HomepageSeeder extends Seeder
{
    public function run(): void
    {
        $page = Page::query()->firstOrCreate(
            ['slug' => Page::homeSlug()],
            [
                'title' => 'BORAK',
                'excerpt' => 'BORAK has been active in real estate development in Bangladesh since its incorporation in 1991.',
                'content' => null,
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'content_version' => 1,
                'template' => 'home',
                'status' => PageStatus::Published,
                'meta_title' => 'BORAK | Real estate development in Bangladesh',
                'meta_description' => 'BORAK has been active in real estate development in Bangladesh since 1991, with commercial operations from 1996 and public limited company status since 2010.',
                'canonical_url' => null,
                'published_at' => now(),
            ],
        );

        if ($page->blocks()->exists()) {
            return;
        }

        $blocks = [
            [
                'block_type' => 'hero-era',
                'label' => 'Homepage hero',
                'config' => [
                    'background_media_id' => null,
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'property_search',
                'label' => 'Search projects',
                'config' => [],
            ],
            [
                'block_type' => 'editorial',
                'label' => 'Company introduction',
                'config' => [
                    'eyebrow' => 'Who we are',
                    'heading' => 'A company with a long history',
                    'body' => '<p>BORAK was incorporated on 18 August 1991 and began commercial operations in 1996. On 28 August 2010 the company became a public limited company.</p><p>The company’s head office is at Unique Trade Centre, The Westin Dhaka. Ready-mix concrete operations are based at Patira-Khilkhet in Dhaka and Nilnagar-Konabari in Gazipur.</p>',
                    'media_id' => null,
                    'media_position' => 'right',
                    'cta_label' => 'Read the company profile',
                    'cta_url' => '/company',
                    'tone' => 'default',
                ],
            ],
            [
                'block_type' => 'company_intro',
                'label' => 'Company introduction',
                'config' => [
                    'eyebrow' => 'Who we are',
                    'heading' => 'Building Dhaka since 1991.',
                    'body' => '<p>BORAK was incorporated on 18 August 1991 and began commercial operations in 1996. On 28 August 2010 the company became a public limited company.</p><p>The company’s head office is at Unique Trade Centre, The Westin Dhaka. Ready-mix concrete operations are based at Patira-Khilkhet in Dhaka and Nilnagar-Konabari in Gazipur.</p>',
                    'media_id' => null,
                    'secondary_media_id' => null,
                    'truncate_body' => false,
                    'image_label' => 'Est. 1991 · Dhaka',
                    'image_caption' => 'Illustrative study',
                    'image_note' => 'Illustrative imagery · Not a specific Borak development',
                    'statement' => 'It exemplifies innovation, integrity, quality, performance, perfection and service above all.',
                    'primary_cta_label' => 'Read our story',
                    'primary_cta_url' => '/company',
                    'secondary_cta_label' => 'Speak with our team',
                    'secondary_cta_url' => '/contact',
                ],
            ],
            [
                'block_type' => 'project_grid',
                'label' => 'Featured projects',
                'config' => [
                    'source' => 'featured',
                    'eyebrow' => 'Featured projects',
                    'heading' => 'Signature developments',
                    'limit' => 6,
                    'show_excerpt' => false,
                    'show_view_all' => true,
                    'view_all_label' => 'View all projects',
                    'view_all_url' => '/projects',
                ],
            ],
            [
                'block_type' => 'reasons',
                'label' => 'Three reasons',
                'config' => [
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'trust',
                'label' => 'Trust & leadership',
                'config' => [
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'masterplan',
                'label' => 'Master Plan',
                'config' => [
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'amenities',
                'label' => 'Amenities',
                'config' => [
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'interior',
                'label' => 'Interior',
                'config' => [
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'architecture',
                'label' => 'Architecture',
                'config' => [
                    'eyebrow' => ArchitectureBlock::defaultEyebrow(),
                    'quote' => ArchitectureBlock::defaultQuote(),
                    'attribution' => null,
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'doors',
                'label' => 'Partners & Buyers',
                'config' => array_merge([
                    'eyebrow' => DoorsBlock::defaultEyebrow(),
                    'headline' => DoorsBlock::defaultHeadline(),
                    'note' => null,
                ], DoorsBlock::defaultPanels()),
            ],
            // No investor notice is seeded on the homepage: investor
            // content lives behind the Investors menu, and a standing
            // status line does not earn a homepage section. The notice
            // block stays available in the CMS (e.g. on the investors
            // pages, or as a temporary homepage notice for real news).
            //
            // Project map return (2026-12-06, HASAN): the Google Maps
            // section closes the homepage directly before the Final
            // CTA — every published project with coordinates, pinned
            // on one map. The heading is the one the section already
            // carried on the live site; an editor can change it in
            // admin. The ERA horizontal-scroll `location` section is
            // NOT seeded here — it stays retired.
            [
                'block_type' => 'project_map',
                'label' => 'All project locations',
                'config' => [
                    'eyebrow' => 'Locations',
                    'heading' => 'Find our projects',
                    'intro' => null,
                ],
            ],
            // ERA port, Phase 5: the homepage closes with the Final CTA
            // (Book a call opens the call-request modal); the enquiry
            // form lives on the contact page. The interim sections —
            // what we do, history, leadership — are retired from the
            // homepage registry and are not seeded here either; their
            // content lives on /about instead. The project map is the
            // one exception: it returns as its own closing section
            // directly before the CTA (2026-12-06, HASAN).
            [
                'block_type' => 'cta',
                'label' => 'Final call to action',
                'config' => [
                    'style' => 'panel',
                    'eyebrow' => 'Contact',
                    // PLACEHOLDER (ERA port, Phase 5) — the reference
                    // template's closing line, adapted for Borak.
                    // HASAN's wording approval is still open (plan
                    // §5 Q2): replace with Borak's own words.
                    'heading' => 'A short conversation is enough to understand which home fits you.',
                    'heading_accent' => null,
                    'description' => 'Share your details, and one of our team will call you back.',
                    'background_media_id' => null,
                    'button_label' => 'Book a call',
                    'button_url' => '/contact',
                    'button_action' => 'book_a_call',
                    'secondary_button_label' => null,
                    'secondary_button_url' => null,
                ],
            ],
        ];

        foreach ($blocks as $index => $block) {
            PageBlock::query()->create([
                'page_id' => $page->getKey(),
                'block_type' => $block['block_type'],
                'sort_order' => $index,
                'schema_version' => 1,
                'config' => $block['config'],
                'label' => $block['label'],
                'is_enabled' => true,
            ]);
        }
    }
}
