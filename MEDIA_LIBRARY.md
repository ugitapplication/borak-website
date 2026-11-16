# BORAK CMS — Media Library (P0.4)

Reusable media library for the BORAK CMS. It owns uploaded files, metadata,
storage paths and image variants. Pages reference media **by stable media ID**,
never by file path; the future Visual Page Builder blocks will reuse the same
mechanism.

## Scope (v1)

- Media model, migrations (`media`, `media_references`), factory.
- Central upload / storage lifecycle (`App\Support\Media\MediaStorageService`).
- Thumbnail (`200×200` cover) and medium (`1280×960`, inside) variants, generated **synchronously at upload**; originals are never modified.
- Filament resource (`Content` → **Media**): upload, edit metadata, alt text, visibility, search / filter / sort, reference count badge, guarded delete.
- Permissions: `media.view`, `media.upload`, `media.update`, `media.delete`.
- Public files on the `public` disk; private documents on the private `local` disk, delivered only through the authenticated `media.file` route.
- Soft deletes; referenced media is blocked from deletion **server-side** (policy + storage service + model gate), never by UI warning alone.
- RichEditor media picker: `Insert image` toolbar action inserts existing public images at the cursor with a stable `data-media-id`.
- Save-time Page reference synchronization: stored HTML is scanned on every Page save and the `media_references` rows are updated to match.

Out of scope: Visual Page Builder, project management, galleries,
GSAP/Three.js, auto SEO indexing, multi-tenancy, queues, cloud
storage migration.

## Requirements

| Requirement | Notes |
|---|---|
| PHP ≥ 8.3 | per `composer.json` |
| `gd` | **Required** for image decoding/variants (GD driver) |
| `fileinfo` | **Required** for MIME sniffing (finfo) |
| `exif` | Recommended for auto-orientation (`IFD0.Orientation`). Absent EXIF = graceful skip (no rotation), uploads still work |
| `intervention/image-laravel` | Bundles `intervention/image` v4. The app hard-codes the GD driver. |

`ext-gd` and `ext-fileinfo` are declared in `composer.json` (`require`) and in
the lock file's `platform` block, so `composer install` fails fast on a host
missing them instead of letting uploads break at runtime.

Supported inputs: JPEG, PNG, WebP, GIF images; PDF documents.
**SVG is rejected** (script-capable), as are executables and any
content/extension mismatch — validation uses finfo-detected MIME type, not the
claimed extension alone, plus an actual GD decode for images.

AVIF is **not** generated as a variant in v1. (The local GD build advertises
AVIF decode/encode support, but no AVIF variant is produced or claimed.)

## Setup

```bash
composer install            # publishes Filament assets automatically (see below)
php artisan migrate           # creates media + media_references (non-destructive)
php artisan db:seed --class=RolesAndPermissionsSeeder --force
php artisan storage:link      # required once for public media URLs
```

Environment (optional, defaults shown):

```dotenv
MEDIA_PUBLIC_DISK=public
MEDIA_PRIVATE_DISK=local
MEDIA_MAX_FILE_SIZE=10485760   # bytes (10 MB)
```

Deployment checklist:

1. `php_extension=gd` and `php_extension=fileinfo` enabled (enforced by
   `composer.json` platform requirements); `exif` enabled if available.
