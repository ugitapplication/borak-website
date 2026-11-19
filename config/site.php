<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site identity
    |--------------------------------------------------------------------------
    |
    | Public site presentation is developer-controlled. Values here are the
    | single source for the header, footer and (from P0.5.3) default metadata.
    | Set `logo` to a public asset path once the real BORAK mark is supplied;
    | until then the header renders the site name as a text wordmark.
    |
    */

    'name' => 'BORAK',

    'tagline' => 'Real estate development in Bangladesh.',

    'logo' => null,

    /*
    |--------------------------------------------------------------------------
    | Navigation
    |--------------------------------------------------------------------------
    |
    | Public menus are database-backed and managed in the admin panel under
    | Content → Navigation. `config/site.php` intentionally holds no menu
    | items so there is a single source of truth.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Contact details
    |--------------------------------------------------------------------------
    |
    | Intentionally unset: no verified BORAK contact information exists in the
    | project yet. The footer only renders the entries that are filled in.
    |
    */

    'contact' => [
        'phone' => null,
        'email' => null,
        'address' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Social links
    |--------------------------------------------------------------------------
    |
    | Each entry: ['label' => 'LinkedIn', 'url' => 'https://...'].
    | No accounts are configured until verified BORAK profiles are supplied.
    |
    */

    'social' => [],

    /*
    |--------------------------------------------------------------------------
    | Investor relations status
    |--------------------------------------------------------------------------
    |
    | The single approved public wording for the IPO status. It is rendered
    | only in the footer's investor context until dedicated IR pages exist.
    | Additional regulatory disclaimers remain a legal/company-secretary
    | responsibility, not a content-editing decision.
    |
    */

    'ipo_status' => 'IPO application/preparation is in progress.',

    /*
    |--------------------------------------------------------------------------
    | Header utility navigation
    |--------------------------------------------------------------------------
    |
    | Optional secondary links shown above the primary menu. Each entry names
    | a route; it renders only when that route exists, so no dead link is
    | ever shown. Search is intentionally absent until a real search module
    | is implemented.
    |
    */

    'utility_navigation' => [
        'investors' => [
            'label' => 'Investor Relations',
            'route' => 'investors.index',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Copyright
    |--------------------------------------------------------------------------
    |
    | `:year` is replaced at render time so cached configuration stays correct.
    |
    */

    'copyright' => '© :year BORAK. All rights reserved.',

    /*
    |--------------------------------------------------------------------------
    | Default metadata
    |--------------------------------------------------------------------------
    |
    | Reserved for the P0.5.3 SEO boundary. Page-level metadata still takes
    | precedence and current rendering behaviour is unchanged in this phase.
    |
    */

    'seo' => [
        'title' => 'BORAK',
        'description' => null,
    ],

];
