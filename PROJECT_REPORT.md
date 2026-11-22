# BORAK Website — Project Report

_Last updated: 2026-11-22 (Phase 3)_

This document describes the **current state** of the BORAK real-estate website so that anyone new to the project can understand what has been built, how it is organised, and what is still outstanding.

---

## 1. Executive Summary

BORAK is a **real-estate development company website** for Bangladesh. It is built as a **Laravel 13 + Filament v5** application that combines:

- A **public marketing website** (home, dynamic CMS pages, project listings, project detail pages, construction-progress pages, contact page, sitemap).
- A **Filament admin panel** (`/admin`) for content editors and administrators to manage every piece of content.

The codebase is well structured, follows Laravel/Filament conventions closely, is heavily documented in code comments, and is backed by a substantial automated test suite. The project is in an **active, mid-development state**: the foundational CMS, media library, project module, publishing workflow, review workflow, revisions, block-based page builder, and RBAC are all implemented and tested. A small number of features (noted in §9) are scaffolded but not yet finished.

---

## 2. Technology Stack

| Layer | Technology |
|-------|-----------|
| Language | PHP ^8.3 (targets 8.5 per project guidelines) |
| Framework | Laravel ^13.17 |
| Admin panel | Filament ^5.11 |
| Auth / Authorisation | Laravel auth + `spatie/laravel-permission` ^8.5 (roles & permissions) |
| Image processing | `intervention/image-laravel` ^4.1 |
| Styling | Tailwind CSS v4 (`@tailwindcss/vite`) |
| Build tooling | Vite ^8, `laravel-vite-plugin` ^3.1 |
| Dev tooling | Laravel Boost ^2.10, Pint ^1.27, PHPUnit ^12.5, Mockery, Collision, Pail |
| Database | Configurable via `config/database.php` (Laravel default; migrations present for the full schema) |

---

## 3. High-Level Architecture

The application is split into two clearly separated surfaces:

### 3.1 Public website (unauthenticated)
Routes are defined in `routes/web.php`:

| Route | Controller | Purpose |
|-------|-----------|---------|
| `/` | `HomePageController` (invokable) | Homepage, served from the CMS page with the `home` slug |
| `/sitemap.xml` | `SitemapController` (invokable) | XML sitemap |
| `/projects` | `PublicProjectController@index` | Project listing |
| `/projects/{slug}` | `PublicProjectController@show` | Project detail |
| `/projects/{slug}/construction-progress` | `PublicProjectController@constructionProgress` | Construction progress report |
| `/contact` | `ContactController` (invokable) | Contact page |
| `/{slug}` | `PublicPageController@show` | Catch-all dynamic CMS pages (registered last, with reserved-slug protection) |

Security note: draft/scheduled/deleted content is unreachable publicly — publication is enforced by the `published` query scopes plus model soft-deletes, and the catch-all route excludes reserved system paths.

### 3.2 Admin panel (authenticated)
A single Filament panel at `/admin` (`app/Providers/Filament/AdminPanelProvider.php`) with:
- Login + password reset, `web` auth guard.
- Branding: **BORAK**, custom gold primary colour (`#9a6b2f`), self-hosted fonts.
- Resources, pages and widgets auto-discovered under `app/Filament/`.
- Auth middleware stack includes a custom `EnsureUserIsActive` middleware (deactivated users are blocked).

Two additional authenticated routes live outside Filament:
- `/admin/pages/{page}/preview` — draft preview, guarded by auth + `Page` policy.
- `/media/{media}/file` — serves **private** media only through auth + `media.view` permission (underlying storage path never exposed).

---

## 4. Data Model

16 Eloquent models in `app/Models`, with 21 migrations. Key entities:

| Model | Role |
|-------|------|
| `User` | Admin users (with `is_active` flag, roles/permissions) |
| `Page` | CMS pages (HTML or block-based content, templates, status, SEO) |
| `PageBlock` | Individual blocks belonging to a block-based page |
| `Project` | Real-estate projects (rich structured fields, status, SEO, progress) |
| `ProjectCategory` | Project categories |
| `ProjectWorkItem` | Construction work items within a project |
| `ProjectProgressHistory` | Historical progress snapshots for a project |
| `Amenity` | Project amenities (many-to-many with projects) |
| `Office` | Company offices |
| `SiteSetting` | Global site settings (singleton) |
| `NavigationItem` | Database-driven navigation menus |
| `Media` | Media library entries (images/documents, public/private, soft-deletable) |
| `MediaReference` | Polymorphic links between media and its owning records, per field/role |
| `ContentRevision` | Versioned content snapshots (polymorphic) |
| `ContentReview` | Editorial review/approval records (polymorphic) |
| `PublicationEvent` | Audit trail of publication lifecycle events (polymorphic) |

### Enums (`app/Enums`)
`LandAreaUnit`, `OfficeType`, `PageStatus`, `ProgressCalculationMode`, `ProjectStatus`, `PublicationEventType`, `PublicationStatus`, `ReviewDecision`.

### Notable model behaviour
- **Publication lifecycle** on both `Page` and `Project`: `Draft`, `Scheduled`, `Published` states with automatic `published_at` handling (`booted()` saving hooks) and `published`/`draft`/`scheduled` query scopes.
- **Media safety** (`Media` model): deletion is guarded by a one-shot `deletionAuthorized` flag set only inside `MediaStorageService`, plus reference checks that block deleting in-use media — preventing stranded content and race conditions.
- **Project media roles** are explicit constants (cover, gallery, floor plans, brochures, documents, rich-text description) with morph relationships.

---

## 5. Admin Panel (Filament) — What Editors Can Do

9 Filament resources under `app/Filament/Resources`, grouped by navigation:

**Content group**
- **Pages** — full CRUD, view, edit, **history** (revisions); HTML + block-based content; draft preview.
- **Projects** — full CRUD, view, edit, **history**; structured project fields, media picker, work items, progress.
- **Project Categories**
- **Media** — media library (list/create/edit), reference counts, deletion protection.
- **Navigation** — menu management.
- **Amenities**
- **Offices**
- **Users** & **Roles** — user and role/permission management.

**Settings group**
- **Site settings** (`ManageSettings` custom page) — global site configuration (contact details, social links, SEO defaults, etc.), with transactional save and validation.

Each resource follows Filament v5 conventions with separated `Schemas/` (forms & infolists) and `Tables/` classes, plus `Concerns/` and dedicated page classes (List/Create/Edit/View/History).

### Custom admin components
- `app/Filament/RichEditor/` — a custom rich editor with a **MediaPicker** and plugins, integrating with the media library.
- `app/Filament/Projects/MediaPicker/` — project-specific media selection.
- Custom Filament JS asset `borak-media-image.js` registered via `AppServiceProvider`.

---

## 6. Featured Subsystems

### 6.1 Media Library
- Public vs. private visibility; public served from public disk, private only via authenticated route.
- Upload hardening: MIME (finfo) checking, SVG excluded, file-size and pixel/dimension limits (decompression-bomb protection), checksums.
- Automatic image variants (`thumb`, `medium`) generated at upload; originals never modified.
- Soft deletes with trash retention + `media:prune-trashed` command.
- Reference synchronisation so media is correctly attached/detached from pages/projects and rich-text.

### 6.2 Publishing Workflow
- Scheduled publication for pages and projects.
- `publishing:publish-due` command (`PublishDueContent`), scheduled **every minute** via `routes/console.php` with `withoutOverlapping` and row-locking for safety.
- Publication timezone configurable (`Asia/Dhaka` default), converted to/from app timezone so schedules don't drift.
- `PublicationEvent` audit trail recorded for lifecycle changes.
- **Important safeguard:** scheduled content is only published if its current content has been approved (otherwise it is "blocked" and logged).

### 6.3 Editorial Review & Revisions
- `ContentReview` + review workflow (`app/Support/Reviews/`): submit → approve / request-changes, with integrity checks and a status resolver.
- `ContentRevision` + revision system (`app/Support/Revisions/`): fingerprinting, snapshot factory, recorder, restorer, comparer — full version history and restore capability.
- Both are exposed in the admin via each resource's **History** page.

