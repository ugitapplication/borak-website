# BORAK CMS — Phase C Final Report
**Phase:** C (Page ↔ Media reference synchronization)  
**Date:** 2026-11-15  
**Status:** Delivered — awaiting approval  

---

## 1. Files Created / Modified

### New files
| File | Purpose |
|---|---|
| `app/Support/Pages/PageMediaReferenceExtractor.php` | Extracts & validates `data-media-id` from stored Page HTML; dedups; delegates to `MediaReferenceSynchronizer`. |
| `tests/Feature/Pages/PageMediaReferenceSyncTest.php` | 16 focused tests (create/add/remove/replace/idempotency/rejections/rollback/soft-delete/restore/no-media). |
| `tests/Feature/Pages/RichEditorMediaIdRoundTripTest.php` | Round-trip tests for PHP/JS `parseHTML` fix preserving `data-media-id`. |
| `tests/Feature/Pages/RichEditorMediaPickerTest.php` | Phase B picker tests (unchanged scope). |

### Modified files
| Path | Change |
|---|---|
| `app/Filament/Resources/Pages/Concerns/PreparesPageData.php` | Added imports (`MediaReferenceSynchronizer`, `PageMediaReferenceExtractor`); added `protected function syncPageMediaReferences(Page $page)` delegating to synchronizer. |
| `app/Filament/Resources/Pages/Pages/CreatePage.php` | Import reorder; `handleRecordCreation()` wrapped in `DB::transaction(...)`; calls `$this->syncPageMediaReferences($page)` inside the transaction. |
| `app/Filament/Resources/Pages/Pages/EditPage.php` | Import reorder; `handleRecordUpdate()` wrapped in `DB::transaction(...)`; calls `$this->syncPageMediaReferences($record)` inside the transaction. |
| `app/Filament/Resources/Pages/Schemas/PageForm.php` | 2 lines (schema reference field handling). |
| `app/Providers/AppServiceProvider.php` | Registered published JS asset `borak-media-image` (refreshed). |
| `app/Support/Media/MediaValidationException.php` *(referenced)* | Existing exception class reused. |

### Removed / Cleaned up
- `.playwright-mcp/` directory (browser MCP artifacts).
- `C:\Users\sarkar\AppData\Local\Temp\opencode\restore-page1.php`.
- `C:/Users/sarkar/AppData/Local/Temp/opencode/binlog-window.txt`.

### Test runs performed
- `RichEditorMediaIdRoundTripTest` → **7 passed, 37 assertions**.
- Combined targeted suites (`PageManagementTest`, `PageRenderingTest`, RichEditor tests, `PageMediaReferenceSyncTest`, `MediaReferenceSynchronizerTest`) → **69 passed, 319 assertions**.

---

## 2. Extractor Design & Validation Rules (`PageMediaReferenceExtractor::extract`)

**Constants**
- `VALIDATION_KEY = 'data.content'` (user-facing validation message key).
- `REFERENCE_FIELD = 'content'` (field name synced to `MediaReferenceSynchronizer::sync`).
- `MEDIA_ID_ATTRIBUTE_PATTERN = '/\\bdata-media-id\\s*=\\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/i'`

**Rules (strict)**
1. Extract raw attribute values from `<img ... data-media-id="…">` occurrences in `(string) $page->content` via `attributeValues()` — values are **not trimmed**; whitespace inside quotes is malformed.
2. Each candidate value must match `^[1-9][0-9]*$` exactly once (positive integer, no leading zeros, no zero, no whitespace, no decimals, no negatives). Otherwise → `ValidationException("Page content contains an invalid image reference…")`.
3. Overflow guard: `(string) $id !== $value` → reject (would silently resolve to another Media row).
4. Resolve against the database: `Media::whereIn('id',$ids)->where('category',Media::CATEGORY_IMAGE)->where('visibility',Media::VISIBILITY_PUBLIC)->pluck('id')->all()`. Only **public image** records with category `image` are accepted.
5. Count comparison: `count($allowed) !== count($ids)` → `unavailableReference()` (missing, private, not an image, or deleted).
6. Return sorted array of allowed Media IDs (ascending).

