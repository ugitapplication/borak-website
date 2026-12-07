<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Homepage arch wipe (ERA): every major homepage section rises with a
 * dome that flattens as it arrives. Two drivers, per the clone's
 * Benefits curve — pinned sections (Reasons, Location, Amenities)
 * keep the full dome while they rise and flatten over the first 30%
 * of their pin; plain sections flatten as their top travels into
 * view. The dome is 7.5rem deep on desktop and mobile — the depth
 * must not exceed the -7.5rem overlap, or the page background shows
 * through the dome's corners as a white triangle. The -7.5rem
 * overlap lets it read against the previous section.
 */
class HomepageArchWipeTest extends TestCase
{
    public function test_arch_rule_is_scoped_to_the_homepage_with_desktop_and_mobile_depth(): void
    {
        $motion = (string) file_get_contents(base_path('resources/css/design-system/motion.css'));

        $this->assertStringContainsString('.page--home [data-arch]', $motion);
        $this->assertStringContainsString('margin-top: -7.5rem', $motion);
        $this->assertStringNotContainsString('calc(var(--arch) * 12.5rem)', $motion);
        $this->assertStringContainsString('@media (max-width: 768px)', $motion);
        $this->assertStringContainsString('calc(var(--arch) * 7.5rem)', $motion);
    }

    public function test_arch_updater_drives_pinned_sections_by_pin_progress_and_plain_sections_by_entry(): void
    {
        $appJs = (string) file_get_contents(base_path('resources/js/app.js'));

        $this->assertStringContainsString("document.querySelectorAll('.page--home [data-arch]')", $appJs);
        // Pinned sections: full dome while rising, flat after the first
        // 30% of the pin — the clone's Benefits curve.
        $this->assertStringContainsString("hasAttribute('data-pinned-progress')", $appJs);
        $this->assertStringContainsString('p / 0.3', $appJs);
        // Plain sections: flatten as the top travels into view.
        $this->assertStringContainsString('(viewportHeight - rect.top) / (viewportHeight * 0.85)', $appJs);
    }

    public function test_arch_attributes_are_present_on_the_homepage_sections(): void
    {
        $blades = [
            'project-grid',
            'reasons',
            'trust',
            'quote-era',
            'location',
            'masterplan',
            'amenities',
            'interior',
            'architecture',
            'doors',
        ];

        foreach ($blades as $blade) {
            $content = (string) file_get_contents(base_path("resources/views/pages/blocks/{$blade}.blade.php"));
            $this->assertStringContainsString('data-arch', $content, "Missing data-arch in {$blade}.blade.php");
        }

        // The old static permanent dome is gone: interior and
        // architecture no longer carry era-arch.
        $interior = (string) file_get_contents(base_path('resources/views/pages/blocks/interior.blade.php'));
        $architecture = (string) file_get_contents(base_path('resources/views/pages/blocks/architecture.blade.php'));
        $this->assertStringNotContainsString('era-arch', $interior);
        $this->assertStringNotContainsString('era-arch', $architecture);

        // Doors keeps its centred eyebrow clear of the deeper dome:
        // the section's top padding (160px desktop, 96px mobile)
        // clears the 120px arch overlap, and the search strip keeps
        // bottom room so the intro dome's overlap never covers the
        // form — pb-40 since 2026-12-05 (160px minus the 120px
        // overlap = 40px of navy below the pill, matching the 40px
        // above it).
        $doors = (string) file_get_contents(base_path('resources/views/pages/blocks/doors.blade.php'));
        $this->assertStringContainsString('md:py-40', $doors);
        $search = (string) file_get_contents(base_path('resources/views/pages/blocks/property-search.blade.php'));
        $this->assertStringContainsString('pb-40', $search);
    }
}
