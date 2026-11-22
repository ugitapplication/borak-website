# BORAK Real Estate Ltd. — Corporate Website & CMS

Corporate website and content management system for **Borak Real Estate Ltd.
(BORAK)**, a public limited real-estate company in Bangladesh. The site is
fully dynamic: every page, project, menu item, document and setting is managed
from the Filament admin panel — no content is hard-coded in views.

## Stack

- PHP ^8.3 (see the version note below), Laravel 13, Filament 5, Livewire 4,
  TailwindCSS 4, Vite 8
- Spatie Laravel Permission (roles & permissions), Intervention Image
- React 19 + TypeScript visual page builder (in `resources/js/visual-editor`)
- PHPUnit 12 for tests, Laravel Pint for code style

> **PHP version note (Phase 0, 2026-11-22):** `composer.json` requires PHP
> `^8.3` and `AGENTS.md` states PHP 8.5, but the committed `composer.lock`
> resolves Symfony 8.1 packages that require PHP **>= 8.4.1** (they use PHP
> 8.4 property hooks). On PHP 8.3 the application does **not** boot
> (`symfony/http-foundation` fails to parse). Run this project on PHP 8.4
> or 8.5. Do not downgrade the lock file to fit PHP 8.3 without approval —
> that is a dependency change.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed
npm install
npm run build
php artisan serve
```

Admin panel: `/admin`. Seeders create the initial project categories, the
primary/footer navigation, the homepage, the company profile and the roles
(`super_admin`, `administrator`, `content_manager`, `editor`, `viewer`).

## Content model

- **Pages** — CMS pages (HTML or block content), templates, reserved slugs,
  draft / scheduled / published lifecycle, review + revision history,
  maker-checker on publish.
- **Projects** — categories (CMS-managed), status, At A Glance fields,
  gallery / floor plans / brochures, construction progress, SEO fields.
  Seeded from the old site's `projects.html` as **drafts only** — see
  `database/seeders/OldSiteProjectSeeder.php`.
- **Navigation** — database-backed header/footer menus. Every item has an
  Active/Inactive toggle; inactive items never appear publicly. Sub-menus
  (up to two levels) are added by choosing a parent item in admin.
- **Media library** — public/private disks, variants, deletion protection.
- **Company profile & leadership**, **settings & offices**, **redirects**.

Duplicating a page (Pages → Duplicate) deep-copies its design and blocks
into a new Draft with a new slug, ready to edit in the visual editor.

## Tests

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent   # after PHP changes
```

Tests live in `tests/Feature` (PHPUnit). Run them on PHP 8.4+ (see above).

## Docs

- `docs/CONTENT_PACK.md` — what content is still needed, who supplies it
- `docs/REDIRECT_MAP.md` — redirect map from the old static site
- `docs/HERO_DIRECTIONS.md` — homepage hero directions for management review
- `~/workspace/borak-website-implementation-plan.md` — the phased
  implementation plan (audit + Phases 0–6); `docs/P0.18_*` is the earlier
  corporate benchmark audit it builds on
- `MEDIA_LIBRARY.md`, `P0.3_IMPLEMENTATION_REPORT.md`, `PROJECT_REPORT.md`

## Deployment

No production deploy is part of Phase 0. Cutover (DNS, 301 redirects,
Search Console) is Phase 6 of the plan and needs the hosting/DNS owner
confirmed first.