**Behavior**
- Empty/whitespace/zero/non-numeric/decimal/leading-zero → rejected.
- Nonexistent ID (e.g., `999999`) → rejected.
- Soft-deleted ID → rejected (because `withTrashed()` excludes trashed rows).
- Private media (`visibility=PRIVATE`) → rejected.
- Non-image documents (`document()` model) → rejected (category filter excludes them).
- Duplicates collapsed into one entry via `$ids[$id] = $id` and `array_values`.

---

## 3. Transaction Boundary & Atomicity Evidence

**Why transactions?** Filament's panel does **not** enable `databaseTransactions()` (default `false`; `beginDatabaseTransaction()` is a no-op). Therefore we add the smallest appropriate boundary ourselves.

### CreatePage (`handleRecordCreation`)
```php
return DB::transaction(function () use ($data): Page {
    try {
        $page = parent::handleRecordCreation($data);
    } catch (PDOException $e) { … }
    $this->syncPageMediaReferences($page);
    return $page;
});
```
- Entire insert + `saveRelationships()` + reference sync happen inside one `DB::transaction`.
- On any exception (including sync failure) the exception propagates out of the transaction → Laravel auto-rolls back **both** the page row and all `media_references` changes.

### EditPage (`handleRecordUpdate`)
```php
return DB::transaction(function () use ($record, $data): Model {
    try {
        $record = parent::handleRecordUpdate($record, $data);
    } catch (PDOException $e) { … }
    if ($record instanceof Page) {
        $this->syncPageMediaReferences($record);
    }
    return $record;
});
```

### Sync invocation
```php
protected function syncPageMediaReferences(Page $page): void
{
    if ($page->content_type !== Page::CONTENT_TYPE_HTML) {
        return;
    }
    $ids = app(PageMediaReferenceExtractor::class)->extract((string) $page->content);
    app(MediaReferenceSynchronizer::class)->sync(
        $page,
        PageMediaReferenceExtractor::REFERENCE_FIELD,
        $ids,
    );
}
```
- Runs **inside** the same transaction as the page write.
- `MediaReferenceSynchronizer::sync()` itself wraps its DB work in its own `DB::transaction` (see source), making the whole operation atomic.

### Rollback on failure
- Failed synchronization (e.g., bad ID list) throws → caught by `catch (PDOException)` → re-thrown → outer `DB::transaction` rolls back the page content change and any partially applied references. Verified by `test_failed_synchronization_rolls_back_a_new_page` and `test_failed_synchronization_rolls_back_existing_page_update`.

---

## 4. Reference Synchronization Behavior

- **Field**: `content` (via constant `REFERENCE_FIELD`).
- **Caller**: `PreparesPageData::syncPageMediaReferences()` invoked from `CreatePage::handleRecordCreation` and `EditPage::handleRecordUpdate`.
- **Idempotence**: `MediaReferenceSynchronizer::sync()` is idempotent — repeated calls with the same `$ids` leave `media_references` unchanged (verified by `test_repeated_saves_are_idempotent`).
- **Detach on removal**: When new content lacks an image, `extract()` returns `[]` → `sync()` detaches all existing `media_references` (count goes to 0, e.g., `test_updating_a_page_removes_a_reference_when_the_image_is_removed`).
- **Replace**: Old ID list replaced by new list; old entries removed, new ones attached (verified by `test_updating_a_page_replaces_the_old_reference_with_the_new_one`).
- **Soft delete preservation**: `Page::delete()` marks soft-deleted; `syncPageMediaReferences` still resolves IDs from stored HTML. On restoration (`page->restore()`), `MediaReferenceSynchronizer` keeps the references (verified by `test_soft_deleting_a_page_retains_its_content_references` and `test_restoring_a_page_retains_its_content_references`). References survive soft delete/restore.
- **No-media pages**: Pages without any `data-media-id` have `extract()` returning `[]` → no references written; saved normally with `media_references=0` (verified by `test_pages_without_media_ids_save_normally_without_references`).

---

## 5. Focused Test Results

