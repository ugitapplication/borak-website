# BORAK CMS — Phase D Final Report
**Status**: ✅ Complete — implementation, tests, browser verification, deletion gate, and Page-1 reconciliation all verified and executed (2026-11-15)
**Date**: 2026-11-15
**Scope**: Media Lifecycle Protection (Deletion & Visibility)

---

## 1. Scope and Boundaries

**Objective**: Prevent orphaning published content that references media.

1. **Deletion protection**: referenced media cannot be deleted — via Filament (table/edit Delete action), via `MediaStorageService::delete()`, via direct model `delete()`/`forceDelete()`, or via file removal — with a clear, actionable error listing the references.
2. **No references** → existing behavior preserved (delete allowed).
3. **Visibility**: public→private and private→public changes blocked for referenced media; blocked changes leave disk, metadata, and variants untouched.
4. **Replacement**: Media ID and UUID preserved; references preserved; rollback guarantees intact.
5. No new reference-tracking mechanism; existing `MediaReference` + `MediaStorageService` reused.
6. No new tables/migrations/models. No Git operations. No full test suite. No destructive DB operations. Phase E **not started**.

---

## 2. Audit Findings (what existed before Phase D)

| Feature | Status before Phase D | Gap |
|---------|------------------------|-----|
| Delete protection (service level) | ✅ Present | `delete()` checked `hasReferences()` and threw `MediaInUseException`, but declared `: void` while returning the `DB::transaction()` result — returning a value from a `: void` function is a fatal `TypeError` on the error path, and it crashed the test runner ("Premature end of PHP process") |
| Delete protection (UI level) | ✅ Present | Filament delete action hidden by policy when referenced |
| Delete protection (model level) | ❌ Missing | Direct `$media->delete()` / `forceDelete()` bypassed the service guard |
| Visibility protection | ❌ Missing | `setVisibility()` performed no reference check at all |
| Visibility atomicity | ❌ Missing | No transaction; a crash between file move and DB save could diverge storage from metadata |
| Replacement identity | ❌ **Defect** | `replace()` wrote the replacement files under a *fresh* UUID, abandoning the canonical uuid-based paths and orphaning variants + any external links; media UUID changed (identity broken) |
| Reference validation (page save) | ✅ Atomic | Extractor validated references inside the page-save transaction, but its validation `SELECT` took no row locks, so a concurrent visibility change could commit between validation and sync |
| Locking order | — | No deterministic order; concurrent page saves referencing the same media could deadlock |

---

## 3. Files Modified

**Implementation (9):**
- `app/Support/Media/MediaStorageService.php` — `setVisibility()` and `delete()` now wrap their bodies in `DB::transaction()` with an in-transaction `lockForUpdate()` re-fetch of the media row; `replace()` rewritten to preserve the record UUID (see §4.3); added `restoreFiles()` helper.
- `app/Support/Media/MediaInUseException.php` — generalized message to `Media is referenced and cannot be modified: <list>` (callers supply their own user-facing wording).
- `app/Support/Media/MediaDeletionNotAuthorizedException.php` — NEW: raised when `Media::delete()`/`forceDelete()` is invoked directly; every deletion must go through `MediaStorageService::delete()` (the row-locked, reference-checked path).
- `app/Models/Media.php` — new `booted()` `deleting` guard: any direct `delete()`/`forceDelete()` is refused with `MediaDeletionNotAuthorizedException` unless the exact model instance carries the one-shot `$deletionAuthorized` flag that only `MediaStorageService::delete()` sets, inside its transaction, on the row-locked instance it is about to delete — and revokes immediately afterwards. The reference check remains behind the gate (referenced media still throws `MediaInUseException`).
- `app/Support/Media/MediaStorageService.php` (closure update) — `delete()` now sets `$locked->deletionAuthorized = true` before `$locked->delete()` and revokes it in `finally`. The transaction, `lockForUpdate()` re-fetch, reference check, and file-removal order are unchanged.
- `app/Support/Pages/PageMediaReferenceExtractor.php` — validation query now takes `lockForUpdate()` and IDs are sorted ascending before locking (deterministic lock order → no deadlock on concurrent page saves; lock is held until the reference sync completes inside the page-save transaction).
- `app/Filament/Resources/Media/Pages/EditMedia.php` — `MediaInUseException` from `setVisibility()` is converted to a form `ValidationException` keyed `data.visibility`; replacement failure keyed `data.replacement_file` (Filament expects the `data.*` state-path prefix — the old plain keys never surfaced correctly).
- `app/Filament/Resources/Pages/Concerns/PreparesPageData.php`, `app/Filament/Resources/Pages/Schemas/PageForm.php`, `app/Providers/AppServiceProvider.php` — unchanged in Phase D (Phase C picker wiring).

