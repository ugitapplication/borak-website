# VE-1E — Visual Editor Review Event Ordering & Branch Isolation Correction

**Status:** Architecture and planning phase only. Documentation-only revision. No application code, tests, migrations, dependencies, or configuration are changed by this document.
**Repository:** BORAK website (Laravel CMS)
**Target branch:** `main`
**Baseline HEAD:** `6e41d8f7a59b89ca8abda3724b4c320ecd5fabaf` ("P0.20.2: add company profile revision and maker-checker governance")
**Working tree:** not clean — untracked `docs/visual-editor/VE-1-architecture.md` only (this document); no modified or deleted files

This document finalizes the VE-1 architecture by resolving the remaining draft-branch identity ambiguity. VE-1D defined branch generations using submission and changes-requested review events as closing boundaries keyed by `(page_id, author_id)`, but a late review decision on an older submitted revision must never close, invalidate, or change the identity of a newer draft branch. VE-1E corrects this by selecting Option A — an immutable `branch_id` column on `content_revisions` — so branch lifecycle transitions are isolated by exact revision identity. Submission is the only branch-generation boundary; `ChangesRequested` and `Approved` are decisions on the exact submitted revision and never create new boundaries or affect newer branches.

It also covers:

1. **Published content vs editable drafts** — draft/live separation so published content is never silently overwritten by an unapproved edit.
2. **Nested document rendering** — recursive BlockRenderer, container contract, parent-child validation.
3. **Legacy Filament Page Builder compatibility** — how nested VE pages behave in the existing flat Builder.
4. **Canonical document schema** — single source of truth mapping `props`/`config`/`design`/`responsive`/`parent_uuid`/`sort_order`.
5. **Autosave and concurrent editors** — per-user draft branches, canonical-baseline staleness, etag concurrency, never bypassing governance.
6. **Security and preview** — refined CSP, iframe sandbox, nonce handling, draft leakage.
7. **Branch-generation identity & lifecycle** — immutable `branch_id`, submission-only generation boundary, exact revision/review association, late review decision behavior, 10 concurrency scenarios, concurrency and integrity rules.
8. **Exact revision governance** — five distinct operations; approval never silently becomes publication; atomic restoration; concurrent publication handling.
9. **VE-2 implementation contract** — 12 ordered work items with required behavior, existing components, proposed changes, failure behavior, and focused verification.

The document clearly distinguishes **verified existing implementation** (fact, with file paths) from **proposed architecture** (design, not yet implemented).

---

## 1. Verified current architecture (unchanged facts)

All findings below were verified against the actual repository. File paths and class/method names are exact.

### 1.1 Page and content architecture

| Concern | Finding | File |
|---|---|---|
| Page model | `App\Models\Page` with fillable `title, slug, excerpt, content, content_type, content_version, template, status, meta_title, meta_description, canonical_url, published_at, created_by, updated_by`. Soft deletes. Default `status=draft`, `content_type=html`, `content_version=1`. | `app/Models/Page.php` |
| Content types | `CONTENT_TYPE_HTML = 'html'` (legacy rich text), `CONTENT_TYPE_BLOCKS = 'blocks'` (page builder). Explicitly "Reserved for the future block-based Visual Page Builder" with a storage-envelope note. | `app/Models/Page.php:42-50` |
| Page statuses | `PageStatus` enum: draft, published, scheduled. `isPublished()`, `isScheduled()`, `isDraft()`. | `app/Enums/PageStatus.php` |
| Homepage behaviour | Slug-based identity (`config('pages.home_slug', 'home')`). Homepage always renders `pages.templates.home`; slug is fixed; creating/claiming requires `PAGES_PUBLISH`. | `app/Models/Page.php:180-191`, `app/Filament/Resources/Pages/Concerns/PreparesPageData.php:75-110` |
| page_blocks schema | `id, uuid (unique), page_id (FK cascade), block_type (64), sort_order, schema_version (default 1), config (json), label, is_enabled, created_by, updated_by, timestamps`. Indexes: `[page_id, sort_order]`, `block_type`. No `parent_uuid`, no `design`. | `database/migrations/2026_11_18_081632_create_page_blocks_table.php` |
| PageBlock model | Fillable `uuid, page_id, block_type, sort_order, schema_version, config, label, is_enabled, created_by, updated_by`. `config` cast to array. UUID auto-generated on creating. BelongsTo page. | `app/Models/PageBlock.php` |
| Block count | 10 types registered: hero, rich_text, project_grid, statistics, cta, gallery, editorial, feature_list, leadership_grid, notice. | `app/Providers/AppServiceProvider.php:51-62` |
| Block contract | `App\Support\Blocks\Block`: `type()`, `label()`, `category()`, `description()`, `schemaVersion()`, `defaultConfig()`, `rules()`, `formSchema()`, `mediaIds()`, `assertMediaIsUsable()`, `summary()`, `view()`, `validatedConfig()` (final, fail-closed). | `app/Support/Blocks/Block.php` |
| Block registry | Singleton `App\Support\Blocks\BlockRegistry`, populated explicitly at boot. | `app/Support/Blocks/BlockRegistry.php` |
| Block renderer | `App\Support\Blocks\BlockRenderer::render(Page, ?Collection)`. Single pipeline for public AND preview. Flat iteration; skips unknown types / unsupported versions / invalid configs (fail closed). | `app/Support/Blocks/BlockRenderer.php` |
| Page content renderer | `App\Support\Pages\PageContentRenderer::render(Page)`. Dispatches HTML through `HtmlSanitizer` or blocks through `BlockRenderer`. | `app/Support/Pages/PageContentRenderer.php` |
| Page persistence | Filament `PageResource` → `PageForm` → `PreparesPageData`: `extractBlocksPayload()` validates via registry, `syncBlockRows()` upserts by `uuid` via `updateOrCreate(['uuid' => ...], ['page_id' => ...])`, deletes removed, `syncPageMediaReferences()` syncs `MediaReference`. | `app/Filament/Resources/Pages/Concerns/PreparesPageData.php` |
| updateOrCreate cross-page risk | `syncBlockRows()` and `ContentRevisionRestorer::syncPageBlocks()` match on `uuid` only; `page_id` is in update values. A foreign block UUID from another page would be reassigned. | `PreparesPageData.php:345-358`, `ContentRevisionRestorer.php:341-354` |
| Media references | `PageMediaReferenceExtractor::extract(html)` validates `data-media-id`: public images only, integer IDs, `SELECT ... FOR UPDATE` ascending. | `app/Support/Pages/PageMediaReferenceExtractor.php` |

### 1.2 Revision and publication governance

| Concern | Finding | File |
|---|---|---|
| ContentRevision | Immutable, append-only. `revisionable_type/id` (morph), `revision_number`, `snapshot` (json), `fingerprint` (SHA-256), `author_id`, `summary`, `origin`, `created_at`. | `app/Models/ContentRevision.php` |
| ContentReview | Immutable decision tied to exact revision. `revision_id`, `reviewable_type/id`, `reviewer_id`, `decision`, `comments`, `created_at`. | `app/Models/ContentReview.php` |
| ContentSnapshotFactory | `forPage()` snapshots `content_type, title, slug, excerpt, content, content_version, template, seo, blocks (uuid/sort_order/schema_version/config/label/is_enabled), media_ids`. Excludes publication lifecycle. | `app/Support/Revisions/ContentSnapshotFactory.php` |
| ContentFingerprint | Deterministic SHA-256; recursively sorts associative keys, preserves list order. | `app/Support/Revisions/ContentFingerprint.php` |
| ContentRevisionRecorder | `record()` in transaction with row locks; no new revision when fingerprint unchanged (unless restore); gap-free numbering per record. | `app/Support/Revisions/ContentRevisionRecorder.php` |
| ContentRevisionRestorer | `restore()` rewrites live record from snapshot, appends restore revision, calls `ReviewIntegrity::assertPublishable()` if exposed. | `app/Support/Revisions/ContentRevisionRestorer.php` |
| RevisionComparer | Block-level diff keyed by `uuid` falling back to index. | `app/Support/Revisions/RevisionComparer.php` |
| ReviewService | `submit()` (revision + Submitted review), `approve()` (maker-check), `requestChanges()`. | `app/Support/Reviews/ReviewService.php` |
| ReviewIntegrity | `publicationAllowed()`: company profiles always require exact current approval; others once they have review history. `currentMatchesApproval()` requires Approved decision + matching fingerprint. | `app/Support/Reviews/ReviewIntegrity.php` |
| ReviewStatusResolver | `draft / in_review / changes_requested / approved` + `current` flag. | `app/Support/Reviews/ReviewStatusResolver.php` |
| PublicationRecorder | `record()` / `recordStatusChange()` create `PublicationEvent` rows. | `app/Support/Publishing/PublicationRecorder.php` |
| ScheduledPublisher | Row-locked per record; respects `ReviewIntegrity::publicationAllowed()`. | `app/Support/Publishing/ScheduledPublisher.php` |
| PagePolicy | `update`: `PAGES_UPDATE` AND (`PAGES_PUBLISH` OR draft). `publish`/`schedule`: `PAGES_PUBLISH` + draft/scheduled. `submitReview`: `PAGES_UPDATE`. | `app/Policies/PagePolicy.php` |
| Permissions | `App\Support\Permissions`: `pages.*`, `media.*`, etc. | `app/Support/Permissions.php` |
| Behaviour when published page is edited | Non-publish users can only edit drafts. Publish users can edit published pages directly; no re-approval gate on a plain content-only update that keeps `status=published`. | `PagePolicy.php:26-35`, `PreparesPageData.php` |

### 1.3 Preview infrastructure

| Concern | Finding | File |
|---|---|---|
| Preview controller | `App\Http\Controllers\PagePreviewController::__invoke(Request, Page)`. Route `GET /admin/pages/{page}/preview` with `EnsureUserIsActive` + `FilamentAuthenticate` + `Gate::authorize('view', $page)`. | `app/Http/Controllers/PagePreviewController.php`, `routes/web.php:81-86` |
| Preview nonce | `?state=<nonce>` renders a validated draft snapshot from cache; `?embed=1` returns the page inside `pages.show`. | `PagePreviewController.php` |
| PagePreviewSnapshot | `store(pageId, snapshot)` → Cache UUID nonce, TTL 900s. `get(nonce, pageId)` validates UUID + page binding. Payload server-only. | `app/Support/Pages/PagePreviewSnapshot.php` |
| modelFromSnapshot | Builds non-persisted `Page` + `PageBlock` instances from snapshot. **Hardcodes `content_version = 1`.** | `PagePreviewController.php:94-132` |
| Preview headers | `Referrer-Policy: no-referrer`, `Cache-Control: no-store, private`; meta `robots: noindex, nofollow`. | `PagePreviewController.php:45-48`, `resources/views/pages/preview.blade.php:6-7` |
| Preview pipeline | Same `pages.show` Blade + `PageContentRenderer` → `BlockRenderer` as public. | `PagePreviewController.php`, `PublicPageController.php` |

### 1.4 Media infrastructure

| Concern | Finding | File |
|---|---|---|
| Media model | `uuid, disk, path, visibility, category, original_name, extension, mime_type, size, width, height, checksum, title, alt_text, description, uploaded_by`. Soft deletes. `deletionAuthorized` one-shot flag. | `app/Models/Media.php` |
| Media storage | `MediaStorageService::store()` validates size/MIME/extension/dimensions; stores original + variants; transactional. `replace()` preserves uuid. `setVisibility()` refuses referenced media. `delete()` throws `MediaInUseException` if referenced. | `app/Support/Media/MediaStorageService.php` |
| Allowed uploads | JPEG, PNG, WebP, GIF; PDF. SVG excluded. Max 10 MB, 8000×8000, 40 MP. MIME via finfo. | `config/media.php` |
| Media references | `MediaReference` (media_id, referenceable_type/id, reference_field, sort_order). `MediaReferenceSynchronizer::sync/attach/detach/...`. | `app/Models/MediaReference.php`, `app/Support/Media/MediaReferenceSynchronizer.php` |
| Media authorization | `MediaPolicy`: delete requires `media.delete` AND no references; `forceDelete` always false. | `app/Policies/MediaPolicy.php` |

### 1.5 Authentication, security, permissions