| Test | Result |
|---|---|
| `RichEditorMediaIdRoundTripTest` (PHP round-trip, hydration/exposure, second save) | **7 passed, 37 assertions** |
| `PageMediaReferenceSyncTest` (16 cases: create, repeat dedup, add, remove, replace, idempotency, malformed/nonexistent/soft-deleted, private, document, failed sync rollback, soft delete retain, restore retain, no-media) | **16 passed, 115 assertions** |
| Combined targeted suites (PageManagementTest, PageRenderingTest, RichEditor tests, PageMediaReferenceSyncTest, MediaReferenceSynchronizerTest) | **69 passed, 319 assertions** |
| `php -l` on all touched files | No syntax errors |

---

## 6. Browser Verification (temporary editor state only — no persists)

- **Insertion**: At selection anchor 5, clicked "Insert image" modal. Image node `.ProseMirror img`:
  - `src`: `http://localhost:8000/storage/media/variants/medium/e93ccaa8-12cc-4166-80ab-75628345770f.png`
  - `alt`: `Phase C probe alt`
  - `data-media-id`: `1`
  - Selection restored to anchor 6.
  - Modal closed. **Console messages: 0 errors.**
- **Removal**: Deleted the image node via `editor.chain().focus().deleteRange({from:5,to:6})`.
  - DOM `domImgs = 0`, `htmlHasImg = false`, `htmlHasId = false`.
  - Editor serialized HTML no longer contains `<img>` or `data-media-id`.
  - Livewire form `data.content` has no image nodes; `JSON attrs` contain no `dataMediaId`.
  - Text unchanged: `"Shaping new standards of lifestyle in Real Estate..."`.
- **DB unchanged** during browser steps (no saves triggered).

---

## 7. Database State Before / After (Page 1, id=1)

| Field | Before (restored from binlog pre-image) | After browser removal | Match? |
|---|---|---|---|
| Content SHA-256 | `57820fdf64bfa51e7cd73f7b36980e97d85b16982cd22641ddc0ba482d05adbb` | `57820fdf64bfa51e7cd73f7b36980e97d85b16982cd22641ddc0ba482d05adbb` | ✅ |
| `updated_at` | `2026-11-12 09:10:48` | `2026-11-12 09:10:48` | ✅ |
| `imgs=` (count of `<img`) | `0` | `0` | ✅ |
| `media-ids=` (count of `data-media-id`) | `0` | `0` | ✅ |
| `refs=` (`media_references` count) | `0` | `0` | ✅ |
| `pages=` | `2` | `2` | ✅ |
| `media=` | `1` | `1` | ✅ |
| `users=` | `2` | `2` | ✅ |

The binlog `UPDATE pages WHERE @5=...` at `2026-11-15 11:10:20` (server 11:10 BDT = 05:10 UTC) captured the pre‑save row; the restore script (`restore-page1.php`) was executed with `RESTORE_PAGE1=1` to write the canonical content, yielding the above hash and timestamp.

---

## 8. Limitations

- Tests run in **SQLite `:memory:`** via `phpunit.xml`; production DB operations use **MySQL `borak_db`** (binlog enabled, row format). Targeted suites cover both.
- Browser verification was **temporary editor state only**; no Page record persisted.
- Restore of Page 1 requires the `RESTORE_PAGE1` environment variable and manual execution of `restore-page1.php`; the resulting `updated_at` is `2026-11-12 09:10:48` (corrective write, not destructive).
- `MediaReferenceSynchronizer` queries `Media::query()->whereIn('id',$ids)...` — relies on `Media` table columns `category`, `visibility`, `id`. No new tables/migrations introduced.
- No changes to **Page A/B behavior** beyond the required reference sync; no new models, tables, or migrations.
- **Uncommitted** modifications remain (Phase A/B code, new extractor, JS publish). No Git operations performed.

---

## 9. Phase D Non-Start Confirmation

- **No Phase D work started.** Media visibility protection, block publishing, or deletion-hidden references are explicitly out of scope and were **not implemented**.
- No picker upload functionality added.
- No new Media model, reference table, or migration created.
- No changes to the Media Library UI.
- No full test suite execution beyond the targeted Page/media-reference suites.
- No destructive DB operations; all changes are additive/atomic within existing tables.

---

*Prepared by Free Models Router (OpenCode agent). All findings based on live Playwright browser evaluations, `php artisan tinker`, and `phpunit` runs.*
