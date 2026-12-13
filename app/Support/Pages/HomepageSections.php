<?php

namespace App\Support\Pages;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Support\Collection;

/**
 * The homepage's fixed section order, owned by code — not the editor's
 * block order. Each section takes the first enabled block of its types,
 * in listed order; a section with no enabled block renders nothing.
 * Turning a section off is the block's "Visible on the page" toggle.
 *
 * Landmarks sit outside the for-sale project listing: they are for
 * SHOWING, not selling.
 */
final class HomepageSections
{
    /**
     * Block types that used to be homepage sections and must never
     * render on the homepage again — not as a section and not as an
     * appended one-off. Their rows stay in the database (and the
     * types stay usable on other pages, e.g. editorial on About).
     */
    public const RETIRED_TYPES = [
        'leadership_grid',
        'company_intro',
        'editorial',
        'timeline',
        'feature_list',
        'quote-era',
        'location',
    ];

    /**
     * @var array<int, array{key: string, type: string, types?: array<int, string>, label: string}>
     */
    public const SECTIONS = [
        ['key' => 'hero', 'type' => 'hero-era', 'types' => ['hero-era', 'hero'], 'label' => 'Hero'],
        ['key' => 'search', 'type' => 'property_search', 'label' => 'Search'],
        ['key' => 'intro', 'type' => 'intro-era', 'label' => 'Company intro'],
        ['key' => 'featured', 'type' => 'project_grid', 'label' => 'Featured projects'],
        ['key' => 'reasons', 'type' => 'reasons', 'label' => 'Three reasons'],
        ['key' => 'trust', 'type' => 'trust', 'label' => 'Trust & leadership'],
        ['key' => 'landmarks', 'type' => 'landmarks', 'label' => 'Landmarks'],
        ['key' => 'masterplan', 'type' => 'masterplan', 'label' => 'Master Plan'],
        ['key' => 'amenities', 'type' => 'amenities', 'label' => 'Amenities'],
        ['key' => 'interior', 'type' => 'interior', 'label' => 'Interior'],
        ['key' => 'architecture', 'type' => 'architecture', 'label' => 'Architecture'],
        ['key' => 'doors', 'type' => 'doors', 'label' => 'Partners & Buyers'],
        ['key' => 'notice', 'type' => 'notice', 'label' => 'Investor notice'],
        ['key' => 'project_map', 'type' => 'project_map', 'label' => 'All project locations'],
        ['key' => 'cta', 'type' => 'enquiry_form', 'types' => ['enquiry_form', 'cta'], 'label' => 'Final CTA'],
    ];

    /**
     * The homepage's blocks in render order: one block per fixed section
     * (the first enabled block of that type), then any remaining enabled
     * blocks in editor order. Descendants of a picked section (nested
     * blocks) travel with it, so the renderer can attach them.
     *
     * Blocks of a type that is not a section (an editor's one-off, e.g. a
     * rich-text note) still render, appended after the fixed sections in
     * their editor order, so the fixed spine never locks an editor out of
     * adding content. A block whose type belongs to a section but was not
     * picked (the legacy hero once a hero-era block exists) is a dormant
     * section candidate, not a one-off: it never renders as an appendage.
     * A RETIRED_TYPES block renders nowhere on the homepage at all.
     *
     * @param  Collection<int, PageBlock>|null  $blocks  Explicit block set
     *                                                   (e.g. an unsaved preview snapshot). When null the
     *                                                   page's enabled blocks are used.
     * @return Collection<int, PageBlock>
     */
    public static function resolve(Page $page, ?Collection $blocks = null): Collection
    {
        $source = $blocks ?? $page->blocks;

        if ($source === null || ! $source instanceof Collection) {
            $source = $page->blocks()->where('is_enabled', true)->get();
        }

        $enabled = $source
            ->filter(fn (PageBlock $block): bool => (bool) $block->is_enabled)
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->values();

        $byType = $enabled->groupBy('block_type');
        $picked = new Collection;
        $pickedUuids = [];

        $sectionTypes = collect(self::SECTIONS)
            ->flatMap(fn (array $section): array => $section['types'] ?? [$section['type']])
            ->unique()
            ->all();

        foreach (self::SECTIONS as $section) {
            $block = null;

            foreach ($section['types'] ?? [$section['type']] as $type) {
                $candidate = $byType->get($type)?->first();

                if ($candidate instanceof PageBlock) {
                    $block = $candidate;

                    break;
                }
            }

            if ($block instanceof PageBlock) {
                $picked->push($block);
                $pickedUuids[$block->uuid] = true;
            }
        }

        // Descendants of a picked section travel with it; anything else
        // that is enabled but not a section appends after the fixed spine.
        $byUuid = $enabled->keyBy('uuid');

        foreach ($enabled as $block) {
            if (isset($pickedUuids[$block->uuid])) {
                continue;
            }

            if (self::belongsToPickedSection($block, $byUuid, $pickedUuids)) {
                $picked->push($block);
                $pickedUuids[$block->uuid] = true;
            }
        }

        foreach ($enabled as $block) {
            if (! isset($pickedUuids[$block->uuid])
                && ! in_array($block->block_type, $sectionTypes, true)
                && ! in_array($block->block_type, self::RETIRED_TYPES, true)) {
                $picked->push($block);
            }
        }

        return $picked->values();
    }

    /**
     * Resolved by type, not by editor position, so dragging another block
     * above the hero can no longer break the overlay.
     */
    public static function heroBlock(Page $page, ?Collection $blocks = null): ?PageBlock
    {
        $resolved = self::resolve($page, $blocks);

        return $resolved->first(
            fn (PageBlock $block): bool => in_array($block->block_type, ['hero-era', 'hero'], true)
        );
    }

    public static function orderLabels(): string
    {
        return collect(self::SECTIONS)->map(fn (array $section): string => $section['label'])->implode(', ');
    }

    /**
     * @param  array<string, bool>  $pickedUuids
     */
    private static function belongsToPickedSection(PageBlock $block, Collection $byUuid, array $pickedUuids): bool
    {
        $parentUuid = $block->parent_uuid;

        while (is_string($parentUuid) && $parentUuid !== '') {
            if (isset($pickedUuids[$parentUuid])) {
                return true;
            }

            $parent = $byUuid->get($parentUuid);

            if (! $parent instanceof PageBlock) {
                return false;
            }

            $parentUuid = $parent->parent_uuid;
        }

        return false;
    }
}