| Concern | Finding | File |
|---|---|---|
| Admin auth | Filament `Authenticate` middleware on admin routes. | `routes/web.php:13` |
| Active status | `EnsureUserIsActive`: deactivated users logged out, session invalidated/regenerated. | `app/Http/Middleware/EnsureUserIsActive.php` |
| Session | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_PATH=/`, `SESSION_DOMAIN=null`, `SESSION_ENCRYPT=false`. | `.env` |
| CSRF | Laravel web middleware CSRF on all `routes/web.php` POST routes. No Sanctum/Passport. | `composer.json`, `routes/web.php` |
| Security headers | **No** `Content-Security-Policy`, `X-Frame-Options`, `frame-ancestors`, or `sandbox` anywhere in `app/`. | grep across `app/` |
| Page permissions | `Gate::policy(Page::class, PagePolicy::class)` registered in `AppServiceProvider::boot()`. | `app/Providers/AppServiceProvider.php:71` |
| API routes | None dedicated. All routes in `routes/web.php`; Filament has its own admin panel routes under `/admin`. | `routes/web.php` |

### 1.6 Frontend/build architecture

| Concern | Finding | File |
|---|---|---|
| package.json | `private, type: module`. Scripts `build`/`dev`. DevDeps: Tailwind 4, Vite 8, laravel-vite-plugin. No React, TypeScript, Zustand, dnd-kit. | `package.json` |
| vite.config.js | Inputs: `resources/css/app.css`, `resources/css/filament/admin/theme.css`, `resources/js/app.js`. Plugins: laravel-vite-plugin, `@tailwindcss/vite`. No React plugin. | `vite.config.js` |
| Tailwind | Tailwind 4 via `@tailwindcss/vite`. Tokens in `resources/css/design-system/tokens.css`. | `resources/css/` |
| Existing React | None in main project. Gitignored `demo-bre-website-ui/` has React 19.2.6, TypeScript, Vite 7, `@vitejs/plugin-react`. Must not be touched. | `demo-bre-website-ui/package.json`, `.gitignore` |

---

## 2. Critical architecture corrections

### 2A. Published content versus editable drafts — draft revision ownership and lifecycle

#### Problem with the current proposal

The VE-1 blueprint proposed saving directly to the existing `Page` record (and its `page_blocks`). That means an explicit save on a **published** page overwrites the publicly-visible content immediately, before any review approval. The existing governance only gates the *transition* to published/scheduled status (`PagePolicy::publish`, `ReviewIntegrity::assertPublishable()` at publish time), but a user with `PAGES_PUBLISH` can edit a published page's content in place and expose it unapproved. There is no draft/live separation at the document level.

#### Requirements

1. Existing published content must remain publicly available while a new draft is edited or reviewed.
2. Explicit saves must not silently expose unapproved changes.
3. Approval must be tied to an immutable exact revision.
4. Publication must atomically replace the currently published content.
5. Existing maker-checker governance remains authoritative (no new approval system).
6. Compatible with Page, Project, Person, CompanyProfile governance.

#### Compared approaches

| Approach | Description | Pros | Cons | Verdict |
|---|---|---|---|---|
| **A. Draft as pending ContentRevision — per-user draft branches (recommended)** | VE save creates a `ContentRevision` (origin `save`) for the editor's own draft branch, with explicit `base_revision_id`; does **not** modify the `Page` record. Public keeps rendering the last persisted Page state. Approval → `ContentRevisionRestorer.restore()` atomically applies the approved revision to Page. Stored in existing `content_revisions`; no new content store. | Reuses existing revision system; no new tables; per-user ownership prevents cross-editor overwrites; immutable approval; public never sees unapproved draft; zero migration. | Requires a proposed `base_revision_id` column on `content_revisions`; "Save" no longer mutates Page until publish; draft pages (never published) still accumulate edits as draft revisions. | **Recommended** |
| B. Draft columns on `pages` | Add `draft_content`/`draft_blocks` JSON columns; VE writes there; public renders `content`/`page_blocks`; approve copies draft→live. | Clear draft/live split. | New columns on every record type (Page, Project, Person, CompanyProfile); diverges revision snapshot path; duplicates storage. | Rejected |
| C. Separate `page_drafts` table | Independent draft table; VE writes there; promote on approval. | Isolation. | Creates a second content store; diverges from existing revision/review architecture; effectively a mini-CMS. | Rejected |

#### Recommended design: per-user draft branches in `content_revisions`

**Core idea:** The `Page` record is the **live** source of truth. A VE "save" writes a **draft revision** (immutable snapshot, `origin = 'save'`) for the current editor's own draft branch without touching `Page.content` / `page_blocks` / `status`. The public page continues to render the persisted Page state. Approval is tied to that exact revision fingerprint. Publication atomically restores the approved revision into the Page record via `ContentRevisionRestorer`.

Each draft branch carries an explicit `base_revision_id` (proposed column on `content_revisions`) pointing to the `ContentRevision` it was branched from. The append-only `ContentRevision` system does **not** automatically provide draft branches — the base link is written explicitly when a draft revision is created. No new content store and no duplicate revision system are introduced; drafts reuse the existing `content_revisions` table.

**Flow:**

```mermaid
sequenceDiagram
    participant VE as Visual Editor
    participant PDS as PageDocumentService
    participant CR as ContentRevision (draft, origin=save, own branch)
    participant RS as ReviewService
    participant CRR as ContentRevisionRestorer
    participant Page as Page record (live)
    participant Public as Public page render

    VE->>PDS: saveDraft(document) [own draft branch]
    PDS->>PDS: validate document (PageDocumentValidator)
    PDS->>CR: create draft revision (origin=save), base_revision_id set
    CR-->>PDS: draft revision id
    PDS-->>VE: { draft_revision_id, etag }
    Note over VE,Public: Public page still renders Page record (unchanged); other editors see nothing

    VE->>RS: submitForReview(page) [specific draft revision id]
    RS->>CR: create Submitted review on that exact revision
    RS-->>VE: { review_id }

    VE->>RS: approveReview(page)  [different actor; maker-check]
    RS->>CR: create Approved review on that exact revision
    RS-->>VE: approved

    VE->>CRR: restore(approvedRevision, actor)
    CRR->>Page: atomically replace content/page_blocks from approved snapshot (transaction)
    CRR->>CR: append restore revision
    CRR->>CRR: assertPublishable() if exposed
    Page->>Public: now renders approved content
