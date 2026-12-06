<?php

namespace App\Support\Pages;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Support\Collection;

/**
 * The homepage's fixed section order, owned by code — the Hybrid
 * fixed-template foundation (2026-11-24).
 *
 * The homepage is a Page (slug `home`) whose content is managed in admin
 * through its blocks, but the order of its sections is NOT the editor's
 * block order: it is this registry. Each section takes the first enabled
 * block of its types, in listed order; a section with no enabled block
 * renders nothing. Turning a section off is the block's "Visible on the
 * page" toggle.
 *
 * ERA port (Phase 1, 2026-12-05): the order is the user-first order
 * from the port plan — find (hero, search, featured) → trust
 * (leadership, intro) → explore (history, what we do, project map) →
 * doors → notice → contact. Only block types that exist are wired:
 * the Phase 3–4 sections (reasons, trust accordion, quote, location,
 * master plan, amenities, interior, architecture) get their registry
 * lines when their block types land, and the interim placeholders
 * retire with them — leadership stands in for the Trust slot, the
 * intro for the Quote/Who We Are slot, the project map for the
 * Location slot. The intro prefers the company_intro block and falls
 * back to the legacy editorial block, so existing homepages keep
 * rendering until an editor adds a company_intro block. History sits
 * directly after the intro so the dates read as part of the
 * introduction — and disabling the timeline block turns the dates off
 * while the intro stands alone.
 *
 * ERA port (Phase 2, 2026-12-05): the hero section prefers the ERA
 * pinned hero (`hero-era`) and falls back to the legacy Direction B
 * `hero`, so homepages that have not added the new block yet keep
 * rendering their old hero.
 *
 * ERA port (Phase 3, 2026-12-05): the Find & Trust sections land in
 * plan order — reasons, trust accordion + leadership strip, quote +
 * Who We Are — directly after Featured. The interim placeholders
 * (leadership, intro) stay wired for now: the trust strip shows the
 * board only while the leadership section shows all groups, and the
 * quote intro is a short pointer while the intro is the full company
 * introduction. Retiring them is a Phase 5 call, once the full
 * section map lands.
 *
 * ERA port (Phase 4, 2026-12-05): the Dream sections land in plan
 * order — location, master plan, amenities, interior, architecture —
 * directly after the quote. The Project Map is merged into Location:
 * the location section renders the published projects that carry
 * coordinates as its final panel, and a standalone `project_map`
 * block is now only a fallback — it renders the map alone as the
 * Location section when no `location` block exists, and stays
 * dormant otherwise (it is still a section type, so it never
 * renders as an appendage).
 *
 * ERA port (Phase 5, 2026-12-05): the interim placeholders retire —
 * leadership, intro, history and what_we_do leave the registry, so
 * the homepage is the plan's 12 sections + 2 slim strips and nothing
 * else. Their types are listed in RETIRED_TYPES: a retired block must
 * NOT resurface as an appended one-off (the resolve() fallback
 * appends any enabled block whose type is not a section type, and a
 * retired type would otherwise come straight back). DB rows stay —
 * unregistering only, never deleting data. The closing section is
 * renamed contact → cta: the Final CTA block, with the enquiry form
 * still as its fallback if an editor adds one. Retiring the
 * leadership_grid section also retires its contradictory empty state
 * ("Board and executive records appear here once they are verified
 * and published") while the trust strip above already shows the
 * board — and retiring the intro removes the last homepage carrier
 * of the unverified "Do good" quote.
 *
 * Clean rebuild (2026-12-05): the company intro returns as a fixed
 * section — `intro-era`, the ERA rendering of the same verified
 * introduction — directly after Search, before Featured. The legacy
 * `company_intro` type stays in RETIRED_TYPES: its blade, block and
 * database row are untouched and stay usable on other pages until
 * HASAN deletes them; only the new type renders on the homepage.
 *
 * Quote retirement (2026-12-06, HASAN): the standalone Quote & Who
 * We Are section leaves the homepage — it duplicated the Trust
 * leader (same person, same words, back to back). Its premium dark
 * navy design now lives in the Trust leader itself (the MD messaging
 * block below the accordion), and the quote + description are
 * CMS-driven fields on the Trust block. The `quote-era` type leaves
 * the registry and joins RETIRED_TYPES, so a quote-era row renders
 * nowhere on the homepage; the block type, blade and database rows
 * stay untouched and usable on other pages.
 *
 * Location retirement (2026-12-06, HASAN): the Location section
 * leaves the homepage for now ("apatoto bad dao") — its information
 * is already covered by the Featured project cards (each shows its
 * location) and the /projects page area filter, so it does not earn
 * its place on the homepage. Both the ERA horizontal-scroll
 * `location` type and the Google Maps `project_map` fallback leave
 * the registry and join RETIRED_TYPES, so neither renders on the
 * homepage; the block types, blades and database rows stay untouched
 * and usable on other pages.
 *
 * Project map return (2026-12-06, HASAN): the Google Maps section
 * comes back — every published project pinned on one map — but NOT
 * as the Location section. It is its own closing section, "All
 * project locations", directly before the Final CTA: the visitor
 * sees where the projects stand, then is asked to book a call.
 * Only `project_map` returns; the ERA horizontal-scroll `location`
 * type stays retired.
 *
 * Landmarks (2026-12-06, HASAN): a full-bleed showcase of Borak's
 * renowned landmarks — the Westin Dhaka and the Unique Trade Centre
 * — as a click-driven slider directly after Trust and before
 * Architecture. Landmarks are for SHOWING, not selling, so they sit
 * outside the for-sale project listing: Trust proves credibility,
 * Landmarks show the proof, Architecture continues the design story.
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
     * The homepage's hero section, if it is enabled — the layout uses it
     * to decide whether the header overlays the hero image. Resolved by
     * type, not by editor position, so dragging another block above the
     * hero can no longer break the overlay.
     */
    public static function heroBlock(Page $page, ?Collection $blocks = null): ?PageBlock
    {
        $resolved = self::resolve($page, $blocks);

        return $resolved->first(
            fn (PageBlock $block): bool => in_array($block->block_type, ['hero-era', 'hero'], true)
        );
    }

    /**
     * The fixed order in plain words, for the admin helper text.
     */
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