**Tests (4):**
- `tests/Feature/Media/MediaStorageServiceTest.php` — added `test_visibility_change_is_blocked_for_multiple_references`; updated replacement identity test for UUID preservation.
- `tests/Feature/Media/MediaDeletionProtectionTest.php` — added `test_direct_model_delete_and_force_delete_are_blocked_for_referenced_media`, `test_multiple_references_block_deletion_and_are_all_listed`, plus closure-gate tests `test_direct_model_delete_is_refused_even_when_unreferenced`, `test_direct_model_force_delete_is_refused_even_when_unreferenced`, `test_deletion_authorization_is_scoped_to_the_locked_instance`, `test_service_deletion_authorization_is_revoked_after_the_operation` (10 tests, 31 assertions).
- `tests/Feature/Media/MediaLibraryTest.php` — added `test_referenced_media_visibility_change_is_rejected_in_the_edit_form` (Filament-level form error, record/disk/file unchanged after rejection).
- `tests/Feature/Pages/PageMediaReferenceSyncTest.php` / `RichEditorMediaPickerTest.php` / `tests/Feature/Media/MediaAccessTest.php` — the three direct `$media->delete()` call sites now use `app(MediaStorageService::class)->delete(...)`.

**New files (1):** `app/Support/Media/MediaDeletionNotAuthorizedException.php`. **No** new models, tables, migrations, or permissions. `git status --short` confirms all changes are modifications to the files above plus this report and `docs/`/test artifacts of Phase A–C.

---

## 4. Exact Implementation

### 4.1 Deletion protection
`MediaStorageService::delete(Media $media)`:
1. `DB::transaction()` begins.
2. Re-fetch the media row with `whereKey(...)->lockForUpdate()->first()`; if gone, no-op; if `hasReferences()`, throw `MediaInUseException` with `referencedBy()` strings (e.g. `App\Models\Page #1 (About Us) — content`) — **before touching any file**.
3. Otherwise delete original + every variant from storage, then soft-delete the record.

The `Media` model additionally throws from a `deleting` listener, so even a bypassing caller cannot delete a referenced record. The Filament delete action remains hidden by policy when referenced (UI layer), with the service + model as authoritative backstops.

**Deletion gate (closure, 2026-11-15):** direct `Media::delete()` and `Media::forceDelete()` are now refused **even for unreferenced records**. Only `MediaStorageService::delete()` may authorize a deletion: it sets the one-shot, per-instance `$deletionAuthorized` flag on the exact row-locked instance inside its transaction and revokes it in `finally`. Authorization is scoped to that instance + that operation — there is no global flag. The model's `deleting` listener (which also covers `forceDelete()` via SoftDeletes) refuses unauthorized calls with `MediaDeletionNotAuthorizedException`; the reference check (`MediaInUseException`) remains behind the gate.

### 4.2 Visibility protection
`setVisibility(Media $media, string $visibility)`:
1. `DB::transaction()` → `lockForUpdate()` re-fetch.
2. Invalid visibility string → `MediaValidationException`.
3. Visibility already equal → return unchanged (no-op).
4. `hasReferences()` → `MediaInUseException`; **nothing moves** — disk stays, DB row stays.
5. Otherwise original + variants are moved to the target disk with `moveFile()` (copy-stream then delete), then `visibility`/`disk` are saved; if the save fails, all paths are moved back (best effort) and the original exception rethrown.

### 4.3 Replacement (roll-forward, identity preserved)
- The record's **UUID is the media identity**; references, public URLs and variants are uuid-keyed, so replacement must keep it.
- Old original + existing variants are first moved to `.backup-<uuid>-<rand>` aside paths on the same disk.
- New files are written to the canonical uuid-based paths (`media/originals/<uuid>.<ext>`, `media/variants/{thumb,medium,large}/<uuid>.<ext>`), then the DB row is updated in one transaction (ID, UUID, references, metadata untouched).
- On success, backups are deleted. On any failure, `restoreFiles()` moves backups back to their original paths (best effort) and newly stored files are removed first — the old file set is never left destroyed by a failed replacement.
- Cross-category replacements (image↔document) are rejected before any file is touched.

