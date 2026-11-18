<?php

/*
 * BORAK design-system selection — canonical PHP-side source.
 *
 * Font *family names* for the PHP side (Filament panel registration) live
 * here so AdminPanelProvider never hardcodes them. The CSS side consumes
 * the same names through resources/css/design-system/tokens.css, which is
 * the canonical styling source for the Public Website; keep the two in
 * sync — tests/Feature/DesignSystem/FontConsistencyTest enforces it.
 *
 * Font *asset* management (self-hosted faces, /public/fonts/borak) is a
 * separate concern and lives in resources/css/design-system/fonts.css.
 */

return [
    'fonts' => [
        'sans' => 'Instrument Sans',
        'serif' => 'Instrument Serif',
    ],
];