```

#### How drafts are created and owned

- **Autosave:** Each editor's autosave creates/updates **that editor's own draft branch** for the page — a `ContentRevision` with `origin = 'save'`, `author_id = <editor>`, and `base_revision_id` = the revision the editor was last synced to. No review is created, no Page mutation, no `If-Match`. One draft branch per `(page, user)`.
- **Explicit save:** Creates a new draft revision for the editor (new `revision_number`, same `author_id`, updated `base_revision_id`). The Page record is **not** modified. Public content is unchanged.
- A page never has a single shared working draft; every editor works on their own branch. Concurrent explicit saves by different editors create independent draft revisions — they do not overwrite each other.

#### Stale draft detection (corrected — canonical baseline, not latest row)

**Corrected rule:** A draft is **stale** when its `base_revision_id` differs from the page's canonical baseline revision ID (2A.1). Staleness is measured against what is published/live, not against the latest `content_revisions` row.

| Draft's `base_revision_id` | Canonical baseline | Stale? |
|---|---|---|
| Matches canonical baseline | Any revision id | No |
| Differs from canonical baseline | Any revision id | Yes |
| `NULL` (first branch, never-published page) | `NULL` | No |
| `NULL` (first branch, published page) | A restore revision id | Yes |

**Detection algorithm:**
1. Resolve the page's canonical baseline revision ID (2A.1).
2. Compare the draft's `base_revision_id` against it.
3. On editor load or explicit save, if stale, prompt: "This draft is based on an older published version. Re-base to the current version (discarding your draft changes) or continue editing on the stale base."

Stale drafts are never silently discarded, auto-published, merged, or overwritten.

**Why "latest row" is wrong:** A different editor saving their own draft creates a new `origin='save'` row, but does not change the canonical baseline. Using the latest row would incorrectly mark every other editor's branch stale whenever anyone autosaves.

**Concurrent-editor staleness outcomes:**

| Scenario | Staleness effect on the current editor's branch |
|---|---|
| Another editor saves a draft (own branch) | **Not stale.** Independent branch; canonical baseline unchanged. |
| Another editor submits a draft for review | **Not stale.** Submission creates a review submission revision; canonical baseline unchanged. |
| Another editor receives approval | **Not stale.** Approval does not change Page content or canonical baseline. |
| Another editor publishes a revision | **Stale.** Restore changed the canonical baseline; current branch's `base_revision_id` is superseded. Prompt to re-base on next load/save. |
| Current editor saves against an outdated base | **Allowed.** Personal draft writes a new revision (new `revision_number`, same `author_id`), but is flagged stale on next load. |
| Current editor submits an outdated branch | **Rejected (409).** `ReviewService.submit` operates on an exact revision; must re-base to the current canonical baseline first. |
| Current editor publishes an approved but no-longer-current revision | **Rejected.** `ReviewIntegrity::currentMatchesApproval()` fails (fingerprint mismatch); `assertPublishable()` throws. |

**Rebase:** Not supported in VE-2. The client must manually re-fetch the current document and re-apply changes. Automatic rebase / merge is deferred (VE-5+). Never silently overwrite, discard, merge, or publish stale content.

**Read from the editor:** On editor load, `PageDocumentService` presents the current user's latest draft branch for the page if one exists and is not stale; otherwise it presents the live Page state (or the canonical baseline for never-published pages).

#### The five distinct operations (approval ≠ publication)

| # | Operation | What happens | Revision? | Review? | Publishes? |
|---|---|---|---|---|---|
| 1 | **Save draft** | `PageDocumentService::saveDraft()` creates a `ContentRevision` (`origin='save'`) for the editor's branch; `base_revision_id` set. | Yes (draft, origin=save) | No | No |
| 2 | **Submit exact revision for review** | `ReviewService.submit(page, actor, ...)` is called against a **specific** draft `ContentRevision.id`; creates a `Submitted` `ContentReview` on that exact revision. | No new | Yes (Submitted) | No |
| 3 | **Approve / request changes** | `ReviewService.approve()` (maker-check: approver ≠ author) creates an `Approved` review on that exact revision; or `requestChanges()` creates `ChangesRequested`. | No new | Yes (Approved/ChangesRequested) | No |
| 4 | **Publish the approved revision** | `ContentRevisionRestorer.restore($approvedRevision, $actor)` runs in one transaction: atomically replaces `Page.content`/`page_blocks` from the approved snapshot, appends a restore revision, enforces `assertPublishable()` if exposed. | Yes (restore) | No (already approved) | Yes |
| 5 | **Record publication event** | `PublicationRecorder.recordStatusChange()` records the transition; `ScheduledPublisher` respects `ReviewIntegrity::publicationAllowed()`. | No | No | Yes (audit) |

Key rules:
- **Approval does not automatically publish.** An `Approved` review only marks the exact revision as approvable; a separate publish action (operation 4) is required, and requires `PAGES_PUBLISH`.
- **Publication applies the exact approved snapshot atomically.** The restore runs inside a single database transaction; on any failure everything rolls back, so a failed publication can never leave partially replaced content.
- **Maker-checker remains mandatory.** The author of a draft revision cannot approve it (`ReviewService.approve()` rejects `author_id === actor`).
- **Works for published and never-published draft pages.** For a never-published page (status `draft`), there is no public content to protect; operations 1–3 proceed the same way, and operation 4 publishes the page for the first time (restore sets `status`/`published_at` via the normal Page lifecycle).

#### Concurrent-editor scenarios

| Scenario | Behavior |
|---|---|
| Two editors independently editing the same published page | Each has their own draft branch generation (`origin='save'`, own `author_id`, own `base_revision_id`, own `branch_id`). Neither overwrites the other; neither is made stale by the other's saves. |
| Multiple explicit saves by the same editor | Same editor's draft generation is advanced (new `revision_number`, same `author_id`, same `base_revision_id` — `base_revision_id` is set at generation creation and does not auto-update on save). Earlier draft revisions remain as history. |
| One editor submits a revision while another continues editing | The submitter's draft gets a `Submitted` review on that exact revision. The other editor's branch continues independently; submission does not change the canonical baseline, so it is not stale. |
| A new revision is approved while another draft exists | Approval applies only to the exact approved revision. Canonical baseline unchanged; other drafts are not stale. |
| A page is published while another editor has an outdated draft | Publish restores the approved revision into the Page atomically; canonical baseline changes to the restore revision. The other editor's draft becomes stale (`base_revision_id` superseded); they are prompted to re-base on next load. |
| Recover an autosaved draft after the underlying published revision changes | The draft is stale (base superseded by the new canonical baseline). The editor is prompted to re-base to the current live version or continue on the stale base. Recovery never overwrites live content. |

**Read from the editor:** On editor load, `PageDocumentService` presents the current user's latest draft branch for the page if one exists and is not stale; otherwise it presents the live Page state. This lets each editor resume their own work without seeing another editor's uncommitted draft.

#### Records this applies to

Designed for `Page` first. Compatible with `Project`, `Person`, `CompanyProfile` because `ContentRevisionRecorder`, `ReviewService`, and `ContentRevisionRestorer` are polymorphic (`morphs`); the proposed `base_revision_id` column applies to the shared `content_revisions` table. VE-1 scope is pages only.

**Migration implications:** None for VE-1 beyond documenting the proposed `base_revision_id` column on `content_revisions`. No new table. Uses existing `content_revisions` / `ContentRevisionRecorder` / `ContentRevisionRestorer`.

#### 2A.1 Canonical baseline — what a draft branches from

**Published pages:**
- The canonical revision is the `ContentRevision` whose snapshot fingerprint matches the current `Page` record — i.e., the revision most recently restored into the Page by `ContentRevisionRestorer.restore()` (publication or manual publish). It is identified by matching `ContentFingerprint::of(ContentSnapshotFactory::forPage($page))` against revision fingerprints, **not** by `revision_number` or `created_at`.
- The canonical reference changes **only** when `ContentRevisionRestorer.restore()` atomically replaces `Page.content` / `page_blocks` / `status` from a snapshot and appends a restore revision. Submitting, approving, or requesting changes does **not** change the canonical baseline — only publication/restore does.
- Publication events (`PublicationRecorder.recordStatusChange()`) audit the status transition; they do not create or alter the canonical reference. The restore revision created inside `restore()` is the canonical reference.

**Never-published pages (status `draft`, no prior publication):**
- The canonical baseline is the `Page` record itself as it currently stands. If no revisions exist, `base_revision_id = NULL` for the first draft branch — meaning "branched from the live Page state with no prior revision."
- If a never-published page already has revisions (e.g., a prior rejected review cycle), the canonical baseline is the latest revision that was restored into the Page (origin `restore`), or NULL if none was ever restored.
- The first approved revision becomes publishable when `ReviewIntegrity::currentMatchesApproval($page)` returns true: a latest `Approved` decision plus a fingerprint matching the current Page content. No nonexistent published revision is required.

**Do not assume** the latest row in `content_revisions` is the canonical published revision. A latest row may be an unapproved `origin='save'` draft, a `Submitted` review submission, or a `ChangesRequested` revision — none of which represent published content.

#### 2A.2 Branch-generation identity — immutable branch identifier (Option A, selected)

**Evaluation of options (revised in VE-1E):**

| Option | Description | Verdict |
|---|---|---|
| **A. Logical branch UUID** (selected) | New `branch_id` (UUID, nullable) column on `content_revisions`; all `origin='save'` revisions in the same generation share the same `branch_id`. A new `branch_id` is generated when a new generation starts. | **Selected** — provides unambiguous, immutable branch identity; late review decisions on one revision cannot affect another branch; direct lookup of branch membership. Requires one new column + migration. |
| **B. Branch-generation counter** | New integer column per `(page_id, author_id)` or derived generation number. | Rejected — still requires a new column; less explicit than UUID; doesn't directly link revisions to branches. |
| **C. Deterministic from existing relationships** (rejected) | Branch generation derived from `origin`, `author_id`, `created_at`, and `ContentReview` decisions — no new column. | Rejected — cannot safely handle late review decisions on older revisions. A late `ChangesRequested` on revision A would incorrectly become the global anchor and orphan newer revision B. `author_id`, `created_at`, and `revision_number` alone cannot unambiguously establish which generation a revision belongs to when multiple generations and late decisions exist. `ContentReview` ties decisions to exact `revision_id`, but there is no reverse link from a draft revision to its generation. |

**Why Option A is required:** The existing `ContentRevision`/`ContentReview` schema has no column linking draft revisions within a generation. `ContentReview.revision_id` ties a decision to an exact revision, but there is no reverse link from a draft revision to its generation, and no way to determine "which branch does this revision belong to?" without ambiguous timestamp comparisons. A late review decision on an older submitted revision must never close or invalidate a newer branch — this requires each draft revision to carry its own immutable branch identifier.

**Proposed schema addition:** `content_revisions.branch_id` — UUID, nullable, indexed. All `origin='save'` revisions in the same generation share the same `branch_id`. `branch_id = NULL` for non-draft revisions (`origin = 'create'`, `'restore'`, `'review_submission'`). Existing rows get `NULL`. One active branch per `(page_id, author_id)` at a time; `branch_id` uniquely identifies the branch across all authors and pages.

**Migration implications:** New migration adds nullable `branch_id` UUID column to `content_revisions` with an index. No data migration needed (existing rows are `NULL`). No new table.

**Branch-generation boundaries — submission is the only boundary:**

A branch generation is closed by exactly one event: **submission** of its head revision — a `ContentReview` with `decision = 'submitted'` on that revision's `revision_id`. 

- `ChangesRequested` is a review decision on an already-submitted revision; it does NOT open or close any generation — the generation was already closed at submission. The rejected revision remains immutable.
- `Approved` is a review decision on an already-submitted revision; it does NOT close any generation.
- Publication (`origin='restore'`) does not close any branch; it changes the canonical baseline and may make branches stale (2A.1).
- A late review decision on an older submitted revision affects only that exact revision; it never creates a branch boundary for, or changes the identity of, a newer branch.

**Branch identity:** `branch_id` (UUID). All `origin='save'` revisions in the same generation share the same `branch_id`.

**Active branch selection:**

On `saveDraft` or editor load, `PageDocumentService` resolves the active branch head for `(page_id, author_id)`:

1. Find all `origin='save'` revisions by this author for this page that have a `branch_id`.
2. Group them by `branch_id`. Each group is a generation.
3. A generation is **closed** if its head revision (highest `revision_number` in the group) has a `Submitted` review as its latest decision.
4. The **active branch** is the latest `origin='save'` revision in the latest (most recently created) **open** generation — i.e., the generation whose head has no `Submitted` review.
5. If no open generation exists, there is no active draft branch; editor load presents the live Page state (or canonical baseline for never-published pages).

**Branch creation:**

A new generation (and thus a new `branch_id`) is created implicitly by the first `saveDraft` after a branch-closing event (submission). `PageDocumentService`:
1. Validates the document and checks authorization (`PAGES_UPDATE` or `PAGES_PUBLISH`).
2. Resolves the canonical baseline and sets `base_revision_id` (the canonical baseline revision ID, or NULL for never-published pages with no prior restore).
3. Generates a new `branch_id` (UUID).
4. Creates a new `ContentRevision` (`origin='save'`, `author_id = <editor>`, `base_revision_id` set, `branch_id` set, new `revision_number`) inside a transaction with `lockForUpdate` on the page.
5. Returns `{ draft_revision_id, branch_id, etag }`.

Subsequent `saveDraft` calls in the same generation reuse the same `branch_id`.

**Branch resumption:**

On editor load, `PageDocumentService` presents the current user's active branch head if one exists and is not stale; otherwise presents the live Page state (or canonical baseline for never-published pages). Prompt "Recover unsaved changes?" when a newer non-stale draft exists.

**Branch closure:**

A branch generation is closed when its head revision receives a `Submitted` review. The head revision becomes immutable — no further `saveDraft` may target it. The next `saveDraft` starts a new generation with a new `branch_id`.

**Branch immutability after submission:**

Once a revision has a `Submitted` review, it cannot be modified by `saveDraft`. `PageDocumentService.saveDraft()` validates that the target branch head has no `Submitted` review as its latest decision. Attempting to save to a submitted branch is rejected.

**New branch after lifecycle events:**

| Event | Branch behavior |
|---|---|
| Submission (operation 2) | Submitter's branch head receives a `Submitted` review. That branch generation is closed; the submitted revision is immutable. The next `saveDraft` starts a new generation with a new `branch_id`. |
| Rejection / changes requested | The submitted revision receives a `ChangesRequested` review. The generation was already closed at submission; `ChangesRequested` is not a new boundary. The rejected revision remains immutable history. The next `saveDraft` starts a new generation with a new `branch_id`. |
| Approval (without publication) | The submitted revision receives an `Approved` review. The generation was already closed at submission; `Approved` is not a boundary. The approved revision awaits publication; the editor's next `saveDraft` starts a new generation with a new `branch_id`. |
| Publication | `ContentRevisionRestorer.restore()` creates a restore revision (new canonical baseline). All existing branches go stale (`base_revision_id` superseded). The publishing editor's next `saveDraft` starts a new generation with a new `branch_id` and `base_revision_id` = restore revision ID. |
| Abandonment | Branch is retained as `content_revisions` history; never auto-deleted; recoverable by loading the user's draft revisions for the page by `branch_id`. |

**Retention:** Abandoned branches are retained indefinitely in VE-2 (no TTL, no pruning command). Pruning is deferred to VE-6+ as a configurable maintenance task.

---

#### 2A.3 Draft-branch lifecycle scenarios (corrected — submission-only boundaries)

| # | Scenario | Affected branch | Branch remains active? | Canonical baseline changes? | 409 / auth failure? | Records created |
|---|---|---|---|---|---|---|
| 1 | Editor submits revision A | A's branch (gen 1) | Closed | No | No | `Submitted` `ContentReview` on A's `revision_id` |
| 2 | Editor creates revision B in a new branch while A awaits review | New branch (gen 2, new `branch_id`) | Active | No | No | New `origin='save'` `ContentRevision` with gen 2 `branch_id` |
| 3 | Reviewer approves A after B exists | A's branch (gen 1, already closed) | N/A (closed) | No | No | `Approved` `ContentReview` on A's `revision_id`. B's branch (gen 2) unaffected. |
| 4 | Reviewer requests changes to A after B exists | A's branch (gen 1, already closed) | N/A (closed) | No | No | `ChangesRequested` `ContentReview` on A's `revision_id`. B's branch (gen 2) unaffected. |
| 5 | Editor saves revision C after the review decision on A | B's branch (gen 2, still open) | Active | No | No | New `origin='save'` `ContentRevision` with gen 2 `branch_id`. `ChangesRequested`/`Approved` is not a boundary. |
| 6 | Two submissions from different editors occur concurrently | Each editor's own branch (different `author_id`, different `branch_id`) | Each closed on submit | No | No (row locks serialize) | Two `Submitted` `ContentReview`s on different `revision_id`s |
| 7 | Two browser sessions belonging to the same editor submit or save concurrently | Same branch (same `author_id`, same `branch_id`) | First succeeds; second gets 409 | No | Yes — 409 on etag mismatch; second submit throws "already awaiting review" | First save/submit creates revision+review; second is rejected |
| 8 | Another editor publishes while an unrelated branch is active | Unrelated branch goes stale | Active but stale | Yes (restore revision) | No | Restore `ContentRevision` + `PublicationEvent` |
| 9 | An approved revision becomes stale before publication | Approved revision's branch | N/A | No | Yes — `assertPublishable()` throws (fingerprint mismatch) | None; publish blocked |
| 10 | A delayed or repeated review action on an already-decided revision | That revision's branch | N/A (closed) | No | Yes — `ReviewWorkflowException` ("no pending review submission") | None; no new review record |

**Preventing confusion of old revisions with the active branch:** Because each revision carries its own immutable `branch_id`, a submitted, rejected, or stale revision is never mistaken for the active branch. Active branch selection filters to `origin='save'` revisions in open generations (head has no `Submitted` review). A late `ChangesRequested` or `Approved` on revision A touches only A's exact `revision_id`; it never closes or changes B's branch (different `branch_id`).

---

#### 2A.4 Concurrency and integrity (corrected)

**Concurrent session coordination:**

- Saves for the same `(page_id, author_id, branch_id)` are serialized by `lockForUpdate()` on the page record inside a transaction (reusing `ContentRevisionRecorder`'s pattern).
- Optimistic concurrency: each `saveDraft` response includes an `etag` (the branch head's fingerprint). A subsequent `saveDraft` must send `If-Match: <etag>`; a mismatch returns 409 Conflict with the current document, and the client must re-fetch and re-apply.
- Two browser sessions for the same user share the same branch (`branch_id`) and contend on the same row lock — only one save succeeds at a time.
- Two submissions from the same user: `ReviewService.submit()` checks `pendingSubmissionFor($record)` — if the latest decision is already `Submitted`, it throws `ReviewWorkflowException` ("already awaiting review"). The second submission is rejected; no new review record.

**Branch ownership:**

- `saveDraft` scopes revisions by `author_id` + `revisionable_id` + `branch_id`. Only the author can advance their own branch head. One active branch per user per page; no cross-author branch sharing.

**Submitted revision immutability:**

- Once a revision has a `Submitted` review, `saveDraft` will not target it as a branch head (its generation is closed). A new generation with a new `branch_id` must be started for further edits. Enforced in `PageDocumentService.saveDraft()`.

**Revision numbering and ordering:**

- `revision_number` is gap-free per record, assigned by `ContentRevisionRecorder` under `lockForUpdate()` (verified existing behavior). Draft revisions within a generation have incrementing numbers; generations share the same numbering sequence per page.

**Optimistic concurrency conflicts:**

- Returned as HTTP 409 Conflict with the current document and etag. The client re-fetches the current document, re-applies changes, and retries. Never silently overwrites.

**Stale-branch detection:**

- Measured against the canonical baseline revision ID (2A.1), not the latest `content_revisions` row. A branch is stale when its head's `base_revision_id` differs from the canonical baseline. Checked on editor load and explicit save. Staleness is per-branch (`branch_id`); one branch going stale does not affect another.

**No silent rebase or cross-branch overwrite:**

- Each generation (`branch_id`) is independent. Saves only affect the current author's branch head. `base_revision_id` is set at generation creation and does not auto-update on save (staleness persists until explicit re-base in VE-5+). No branch ever overwrites another branch's content or the Page record. A late review decision on revision A (branch_id = X) never touches revision B (branch_id = Y).

**Transaction and row-lock boundaries:**

- `saveDraft`: single transaction with `lockForUpdate()` on the page; creates the draft revision; commits. On failure, full rollback — no partial draft state.
- `submit`: `ReviewService.submit()` runs in its own transaction (verified existing).
- `restore`/`publish`: `ContentRevisionRestorer.restore()` runs in a single transaction with `lockForUpdate()` and `assertPublishable()` gating (verified existing). On failure, full rollback — no partially replaced content.
- Maker-checker, exact-revision approval, publication authorization, and atomic publication rules are all preserved (existing `ReviewService`, `ReviewIntegrity`, `ContentRevisionRestorer`, `PagePolicy`). A review decision never implicitly publishes content.

---

### 2B. Nested document rendering — recursive BlockRenderer

#### Problem

`BlockRenderer::render()` iterates a flat list of blocks and renders each independently. `page_blocks` has no `parent_uuid`, so containers cannot nest children. VE-1 Mode 2 requires nested structural components (container → hero, container → columns → rich_text, etc.).

#### Design

**Database:** Extend `page_blocks` with `parent_uuid` (nullable UUID FK to `page_blocks.uuid`) and `design` (nullable JSON). `parent_uuid = NULL` means top-level. Application validation enforces same-page parent (the DB FK alone does not enforce same-page).

**Tree reconstruction (PHP):**
```php
// PageBlock gains a self-referencing relationship:
public function children(): HasMany
{
    return $this->hasMany(PageBlock::class, 'parent_uuid', 'uuid')
        ->orderBy('sort_order')->orderBy('id');
}
```
The renderer loads all blocks for a page, indexes by `uuid`, and links children to parents in memory. One query, N+1-free.

**Recursive rendering:**
- `BlockRenderer::render(Page $page)` builds the forest (roots = `parent_uuid IS NULL`), ordered by `sort_order`.
- `renderNode(PageBlock $block, array $childrenHtml)` renders the block's partial, passing the already-rendered children HTML as `$children`.
- Containers render their wrapper + `{{ $children }}`. Leaf blocks ignore `$children`.
- Depth-first, fail-closed: if a child block is invalid/unknown, it is skipped (logged) but siblings and the container still render.

**Container component contract (proposed additions to `Block`):**

| Method | Purpose |
|---|---|
| `isContainer(): bool` | Whether this block type may have children. Default `false`. |
| `allowedChildTypes(): array` | Block type slugs permitted as direct children. Default `[]` (no children). |
| `maxChildCount(): int` | Maximum direct children. Default `PHP_INT_MAX`. |
| `childWrapperView(): string` | Blade partial that renders children (optional; default renders `$children` inline). |

Existing blocks return `isContainer() = false` unless adapted. New structural primitives (`container`, `section`, `grid`, `columns`) return `true`.

**Parent-child validation (`PageDocumentValidator`):**
- Parent must belong to the same page (`page_id` match).
- No circular references (a node cannot be its own ancestor).
- Max nesting depth (proposed: 6, configurable).
- Max total node count (proposed: 200, configurable).
- `allowedChildTypes()` respected; a block may not accept a child of a disallowed type.
- `maxChildCount()` respected.
- Unique `uuid` within a page.
- Valid `sort_order` per sibling group.

**Nested media references:** Media IDs referenced in a child block's `config`/`design` are collected recursively and synced via `MediaReferenceSynchronizer`, exactly as top-level blocks are today.

**Fail-closed rendering:** Unknown `block_type`, unsupported `schema_version`, invalid `config`, or invalid `design` → block skipped (logged), never rendered. A missing parent (`parent_uuid` refers to a non-existent or cross-page block) → document rejected at validation (422) before persistence, so rendering never sees orphans.

**Changes required (proposed, not implemented):**

| Class | Change |
|---|---|
| `App\Models\PageBlock` | Add `children()` relationship; add `parent_uuid`, `design` to fillable/casts. |
| `App\Support\Blocks\Block` | Add `isContainer()`, `allowedChildTypes()`, `maxChildCount()`, `childWrapperView()`. |
| `App\Support\Blocks\BlockRenderer` | Rewrite `render()` to build the tree and render recursively; pass `$children` to partials. |
| `App\Support\Blocks\BlockRegistry` | No change (registry is type-based; works for containers). |
| Blade partials (`resources/views/pages/blocks/*.blade.php`) | Container partials receive `$children` and render it; existing leaf partials unchanged (ignore `$children`). |
| `ContentSnapshotFactory::forPage()` | Include `parent_uuid` and `design` in each block row. |
| `ContentRevisionRestorer::normalizePageBlocks()` / `syncPageBlocks()` | Carry `parent_uuid` and `design`. |

---

### 2C. Legacy Filament Page Builder compatibility

#### Problem

The existing Filament `PageForm` uses Filament's `Builder` component, which expects a **flat** list of blocks (`blocks` payload: list of `{type, data:{..., _key, _label, _enabled}}`). It has no concept of nesting. If a page contains nested VE nodes (any `parent_uuid != NULL`), opening it in the flat Builder risks silently flattening or deleting nested children.

#### Options

| Approach | Description | Safety | Verdict |
|---|---|---|---|
| 1. Read-only legacy editor for VE-managed pages | If a page has any nested node, the Filament Builder is disabled/read-only; shows "Edit in Visual Editor" link. | **Highest** — flat Builder never touches nested nodes. | **Recommended** |
| 2. Explicit editor-mode restrictions | A page has a `content_mode` (`blocks` vs `visual`). VE-managed pages route to VE; flat Builder only for flat pages. | High, but requires a mode field and switching logic. | Acceptable alternative |
| 3. Full backward-compatible tree editing | Extend Filament Builder to support nested blocks. | Complex; high risk of data loss during transition. | Rejected (VE-2+) |

#### Recommended decision: Option 1 (read-only legacy editor for VE-managed pages)

- A page is considered **VE-managed** when `page_blocks` contains any row with `parent_uuid IS NOT NULL` (nested content), or when it was last saved through the Visual Editor.
- When opening such a page in Filament's `PageForm` (`/admin/pages/{record}/edit`):
  - The `blocks` Builder field is rendered **read-only** (or hidden), displaying the existing top-level structure as a summary.
  - A prominent banner links to the Visual Editor route (`/admin/visual-editor/{page}`) with "This page uses nested visual-editing content. Edit it in the Visual Editor."
  - Save in Filament is blocked for the blocks field (validation rejects any attempt to write a flat payload to a nested page).
- Pages that are purely flat (no `parent_uuid`) continue to work in the existing Filament Builder exactly as today — no change to Mode 1.
- **Never** allow the flat Builder to load, flatten, or delete nested nodes. The `syncBlockRows()` `updateOrCreate` pattern must not run against a nested page from Filament.

#### Migration implications

None for existing data (all existing blocks have `parent_uuid = NULL`, so all existing pages remain editable in Filament). Newly nested pages opt into VE-only editing.

---

### 2D. Canonical document schema — single source of truth

#### Problem

The prior draft used `props`, `config`, `design`, `responsive`, `parent_uuid`, `sort_order` without a precise mapping, risking redundant or inconsistent storage.

#### Canonical JSON document (API shape)

```json
{
  "document_version": 1,
  "page": {
    "id": 42,
    "title": "...",
    "slug": "...",
    "content_type": "blocks",
    "content_version": 3,
    "template": "default",
    "status": "draft",
    "excerpt": "...",
    "seo": { "meta_title": "...", "meta_description": "...", "canonical_url": null }
  },
  "nodes": [
    {
      "uuid": "a1b2c3d4-...",
      "parent_uuid": null,
      "block_type": "container",
      "sort_order": 0,
      "schema_version": 1,
      "is_enabled": true,
      "label": "Hero section",
      "props": { "tag": "section" },
      "design": {
        "spacing": { "padding_top": "sp-6" },
        "responsive": {
          "tablet": { "spacing": { "padding_top": "sp-4" } },
          "mobile": { "visibility": { "hide": false } }
        }
      }
    }
  ],
  "media_ids": [12],
  "etag": "sha256:..."
}
```

#### Exact database mapping

| Document key | `page_blocks` column | Stored as | Validated by |
|---|---|---|---|
| `uuid` | `uuid` | UUID string | `PageDocumentValidator` (unique, same page) |
| `parent_uuid` | `parent_uuid` | nullable UUID | `PageDocumentValidator` (same page, no cycle) |
| `block_type` | `block_type` | string | `BlockRegistry::has()` |
| `sort_order` | `sort_order` | integer | `PageDocumentValidator` (sibling ordering) |
| `schema_version` | `schema_version` | integer | `Block::schemaVersion()` |
| `is_enabled` | `is_enabled` | boolean | — |
| `label` | `label` | nullable string | `PageDocumentValidator` (<=80 chars) |
| `props` | `config` | JSON array | `Block::validatedConfig()` (the block's rules) |
| `design` | `design` | nullable JSON array | `DesignStyleCompiler` (token allow-list) |
| `responsive` | `design.responsive` | nested inside `design` | `DesignStyleCompiler` (per-breakpoint overrides) |

**Key rule:** `responsive` is stored **inside** `design` (as `design.responsive.<breakpoint>`), NOT as a separate database column. This avoids redundancy: the document API exposes `responsive` at the node level for convenience, but it maps to `design.responsive` on read/write. No separate `responsive` column.

**Field `props` ↔ `config`:** `props` is the API/document name; `config` is the database column name. They are the same data. `Block::validatedConfig()` validates `props`/`config`. No duplication.

#### Document fingerprint

Generated by `ContentFingerprint::of($snapshotArray)` over the canonical snapshot array (recursively sorted associative keys, list order preserved). This is exactly what `ContentSnapshotFactory` + `ContentFingerprint` already do for revisions. The snapshot array includes `parent_uuid` and `design` (additive fields; no format version bump needed).

#### Version upgrades and legacy documents

- `schema_version` (per block, on `page_blocks`): existing per-block migration mechanism. A block whose stored `schema_version` > the registered block's `schemaVersion()` is skipped at render (fail-closed).
- `content_version` (per `Page`): increments on each structural save/publish. Preview hardcodes `1` today — must be fixed to round-trip `$snapshot['content_version'] ?? 1`.
- `document_version` (API contract, starts at 1): bumped only when the JSON document contract changes; readers are backward-compatible (ignore unknown keys, require known keys).
- **Legacy documents:** Existing blocks have `parent_uuid = NULL`, `design = NULL`, `config` as before. They render flat through the same pipeline — zero migration, zero visual change.

---

### 2E. Autosave and concurrent editors — multi-user draft ownership

#### Compared approaches

| Approach | Description | Pros | Cons | Verdict |
|---|---|---|---|---|
| **A. One autosave per page** | Single shared draft row per page, overwritten by any editor. | Simplest. | Last write wins; editor B overwrites editor A's draft; no ownership; draft recovery ambiguous. | Rejected |
| **B. Independent per-user draft branches** (recommended) | Each editor's autosave creates/updates that editor's own `ContentRevision` (`origin='save'`) draft branch for the page (see 2A). Each editor recovers their own draft. | Per-user ownership; no cross-editor overwrites; draft recovery per user; no new table — reuses `content_revisions`. | Draft revisions accumulate as history (deduped by fingerprint when unchanged); two editors can still conflict on explicit save (handled by etag). | **Recommended** |
| C. Exclusive editing lease | Lock a page to one editor; others blocked. | No concurrent conflicts. | Blocks other editors; lease expiry/stale-lock complexity; poor UX for a CMS. | Rejected (VE-2+) |

#### Recommended design: per-user draft branches (no separate table)

Autosave reuses the draft branch model from section 2A — **no separate `page_autosave_drafts` table is introduced** (avoiding a second content store). Each editor's autosave writes to their own `ContentRevision` (`origin='save'`) draft branch.

**Behavior:**

- **Autosave (`POST .../autosave`):** Writes the document JSON as a new draft revision for the current editor's branch (`origin='save'`, `author_id = <editor>`, `base_revision_id` updated). **No review created**, no Page mutation, no `If-Match` etag (it is a personal draft). Fingerprint dedup means unchanged autosaves do not create a new revision. Debounced client-side (e.g., 2 s).
- **Draft recovery:** On editor load, `PageDocumentService` presents the current user's latest draft branch for the page if one exists and is not stale (per 2A stale-draft detection); otherwise presents the live Page state. Prompt: "Recover unsaved changes?" when a newer non-stale draft exists.
- **Stale draft invalidation:** A draft is stale when its `base_revision_id` differs from the page's canonical baseline revision ID (per 2A stale-draft detection). Stale drafts are never silently discarded or auto-published; the editor is prompted to re-base or continue on the stale base.
- **Concurrent editing:** Two users editing the same page each have their own draft branch. On **explicit save** (`POST .../document`), optimistic concurrency via `If-Match: <etag>`; mismatch → 409 Conflict with the current document, client must re-fetch and re-apply. Row locks (`lockForUpdate`) on the page during save (reuse `ContentRevisionRecorder`'s pattern).
- **Explicit save behavior:** Validates, writes to draft revision (per 2A), creates revision if fingerprint changed, returns new etag.
- **Governance:** Autosave writes only to `content_revisions` (origin `save`), never to `Page`, never triggers review/publication. It cannot bypass maker-checker.

---

### 2F. Security and preview — refined CSP and iframe design

#### Principle

Same-origin iframe sandboxing does **not** provide strong isolation (editor and preview share origin; `allow-scripts allow-same-origin` is limited). The real boundaries are: authentication, authorization, server-only snapshots, `noindex`/`no-store`, and CSP. Do not claim sandboxing alone is sufficient.

#### CSP policy by route group

| Route group | CSP policy | Rationale |
|---|---|---|
| **Public pages** (`/{slug}`) | `default-src 'self'`, `script-src 'self'`, `style-src 'self' 'unsafe-inline'`, `img-src 'self' data: <media URLs>`, `object-src 'none'`, `base-uri 'self'`, `frame-ancestors 'none'` | Public pages must not be embedded (clickjacking). `unsafe-inline` for Tailwind-generated inline styles; tightenable later via nonces/CSS vars. |
| **Filament admin** (`/admin/*` except preview/editor) | No CSP currently emitted anywhere in the app (verified by grep across `app/`). Do **not** claim Filament manages CSP. Add `frame-ancestors 'self'` only when a policy is approved. | Avoid asserting unverified behavior; no CSP exists today. |
| **Editor route** (`/admin/visual-editor/{page}`) | `default-src 'self'`, `script-src 'self'`, `style-src 'self' 'unsafe-inline'`, `frame-ancestors 'none'`, `object-src 'none'` | Editor shell is not embedded. |
| **Preview route** (`/admin/pages/{page}/preview`) | `default-src 'self'`, `script-src 'self'`, `style-src 'self' 'unsafe-inline'`, `frame-ancestors 'self'`, `object-src 'none'` | Authenticated preview **is** embedded by the same-origin Visual Editor iframe, so `frame-ancestors 'self'` permits same-origin embedding while blocking third-party embedding. `noindex, nofollow`, `Cache-Control: no-store, private` (already set). |

**CSP vs iframe sandbox (distinct mechanisms):** CSP `frame-ancestors` is an HTTP response header controlling *who may embed* the page. The HTML `sandbox` attribute on the `<iframe>` tag controls *what the embedded content may do* (scripts, same-origin, forms, etc.). They are complementary, not interchangeable, and `sandbox` does not replace CSP. The preview iframe's `sandbox` attribute is set as restrictively as the rendered public page allows; since the preview runs the public page (which may need scripts), `allow-scripts` may be required. The real security boundary is authentication + server-only nonce snapshots + CSP — not sandboxing alone.

**Implementation:** CSP via Laravel middleware (a new `CspHeaderMiddleware` or added to existing route groups) applied selectively to route groups. **Not** implemented in this phase; decision requires approval.

#### Preview iframe requirements

- The preview iframe loads `GET /admin/pages/{page}/preview?embed=1&state=nonce`.
- Authentication + `Gate::authorize('view', $page)` enforced by `PagePreviewController` (existing).
- `?state` nonce: unguessable UUID; snapshot payload stored server-side in cache (existing `PagePreviewSnapshot`, TTL 900s); only the nonce travels in the URL; payload never client-side; bound to page ID.
- Preview headers (existing): `Referrer-Policy: no-referrer`, `Cache-Control: no-store, private`, meta `robots: noindex, nofollow`.
- The preview renders the same `pages.show` Blade + `PageContentRenderer` → `BlockRenderer` as the public page (existing). Draft content is never served publicly.
- **`allow-scripts allow-same-origin` is acknowledged as limited isolation.** The iframe's `sandbox` attribute should be as restrictive as possible while still allowing the public page to function. Since the preview renders the public page (which may need scripts), full `allow-scripts` may be required; the security boundary is auth + server-only snapshot + CSP `frame-ancestors 'self'`, not the sandbox attribute.

#### Nonce handling

- Nonce = `Str::uuid()` (unguessable).
- Stored in `cache` with key `page-preview:{nonce}`, value `['page_id' => ..., 'snapshot' => ...]`, TTL 900s.
- `PagePreviewSnapshot::get(nonce, pageId)` validates UUID format, page binding, array shape; returns `null` on missing/expired/malformed/cross-page.
- No public preview tokens; anonymous visitors cannot access drafts.

#### Draft leakage prevention

- Drafts stored in `content_revisions` as per-user draft branches (authenticated, per user; see 2A/2E) and revisions are audit snapshots, not public.
- `PublicPageController` uses `published()` scope — drafts never reach the public URL.
- Preview requires authentication + `view` permission.
- `modelFromSnapshot` builds a non-persisted `Page`; never writes to the database.

#### Separate preview origin?

**Not necessary.** Same-origin is sufficient given: authentication, `Gate::authorize('view')`, nonce-bound server-only snapshots, `noindex`/`no-store`, and CSP `frame-ancestors 'self'` for the preview (same-origin embed by the editor only). A separate origin would add cookie/session complexity (cross-origin auth) without proportional security benefit. Decision documented as requiring approval if the team prefers origin isolation.

---

### 2G. Exact revision governance — operation separation and invariants

**Five operations, strictly separated (approval never silently becomes publication):**

| # | Operation | What happens | Creates revision? | Creates review? | Publishes? | Authorized by |
|---|---|---|---|---|---|---|
| 1 | **Save draft** | `PageDocumentService::saveDraft()` creates a `ContentRevision` (`origin='save'`) for the editor's branch; `base_revision_id` set to canonical baseline. | Yes (draft, origin=save) | No | No | `PAGES_UPDATE` (draft) or `PAGES_PUBLISH` (published page) |
| 2 | **Submit exact revision** | `ReviewService.submit(page, actor, ...)` against a **specific** draft `ContentRevision.id`; creates `Submitted` `ContentReview` on that exact revision. | No new | Yes (Submitted) | No | `PAGES_UPDATE` |
| 3 | **Approve / request changes** | `ReviewService.approve()` (maker-check: approver ≠ author) creates `Approved` review; `requestChanges()` creates `ChangesRequested`. | No new | Yes (Approved / ChangesRequested) | No | `PAGES_APPROVE` / `PAGES_REJECT_REVIEW` |
| 4 | **Publish approved revision** | `ContentRevisionRestorer.restore($approvedRevision, $actor)` in one transaction: atomically replaces `Page.content`/`page_blocks`/`status` from the approved snapshot, appends restore revision, enforces `assertPublishable()` if exposed. | Yes (restore) | No (already approved) | Yes | `PAGES_PUBLISH` |
| 5 | **Record publication event** | `PublicationRecorder.recordStatusChange()` records the transition; `ScheduledPublisher` respects `ReviewIntegrity::publicationAllowed()`. | No | No | Yes (audit) | `PAGES_PUBLISH` |

**Invariants:**

- **Maker-checker:** The author of a draft revision cannot approve or request changes on it (`ReviewService.approve()` / `requestChanges()` reject `author_id === actor`). Verified existing implementation.
- **Exact revision fingerprint:** Approval is bound to the exact `ContentRevision.id`. `ReviewIntegrity::currentMatchesApproval()` requires the latest decision to be `Approved` AND a revision with that decision whose fingerprint matches the current Page content. Verified existing implementation.
- **Approval invalidation after content changes:** Any change to the Page content after approval changes the fingerprint, so `currentMatchesApproval()` returns false and `assertPublishable()` throws. Approval is never inherited by later edits. Verified existing implementation.
- **Publication authorization:** Operation 4 requires `PAGES_PUBLISH` and `PagePolicy::publish`/`schedule` (draft or scheduled status). Verified existing implementation.
- **Atomic restoration and publication:** `ContentRevisionRestorer.restore()` runs inside a single `DB::transaction()`. On any failure everything rolls back; a failed publication can never leave partially replaced content. Verified existing implementation.
- **Concurrent publication attempts:** `ContentRevisionRestorer` and `ContentRevisionRecorder` both use `lockForUpdate()` on the record. A second concurrent publication attempt blocks on the row lock, then either succeeds on the now-current content (re-checking `assertPublishable()`) or fails if the content is no longer approved. Verified existing implementation.
- **Scheduled publication:** `ScheduledPublisher.run()` re-reads each record under a row lock, re-checks status, and calls `ReviewIntegrity::publicationAllowed()` before transitioning. Blocked records stay scheduled and are logged. Verified existing implementation.
- **Works for published and never-published pages:** For never-published pages (status `draft`), operations 1–3 proceed identically; operation 4 publishes for the first time (restore sets `status`/`published_at` via the normal Page lifecycle in `restorePage()` / Page model boot `saving`). No nonexistent published revision is required.

**Approval must never silently become publication.** Operation 3 (approve) only marks the exact revision as approvable. Operation 4 (publish) is a separate, authorized action. No code path in `ReviewService` or `ReviewIntegrity` triggers publication.

---

## 3. Revised phased roadmap

| Phase | Objectives | Scope | Explicit exclusions | Dependencies | Deliverables | Acceptance criteria | Focused tests | Exit conditions |
|---|---|---|---|---|---|---|---|---|
| **VE-1** | Architecture blueprint | Audit existing system; produce design document. | No code. | None | `docs/visual-editor/VE-1-architecture.md` | Document reviewed and approved. | N/A | Architecture sign-off. |
| **VE-1A** | Architecture corrections + approval | Resolve draft/live split, nested rendering, legacy Builder compatibility, canonical schema, autosave concurrency, CSP. | No code. | VE-1 | Revised `docs/visual-editor/VE-1-architecture.md` | Corrections approved; decisions documented. | N/A | Design approval. |
| **VE-2** | Backend document foundation | `page_blocks` migration (`parent_uuid`, `design`); `PageDocumentBuilder`, `PageDocumentValidator`, `PageDocumentPersister`, `PageDocumentService`; document read/save APIs; draft revision (origin `save`); proposed `base_revision_id` column on `content_revisions`; cross-page UUID ownership fix. | No React; no frontend; no custom HTML/CSS editor; no separate autosave draft table. | VE-1A approval; dependency approval (none for backend). | Migrations; backend services; API routes; unit + feature tests. | Save creates draft revision only; 409 on etag mismatch; nested docs validate; stale draft detection; legacy pages render unchanged. | Validator, persister, service, snapshot/restore, stale draft, security (cross-page UUID). | Backend APIs pass tests; legacy compatibility verified. |
| **VE-3** | React editor shell and canvas | Vite React entry point; editor shell route; canvas; layer tree; component library; document state (Zustand + Immer); selection manager; undo/redo; viewport toolbar. | No property inspector; no save/publish (VE-5); no media upload. | VE-2; React/TS dependencies approved. | React app; `resources/js/visual-editor/*`; Vite config entry. | Shell loads authenticated; canvas renders document; layer tree reflects tree; selection syncs; undo/redo works. | React component tests (Vitest if adopted). | Shell + canvas functional in dev. |
| **VE-4** | Component interaction and property inspector | Property inspector (props + design tokens); responsive toolbar; add/remove/duplicate/reorder; DnD (dnd-kit); media picker integration (existing media IDs). | No custom HTML/CSS editor; no rich-text ProseMirror in canvas (VE-5+). | VE-3. | Property inspector UI; DnD interactions; media picker modal. | Select node → inspector shows controls; DnD reorders/nests; image picker returns media ID. | DnD, inspector, selection tests. | Interactive editing functional in dev. |
| **VE-5** | Save, preview, autosave and governance integration | Explicit save (409 conflict), autosave drafts, draft recovery, preview snapshot/nonce, submit/approve/publish flow, `ReviewIntegrity` gating, `PublicationRecorder`, `ScheduledPublisher` compatibility. | No real-time collaboration; no second approval system. | VE-2, VE-3, VE-4. | Save/autosave/preview endpoints; governance integration tests. | Save does not expose unapproved draft; approve → restore → publish atomic; autosave never creates revision; scheduled publish respects `ReviewIntegrity`. | Save conflict, autosave/recovery, preview nonce, review workflow, scheduled publish blocked. | Governance integration passes; maker-checker intact. |
| **VE-6** | Security, compatibility and production verification | CSP headers; preview iframe sandbox/CSP (`frame-ancestors 'self'` for same-origin editor embed only); legacy Filament Builder read-only for nested pages; fail-closed rendering; production build (no Node runtime); deployment verification. | No new auth infrastructure. | VE-5. | CSP middleware; CSP-tested routes; compatibility doc; production build verified. | CSP applied per route group; preview embeddable by same-origin editor only; nested pages read-only in Filament; `npm run build` works; no Node in prod. | Security tests, CSP header tests, legacy Builder compatibility tests. | Production-ready; security review passed. |
| **VE-7** | Custom HTML/CSS editor (future, separately approved) | Paste/upload HTML/CSS; strict sanitization; CSS scoping; sandboxed preview; no arbitrary JS/PHP. | **Not VE-1.** Separate security review required. | VE-6 + separate approval. | — | — | — | Separate approval gate. |

---

## 4. Architecture quality requirements (how this document meets them)

| Requirement | How addressed |
|---|---|
| Actual repository classes/methods | All verified findings cite exact file paths and class/method names (sections 1.x). |
| Verified vs proposed distinguished | Section 1 = verified facts; sections 2–6 and 7A–7B = proposed designs marked "proposed, not implemented". |
| No duplicate services/systems | Reuses `ContentRevision*`, `ContentReview*`, `ReviewService`, `ReviewIntegrity`, `PublicationRecorder`, `ScheduledPublisher`, `MediaStorageService`, `PagePreviewController`, `PagePolicy`, `BlockRegistry`, `BlockRenderer`, `PageContentRenderer` (section 5.3 of original, preserved). |
| Preserve public Blade rendering | Public page still renders via `PublicPageController` → `pages.show` → `PageContentRenderer` → `BlockRenderer`. No React public renderer. |
| Preserve maker-checker governance | Draft/live split uses `ContentRevision` + `ReviewService` + `ReviewIntegrity`; `ScheduledPublisher` unchanged; publication via `ContentRevisionRestorer` + `PublicationRecorder`. |
| Preserve existing page data | Additive migration (`parent_uuid`, `design` nullable); existing rows get NULLs; flat rendering unchanged. |
| Migration + rollback implications | Section 2D/2E; additive migration, rollback drops columns (nested data lost on rollback, Mode 1 unaffected). |
| Mermaid diagrams | Sections 2A (draft/publish flow) and 1.x original diagrams preserved. |
| Unresolved decisions documented | Section 5. |

---

## 5. Service and component responsibilities (revised)

| Service | Responsibility | New/existing |
|---|---|---|
| `PageDocumentService` | Orchestrates saveDraft/publishDraft/autosave/recovery; draft/live separation boundary; transaction coordinator. | New |
| `PageDocumentBuilder` | Assembles canonical document JSON from `Page` + `page_blocks` (tree built from `parent_uuid`). | New |
| `PageDocumentValidator` | Document validation: depth, node count, parent-child, cycles, UUID uniqueness, page ownership, component schemas, design values, media references. | New |
| `PageDocumentPersister` | Writes nodes to `page_blocks` (upsert by uuid with page-ownership check), deletes removed, syncs `MediaReference`, updates `content_version`. | New |
| `PageBlockPayloadValidator` | Validates one block's `props`/`config` via `Block::validatedConfig()` plus `design` via `DesignStyleCompiler`. | New (thin) |
| `PageManifest` | Component manifest from `BlockRegistry` + visual-only components (`isContainer`, `allowedChildTypes`, `designSchema`). | New |
| `DesignStyleCompiler` | Validates/normalizes/compiles design tokens; rejects raw CSS; resolves `design.responsive`. | New |
| `ContentRevisionRecorder` | Existing — draft revision (origin `save`) + approval/restore revisions. | Existing |
| `ReviewService` | Existing — submit/approve/requestChanges; maker-check. | Existing |
| `ReviewIntegrity` | Existing — publication gating by exact fingerprint. | Existing |
| `ContentRevisionRestorer` | Existing — atomic restore of approved revision into `Page`; `assertPublishable()` if exposed. | Existing |
| `PublicationRecorder` / `ScheduledPublisher` | Existing — publication audit + scheduled publish respecting `ReviewIntegrity`. | Existing |
| `PagePreviewSnapshot` | Existing — nonce-bound draft snapshot cache, TTL 900s. | Existing |
| `PagePreviewController` | Existing — preview shell + `modelFromSnapshot` (fix: round-trip `content_version`, carry `parent_uuid`/`design`). | Existing (fix needed) |
| `MediaStorageService` / `MediaReferenceSynchronizer` | Existing — media upload, references, deletion protection. | Existing |

---

## 6. Final canonical document schema (summary)

**API document node:**
```json
{
  "uuid": "<uuid>",
  "parent_uuid": "<uuid>|null",
  "block_type": "<string>",
  "sort_order": <int>,
  "schema_version": <int>,
  "is_enabled": <bool>,
  "label": "<string>|null",
  "props": { ... },
  "design": { "spacing": {...}, "responsive": { "<bp>": {...} } }
}
```

**DB mapping:** `props`→`config`; `design` (incl. `responsive`)→`design`; `parent_uuid`→`parent_uuid`; `sort_order`→`sort_order`; `uuid`→`uuid`; `block_type`→`block_type`. No redundant fields. `responsive` lives inside `design`, not a separate column.

**Fingerprint:** `ContentFingerprint::of()` over canonical snapshot (existing mechanism; `parent_uuid`/`design` additive).

---

## 7. Decision register — all nine decisions resolved

| ID | Decision | Chosen resolution | Reasoning and trade-offs | Impact on existing architecture | VE-2 implications | Mandatory for VE-2? |
|---|---|---|---|---|---|---|
| D1 | **Draft/live separation semantics:** Should VE "save" mutate the `Page` record, or create a draft revision without touching `Page`? | **Adopt per-user draft branches.** VE save creates a `ContentRevision` (`origin='save'`, `base_revision_id`) without mutating `Page`. Publication restores via `ContentRevisionRestorer.restore()`. | Reuses existing revision system; no new tables; public never sees unapproved draft; per-user ownership prevents cross-editor overwrites. Trade-off: "save" no longer mutates `Page` until publish — behavioral change from current Filament behavior. | Behavioral change: `PageDocumentService` (new) owns VE saves; `Page` record is read-only for VE until publish. Existing `PagePolicy::update` still applies. | `PageDocumentService` saveDraft writes draft revision only; `PageDocumentPersister` writes to `page_blocks` via draft revision snapshot, not directly to `Page`. | **Yes** |
| D2 | **Dependencies:** Add React, TypeScript, `@vitejs/plugin-react`, Zustand, Immer, dnd-kit to `package.json`? | **Deferred to VE-3.** VE-2 is backend-only; no frontend dependencies required. Add at VE-3 when React shell is built. | VE-2 delivers PHP APIs and persistence; no React/TypeScript needed until VE-3 shell. Avoids premature dependency approval. | No impact. | None for VE-2. `package.json` unchanged in VE-2. | **No** (VE-3 only) |
| D3 | **CSP headers:** Add route-group CSP (public/admin/editor/preview)? | **Adopt policy; implement at VE-6.** Public `frame-ancestors 'none'`, editor `frame-ancestors 'none'`, preview `frame-ancestors 'self'`. No CSP currently in `app/`; do not claim Filament manages it. | Protects against clickjacking; preview allows same-origin editor embed. Trade-off: may break inline Filament scripts — test in staging first. | No CSP exists today; new `CspHeaderMiddleware` needed at VE-6. | VE-2 documents the policy but does not implement CSP middleware. | **No** (VE-6) |
| D4 | **Autosave draft store:** Separate table (`page_autosave_drafts`) vs. reuse `content_revisions`? | **Reuse `content_revisions`** — per-user draft branches (`origin='save'`, `base_revision_id`). No separate table. | Avoids a second content store; no duplicate revision system; per-user ownership; fingerprint dedup prevents bloat. | No new table; drafts are `ContentRevision` rows. | `PageDocumentService::saveDraft` / autosave writes to `content_revisions`. | **Yes** |
| D5 | **VE-1 blocks-only scope:** Support HTML-mode pages in MVP? | **Blocks-only.** VE-1/VE-2 requires `content_type = blocks`; HTML-mode pages not supported in MVP. | `content_type = blocks` is "Reserved for the future block-based Visual Page Builder" (verified `Page.php:42-50`). HTML pages keep existing `content` field path. | `PageDocumentValidator` rejects `content_type !== blocks`. | VE-2 document APIs require `blocks` content type; HTML pages continue via existing Filament path. | **Yes** |
| D6 | **Limits:** Max nesting depth and max node count? | **Depth = 6, nodes = 200, both configurable.** | Prevents deeply nested/circular structures and runaway documents. Trade-off: configurable limits require config keys; defaults are conservative. | No existing impact; `PageDocumentValidator` enforces limits. | `PageDocumentValidator` enforces depth and node count; config keys added at VE-2. | **Yes** |
| D7 | **Legacy Builder:** How should Filament Page Builder handle VE-managed (nested) pages? | **Read-only for VE-managed pages.** If any `parent_uuid IS NOT NULL`, the flat Builder is disabled/read-only with "Edit in Visual Editor" banner. Flat pages unchanged. | Highest safety — flat Builder never touches nested nodes. Alternative (mode field) was acceptable but requires more schema. Rejected option (extend Builder for nesting) is too risky. | `PreparesPageData::syncBlockRows()` must not run against nested pages from Filament; validation rejects flat payloads on nested pages. | VE-2 adds page-ownership check to persistence; VE-6 adds Builder read-only gating. | **Partially** (persistence ownership fix in VE-2; Builder UI gating in VE-6) |
| D8 | **Vite React entry point:** Add `resources/js/visual-editor/app.tsx` to `vite.config.js`? | **Deferred to VE-3.** VE-2 is backend-only; no Vite React entry needed. | VE-2 delivers PHP APIs; React entry point only needed when shell is built at VE-3. | No impact. | None for VE-2. | **No** (VE-3) |
| D9 | **Preview origin:** Same-origin sufficient, or separate origin required? | **Same-origin sufficient.** Authentication + `Gate::authorize('view')` + nonce-bound server-only snapshots + CSP `frame-ancestors 'self'` provide adequate protection. Separate origin only if team requires it (separate decision). | Avoids cross-origin cookie/session complexity. Trade-off: separate origin would add isolation but requires cross-origin auth infrastructure. | No impact; preview remains same-origin. | No VE-2 impact; preview compatibility documented (Section 5, item 9). | **No** (deferred; requires owner input if separate origin desired) |

**No decisions remain unresolved.** D2, D3, D8, D9 are explicitly deferred with rationale. D7 is partially resolved (persistence ownership in VE-2; Builder UI gating in VE-6).

---

## 7A. Compatibility verification with existing implementation

Every architecture element below is classified as one of:
- **Existing verified** — confirmed in the repository (file path cited).
- **Required modification** — existing component must be changed; change is specified.
- **New proposed** — new service/schema/class to be created in VE-2.
- **Deferred** — capability deferred to a later phase (VE-3+).

| Component / concern | Classification | Existing verified implementation | Required modification | New proposed | Deferred to |
|---|---|---|---|---|---|
| `ContentRevision` | Existing verified | Immutable append-only; `origin`, `author_id`, `fingerprint`, `snapshot`; `ORIGIN_SAVE` constant (`app/Models/ContentRevision.php`). | None. | — | — |
| `ContentReview` | Existing verified | Immutable decision tied to exact `revision_id`; `Submitted`/`Approved`/`ChangesRequested` (`app/Models/ContentReview.php`). | None. | — | — |
| `ReviewService` | Existing verified | `submit()`/`approve()`/`requestChanges()`; maker-check enforced (`app/Support/Reviews/ReviewService.php`). | `submit()` must accept a specific `ContentRevision.id` rather than deriving from the Page record. | — | — |
| `ReviewIntegrity` | Existing verified | `publicationAllowed()`, `currentMatchesApproval()`, `assertPublishable()` (`app/Support/Reviews/ReviewIntegrity.php`). | None. | — | — |
| `ContentRevisionRecorder` | Existing verified | `record()` with row locks; fingerprint dedup; gap-free numbering (`app/Support/Revisions/ContentRevisionRecorder.php`). | None for draft saves (origin `save` already supported). | — | — |
| `ContentRevisionRestorer` | Existing verified | `restore()` in transaction; appends restore revision; `assertPublishable()` if exposed (`app/Support/Revisions/ContentRevisionRestorer.php`). | `syncPageBlocks()` must carry `parent_uuid`/`design`; `updateOrCreate` must include `page_id` in where clause (foreign-page UUID ownership fix). | — | — |
| `PublicationRecorder` | Existing verified | `record()` / `recordStatusChange()` create `PublicationEvent` rows (`app/Support/Publishing/PublicationRecorder.php`). | None. | — | — |
| `ScheduledPublisher` | Existing verified | Row-locked per record; respects `ReviewIntegrity::publicationAllowed()` (`app/Support/Publishing/ScheduledPublisher.php`). | None. | — | — |
| `PagePolicy` | Existing verified | `update`/`publish`/`schedule`/`submitReview`/`approveReview`/`requestChanges` (`app/Policies/PagePolicy.php`). | None for VE-2; behavioral change that VE save doesn't mutate `Page` is handled by `PageDocumentService`, not policy. | — | — |
| `PagePreviewController` + `PagePreviewSnapshot` | Existing verified | Nonce-bound server-only snapshot cache, TTL 900s; `Gate::authorize('view')`; `modelFromSnapshot` (hardcodes `content_version = 1`) (`app/Http/Controllers/PagePreviewController.php`, `app/Support/Pages/PagePreviewSnapshot.php`). | `modelFromSnapshot` must round-trip `content_version`, carry `parent_uuid`/`design`. | — | — |
| `BlockRegistry` | Existing verified | Singleton, populated at boot; 10 block types (`app/Support/Blocks/BlockRegistry.php`). | None. | — | — |
| `Block` contract | Existing verified | `validatedConfig()` (final, fail-closed); `mediaIds()`; `schemaVersion()` (`app/Support/Blocks/Block.php`). | Add `isContainer()`, `allowedChildTypes()`, `maxChildCount()`, `childWrapperView()`. | — | — |
| `BlockRenderer` | Existing verified | Flat iteration; fail-closed skip (`app/Support/Blocks/BlockRenderer.php`). | Rewrite to build tree from `parent_uuid` and render recursively. | — | — |
| `PageContentRenderer` | Existing verified | Dispatches HTML through `HtmlSanitizer` or blocks through `BlockRenderer` (`app/Support/Pages/PageContentRenderer.php`). | None. | — | — |
| `PageBlock` model | Existing verified | Fillable `uuid, page_id, block_type, sort_order, schema_version, config, label, is_enabled`; no `parent_uuid`/`design` (`app/Models/PageBlock.php`). | Add `parent_uuid`, `design` to fillable/casts; add `children()` relationship. | — | — |
| `PageBlock` persistence (`syncBlockRows`) | Existing verified | `updateOrCreate(['uuid' => ...])` matches on uuid only — foreign block UUID from another page would be reassigned (`app/Filament/Resources/Pages/Concerns/PreparesPageData.php:341-358`). | Add `page_id` to where clause / ownership check before upsert; reject cross-page UUID. | — | — |
| `ContentSnapshotFactory::forPage()` | Existing verified | Snapshots page fields + blocks (`app/Support/Revisions/ContentSnapshotFactory.php:45-85`). | Include `parent_uuid` and `design` in each block row. | — | — |
| `MediaStorageService` / `MediaReferenceSynchronizer` | Existing verified | Media upload, references, deletion protection (`app/Support/Media/MediaStorageService.php`, `app/Support/Media/MediaReferenceSynchronizer.php`). | None. | — | — |
| `PageDocumentService` | New proposed | — | — | Orchestrates saveDraft/publishDraft/autosave/recovery; draft/live boundary; transaction coordinator. | — |
| `PageDocumentBuilder` | New proposed | — | — | Assembles canonical document JSON from `Page` + `page_blocks` (tree from `parent_uuid`). | — |
| `PageDocumentValidator` | New proposed | — | — | Document validation: depth, node count, parent-child, cycles, UUID uniqueness, page ownership, component schemas, design values, media references. | — |
| `PageDocumentPersister` | New proposed | — | — | Writes nodes to `page_blocks` (upsert by uuid with page-ownership check), deletes removed, syncs `MediaReference`, updates `content_version`. | — |
| `PageBlockPayloadValidator` | New proposed | — | — | Validates one block's `props`/`config` via `Block::validatedConfig()` plus `design` via `DesignStyleCompiler`. | — |
| `PageManifest` | New proposed | — | — | Component manifest from `BlockRegistry` + visual-only components. | — |
| `DesignStyleCompiler` | New proposed | — | — | Validates/normalizes/compiles design tokens; rejects raw CSS; resolves `design.responsive`. | — |
| `base_revision_id` column | New proposed | — | — | Nullable FK on `content_revisions` referencing `content_revisions.id`; draft branch tracking. | — |
| CSP middleware | Deferred | No CSP anywhere in `app/` (verified by grep). | — | `CspHeaderMiddleware` applied selectively to route groups. | VE-6 |
| React / TypeScript shell | Deferred | None in main project (`package.json`: Tailwind 4, Vite 8, no React/TS). | — | React app at `resources/js/visual-editor/*`; Vite entry. | VE-3 |
| Property inspector / DnD | Deferred | — | — | UI for props/design editing; dnd-kit interactions. | VE-4 |
| Custom HTML/CSS editor | Deferred | — | — | Paste/upload HTML/CSS; strict sanitization; no arbitrary JS/PHP. | VE-7 |
| Separate preview origin | Deferred | Same-origin preview (verified `PagePreviewController`). | — | Separate origin only if team requires it. | Owner decision |

**Foreign-page block UUID ownership (verified risk):** `syncBlockRows()` and `ContentRevisionRestorer::syncPageBlocks()` both call `PageBlock::query()->updateOrCreate(['uuid' => $row['uuid']], [...])`, matching on `uuid` alone. A block UUID belonging to another page would be reassigned to the current page. **VE-2 contract item 6 requires a page-ownership check before any upsert.**

---

## 7B. VE-2 implementation contract

VE-2 is limited to **backend document architecture and persistence/security foundation**. It does not include the React canvas, inspector, or visual editing UI (those are VE-3/VE-4).

### 7B.1 Database/schema changes

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Add `parent_uuid` (nullable UUID) and `design` (nullable JSON) to `page_blocks`. | `database/migrations/2026_11_18_081632_create_page_blocks_table.php`, `app/Models/PageBlock.php`. | New migration: `parent_uuid` nullable UUID, `design` nullable JSON. Add `parent_uuid`, `design` to `PageBlock` fillable/casts. Add `children()` self-referencing relationship. | Migration fails → VE-2 blocked; rollback drops columns (nested data lost on rollback, Mode 1 flat pages unaffected). | Migration up/down; existing flat pages still render; `PageBlock` fills new fields. |
| Add `base_revision_id` (nullable FK) and `branch_id` (nullable UUID, indexed) to `content_revisions`. | `app/Models/ContentRevision.php`, `database/migrations/` (content_revisions table). | New migration: nullable `base_revision_id` FK → `content_revisions.id`; nullable `branch_id` UUID + index. Add both to `ContentRevision` fillable. | Migration fails → draft branching cannot track base/branch; VE-2 blocked. | `ContentRevision` accepts both columns; FK and index valid; existing rows are NULL. |

### 7B.2 Canonical revision and branch identity

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Canonical revision = revision matching current Page fingerprint (2A.1). | `ContentRevision`, `ContentSnapshotFactory`, `ContentFingerprint`. | `PageDocumentService` resolves canonical baseline by fingerprint match, not `revision_number`/`created_at`. | Fingerprint mismatch → cannot determine canonical; save rejected with 422. | Unit test: canonical baseline resolution for published and never-published pages. |
| Add `branch_id` (nullable UUID, indexed) to `content_revisions`. | `app/Models/ContentRevision.php`, `database/migrations/` (content_revisions table). | New migration: nullable `branch_id` UUID + index. Add to `ContentRevision` fillable. All `origin='save'` revisions in a generation share the same `branch_id`; `NULL` for non-draft origins. | Migration fails → draft branching cannot track branch identity; VE-2 blocked. | `ContentRevision` accepts `branch_id`; index valid; existing rows are NULL. |
| Branch identity = `branch_id` (immutable per generation). | `content_revisions` (`branch_id`, `author_id`, `origin`). | `PageDocumentService` resolves active branch head as latest `origin='save'` revision in the latest open generation (head has no `Submitted` review), grouped by `branch_id`. | No draft found → present live Page state. | Feature test: two users on same page get independent branches; `branch_id` groups revisions correctly. |
| Branch creation after submission; new `branch_id` per generation. | `ContentRevisionRecorder`, `PageDocumentService`. | First `saveDraft` after submission generates a new `branch_id`; `base_revision_id` set to canonical baseline. Subsequent saves in same generation reuse `branch_id`. | Missing canonical baseline → 422. | Feature test: new `branch_id` after submit/reject/publish; same `branch_id` reused within generation. |
| Branch resumption on editor load; stale branch flagged. | `PageDocumentService`, stale-draft rule (2A). | Present latest non-stale draft head (by `branch_id`); prompt to re-base or continue on stale base. | Stale branch → flagged, not auto-discarded. | Feature test: draft recovery after rejection/publication; stale branch flagged. |
| Submitted-branch immutability. | `ReviewService`, `PageDocumentService`. | `saveDraft` rejects a branch head whose latest review decision is `Submitted`. `branch_id` groups prevent cross-branch confusion. | Save to submitted branch → rejected. | Feature test: cannot save to submitted branch head; `branch_id` isolation. |
| Concurrent session protection: row locks + etag. | `ContentRevisionRecorder` (row locks). | `lockForUpdate()` on page; `If-Match` etag (fingerprint) check; 409 on mismatch. Same `branch_id` = same generation, serialized. | 409 → client re-fetches and re-applies; deadlock → 503. | Feature test: concurrent saves → second gets 409; serialized under row lock. |
| Stale-branch behavior: detected vs canonical baseline; never silently overwritten. | `ContentRevision` (`base_revision_id`, `branch_id`); `ContentFingerprint`. | Stale when `base_revision_id` ≠ canonical baseline; checked on load and save per `branch_id`; prompt to re-base or continue. | Stale branch saved → new revision with same (stale) base; remains flagged. | Feature test: publish makes other branches stale; submit on stale branch → 409. |
| Late review decision isolation. | `ContentReview` (`revision_id`); `ContentRevision` (`branch_id`). | A `ChangesRequested`/`Approved` on revision A (`branch_id` = X) never touches revision B (`branch_id` = Y). Submission closes only A's generation. | Late decision on old revision → no effect on newer branch. | Feature test: approve/reject old revision → newer branch unchanged; still active. |

### 7B.3 Document schema and API-to-database mapping

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Canonical JSON document: `uuid`, `parent_uuid`, `block_type`, `sort_order`, `schema_version`, `is_enabled`, `label`, `props`, `design` (with `design.responsive`). | `PageDocumentBuilder`, `PageDocumentValidator`. | `props` ↔ `config` column; `design` (incl. `responsive`) ↔ `design` column; no separate `responsive` column. | Unknown document keys ignored; required keys missing → 422. | Unit test: round-trip document → DB → document. |
| `content_type = blocks` required; HTML-mode pages rejected. | `Page` model (`CONTENT_TYPE_BLOCKS`). | `PageDocumentValidator` rejects `content_type !== blocks`. | HTML page submitted to VE API → 422. | Feature test: blocks page accepted; HTML page rejected. |

### 7B.4 Nested block tree validation

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Tree reconstructed from `parent_uuid`; roots = `parent_uuid IS NULL`. | `PageBlock`, `BlockRenderer`. | `PageDocumentBuilder` loads all blocks for page, indexes by `uuid`, links children to parents in memory (one query, N+1-free). | Orphan `parent_uuid` → validation 422 before persistence. | Unit test: tree reconstruction; missing parent rejected. |
| Container contract: `isContainer()`, `allowedChildTypes()`, `maxChildCount()`. | `app/Support/Blocks/Block.php`. | Add methods to `Block`; existing blocks return `isContainer() = false`. | Disallowed child type → validation 422. | Unit test: container accepts/rejects child types. |

### 7B.5 Parent ownership, cycle prevention, depth and node limits

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Parent must belong to same page (`page_id` match). | `PageDocumentValidator`, `PageDocumentPersister`. | Validate `page_id` match on every `parent_uuid` link; reject cross-page parent. | Cross-page parent → 422; persistence blocked. | Unit test: cross-page parent rejected. |
| No circular references (node cannot be its own ancestor). | `PageDocumentValidator`. | Cycle detection during tree build. | Cycle → 422. | Unit test: cycle detection. |
| Max nesting depth = 6 (configurable). | `PageDocumentValidator`. | Enforce depth limit; config key. | Exceeds depth → 422. | Unit test: depth limit enforced. |
| Max total node count = 200 (configurable). | `PageDocumentValidator`. | Enforce node count limit; config key. | Exceeds count → 422. | Unit test: node count limit enforced. |

### 7B.6 Document persistence and concurrency

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Upsert by `uuid` with page-ownership check (foreign-page UUID fix). | `PreparesPageData::syncBlockRows()`, `ContentRevisionRestorer::syncPageBlocks()`. | `PageDocumentPersister` checks `page_id` before upsert; rejects cross-page UUID. Add `page_id` to `updateOrCreate` where clause in existing code paths. | Cross-page UUID → 422; block not reassigned. | Security test: block from page A cannot be persisted to page B. |
| Deleted blocks removed; `content_version` incremented. | `PageBlock`, `ContentRevisionRecorder`. | `PageDocumentPersister` deletes removed uuids, updates `content_version`. | Persistence failure → transaction rollback; no partial state. | Feature test: save creates draft revision; removed blocks deleted. |
| Optimistic concurrency via `If-Match` etag on explicit save; 409 on mismatch. | `ContentRevisionRecorder` (row locks). | `PageDocumentService` checks etag = latest fingerprint; mismatch → 409 with current document. | 409 → client re-fetches and re-applies. | Feature test: concurrent saves → second gets 409. |
| Row locks (`lockForUpdate`) on page during save. | `ContentRevisionRecorder` (verified pattern). | Reuse `lockForUpdate()` pattern in `PageDocumentService`. | Deadlock/timeout → 503; retryable. | Feature test: serialized saves under concurrency. |

### 7B.7 Media-reference integrity

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Media IDs in `config`/`design` collected recursively (including nested children). | `MediaReferenceSynchronizer`, `Block::mediaIds()`. | `PageDocumentPersister` collects media IDs recursively through tree; syncs via `MediaReferenceSynchronizer`. | Invalid media ID → skipped (logged), not synced. | Unit test: nested block media IDs synced. |
| Public images only; integer IDs. | `PageMediaReferenceExtractor`. | Reuse existing extractor for HTML content; block media IDs from `Block::mediaIds()`. | Non-public/invalid media → excluded from references. | Unit test: media reference validation. |

### 7B.8 Revision snapshot compatibility and restoration

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Snapshot includes `parent_uuid` and `design` (additive; no format version bump). | `ContentSnapshotFactory::forPage()`. | Add `parent_uuid` and `design` to each block row in snapshot. | Snapshot missing fields → restore fails; 422. | Unit test: snapshot carries new fields. |
| `ContentFingerprint` includes new fields (additive). | `ContentFingerprint`. | No change needed (recursively sorts associative keys). | Fingerprint mismatch → approval invalidated. | Unit test: fingerprint changes with `parent_uuid`/`design`. |
| `ContentRevisionRestorer.restore()` carries `parent_uuid`/`design`; atomic. | `ContentRevisionRestorer::restorePage()`, `syncPageBlocks()`. | `normalizePageBlocks()` carries `parent_uuid`/`design`; `syncPageBlocks()` upserts with page-ownership check. | Restore fails → transaction rollback; no partial content. | Feature test: approve → restore → publish atomic; failure rolls back. |
| `ReviewIntegrity::assertPublishable()` gates publish. | `ReviewIntegrity`. | Called by `restore()` if page is exposed (already existing). | Not publishable → `ValidationException`; rollback. | Feature test: publish without approval → blocked. |

### 7B.9 Preview compatibility and iframe/CSP policy

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| Preview renders same `pages.show` + `PageContentRenderer` → `BlockRenderer` (recursive, nested-aware). | `PagePreviewController`, `PageContentRenderer`, `BlockRenderer`. | `BlockRenderer` rewrite (2B) automatically applies to preview. | Invalid block → skipped (fail-closed). | Feature test: preview renders nested document. |
| `modelFromSnapshot` round-trips `content_version`; carries `parent_uuid`/`design`. | `PagePreviewController::modelFromSnapshot()`. | Fix hardcoded `content_version = 1` → `$snapshot['content_version'] ?? 1`. | `content_version` wrong → fingerprint/approval mismatch. | Unit test: `content_version` round-trips. |
| Preview auth + `Gate::authorize('view')` + nonce (unchanged). | `PagePreviewController`, `PagePreviewSnapshot`. | No change. | Unauthorized → 403; invalid nonce → 404. | Feature test: preview nonce validation. |
| CSP policy documented (not implemented in VE-2). | Section 2F. | Policy: public `frame-ancestors 'none'`, editor `frame-ancestors 'none'`, preview `frame-ancestors 'self'`. | N/A (VE-6 implements). | N/A |

### 7B.10 Authorization and security boundaries

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| `PAGES_UPDATE` for save draft; `PAGES_PUBLISH` for publish; `PAGES_APPROVE` for approve. | `PagePolicy`. | No change; `PageDocumentService` enforces via Gate before acting. | Unauthorized → 403. | Feature test: unauthorized save → 403. |
| Maker-checker: author cannot approve own revision. | `ReviewService`. | No change (verified existing). | Self-approval → `ReviewWorkflowException`. | Feature test: author cannot approve own draft. |
| No arbitrary JS/PHP execution. | `Block::validatedConfig()` (fail-closed); `DesignStyleCompiler` (rejects raw CSS). | `DesignStyleCompiler` rejects raw CSS; only token allow-list. | Invalid config/design → 422; block skipped at render. | Security test: raw CSS rejected. |
| Same-origin Laravel session + CSRF (no Sanctum/Passport). | `routes/web.php` (web middleware CSRF). | No change. | CSRF token missing → 419. | Feature test: save requires CSRF token. |
| Approval never silently becomes publication. | `ReviewService`, `ReviewIntegrity`, `ContentRevisionRestorer`. | No code path triggers publication from approval. | N/A. | Feature test: approve does not change published content. |

### 7B.11 Legacy Filament Builder compatibility

| Required behavior | Relevant existing component | Proposed change | Failure behavior | Focused verification |
|---|---|---|---|---|
| VE-managed (nested) pages: flat Builder read-only / blocked. | `PreparesPageData::syncBlockRows()`, `PageForm`. | Validation rejects flat payload on nested page (`parent_uuid IS NOT NULL`). "Edit in Visual Editor" banner at VE-6. | Flat save on nested page → 422. | Feature test: flat Builder cannot save nested page. |
| Flat pages unchanged; Mode 1 unaffected. | Existing `PageBuilder` flow. | No change. | N/A. | Feature test: flat page still editable in Filament. |
| Flat Builder never flattens/deletes nested nodes. | `syncBlockRows()`. | Blocked for nested pages (see above). | N/A. | Feature test: nested nodes persist after Filament open. |

### 7B.12 Focused tests and acceptance criteria

| Test area | Focused verification | Acceptance criteria |
|---|---|---|
| Validator | Depth, node count, parent-child, cycles, UUID uniqueness, page ownership, component schemas, design values | All invalid documents return 422 with specific messages |
| Persister | Upsert by uuid with page-ownership; delete removed; sync media; increment `content_version` | Cross-page UUID rejected; removed blocks deleted; media synced |
| Service | saveDraft creates `origin='save'` revision; no Page mutation; 409 on etag mismatch; submission closes generation (new `branch_id`) | Public content unchanged after save; concurrent save → 409; submission closes branch; `ChangesRequested`/`Approved` do not close a new generation |
| Branch lifecycle | 10 scenarios (section 2A.3): submit A; create B in new branch while A awaits; approve A after B exists; reject A after B exists; save C after decision on A; concurrent submissions (different editors); concurrent save/submit (same user, same branch); another editor publishes; approved revision becomes stale; delayed/repeated review on decided revision | All 10 scenarios produce deterministic outcomes; late review decisions affect only their exact revision; `branch_id` isolates branches; old submitted/rejected/stale revisions never mistaken for active branch |
| Snapshot/restore | `parent_uuid`/`design` in snapshot; atomic restore; `assertPublishable()` gate | Approve → restore → publish atomic; failure rolls back |
| Stale draft | `base_revision_id` vs canonical baseline per `branch_id`; publish makes other branches stale; submit on stale → 409 | Publish → other editor's branch flagged stale; not auto-discarded; stale submit rejected |
| Security | Foreign-page UUID ownership; raw CSS rejected; CSRF required | Cross-page block cannot be reassigned; raw CSS → 422 |
| Legacy Builder | Flat Builder blocked on nested pages; flat pages unchanged | Nested page → flat save 422; flat page → normal save |

**VE-2 exit conditions:** All backend APIs pass unit + feature tests; legacy flat pages render unchanged; nested documents validate and persist; draft/live separation works; branch lifecycle (10 scenarios) deterministic; `branch_id` isolation verified; maker-checker intact; foreign-page UUID ownership fixed.

---

## 8. Completion report

### 8.1 Git integrity

| Item | Value |
|---|---|
| Initial branch | `main` |
| Initial HEAD | `6e41d8f7a59b89ca8abda3724b4c320ecd5fabaf` |
| Initial working tree | Not clean — untracked `docs/visual-editor/VE-1-architecture.md` only (this document); no modified or deleted files |
| Final branch | `main` (unchanged) |
| Final HEAD | `6e41d8f7a59b89ca8abda3724b4c320ecd5fabaf` (unchanged) |
| Files created/modified | `docs/visual-editor/VE-1-architecture.md` revised in full (this document) |
| Pre-existing changes preserved | Yes — nothing reset, rebased, stashed, cleaned, restored, amended, committed, or pushed |

### 8.2 How each critical gap was resolved

| Gap | Resolution |
|---|---|
| 2A Draft/live separation | Per-user draft branches as `ContentRevision` (origin `save`, `base_revision_id`, `branch_id`); branch-generation identity via immutable `branch_id` column (Option A); submission is the only branch-generation boundary; canonical baseline identified by fingerprint match (not latest row); `Page` record untouched on save; approval via `ReviewService` (maker-checker); publication atomically restores via `ContentRevisionRestorer`; `ReviewIntegrity` gates publish. Stale drafts detected via `base_revision_id` vs canonical baseline revision ID per `branch_id`. Submitted revisions immutable; branch generations closed by submission only. `ChangesRequested`/`Approved` are decisions on the submitted revision, not new boundaries. New table: none; new column: `branch_id` (UUID, nullable, indexed) on `content_revisions`; no `page_autosave_drafts`; no new approval system. |
| 2B Nested rendering | `page_blocks` gains `parent_uuid` + `design`; `PageBlock::children()` self-referencing relationship; `BlockRenderer` recursive tree rendering; `Block::isContainer()`/`allowedChildTypes()`/`maxChildTypes()`; fail-closed skip; snapshot/restore carry new fields. |
| 2C Legacy Builder | VE-managed (nested) pages → read-only in Filament Builder + "Edit in Visual Editor" banner; flat pages unchanged; flat Builder never flattens/deletes nested nodes. |
| 2D Canonical schema | Single mapping: `props`↔`config`, `design` (incl. `responsive`)↔`design`, `parent_uuid`↔`parent_uuid`, `sort_order`↔`sort_order`. `responsive` inside `design`; no redundant columns. Fingerprint via existing `ContentFingerprint`. |
| 2E Autosave/concurrency | Per-user draft branch generations in `content_revisions` (`origin='save'`, `base_revision_id`, `branch_id`); no separate table; one active branch per `(page, user)`; generation closed by submission only (`ChangesRequested`/`Approved` are decisions on the submitted revision, not new boundaries); etag `If-Match` on explicit save (409 on conflict); row locks; stale drafts detected via `base_revision_id` vs canonical baseline revision ID per `branch_id`; autosave never touches `Page`/review/governance. |
| 2F Security/preview | Route-group CSP (public `frame-ancestors 'none'`; editor `frame-ancestors 'none'`; preview `frame-ancestors 'self'` for same-origin editor embed only; no Filament CSP claim); nonce-bound server-only snapshots; `noindex`/`no-store`; same-origin preview (no separate origin); limited iframe isolation acknowledged, not overclaimed. |

### 8.3 Decision resolution status

All nine decisions in Section 7 are resolved (D1–D9). Four are explicitly deferred with rationale: D2 (dependencies → VE-3), D3 (CSP → VE-6), D8 (Vite React entry → VE-3), D9 (preview origin → owner decision). D7 is partially resolved (persistence ownership in VE-2; Builder UI gating in VE-6). No implementation begins until the mandatory VE-2 decisions (D1, D4, D5, D6, D7-partially) are approved.

### 8.4 VE-1E statement

**VE-1 architecture is approved.** VE-1A, VE-1B, VE-1C and VE-1D corrections are final. VE-1E resolves the remaining draft-branch identity ambiguity: branch generations are identified by an immutable `branch_id` column (UUID, nullable, indexed) on `content_revisions` — Option A selected over Option C because existing `ContentRevision`/`ContentReview` relationships cannot unambiguously establish branch membership when late review decisions occur on older revisions. Submission is the only branch-generation boundary; `ChangesRequested` and `Approved` are decisions on the exact submitted revision and never create new boundaries or affect newer branches. Late review decisions are isolated to their exact `revision_id`/`branch_id`. The model covers branch creation, resumption, closure, immutability after submission, and all 10 concurrency scenarios with deterministic outcomes. Draft/live split with per-user draft branches, corrected stale-draft detection against the canonical baseline, exact revision governance (approval ≠ publication), CSP policy by route, canonical schema, nested rendering, legacy Builder compatibility, and autosave concurrency are all documented and internally consistent.

**VE-2 is the next authorized phase**, subject to the stated prerequisites (VE-1A/VE-1B/VE-1C/VE-1D/VE-1E approval; mandatory decisions D1, D4, D5, D6, D7-partially approved; no dependency approval needed for backend-only VE-2). VE-2 is strictly backend document architecture and persistence/security foundation — no React canvas, inspector, or visual editing UI.

### 8.5 Scope statement

This document is **architecture and planning only**. No application code, tests, migrations, dependencies, lockfiles, configuration, or `.gitignore` were changed. The gitignored `demo-bre-website-ui` project was not touched. VE-2 has not been started. No commits, pushes, resets, rebases, stashes, checkouts, restores, cleans, or amendments were performed.
