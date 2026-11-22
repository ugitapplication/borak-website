<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Seeds the Phase 1 corporate and legal pages as CMS drafts.
 *
 * Every page is a draft with honest placeholder copy: no message, legal
 * text or policy wording is invented. A page stays unreachable until its
 * verified content is written in the admin panel and published through the
 * existing page review workflow. Company sub-pages store their public
 * address (`/company/<slug>`) as the canonical URL, because the catch-all
 * route would otherwise advertise them at `/<slug>`.
 *
 * Navigation items are NOT seeded for these pages: a URL menu item would
 * render even while its page is a draft, which would be a dead link. Add
 * the menu item once the page is published.
 */
class CorporatePagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $page) {
            Page::query()->updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'excerpt' => $page['excerpt'],
                    'content' => $page['content'],
                    'content_type' => Page::CONTENT_TYPE_HTML,
                    'content_version' => 1,
                    'template' => 'default',
                    'status' => PageStatus::Draft,
                    'meta_title' => $page['meta_title'],
                    'meta_description' => $page['meta_description'],
                    'canonical_url' => $page['canonical_url'],
                    'published_at' => null,
                ],
            );
        }
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function pages(): array
    {
        return [
            [
                'slug' => 'message-chairperson',
                'title' => 'Message from the Chairperson',
                'excerpt' => 'A message from the Chairperson of BORAK.',
                'content' => '<p>This page will be published once the Chairperson’s verified message is supplied.</p>',
                'meta_title' => 'Message from the Chairperson | BORAK',
                'meta_description' => 'A message from the Chairperson of BORAK.',
                'canonical_url' => url('/company/message-chairperson'),
            ],
            [
                'slug' => 'message-md',
                'title' => 'Message from the Managing Director',
                'excerpt' => 'A message from the Managing Director of BORAK.',
                'content' => '<p>This page will be published once the Managing Director’s verified message is supplied.</p>',
                'meta_title' => 'Message from the Managing Director | BORAK',
                'meta_description' => 'A message from the Managing Director of BORAK.',
                'canonical_url' => url('/company/message-md'),
            ],
            [
                'slug' => 'business-units',
                'title' => 'Business Units',
                'excerpt' => 'The business units of BORAK.',
                'content' => '<p>This page will be published once the verified business unit information is supplied.</p>',
                'meta_title' => 'Business Units | BORAK',
                'meta_description' => 'The business units of BORAK.',
                'canonical_url' => url('/company/business-units'),
            ],
            [
                'slug' => 'group',
                'title' => 'Group',
                'excerpt' => 'BORAK and the Unique Group.',
                'content' => '<p>This page will be published once the verified group information is supplied.</p>',
                'meta_title' => 'Group | BORAK',
                'meta_description' => 'BORAK and the Unique Group.',
                'canonical_url' => url('/company/group'),
            ],
            [
                'slug' => 'privacy',
                'title' => 'Privacy Policy',
                'excerpt' => 'How BORAK handles personal information.',
                'content' => '<p>This page will be published once the verified privacy policy is supplied.</p>',
                'meta_title' => 'Privacy Policy | BORAK',
                'meta_description' => 'How BORAK handles personal information.',
                'canonical_url' => null,
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms of Use',
                'excerpt' => 'Terms for using the BORAK website.',
                'content' => '<p>This page will be published once the verified terms of use are supplied.</p>',
                'meta_title' => 'Terms of Use | BORAK',
                'meta_description' => 'Terms for using the BORAK website.',
                'canonical_url' => null,
            ],
            [
                'slug' => 'cookies',
                'title' => 'Cookie Policy',
                'excerpt' => 'How BORAK uses cookies.',
                'content' => '<p>This page will be published once the verified cookie policy is supplied.</p>',
                'meta_title' => 'Cookie Policy | BORAK',
                'meta_description' => 'How BORAK uses cookies.',
                'canonical_url' => null,
            ],
            [
                'slug' => 'accessibility',
                'title' => 'Accessibility',
                'excerpt' => 'Accessibility of the BORAK website.',
                'content' => '<p>This page will be published once the verified accessibility statement is supplied.</p>',
                'meta_title' => 'Accessibility | BORAK',
                'meta_description' => 'Accessibility of the BORAK website.',
                'canonical_url' => null,
            ],
            [
                'slug' => 'sustainability',
                'title' => 'Sustainability',
                'excerpt' => 'Sustainability at BORAK.',
                'content' => '<p>This page will be published once the verified sustainability information is supplied.</p>',
                'meta_title' => 'Sustainability | BORAK',
                'meta_description' => 'Sustainability at BORAK.',
                'canonical_url' => null,
            ],
        ];
    }
}