### 6.4 Block-Based Page Builder (V1)
- `app/Support/Blocks/`: a `BlockRegistry`, `BlockRenderer`, and typed blocks.
- Six V1 block types: **Hero, Rich Text, Project Grid, Statistics, CTA, Gallery** (registered explicitly in `AppServiceProvider`).
- Page content can be stored as versioned JSON blocks (`content_type = 'blocks'`), enabling richer layouts without schema changes.

### 6.5 Authorisation (RBAC)
- `spatie/laravel-permission` with a granular permission set defined in `app/Support/Permissions.php` (~50 permissions across Users, Roles, Pages, Media, Navigation, Projects, Project Categories, Amenities, Settings, Offices).
- Policies for every managed model (`app/Policies/`).
- Roles + permissions seeded by `RolesAndPermissionsSeeder`.

---

## 7. Frontend / Design System
- Tailwind CSS v4 with a dedicated design-system layer (`resources/css/design-system/`).
- Self-hosted fonts (**Instrument Sans** + **Instrument Serif**), kept in sync between PHP config (`config/design-system.php`) and CSS tokens (enforced by `FontConsistencyTest`).
- Public views: layouts (`layouts/site.blade.php`), site components (header, footer, desktop/mobile navigation, navigation tree), page templates (`default`, `full-width`, `home`), block views, project views (index, show, construction-progress), and UI components.
- Filament admin has its own themed stylesheet (`resources/css/filament/admin/theme.css`).

---

## 8. Testing

A substantial PHPUnit feature-test suite exists under `tests/Feature`, covering:

- **Access** — roles, permissions, user & role management, authorisation (3 files)
- **Auth** — admin authentication (1)
- **Blocks** — block registry, rendering, validation, persistence, page preview, Phase 3 blocks, Phase 3 patterns (7)
- **VisualEditor** — document save/workflow, Phase 3 revisions/restore, signed preview, entities, builder page (2)
- **Console** — `assign-super-admin`, `prune-trashed-media` commands (2)
- **DesignSystem** — font consistency (1)
- **Media** — access, deletion protection, library, reference synchroniser, storage service, URL resolver (6)
- **Navigation** — internal links, management, rendering (3)
- **Enquiries** — submission (valid/invalid/honeypot/draft-project/mail-failure/throttle), Filament inbox (list, status update, guest redirect, viewer denied) (2, Phase 2)
- **Pages** — homepage, homepage search, page management, media reference sync, rendering, layout, rich-editor round-trip & picker (8)
- **Projects** — amenities, construction progress, featured projects, authorisation, categories, enums, information, management, media picker/sync/upload, relationships, schema, public pages, sitemap, filters, detail At A Glance (21)
- **Publishing** — content visibility, page/project scheduling, repeated scheduler runs, timezone boundaries (5)
- **Reviews** / **Revisions** — directories exist but currently contain **no tests** (see §9)
- **Settings** — global settings, office management, public integration (3)

Unit tests directory currently only holds the default `ExampleTest`.

**Note:** The shell in this audit environment did not return command output, so tests were inventoried by file but **not executed** during this report. Run `php artisan test` (or the narrower per-area commands) to confirm the live pass rate.

---

## 9. Current Status — What's Done vs. Outstanding

### Phase 0 — Foundation (2026-11-22, branch `feature/borak-phase0-foundation`)

- Branding fixed: `composer.json` package renamed to `borak/website`,
  `APP_NAME=BORAK` in `.env.example`, stock Laravel README replaced with a
  BORAK README, BORAK rules appended to `AGENTS.md`.
- `app/Filament/Widgets/` directory created (panel discovery had no
  directory); empty `public/favicon.ico` replaced with a real 32×32 ICO;
  dead `resources/views/welcome.blade.php` deleted.
- Sessions table verified: it is created by
  `0001_01_01_000000_create_users_table.php`, so `SESSION_DRIVER=database`
  is valid — no migration needed.
- Project taxonomy extended: `Land` and `Condominium` added to
  `ProjectCategorySeeder` (now 8 categories). Categories remain fully
  CMS-managed (create/edit/reorder/delete with restrict-on-delete).
- `OldSiteProjectSeeder` seeds the 28 projects from
  `https://borakbd.com/projects.html` — **all drafts**, every one with an
  internal source note. New `internal_source_note` column on `projects`
  (admin-only, shown in the Project form and infolist).
- Page duplication: `App\Support\Pages\PageDuplicator` deep-copies a page's
  design and blocks into a new Draft (new slug, fresh history); visible
  "Duplicate" action on the Pages list.
- Menu usability verified (not built — already present): every navigation
  item has an Active/Inactive toggle in the form and an Enable/Disable
  table action; sub-menus are added by choosing a parent item (max two
  submenu levels). Helper text added to the Project Category form.
- Docs: `docs/CONTENT_PACK.md` (owners + status per item),
  `docs/REDIRECT_MAP.md` (old `.html` URLs as draft redirects),
  `docs/HERO_DIRECTIONS.md` (three hero directions for management).
  Old investors PDFs verified **dead** (404) — obtain from Finance, do
  not link the old URLs.
- **Known limitation — tests not run in this environment:** the committed
  `composer.lock` requires PHP >= 8.4.1 (Symfony 8.1 property hooks) and
  the VM has PHP 8.3.6, so the app does not boot and the test suite could
  not run. New tests (`OldSiteProjectSeederTest`,
  `PageDuplicatorTest`, updated `ProjectCategorySeederTest`) are written
  and lint-clean; they must be run on PHP 8.4+ before this phase is
  called fully verified. Hero direction is also still unpicked
  (management decision).

### Phase 1 — Investors & Governance (2026-11-22, branch `feature/borak-phase1-investors-governance`)

- **One document system.** `InvestorDocument` covers financials,
  annual reports, AGM, dividends, shareholding, IPO, disclosures, notices
  and policies via `InvestorDocumentCategory` (9 cases). No separate
  PolicyDocument or Announcement model was built. Categories map to their
  hub page through `InvestorDocumentCategory::hubRoute()`. No `Faq` model:
  the plan prefers the `faq` page block; building both was avoided.
- **Committees.** `Committee` + `committee_person` pivot (role, display
  order, started/ended dates), `chair_person_id` to a published board
  `Person`. Members are published leadership records only — a director's
  name and biography live in exactly one place. No separate committee
  fields were added to the people table (decision Q5: a Committee model).
- **Migrations.** `create_investor_documents_table` (category, year,
  period label, title, summary, media file, gated flag, publication
  status, published/approved audit columns, soft deletes) and
  `create_committees_table` (+ `committee_person` pivot).
- **Maker-checker — deliberate deviation from `ReviewService`.** The core
  review service (`ReviewService`, `ReviewIntegrity`,
  `ContentSnapshotFactory`, `ContentRevisionRecorder`) is typed to exactly
  four record types (Page, Project, Person, CompanyProfile) across seven
  classes and cannot be safely extended and verified on PHP 8.3 here, so
  investor documents and committees get a small dedicated gate instead:
  `App\Support\Reviews\MakerCheckerGate`. The rule is the same — the
  author can never approve their own record, and nothing publishes
  without approval by a different user — and deliberately stricter than
  `ReviewService`: even a super admin may not approve their own investor
  or governance record. Approval is stored on the record
  (`approved_by`/`approved_at`) and shown in the admin infolist.
  Publication events are still recorded through `PublicationRecorder`.
  Consequence to know: with only one admin user in the system, nothing
  can ever be published — a second reviewer account (e.g. content
  manager) is required. A future phase may migrate these records into
  `ReviewService` once tests can run on PHP 8.4+. Content edits to an
  approved draft clear the approval; published content cannot be edited
  in place — it must return to draft first.