2. `php artisan storage:link` run on the server (or configure the public
   disk URL for a CDN origin — see [Media URLs](#media-urls)).
3. Seeder re-run so the new `media.*` permissions exist and the five system
   roles receive their defaults: super_admin/administrator/content_manager →
   all four; editor → view/upload/update; viewer → view only.
4. Uploaded media and variants live under `storage/app/...` — back up
   `storage/app/public` and `storage/app/private` (or your configured disks).
5. Filament assets generated on the server — see
   [Filament assets & deployment](#filament-assets--deployment).

## Filament assets & deployment

The Filament 5 admin panel and the custom BORAK RichEditor module are served
from files in `public/`; they are **not** built by Vite. `php artisan
filament:assets` copies every registered asset from its source path into
`public/`:

| Asset | Source | Published to |
|---|---|---|
| Filament core JS/CSS/fonts | `vendor/filament/...` | `public/js/filament/`, `public/css/filament/`, `public/fonts/filament/` (gitignored) |
| BORAK media module | `resources/js/filament/borak-media-image.js` | `public/js/borak/cms/borak-media-image.js` |

The module is registered in `AppServiceProvider` with
`FilamentAsset::register([Js::make('borak-media-image', ...)->module()], 'borak/cms')`
and provides the client half of the media picker and the `data-media-id`
editor round-trip.

**When it runs.** `composer install` / `composer update` / `composer
dump-autoload` trigger it automatically (`post-autoload-dump` → `filament:upgrade`
→ `filament:assets`, plus `config:clear`, `route:clear`, `view:clear`).
Run `php artisan filament:assets` manually when:

- composer ran with `--no-scripts`, or
- `resources/js/filament/borak-media-image.js` or the `FilamentAsset::register()`
  calls changed, or
- `public/` was restored from an artifact missing these directories.

**What to deploy.** Everything in `public/js/filament`, `public/css/filament`
and `public/fonts/filament` is gitignored and must be generated on the server
by the command above — never copy it from a workstation. `public/js/borak/cms/`
is committed *and* regenerated byte-identically, so deployments stay consistent.
The marketing-site front end (`npm run build` → `public/build`, Vite) is a
separate pipeline and unrelated to these assets.

**How to verify the module is available.**

```bash
cmp resources/js/filament/borak-media-image.js public/js/borak/cms/borak-media-image.js
curl -I https://<host>/js/borak/cms/borak-media-image.js   # expect 200, application/javascript
php artisan filament:assets                                  # lists every published path
```

In the admin panel, open a Page form: the RichEditor toolbar shows the
media picker button, and inserting an image writes `<img ... data-media-id="N">`
at the cursor. If the module is missing the editor still loads, but inserted
images lose `data-media-id` and no reference rows are created on save.

**Cached assets.** Published asset URLs carry a `?v=` version query, so they can
be cached long-term by browsers/CDNs. The version comes from the installed
package; for the `borak/cms` module it falls back to the installed
`filament/support` version. Filament upgrades therefore rotate the query string
automatically, but editing the custom module *without* a Filament upgrade does
not — bust the CDN/browser cache (or re-publish and purge) after changing the
module. If production caches config/routes, re-run `config:cache` / `route:cache`
after deploying, because `filament:upgrade` clears them. `storage:link` is a
separate requirement for media URLs, not for Filament assets.

## Storage layout

```
<disk>/
  media/originals/<uuid>.<ext>            # untouched original uploads
  media/variants/thumb/<uuid>.<ext>       # 200×200 cover
  media/variants/medium/<uuid>.<ext>      # max 1280×960, inside
```

Filenames are random UUIDs; the client's filename is kept only as
`original_name` metadata. GIFs: originals are **never modified**; variants are
generated from the **first (static) frame** and stored as PNG.

## Upload lifecycle

`MediaStorageService::store()` owns everything:

1. **Validation** — size cap (`media.max_file_size`), finfo MIME sniff against
   the allowlist, extension/MIME consistency, PDF magic bytes, `getimagesize()`
   decode for images, dimension and total-pixel limits
   (`media.max_dimensions`: 8000×8000 / 40 MP) against decompression bombs.
2. **Disk selection** — `visibility=public` → `public` disk;
   `visibility=private` (default) → `local` disk.
3. **Original storage** under `media/originals/`, checksum (sha256), width/height.
4. **Variants** thumb + medium (skipped for PDFs).
5. **DB record** created in a transaction.
6. **Rollback** — on *any* failure, stored originals and generated variants
   are deleted; nothing is left half-uploaded and no orphan row is written.

Replacement (`replace()`) keeps media identity (ID, references, title,
alt text); the file, checksum, dimensions and variants are swapped
atomically — old files are removed only after the new set is safely stored.
Replacement is restricted to the same category (image↔image, PDF↔PDF).

Visibility migration (`setVisibility()`) moves original + variants between the
public and private disks and updates the record. On failure the move is
rolled back so storage and record never diverge.

## Access control

- Admin panel: Filament resource authorized via `MediaPolicy`
  (`media.view` / `media.upload` / `media.update` / `media.delete`).
- Public media: served from the `public` disk (`Storage::url()`), i.e. via
  root-relative `/storage/...` URLs through the `storage:link` symlink
  (see [Media URLs](#media-urls)). Visibility controls
  **access**, never indexability — public media is not auto-registered anywhere
  for search engines.
- Private media: **never** exposed through storage URLs. Only through
  `GET /media/{media}/file`, which requires authentication, an active account
  and `media.view`. Response carries `Content-Type` from the record,
  `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, and
  no file path. Soft-deleted media returns 404.

## Media URLs

`App\Support\Media\MediaUrlResolver` is the only place that turns a Media
record into a URL. Public media resolve to **root-relative** URLs
(`/storage/media/...`) whenever the disk points at the application origin, so
stored Page content survives domain and environment changes without rewrites.
The decision compares the disk's configured `url` (default
`APP_URL . '/storage'`) against `app.url`:

- Unset or root-relative disk URL → the adapter already produces
  application-relative URLs.
- Absolute disk URL with the same scheme, host and port as `app.url` → emitted
  as root-relative.
- Any other origin (CDN or asset host) → the absolute URL is preserved. This is
  the supported CDN escape hatch: set the public disk `url` in
  `config/filesystems.php` to the CDN origin (e.g.
  `https://cdn.example.com/assets`), and newly inserted media URLs stay
  absolute.

Private media always resolve through the authenticated `media.file` route,
regardless of disk configuration. Variant selection (`thumb`, `medium`,
original) and stored media paths are unaffected by the URL policy.

The public renderer allows both root-relative and `http`/`https` image URLs;
every other scheme is still stripped. Content saved before this policy may
carry absolute URLs from the origin that was current at save time — they keep
rendering (`http`/`https` are allowed) but stay tied to that origin until the
content is rewritten or re-saved through the editor. Same-origin deployments
need `storage:link`; CDN deployments rely on the configured disk URL instead.

## Deletion protection

Soft deletes only; there is no routine force-delete.

- `MediaPolicy::delete()` returns `false` when the media is referenced.
- `MediaStorageService::delete()` re-checks references and throws
  `MediaInUseException` listing the dependents; the record and files remain.
- Filament's delete actions route through the same service, so protection is
  enforced server-side, not by UI warning.
- The `Media` model refuses every direct `delete()` / `forceDelete()` call with
  `MediaDeletionNotAuthorizedException`. Only `MediaStorageService::delete()`
  may delete: it row-locks the record inside a transaction, grants that locked
  instance a one-shot deletion authorization, and revokes it in `finally`.
- Referenced media cannot change visibility either: `setVisibility()` is
  blocked while references exist, so a Page can never lose its image to a
  public→private flip.
- Only when zero references exist: original + variants are removed from the
  disk, then the record is soft-deleted.
- Orphaned files (out-of-band disk drift) never block deletion.

## Media references

`App\Support\Media\MediaReferenceSynchronizer` is the explicit, tested
boundary between media and content:

```php
$synchronizer->sync($referenceable, 'content', [$mediaId]); // replace set
$synchronizer->attach($referenceable, 'hero', [$mediaId]);
$synchronizer->detach($referenceable, 'hero', [$mediaId]);
$synchronizer->detachAll($referenceable);
$synchronizer->mediaIdsFor($referenceable, 'content');
$synchronizer->hasReferences($media);
$synchronizer->referencedBy($media);   // human-readable dependents
```

References store `media_id` + morph type/id + field — never file paths — so
media can be moved, regenerated and re-streamed without touching content.
Resolving a renderable URL goes through `MediaUrlResolver` only.

## RichEditor integration & media picker

- `PageForm` registers `MediaImagePlugin` on the content RichEditor with
  `fileAttachments(false)`; the plugin provides both the PHP and the JS
  `DataMediaIdExtension`, so `data-media-id` survives HTML → editor → HTML
  round-trips (including reopen + re-save). Ordinary images without the
  attribute are untouched.
- The `Insert image` toolbar action opens a picker listing **public images
  only** (`category = image`, `visibility = public`, never trashed), searchable
  and sorted in the Media Library table.
- Authorization is enforced three times: the button is hidden without
  `media.view`, the action refuses to mount without it, and the callback
  re-checks it. The selected ID is re-resolved server-side and must still be a
  public image; the client never supplies the image URL — it comes from
  `MediaUrlResolver`. Inserted markup:
  `<img src="{resolved url}" alt="{alt}" data-media-id="{id}">` at the cursor.
- On public render the Symfony sanitizer intentionally strips
  `data-media-id`; references live in `media_references`, not in public HTML.

## Page save reference synchronization

Every Page create/update with `content_type = html` runs
`App\Support\Pages\PageMediaReferenceExtractor` + `MediaReferenceSynchronizer`:

1. Every `data-media-id` in the submitted HTML is extracted (ascending,
   de-duplicated) and re-resolved against the database: it must point at a
   non-deleted, public **image**. Malformed IDs, private media, documents,
   missing or trashed records reject the save with a validation error on the
   content field — nothing is written.
2. The validated set replaces the page's `content` references atomically:
   duplicates in the HTML collapse into one row (extractor dedupe + DB unique
   index), repeated saves are idempotent, removing the last image detaches, and
   swapping an image in the editor replaces its reference (old media detached,
   new media attached). Replacing the *file* inside a media record
   (`MediaStorageService::replace()`) keeps the same ID, so existing references
   follow automatically.
3. Changing a page to a non-HTML `content_type` clears its obsolete
   references; soft-deleting or restoring the page leaves them intact.

## Roles and permissions

| Permission | super_admin | administrator | content_manager | editor | viewer |
|---|---|---|---|---|---|
| media.view | ✓ | ✓ | ✓ | ✓ | ✓ |
| media.upload | ✓ | ✓ | ✓ | ✓ | — |
| media.update | ✓ | ✓ | ✓ | ✓ | — |
| media.delete | ✓ | ✓ | ✓ | — | — |

Role editing UI (`Roles` → Media permissions) manages the same set; P0.1–P0.3.1
roles and permissions are untouched.

## Known limitations

- EXIF orientation is only applied when `ext-exif` is loaded (graceful skip).
- Animated GIFs: variants are static first-frame PNGs; animation lives only
  in the preserved original.
- AVIF/WebP-variant generation and responsive delivery matrix: not v1.
- Visual Page Builder blocks: not v1 (the `data-media-id` reference mechanism
  is designed to carry over).
- `public/storage` symlink must exist on every environment (see Setup).
- The dev environment's `media` table carries one redundant index
  (`uploaded_by`, migration `2026_11_12_080000_create_media_tables.php`);
  harmless and kept to avoid dev-DB/file drift.
