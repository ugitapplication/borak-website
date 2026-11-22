<?php

namespace App\Support\Blocks;

/**
 * Patterns (insertable sections) and starters (whole-page templates) for
 * the merged visual editor, adapted from demo (3)'s 27 patterns — never
 * copied verbatim, and never with the demos' US seed data.
 *
 * Copy rules (binding): no prices, no project specs, no board names, no
 * invented figures. Statistics values are an em dash with a "replace with
 * a verified figure" note; every other line is generic marketing copy the
 * editor is expected to replace. No pattern references a media ID.
 */
final class BlockPatternRegistry
{
    /**
     * @return array<int, BlockPattern>
     */
    public function patterns(): array
    {
        return [
            new BlockPattern(
                key: 'hero-split',
                label: 'Hero — split',
                description: 'Headline and call to action beside a supporting quote.',
                blocks: [
                    [
                        'type' => 'section',
                        'config' => ['background' => 'light', 'padding' => 'large', 'anchor_id' => null],
                        'children' => [
                            [
                                'type' => 'columns',
                                'config' => ['columns' => 2, 'gap' => 'large'],
                                'children' => [
                                    [
                                        'type' => 'column',
                                        'config' => [],
                                        'children' => [
                                            ['type' => 'heading', 'config' => ['text' => 'Find a home built to last', 'level' => 'h2', 'align' => 'left']],
                                            ['type' => 'button', 'config' => ['label' => 'Browse projects', 'url' => '/projects', 'variant' => 'primary', 'align' => 'left']],
                                        ],
                                    ],
                                    [
                                        'type' => 'column',
                                        'config' => [],
                                        'children' => [
                                            ['type' => 'quote', 'config' => ['text' => 'Add a short supporting statement here — what makes this place worth a visit.', 'attribution' => null, 'cite_url' => null]],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ),
            new BlockPattern(
                key: 'hero-center',
                label: 'Hero — centred',
                description: 'Centred headline, short introduction and one call to action.',
                blocks: [
                    ['type' => 'hero', 'config' => [
                        'eyebrow' => 'Borak Real Estate',
                        'heading' => 'Find a home built to last',
                        'description' => 'Browse residences, offices and land across Dhaka — every listing verified before it is published.',
                        'background_media_id' => null,
                        'cta_label' => 'Browse projects',
                        'cta_url' => '/projects',
                        'align' => 'center',
                    ]],
                ],
            ),
            new BlockPattern(
                key: 'hero-search',
                label: 'Hero — with search',
                description: 'Centred hero followed by the project search form.',
                blocks: [
                    ['type' => 'hero', 'config' => [
                        'eyebrow' => 'Borak Real Estate',
                        'heading' => 'Find a home built to last',
                        'description' => 'Browse residences, offices and land across Dhaka — every listing verified before it is published.',
                        'background_media_id' => null,
                        'cta_label' => null,
                        'cta_url' => null,
                        'align' => 'center',
                    ]],
                    ['type' => 'property_search', 'config' => ['heading' => 'Search projects', 'eyebrow' => null]],
                ],
            ),
            new BlockPattern(
                key: 'feature-grid',
                label: 'Feature grid',
                description: 'Three-step journey: visit, meet the team, move in.',
                blocks: [
                    ['type' => 'feature_list', 'config' => [
                        'eyebrow' => 'How it works',
                        'heading' => 'From first visit to moving in',
                        'intro' => 'Three simple steps — the team guides you through each one.',
                        'items' => [
                            ['title' => 'Visit the site', 'description' => 'Book a site visit from any project page and see the location for yourself.'],
                            ['title' => 'Meet the team', 'description' => 'Talk through floor plans, payment schedules and handover with the sales team.'],
                            ['title' => 'Move in', 'description' => 'Complete the paperwork with the team and collect your keys.'],
                        ],
                        'columns' => 3,
                    ]],
                ],
            ),
            new BlockPattern(
                key: 'stats-band',
                label: 'Statistics band',
                description: 'Three figures. Values are placeholders — replace each with a verified figure before publishing.',
                blocks: [
                    ['type' => 'statistics', 'config' => [
                        'items' => [
                            ['label' => 'Years of experience', 'value' => '—', 'description' => 'Replace with a verified figure.'],
                            ['label' => 'Projects delivered', 'value' => '—', 'description' => 'Replace with a verified figure.'],
                            ['label' => 'Families housed', 'value' => '—', 'description' => 'Replace with a verified figure.'],
                        ],
                    ]],
                ],
            ),
            new BlockPattern(
                key: 'testimonial-row',
                label: 'Testimonial row',
                description: 'Two customer quotes. Replace the placeholder text with real quotes before publishing.',
                blocks: [
                    ['type' => 'heading', 'config' => ['text' => 'What our homeowners say', 'level' => 'h2', 'align' => 'center']],
                    ['type' => 'quote', 'config' => ['text' => 'Add a customer quote here.', 'attribution' => null, 'cite_url' => null]],
                    ['type' => 'quote', 'config' => ['text' => 'Add a second customer quote here.', 'attribution' => null, 'cite_url' => null]],
                ],
            ),
            new BlockPattern(
                key: 'faq-section',
                label: 'FAQ section',
                description: 'Common questions about visiting and buying.',
                blocks: [
                    ['type' => 'faq', 'config' => [
                        'heading' => 'Frequently asked questions',
                        'items' => [
                            ['question' => 'How do I book a site visit?', 'answer' => 'Use the enquiry form on any project page and choose "Book a site visit". The sales team will confirm a time with you.'],
                            ['question' => 'Can I buy from outside Bangladesh?', 'answer' => 'Yes. Mention that you are writing from abroad in your enquiry and the team will explain the process for non-resident buyers.'],
                            ['question' => 'Where do I see floor plans and brochures?', 'answer' => 'Each project page has a gallery, floor plans and a downloadable brochure once the sales team has verified them.'],
                        ],
                    ]],
                ],
            ),
            new BlockPattern(
                key: 'contact-section',
                label: 'Contact section',
                description: 'Headline, two actions and a map of Dhaka.',
                blocks: [
                    ['type' => 'section', 'config' => ['background' => 'light', 'padding' => 'large', 'anchor_id' => null], 'children' => [
                        ['type' => 'heading', 'config' => ['text' => 'Talk to the sales team', 'level' => 'h2', 'align' => 'center']],
                        ['type' => 'button_group', 'config' => [
                            'buttons' => [
                                ['label' => 'Browse projects', 'url' => '/projects'],
                                ['label' => 'Contact us', 'url' => '/contact'],
                            ],
                            'align' => 'center',
                        ]],
                        ['type' => 'map', 'config' => ['address' => 'Dhaka, Bangladesh', 'zoom' => 12]],
                    ]],
                ],
            ),
        ];
    }

    /**
     * Whole-page starters. 'blank' has no blocks; the rest compose the
     * patterns above. Starters are only offered for an empty page.
     *
     * @return array<int, BlockPattern>
     */
    public function starters(): array
    {
        $byKey = [];

        foreach ($this->patterns() as $pattern) {
            $byKey[$pattern->key] = $pattern->blocks;
        }

        return [
            new BlockPattern(
                key: 'blank',
                label: 'Blank page',
                description: 'Start with an empty page and add blocks yourself.',
                blocks: [],
                isStarter: true,
            ),
            new BlockPattern(
                key: 'agency-home',
                label: 'Agency home',
                description: 'Hero with search, feature grid and statistics band.',
                blocks: array_merge(
                    $byKey['hero-search'],
                    $byKey['feature-grid'],
                    $byKey['stats-band'],
                ),
                isStarter: true,
            ),
            new BlockPattern(
                key: 'listings',
                label: 'Listings',
                description: 'Headline, project search and an introduction.',
                blocks: [
                    ['type' => 'heading', 'config' => ['text' => 'Our projects', 'level' => 'h2', 'align' => 'left']],
                    ['type' => 'property_search', 'config' => ['heading' => null, 'eyebrow' => null]],
                    ['type' => 'rich_text', 'config' => ['content' => '<p>Browse our current residences, offices and land. Use the search above to filter by type, location, size and status.</p>']],
                ],
                isStarter: true,
            ),
            new BlockPattern(
                key: 'about',
                label: 'About',
                description: 'Headline, company story placeholder and leadership grid.',
                blocks: [
                    ['type' => 'heading', 'config' => ['text' => 'About Borak', 'level' => 'h2', 'align' => 'left']],
                    ['type' => 'rich_text', 'config' => ['content' => '<p>Add your company story here — who you are, what you build, and why it matters.</p>']],
                    ['type' => 'leadership_grid', 'config' => ['eyebrow' => null, 'heading' => 'Leadership', 'intro' => null, 'type' => 'all', 'limit' => 4, 'show_link' => true]],
                ],
                isStarter: true,
            ),
            new BlockPattern(
                key: 'contact',
                label: 'Contact',
                description: 'Contact section with map and actions.',
                blocks: $byKey['contact-section'],
                isStarter: true,
            ),
        ];
    }

    public function find(string $key): ?BlockPattern
    {
        foreach (array_merge($this->patterns(), $this->starters()) as $pattern) {
            if ($pattern->key === $key) {
                return $pattern;
            }
        }

        return null;
    }
}