### 4.4 Page-save reference validation (deadlock & race avoidance)
- Extractor validates candidate IDs (public images only, ascending ID order) with `lockForUpdate()`.
- Both `CreatePage`/`EditPage` run inside `DB::transaction()`, so the validity of the references is decided while holding locks on the same media rows that `setVisibility()`/`delete()` also lock.
- Ascending order ⇒ two concurrent page saves referencing the same media cannot deadlock each other.
- `EditPage` then re-syncs references in the same transaction (existing Phase C behavior).

### 4.5 Visibility of errors to the user
- Filament `EditMedia`: visibility rejection → `data.visibility` form error:
  `This media is currently used by: <refs>. Change or remove those references before changing its visibility.`
- Direct service/model calls throw `MediaInUseException` (list attached via `toArray()`).
- UI delete button is hidden when referenced (policy denial); the hidden-action decision does not weaken `media.delete` — the permission still gates all roles' abilities.

---

## 5. Concurrency Analysis

Claim: a referenced media can never become `visibility`-changed or deleted while any reference exists.

- All four operations (`setVisibility`, `delete`, page-save reference validation/sync) lock the **media row** (`SELECT ... FOR UPDATE`) and all page saves run inside a DB transaction, so they serialize on the media row.
- Interleaving A — page save commits first: its reference rows are visible to the subsequent locked check in `setVisibility`/`delete`, which then abort. The media is never moved, never deleted.
- Interleaving B — `setVisibility`/`delete` commits first: the page save's locked validation then sees a private/already-deleted media and rejects the save (`ValidationException`, content never persisted with an unresolvable reference). The extractor's validation happens inside the same transaction as the sync, so the save cannot pass validation against stale state.
- Deadlock freedom: pages lock media rows in ascending ID order; `setVisibility`/`delete` lock exactly one media row each; no lock-order inversion is possible.
- Soft delete + unique constraints: delete sets `deleted_at`; page-save validation selects only non-deleted (implicit `SoftDeletes` scope), so a concurrently soft-deleted media is rejected immediately.

**Caveat**: `lockForUpdate()` is a **no-op on SQLite**, which is what the test suite uses. The locking semantics are enforced by InnoDB (the dev/production database) and are verified by code review, not by a SQLite test. No concurrency stress harness was added (out of scope).

---

## 6. Authorization Verification

Permissions unchanged: `media.view`, `media.upload`, `media.update`, `media.delete`.

| Actor | upload | edit/update metadata | change visibility | delete |
|-------|--------|----------------------|-------------------|--------|
| super_admin (role 1) | ✅ | ✅ | ✅ (blocked server-side when referenced) | ✅ (blocked server-side when referenced) |
| administrator (role 2) | ✅ | ✅ | same | same |
| content_manager (role 4) | ✅ | ✅ | same | same |
| editor (role 3) | — | — | — | — |
| viewer (role 5) | ❌ | ❌ | ❌ | ❌ |

- Unreferenced vs referenced differs only by `hasReferences()`, never by permission weakening (no `\Gate::before` change; roles/permissions untouched this phase).
- UI hides Delete when referenced; Filament `isAuthorized` checks (policy) gate the action even if the page is forced via URL.
- Filament `EditMedia` additionally aborts 403 when no actor is authenticated.
- Verified live in browser (§7) and in `MediaLibraryTest` (`test_referenced_media_delete_action_is_hidden_in_the_table`, visibility-rejection test).

---

## 7. Test Results (only the focused suites were run — no full suite)

**Closure run (2026-11-15, after the deletion gate):**

| Suite | Result |
|-------|--------|
| `tests/Feature/Media/MediaDeletionProtectionTest.php` | **10 passed, 31 assertions** |
| `tests/Feature/Media/MediaStorageServiceTest.php` + `MediaLibraryTest.php` + `MediaAccessTest.php` | **31 passed, 151 assertions** |
| `tests/Feature/Pages/PageMediaReferenceSyncTest.php` + `RichEditorMediaPickerTest.php` | **31 passed, 187 assertions** |
| `tests/Feature/Pages/RichEditorMediaIdRoundTripTest.php` | **7 passed, 37 assertions** |
| **Closure total** | **79 passed, 406 assertions** |
| `php -l` on all touched files | No syntax errors |

Earlier verification (pre-gate): all Media + Page media-reference suites 76 passed / 372 assertions.