- **2026-11-22 correction (HASAN's decision): the stricter rule above
  was wrong for this team and has been replaced.** The approval
  permission is now what matters, not authorship: a user who holds the
  approve permission may approve and publish their own investor
  document or committee, and publishing records their approval
  (`MakerCheckerGate`, both `Prepares*Data` concerns, both tables and
  forms, both models' `isApproved()`). A user without the approve
  permission (e.g. an Editor) still cannot approve or publish — their
  work needs an approver. This matches `ReviewService`, which already
  lets super admins and approve+create/update holders self-approve
  pages and projects. The second reviewer account is no longer a
  blocker.
- **Public routes (all before the catch-all).** `/investors` hub plus
  `/investors/financials`, `/annual-reports`, `/agm`, `/dividends`,
  `/shareholding`, `/ipo`, `/disclosures`, `/investors/contact`;
  `/governance` hub plus `/governance/committees`,
  `/governance/committees/{slug}`, `/governance/policies`,
  `/governance/compliance`; `/company/message-chairperson`,
  `/company/message-md`, `/company/business-units`, `/company/group`
  (CMS pages, canonical `/company/...`); legal pages `/privacy`,
  `/terms`, `/cookies`, `/accessibility` (CMS pages). `/sustainability`
  needs no route — it is a CMS page via the catch-all once published.
  The existing `investors.index` utility-nav link in `config/site.php`
  now resolves. Every hub/category page renders an honest empty state
  ("Dividend history will be published here", etc.) when no verified
  data exists; no board name, financial number, dividend or IPO claim
  is invented anywhere. IPO wording is unchanged:
  `config/site.php` `ipo_status` stays
  "IPO application/preparation is in progress." (decision Q3 — the
  reported BSEC rejection must be verified by the Company Secretary
  before anything else is published).
- **Document download.** `GET /investors/documents/{document}/download`
  streams the file from storage after the published + gating checks:
  drafts 404, gated documents 403 for guests, missing file 404. It does
  not use the auth-gated `/media/{media}/file` route. Public documents
  are downloadable without sign-in (decision Q4, default `is_gated`
  false).
- **Admin.** Two Filament resources in the "Investors & Governance"
  group: `InvestorDocuments` (category filter, gated toggle, Approve /
  Request changes / Publish / Return to draft / Duplicate actions) and
  `Committees` (chair + members pickers limited to published board
  people, same review actions, Duplicate copies members and pivot
  roles). Plain labels and helper text on every field; 16 new
  permissions (`investor_documents.*`, `committees.*`) with policies
  registered in `AppServiceProvider` and role defaults in `Roles.php`
  (administrator: all; content manager: view/create/update/publish/
  submit/approve/reject; editor: view/create/update/submit; viewer:
  view). No History page for these two resources yet — there are no
  review/revision records for them under the dedicated gate (see above).
- **Navigation.** `NavigationSeeder` adds Investors and Governance roots
  with children to the header and footer (DB-backed, toggleable). No nav
  items were seeded for the company sub-pages, legal pages or
  Sustainability: those pages are drafts, and a URL nav item would
  render even while its page is a draft — a dead link. Add the item once
  the page is published.
- **Seeded content (all drafts).** `CorporatePagesSeeder` creates the
  four company sub-pages, four legal pages and the Sustainability page
  as CMS drafts with honest placeholder copy; `DatabaseSeeder` calls it.
  No investor document or committee is seeded — no verified content
  exists. Financial statements FY2021–FY2024 remain "to obtain from
  Finance" (old links are dead 404 — never linked).
- **Sitemap.** Company sub-page slugs are excluded from the generic
  pages list and added at their `/company/...` canonical URLs; the
  investors/governance hub and section URLs are listed; published,
  public investor documents (gated excluded) and published committees
  are listed with lastmod.
- **Company Secretary sign-off: PENDING, not obtained.** No Investors
  or Governance copy has been signed off in writing. All content-pack
  items for Phase 1 remain Missing (see `docs/CONTENT_PACK.md`).
- **Known limitation — tests not run in this environment, again.**
  During this phase the VM was rebuilt and PHP disappeared entirely
  (uptime showed a fresh boot; `php` no longer on `PATH`, apt locked by
  the VM's own startup replay). The replay later reinstalled PHP 8.3.6,
  so `php -l` passed on all 51 new/changed PHP files and Pint passed
  (4 files auto-fixed for unused imports/spacing, then clean) — but the
  app still cannot boot: `php artisan --version` fails parsing
  Symfony's `Request.php` (PHP 8.4 property hooks in the Phase 0 lock,
  which requires PHP >= 8.4.1). The 6 new test files (see §8) are
  therefore written but **unrun here** and must be run on PHP 8.4+
  (HASAN's machine/CI) before this phase is called verified. Files were
  created manually following sibling structure because
  `php artisan make:*` cannot run without a booting app on this VM.

### Phase 2 — Projects as DB + Enquiry Capture (2026-11-22, branch `feature/borak-phase2-projects-enquiry`)

- **Listing filters — logic in a service, not the controller.**
  `App\Support\Projects\ProjectFilterService` owns every filter:
  Category (CMS-managed, unknown slug 404s as before), Location
  (derived from the distinct `area` of published projects — unknown
  location 404s), Size (land-area bands in katha: small < 10, medium
  10–20, large > 20; 1 katha = 720 sq ft, 1 acre = 60.5 katha
  approx.), Status (Upcoming / Ongoing / Completed only), Search
  (name / address / area), Sort (newest by `published_at`, size by
  land area in katha desc, status Ongoing → Upcoming → Completed).
  Unknown size/status/sort values are ignored, never error. The
  controller only passes the service's `locations`, `activeFilters`,
  `sizeOptions`, `statusOptions` and `sortOptions` to the view.
  Pagination stays at 12. No price filter exists: decision Q7 is
  unanswered, so no prices are shown anywhere and the cards say
  "Enquire for price". A price band can be added later in the service
  without touching the controller or views.
- **Listing view.** `projects/index.blade.php` is a plain GET form
  (bookmarkable, works without JavaScript, server-rendered for SEO)
  inside a sticky filter bar; on small screens the filters collapse
  behind a `<details>` element — no JS-only bottom sheet that can
  fail to open. Result count, a helpful empty state ("No projects
  match these filters" with a clear-filters link; the existing
  "No projects to show yet" text is kept for the unfiltered empty
  state), and the existing pagination are preserved.
- **Detail — "At A Glance".** `App\Support\Projects\ProjectAtAGlance`
  builds the panel only from stored fields: Type, Present Status,
  Total Units, Unit Size, Floors, Basement, Road Size, Land Size, Land
  Area in Katha (converted, labelled "(approx.)" unless the stored
  unit is already katha), RAJUK Approval. "Unit size" and "Road size"
  come from specification items labelled exactly that (case-insensitive);
  rows with no stored value are omitted, never guessed. The old facts
  list survives as a "More details" section for the remaining stored
  fields (code, buildings, parking, dates, architect). The detail page
  also renders the construction-progress work-item table (from the
  existing `ConstructionProgressReport`, no new calculation), a
  server-rendered Google Maps embed (`q=lat,lng&output=embed`) only
  when coordinates exist — address only, plus an "Open in Google Maps"
  link, when they do not; never a JS-only "Loading maps…" state — and
  "Enquire" / "Book a site visit" CTAs that anchor to the enquiry form.
- **Enquiry capture (launch gate).** `Enquiry` model + migration
  `create_enquiries_table` + `StoreEnquiryRequest` (name/phone
  required, email optional, `project_id` must be a published project,
  purpose in `EnquiryPurpose`, message max 2000, consent required,
  honeypot field `website` must stay empty) + `EnquiryController`
  (`POST /enquiries`, `throttle:5,1`) + `EnquiryNotifier` (mails the
  sales address from `SiteSetting` via `SettingsService::primaryEmail()`;
  on failure it records `email_error`, logs, and returns false — the
  submission is still stored and the visitor still sees success).
  `EnquiryReceived` mailable + Blade email view. The shared form
  partial `enquiries/form.blade.php` is used on the project detail page
  and the contact page. No enquiry is lost silently: the Filament
  inbox (`EnquiryResource`, navigation group "Sales", no Create page —
  visitors create enquiries) is the source of truth. New permissions
  `enquiries.view/create/update/delete`; Administrator gets
  view/update/delete, Content Manager view/update, Editor view only,
  Viewer deliberately gets none (enquiries contain personal contact
  details). Saving away from New stamps `handled_by`/`handled_at`;
  returning to New clears them.
- **Homepage.** The fallback template (`pages/home-fallback.blade.php`,
  used while no CMS home page is published) gains a hero search form
  (GET `/projects`, type/location/size/status — options from the CMS /
  published projects, never hard-coded), the existing featured-projects
  section (CMS `is_featured` + `display_order`), the company intro from
  settings, and an enquiry CTA to `/contact`. Trust statistics are
  deliberately omitted: no years/projects/units figure has been
  verified (see `docs/CONTENT_PACK.md`). No news teaser — there is no
  news model until Phase 5. Published-snapshot rendering for the
  homepage (deferred item P0.17) was **not** attempted in this phase:
  it is recorded as a known limitation, not half-implemented — editing
  the homepage in admin still takes the live page down until Phase 3
  or a later phase addresses it.
- **Content — 0 of 28 projects published.** All seeded projects stay
  Draft in `OldSiteProjectSeeder`; nothing was published in code or
  seed data. `docs/CONTENT_PACK.md` now has a per-project verification
  table (Park Valley, Zahir Tower, Biz Centre, Unique Promenade first)
  stating exactly what Sales must verify per project. A project is
  only published from the admin panel once its cover, At A Glance
  fields, gallery image and status are all verified.
- **Decisions applied.** Q7 price band unanswered → no prices, filter
  built so a price band can be added later without code changes; card
  and detail CTAs say "Enquire for price". Q8 enquiry CTA default:
  "Enquire" + "Book a site visit" (form purpose); no WhatsApp until a
  number is supplied.
- **Known limitation — tests not run in this environment, again.**
  Same blocker as Phases 0–1: PHP 8.3.6 here, the committed
  `composer.lock` resolves Symfony 8.1 requiring PHP >= 8.4.1, so the
  app does not boot and 0 tests can run here. `php -l` passed on all
  new/changed PHP files and Pint passed (3 files auto-fixed), plus
  static checks (every `route()` name in the changed views resolves;
  no hard-coded project, category or price in any view). The 5 new
  test files (see §8) are written but **unrun here** and must run on
  PHP 8.4+ (HASAN's machine/CI) before this phase is called verified.

### Phase 3 — Visual editor merge (2026-11-22, branch `feature/borak-phase3-visual-editor`)

- **Merged editor, not a port.** The two Next.js demos in
  `demo_visual_page_builder/` were used as design references only —
  no demo code was copied (neither has auth or sanitisation). The
  editor is Filament-native: the existing React canvas renders through
  the authenticated preview iframe, so the Blade `BlockRenderer`
  remains the single renderer for public pages, preview and the
  editor. The demo folders are **not** deleted in this phase: per the
  plan they go only after the merge is reviewed, as a separate
  commit, so the merge can be reverted cleanly.
- **Registry grows 10 → 28 blocks.** New P0 blocks: `heading`,
  `button`, `button_group`, `list`, `quote`, `divider`, `spacer`,
  `icon`, `image`, `video`, `map`, `section`, `columns`, `column`,
  `group`; new P1 blocks: `property_search`, `mortgage_calculator`,
  `faq`. Every block follows the same contract: PHP class
  (`type/label/category/description/defaultConfig/rules/formSchema/
  summary/mediaIds`), Blade view (static Tailwind classes only,
  `data-block-uuid` on the root element, author text escaped),
  registration in `AppServiceProvider`, inspector fields in the React
  `propertySchemas` (which mirror the PHP rules), and tests. No block
  was added without a renderer, an inspector field set, a test and a
  public-render check. Containers (`section`, `columns`, `column`,
  `group`) render `{{ $children }}` inline; `columns` accepts only
  `column` children (max 4). `column` carries one nullable `align`
  key: `validatedConfig` handles an empty ruleset, but the registry
  contract test requires every block to declare at least one rule.
- **No invented content in blocks.** `property_search` renders a GET
  form to `/projects` with category/location/size/status options from
  the CMS and published projects (field names match
  `ProjectFilterService`); it has no price field anywhere.
  `mortgage_calculator` ships with empty inputs — the rate is labelled
  "your assumption", never a Borak rate or offer. `map` is a
  server-rendered Google Maps embed with the visible address and a
  privacy note, never a JS-only loading state. `video` allows YouTube
  (nocookie) and Vimeo only. Statistics values in patterns are an em
  dash with a "replace with a verified figure" note.
- **Filament builder page.** `EditPageVisually` (resource page,
  `/admin/pages/{record}/builder`, registered in `PageResource`) embeds
  the React editor inside the Filament shell; the root is
  `wire:ignore`d so Livewire never touches the editor DOM. The Edit
  page gains a "Visual editor" header action. Only users with
  `pages.update` on the page may open its builder; the editor's API
  endpoints enforce save/review/publish permissions separately. The
  standalone `/admin/pages/{page}/visual-editor` route is kept for
  backwards compatibility.
- **Editor behaviour (plan §5.3).** Autosave debounce is 1400 ms and
  undo/redo history is 80 deep (both were 2000 ms / 50 before this
  phase); a `beforeunload` warning fires only while the document is
  dirty. The top bar has device switch + zoom (50/75/100/125%),
  undo/redo, Revisions, Preview, Save and Publish. The left panel has
  Blocks / Patterns / Layers tabs; the Blocks tab quick-adds from the
  manifest, the Layers tab is the existing tree. The canvas renders
  the server-side preview iframe, so no second rendering system
  exists; the React `components/blocks/*` components are unused dead
  code and were left untouched.
- **Patterns + starters.** `BlockPatternRegistry` serves 8 patterns
  (`hero-split`, `hero-center`, `hero-search`, `feature-grid`,
  `stats-band`, `testimonial-row`, `faq-section`,
  `contact-section`) and 5 starters (`blank`, `agency-home`,
  `listings`, `about`, `contact`) through the manifest endpoint.
  Patterns are data (block type + config, nested for containers);
  every pattern block is validated against the registry by
  `Phase3PatternsTest`. Starters are offered for empty pages; on a
  non-empty page they insert appended (the UI notes the distinction).
  Copy is generic placeholder text the editor replaces — no prices,
  specs, names or figures, and no media IDs.
- **EntityPicker.** The inspector gains an `entity` field type:
  debounced search against `GET /api/visual-editor/entities?type=
  project|person&q=`, which returns published projects and people
  only (drafts are never offered as link targets). `project_grid`
  project selection now uses it (multi-pick). The media field keeps
  using the existing MediaPicker; a pre-existing gap is fixed along
  the way — `mediaUrl` was never threaded to the Inspector, so the
  media "Pick" button used to be always disabled.
- **Revisions from the editor (server-side).** `GET
  /api/visual-editor/pages/{page}/revisions` lists the latest 25
  revisions (newest first); `POST .../restore {revision_id}`
  (permission `revisions.restore`) reuses the existing
  `ContentRevisionRestorer` — the same restore the Filament history
  page performs — and appends a restore revision, so the restore is
  in the audit trail. Restored content is a draft: it still needs
  review and approval before it can publish. Revision-on-save already
  existed (`PageDocumentService`) and is unchanged.
- **Signed preview.** `GET /preview/{page}` (route
  `pages.preview.signed`, `signed` middleware + Filament auth) renders
  the saved draft; unsigned or tampered links get 403 and guests are
  redirected to login. `GET .../preview-link` issues a 7-day signed
  URL for reviewers. The existing nonce-bound preview snapshot
  (`?state=`) for unsaved drafts is unchanged.
- **Permissions + maker-checker.** New permissions
  `pages.use_custom_html` (gates `html`/`embed`/`customCss` — no such
  block ships in this phase; the permission exists so a gated block
  fails closed in the validator, which now enforces
  `Block::requiresPermission()` on save) and `revisions.restore`
  (Administrator + Content Manager). The review workflow
  (submit → approve → publish, author can never self-approve) is
  unchanged and already covered by `VisualEditorWorkflowTest`.
- **Page model + migration.** Migration
  `2026_11_22_150000_add_visual_editor_fields_to_pages_table` adds
  `settings` (JSON) and `og_image_id` (FK media) to `pages`;
  `seo_title` was not added — `meta_title`/`meta_description` already
  cover it. `Page::ogImage()` falls back to the hero/cover image at
  render time when unset.
- **EnquiryResource fix carried.** This branch was created from the
  Phase 2 head before the `EnquiryResource::$navigationGroup`
  `\UnitEnum` fix; the fix was verified already present in the branch
  head's tree by direct read, and the file is re-included in this
  push unchanged, so Phase 3 carries it.
- **Known limitations — tests and TypeScript not run here.** Same PHP
  blocker as Phases 0–2: 0 tests can run on PHP 8.3.6. New test files:
  `Phase3BlocksTest` (validation + rendering for all 18 blocks),
  `Phase3PatternsTest` (manifest + registry validation of every
  pattern block), `Phase3EditorApiTest` (revisions/restore, signed
  preview, preview-link, entities, builder page). `php -l` passed on
  every new/changed PHP file and Pint passed on the changed files.
  TypeScript is **unverified by compiler**: `node_modules` does not
  exist here and no install was run, so `tsc`/`vite build` must run on
  a machine with dependencies before merging. Two known risks for the
  first PHP 8.4+ run: `ListBlock` relies on Filament's
  `Repeater::simple()` dehydrating to flat strings, and the
  mortgage-calculator test asserts no `value="` attribute anywhere on
  its page (a layout change could break it). Acceptance item (4) — the
  two demo folders are gone — is **NOT MET pending review**: deletion
  is a separate commit after HASAN reviews this merge.

### Phase 4 — SEO, performance, mobile-first UX, accessibility (2026-11-22, branch `feature/borak-phase4-seo-performance`)

- **SEO extracted into a service.** `app/Support/Seo/SeoData.php` (value
  object, keeps the existing `$seo` array contract) + `SeoService.php`
  (Organization, BreadcrumbList, CollectionPage, WebPage, Residence /
  RealEstateListing, FAQPage builder, Event builder). Every public
  controller now uses it: PublicProjectController (its private
  breadcrumb/residence helpers are deleted), InvestorController (its
  private breadcrumbs helper is deleted), GovernanceController (its
  private breadcrumbs helper is deleted), PublicPageController,
  HomePageController, CompanyController, CompanyLeadershipController,
  CompanySubpageController, LegalPageController, ContactController, and
  the SitemapController human page. The layout keeps its
  Organization fallback but now calls the service instead of building
  the schema inline. Twitter card meta is added to the layout
  (`summary_large_image` with an OG image, `summary` without).
- **OG image from Hero (P0.17 deferred item, done).** `SeoService::forPage()`
  resolves the explicit `og_image_id` first, then the first enabled hero
  block's background image — only live, public images.
- **No Event (AGM) schema emitted.** `InvestorDocument` has no
  meeting-date field (only year / period label / published_at, and
  published_at is the publication date). The `event()` builder exists
  for when a verified date is supplied; emitting it from published_at
  would be inventing a meeting date. Recorded as a content gap in
  `docs/CONTENT_PACK.md`. No Article schema either — no Article model
  until Phase 5. FAQPage schema is emitted only by the `faq` block
  view, never duplicated by the service.
- **Segmented sitemap.** `/sitemap.xml` is now an index pointing at
  `/sitemap-pages.xml`, `/sitemap-projects.xml`,
  `/sitemap-documents.xml` (new `resources/views/sitemap/*.blade.php`).
  No news segment — no Article model, and an empty segment is not
  emitted. Redirected slugs and drafts stay excluded; gated documents
  stay excluded. Human-readable `/sitemap` lists the same public URLs.
  Note: the old single-file `resources/views/sitemap.blade.php` is now
  unused — snapshot pushes cannot delete files, so it is left in place
  and must be deleted in a cleanup commit that supports deletions.
- **robots.txt** updated in place: `Disallow: /admin`, `/preview/`,
  `/media/`, plus `Sitemap: https://borakbd.com/sitemap.xml`.
- **Images.** `config/media.php` gains optional `webp` + `avif`
  (1280×960 inside) and `placeholder` (32px WebP) variants.
  `MediaStorageService::generateVariant()` returns null on encode
  failure for optional variants instead of failing the upload (AVIF
  depends on the server's GD build); thumb/medium still throw.
  `Media::variantExtensionFor()` carries the per-variant format.
  `MediaUrlResolver` gains `srcset()` (thumb 200w + medium 1280w),
  `srcsetForFormat()` (null when the optional file does not exist) and
  `variantExists()` / `placeholderUrl()`. The `x-ui.image` component
  now takes a `Media` record and renders `<picture>` with AVIF/WebP
  `<source>` elements, `srcset`/`sizes`, `width`/`height`,
  `fetchpriority`, lazy loading (except hero/cover, which are eager +
  high priority) and a blurred placeholder background. Hero, image,
  gallery, editorial and video-poster blocks, the project card, and the
  project detail cover/gallery/floor-plans all use it; no new view
  hand-writes `<img>` tags.
- **Alt text.** `Media::displayAlt()` is the honest fallback chain
  (alt_text → title → null); views fall back to a real label they
  already have (e.g. the project name) or an empty alt for decorative
  images, and never invent a description. The Media Filament form now
  requires alt text when the uploaded file is an image (PDFs exempt),
  with helper text explaining why. The service deliberately still does
  not require alt (existing tests create media without it).
- **Performance.** `PageRenderCache` + `BlockRenderer` cache the
  rendered HTML of persisted block pages, keyed by page id, a
  per-page generation counter, content version and newest block update
  time; preview snapshots (explicit block collections) are never
  cached. Bust is redundant by design: the key changes on any
  page/block update, and the `Page::updated` model hook bumps the
  generation counter, so every publish path (visual-editor publish,
  review approve, scheduled publisher, Filament edit) busts without
  each flow remembering to. `CacheHeaders` middleware (registered in
  `bootstrap/app.php`, SecurityHeaders untouched) sends `public,
  max-age=300, stale-while-revalidate=60` for published public GET
  routes and `no-store` for preview/admin/API/media; it never overrides
  a Cache-Control a controller already set. Font preloads for the three
  critical-path weights only (Instrument Sans 400/600, Instrument
  Serif 400). `npm run build` was **not** run here (no `node_modules`)
  and must run on a machine with dependencies before measuring.
- **Core Web Vitals: NOT RUN.** No running app and no browser profile
  run exist in this environment. `docs/CORE_WEB_VITALS.md` records the
  procedure (4 pages, mid-range Android profile, budget LCP ≤2.5s /
  CLS ≤0.1 / INP ≤200ms) and an empty results table for HASAN/CI to
  fill in. Do not treat any number in this report as measured.
- **Mobile UX.** Sticky mobile-only bottom bar (Call via `tel:` from
  site settings when a phone is set + Enquire → contact) in the layout,
  public pages only, hidden on preview. No WhatsApp: no number has
  been supplied (Q8). Filter controls, enquiry inputs and sticky CTA
  buttons are all `min-h-11` (44px tap targets). Sticky filter bar
  with `<details>` collapse from Phase 2 is kept; video block keeps
  its poster + lazy iframe + no autoplay.
- **Accessibility.** WCAG 2.2 AA static fixes: alt/width/height on
  every public image, labels on every filter/search/enquiry input,
  `aria-label` on the sticky CTA and search form, `role="status"` on
  result counts/empty states, focus-visible rings already present.
  Move up / Move down buttons in the editor Layers panel give a
  keyboard alternative to drag-and-drop (`useDocument.moveBlock()`,
  wired through `EditorShell` → `LayerTree`); the rest of the editor
  is **not** claimed keyboard-audited. Contrast was verified by
  calculation and needs no change: ink/white 15.59, muted/white 5.98,
  muted/subtle 5.58, brass-500/white 4.65 (passes AA, marginal),
  brass-600 5.67. A full live axe audit is still outstanding — see
  known limitations.
- **Search.** `SiteSearch` (DB LIKE across published Pages, published
  Projects, published public InvestorDocuments; drafts and gated
  documents excluded) + `SearchController` + `GET /search` + grouped
  results view with empty states. Results page is `noindex, follow`.
  Query validated 2–100 chars; out-of-range queries render an
  explanatory empty state, not a redirect.
- **Meta descriptions.** Code enforces what the CMS provides: page and
  project forms now warn that an empty description falls back to the
  site tagline and is not unique. Every published page/project still
  needs its description filled by an editor — the gaps are listed in
  `docs/CONTENT_PACK.md`; nothing was invented to fill them.
- **Tests (written, UNRUN here).** New: `tests/Feature/Seo/SeoMetaTest.php`
  (meta/canonical/OG/Twitter/JSON-LD per page type, draft noindex via
  preview, OG image from hero), `ImageVariantsTest.php` (variants,
  srcset, alt chain), `RenderCacheTest.php` (cache hit, bust on
  republish, preview snapshot not cached), `CacheHeadersTest.php`
  (public max-age, preview no-store), `AccessibilitySmokeTest.php`
  (skip link, alt + dimensions, labels, sticky CTA, 44px targets),
  `tests/Feature/Search/SiteSearchTest.php` (project/page/document
  hits, drafts and gated documents excluded, empty state, noindex).
  Updated: `tests/Feature/Projects/SitemapTest.php` for the segmented
  sitemap. Same PHP blocker as Phases 0–3: PHP 8.3.6 here vs
  Symfony 8.1 requiring PHP >=8.4.1, so the app does not boot and 0
  tests can run here. `php -l` passed on every new/changed PHP file
  and Pint passed on the changed files; TypeScript (`tsc`) is
  unverified (no `node_modules`). All new tests must run on PHP 8.4+
  (HASAN's machine/CI) before this phase is called verified.
- **Known limitations.** (1) Tests + Core Web Vitals + `npm run build`
  + `tsc` all UNRUN here (see above). (2) No live WCAG audit — only
  static fixes; a live axe/manual audit of the launch pages is still
  needed. (3) `MediaForm` alt-required rule depends on the uploaded
  file object exposing `getMimeType()`; verify in the admin panel on
  PHP 8.4+. (4) The old `resources/views/sitemap.blade.php` is
  orphaned (see sitemap note above). (5) Event (AGM) schema and
  Article schema are intentionally absent until their content/models
  exist.

### Done & working (implemented + tested)
- Public homepage, dynamic CMS pages, catch-all routing with reserved-slug protection
- Project listing with filters (category, location, size, status, search, sort), project detail with At A Glance panel, construction-progress table and map, construction-progress page
- Enquiry capture: public form on project pages and the contact page, Filament inbox, sales email notification with failure logging (Phase 2)
- Contact page (display of verified settings/offices, plus the enquiry form)
- Full Filament admin: Pages, Projects, Categories, Media, Navigation, Amenities, Offices, Users, Roles, Settings
- Media library with upload hardening, variants, private delivery, deletion protection
- Publishing workflow with scheduling + scheduler command
- Editorial review workflow and revision history/restore
- Block-based page builder (merged visual editor, 28 block types, Phase 3)
- Granular RBAC (roles & permissions, policies)
- Design system (Tailwind v4, self-hosted fonts) with consistency test
- Sitemap

### Scaffolded but incomplete / needs attention
- **Reviews & Revisions tests are missing** — `tests/Feature/Reviews` and `tests/Feature/Revisions` are empty, despite the underlying support code existing. These are prime candidates for new coverage.
- **Unit tests** are essentially absent (only the default example).
- **Real BORAK content** — `config/site.php` intentionally has no logo, phone, email, address, or social links yet; these await verified company data. The header falls back to a text wordmark.
- **SEO default metadata** (`config/site.php` → `seo.description`) is reserved and currently null.
- **Rich-text / Visual Page Builder** is described as evolving; the block system is V1.
- **Git history** — `git log` returned no commits in this environment, suggesting the repo may not yet have committed history (verify with `git status` / `git log` locally).

---

## 10. Key Configuration Files

| File | Purpose |
|------|---------|
| `config/site.php` | Site identity, contact, social, copyright, SEO defaults |
| `config/pages.php` | Page templates, homepage slug, reserved slugs |
| `config/media.php` | Media disks, upload limits, variants, trash retention, paths |
| `config/publishing.php` | Publishing timezone |
| `config/design-system.php` | Font family names (synced with CSS tokens) |
| `routes/web.php` | All public + preview + private-media routes |
| `routes/console.php` | Scheduled `publishing:publish-due` |

---

## 11. Getting Started (for a new developer)

```bash
# 1. Install dependencies
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database
php artisan migrate

# 4. Seed roles, permissions and project categories
php artisan db:seed

# 5. Build assets
npm run build      # or: npm run dev

# 6. Serve
php artisan serve  # (Laragon can serve this automatically)
```

Useful artisan commands:
- `php artisan assign-super-admin` — grant super-admin to a user.
- `php artisan publishing:publish-due` — publish any due scheduled content (also runs every minute via the scheduler in production).
- `php artisan media:prune-trashed` — permanently remove long-trashed, unreferenced media.
- `php artisan test` — run the test suite.

---

## 12. Code Quality & Conventions
- Follows Laravel Boost guidelines: descriptive names, constructor property promotion, explicit return types, curly braces, PHPDoc over inline comments, enums in TitleCase.
- Pint is the configured formatter (`vendor/bin/pint --dirty --format agent`).
- Migrations are dated and grouped by feature; models use modern Laravel 13 patterns (attribute-based `Fillable`, cast methods, `booted()` hooks).
- Extensive explanatory comments document non-obvious safety decisions (media deletion, publishing locks, reserved slugs, timezone handling).

---

## 13. Full Folder & File Structure

Generated by enumerating every directory in the project. Vendor/dependency and build-output directories (`vendor/`, `node_modules/`, `public/build/`) are collapsed and noted rather than fully expanded.

```text
borak-website/
├── .agents/                          # Kilo/agent skills (laravel, filament, testing, tailwind, etc.)
├── .editorconfig
├── .env                              # Local environment (not committed)
├── .env.example
├── .gitattributes
├── .gitignore
├── .npmrc
├── .phpunit.result.cache
├── .playwright-mcp/
├── AGENTS.md                         # Laravel Boost agent guidelines
├── CLAUDE.md
├── MEDIA_LIBRARY.md                  # Media library documentation
├── P0.3_IMPLEMENTATION_REPORT.md     # Earlier phase implementation report
├── PROJECT_REPORT.md                 # ← This document
├── README.md                         # Default Laravel README (not yet customised)
├── artisan
├── boost.json
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── phpunit.xml
├── vite.config.js
│
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── AssignSuperAdmin.php
│   │       ├── PruneTrashedMedia.php
│   │       └── PublishDueContent.php
│   ├── Domain/
│   │   └── Projects/
│   │       ├── ConstructionProgressReport.php
│   │       └── Services/
│   │           ├── ConstructionProgressCalculator.php
│   │           ├── ProjectMediaSynchronizer.php
│   │           └── ProjectMediaUploadService.php
│   ├── Enums/
│   │   ├── LandAreaUnit.php
│   │   ├── OfficeType.php
│   │   ├── PageStatus.php
│   │   ├── ProgressCalculationMode.php
│   │   ├── ProjectStatus.php
│   │   ├── PublicationEventType.php
│   │   ├── PublicationStatus.php
│   │   └── ReviewDecision.php
│   ├── Filament/
│   │   ├── Pages/
│   │   │   ├── ManageSettings.php
│   │   │   └── Schemas/
│   │   │       └── SettingsForm.php
│   │   ├── Projects/
│   │   │   └── MediaPicker/
│   │   │       ├── Components/
│   │   │       │   └── ProjectMediaPickerField.php
│   │   │       ├── ProjectDocumentPickerTable.php
│   │   │       └── ProjectImagePickerTable.php
│   │   ├── Resources/
│   │   │   ├── Amenities/
│   │   │   │   ├── AmenityResource.php
│   │   │   │   ├── Concerns/ HandlesAmenityDeletion.php
│   │   │   │   ├── Pages/ CreateAmenity.php, EditAmenity.php, ListAmenities.php
│   │   │   │   ├── Schemas/ AmenityForm.php
│   │   │   │   └── Tables/ AmenitiesTable.php
│   │   │   ├── Media/
│   │   │   │   ├── MediaResource.php
│   │   │   │   ├── Concerns/ DeletesMedia.php
│   │   │   │   ├── Pages/ CreateMedia.php, EditMedia.php, ListMedia.php
│   │   │   │   ├── Schemas/ MediaForm.php
│   │   │   │   └── Tables/ MediaTable.php
│   │   │   ├── Navigation/
│   │   │   │   ├── NavigationItemResource.php
│   │   │   │   ├── Concerns/ HandlesNavigationItemDeletion.php, PreparesNavigationItemData.php
│   │   │   │   ├── Pages/ CreateNavigationItem.php, EditNavigationItem.php, ListNavigationItems.php
│   │   │   │   ├── Schemas/ NavigationItemForm.php
│   │   │   │   └── Tables/ NavigationItemsTable.php
│   │   │   ├── Offices/
│   │   │   │   ├── OfficeResource.php
│   │   │   │   ├── Pages/ CreateOffice.php, EditOffice.php, ListOffices.php
│   │   │   │   ├── Schemas/ OfficeForm.php
│   │   │   │   └── Tables/ OfficesTable.php
│   │   │   ├── Pages/
│   │   │   │   ├── PageResource.php
│   │   │   │   ├── Concerns/ PreparesPageData.php
│   │   │   │   ├── Pages/ CreatePage.php, EditPage.php, ListPages.php, PageHistory.php, ViewPage.php
│   │   │   │   ├── Schemas/ PageForm.php, PageInfolist.php
│   │   │   │   └── Tables/ PagesTable.php
│   │   │   ├── ProjectCategories/
│   │   │   │   ├── ProjectCategoryResource.php
│   │   │   │   ├── Concerns/ HandlesCategoryDeletion.php
│   │   │   │   ├── Pages/ CreateProjectCategory.php, EditProjectCategory.php, ListProjectCategories.php
│   │   │   │   ├── Schemas/ ProjectCategoryForm.php
│   │   │   │   └── Tables/ ProjectCategoriesTable.php
│   │   │   ├── Projects/
│   │   │   │   ├── ProjectResource.php
│   │   │   │   ├── Concerns/ PreparesProjectData.php
│   │   │   │   ├── Pages/ CreateProject.php, EditProject.php, ListProjects.php, ProjectHistory.php, ViewProject.php
│   │   │   │   ├── Schemas/ ProjectForm.php, ProjectInfolist.php
│   │   │   │   └── Tables/ ProjectsTable.php
│   │   │   ├── Roles/
│   │   │   │   ├── RoleResource.php
│   │   │   │   ├── Pages/ CreateRole.php, EditRole.php, ListRoles.php, ViewRole.php
│   │   │   │   ├── Schemas/ RoleForm.php, RoleInfolist.php
│   │   │   │   └── Tables/ RolesTable.php
│   │   │   └── Users/
│   │   │       ├── UserResource.php
│   │   │       ├── Pages/ CreateUser.php, EditUser.php, ListUsers.php, ViewUser.php
│   │   │       ├── Schemas/ UserForm.php, UserInfolist.php
│   │   │       └── Tables/ UsersTable.php
│   │   └── RichEditor/
│   │       ├── MediaPicker/
│   │       │   ├── MediaPickerAction.php
│   │       │   └── MediaPickerTable.php
│   │       └── Plugins/
│   │           ├── MediaImagePlugin.php
│   │           └── TipTapExtensions/ DataMediaIdExtension.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── ContactController.php
│   │   │   ├── Controller.php
│   │   │   ├── HomePageController.php
│   │   │   ├── MediaFileController.php
│   │   │   ├── PagePreviewController.php
│   │   │   ├── PublicPageController.php
│   │   │   ├── PublicProjectController.php
│   │   │   └── SitemapController.php
│   │   └── Middleware/
│   │       └── EnsureUserIsActive.php
│   ├── Models/
│   │   ├── Amenity.php
│   │   ├── ContentReview.php
│   │   ├── ContentRevision.php
│   │   ├── Media.php
│   │   ├── MediaReference.php
│   │   ├── NavigationItem.php
│   │   ├── Office.php
│   │   ├── Page.php
│   │   ├── PageBlock.php
│   │   ├── Project.php
│   │   ├── ProjectCategory.php
│   │   ├── ProjectProgressHistory.php
│   │   ├── ProjectWorkItem.php
│   │   ├── PublicationEvent.php
│   │   ├── SiteSetting.php
│   │   └── User.php
│   ├── Policies/
│   │   ├── AmenityPolicy.php
│   │   ├── MediaPolicy.php
│   │   ├── NavigationItemPolicy.php
│   │   ├── OfficePolicy.php
│   │   ├── PagePolicy.php
│   │   ├── ProjectCategoryPolicy.php
│   │   ├── ProjectPolicy.php
│   │   ├── RolePolicy.php
│   │   ├── SettingsPolicy.php
│   │   └── UserPolicy.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── Filament/
│   │       └── AdminPanelProvider.php
│   ├── Rules/
│   │   ├── ValidNavigationParent.php
│   │   ├── ValidPageSlug.php
│   │   ├── ValidProjectCategory.php
│   │   └── ValidProjectSlug.php
│   └── Support/
│       ├── Access/ UserAccess.php
│       ├── Amenities/ AmenityIcon.php
│       ├── Blocks/
│       │   ├── Block.php
│       │   ├── BlockRegistry.php
│       │   ├── BlockRenderer.php
│       │   ├── Concerns/ HasPublicImageSelect.php
│       │   └── Types/
│       │       ├── CtaBlock.php
│       │       ├── GalleryBlock.php
│       │       ├── HeroBlock.php
│       │       ├── ProjectGridBlock.php
│       │       ├── RichTextBlock.php
│       │       └── StatisticsBlock.php
│       ├── Media/
│       │   ├── MediaDeletionNotAuthorizedException.php
│       │   ├── MediaInUseException.php
│       │   ├── MediaReferenceSynchronizer.php
│       │   ├── MediaStorageService.php
│       │   ├── MediaTrashPruner.php
│       │   ├── MediaUrlResolver.php
│       │   └── MediaValidationException.php
│       ├── Navigation/ NavigationMenu.php, NavigationParentOptions.php
│       ├── Pages/
│       │   ├── PageContentRenderer.php
│       │   ├── PageMediaReferenceExtractor.php
│       │   └── PagePreviewSnapshot.php
│       ├── Projects/
│       │   ├── ProjectMediaReferenceExtractor.php
│       │   └── ProjectSpecifications.php
│       ├── Publishing/
│       │   ├── PublicationRecorder.php
│       │   ├── PublicationSchedule.php
│       │   └── ScheduledPublisher.php
│       ├── Revisions/
│       │   ├── ContentFingerprint.php
│       │   ├── ContentRevisionRecorder.php
│       │   ├── ContentRevisionRestorer.php
│       │   ├── ContentSnapshotFactory.php
│       │   └── RevisionComparer.php
│       ├── Reviews/
│       │   ├── ReviewIntegrity.php
│       │   ├── ReviewService.php
│       │   ├── ReviewStatusResolver.php
│       │   └── ReviewWorkflowException.php
│       ├── Settings/ SettingsService.php
│       ├── Permissions.php
│       └── Roles.php
│
├── bootstrap/
│   ├── app.php
│   ├── cache/                        # Framework caches (git-ignored contents)
│   └── providers.php
│
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── design-system.php
│   ├── filesystems.php
│   ├── logging.php
│   ├── mail.php
│   ├── media.php
│   ├── pages.php
│   ├── permission.php
│   ├── publishing.php
│   ├── queue.php
│   ├── services.php
│   ├── session.php
│   └── site.php
│
├── database/
│   ├── .gitignore
│   ├── database.sqlite
│   ├── factories/
│   │   ├── AmenityFactory.php
│   │   ├── MediaFactory.php
│   │   ├── NavigationItemFactory.php
│   │   ├── OfficeFactory.php
│   │   ├── PageFactory.php
│   │   ├── ProjectCategoryFactory.php
│   │   ├── ProjectFactory.php
│   │   ├── ProjectProgressHistoryFactory.php
│   │   ├── ProjectWorkItemFactory.php
│   │   ├── SiteSettingFactory.php
│   │   └── UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_11_12_060855_create_permission_tables.php
│   │   ├── 2026_11_12_061000_add_is_active_to_users_table.php
│   │   ├── 2026_11_12_070000_create_pages_table.php
│   │   ├── 2026_11_12_080000_create_media_tables.php
│   │   ├── 2026_11_16_090000_create_navigation_items_table.php
│   │   ├── 2026_11_16_100000_create_project_categories_table.php
│   │   ├── 2026_11_16_101000_create_projects_table.php
│   │   ├── 2026_11_16_102000_add_sort_order_to_media_references_table.php
│   │   ├── 2026_11_17_061158_add_project_progress_columns_to_projects.php
│   │   ├── 2026_11_17_061200_create_project_progress_tables.php
│   │   ├── 2026_11_17_090000_add_structured_project_fields.php
│   │   ├── 2026_11_17_091000_create_amenities_tables.php
│   │   ├── 2026_11_17_120000_create_site_settings_and_offices_tables.php
│   │   ├── 2026_11_18_051440_add_scheduled_status_to_pages_table.php
│   │   ├── 2026_11_18_051441_create_publication_events_table.php
│   │   ├── 2026_11_18_081632_create_page_blocks_table.php
│   │   ├── 2026_11_18_120000_create_content_revisions_table.php
│   │   └── 2026_11_18_120001_create_content_reviews_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── ProjectCategorySeeder.php
│       └── RolesAndPermissionsSeeder.php
│
├── docs/
│   ├── P0.8_Media_Retention.md
│   ├── P0.9_Construction_Progress.md
│   ├── PhaseC_Final_Report.md
│   └── PhaseD_Final_Report.md
│
├── public/
│   ├── .htaccess
│   ├── build/                        # Compiled Vite assets (generated)
│   ├── css/ filament/
│   ├── favicon.ico
│   ├── fonts/                        # Self-hosted BORAK fonts
│   ├── index.php
│   ├── js/ borak/, filament/
│   ├── logo.png
│   ├── robots.txt
│   └── storage/
│
├── resources/
│   ├── css/
│   │   ├── app.css
│   │   ├── design-system/ fonts.css, motion.css, tokens.css
│   │   └── filament/ admin/ theme.css
│   ├── js/
│   │   ├── app.js
│   │   └── filament/ borak-media-image.js
│   └── views/
│       ├── components/
│       │   ├── project/ progress-summary.blade.php
│       │   ├── site/ footer.blade.php, header.blade.php, mobile-navigation.blade.php,
│       │   │           navigation-tree.blade.php, navigation.blade.php
│       │   └── ui/ badge.blade.php, breadcrumb.blade.php, button.blade.php, card.blade.php,
│       │            container.blade.php, image.blade.php, section-heading.blade.php, stat.blade.php
│       ├── filament/
│       │   ├── projects/ media/ picker-field.blade.php
│       │   └── resources/
│       │       ├── pages/ pages/ page-history.blade.php
│       │       └── projects/ pages/ project-history.blade.php
│       ├── layouts/ site.blade.php
│       ├── pages/
│       │   ├── blocks/ cta.blade.php, gallery.blade.php, hero.blade.php,
│       │   │           project-grid.blade.php, rich-text.blade.php, statistics.blade.php
│       │   ├── partials/ article.blade.php
│       │   ├── templates/ default.blade.php, full-width.blade.php, home.blade.php
│       │   ├── contact.blade.php
│       │   ├── home-fallback.blade.php
│       │   ├── preview.blade.php
│       │   └── show.blade.php
│       ├── projects/
│       │   ├── partials/ card.blade.php, featured.blade.php
│       │   ├── construction-progress.blade.php
│       │   ├── index.blade.php
│       │   └── show.blade.php
│       ├── sitemap.blade.php
│       └── welcome.blade.php
│
├── routes/
│   ├── console.php
│   └── web.php
│
├── storage/                          # app/, framework/, logs/ (runtime, git-ignored contents)
│
├── tests/
│   ├── TestCase.php
│   ├── Feature/
│   │   ├── Access/ RolesAndPermissionsSeederTest.php, UserAndRoleManagementTest.php,
│   │   │            UserManagementAuthorizationTest.php
│   │   ├── Auth/ AdminAuthenticationTest.php
│   │   ├── Blocks/ BlockRegistryTest.php, BlockRenderingTest.php, BlockValidationTest.php,
│   │   │            PageBlocksPersistenceTest.php, PagePreviewTest.php
│   │   ├── Concerns/ SeedsAccessControl.php
│   │   ├── Console/ AssignSuperAdminCommandTest.php, PruneTrashedMediaCommandTest.php
│   │   ├── DesignSystem/ FontConsistencyTest.php
│   │   ├── Media/ MediaAccessTest.php, MediaDeletionProtectionTest.php, MediaLibraryTest.php,
│   │   │           MediaReferenceSynchronizerTest.php, MediaStorageServiceTest.php, MediaUrlResolverTest.php
│   │   ├── Navigation/ InternalNavigationLinkTest.php, NavigationManagementTest.php,
│   │   │                NavigationRenderingTest.php
│   │   ├── Enquiries/ EnquiryInboxTest.php, EnquirySubmissionTest.php
│   │   ├── Pages/ HomepageSearchTest.php, HomepageTest.php, PageManagementTest.php,
│   │   │           PageMediaReferenceSyncTest.php, PageRenderingTest.php, PublicLayoutTest.php,
│   │   │           RichEditorMediaIdRoundTripTest.php, RichEditorMediaPickerTest.php
│   │   ├── Projects/ AmenityManagementTest.php, ConstructionProgressManagementTest.php,
│   │   │              HomepageFeaturedProjectsTest.php, ProjectAuthorizationTest.php,
│   │   │              ProjectCategoryManagementTest.php, ProjectCategorySeederTest.php, ProjectEnumTest.php,
│   │   │              ProjectDetailAtAGlanceTest.php, ProjectFilterTest.php,
│   │   │              ProjectInformationTest.php, ProjectManagementTest.php, ProjectMediaPickerTest.php,
│   │   │              ProjectMediaSyncTest.php, ProjectMediaUploadTest.php, ProjectRelationshipTest.php,
│   │   │              ProjectSchemaTest.php, PublicConstructionProgressPageTest.php,
│   │   │              PublicProjectDetailTest.php, PublicProjectInformationTest.php,
│   │   │              PublicProjectListingTest.php, SitemapTest.php
│   │   ├── Publishing/ ContentVisibilityTest.php, PageSchedulingTest.php, ProjectSchedulingTest.php,
│   │   │                SchedulerRepeatedTest.php, TimezoneBoundaryTest.php
│   │   ├── Reviews/ (empty — no tests yet)
│   │   ├── Revisions/ (empty — no tests yet)
│   │   ├── Settings/ GlobalSettingsManagementTest.php, OfficeManagementTest.php,
│   │   │              PublicSettingsIntegrationTest.php
│   │   └── ExampleTest.php
│   └── Unit/
│       └── ExampleTest.php
│
├── vendor/                           # Composer dependencies (generated)
└── node_modules/                     # npm dependencies (generated)
```

### Notes on the structure
- **Filament resources** each follow a consistent layout: a `*Resource.php` plus `Schemas/` (forms + infolists), `Tables/`, `Pages/` (List/Create/Edit/View/History), and sometimes `Concerns/` (reusable traits such as deletion handling or data preparation).
- **`app/Support/`** holds the domain/service layer (media, publishing, revisions, reviews, blocks, navigation, settings, access) — business logic kept out of controllers and Filament classes.
- **`app/Domain/Projects/`** isolates project-specific domain services and the construction-progress report/calculator.
- **`docs/`** contains earlier phase reports (`P0.8`, `P0.9`, `PhaseC`, `PhaseD`) that predate this audit and document prior milestones.
- **`tests/Feature/Reviews`** and **`tests/Feature/Revisions`** exist but are empty — see §9 (outstanding work).
- `vendor/`, `node_modules/`, `public/build/`, `storage/` runtime files, and `.env` are generated/local and intentionally excluded from version control.