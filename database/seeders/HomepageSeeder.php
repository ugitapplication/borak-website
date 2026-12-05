<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\PageBlock;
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
                'block_type' => 'quote-era',
                'label' => 'Quote & Who We Are',
                'config' => [
                    'portrait_media_id' => null,
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'location',
                'label' => 'Location',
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
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'doors',
                'label' => 'Three doors',
                'config' => [
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'feature_list',
                'label' => 'What the company does',
                'config' => [
                    'eyebrow' => 'What we do',
                    'heading' => 'Development and building materials',
                    'intro' => 'The company’s public activities combine real estate development with ready-mix concrete operations.',
                    'items' => [
                        [
                            'title' => 'Real estate development',
                            'description' => 'BORAK develops real estate in Bangladesh.',
                            'image_media_id' => null,
                            'link_label' => 'Explore projects',
                            'link_url' => '/projects',
                        ],
                        [
                            'title' => 'Ready-mix concrete',
                            'description' => 'Production units operate at Patira-Khilkhet in Dhaka and Nilnagar-Konabari in Gazipur.',
                            'image_media_id' => null,
                            'link_label' => null,
                            'link_url' => null,
                        ],
                    ],
                    'columns' => 2,
                ],
            ],
            [
                'block_type' => 'timeline',
                'label' => 'Company history',
                'config' => [
                    'eyebrow' => 'Our history',
                    'heading' => 'Milestones in our history',
                    'intro' => 'Verified milestones in the company’s history.',
                    'items' => [],
                ],
            ],
            [
                'block_type' => 'leadership_grid',
                'label' => 'Leadership',
                'config' => [
                    'eyebrow' => 'Leadership',
                    'heading' => 'The people steering the company',
                    'intro' => 'Board and executive records appear here once they are verified and published.',
                    'type' => 'all',
                    'limit' => 2,
                    'show_link' => true,
                ],
            ],
            // No investor notice is seeded on the homepage: investor
            // content lives behind the Investors menu, and a standing
            // status line does not earn a homepage section. The notice
            // block stays available in the CMS (e.g. on the investors
            // pages, or as a temporary homepage notice for real news).
            [
                'block_type' => 'enquiry_form',
                'label' => 'Enquiry form',
                'config' => [
                    'eyebrow' => 'Contact',
                    'heading' => "Let's connect",
                    'description' => 'Share your details, and one of our team will be in touch shortly.',
                    'background_media_id' => null,
                    'submit_label' => 'Send enquiry',
                ],
            ],
            // The map closes the homepage, directly before the footer —
            // the fixed section order lives in HomepageSections; the
            // seed order simply mirrors it for editors.
            [
                'block_type' => 'project_map',
                'label' => 'Project locations',
                'config' => [
                    'eyebrow' => 'Locations',
                    'heading' => 'Where our projects stand',
                    'intro' => null,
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