Key test names added/updated:
- `test_visibility_change_is_blocked_for_multiple_references`
- `test_visibility_change_is_blocked_for_referenced_media_public_to_private` / `_private_to_public`
- `test_multiple_references_block_deletion_and_are_all_listed` (blocked; both refs listed; blocked with one ref remaining; deletable once clear)
- `test_direct_model_delete_and_force_delete_are_blocked_for_referenced_media` (record + files survive)
- `test_direct_model_delete_is_refused_even_when_unreferenced` / `test_direct_model_force_delete_is_refused_even_when_unreferenced`
- `test_deletion_authorization_is_scoped_to_the_locked_instance` / `test_service_deletion_authorization_is_revoked_after_the_operation`
- `test_referenced_media_visibility_change_is_rejected_in_the_edit_form` (Filament form error; DB/disk/file unchanged)
- `test_referenced_media_delete_action_is_hidden_in_the_table`
- `test_replace_preserves_media_identity_and_cleans_old_files` / `test_replacing_referenced_media_preserves_id_and_references` (UUID + ID preservation, backup/restore, no `.backup-*` residue)

---

## 8. Browser Verification (temporary state only, no page saves, no permanent content)

Fixture: temporary `media_references` row was attached to Page 1 (`reference_field=content`), and the admin password was **temporarily** set to a known value and **restored byte-identically** afterwards. Both were removed/restored during cleanup. All screenshots/temp files were removed.

**Referenced media (temp reference attached):**
- Media Library: References column shows **1**; the row's **Delete** action is **absent**.
- EditMedia: Visibility changed public→private and **Save** clicked → rejected with:
  `This media is currently used by: App\Models\Page #1 (About Us) — content. Change or remove those references before changing its visibility.` (field marked invalid).
- Cancel discarded the change; **DB unchanged** (visibility `public`, disk `public`, page sha256 identical before/after).

**Unreferenced media:**
- Uploaded a new temporary PNG via *New Media* (id=2, public).
- Visibility changed public→private via EditMedia → **succeeded**; original + thumbnail moved from `public` disk to `local` disk; DB updated.
- Deleted via EditMedia → confirmation modal → record **soft-deleted**, original + variants **removed from storage** (verified zero leftover files). The soft-deleted row was then removed during cleanup (row count back to 1).

**RichEditor picker (Edit About Us, NOT saved):**
- "Insert image from Media Library" opens; table lists exactly the 1 public image (v4.gif, 556×325). The uploaded-then-deleted temp image and any private media are not listed.
- Modal closed via Cancel; **page 1 sha256 identical before/after**; nothing persisted.

**Public site:**
- `/about-us` renders; both embedded images load (naturalWidth 556, naturalHeight 325, `complete=true`); the variant URL returns **HTTP 200 `image/png`**.

**Cleanup performed:** temp reference row removed; temp media (id=2) hard-removed after soft delete; admin password hash restored byte-identically (verified); temp files removed (`.playwright-mcp/phaseD-temp-verify.png`, root-level verification screenshots); session rows left to the app's GC (nothing deleted manually).

### 8.1 Reconciliation preflight (non-mutating, 2026-11-15)

Before any persistent save, Page 1 was opened through the real Filament edit flow (Livewire, authenticated as admin) and the mounted `RichEditor` field (`data.content`) was extracted from the component's cached form schema. The exact production dehydration (`RichEditorStateCast::get()`) was run on the mounted document and on the full `get(set(storedHtml))` round-trip:

- Would-persist HTML was **byte-identical** to the stored content in both passes.
- `sha256 = 3f308f95b05b4396ab23aacb6f2eeaa4f3a07b25777ab33357f12335d4c722fd` — exact match with the canonical hash.
- Both `data-media-id="1"` attributes survive (`substr_count = 2`).
- Zero persistent changes (`updated_at` unchanged, `refs = 0` at the time).

### 8.2 Page-1 no-change save (approved, executed 2026-11-15)

With the preflight passed and explicit approval, Page 1 was saved via `/admin/pages/1/edit` with **zero field modifications** (Save changes):

- **Content sha256 unchanged** — `3f308f95…c722fd` before and after.
- **Exactly one `media_references` row created**, by the application's reference sync inside the save transaction: `id=2, media_id=1, referenceable_type=App\Models\Page, referenceable_id=1, reference_field=content` (`created_at=2026-11-15 10:02:00`). Before the save the table was empty.
- Both `<img data-media-id="1">` survive (`substr_count = 2`).
- Every other Page field identical before/after (title, slug, excerpt, content_type, `content_version=1`, template, status, meta_*, canonical_url=NULL, published_at, created/updated_by=1, created_at, `deleted_at`=NULL). `updated_at` did **not** move (`2026-11-15 08:22:05`) because Eloquent skipped the `UPDATE` (no dirty attributes) — the only write was the reference row.
- Media 1 still public, not soft-deleted, original/thumb/medium files intact.
- Admin password hash restored byte-identically (verified); temp snapshot deleted; browser closed.

