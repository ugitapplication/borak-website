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
    ],

    'default_template' => 'default',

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
        'admin',
        'api',
        'careers',
        'contact',
        'login',
        'logout',
        'livewire',
        'password-reset',
        'projects',
        'register',
        'robots',
        'sitemap',
        'storage',
        'up',
    ],

];
