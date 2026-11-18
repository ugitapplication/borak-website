<?php

namespace Tests\Feature\DesignSystem;

use Tests\TestCase;

/**
 * Guards the P0.14.1 font centralization: the Filament panel registers its
 * families from config/design-system.php, while public and admin CSS both
 * consume the shared tokens.css / fonts.css pair. The three sources must
 * name the same two families.
 */
class FontConsistencyTest extends TestCase
{
    /**
     * @return array<int, array{string, string}>
     */
    private static function entryPoints(): array
    {
        return [
            ['public stylesheet', base_path('resources/css/app.css')],
            ['admin theme', base_path('resources/css/filament/admin/theme.css')],
        ];
    }

    public function test_the_css_tokens_declare_the_families_from_the_php_config(): void
    {
        $tokens = (string) file_get_contents(base_path('resources/css/design-system/tokens.css'));

        $sans = (string) config('design-system.fonts.sans');
        $serif = (string) config('design-system.fonts.serif');

        $this->assertStringContainsString("--font-sans: '{$sans}'", $tokens);
        $this->assertStringContainsString("--font-serif: '{$serif}'", $tokens);
    }

    public function test_the_self_hosted_font_faces_declare_exactly_the_configured_families(): void
    {
        $fonts = (string) file_get_contents(base_path('resources/css/design-system/fonts.css'));

        preg_match_all('/font-family:\s*\'([^\']+)\'/', $fonts, $matches);

        $declared = array_unique($matches[1]);
        sort($declared);

        $expected = [
            (string) config('design-system.fonts.sans'),
            (string) config('design-system.fonts.serif'),
        ];
        sort($expected);

        $this->assertSame($expected, $declared);
    }

    public function test_public_and_admin_entrypoints_import_the_shared_design_system(): void
    {
        foreach (self::entryPoints() as [$label, $path]) {
            $css = (string) file_get_contents($path);

            $this->assertStringContainsString('design-system/tokens.css', $css, "{$label} must import the shared tokens");
            $this->assertStringContainsString('design-system/fonts.css', $css, "{$label} must import the shared font faces");
        }
    }

    public function test_no_remote_font_hosts_are_referenced_anywhere_in_the_design_system(): void
    {
        foreach (['app.css', 'filament/admin/theme.css', 'design-system/tokens.css', 'design-system/fonts.css', 'design-system/motion.css'] as $relative) {
            $css = (string) file_get_contents(base_path('resources/css/'.$relative));

            $this->assertDoesNotMatchRegularExpression(
                '/fonts\.(googleapis|gstatic|bunny|cdnfonts)|cdn\.jsdelivr|use\.typekit/i',
                $css,
                $relative.' must not reference remote font hosts',
            );
        }
    }

    public function test_the_filament_panel_reads_families_from_the_shared_config(): void
    {
        $provider = (string) file_get_contents(base_path('app/Providers/Filament/AdminPanelProvider.php'));

        $this->assertStringContainsString("config('design-system.fonts.sans')", $provider);
        $this->assertStringContainsString("config('design-system.fonts.serif')", $provider);
        $this->assertStringNotContainsString("'Instrument Sans'", $provider);
        $this->assertStringNotContainsString("'Instrument Serif'", $provider);
    }
}
