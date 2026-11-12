# BORAK CMS — Media Library (P0.4)

Reusable media library for the BORAK CMS. It owns uploaded files, metadata,
storage paths and image variants. Pages and (later) Visual Page Builder blocks
reference media **by stable media ID**, never by file path.

## Scope (v1)

- Media model, migrations (`media`, `media_references`), factory.
- Central upload / storage lifecycle (`App\Support\Media\MediaStorageService`).
- Thumbnail (`200×200` cover) and medium (`1280×960`, inside) variants, generated **synchronously at upload**; originals are never modified.
- Filament resource (`Content` → **Media**): upload, edit metadata, alt text, visibility, search / filter / sort, reference count badge, guarded delete.
- Permissions: `media.view`, `media.upload`, `media.update`, `media.delete`.
- Public files on the `public` disk; private documents on the private `local` disk, delivered only through the authenticated `media.file` route.
- Soft deletes; referenced media is blocked from deletion **server-side** (policy + storage service), never by UI warning alone.

Out of scope: Visual Page Builder, RichEditor picker, project management,
galleries, GSAP/Three.js, auto SEO indexing, multi-tenancy, queues, cloud
storage migration.

## Requirements

| Requirement | Notes |
|---|---|
| PHP ≥ 8.3 | per `composer.json` |
| `gd` | **Required** for image decoding/variants (GD driver) |
| `fileinfo` | **Required** for MIME sniffing (finfo) |
| `exif` | Recommended for auto-orientation (`IFD0.Orientation`). Absent EXIF = graceful skip (no rotation), uploads still work |
| `intervention/image-laravel` | Bundles `intervention/image` v4. GD driver default (`IMAGE_DRIVER`) |

Supported inputs: JPEG, PNG, WebP, GIF images; PDF documents.
**SVG is rejected** (script-capable), as are executables and any
content/extension mismatch — validation uses finfo-detected MIME type, not the
claimed extension alone, plus an actual GD decode for images.

AVIF is **not** generated as a variant in v1. (The local GD build advertises
AVIF decode/encode support, but no AVIF variant is produced or claimed.)

## Setup

```bash
composer require intervention/image-laravel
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

1. `php_extension=gd` enabled; `exif` enabled if available.
2. `php artisan storage:link` run on the server.
3. Seeder re-run so the new `media.*` permissions exist and the five system
   roles receive their defaults: super_admin/administrator/content_manager →
   all four; editor → view/upload/update; viewer → view only.
4. Uploaded media and variants live under `storage/app/...` — back up
   `storage/app/public` and `storage/app/private` (or your configured disks).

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
  `/storage/...` with the `storage:link` symlink. Visibility controls
  **access**, never indexability — public media is not auto-registered anywhere
  for search engines.
- Private media: **never** exposed through storage URLs. Only through
  `GET /media/{media}/file`, which requires authentication, an active account
  and `media.view`. Response carries `Content-Type` from the record,
  `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, and
  no file path. Soft-deleted media returns 404.

## Deletion protection

Soft deletes only; there is no routine force-delete.

- `MediaPolicy::delete()` returns `false` when the media is referenced.
- `MediaStorageService::delete()` re-checks references and throws
  `MediaInUseException` listing the dependents; the record and files remain.
- Filament's delete actions route through the same service, so protection is
  enforced server-side, not by UI warning.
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

**There is deliberately no automatic Page save hook scanning HTML for media
IDs yet.** RichEditor attribute preservation through the sanitizer was not
assumed and is not needed for v1. Reference sync is wired for future Page
Builder blocks and verified by tests; deletion protection for page content
becomes complete when that integration lands.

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
- RichEditor media picker / builder blocks: not v1.
- `public/storage` symlink must exist on every environment (see Setup).
- The dev environment's `media` table carries one redundant index
  (`uploaded_by`, migration `2026_11_12_080000_create_media_tables.php`);
  harmless and kept to avoid dev-DB/file drift.