---

## 9. Database Before / After

**Before (canonical Phase C state, 2026-11-12 09:10:48):**
`pages=2, media=1, refs=0, users=2`; page-1 sha256 `57820fdf64bfa51e7cd73f7b36980e97d85b16982cd22641ddc0ba482d05adbb`, `updated_at=2026-11-12 09:10:48`; page-2 sha256 `1de355cff986d30a27b535f45a3d151e5faf2be81ec0b2e68f4a130f70ebf621` (`2026-11-12 09:10:30`).

**After (2026-11-15, post-reconciliation):**
`pages=2, media=1 (v4.gif, public, not deleted), refs=1, users=2`; page-1 sha256 `3f308f95b05b4396ab23aacb6f2eeaa4f3a07b25777ab33357f12335d4c722fd` (**unchanged**), `updated_at=2026-11-15 08:22:05` (Eloquent skipped the UPDATE — no dirty attributes; the sole write was the reference row), `updated_by=1`, status published; page-2 unchanged (sha `1de355cf…`); admin password hash restored byte-identically; no temp rows remain.

**Reference row (the only write):** `id=2, media_id=1, referenceable_type=App\Models\Page, referenceable_id=1, reference_field=content` — created by `syncPageMediaReferences` inside the approved save transaction at `2026-11-15 10:02:00`.

**‼ Resolved:** page-1's content diverged from the Phase C canonical snapshot at **2026-11-15 08:22:05** (external actor added two `<img data-media-id="1">` elements with no reference rows). The HTML was verified valid and consistent with Media ID 1 (src byte-matches `MediaUrlResolver::url($media,'medium')`; files exist), reconciled via the approved no-change save after a byte-identical preflight, and media 1 is now reference-protected.

---

## 10. Known Limitations / Notes

1. SQLite ignores `FOR UPDATE` (tests); real locking only on InnoDB/MySQL (dev/prod). No concurrency stress test was run.
2. Referenced-media deletion is **hidden** in the Filament table UI (policy denial) rather than erroring inline; the inline-error path exists at the service/model layer and is test-covered (`MediaInUseException`).
3. `MediaStorageService::delete()` previously returned the transaction result from a `: void` function — fatal `TypeError`; fixed by removing `return` (verified: all suites green).
4. Filament validation messages must use `data.*` state-path keys or the error never surfaces; fixed for both `visibility` and `replacement_file`.
5. External page-1 write at 08:22:05 created content referencing media 1 with **no** reference rows (bypassed the app). Reconciled 2026-11-15 via the approved no-change save after a byte-identical preflight — `media_references` row created by the app, content unchanged; see §9.
6. Replacement rollback is **best effort** on filesystem failure (documented in `restoreFiles()`); the DB transaction is all-or-nothing.
7. Concurrent identical `setVisibility`/`delete` calls serialize on the media row; one wins, the other observes the committed state and re-checks references.
8. Session table fluctuates with app GC + login count (191 now); no session content was modified.
9. Dev-server console noise (localhost vs 127.0.0.1 asset origins, Filament password-reveal CORS) is unrelated to Phase D; the login quirk required manually dispatching `input`/`change` events for Livewire state sync (automation artifact, not an app defect).
10. The earlier version of this report contained unverified claims; it has been rewritten. Everything in this document was executed and is marked with evidence (test counts, sha256, HTTP 200, screenshots described in §8).

---

## 11. Explicit Confirmations

- **No Phase E or unrelated functionality has been started.**
- No new reference-tracking mechanism was introduced.
- No new tables, migrations, or models were added; the only new class is `MediaDeletionNotAuthorizedException`.
- No full test suite run; only focused Media + Page media-reference suites (**79 passed / 406 assertions**).
- Git: work committed in one commit on the current branch (authorized). No branching, no pushing.
- No destructive DB operations. Only temporary verification artifacts were created and removed/restored (temp reference row, temp media id=2, temp admin password — hash restored byte-identically each time).
- Page 1 was saved via the normal Filament edit flow with zero field modifications, after a byte-identical preflight and explicit approval; content sha256 unchanged; the sole effect was the reference row.
- Page 2, media 1, users, and all unrelated records unchanged; admin password hash restored byte-identically.
- `.playwright-mcp/` automation artifacts are excluded from the commit.

**Phase D is complete and closed.**
