<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Page templates
    |--------------------------------------------------------------------------
    |
    | Templates are rendering boundaries, not content. Each key maps to a
    | Blade view in `resources/views/pages/templates`. Keep this list small
    | until the Visual Page Builder introduces richer layouts.
    |
    */

    'templates' => [
        'default' => 'Default',
        'full-width' => 'Full width',
        'blocks' => 'Blocks',
        'home' => 'Homepage',
    ],

    'default_template' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Homepage
    |--------------------------------------------------------------------------
    |
    | The published page with this slug is served at `/` using the
    | developer-controlled `home` template. The slug stays out of the
    | reserved list so it can be created in the CMS, but the catch-all route
    | never serves it at `/home`; `/` is the single canonical address.
    |
    */

    'home_slug' => 'home',

    /*
    |--------------------------------------------------------------------------
    | Reserved slugs
    |--------------------------------------------------------------------------
    |
    | Public pages may not claim paths that belong to the application or to
    | modules that will be introduced later. Validation and the public route
    | both enforce this list.
    |
    */

    'reserved_slugs' => [
        'accessibility',
        'admin',
        'api',
        'buyers',
        'careers',
        'company',
        'contact',
        'cookies',
        'download',
        'governance',
        'investors',
        'lands',
        'landowners',
        'livewire',
        'login',
        'logout',
        'media',
        'news',
        'password-reset',
        'privacy',
        'projects',
        'register',
        'robots',
        'search',
        'sitemap',
        'storage',
        'terms',
        'up',
    ],

    /*
    |--------------------------------------------------------------------------
    | Visual Editor limits
    |--------------------------------------------------------------------------
    |
    | Constraints for nested block documents managed by the Visual Editor.
    | These are enforced by PageDocumentValidator on every save.
    */

    'visual_editor' => [
        'max_nesting_depth' => 6,
        'max_total_nodes' => 200,
    ],
];
